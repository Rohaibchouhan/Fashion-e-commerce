@extends('admin.layouts.app')

@section('title', 'CMS — Add New FAQ')
@section('page_title', 'Create Customer FAQ')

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
<div class="space-y-6 max-w-[1400px] mx-auto w-full text-slate-800" x-data="createFaqHandler()">

    <!-- Top Action / Context Bar -->
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div class="space-y-1">
            <div class="flex items-center gap-1.5 text-xs uppercase tracking-wider text-slate-400 font-bold">
                <a href="{{ route('admin.cms.pages') }}" class="text-slate-500 hover:text-slate-900 transition-colors">Content Management</a>
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                <a href="{{ route('admin.cms.pages', ['tab' => 'faqs']) }}" class="text-slate-500 hover:text-slate-900 transition-colors">Customer FAQs</a>
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                <span class="text-slate-900 font-bold">Add New FAQ</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">Create Customer FAQ</h1>
            <p class="text-xs text-slate-500 max-w-2xl">
                Add a clear question and informative answer to resolve frequent customer inquiries across the storefront.
            </p>
        </div>
        <div class="flex items-center gap-2.5 shrink-0">
            <a href="{{ route('admin.cms.pages', ['tab' => 'faqs']) }}" class="px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition-colors inline-flex items-center justify-center">
                Cancel
            </a>
            <button @click="submitFaq" type="button" class="px-4 py-2 rounded-lg bg-slate-950 hover:bg-slate-800 text-white text-xs font-semibold transition-all inline-flex items-center gap-1.5 shadow-sm">
                <span class="material-symbols-outlined text-[18px]">check</span>
                <span>Save FAQ</span>
            </button>
        </div>
    </div>

    <!-- Live Preview Notice Badge -->
    <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-xs flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 rounded-lg bg-slate-100 flex items-center justify-center text-slate-900">
                <span class="material-symbols-outlined text-[18px]">verified</span>
            </div>
            <div>
                <span class="text-xs font-bold text-slate-900 block">Omnichannel Policy Synced</span>
                <p class="text-[11px] text-slate-500">Changes publish immediately to digital lookbooks, mobile apps, and customer checkout portals.</p>
            </div>
        </div>
        <div class="hidden sm:flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-500">
            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
            <span>Store Sync Ready</span>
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

    <form action="{{ route('admin.cms.faqs.store') }}" method="POST" id="createFaqForm" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        @csrf
        <input type="hidden" name="is_active" :value="isActive ? 1 : 0">

        <!-- Primary Form Area (8 cols) -->
        <div class="lg:col-span-8 space-y-6">
            <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-5">
                <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                    <span class="text-[10px] font-bold uppercase tracking-widest text-slate-400">Question &amp; Content</span>
                    <span class="text-[11px] text-slate-400">* Indicates Required Field</span>
                </div>

                <!-- Question Input -->
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label for="faq-question" class="text-xs font-bold text-slate-900">Question <span class="text-red-500">*</span></label>
                        <span class="text-[11px] text-slate-400 font-mono" x-text="question.length + ' / 160'"></span>
                    </div>
                    <input type="text" name="question" id="faq-question" maxlength="160" x-model="question" required
                        placeholder="e.g. Can I modify or cancel my order after placement?"
                        class="w-full h-11 px-4 rounded-xl bg-slate-50 hover:bg-slate-100/50 focus:bg-white text-slate-900 text-xs font-medium border border-slate-200 focus:border-slate-900 focus:ring-0 focus:outline-none transition-all"
                        value="{{ old('question') }}">
                    <p class="text-[11px] text-slate-400 flex items-center gap-1">
                        <span class="material-symbols-outlined text-[14px]">info</span>
                        <span>Keep the question direct and phrased from the customer perspective.</span>
                    </p>
                </div>

                <!-- Category Selection -->
                <div class="space-y-1.5">
                    <label for="faq-category" class="text-xs font-bold text-slate-900">Category <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <select name="category" id="faq-category" x-model="category" required
                            class="w-full h-11 px-4 pr-10 rounded-xl bg-slate-50 hover:bg-slate-100/50 focus:bg-white text-slate-900 text-xs border border-slate-200 focus:border-slate-900 focus:outline-none transition-all appearance-none cursor-pointer">
                            <option value="" disabled selected>Select an inquiry taxonomy...</option>
                            <option value="sizing">Sizing &amp; Measurement</option>
                            <option value="shipping">Shipping &amp; Delivery</option>
                            <option value="returns">Returns &amp; Exchanges</option>
                            <option value="orders">Orders &amp; Checkout</option>
                        </select>
                        <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none text-[20px]">
                            unfold_more
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-400">Assigned collection dictates navigation nesting in the customer self-service directory.</p>
                </div>

                <!-- Answer Rich Text Area -->
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-bold text-slate-900">Answer <span class="text-red-500">*</span></label>
                        <span class="text-[11px] text-slate-400">Supports text, lists &amp; links</span>
                    </div>
                    
                    <div class="rounded-xl overflow-hidden border border-slate-200 bg-slate-50 focus-within:bg-white focus-within:border-slate-900 transition-all">
                        <!-- Simple Formatting Bar -->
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
                            <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Markdown &amp; Text</span>
                        </div>
                        <textarea name="answer" id="faq-answer" rows="7" x-model="answer" required
                            placeholder="Provide a thorough, helpful answer. You can include links to specific policy pages or tracking portals..."
                            class="w-full p-4 bg-transparent text-slate-900 text-xs leading-relaxed resize-y focus:outline-none">{{ old('answer') }}</textarea>
                    </div>
                    <p class="text-[11px] text-slate-400">Write authoritative atelier guidance matching customer questions.</p>
                </div>
            </div>

            <!-- Voice Architecture & Style Guide Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-xs flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Style &amp; Tone Guide</span>
                            <span class="material-symbols-outlined text-[16px] text-slate-400">menu_book</span>
                        </div>
                        <h3 class="text-xs font-bold text-slate-900 mb-1">WearDay Voice Architecture</h3>
                        <p class="text-[11px] text-slate-500 leading-relaxed">
                            Maintain an elevated, warm, and concise tone. Ensure atelier terms (e.g. Supima Cotton, Unfinished Hem) carry direct care recommendations.
                        </p>
                    </div>
                    <div class="mt-4 pt-3 border-t border-slate-100 flex items-center gap-1 text-slate-900 text-xs font-semibold">
                        <span class="material-symbols-outlined text-[15px]">arrow_outward</span>
                        <a href="{{ route('admin.cms.pages') }}" class="hover:underline">Review Copywriting Standards</a>
                    </div>
                </div>

                <div class="relative overflow-hidden rounded-2xl bg-slate-900 shadow-xs min-h-[160px] flex items-end p-5 text-white">
                    <div class="relative z-10">
                        <span class="text-[10px] font-bold uppercase tracking-widest text-slate-400">Customer Satisfaction KPI</span>
                        <p class="text-sm font-bold mt-1 text-white">88.4% First-Contact FAQ Deflection</p>
                        <p class="text-[11px] text-slate-400 mt-0.5">High-clarity answers reduce customer concierge response queues.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column (4 cols) -->
        <div class="lg:col-span-4 space-y-6">

            <!-- Publishing Controls Card -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs space-y-5">
                <div class="space-y-0.5 pb-3 border-b border-slate-100">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Publishing Controls</span>
                    <h3 class="text-xs font-bold text-slate-900">Visibility &amp; Sequence</h3>
                </div>

                <!-- Active Toggle -->
                <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-200/70">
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
                        <input type="number" name="sort_order" id="sort-order" min="1" value="{{ old('sort_order', 1) }}"
                            class="w-24 h-10 px-3 rounded-xl bg-slate-50 text-slate-900 text-xs font-bold text-center border border-slate-200 focus:bg-white focus:border-slate-900 focus:outline-none">
                        <span class="text-[11px] text-slate-400">Lowest number displays first in category.</span>
                    </div>
                </div>

                <!-- CTA Button -->
                <div class="pt-2">
                    <button type="button" @click="submitFaq" class="w-full h-10 rounded-xl bg-slate-950 hover:bg-slate-800 text-white font-bold text-xs shadow-sm transition-all flex items-center justify-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px]">check</span>
                        <span>Save FAQ</span>
                    </button>
                </div>
            </div>

            <!-- Storefront Placement Preview Card -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs space-y-3">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Storefront Placement</span>
                <div class="space-y-2 text-xs">
                    <div class="flex items-start gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-100">
                        <span class="material-symbols-outlined text-[18px] text-emerald-600 mt-0.5">check_circle</span>
                        <div>
                            <span class="font-bold text-slate-800 block">Help Center &amp; FAQ Hub</span>
                            <span class="text-[11px] text-slate-500">Categorized inside the customer knowledge directory.</span>
                        </div>
                    </div>
                    <div class="flex items-start gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-100">
                        <span class="material-symbols-outlined text-[18px] text-emerald-600 mt-0.5">check_circle</span>
                        <div>
                            <span class="font-bold text-slate-800 block">Contextual Checkout Drawers</span>
                            <span class="text-[11px] text-slate-500">Inquiries on sizing or shipping display on relevant store pages.</span>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </form>
</div>

<script>
    function createFaqHandler() {
        return {
            question: '{{ old('question', '') }}',
            category: '{{ old('category', '') }}',
            answer: `{{ old('answer', '') }}`,
            isActive: true,

            insertFormat(prefix, suffix) {
                const textarea = document.getElementById('faq-answer');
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

            submitFaq() {
                document.getElementById('createFaqForm').submit();
            }
        };
    }
</script>
@endsection
