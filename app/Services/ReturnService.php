<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\ReturnStatus;
use App\Events\ReturnStatusUpdatedEvent;
use App\Models\ActivityLog;
use App\Models\Exchange;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Refund;
use App\Models\RefundTransaction;
use App\Models\ReturnItem;
use App\Models\ReturnRequest;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Throwable;

class ReturnService
{
    protected ReturnPhotoService $returnPhotoService;

    public function __construct(
        protected InventoryService $inventoryService,
        protected PaymentService $paymentService,
        ?ReturnPhotoService $returnPhotoService = null
    ) {
        $this->returnPhotoService = $returnPhotoService ?? app(ReturnPhotoService::class);
    }

    public function createReturnRequest(
        User $user,
        array $data,
        array $uploadedFilesByItemIndex = [],
        array $topLevelPhotos = []
    ): ReturnRequest {
        $storedPaths = [];

        try {
            return DB::transaction(function () use ($user, $data, $uploadedFilesByItemIndex, $topLevelPhotos, &$storedPaths) {
                $order = Order::where('customer_id', $user->id)
                    ->where(function ($q) use ($data) {
                        $q->where('id', $data['order_id'] ?? $data['orderId'])
                            ->orWhere('order_number', $data['order_id'] ?? $data['orderId']);
                    })
                    ->firstOrFail();

                // Validate return eligibility period
                $returnWindowDays = (int) Setting::get('return_window_days', 30);
                if ($order->created_at->diffInDays(Carbon::now()) > $returnWindowDays) {
                    throw new Exception("This order was placed over {$returnWindowDays} days ago and is past the return eligibility window.");
                }

                $itemsData = $data['items'] ?? [];
                if (empty($itemsData)) {
                    throw new Exception("Please select at least one item to return.");
                }

                $rmaNumber = 'RMA-' . strtoupper(bin2hex(random_bytes(4)));
                while (ReturnRequest::where('rma_number', $rmaNumber)->exists()) {
                    $rmaNumber = 'RMA-' . strtoupper(bin2hex(random_bytes(4)));
                }

                $resolution = $data['resolution'] ?? 'refund';
                $refundAmount = 0.00;

                $returnRequest = ReturnRequest::create([
                    'rma_number' => $rmaNumber,
                    'order_id' => $order->id,
                    'user_id' => $user->id,
                    'status' => ReturnStatus::REQUESTED,
                    'resolution' => $resolution,
                    'exchange_details' => $data['exchangeDetails'] ?? $data['exchange_details'] ?? null,
                    'refund_amount' => 0.00,
                ]);

                foreach (array_values($itemsData) as $index => $itemInput) {
                    $orderItemId = $itemInput['orderItemId'] ?? $itemInput['order_item_id'];
                    $orderItem = OrderItem::where('order_id', $order->id)->findOrFail($orderItemId);

                    $qty = max(1, (int) $itemInput['quantity']);

                    // Validate quantity: cannot return more than purchased minus already returned
                    $eligibleQty = $orderItem->eligible_return_quantity;
                    if ($qty > $eligibleQty) {
                        throw new Exception("Cannot return {$qty} units of {$orderItem->product_name}. Maximum eligible is {$eligibleQty}.");
                    }

                    $itemRefund = round((float) $orderItem->unit_price * $qty, 2);
                    $refundAmount += $itemRefund;

                    $returnItem = ReturnItem::create([
                        'return_id' => $returnRequest->id,
                        'order_item_id' => $orderItem->id,
                        'product_id' => $orderItem->product_id,
                        'variant_id' => $orderItem->variant_id,
                        'product_name' => $orderItem->product_name,
                        'selected_size' => $orderItem->selected_size,
                        'selected_color' => $orderItem->selected_color,
                        'image_url' => $orderItem->image_url,
                        'unit_price' => $orderItem->unit_price,
                        'quantity' => $qty,
                        'reason' => $itemInput['reason'] ?? 'wrong_size',
                        'customer_comment' => $itemInput['comment'] ?? $itemInput['description'] ?? null,
                        'inspection_result' => 'pending',
                    ]);

                    // Only persist verified uploaded files (never client-supplied URL strings)
                    $itemFiles = $uploadedFilesByItemIndex[$index] ?? [];
                    if ($index === 0 && ! empty($topLevelPhotos)) {
                        $itemFiles = array_merge($itemFiles, $topLevelPhotos);
                    }

                    if (count($itemFiles) > ReturnPhotoService::MAX_PHOTOS_PER_ITEM) {
                        throw new Exception('Maximum ' . ReturnPhotoService::MAX_PHOTOS_PER_ITEM . ' photos allowed per return item.');
                    }

                    if (! empty($itemFiles)) {
                        $paths = $this->returnPhotoService->validateAndStoreBatch($itemFiles, $rmaNumber);
                        $storedPaths = array_merge($storedPaths, $paths);
                        foreach ($paths as $storedPath) {
                            $returnItem->images()->create(['url' => $storedPath]);
                        }
                    }
                }

                $returnRequest->update(['refund_amount' => $refundAmount]);

                event(new ReturnStatusUpdatedEvent($returnRequest, null, ReturnStatus::REQUESTED->value));

                return $returnRequest->fresh(['items.images', 'order', 'user']);
            });
        } catch (Throwable $e) {
            $this->returnPhotoService->cleanupPaths($storedPaths);
            throw $e;
        }
    }

