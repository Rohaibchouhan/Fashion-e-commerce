@extends('admin.layouts.app')

@section('title', 'Shipping')
@section('page_title', 'Shipping Methods & Carrier Logistics')

@section('content')
<div class="space-y-6 text-xs">
    @if($errors->any())
    <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 space-y-1">
        <div class="font-bold">Please fix the following validation errors:</div>
        @foreach($errors->all() as $error)
        <div>&bull; {{ $error }}</div>
        @endforeach
    </div>
    @endif

    <!-- Shipping Zones Management -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-4 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-slate-900 text-sm">Shipping Zones ({{ $zones->count() }})</h3>
                    <p class="text-[11px] text-slate-400">Precedence: Country + State match &gt; Country-only or State-only &gt; Global fallback</p>
                </div>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($zones as $zone)
                <div class="p-4 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-slate-900 text-sm">{{ $zone->name }}</span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-semibold {{ $zone->is_active ? 'bg-emerald-50 text-emerald-800' : 'bg-slate-100 text-slate-500' }}">
                                {{ $zone->is_active ? 'Active' : 'Inactive' }}
                            </span>
                            <span class="text-[11px] text-slate-400">{{ $zone->methods->count() }} methods</span>
                        </div>
                        <form action="{{ route('admin.shipping.zone.destroy', $zone->id) }}" method="POST" onsubmit="return confirm('Remove or deactivate zone \'{{ $zone->name }}\'?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-[11px] text-rose-600 hover:underline cursor-pointer">Delete / Deactivate</button>
                        </form>
                    </div>

                    <form action="{{ route('admin.shipping.zone.update', $zone->id) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-end">
                        @csrf
                        <div class="sm:col-span-3">
                            <label class="block font-semibold text-slate-600 mb-1">Zone Name *</label>
                            <input type="text" name="name" value="{{ $zone->name }}" required class="w-full px-2.5 py-1.5 rounded border border-slate-300">
                        </div>
                        <div class="sm:col-span-4">
                            <label class="block font-semibold text-slate-600 mb-1">Countries (comma-separated)</label>
                            <input type="text" name="countries_input" value="{{ implode(', ', $zone->countries ?? []) }}" placeholder="e.g. UNITED STATES, CANADA" class="w-full px-2.5 py-1.5 rounded border border-slate-300">
                        </div>
                        <div class="sm:col-span-3">
                            <label class="block font-semibold text-slate-600 mb-1">States / Regions (comma-separated)</label>
                            <input type="text" name="states_input" value="{{ implode(', ', $zone->states ?? []) }}" placeholder="Optional" class="w-full px-2.5 py-1.5 rounded border border-slate-300">
                        </div>
                        <div class="sm:col-span-2 flex items-center justify-between gap-2">
                            <label class="inline-flex items-center gap-1 cursor-pointer text-slate-700">
                                <input type="checkbox" name="is_active" value="1" {{ $zone->is_active ? 'checked' : '' }} class="rounded border-slate-300">
                                <span>Active</span>
                            </label>
                            <button type="submit" class="px-3 py-1.5 bg-slate-900 hover:bg-slate-800 text-white rounded font-medium cursor-pointer">Save</button>
                        </div>
                    </form>
                </div>
                @empty
                <div class="p-6 text-center text-slate-400">
                    No shipping zones defined yet. Unzoned methods apply globally.
                </div>
                @endforelse
            </div>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm h-fit">
            <h4 class="font-bold text-slate-900 text-sm mb-3">Add Shipping Zone</h4>
            <form action="{{ route('admin.shipping.zone.store') }}" method="POST" class="space-y-3">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Zone Name *</label>
                    <input type="text" name="name" value="{{ old('name') }}" placeholder="e.g. North America" required class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Countries (comma-separated)</label>
                    <input type="text" name="countries_input" value="{{ old('countries_input') }}" placeholder="e.g. United States, Canada" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">States / Provinces (comma-separated)</label>
                    <input type="text" name="states_input" value="{{ old('states_input') }}" placeholder="Leave blank for country-wide" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none">
                </div>
                <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                    <input type="checkbox" name="is_active" value="1" checked class="w-4 h-4 text-slate-950 rounded border-slate-300">
                    <span class="font-semibold text-slate-700">Active Zone</span>
                </label>
                <button type="submit" class="w-full py-2.5 bg-slate-950 hover:bg-slate-800 text-white font-semibold rounded-lg transition cursor-pointer">
                    Create Shipping Zone
                </button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Existing Shipping Methods -->
        <div class="lg:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-5 h-fit">
            @forelse($methods as $m)
            <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <span class="font-bold text-slate-900 text-sm">{{ $m->name }}</span>
                        <div class="font-mono text-[10px] text-slate-400">code: {{ $m->code }}</div>
                    </div>
                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold {{ $m->is_active ? 'bg-emerald-50 text-emerald-800' : 'bg-slate-100 text-slate-500' }}">
                        {{ $m->is_active ? 'Enabled' : 'Disabled' }}
                    </span>
                </div>

                <form action="{{ route('admin.shipping.method.update', $m->id) }}" method="POST" class="space-y-3 pt-2 border-t border-slate-100">
                    @csrf
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Display Name *</label>
                        <input type="text" name="name" value="{{ $m->name }}" required class="w-full px-2.5 py-1.5 rounded border border-slate-300">
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Description</label>
                        <input type="text" name="description" value="{{ $m->description }}" class="w-full px-2.5 py-1.5 rounded border border-slate-300">
                    </div>

                    @if($zones->isNotEmpty())
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Shipping Zone</label>
                        <select name="zone_id" class="w-full px-2.5 py-1.5 rounded border border-slate-300">
                            <option value="">All Zones / Default</option>
                            @foreach($zones as $zone)
                            <option value="{{ $zone->id }}" {{ (int) $m->zone_id === (int) $zone->id ? 'selected' : '' }}>
                                {{ $zone->name }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                    @endif

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Fee ($) *</label>
                            <input type="number" step="0.01" min="0" name="cost" value="{{ $m->cost }}" required class="w-full px-2.5 py-1.5 rounded border border-slate-300">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Free Over ($)</label>
                            <input type="number" step="0.01" min="0" name="min_order_free" value="{{ $m->min_order_free }}" placeholder="None" class="w-full px-2.5 py-1.5 rounded border border-slate-300">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Min Days *</label>
                            <input type="number" min="1" name="estimated_days_min" value="{{ $m->estimated_days_min }}" required class="w-full px-2.5 py-1.5 rounded border border-slate-300">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Max Days *</label>
                            <input type="number" min="1" name="estimated_days_max" value="{{ $m->estimated_days_max }}" required class="w-full px-2.5 py-1.5 rounded border border-slate-300">
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-2">
                        <label class="flex items-center space-x-1.5 text-slate-700 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" {{ $m->is_active ? 'checked' : '' }} class="rounded border-slate-300">
                            <span>Active</span>
                        </label>
                        <button type="submit" class="px-3 py-1.5 bg-slate-900 hover:bg-slate-800 text-white rounded font-medium cursor-pointer">Save</button>
                    </div>
                </form>

                <div class="pt-2 border-t border-slate-100 flex justify-end">
                    <form action="{{ route('admin.shipping.method.destroy', $m->id) }}" method="POST" onsubmit="return confirm('Remove or deactivate shipping method \'{{ $m->name }}\'?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-[11px] text-rose-600 hover:underline cursor-pointer">
                            Delete / Deactivate
                        </button>
                    </form>
                </div>
            </div>
            @empty
            <div class="md:col-span-2 bg-white p-8 rounded-xl border border-slate-200 text-center text-slate-400">
                No shipping methods configured yet.
            </div>
            @endforelse
        </div>

        <!-- Add New Shipping Method -->
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm h-fit">
            <h4 class="font-bold text-slate-900 text-sm mb-4">Add Shipping Method</h4>
            <form action="{{ route('admin.shipping.method.store') }}" method="POST" class="space-y-3">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Method Code *</label>
                    <input type="text" name="code" value="{{ old('code') }}" placeholder="e.g. same_day" required class="w-full px-3 py-2 rounded-lg border border-slate-300 font-mono text-[11px] lowercase focus:outline-none">
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Display Name *</label>
                    <input type="text" name="name" value="{{ old('name') }}" placeholder="e.g. Same-Day Courier" required class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none">
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Description</label>
                    <input type="text" name="description" value="{{ old('description') }}" placeholder="Optional delivery note" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none">
                </div>

                @if($zones->isNotEmpty())
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Shipping Zone</label>
                    <select name="zone_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none">
                        <option value="">All Zones / Default</option>
                        @foreach($zones as $zone)
                        <option value="{{ $zone->id }}" {{ (string) old('zone_id') === (string) $zone->id ? 'selected' : '' }}>
                            {{ $zone->name }}
                        </option>
                        @endforeach
                    </select>
                </div>
                @endif

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Fee ($) *</label>
                        <input type="number" step="0.01" min="0" name="cost" value="{{ old('cost', '0.00') }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Free Over ($)</label>
                        <input type="number" step="0.01" min="0" name="min_order_free" value="{{ old('min_order_free') }}" placeholder="Optional" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Min Days *</label>
                        <input type="number" min="1" name="estimated_days_min" value="{{ old('estimated_days_min', 3) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Max Days *</label>
                        <input type="number" min="1" name="estimated_days_max" value="{{ old('estimated_days_max', 5) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none">
                    </div>
                </div>

                <label class="inline-flex items-center gap-2 cursor-pointer select-none pt-1">
                    <input type="checkbox" name="is_active" value="1" checked class="w-4 h-4 text-slate-950 rounded border-slate-300">
                    <span class="font-semibold text-slate-700">Active for Checkout</span>
                </label>

                <button type="submit" class="w-full py-2.5 bg-slate-950 hover:bg-slate-800 text-white font-semibold rounded-lg transition cursor-pointer">
                    Create Shipping Method
                </button>
            </form>
        </div>
    </div>
</div>
@endsection

