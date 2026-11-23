<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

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
            'parent_id' => 'nullable|exists:categories,id',
            'gender' => 'required|in:men,women,unisex,all',
            'description' => 'nullable|string|max:500',
            'image' => 'nullable|url',
            'show_in_homepage_slider' => 'nullable|boolean',
        ]);

        $validated['slug'] = Str::slug($validated['name']);
        $validated['show_in_homepage_slider'] = $request->has('show_in_homepage_slider') 
            ? $request->boolean('show_in_homepage_slider') 
            : true;

        Category::create($validated);

        return back()->with('success', "Category '{$validated['name']}' created.");
    }

    public function destroy(Category $category)
    {
        $name = $category->name;
        $category->delete();

        return back()->with('success', "Category '{$name}' removed.");
    }
}