    /**
     * Attach verified return photos to an existing eligible return owned by $user.
     */
    public function attachPhotosToReturn(
        User $user,
        string $rmaNumber,
        array $uploadedFiles,
        ?int $returnItemId = null
    ): ReturnRequest {
        $returnRequest = ReturnRequest::where('user_id', $user->id)
            ->where(function ($q) use ($rmaNumber) {
                $q->where('rma_number', $rmaNumber)
                    ->orWhere('id', $rmaNumber);
            })
            ->with(['items.images'])
            ->firstOrFail();

        $eligibleStatuses = [
            ReturnStatus::REQUESTED->value,
            'under_review',
            ReturnStatus::APPROVED->value,
        ];
        if (! in_array($returnRequest->status->value, $eligibleStatuses, true)) {
            throw new Exception('Photos can no longer be uploaded for this return status.');
        }

        $targetItem = $returnItemId
            ? $returnRequest->items->firstWhere('id', $returnItemId)
            : $returnRequest->items->first();

        if (! $targetItem) {
            throw new Exception('Return item not found for this return request.');
        }

        $existingCount = $targetItem->images->count();
        if (($existingCount + count($uploadedFiles)) > ReturnPhotoService::MAX_PHOTOS_PER_ITEM) {
            throw new Exception('Maximum ' . ReturnPhotoService::MAX_PHOTOS_PER_ITEM . ' photos allowed per return item.');
        }

        $storedPaths = [];
        try {
            return DB::transaction(function () use ($returnRequest, $targetItem, $uploadedFiles, &$storedPaths) {
                $paths = $this->returnPhotoService->validateAndStoreBatch($uploadedFiles, $returnRequest->rma_number);
                $storedPaths = $paths;

                foreach ($paths as $path) {
                    $targetItem->images()->create(['url' => $path]);
                }

                return $returnRequest->fresh(['items.images', 'order', 'user']);
            });
        } catch (Throwable $e) {
            $this->returnPhotoService->cleanupPaths($storedPaths);
            throw $e;
        }
    }

    public function approveReturn(ReturnRequest $returnRequest, ?string $labelUrl = null, ?string $trackingNumber = null): ReturnRequest
    {
        $this->assertCanTransition($returnRequest, ReturnStatus::APPROVED);

        $prevStatus = $returnRequest->status->value;
        $normalizedLabelUrl = ($labelUrl !== null && trim($labelUrl) !== '') ? trim($labelUrl) : null;
        $normalizedTracking = ($trackingNumber !== null && trim($trackingNumber) !== '') ? trim($trackingNumber) : null;

        $returnRequest->update([
            'status' => ReturnStatus::APPROVED,
            'label_url' => $normalizedLabelUrl ?? $returnRequest->label_url,
            'tracking_number' => $normalizedTracking ?? $returnRequest->tracking_number,
        ]);

        event(new ReturnStatusUpdatedEvent($returnRequest, $prevStatus, ReturnStatus::APPROVED->value));
        return $returnRequest;
    }

    public function rejectReturn(ReturnRequest $returnRequest, string $reason): ReturnRequest
    {
        $this->assertCanTransition($returnRequest, ReturnStatus::REJECTED);

        $prevStatus = $returnRequest->status->value;
        $returnRequest->update([
            'status' => ReturnStatus::REJECTED,
            'rejection_reason' => $reason,
        ]);

        event(new ReturnStatusUpdatedEvent($returnRequest, $prevStatus, ReturnStatus::REJECTED->value));
        return $returnRequest;
    }

