@extends('admin.layouts.app')

@section('title', 'Manage Editorial Categories')
@section('page_title', 'Editorial Categories')

@section('content')
<div class="space-y-6 text-xs" x-data="categoryManagement()">

    <!-- Top Action Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200/80">
        <div class="flex items-center space-x-3">
            <a href="{{ route('admin.cms.blog') }}" class="w-9 h-9 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 flex items-center justify-center transition shadow-2xs">
                <i class="fa-solid fa-arrow-left text-xs"></i>
            </a>
            <div>
                <div class="flex items-center gap-1.5 text-[11px] text-slate-400 font-medium mb-0.5">
                    <span>CMS</span>
                    <span>/</span>
                    <a href="{{ route('admin.cms.blog') }}" class="hover:underline">Editorial</a>
                    <span>/</span>
                    <span class="text-slate-700 font-semibold">Categories</span>
                </div>
                <h1 class="text-xl font-black text-slate-900 tracking-tight">Editorial Categories</h1>
                <p class="text-slate-500 text-xs">Organize your styling guides and journal articles into hierarchical categories.</p>
            </div>
        </div>

        <div class="flex items-center space-x-2.5">
            <a href="{{ route('admin.cms.blog') }}" class="px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs flex items-center gap-2 shadow-2xs transition">
                <i class="fa-solid fa-newspaper text-xs"></i>
                <span>View Stories</span>
            </a>
        </div>
    </div>

    <!-- Main Grid: Categories Table (8 cols) / Add or Edit Form (4 cols) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- Left: Categories Listing Table (8 cols) -->
        <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-4 border-b border-slate-200/80 font-bold text-slate-900 flex justify-between items-center">
                <span>Categories</span>
                <span class="text-slate-500 font-normal">Total: {{ $categories->total() }}</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-slate-50/75 text-slate-500 font-bold uppercase tracking-wider text-[10px] border-b border-slate-200/80">
                        <tr>
                            <th class="px-4 py-3.5">Category</th>
                            <th class="px-4 py-3.5">Slug</th>
                            <th class="px-4 py-3.5">Parent</th>
                            <th class="px-4 py-3.5">Stories</th>
                            <th class="px-4 py-3.5">Status</th>
                            <th class="px-4 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($categories as $cat)
                        <tr class="hover:bg-slate-50/60 transition {{ $editCategory && $editCategory->id === $cat->id ? 'bg-blue-50/30' : '' }}">
                            <!-- Category Column -->
                            <td class="px-4 py-3.5 align-middle">
                                <div class="flex items-center space-x-3">
                                    @if($cat->image)
                                    <img src="{{ $cat->image }}" class="w-10 h-10 rounded-lg object-cover bg-slate-100 border border-slate-200 shrink-0">
                                    @else
                                    <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center font-bold text-xs shrink-0">
                                        <i class="fa-solid fa-folder"></i>
                                    </div>
                                    @endif
                                    <div>
                                        <div class="font-bold text-slate-900 text-xs">{{ $cat->name }}</div>
                                        @if($cat->description)
                                        <div class="text-[11px] text-slate-400 line-clamp-1 mt-0.5">{{ $cat->description }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            <!-- Slug Column -->
                            <td class="px-4 py-3.5 font-mono text-slate-500 align-middle">
                                /{{ $cat->slug }}
                            </td>

                            <!-- Parent Category -->
                            <td class="px-4 py-3.5 align-middle">
                                @if($cat->parent)
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-700">
                                    {{ $cat->parent->name }}
                                </span>
                                @else
                                <span class="text-slate-400 text-[11px]">Top-level</span>
                                @endif
                            </td>

                            <!-- Stories Count -->
                            <td class="px-4 py-3.5 align-middle">
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-100">
                                    {{ $cat->posts_count }} stories
                                </span>
                            </td>

                            <!-- Status -->
                            <td class="px-4 py-3.5 align-middle">
                                @if($cat->is_active)
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Active</span>
                                @else
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">Inactive</span>
                                @endif
                            </td>

                            <!-- Actions -->
                            <td class="px-4 py-3.5 text-right align-middle">
                                <div class="flex items-center justify-end space-x-1.5">
                                    <a href="{{ route('admin.cms.blog.categories', ['edit' => $cat->id]) }}"
                                       class="w-7 h-7 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 flex items-center justify-center transition"
                                       title="Edit Category">
                                        <i class="fa-solid fa-pen text-[10px]"></i>
                                    </a>

                                    <form action="{{ route('admin.cms.blog.categories.destroy', $cat->id) }}" method="POST" class="inline" onsubmit="return confirm('Delete category \'{{ addslashes($cat->name) }}\'?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="w-7 h-7 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 flex items-center justify-center transition" title="Delete Category">
                                            <i class="fa-solid fa-trash text-[10px]"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-4 py-12 text-center text-slate-400">No categories found. Create one using the form.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($categories->hasPages())
            <div class="p-3 border-t border-slate-200">
                {{ $categories->links() }}
            </div>
            @endif
        </div>

        <!-- Right: Add / Edit Category Form (4 cols) -->
        <div class="lg:col-span-4 bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs self-start sticky top-6 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <h3 class="font-bold text-slate-900 text-sm">
                        {{ $editCategory ? 'Edit Category' : 'Add New Category' }}
                    </h3>
                    <p class="text-[11px] text-slate-400 mt-0.5">
                        {{ $editCategory ? 'Update category name, slug and hierarchy' : 'Create a category for styling guides' }}
                    </p>
                </div>
                @if($editCategory)
                <a href="{{ route('admin.cms.blog.categories') }}" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold text-[10px]">
                    Cancel Edit
                </a>
                @endif
            </div>

            <form action="{{ $editCategory ? route('admin.cms.blog.categories.update', $editCategory->id) : route('admin.cms.blog.categories.store') }}" method="POST" class="space-y-4">
                @csrf
                @if($editCategory)
                @method('PUT')
                @endif

                <!-- Name -->
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Category Name *</label>
                    <input
                        type="text"
                        name="name"
                        required
                        x-model="catName"
                        @input="handleNameChange"
                        placeholder="e.g. Wardrobe Foundations"
                        class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-1 focus:ring-blue-600 focus:outline-none">
                </div>

                <!-- Slug -->
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">URL Slug</label>
                    <input
                        type="text"
                        name="slug"
                        x-model="catSlug"
                        placeholder="wardrobe-foundations"
                        class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-mono focus:ring-1 focus:ring-blue-600 focus:outline-none">
                </div>

                <!-- Parent Category -->
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Parent Category</label>
                    <select name="parent_id" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-1 focus:ring-blue-600 focus:outline-none bg-white">
                        <option value="">None (Top-Level Category)</option>
                        @foreach($parentCategories as $parent)
                            @if(!$editCategory || $editCategory->id !== $parent->id)
                            <option value="{{ $parent->id }}" {{ ($editCategory && $editCategory->parent_id == $parent->id) ? 'selected' : '' }}>
                                {{ $parent->name }}
                            </option>
                            @endif
                        @endforeach
                    </select>
                </div>

                <!-- Description -->
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Description</label>
                    <textarea
                        name="description"
                        rows="2"
                        placeholder="Short summary of this editorial collection..."
                        class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-1 focus:ring-blue-600 focus:outline-none">{{ $editCategory ? $editCategory->description : old('description') }}</textarea>
                </div>

                <!-- Image URL -->
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Category Image URL</label>
                    <input
                        type="url"
                        name="image"
                        value="{{ $editCategory ? $editCategory->image : old('image') }}"
                        placeholder="https://images.unsplash.com/..."
                        class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-1 focus:ring-blue-600 focus:outline-none">
                </div>

                <!-- Active Toggle -->
                <div class="pt-1">
                    <label class="flex items-center space-x-2 cursor-pointer">
                        <input
                            type="checkbox"
                            name="is_active"
                            value="1"
                            {{ (!$editCategory) || ($editCategory && $editCategory->is_active) ? 'checked' : '' }}
                            class="rounded border-slate-300 text-blue-600 focus:ring-0">
                        <span class="font-semibold text-slate-700">Category Active</span>
                    </label>
                </div>

                <button type="submit" class="w-full py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-xl text-xs transition shadow-xs">
                    {{ $editCategory ? 'Save Category Changes' : 'Create Category' }}
                </button>
            </form>
        </div>

    </div>

</div>

<script>
function categoryManagement() {
    return {
        catName: '{{ $editCategory ? addslashes($editCategory->name) : old('name', '') }}',
        catSlug: '{{ $editCategory ? addslashes($editCategory->slug) : old('slug', '') }}',

        handleNameChange() {
            @if(!$editCategory)
            this.catSlug = this.catName.toLowerCase().trim()
                .replace(/\s+/g, '-')
                .replace(/[^\w\-]+/g, '')
                .replace(/\-\-+/g, '-');
            @endif
        }
    };
}
</script>
@endsection
