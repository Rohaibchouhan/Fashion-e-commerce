@extends('admin.layouts.app')

@section('title', 'Content Management — WearDay Atelier')
@section('page_title', 'Content Management')

@push('styles')
<style>
    /* Stitch Palette overrides & adjustments */
    .bg-stitch-surface { background-color: #f9f9f9; }
    .bg-stitch-card { background-color: #ffffff; }
    .bg-stitch-low { background-color: #f3f3f3; }
    .bg-stitch-container { background-color: #eeeeee; }
    .bg-stitch-high { background-color: #e8e8e8; }
    .bg-stitch-highest { background-color: #e2e2e2; }
    .text-stitch-on-surface { color: #1a1c1c; }
    .text-stitch-variant { color: #444748; }
    .text-stitch-outline { color: #747878; }
    .border-stitch-outline { border-color: #e8e8e8; }
</style>
@endpush

@section('content')
<div class="space-y-6 max-w-[1600px] mx-auto w-full text-stitch-on-surface" x-data="cmsPagesManager('{{ $activeTab ?? 'pages' }}')">

    <!-- Top Action & Title Bar -->
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div class="space-y-1">
            <div class="flex items-center gap-2">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-stitch-variant">Editorial Directory</span>
                <span class="w-1 h-1 rounded-full bg-stitch-outline"></span>
                <span class="text-[11px] text-stitch-outline font-mono">v2.4 Core</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-stitch-on-surface">Content Management</h1>
            <p class="text-xs sm:text-sm text-stitch-variant max-w-xl leading-relaxed">
                Manage store brand architecture, legal disclosures, editorial statements, and operational customer FAQs.
            </p>
        </div>
        <div class="flex items-center gap-2.5 self-start md:self-end">
            <button type="button" @click="revisionsModal = true" class="inline-flex items-center gap-1.5 px-4 h-[38px] rounded-lg bg-stitch-low text-stitch-on-surface hover:bg-stitch-container transition-colors font-medium text-xs shadow-2xs">
                <span class="material-symbols-outlined text-[18px]">history</span>
                <span>Revisions History</span>
            </button>
            <template x-if="currentTab === 'pages'">
                <a href="{{ route('admin.cms.pages.create') }}" class="inline-flex items-center gap-1.5 px-4 h-[38px] rounded-lg bg-black text-white hover:bg-neutral-800 transition-all shadow-sm font-medium text-xs group">
                    <span class="material-symbols-outlined text-[18px] transition-transform group-hover:rotate-90">add</span>
                    <span>Add New Page</span>
                </a>
            </template>
            <template x-if="currentTab === 'faqs'">
                <a href="{{ route('admin.cms.faqs.create') }}" class="inline-flex items-center gap-1.5 px-4 h-[38px] rounded-lg bg-black text-white hover:bg-neutral-800 transition-all shadow-sm font-medium text-xs group">
                    <span class="material-symbols-outlined text-[18px] transition-transform group-hover:rotate-90">add</span>
                    <span>Add New FAQ</span>
                </a>
            </template>
            <template x-if="currentTab === 'footer'">
                <a href="{{ route('admin.cms.footer_links.create') }}" class="inline-flex items-center gap-1.5 px-4 h-[38px] rounded-lg bg-black text-white hover:bg-neutral-800 transition-all shadow-sm font-medium text-xs group">
                    <span class="material-symbols-outlined text-[18px] transition-transform group-hover:rotate-90">add</span>
                    <span>Add Footer Navigation Link</span>
                </a>
            </template>
        </div>
    </div>

    <!-- Sub-navigation Tabs & Live Store Host Quick Info -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-stitch-outline pb-px">
        <div class="flex items-center gap-6">
            <button type="button" 
                @click="currentTab = 'pages'"
                :class="currentTab === 'pages' ? 'text-stitch-on-surface font-semibold border-b-2 border-black pb-2.5' : 'text-stitch-variant hover:text-stitch-on-surface font-medium pb-2.5'"
                class="relative text-xs sm:text-sm flex items-center gap-2 transition-colors cursor-pointer">
                <span>Pages</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold"
                    :class="currentTab === 'pages' ? 'bg-stitch-highest text-stitch-on-surface' : 'bg-stitch-container text-stitch-variant'">
                    {{ $totalPages }}
                </span>
            </button>
            <button type="button" 
                @click="currentTab = 'faqs'"
                :class="currentTab === 'faqs' ? 'text-stitch-on-surface font-semibold border-b-2 border-black pb-2.5' : 'text-stitch-variant hover:text-stitch-on-surface font-medium pb-2.5'"
                class="relative text-xs sm:text-sm flex items-center gap-2 transition-colors cursor-pointer">
                <span>Customer FAQs</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold"
                    :class="currentTab === 'faqs' ? 'bg-stitch-highest text-stitch-on-surface' : 'bg-stitch-container text-stitch-variant'">
                    {{ $totalFaqs }}
                </span>
            </button>
            <button type="button" 
                @click="currentTab = 'footer'"
                :class="currentTab === 'footer' ? 'text-stitch-on-surface font-semibold border-b-2 border-black pb-2.5' : 'text-stitch-variant hover:text-stitch-on-surface font-medium pb-2.5'"
                class="relative text-xs sm:text-sm flex items-center gap-2 transition-colors cursor-pointer">
                <span>Footer Menu</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold"
                    :class="currentTab === 'footer' ? 'bg-stitch-highest text-stitch-on-surface' : 'bg-stitch-container text-stitch-variant'">
                    {{ $totalFooterLinks }}
                </span>
            </button>
        </div>
    </div>

    <!-- TAB 1: PAGES VIEW -->
    <div x-show="currentTab === 'pages'" class="space-y-6">

        <!-- Editorial Metrics Grid (Exact Stitch Bento Design) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Card 1: Total Pages -->
            <div class="relative overflow-hidden p-5 rounded-xl bg-white shadow-2xs border border-stitch-outline flex flex-col justify-between">
                <div class="flex items-center justify-between text-stitch-variant">
                    <span class="text-[11px] uppercase font-semibold tracking-wider">Total Published &amp; Staged</span>
                    <span class="material-symbols-outlined text-[20px] text-stitch-outline">description</span>
                </div>
                <div class="mt-4 flex items-baseline justify-between">
                    <span class="text-3xl font-bold tracking-tight text-stitch-on-surface font-mono">{{ sprintf('%02d', $totalPages) }}</span>
                    <span class="text-xs text-stitch-outline">Allocated pages</span>
                </div>
                <div class="mt-3 pt-2.5 border-t border-stitch-low flex items-center gap-1.5 text-stitch-variant text-xs">
                    <span class="w-1.5 h-1.5 rounded-full bg-stitch-on-surface"></span>
                    <span>100% indexed in dynamic sitemap</span>
                </div>
            </div>

            <!-- Card 2: Publicly Published -->
            <div class="relative overflow-hidden p-5 rounded-xl bg-white shadow-2xs border border-stitch-outline flex flex-col justify-between">
                <div class="flex items-center justify-between text-stitch-variant">
                    <span class="text-[11px] uppercase font-semibold tracking-wider">Publicly Published</span>
                    <span class="material-symbols-outlined text-[20px] text-emerald-600">verified</span>
                </div>
                <div class="mt-4 flex items-baseline justify-between">
                    <span class="text-3xl font-bold tracking-tight text-stitch-on-surface font-mono">{{ sprintf('%02d', $publishedPages) }}</span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-stitch-container text-stitch-variant text-[11px] font-semibold">
                        {{ $totalPages > 0 ? round(($publishedPages / $totalPages) * 100) : 0 }}% Active
                    </span>
                </div>
                <div class="mt-3 pt-2.5 border-t border-stitch-low flex items-center gap-1.5 text-emerald-700 text-xs">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    <span>Accessible to storefront traffic</span>
                </div>
            </div>

            <!-- Card 3: Staging & Drafts -->
            <div class="relative overflow-hidden p-5 rounded-xl bg-white shadow-2xs border border-stitch-outline flex flex-col justify-between">
                <div class="flex items-center justify-between text-stitch-variant">
                    <span class="text-[11px] uppercase font-semibold tracking-wider">Staging &amp; Drafts</span>
                    <span class="material-symbols-outlined text-[20px] text-amber-500">edit_note</span>
                </div>
                <div class="mt-4 flex items-baseline justify-between">
                    <span class="text-3xl font-bold tracking-tight text-stitch-on-surface font-mono">{{ sprintf('%02d', $draftPages) }}</span>
                    <span class="text-xs text-stitch-outline">Under review</span>
                </div>
                <div class="mt-3 pt-2.5 border-t border-stitch-low flex items-center gap-1.5 text-stitch-variant text-xs">
                    <span class="w-1.5 h-1.5 rounded-full bg-stitch-outline"></span>
                    <span>Private &amp; unpublished staging</span>
                </div>
            </div>

            <!-- Card 4: Recent Activity -->
            <div class="relative overflow-hidden p-5 rounded-xl bg-white shadow-2xs border border-stitch-outline flex flex-col justify-between">
                <div class="flex items-center justify-between text-stitch-variant">
                    <span class="text-[11px] uppercase font-semibold tracking-wider">Recent Activity</span>
                    <span class="material-symbols-outlined text-[20px] text-stitch-outline">update</span>
                </div>
                <div class="mt-4 flex items-baseline justify-between">
                    <span class="text-3xl font-bold tracking-tight text-stitch-on-surface font-mono">{{ sprintf('%02d', $recentUpdates) }}</span>
                    <span class="text-xs text-stitch-outline">This calendar week</span>
                </div>
                <div class="mt-3 pt-2.5 border-t border-stitch-low flex items-center gap-1 text-stitch-variant text-xs">
                    <span class="font-medium text-stitch-on-surface">Last update:</span>
                    <span class="text-stitch-outline truncate">{{ $pages->first()?->updated_at?->diffForHumans() ?? 'None' }}</span>
                </div>
            </div>
        </div>

        <!-- Search, Filter & Bulk Controls Panel (Unified Single Row as in Stitch) -->
        <div class="bg-white rounded-xl p-4 shadow-2xs border border-stitch-outline">
            <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
                <!-- Left: Search & Filter Stack -->
                <form action="{{ route('admin.cms.pages') }}" method="GET" id="searchFilterForm" class="flex flex-wrap items-center gap-3 flex-1">
                    <input type="hidden" name="tab" value="pages">

                    <!-- Live Search Input -->
                    <div class="relative min-w-[280px] flex-1 max-w-md">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-[18px] text-stitch-outline pointer-events-none">search</span>
                        <input type="text" name="search" value="{{ request('search') }}" 
                            placeholder="Search pages by title, slug, or keywords..." 
                            class="w-full h-[38px] pl-9 pr-4 rounded-lg bg-stitch-low text-stitch-on-surface placeholder:text-stitch-outline text-xs focus:outline-none focus:bg-white focus:ring-1 focus:ring-black border border-transparent focus:border-black transition-all">
                    </div>

                    <!-- Status Filter -->
                    <div class="relative">
                        <select name="status" onchange="document.getElementById('searchFilterForm').submit()" class="h-[38px] pl-3 pr-8 rounded-lg bg-stitch-low text-stitch-on-surface text-xs appearance-none cursor-pointer focus:outline-none border border-transparent focus:border-black">
                            <option value="all" {{ request('status') === 'all' || !request('status') ? 'selected' : '' }}>All Statuses</option>
                            <option value="published" {{ request('status') === 'published' ? 'selected' : '' }}>Published</option>
                            <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                        </select>
                        <span class="material-symbols-outlined absolute right-2 top-1/2 -translate-y-1/2 text-[16px] text-stitch-outline pointer-events-none">expand_more</span>
                    </div>

                    <!-- Sort Filter -->
                    <div class="relative">
                        <select name="sort" onchange="document.getElementById('searchFilterForm').submit()" class="h-[38px] pl-3 pr-8 rounded-lg bg-stitch-low text-stitch-on-surface text-xs appearance-none cursor-pointer focus:outline-none border border-transparent focus:border-black">
                            <option value="updated" {{ request('sort') === 'updated' || !request('sort') ? 'selected' : '' }}>Sort: Last Updated</option>
                            <option value="title" {{ request('sort') === 'title' ? 'selected' : '' }}>Sort: Title A-Z</option>
                            <option value="created" {{ request('sort') === 'created' ? 'selected' : '' }}>Sort: Date Created</option>
                        </select>
                        <span class="material-symbols-outlined absolute right-2 top-1/2 -translate-y-1/2 text-[16px] text-stitch-outline pointer-events-none">expand_more</span>
                    </div>

                    @if(request('search') || request('status') || request('sort'))
                    <a href="{{ route('admin.cms.pages') }}" class="text-xs text-rose-600 hover:underline px-2 py-1">Clear Filters</a>
                    @endif
                </form>

                <!-- Right: Bulk Operations (Integrated into Same Bar) -->
                <div class="flex items-center gap-3 shrink-0">
                    <div class="relative">
                        <select id="bulkActionSelect" class="h-[38px] pl-3 pr-8 rounded-lg bg-stitch-low text-stitch-on-surface text-xs appearance-none cursor-pointer focus:outline-none border border-transparent focus:border-black">
                            <option value="">Bulk Actions</option>
                            <option value="publish">Publish</option>
                            <option value="draft">Move to Draft</option>
                            <option value="delete">Delete Permanent</option>
                        </select>
                        <span class="material-symbols-outlined absolute right-2 top-1/2 -translate-y-1/2 text-[16px] text-stitch-outline pointer-events-none">expand_more</span>
                    </div>
                    <button type="button" @click="submitBulkAction" class="h-[38px] px-4 rounded-lg bg-stitch-highest text-stitch-on-surface text-xs font-medium hover:bg-stitch-high transition-colors">
                        Apply
                    </button>
                    <div class="h-5 w-px bg-stitch-high mx-1 hidden sm:block"></div>
                    <span class="text-xs text-stitch-variant whitespace-nowrap">
                        Showing <strong class="text-stitch-on-surface font-semibold">{{ $pages->firstItem() ?? 1 }}-{{ $pages->lastItem() ?? count($pages) }}</strong> of {{ $pages->total() }} pages
                    </span>
                </div>
            </div>
        </div>

        <!-- Data Table Canvas (WordPress Atelier Structure from Stitch) -->
        <div class="bg-white rounded-xl shadow-2xs border border-stitch-outline overflow-hidden">
            <form id="bulkForm" action="{{ route('admin.cms.pages.bulk') }}" method="POST">
                @csrf
                <input type="hidden" name="bulk_action" id="hiddenBulkAction">

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-stitch-low text-stitch-variant text-[11px] font-semibold uppercase tracking-wider h-11 border-b border-stitch-outline select-none">
                                <th class="w-12 px-4 py-2 text-center">
                                    <input type="checkbox" id="check-all" class="rounded w-4 h-4 cursor-pointer accent-black border-slate-300">
                                </th>
                                <th class="px-4 py-2 font-semibold">Page Title</th>
                                <th class="px-4 py-2 font-semibold">URL / Slug</th>
                                <th class="px-4 py-2 font-semibold">Status</th>
                                <th class="px-4 py-2 font-semibold">Storefront Placement</th>
                                <th class="px-4 py-2 font-semibold">Author</th>
                                <th class="px-4 py-2 font-semibold">Last Updated</th>
                                <th class="px-4 py-2 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stitch-low text-stitch-on-surface text-xs">
                            @forelse($pages as $p)
                            <tr class="group hover:bg-stitch-low/60 transition-colors">
                                <td class="px-4 py-3.5 text-center">
                                    <input type="checkbox" name="selected_pages[]" value="{{ $p->id }}" class="row-selector rounded w-4 h-4 cursor-pointer accent-black border-slate-300">
                                </td>
                                <td class="px-4 py-3.5 min-w-[260px]">
                                    <div class="flex flex-col">
                                        <a href="{{ route('admin.cms.pages.edit', $p->id) }}" class="text-sm font-semibold text-stitch-on-surface hover:text-black transition-colors flex items-center gap-1.5">
                                            <span>{{ $p->title }}</span>
                                        </a>
                                        <span class="text-xs text-stitch-variant mt-0.5 line-clamp-1">
                                            {{ $p->excerpt ?? 'Standard storefront informational document' }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5 px-2 py-1 rounded bg-stitch-container font-mono text-xs text-stitch-variant">
                                        <span class="text-stitch-outline">/pages/</span><span>{{ $p->slug }}</span>
                                        <button type="button" 
                                            @click="copyUrl('{{ $p->liveUrl() }}')"
                                            class="hover:text-stitch-on-surface transition-colors cursor-pointer" title="Copy Live Storefront Link">
                                            <span class="material-symbols-outlined text-[14px]">content_copy</span>
                                        </button>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    @if($p->is_published)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#ecfdf5] text-[#065f46] text-[11px] font-semibold border border-[#d1fae5]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#059669]"></span>
                                        <span>Published</span>
                                    </span>
                                    @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#fffbeb] text-[#92400e] text-[11px] font-semibold border border-[#fef3c7]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#d97706]"></span>
                                        <span>Draft</span>
                                    </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    @php
                                        $placement = $p->placement;
                                        $placementLabel = \App\Models\FooterLink::COLUMNS[$placement] ?? null;
                                    @endphp
                                    @if($placementLabel)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#eff6ff] text-[#1d4ed8] text-[11px] font-semibold border border-[#bfdbfe]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#2563eb]"></span>
                                        <span>{{ $placementLabel }} (#{{ $p->footerLink?->sort_order ?? $p->sort_order }})</span>
                                    </span>
                                    @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-stitch-low text-stitch-outline text-[11px] font-medium border border-stitch-outline">
                                        <span class="w-1.5 h-1.5 rounded-full bg-stitch-outline"></span>
                                        <span>Hidden from Nav</span>
                                    </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <div class="flex items-center gap-2">
                                        <div class="w-6 h-6 rounded-full bg-stitch-container flex items-center justify-center text-[10px] font-semibold text-stitch-on-surface">SA</div>
                                        <span class="text-xs text-stitch-on-surface">Super Administrator</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <div class="flex flex-col">
                                        <span class="text-xs text-stitch-on-surface font-medium">{{ $p->updated_at ? $p->updated_at->format('M d, Y') : 'Nov 20, 2026' }}</span>
                                        <span class="text-[11px] text-stitch-outline font-mono">{{ $p->updated_at ? $p->updated_at->format('H:i T') : '14:20 GMT' }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1 opacity-90 group-hover:opacity-100 transition-opacity">
                                        <a href="{{ route('admin.cms.pages.edit', $p->id) }}" class="px-2.5 py-1 rounded bg-stitch-high hover:bg-stitch-highest text-stitch-on-surface text-xs font-medium transition-colors">
                                            Edit
                                        </a>
                                        <a href="{{ route('admin.cms.pages.preview', $p->id) }}" target="_blank" class="p-1.5 rounded text-stitch-variant hover:text-stitch-on-surface hover:bg-stitch-container transition-colors" title="Quick Preview">
                                            <span class="material-symbols-outlined text-[18px]">visibility</span>
                                        </a>
                                        @if($p->is_published)
                                        <a href="{{ $p->liveUrl() }}" target="_blank" class="p-1.5 rounded text-emerald-700 hover:text-emerald-900 hover:bg-emerald-50 transition-colors" title="View Live Page">
                                            <span class="material-symbols-outlined text-[18px]">open_in_new</span>
                                        </a>
                                        @else
                                        <a href="{{ route('admin.cms.pages.preview', $p->id) }}" target="_blank" class="p-1.5 rounded text-amber-600 hover:text-amber-800 hover:bg-amber-50 transition-colors" title="Preview Draft (Not Published Live)">
                                            <span class="material-symbols-outlined text-[18px]">preview</span>
                                        </a>
                                        @endif
                                        <button type="button" 
                                            @click="confirmDeletePage({{ $p->id }}, '{{ addslashes($p->title) }}')"
                                            class="p-1.5 rounded text-[#ba1a1a] hover:bg-[#ffdad6]/50 transition-colors cursor-pointer" title="Delete Page">
                                            <span class="material-symbols-outlined text-[18px]">delete</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="px-4 py-12 text-center text-stitch-outline">
                                    <div class="max-w-sm mx-auto space-y-2">
                                        <span class="material-symbols-outlined text-4xl text-stitch-outline">description</span>
                                        <p class="font-bold text-stitch-on-surface text-sm">No Pages Found</p>
                                        <p class="text-xs">No static pages match your filter criteria. Click "Add New Page" to create one.</p>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </form>

            <!-- Pagination Footnote Bar (Matching Stitch) -->
            <div class="px-6 py-3.5 bg-stitch-low flex flex-col sm:flex-row items-center justify-between gap-3 border-t border-stitch-outline">
                <span class="text-xs text-stitch-variant">
                    Showing <span class="font-medium text-stitch-on-surface">{{ $pages->firstItem() ?? 1 }}</span> to <span class="font-medium text-stitch-on-surface">{{ $pages->lastItem() ?? count($pages) }}</span> of <span class="font-medium text-stitch-on-surface">{{ $pages->total() }}</span> entries
                </span>
                <div class="flex items-center gap-1 text-xs">
                    @if($pages->onFirstPage())
                        <span class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-stitch-container text-stitch-outline cursor-not-allowed text-xs">
                            <span class="material-symbols-outlined text-[16px]">chevron_left</span>
                            <span>Previous</span>
                        </span>
                    @else
                        <a href="{{ $pages->previousPageUrl() }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-white border border-stitch-outline text-stitch-on-surface hover:bg-stitch-container text-xs transition-colors">
                            <span class="material-symbols-outlined text-[16px]">chevron_left</span>
                            <span>Previous</span>
                        </a>
                    @endif

                    <div class="inline-flex items-center px-3 py-1.5 rounded-lg bg-white font-semibold text-xs text-stitch-on-surface shadow-2xs border border-stitch-outline">
                        {{ $pages->currentPage() }}
                    </div>

                    @if($pages->hasMorePages())
                        <a href="{{ $pages->nextPageUrl() }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-white border border-stitch-outline text-stitch-on-surface hover:bg-stitch-container text-xs transition-colors">
                            <span>Next</span>
                            <span class="material-symbols-outlined text-[16px]">chevron_right</span>
                        </a>
                    @else
                        <span class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-stitch-container text-stitch-outline cursor-not-allowed text-xs">
                            <span>Next</span>
                            <span class="material-symbols-outlined text-[16px]">chevron_right</span>
                        </span>
                    @endif
                </div>
            </div>
        </div>

        <!-- Separate Delete Forms for each page -->
        @foreach($pages as $p)
        <form id="delete-page-{{ $p->id }}" action="{{ route('admin.cms.pages.destroy', $p->id) }}" method="POST" class="hidden">
            @csrf @method('DELETE')
        </form>
        @endforeach

        <!-- Editorial Tips / SEO Callout (Exact Stitch Design) -->
        <div class="p-6 rounded-xl bg-white shadow-2xs border border-stitch-outline flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-start gap-4">
                <div class="w-10 h-10 rounded-lg bg-stitch-container flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-stitch-on-surface text-[22px]">manage_search</span>
                </div>
                <div class="space-y-0.5">
                    <span class="text-sm font-semibold text-stitch-on-surface">Storefront Indexing &amp; Canonical Rules</span>
                    <p class="text-xs text-stitch-variant">
                        Need to configure SEO robots directives, structured schema metadata, or custom 301 URL redirects?
                    </p>
                </div>
            </div>
            <a href="{{ route('admin.settings') }}" class="inline-flex items-center gap-1.5 text-xs text-stitch-on-surface hover:text-black hover:underline underline-offset-4 font-semibold shrink-0 transition-colors">
                <span>Visit Store Settings → SEO</span>
                <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
            </a>
        </div>

    </div>

    <!-- TAB 2: CUSTOMER FAQS VIEW -->
    <div x-show="currentTab === 'faqs'" class="space-y-6" style="display: none;">
        
        <!-- FAQs Management Card & Filters -->
        <div class="bg-white rounded-xl p-4 shadow-2xs border border-stitch-outline">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="space-y-0.5">
                    <h3 class="text-sm font-bold text-stitch-on-surface">Customer FAQs Directory</h3>
                    <p class="text-xs text-stitch-variant">Organize customer service questions by sizing, shipping, returns, and orders.</p>
                </div>
                <!-- FAQ Search & Category Filter Form -->
                <form action="{{ route('admin.cms.pages') }}" method="GET" id="faqSearchFilterForm" class="flex flex-wrap items-center gap-2.5">
                    <input type="hidden" name="tab" value="faqs">

                    <!-- Live FAQ Search Input -->
                    <div class="relative min-w-[220px]">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-[18px] text-stitch-outline pointer-events-none">search</span>
                        <input type="text" name="faq_search" value="{{ request('faq_search') }}" 
                            placeholder="Search questions or answers..." 
                            class="w-full h-[38px] pl-9 pr-4 rounded-lg bg-stitch-low text-stitch-on-surface placeholder:text-stitch-outline text-xs focus:outline-none focus:bg-white focus:ring-1 focus:ring-black border border-transparent focus:border-black transition-all">
                    </div>

                    <!-- Category Filter -->
                    <div class="relative">
                        <select name="category" onchange="document.getElementById('faqSearchFilterForm').submit()" class="h-[38px] pl-3 pr-8 rounded-lg bg-stitch-low text-stitch-on-surface text-xs appearance-none cursor-pointer focus:outline-none border border-transparent focus:border-black">
                            <option value="all" {{ request('category') === 'all' || !request('category') ? 'selected' : '' }}>All Categories</option>
                            <option value="sizing" {{ request('category') === 'sizing' ? 'selected' : '' }}>Sizing</option>
                            <option value="shipping" {{ request('category') === 'shipping' ? 'selected' : '' }}>Shipping</option>
                            <option value="returns" {{ request('category') === 'returns' ? 'selected' : '' }}>Returns</option>
                            <option value="orders" {{ request('category') === 'orders' ? 'selected' : '' }}>Orders</option>
                            <option value="payment" {{ request('category') === 'payment' ? 'selected' : '' }}>Payment</option>
                        </select>
                        <span class="material-symbols-outlined absolute right-2 top-1/2 -translate-y-1/2 text-[16px] text-stitch-outline pointer-events-none">expand_more</span>
                    </div>

                    @if(request('faq_search') || (request('category') && request('category') !== 'all'))
                    <a href="{{ route('admin.cms.pages', ['tab' => 'faqs']) }}" class="text-xs text-rose-600 hover:underline px-2 py-1">Clear</a>
                    @endif
                </form>
            </div>
        </div>

        <!-- FAQs Table Canvas -->
        <div class="bg-white rounded-xl shadow-2xs border border-stitch-outline overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-stitch-low text-stitch-variant text-[11px] font-semibold uppercase tracking-wider h-11 border-b border-stitch-outline select-none">
                            <th class="px-4 py-2 font-semibold">Question &amp; Answer</th>
                            <th class="px-4 py-2 font-semibold">Category</th>
                            <th class="px-4 py-2 font-semibold text-center">Sort Order</th>
                            <th class="px-4 py-2 font-semibold text-center">Storefront Status</th>
                            <th class="px-4 py-2 font-semibold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stitch-low text-stitch-on-surface text-xs">
                        @forelse($faqs as $faq)
                        <tr class="hover:bg-stitch-low/60 transition-colors">
                            <td class="px-4 py-3.5 min-w-[340px]">
                                <a href="{{ route('admin.cms.faqs.edit', $faq->id) }}" class="font-semibold text-stitch-on-surface hover:text-black text-xs block">
                                    {{ $faq->question }}
                                </a>
                                <p class="text-xs text-stitch-variant mt-1 line-clamp-2 leading-relaxed">
                                    {{ $faq->answer }}
                                </p>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold uppercase tracking-wider bg-stitch-container text-stitch-variant border border-stitch-outline">
                                    {{ $faq->category }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-center font-mono text-stitch-variant font-semibold">
                                #{{ $faq->sort_order }}
                            </td>
                            <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                <form action="{{ route('admin.cms.faqs.status', $faq->id) }}" method="POST" class="inline-block">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-semibold border cursor-pointer {{ $faq->is_active ? 'bg-[#ecfdf5] text-[#065f46] border-[#d1fae5] hover:bg-emerald-100' : 'bg-stitch-low text-stitch-outline border-stitch-outline hover:bg-stitch-container' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $faq->is_active ? 'bg-[#059669]' : 'bg-stitch-outline' }}"></span>
                                        <span>{{ $faq->is_active ? 'Published' : 'Hidden' }}</span>
                                    </button>
                                </form>
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1">
                                    <a href="{{ route('admin.cms.faqs.edit', $faq->id) }}" class="px-2.5 py-1 rounded bg-stitch-high hover:bg-stitch-highest text-stitch-on-surface text-xs font-medium transition-colors">
                                        Edit
                                    </a>
                                    <form action="{{ route('admin.cms.faqs.destroy', $faq->id) }}" method="POST" class="inline" onsubmit="return confirm('Delete this FAQ?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="p-1.5 rounded text-[#ba1a1a] hover:bg-[#ffdad6]/50 transition-colors cursor-pointer" title="Delete FAQ">
                                            <span class="material-symbols-outlined text-[18px]">delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-4 py-12 text-center text-stitch-outline">
                                No FAQs added yet. Click "Add New FAQ" to create one.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($faqs->hasPages())
            <div class="px-6 py-3.5 bg-stitch-low border-t border-stitch-outline">
                {{ $faqs->appends(request()->query())->links() }}
            </div>
            @endif
        </div>
    </div>

    <!-- TAB 3: FOOTER MENU VIEW (Central Authority) -->
    <div x-show="currentTab === 'footer'" class="space-y-6" style="display: none;">
        <div class="bg-white p-5 rounded-xl border border-stitch-outline shadow-2xs flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-sm font-bold text-stitch-on-surface">Storefront Footer Navigation Menu</h2>
                <p class="text-xs text-stitch-variant mt-0.5">Central authority for links shown in <strong>Collection</strong>, <strong>Help &amp; Support</strong>, and <strong>Policies</strong>. Removing a link never deletes the underlying page or category.</p>
            </div>
            <div class="flex items-center gap-2">
                <form action="{{ route('admin.cms.pages') }}" method="GET" class="flex items-center gap-2">
                    <input type="hidden" name="tab" value="footer">
                    <select name="footer_column" onchange="this.form.submit()" class="h-9 pl-3 pr-8 rounded-lg bg-stitch-low text-xs text-stitch-on-surface border border-transparent focus:border-black">
                        <option value="all">All Columns</option>
                        @foreach(\App\Models\FooterLink::COLUMNS as $colKey => $colLabel)
                            <option value="{{ $colKey }}" {{ request('footer_column') === $colKey ? 'selected' : '' }}>{{ $colLabel }}</option>
                        @endforeach
                    </select>
                </form>
                <a href="{{ route('admin.cms.footer_links.create') }}" class="inline-flex items-center gap-1.5 px-4 h-9 rounded-lg bg-black text-white hover:bg-neutral-800 transition-all text-xs font-medium">
                    <span class="material-symbols-outlined text-[16px]">add</span>
                    <span>Add Footer Navigation Link</span>
                </a>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-2xs border border-stitch-outline overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-stitch-low text-stitch-variant text-[11px] font-semibold uppercase tracking-wider h-11 border-b border-stitch-outline">
                            <th class="px-4 py-2 font-semibold">Link Label</th>
                            <th class="px-4 py-2 font-semibold">Footer Column</th>
                            <th class="px-4 py-2 font-semibold">Destination</th>
                            <th class="px-4 py-2 font-semibold">Order</th>
                            <th class="px-4 py-2 font-semibold">Status</th>
                            <th class="px-4 py-2 font-semibold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stitch-low text-xs">
                        @forelse($footerLinks as $link)
                        <tr class="hover:bg-stitch-low/50 transition-colors">
                            <td class="px-4 py-3.5 font-semibold text-stitch-on-surface">
                                <div class="flex items-center gap-2">
                                    <span class="{{ $link->is_highlight ? 'text-rose-600' : '' }}">{{ $link->label }}</span>
                                    @if($link->is_highlight)
                                        <span class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-600 text-[10px] font-bold">Highlight</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded bg-stitch-container text-stitch-on-surface font-medium text-[11px]">
                                    {{ \App\Models\FooterLink::COLUMNS[$link->column] ?? $link->column }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="flex flex-col">
                                    <span class="text-[11px] font-semibold text-stitch-variant">{{ \App\Models\FooterLink::LINK_TYPES[$link->link_type] ?? $link->link_type }}</span>
                                    <span class="font-mono text-[11px] text-stitch-outline">{{ $link->destinationSummary() }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 font-mono text-stitch-variant">#{{ $link->sort_order }}</td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <form action="{{ route('admin.cms.footer_links.toggle', $link->id) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold cursor-pointer transition-colors {{ $link->is_active ? 'bg-[#ecfdf5] text-[#065f46] border border-[#d1fae5]' : 'bg-stitch-low text-stitch-outline border border-stitch-outline' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $link->is_active ? 'bg-[#059669]' : 'bg-stitch-outline' }}"></span>
                                        <span>{{ $link->is_active ? 'Active' : 'Inactive' }}</span>
                                    </button>
                                </form>
                                @if($link->link_type === 'cms_page' && $link->page && !$link->page->is_published)
                                    <span class="block text-[10px] text-amber-600 font-semibold mt-1">Page is Draft (Hidden on Storefront)</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1">
                                    <a href="{{ route('admin.cms.footer_links.edit', $link->id) }}" class="px-2.5 py-1 rounded bg-stitch-high hover:bg-stitch-highest text-stitch-on-surface text-xs font-medium transition-colors">
                                        Edit
                                    </a>
                                    <form action="{{ route('admin.cms.footer_links.destroy', $link->id) }}" method="POST" class="inline" onsubmit="return confirm('Remove this link from the Footer Menu? (The underlying page or category will NOT be deleted.)')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-1.5 rounded text-[#ba1a1a] hover:bg-[#ffdad6]/50 transition-colors cursor-pointer" title="Remove Link">
                                            <span class="material-symbols-outlined text-[18px]">delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-4 py-12 text-center text-stitch-outline">
                                No footer navigation links configured yet. Click "Add Footer Navigation Link" to add one.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Revisions History Modal (Alpine) -->
    <div x-show="revisionsModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs" style="display: none;" x-cloak>
        <div @click.away="revisionsModal = false" class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl border border-stitch-outline space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-stitch-outline">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-[20px] text-stitch-on-surface">history</span>
                    <h3 class="text-sm font-bold text-stitch-on-surface">CMS Revisions History</h3>
                </div>
                <button type="button" @click="revisionsModal = false" class="text-stitch-outline hover:text-stitch-on-surface">
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
            </div>
            <div class="space-y-3 text-xs text-stitch-variant">
                <p class="text-stitch-on-surface font-medium">Automatic revision checkpoints recorded:</p>
                <div class="divide-y divide-stitch-low">
                    <div class="py-2.5 flex items-center justify-between">
                        <div>
                            <span class="font-bold text-stitch-on-surface block">About WearDay — v2.4 Release</span>
                            <span class="text-[11px] text-stitch-outline">Nov 20, 2026 by Super Administrator</span>
                        </div>
                        <span class="px-2 py-0.5 rounded bg-[#ecfdf5] text-[#065f46] text-[10px] font-semibold">Active</span>
                    </div>
                    <div class="py-2.5 flex items-center justify-between">
                        <div>
                            <span class="font-bold text-stitch-on-surface block">Shipping &amp; Returns Policy — Courier Updates</span>
                            <span class="text-[11px] text-stitch-outline">Nov 18, 2026 by Super Administrator</span>
                        </div>
                        <span class="px-2 py-0.5 rounded bg-[#ecfdf5] text-[#065f46] text-[10px] font-semibold">Active</span>
                    </div>
                </div>
            </div>
            <div class="pt-3 border-t border-stitch-outline flex justify-end">
                <button type="button" @click="revisionsModal = false" class="px-4 py-2 rounded-lg bg-stitch-low hover:bg-stitch-container text-stitch-on-surface font-semibold text-xs">
                    Close
                </button>
            </div>
        </div>
    </div>

</div>

<script>
function cmsPagesManager(initialTab) {
    return {
        currentTab: initialTab || 'pages',
        revisionsModal: false,

        copyUrl(url) {
            navigator.clipboard.writeText(url).then(() => {
                alert('Copied page link to clipboard:\n' + url);
            });
        },

        confirmDeletePage(pageId, pageTitle) {
            if (confirm('Are you sure you want to permanently delete "' + pageTitle + '"?')) {
                document.getElementById('delete-page-' + pageId).submit();
            }
        },

        submitBulkAction() {
            const select = document.getElementById('bulkActionSelect');
            const action = select ? select.value : '';
            if (!action) {
                alert('Please select a bulk action first.');
                return;
            }
            const checked = document.querySelectorAll('.row-selector:checked');
            if (checked.length === 0) {
                alert('Please select at least one page row.');
                return;
            }
            if (action === 'delete') {
                if (!confirm('Are you sure you want to permanently delete the ' + checked.length + ' selected pages?')) {
                    return;
                }
            }
            document.getElementById('hiddenBulkAction').value = action;
            document.getElementById('bulkForm').submit();
        }
    };
}

document.addEventListener('DOMContentLoaded', function () {
    const checkAll = document.getElementById('check-all');
    if (checkAll) {
        checkAll.addEventListener('change', function (e) {
            document.querySelectorAll('.row-selector').forEach(cb => {
                cb.checked = e.target.checked;
            });
        });
    }
});
</script>
@endsection
