@extends('admin.layouts.app')

@section('title', 'Business Intelligence & Operations')
@section('page_title', 'Business Intelligence & Operations')
@section('page_subtitle', 'Real-time store metrics, fulfillment pipeline, and boutique catalog')

@section('content')
<div class="space-y-7">

    <!-- BEGIN: RevenueCardsRow -->
    <section class="grid grid-cols-1 md:grid-cols-3 gap-5" data-purpose="revenue-metrics-grid">
        <!-- Total Revenue Lifetime -->
        <div class="bg-white border border-[#E8ECEF] rounded-lg p-5 flex flex-col justify-between relative shadow-xs hover:border-[#D0D5DD] transition-all">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold tracking-wider text-[#6B7280] uppercase whitespace-nowrap">TOTAL REVENUE (LIFETIME)</span>
                <span class="w-6 h-6 rounded bg-[#F8F9FA] border border-[#E8ECEF] text-[#111111] flex items-center justify-center font-bold text-xs font-mono flex-shrink-0">$</span>
            </div>
            <div class="mt-4">
                <div class="flex flex-wrap items-baseline gap-2">
                    <span class="text-3xl font-bold tracking-tight text-[#111111] font-mono whitespace-nowrap">${{ number_format($totalRevenue, 2) }}</span>
                    <span class="text-[11px] font-semibold text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-100 flex items-center gap-0.5 whitespace-nowrap flex-shrink-0">
                        <svg class="w-3 h-3 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M4.5 19.5l15-15m0 0H8.25m11.25 0v11.25" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                        +14.2%
                    </span>
                </div>
                <div class="flex items-center gap-1.5 mt-2.5 text-xs text-[#6B7280]">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 flex-shrink-0"></span>
                    <span class="truncate">All captured payments settled & verified</span>
                </div>
            </div>
        </div>

        <!-- Monthly Revenue -->
        <div class="bg-white border border-[#E8ECEF] rounded-lg p-5 flex flex-col justify-between shadow-xs hover:border-[#D0D5DD] transition-all">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold tracking-wider text-[#6B7280] uppercase whitespace-nowrap">MONTHLY REVENUE</span>
                <span class="w-6 h-6 rounded bg-[#F8F9FA] border border-[#E8ECEF] text-neutral-700 flex items-center justify-center flex-shrink-0">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 9v7.5" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                </span>
            </div>
            <div class="mt-4">
                <div class="flex flex-wrap items-baseline gap-2">
                    <span class="text-3xl font-bold tracking-tight text-[#111111] font-mono whitespace-nowrap">${{ number_format($monthlyRevenue, 2) }}</span>
                    <span class="text-[11px] font-semibold text-neutral-600 bg-neutral-100 px-1.5 py-0.5 rounded border border-neutral-200 whitespace-nowrap flex-shrink-0">Current Cycle</span>
                </div>
                <div class="flex items-center gap-1.5 mt-2.5 text-xs text-[#6B7280]">
                    <svg class="w-3.5 h-3.5 text-neutral-400 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                    <span class="truncate">Current calendar month ({{ now()->format('F') }})</span>
                </div>
            </div>
        </div>

        <!-- Today's Revenue -->
        <div class="bg-white border border-[#E8ECEF] rounded-lg p-5 flex flex-col justify-between shadow-xs hover:border-[#D0D5DD] transition-all">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold tracking-wider text-[#6B7280] uppercase whitespace-nowrap">TODAY'S REVENUE</span>
                <span class="w-6 h-6 rounded bg-[#F8F9FA] border border-[#E8ECEF] text-neutral-700 flex items-center justify-center flex-shrink-0">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                </span>
            </div>
            <div class="mt-4">
                <div class="flex flex-wrap items-baseline gap-2">
                    <span class="text-3xl font-bold tracking-tight text-[#111111] font-mono whitespace-nowrap">${{ number_format($todayRevenue, 2) }}</span>
                    <span class="text-[11px] font-semibold text-neutral-500 bg-neutral-100 px-1.5 py-0.5 rounded border border-neutral-200 whitespace-nowrap flex-shrink-0">{{ $todayRevenue > 0 ? 'Active Volume' : 'Awaiting Orders' }}</span>
                </div>
                <div class="flex items-center gap-1.5 mt-2.5 text-xs text-[#6B7280]">
                    <span class="w-1.5 h-1.5 rounded-full {{ $todayRevenue > 0 ? 'bg-emerald-500' : 'bg-neutral-300' }} flex-shrink-0"></span>
                    <span class="truncate">Real-time daily capture ({{ config('app.timezone', 'UTC-05:00') }})</span>
                </div>
            </div>
        </div>
    </section>
    <!-- END: RevenueCardsRow -->

    <!-- BEGIN: OrderStatusPipelineRow -->
    <section class="bg-white border border-[#E8ECEF] rounded-lg p-5 shadow-xs" data-purpose="order-status-metrics-row">
        <div class="flex items-center justify-between mb-4 pb-3 border-b border-[#F0F2F5]">
            <div class="flex items-center gap-2">
                <h2 class="text-xs font-bold uppercase tracking-wider text-[#111111]">Fulfillment Pipeline Overview</h2>
                <span class="text-[10px] text-[#6B7280] font-mono">{{ $totalOrders }} Total Orders Tracked</span>
            </div>
            <span class="text-[11px] text-[#6B7280] hidden sm:inline">Automated Status Engine</span>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-6 gap-3">
            <!-- Total Orders -->
            <div class="bg-[#F8F9FA] border border-[#E8ECEF] rounded-md p-3.5 text-center">
                <div class="text-[10px] font-semibold text-[#6B7280] uppercase tracking-wider">TOTAL ORDERS</div>
                <div class="text-2xl font-bold text-[#111111] mt-1 font-mono">{{ $totalOrders }}</div>
                <div class="text-[10px] text-neutral-400 mt-0.5">Lifetime batch</div>
            </div>
            <!-- Pending Review -->
            <div class="bg-white border border-amber-200 rounded-md p-3.5 text-center relative overflow-hidden">
                <div class="absolute top-0 left-0 right-0 h-0.5 bg-amber-500"></div>
                <div class="text-[10px] font-semibold text-amber-800 uppercase tracking-wider">PENDING REVIEW</div>
                <div class="text-2xl font-bold text-amber-700 mt-1 font-mono">{{ $pendingOrders }}</div>
                <div class="text-[10px] text-amber-600 mt-0.5">Requires audit</div>
            </div>
            <!-- Processing -->
            <div class="bg-white border border-neutral-300 rounded-md p-3.5 text-center relative overflow-hidden">
                <div class="absolute top-0 left-0 right-0 h-0.5 bg-neutral-900"></div>
                <div class="text-[10px] font-semibold text-neutral-700 uppercase tracking-wider">PROCESSING</div>
                <div class="text-2xl font-bold text-[#111111] mt-1 font-mono">{{ $processingOrders }}</div>
                <div class="text-[10px] text-neutral-500 mt-0.5">At warehouse</div>
            </div>
            <!-- Dispatched -->
            <div class="bg-white border border-neutral-300 rounded-md p-3.5 text-center relative overflow-hidden">
                <div class="absolute top-0 left-0 right-0 h-0.5 bg-neutral-600"></div>
                <div class="text-[10px] font-semibold text-neutral-700 uppercase tracking-wider">DISPATCHED</div>
                <div class="text-2xl font-bold text-[#111111] mt-1 font-mono">{{ $dispatchedOrders }}</div>
                <div class="text-[10px] text-neutral-500 mt-0.5">With courier</div>
            </div>
            <!-- Delivered -->
            <div class="bg-white border border-emerald-200 rounded-md p-3.5 text-center relative overflow-hidden">
                <div class="absolute top-0 left-0 right-0 h-0.5 bg-emerald-500"></div>
                <div class="text-[10px] font-semibold text-emerald-800 uppercase tracking-wider">DELIVERED</div>
                <div class="text-2xl font-bold text-emerald-700 mt-1 font-mono">{{ $deliveredOrders }}</div>
                <div class="text-[10px] text-emerald-600 mt-0.5">Confirmed receipt</div>
            </div>
            <!-- Cancelled -->
            <div class="bg-white border border-rose-200 rounded-md p-3.5 text-center relative overflow-hidden">
                <div class="absolute top-0 left-0 right-0 h-0.5 bg-rose-500"></div>
                <div class="text-[10px] font-semibold text-rose-800 uppercase tracking-wider">CANCELLED</div>
                <div class="text-2xl font-bold text-rose-700 mt-1 font-mono">{{ $cancelledOrders }}</div>
                <div class="text-[10px] text-rose-600 mt-0.5">Voided orders</div>
            </div>
        </div>
    </section>
    <!-- END: OrderStatusPipelineRow -->

    <!-- BEGIN: OperationalActionRow -->
    <section class="grid grid-cols-1 md:grid-cols-3 gap-5" data-purpose="quick-actions-row">
        <!-- Pending Return Requests -->
        <div class="bg-white border border-[#E8ECEF] rounded-lg p-4 flex items-center justify-between shadow-xs hover:border-[#D0D5DD] transition-all gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-9 h-9 rounded bg-[#F8F9FA] border border-[#E8ECEF] flex items-center justify-center text-neutral-700 flex-shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                </div>
                <div class="min-w-0">
                    <div class="text-[11px] text-[#6B7280] font-medium uppercase tracking-wider truncate">Pending Returns</div>
                    <div class="text-sm font-bold text-[#111111] mt-0.5 truncate">{{ $pendingReturns }} awaiting action</div>
                </div>
            </div>
            <a href="{{ route('admin.returns') }}" class="px-3 py-1.5 bg-[#111111] text-white text-xs font-semibold rounded hover:bg-neutral-800 transition-colors shadow-xs whitespace-nowrap flex-shrink-0">
                Review RMAs
            </a>
        </div>

        <!-- Pending Refunds -->
        <div class="bg-white border border-[#E8ECEF] rounded-lg p-4 flex items-center justify-between shadow-xs hover:border-[#D0D5DD] transition-all gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-9 h-9 rounded bg-[#F8F9FA] border border-[#E8ECEF] flex items-center justify-center text-neutral-700 flex-shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                </div>
                <div class="min-w-0">
                    <div class="text-[11px] text-[#6B7280] font-medium uppercase tracking-wider truncate">Pending Refunds</div>
                    <div class="text-sm font-bold text-[#111111] mt-0.5 truncate">{{ $pendingRefunds }} queued for payout</div>
                </div>
            </div>
            <a href="{{ route('admin.refunds') }}" class="px-3 py-1.5 bg-[#111111] text-white text-xs font-semibold rounded hover:bg-neutral-800 transition-colors shadow-xs whitespace-nowrap flex-shrink-0">
                Process
            </a>
        </div>

        <!-- Customer Community -->
        <div class="bg-white border border-[#E8ECEF] rounded-lg p-4 flex items-center justify-between shadow-xs hover:border-[#D0D5DD] transition-all gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-9 h-9 rounded bg-[#F8F9FA] border border-[#E8ECEF] flex items-center justify-center text-neutral-700 flex-shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a.75.75 0 01-.974-.974 5.972 5.972 0 011.057-3.035A8.064 8.064 0 013 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z"></path></svg>
                </div>
                <div class="min-w-0">
                    <div class="text-[11px] text-[#6B7280] font-medium uppercase tracking-wider truncate">Customer Support</div>
                    <div class="text-sm font-bold text-[#111111] mt-0.5 truncate">{{ $totalCustomers }} shoppers ({{ $newCustomers }} new)</div>
                </div>
            </div>
            <a href="{{ route('admin.customers') }}" class="px-3 py-1.5 bg-[#111111] text-white text-xs font-semibold rounded hover:bg-neutral-800 transition-colors shadow-xs whitespace-nowrap flex-shrink-0">
                View Profiles
            </a>
        </div>
    </section>
    <!-- END: OperationalActionRow -->

    <!-- BEGIN: LowerWorkspaceGrid -->
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start" data-purpose="lower-dashboard-split">
        <!-- Left Table: Recent Customer Orders (8 cols / ~68%) -->
        <div x-data="{ orderTab: 'all' }" class="lg:col-span-8 bg-white border border-[#E8ECEF] rounded-lg shadow-xs overflow-hidden">
            <!-- Card Header -->
            <div class="px-6 py-5 border-b border-[#F0F2F5] flex flex-wrap items-center justify-between gap-4">
                <div class="flex flex-wrap items-center gap-4">
                    <h2 class="text-sm font-bold text-[#111111] tracking-tight">Recent Customer Orders</h2>
                    <!-- Pill Filter Tabs -->
                    <div class="inline-flex items-center p-0.5 bg-[#F2F4F7] rounded-md text-[11px] font-medium text-[#64748B]">
                        <button @click="orderTab = 'all'" :class="orderTab === 'all' ? 'bg-white text-[#111111] font-semibold shadow-xs' : 'hover:text-neutral-900'" type="button" class="px-3 py-1 rounded transition-all">All Orders</button>
                        <button @click="orderTab = 'pending'" :class="orderTab === 'pending' ? 'bg-white text-[#111111] font-semibold shadow-xs' : 'hover:text-neutral-900'" type="button" class="px-3 py-1 rounded transition-all">Pending Action</button>
                        <button @click="orderTab = 'fulfilled'" :class="orderTab === 'fulfilled' ? 'bg-white text-[#111111] font-semibold shadow-xs' : 'hover:text-neutral-900'" type="button" class="px-3 py-1 rounded transition-all">Fulfilled</button>
                    </div>
                </div>
                <a class="text-xs font-semibold text-[#111111] hover:underline flex items-center gap-1.5 group" href="{{ route('admin.orders') }}">
                    <span>View All Orders</span>
                    <span class="group-hover:translate-x-0.5 transition-transform font-bold text-xs">→</span>
                </a>
            </div>

            <!-- Table Container -->
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs whitespace-nowrap">
                    <thead class="bg-[#F8F9FA] border-b border-[#E8ECEF] text-[10px] font-semibold text-[#6B7280] tracking-wider uppercase">
                        <tr>
                            <th class="py-3.5 px-6 font-semibold" scope="col">ORDER #</th>
                            <th class="py-3.5 px-5 font-semibold" scope="col">CUSTOMER</th>
                            <th class="py-3.5 px-5 font-semibold" scope="col">ITEMS</th>
                            <th class="py-3.5 px-5 font-semibold" scope="col">TOTAL</th>
                            <th class="py-3.5 px-5 font-semibold" scope="col">STATUS</th>
                            <th class="py-3.5 px-5 font-semibold" scope="col">DATE</th>
                            <th class="py-3.5 px-6 font-semibold text-right" scope="col">ACTION</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F0F2F5] text-[#111111] font-medium">
                        @forelse($recentOrders as $order)
                        @php
                            $statusSlug = $order->status->value ?? 'placed';
                            $isPending = in_array($statusSlug, ['placed', 'confirmed']);
                            $isFulfilled = in_array($statusSlug, ['delivered']);
                        @endphp
                        <tr x-show="orderTab === 'all' || (orderTab === 'pending' && {{ $isPending ? 'true' : 'false' }}) || (orderTab === 'fulfilled' && {{ $isFulfilled ? 'true' : 'false' }})" class="hover:bg-[#F8F9FA] transition-colors cursor-pointer group">
                            <td class="py-4 px-6">
                                <div class="inline-flex items-center gap-1 px-2 py-1 rounded bg-[#F2F4F7] border border-[#E8ECEF] text-[10px] font-bold font-mono text-[#111111] leading-none">
                                    <span>{{ $order->order_number }}</span>
                                </div>
                            </td>
                            <td class="py-4 px-5">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-7 h-7 rounded-full bg-[#111111] text-white text-[10px] font-bold flex items-center justify-center flex-shrink-0">
                                        {{ strtoupper(substr($order->customer->name ?? 'CU', 0, 2)) }}
                                    </span>
                                    <span class="text-xs font-semibold text-[#111111] leading-tight">{{ $order->customer->name ?? 'Guest Customer' }}</span>
                                </div>
                            </td>
                            <td class="py-4 px-5 text-neutral-600 text-xs">
                                <span>{{ $order->items->count() }} {{ Str::plural('item', $order->items->count()) }}</span>
                                @if($order->items->first())
                                <span class="text-neutral-300 mx-1">•</span>
                                <span class="text-[#6B7280]">{{ Str::limit($order->items->first()->product_name ?? 'Garment', 18) }}</span>
                                @endif
                            </td>
                            <td class="py-4 px-5 font-bold font-mono text-xs text-[#111111]">${{ number_format($order->total, 2) }}</td>
                            <td class="py-4 px-5">
                                @if($order->status->value === 'delivered')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 tracking-tight">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Paid • Delivered
                                    </span>
                                @elseif($order->status->value === 'cancelled')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold bg-rose-50 text-rose-700 border border-rose-200 tracking-tight">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                        Cancelled
                                    </span>
                                @elseif(in_array($order->status->value, ['placed', 'confirmed']))
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200 tracking-tight">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        Pending • Placed
                                    </span>
                                @elseif($order->status->value === 'processing')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold bg-[#F2F4F7] text-neutral-800 border border-[#E8ECEF] tracking-tight">
                                        <span class="w-1.5 h-1.5 rounded-full bg-neutral-900"></span>
                                        Paid • Processing
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold bg-[#F2F4F7] text-neutral-800 border border-[#E8ECEF] tracking-tight">
                                        <span class="w-1.5 h-1.5 rounded-full bg-neutral-600"></span>
                                        {{ $order->payment_status->value === 'paid' ? 'Paid • ' : '' }}{{ $order->status->label() }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-5 text-[11px] text-[#6B7280] font-mono">
                                {{ $order->created_at->format('M d, H:i') }}
                            </td>
                            <td class="py-4 px-6 text-right">
                                <a class="inline-flex items-center gap-1 px-2.5 py-1 rounded border border-[#E8ECEF] bg-white text-xs font-semibold text-[#111111] group-hover:border-neutral-900 group-hover:bg-[#111111] group-hover:text-white transition-all shadow-xs" href="{{ route('admin.orders.show', $order->id) }}">
                                    <span>View</span>
                                    <svg class="w-3 h-3 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 5l7 7-7 7" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="py-12 px-6 text-center">
                                <div class="flex flex-col items-center justify-center">
                                    <div class="w-10 h-10 rounded-full bg-neutral-100 flex items-center justify-center text-neutral-400 mb-2">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007zM8.625 10.5a.375.375 0 11-.75 0 .375.375 0 01.75 0zm7.5 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                    </div>
                                    <p class="text-xs font-semibold text-[#111111]">No customer orders placed yet</p>
                                    <p class="text-[11px] text-[#6B7280] mt-0.5">Real customer orders will automatically populate here as they are processed</p>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination Footer -->
            <div class="px-6 py-4 border-t border-[#F0F2F5] flex flex-wrap items-center justify-between gap-3 text-xs bg-white">
                <span class="text-[#6B7280] font-medium text-[11px]">
                    Showing <span class="font-semibold text-[#111111]">{{ $recentOrders->count() > 0 ? 1 : 0 }}</span> to <span class="font-semibold text-[#111111]">{{ $recentOrders->count() }}</span> of <span class="font-semibold text-[#111111]">{{ $totalOrders }}</span> orders
                </span>
                <div class="inline-flex items-center gap-1.5">
                    <button type="button" class="px-2.5 py-1 rounded border border-[#E8ECEF] text-neutral-400 bg-[#FAFAFA] text-xs font-medium cursor-not-allowed shadow-xs" disabled>
                        Previous
                    </button>
                    <div class="inline-flex items-center gap-1 text-xs font-semibold">
                        <button type="button" class="w-7 h-7 rounded bg-[#111111] text-white flex items-center justify-center text-xs shadow-xs">
                            1
                        </button>
                    </div>
                    <button type="button" class="px-2.5 py-1 rounded border border-[#E8ECEF] text-neutral-400 bg-[#FAFAFA] text-xs font-medium cursor-not-allowed shadow-xs" disabled>
                        Next
                    </button>
                </div>
            </div>
        </div>

        <!-- Right Side Widgets (4 cols / ~32%) -->
        <div class="lg:col-span-4 space-y-6">
            <!-- Low Inventory Alerts Card -->
            <div class="bg-white border border-[#E8ECEF] rounded-lg p-5 shadow-xs">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                        <h3 class="text-xs font-bold text-[#111111] uppercase tracking-wider">Low Inventory Alerts</h3>
                    </div>
                    <a class="text-[11px] text-[#6B7280] hover:text-[#111111] font-semibold" href="{{ route('admin.inventory') }}">Manage Stock</a>
                </div>

                @if($lowStockItems->isEmpty())
                <!-- Healthy empty state box -->
                <div class="mt-4 py-7 px-4 rounded border border-dashed border-[#D5D9E0] bg-[#FAFAFA] flex flex-col items-center justify-center text-center">
                    <div class="w-8 h-8 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-600 flex items-center justify-center mb-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path d="M4.5 12.75l6 6 9-13.5" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                    </div>
                    <p class="text-xs font-semibold text-[#111111]">All warehouse stock healthy</p>
                    <p class="text-[11px] text-[#6B7280] mt-0.5">Threshold buffer maintained across all variants</p>
                </div>
                @else
                <!-- Low stock list -->
                <div class="mt-3 divide-y divide-[#F0F2F5]">
                    @foreach($lowStockItems as $inv)
                    <div class="py-2.5 flex items-center justify-between text-xs group">
                        <div class="flex items-center gap-2.5 truncate">
                            <img src="{{ $inv->product->images->first()?->url ?? 'https://images.unsplash.com/photo-1521572267360-ee0c2909d518?w=100' }}" class="w-9 h-9 rounded object-cover flex-shrink-0 bg-neutral-100 border border-[#E8ECEF]">
                            <div class="truncate">
                                <div class="font-semibold text-[#111111] truncate">{{ $inv->product->name }}</div>
                                <div class="text-[10px] text-[#6B7280]">{{ $inv->variant ? "{$inv->variant->color} / {$inv->variant->size}" : "General SKU" }}</div>
                            </div>
                        </div>
                        <div class="text-right flex-shrink-0">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $inv->quantity <= 0 ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                {{ $inv->quantity }} left
                            </span>
                        </div>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>

            <!-- Top Performing Garments -->
            <div class="bg-white border border-[#E8ECEF] rounded-lg p-5 shadow-xs">
                <div class="flex items-center justify-between pb-3 border-b border-[#E8ECEF]">
                    <div>
                        <h3 class="text-xs font-bold text-[#111111] uppercase tracking-wider">Top Performing Garments</h3>
                        <p class="text-[10px] text-[#6B7280]">By volume & rating score</p>
                    </div>
                    <a class="text-[11px] text-[#6B7280] hover:text-[#111111] font-semibold" href="{{ route('admin.products') }}">Catalog</a>
                </div>

                @if($bestSellingProducts->isEmpty())
                <!-- Empty state box -->
                <div class="mt-4 py-7 px-4 rounded border border-dashed border-[#D5D9E0] bg-[#FAFAFA] flex flex-col items-center justify-center text-center">
                    <div class="w-8 h-8 rounded-full bg-neutral-100 text-neutral-400 flex items-center justify-center mb-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                    </div>
                    <p class="text-xs font-semibold text-[#111111]">No catalog performance data</p>
                    <p class="text-[11px] text-[#6B7280] mt-0.5">Top-selling garments will appear here as orders and reviews arrive</p>
                </div>
                @else
                <!-- Garment list -->
                <div class="mt-3 divide-y divide-[#F0F2F5]">
                    @foreach($bestSellingProducts as $bp)
                    <div class="py-3 flex items-center justify-between gap-3 group">
                        <div class="flex items-center gap-3 truncate">
                            <img alt="{{ $bp->name }}" class="w-10 h-10 object-cover rounded bg-neutral-100 flex-shrink-0 border border-[#E8ECEF]" src="{{ $bp->images->first()?->url ?? 'https://images.unsplash.com/photo-1521572267360-ee0c2909d518?w=100' }}">
                            <div class="truncate">
                                <a href="{{ route('admin.products') }}" class="text-xs font-semibold text-[#111111] group-hover:underline cursor-pointer truncate block">{{ $bp->name }}</a>
                                <div class="flex items-center gap-1.5 mt-0.5">
                                    <span class="text-[11px] font-mono font-medium text-[#111111]">${{ number_format($bp->regular_price, 2) }}</span>
                                    <span class="text-[9px] text-[#6B7280] bg-neutral-100 px-1 rounded">{{ $bp->category->name ?? 'Garment' }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="flex flex-col items-end flex-shrink-0">
                            <div class="flex items-center gap-1 text-xs">
                                <span class="text-amber-400">★</span>
                                <span class="font-bold text-[#111111]">{{ number_format($bp->rating ?? 5.0, 1) }}</span>
                            </div>
                            <span class="text-[10px] text-[#6B7280] mt-0.5">{{ $bp->review_count ?? 0 }} reviews</span>
                        </div>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>
        </div>
    </section>
    <!-- END: LowerWorkspaceGrid -->

</div>
@endsection
