@extends('admin.layouts.app')

@section('title', 'CMS — Add New Page')
@section('page_title', 'New Atelier Page')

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
        min-height: 420px !important;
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
<div class="space-y-6 max-w-[1720px] mx-auto w-full text-slate-800" x-data="addPageHandler()">

    <!-- Top Action / Breadcrumb Utility Bar -->
    <div class="sticky top-16 z-30 flex items-center justify-between px-6 py-3.5 bg-white/95 backdrop-blur border border-slate-200/80 rounded-2xl shadow-xs">
        <div class="flex items-center gap-4 min-w-0">
            <div class="flex items-center gap-1.5 text-xs uppercase tracking-wider text-slate-500 font-semibold truncate">
                <a href="{{ route('admin.cms.pages') }}" class="text-slate-500 hover:text-slate-900 transition-colors">CMS</a>
                <span class="material-symbols-outlined text-[14px] text-slate-400">chevron_right</span>
                <a href="{{ route('admin.cms.pages') }}" class="text-slate-500 hover:text-slate-900 transition-colors">Pages</a>
                <span class="material-symbols-outlined text-[14px] text-slate-400">chevron_right</span>
                <span class="text-slate-900 font-bold">New Atelier Page</span>
            </div>
            <div class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[11px] font-semibold">
                <span class="w-1.5 h-1.5 rounded-full" :class="isPublished === '1' ? 'bg-emerald-500' : 'bg-amber-500'"></span>
                <span x-text="isPublished === '1' ? 'Ready to Publish' : 'Unsaved Draft'"></span>
            </div>
        </div>
        <div class="flex items-center gap-2.5 shrink-0">
            <a href="{{ route('admin.cms.pages') }}" class="px-3.5 h-9 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition-all inline-flex items-center gap-1.5">
                <span>Cancel</span>
            </a>
            <button @click="submitPage(0)" type="button" class="px-4 h-9 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs font-semibold shadow-xs transition-all flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[16px]">save</span>
                <span class="hidden md:inline">Save Draft</span>
            </button>
            <button @click="submitPage(1)" type="button" class="px-5 h-9 rounded-lg bg-slate-950 text-white hover:bg-slate-800 text-xs font-semibold transition-all shadow-sm flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[16px]">publish</span>
                <span>Publish Page</span>
            </button>
        </div>
    </div>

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

    <form action="{{ route('admin.cms.pages.store') }}" method="POST" id="addPageForm">
        @csrf
        <input type="hidden" name="is_published" id="is_published_input" :value="isPublished">

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">

            <!-- Primary Content Column (8 Cols) -->
            <div class="xl:col-span-8 flex flex-col gap-6 min-w-0">

                <!-- Page Title & Slug Box -->
                <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs flex flex-col gap-4">
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Document Title</label>
                        <input type="text" name="title" id="page-title-input" x-model="title" @input="handleTitleChange" 
                            placeholder="Add page title (e.g. Terms of Service, Size Guide, Garment Care)..." required
                            class="w-full bg-slate-50 hover:bg-slate-100/70 focus:bg-white text-slate-900 placeholder:text-slate-400 text-2xl font-bold rounded-xl px-4 py-3 border border-slate-200 focus:border-slate-900 focus:ring-0 focus:outline-none transition-all"
                            value="{{ old('title') }}" />
                    </div>

                    <!-- Permalink Slug Bar -->
                    <div class="flex flex-wrap items-center justify-between gap-3 text-xs text-slate-600 bg-slate-50 border border-slate-200/70 px-4 py-2.5 rounded-xl">
                        <div class="flex items-center gap-2 min-w-0 overflow-hidden">
                            <span class="material-symbols-outlined text-[16px] text-slate-400 shrink-0">link</span>
                            <span class="text-[11px] font-bold uppercase text-slate-400 tracking-wider">Permalink:</span>
                            <span class="text-slate-500 font-mono text-[11px] truncate">
                                {{ url('/pages') }}/<span class="font-bold text-slate-900" x-text="slug || 'page-slug'"></span>
                            </span>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button" @click="editingSlug = !editingSlug" class="px-2.5 py-1 rounded bg-white border border-slate-200 hover:bg-slate-100 text-[11px] font-semibold text-slate-700 transition-colors flex items-center gap-1">
                                <span class="material-symbols-outlined text-[14px]">edit</span>
                                <span x-text="editingSlug ? 'Done' : 'Edit Slug'"></span>
                            </button>
                        </div>
                    </div>

                    <!-- Slug Edit Input (Expandable) -->
                    <div x-show="editingSlug" x-collapse class="pt-2">
                        <label class="block text-[11px] font-semibold text-slate-500 mb-1">Custom Slug</label>
                        <input type="text" name="slug" id="slug-input" x-model="slug"
                            class="w-full text-xs font-mono bg-white border border-slate-200 rounded-lg px-3 py-2 text-slate-800 focus:border-slate-900 focus:outline-none"
                            placeholder="custom-page-slug" value="{{ old('slug') }}">
                        <p class="text-[11px] text-slate-400 mt-1">Lowercase letters, numbers, and dashes only.</p>
                    </div>
                </div>

                <!-- Rich Text Summernote WYSIWYG Container -->
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden flex flex-col p-6 space-y-3">
                    <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                        <div>
                            <label class="text-sm font-bold text-slate-800">Page Content</label>
                            <p class="text-[11px] text-slate-400">Compose rich editorial text, formatted headings, tables, blockquotes and imagery.</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-[11px] text-slate-400 flex items-center gap-1">
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                <span>WYSIWYG Active</span>
                            </span>
                        </div>
                    </div>

                    <textarea id="summernote" name="content" required>{{ old('content') }}</textarea>

                    <div class="pt-2 flex items-center justify-between text-[11px] text-slate-400 font-medium">
                        <div class="flex items-center gap-3">
                            <span id="stats-words">Word count: 0 words</span>
                            <span>•</span>
                            <span id="stats-chars">0 characters</span>
                        </div>
                        <div>
                            <span>Clean HTML Output</span>
                        </div>
                    </div>
                </div>

                <!-- SEO & Search Engine Optimization Card -->
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden" x-data="{ seoOpen: true }">
                    <button type="button" @click="seoOpen = !seoOpen" class="w-full px-6 py-4 flex items-center justify-between bg-slate-50/80 hover:bg-slate-100/60 transition-colors text-left border-b border-slate-100">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-lg bg-slate-950 text-white flex items-center justify-center">
                                <span class="material-symbols-outlined text-[18px]">manage_search</span>
                            </div>
                            <div class="flex flex-col">
                                <span class="text-sm font-bold text-slate-900">Search Engine Optimization (SEO)</span>
                                <span class="text-xs text-slate-500">Configure indexing previews, canonical URLs, and catalog excerpts</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[20px] text-slate-400 transition-transform duration-200" :class="seoOpen ? 'rotate-180' : ''">expand_more</span>
                    </button>

                    <div x-show="seoOpen" class="p-6 space-y-5">
                        <!-- Google Desktop SERP Preview -->
                        <div class="p-4 bg-slate-50 rounded-xl border border-slate-200/60 flex flex-col gap-1.5">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Search Engine Result Preview (SERP)</span>
                            <div class="bg-white p-4 rounded-lg border border-slate-200/80 shadow-2xs flex flex-col gap-1">
                                <div class="flex items-center gap-2">
                                    <div class="w-5 h-5 rounded-full bg-slate-950 text-white flex items-center justify-center font-bold text-[9px]">W</div>
                                    <div class="flex flex-col">
                                        <span class="text-[12px] font-medium text-slate-800 leading-none">WearDay Atelier</span>
                                        <span class="text-[11px] text-slate-500 font-mono leading-none">{{ url('/pages') }}/<span x-text="slug || 'page-slug'"></span></span>
                                    </div>
                                </div>
                                <span class="text-[#1a0dab] hover:underline cursor-pointer text-base font-semibold truncate leading-tight pt-1" x-text="metaTitle || (title ? title + ' | WearDay Atelier' : 'New Page | WearDay Atelier')"></span>
                                <span class="text-slate-600 text-xs line-clamp-2 leading-relaxed" x-text="metaDescription || (excerpt || 'Official conservation, sizing and policy documentation by WearDay Atelier.')"></span>
                            </div>
                        </div>

                        <!-- Meta Title Input -->
                        <div class="space-y-1">
                            <div class="flex items-center justify-between">
                                <label for="seo-title-field" class="text-xs font-bold text-slate-700">Meta Title Tag</label>
                                <span class="text-[11px] text-slate-400"><span x-text="metaTitle.length"></span> / 60 characters</span>
                            </div>
                            <input type="text" name="meta_title" id="seo-title-field" maxlength="60" x-model="metaTitle"
                                placeholder="Page Title | WearDay Atelier" value="{{ old('meta_title') }}"
                                class="w-full h-10 px-3.5 rounded-lg bg-slate-50 text-slate-800 text-xs border border-slate-200 focus:bg-white focus:border-slate-900 focus:outline-none transition-all" />
                        </div>

                        <!-- Meta Description Input -->
                        <div class="space-y-1">
                            <div class="flex items-center justify-between">
                                <label for="seo-desc-field" class="text-xs font-bold text-slate-700">Meta Description</label>
                                <span class="text-[11px] text-slate-400"><span x-text="metaDescription.length"></span> / 160 characters</span>
                            </div>
                            <textarea name="meta_description" id="seo-desc-field" maxlength="160" rows="3" x-model="metaDescription"
                                placeholder="Describe the page concisely for search engines and social links..."
                                class="w-full p-3 rounded-lg bg-slate-50 text-slate-800 text-xs border border-slate-200 focus:bg-white focus:border-slate-900 focus:outline-none transition-all leading-relaxed">{{ old('meta_description') }}</textarea>
                        </div>

                        <!-- Page Excerpt Field -->
                        <div class="space-y-1">
                            <div class="flex items-center justify-between">
                                <label for="page-excerpt-field" class="text-xs font-bold text-slate-700">Page Excerpt</label>
                                <span class="text-[11px] text-slate-400">Search &amp; Catalog Feeds</span>
                            </div>
                            <textarea name="excerpt" id="page-excerpt-field" rows="2" x-model="excerpt"
                                placeholder="Brief excerpt for summary listings and site search results..."
                                class="w-full p-3 rounded-lg bg-slate-50 text-slate-800 text-xs border border-slate-200 focus:bg-white focus:border-slate-900 focus:outline-none transition-all leading-relaxed">{{ old('excerpt') }}</textarea>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Right Sidebar Panel (4 Cols) -->
            <div class="xl:col-span-4 flex flex-col gap-6 min-w-0">

                <!-- Publishing Settings Card -->
                <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs flex flex-col gap-5">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-[20px] text-slate-900">newspaper</span>
                            <h2 class="text-sm font-bold text-slate-900">Publishing Settings</h2>
                        </div>
                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold uppercase tracking-wider">Active Engine</span>
                    </div>

                    <!-- Status Selector Pill -->
                    <div class="space-y-1.5">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Document Status</span>
                        <div class="grid grid-cols-2 gap-1 bg-slate-100 p-1 rounded-xl">
                            <button type="button" @click="isPublished = '0'" 
                                :class="isPublished === '0' ? 'bg-white text-slate-900 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-800 font-medium'"
                                class="py-2 rounded-lg text-xs transition-all text-center">
                                Draft
                            </button>
                            <button type="button" @click="isPublished = '1'" 
                                :class="isPublished === '1' ? 'bg-emerald-600 text-white font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-800 font-medium'"
                                class="py-2 rounded-lg text-xs transition-all text-center">
                                Published
                            </button>
                        </div>
                    </div>

                    <!-- Attributes List -->
                    <div class="divide-y divide-slate-100 text-xs">
                        <div class="flex items-center justify-between py-2.5">
                            <div class="flex items-center gap-2 text-slate-500">
                                <span class="material-symbols-outlined text-[16px] text-slate-400">visibility</span>
                                <span>Visibility</span>
                            </div>
                            <span class="font-semibold text-slate-800">Public</span>
                        </div>

                        <div class="flex items-center justify-between py-2.5">
                            <div class="flex items-center gap-2 text-slate-500">
                                <span class="material-symbols-outlined text-[16px] text-slate-400">calendar_today</span>
                                <span>Schedule</span>
                            </div>
                            <span class="font-semibold text-slate-800">Immediately</span>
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

                    <!-- Side Action Buttons -->
                    <div class="pt-2 flex flex-col gap-2">
                        <button type="button" @click="submitPage(1)" class="w-full h-10 rounded-xl bg-slate-950 hover:bg-slate-800 text-white font-bold text-xs shadow-sm transition-all flex items-center justify-center gap-1.5">
                            <span class="material-symbols-outlined text-[16px]">publish</span>
                            <span>Publish Page</span>
                        </button>
                        <button type="button" @click="submitPage(0)" class="w-full h-9 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs transition-colors">
                            Save as Draft
                        </button>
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
                        <select id="placement_select" name="placement"
                            class="w-full h-9 px-3 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-800 font-medium focus:outline-none focus:bg-white focus:ring-1 focus:ring-black">
                            <option value="none" {{ old('placement', 'none') === 'none' ? 'selected' : '' }}>Do Not Display in Navigation</option>
                            <option value="collection" {{ old('placement') === 'collection' ? 'selected' : '' }}>Collection</option>
                            <option value="help_support" {{ old('placement') === 'help_support' ? 'selected' : '' }}>Help &amp; Support</option>
                            <option value="policies" {{ old('placement') === 'policies' ? 'selected' : '' }}>Policies</option>
                        </select>
                        <p class="text-[11px] text-slate-500 leading-normal">
                            Controls where this page link appears in the storefront Footer Menu. Syncs directly with Footer Menu (Draft pages remain hidden publicly).
                        </p>
                    </div>

                    <!-- Display Order (Rank) -->
                    <div class="space-y-1.5 pt-2 border-t border-slate-100">
                        <label class="text-xs font-bold text-slate-700 block">Display Order</label>
                        <input type="number" name="sort_order" min="0" value="{{ old('sort_order', 0) }}"
                            class="w-full h-9 px-3 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-800 focus:outline-none focus:bg-white focus:ring-1 focus:ring-black">
                        <p class="text-[11px] text-slate-500 leading-normal">
                            Determines link ranking within the selected placement column. Lower numbers appear first (e.g., 1, 2, 3).
                        </p>
                    </div>
                </div>

                <!-- Audit & Security Note -->
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 flex items-center gap-3">
                    <span class="material-symbols-outlined text-[20px] text-slate-400">shield</span>
                    <div class="text-[11px] text-slate-500">
                        <span class="font-bold text-slate-700 block">Single Editor Session</span>
                        Locking enabled. Unsaved work automatically buffered.
                    </div>
                </div>

            </div>

        </div>
    </form>
