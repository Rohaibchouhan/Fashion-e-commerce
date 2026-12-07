@extends('admin.layouts.app')

@section('title', 'Add New Story')
@section('page_title', 'Create Editorial Story')

@section('content')
<!-- Include jQuery and Summernote Lite -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.js"></script>

<style>
    /* Clean, modern Summernote styling for Tailwind */
    .note-editor.note-frame {
        border: 1px solid #e2e8f0 !important;
        border-radius: 1rem !important;
        overflow: hidden;
        background: #ffffff;
        box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
    }
    .note-toolbar {
        background: #f8fafc !important;
        border-bottom: 1px solid #e2e8f0 !important;
        padding: 8px 12px !important;
    }
    .note-btn {
        background: #ffffff !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: 0.5rem !important;
        font-size: 12px !important;
        padding: 5px 9px !important;
        color: #334155 !important;
    }
    .note-btn:hover {
        background: #f1f5f9 !important;
        color: #0f172a !important;
    }
    .note-editable {
        padding: 20px !important;
        font-size: 14px !important;
        line-height: 1.7 !important;
        color: #1e293b !important;
        min-height: 460px !important;
    }
    .note-statusbar {
        background: #f8fafc !important;
        border-top: 1px solid #f1f5f9 !important;
    }
</style>