    public function completeInspection(ReturnRequest $returnRequest, array $inspectionResults, ?int $adminUserId = null): ReturnRequest
    {
        if ($returnRequest->inspected_at !== null) {
            throw new Exception("Return RMA #{$returnRequest->rma_number} has already been inspected.");
        }

        $this->assertCanTransition($returnRequest, ReturnStatus::INSPECTED);

        return DB::transaction(function () use ($returnRequest, $inspectionResults, $adminUserId) {
            $allPassed = true;

            foreach ($returnRequest->items as $item) {
                $resultData = $inspectionResults[$item->id] ?? null;
                $condition = $resultData['condition'] ?? 'resellable'; // resellable, damaged, scrap

                $item->update([
                    'inspection_result' => $condition,
                ]);

                // Only restock if resellable!
                if ($condition === 'resellable' && $item->variant_id) {
                    $this->inventoryService->restockReturnedItem(
                        $returnRequest->id,
                        $item->variant_id,
                        $item->quantity,
                        $adminUserId
                    );
                    $item->update(['restocked_quantity' => $item->quantity]);
                } else {
                    $allPassed = false;
                }
            }

            $prevStatus = $returnRequest->status->value;
            $returnRequest->update([
                'status' => ReturnStatus::INSPECTED,
                'inspected_at' => now(),
                'inspection_passed' => $allPassed,
                'restocked' => true,
            ]);

            event(new ReturnStatusUpdatedEvent($returnRequest, $prevStatus, ReturnStatus::INSPECTED->value));

            return $returnRequest->fresh(['items']);
        });
    }

    public function processApprovedRefund(ReturnRequest $returnRequest, ?int $adminUserId = null): Refund
    {
        if ($returnRequest->resolution !== 'refund') {
            throw new Exception("Return RMA #{$returnRequest->rma_number} is an exchange request and cannot be refunded.");
        }

        if (in_array($returnRequest->status, [ReturnStatus::REFUNDED, ReturnStatus::COMPLETED], true)) {
            throw new Exception("Return RMA #{$returnRequest->rma_number} has already been refunded.");
        }

        $this->assertCanTransition($returnRequest, ReturnStatus::REFUNDED);

        return DB::transaction(function () use ($returnRequest, $adminUserId) {
            // Acquire Order lock before ReturnRequest lock to match OrderService::cancelOrder() lock order and prevent concurrent over-refunding.
            $orderId = $returnRequest->order_id ?? ($returnRequest->relationLoaded('order') ? $returnRequest->getRelation('order')?->id : null);
            $order = $orderId
                ? Order::where('id', $orderId)->lockForUpdate()->first()
                : null;

            if ($returnRequest->exists) {
                $lockedReturn = ReturnRequest::where('id', $returnRequest->id)->lockForUpdate()->first();
                if ($lockedReturn) {
                    $returnRequest = $lockedReturn;
                }
            }

            if (in_array($returnRequest->status, [ReturnStatus::REFUNDED, ReturnStatus::COMPLETED], true)) {
                throw new Exception("Return RMA #{$returnRequest->rma_number} has already been refunded.");
            }

            $existingActiveRefund = Refund::where('return_id', $returnRequest->id)
                ->whereIn('status', ['processed', 'pending', 'manual_required'])
                ->exists();
            if ($existingActiveRefund) {
                throw new Exception("A refund has already been processed or recorded for return RMA #{$returnRequest->rma_number}.");
            }

            if (! $order && $returnRequest->order_id) {
                $order = Order::where('id', $returnRequest->order_id)->lockForUpdate()->first();
            }
            if (! $order) {
                throw new Exception("Cannot process refund: original order for RMA #{$returnRequest->rma_number} was not found.");
            }

            $payment = $order->latestPayment ?? $order->payments()->latest()->first();

            $amount = (float) $returnRequest->refund_amount;
            if ($amount <= 0) {
                throw new Exception("Refund amount must be greater than zero.");
            }

            $existingOrderRefundsTotal = (float) Refund::where('order_id', $order->id)
                ->whereIn('status', ['processed', 'pending', 'manual_required'])
                ->sum('amount');
            $remainingOrderRefundable = max(0.0, round((float) $order->total - $existingOrderRefundsTotal, 2));
            if ($amount > $remainingOrderRefundable) {
                throw new Exception("Requested refund amount (\${$amount}) exceeds remaining refundable order amount (\${$remainingOrderRefundable}).");
            }

            $refundNumber = 'REF-' . strtoupper(bin2hex(random_bytes(5)));

            // No associated payment record: do not fabricate a payment/transaction and do not mark return as refunded.
            if (! $payment) {
                $refund = Refund::create([
                    'refund_number' => $refundNumber,
                    'return_id' => $returnRequest->id,
                    'order_id' => $order->id,
                    'payment_id' => null,
                    'amount' => $amount,
                    'reason' => "Return RMA #{$returnRequest->rma_number}",
                    'status' => 'manual_required',
                    'processed_by' => $adminUserId,
                    'processed_at' => null,
                    'notes' => 'No payment record found on order; manual refund handling required.',
                ]);

                $prevStatus = $returnRequest->status->value;
                if ($prevStatus !== ReturnStatus::REFUND_PROCESSING->value) {
                    $returnRequest->update(['status' => ReturnStatus::REFUND_PROCESSING]);
                    event(new ReturnStatusUpdatedEvent($returnRequest, $prevStatus, ReturnStatus::REFUND_PROCESSING->value));
                }

                return $refund;
            }

            if ($amount > (float) $payment->amount) {
                throw new Exception("Requested refund amount (\${$amount}) exceeds payment amount (\${$payment->amount}).");
            }

            $refund = Refund::create([
                'refund_number' => $refundNumber,
                'return_id' => $returnRequest->id,
                'order_id' => $order->id,
                'payment_id' => $payment->id,
                'amount' => $amount,
                'reason' => "Return RMA #{$returnRequest->rma_number}",
                'status' => 'pending',
                'processed_by' => $adminUserId,
                'processed_at' => null,
            ]);

            $res = $this->paymentService->refundPayment($payment, $amount, "Return RMA #{$returnRequest->rma_number}", $refundNumber);
            if (empty($res['success'])) {
                throw new Exception($res['message'] ?? 'Payment gateway declined the refund request.');
            }

            $refund->update([
                'status' => 'processed',
                'gateway_refund_id' => $res['refund_id'] ?? null,
                'processed_at' => now(),
            ]);
            RefundTransaction::create([
                'refund_id' => $refund->id,
                'amount' => $amount,
                'gateway' => $payment->provider ?? $payment->payment_method ?? 'card',
                'reference' => $res['refund_id'] ?? null,
                'status' => 'success',
                'response_payload' => $res,
            ]);

            $prevStatus = $returnRequest->status->value;
            $returnRequest->update(['status' => ReturnStatus::REFUNDED]);

            event(new ReturnStatusUpdatedEvent($returnRequest, $prevStatus, ReturnStatus::REFUNDED->value));

            return $refund;
        });
    }