</div>

<!-- Include jQuery and Summernote Lite Scripts -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.js"></script>

<script>
    function addPageHandler() {
        return {
            title: '{{ old('title', '') }}',
            slug: '{{ old('slug', '') }}',
            editingSlug: false,
            metaTitle: '{{ old('meta_title', '') }}',
            metaDescription: '{{ old('meta_description', '') }}',
            excerpt: '{{ old('excerpt', '') }}',
            isPublished: '{{ old('is_published', '1') }}',

            handleTitleChange() {
                if (!this.editingSlug) {
                    this.slug = this.slugify(this.title);
                }
            },

            slugify(text) {
                return text.toString().toLowerCase()
                    .replace(/\s+/g, '-')
                    .replace(/[^\w\-]+/g, '')
                    .replace(/\-\-+/g, '-')
                    .replace(/^-+/, '')
                    .replace(/-+$/, '');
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

                document.getElementById('addPageForm').submit();
            }
        };
    }

    $(document).ready(function() {
        $('#summernote').summernote({
            placeholder: 'Compose your atelier page content here...',
            tabsize: 2,
            height: 440,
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
                    $('#stats-words').text(`Word count: ${words} words`);
                    $('#stats-chars').text(`${clean.length} characters`);
                }
            }
        });
    });
</script>
@endsection
