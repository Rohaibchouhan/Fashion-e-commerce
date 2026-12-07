<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::with(['parent', 'children'])->orderBy('sort_order')->paginate(50);
        $parentCategories = Category::whereNull('parent_id')->get();
        $showAllHomepage = Setting::get('show_all_homepage_categories', true);

        return view('admin.categories.index', compact('categories', 'parentCategories', 'showAllHomepage'));
    }

    public function toggleGlobalSlider(Request $request)
    {
        $current = Setting::get('show_all_homepage_categories', true);
        $newValue = !$current;
        Setting::set('show_all_homepage_categories', $newValue, 'general', 'boolean', 'Show all active categories in homepage slider');

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'show_all' => $newValue,
                'message' => $newValue ? 'Homepage slider now showing all active categories.' : 'Homepage slider now showing only custom selected categories.',
            ]);
        }

        return back()->with('success', $newValue ? 'Homepage slider now showing all active categories.' : 'Homepage slider now showing only custom selected categories.');
    }

    public function toggleSlider(Request $request, Category $category)
    {
        $category->show_in_homepage_slider = !$category->show_in_homepage_slider;
        $category->save();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'category_id' => $category->id,
                'show_in_homepage_slider' => (bool) $category->show_in_homepage_slider,
                'message' => "Updated '{$category->name}' homepage slider visibility.",
            ]);
        }

        return back()->with('success', "Updated homepage slider visibility for '{$category->name}'.");
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'slug' => 'nullable|string|max:120',
            'parent_id' => 'nullable|exists:categories,id',
            'gender' => 'required|in:men,women,unisex,all',
            'description' => 'nullable|string|max:500',
            'image' => 'nullable|url',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
            'is_featured' => 'nullable|boolean',
            'show_in_homepage_slider' => 'nullable|boolean',
            'seo_title' => 'nullable|string|max:150',
            'seo_description' => 'nullable|string|max:300',
        ]);

        $validated['slug'] = $this->resolveUniqueSlug($validated['slug'] ?? null, $validated['name']);
        $validated['sort_order'] = $validated['sort_order'] ?? 0;
        $validated['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : true;
        $validated['is_featured'] = $request->boolean('is_featured', false);
        $validated['show_in_homepage_slider'] = $request->has('show_in_homepage_slider')
            ? $request->boolean('show_in_homepage_slider')
            : true;

        Category::create($validated);

        return back()->with('success', "Category '{$validated['name']}' created.");
    }

    public function edit(Category $category)
    {
        $excludedIds = array_merge([$category->id], $this->getDescendantIds($category));
        $parentCategories = Category::whereNotIn('id', $excludedIds)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('admin.categories.edit', compact('category', 'parentCategories'));
    }

    public function update(Request $request, Category $category)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'slug' => 'nullable|string|max:120',
            'parent_id' => 'nullable|exists:categories,id',
            'gender' => 'required|in:men,women,unisex,all',
            'description' => 'nullable|string|max:500',
            'image' => 'nullable|url',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
            'is_featured' => 'nullable|boolean',
            'show_in_homepage_slider' => 'nullable|boolean',
            'seo_title' => 'nullable|string|max:150',
            'seo_description' => 'nullable|string|max:300',
        ]);

        $parentId = ! empty($validated['parent_id']) ? (int) $validated['parent_id'] : null;
        if ($this->wouldCreateCycle($category, $parentId)) {
            throw ValidationException::withMessages([
                'parent_id' => ['A category cannot be its own parent or a child of one of its descendants.'],
            ]);
        }

        $validated['parent_id'] = $parentId;
        $validated['slug'] = $this->resolveUniqueSlug($validated['slug'] ?? null, $validated['name'], $category->id);
        $validated['sort_order'] = $validated['sort_order'] ?? ($category->sort_order ?? 0);
        $validated['is_active'] = $request->boolean('is_active');
        $validated['is_featured'] = $request->boolean('is_featured');
        $validated['show_in_homepage_slider'] = $request->boolean('show_in_homepage_slider');

        $category->update($validated);

        return redirect()
            ->route('admin.categories')
            ->with('success', "Category '{$category->name}' updated.");
    }

    public function destroy(Category $category)
    {
        if ($category->products()->exists() || $category->associatedProducts()->exists()) {
            return back()->with('error', "Cannot delete category '{$category->name}' because it still has associated products.");
        }

        if ($category->children()->exists()) {
            return back()->with('error', "Cannot delete category '{$category->name}' while it has subcategories.");
        }

        $name = $category->name;
        $category->delete();

        return back()->with('success', "Category '{$name}' removed.");
    }

    /**
     * Validate an explicitly supplied slug for uniqueness, or auto-generate a unique slug from name.
     */
    public function resolveUniqueSlug(?string $suppliedSlug, string $fallbackName, ?int $ignoreCategoryId = null): string
    {
        $trimmed = $suppliedSlug !== null ? trim($suppliedSlug) : '';

        if ($trimmed !== '') {
            $normalized = Str::slug($trimmed);
            if ($normalized === '') {
                throw ValidationException::withMessages([
                    'slug' => ['The slug must contain at least one alphanumeric character.'],
                ]);
            }

            $exists = Category::where('slug', $normalized)
                ->when($ignoreCategoryId !== null, fn ($q) => $q->where('id', '!=', $ignoreCategoryId))
                ->exists();

            if ($exists) {
                throw ValidationException::withMessages([
                    'slug' => ["The slug '{$normalized}' is already in use by another category."],
                ]);
            }

            return $normalized;
        }

        $base = Str::slug($fallbackName) ?: 'category';
        $candidate = $base;
        $suffix = 2;

        while (
            Category::where('slug', $candidate)
                ->when($ignoreCategoryId !== null, fn ($q) => $q->where('id', '!=', $ignoreCategoryId))
                ->exists()
        ) {
            $candidate = "{$base}-{$suffix}";
            $suffix++;
        }

        return $candidate;
    }

    /**
     * Detect direct self-parenting or circular ancestor chains.
     */
    public function wouldCreateCycle(Category $category, ?int $targetParentId): bool
    {
        if ($targetParentId === null) {
            return false;
        }

        if ((int) $category->id === $targetParentId) {
            return true;
        }

        $visited = [(int) $category->id];
        $currentId = $targetParentId;

        while ($currentId !== null) {
            if (in_array($currentId, $visited, true)) {
                return true;
            }
            $visited[] = $currentId;
            $parent = Category::find($currentId);
            $currentId = $parent?->parent_id ? (int) $parent->parent_id : null;
        }

        return false;
    }

    /**
     * Collect all descendant category IDs to exclude from parent dropdowns.
     *
     * @return array<int, int>
     */
    protected function getDescendantIds(Category $category): array
    {
        $descendants = [];
        $queue = [$category->id];

        while (! empty($queue)) {
            $childIds = Category::whereIn('parent_id', $queue)->pluck('id')->all();
            $newIds = array_values(array_diff($childIds, $descendants));
            if (empty($newIds)) {
                break;
            }
            $descendants = array_merge($descendants, $newIds);
            $queue = $newIds;
        }

        return $descendants;
    }
}

