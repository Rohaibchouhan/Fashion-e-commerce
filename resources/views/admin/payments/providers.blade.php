@extends('admin.layouts.app')

@section('title', 'Payment Provider Configuration')
@section('page_title', 'Payment Providers & Environment')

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

    <!-- Header -->
    <div class="flex items-center justify-between">
        <a href="{{ route('admin.payments') }}" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-lg transition">
            &larr; Back to Payment Dashboard
        </a>
        <div class="text-slate-500">
            Single-Merchant Architecture • Credentials encrypted at rest
        </div>
    </div>

    <!-- Global Environment Switcher -->
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2">
                <h2 class="text-sm font-bold text-slate-900">Global Payment Operating Environment</h2>
                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $globalEnvironment === 'live' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                    {{ strtoupper($globalEnvironment) }} MODE
                </span>
            </div>
            <p class="text-slate-500 mt-1">
                Test Mode uses Stripe test &amp; PayPal sandbox credentials and never transfers real funds. Live Mode requires explicit activation.
            </p>
        </div>

        <div class="flex items-center space-x-3">
            <form method="POST" action="{{ route('admin.payments.environment') }}">
                @csrf
                <input type="hidden" name="environment" value="test">
                <button type="submit" class="px-3.5 py-2 rounded-lg font-bold transition {{ $globalEnvironment === 'test' ? 'bg-amber-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                    Use Test Mode
                </button>
            </form>

            <form method="POST" action="{{ route('admin.payments.environment') }}" onsubmit="return confirm('Activate LIVE payment mode? Real customer charges will be processed.');">
                @csrf
                <input type="hidden" name="environment" value="live">
                <input type="hidden" name="confirm_live" value="1">
                <button type="submit" class="px-3.5 py-2 rounded-lg font-bold transition {{ $globalEnvironment === 'live' ? 'bg-emerald-700 text-white' : 'bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100' }}">
                    Activate Live Mode
                </button>
            </form>
        </div>
    </div>

    <!-- Provider Cards -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        @foreach($providers as $provider)
            @php
                $testMask = $provider->maskedCredentialSummary('test');
                $liveMask = $provider->maskedCredentialSummary('live');
                $isBank = $provider->code === 'bank';
            @endphp
            <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
                <div class="p-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                    <div>
                        <div class="flex items-center space-x-2">
                            <h3 class="text-sm font-bold text-slate-900">{{ $provider->name }}</h3>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase
                                {{ $provider->is_enabled ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">
                                {{ $provider->is_enabled ? 'Enabled' : 'Disabled' }}
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase
                                {{ $provider->connection_status === 'connected' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' :
                                   ($provider->connection_status === 'error' ? 'bg-rose-50 text-rose-700 border border-rose-200' :
                                   'bg-slate-100 text-slate-600') }}">
                                {{ str_replace('_', ' ', $provider->connection_status) }}
                            </span>
                        </div>
                        @if($provider->last_verification_message)
                            <p class="text-[11px] text-slate-500 mt-1">{{ $provider->last_verification_message }}</p>
                        @endif
                    </div>
                    <span class="text-[10px] font-mono uppercase text-slate-500">Env: {{ strtoupper($provider->environment) }}</span>
                </div>

                @php
                    $bankDetails = $provider->public_config['bank_details'] ?? [];
                @endphp
                <form method="POST" action="{{ route('admin.payments.providers.update', $provider->code) }}" class="p-5 space-y-4">
                    @csrf
                    <div class="grid grid-cols-2 gap-3">
                        <label class="flex items-center space-x-2 font-bold text-slate-800">
                            <input type="checkbox" name="is_enabled" value="1" {{ $provider->is_enabled ? 'checked' : '' }} class="rounded border-slate-300">
                            <span>Enable {{ $provider->name }} at Checkout</span>
                        </label>
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Provider Environment</label>
                            <select name="environment" class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg text-xs">
                                <option value="test" {{ $provider->environment === 'test' ? 'selected' : '' }}>Test / Sandbox</option>
                                <option value="live" {{ $provider->environment === 'live' ? 'selected' : '' }}>Live / Production</option>
                            </select>
                        </div>
                    </div>

                    @if($provider->code === 'stripe')
                        <div class="p-3 rounded-lg bg-amber-50/60 border border-amber-200 space-y-2">
                            <div class="font-bold text-amber-900 uppercase text-[10px]">Stripe Test Credentials (Leave blank to keep existing)</div>
                            <input type="text" name="test_credentials[publishable_key]" value="{{ $testMask['publishable_key']['preview'] ?? '' }}" placeholder="pk_test_..." class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg text-xs font-mono">
                            <input type="password" name="test_credentials[secret_key]" placeholder="{{ !empty($testMask['secret_key']['configured']) ? 'Configured (' . $testMask['secret_key']['preview'] . ')' : 'sk_test_...' }}" autocomplete="new-password" class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg text-xs font-mono">
                            <input type="password" name="test_credentials[webhook_secret]" placeholder="{{ !empty($testMask['webhook_secret']['configured']) ? 'Configured (' . $testMask['webhook_secret']['preview'] . ')' : 'whsec_...' }}" autocomplete="new-password" class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg text-xs font-mono">
                        </div>
                        <div class="p-3 rounded-lg bg-emerald-50/50 border border-emerald-200 space-y-2">
                            <div class="font-bold text-emerald-900 uppercase text-[10px]">Stripe Live Credentials (Leave blank to keep existing)</div>
                            <input type="text" name="live_credentials[publishable_key]" value="{{ $liveMask['publishable_key']['preview'] ?? '' }}" placeholder="pk_live_..." class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg text-xs font-mono">
                            <input type="password" name="live_credentials[secret_key]" placeholder="{{ !empty($liveMask['secret_key']['configured']) ? 'Configured (' . $liveMask['secret_key']['preview'] . ')' : 'sk_live_...' }}" autocomplete="new-password" class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg text-xs font-mono">
                            <input type="password" name="live_credentials[webhook_secret]" placeholder="{{ !empty($liveMask['webhook_secret']['configured']) ? 'Configured (' . $liveMask['webhook_secret']['preview'] . ')' : 'whsec_...' }}" autocomplete="new-password" class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg text-xs font-mono">
                        </div>
                        <div class="text-[10px] text-slate-500">
                            Webhook URL: <code class="px-1.5 py-0.5 bg-slate-100 rounded select-all">{{ url('/api/v1/payments/webhook/stripe') }}</code>
                        </div>
                    @elseif($provider->code === 'paypal')
                        <div class="p-3 rounded-lg bg-amber-50/60 border border-amber-200 space-y-2">
                            <div class="font-bold text-amber-900 uppercase text-[10px]">PayPal Sandbox Credentials (Leave blank to keep existing)</div>
                            <input type="text" name="test_credentials[client_id]" value="{{ $testMask['client_id']['preview'] ?? '' }}" placeholder="Sandbox Client ID" class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg text-xs font-mono">
                            <input type="password" name="test_credentials[client_secret]" placeholder="{{ !empty($testMask['client_secret']['configured']) ? 'Configured (' . $testMask['client_secret']['preview'] . ')' : 'Sandbox Client Secret' }}" autocomplete="new-password" class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg text-xs font-mono">
                            <input type="text" name="test_credentials[webhook_id]" value="{{ $testMask['webhook_id']['preview'] ?? '' }}" placeholder="Sandbox Webhook ID" class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg text-xs font-mono">
                        </div>
                        <div class="p-3 rounded-lg bg-emerald-50/50 border border-emerald-200 space-y-2">
                            <div class="font-bold text-emerald-900 uppercase text-[10px]">PayPal Live Credentials (Leave blank to keep existing)</div>
                            <input type="text" name="live_credentials[client_id]" value="{{ $liveMask['client_id']['preview'] ?? '' }}" placeholder="Live Client ID" class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg text-xs font-mono">
                            <input type="password" name="live_credentials[client_secret]" placeholder="{{ !empty($liveMask['client_secret']['configured']) ? 'Configured (' . $liveMask['client_secret']['preview'] . ')' : 'Live Client Secret' }}" autocomplete="new-password" class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg text-xs font-mono">
                            <input type="text" name="live_credentials[webhook_id]" value="{{ $liveMask['webhook_id']['preview'] ?? '' }}" placeholder="Live Webhook ID" class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg text-xs font-mono">
                        </div>
                        <div class="text-[10px] text-slate-500">
                            Webhook URL: <code class="px-1.5 py-0.5 bg-slate-100 rounded select-all">{{ url('/api/v1/payments/webhook/paypal') }}</code>
                        </div>
                    @elseif($provider->code === 'cod')
                        <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 space-y-2">
                            <label class="block text-[10px] font-bold uppercase text-slate-500">Checkout Display Name</label>
                            <input type="text" name="display_name" value="{{ $provider->public_config['display_name'] ?? 'Cash on Delivery (COD)' }}" class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg text-xs">
                            <label class="block text-[10px] font-bold uppercase text-slate-500">Customer Instructions</label>
                            <input type="text" name="description" value="{{ $provider->public_config['description'] ?? '' }}" class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg text-xs">
                        </div>
                    @elseif($provider->code === 'bank')
                        <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 space-y-2">
                            <div class="font-bold text-slate-700 uppercase text-[10px]">Manual Bank Transfer Details (Required to Enable)</div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500">Checkout Display Name</label>
                            <input type="text" name="display_name" value="{{ $provider->public_config['display_name'] ?? 'Bank Transfer' }}" class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg text-xs">
                            <label class="block text-[10px] font-bold uppercase text-slate-500">Bank Name</label>
                            <input type="text" name="bank_details[bank_name]" value="{{ $bankDetails['bank_name'] ?? '' }}" placeholder="Enter receiving bank name" class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg text-xs">
                            <label class="block text-[10px] font-bold uppercase text-slate-500">Account Title / Beneficiary</label>
                            <input type="text" name="bank_details[account_title]" value="{{ $bankDetails['account_title'] ?? '' }}" placeholder="Enter account holder title" class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg text-xs">
                            <label class="block text-[10px] font-bold uppercase text-slate-500">Account Number / IBAN</label>
                            <input type="text" name="bank_details[account_number_or_iban]" value="{{ $bankDetails['account_number_or_iban'] ?? '' }}" placeholder="Enter account number or IBAN" class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg text-xs font-mono">
                            <label class="block text-[10px] font-bold uppercase text-slate-500">Transfer Instructions (Optional)</label>
                            <textarea name="bank_details[instructions]" rows="2" placeholder="Include your order number as transfer reference..." class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg text-xs">{{ $bankDetails['instructions'] ?? '' }}</textarea>
                        </div>
                    @endif

                    <div class="flex items-center justify-between pt-2">
                        <button type="submit" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-lg transition">
                            Save Configuration
                        </button>
                    </div>
                </form>

                @if(in_array($provider->code, ['stripe', 'paypal'], true))
                <div class="px-5 pb-4 flex items-center space-x-2 border-t border-slate-100 pt-3">
                    <form method="POST" action="{{ route('admin.payments.providers.verify', $provider->code) }}">
                        @csrf
                        <input type="hidden" name="verify_environment" value="test">
                        <button type="submit" class="px-3 py-1.5 bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100 font-bold rounded-lg transition">
                            Verify Test Connectivity
                        </button>
                    </form>
                    <form method="POST" action="{{ route('admin.payments.providers.verify', $provider->code) }}">
                        @csrf
                        <input type="hidden" name="verify_environment" value="live">
                        <button type="submit" class="px-3 py-1.5 bg-emerald-50 text-emerald-800 border border-emerald-200 hover:bg-emerald-100 font-bold rounded-lg transition">
                            Verify Live Connectivity
                        </button>
                    </form>
                </div>
                @endif
            </div>
        @endforeach
    </div>
</div>
@endsection
