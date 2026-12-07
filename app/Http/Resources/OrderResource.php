<?php

namespace App\Http\Resources;

use App\Enums\OrderStatus;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'orderNumber' => $this->order_number,
            'date' => $this->created_at->toISOString(),
            'status' => $this->status->value,
            'statusLabel' => $this->status->label(),
            'canCancel' => in_array($this->status, [
                OrderStatus::PLACED,
                OrderStatus::CONFIRMED,
                OrderStatus::PROCESSING,
                OrderStatus::PACKED,
            ], true),
            'cancelledAt' => $this->cancelled_at ? $this->cancelled_at->toISOString() : null,
            'cancellationReason' => $this->cancellation_reason,
            'paymentStatus' => $this->payment_status->value,
            'fulfillmentStatus' => $this->fulfillment_status->value,
            'trackingNumber' => $this->tracking_number ?? 'Pending Allocation',
            'carrier' => $this->carrier ?? 'Standard Ground',
            'trackingUrl' => $this->tracking_url,
            'estimatedDelivery' => $this->estimated_delivery ? $this->estimated_delivery->toDateString() : null,
            'items' => $this->items->map(function ($item) {
                $review = $this->relationLoaded('reviews')
                    ? $this->reviews->firstWhere('product_id', $item->product_id)
                    : $this->reviews()->where('product_id', $item->product_id)->first();

                return [
                    'id' => (string) $item->id,
                    'productId' => (string) $item->product_id,
                    'variantId' => $item->variant_id ? (string) $item->variant_id : null,
                    'slug' => $item->product_slug,
                    'name' => $item->product_name,
                    'sku' => $item->product_sku,
                    'price' => (float) $item->unit_price,
                    'quantity' => (int) $item->quantity,
                    'color' => $item->selected_color ?? '',
                    'size' => $item->selected_size ?? '',
                    'image' => $item->image_url ?? '',
                    'subtotal' => (float) $item->subtotal,
                    'tax' => (float) $item->tax_amount,
                    'discount' => (float) $item->discount_amount,
                    'total' => (float) $item->total,
                    'review' => $review ? [
                        'id' => (string) $review->id,
                        'rating' => (int) $review->rating,
                        'title' => $review->title,
                        'comment' => $review->comment,
                        'isVerifiedPurchase' => (bool) $review->is_verified_purchase,
                        'isApproved' => (bool) $review->is_approved,
                        'status' => $review->is_approved ? 'approved' : ($review->status ?: 'pending'),
                        'createdAt' => $review->created_at->toISOString(),
                    ] : null,
                ];
            })->toArray(),
            'subtotal' => (float) $this->subtotal,
            'discount' => (float) $this->discount,
            'shipping' => (float) $this->shipping,
            'tax' => (float) $this->tax,
            'taxRate' => (float) Setting::get('tax_rate_percentage', 8.00),
            'total' => (float) $this->total,
            'couponCode' => $this->coupon_code,
            'shippingAddress' => $this->shipping_address,
            'billingAddress' => $this->billing_address,
            'paymentMethod' => $this->payment_method,
            'paymentLast4' => $this->payment_last4 ?? '8821',
            'timeline' => $this->timeline ?? [],
            'notes' => $this->notes,
        ];
    }
}
