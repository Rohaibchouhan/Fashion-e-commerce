@extends('admin.layouts.app')

@section('title', 'CMS — Edit ' . $page->title)
@section('page_title', 'Edit Atelier Page')

@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.css" rel="stylesheet">
<style>
    .material-symbols-outlined {
        font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 20;
        vertical-align: middle;
    }
    .note-editor.note-frame {
        border: 1px solid #e2e8f0 !important;
        border-radius: 0.75rem !important;
        overflow: hidden;
        background: #ffffff;
    }
    .note-editor .note-toolbar {
        background: #f8fafc !important;
        border-bottom: 1px solid #e2e8f0 !important;
        padding: 8px 12px !important;
    }
    .note-btn {
        background: #ffffff !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: 6px !important;
        padding: 5px 10px !important;
        font-size: 12px !important;
        color: #334155 !important;
    }
    .note-btn:hover {
        background: #f1f5f9 !important;
    }
    .note-editable {
        min-height: 440px !important;
        font-size: 15px !important;
        line-height: 1.7 !important;
        color: #1e293b !important;
        padding: 24px !important;
    }
    .note-statusbar {
        border-top: 1px solid #f1f5f9 !important;
    }
</style>
@endpush

@section('content')
<div class="space-y-6 max-w-[1720px] mx-auto w-full text-slate-800" x-data="editPageHandler()">

    <!-- Header Utility Action Bar -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white/95 backdrop-blur p-4 px-6 rounded-2xl border border-slate-200/80 shadow-xs">
        <div class="flex flex-col gap-1">
            <div class="flex items-center gap-2">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">CMS / Static Pages / Policy</span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold"
                    :class="isPublished === '1' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'">
                    <span class="w-1.5 h-1.5 rounded-full" :class="isPublished === '1' ? 'bg-emerald-500' : 'bg-amber-500'"></span>
                    <span x-text="isPublished === '1' ? 'Published' : 'Draft'"></span>
                </span>
            </div>
            <div class="flex items-baseline gap-3">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Edit Page</h1>
                <span class="text-xs text-slate-400 font-mono tracking-wider">ID: PG-{{ str_pad($page->id, 5, '0', STR_PAD_LEFT) }}</span>
            </div>
        </div>
        
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.cms.pages.preview', $page) }}" target="_blank"
                class="h-9 px-3.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold flex items-center gap-1.5 transition-colors">
                <span class="material-symbols-outlined text-[16px] text-slate-400">visibility</span>
                <span>Preview Mode</span>
            </a>
            @if($page->is_published)
            <a href="{{ $page->liveUrl() }}" target="_blank"
                class="h-9 px-3.5 rounded-lg bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 text-emerald-800 text-xs font-semibold flex items-center gap-1.5 transition-colors">
                <span class="material-symbols-outlined text-[16px]">open_in_new</span>
                <span>View Live Page</span>
            </a>
            @endif
            <button type="button" @click="togglePublishState"
                class="h-9 px-3.5 rounded-lg bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-semibold transition-colors">
                <span x-text="isPublished === '1' ? 'Switch to Draft' : 'Switch to Published'"></span>
            </button>
            <button type="button" @click="submitPage(isPublished)"
                class="h-9 px-4 rounded-lg bg-slate-950 hover:bg-slate-800 text-white text-xs font-semibold flex items-center gap-1.5 shadow-sm transition-all">
                <span class="material-symbols-outlined text-[16px]">check</span>
                <span>Update Page</span>
            </button>
        </div>
    </div>

    @if (session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center justify-between">
            <div class="flex items-center gap-2 font-medium">
                <span class="material-symbols-outlined text-[18px]">check_circle</span>
                <span>{{ session('success') }}</span>
            </div>
        </div>
    @endif

    @if ($errors->any())
        <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs space-y-1">
            <div class="font-bold flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[18px]">error</span>
                <span>Please correct the errors below:</span>
            </div>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.cms.pages.update', $page) }}" method="POST" id="editPageForm">
        @csrf
        @method('PUT')
        <input type="hidden" name="is_published" id="is_published_input" :value="isPublished">

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">

            <!-- Primary Editor Column (8 Cols) -->
            <div class="xl:col-span-8 flex flex-col gap-6 min-w-0">

                <!-- Main Form Title & Slug Container -->
                <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col gap-4">
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Document Title</label>
                        <input type="text" name="title" id="page-title-input" x-model="title" required
                            class="w-full bg-slate-50 hover:bg-slate-100/70 focus:bg-white text-slate-900 text-2xl font-bold rounded-xl px-4 py-3 border border-slate-200 focus:border-slate-900 focus:ring-0 focus:outline-none transition-all"
                            value="{{ old('title', $page->title) }}" />
                    </div>

                    <!-- Permalink Slug Widget -->
                    <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-200/70 text-xs text-slate-600">
                        <div class="flex items-center gap-2 min-w-0 overflow-hidden">
                            <span class="material-symbols-outlined text-[16px] text-slate-400 shrink-0">link</span>
                            <span class="text-[11px] font-bold uppercase text-slate-400 tracking-wider">Permalink:</span>
                            <span class="text-slate-500 font-mono text-[11px] truncate">
                                {{ rtrim(config('app.frontend_url', env('FRONTEND_URL', 'http://localhost:3000')), '/') }}/pages/<span class="font-bold text-slate-900" x-text="slug"></span>
                            </span>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button" @click="editingSlug = !editingSlug" class="px-2.5 py-1 rounded bg-white border border-slate-200 hover:bg-slate-100 text-[11px] font-semibold text-slate-700 transition-colors">
                                <span x-text="editingSlug ? 'Done' : 'Edit Slug'"></span>
                            </button>
                            <button type="button" @click="copyPermalink" class="px-2.5 py-1 rounded bg-white border border-slate-200 hover:bg-slate-100 text-[11px] font-semibold text-slate-700 flex items-center gap-1 transition-colors">
                                <span class="material-symbols-outlined text-[13px]">content_copy</span>
                                <span>Copy</span>
                            </button>
                        </div>
                    </div>

                    <!-- Slug Edit Field -->
                    <div x-show="editingSlug" x-collapse class="pt-1">
                        <label class="block text-[11px] font-semibold text-slate-500 mb-1">Custom Slug</label>
                        <input type="text" name="slug" id="slug-input" x-model="slug"
                            class="w-full text-xs font-mono bg-white border border-slate-200 rounded-lg px-3 py-2 text-slate-800 focus:border-slate-900 focus:outline-none"
                            value="{{ old('slug', $page->slug) }}">
                    </div>
                </div>

                <!-- Rich Text Editor Container -->
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden flex flex-col p-6 space-y-3">
                    <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                        <div>
                            <label class="text-sm font-bold text-slate-800">Page Content</label>
                            <p class="text-[11px] text-slate-400">Edit complete atelier layout and styling copy using Summernote editor.</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-[11px] text-slate-400 flex items-center gap-1">
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                <span>WYSIWYG Loaded</span>
                            </span>
                        </div>
                    </div>

                    <textarea id="summernote" name="content" required>{{ old('content', $page->content) }}</textarea>

                    <div class="pt-2 flex items-center justify-between text-[11px] text-slate-400 font-medium">
                        <div class="flex items-center gap-3">
                            <span id="stats-words">Word count: ~{{ str_word_count(strip_tags($page->content)) }} words</span>
                            <span>•</span>
                            <span id="stats-chars">{{ strlen(strip_tags($page->content)) }} characters</span>
                        </div>
                        <div>
                            <span>Last edited: {{ $page->updated_at ? $page->updated_at->diffForHumans() : 'Just now' }}</span>
                        </div>
                    </div>
                </div>

                <!-- Comprehensive SEO & Search Engine Preview Card -->
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden" x-data="{ seoOpen: true }">
                    <button type="button" @click="seoOpen = !seoOpen" class="w-full px-6 py-4 flex items-center justify-between bg-slate-50/80 hover:bg-slate-100/60 transition-colors text-left border-b border-slate-100">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-lg bg-slate-950 text-white flex items-center justify-center">
                                <span class="material-symbols-outlined text-[18px]">travel_explore</span>
                            </div>
                            <div class="flex flex-col">
                                <span class="text-sm font-bold text-slate-900">Search Engine Optimization &amp; Metadata</span>
                                <span class="text-xs text-slate-500">Define how this page appears on Google search and social scrapers</span>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded bg-slate-200 text-slate-700 text-[10px] font-bold uppercase tracking-wider">Standard Policy Schema</span>
                    </button>

                    <div x-show="seoOpen" class="p-6 space-y-5">
                        <!-- Realistic Google SERP Preview Box -->
                        <div class="p-4 bg-slate-50 rounded-xl border border-slate-200/60 flex flex-col gap-1.5">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Google Desktop SERP Simulation</span>
                            <div class="bg-white p-4 rounded-lg border border-slate-200/80 shadow-2xs flex flex-col gap-1">
                                <div class="flex items-center gap-2">
                                    <div class="w-5 h-5 rounded-full bg-slate-950 text-white flex items-center justify-center font-bold text-[9px]">W</div>
                                    <div class="flex flex-col">
                                        <span class="text-[12px] font-medium text-slate-800 leading-none">WearDay Official</span>
                                        <span class="text-[11px] text-slate-500 font-mono leading-none">{{ url('/pages') }}/<span x-text="slug"></span></span>
                                    </div>
                                </div>
                                <h4 class="text-[#1a0dab] hover:underline cursor-pointer text-base font-semibold truncate leading-tight pt-1"
                                    x-text="metaTitle || (title ? title + ' — WearDay' : 'Page Title')">
                                </h4>
                                <p class="text-slate-600 text-xs line-clamp-2 leading-relaxed"
                                    x-text="metaDescription || (excerpt || 'Discover the WearDay story. Practical silhouettes and functional essentials engineered with premium textiles.')">
                                </p>
                            </div>
                        </div>

                        <!-- Form Fields for SEO -->
                        <div class="grid grid-cols-1 gap-4">
                            <!-- Meta Title -->
                            <div class="space-y-1">
                                <div class="flex items-center justify-between">
                                    <label for="meta-title" class="text-xs font-bold text-slate-700">Meta Title Tag</label>
                                    <span class="text-[11px] text-emerald-600 font-medium"><span x-text="metaTitle.length"></span> / 60 characters (Optimal)</span>
                                </div>
                                <input type="text" name="meta_title" id="meta-title" x-model="metaTitle" maxlength="60"
                                    class="w-full h-10 px-3.5 rounded-lg bg-slate-50 text-slate-800 text-xs border border-slate-200 focus:bg-white focus:border-slate-900 focus:outline-none transition-all"
                                    value="{{ old('meta_title', $page->meta_title) }}" />
                            </div>

                            <!-- Meta Description -->
                            <div class="space-y-1">
                                <div class="flex items-center justify-between">
                                    <label for="meta-desc" class="text-xs font-bold text-slate-700">Meta Description</label>
                                    <span class="text-[11px] text-emerald-600 font-medium"><span x-text="metaDescription.length"></span> / 160 characters (Optimal)</span>
                                </div>
                                <textarea name="meta_description" id="meta-desc" rows="3" x-model="metaDescription" maxlength="160"
                                    class="w-full p-3 rounded-lg bg-slate-50 text-slate-800 text-xs border border-slate-200 focus:bg-white focus:border-slate-900 focus:outline-none transition-all leading-relaxed">{{ old('meta_description', $page->meta_description) }}</textarea>
                            </div>

                            <!-- Excerpt Field -->
                            <div class="space-y-1">
                                <div class="flex items-center justify-between">
                                    <label for="page-excerpt" class="text-xs font-bold text-slate-700">Internal Page Excerpt</label>
                                    <span class="text-[11px] text-slate-400">Used in navigation cards and search indexes</span>
                                </div>
                                <textarea name="excerpt" id="page-excerpt" rows="2" x-model="excerpt"
                                    class="w-full p-3 rounded-lg bg-slate-50 text-slate-800 text-xs border border-slate-200 focus:bg-white focus:border-slate-900 focus:outline-none transition-all leading-relaxed">{{ old('excerpt', $page->excerpt) }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Publishing & Metadata Sidebar (4 Cols) -->
            <div class="xl:col-span-4 flex flex-col gap-6 min-w-0">

                <!-- Primary Publishing Control Panel -->
                <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs flex flex-col gap-5">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-[20px] text-slate-900">tune</span>
                            <h2 class="text-sm font-bold text-slate-900">Publishing Settings</h2>
                        </div>
                        <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[10px] font-bold uppercase tracking-wider">v2.4 Engine</span>
                    </div>

                    <div class="divide-y divide-slate-100 text-xs">
                        <div class="flex items-center justify-between py-2.5">
                            <div class="flex items-center gap-2 text-slate-500">
                                <span class="material-symbols-outlined text-[16px] text-slate-400">toggle_on</span>
                                <span>Status</span>
                            </div>
                            <span class="inline-flex items-center gap-1 font-semibold"
                                :class="isPublished === '1' ? 'text-emerald-600' : 'text-amber-600'">
                                <span class="w-1.5 h-1.5 rounded-full" :class="isPublished === '1' ? 'bg-emerald-500' : 'bg-amber-500'"></span>
                                <span x-text="isPublished === '1' ? 'Published' : 'Draft'"></span>
                            </span>
                        </div>

                        <div class="flex items-center justify-between py-2.5">
                            <div class="flex items-center gap-2 text-slate-500">
                                <span class="material-symbols-outlined text-[16px] text-slate-400">public</span>
                                <span>Visibility</span>
                            </div>
                            <span class="font-semibold text-slate-800">Public</span>
                        </div>

                        <div class="flex items-center justify-between py-2.5">
                            <div class="flex items-center gap-2 text-slate-500">
                                <span class="material-symbols-outlined text-[16px] text-slate-400">calendar_today</span>
                                <span>Published On</span>
                            </div>
                            <span class="font-medium text-slate-700">{{ $page->created_at ? $page->created_at->format('M d, Y, h:i A') : 'Immediately' }}</span>
                        </div>

                        <div class="flex items-center justify-between py-2.5">
                            <div class="flex items-center gap-2 text-slate-500">
                                <span class="material-symbols-outlined text-[16px] text-slate-400">person_outline</span>
                                <span>Author</span>
                            </div>
                            <div class="flex items-center gap-1.5 font-semibold text-slate-800">
                                <span class="w-5 h-5 rounded-full bg-slate-950 text-white flex items-center justify-center text-[9px] font-bold">SA</span>
                                <span>Super Admin</span>
                            </div>
                        </div>
                    </div>

                    <!-- Panel CTA Stack -->
                    <div class="pt-2 flex flex-col gap-2">
                        <button type="button" @click="submitPage(isPublished)" class="w-full h-10 rounded-xl bg-slate-950 hover:bg-slate-800 text-white font-bold text-xs shadow-sm transition-all flex items-center justify-center gap-1.5">
                            <span class="material-symbols-outlined text-[16px]">sync</span>
                            <span>Update Page</span>
                        </button>
                        <button type="button" @click="togglePublishState(); submitPage(isPublished)" class="w-full h-9 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs transition-colors">
                            <span x-text="isPublished === '1' ? 'Unpublish to Draft' : 'Publish Immediately'"></span>
                        </button>
                    </div>

                    <!-- Danger Action -->
                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
                        <button type="button" @click="confirmDelete" class="text-rose-600 hover:text-rose-700 font-semibold text-xs flex items-center gap-1 transition-colors">
                            <span class="material-symbols-outlined text-[16px]">delete</span>
                            <span>Move to Trash</span>
                        </button>
                        <span class="text-[10px] text-slate-400 uppercase tracking-wider">Permanent on purge</span>
                    </div>
                </div>

                <!-- Storefront Placement Card -->
                <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs flex flex-col gap-4">
                    <div class="flex items-center gap-2 pb-3 border-b border-slate-100">
                        <span class="material-symbols-outlined text-[20px] text-slate-900">dock_to_bottom</span>
                        <h2 class="text-sm font-bold text-slate-900">Storefront Placement</h2>
                    </div>

                    <!-- Placement Selector -->
                    <div class="space-y-1.5">
                        <label for="placement_select" class="text-xs font-bold text-slate-700 block">Storefront Placement</label>
                        @php $currentPlacement = old('placement', $page->placement); @endphp
                        <select id="placement_select" name="placement"
                            class="w-full h-9 px-3 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-800 font-medium focus:outline-none focus:bg-white focus:ring-1 focus:ring-black">
                            <option value="none" {{ $currentPlacement === 'none' ? 'selected' : '' }}>Do Not Display in Navigation</option>
                            <option value="collection" {{ $currentPlacement === 'collection' ? 'selected' : '' }}>Collection</option>
                            <option value="help_support" {{ $currentPlacement === 'help_support' ? 'selected' : '' }}>Help &amp; Support</option>
                            <option value="policies" {{ $currentPlacement === 'policies' ? 'selected' : '' }}>Policies</option>
                        </select>
                        <p class="text-[11px] text-slate-500 leading-normal">
                            Controls where this page link appears in the storefront Footer Menu. Syncs directly with Footer Menu (Draft pages remain hidden publicly).
                        </p>
                    </div>

                    <!-- Display Order (Rank) -->
                    <div class="space-y-1.5 pt-2 border-t border-slate-100">
                        <label class="text-xs font-bold text-slate-700 block">Display Order</label>
                        <input type="number" name="sort_order" min="0" value="{{ old('sort_order', $page->sort_order ?? 0) }}"
                            class="w-full h-9 px-3 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-800 focus:outline-none focus:bg-white focus:ring-1 focus:ring-black">
                        <p class="text-[11px] text-slate-500 leading-normal">
                            Determines link ranking within the selected placement column. Lower numbers appear first (e.g., 1, 2, 3).
                        </p>
                    </div>
                </div>

                <!-- Audit Note -->
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 flex items-center gap-3">
                    <span class="material-symbols-outlined text-[20px] text-slate-400">history</span>
                    <div class="text-[11px] text-slate-500">
                        <span class="font-bold text-slate-700 block">Revision Tracked</span>
                        Last updated {{ $page->updated_at ? $page->updated_at->diffForHumans() : 'recently' }}
                    </div>
                </div>

            </div>

        </div>
    </form>

    <!-- Delete Page Form (Hidden) -->
    <form action="{{ route('admin.cms.pages.destroy', $page) }}" method="POST" id="deletePageForm" class="hidden">
        @csrf
        @method('DELETE')
    </form>
</div>

<!-- Include jQuery and Summernote Lite Scripts -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.js"></script>

<script>
    function editPageHandler() {
        return {
            title: @json(old('title', $page->title)),
            slug: @json(old('slug', $page->slug)),
            editingSlug: false,
            metaTitle: @json(old('meta_title', $page->meta_title ?? '')),
            metaDescription: @json(old('meta_description', $page->meta_description ?? '')),
            excerpt: @json(old('excerpt', $page->excerpt ?? '')),
            isPublished: '{{ old('is_published', $page->is_published ? '1' : '0') }}',

            togglePublishState() {
                this.isPublished = this.isPublished === '1' ? '0' : '1';
                document.getElementById('is_published_input').value = this.isPublished;
            },

            copyPermalink() {
                const url = '{{ rtrim(config('app.frontend_url', env('FRONTEND_URL', 'http://localhost:3000')), '/') }}/pages/' + this.slug;
                navigator.clipboard.writeText(url).then(() => {
                    alert('Permalink copied to clipboard: ' + url);
                });
            },

            confirmDelete() {
                if (confirm('Are you sure you want to delete "' + this.title + '"? This will remove the page from the storefront.')) {
                    document.getElementById('deletePageForm').submit();
                }
            },

            submitPage(status) {
                if (status === '0' || status === 0 || status === false) {
                    this.isPublished = '0';
                } else {
                    this.isPublished = '1';
                }
                document.getElementById('is_published_input').value = this.isPublished;
                
                // Sync Summernote content to textarea
                if (typeof $ !== 'undefined' && $('#summernote').length) {
                    $('#summernote').val($('#summernote').summernote('code'));
                }

                document.getElementById('editPageForm').submit();
            }
        };
    }

    $(document).ready(function() {
        $('#summernote').summernote({
            placeholder: 'Edit atelier page content...',
            tabsize: 2,
            height: 460,
            toolbar: [
                ['style', ['style']],
                ['font', ['bold', 'italic', 'underline', 'clear']],
                ['fontsize', ['fontsize']],
                ['color', ['color']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['table', ['table']],
                ['insert', ['link', 'picture', 'hr']],
                ['view', ['fullscreen', 'codeview', 'help']]
            ],
            callbacks: {
                onChange: function(contents) {
                    const clean = $('<div>').html(contents).text().trim();
                    const words = clean.length > 0 ? clean.split(/\s+/).length : 0;
                    $('#stats-words').text(`Word count: ~${words} words`);
                    $('#stats-chars').text(`${clean.length} characters`);
                }
            }
        });
    });
</script>
@endsection
