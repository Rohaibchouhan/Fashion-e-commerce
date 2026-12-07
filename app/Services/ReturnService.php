<?php

namespace App\Services;

use App\Enums\ReturnStatus;
use App\Events\ReturnStatusUpdatedEvent;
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
                ->whereIn('status', ['processed', 'processing', 'pending', 'manual_required'])
                ->exists();
            if ($existingActiveRefund) {
                throw new Exception("A refund has already been processed or recorded for return RMA #{$returnRequest->rma_number}.");
            }

            $order = $returnRequest->order;
            if (! $order) {
                throw new Exception("Cannot process refund: original order for RMA #{$returnRequest->rma_number} was not found.");
            }

            $payment = $order->latestPayment ?? $order->payments()->latest()->first();

            $amount = (float) $returnRequest->refund_amount;
            if ($amount <= 0) {
                throw new Exception("Refund amount must be greater than zero.");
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

    protected function assertCanTransition(ReturnRequest $returnRequest, ReturnStatus $target): void
    {
        $current = $returnRequest->status;
        if (! $current instanceof ReturnStatus || ! $current->canTransitionTo($target)) {
            $currentValue = $current instanceof ReturnStatus ? $current->value : (string) $current;
            throw new Exception("Invalid return status transition from '{$currentValue}' to '{$target->value}' for RMA #{$returnRequest->rma_number}.");
        }
    }
}

