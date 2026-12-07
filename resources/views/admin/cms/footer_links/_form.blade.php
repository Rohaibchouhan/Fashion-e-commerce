@php
    $isEdit = isset($footerLink);
    $initialType = old('link_type', $isEdit ? $footerLink->link_type : 'cms_page');
    $initialColumn = old('column', $isEdit ? $footerLink->column : 'policies');
    $initialPageId = (string) old('page_id', $isEdit ? ($footerLink->page_id ?? '') : '');
    $initialStoreKey = (string) old('store_route_key', $isEdit ? ($footerLink->store_route_key ?? '') : '');
    $initialCategoryId = (string) old('category_id', $isEdit ? ($footerLink->category_id ?? '') : '');
    $initialCustomUrl = (string) old('custom_url', $isEdit ? ($footerLink->custom_url ?? '') : '');
@endphp

<div class="space-y-6" x-data="footerLinkForm({
    label: @js(old('label', $isEdit ? $footerLink->label : '')),
    linkType: @js($initialType),
    pageSearch: '',
    pageId: @js($initialPageId),
    storeKey: @js($initialStoreKey),
    categoryId: @js($initialCategoryId),
    customUrl: @js($initialCustomUrl),
})">
    @if ($errors->any())
        <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs space-y-1">
            <div class="font-bold">Please fix the following errors:</div>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Left Column: Link & Destination -->
        <div class="lg:col-span-8 bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs space-y-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Link Label <span class="text-rose-500">*</span></label>
                    <input type="text" name="label" x-model="label" required placeholder="e.g., Shipping & Returns Policy"
                        class="w-full h-10 px-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-900 focus:outline-none focus:bg-white focus:ring-1 focus:ring-black">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Footer Column <span class="text-rose-500">*</span></label>
                    <select name="column" required class="w-full h-10 px-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-900 focus:outline-none focus:bg-white focus:ring-1 focus:ring-black">
                        @foreach($columns as $key => $colName)
                            <option value="{{ $key }}" {{ $initialColumn === $key ? 'selected' : '' }}>{{ $colName }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Destination Type Selector -->
            <div class="space-y-2">
                <label class="block text-xs font-bold text-slate-700">Destination Type <span class="text-rose-500">*</span></label>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    @foreach(\App\Models\FooterLink::LINK_TYPES as $typeKey => $typeLabel)
                    <label class="cursor-pointer">
                        <input type="radio" name="link_type" value="{{ $typeKey }}" x-model="linkType" class="sr-only">
                        <div :class="linkType === '{{ $typeKey }}' ? 'border-slate-950 bg-slate-950 text-white shadow-sm' : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100'"
                            class="px-3 py-2.5 rounded-xl border text-center text-xs font-semibold transition-all">
                            {{ $typeLabel }}
                        </div>
                    </label>
                    @endforeach
                </div>
            </div>

            <!-- 1. Existing CMS Page (Searchable) -->
            <div x-show="linkType === 'cms_page'" class="space-y-3 p-4 rounded-xl bg-slate-50 border border-slate-200/80">
                <div class="flex items-center justify-between gap-2">
                    <label class="text-xs font-bold text-slate-800">Select Existing CMS Page</label>
                    <span class="text-[11px] text-slate-500">URL resolves automatically to <code class="font-mono">/pages/{slug}</code></span>
                </div>
                <input type="text" x-model="pageSearch" placeholder="Search CMS pages by title or slug..."
                    class="w-full h-9 px-3 rounded-lg bg-white border border-slate-200 text-xs text-slate-800 focus:outline-none focus:ring-1 focus:ring-black">
                <select name="page_id" x-model="pageId" @change="onSelectPage($event)" :disabled="linkType !== 'cms_page'"
                    class="w-full h-10 px-3 rounded-lg bg-white border border-slate-200 text-xs text-slate-900 focus:outline-none focus:ring-1 focus:ring-black">
                    <option value="">-- Choose a CMS Page --</option>
                    @foreach($pages as $p)
                        <option value="{{ $p->id }}" data-title="{{ $p->title }}" data-slug="{{ $p->slug }}"
                            x-show="!pageSearch || '{{ strtolower($p->title . ' ' . $p->slug) }}'.includes(pageSearch.toLowerCase())">
                            {{ $p->title }} (/pages/{{ $p->slug }}) {{ $p->is_published ? '• Published' : '• Draft' }}
                        </option>
                    @endforeach
                </select>
                <p class="text-[11px] text-slate-500">Only published CMS pages are rendered on the live storefront. Selecting a page already in the Footer Menu updates its placement without creating a duplicate.</p>
            </div>

            <!-- 2. Existing Store Page -->
            <div x-show="linkType === 'store_page'" class="space-y-2 p-4 rounded-xl bg-slate-50 border border-slate-200/80" style="display: none;">
                <label class="text-xs font-bold text-slate-800 block">Select Existing Store Page</label>
                <select name="store_route_key" x-model="storeKey" @change="onSelectStore($event)" :disabled="linkType !== 'store_page'"
                    class="w-full h-10 px-3 rounded-lg bg-white border border-slate-200 text-xs text-slate-900 focus:outline-none focus:ring-1 focus:ring-black">
                    <option value="">-- Choose a Storefront Route --</option>
                    @foreach($storePages as $key => $info)
                        <option value="{{ $key }}" data-label="{{ $info['label'] }}">{{ $info['label'] }} ({{ $info['url'] }})</option>
                    @endforeach
                </select>
            </div>

            <!-- 3. Product Category -->
            <div x-show="linkType === 'category'" class="space-y-2 p-4 rounded-xl bg-slate-50 border border-slate-200/80" style="display: none;">
                <label class="text-xs font-bold text-slate-800 block">Select Product Category</label>
                <select name="category_id" x-model="categoryId" @change="onSelectCategory($event)" :disabled="linkType !== 'category'"
                    class="w-full h-10 px-3 rounded-lg bg-white border border-slate-200 text-xs text-slate-900 focus:outline-none focus:ring-1 focus:ring-black">
                    <option value="">-- Choose a Category --</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" data-name="{{ $cat->name }}">{{ $cat->name }} (/shop?category={{ $cat->slug }})</option>
                    @endforeach
                </select>
            </div>

            <!-- 4. Custom URL -->
            <div x-show="linkType === 'custom_url'" class="space-y-2 p-4 rounded-xl bg-slate-50 border border-slate-200/80" style="display: none;">
                <label class="text-xs font-bold text-slate-800 block">Custom URL</label>
                <input type="text" name="custom_url" x-model="customUrl" :disabled="linkType !== 'custom_url'"
                    placeholder="/lookbook or https://instagram.com/wearday"
                    class="w-full h-10 px-3 rounded-lg bg-white border border-slate-200 text-xs font-mono text-slate-900 focus:outline-none focus:ring-1 focus:ring-black">
                <p class="text-[11px] text-slate-500">Enter a relative storefront path starting with <code class="font-mono">/</code> or an <code class="font-mono">https://</code> URL.</p>
            </div>
        </div>

        <!-- Right Column: Display Order & Visibility -->
        <div class="lg:col-span-4 space-y-6">
            <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs space-y-4">
                <h2 class="text-sm font-bold text-slate-900 pb-3 border-b border-slate-100">Display &amp; Status</h2>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Display Order</label>
                    <input type="number" name="sort_order" min="0" value="{{ old('sort_order', $isEdit ? $footerLink->sort_order : 0) }}"
                        class="w-full h-9 px-3 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-900 focus:outline-none focus:bg-white focus:ring-1 focus:ring-black">
                    <p class="text-[11px] text-slate-500 mt-1">Lower numbers appear first within the selected column.</p>
                </div>

                <div class="flex items-center justify-between pt-2 border-t border-slate-100">
                    <div>
                        <span class="text-xs font-bold text-slate-700 block">Active in Footer</span>
                        <span class="text-[11px] text-slate-500">Inactive links are hidden from the storefront.</span>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" class="sr-only peer" {{ old('is_active', $isEdit ? $footerLink->is_active : true) ? 'checked' : '' }}>
                        <div class="w-9 h-5 bg-slate-200 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-slate-950"></div>
                    </label>
                </div>

                <div class="flex items-center justify-between pt-2 border-t border-slate-100">
                    <div>
                        <span class="text-xs font-bold text-slate-700 block">Highlight Link</span>
                        <span class="text-[11px] text-slate-500">Accent color (e.g., Sale &amp; Archive).</span>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="hidden" name="is_highlight" value="0">
                        <input type="checkbox" name="is_highlight" value="1" class="sr-only peer" {{ old('is_highlight', $isEdit ? $footerLink->is_highlight : false) ? 'checked' : '' }}>
                        <div class="w-9 h-5 bg-slate-200 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-rose-600"></div>
                    </label>
                </div>

                <div class="pt-3 border-t border-slate-100 flex flex-col gap-2">
                    <button type="submit" class="w-full h-10 rounded-xl bg-slate-950 hover:bg-slate-800 text-white font-bold text-xs shadow-sm transition-all">
                        {{ $isEdit ? 'Update Footer Link' : 'Save Footer Link' }}
                    </button>
                    <a href="{{ route('admin.cms.pages', ['tab' => 'footer']) }}" class="w-full h-9 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs flex items-center justify-center transition-colors">
                        Cancel
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function footerLinkForm(init) {
    return {
        label: init.label || '',
        linkType: init.linkType || 'cms_page',
        pageSearch: init.pageSearch || '',
        pageId: init.pageId || '',
        storeKey: init.storeKey || '',
        categoryId: init.categoryId || '',
        customUrl: init.customUrl || '',

        onSelectPage(e) {
            const opt = e.target.options[e.target.selectedIndex];
            if (!this.label && opt && opt.dataset.title) {
                this.label = opt.dataset.title;
            }
        },
        onSelectStore(e) {
            const opt = e.target.options[e.target.selectedIndex];
            if (!this.label && opt && opt.dataset.label) {
                this.label = opt.dataset.label;
            }
        },
        onSelectCategory(e) {
            const opt = e.target.options[e.target.selectedIndex];
            if (!this.label && opt && opt.dataset.name) {
                this.label = opt.dataset.name;
            }
        }
    };
}
</script>
