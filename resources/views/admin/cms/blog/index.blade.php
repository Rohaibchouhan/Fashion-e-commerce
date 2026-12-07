@extends('admin.layouts.app')

@section('title', 'Editorial Stories & Styling Guides')
@section('page_title', 'Editorial Stories & Styling Guides')

@section('content')
<div x-data="editorialStoriesListing()" class="space-y-6 text-xs">

    <!-- Top Breadcrumb & Actions Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-1.5 text-[11px] text-slate-400 font-medium mb-1">
                <i class="fa-solid fa-house text-[10px]"></i>
                <span>CMS</span>
                <span>/</span>
                <span class="text-slate-700 font-semibold">Editorial</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">Editorial Stories & Styling Guides</h1>
            <p class="text-slate-500 text-xs mt-0.5">Manage your fashion blog posts, styling guides and editorial content.</p>
        </div>

        <div class="flex items-center space-x-2.5">
            <a href="http://localhost:3000/blog" target="_blank" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs flex items-center gap-2 shadow-xs transition">
                <i class="fa-solid fa-arrow-up-right-from-square text-[11px]"></i>
                <span>View Store</span>
            </a>
            <a href="{{ route('admin.cms.blog.create') }}" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs flex items-center gap-2 shadow-sm transition">
                <i class="fa-solid fa-plus text-[11px]"></i>
                <span>Add Post</span>
            </a>
        </div>
    </div>

    <!-- 4 Statistics Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Total Stories -->
        <a href="{{ route('admin.cms.blog') }}" class="bg-white p-5 rounded-2xl border {{ !request('status') || request('status') === 'all' ? 'border-blue-500 ring-1 ring-blue-500/20' : 'border-slate-200/80' }} shadow-xs hover:border-slate-300 transition flex items-start justify-between">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Stories</span>
                <div class="text-2xl font-black text-slate-900 mt-1">{{ $totalCount }}</div>
                <div class="text-[11px] text-slate-400 mt-0.5">All editorial pieces</div>
            </div>
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-sm shrink-0">
                <i class="fa-solid fa-file-lines"></i>
            </div>
        </a>

        <!-- Published -->
        <a href="{{ route('admin.cms.blog', array_merge(request()->except('page'), ['status' => 'published'])) }}" class="bg-white p-5 rounded-2xl border {{ request('status') === 'published' ? 'border-emerald-500 ring-1 ring-emerald-500/20' : 'border-slate-200/80' }} shadow-xs hover:border-emerald-300 transition flex items-start justify-between">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Published</span>
                <div class="text-2xl font-black text-slate-900 mt-1">{{ $publishedCount }}</div>
                <div class="text-[11px] text-slate-400 mt-0.5">Live on website</div>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-sm shrink-0">
                <i class="fa-solid fa-circle-check"></i>
            </div>
        </a>

        <!-- Drafts -->
        <a href="{{ route('admin.cms.blog', array_merge(request()->except('page'), ['status' => 'draft'])) }}" class="bg-white p-5 rounded-2xl border {{ request('status') === 'draft' ? 'border-amber-500 ring-1 ring-amber-500/20' : 'border-slate-200/80' }} shadow-xs hover:border-amber-300 transition flex items-start justify-between">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Drafts</span>
                <div class="text-2xl font-black text-slate-900 mt-1">{{ $draftCount }}</div>
                <div class="text-[11px] text-slate-400 mt-0.5">Private & unpublished</div>
            </div>
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-sm shrink-0">
                <i class="fa-solid fa-pen"></i>
            </div>
        </a>

        <!-- Scheduled -->
        <a href="{{ route('admin.cms.blog', array_merge(request()->except('page'), ['status' => 'scheduled'])) }}" class="bg-white p-5 rounded-2xl border {{ request('status') === 'scheduled' ? 'border-purple-500 ring-1 ring-purple-500/20' : 'border-slate-200/80' }} shadow-xs hover:border-purple-300 transition flex items-start justify-between">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Scheduled</span>
                <div class="text-2xl font-black text-slate-900 mt-1">{{ $scheduledCount }}</div>
                <div class="text-[11px] text-slate-400 mt-0.5">Auto-publish later</div>
            </div>
            <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-sm shrink-0">
                <i class="fa-solid fa-clock"></i>
            </div>
        </a>
    </div>

    <!-- Search & Filters Toolbar -->
    <div class="bg-white p-3 rounded-2xl border border-slate-200/80 shadow-xs">
        <form action="{{ route('admin.cms.blog') }}" method="GET" class="flex flex-col lg:flex-row items-center gap-3">
            <!-- Search Input -->
            <div class="relative flex-1 w-full">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-3 text-slate-400 text-xs"></i>
                <input
                    type="text"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Search by title, tags or author..."
                    class="w-full pl-9 pr-4 py-2 rounded-xl border border-slate-200 text-xs bg-slate-50/50 focus:bg-white focus:ring-1 focus:ring-blue-600 focus:outline-none transition">
            </div>

            <div class="flex flex-wrap sm:flex-nowrap items-center gap-2.5 w-full lg:w-auto">
                <!-- Category Filter -->
                <select name="category_id" class="px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white text-slate-700 focus:ring-1 focus:ring-blue-600 focus:outline-none">
                    <option value="all">All Categories</option>
                    @foreach($categories as $c)
                    <option value="{{ $c->id }}" {{ request('category_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>

                <!-- Status Filter -->
                <select name="status" class="px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white text-slate-700 focus:ring-1 focus:ring-blue-600 focus:outline-none">
                    <option value="all" {{ !request('status') || request('status') === 'all' ? 'selected' : '' }}>All Statuses</option>
                    <option value="published" {{ request('status') === 'published' ? 'selected' : '' }}>Published</option>
                    <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                    <option value="scheduled" {{ request('status') === 'scheduled' ? 'selected' : '' }}>Scheduled</option>
                    <option value="archived" {{ request('status') === 'archived' ? 'selected' : '' }}>Archived</option>
                </select>

                <!-- Tag Filter -->
                <select name="tag_id" class="px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white text-slate-700 focus:ring-1 focus:ring-blue-600 focus:outline-none">
                    <option value="all">All Tags</option>
                    @foreach($tags as $t)
                    <option value="{{ $t->id }}" {{ request('tag_id') == $t->id ? 'selected' : '' }}>#{{ $t->name }}</option>
                    @endforeach
                </select>

                <!-- Sort Filter -->
                <select name="sort" class="px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white text-slate-700 focus:ring-1 focus:ring-blue-600 focus:outline-none">
                    <option value="newest" {{ request('sort') === 'newest' ? 'selected' : '' }}>Sort by: Newest First</option>
                    <option value="oldest" {{ request('sort') === 'oldest' ? 'selected' : '' }}>Sort by: Oldest First</option>
                    <option value="most_viewed" {{ request('sort') === 'most_viewed' ? 'selected' : '' }}>Sort by: Most Viewed</option>
                    <option value="title_asc" {{ request('sort') === 'title_asc' ? 'selected' : '' }}>Sort by: Title A-Z</option>
                </select>

                <button type="submit" class="px-3.5 py-2 bg-slate-900 hover:bg-slate-800 text-white font-semibold rounded-xl text-xs transition shrink-0">
                    Filter
                </button>

                @if(request()->anyFilled(['search', 'category_id', 'status', 'tag_id', 'sort']))
                <a href="{{ route('admin.cms.blog') }}" class="px-2.5 py-2 text-slate-500 hover:text-slate-800 font-medium text-xs shrink-0">
                    Reset
                </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Floating Bulk Action Toolbar (appears when any checkbox is checked) -->
    <div x-show="selectedIds.length > 0" x-cloak class="p-3 bg-slate-900 text-white rounded-2xl flex flex-wrap items-center justify-between gap-3 shadow-lg">
        <div class="flex items-center space-x-2 font-medium text-xs">
            <span class="w-6 h-6 rounded-full bg-blue-500 text-white flex items-center justify-center font-bold text-[11px]" x-text="selectedIds.length"></span>
            <span>story(s) selected</span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="submitBulk('publish')" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold flex items-center gap-1.5">
                <i class="fa-solid fa-circle-check text-[11px]"></i> Publish
            </button>
            <button type="button" @click="submitBulk('archive')" class="px-3 py-1.5 rounded-lg bg-slate-700 hover:bg-slate-600 text-white text-xs font-semibold flex items-center gap-1.5">
                <i class="fa-solid fa-box-archive text-[11px]"></i> Archive
            </button>
            <button type="button" @click="submitBulk('draft')" class="px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold flex items-center gap-1.5">
                <i class="fa-solid fa-pen text-[11px]"></i> Set Draft
            </button>
            <button type="button" @click="openBulkDeleteModal()" class="px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold flex items-center gap-1.5">
                <i class="fa-solid fa-trash text-[11px]"></i> Delete
            </button>
        </div>
    </div>

    <!-- Main Editorial Stories Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-slate-50/75 text-slate-500 font-bold uppercase tracking-wider text-[10px] border-b border-slate-200/80">
                    <tr>
                        <th class="px-4 py-3.5 w-10">
                            <input type="checkbox" @change="toggleSelectAll($event)" :checked="isAllSelected()" class="rounded border-slate-300 text-blue-600 focus:ring-0">
                        </th>
                        <th class="px-4 py-3.5">Article</th>
                        <th class="px-4 py-3.5">Category</th>
                        <th class="px-4 py-3.5">Tags</th>
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-4 py-3.5">Updated</th>
                        <th class="px-4 py-3.5">Views</th>
                        <th class="px-4 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($posts as $p)
                    <tr class="hover:bg-slate-50/60 transition">
                        <!-- Checkbox -->
                        <td class="px-4 py-3.5 align-middle">
                            <input type="checkbox" value="{{ $p->id }}" x-model="selectedIds" class="rounded border-slate-300 text-blue-600 focus:ring-0">
                        </td>

                        <!-- Article Column -->
                        <td class="px-4 py-3.5 align-middle">
                            <div class="flex items-center space-x-3 max-w-md">
                                <div class="relative shrink-0">
                                    @if($p->featured_image)
                                    <img src="{{ $p->featured_image }}" class="w-12 h-12 object-cover rounded-xl bg-slate-100 border border-slate-200 shadow-2xs">
                                    @else
                                    <div class="w-12 h-12 rounded-xl bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-400 font-bold text-xs">
                                        WD
                                    </div>
                                    @endif

                                    @if($p->is_featured)
                                    <span class="absolute -top-1.5 -right-1.5 w-4 h-4 rounded-full bg-amber-400 text-slate-950 flex items-center justify-center text-[8px] shadow-xs" title="Featured Story">
                                        <i class="fa-solid fa-star"></i>
                                    </span>
                                    @endif
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-1.5">
                                        <a href="{{ route('admin.cms.blog.edit', $p->id) }}" class="font-bold text-slate-900 hover:text-blue-600 transition line-clamp-1 text-xs">
                                            {{ $p->title }}
                                        </a>
                                        @if($p->is_featured)
                                        <span class="px-1.5 py-0.2 rounded text-[9px] font-bold bg-amber-100 text-amber-800 shrink-0">Featured</span>
                                        @endif
                                    </div>
                                    <div class="text-[11px] text-slate-400 font-normal mt-0.5">
                                        By {{ $p->author->name ?? 'Super Administrator' }} &bull; {{ $p->published_at ? $p->published_at->format('M d, Y') : $p->created_at->format('M d, Y') }}
                                    </div>
                                </div>
                            </div>
                        </td>

                        <!-- Category Column -->
                        <td class="px-4 py-3.5 align-middle">
                            <span class="inline-block px-3 py-1 rounded-full text-[11px] font-semibold bg-blue-50/70 text-blue-700 border border-blue-100">
                                {{ $p->category->name ?? 'Editorial' }}
                            </span>
                        </td>

                        <!-- Tags Column -->
                        <td class="px-4 py-3.5 align-middle">
                            <div class="flex flex-wrap items-center gap-1 max-w-[180px]">
                                @forelse($p->tags->take(2) as $tag)
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-medium bg-slate-100 text-slate-600">
                                    {{ $tag->name }}
                                </span>
                                @empty
                                <span class="text-slate-300 text-[11px]">—</span>
                                @endforelse

                                @if($p->tags->count() > 2)
                                <span class="px-1.5 py-0.5 rounded-md text-[9px] font-bold bg-slate-200/80 text-slate-600" title="{{ $p->tags->pluck('name')->implode(', ') }}">
                                    +{{ $p->tags->count() - 2 }}
                                </span>
                                @endif
                            </div>
                        </td>

                        <!-- Status Column -->
                        <td class="px-4 py-3.5 align-middle" x-data="{ openStatus: false }">
                            <div class="relative inline-block text-left">
                                <button
                                    @click="openStatus = !openStatus"
                                    type="button"
                                    class="group flex items-center space-x-1.5 px-3 py-1 rounded-full text-[11px] font-bold transition border
                                        @if($p->status === 'published') bg-emerald-50 text-emerald-800 border-emerald-200 hover:bg-emerald-100
                                        @elseif($p->status === 'draft') bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100
                                        @elseif($p->status === 'scheduled') bg-blue-50 text-blue-800 border-blue-200 hover:bg-blue-100
                                        @else bg-slate-100 text-slate-700 border-slate-200 hover:bg-slate-200 @endif">
                                    <span class="w-1.5 h-1.5 rounded-full
                                        @if($p->status === 'published') bg-emerald-500
                                        @elseif($p->status === 'draft') bg-amber-500
                                        @elseif($p->status === 'scheduled') bg-blue-500
                                        @else bg-slate-400 @endif"></span>
                                    <span class="capitalize">{{ $p->status }}</span>
                                    <i class="fa-solid fa-chevron-down text-[8px] opacity-60 group-hover:opacity-100"></i>
                                </button>

                                <!-- Dropdown Status Menu -->
                                <div x-show="openStatus" @click.away="openStatus = false" x-cloak class="absolute left-0 mt-1 w-36 rounded-xl bg-white border border-slate-200 shadow-xl py-1.5 z-30">
                                    <form action="{{ route('admin.cms.blog.status', $p->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" name="status" value="published" class="w-full text-left px-3 py-1.5 text-xs font-medium text-emerald-800 hover:bg-emerald-50 flex items-center space-x-2">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            <span>Published</span>
                                        </button>
                                        <button type="submit" name="status" value="draft" class="w-full text-left px-3 py-1.5 text-xs font-medium text-amber-800 hover:bg-amber-50 flex items-center space-x-2">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                            <span>Draft</span>
                                        </button>
                                        <button type="submit" name="status" value="archived" class="w-full text-left px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 flex items-center space-x-2">
                                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                            <span>Archived</span>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </td>

                        <!-- Updated Column -->
                        <td class="px-4 py-3.5 text-slate-500 align-middle">
                            {{ $p->updated_at ? $p->updated_at->format('M d, Y') : $p->created_at->format('M d, Y') }}
                        </td>

                        <!-- Views Column -->
                        <td class="px-4 py-3.5 font-mono text-slate-700 align-middle font-semibold">
                            @if($p->view_count >= 1000)
                                {{ number_format($p->view_count / 1000, 1) }}K
                            @else
                                {{ number_format($p->view_count) }}
                            @endif
                        </td>

                        <!-- Actions Column -->
                        <td class="px-4 py-3.5 text-right align-middle" x-data="{ openMore: false }">
                            <div class="flex items-center justify-end space-x-1.5">
                                <!-- Preview (Eye) -->
                                <a href="{{ route('admin.cms.blog.preview', $p->id) }}"
                                   class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition"
                                   title="Preview Article">
                                    <i class="fa-solid fa-eye text-[11px]"></i>
                                </a>

                                <!-- Edit (Pen) -->
                                <a href="{{ route('admin.cms.blog.edit', $p->id) }}"
                                   class="w-7 h-7 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 flex items-center justify-center transition"
                                   title="Edit Story">
                                    <i class="fa-solid fa-pen text-[11px]"></i>
                                </a>

                                <!-- Duplicate (Copy) -->
                                <form action="{{ route('admin.cms.blog.duplicate', $p->id) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit"
                                            class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center transition"
                                            title="Duplicate Story">
                                        <i class="fa-solid fa-copy text-[11px]"></i>
                                    </button>
                                </form>

                                <!-- More Actions (3 Dots Dropdown) -->
                                <div class="relative inline-block text-left">
                                    <button
                                        @click="openMore = !openMore"
                                        type="button"
                                        class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition"
                                        title="More Actions">
                                        <i class="fa-solid fa-ellipsis-vertical text-[11px]"></i>
                                    </button>

                                    <div x-show="openMore" @click.away="openMore = false" x-cloak class="absolute right-0 mt-1 w-36 rounded-xl bg-white border border-slate-200 shadow-xl py-1.5 z-30 text-left">
                                        <!-- Feature / Unfeature -->
                                        <form action="{{ route('admin.cms.blog.featured', $p->id) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="w-full px-3 py-1.5 text-xs text-slate-700 hover:bg-slate-50 flex items-center gap-2">
                                                <i class="fa-solid fa-star text-amber-500 text-[10px]"></i>
                                                <span>{{ $p->is_featured ? 'Unfeature' : 'Feature' }}</span>
                                            </button>
                                        </form>

                                        <!-- Archive / Restore -->
                                        <form action="{{ route('admin.cms.blog.status', $p->id) }}" method="POST">
                                            @csrf
                                            @if($p->status === 'archived')
                                            <button type="submit" name="status" value="published" class="w-full px-3 py-1.5 text-xs text-slate-700 hover:bg-slate-50 flex items-center gap-2">
                                                <i class="fa-solid fa-rotate-left text-[10px]"></i>
                                                <span>Restore</span>
                                            </button>
                                            @else
                                            <button type="submit" name="status" value="archived" class="w-full px-3 py-1.5 text-xs text-slate-700 hover:bg-slate-50 flex items-center gap-2">
                                                <i class="fa-solid fa-box-archive text-[10px]"></i>
                                                <span>Archive</span>
                                            </button>
                                            @endif
                                        </form>

                                        <div class="h-px bg-slate-100 my-1"></div>

                                        <!-- Delete with Confirmation Modal -->
                                        <button
                                            type="button"
                                            @click="confirmDelete({{ $p->id }}, '{{ addslashes($p->title) }}')"
                                            class="w-full px-3 py-1.5 text-xs text-rose-600 hover:bg-rose-50 flex items-center gap-2">
                                            <i class="fa-solid fa-trash text-[10px]"></i>
                                            <span>Delete</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-4 py-16 text-center text-slate-400">
                            <div class="max-w-xs mx-auto space-y-3">
                                <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto text-xl">
                                    <i class="fa-solid fa-newspaper"></i>
                                </div>
                                <p class="font-bold text-slate-700 text-sm">No editorial stories found</p>
                                <p class="text-xs text-slate-400">Try adjusting your filters or click "Add Post" to write a new styling guide.</p>
                                <a href="{{ route('admin.cms.blog.create') }}" class="inline-block mt-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-xl text-xs transition">
                                    Add New Story
                                </a>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination & Showing Counter -->
        <div class="p-4 border-t border-slate-200/80 flex flex-col sm:flex-row items-center justify-between gap-3">
            <div class="text-xs text-slate-500 font-medium">
                Showing {{ $posts->firstItem() ?? 0 }}-{{ $posts->lastItem() ?? 0 }} of {{ $posts->total() }} stories
            </div>
            <div>
                {{ $posts->links() }}
            </div>
        </div>
    </div>

    <!-- Bottom Navigation Cards (Manage Categories & Manage Tags) -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
        <!-- Manage Categories Card -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center justify-between hover:border-slate-300 transition">
            <div class="flex items-center space-x-3.5">
                <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-base shrink-0">
                    <i class="fa-solid fa-folder-open"></i>
                </div>
                <div>
                    <h3 class="font-bold text-slate-900 text-sm">Manage Categories</h3>
                    <p class="text-slate-400 text-xs mt-0.5">Organize your editorial categories</p>
                </div>
            </div>
            <a href="{{ route('admin.cms.blog.categories') }}" class="px-3.5 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 font-semibold text-slate-700 text-xs flex items-center gap-1.5 transition">
                <span>Manage Categories</span>
                <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </a>
        </div>

        <!-- Manage Tags Card -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center justify-between hover:border-slate-300 transition">
            <div class="flex items-center space-x-3.5">
                <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-base shrink-0">
                    <i class="fa-solid fa-tags"></i>
                </div>
                <div>
                    <h3 class="font-bold text-slate-900 text-sm">Manage Tags</h3>
                    <p class="text-slate-400 text-xs mt-0.5">Add and manage tags for your stories</p>
                </div>
            </div>
            <a href="{{ route('admin.cms.blog.tags') }}" class="px-3.5 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 font-semibold text-slate-700 text-xs flex items-center gap-1.5 transition">
                <span>Manage Tags</span>
                <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </a>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div x-show="deleteModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs transition-opacity" @click="deleteModalOpen = false"></div>
        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative w-full max-w-md rounded-2xl bg-white shadow-2xl border border-slate-200 p-6 text-slate-800 space-y-4">
                <div class="w-10 h-10 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center text-base">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-900">Delete Story Confirmation</h3>
                    <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                        Are you sure you want to permanently delete the story <strong class="text-slate-900" x-text="deleteStoryTitle"></strong>? This action cannot be undone.
                    </p>
                </div>
                <div class="flex items-center justify-end space-x-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="deleteModalOpen = false" class="px-3.5 py-2 rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-50 font-semibold text-xs">
                        Cancel
                    </button>
                    <form :action="deleteActionUrl" method="POST" class="inline">
                        @csrf @method('DELETE')
                        <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs transition">
                            Delete Story
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Hidden Bulk Action Form -->
    <form id="bulkActionForm" action="{{ route('admin.cms.blog.bulk') }}" method="POST" class="hidden">
        @csrf
        <input type="hidden" name="action" id="bulkActionInput">
        <div id="bulkIdsContainer"></div>
    </form>

</div>

<script>
function editorialStoriesListing() {
    return {
        selectedIds: [],
        allIds: {{ json_encode($posts->pluck('id')) }},

        // Delete modal state
        deleteModalOpen: false,
        deleteStoryId: null,
        deleteStoryTitle: '',
        deleteActionUrl: '',

        toggleSelectAll(e) {
            if (e.target.checked) {
                this.selectedIds = [...this.allIds];
            } else {
                this.selectedIds = [];
            }
        },

        isAllSelected() {
            return this.allIds.length > 0 && this.selectedIds.length === this.allIds.length;
        },

        submitBulk(action) {
            if (this.selectedIds.length === 0) return;
            const form = document.getElementById('bulkActionForm');
            document.getElementById('bulkActionInput').value = action;
            const container = document.getElementById('bulkIdsContainer');
            container.innerHTML = '';
            this.selectedIds.forEach(id => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'ids[]';
                input.value = id;
                container.appendChild(input);
            });
            form.submit();
        },

        openBulkDeleteModal() {
            if (this.selectedIds.length === 0) return;
            if (confirm(`Are you sure you want to permanently delete ${this.selectedIds.length} selected stories?`)) {
                this.submitBulk('delete');
            }
        },

        confirmDelete(id, title) {
            this.deleteStoryId = id;
            this.deleteStoryTitle = title;
            this.deleteActionUrl = `/admin/cms/blog/${id}/delete`;
            this.deleteModalOpen = true;
        }
    };
}
</script>
@endsection
