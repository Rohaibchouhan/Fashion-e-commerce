<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Exception;

class CartService
{
    public function getOrCreateCart(?User $user, ?string $sessionId = null): Cart
    {
        if ($user) {
            $cart = Cart::with(['items.product.images', 'items.variant'])->firstOrCreate(
                ['user_id' => $user->id]
            );

            // Merge guest cart if sessionId is supplied
            if ($sessionId) {
                $guestCart = Cart::with('items')->where('session_id', $sessionId)->whereNull('user_id')->first();
                if ($guestCart && $guestCart->id !== $cart->id) {
                    $this->mergeCarts($guestCart, $cart);
                }
            }

            $cart->recalculateTotals();
            return $cart->fresh(['items.product.images', 'items.variant']);
        }

        if (!$sessionId) {
            $sessionId = 'sess_' . bin2hex(random_bytes(16));
        }

        $cart = Cart::with(['items.product.images', 'items.variant'])->firstOrCreate(
            ['session_id' => $sessionId, 'user_id' => null]
        );

        $cart->recalculateTotals();
        return $cart->fresh(['items.product.images', 'items.variant']);
    }

    public function addItem(Cart $cart, int $productId, ?int $variantId, int $quantity = 1, ?string $size = null, ?string $color = null): CartItem
    {
        if ($quantity < 1) {
            throw new Exception("Quantity must be at least 1 unit.");
        }

        $product = Product::findOrFail($productId);

        if (!$product->is_active) {
            throw new Exception("This garment is currently inactive and cannot be added to bag.");
        }

        $variant = null;

        if ($variantId) {
            // Verify variant exists and belongs to the given product
            $variant = ProductVariant::where('product_id', $productId)->findOrFail($variantId);

            if (!$variant->is_active) {
                throw new Exception("Selected size/color option is currently unavailable.");
            }

            $size = $variant->size ?? $size;
            $color = $variant->color ?? $color;
            $unitPrice = (float) $variant->price;

            $availableStock = $variant->available_stock;
            if ($availableStock < $quantity) {
                throw new Exception("Selected size/color combination has only {$availableStock} units in stock.");
            }
        } else {
            if ($product->variants()->where('is_active', true)->exists()) {
                throw new Exception("Please select an available size and color option for '{$product->name}'.");
            }

            if ($product->variants()->exists()) {
                throw new Exception("No active options are currently available for '{$product->name}'.");
            }

            $unitPrice = (float) $product->effective_price;
        }

        $existingItem = $cart->items()
            ->where('product_id', $productId)
            ->where('variant_id', $variantId)
            ->first();

        if ($existingItem) {
            $newQuantity = $existingItem->quantity + $quantity;
            if ($variant) {
                $availableStock = $variant->available_stock;
                if ($availableStock < $newQuantity) {
                    throw new Exception("Cannot add more units. Only {$availableStock} in stock.");
                }
            }
            $existingItem->update([
                'quantity' => $newQuantity,
                'unit_price' => $unitPrice,
            ]);
            $item = $existingItem;
        } else {
            $item = $cart->items()->create([
                'product_id' => $productId,
                'variant_id' => $variantId,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'selected_size' => $size,
                'selected_color' => $color,
            ]);
        }

        $cart->recalculateTotals();
        return $item;
    }

    public function updateItemQuantity(Cart $cart, int $itemId, int $quantity): Cart
    {
        $item = $cart->items()->findOrFail($itemId);

        if ($quantity <= 0) {
            $item->delete();
        } else {
            if ($item->variant) {
                $available = $item->variant->available_stock;
                if ($available < $quantity) {
                    throw new Exception("Only {$available} units are currently available in stock.");
                }
            }
            $item->update(['quantity' => $quantity]);
        }

        $cart->recalculateTotals();
        return $cart->fresh(['items.product.images', 'items.variant']);
    }

    public function removeItem(Cart $cart, int $itemId): Cart
    {
        $cart->items()->where('id', $itemId)->delete();
        $cart->recalculateTotals();
        return $cart->fresh(['items.product.images', 'items.variant']);
    }

    public function clearCart(Cart $cart): void
    {
        $cart->items()->delete();
        $cart->update([
            'coupon_code' => null,
            'subtotal' => 0.00,
            'discount_amount' => 0.00,
            'shipping_amount' => 0.00,
            'tax_amount' => 0.00,
            'total' => 0.00,
        ]);
    }

    public function applyCoupon(Cart $cart, string $code): array
    {
        $code = strtoupper(trim($code));
        $coupon = Coupon::with(['products', 'categories'])->where('code', $code)->first();

        if (!$coupon) {
            throw new Exception("Coupon code '{$code}' is invalid.");
        }

        return $this->applyValidatedCoupon($cart, $coupon);
    }