    public function completeManualRefund(
        Refund $refund,
        User $actor,
        ?string $payoutReference = null,
        ?string $notes = null
    ): Refund {
        return DB::transaction(function () use ($refund, $actor, $payoutReference, $notes) {
            $refundLocked = Refund::where('id', $refund->id)->lockForUpdate()->firstOrFail();

            if ($refundLocked->payment_id !== null) {
                throw new Exception("Refund #{$refundLocked->refund_number} is linked to a payment record and must be processed through the payment gateway.");
            }

            if ($refundLocked->status === 'processed') {
                throw new Exception("Refund #{$refundLocked->refund_number} has already been completed.");
            }

            if ($refundLocked->status === 'rejected') {
                throw new Exception("Refund #{$refundLocked->refund_number} has been rejected and cannot be completed.");
            }

            if (! in_array($refundLocked->status, ['manual_required', 'pending'], true)) {
                throw new Exception("Refund #{$refundLocked->refund_number} with status '{$refundLocked->status}' cannot be manually completed.");
            }

            $order = $refundLocked->order_id
                ? Order::where('id', $refundLocked->order_id)->lockForUpdate()->first()
                : null;

            if (! $order) {
                throw new Exception("Cannot complete manual refund #{$refundLocked->refund_number}: associated order was not found.");
            }

            $amount = (float) $refundLocked->amount;
            if ($amount <= 0) {
                throw new Exception("Refund amount must be greater than zero.");
            }

            $otherProcessedTotal = (float) Refund::where('order_id', $order->id)
                ->where('id', '!=', $refundLocked->id)
                ->where('status', 'processed')
                ->sum('amount');

            $remainingOrderRefundable = max(0.0, round((float) $order->total - $otherProcessedTotal, 2));
            if ($amount > $remainingOrderRefundable) {
                throw new Exception("Manual refund amount (\${$amount}) exceeds remaining refundable order amount (\${$remainingOrderRefundable}).");
            }

            $cleanReference = $payoutReference !== null && trim($payoutReference) !== '' ? trim($payoutReference) : null;
            $cleanNotes = $notes !== null && trim($notes) !== '' ? trim($notes) : null;

            $refundLocked->update([
                'status' => 'processed',
                'gateway_refund_id' => $cleanReference ?? $refundLocked->gateway_refund_id,
                'processed_by' => $actor->id,
                'processed_at' => now(),
                'notes' => $cleanNotes ?? $refundLocked->notes ?? 'Manual refund completed by administrator.',
            ]);

            RefundTransaction::create([
                'refund_id' => $refundLocked->id,
                'amount' => $amount,
                'gateway' => 'manual',
                'reference' => $cleanReference,
                'status' => 'success',
                'response_payload' => array_filter([
                    'manual' => true,
                    'completed_by' => $actor->id,
                    'payout_reference' => $cleanReference,
                    'notes' => $cleanNotes,
                ], fn ($v) => $v !== null),
            ]);

            if ($refundLocked->return_id) {
                $returnRequest = ReturnRequest::where('id', $refundLocked->return_id)->lockForUpdate()->first();
                if ($returnRequest && ! in_array($returnRequest->status, [ReturnStatus::REFUNDED, ReturnStatus::COMPLETED], true)) {
                    $this->assertCanTransition($returnRequest, ReturnStatus::REFUNDED);
                    $prevStatus = $returnRequest->status->value;
                    $returnRequest->update(['status' => ReturnStatus::REFUNDED]);
                    event(new ReturnStatusUpdatedEvent($returnRequest, $prevStatus, ReturnStatus::REFUNDED->value));
                }
            }

            $totalProcessedOnOrder = round($otherProcessedTotal + $amount, 2);
            $newOrderPaymentStatus = $totalProcessedOnOrder >= round((float) $order->total, 2)
                ? PaymentStatus::REFUNDED
                : PaymentStatus::PARTIALLY_REFUNDED;
            $order->update(['payment_status' => $newOrderPaymentStatus]);

            ActivityLog::log(
                'refund.manual_completed',
                "Manually completed refund #{$refundLocked->refund_number} (\${$amount}) for Order #{$order->order_number}.",
                $refundLocked
            );

            return $refundLocked->fresh(['order', 'returnRequest', 'processedBy', 'transactions']);
        }, 3);
    }

