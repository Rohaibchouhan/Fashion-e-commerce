@extends('admin.layouts.app')

@section('title', 'Payments & Gateway Audits')
@section('page_title', 'Payment Management & Gateway Audits')

@section('content')
<div class="space-y-6 text-xs">

    @if(session('success'))
    <div class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl flex items-center justify-between">
        <div class="flex items-center space-x-2">
            <i class="fa-solid fa-circle-check text-emerald-600"></i>
            <span>{{ session('success') }}</span>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-800">&times;</button>
    </div>
    @endif

    @if(session('error'))
    <div class="p-3 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl flex items-center justify-between">
        <div class="flex items-center space-x-2">
            <i class="fa-solid fa-triangle-exclamation text-rose-600"></i>
            <span>{{ session('error') }}</span>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-800">&times;</button>
    </div>
    @endif

    <!-- Top Navigation & Active Environment Banner -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-200 pb-3">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.payments', ['tab' => 'all']) }}"
               class="px-3.5 py-2 rounded-lg font-bold transition flex items-center space-x-1.5 {{ $tab === 'all' ? 'bg-slate-900 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                <i class="fa-solid fa-layer-group"></i>
                <span>All Transactions</span>
                <span class="ml-1 px-1.5 rounded-full text-[10px] {{ $tab === 'all' ? 'bg-slate-700 text-slate-200' : 'bg-slate-200 text-slate-700' }}">{{ $metrics['total_count'] }}</span>
            </a>
            <a href="{{ route('admin.payments', ['tab' => 'live', 'env' => 'live']) }}"
               class="px-3.5 py-2 rounded-lg font-bold transition flex items-center space-x-1.5 {{ $tab === 'live' ? 'bg-emerald-700 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                <i class="fa-solid fa-shield-check"></i>
                <span>Live</span>
                <span class="ml-1 px-1.5 rounded-full text-[10px] {{ $tab === 'live' ? 'bg-emerald-800 text-emerald-100' : 'bg-emerald-100 text-emerald-800' }}">{{ $metrics['live_count'] }}</span>
            </a>
            <a href="{{ route('admin.payments', ['tab' => 'test', 'env' => 'test']) }}"
               class="px-3.5 py-2 rounded-lg font-bold transition flex items-center space-x-1.5 {{ $tab === 'test' ? 'bg-amber-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                <i class="fa-solid fa-flask"></i>
                <span>Test / Sandbox</span>
                <span class="ml-1 px-1.5 rounded-full text-[10px] {{ $tab === 'test' ? 'bg-amber-700 text-amber-100' : 'bg-amber-100 text-amber-800' }}">{{ $metrics['test_count'] }}</span>
            </a>
            <a href="{{ route('admin.payments.providers') }}"
               class="px-3.5 py-2 rounded-lg font-bold bg-indigo-50 text-indigo-700 hover:bg-indigo-100 border border-indigo-200 transition flex items-center space-x-1.5">
                <i class="fa-solid fa-plug"></i>
                <span>Provider Configuration</span>
            </a>
        </div>

        <div class="flex items-center space-x-2">
            <span class="px-2.5 py-1 rounded-md text-[10px] font-mono uppercase font-bold {{ $globalEnvironment === 'live' ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' : 'bg-amber-100 text-amber-800 border border-amber-200' }}">
                Payment Mode: {{ strtoupper($globalEnvironment) }}
            </span>
            <span class="px-2.5 py-1 rounded-md text-[10px] font-mono uppercase font-bold bg-slate-100 text-slate-700 border border-slate-200">
                App: {{ strtoupper($environment) }}
            </span>
        </div>
    </div>

    <!-- Payment Dashboard Metrics -->
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
            <div class="text-slate-400 font-semibold uppercase text-[10px]">Total Transactions</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ $metrics['total_count'] }}</div>
            <div class="text-[10px] text-slate-500 mt-1">
                Live: {{ $metrics['live_count'] }} • Test: {{ $metrics['test_count'] }}
            </div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
            <div class="text-slate-400 font-semibold uppercase text-[10px]">Successful Payments</div>
            <div class="text-2xl font-extrabold text-emerald-700 mt-1">{{ $metrics['paid_count'] }}</div>
            <div class="text-[10px] text-emerald-700 mt-1">Live Vol: ${{ number_format($metrics['live_volume'], 2) }}</div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
            <div class="text-slate-400 font-semibold uppercase text-[10px]">Pending Payments</div>
            <div class="text-2xl font-extrabold text-amber-700 mt-1">{{ $metrics['pending_count'] }}</div>
            <div class="text-[10px] text-slate-500 mt-1">Awaiting capture / COD</div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
            <div class="text-slate-400 font-semibold uppercase text-[10px]">Failed / Cancelled</div>
            <div class="text-2xl font-extrabold text-rose-700 mt-1">{{ $metrics['failed_count'] }}</div>
            <div class="text-[10px] text-slate-500 mt-1">Declined or cancelled</div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
            <div class="text-slate-400 font-semibold uppercase text-[10px]">Refunded Payments</div>
            <div class="text-2xl font-extrabold text-purple-700 mt-1">{{ $metrics['refunded_count'] }}</div>
            <div class="text-[10px] text-slate-500 mt-1">Full or partial refunds</div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
            <div class="text-slate-400 font-semibold uppercase text-[10px]">COD Collection</div>
            <div class="text-sm font-extrabold text-slate-900 mt-1.5 space-y-0.5">
                <div class="flex justify-between"><span class="text-amber-700">Pending:</span><span>{{ $metrics['cod_pending'] }}</span></div>
                <div class="flex justify-between"><span class="text-emerald-700">Collected:</span><span>{{ $metrics['cod_collected'] }}</span></div>
                <div class="flex justify-between"><span class="text-rose-700">Failed:</span><span>{{ $metrics['cod_failed'] }}</span></div>
            </div>
        </div>
    </div>

    <!-- Filters Bar -->
    <form method="GET" action="{{ route('admin.payments') }}" class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <div>
            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Order #, Txn ID, Customer..."
                   class="w-full px-3 py-1.5 border border-slate-300 rounded-lg text-xs">
        </div>
        <div>
            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Provider</label>
            <select name="provider" class="w-full px-3 py-1.5 border border-slate-300 rounded-lg text-xs">
                <option value="all">All Providers</option>
                <option value="stripe" {{ request('provider') === 'stripe' ? 'selected' : '' }}>Stripe</option>
                <option value="paypal" {{ request('provider') === 'paypal' ? 'selected' : '' }}>PayPal</option>
                <option value="cod" {{ request('provider') === 'cod' ? 'selected' : '' }}>Cash on Delivery</option>
                <option value="test" {{ request('provider') === 'test' ? 'selected' : '' }}>Test Sandbox</option>
            </select>
        </div>
        <div>
            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Status</label>
            <select name="status" class="w-full px-3 py-1.5 border border-slate-300 rounded-lg text-xs">
                <option value="all">All Statuses</option>
                @foreach(\App\Enums\PaymentStatus::cases() as $ps)
                    <option value="{{ $ps->value }}" {{ request('status') === $ps->value ? 'selected' : '' }}>
                        {{ ucfirst(str_replace('_', ' ', $ps->value)) }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Environment</label>
            <select name="env" class="w-full px-3 py-1.5 border border-slate-300 rounded-lg text-xs">
                <option value="all" {{ $envFilter === 'all' ? 'selected' : '' }}>All (Test & Live)</option>
                <option value="live" {{ $envFilter === 'live' ? 'selected' : '' }}>Live Only</option>
                <option value="test" {{ $envFilter === 'test' ? 'selected' : '' }}>Test / Sandbox Only</option>
            </select>
        </div>
        <div>
            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Date From</label>
            <input type="date" name="date_from" value="{{ request('date_from') }}" class="w-full px-3 py-1.5 border border-slate-300 rounded-lg text-xs">
        </div>
        <div class="flex space-x-2">
            <button type="submit" class="flex-1 px-3 py-1.5 bg-slate-900 text-white font-bold rounded-lg hover:bg-slate-800 transition">
                Filter
            </button>
            <a href="{{ route('admin.payments') }}" class="px-3 py-1.5 bg-slate-100 text-slate-700 font-bold rounded-lg hover:bg-slate-200 transition">
                Reset
            </a>
        </div>
    </form>

    <!-- Transactions Table -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-[10px] uppercase text-slate-500 font-bold">
                    <tr>
                        <th class="px-4 py-3">Payment / Env</th>
                        <th class="px-4 py-3">Order</th>
                        <th class="px-4 py-3">Customer</th>
                        <th class="px-4 py-3">Provider</th>
                        <th class="px-4 py-3">Reference</th>
                        <th class="px-4 py-3">Amount</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Date</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($payments as $payment)
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="px-4 py-3 font-mono font-bold text-slate-900">
                            #PAY-{{ str_pad($payment->id, 5, '0', STR_PAD_LEFT) }}
                            <div class="mt-0.5">
                                @if($payment->is_test || $payment->environment === 'test')
                                    <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[9px] font-bold uppercase">TEST</span>
                                @else
                                    <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[9px] font-bold uppercase">LIVE</span>
                                @endif
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            @if($payment->order)
                                <a href="{{ route('admin.orders.show', $payment->order->id) }}" class="font-mono font-bold text-indigo-600 hover:underline">
                                    {{ $payment->order->order_number }}
                                </a>
                            @else
                                <span class="text-slate-400">N/A</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-semibold text-slate-800">{{ $payment->order->customer->name ?? 'Guest' }}</div>
                            <div class="text-[10px] text-slate-400">{{ $payment->order->customer->email ?? '' }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <span class="font-bold uppercase text-slate-700">{{ $payment->provider ?? $payment->payment_method }}</span>
                            @if(($payment->provider ?? $payment->payment_method) === 'cod')
                                <div class="text-[10px] text-slate-500">
                                    COD: <span class="font-semibold uppercase">{{ $payment->cod_collection_status ?? 'pending' }}</span>
                                </div>
                            @endif
                        </td>
                        <td class="px-4 py-3 font-mono text-[11px] text-slate-600 max-w-[180px] truncate" title="{{ $payment->transaction_id }}">
                            {{ $payment->transaction_id ?? 'Pending' }}
                        </td>
                        <td class="px-4 py-3 font-bold text-slate-900">
                            ${{ number_format($payment->amount, 2) }} <span class="text-[10px] text-slate-400">{{ $payment->currency }}</span>
                        </td>
                        <td class="px-4 py-3">
                            @php $st = is_object($payment->status) ? $payment->status->value : $payment->status; @endphp
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase
                                {{ $st === 'paid' ? 'bg-emerald-100 text-emerald-800' :
                                   ($st === 'pending' ? 'bg-amber-100 text-amber-800' :
                                   (in_array($st, ['failed', 'cancelled']) ? 'bg-rose-100 text-rose-800' : 'bg-purple-100 text-purple-800')) }}">
                                {{ str_replace('_', ' ', $st) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-slate-500">
                            {{ $payment->created_at->format('M d, Y H:i') }}
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.payments.show', $payment->id) }}"
                               class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold rounded-md transition">
                                Details
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="px-4 py-8 text-center text-slate-400">
                            No payment transactions found matching your filters.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($payments->hasPages())
        <div class="px-4 py-3 border-t border-slate-100">
            {{ $payments->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
