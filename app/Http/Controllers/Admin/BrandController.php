<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BrandController extends Controller
{
    public function index()
    {
        $brands = Brand::withCount('products')->paginate(15);
        return view('admin.brands.index', compact('brands'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:brands,name',
            'slug' => 'nullable|string|max:120',
            'description' => 'nullable|string|max:500',
            'website' => 'nullable|url|max:255',
            'logo' => 'nullable|url|max:500',
            'logo_file' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048',
            'is_active' => 'nullable|boolean',
        ]);

        $data = [
            'name' => $validated['name'],
            'slug' => $this->resolveUniqueSlug($validated['slug'] ?? null, $validated['name']),
            'description' => $validated['description'] ?? null,
            'website' => $validated['website'] ?? null,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ];

        if ($request->hasFile('logo_file')) {
            $data['logo'] = $this->storeLogoFile($request->file('logo_file'));
        } elseif (! empty($validated['logo'])) {
            $data['logo'] = $validated['logo'];
        }

        Brand::create($data);

        return back()->with('success', "Brand '{$validated['name']}' added.");
    }

    public function edit(Brand $brand)
    {
        $brand->loadCount('products');
        return view('admin.brands.edit', compact('brand'));
    }

    public function update(Request $request, Brand $brand)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('brands', 'name')->ignore($brand->id)],
            'slug' => 'nullable|string|max:120',
            'description' => 'nullable|string|max:500',
            'website' => 'nullable|url|max:255',
            'logo' => 'nullable|url|max:500',
            'logo_file' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048',
            'remove_logo' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ]);

        $data = [
            'name' => $validated['name'],
            'slug' => $this->resolveUniqueSlug($validated['slug'] ?? null, $validated['name'], $brand->id),
            'description' => $validated['description'] ?? null,
            'website' => $validated['website'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ];

        if ($request->hasFile('logo_file')) {
            $data['logo'] = $this->storeLogoFile($request->file('logo_file'));
        } elseif ($request->boolean('remove_logo')) {
            $data['logo'] = null;
        } elseif (! empty($validated['logo'])) {
            $data['logo'] = $validated['logo'];
        } else {
            $data['logo'] = $brand->logo;
        }

        $brand->update($data);

        return redirect()
            ->route('admin.brands')
            ->with('success', "Brand '{$brand->name}' updated.");
    }

    public function destroy(Brand $brand)
    {
        if ($brand->products()->exists()) {
            return back()->with('error', "Cannot delete brand '{$brand->name}' because it still has associated products.");
        }

        $name = $brand->name;
        $brand->delete();

        return back()->with('success', "Brand '{$name}' deleted.");
    }

    public function resolveUniqueSlug(?string $suppliedSlug, string $fallbackName, ?int $ignoreBrandId = null): string
    {
        $trimmed = $suppliedSlug !== null ? trim($suppliedSlug) : '';

        if ($trimmed !== '') {
            $normalized = Str::slug($trimmed);
            if ($normalized === '') {
                throw ValidationException::withMessages([
                    'slug' => ['The slug must contain at least one alphanumeric character.'],
                ]);
            }

            $exists = Brand::where('slug', $normalized)
                ->when($ignoreBrandId !== null, fn ($q) => $q->where('id', '!=', $ignoreBrandId))
                ->exists();

            if ($exists) {
                throw ValidationException::withMessages([
                    'slug' => ["The slug '{$normalized}' is already in use by another brand."],
                ]);
            }

            return $normalized;
        }

        $base = Str::slug($fallbackName) ?: 'brand';
        $candidate = $base;
        $suffix = 2;

        while (
            Brand::where('slug', $candidate)
                ->when($ignoreBrandId !== null, fn ($q) => $q->where('id', '!=', $ignoreBrandId))
                ->exists()
        ) {
            $candidate = "{$base}-{$suffix}";
            $suffix++;
        }

        return $candidate;
    }

    protected function storeLogoFile(UploadedFile $file): string
    {
        if (! Storage::disk('public')->exists('brands')) {
            Storage::disk('public')->makeDirectory('brands');
        }

        $ext = $file->getClientOriginalExtension() ?: 'png';
        $filename = Str::uuid()->toString() . '.' . strtolower($ext);
        $path = $file->storeAs('brands', $filename, 'public');

        return asset('storage/' . $path);
    }
}

