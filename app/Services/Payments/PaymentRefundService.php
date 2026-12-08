<?php

namespace App\Services\Payments;

use App\Enums\PaymentStatus;
use App\Enums\ReturnStatus;
use App\Events\ReturnStatusUpdatedEvent;
use App\Models\ActivityLog;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\Refund;
use App\Models\RefundAttempt;
use App\Models\RefundTransaction;
use App\Models\ReturnRequest;
use App\Models\User;
use Exception;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class PaymentRefundService
{
    public function __construct(
        protected PaymentManager $paymentManager,
        protected PaymentTransactionService $transactionService
    ) {}

    public function refundPayment(
        Payment $payment,
        float $amount,
        ?string $reason = null,
        ?string $idempotencyKey = null,
        ?User $actor = null,
        ?Refund $refundRecord = null
    ): array {
        if ($amount <= 0) {
            throw new Exception("Refund amount must be greater than zero.");
        }

        $effectiveKey = $idempotencyKey ?: ('ref_' . $payment->id . '_' . Str::uuid()->toString());
        $actorId = $actor?->id ?? auth()->id();

        // Phase 1 (TX1): Lock payment, check idempotency & balance, persist 'requested' RefundAttempt, then commit.
        $prep = DB::transaction(function () use ($payment, $amount, $reason, $effectiveKey, $actorId, $refundRecord) {
            $paymentLocked = Payment::where('id', $payment->id)->lockForUpdate()->firstOrFail();

            if (!in_array($paymentLocked->status, [PaymentStatus::PAID, PaymentStatus::PARTIALLY_REFUNDED], true)) {
                throw new Exception("Only paid or partially refunded payments can be refunded (current status: {$paymentLocked->status->value}).");
            }

            // Check existing idempotent RefundAttempt
            $existingAttempt = RefundAttempt::where('idempotency_key', $effectiveKey)->first();
            if ($existingAttempt) {
                if ($existingAttempt->status === 'succeeded') {
                    $payload = $existingAttempt->sanitized_response ?? [];
                    $payload['success'] = true;
                    $payload['refund_id'] = $existingAttempt->provider_refund_id;
                    $payload['idempotency_key'] = $effectiveKey;
                    $payload['idempotent_replay'] = true;
                    $payload['message'] = 'Refund already processed (idempotent replay).';
                    return ['replay' => $payload];
                }

                if (in_array($existingAttempt->status, ['dispatched', 'unknown'], true)) {
                    throw new Exception("Refund attempt '{$effectiveKey}' is currently '{$existingAttempt->status}' and must be reconciled before any retry.");
                }

                if ($existingAttempt->status === 'failed') {
                    throw new Exception("Refund attempt '{$effectiveKey}' previously failed. Create a new refund attempt to retry.");
                }

                // status === 'requested': reuse this persisted attempt
                $attempt = $existingAttempt;
            } else {
                // Legacy PaymentTransaction idempotency check
                $existingTxn = PaymentTransaction::where('payment_id', $paymentLocked->id)
                    ->where('type', 'refund')
                    ->where('status', 'success')
                    ->where(function ($q) use ($effectiveKey) {
                        $q->where('idempotency_key', $effectiveKey)
                            ->orWhere('reference_id', $effectiveKey);
                    })
                    ->first();

                if ($existingTxn) {
                    $payload = $existingTxn->raw_payload ?? [];
                    $payload['success'] = true;
                    $payload['refund_id'] = $existingTxn->reference_id;
                    $payload['idempotency_key'] = $effectiveKey;
                    $payload['idempotent_replay'] = true;
                    $payload['message'] = 'Refund already processed (idempotent replay).';
                    return ['replay' => $payload];
                }

                $totalRefunded = (float) PaymentTransaction::where('payment_id', $paymentLocked->id)
                    ->where('type', 'refund')
                    ->where('status', 'success')
                    ->sum('amount');

                // Reserve balance for in-flight dispatched/unknown attempts to prevent concurrent over-refunds
                $inFlightReserved = (float) RefundAttempt::where('payment_id', $paymentLocked->id)
                    ->whereIn('status', ['dispatched', 'unknown'])
                    ->sum('amount');

                $remainingRefundable = max(0.00, round((float) $paymentLocked->amount - $totalRefunded - $inFlightReserved, 2));

                if ($remainingRefundable <= 0.00) {
                    throw new Exception("Payment #{$paymentLocked->id} has no remaining refundable balance (including pending/unknown attempts).");
                }

                if ($amount > $remainingRefundable) {
                    throw new Exception("Requested refund amount (\${$amount}) exceeds remaining refundable balance (\${$remainingRefundable}).");
                }

                $providerCode = $this->paymentManager->normalizeProviderCode($paymentLocked->provider ?? $paymentLocked->payment_method);
                $environment = $paymentLocked->environment ?? ($paymentLocked->is_test ? 'test' : 'live');

                $attempt = RefundAttempt::create([
                    'refund_id' => $refundRecord?->id,
                    'payment_id' => $paymentLocked->id,
                    'order_id' => $paymentLocked->order_id,
                    'provider' => $providerCode,
                    'environment' => $environment,
                    'amount' => $amount,
                    'currency' => $paymentLocked->currency ?? 'USD',
                    'status' => 'requested',
                    'idempotency_key' => $effectiveKey,
                    'actor_id' => $actorId,
                ]);
            }

            return [
                'replay' => null,
                'attempt_id' => $attempt->id,
                'payment_id' => $paymentLocked->id,
                'provider' => $attempt->provider,
                'environment' => $attempt->environment,
            ];
        }, 3);

        if (!empty($prep['replay'])) {
            return $prep['replay'];
        }

        $attemptId = $prep['attempt_id'];
        $providerCode = $prep['provider'];
        $environment = $prep['environment'];

        // Phase 2: Atomic Dispatch Ownership Claim (no DB transaction/row lock held across HTTP)
        $dispatchToken = Str::uuid()->toString();
        $now = now();
        $claimed = RefundAttempt::where('id', $attemptId)
            ->where('status', 'requested')
            ->where(function ($q) use ($now) {
                $q->whereNull('dispatch_lease_until')->orWhere('dispatch_lease_until', '<', $now);
            })
            ->limit(1)
            ->update([
                'status' => 'dispatched',
                'dispatch_token' => $dispatchToken,
                'dispatch_started_at' => $now,
                'dispatch_lease_until' => $now->copy()->addSeconds(60),
            ]);

        if ($claimed !== 1) {
            throw new Exception("Refund attempt #{$attemptId} is already claimed or dispatched by another worker.");
        }

        // Phase 3: Lock-free External HTTP Dispatch
        $paymentFresh = Payment::findOrFail($prep['payment_id']);
        $credentials = $this->paymentManager->getCredentials($providerCode, $environment);
        $gateway = $this->paymentManager->gateway($providerCode);

        try {
            $result = $gateway->processRefund(
                $paymentFresh,
                $amount,
                $reason,
                $effectiveKey,
                $credentials,
                $environment
            );
        } catch (ConnectionException $e) {
            return $this->markAttemptUnknown($attemptId, $dispatchToken, 'network_timeout', $e->getMessage());
        } catch (Throwable $e) {
            if ($this->isUncertainNetworkException($e)) {
                return $this->markAttemptUnknown($attemptId, $dispatchToken, 'uncertain_error', $e->getMessage());
            }

            $this->markAttemptFailed($attemptId, $dispatchToken, 'exception', $e->getMessage());
            throw $e;
        }

        // Phase 4: Ownership-verified outcome persistence
        if (empty($result['success'])) {
            $msg = $result['message'] ?? 'Refund failed at payment gateway.';
            $this->markAttemptFailed($attemptId, $dispatchToken, 'provider_rejected', $msg, $result);
            throw new Exception($msg);
        }

        return $this->finalizeSucceededAttempt(
            $attemptId,
            $dispatchToken,
            'dispatch_token',
            $result,
            $reason,
            $actorId
        );
    }

    /**
     * Atomically claim and reconcile a stale 'dispatched' or 'unknown' refund attempt.
     *
     * @return array{claimed: bool, status?: string, message?: string}
     */
    public function reconcileAttempt(RefundAttempt $attempt): array
    {
        $reconToken = Str::uuid()->toString();
        $now = now();

        $claimed = RefundAttempt::where('id', $attempt->id)
            ->where(function ($q) use ($now) {
                $q->where(function ($q2) use ($now) {
                    $q2->where('status', 'dispatched')
                        ->where(function ($q3) use ($now) {
                            $q3->whereNull('dispatch_lease_until')
                                ->orWhere('dispatch_lease_until', '<', $now);
                        });
                })->orWhere('status', 'unknown');
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('reconciliation_lease_until')
                    ->orWhere('reconciliation_lease_until', '<', $now);
            })
            ->limit(1)
            ->update([
                'reconciliation_token' => $reconToken,
                'reconciliation_started_at' => $now,
                'reconciliation_lease_until' => $now->copy()->addSeconds(120),
            ]);

        if ($claimed !== 1) {
            return ['claimed' => false, 'message' => 'Attempt already claimed or not eligible for reconciliation.'];
        }

        $attemptFresh = RefundAttempt::with('payment')->findOrFail($attempt->id);
        $payment = $attemptFresh->payment;
        $gateway = $this->paymentManager->gateway($attemptFresh->provider);

        if (!$gateway instanceof RefundLookupInterface) {
            RefundAttempt::where('id', $attemptFresh->id)
                ->where('reconciliation_token', $reconToken)
                ->update([
                    'status' => 'unknown',
                    'requires_manual_review' => true,
                    'reconciliation_lease_until' => null,
                    'failure_message' => "Provider '{$attemptFresh->provider}' does not support automated refund lookup; manual review required.",
                ]);

            return ['claimed' => true, 'status' => 'unknown', 'message' => 'Marked for manual review (lookup unsupported).'];
        }

        $credentials = $this->paymentManager->getCredentials($attemptFresh->provider, $attemptFresh->environment);

        try {
            $lookup = $gateway->lookupRefund($payment, $attemptFresh, $credentials, $attemptFresh->environment);
        } catch (Throwable $e) {
            RefundAttempt::where('id', $attemptFresh->id)
                ->where('reconciliation_token', $reconToken)
                ->update([
                    'status' => 'unknown',
                    'reconciliation_lease_until' => null,
                    'failure_message' => 'Reconciliation lookup error: ' . $e->getMessage(),
                ]);

            return ['claimed' => true, 'status' => 'unknown', 'message' => $e->getMessage()];
        }

        if (empty($lookup['supported'])) {
            RefundAttempt::where('id', $attemptFresh->id)
                ->where('reconciliation_token', $reconToken)
                ->update([
                    'status' => 'unknown',
                    'requires_manual_review' => true,
                    'reconciliation_lease_until' => null,
                    'failure_message' => $lookup['message'],
                ]);

            return ['claimed' => true, 'status' => 'unknown', 'message' => $lookup['message']];
        }

        if ($lookup['status'] === 'succeeded') {
            $result = [
                'success' => true,
                'refund_id' => $lookup['provider_refund_id'] ?? $attemptFresh->provider_refund_id,
                'idempotency_key' => $attemptFresh->idempotency_key,
                'message' => $lookup['message'],
                'raw' => $lookup['raw'] ?? [],
            ];

            $this->finalizeSucceededAttempt(
                $attemptFresh->id,
                $reconToken,
                'reconciliation_token',
                $result,
                'Reconciled via provider lookup',
                $attemptFresh->actor_id
            );

            return ['claimed' => true, 'status' => 'succeeded', 'message' => $lookup['message']];
        }

        if ($lookup['status'] === 'failed') {
            RefundAttempt::where('id', $attemptFresh->id)
                ->where('reconciliation_token', $reconToken)
                ->update([
                    'status' => 'failed',
                    'reconciliation_lease_until' => null,
                    'failure_message' => $lookup['message'],
                    'sanitized_response' => $this->transactionService->sanitizePayload($lookup['raw'] ?? []),
                ]);

            return ['claimed' => true, 'status' => 'failed', 'message' => $lookup['message']];
        }

        // Still pending or unknown at provider
        RefundAttempt::where('id', $attemptFresh->id)
            ->where('reconciliation_token', $reconToken)
            ->update([
                'status' => 'unknown',
                'reconciliation_lease_until' => null,
                'failure_message' => $lookup['message'],
            ]);

        return ['claimed' => true, 'status' => 'unknown', 'message' => $lookup['message']];
    }

    public function retryRefund(Refund $refund, ?User $actor = null): Refund
    {
        $refundSnapshot = DB::transaction(function () use ($refund) {
            $refundLocked = Refund::where('id', $refund->id)->lockForUpdate()->firstOrFail();

            if ($refundLocked->status === 'processed') {
                throw new Exception("Refund #{$refundLocked->refund_number} has already been processed successfully and cannot be retried.");
            }

            if ($refundLocked->payment_id === null) {
                throw new Exception("Refund #{$refundLocked->refund_number} has no associated payment record and requires manual handling.");
            }

            if (!in_array($refundLocked->status, ['failed', 'pending'], true)) {
                throw new Exception("Refund #{$refundLocked->refund_number} with status '{$refundLocked->status}' is not eligible for retry.");
            }

            $blockedAttempt = RefundAttempt::where('refund_id', $refundLocked->id)
                ->whereIn('status', ['dispatched', 'unknown'])
                ->exists();

            if ($blockedAttempt) {
                throw new Exception("Refund #{$refundLocked->refund_number} has an in-flight or unknown attempt that must be reconciled before retrying.");
            }

            $refundLocked->update([
                'status' => 'pending',
                'notes' => 'Retry in progress...',
            ]);

            return [
                'refund_id' => $refundLocked->id,
                'payment_id' => $refundLocked->payment_id,
                'amount' => (float) $refundLocked->amount,
                'reason' => $refundLocked->reason,
                'refund_number' => $refundLocked->refund_number,
            ];
        }, 3);

        $payment = Payment::findOrFail($refundSnapshot['payment_id']);
        $refundModel = Refund::findOrFail($refundSnapshot['refund_id']);
        $attemptNumber = RefundAttempt::where('refund_id', $refundModel->id)->count() + 1;
        $idempotencyKey = $refundSnapshot['refund_number'] . '_attempt_' . $attemptNumber;

        try {
            $result = $this->refundPayment(
                $payment,
                $refundSnapshot['amount'],
                $refundSnapshot['reason'],
                $idempotencyKey,
                $actor,
                $refundModel
            );

            DB::transaction(function () use ($refundModel, $payment, $result, $actor) {
                $refundModel->update([
                    'status' => 'processed',
                    'gateway_refund_id' => $result['refund_id'] ?? null,
                    'processed_by' => $actor?->id ?? auth()->id(),
                    'processed_at' => now(),
                    'notes' => 'Refund retried and processed successfully.',
                ]);

                RefundTransaction::create([
                    'refund_id' => $refundModel->id,
                    'amount' => $refundModel->amount,
                    'gateway' => $payment->provider ?? $payment->payment_method ?? 'stripe',
                    'reference' => $result['refund_id'] ?? null,
                    'status' => 'success',
                    'response_payload' => $result,
                ]);

                if ($refundModel->return_id) {
                    $returnRequest = ReturnRequest::where('id', $refundModel->return_id)->lockForUpdate()->first();
                    if (
                        $returnRequest
                        && !in_array($returnRequest->status, [ReturnStatus::REFUNDED, ReturnStatus::COMPLETED], true)
                        && $returnRequest->status instanceof ReturnStatus
                        && $returnRequest->status->canTransitionTo(ReturnStatus::REFUNDED)
                    ) {
                        $prevStatus = $returnRequest->status->value;
                        $returnRequest->update(['status' => ReturnStatus::REFUNDED]);
                        event(new ReturnStatusUpdatedEvent($returnRequest, $prevStatus, ReturnStatus::REFUNDED->value));
                    }
                }

                ActivityLog::log(
                    'refund.retried_success',
                    "Refund #{$refundModel->refund_number} for Order #{$refundModel->order?->order_number} retried successfully.",
                    $refundModel
                );
            }, 3);

            return $refundModel->fresh(['order', 'payment', 'transactions']);
        } catch (Exception $e) {
            $hasUnknown = RefundAttempt::where('refund_id', $refundModel->id)
                ->where('status', 'unknown')
                ->exists();

            $refundModel->update([
                'status' => $hasUnknown ? 'pending' : 'failed',
                'notes' => ($hasUnknown ? 'Uncertain outcome (reconciliation required): ' : 'Retry failed: ') . $e->getMessage(),
            ]);

            RefundTransaction::create([
                'refund_id' => $refundModel->id,
                'amount' => $refundModel->amount,
                'gateway' => $payment->provider ?? $payment->payment_method ?? 'stripe',
                'reference' => null,
                'status' => 'failed',
                'response_payload' => ['error' => $e->getMessage()],
            ]);

            ActivityLog::log(
                'refund.retried_failed',
                "Retry of Refund #{$refundModel->refund_number} failed: {$e->getMessage()}",
                $refundModel
            );

            throw $e;
        }
    }

    protected function markAttemptUnknown(int $attemptId, string $dispatchToken, string $code, string $message): never
    {
        RefundAttempt::where('id', $attemptId)
            ->where('dispatch_token', $dispatchToken)
            ->update([
                'status' => 'unknown',
                'failure_code' => $code,
                'failure_message' => $message,
                'dispatch_lease_until' => null,
            ]);

        throw new Exception("Refund outcome is uncertain ({$message}). Marked 'unknown' for reconciliation; do not blindly retry.");
    }

    protected function markAttemptFailed(int $attemptId, string $dispatchToken, string $code, string $message, array $raw = []): void
    {
        RefundAttempt::where('id', $attemptId)
            ->where('dispatch_token', $dispatchToken)
            ->update([
                'status' => 'failed',
                'failure_code' => $code,
                'failure_message' => $message,
                'dispatch_lease_until' => null,
                'sanitized_response' => $raw ? $this->transactionService->sanitizePayload($raw) : null,
            ]);
    }

    protected function finalizeSucceededAttempt(
        int $attemptId,
        string $token,
        string $tokenColumn,
        array $result,
        ?string $reason,
        ?int $actorId
    ): array {
        return DB::transaction(function () use ($attemptId, $token, $tokenColumn, $result, $reason, $actorId) {
            $updated = RefundAttempt::where('id', $attemptId)
                ->where($tokenColumn, $token)
                ->where('status', '!=', 'succeeded')
                ->update([
                    'status' => 'succeeded',
                    'provider_refund_id' => $result['refund_id'] ?? null,
                    'dispatch_lease_until' => null,
                    'reconciliation_lease_until' => null,
                    'requires_manual_review' => false,
                    'sanitized_response' => $this->transactionService->sanitizePayload($result),
                ]);

            $attempt = RefundAttempt::findOrFail($attemptId);

            if ($updated === 0) {
                return [
                    'success' => true,
                    'refund_id' => $attempt->provider_refund_id,
                    'idempotency_key' => $attempt->idempotency_key,
                    'message' => 'Refund already finalized.',
                ];
            }

            $paymentLocked = Payment::where('id', $attempt->payment_id)->lockForUpdate()->firstOrFail();

            $totalRefundedBefore = (float) PaymentTransaction::where('payment_id', $paymentLocked->id)
                ->where('type', 'refund')
                ->where('status', 'success')
                ->sum('amount');

            PaymentTransaction::create([
                'payment_id' => $paymentLocked->id,
                'provider' => $attempt->provider,
                'type' => 'refund',
                'amount' => $attempt->amount,
                'currency' => $attempt->currency,
                'reference_id' => $result['refund_id'] ?? null,
                'idempotency_key' => $attempt->idempotency_key,
                'status' => 'success',
                'is_test' => $paymentLocked->is_test,
                'environment' => $attempt->environment,
                'raw_payload' => array_merge($this->transactionService->sanitizePayload($result), [
                    'idempotency_key' => $attempt->idempotency_key,
                ]),
                'notes' => $reason,
            ]);

            $prevStatus = $paymentLocked->status->value;
            $newTotalRefunded = round($totalRefundedBefore + (float) $attempt->amount, 2);
            $newStatus = ($newTotalRefunded >= (float) $paymentLocked->amount)
                ? PaymentStatus::REFUNDED
                : PaymentStatus::PARTIALLY_REFUNDED;

            $paymentLocked->update(['status' => $newStatus]);
            $paymentLocked->order?->update(['payment_status' => $newStatus]);

            $this->transactionService->recordStatusHistory(
                $paymentLocked,
                $prevStatus,
                $newStatus->value,
                'refunded',
                $actorId ?? auth()->id(),
                "Refund of \${$attempt->amount} processed via {$attempt->provider}" . ($reason ? " ({$reason})" : '.'),
                ['refund_id' => $result['refund_id'] ?? null, 'amount' => (float) $attempt->amount]
            );

            return $result;
        }, 3);
    }

    protected function isUncertainNetworkException(Throwable $e): bool
    {
        $msg = strtolower($e->getMessage());
        return str_contains($msg, 'timed out')
            || str_contains($msg, 'timeout')
            || str_contains($msg, 'connection')
            || str_contains($msg, 'curl error 28');
    }
}
