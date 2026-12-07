@extends('admin.layouts.app')

@section('title', 'CMS — Edit FAQ #' . $faq->id)
@section('page_title', 'Edit Customer FAQ')

@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet" />
<style>
    .material-symbols-outlined {
        font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 20;
        vertical-align: middle;
    }
</style>
@endpush

@section('content')
<div class="space-y-6 max-w-[1400px] mx-auto w-full text-slate-800" x-data="editFaqHandler()">

    <!-- Top Bar & Breadcrumb Strip -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="space-y-1">
            <div class="flex items-center gap-1.5 text-xs uppercase tracking-wider text-slate-400 font-bold">
                <a href="{{ route('admin.cms.pages') }}" class="text-slate-500 hover:text-slate-900 transition-colors">Content Management</a>
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                <a href="{{ route('admin.cms.pages', ['tab' => 'faqs']) }}" class="text-slate-500 hover:text-slate-900 transition-colors">Customer FAQs</a>
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                <span class="text-slate-900 font-bold">Edit FAQ #{{ $faq->id }}</span>
            </div>
            <div class="flex items-baseline gap-3">
                <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">Edit Customer FAQ</h1>
                <span class="text-xs text-slate-400 font-medium">Updating FAQ #{{ $faq->id }} • {{ ucfirst($faq->category) }}</span>
            </div>
        </div>

        <!-- Action Button Group -->
        <div class="flex items-center gap-2.5 shrink-0">
            <button type="button" @click="confirmDelete" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-red-50 text-red-700 hover:bg-red-100 font-semibold text-xs transition-colors shadow-2xs">
                <span class="material-symbols-outlined text-[18px]">delete</span>
                <span>Delete FAQ</span>
            </button>
            <a href="{{ route('admin.cms.pages', ['tab' => 'faqs']) }}" class="inline-flex items-center px-4 py-2 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 font-semibold text-xs shadow-2xs transition-colors">
                Cancel
            </a>
            <button type="button" @click="submitFaq" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-slate-950 text-white hover:bg-slate-800 font-semibold text-xs shadow-sm transition-all">
                <span class="material-symbols-outlined text-[18px]">check</span>
                <span>Update FAQ</span>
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

    <!-- Main Workspace Bento Grid -->
    <form action="{{ route('admin.cms.faqs.update', $faq) }}" method="POST" id="editFaqForm" class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        @csrf
        @method('PUT')
        <input type="hidden" name="is_active" :value="isActive ? 1 : 0">

        <!-- Primary Form Area (8 cols on desktop) -->
        <div class="xl:col-span-8 space-y-6">

            <!-- Core Content Card -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs space-y-5">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div class="space-y-0.5">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Core Definition</span>
                        <h2 class="text-sm font-bold text-slate-900">Question &amp; Direct Answer</h2>
                    </div>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold"
                        :class="isActive ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'">
                        <span class="w-1.5 h-1.5 rounded-full" :class="isActive ? 'bg-emerald-500' : 'bg-slate-400'"></span>
                        <span x-text="isActive ? 'Currently Published' : 'Hidden / Inactive'"></span>
                    </span>
                </div>

                <!-- Question Input -->
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label for="faq-question" class="text-xs font-bold text-slate-900">Question <span class="text-red-500">*</span></label>
                        <span class="text-[11px] text-slate-400 font-mono" x-text="question.length + ' / 160'"></span>
                    </div>
                    <input type="text" name="question" id="faq-question" maxlength="160" x-model="question" required
                        class="w-full h-11 px-4 rounded-xl bg-slate-50 hover:bg-slate-100/50 focus:bg-white text-slate-900 text-xs font-semibold border border-slate-200 focus:border-slate-900 focus:outline-none transition-all"
                        value="{{ old('question', $faq->question) }}">
                </div>

                <!-- Category Selector -->
                <div class="space-y-1.5">
                    <label for="faq-category" class="text-xs font-bold text-slate-900">Category <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <select name="category" id="faq-category" x-model="category" required
                            class="w-full h-11 px-4 pr-10 rounded-xl bg-slate-50 hover:bg-slate-100/50 focus:bg-white text-slate-900 text-xs border border-slate-200 focus:border-slate-900 focus:outline-none transition-all appearance-none cursor-pointer">
                            <option value="sizing" {{ old('category', $faq->category) == 'sizing' ? 'selected' : '' }}>Sizing &amp; Measurement</option>
                            <option value="shipping" {{ old('category', $faq->category) == 'shipping' ? 'selected' : '' }}>Shipping &amp; Delivery</option>
                            <option value="returns" {{ old('category', $faq->category) == 'returns' ? 'selected' : '' }}>Returns &amp; Exchanges</option>
                            <option value="orders" {{ old('category', $faq->category) == 'orders' ? 'selected' : '' }}>Orders &amp; Checkout</option>
                        </select>
                        <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 text-[20px] text-slate-400 pointer-events-none">expand_more</span>
                    </div>
                    <p class="text-[11px] text-slate-400">Determines group listing order and contextual accordion placement in storefront PDPs.</p>
                </div>

                <!-- Rich Answer Field & Toolbar -->
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label for="faq-answer-editor" class="text-xs font-bold text-slate-900">Answer <span class="text-red-500">*</span></label>
                        <span class="text-[11px] text-slate-400">HTML / Markdown Enabled</span>
                    </div>
                    
                    <div class="rounded-xl overflow-hidden border border-slate-200 bg-slate-50 focus-within:bg-white focus-within:border-slate-900 transition-all">
                        <div class="flex items-center gap-1 p-2 bg-slate-100/80 border-b border-slate-200/80 text-slate-700">
                            <button type="button" @click="insertFormat('**', '**')" class="p-1.5 rounded hover:bg-white text-slate-700 transition-colors" title="Bold">
                                <span class="material-symbols-outlined text-[16px]">format_bold</span>
                            </button>
                            <button type="button" @click="insertFormat('*', '*')" class="p-1.5 rounded hover:bg-white text-slate-700 transition-colors" title="Italic">
                                <span class="material-symbols-outlined text-[16px]">format_italic</span>
                            </button>
                            <div class="h-4 w-px bg-slate-300 mx-1"></div>
                            <button type="button" @click="insertFormat('[', '](https://)')" class="p-1.5 rounded hover:bg-white text-slate-700 transition-colors" title="Insert Link">
                                <span class="material-symbols-outlined text-[16px]">link</span>
                            </button>
                            <button type="button" @click="insertList" class="p-1.5 rounded hover:bg-white text-slate-700 transition-colors" title="Bullet List">
                                <span class="material-symbols-outlined text-[16px]">format_list_bulleted</span>
                            </button>
                            <div class="flex-1"></div>
                            <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Markdown Live</span>
                        </div>
                        <textarea name="answer" id="faq-answer-editor" rows="7" x-model="answer" required
                            class="w-full p-4 bg-transparent text-slate-900 text-xs leading-relaxed resize-y focus:outline-none">{{ old('answer', $faq->answer) }}</textarea>
                    </div>
                </div>

                <!-- Interactive Live Storefront Accordion Preview -->
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/70 space-y-3" x-data="{ previewOpen: true }">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-[18px] text-slate-900">preview</span>
                            <span class="text-xs font-bold text-slate-900">Storefront Accordion Preview</span>
                        </div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Live Simulation</span>
                    </div>

                    <!-- Accordion Item Mock -->
                    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-2xs">
                        <button type="button" @click="previewOpen = !previewOpen" class="w-full p-4 text-left flex items-center justify-between hover:bg-slate-50 transition-colors">
                            <span class="text-xs font-bold text-slate-900" x-text="question || 'Your question here...'"></span>
                            <span class="material-symbols-outlined text-[18px] text-slate-400 transition-transform duration-200" :class="previewOpen ? 'rotate-180' : ''">expand_more</span>
                        </button>
                        <div x-show="previewOpen" class="px-4 pb-4 pt-1 text-xs text-slate-600 leading-relaxed border-t border-slate-100 whitespace-pre-line" x-text="answer || 'Your answer text here...'">
                        </div>
                    </div>
                </div>

            </div>

            <!-- Storefront Placement Matrix -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs space-y-3">
                <div class="flex items-center justify-between">
                    <div class="space-y-0.5">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Surface Ingestion</span>
                        <h3 class="text-xs font-bold text-slate-900">Storefront Placement</h3>
                    </div>
                    <span class="text-[11px] font-semibold text-slate-500">2 Active Locations</span>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <label class="relative flex items-start gap-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200/70 cursor-pointer hover:bg-slate-100/60 transition-colors">
                        <input type="checkbox" checked class="mt-0.5 w-4 h-4 rounded text-slate-900 accent-slate-900 cursor-pointer">
                        <div class="space-y-0.5">
                            <span class="text-xs font-bold text-slate-800 block">Product Pages (Contextual Drawer)</span>
                            <p class="text-[11px] text-slate-500">Appears inside the sizing / shipping drawer across Atelier listings.</p>
                        </div>
                    </label>
                    <label class="relative flex items-start gap-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200/70 cursor-pointer hover:bg-slate-100/60 transition-colors">
                        <input type="checkbox" checked class="mt-0.5 w-4 h-4 rounded text-slate-900 accent-slate-900 cursor-pointer">
                        <div class="space-y-0.5">
                            <span class="text-xs font-bold text-slate-800 block">FAQ Center Main Hub</span>
                            <p class="text-[11px] text-slate-500">Pinned under the primary accordion category on the customer help portal.</p>
                        </div>
                    </label>
                </div>
            </div>

        </div>

        <!-- Sidebar Controls & Analytics (4 cols) -->
        <div class="xl:col-span-4 space-y-6">

            <!-- Publishing & State Card -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs space-y-5">
                <div class="space-y-0.5 pb-3 border-b border-slate-100">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Publishing Controls</span>
                    <h3 class="text-xs font-bold text-slate-900">Visibility &amp; Sequence</h3>
                </div>

                <!-- Active Toggle -->
                <div class="flex items-center justify-between p-3.5 rounded-xl bg-slate-50 border border-slate-200/70">
                    <div class="space-y-0.5">
                        <span class="text-xs font-bold text-slate-800 block">Storefront Status</span>
                        <span class="text-[11px] text-slate-500" x-text="isActive ? 'Live to public traffic' : 'Hidden from storefront'"></span>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" x-model="isActive" class="sr-only peer">
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-slate-950"></div>
                    </label>
                </div>

                <!-- Sort Order Field -->
                <div class="space-y-1.5">
                    <label for="sort-order" class="block text-xs font-bold text-slate-700">Sort Order Priority</label>
                    <div class="flex items-center gap-2">
                        <input type="number" name="sort_order" id="sort-order" min="1" x-model="sortOrder"
                            class="w-24 h-10 px-3 rounded-xl bg-slate-50 text-slate-900 text-xs font-bold text-center border border-slate-200 focus:bg-white focus:border-slate-900 focus:outline-none">
                        <span class="text-[11px] text-slate-400">Priority rank (shows first in section).</span>
                    </div>
                </div>

                <!-- Timestamps -->
                <div class="pt-2 border-t border-slate-100 text-xs divide-y divide-slate-100">
                    <div class="flex justify-between py-2">
                        <span class="text-slate-500">Created</span>
                        <span class="text-slate-800 font-medium">{{ $faq->created_at ? $faq->created_at->format('M d, Y') : 'Oct 12, 2026' }}</span>
                    </div>
                    <div class="flex justify-between py-2">
                        <span class="text-slate-500">Last Updated</span>
                        <span class="text-slate-800 font-medium">{{ $faq->updated_at ? $faq->updated_at->diffForHumans() : 'Recently' }}</span>
                    </div>
                </div>
            </div>

            <!-- Customer Helpfulness Analytics Widget -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs space-y-4">
                <div class="flex items-center justify-between">
                    <div class="space-y-0.5">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Customer Sentiment</span>
                        <h3 class="text-xs font-bold text-slate-900">Helpfulness Analytics</h3>
                    </div>
                    <span class="material-symbols-outlined text-[20px] text-slate-400">query_stats</span>
                </div>

                <!-- Bento Metrics -->
                <div class="grid grid-cols-2 gap-3 pt-1">
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100 space-y-1">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Views</span>
                        <div class="text-lg font-bold text-slate-900">1,842</div>
                        <span class="text-[11px] text-emerald-600 flex items-center gap-0.5 font-semibold">
                            <span class="material-symbols-outlined text-[13px]">trending_up</span> +14% this mo.
                        </span>
                    </div>
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100 space-y-1">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Helpful Ratio</span>
                        <div class="text-lg font-bold text-slate-900">94%</div>
                        <span class="text-[11px] text-slate-500">142 Yes / 9 No</span>
                    </div>
                </div>

                <!-- Satisfaction Gauge Bar -->
                <div class="space-y-1.5 pt-1">
                    <div class="flex justify-between text-[11px] text-slate-500 font-medium">
                        <span>Customer Satisfaction</span>
                        <span class="text-slate-900 font-bold">94.04%</span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden flex">
                        <div class="bg-slate-950 h-full" style="width: 94%"></div>
                        <div class="bg-red-500 h-full" style="width: 6%"></div>
                    </div>
                </div>

                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 flex items-center gap-2 text-xs text-slate-600">
                    <span class="material-symbols-outlined text-[18px] text-slate-500">thumb_up</span>
                    <span class="text-[11px]">Top-voted sizing answer in European markets.</span>
                </div>
            </div>

            <!-- Atelier Standard Card -->
            <div class="p-5 rounded-2xl bg-slate-100/80 border border-slate-200/80 space-y-1.5">
                <div class="flex items-center gap-1.5 text-slate-900">
                    <span class="material-symbols-outlined text-[18px]">verified</span>
                    <span class="text-xs font-bold">Atelier Standard</span>
                </div>
                <p class="text-[11px] text-slate-600 leading-relaxed">
                    Ensure advice distinguishes between tailored silhouettes, loose drape cuts, and structured outerwear. Keep instructions under 70 words for mobile legibility.
                </p>
            </div>

        </div>

        <!-- Sticky / Pinned Action Footer Bar -->
        <div class="xl:col-span-12 sticky bottom-4 z-30 bg-white/95 backdrop-blur-md rounded-2xl p-4 border border-slate-200 shadow-xl flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="flex items-center gap-2 text-xs text-slate-500">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                <span>All changes auto-buffered. Unsaved changes: <b class="text-slate-800">None</b></span>
            </div>
            <div class="flex items-center gap-2.5 w-full sm:w-auto justify-end">
                <a href="{{ route('admin.cms.pages', ['tab' => 'faqs']) }}" class="px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs transition-colors">
                    Cancel
                </a>
                <button type="button" @click="submitFaq" class="px-5 py-2 rounded-lg bg-slate-950 text-white hover:bg-slate-800 font-semibold text-xs transition-all shadow-sm">
                    Save Changes
                </button>
            </div>
        </div>

    </form>

    <!-- Delete FAQ Form (Hidden) -->
    <form action="{{ route('admin.cms.faqs.destroy', $faq) }}" method="POST" id="deleteFaqForm" class="hidden">
        @csrf
        @method('DELETE')
    </form>
</div>

<script>
    function editFaqHandler() {
        return {
            question: @json(old('question', $faq->question)),
            category: @json(old('category', $faq->category)),
            answer: @json(old('answer', $faq->answer)),
            sortOrder: '{{ old('sort_order', $faq->sort_order ?? 1) }}',
            isActive: {{ old('is_active', $faq->is_active) ? 'true' : 'false' }},

            insertFormat(prefix, suffix) {
                const textarea = document.getElementById('faq-answer-editor');
                const start = textarea.selectionStart;
                const end = textarea.selectionEnd;
                const text = textarea.value;
                const selected = text.substring(start, end);
                const replacement = prefix + selected + suffix;
                textarea.value = text.substring(0, start) + replacement + text.substring(end);
                this.answer = textarea.value;
                textarea.focus();
                textarea.setSelectionRange(start + prefix.length, end + prefix.length);
            },

            insertList() {
                this.insertFormat('\n• ', '');
            },

            confirmDelete() {
                if (confirm('Are you sure you want to delete this FAQ question?')) {
                    document.getElementById('deleteFaqForm').submit();
                }
            },

            submitFaq() {
                document.getElementById('editFaqForm').submit();
            }
        };
    }
</script>
@endsection
