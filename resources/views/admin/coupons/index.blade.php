@extends('admin.layouts.app')

@section('title', 'Coupons')
@section('page_title', 'Discount Coupons & Promotional Campaigns')

@section('content')
<div class="space-y-6 text-xs">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-4 border-b border-slate-200 font-bold text-slate-900">
                Active Promotional Coupons
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-slate-50 text-slate-500 font-semibold uppercase tracking-wider text-[10px] border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3">Code</th>
                            <th class="px-4 py-3">Discount</th>
                            <th class="px-4 py-3">Min Spend</th>
                            <th class="px-4 py-3">Redemptions</th>
                            <th class="px-4 py-3">Restrictions</th>
                            <th class="px-4 py-3">Active Window (UTC)</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($coupons as $coup)
                        <tr class="hover:bg-slate-50/50 transition">
                            <td class="px-4 py-3 font-mono font-bold text-slate-900">{{ $coup->code }}</td>
                            <td class="px-4 py-3 font-semibold text-emerald-700">
                                {{ $coup->type === 'percentage' ? "{$coup->value}% OFF" : "\${$coup->value} OFF" }}
                            </td>
                            <td class="px-4 py-3 text-slate-600">${{ number_format($coup->min_spend ?? 0, 2) }}</td>
                            <td class="px-4 py-3 text-slate-600 font-medium">
                                {{ $coup->used_count }}{{ $coup->usage_limit_total ? " / {$coup->usage_limit_total}" : '' }} used
                            </td>
                            <td class="px-4 py-3 text-[11px] text-slate-600">
                                @if($coup->products->isEmpty() && $coup->categories->isEmpty())
                                    <span class="text-slate-400">Unrestricted</span>
                                @else
                                    @if($coup->categories->isNotEmpty())
                                        <div>{{ $coup->categories->count() }} {{ \Illuminate\Support\Str::plural('category', $coup->categories->count()) }}</div>
                                    @endif
                                    @if($coup->products->isNotEmpty())
                                        <div>{{ $coup->products->count() }} {{ \Illuminate\Support\Str::plural('product', $coup->products->count()) }}</div>
                                    @endif
                                @endif
                            </td>
                            <td class="px-4 py-3 text-[11px] text-slate-500">
                                @if($coup->start_date || $coup->end_date)
                                    <div>{{ $coup->start_date ? 'From ' . $coup->start_date->format('M d, Y H:i') : 'Immediate' }}</div>
                                    <div>{{ $coup->end_date ? 'Until ' . $coup->end_date->format('M d, Y H:i') : 'No expiry' }}</div>
                                @else
                                    <span>Always</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <form action="{{ route('admin.coupons.toggle', $coup->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-2 py-0.5 rounded text-[10px] font-semibold {{ $coup->is_active ? 'bg-emerald-50 text-emerald-800' : 'bg-slate-100 text-slate-500' }}">
                                        {{ $coup->is_active ? 'Active' : 'Disabled' }}
                                    </button>
                                </form>
                            </td>
                            <td class="px-4 py-3 text-right space-x-3 whitespace-nowrap">
                                <a href="{{ route('admin.coupons.edit', $coup->id) }}" class="text-indigo-600 font-semibold hover:underline">Edit</a>
                                <form action="{{ route('admin.coupons.destroy', $coup->id) }}" method="POST" class="inline" onsubmit="return confirm('Delete coupon \'{{ $coup->code }}\'?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-rose-600 hover:underline">Delete</button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm h-fit">
            <h4 class="font-bold text-slate-900 text-sm mb-4">Create Promo Code</h4>
            @if($errors->any())
            <div class="mb-4 p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-[11px] space-y-1">
                @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
                @endforeach
            </div>
            @endif
            <form action="{{ route('admin.coupons.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Coupon Code *</label>
                    <input type="text" name="code" value="{{ old('code') }}" placeholder="e.g. SUMMER25" required class="w-full px-3 py-2 rounded-lg border border-slate-300 uppercase font-mono focus:outline-none">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Discount Type *</label>
                        <select name="type" required class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none">
                            <option value="percentage" {{ old('type') === 'percentage' ? 'selected' : '' }}>Percentage (%)</option>
                            <option value="fixed" {{ old('type') === 'fixed' ? 'selected' : '' }}>Fixed Cash ($)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Value *</label>
                        <input type="number" step="0.01" name="value" value="{{ old('value') }}" required placeholder="e.g. 15" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Min Spend ($)</label>
                        <input type="number" step="0.01" name="min_spend" value="{{ old('min_spend') }}" placeholder="0.00" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Max Discount ($)</label>
                        <input type="number" step="0.01" name="max_discount" value="{{ old('max_discount') }}" placeholder="No limit" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Total Usage Limit</label>
                        <input type="number" min="1" name="usage_limit_total" value="{{ old('usage_limit_total') }}" placeholder="Unlimited" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Per-Customer Limit *</label>
                        <input type="number" min="1" name="usage_limit_per_customer" value="{{ old('usage_limit_per_customer', 1) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Start Date (UTC)</label>
                        <input type="datetime-local" name="start_date" value="{{ old('start_date') }}" class="w-full px-2.5 py-2 rounded-lg border border-slate-300 text-[11px] focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Expiry Date (UTC)</label>
                        <input type="datetime-local" name="end_date" value="{{ old('end_date') }}" class="w-full px-2.5 py-2 rounded-lg border border-slate-300 text-[11px] focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Description *</label>
                    <input type="text" name="description" value="{{ old('description') }}" placeholder="e.g. 15% off first wardrobe order" required class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none">
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Restrict to Categories (Optional)</label>
                    <select name="category_ids[]" multiple size="4" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-[11px] focus:outline-none">
                        @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ in_array($cat->id, (array) old('category_ids', [])) ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Restrict to Products (Optional)</label>
                    <select name="product_ids[]" multiple size="4" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-[11px] focus:outline-none">
                        @foreach($products as $prod)
                        <option value="{{ $prod->id }}" {{ in_array($prod->id, (array) old('product_ids', [])) ? 'selected' : '' }}>{{ $prod->name }} ({{ $prod->sku }})</option>
                        @endforeach
                    </select>
                    <p class="text-[10px] text-slate-400 mt-1">Leave both empty for an unrestricted store-wide coupon. Hold Ctrl/Cmd to select multiple.</p>
                </div>

                <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                    <input type="checkbox" name="is_active" value="1" checked class="w-4 h-4 text-slate-950 rounded border-slate-300">
                    <span class="font-semibold text-slate-700 text-xs">Active Immediately</span>
                </label>

                <button type="submit" class="w-full py-2.5 bg-slate-950 hover:bg-slate-800 text-white font-semibold rounded-lg transition cursor-pointer">
                    Activate Coupon
                </button>
            </form>
        </div>

    </div>
</div>
@endsection