    public function applyValidatedCoupon(Cart $cart, Coupon $coupon): array
    {
        $code = $coupon->code;
        $cart->load(['items.product', 'items.variant']);
        if ($cart->items->isEmpty()) {
            throw new Exception("Cannot apply coupon '{$code}' to an empty cart.");
        }

        $hasProducts = $coupon->products->isNotEmpty();
        $hasCategories = $coupon->categories->isNotEmpty();
        $restrictedProductIds = $coupon->products->pluck('id')->map(fn ($id) => (int) $id)->all();
        $restrictedCategoryIds = $coupon->categories->pluck('id')->map(fn ($id) => (int) $id)->all();

        $eligibleSubtotal = 0.0;
        $eligibleCount = 0;

        foreach ($cart->items as $item) {
            if (!$item->product) {
                continue;
            }
            $isEligible = true;
            if ($hasProducts || $hasCategories) {
                $pMatch = $hasProducts && in_array((int) $item->product_id, $restrictedProductIds, true);
                $cMatch = $hasCategories && in_array((int) $item->product->category_id, $restrictedCategoryIds, true);
                $isEligible = ($pMatch || $cMatch);
            }
            if ($isEligible) {
                $price = $item->variant ? (float) $item->variant->price : (float) $item->product->effective_price;
                $eligibleSubtotal += ($price * $item->quantity);
                $eligibleCount++;
            }
        }

        if (($hasProducts || $hasCategories) && $eligibleCount === 0) {
            throw new Exception("Coupon '{$code}' is not applicable to any items in your cart.");
        }

        if (!$coupon->isValidForCart($eligibleSubtotal, $cart->user_id)) {
            if (!$coupon->is_active) {
                throw new Exception("Coupon '{$code}' is currently inactive.");
            }
            if ($coupon->start_date && now()->lt($coupon->start_date)) {
                throw new Exception("Coupon '{$code}' is not active until {$coupon->start_date->toDateTimeString()} UTC.");
            }
            if ($coupon->end_date && now()->gt($coupon->end_date)) {
                throw new Exception("Coupon '{$code}' has expired.");
            }
            if ($coupon->min_spend && $eligibleSubtotal < (float) $coupon->min_spend) {
                throw new Exception("Coupon '{$code}' requires a minimum spend of \${$coupon->min_spend} on eligible items.");
            }
            throw new Exception("Coupon '{$code}' cannot be applied or has reached its usage limit.");
        }

        $cart->coupon_code = $code;
        $cart->save();
        $cart->recalculateTotals();

        return [
            'success' => true,
            'message' => "Coupon '{$code}' applied successfully!",
            'discount_amount' => (float) $cart->discount_amount,
            'cart' => $cart->fresh(['items.product.images', 'items.variant']),
        ];
    }

    public function removeCoupon(Cart $cart): Cart
    {
        $cart->coupon_code = null;
        $cart->save();
        $cart->recalculateTotals();
        return $cart->fresh(['items.product.images', 'items.variant']);
    }

    private function mergeCarts(Cart $source, Cart $target): void
    {
        \Illuminate\Support\Facades\DB::transaction(function () use ($source, $target) {
            // Lock both carts in consistent order and re-verify source still exists unmerged
            $lockedSource = Cart::with(['items.product', 'items.variant.inventory'])
                ->where('id', $source->id)
                ->whereNull('user_id')
                ->lockForUpdate()
                ->first();

            if (!$lockedSource) {
                return;
            }

            $lockedTarget = Cart::where('id', $target->id)->lockForUpdate()->first();
            if (!$lockedTarget) {
                return;
            }

            foreach ($lockedSource->items as $srcItem) {
                $product = $srcItem->product;
                $variant = $srcItem->variant;

                if (!$product || !$product->is_active) {
                    continue;
                }

                if ($variant && (!$variant->is_active || $variant->available_stock <= 0)) {
                    continue;
                }

                $destItem = $lockedTarget->items()
                    ->where('product_id', $srcItem->product_id)
                    ->where('variant_id', $srcItem->variant_id)
                    ->first();

                if ($destItem) {
                    $combinedQty = $destItem->quantity + $srcItem->quantity;
                    if ($variant) {
                        $combinedQty = min($combinedQty, $variant->available_stock);
                    }
                    $destItem->update([
                        'quantity' => max(1, $combinedQty),
                    ]);
                } else {
                    $qty = $srcItem->quantity;
                    if ($variant) {
                        $qty = min($qty, $variant->available_stock);
                    }
                    $srcItem->update([
                        'cart_id' => $lockedTarget->id,
                        'quantity' => max(1, $qty),
                    ]);
                }
            }

            if ($lockedSource->coupon_code && !$lockedTarget->coupon_code) {
                $lockedTarget->coupon_code = $lockedSource->coupon_code;
                $lockedTarget->save();
            }

            $lockedSource->delete();
        });
    }
}

