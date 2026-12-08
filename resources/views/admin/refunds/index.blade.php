@extends('admin.layouts.app')

@section('title', 'Refunds')
@section('page_title', 'Customer Refunds & Payouts')

@section('content')
<div class="space-y-5 text-xs">
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-slate-50 text-slate-500 font-semibold uppercase tracking-wider text-[10px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Refund #</th>
                        <th class="px-4 py-3">Order Number</th>
                        <th class="px-4 py-3">Customer</th>
                        <th class="px-4 py-3">Amount</th>
                        <th class="px-4 py-3">Reason</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Attempts</th>
                        <th class="px-4 py-3">Processed Date</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($refunds as $ref)
                    <tr class="hover:bg-slate-50/50 transition">
                        <td class="px-4 py-3 font-bold text-slate-900 font-mono">{{ $ref->refund_number }}</td>
                        <td class="px-4 py-3 font-mono text-slate-600">
                            <a href="{{ route('admin.orders.show', $ref->order_id) }}" class="text-indigo-600 hover:underline">
                                {{ $ref->order->order_number }}
                            </a>
                        </td>
                        <td class="px-4 py-3 text-slate-800">{{ $ref->order->customer->name ?? 'Guest' }}</td>
                        <td class="px-4 py-3 font-bold text-slate-900">${{ number_format($ref->amount, 2) }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $ref->reason }}</td>
                        <td class="px-4 py-3">
                            @if($ref->status === 'processed')
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 uppercase">
                                    {{ $ref->status }}
                                </span>
                            @elseif($ref->status === 'failed' || $ref->status === 'rejected')
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-rose-50 text-rose-800 border border-rose-200 uppercase" title="{{ $ref->notes }}">
                                    {{ str_replace('_', ' ', $ref->status) }}
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 uppercase" title="{{ $ref->notes }}">
                                    {{ str_replace('_', ' ', $ref->status) }}
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-slate-500 font-mono">{{ $ref->transactions->count() }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ $ref->processed_at ? $ref->processed_at->format('M d, Y H:i') : $ref->created_at->format('M d, Y H:i') }}</td>
                        <td class="px-4 py-3 text-right">
                            @if($ref->payment_id === null && in_array($ref->status, ['manual_required', 'pending'], true))
                                @if(auth()->user()->hasPermission('refunds.process') || auth()->user()->isSuperAdmin())
                                <div class="inline-flex items-center space-x-1.5" x-data="{ openComplete: false, openReject: false }">
                                    <button type="button" @click="openComplete = true" class="px-2.5 py-1 bg-emerald-700 hover:bg-emerald-800 text-white rounded font-medium text-[10px] transition">
                                        Complete Manual
                                    </button>
                                    <button type="button" @click="openReject = true" class="px-2.5 py-1 border border-rose-300 text-rose-700 hover:bg-rose-50 rounded font-medium text-[10px] transition">
                                        Reject
                                    </button>

                                    <div x-show="openComplete" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 text-left">
                                        <div class="bg-white rounded-xl shadow-2xl max-w-md w-full p-5 text-xs" @click.away="openComplete = false">
                                            <h3 class="font-bold text-slate-900 text-sm mb-2">Confirm Manual Refund Completion</h3>
                                            <p class="text-slate-500 mb-3">Confirm that <strong>${{ number_format($ref->amount, 2) }}</strong> for <strong>{{ $ref->refund_number }}</strong> has been transferred offline.</p>
                                            <form method="POST" action="{{ route('admin.refunds.complete_manual', $ref->id) }}" class="space-y-3">
                                                @csrf
                                                <div>
                                                    <label class="block font-semibold text-slate-700 mb-1">Payout Reference (Optional)</label>
                                                    <input type="text" name="payout_reference" maxlength="120" placeholder="e.g. BANK-TXN-12345" class="w-full px-3 py-1.5 rounded-lg border border-slate-300">
                                                </div>
                                                <div>
                                                    <label class="block font-semibold text-slate-700 mb-1">Notes (Optional)</label>
                                                    <textarea name="notes" rows="2" maxlength="500" placeholder="Manual payout details..." class="w-full px-3 py-1.5 rounded-lg border border-slate-300"></textarea>
                                                </div>
                                                <div class="flex justify-end space-x-2 pt-2">
                                                    <button type="button" @click="openComplete = false" class="px-3 py-1.5 border border-slate-300 rounded-lg">Cancel</button>
                                                    <button type="submit" class="px-3 py-1.5 bg-emerald-700 hover:bg-emerald-800 text-white font-semibold rounded-lg">Mark Completed</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>

                                    <div x-show="openReject" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 text-left">
                                        <div class="bg-white rounded-xl shadow-2xl max-w-md w-full p-5 text-xs" @click.away="openReject = false">
                                            <h3 class="font-bold text-slate-900 text-sm mb-2">Reject Manual Refund</h3>
                                            <form method="POST" action="{{ route('admin.refunds.reject_manual', $ref->id) }}" class="space-y-3">
                                                @csrf
                                                <div>
                                                    <label class="block font-semibold text-slate-700 mb-1">Rejection Reason *</label>
                                                    <textarea name="rejection_reason" rows="3" required maxlength="500" placeholder="State why this manual refund was rejected..." class="w-full px-3 py-1.5 rounded-lg border border-slate-300"></textarea>
                                                </div>
                                                <div class="flex justify-end space-x-2 pt-2">
                                                    <button type="button" @click="openReject = false" class="px-3 py-1.5 border border-slate-300 rounded-lg">Cancel</button>
                                                    <button type="submit" class="px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white font-semibold rounded-lg">Reject Refund</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                @else
                                    <span class="text-slate-400 text-[10px]">No permission</span>
                                @endif
                            @elseif($ref->payment_id !== null && in_array($ref->status, ['failed', 'pending']))
                                @if(auth()->user()->hasPermission('refunds.retry') || auth()->user()->isSuperAdmin())
                                <form method="POST" action="{{ route('admin.refunds.retry', $ref->id) }}" class="inline" onsubmit="return confirm('Retry refund of ${{ number_format($ref->amount, 2) }}?');">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1 bg-indigo-600 hover:bg-indigo-700 text-white rounded font-medium text-[10px] transition inline-flex items-center space-x-1">
                                        <i class="fa-solid fa-rotate-right"></i>
                                        <span>Retry</span>
                                    </button>
                                </form>
                                @endif
                            @else
                                <span class="text-slate-400 text-[10px]">None</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="px-4 py-8 text-center text-slate-400">No refunds recorded.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-200">
            {{ $refunds->links() }}
        </div>
    </div>
</div>
@endsection