<form id="storyForm" action="{{ route('admin.cms.blog.store') }}" method="POST" enctype="multipart/form-data" x-data="storyEditor()">
    @csrf

    <!-- Top Action Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200/80 mb-6">
        <div class="flex items-center space-x-3">
            <a href="{{ route('admin.cms.blog') }}" class="w-9 h-9 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 flex items-center justify-center transition shadow-2xs">
                <i class="fa-solid fa-arrow-left text-xs"></i>
            </a>
            <div>
                <h1 class="text-xl font-black text-slate-900 tracking-tight">Add New Editorial Story</h1>
                <p class="text-[11px] text-slate-400">Craft elevated fashion guides and journal articles</p>
            </div>
        </div>

        <div class="flex items-center space-x-2.5">
            <!-- Save as Draft Button -->
            <button type="button" @click="submitWithStatus('draft')" class="px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs flex items-center gap-1.5 transition shadow-2xs">
                <i class="fa-solid fa-pen text-[11px]"></i>
                <span>Save Draft</span>
            </button>

            <!-- Dynamic Action Button based on Selected Status -->
            <button type="button" @click="submitCurrentStatus()" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs flex items-center gap-1.5 shadow-sm transition">
                <template x-if="status === 'published'">
                    <span class="flex items-center gap-1.5">
                        <i class="fa-solid fa-paper-plane text-[11px]"></i>
                        <span>Publish Story</span>
                    </span>
                </template>
                <template x-if="status === 'scheduled'">
                    <span class="flex items-center gap-1.5">
                        <i class="fa-solid fa-clock text-[11px]"></i>
                        <span>Schedule Publication</span>
                    </span>
                </template>
                <template x-if="status === 'archived'">
                    <span class="flex items-center gap-1.5">
                        <i class="fa-solid fa-box-archive text-[11px]"></i>
                        <span>Archive Story</span>
                    </span>
                </template>
                <template x-if="status === 'draft'">
                    <span class="flex items-center gap-1.5">
                        <i class="fa-solid fa-floppy-disk text-[11px]"></i>
                        <span>Save Story</span>
                    </span>
                </template>
            </button>
        </div>
    </div>

    <!-- Main Two-Column Grid: Left Editor (70%) / Right Settings Panel (30%) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start text-xs">

        <!-- Left: Main Editorial Editor (8 Cols) -->
        <div class="lg:col-span-8 space-y-6">

            <!-- Card 1: Story Title & Slug -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
                <div>
                    <label class="block font-bold text-slate-700 uppercase tracking-wider text-[10px] mb-1.5">Story Title *</label>
                    <input
                        type="text"
                        name="title"
                        required
                        x-model="title"
                        @input="handleTitleChange"
                        placeholder="e.g. 5 Casual Looks For Any Day"
                        class="w-full px-4 py-3 rounded-xl border border-slate-200 text-base sm:text-lg font-bold text-slate-900 focus:ring-1 focus:ring-blue-600 focus:outline-none placeholder-slate-300">
                </div>

                <!-- URL Slug Editor -->
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="font-bold text-slate-500 uppercase tracking-wider text-[10px]">URL Slug</label>
                        <span class="text-[10px] text-slate-400">Auto-generated & editable</span>
                    </div>
                    <div class="flex rounded-xl border border-slate-200 bg-slate-50/50 overflow-hidden focus-within:ring-1 focus-within:ring-blue-600 focus-within:bg-white transition">
                        <span class="px-3.5 py-2 text-slate-400 text-xs font-mono border-r border-slate-200 select-none">https://wearday.com/blog/</span>
                        <input
                            type="text"
                            name="slug"
                            x-model="slug"
                            placeholder="url-friendly-slug"
                            class="w-full px-3 py-2 text-xs font-mono text-slate-800 bg-transparent focus:outline-none">
                    </div>
                </div>
            </div>

            <!-- Card 2: Short Summary / Excerpt -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-2">
                <div class="flex items-center justify-between">
                    <label class="font-bold text-slate-700 uppercase tracking-wider text-[10px]">Short Summary / Excerpt *</label>
                    <span class="text-[10px] text-slate-400">1–3 sentences for article cards & social previews</span>
                </div>
                <textarea
                    name="excerpt"
                    rows="3"
                    required
                    placeholder="Provide a concise, elegant synopsis of the styling advice or fabric guidance..."
                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs text-slate-800 focus:ring-1 focus:ring-blue-600 focus:outline-none leading-relaxed">{{ old('excerpt') }}</textarea>
            </div>

            <!-- Card 3: Featured Cover Image (Upload & Media Library) -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <div class="flex items-center gap-2">
                            <label class="font-bold text-slate-800 uppercase tracking-wider text-[11px]">Featured Cover Image</label>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-200/60">Hero Asset</span>
                        </div>
                        <p class="text-[11px] text-slate-400 mt-0.5">Hero image displayed at the top of the story, homepage strips, and in journal grids.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="openMediaLibrary('featured')"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold shadow-xs transition">
                            <i class="fa-solid fa-photo-film text-blue-400 text-xs"></i>
                            <span>Media Library</span>
                        </button>
                        <template x-if="featuredImage">
                            <button
                                type="button"
                                @click="featuredImage = ''"
                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl border border-rose-200 text-rose-600 hover:bg-rose-50 text-xs font-medium transition">
                                <i class="fa-solid fa-trash-can text-[10px]"></i>
                                <span>Remove</span>
                            </button>
                        </template>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                    <!-- Left: Upload, Media Selector & URL (7 Cols) -->
                    <div class="lg:col-span-7 space-y-3.5">
                        <!-- Direct Drag-and-Drop / File Upload Zone -->
                        <div
                            @dragover.prevent="isDraggingCover = true"
                            @dragleave.prevent="isDraggingCover = false"
                            @drop.prevent="handleCoverDrop($event)"
                            :class="isDraggingCover ? 'border-blue-500 bg-blue-50/70 scale-[1.01]' : 'border-slate-200 bg-slate-50/60 hover:bg-slate-50 hover:border-slate-300'"
                            class="relative border-2 border-dashed rounded-2xl p-5 text-center transition-all duration-150 cursor-pointer group"
                            @click="$refs.coverFileInput.click()">
                            
                            <input
                                type="file"
                                x-ref="coverFileInput"
                                @change="handleCoverFileSelect($event)"
                                accept="image/png,image/jpeg,image/webp,image/gif"
                                class="hidden">

                            <div class="space-y-2">
                                <div class="w-11 h-11 mx-auto rounded-2xl bg-white shadow-xs border border-slate-200/80 flex items-center justify-center text-blue-600 group-hover:scale-110 transition-transform">
                                    <template x-if="!isUploadingCover">
                                        <i class="fa-solid fa-cloud-arrow-up text-lg"></i>
                                    </template>
                                    <template x-if="isUploadingCover">
                                        <i class="fa-solid fa-spinner fa-spin text-lg text-blue-600"></i>
                                    </template>
                                </div>

                                <div x-show="!isUploadingCover">
                                    <div class="text-xs font-bold text-slate-800">
                                        <span>Drop your image here, or </span>
                                        <span class="text-blue-600 hover:underline">browse files</span>
                                    </div>
                                    <p class="text-[10px] text-slate-400 mt-0.5">Supports high-res JPG, PNG, WEBP, GIF up to 5MB</p>
                                </div>

                                <!-- Uploading Progress State -->
                                <div x-show="isUploadingCover" x-cloak class="space-y-1.5">
                                    <p class="text-xs font-semibold text-blue-700">Uploading cover image...</p>
                                    <div class="w-48 mx-auto bg-slate-200 rounded-full h-1.5 overflow-hidden">
                                        <div class="bg-blue-600 h-1.5 rounded-full transition-all duration-300" :style="'width: ' + coverUploadPercent + '%'"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Fast Action Row: Media Library & URL toggle -->
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="openMediaLibrary('featured')"
                                class="flex-1 inline-flex items-center justify-center gap-2 px-3 py-2 rounded-xl border border-slate-200 hover:border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition shadow-2xs">
                                <i class="fa-solid fa-images text-blue-600"></i>
                                <span>Choose from Media Library</span>
                            </button>
                            <button
                                type="button"
                                @click="showUrlInput = !showUrlInput"
                                :class="showUrlInput ? 'bg-slate-100 text-slate-900 border-slate-300 font-semibold' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50 font-medium'"
                                class="px-3 py-2 rounded-xl border text-xs transition inline-flex items-center gap-1.5 shadow-2xs">
                                <i class="fa-solid fa-link text-slate-400"></i>
                                <span>Image URL</span>
                            </button>
                        </div>

                        <!-- Manual URL input (visible when toggled or if featuredImage is empty) -->
                        <div x-show="showUrlInput || !featuredImage" class="space-y-1">
                            <label class="block font-medium text-slate-600 text-[10px] uppercase tracking-wider">Image Direct URL</label>
                            <div class="relative">
                                <input
                                    type="url"
                                    name="featured_image"
                                    x-model="featuredImage"
                                    placeholder="https://images.unsplash.com/... or /storage/blog/..."
                                    class="w-full pl-8 pr-3.5 py-2 rounded-xl border border-slate-200 text-xs font-mono text-slate-800 focus:ring-1 focus:ring-blue-600 focus:outline-none bg-white">
                                <i class="fa-solid fa-link absolute left-3 top-2.5 text-slate-300 text-xs"></i>
                            </div>
                            <p class="text-[10px] text-slate-400">Paste any public image link or CDN URL. Form will submit this value.</p>
                        </div>

                        <!-- Fallback hidden input when URL bar is collapsed but image exists -->
                        <div x-show="!showUrlInput && featuredImage">
                            <input type="hidden" name="featured_image" :value="featuredImage">
                        </div>
                    </div>

                    <!-- Right: Live Cover Preview (5 Cols) -->
                    <div class="lg:col-span-5">
                        <div class="relative aspect-16/9 rounded-2xl border-2 border-slate-200/90 bg-slate-50 overflow-hidden group shadow-xs">
                            <template x-if="featuredImage">
                                <div class="w-full h-full relative">
                                    <img :src="featuredImage" x-on:error="featuredImage = ''" class="w-full h-full object-cover">
                                    
                                    <!-- Quick overlay buttons on hover -->
                                    <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-2xs opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center gap-2 p-3">
                                        <button
                                            type="button"
                                            @click="openMediaLibrary('featured')"
                                            class="px-2.5 py-1.5 rounded-lg bg-white/95 hover:bg-white text-slate-900 text-xs font-bold shadow-md transition inline-flex items-center gap-1">
                                            <i class="fa-solid fa-photo-film text-blue-600 text-[10px]"></i>
                                            <span>Change</span>
                                        </button>
                                        <button
                                            type="button"
                                            @click="$refs.coverFileInput.click()"
                                            class="px-2.5 py-1.5 rounded-lg bg-white/95 hover:bg-white text-slate-900 text-xs font-bold shadow-md transition inline-flex items-center gap-1">
                                            <i class="fa-solid fa-upload text-blue-600 text-[10px]"></i>
                                            <span>Upload</span>
                                        </button>
                                        <button
                                            type="button"
                                            @click="featuredImage = ''"
                                            class="px-2.5 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-md transition inline-flex items-center gap-1">
                                            <i class="fa-solid fa-trash-can text-[10px]"></i>
                                            <span>Remove</span>
                                        </button>
                                    </div>

                                    <!-- Active Pill -->
                                    <div class="absolute bottom-2.5 left-2.5 px-2 py-0.5 rounded-md bg-slate-900/75 backdrop-blur-xs text-white text-[10px] font-semibold flex items-center gap-1.5">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                                        <span>Cover Active</span>
                                    </div>
                                </div>
                            </template>

                            <template x-if="!featuredImage">
                                <div class="w-full h-full flex flex-col items-center justify-center p-4 text-center text-slate-400 space-y-1.5">
                                    <div class="w-10 h-10 rounded-xl bg-slate-100 border border-slate-200/60 flex items-center justify-center text-slate-400">
                                        <i class="fa-regular fa-image text-xl"></i>
                                    </div>
                                    <p class="text-xs font-bold text-slate-600">No cover image specified</p>
                                    <p class="text-[10px] text-slate-400 max-w-[200px]">Upload a photo or choose one from your Media Library.</p>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card 4: Summernote WYSIWYG Article Editor -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-3">
                <div class="flex items-center justify-between">
                    <div>
                        <label class="font-bold text-slate-800 text-sm">Full Article Content</label>
                        <p class="text-[11px] text-slate-400">Format headings, blockquotes, images, embeds and tables using the Summernote rich editor.</p>
                    </div>
                </div>

                <!-- Summernote Editor Container -->
                <textarea id="summernote" name="content" required>{{ old('content') }}</textarea>
            </div>

        </div>

        <!-- Right: Story Settings Panel (4 Cols) -->
        <div class="lg:col-span-4 space-y-5">

            <!-- Panel 1: Publishing Settings -->
            <div x-data="{ open: true }" class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <button type="button" @click="open = !open" class="w-full p-4 bg-slate-50/75 border-b border-slate-100 flex items-center justify-between font-bold text-slate-800 text-xs">
                    <span class="flex items-center gap-2">
                        <i class="fa-solid fa-clock-rotate-left text-slate-400"></i>
                        <span>Publishing Settings</span>
                    </span>
                    <i class="fa-solid fa-chevron-down text-slate-400 text-[10px] transition-transform" :class="open ? 'rotate-180' : ''"></i>
                </button>

                <div x-show="open" class="p-4 space-y-4">
                    <!-- Status Selector -->
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Publication Status *</label>
                        <select name="status" x-model="status" required class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white font-medium text-xs focus:ring-1 focus:ring-blue-600 focus:outline-none">
                            <option value="draft">Save as Draft (Private)</option>
                            <option value="published">Publish Now (Publicly Visible)</option>
                            <option value="scheduled">Schedule Publication (Date & Time)</option>
                            <option value="archived">Archive (Hide from Website)</option>
                        </select>
                    </div>

                    <!-- Dynamic Scheduled DateTime Picker -->
                    <div x-show="status === 'scheduled'" x-cloak class="p-3 bg-blue-50/60 rounded-xl border border-blue-100 space-y-1.5">
                        <label class="block font-bold text-blue-900 text-[11px]">Scheduled Publish Date & Time *</label>
                        <input
                            type="datetime-local"
                            name="scheduled_at"
                            :required="status === 'scheduled'"
                            class="w-full px-3 py-1.5 rounded-lg border border-blue-200 bg-white text-xs text-blue-900 focus:outline-none">
                        <p class="text-[10px] text-blue-600 leading-tight">Story will automatically publish to readers once this time arrives.</p>
                    </div>

                    <!-- Custom Published At -->
                    <div x-show="status === 'published'" x-cloak>
                        <label class="block font-medium text-slate-600 mb-1 text-[11px]">Publish Date (Optional Backdate)</label>
                        <input
                            type="date"
                            name="published_at"
                            class="w-full px-3 py-1.5 rounded-xl border border-slate-200 text-xs text-slate-700 focus:outline-none">
                    </div>
                </div>
            </div>

            <!-- Panel 2: Organization (Category, Tags, Author) -->
            <div x-data="{ open: true }" class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <button type="button" @click="open = !open" class="w-full p-4 bg-slate-50/75 border-b border-slate-100 flex items-center justify-between font-bold text-slate-800 text-xs">
                    <span class="flex items-center gap-2">
                        <i class="fa-solid fa-folder-tree text-slate-400"></i>
                        <span>Organization</span>
                    </span>
                    <i class="fa-solid fa-chevron-down text-slate-400 text-[10px] transition-transform" :class="open ? 'rotate-180' : ''"></i>
                </button>

                <div x-show="open" class="p-4 space-y-4">
                    <!-- Category Select -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="font-semibold text-slate-700">Category *</label>
                            <a href="{{ route('admin.cms.blog.categories') }}" target="_blank" class="text-blue-600 hover:underline text-[10px]">+ Add Category</a>
                        </div>
                        <select name="category_id" required class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-medium focus:ring-1 focus:ring-blue-600 focus:outline-none">
                            <option value="">Select Category</option>
                            @foreach($categories as $c)
                            <option value="{{ $c->id }}" {{ old('category_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Author Select -->
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Author</label>
                        <select name="author_id" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-medium focus:ring-1 focus:ring-blue-600 focus:outline-none">
                            @foreach($authors as $a)
                            <option value="{{ $a->id }}" {{ auth()->id() == $a->id ? 'selected' : '' }}>{{ $a->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Multiple Tags Checkbox Pills -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="font-semibold text-slate-700">Assign Tags</label>
                            <a href="{{ route('admin.cms.blog.tags') }}" target="_blank" class="text-blue-600 hover:underline text-[10px]">+ Add Tag</a>
                        </div>
                        <div class="flex flex-wrap gap-1.5 max-h-36 overflow-y-auto p-2 bg-slate-50/60 rounded-xl border border-slate-200">
                            @forelse($tags as $t)
                            <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-slate-700 text-[11px] font-medium cursor-pointer hover:bg-slate-100 transition select-none">
                                <input type="checkbox" name="tag_ids[]" value="{{ $t->id }}" class="rounded border-slate-300 text-blue-600 focus:ring-0">
                                <span>{{ $t->name }}</span>
                            </label>
                            @empty
                            <p class="text-[11px] text-slate-400 p-1">No tags available.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            <!-- Panel 3: Featured & Engagement Toggles -->
            <div x-data="{ open: true }" class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <button type="button" @click="open = !open" class="w-full p-4 bg-slate-50/75 border-b border-slate-100 flex items-center justify-between font-bold text-slate-800 text-xs">
                    <span class="flex items-center gap-2">
                        <i class="fa-solid fa-sliders text-slate-400"></i>
                        <span>Featured & Engagement</span>
                    </span>
                    <i class="fa-solid fa-chevron-down text-slate-400 text-[10px] transition-transform" :class="open ? 'rotate-180' : ''"></i>
                </button>

                <div x-show="open" class="p-4 space-y-3">
                    <label class="flex items-center space-x-2.5 cursor-pointer">
                        <input type="checkbox" name="is_featured" value="1" class="rounded border-slate-300 text-amber-500 focus:ring-0">
                        <span class="font-semibold text-slate-700">Mark as Featured Story</span>
                    </label>

                    <label class="flex items-center space-x-2.5 cursor-pointer">
                        <input type="checkbox" name="allow_comments" value="1" checked class="rounded border-slate-300 text-blue-600 focus:ring-0">
                        <span class="font-semibold text-slate-700">Allow Customer Comments</span>
                    </label>
                </div>
            </div>

            <!-- Panel 4: SEO & Social Sharing Settings -->
            <div x-data="{ open: false }" class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <button type="button" @click="open = !open" class="w-full p-4 bg-slate-50/75 border-b border-slate-100 flex items-center justify-between font-bold text-slate-800 text-xs">
                    <span class="flex items-center gap-2">
                        <i class="fa-solid fa-globe text-slate-400"></i>
                        <span>SEO & Social Sharing</span>
                    </span>
                    <i class="fa-solid fa-chevron-down text-slate-400 text-[10px] transition-transform" :class="open ? 'rotate-180' : ''"></i>
                </button>

                <div x-show="open" x-cloak class="p-4 space-y-3.5">
                    <div>
                        <label class="block font-medium text-slate-700 mb-1 text-[11px]">Meta Title</label>
                        <input
                            type="text"
                            name="meta_title"
                            placeholder="Custom search engine title..."
                            class="w-full px-3 py-1.5 rounded-xl border border-slate-200 text-xs focus:outline-none">
                    </div>

                    <div>
                        <label class="block font-medium text-slate-700 mb-1 text-[11px]">Meta Description</label>
                        <textarea
                            name="meta_description"
                            rows="2"
                            placeholder="Search snippet summary..."
                            class="w-full px-3 py-1.5 rounded-xl border border-slate-200 text-xs focus:outline-none"></textarea>
                    </div>

                    <div>
                        <label class="block font-medium text-slate-700 mb-1 text-[11px]">Canonical URL</label>
                        <input
                            type="url"
                            name="canonical_url"
                            placeholder="https://..."
                            class="w-full px-3 py-1.5 rounded-xl border border-slate-200 text-xs focus:outline-none">
                    </div>

                    <div>
                        <label class="block font-medium text-slate-700 mb-1 text-[11px]">Social Sharing Image URL</label>
                        <input
                            type="url"
                            name="social_image"
                            placeholder="https://images.unsplash.com/..."
                            class="w-full px-3 py-1.5 rounded-xl border border-slate-200 text-xs focus:outline-none">
                    </div>
                </div>
            </div>

            <!-- Panel 5: Article Metrics (Live calculation) -->
            <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs space-y-2.5">
                <span class="font-bold text-slate-800 text-[11px] uppercase tracking-wider block">Live Story Metrics</span>
                <div class="grid grid-cols-2 gap-2 text-center">
                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                        <div class="text-base font-black text-slate-900" x-text="wordCount">0</div>
                        <div class="text-[10px] text-slate-400 font-semibold uppercase">Words</div>
                    </div>
                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                        <div class="text-base font-black text-blue-600"><span x-text="readingTime">1</span> min</div>
                        <div class="text-[10px] text-slate-400 font-semibold uppercase">Reading Time</div>
                    </div>
                </div>
            </div>

        </div>

    </div>

    <!-- Reusable Media Library Modal -->
    @include('admin.cms.blog.partials.media-modal')

</form>

<script>
function storyEditor() {
    return {
        title: '{{ old('title', '') }}',
        slug: '{{ old('slug', '') }}',
        status: '{{ old('status', 'draft') }}',
        featuredImage: '{{ old('featured_image', 'https://images.unsplash.com/photo-1515886657613-9f3515b0c78f?w=800&auto=format&fit=crop&q=80') }}',
        showUrlInput: false,
        wordCount: 0,
        readingTime: 1,

        // Cover upload state
        isDraggingCover: false,
        isUploadingCover: false,
        coverUploadPercent: 0,

        // Media Library modal state
        mediaModalOpen: false,
        mediaLoading: false,
        mediaSearch: '',
        mediaTab: 'all', // 'all', 'uploads', 'editorial'
        mediaTarget: 'featured', // 'featured' or 'summernote'
        selectedMedia: null,
        uploadedMediaItems: [],
        curatedMediaItems: [],
        isDraggingModal: false,
        isUploadingModal: false,
        modalUploadPercent: 0,

        handleTitleChange() {
            this.slug = this.slugify(this.title);
        },

        slugify(text) {
            return text.toString().toLowerCase().trim()
                .replace(/\s+/g, '-')
                .replace(/[^\w\-]+/g, '')
                .replace(/\-\-+/g, '-');
        },

        submitWithStatus(newStatus) {
            this.status = newStatus;
            document.querySelector('select[name="status"]').value = newStatus;
            if (typeof $ !== 'undefined' && $('#summernote').length) {
                $('#summernote').val($('#summernote').summernote('code'));
            }
            document.getElementById('storyForm').submit();
        },

        submitCurrentStatus() {
            if (typeof $ !== 'undefined' && $('#summernote').length) {
                $('#summernote').val($('#summernote').summernote('code'));
            }
            document.getElementById('storyForm').submit();
        },

        // ==========================================
        // MEDIA LIBRARY MODAL HANDLERS
        // ==========================================
        openMediaLibrary(target = 'featured') {
            this.mediaTarget = target;
            this.mediaModalOpen = true;
            if (this.uploadedMediaItems.length === 0 && this.curatedMediaItems.length === 0) {
                this.fetchMediaLibrary();
            }
        },

        closeMediaLibrary() {
            this.mediaModalOpen = false;
        },

        fetchMediaLibrary() {
            var self = this;
            self.mediaLoading = true;
            $.ajax({
                url: "{{ route('admin.cms.blog.media_library') }}",
                type: "GET",
                dataType: "json",
                success: function(response) {
                    self.mediaLoading = false;
                    if (response.success) {
                        self.uploadedMediaItems = response.uploads || [];
                        self.curatedMediaItems = response.curated || [];
                        // Preselect current featured image if matching
                        if (self.featuredImage) {
                            var match = self.uploadedMediaItems.find(function(i) { return i.url === self.featuredImage; }) ||
                                        self.curatedMediaItems.find(function(i) { return i.url === self.featuredImage; });
                            if (match) self.selectedMedia = match;
                        }
                    }
                },
                error: function() {
                    self.mediaLoading = false;
                }
            });
        },

        filteredMediaItems() {
            var items = [];
            if (this.mediaTab === 'all') {
                items = this.uploadedMediaItems.concat(this.curatedMediaItems);
            } else if (this.mediaTab === 'uploads') {
                items = this.uploadedMediaItems;
            } else if (this.mediaTab === 'editorial') {
                items = this.curatedMediaItems;
            }

            if (this.mediaSearch && this.mediaSearch.trim() !== '') {
                var q = this.mediaSearch.toLowerCase().trim();
                items = items.filter(function(i) {
                    return i.filename.toLowerCase().indexOf(q) !== -1;
                });
            }

            return items;
        },

        selectMediaItem(item) {
            this.selectedMedia = item;
        },

        confirmMediaSelection() {
            if (!this.selectedMedia) return;
            if (this.mediaTarget === 'featured') {
                this.featuredImage = this.selectedMedia.url;
                this.closeMediaLibrary();
            } else if (this.mediaTarget === 'summernote') {
                $('#summernote').summernote('insertImage', this.selectedMedia.url);
                this.closeMediaLibrary();
            }
        },

        copyMediaUrl(url) {
            if (!url) return;
            navigator.clipboard.writeText(url).then(function() {
                alert("Image URL copied to clipboard!");
            }).catch(function() {
                prompt("Copy URL:", url);
            });
        },

        deleteMediaItem(item) {
            if (!item || !item.path) return;
            if (!confirm("Are you sure you want to permanently delete '" + item.filename + "' from storage?")) {
                return;
            }

            var self = this;
            $.ajax({
                url: "{{ route('admin.cms.blog.media_library.delete') }}",
                type: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    path: item.path
                },
                success: function(response) {
                    if (response.success) {
                        self.uploadedMediaItems = self.uploadedMediaItems.filter(function(i) {
                            return i.url !== item.url;
                        });
                        if (self.selectedMedia?.url === item.url) {
                            self.selectedMedia = null;
                        }
                        if (self.featuredImage === item.url) {
                            self.featuredImage = '';
                        }
                    }
                },
                error: function(xhr) {
                    alert("Delete failed: " + (xhr.responseJSON?.message || "Server error."));
                }
            });
        },

        // ==========================================
        // DIRECT COVER IMAGE DRAG & DROP / UPLOAD
        // ==========================================
        handleCoverDrop(event) {
            this.isDraggingCover = false;
            var files = event.dataTransfer.files;
            if (files && files[0]) {
                this.uploadCoverFile(files[0]);
            }
        },

        handleCoverFileSelect(event) {
            var files = event.target.files;
            if (files && files[0]) {
                this.uploadCoverFile(files[0]);
            }
        },

        uploadCoverFile(file) {
            if (!file) return;
            if (!file.type.match(/^image\//)) {
                alert("Please select a valid image file (JPG, PNG, WEBP, GIF).");
                return;
            }
            if (file.size > 5 * 1024 * 1024) {
                alert("Image exceeds 5MB size limit.");
                return;
            }

            var self = this;
            self.isUploadingCover = true;
            self.coverUploadPercent = 25;

            var formData = new FormData();
            formData.append("image", file);
            formData.append("_token", "{{ csrf_token() }}");

            $.ajax({
                url: "{{ route('admin.cms.blog.upload_image') }}",
                type: "POST",
                data: formData,
                contentType: false,
                processData: false,
                xhr: function() {
                    var xhr = new window.XMLHttpRequest();
                    xhr.upload.addEventListener("progress", function(evt) {
                        if (evt.lengthComputable) {
                            var pct = Math.round((evt.loaded / evt.total) * 100);
                            self.coverUploadPercent = Math.min(95, pct);
                        }
                    }, false);
                    return xhr;
                },
                success: function(response) {
                    self.coverUploadPercent = 100;
                    setTimeout(function() {
                        self.isUploadingCover = false;
                        if (response.success && response.url) {
                            self.featuredImage = response.url;
                            self.uploadedMediaItems.unshift({
                                url: response.url,
                                filename: response.filename,
                                size: response.size,
                                updated_at: 'Just now',
                                source: 'upload',
                                path: response.path
                            });
                        }
                    }, 250);
                },
                error: function(xhr) {
                    self.isUploadingCover = false;
                    alert("Image upload failed: " + (xhr.responseJSON?.message || "File size or type invalid."));
                }
            });
        },

        // ==========================================
        // MODAL FILE DRAG & DROP / UPLOAD
        // ==========================================
        handleModalDrop(event) {
            this.isDraggingModal = false;
            var files = event.dataTransfer.files;
            if (files && files.length) {
                this.uploadModalFile(files[0]);
            }
        },

        handleModalFileSelect(event) {
            var files = event.target.files;
            if (files && files.length) {
                this.uploadModalFile(files[0]);
            }
        },

        uploadModalFile(file) {
            if (!file) return;
            if (!file.type.match(/^image\//)) {
                alert("Please select a valid image file.");
                return;
            }
            if (file.size > 5 * 1024 * 1024) {
                alert("Image exceeds 5MB size limit.");
                return;
            }

            var self = this;
            self.isUploadingModal = true;
            self.modalUploadPercent = 25;

            var formData = new FormData();
            formData.append("image", file);
            formData.append("_token", "{{ csrf_token() }}");

            $.ajax({
                url: "{{ route('admin.cms.blog.upload_image') }}",
                type: "POST",
                data: formData,
                contentType: false,
                processData: false,
                xhr: function() {
                    var xhr = new window.XMLHttpRequest();
                    xhr.upload.addEventListener("progress", function(evt) {
                        if (evt.lengthComputable) {
                            var pct = Math.round((evt.loaded / evt.total) * 100);
                            self.modalUploadPercent = Math.min(95, pct);
                        }
                    }, false);
                    return xhr;
                },
                success: function(response) {
                    self.modalUploadPercent = 100;
                    setTimeout(function() {
                        self.isUploadingModal = false;
                        if (response.success && response.url) {
                            var newItem = {
                                url: response.url,
                                filename: response.filename,
                                size: response.size,
                                updated_at: 'Just now',
                                source: 'upload',
                                path: response.path
                            };
                            self.uploadedMediaItems.unshift(newItem);
                            self.selectMediaItem(newItem);
                        }
                    }, 250);
                },
                error: function(xhr) {
                    self.isUploadingModal = false;
                    alert("Upload error: " + (xhr.responseJSON?.message || "File size or type invalid."));
                }
            });
        }
    };
}

$(document).ready(function() {
    $('#storyForm').on('submit', function() {
        if (typeof $ !== 'undefined' && $('#summernote').length) {
            $('#summernote').val($('#summernote').summernote('code'));
        }
    });

    // Custom Media Library button for Summernote
    var MediaLibraryButton = function (context) {
        var ui = $.summernote.ui;
        var button = ui.button({
            contents: '<i class="fa-solid fa-photo-film text-blue-600 mr-1"></i> <span class="font-semibold text-xs">Media Library</span>',
            tooltip: 'Insert Image from Media Library',
            click: function () {
                var scope = Alpine.$data(document.getElementById('storyForm'));
                if (scope) {
                    scope.openMediaLibrary('summernote');
                }
            }
        });
        return button.render();
    };

    $('#summernote').summernote({
        placeholder: 'Write your complete editorial styling guide or journal article here...',
        tabsize: 2,
        height: 480,
        toolbar: [
            ['style', ['style']],
            ['font', ['bold', 'italic', 'underline', 'strikethrough', 'clear']],
            ['fontname', ['fontname']],
            ['fontsize', ['fontsize']],
            ['color', ['color']],
            ['para', ['ul', 'ol', 'paragraph']],
            ['table', ['table']],
            ['insert', ['link', 'picture', 'video', 'hr']],
            ['media', ['mediaLibrary']],
            ['view', ['fullscreen', 'codeview', 'help']]
        ],
        buttons: {
            mediaLibrary: MediaLibraryButton
        },
        callbacks: {
            onChange: function(contents) {
                var text = contents.replace(/(<([^>]+)>)/gi, "").trim();
                var words = text ? text.split(/\s+/).length : 0;
                var editorScope = Alpine.$data(document.getElementById('storyForm'));
                if (editorScope) {
                    editorScope.wordCount = words;
                    editorScope.readingTime = Math.max(1, Math.ceil(words / 200));
                }
            },
            onImageUpload: function(files) {
                uploadSummernoteImage(files[0]);
            }
        }
    });

    function uploadSummernoteImage(file) {
        var data = new FormData();
        data.append("image", file);
        data.append("_token", "{{ csrf_token() }}");

        $.ajax({
            url: "{{ route('admin.cms.blog.upload_image') }}",
            cache: false,
            contentType: false,
            processData: false,
            data: data,
            type: "POST",
            success: function(response) {
                if (response.success && response.url) {
                    $('#summernote').summernote('insertImage', response.url);
                }
            },
            error: function(err) {
                alert("Image upload failed: " + (err.responseJSON?.message || "File size or type invalid."));
            }
        });
    }
});
</script>
@endsection
