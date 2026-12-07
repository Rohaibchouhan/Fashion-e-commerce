<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Http\Controllers\Admin\CouponController;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\CartService;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\Request;
use Mockery;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;

class CouponProductCategoryRestrictionsTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    private function makeCartWithItems(array $items): Cart
    {
        $cart = Mockery::mock(Cart::class)->makePartial();
        $cart->id = 1;
        $cart->user_id = 10;
        $cart->subtotal = collect($items)->sum(function ($item) {
            $price = $item->variant ? (float) $item->variant->price : (float) $item->product->effective_price;
            return $price * $item->quantity;
        });
        $cart->setRelation('items', new Collection($items));
        $cart->shouldReceive('load')->with(['items.product', 'items.variant'])->andReturnSelf();
        $cart->shouldReceive('fresh')->with(['items.product.images', 'items.variant'])->andReturnSelf();

        return $cart;
    }

    private function makeCartItem(int $productId, int $categoryId, float $price, int $qty = 1, ?int $variantId = null): CartItem
    {
        $product = new Product(['price' => $price, 'category_id' => $categoryId]);
        $product->id = $productId;

        $item = new CartItem(['product_id' => $productId, 'variant_id' => $variantId, 'quantity' => $qty]);
        $item->setRelation('product', $product);
        if ($variantId !== null) {
            $variant = new ProductVariant(['price' => $price]);
            $variant->id = $variantId;
            $item->setRelation('variant', $variant);
        } else {
            $item->setRelation('variant', null);
        }

        return $item;
    }

    public function test_empty_cart_rejects_coupon(): void
    {
        $coupon = new Coupon(['code' => 'ALL10', 'type' => 'percentage', 'value' => 10, 'is_active' => true]);
        $coupon->setRelation('products', new Collection());
        $coupon->setRelation('categories', new Collection());

        $cart = $this->makeCartWithItems([]);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage("Cannot apply coupon 'ALL10' to an empty cart.");

        (new CartService())->applyValidatedCoupon($cart, $coupon);
    }

    public function test_product_restriction_rejects_ineligible_cart_and_allows_variant_of_eligible_product(): void
    {
        $eligibleProd = new Product();
        $eligibleProd->id = 50;

        $coupon = new Coupon(['code' => 'SHIRT20', 'type' => 'percentage', 'value' => 20, 'is_active' => true]);
        $coupon->setRelation('products', new Collection([$eligibleProd]));
        $coupon->setRelation('categories', new Collection());

        // Cart with only product #99 -> rejected
        $ineligibleCart = $this->makeCartWithItems([$this->makeCartItem(99, 1, 80.00)]);
        try {
            (new CartService())->applyValidatedCoupon($ineligibleCart, $coupon);
            $this->fail('Expected Exception for ineligible cart.');
        } catch (Exception $e) {
            $this->assertStringContainsString('not applicable to any items', $e->getMessage());
        }

        // Cart with variant of product #50 -> accepted
        $variantCart = $this->makeCartWithItems([$this->makeCartItem(50, 1, 80.00, 1, 501)]);
        $variantCart->discount_amount = 16.00;
        $variantCart->shouldReceive('save')->once()->andReturn(true);
        $variantCart->shouldReceive('recalculateTotals')->once()->andReturnNull();

        $res = (new CartService())->applyValidatedCoupon($variantCart, $coupon);
        $this->assertTrue($res['success']);
        $this->assertSame(16.00, $res['discount_amount']);
    }

    public function test_mixed_cart_checks_min_spend_against_eligible_items_only(): void
    {
        $cat = new Category();
        $cat->id = 7;

        $coupon = new Coupon([
            'code' => 'DENIM15',
            'type' => 'percentage',
            'value' => 15,
            'min_spend' => 100,
            'is_active' => true,
        ]);
        $coupon->setRelation('products', new Collection());
        $coupon->setRelation('categories', new Collection([$cat]));

        // Total cart = $150 ($60 eligible category 7 + $90 ineligible category 2)
        // Eligible subtotal ($60) < min_spend ($100) -> must reject!
        $mixedCart = $this->makeCartWithItems([
            $this->makeCartItem(10, 7, 60.00, 1),
            $this->makeCartItem(11, 2, 90.00, 1),
        ]);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('requires a minimum spend of $100.00 on eligible items');

        (new CartService())->applyValidatedCoupon($mixedCart, $coupon);
    }

    public function test_coupon_controller_update_syncs_product_and_category_restrictions(): void
    {
        $productsRel = Mockery::mock(BelongsToMany::class);
        $productsRel->shouldReceive('sync')->with([5, 8])->once()->andReturn([]);

        $categoriesRel = Mockery::mock(BelongsToMany::class);
        $categoriesRel->shouldReceive('sync')->with([2])->once()->andReturn([]);

        $coupon = Mockery::mock(Coupon::class)->makePartial();
        $coupon->id = 4;
        $coupon->code = 'MIXED10';
        $coupon->used_count = 3;
        $coupon->shouldReceive('update')->once()->andReturn(true);
        $coupon->shouldReceive('products')->once()->andReturn($productsRel);
        $coupon->shouldReceive('categories')->once()->andReturn($categoriesRel);

        $controller = new class extends CouponController {
            protected function validateCoupon(Request $request, ?Coupon $coupon = null): array
            {
                return [
                    'code' => 'MIXED10',
                    'description' => 'Mixed restriction',
                    'type' => 'percentage',
                    'value' => 10,
                    'usage_limit_per_customer' => 1,
                    'product_ids' => $request->input('product_ids', []),
                    'category_ids' => $request->input('category_ids', []),
                ];
            }
        };

        $request = Request::create('/admin/coupons/4', 'PUT', [
            'product_ids' => [5, 8],
            'category_ids' => [2],
            'is_active' => '1',
        ]);

        $response = $controller->update($request, $coupon);
        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(3, $coupon->used_count);
    }
}
