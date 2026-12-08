<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Models\Coupon;
use App\Services\AuthService;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\InventoryService;
use App\Services\PaymentService;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Mockery;
use Tests\TestCase;

class CouponMinSpendAndRestrictionsTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Mockery::close();
        parent::tearDown();
    }

    private function makeCheckoutService(): CheckoutService
    {
        return new CheckoutService(
            Mockery::mock(AuthService::class),
            Mockery::mock(InventoryService::class),
            Mockery::mock(PaymentService::class),
            Mockery::mock(CartService::class)
        );
    }

    private function mockUnrestrictedCoupon(array $attributes): Coupon
    {
        $productsRel = Mockery::mock(BelongsToMany::class);
        $productsRel->shouldReceive('exists')->andReturn(false);

        $categoriesRel = Mockery::mock(BelongsToMany::class);
        $categoriesRel->shouldReceive('exists')->andReturn(false);

        $coupon = Mockery::mock(Coupon::class)->makePartial();
        $coupon->fill(array_merge([
            'code' => 'WEARDAY15',
            'type' => 'percentage',
            'value' => 15.00,
            'min_spend' => 40.00,
            'max_discount' => 50.00,
            'usage_limit_total' => 1000,
            'usage_limit_per_customer' => 5,
            'used_count' => 0,
            'is_active' => true,
        ], $attributes));
        $coupon->shouldReceive('products')->andReturn($productsRel);
        $coupon->shouldReceive('categories')->andReturn($categoriesRel);

        return $coupon;
    }

    public function test_wearday15_min_spend_boundary_below_at_above_and_max_discount_cap(): void
    {
        $service = $this->makeCheckoutService();
        $coupon = $this->mockUnrestrictedCoupon([]);

        // Below $40.00 -> rejected (shipping does not count toward min spend)
        try {
            $service->calculateCouponDiscount($coupon, [['productId' => 1, 'categoryId' => 1, 'subtotal' => 39.99]], null);
            $this->fail('Expected minimum spend rejection for $39.99.');
        } catch (Exception $e) {
            $this->assertStringContainsString('minimum cart subtotal of $40.00', $e->getMessage());
        }

        // Exactly $40.00 -> accepted, 15% = $6.00
        $atMin = $service->calculateCouponDiscount($coupon, [['productId' => 1, 'categoryId' => 1, 'subtotal' => 40.00]], null);
        $this->assertSame(6.00, $atMin['discount']);

        // Above $40.00 -> accepted, 15% of $100.00 = $15.00
        $aboveMin = $service->calculateCouponDiscount($coupon, [['productId' => 1, 'categoryId' => 1, 'subtotal' => 100.00]], null);
        $this->assertSame(15.00, $aboveMin['discount']);

        // Max discount cap ($50.00 cap on 15% of $500.00 = $75.00)
        $capped = $service->calculateCouponDiscount($coupon, [['productId' => 1, 'categoryId' => 1, 'subtotal' => 500.00]], null);
        $this->assertSame(50.00, $capped['discount']);
    }

    public function test_fixed_discount_caps_at_subtotal_and_respects_max_discount(): void
    {
        $fixed = new Coupon(['type' => 'fixed', 'value' => 25.00, 'max_discount' => null]);
        $this->assertSame(20.00, $fixed->calculateDiscount(20.00));

        $fixedCapped = new Coupon(['type' => 'fixed', 'value' => 25.00, 'max_discount' => 15.00]);
        $this->assertSame(15.00, $fixedCapped->calculateDiscount(100.00));
    }

    public function test_checkout_rejects_inactive_future_expired_and_globally_exhausted_coupons(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-15 12:00:00', 'UTC'));
        $service = $this->makeCheckoutService();
        $items = [['productId' => 1, 'categoryId' => 1, 'subtotal' => 100.00]];

        // Inactive
        try {
            $service->calculateCouponDiscount($this->mockUnrestrictedCoupon(['is_active' => false]), $items, null);
            $this->fail('Expected inactive rejection.');
        } catch (Exception $e) {
            $this->assertStringContainsString('no longer active', $e->getMessage());
        }

        // Before start_date
        try {
            $service->calculateCouponDiscount(
                $this->mockUnrestrictedCoupon(['start_date' => '2026-06-15 12:00:01']),
                $items,
                null
            );
            $this->fail('Expected future start_date rejection.');
        } catch (Exception $e) {
            $this->assertStringContainsString('has not started yet', $e->getMessage());
        }

        // Expired
        try {
            $service->calculateCouponDiscount(
                $this->mockUnrestrictedCoupon(['end_date' => '2026-06-15 11:59:59']),
                $items,
                null
            );
            $this->fail('Expected expired rejection.');
        } catch (Exception $e) {
            $this->assertStringContainsString('has expired', $e->getMessage());
        }

        // Global usage limit reached
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('maximum total usage limit');
        $service->calculateCouponDiscount(
            $this->mockUnrestrictedCoupon(['usage_limit_total' => 5, 'used_count' => 5]),
            $items,
            null
        );
    }

    public function test_per_customer_usage_limit_rejects_when_reached(): void
    {
        $coupon = $this->mockUnrestrictedCoupon(['usage_limit_per_customer' => 2]);

        $usageQuery = Mockery::mock();
        $usageQuery->shouldReceive('count')->once()->andReturn(2);

        $usagesRel = Mockery::mock(HasMany::class);
        $usagesRel->shouldReceive('where')->with('user_id', 42)->once()->andReturn($usageQuery);
        $coupon->shouldReceive('usages')->once()->andReturn($usagesRel);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('maximum allowed number of times');

        $this->makeCheckoutService()->calculateCouponDiscount(
            $coupon,
            [['productId' => 1, 'categoryId' => 1, 'subtotal' => 100.00]],
            42
        );
    }

    public function test_mixed_cart_applies_discount_only_to_eligible_items(): void
    {
        $productsRel = Mockery::mock(BelongsToMany::class);
        $productsRel->shouldReceive('exists')->andReturn(true);
        $productsRel->shouldReceive('pluck')->with('products.id')->once()->andReturn(collect([10]));

        $categoriesRel = Mockery::mock(BelongsToMany::class);
        $categoriesRel->shouldReceive('exists')->andReturn(false);

        $coupon = Mockery::mock(Coupon::class)->makePartial();
        $coupon->fill([
            'code' => 'WEARDAY15',
            'type' => 'percentage',
            'value' => 15.00,
            'min_spend' => 40.00,
            'is_active' => true,
        ]);
        $coupon->shouldReceive('products')->twice()->andReturn($productsRel);
        $coupon->shouldReceive('categories')->once()->andReturn($categoriesRel);

        $items = [
            ['productId' => 10, 'categoryId' => 1, 'subtotal' => 40.00], // eligible
            ['productId' => 20, 'categoryId' => 2, 'subtotal' => 60.00], // ineligible
        ];

        $result = $this->makeCheckoutService()->calculateCouponDiscount($coupon, $items, null);

        // 15% of eligible $40.00 = $6.00 (NOT 15% of $100.00 = $15.00)
        $this->assertSame(6.00, $result['discount']);
        $this->assertSame(40.00, $result['eligibleSubtotal']);
        $this->assertSame([0], $result['eligibleIndices']);
    }
}
