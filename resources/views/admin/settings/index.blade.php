@extends('admin.layouts.app')

@section('title', 'Settings')
@section('page_title', 'Storefront Configuration & Business Rules')

@section('content')
<div class="max-w-4xl mx-auto bg-white p-6 rounded-xl border border-slate-200 shadow-sm text-xs">
    @if($errors->any())
    <div class="mb-5 p-3.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 space-y-1">
        <div class="font-bold">Please fix the following settings validation errors:</div>
        @foreach($errors->all() as $error)
        <div>&bull; {{ $error }}</div>
        @endforeach
    </div>
    @endif

    <form action="{{ route('admin.settings.update') }}" method="POST" class="space-y-6">
        @csrf

        <!-- General Info -->
        <div>
            <h4 class="font-bold text-slate-900 text-sm mb-3 pb-2 border-b border-slate-100 flex items-center space-x-2">
                <i class="fa-solid fa-store text-slate-400"></i>
                <span>General Store Identity</span>
            </h4>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Store Brand Name *</label>
                    <input type="text" name="store_name" value="{{ old('store_name', \App\Models\Setting::get('store_name', 'WearDay')) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Store Tagline</label>
                    <input type="text" name="store_tagline" value="{{ old('store_tagline', \App\Models\Setting::get('store_tagline')) }}" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Support Email</label>
                    <input type="email" name="store_email" value="{{ old('store_email', \App\Models\Setting::get('store_email')) }}" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Support Phone</label>
                    <input type="text" name="store_phone" value="{{ old('store_phone', \App\Models\Setting::get('store_phone')) }}" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div class="md:col-span-2">
                    <label class="block font-semibold text-slate-700 mb-1">Store & Warehouse Address</label>
                    <input type="text" name="store_address" value="{{ old('store_address', \App\Models\Setting::get('store_address')) }}" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div class="md:col-span-2 pt-1">
                    <input type="hidden" name="show_all_homepage_categories" value="0">
                    <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                        <input type="checkbox" name="show_all_homepage_categories" value="1" {{ old('show_all_homepage_categories', \App\Models\Setting::get('show_all_homepage_categories', true)) ? 'checked' : '' }} class="w-4 h-4 text-slate-950 rounded border-slate-300">
                        <span class="font-semibold text-slate-700">Show all active categories in homepage category slider</span>
                    </label>
                </div>
            </div>
        </div>

        <!-- Localization & Currency -->
        <div>
            <h4 class="font-bold text-slate-900 text-sm mb-3 pb-2 border-b border-slate-100 flex items-center space-x-2">
                <i class="fa-solid fa-globe text-slate-400"></i>
                <span>Localization & Currency</span>
            </h4>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Base Currency Code *</label>
                    <input type="text" name="currency" maxlength="3" value="{{ old('currency', \App\Models\Setting::get('currency', 'USD')) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 uppercase">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Currency Symbol *</label>
                    <input type="text" name="currency_symbol" maxlength="5" value="{{ old('currency_symbol', \App\Models\Setting::get('currency_symbol', '$')) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Operational Timezone *</label>
                    <input type="text" name="timezone" value="{{ old('timezone', \App\Models\Setting::get('timezone', 'America/New_York')) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
            </div>
        </div>

        <!-- Shipping & Tax -->
        <div>
            <h4 class="font-bold text-slate-900 text-sm mb-3 pb-2 border-b border-slate-100 flex items-center space-x-2">
                <i class="fa-solid fa-calculator text-slate-400"></i>
                <span>Checkout Rates & Thresholds</span>
            </h4>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Sales Tax Percentage (%) *</label>
                    <input type="number" step="0.01" min="0" max="100" name="tax_rate_percentage" value="{{ old('tax_rate_percentage', \App\Models\Setting::get('tax_rate_percentage', 8.00)) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Free Shipping Threshold ($) *</label>
                    <input type="number" step="0.01" min="0" name="free_shipping_threshold" value="{{ old('free_shipping_threshold', \App\Models\Setting::get('free_shipping_threshold', 50.00)) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Flat Rate Shipping Fee ($) *</label>
                    <input type="number" step="0.01" min="0" name="flat_shipping_rate" value="{{ old('flat_shipping_rate', \App\Models\Setting::get('flat_shipping_rate', 10.00)) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
            </div>
        </div>

        <!-- Returns Policy -->
        <div>
            <h4 class="font-bold text-slate-900 text-sm mb-3 pb-2 border-b border-slate-100 flex items-center space-x-2">
                <i class="fa-solid fa-rotate-left text-slate-400"></i>
                <span>Returns & Exchanges Policy</span>
            </h4>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Eligible Return Window (Days) *</label>
                    <input type="number" min="1" max="365" name="return_window_days" value="{{ old('return_window_days', \App\Models\Setting::get('return_window_days', 30)) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
            </div>
        </div>

        <div class="pt-4 border-t border-slate-200 flex justify-end">
            <button type="submit" class="px-6 py-2.5 bg-slate-950 hover:bg-slate-800 text-white font-semibold rounded-lg transition">
                Save Store Settings
            </button>
        </div>
    </form>
</div>
@endsection

