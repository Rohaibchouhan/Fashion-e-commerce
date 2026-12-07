@extends('admin.layouts.app')

@section('title', 'Manage Editorial Tags')
@section('page_title', 'Editorial Tags')

@section('content')
<div class="space-y-6 text-xs" x-data="tagManagement()">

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
                    <span class="text-slate-700 font-semibold">Tags</span>
                </div>
                <h1 class="text-xl font-black text-slate-900 tracking-tight">Editorial Tags</h1>
                <p class="text-slate-500 text-xs">Group related styling guides and journal stories by topic, style, and fabric.</p>
            </div>
        </div>

        <div class="flex items-center space-x-2.5">
            <a href="{{ route('admin.cms.blog') }}" class="px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs flex items-center gap-2 shadow-2xs transition">
                <i class="fa-solid fa-newspaper text-xs"></i>
                <span>View Stories</span>
            </a>
        </div>
    </div>

    <!-- Main Grid: Tags Table (8 cols) / Add or Edit Form (4 cols) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- Left: Tags Listing Table (8 cols) -->
        <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-4 border-b border-slate-200/80 font-bold text-slate-900 flex flex-wrap justify-between items-center gap-2">
                <span>All Tags</span>
                <div class="flex items-center space-x-2">
                    <form action="{{ route('admin.cms.blog.tags') }}" method="GET" class="flex items-center space-x-2">
                        <input
                            type="text"
                            name="search"
                            value="{{ request('search') }}"
                            placeholder="Search tags..."
                            class="px-2.5 py-1 rounded-lg border border-slate-200 text-xs focus:ring-1 focus:ring-blue-600 focus:outline-none">
                        <button type="submit" class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-lg text-xs">
                            Search
                        </button>
                    </form>
                    <span class="text-slate-500 font-normal">Total: {{ $tags->total() }}</span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-slate-50/75 text-slate-500 font-bold uppercase tracking-wider text-[10px] border-b border-slate-200/80">
                        <tr>
                            <th class="px-4 py-3.5">Tag</th>
                            <th class="px-4 py-3.5">Slug</th>
                            <th class="px-4 py-3.5">Description</th>
                            <th class="px-4 py-3.5">Assigned Stories</th>
                            <th class="px-4 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($tags as $t)
                        <tr class="hover:bg-slate-50/60 transition {{ $editTag && $editTag->id === $t->id ? 'bg-indigo-50/30' : '' }}">
                            <!-- Tag Name -->
                            <td class="px-4 py-3.5 align-middle">
                                <div class="flex items-center space-x-2">
                                    <span class="w-6 h-6 rounded-md bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold text-xs">#</span>
                                    <span class="font-bold text-slate-900 text-xs">{{ $t->name }}</span>
                                </div>
                            </td>

                            <!-- Slug -->
                            <td class="px-4 py-3.5 font-mono text-slate-500 align-middle">
                                /{{ $t->slug }}
                            </td>

                            <!-- Description -->
                            <td class="px-4 py-3.5 text-slate-500 align-middle">
                                {{ $t->description ?: '—' }}
                            </td>

                            <!-- Stories Count -->
                            <td class="px-4 py-3.5 align-middle">
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-100">
                                    {{ $t->posts_count }} stories
                                </span>
                            </td>

                            <!-- Actions -->
                            <td class="px-4 py-3.5 text-right align-middle">
                                <div class="flex items-center justify-end space-x-1.5">
                                    <a href="{{ route('admin.cms.blog.tags', ['edit' => $t->id]) }}"
                                       class="w-7 h-7 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 flex items-center justify-center transition"
                                       title="Edit Tag">
                                        <i class="fa-solid fa-pen text-[10px]"></i>
                                    </a>

                                    <form action="{{ route('admin.cms.blog.tags.destroy', $t->id) }}" method="POST" class="inline" onsubmit="return confirm('Delete tag \'#{{ addslashes($t->name) }}\'?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="w-7 h-7 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 flex items-center justify-center transition" title="Delete Tag">
                                            <i class="fa-solid fa-trash text-[10px]"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-4 py-12 text-center text-slate-400">No tags found. Add tags using the form.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($tags->hasPages())
            <div class="p-3 border-t border-slate-200">
                {{ $tags->links() }}
            </div>
            @endif
        </div>

        <!-- Right: Add / Edit Tag Form (4 cols) -->
        <div class="lg:col-span-4 bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs self-start sticky top-6 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <h3 class="font-bold text-slate-900 text-sm">
                        {{ $editTag ? 'Edit Tag' : 'Add New Tag' }}
                    </h3>
                    <p class="text-[11px] text-slate-400 mt-0.5">
                        {{ $editTag ? 'Update tag name and slug' : 'Create taxonomy tag for styling guides' }}
                    </p>
                </div>
                @if($editTag)
                <a href="{{ route('admin.cms.blog.tags') }}" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold text-[10px]">
                    Cancel Edit
                </a>
                @endif
            </div>

            <form action="{{ $editTag ? route('admin.cms.blog.tags.update', $editTag->id) : route('admin.cms.blog.tags.store') }}" method="POST" class="space-y-4">
                @csrf
                @if($editTag)
                @method('PUT')
                @endif

                <!-- Tag Name -->
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Tag Name *</label>
                    <input
                        type="text"
                        name="name"
                        required
                        x-model="tagName"
                        @input="handleNameChange"
                        placeholder="e.g. Minimalist"
                        class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-1 focus:ring-blue-600 focus:outline-none">
                </div>

                <!-- Slug -->
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">URL Slug</label>
                    <input
                        type="text"
                        name="slug"
                        x-model="tagSlug"
                        placeholder="minimalist"
                        class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-mono focus:ring-1 focus:ring-blue-600 focus:outline-none">
                </div>

                <!-- Description -->
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Description</label>
                    <textarea
                        name="description"
                        rows="3"
                        placeholder="Optional context for this tag..."
                        class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-1 focus:ring-blue-600 focus:outline-none">{{ $editTag ? $editTag->description : old('description') }}</textarea>
                </div>

                <button type="submit" class="w-full py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-xl text-xs transition shadow-xs">
                    {{ $editTag ? 'Save Tag Changes' : 'Create Tag' }}
                </button>
            </form>
        </div>

    </div>

</div>

<script>
function tagManagement() {
    return {
        tagName: '{{ $editTag ? addslashes($editTag->name) : old('name', '') }}',
        tagSlug: '{{ $editTag ? addslashes($editTag->slug) : old('slug', '') }}',

        handleNameChange() {
            @if(!$editTag)
            this.tagSlug = this.tagName.toLowerCase().trim()
                .replace(/\s+/g, '-')
                .replace(/[^\w\-]+/g, '')
                .replace(/\-\-+/g, '-');
            @endif
        }
    };
}
</script>
@endsection
