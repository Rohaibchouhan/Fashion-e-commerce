<?php

namespace App\Listeners;

use App\Events\BankTransferSubmittedEvent;
use App\Events\BankTransferVerifiedEvent;
use App\Events\OrderPlacedEvent;
use App\Events\OrderStatusUpdatedEvent;
use App\Events\PaymentOutcomeEvent;
use App\Events\ReturnStatusUpdatedEvent;
use App\Services\NotificationService;
use Illuminate\Events\Dispatcher;

/**
 * Persists customer & admin database notifications and dispatches FCM push synchronously
 * inside DB::afterCommit(), independent of queued transactional email jobs.
 */
class NotificationPersistenceSubscriber
{
    public function __construct(protected NotificationService $notificationService) {}

    public function handleOrderPlaced(OrderPlacedEvent $event): void
    {
        $order = $event->order;
        $customer = $order->customer;

        if ($customer) {
            $this->notificationService->sendCustomerNotification(
                $customer,
                "Order Confirmed: #{$order->order_number}",
                "Thank you! We've received your order totaling \${$order->total}.",
                "/account/orders/{$order->id}",
                'order_update',
                [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'status' => $order->status->value,
                ],
                "order_placed:{$order->id}"
            );
        }

        $this->notificationService->sendAdminNotification(
            ['orders.view'],
            "New Order #{$order->order_number}",
            "Order #{$order->order_number} has been placed (\${$order->total}).",
            "/admin/orders/{$order->id}",
            'order_update',
            [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'status' => $order->status->value,
            ],
            "admin_order_placed:{$order->id}"
        );
    }

    public function handleOrderStatusUpdated(OrderStatusUpdatedEvent $event): void
    {
        $order = $event->order;
        $customer = $order->customer;
        if (! $customer) {
            return;
        }

        $this->notificationService->sendCustomerNotification(
            $customer,
            "Order #{$order->order_number}: {$order->status->label()}",
            $order->status->description() . ($event->location ? " Current location: {$event->location}." : ''),
            "/account/orders/{$order->id}",
            'order_update',
            [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'status' => $event->newStatus,
                'location' => $event->location,
            ],
            "order_status:{$order->id}:{$event->newStatus}"
        );
    }

    public function handleReturnStatusUpdated(ReturnStatusUpdatedEvent $event): void
    {
        $returnRequest = $event->returnRequest;
        $user = $returnRequest->user;
        $orderNumber = $returnRequest->order?->order_number ?? $returnRequest->order_id;

        if ($user) {
            $this->notificationService->sendCustomerNotification(
                $user,
                "Return #{$returnRequest->rma_number}: {$returnRequest->status->label()}",
                "Your return request for Order #{$orderNumber} has been updated to {$returnRequest->status->label()}.",
                "/account/returns/{$returnRequest->id}",
                'returns',
                [
                    'return_id' => $returnRequest->id,
                    'rma_number' => $returnRequest->rma_number,
                    'order_id' => $returnRequest->order_id,
                    'status' => $event->newStatus,
                ],
                "return_status:{$returnRequest->id}:{$event->newStatus}"
            );
        }

        if ($event->newStatus === 'requested') {
            $this->notificationService->sendAdminNotification(
                ['returns.view'],
                "New Return Request #{$returnRequest->rma_number}",
                "A return request was submitted for Order #{$orderNumber}.",
                "/admin/returns/{$returnRequest->id}",
                'returns',
                [
                    'return_id' => $returnRequest->id,
                    'rma_number' => $returnRequest->rma_number,
                    'order_id' => $returnRequest->order_id,
                ],
                "admin_return_requested:{$returnRequest->id}"
            );
        }
    }

    public function handleBankTransferSubmitted(BankTransferSubmittedEvent $event): void
    {
        $order = $event->order;
        $proof = $event->proof;

        $this->notificationService->sendAdminNotification(
            ['payments.view'],
            "Bank Transfer Proof Submitted: #{$order->order_number}",
            "Transfer proof #{$proof->id} (Ref: {$proof->transfer_reference}) awaits verification.",
            "/admin/payments",
            'payment',
            [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'proof_id' => $proof->id,
            ],
            "admin_bank_transfer_submitted:{$proof->id}"
        );
    }

    public function handleBankTransferVerified(BankTransferVerifiedEvent $event): void
    {
        $order = $event->order;
        $customer = $order->customer;
        if (! $customer) {
            return;
        }

        if ($event->outcome === 'approved') {
            $title = "Bank Transfer Approved: #{$order->order_number}";
            $message = $event->stockCommitted
                ? "Your bank transfer payment for Order #{$order->order_number} has been verified and your order is now processing."
                : "Your bank transfer payment for Order #{$order->order_number} has been verified. Our team is reviewing item availability.";
        } else {
            $title = "Bank Transfer Proof Rejected: #{$order->order_number}";
            $message = "Your bank transfer proof for Order #{$order->order_number} could not be verified"
                . ($event->reason ? ": {$event->reason}" : '.')
                . ' Please upload a valid transfer receipt from your order page.';
        }

        $dedupeSuffix = $event->proofId ? (string) $event->proofId : 'manual';

        $this->notificationService->sendCustomerNotification(
            $customer,
            $title,
            $message,
            "/account/orders/{$order->id}",
            'payment',
            [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'payment_id' => $event->payment->id,
                'outcome' => $event->outcome,
            ],
            "bank_transfer:{$event->payment->id}:{$event->outcome}:{$dedupeSuffix}"
        );
    }

    public function handlePaymentOutcome(PaymentOutcomeEvent $event): void
    {
        $order = $event->order;
        $payment = $event->payment;
        $customer = $order->customer;
        $provider = strtoupper((string) ($payment->provider ?? $payment->payment_method ?? 'Payment'));

        if ($customer) {
            if ($event->outcome === 'paid') {
                $title = "Payment Confirmed: #{$order->order_number}";
                $message = "Your {$provider} payment for Order #{$order->order_number} has been confirmed.";
            } elseif ($event->outcome === 'cancelled') {
                $title = "Payment Cancelled: #{$order->order_number}";
                $message = "Your {$provider} payment for Order #{$order->order_number} was cancelled.";
            } else {
                $title = "Payment Failed: #{$order->order_number}";
                $message = "Your {$provider} payment for Order #{$order->order_number} could not be completed. Please retry payment from your order page.";
            }

            $this->notificationService->sendCustomerNotification(
                $customer,
                $title,
                $message,
                "/account/orders/{$order->id}",
                'payment',
                [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'payment_id' => $payment->id,
                    'outcome' => $event->outcome,
                ],
                "payment_outcome:{$payment->id}:{$event->outcome}"
            );
        }

        if ($event->outcome === 'failed') {
            $this->notificationService->sendAdminNotification(
                ['payments.view'],
                "Payment Failed: #{$order->order_number}",
                "{$provider} payment #{$payment->id} failed for Order #{$order->order_number}.",
                "/admin/payments",
                'payment',
                [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'payment_id' => $payment->id,
                ],
                "admin_payment_failed:{$payment->id}"
            );
        }
    }

    public function subscribe(Dispatcher $events): array
    {
        return [
            OrderPlacedEvent::class => 'handleOrderPlaced',
            OrderStatusUpdatedEvent::class => 'handleOrderStatusUpdated',
            ReturnStatusUpdatedEvent::class => 'handleReturnStatusUpdated',
            BankTransferSubmittedEvent::class => 'handleBankTransferSubmitted',
            BankTransferVerifiedEvent::class => 'handleBankTransferVerified',
            PaymentOutcomeEvent::class => 'handlePaymentOutcome',
        ];
    }
}
