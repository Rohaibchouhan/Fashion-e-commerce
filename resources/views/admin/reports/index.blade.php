@extends('admin.layouts.app')

@section('title', 'Reports & Sales Analytics')
@section('page_title', 'Reports & Sales Analytics')
@section('page_subtitle', 'Verified revenue, refunds, order pipeline, and product performance')

@section('content')
@php
    $filters = $report['filters'];
    $counts = $report['order_counts'];
    $summaries = $report['currency_summaries'];
    $salesSeries = $report['sales_over_time'];
    $topProducts = $report['top_products'];
    $categories = $report['sales_by_category'];
    $customerSeries = $report['new_customers_over_time'];
    $exportBaseParams = array_filter([
        'date_from' => $filters['date_from'],
        'date_to' => $filters['date_to'],
        'currency' => $filters['currency'],
    ]);
@endphp

<div class="space-y-6">

    @if($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg text-sm">
            <ul class="list-disc list-inside space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Filter & Export Toolbar -->
    <section class="bg-white border border-[#E8ECEF] rounded-lg p-5 shadow-xs">
        <form method="GET" action="{{ route('admin.reports') }}" class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 flex-1">
                <div>
                    <label for="date_from" class="block text-[11px] font-semibold uppercase tracking-wider text-[#6B7280] mb-1">From Date ({{ $filters['timezone'] }})</label>
                    <input id="date_from" type="date" name="date_from" value="{{ $filters['date_from'] }}" required class="w-full px-3 py-2 text-sm rounded-lg border border-[#D0D5DD] focus:border-[#111111] focus:outline-none">
                </div>
                <div>
                    <label for="date_to" class="block text-[11px] font-semibold uppercase tracking-wider text-[#6B7280] mb-1">To Date ({{ $filters['timezone'] }})</label>
                    <input id="date_to" type="date" name="date_to" value="{{ $filters['date_to'] }}" required class="w-full px-3 py-2 text-sm rounded-lg border border-[#D0D5DD] focus:border-[#111111] focus:outline-none">
                </div>
                <div>
                    <label for="currency" class="block text-[11px] font-semibold uppercase tracking-wider text-[#6B7280] mb-1">Currency</label>
                    <select id="currency" name="currency" class="w-full px-3 py-2 text-sm rounded-lg border border-[#D0D5DD] bg-white focus:border-[#111111] focus:outline-none">
                        <option value="">All Currencies</option>
                        @foreach($filters['available_currencies'] as $curr)
                            <option value="{{ $curr }}" {{ $filters['currency'] === $curr ? 'selected' : '' }}>{{ $curr }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#111111] text-white text-xs font-semibold uppercase tracking-wider hover:bg-[#1F2937] transition-colors">
                    Apply Filters
                </button>
                <a href="{{ route('admin.reports') }}" class="px-3 py-2 rounded-lg border border-[#D0D5DD] text-xs font-medium text-[#374151] hover:bg-[#F9FAFB] transition-colors">
                    Last 30 Days
                </a>
                <a href="{{ route('admin.reports', ['date_from' => now($filters['timezone'])->subDays(6)->toDateString(), 'date_to' => now($filters['timezone'])->toDateString(), 'currency' => $filters['currency']]) }}" class="px-3 py-2 rounded-lg border border-[#D0D5DD] text-xs font-medium text-[#374151] hover:bg-[#F9FAFB] transition-colors">
                    7D
                </a>
                <a href="{{ route('admin.reports', ['date_from' => now($filters['timezone'])->subDays(89)->toDateString(), 'date_to' => now($filters['timezone'])->toDateString(), 'currency' => $filters['currency']]) }}" class="px-3 py-2 rounded-lg border border-[#D0D5DD] text-xs font-medium text-[#374151] hover:bg-[#F9FAFB] transition-colors">
                    90D
                </a>
            </div>
        </form>

        <div class="mt-4 pt-4 border-t border-[#F1F5F9] flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs text-[#6B7280]">
                Excludes test orders and pending/failed/cancelled payments. Max window: 366 days. Generated {{ \Carbon\Carbon::parse($report['generated_at'])->format('M d, Y H:i') }} ({{ $filters['timezone'] }}).
            </p>
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-[#6B7280]">Export CSV:</span>
                @foreach(['summary' => 'Summary', 'sales_over_time' => 'Daily Sales', 'products' => 'Products', 'categories' => 'Categories', 'customers' => 'Customers'] as $exportType => $label)
                    <a href="{{ route('admin.reports.export', array_merge($exportBaseParams, ['type' => $exportType])) }}" class="px-2.5 py-1.5 rounded border border-[#E8ECEF] bg-[#F8F9FA] text-xs font-medium text-[#111111] hover:bg-[#EEF2F6] transition-colors">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Order Pipeline Counts -->
    <section class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
        <div class="bg-white border border-[#E8ECEF] rounded-lg p-4">
            <span class="text-[10px] font-semibold uppercase tracking-wider text-[#6B7280]">Total Orders</span>
            <p class="mt-2 text-2xl font-bold font-mono text-[#111111]">{{ number_format($counts['total_orders']) }}</p>
        </div>
        <div class="bg-white border border-[#E8ECEF] rounded-lg p-4">
            <span class="text-[10px] font-semibold uppercase tracking-wider text-emerald-700">Paid / Completed</span>
            <p class="mt-2 text-2xl font-bold font-mono text-emerald-700">{{ number_format($counts['completed_orders']) }}</p>
        </div>
        <div class="bg-white border border-[#E8ECEF] rounded-lg p-4">
            <span class="text-[10px] font-semibold uppercase tracking-wider text-amber-700">Pending Payment</span>
            <p class="mt-2 text-2xl font-bold font-mono text-amber-700">{{ number_format($counts['pending_orders']) }}</p>
        </div>
        <div class="bg-white border border-[#E8ECEF] rounded-lg p-4">
            <span class="text-[10px] font-semibold uppercase tracking-wider text-red-700">Failed Payment</span>
            <p class="mt-2 text-2xl font-bold font-mono text-red-700">{{ number_format($counts['failed_orders']) }}</p>
        </div>
        <div class="bg-white border border-[#E8ECEF] rounded-lg p-4">
            <span class="text-[10px] font-semibold uppercase tracking-wider text-[#6B7280]">Cancelled</span>
            <p class="mt-2 text-2xl font-bold font-mono text-[#4B5563]">{{ number_format($counts['cancelled_orders']) }}</p>
        </div>
        <div class="bg-white border border-[#E8ECEF] rounded-lg p-4">
            <span class="text-[10px] font-semibold uppercase tracking-wider text-indigo-700">New Customers</span>
            <p class="mt-2 text-2xl font-bold font-mono text-indigo-700">{{ number_format($report['new_customers_total']) }}</p>
        </div>
    </section>

    <!-- Financial Summary by Currency -->
    <section class="bg-white border border-[#E8ECEF] rounded-lg shadow-xs overflow-hidden">
        <div class="px-5 py-4 border-b border-[#E8ECEF] flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-[#111111]">Revenue &amp; Refund Summary (Separated by Currency)</h2>
                <p class="text-xs text-[#6B7280]">Net Sales = Gross Sales (collected non-cancelled order subtotals) &minus; Discounts &minus; Processed Refunds.</p>
            </div>
        </div>
        @if(empty($summaries))
            <div class="p-8 text-center text-sm text-[#6B7280]">No paid orders or processed refunds recorded in this period.</div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead class="bg-[#F8F9FA] text-[#6B7280] uppercase tracking-wider border-b border-[#E8ECEF]">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Currency</th>
                            <th class="px-4 py-3 font-semibold text-right">Paid Orders</th>
                            <th class="px-4 py-3 font-semibold text-right">Gross Sales</th>
                            <th class="px-4 py-3 font-semibold text-right">Discounts</th>
                            <th class="px-4 py-3 font-semibold text-right">Processed Refunds</th>
                            <th class="px-4 py-3 font-semibold text-right">Net Sales</th>
                            <th class="px-4 py-3 font-semibold text-right">Shipping</th>
                            <th class="px-4 py-3 font-semibold text-right">Tax</th>
                            <th class="px-4 py-3 font-semibold text-right">AOV</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F1F5F9]">
                        @foreach($summaries as $row)
                            <tr class="hover:bg-[#F9FAFB]">
                                <td class="px-4 py-3 font-bold text-[#111111]">{{ $row['currency'] }}</td>
                                <td class="px-4 py-3 text-right font-mono">{{ number_format($row['completed_orders']) }}</td>
                                <td class="px-4 py-3 text-right font-mono">{{ number_format($row['gross_sales'], 2) }}</td>
                                <td class="px-4 py-3 text-right font-mono text-amber-700">-{{ number_format($row['discounts'], 2) }}</td>
                                <td class="px-4 py-3 text-right font-mono text-red-700">-{{ number_format($row['refund_totals'], 2) }}</td>
                                <td class="px-4 py-3 text-right font-mono font-bold text-emerald-700">{{ number_format($row['net_sales'], 2) }}</td>
                                <td class="px-4 py-3 text-right font-mono text-[#6B7280]">{{ number_format($row['shipping_collected'], 2) }}</td>
                                <td class="px-4 py-3 text-right font-mono text-[#6B7280]">{{ number_format($row['tax_collected'], 2) }}</td>
                                <td class="px-4 py-3 text-right font-mono">{{ number_format($row['average_order_value'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <!-- Products & Categories Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Top-Selling Products -->
        <section class="bg-white border border-[#E8ECEF] rounded-lg shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-[#E8ECEF]">
                <h2 class="text-sm font-bold text-[#111111]">Top-Selling Products (Historical Order Snapshots)</h2>
                <p class="text-xs text-[#6B7280]">Top 20 products by net item sales from collected orders.</p>
            </div>
            @if(empty($topProducts))
                <div class="p-8 text-center text-sm text-[#6B7280]">No product sales in this period.</div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead class="bg-[#F8F9FA] text-[#6B7280] uppercase tracking-wider border-b border-[#E8ECEF]">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Product</th>
                                <th class="px-4 py-3 font-semibold">Curr</th>
                                <th class="px-4 py-3 font-semibold text-right">Units</th>
                                <th class="px-4 py-3 font-semibold text-right">Net Sales</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F1F5F9]">
                            @foreach($topProducts as $item)
                                <tr class="hover:bg-[#F9FAFB]">
                                    <td class="px-4 py-3">
                                        <div class="font-medium text-[#111111]">{{ $item['product_name'] }}</div>
                                        <div class="text-[11px] text-[#6B7280] font-mono">{{ $item['product_sku'] }}</div>
                                    </td>
                                    <td class="px-4 py-3 font-mono text-[#6B7280]">{{ $item['currency'] }}</td>
                                    <td class="px-4 py-3 text-right font-mono">{{ number_format($item['units_sold']) }}</td>
                                    <td class="px-4 py-3 text-right font-mono font-semibold text-[#111111]">{{ number_format((float) $item['net_sales'], 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <!-- Sales by Category -->
        <section class="bg-white border border-[#E8ECEF] rounded-lg shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-[#E8ECEF]">
                <h2 class="text-sm font-bold text-[#111111]">Sales by Category</h2>
                <p class="text-xs text-[#6B7280]">Aggregated from collected order line items.</p>
            </div>
            @if(empty($categories))
                <div class="p-8 text-center text-sm text-[#6B7280]">No category sales in this period.</div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead class="bg-[#F8F9FA] text-[#6B7280] uppercase tracking-wider border-b border-[#E8ECEF]">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Category</th>
                                <th class="px-4 py-3 font-semibold">Curr</th>
                                <th class="px-4 py-3 font-semibold text-right">Units</th>
                                <th class="px-4 py-3 font-semibold text-right">Gross</th>
                                <th class="px-4 py-3 font-semibold text-right">Net Sales</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F1F5F9]">
                            @foreach($categories as $cat)
                                <tr class="hover:bg-[#F9FAFB]">
                                    <td class="px-4 py-3 font-medium text-[#111111]">{{ $cat['category_name'] }}</td>
                                    <td class="px-4 py-3 font-mono text-[#6B7280]">{{ $cat['currency'] }}</td>
                                    <td class="px-4 py-3 text-right font-mono">{{ number_format($cat['units_sold']) }}</td>
                                    <td class="px-4 py-3 text-right font-mono text-[#6B7280]">{{ number_format((float) $cat['gross_sales'], 2) }}</td>
                                    <td class="px-4 py-3 text-right font-mono font-semibold text-[#111111]">{{ number_format((float) $cat['net_sales'], 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>

    <!-- Daily Time Series -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <section class="lg:col-span-2 bg-white border border-[#E8ECEF] rounded-lg shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-[#E8ECEF]">
                <h2 class="text-sm font-bold text-[#111111]">Sales Over Time ({{ $filters['timezone'] }})</h2>
                <p class="text-xs text-[#6B7280]">Daily collected orders, gross sales, discounts, processed refunds, and net sales.</p>
            </div>
            @if(empty($salesSeries))
                <div class="p-8 text-center text-sm text-[#6B7280]">No daily sales activity in this period.</div>
            @else
                <div class="overflow-x-auto max-h-96">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead class="bg-[#F8F9FA] text-[#6B7280] uppercase tracking-wider border-b border-[#E8ECEF] sticky top-0">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Date</th>
                                <th class="px-4 py-3 font-semibold">Curr</th>
                                <th class="px-4 py-3 font-semibold text-right">Orders</th>
                                <th class="px-4 py-3 font-semibold text-right">Gross</th>
                                <th class="px-4 py-3 font-semibold text-right">Discounts</th>
                                <th class="px-4 py-3 font-semibold text-right">Refunds</th>
                                <th class="px-4 py-3 font-semibold text-right">Net Sales</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F1F5F9]">
                            @foreach($salesSeries as $day)
                                <tr class="hover:bg-[#F9FAFB]">
                                    <td class="px-4 py-2.5 font-mono text-[#111111]">{{ $day['date'] }}</td>
                                    <td class="px-4 py-2.5 font-mono text-[#6B7280]">{{ $day['currency'] }}</td>
                                    <td class="px-4 py-2.5 text-right font-mono">{{ number_format($day['orders_count']) }}</td>
                                    <td class="px-4 py-2.5 text-right font-mono">{{ number_format($day['gross_sales'], 2) }}</td>
                                    <td class="px-4 py-2.5 text-right font-mono text-amber-700">-{{ number_format($day['discounts'], 2) }}</td>
                                    <td class="px-4 py-2.5 text-right font-mono text-red-700">-{{ number_format($day['refund_totals'], 2) }}</td>
                                    <td class="px-4 py-2.5 text-right font-mono font-semibold text-emerald-700">{{ number_format($day['net_sales'], 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="bg-white border border-[#E8ECEF] rounded-lg shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-[#E8ECEF]">
                <h2 class="text-sm font-bold text-[#111111]">New Customers Over Time</h2>
                <p class="text-xs text-[#6B7280]">Daily registered customer accounts ({{ $filters['timezone'] }}).</p>
            </div>
            @if(empty($customerSeries))
                <div class="p-8 text-center text-sm text-[#6B7280]">No new customer signups in this period.</div>
            @else
                <div class="overflow-x-auto max-h-96">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead class="bg-[#F8F9FA] text-[#6B7280] uppercase tracking-wider border-b border-[#E8ECEF] sticky top-0">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Date</th>
                                <th class="px-4 py-3 font-semibold text-right">New Customers</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F1F5F9]">
                            @foreach($customerSeries as $row)
                                <tr class="hover:bg-[#F9FAFB]">
                                    <td class="px-4 py-2.5 font-mono text-[#111111]">{{ $row['date'] }}</td>
                                    <td class="px-4 py-2.5 text-right font-mono font-semibold text-indigo-700">{{ number_format($row['new_customers']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>

</div>
@endsection
