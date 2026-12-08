<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\BankTransferVerifiedEvent;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\BankTransferProof;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentProvider;
use App\Models\PaymentStatusHistory;
use App\Models\Setting;
use App\Services\InventoryService;
use App\Services\PaymentService;
use App\Services\Payments\PaymentManager;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PaymentController extends Controller
{
    public function __construct(
        protected PaymentService $paymentService,
        protected PaymentManager $paymentManager
    ) {}

    public function index(Request $request): View
    {
        $this->authorizeView($request);
        $this->paymentManager->ensureProvidersSeeded();

        $tab = $request->query('tab', 'all');
        $envFilter = $request->query('env', $tab === 'test' ? 'test' : ($tab === 'live' ? 'live' : 'all'));

        $query = Payment::with(['order.customer', 'transactions'])->latest();

        if ($envFilter === 'test') {
            $query->where('is_test', true);
        } elseif ($envFilter === 'live') {
            $query->where('is_test', false);
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('provider') && $request->provider !== 'all') {
            $prov = $request->provider;
            $query->where(function ($q) use ($prov) {
                $q->where('provider', $prov)->orWhere('payment_method', $prov);
            });
        } elseif ($request->filled('method') && $request->method !== 'all') {
            $query->where('payment_method', $request->method);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', Carbon::parse($request->date_from));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', Carbon::parse($request->date_to));
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('transaction_id', 'like', "%{$search}%")
                    ->orWhere('provider_checkout_id', 'like', "%{$search}%")
                    ->orWhere('provider_payment_id', 'like', "%{$search}%")
                    ->orWhereHas('order', function ($oq) use ($search) {
                        $oq->where('order_number', 'like', "%{$search}%")
                            ->orWhereHas('customer', function ($cq) use ($search) {
                                $cq->where('name', 'like', "%{$search}%")
                                    ->orWhere('email', 'like', "%{$search}%");
                            });
                    });
            });
        }

        $payments = $query->paginate(15)->withQueryString();

        $metrics = [
            'total_count' => Payment::count(),
            'live_volume' => (float) Payment::where('is_test', false)->where('status', PaymentStatus::PAID)->sum('amount'),
            'paid_count' => Payment::where('status', PaymentStatus::PAID)->count(),
            'pending_count' => Payment::where('status', PaymentStatus::PENDING)->count(),
            'failed_count' => Payment::whereIn('status', [PaymentStatus::FAILED, PaymentStatus::CANCELLED])->count(),
            'refunded_count' => Payment::whereIn('status', [PaymentStatus::REFUNDED, PaymentStatus::PARTIALLY_REFUNDED])->count(),
            'test_count' => Payment::where('is_test', true)->count(),
            'live_count' => Payment::where('is_test', false)->count(),
            'cod_pending' => Payment::where(fn ($q) => $q->where('provider', 'cod')->orWhere('payment_method', 'cod'))
                ->where(fn ($q) => $q->where('cod_collection_status', 'pending')->orWhereNull('cod_collection_status'))
                ->count(),
            'cod_collected' => Payment::where(fn ($q) => $q->where('provider', 'cod')->orWhere('payment_method', 'cod'))
                ->where('cod_collection_status', 'collected')
                ->count(),
            'cod_failed' => Payment::where(fn ($q) => $q->where('provider', 'cod')->orWhere('payment_method', 'cod'))
                ->where('cod_collection_status', 'failed')
                ->count(),
        ];

        $realMetrics = [
            'total_volume' => $metrics['live_volume'],
            'paid_count' => Payment::where('is_test', false)->where('status', PaymentStatus::PAID)->count(),
            'pending_count' => Payment::where('is_test', false)->where('status', PaymentStatus::PENDING)->count(),
            'failed_count' => Payment::where('is_test', false)->where('status', PaymentStatus::FAILED)->count(),
            'refunded_count' => Payment::where('is_test', false)->whereIn('status', [PaymentStatus::REFUNDED, PaymentStatus::PARTIALLY_REFUNDED])->count(),
        ];

        $testMetrics = [
            'total_count' => $metrics['test_count'],
            'paid_count' => Payment::where('is_test', true)->where('status', PaymentStatus::PAID)->count(),
            'failed_count' => Payment::where('is_test', true)->where('status', PaymentStatus::FAILED)->count(),
            'pending_count' => Payment::where('is_test', true)->where('status', PaymentStatus::PENDING)->count(),
        ];

        $pendingOrders = Order::where('payment_status', PaymentStatus::PENDING)
            ->where('status', OrderStatus::PLACED)
            ->with('customer')
            ->latest()
            ->take(20)
            ->get();

        $globalEnvironment = $this->paymentManager->getGlobalEnvironment();
        $liveModeActivated = (bool) Setting::get('payment_live_mode_activated', false);
        $testModeEnabled = (bool) Setting::get('test_payment_mode_enabled', config('services.test_payment.enabled', false));
        $environment = app()->environment();
        $isProduction = app()->environment('production');
        $providers = PaymentProvider::orderBy('sort_order')->get();

        return view('admin.payments.index', compact(
            'payments',
            'tab',
            'envFilter',
            'metrics',
            'realMetrics',
            'testMetrics',
            'pendingOrders',
            'globalEnvironment',
            'liveModeActivated',
            'testModeEnabled',
            'environment',
            'isProduction',
            'providers'
        ));
    }

    public function providers(Request $request): View
    {
        $this->authorizeView($request);
        $this->paymentManager->ensureProvidersSeeded();

        $providers = PaymentProvider::orderBy('sort_order')->get();
        $globalEnvironment = $this->paymentManager->getGlobalEnvironment();
        $liveModeActivated = (bool) Setting::get('payment_live_mode_activated', false);
        $appEnvironment = app()->environment();

        return view('admin.payments.providers', compact(
            'providers',
            'globalEnvironment',
            'liveModeActivated',
            'appEnvironment'
        ));
    }

    public function switchEnvironment(Request $request): RedirectResponse
    {
        $this->authorizeManage($request);

        $validated = $request->validate([
            'environment' => 'required|string|in:test,live',
            'confirm_live' => 'nullable|string',
        ]);

        $target = $validated['environment'];

        if ($target === 'live') {
            if (($validated['confirm_live'] ?? '') !== '1') {
                return back()->with('error', 'Explicit confirmation is required to activate Live Mode.');
            }

            Setting::set('payment_live_mode_activated', '1', 'payments', 'boolean', 'Explicit live payment mode activation');
            Setting::set('payment_environment', 'live', 'payments', 'string', 'Active payment environment');
        } else {
            Setting::set('payment_environment', 'test', 'payments', 'string', 'Active payment environment');
        }

        ActivityLog::log(
            'payment.environment_switched',
            "Administrator switched global payment environment to " . strtoupper($target) . " mode.",
            null,
            ['environment' => $target]
        );

        return back()->with('success', 'Payment environment switched to ' . strtoupper($target) . ' Mode.');
    }

    public function updateProvider(Request $request, string $code): RedirectResponse
    {
        $this->authorizeManage($request);
        $this->paymentManager->ensureProvidersSeeded();

        $provider = PaymentProvider::where('code', $code)->firstOrFail();

        $validated = $request->validate([
            'is_enabled' => 'nullable|boolean',
            'environment' => 'nullable|string|in:test,live',
            'display_name' => 'nullable|string|max:120',
            'description' => 'nullable|string|max:500',
            'test_credentials' => 'nullable|array',
            'live_credentials' => 'nullable|array',
            'bank_details' => 'nullable|array',
            'bank_details.bank_name' => 'nullable|string|max:120',
            'bank_details.account_title' => 'nullable|string|max:120',
            'bank_details.account_number_or_iban' => 'nullable|string|max:120',
            'bank_details.instructions' => 'nullable|string|max:1000',
        ]);

        $isEnabled = $request->boolean('is_enabled');
        $providerEnv = $validated['environment'] ?? $provider->environment ?? 'test';

        $testCreds = $provider->test_credentials ?? [];
        if (!empty($validated['test_credentials']) && is_array($validated['test_credentials'])) {
            foreach ($validated['test_credentials'] as $k => $v) {
                $val = is_string($v) ? trim($v) : '';
                if ($val !== '') {
                    $testCreds[$k] = $val;
                }
            }
        }

        $liveCreds = $provider->live_credentials ?? [];
        if (!empty($validated['live_credentials']) && is_array($validated['live_credentials'])) {
            foreach ($validated['live_credentials'] as $k => $v) {
                $val = is_string($v) ? trim($v) : '';
                if ($val !== '') {
                    $liveCreds[$k] = $val;
                }
            }
        }

        $publicConfig = $provider->public_config ?? [];
        if (isset($validated['display_name'])) {
            $publicConfig['display_name'] = $validated['display_name'];
        }
        if (isset($validated['description'])) {
            $publicConfig['description'] = $validated['description'];
        }

        $connectionStatus = $provider->hasCredentialsForEnvironment($providerEnv) ? 'configured' : 'unconfigured';

        if ($provider->code === 'bank') {
            $incomingBank = is_array($validated['bank_details'] ?? null) ? $validated['bank_details'] : [];
            $existingBank = is_array($publicConfig['bank_details'] ?? null) ? $publicConfig['bank_details'] : [];

            $bankDetails = [
                'bank_name' => trim((string) ($incomingBank['bank_name'] ?? $existingBank['bank_name'] ?? '')),
                'account_title' => trim((string) ($incomingBank['account_title'] ?? $existingBank['account_title'] ?? '')),
                'account_number_or_iban' => trim((string) ($incomingBank['account_number_or_iban'] ?? $existingBank['account_number_or_iban'] ?? '')),
                'instructions' => trim((string) ($incomingBank['instructions'] ?? $existingBank['instructions'] ?? '')),
            ];

            $hasRequiredBankDetails = $bankDetails['bank_name'] !== ''
                && $bankDetails['account_title'] !== ''
                && $bankDetails['account_number_or_iban'] !== '';

            if ($isEnabled && ! $hasRequiredBankDetails) {
                return back()->with('error', 'Bank Name, Account Title, and Account Number / IBAN are required before enabling Bank Transfer.');
            }

            $publicConfig['bank_details'] = $bankDetails;
            $connectionStatus = $hasRequiredBankDetails ? 'configured' : 'unconfigured';
        }

        $provider->update([
            'is_enabled' => $isEnabled,
            'environment' => $providerEnv,
            'test_credentials' => $testCreds,
            'live_credentials' => $liveCreds,
            'public_config' => $publicConfig,
            'connection_status' => $connectionStatus,
        ]);

        ActivityLog::log(
            'payment.provider_updated',
            "Administrator updated configuration for payment provider '{$provider->name}' (enabled: " . ($isEnabled ? 'yes' : 'no') . ", env: {$providerEnv}).",
            $provider,
            ['provider' => $provider->code, 'is_enabled' => $isEnabled, 'environment' => $providerEnv]
        );

        return back()->with('success', "{$provider->name} configuration saved securely.");
    }

    public function verifyProvider(Request $request, string $code): RedirectResponse
    {
        $this->authorizeManage($request);
        $this->paymentManager->ensureProvidersSeeded();

        $provider = PaymentProvider::where('code', $code)->firstOrFail();
        $env = $request->input('verify_environment', $provider->environment ?? 'test');
        $env = $env === 'live' ? 'live' : 'test';

        $creds = $this->paymentManager->getCredentials($provider->code, $env);
        $gateway = $this->paymentManager->gateway($provider->code);
        $result = $gateway->verifyCredentials($creds, $env);

        $provider->update([
            'connection_status' => !empty($result['success']) ? 'connected' : 'error',
            'last_verified_at' => now(),
            'last_verification_message' => $result['message'] ?? null,
        ]);

        ActivityLog::log(
            'payment.provider_verified',
            "Credential check for {$provider->name} ({$env}): " . (!empty($result['success']) ? 'CONNECTED' : 'FAILED'),
            $provider,
            ['provider' => $provider->code, 'environment' => $env, 'success' => !empty($result['success'])]
        );

        if (!empty($result['success'])) {
            return back()->with('success', $result['message']);
        }

        return back()->with('error', $result['message'] ?? 'Credential verification failed.');
    }

    public function show(Request $request, Payment $payment): View
    {
        $this->authorizeView($request);

        $payment->load([
            'order.customer',
            'order.items.product',
            'order.items.variant',
            'transactions',
            'statusHistories.actor',
            'webhookEvents',
            'refunds',
            'codCollector',
            'bankTransferProofs.reviewer',
        ]);

        $payment->gateway_response = $this->sanitizePayload($payment->gateway_response);
        foreach ($payment->transactions as $txn) {
            $txn->raw_payload = $this->sanitizePayload($txn->raw_payload);
        }

        return view('admin.payments.show', compact('payment'));
    }

    public function recordCodCollection(Request $request, Payment $payment): RedirectResponse
    {
        $this->authorizePaymentAction($request);

        $validated = $request->validate([
            'collection_status' => 'required|string|in:collected,failed',
            'cod_notes' => 'nullable|string|max:500',
        ]);

        try {
            $this->paymentService->recordCodCollection(
                $payment,
                $validated['collection_status'],
                $validated['cod_notes'] ?? null,
                $request->user()
            );

            return back()->with('success', 'Cash on Delivery collection status updated to ' . strtoupper($validated['collection_status']) . '.');
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function refund(Request $request, Payment $payment): RedirectResponse
    {
        $this->authorizePaymentAction($request);

        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'reason' => 'nullable|string|max:500',
        ]);

        try {
            $idempotencyKey = 'adm_ref_' . $payment->id . '_' . Str::random(10);
            $result = $this->paymentService->refundPayment(
                $payment,
                (float) $validated['amount'],
                $validated['reason'] ?? 'Admin-initiated refund',
                $idempotencyKey,
                $request->user()
            );

            ActivityLog::log(
                'payment.refund_issued',
                "Administrator issued refund of \${$validated['amount']} for Payment #{$payment->id} (Txn: " . ($result['refund_id'] ?? 'N/A') . ").",
                $payment,
                ['amount' => (float) $validated['amount'], 'refund_id' => $result['refund_id'] ?? null]
            );

            return back()->with('success', $result['message'] ?? 'Refund processed successfully.');
        } catch (Exception $e) {
            return back()->with('error', 'Refund failed: ' . $e->getMessage());
        }
    }

    public function toggleTestMode(Request $request): RedirectResponse
    {
        $this->authorizeManage($request);

        if (app()->environment('production')) {
            return back()->with('error', 'Test payment sandbox mode cannot be enabled in production environments.');
        }

        $current = (bool) Setting::get('test_payment_mode_enabled', config('services.test_payment.enabled', false));
        $newState = !$current;

        Setting::set('test_payment_mode_enabled', $newState ? '1' : '0', 'financial', 'boolean', 'Whether sandbox test payment gateway is enabled');

        ActivityLog::log(
            'toggle_test_payment_mode',
            "Administrator " . ($newState ? 'enabled' : 'disabled') . " test payment mode.",
            null,
            ['enabled' => $newState]
        );

        return back()->with('success', $newState ? 'Test payment sandbox mode has been ENABLED.' : 'Test payment sandbox mode has been DISABLED.');
    }

    public function simulateTestPayment(Request $request): RedirectResponse
    {
        $this->authorizeManage($request);

        if (app()->environment('production')) {
            return back()->with('error', 'Test payment simulation is strictly forbidden in production.');
        }

        if (!Setting::get('test_payment_mode_enabled', config('services.test_payment.enabled', false))) {
            return back()->with('error', 'Test payment mode is currently disabled. Please enable it first.');
        }

        $request->validate([
            'order_id' => 'required|integer|exists:orders,id',
            'scenario' => 'required|string|in:success,failure,pending',
        ]);

        $order = Order::findOrFail($request->order_id);

        if ($order->payment_status === PaymentStatus::PAID) {
            return back()->with('error', "Order #{$order->order_number} has already been paid.");
        }

        if ($order->status === OrderStatus::CANCELLED) {
            return back()->with('error', "Order #{$order->order_number} is cancelled and cannot be paid.");
        }

        try {
            $payment = $this->paymentService->processOrderPayment($order, [
                'type' => 'test',
                'scenario' => $request->scenario,
            ]);

            ActivityLog::log(
                'simulate_test_payment',
                "Administrator simulated test payment (Scenario: {$request->scenario}) for Order #{$order->order_number}.",
                $payment,
                ['order_id' => $order->id, 'scenario' => $request->scenario, 'status' => $payment->status->value]
            );

            return redirect()->route('admin.payments', ['tab' => 'test'])
                ->with('success', "Test Payment Simulation Completed. Txn: {$payment->transaction_id}");
        } catch (Exception $e) {
            return back()->with('error', 'Simulation failed: ' . $e->getMessage());
        }
    }

    public function showBankProof(Request $request, BankTransferProof $proof): StreamedResponse
    {
        $this->authorizeView($request);

        $disk = Storage::disk($proof->proof_disk ?: 'local');
        if (! $disk->exists($proof->proof_path)) {
            abort(404, 'Bank transfer proof file not found.');
        }

        return $disk->response($proof->proof_path, basename($proof->proof_path), [
            'Content-Type' => $proof->original_mime ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function verifyBankTransfer(Request $request, Payment $payment): RedirectResponse
    {
        $this->authorizePaymentAction($request);

        $validated = $request->validate([
            'action' => 'required|string|in:approve,reject',
            'proof_id' => 'nullable|integer',
            'rejection_reason' => 'required_if:action,reject|nullable|string|max:500',
            'notes' => 'nullable|string|max:500',
        ]);

        $outcome = DB::transaction(function () use ($request, $payment, $validated) {
            $lockedPayment = Payment::where('id', $payment->id)->lockForUpdate()->firstOrFail();

            if (strtolower((string) ($lockedPayment->provider ?? $lockedPayment->payment_method)) !== 'bank') {
                return ['type' => 'error', 'message' => 'This payment is not a Bank Transfer payment.'];
            }

            $lockedOrder = Order::where('id', $lockedPayment->order_id)->lockForUpdate()->firstOrFail();

            $paymentAlreadyPaid = $lockedPayment->status === PaymentStatus::PAID
                || $lockedOrder->payment_status === PaymentStatus::PAID;

            if ($paymentAlreadyPaid) {
                return ['type' => 'error', 'message' => 'Payment has already been verified and marked paid.'];
            }

            $proofQuery = BankTransferProof::where('order_id', $lockedOrder->id);
            if (! empty($validated['proof_id'])) {
                $proofQuery->where('id', (int) $validated['proof_id']);
            }
            $proof = $proofQuery->latest('id')->lockForUpdate()->first();

            $previousStatus = $lockedPayment->status instanceof PaymentStatus
                ? $lockedPayment->status->value
                : (string) $lockedPayment->status;

            if ($validated['action'] === 'approve') {
                $lockedPayment->update([
                    'status' => PaymentStatus::PAID,
                    'paid_at' => $lockedPayment->paid_at ?? now(),
                    'amount_captured' => $lockedPayment->amount,
                    'failure_reason' => null,
                ]);

                $lockedOrder->update([
                    'payment_status' => PaymentStatus::PAID,
                    'paid_at' => $lockedOrder->paid_at ?? now(),
                ]);

                app(\App\Services\Payments\PaymentTransactionService::class)->clearOrderCart($lockedOrder);

                if ($proof) {
                    $proof->update([
                        'status' => 'approved',
                        'reviewed_by' => $request->user()->id,
                        'reviewed_at' => now(),
                        'rejection_reason' => null,
                    ]);
                }

                $note = trim((string) ($validated['notes'] ?? ''));
                PaymentStatusHistory::create([
                    'payment_id' => $lockedPayment->id,
                    'order_id' => $lockedOrder->id,
                    'previous_status' => $previousStatus,
                    'new_status' => PaymentStatus::PAID->value,
                    'event_type' => 'admin_bank_verification',
                    'actor_id' => $request->user()->id,
                    'description' => $note !== '' ? $note : 'Administrator verified bank transfer payment.',
                ]);

                $stockCommitted = true;
                try {
                    app(InventoryService::class)->commitReservationsForOrder($lockedOrder->id);
                    $currentOrderStatus = $lockedOrder->status instanceof OrderStatus
                        ? $lockedOrder->status
                        : OrderStatus::tryFrom((string) $lockedOrder->status);

                    if (in_array($currentOrderStatus, [OrderStatus::PLACED, OrderStatus::PAYMENT_RECEIVED_STOCK_UNAVAILABLE], true)) {
                        $lockedOrder->update(['status' => OrderStatus::PROCESSING]);
                    }
                } catch (Throwable $inventoryException) {
                    $stockCommitted = false;
                    $lockedOrder->update(['status' => OrderStatus::PAYMENT_RECEIVED_STOCK_UNAVAILABLE]);
                }

                ActivityLog::log(
                    'payment.bank_transfer_approved',
                    "Administrator approved bank transfer payment for Order #{$lockedOrder->order_number}" . ($stockCommitted ? '.' : ' (stock unavailable; flagged for manual review).'),
                    $lockedPayment,
                    [
                        'order_id' => $lockedOrder->id,
                        'proof_id' => $proof?->id,
                        'stock_committed' => $stockCommitted,
                    ]
                );

                event(new BankTransferVerifiedEvent(
                    $lockedOrder,
                    $lockedPayment,
                    'approved',
                    $proof?->id,
                    null,
                    $stockCommitted
                ));

                return [
                    'type' => 'success',
                    'message' => $stockCommitted
                        ? 'Bank transfer payment verified and order moved to processing.'
                        : 'Payment verified as paid, but stock reservation expired or is unavailable. Order marked payment_received_stock_unavailable.',
                ];
            }

            $reason = trim((string) ($validated['rejection_reason'] ?? ''));

            $lockedPayment->update([
                'status' => PaymentStatus::FAILED,
                'failure_reason' => $reason,
            ]);

            $lockedOrder->update([
                'payment_status' => PaymentStatus::FAILED,
            ]);

            if ($proof) {
                $proof->update([
                    'status' => 'rejected',
                    'reviewed_by' => $request->user()->id,
                    'reviewed_at' => now(),
                    'rejection_reason' => $reason,
                ]);
            }

            PaymentStatusHistory::create([
                'payment_id' => $lockedPayment->id,
                'order_id' => $lockedOrder->id,
                'previous_status' => $previousStatus,
                'new_status' => PaymentStatus::FAILED->value,
                'event_type' => 'admin_bank_rejection',
                'actor_id' => $request->user()->id,
                'description' => $reason,
            ]);

            ActivityLog::log(
                'payment.bank_transfer_rejected',
                "Administrator rejected bank transfer proof for Order #{$lockedOrder->order_number}: {$reason}",
                $lockedPayment,
                [
                    'order_id' => $lockedOrder->id,
                    'proof_id' => $proof?->id,
                    'rejection_reason' => $reason,
                ]
            );

            event(new BankTransferVerifiedEvent(
                $lockedOrder,
                $lockedPayment,
                'rejected',
                $proof?->id,
                $reason,
                false
            ));

            return [
                'type' => 'success',
                'message' => 'Bank transfer proof rejected with reason recorded.',
            ];
        });

        return back()->with($outcome['type'], $outcome['message']);
    }

    protected function authorizeView(Request $request): void
    {
        $user = $request->user();
        if (!$user || (!$user->isSuperAdmin() && !$user->hasRole(['super_admin', 'admin']) && !$user->hasPermission('payments.view'))) {
            abort(403, 'Unauthorized. Administrative permission (payments.view) required.');
        }
    }

    protected function authorizePaymentAction(Request $request): void
    {
        $user = $request->user();
        if (!$user || (!$user->isSuperAdmin() && !$user->hasRole(['super_admin', 'admin']) && !$user->hasPermission('payments.manage'))) {
            abort(403, 'Unauthorized. Administrative permission (payments.manage) required.');
        }
    }

    protected function authorizeManage(Request $request): void
    {
        $user = $request->user();
        if (!$user || (!$user->isSuperAdmin() && !$user->hasRole(['super_admin', 'admin']) && !$user->hasPermission('settings.manage'))) {
            abort(403, 'Unauthorized. High-level administrative permission (settings.manage) required.');
        }
    }

    protected function sanitizePayload(mixed $payload): mixed
    {
        if (empty($payload) || !is_array($payload)) {
            return $payload;
        }

        $sensitiveKeywords = ['secret', 'client_secret', 'api_key', 'webhook_secret', 'signature', 'cvv', 'cvc', 'password', 'access_token', 'authorization'];

        $sanitized = [];
        foreach ($payload as $k => $v) {
            $lowerKey = strtolower((string) $k);
            $isSensitive = false;
            foreach ($sensitiveKeywords as $sk) {
                if (str_contains($lowerKey, $sk)) {
                    $isSensitive = true;
                    break;
                }
            }

            if ($isSensitive && (is_string($v) || is_numeric($v))) {
                $sanitized[$k] = '***REDACTED***';
            } elseif (is_array($v)) {
                $sanitized[$k] = $this->sanitizePayload($v);
            } else {
                $sanitized[$k] = $v;
            }
        }

        return $sanitized;
    }
}
