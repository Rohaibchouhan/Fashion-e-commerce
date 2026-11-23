@extends('admin.layouts.app')

@section('title', 'Content Management — Pages & FAQs')
@section('page_title', 'Content Management')

@push('styles')
<!-- Material Symbols Outlined for Stitch Icons -->
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet" />
<style>
    .material-symbols-outlined {
        font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 20;
        vertical-align: middle;
    }
</style>
@endpush

@section('content')
<div class="space-y-6 text-xs max-w-[1600px] mx-auto w-full" x-data="{ currentTab: '{{ $activeTab ?? 'pages' }}' }">

    <!-- Top Action & Title Bar -->
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div class="space-y-1">
            <div class="flex items-center gap-2">
                <span class="text-[10px] font-bold uppercase tracking-widest text-slate-400">Editorial Directory</span>
                <span class="w-1 h-1 rounded-full bg-slate-300"></span>
                <span class="text-[10px] text-slate-400 font-mono">v2.4 Core</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">Content Management</h1>
            <p class="text-xs text-slate-500 max-w-xl">
                Manage store brand architecture, legal disclosures, editorial statements, and operational customer FAQs.
            </p>
        </div>
        <div class="flex items-center gap-2.5 self-start md:self-end">
            <button type="button" @click="$dispatch('open-revisions-modal')" class="inline-flex items-center gap-1.5 px-3.5 h-[38px] rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 transition-colors font-semibold text-xs shadow-2xs">
                <span class="material-symbols-outlined text-[18px]">history</span>
                <span>Revisions History</span>
            </button>
            <template x-if="currentTab === 'pages'">
                <a href="{{ route('admin.cms.pages.create') }}" class="inline-flex items-center gap-1.5 px-4 h-[38px] rounded-lg bg-slate-950 text-white hover:bg-slate-800 transition-all shadow-sm font-semibold text-xs group">
                    <span class="material-symbols-outlined text-[18px] transition-transform group-hover:rotate-90">add</span>
                    <span>Add New Page</span>
                </a>
            </template>
            <template x-if="currentTab === 'faqs'">
                <a href="{{ route('admin.cms.faqs.create') }}" class="inline-flex items-center gap-1.5 px-4 h-[38px] rounded-lg bg-slate-950 text-white hover:bg-slate-800 transition-all shadow-sm font-semibold text-xs group">
                    <span class="material-symbols-outlined text-[18px] transition-transform group-hover:rotate-90">add</span>
                    <span>Add New FAQ</span>
                </a>
            </template>
        </div>
    </div>

    <!-- Sub-navigation Tabs & Live Store Quick Preview -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-200 pb-px">
        <div class="flex items-center gap-6">
            <button type="button" 
                @click="currentTab = 'pages'"
                :class="currentTab === 'pages' ? 'text-slate-950 font-bold border-b-2 border-slate-950 pb-2.5' : 'text-slate-500 hover:text-slate-900 font-medium pb-2.5'"
                class="relative text-xs flex items-center gap-2 transition-colors cursor-pointer">
                <span>Pages</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold"
                    :class="currentTab === 'pages' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600'">
                    {{ $totalPages }}
                </span>
            </button>
            <button type="button" 
                @click="currentTab = 'faqs'"
                :class="currentTab === 'faqs' ? 'text-slate-950 font-bold border-b-2 border-slate-950 pb-2.5' : 'text-slate-500 hover:text-slate-900 font-medium pb-2.5'"
                class="relative text-xs flex items-center gap-2 transition-colors cursor-pointer">
                <span>Customer FAQs</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold"
                    :class="currentTab === 'faqs' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600'">
                    {{ $totalFaqs }}
                </span>
            </button>
        </div>
        <div class="flex items-center gap-2 pb-2 text-slate-400">
            <span class="material-symbols-outlined text-[16px]">dns</span>
            <span class="text-[10px] uppercase font-bold tracking-wider">Host:</span>
            <code class="text-[11px] px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-mono">wearday.com/pages/*</code>
        </div>
    </div>

    <!-- TAB 1: PAGES VIEW -->
    <div x-show="currentTab === 'pages'" class="space-y-6">

        <!-- Editorial Metrics Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Total Pages -->
            <div class="p-4 rounded-xl bg-white border border-slate-200 shadow-2xs flex flex-col justify-between">
                <div class="flex items-center justify-between text-slate-400">
                    <span class="text-[10px] uppercase font-bold tracking-wider">Total Published &amp; Staged</span>
                    <span class="material-symbols-outlined text-[20px]">description</span>
                </div>
                <div class="mt-3 flex items-baseline justify-between">
                    <span class="text-2xl font-black font-mono text-slate-900">{{ sprintf('%02d', $totalPages) }}</span>
                    <span class="text-[11px] text-slate-400">Allocated pages</span>
                </div>
                <div class="mt-2 pt-2 border-t border-slate-50 flex items-center gap-1.5 text-slate-500 text-[11px]">
                    <span class="w-1.5 h-1.5 rounded-full bg-slate-900"></span>
                    <span>100% indexed in dynamic sitemap</span>
                </div>
            </div>

            <!-- Published -->
            <div class="p-4 rounded-xl bg-white border border-slate-200 shadow-2xs flex flex-col justify-between">
                <div class="flex items-center justify-between text-slate-400">
                    <span class="text-[10px] uppercase font-bold tracking-wider">Publicly Published</span>
                    <span class="material-symbols-outlined text-[20px] text-emerald-600">verified</span>
                </div>
                <div class="mt-3 flex items-baseline justify-between">
                    <span class="text-2xl font-black font-mono text-slate-900">{{ sprintf('%02d', $publishedPages) }}</span>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold">
                        {{ $totalPages > 0 ? round(($publishedPages / $totalPages) * 100) : 0 }}% Active
                    </span>
                </div>
                <div class="mt-2 pt-2 border-t border-slate-50 flex items-center gap-1.5 text-emerald-700 text-[11px]">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    <span>Accessible to storefront traffic</span>
                </div>
            </div>

            <!-- Drafts -->
            <div class="p-4 rounded-xl bg-white border border-slate-200 shadow-2xs flex flex-col justify-between">
                <div class="flex items-center justify-between text-slate-400">
                    <span class="text-[10px] uppercase font-bold tracking-wider">Staging &amp; Drafts</span>
                    <span class="material-symbols-outlined text-[20px] text-amber-500">edit_note</span>
                </div>
                <div class="mt-3 flex items-baseline justify-between">
                    <span class="text-2xl font-black font-mono text-slate-900">{{ sprintf('%02d', $draftPages) }}</span>
                    <span class="text-[11px] text-slate-400">Under review</span>
                </div>
                <div class="mt-2 pt-2 border-t border-slate-50 flex items-center gap-1.5 text-slate-500 text-[11px]">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                    <span>Private &amp; unpublished staging</span>
                </div>
            </div>

            <!-- Updates -->
            <div class="p-4 rounded-xl bg-white border border-slate-200 shadow-2xs flex flex-col justify-between">
                <div class="flex items-center justify-between text-slate-400">
                    <span class="text-[10px] uppercase font-bold tracking-wider">Recent Activity</span>
                    <span class="material-symbols-outlined text-[20px]">update</span>
                </div>
                <div class="mt-3 flex items-baseline justify-between">
                    <span class="text-2xl font-black font-mono text-slate-900">{{ sprintf('%02d', $recentUpdates) }}</span>
                    <span class="text-[11px] text-slate-400">This calendar week</span>
                </div>
                <div class="mt-2 pt-2 border-t border-slate-50 flex items-center gap-1 text-slate-500 text-[11px]">
                    <span class="font-semibold text-slate-800">Last update:</span>
                    <span class="text-slate-400 truncate">{{ $pages->first()?->updated_at?->diffForHumans() ?? 'None' }}</span>
                </div>
            </div>
        </div>

        <!-- Search, Filter & Bulk Controls Panel -->
        <div class="bg-white rounded-xl p-4 border border-slate-200 shadow-2xs space-y-3">
            <form action="{{ route('admin.cms.pages') }}" method="GET" class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
                <input type="hidden" name="tab" value="pages">
                
                <!-- Left: Search & Filter Stack -->
                <div class="flex flex-wrap items-center gap-3 flex-1">
                    <!-- Live Search Input -->
                    <div class="relative min-w-[280px] flex-1 max-w-md">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-[18px] text-slate-400">search</span>
                        <input type="text" name="search" value="{{ request('search') }}" 
                            placeholder="Search pages by title, slug, or keywords..." 
                            class="w-full h-[38px] pl-9 pr-4 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 placeholder:text-slate-400 text-xs focus:outline-none focus:bg-white focus:ring-1 focus:ring-slate-950 transition-all">
                    </div>
                    <!-- Status Filter -->
                    <div class="relative">
                        <select name="status" onchange="this.form.submit()" class="h-[38px] pl-3 pr-8 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs appearance-none cursor-pointer focus:outline-none focus:ring-1 focus:ring-slate-950">
                            <option value="all" {{ request('status') === 'all' || !request('status') ? 'selected' : '' }}>All Statuses</option>
                            <option value="published" {{ request('status') === 'published' ? 'selected' : '' }}>Published</option>
                            <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                        </select>
                        <span class="material-symbols-outlined absolute right-2 top-1/2 -translate-y-1/2 text-[16px] text-slate-400 pointer-events-none">expand_more</span>
                    </div>
                    <!-- Sort Filter -->
                    <div class="relative">
                        <select name="sort" onchange="this.form.submit()" class="h-[38px] pl-3 pr-8 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 text-xs appearance-none cursor-pointer focus:outline-none focus:ring-1 focus:ring-slate-950">
                            <option value="updated" {{ request('sort') === 'updated' || !request('sort') ? 'selected' : '' }}>Sort: Last Updated</option>
                            <option value="title" {{ request('sort') === 'title' ? 'selected' : '' }}>Sort: Title A-Z</option>
                            <option value="created" {{ request('sort') === 'created' ? 'selected' : '' }}>Sort: Date Created</option>
                        </select>
                        <span class="material-symbols-outlined absolute right-2 top-1/2 -translate-y-1/2 text-[16px] text-slate-400 pointer-events-none">expand_more</span>
                    </div>
                    @if(request('search') || request('status') || request('sort'))
                    <a href="{{ route('admin.cms.pages') }}" class="text-xs text-rose-600 hover:underline px-2 py-1">Clear Filters</a>
                    @endif
                </div>

                <!-- Right: Bulk Operations Form -->
                <div class="flex items-center gap-2 shrink-0" x-data="{ selectedCount: 0 }">
                    <span class="text-[11px] text-slate-500 whitespace-nowrap">
                        Showing <strong class="text-slate-900 font-semibold">{{ $pages->firstItem() ?? 0 }}-{{ $pages->lastItem() ?? 0 }}</strong> of {{ $pages->total() }} pages
                    </span>
                </div>
            </form>
        </div>

        <!-- Data Table Canvas (Atelier Structure) -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-2xs overflow-hidden">
            <form id="bulkForm" action="{{ route('admin.cms.pages.bulk') }}" method="POST">
                @csrf
                <div class="p-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-xs">
                    <div class="flex items-center gap-2">
                        <select name="bulk_action" required class="h-[32px] pl-3 pr-8 rounded border border-slate-200 bg-white text-slate-700 text-xs appearance-none cursor-pointer focus:outline-none">
                            <option value="">Bulk Actions</option>
                            <option value="publish">Publish Selected</option>
                            <option value="draft">Move to Draft</option>
                            <option value="delete">Delete Permanent</option>
                        </select>
                        <button type="submit" class="h-[32px] px-3 rounded bg-slate-900 text-white font-medium hover:bg-slate-800 transition-colors text-xs">
                            Apply
                        </button>
                    </div>
                    <span class="text-[11px] text-slate-400">Select rows to apply bulk operations</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50/80 text-slate-500 text-[10px] uppercase font-bold tracking-wider h-11 border-b border-slate-200 select-none">
                                <th class="w-12 px-4 py-2 text-center">
                                    <input type="checkbox" id="check-all" class="rounded border-slate-300 w-4 h-4 cursor-pointer accent-slate-950">
                                </th>
                                <th class="px-4 py-2 font-bold">Page Title</th>
                                <th class="px-4 py-2 font-bold">URL / Slug</th>
                                <th class="px-4 py-2 font-bold">Status</th>
                                <th class="px-4 py-2 font-bold">Author</th>
                                <th class="px-4 py-2 font-bold">Last Updated</th>
                                <th class="px-4 py-2 font-bold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-800 text-xs">
                            @forelse($pages as $p)
                            <tr class="group hover:bg-slate-50/60 transition-colors">
                                <td class="px-4 py-3 text-center">
                                    <input type="checkbox" name="selected_pages[]" value="{{ $p->id }}" class="row-selector rounded border-slate-300 w-4 h-4 cursor-pointer accent-slate-950">
                                </td>
                                <td class="px-4 py-3 min-w-[240px]">
                                    <div class="flex flex-col">
                                        <a href="{{ route('admin.cms.pages.edit', $p->id) }}" class="font-bold text-slate-900 hover:text-slate-600 transition-colors flex items-center gap-1.5">
                                            <span>{{ $p->title }}</span>
                                        </a>
                                        <span class="text-[11px] text-slate-400 mt-0.5 line-clamp-1">
                                            {{ $p->excerpt ?? 'Standard storefront informational document' }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="inline-flex items-center gap-1.5 px-2 py-1 rounded bg-slate-100 font-mono text-[11px] text-slate-600">
                                        <span class="text-slate-400">/pages/</span><span>{{ $p->slug }}</span>
                                        <button type="button" 
                                            onclick="navigator.clipboard.writeText('http://localhost:3000/pages/{{ $p->slug }}'); alert('Copied page link to clipboard!');"
                                            class="hover:text-slate-950 transition-colors cursor-pointer" title="Copy Storefront URL">
                                            <span class="material-symbols-outlined text-[14px]">content_copy</span>
                                        </button>
                                    </div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if($p->is_published)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-800 text-[10px] font-bold border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        <span>Published</span>
                                    </span>
                                    @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-800 text-[10px] font-bold border border-amber-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        <span>Draft</span>
                                    </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="flex items-center gap-2">
                                        <div class="w-6 h-6 rounded-full bg-slate-100 border border-slate-200 flex items-center justify-center text-[10px] font-bold text-slate-700">SA</div>
                                        <span class="text-xs text-slate-800 font-medium">Super Administrator</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="flex flex-col">
                                        <span class="text-xs font-semibold text-slate-900">{{ $p->updated_at?->format('M d, Y') }}</span>
                                        <span class="text-[10px] text-slate-400 font-mono">{{ $p->updated_at?->format('H:i T') }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1">
                                        <a href="{{ route('admin.cms.pages.edit', $p->id) }}" class="px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-semibold transition-colors">
                                            Edit
                                        </a>
                                        <a href="{{ route('admin.cms.pages.preview', $p->id) }}" class="p-1 rounded text-slate-400 hover:text-slate-800 hover:bg-slate-100 transition-colors" title="Quick Preview">
                                            <span class="material-symbols-outlined text-[18px]">visibility</span>
                                        </a>
                                        <a href="http://localhost:3000/pages/{{ $p->slug }}" target="_blank" class="p-1 rounded text-slate-400 hover:text-slate-800 hover:bg-slate-100 transition-colors" title="View on Storefront">
                                            <span class="material-symbols-outlined text-[18px]">open_in_new</span>
                                        </a>
                                        <button type="button" 
                                            onclick="if(confirm('Are you sure you want to permanently delete \'{{ $p->title }}\'?')) { document.getElementById('delete-page-{{ $p->id }}').submit(); }"
                                            class="p-1 rounded text-rose-500 hover:text-rose-700 hover:bg-rose-50 transition-colors cursor-pointer" title="Delete Page">
                                            <span class="material-symbols-outlined text-[18px]">delete</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="px-4 py-12 text-center text-slate-400">
                                    <div class="max-w-sm mx-auto space-y-2">
                                        <span class="material-symbols-outlined text-4xl text-slate-300">description</span>
                                        <p class="font-bold text-slate-700 text-sm">No Pages Found</p>
                                        <p class="text-xs">No static pages match your filter criteria. Click "Add New Page" to create one.</p>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </form>

            @if($pages->hasPages())
            <div class="px-4 py-3 border-t border-slate-200 bg-slate-50 flex items-center justify-between">
                {{ $pages->links() }}
            </div>
            @endif
        </div>

        <!-- Separate Delete Forms for each page -->
        @foreach($pages as $p)
        <form id="delete-page-{{ $p->id }}" action="{{ route('admin.cms.pages.destroy', $p->id) }}" method="POST" class="hidden">
            @csrf @method('DELETE')
        </form>
        @endforeach

        <!-- Editorial Tips / SEO Callout -->
        <div class="p-4 rounded-xl bg-white border border-slate-200 shadow-2xs flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-start gap-3">
                <div class="w-9 h-9 rounded-lg bg-slate-100 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-slate-800 text-[20px]">manage_search</span>
                </div>
                <div class="space-y-0.5">
                    <span class="text-xs font-bold text-slate-900">Storefront Indexing &amp; Canonical Rules</span>
                    <p class="text-[11px] text-slate-500">
                        Need to configure SEO robots directives, structured schema metadata, or custom 301 URL redirects?
                    </p>
                </div>
            </div>
            <a href="{{ route('admin.settings') }}" class="inline-flex items-center gap-1.5 text-xs text-slate-900 hover:underline shrink-0 font-bold">
                <span>Visit Store Settings → SEO</span>
                <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
            </a>
        </div>

    </div>

    <!-- TAB 2: FAQS VIEW -->
    <div x-show="currentTab === 'faqs'" class="space-y-6" style="display: none;">
        <!-- Top FAQ Header Card -->
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h3 class="font-bold text-slate-900 text-sm">Customer FAQs Directory</h3>
                <p class="text-xs text-slate-500">Answers to common shopper questions organized by category.</p>
            </div>
            <a href="{{ route('admin.cms.faqs.create') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-slate-950 text-white font-semibold text-xs hover:bg-slate-800 transition">
                <span class="material-symbols-outlined text-[16px]">add</span>
                <span>Add New FAQ</span>
            </a>
        </div>

        <!-- FAQ Table Canvas -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 text-[10px] uppercase font-bold tracking-wider h-11 border-b border-slate-200 select-none">
                            <th class="px-4 py-2 font-bold">Question &amp; Answer</th>
                            <th class="px-4 py-2 font-bold">Category</th>
                            <th class="px-4 py-2 font-bold text-center">Sort Order</th>
                            <th class="px-4 py-2 font-bold text-center">Status</th>
                            <th class="px-4 py-2 font-bold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-800 text-xs">
                        @forelse($faqs as $faq)
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="px-4 py-3 min-w-[320px]">
                                <div class="font-bold text-slate-900 text-xs">{{ $faq->question }}</div>
                                <div class="text-[11px] text-slate-500 mt-1 line-clamp-2">{{ $faq->answer }}</div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-slate-100 text-slate-700 border border-slate-200">
                                    {{ $faq->category }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center font-mono text-slate-600">
                                {{ $faq->sort_order }}
                            </td>
                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                <form action="{{ route('admin.cms.faqs.status', $faq->id) }}" method="POST" class="inline-block">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border cursor-pointer {{ $faq->is_active ? 'bg-emerald-50 text-emerald-800 border-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-500 border-slate-200 hover:bg-slate-200' }}">
                                        {{ $faq->is_active ? 'Active' : 'Inactive' }}
                                    </button>
                                </form>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('admin.cms.faqs.edit', $faq->id) }}" class="px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-semibold transition-colors">
                                        Edit
                                    </a>
                                    <form action="{{ route('admin.cms.faqs.destroy', $faq->id) }}" method="POST" class="inline" onsubmit="return confirm('Delete this FAQ?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="p-1 rounded text-rose-500 hover:text-rose-700 hover:bg-rose-50 transition-colors cursor-pointer" title="Delete FAQ">
                                            <span class="material-symbols-outlined text-[18px]">delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-slate-400">
                                No FAQs added yet. Click "Add New FAQ" to create one.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($faqs->hasPages())
            <div class="px-4 py-3 border-t border-slate-200 bg-slate-50">
                {{ $faqs->links() }}
            </div>
            @endif
        </div>
    </div>

</div>

<script>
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
