@extends('admin.layouts.app')

@section('title', 'Payment #' . $payment->id)
@section('page_title', 'Payment Details & Audit Trail')

@section('content')
<div class="space-y-6 text-xs">

    @if(session('success'))
    <div class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl">{{ session('success') }}</div>
    @endif
    @if(session('error'))
    <div class="p-3 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl">{{ session('error') }}</div>
    @endif

    <!-- Header -->
    <div class="flex items-center justify-between">
        <div class="flex items-center space-x-3">
            <a href="{{ route('admin.payments', ['tab' => $payment->is_test ? 'test' : 'all']) }}"
               class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-lg transition">
                &larr; Back to Payments
            </a>
            <h2 class="text-base font-bold text-slate-900">
                Payment #PAY-{{ str_pad($payment->id, 5, '0', STR_PAD_LEFT) }}
            </h2>
            <span class="px-2 py-0.5 text-[10px] font-bold rounded uppercase {{ $payment->is_test ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                {{ $payment->is_test ? 'TEST / SANDBOX' : 'LIVE' }}
            </span>
        </div>

        @php $statusVal = is_object($payment->status) ? $payment->status->value : $payment->status; @endphp
        <span class="px-3 py-1 rounded-full text-xs font-bold uppercase
            {{ $statusVal === 'paid' ? 'bg-emerald-100 text-emerald-800' :
               ($statusVal === 'pending' ? 'bg-amber-100 text-amber-800' :
               (in_array($statusVal, ['failed', 'cancelled']) ? 'bg-rose-100 text-rose-800' : 'bg-purple-100 text-purple-800')) }}">
            {{ str_replace('_', ' ', $statusVal) }}
        </span>
    </div>

    <!-- Overview Grid -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-xs space-y-2.5">
            <div class="font-bold text-slate-900 border-b border-slate-100 pb-2">Payment Information</div>
            <div class="flex justify-between"><span class="text-slate-500">Amount</span><span class="font-bold">${{ number_format($payment->amount, 2) }} {{ $payment->currency }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Provider</span><span class="font-bold uppercase">{{ $payment->provider ?? $payment->payment_method }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Transaction Ref</span><span class="font-mono select-all">{{ $payment->transaction_id ?? 'N/A' }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Checkout ID</span><span class="font-mono select-all">{{ $payment->provider_checkout_id ?? 'N/A' }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Provider Payment ID</span><span class="font-mono select-all">{{ $payment->provider_payment_id ?? 'N/A' }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Paid At</span><span>{{ $payment->paid_at ? $payment->paid_at->format('M d, Y H:i:s') : 'Unpaid' }}</span></div>
            @if($payment->failure_reason)
                <div class="p-2 bg-rose-50 border border-rose-200 text-rose-800 rounded-lg">{{ $payment->failure_reason }}</div>
            @endif
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-xs space-y-2.5">
            <div class="font-bold text-slate-900 border-b border-slate-100 pb-2 flex justify-between">
                <span>Associated Order</span>
                @if($payment->order)
                    <a href="{{ route('admin.orders.show', $payment->order->id) }}" class="text-indigo-600 hover:underline">View Order &rarr;</a>
                @endif
            </div>
            @if($payment->order)
                <div class="flex justify-between"><span class="text-slate-500">Order #</span><span class="font-mono font-bold">{{ $payment->order->order_number }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">Order Status</span><span class="uppercase font-semibold">{{ $payment->order->status->value }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">Order Payment Status</span><span class="uppercase font-semibold">{{ $payment->order->payment_status->value }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">Customer</span><span>{{ $payment->order->customer->name ?? 'Guest' }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">Email</span><span>{{ $payment->order->customer->email ?? 'N/A' }}</span></div>
            @endif
        </div>

        <!-- Actions Card: COD Collection or Refund -->
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-xs space-y-4">
            <div class="font-bold text-slate-900 border-b border-slate-100 pb-2">Administrative Actions</div>

            @if(($payment->provider ?? $payment->payment_method) === 'cod')
                <div class="space-y-2">
                    <div class="flex justify-between">
                        <span class="text-slate-500">COD Collection Status</span>
                        <span class="font-bold uppercase">{{ $payment->cod_collection_status ?? 'pending' }}</span>
                    </div>
                    @if($payment->cod_collected_at)
                        <div class="text-[11px] text-slate-500">Collected at {{ $payment->cod_collected_at->format('M d, Y H:i') }} by {{ $payment->codCollector->name ?? 'Admin' }}</div>
                    @endif
                    @if($statusVal !== 'paid')
                        <form method="POST" action="{{ route('admin.payments.cod_collection', $payment->id) }}" class="space-y-2 pt-2">
                            @csrf
                            <select name="collection_status" class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg text-xs">
                                <option value="collected">Mark COD Collected (Paid)</option>
                                <option value="failed">Mark COD Collection Failed</option>
                            </select>
                            <input type="text" name="cod_notes" placeholder="Collector notes / receipt ref..." class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg text-xs">
                            <button type="submit" class="w-full px-3 py-2 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-lg transition">
                                Record COD Collection
                            </button>
                        </form>
                    @endif
                </div>
            @endif

            @if(strtolower((string) ($payment->gateway ?? $payment->provider ?? $payment->payment_method)) === 'bank')
                <div class="space-y-3">
                    <div class="font-bold text-slate-800">Bank Transfer Proofs</div>
                    @forelse($payment->bankTransferProofs as $proof)
                        <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 space-y-1.5 text-xs">
                            <div class="flex items-center justify-between">
                                <span class="font-mono font-bold text-slate-800">Ref: {{ $proof->transfer_reference }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $proof->status === 'approved' ? 'bg-emerald-100 text-emerald-800' : ($proof->status === 'rejected' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                                    {{ $proof->status }}
                                </span>
                            </div>
                            <div class="text-[11px] text-slate-500">
                                Uploaded {{ $proof->created_at?->format('M d, Y H:i') }} ({{ number_format(($proof->file_size ?? 0) / 1024, 1) }} KB)
                            </div>
                            @if($proof->notes)
                                <div class="text-[11px] text-slate-600">Notes: {{ $proof->notes }}</div>
                            @endif
                            @if($proof->rejection_reason)
                                <div class="text-[11px] text-rose-600 font-medium">Rejection Reason: {{ $proof->rejection_reason }}</div>
                            @endif
                            <div class="pt-1">
                                <a href="{{ route('admin.payments.bank_proof.file', $proof->id) }}" target="_blank" rel="noopener" class="inline-flex items-center text-[11px] font-bold text-indigo-600 hover:text-indigo-800 underline">
                                    View Protected Proof File
                                </a>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500">No bank transfer proof uploaded yet.</p>
                    @endforelse

                    @if($statusVal !== 'paid')
                        @php $latestProofId = $payment->bankTransferProofs->first()?->id; @endphp
                        <form method="POST" action="{{ route('admin.payments.bank_verify', $payment->id) }}" class="space-y-2 border-t border-slate-100 pt-3">
                            @csrf
                            <input type="hidden" name="action" value="approve">
                            @if($latestProofId)
                                <input type="hidden" name="proof_id" value="{{ $latestProofId }}">
                            @endif
                            <input type="text" name="notes" placeholder="Optional verification note..." class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg text-xs">
                            <button type="submit" class="w-full px-3 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-lg transition">
                                Approve Bank Transfer &amp; Mark Paid
                            </button>
                        </form>

                        <form method="POST" action="{{ route('admin.payments.bank_verify', $payment->id) }}" class="space-y-2 border-t border-slate-100 pt-3">
                            @csrf
                            <input type="hidden" name="action" value="reject">
                            @if($latestProofId)
                                <input type="hidden" name="proof_id" value="{{ $latestProofId }}">
                            @endif
                            <input type="text" name="rejection_reason" placeholder="Rejection reason (required)..." class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg text-xs" required>
                            <button type="submit" class="w-full px-3 py-2 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-lg transition">
                                Reject Transfer Proof
                            </button>
                        </form>
                    @endif
                </div>
            @endif

            @if(in_array($statusVal, ['paid', 'partially_refunded'], true) && $payment->remaining_refundable_amount > 0)
                <form method="POST" action="{{ route('admin.payments.refund', $payment->id) }}" class="space-y-2 border-t border-slate-100 pt-3" onsubmit="return confirm('Issue refund for this payment?');">
                    @csrf
                    <div class="font-bold text-slate-800">Issue Refund (Max: ${{ number_format($payment->remaining_refundable_amount, 2) }})</div>
                    <input type="number" step="0.01" min="0.01" max="{{ $payment->remaining_refundable_amount }}" name="amount" value="{{ $payment->remaining_refundable_amount }}" class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg text-xs" required>
                    <input type="text" name="reason" placeholder="Refund reason..." class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg text-xs">
                    <button type="submit" class="w-full px-3 py-2 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-lg transition">
                        Process Refund
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- Payment Status History & Transactions -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-xs space-y-3">
            <div class="font-bold text-slate-900 border-b border-slate-100 pb-2">Payment Status History</div>
            <div class="space-y-2">
                @forelse($payment->statusHistories as $hist)
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-100 flex justify-between items-start">
                        <div>
                            <div class="font-bold text-slate-800 uppercase text-[10px]">
                                {{ $hist->event_type }} • {{ $hist->previous_status ?? 'new' }} &rarr; {{ $hist->new_status }}
                            </div>
                            <div class="text-slate-600 mt-0.5">{{ $hist->description }}</div>
                        </div>
                        <span class="text-[10px] text-slate-400">{{ $hist->created_at->format('M d H:i:s') }}</span>
                    </div>
                @empty
                    <p class="text-slate-400">No status history entries recorded.</p>
                @endforelse
            </div>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-xs space-y-3">
            <div class="font-bold text-slate-900 border-b border-slate-100 pb-2">Transactions &amp; Webhook Events</div>
            <div class="space-y-2">
                @foreach($payment->transactions as $txn)
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-100 flex justify-between">
                        <div>
                            <span class="font-bold uppercase text-slate-800">{{ $txn->type }}</span>
                            <span class="ml-1 font-mono text-slate-500">{{ $txn->reference_id }}</span>
                            <div class="text-[10px] text-slate-500">{{ $txn->notes }}</div>
                        </div>
                        <div class="text-right">
                            <div class="font-bold">${{ number_format($txn->amount, 2) }}</div>
                            <div class="text-[10px] uppercase {{ $txn->status === 'success' ? 'text-emerald-700' : 'text-rose-700' }}">{{ $txn->status }}</div>
                        </div>
                    </div>
                @endforeach

                @foreach($payment->webhookEvents as $wh)
                    <div class="p-2.5 rounded-lg bg-indigo-50/50 border border-indigo-100 flex justify-between">
                        <div>
                            <span class="font-bold text-indigo-900">Webhook: {{ $wh->event_type }}</span>
                            <div class="text-[10px] font-mono text-slate-500">{{ $wh->event_id }}</div>
                        </div>
                        <span class="text-[10px] font-bold uppercase text-indigo-700">{{ $wh->status }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
