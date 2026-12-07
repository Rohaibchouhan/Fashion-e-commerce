@extends('admin.layouts.app')

@section('title', 'Edit Coupon: ' . $coupon->code)
@section('page_title', 'Edit Coupon: ' . $coupon->code)

@section('content')
<div class="max-w-3xl space-y-6 text-xs">
    <div class="flex items-center justify-between">
        <a href="{{ route('admin.coupons') }}" class="text-slate-500 hover:text-slate-900 font-semibold">
            &larr; Back to Coupons
        </a>
        <span class="font-mono text-[11px] text-slate-500">
            {{ $coupon->used_count }} redemptions recorded (preserved on update)
        </span>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 space-y-5">
        @if($errors->any())
        <div class="p-3.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 space-y-1">
            <div class="font-bold">Please fix the following validation errors:</div>
            @foreach($errors->all() as $error)
            <div>&bull; {{ $error }}</div>
            @endforeach
        </div>
        @endif

        <form action="{{ route('admin.coupons.update', $coupon->id) }}" method="POST" class="space-y-4" onsubmit="this.querySelector('button[type=submit]').disabled=true;">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Coupon Code *</label>
                    <input type="text" name="code" value="{{ old('code', $coupon->code) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 uppercase font-mono focus:outline-none focus:ring-1 focus:ring-slate-950">
                    @error('code')
                    <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Description *</label>
                    <input type="text" name="description" value="{{ old('description', $coupon->description) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-slate-950">
                    @error('description')
                    <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Discount Type *</label>
                    <select name="type" required class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-slate-950">
                        <option value="percentage" {{ old('type', $coupon->type) === 'percentage' ? 'selected' : '' }}>Percentage (%)</option>
                        <option value="fixed" {{ old('type', $coupon->type) === 'fixed' ? 'selected' : '' }}>Fixed Cash ($)</option>
                    </select>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Value *</label>
                    <input type="number" step="0.01" name="value" value="{{ old('value', $coupon->value) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-slate-950">
                    @error('value')
                    <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Min Spend ($)</label>
                    <input type="number" step="0.01" name="min_spend" value="{{ old('min_spend', $coupon->min_spend) }}" placeholder="0.00" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-slate-950">
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Max Discount ($)</label>
                    <input type="number" step="0.01" name="max_discount" value="{{ old('max_discount', $coupon->max_discount) }}" placeholder="No limit" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-slate-950">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Total Usage Limit</label>
                    <input type="number" min="1" name="usage_limit_total" value="{{ old('usage_limit_total', $coupon->usage_limit_total) }}" placeholder="Unlimited" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-slate-950">
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Per-Customer Limit *</label>
                    <input type="number" min="1" name="usage_limit_per_customer" value="{{ old('usage_limit_per_customer', $coupon->usage_limit_per_customer ?? 1) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-slate-950">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Start Date (UTC)</label>
                    <input type="datetime-local" name="start_date" value="{{ old('start_date', $coupon->start_date ? $coupon->start_date->copy()->utc()->format('Y-m-d\TH:i') : '') }}" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-slate-950">
                    @error('start_date')
                    <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Expiry Date (UTC)</label>
                    <input type="datetime-local" name="end_date" value="{{ old('end_date', $coupon->end_date ? $coupon->end_date->copy()->utc()->format('Y-m-d\TH:i') : '') }}" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-slate-950">
                    <p class="text-[11px] text-slate-400 mt-1">Must be on or after the start date (UTC).</p>
                    @error('end_date')
                    <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Restrict to Categories (Optional)</label>
                    @php($selectedCatIds = array_map('intval', (array) old('category_ids', $coupon->categories->pluck('id')->all())))
                    <select name="category_ids[]" multiple size="5" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-[11px] focus:outline-none focus:ring-1 focus:ring-slate-950">
                        @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ in_array((int) $cat->id, $selectedCatIds, true) ? 'selected' : '' }}>
                            {{ $cat->name }}
                        </option>
                        @endforeach
                    </select>
                    <p class="text-[11px] text-slate-400 mt-1">Hold Ctrl/Cmd to select or deselect multiple categories.</p>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Restrict to Products (Optional)</label>
                    @php($selectedProdIds = array_map('intval', (array) old('product_ids', $coupon->products->pluck('id')->all())))
                    <select name="product_ids[]" multiple size="5" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-[11px] focus:outline-none focus:ring-1 focus:ring-slate-950">
                        @foreach($products as $prod)
                        <option value="{{ $prod->id }}" {{ in_array((int) $prod->id, $selectedProdIds, true) ? 'selected' : '' }}>
                            {{ $prod->name }} ({{ $prod->sku }})
                        </option>
                        @endforeach
                    </select>
                    <p class="text-[11px] text-slate-400 mt-1">Leave both empty for an unrestricted coupon. Variants inherit product eligibility.</p>
                </div>
            </div>

            <div class="pt-2 border-t border-slate-100">
                <label class="inline-flex items-center gap-2 cursor-pointer select-none pt-2">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $coupon->is_active ?? true) ? 'checked' : '' }} class="w-4 h-4 text-slate-950 rounded border-slate-300 focus:ring-slate-950">
                    <span class="font-semibold text-slate-700">Active Coupon</span>
                </label>
            </div>

            <div class="pt-4 flex items-center justify-end gap-3 border-t border-slate-100">
                <a href="{{ route('admin.coupons') }}" class="px-4 py-2 border border-slate-300 rounded-lg font-semibold text-slate-700 hover:bg-slate-50">
                    Cancel
                </a>
                <button type="submit" class="px-5 py-2 bg-slate-950 hover:bg-slate-800 text-white font-semibold rounded-lg transition shadow-sm cursor-pointer">
                    Save Coupon Changes
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