    public function rejectManualRefund(
        Refund $refund,
        User $actor,
        string $reason
    ): Refund {
        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new Exception('A rejection reason is required to reject a manual refund.');
        }

        return DB::transaction(function () use ($refund, $actor, $trimmedReason) {
            $refundLocked = Refund::where('id', $refund->id)->lockForUpdate()->firstOrFail();

            if ($refundLocked->payment_id !== null) {
                throw new Exception("Refund #{$refundLocked->refund_number} is linked to a payment record and cannot be manually rejected here.");
            }

            if ($refundLocked->status === 'processed') {
                throw new Exception("Refund #{$refundLocked->refund_number} has already been completed and cannot be rejected.");
            }

            if ($refundLocked->status === 'rejected') {
                throw new Exception("Refund #{$refundLocked->refund_number} has already been rejected.");
            }

            if (! in_array($refundLocked->status, ['manual_required', 'pending'], true)) {
                throw new Exception("Refund #{$refundLocked->refund_number} with status '{$refundLocked->status}' cannot be rejected.");
            }

            $refundLocked->update([
                'status' => 'rejected',
                'processed_by' => $actor->id,
                'processed_at' => now(),
                'notes' => $trimmedReason,
            ]);

            ActivityLog::log(
                'refund.manual_rejected',
                "Rejected manual refund #{$refundLocked->refund_number}. Reason: {$trimmedReason}",
                $refundLocked
            );

            return $refundLocked->fresh(['order', 'returnRequest', 'processedBy', 'transactions']);
        }, 3);
    }

    protected function assertCanTransition(ReturnRequest $returnRequest, ReturnStatus $target): void
    {
        $current = $returnRequest->status;
        if (! $current instanceof ReturnStatus || ! $current->canTransitionTo($target)) {
            $currentValue = $current instanceof ReturnStatus ? $current->value : (string) $current;
            throw new Exception("Invalid return status transition from '{$currentValue}' to '{$target->value}' for RMA #{$returnRequest->rma_number}.");
        }
    }
}

