<!-- MEDIA LIBRARY MODAL PARTIAL -->
<div
    x-show="mediaModalOpen"
    x-cloak
    class="fixed inset-0 z-50 overflow-y-auto"
    aria-labelledby="modal-title"
    role="dialog"
    aria-modal="true"
    @keydown.escape.window="closeMediaLibrary()">
    
    <!-- Backdrop with blur -->
    <div
        x-show="mediaModalOpen"
        x-transition:enter="ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"
        @click="closeMediaLibrary()"></div>

    <div class="flex min-h-full items-center justify-center p-3 sm:p-6 text-center">
        <div
            x-show="mediaModalOpen"
            x-transition:enter="ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave="ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            class="relative w-full max-w-5xl h-[88vh] bg-white rounded-3xl shadow-2xl border border-slate-200 flex flex-col overflow-hidden text-left"
            @click.stop>

            <!-- MODAL HEADER -->
            <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/75 flex flex-wrap items-center justify-between gap-4 flex-shrink-0">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-blue-600 text-white flex items-center justify-center shadow-xs">
                        <i class="fa-solid fa-photo-film text-base"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-base font-bold text-slate-900">Media Library</h3>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-blue-100 text-blue-800" x-text="filteredMediaItems().length + ' assets'"></span>
                        </div>
                        <p class="text-[11px] text-slate-500" x-text="mediaTarget === 'featured' ? 'Select or upload a hero image for this story' : 'Select an image to insert into the Summernote article body'"></p>
                    </div>
                </div>

                <div class="flex items-center gap-3 flex-1 max-w-md justify-end">
                    <!-- Search Input -->
                    <div class="relative w-full max-w-xs">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                        <input
                            type="text"
                            x-model="mediaSearch"
                            placeholder="Search images by name..."
                            class="w-full pl-8 pr-3 py-1.5 rounded-xl border border-slate-200 bg-white text-xs text-slate-800 placeholder-slate-400 focus:ring-1 focus:ring-blue-600 focus:outline-none">
                    </div>

                    <!-- Upload Button in Header -->
                    <button
                        type="button"
                        @click="$refs.modalFileInput.click()"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-xs transition flex-shrink-0">
                        <i class="fa-solid fa-cloud-arrow-up text-xs"></i>
                        <span>Upload New</span>
                    </button>
                    <input
                        type="file"
                        x-ref="modalFileInput"
                        @change="handleModalFileSelect($event)"
                        accept="image/png,image/jpeg,image/webp,image/gif"
                        multiple
                        class="hidden">

                    <!-- Close Modal Button -->
                    <button
                        type="button"
                        @click="closeMediaLibrary()"
                        class="w-8 h-8 rounded-xl border border-slate-200 hover:bg-slate-100 text-slate-400 hover:text-slate-700 flex items-center justify-center transition flex-shrink-0">
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>
            </div>

            <!-- MODAL SUB-BAR: Tabs & Drag Banner -->
            <div class="px-6 py-2.5 bg-white border-b border-slate-100 flex flex-wrap items-center justify-between gap-3 flex-shrink-0">
                <!-- Source Filter Tabs -->
                <div class="flex items-center gap-1.5 p-1 bg-slate-100/80 rounded-xl text-xs font-medium">
                    <button
                        type="button"
                        @click="mediaTab = 'all'"
                        :class="mediaTab === 'all' ? 'bg-white text-slate-900 shadow-2xs font-semibold' : 'text-slate-600 hover:text-slate-900'"
                        class="px-3 py-1 rounded-lg transition">
                        All Assets
                    </button>
                    <button
                        type="button"
                        @click="mediaTab = 'uploads'"
                        :class="mediaTab === 'uploads' ? 'bg-white text-slate-900 shadow-2xs font-semibold' : 'text-slate-600 hover:text-slate-900'"
                        class="px-3 py-1 rounded-lg transition flex items-center gap-1.5">
                        <i class="fa-solid fa-upload text-[10px] text-blue-600"></i>
                        <span>Your Uploads</span>
                        <span class="text-[10px] text-slate-400" x-text="'(' + uploadedMediaItems.length + ')'"></span>
                    </button>
                    <button
                        type="button"
                        @click="mediaTab = 'editorial'"
                        :class="mediaTab === 'editorial' ? 'bg-white text-slate-900 shadow-2xs font-semibold' : 'text-slate-600 hover:text-slate-900'"
                        class="px-3 py-1 rounded-lg transition flex items-center gap-1.5">
                        <i class="fa-solid fa-sparkles text-[10px] text-amber-500"></i>
                        <span>Curated Editorial</span>
                        <span class="text-[10px] text-slate-400" x-text="'(' + curatedMediaItems.length + ')'"></span>
                    </button>
                </div>

                <!-- Drag & drop notice or active upload status -->
                <div class="text-[11px] text-slate-500 flex items-center gap-2">
                    <template x-if="!isUploadingModal">
                        <span class="flex items-center gap-1 text-slate-400">
                            <i class="fa-solid fa-info-circle text-[10px]"></i>
                            <span>Tip: Drag & drop image files anywhere to upload instantly</span>
                        </span>
                    </template>
                    <template x-if="isUploadingModal">
                        <span class="flex items-center gap-1.5 text-blue-600 font-semibold animate-pulse">
                            <i class="fa-solid fa-spinner fa-spin text-xs"></i>
                            <span x-text="'Uploading file... ' + modalUploadPercent + '%'"></span>
                        </span>
                    </template>
                </div>
            </div>

            <!-- MODAL MAIN BODY: Grid + Sidebar Inspector -->
            <div
                class="flex-1 flex overflow-hidden relative"
                @dragover.prevent="isDraggingModal = true"
                @dragleave.prevent="isDraggingModal = false"
                @drop.prevent="handleModalDrop($event)">

                <!-- Drag Overlay -->
                <div
                    x-show="isDraggingModal"
                    x-cloak
                    class="absolute inset-0 z-40 bg-blue-600/10 backdrop-blur-2xs border-3 border-dashed border-blue-500 m-2 rounded-2xl flex flex-col items-center justify-center pointer-events-none transition-all">
                    <div class="w-16 h-16 rounded-3xl bg-white shadow-xl flex items-center justify-center text-blue-600 text-2xl mb-2 animate-bounce">
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                    </div>
                    <span class="text-sm font-bold text-blue-900">Drop your images here to upload</span>
                    <span class="text-xs text-blue-700">PNG, JPG, WEBP, GIF up to 5MB</span>
                </div>

                <!-- LEFT: Media Grid (Scrollable) -->
                <div class="flex-1 p-6 overflow-y-auto">
                    <!-- Loading State -->
                    <div x-show="mediaLoading" class="py-16 text-center text-slate-400 space-y-3">
                        <i class="fa-solid fa-circle-notch fa-spin text-3xl text-blue-600"></i>
                        <p class="text-xs font-medium text-slate-600">Loading library assets...</p>
                    </div>

                    <!-- Empty State -->
                    <div x-show="!mediaLoading && filteredMediaItems().length === 0" x-cloak class="py-16 text-center space-y-3">
                        <div class="w-14 h-14 mx-auto rounded-3xl bg-slate-100 flex items-center justify-center text-slate-400 text-2xl">
                            <i class="fa-regular fa-image"></i>
                        </div>
                        <h4 class="text-sm font-bold text-slate-700">No media assets found</h4>
                        <p class="text-xs text-slate-400 max-w-sm mx-auto">Try adjusting your search terms or upload new high-resolution images from your computer.</p>
                        <button
                            type="button"
                            @click="$refs.modalFileInput.click()"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-xs transition">
                            <i class="fa-solid fa-cloud-arrow-up"></i>
                            <span>Upload First Image</span>
                        </button>
                    </div>

                    <!-- Items Grid -->
                    <div x-show="!mediaLoading && filteredMediaItems().length > 0" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
                        <template x-for="item in filteredMediaItems()" :key="item.url">
                            <div
                                @click="selectMediaItem(item)"
                                @dblclick="confirmMediaSelection()"
                                :class="selectedMedia?.url === item.url ? 'ring-3 ring-blue-600 border-transparent shadow-md' : 'border-slate-200 hover:border-slate-300 hover:shadow-xs'"
                                class="group relative rounded-2xl border bg-slate-50 overflow-hidden cursor-pointer transition-all duration-150 flex flex-col">
                                
                                <!-- Thumbnail Container -->
                                <div class="relative aspect-4/3 bg-slate-200/60 overflow-hidden">
                                    <img
                                        :src="item.url"
                                        :alt="item.filename"
                                        loading="lazy"
                                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-200">

                                    <!-- Source Badge -->
                                    <div class="absolute top-2 left-2">
                                        <template x-if="item.source === 'upload'">
                                            <span class="px-2 py-0.5 rounded-md bg-slate-900/80 backdrop-blur-xs text-white text-[9px] font-bold">Uploaded</span>
                                        </template>
                                        <template x-if="item.source === 'editorial'">
                                            <span class="px-2 py-0.5 rounded-md bg-amber-500/90 backdrop-blur-xs text-white text-[9px] font-bold">Curated</span>
                                        </template>
                                    </div>

                                    <!-- Selection Checkmark -->
                                    <div
                                        x-show="selectedMedia?.url === item.url"
                                        x-cloak
                                        class="absolute top-2 right-2 w-6 h-6 rounded-full bg-blue-600 text-white flex items-center justify-center shadow-md animate-in zoom-in-75">
                                        <i class="fa-solid fa-check text-xs"></i>
                                    </div>
                                </div>

                                <!-- Filename & Size -->
                                <div class="p-2.5 bg-white flex-1 flex flex-col justify-between">
                                    <p class="text-[11px] font-semibold text-slate-800 truncate" :title="item.filename" x-text="item.filename"></p>
                                    <div class="flex items-center justify-between text-[10px] text-slate-400 mt-1">
                                        <span x-text="item.size || 'Web Asset'"></span>
                                        <span x-text="item.updated_at ? item.updated_at.split(',')[0] : ''"></span>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- RIGHT: Details Inspector (Fixed 280px) -->
                <div class="w-72 border-l border-slate-200 bg-slate-50/70 p-5 flex flex-col justify-between flex-shrink-0 overflow-y-auto">
                    <!-- When an item is selected -->
                    <template x-if="selectedMedia">
                        <div class="space-y-4">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Asset Details</span>

                            <!-- Preview Box -->
                            <div class="relative aspect-4/3 rounded-xl border border-slate-200 bg-white overflow-hidden shadow-xs">
                                <img :src="selectedMedia.url" class="w-full h-full object-cover">
                            </div>

                            <!-- Meta Fields -->
                            <div class="space-y-2 text-xs">
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-400 uppercase">File Name</label>
                                    <p class="font-medium text-slate-800 break-all text-[11px]" x-text="selectedMedia.filename"></p>
                                </div>
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-400 uppercase">Size</label>
                                        <p class="font-medium text-slate-800 text-[11px]" x-text="selectedMedia.size || 'External'"></p>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-400 uppercase">Source</label>
                                        <p class="font-medium text-slate-800 text-[11px]" x-text="selectedMedia.source === 'upload' ? 'Local Upload' : 'Editorial Gallery'"></p>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-400 uppercase">Full URL</label>
                                    <div class="flex items-center gap-1.5 mt-0.5">
                                        <input
                                            type="text"
                                            readonly
                                            :value="selectedMedia.url"
                                            class="w-full px-2 py-1 rounded-lg border border-slate-200 bg-white text-[10px] font-mono text-slate-600 focus:outline-none">
                                        <button
                                            type="button"
                                            @click="copyMediaUrl(selectedMedia.url)"
                                            class="p-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-slate-600 text-xs transition"
                                            title="Copy URL">
                                            <i class="fa-regular fa-copy"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Delete Option (only for user uploads) -->
                            <template x-if="selectedMedia.source === 'upload' && selectedMedia.path">
                                <div class="pt-2 border-t border-slate-200">
                                    <button
                                        type="button"
                                        @click="deleteMediaItem(selectedMedia)"
                                        class="w-full py-1.5 rounded-xl border border-rose-200 text-rose-600 hover:bg-rose-50 text-[11px] font-semibold transition flex items-center justify-center gap-1.5">
                                        <i class="fa-solid fa-trash-can text-[10px]"></i>
                                        <span>Delete from Storage</span>
                                    </button>
                                </div>
                            </template>
                        </div>
                    </template>

                    <!-- When no item is selected -->
                    <template x-if="!selectedMedia">
                        <div class="h-full flex flex-col items-center justify-center text-center p-4 text-slate-400 space-y-2">
                            <i class="fa-regular fa-hand-pointer text-2xl text-slate-300"></i>
                            <p class="text-xs font-semibold text-slate-600">No Image Selected</p>
                            <p class="text-[11px] text-slate-400">Click on any image thumbnail to inspect details or double-click to insert immediately.</p>
                        </div>
                    </template>
                </div>
            </div>

            <!-- MODAL FOOTER -->
            <div class="px-6 py-4 bg-slate-50 border-t border-slate-200/80 flex items-center justify-between flex-shrink-0">
                <div class="flex items-center gap-2">
                    <template x-if="selectedMedia">
                        <div class="flex items-center gap-2 text-xs font-medium text-slate-700">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span>Selected: <strong class="text-slate-900" x-text="selectedMedia.filename"></strong></span>
                        </div>
                    </template>
                    <template x-if="!selectedMedia">
                        <span class="text-xs text-slate-400">Click on an asset to select it</span>
                    </template>
                </div>

                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        @click="closeMediaLibrary()"
                        class="px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold transition">
                        Cancel
                    </button>
                    <button
                        type="button"
                        @click="confirmMediaSelection()"
                        :disabled="!selectedMedia"
                        :class="selectedMedia ? 'bg-blue-600 hover:bg-blue-700 text-white shadow-xs' : 'bg-slate-200 text-slate-400 cursor-not-allowed'"
                        class="px-5 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2">
                        <i class="fa-solid fa-check text-xs"></i>
                        <span x-text="mediaTarget === 'featured' ? 'Set as Cover Image' : 'Insert into Story'"></span>
                    </button>
                </div>
            </div>

        </div>
    </div>
</div>
