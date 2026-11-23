<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\User;
use Exception;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReviewService
{
    public function submitReview(User $user, int $productId, array $data): ProductReview
    {
        Product::findOrFail($productId);

        $rating = max(1, min(5, (int) $data['rating']));
        $title = strip_tags(trim($data['title']));
        $comment = strip_tags(trim($data['comment'] ?? $data['description'] ?? ''));

        if (empty($title)) {
            throw ValidationException::withMessages([
                'title' => ['Review headline cannot be empty or contain only invalid HTML tags.'],
            ]);
        }

        if (empty($comment)) {
            throw ValidationException::withMessages([
                'comment' => ['Review description cannot be empty or contain only invalid HTML tags.'],
            ]);
        }

        $orderId = null;
        $isVerified = false;

        // If client specified an order_id, perform strict verification
        if (!empty($data['order_id'])) {
            $specifiedOrderId = (int) $data['order_id'];
            $order = Order::find($specifiedOrderId);

            if (!$order) {
                throw ValidationException::withMessages([
                    'order_id' => ['The specified order was not found.'],
                ]);
            }

            // 1. Customer must own the order
            if ((int) $order->customer_id !== (int) $user->id) {
                throw new AuthorizationException('You are not authorized to submit a review for this order.');
            }

            // 2. Order must be delivered
            if ($order->status !== OrderStatus::DELIVERED) {
                throw ValidationException::withMessages([
                    'order_id' => ['Reviews can only be submitted for delivered orders.'],
                ]);
            }

            // 3. Product must be in this order
            $hasProduct = $order->items()->where('product_id', $productId)->exists();
            if (!$hasProduct) {
                throw ValidationException::withMessages([
                    'order_id' => ['The specified product was not purchased in this order.'],
                ]);
            }

            // 4. Duplicate prevention for this customer, order, and product combination
            $alreadyReviewedOrder = ProductReview::where('product_id', $productId)
                ->where('user_id', $user->id)
                ->where('order_id', $order->id)
                ->exists();

            if ($alreadyReviewedOrder) {
                throw ValidationException::withMessages([
                    'order_id' => ['You have already submitted a review for this product on this order.'],
                ]);
            }

            $orderId = $order->id;
            $isVerified = true;
        } else {
            // No order_id provided: check if customer has any eligible delivered order with this product
            // that has NOT yet been reviewed
            $eligibleDeliveredOrder = Order::where('customer_id', $user->id)
                ->where('status', OrderStatus::DELIVERED)
                ->whereHas('items', fn ($q) => $q->where('product_id', $productId))
                ->whereDoesntHave('reviews', fn ($q) => $q->where('product_id', $productId)->where('user_id', $user->id))
                ->latest()
                ->first();

            if ($eligibleDeliveredOrder) {
                $orderId = $eligibleDeliveredOrder->id;
                $isVerified = true;
            } else {
                // If the user already reviewed this product, prevent duplicate unverified submissions
                $alreadyReviewed = ProductReview::where('product_id', $productId)
                    ->where('user_id', $user->id)
                    ->exists();

                if ($alreadyReviewed) {
                    throw ValidationException::withMessages([
                        'review' => ['You have already submitted a review for this product.'],
                    ]);
                }

                $orderId = null;
                $isVerified = false;
            }
        }

        // Sanitize and validate image URLs if provided (max 5)
        $sanitizedImages = null;
        if (!empty($data['images']) && is_array($data['images'])) {
            $sanitizedImages = array_values(array_filter(array_slice($data['images'], 0, 5), function ($img) {
                return is_string($img) && filter_var($img, FILTER_VALIDATE_URL) && strlen($img) <= 255;
            }));
            if (empty($sanitizedImages)) {
                $sanitizedImages = null;
            }
        }

        // Untrusted input protection: customer ID, approval flag, and verified flag are strictly enforced by backend
        return DB::transaction(function () use ($productId, $user, $orderId, $rating, $title, $comment, $isVerified, $sanitizedImages) {
            return ProductReview::create([
                'product_id' => $productId,
                'user_id' => $user->id,
                'order_id' => $orderId,
                'rating' => $rating,
                'title' => $title,
                'comment' => $comment,
                'status' => ProductReview::STATUS_PENDING,
                'is_verified_purchase' => $isVerified,
                'is_approved' => false, // Requires admin moderation by default
                'images' => $sanitizedImages,
            ]);
        });
    }

    public function approveReview(ProductReview $review, ?string $adminReply = null): ProductReview
    {
        $cleanedReply = $adminReply !== null ? strip_tags(trim($adminReply)) : $review->admin_reply;

        $review->update([
            'status' => ProductReview::STATUS_APPROVED,
            'is_approved' => true,
            'admin_reply' => $cleanedReply,
        ]);

        $review->updateProductStats();

        return $review;
    }

    public function rejectReview(ProductReview $review, ?string $adminReply = null): ProductReview
    {
        $cleanedReply = $adminReply !== null ? strip_tags(trim($adminReply)) : $review->admin_reply;

        $review->update([
            'status' => ProductReview::STATUS_REJECTED,
            'is_approved' => false,
            'admin_reply' => $cleanedReply,
        ]);

        $review->updateProductStats();

        return $review;
    }

    public function hideReview(ProductReview $review): ProductReview
    {
        $review->update([
            'status' => ProductReview::STATUS_HIDDEN,
            'is_approved' => false,
        ]);

        $review->updateProductStats();

        return $review;
    }

    public function restoreReview(ProductReview $review): ProductReview
    {
        if ($review->trashed()) {
            $review->restore();
        }

        // If it was hidden, restore it to approved; if rejected, restore to pending
        $targetStatus = ($review->status === ProductReview::STATUS_HIDDEN)
            ? ProductReview::STATUS_APPROVED
            : ProductReview::STATUS_PENDING;

        $review->update([
            'status' => $targetStatus,
            'is_approved' => ($targetStatus === ProductReview::STATUS_APPROVED),
        ]);

        $review->updateProductStats();

        return $review;
    }

    public function deleteReview(ProductReview $review, bool $force = false): bool
    {
        $deleted = $force ? $review->forceDelete() : $review->delete();
        $review->updateProductStats();

        return (bool) $deleted;
    }

    public function moderateReview(ProductReview $review, bool|string $action, ?string $adminReply = null): ProductReview
    {
        if (is_bool($action)) {
            return $action ? $this->approveReview($review, $adminReply) : $this->rejectReview($review, $adminReply);
        }

        return match (strtolower($action)) {
            'approve', 'approved' => $this->approveReview($review, $adminReply),
            'reject', 'rejected' => $this->rejectReview($review, $adminReply),
            'hide', 'hidden' => $this->hideReview($review),
            'restore' => $this->restoreReview($review),
            default => $this->rejectReview($review, $adminReply),
        };
    }
}
