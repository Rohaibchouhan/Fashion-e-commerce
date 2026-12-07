@extends('admin.layouts.app')

@section('title', 'Edit Category: ' . $category->name)
@section('page_title', 'Edit Category: ' . $category->name)

@section('content')
<div class="max-w-3xl space-y-6 text-xs">
    <div class="flex items-center justify-between">
        <a href="{{ route('admin.categories') }}" class="text-slate-500 hover:text-slate-900 font-semibold">
            &larr; Back to Categories
        </a>
        <span class="font-mono text-[11px] text-slate-400">ID #{{ $category->id }}</span>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 space-y-5">
        @if($errors->any())
        <div class="p-3.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 space-y-1">
            <div class="font-bold">Please fix the following validation errors:</div>
            @foreach($errors->all() as $error)
            <div>&bull; {{ $error }}</div>
            @endforeach
        </div>
        @endif

        <form action="{{ route('admin.categories.update', $category->id) }}" method="POST" class="space-y-4" onsubmit="this.querySelector('button[type=submit]').disabled=true;">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Category Name *</label>
                    <input type="text" name="name" value="{{ old('name', $category->name) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-slate-950">
                    @error('name')
                    <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">URL Slug</label>
                    <input type="text" name="slug" value="{{ old('slug', $category->slug) }}" placeholder="Auto-generated from name if blank" class="w-full px-3 py-2 rounded-lg border border-slate-300 font-mono text-[11px] focus:outline-none focus:ring-1 focus:ring-slate-950">
                    <p class="text-[11px] text-slate-400 mt-1">Must be unique across all categories. Leave as-is to retain current slug.</p>
                    @error('slug')
                    <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Parent Category</label>
                    <select name="parent_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-slate-950">
                        <option value="">None (Top-Level Category)</option>
                        @foreach($parentCategories as $parent)
                        <option value="{{ $parent->id }}" {{ (string) old('parent_id', $category->parent_id) === (string) $parent->id ? 'selected' : '' }}>
                            {{ $parent->name }}
                        </option>
                        @endforeach
                    </select>
                    @error('parent_id')
                    <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Gender Segment *</label>
                    <select name="gender" required class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-slate-950">
                        @foreach(['all' => 'All / Universal', 'men' => 'Men', 'women' => 'Women', 'unisex' => 'Unisex'] as $val => $label)
                        <option value="{{ $val }}" {{ old('gender', $category->gender) === $val ? 'selected' : '' }}>
                            {{ $label }}
                        </option>
                        @endforeach
                    </select>
                    @error('gender')
                    <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Sort Order</label>
                    <input type="number" name="sort_order" min="0" value="{{ old('sort_order', $category->sort_order ?? 0) }}" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-slate-950">
                    @error('sort_order')
                    <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Cover Image URL</label>
                <input type="url" name="image" value="{{ old('image', $category->image) }}" placeholder="https://images.unsplash.com/..." class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-slate-950">
                @error('image')
                <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Short Description</label>
                <textarea name="description" rows="3" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-slate-950">{{ old('description', $category->description) }}</textarea>
                @error('description')
                <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">SEO Title</label>
                    <input type="text" name="seo_title" value="{{ old('seo_title', $category->seo_title) }}" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-slate-950">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">SEO Description</label>
                    <input type="text" name="seo_description" value="{{ old('seo_description', $category->seo_description) }}" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-slate-950">
                </div>
            </div>

            <div class="pt-2 flex flex-wrap gap-6 border-t border-slate-100">
                <label class="inline-flex items-center gap-2 cursor-pointer select-none pt-2">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $category->is_active ?? true) ? 'checked' : '' }} class="w-4 h-4 text-slate-950 rounded border-slate-300 focus:ring-slate-950">
                    <span class="font-semibold text-slate-700">Active Category</span>
                </label>

                <label class="inline-flex items-center gap-2 cursor-pointer select-none pt-2">
                    <input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $category->is_featured) ? 'checked' : '' }} class="w-4 h-4 text-slate-950 rounded border-slate-300 focus:ring-slate-950">
                    <span class="font-semibold text-slate-700">Featured Category</span>
                </label>

                <label class="inline-flex items-center gap-2 cursor-pointer select-none pt-2">
                    <input type="checkbox" name="show_in_homepage_slider" value="1" {{ old('show_in_homepage_slider', $category->show_in_homepage_slider) ? 'checked' : '' }} class="w-4 h-4 text-slate-950 rounded border-slate-300 focus:ring-slate-950">
                    <span class="font-semibold text-slate-700">Show in Homepage Slider</span>
                </label>
            </div>

            <div class="pt-4 flex items-center justify-end gap-3 border-t border-slate-100">
                <a href="{{ route('admin.categories') }}" class="px-4 py-2 border border-slate-300 rounded-lg font-semibold text-slate-700 hover:bg-slate-50">
                    Cancel
                </a>
                <button type="submit" class="px-5 py-2 bg-slate-950 hover:bg-slate-800 text-white font-semibold rounded-lg transition shadow-sm cursor-pointer">
                    Save Category Changes
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
