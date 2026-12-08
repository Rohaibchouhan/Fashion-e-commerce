<?php

namespace Tests\Feature;

require_once __DIR__ . '/../TestCase.php';

use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingMethod;
use App\Models\ShippingZone;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CouponAndShippingFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_coupon_enforces_product_restriction_and_date_window(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $category = Category::create(['name' => 'Knitwear', 'slug' => 'knitwear', 'is_active' => true]);

        $eligibleProduct = Product::create([
            'name' => 'Cashmere Crew',
            'slug' => 'cashmere-crew',
            'sku' => 'WD-KNIT-1',
            'category_id' => $category->id,
            'regular_price' => 100.00,
            'is_active' => true,
        ]);
        $eligibleVariant = ProductVariant::create([
            'product_id' => $eligibleProduct->id,
            'sku' => 'WD-KNIT-1-M',
            'size' => 'M',
            'color_name' => 'Oat',
            'is_active' => true,
        ]);

        $coupon = Coupon::create([
            'code' => 'KNIT20',
            'type' => 'percentage',
            'value' => 20.00,
            'is_active' => true,
            'start_date' => now()->subDay(),
            'end_date' => now()->addDay(),
        ]);
        $coupon->products()->attach($eligibleProduct->id);

        $cart = Cart::create(['user_id' => $user->id]);
        CartItem::create([
            'cart_id' => $cart->id,
            'product_id' => $eligibleProduct->id,
            'variant_id' => $eligibleVariant->id,
            'quantity' => 1,
            'unit_price' => 100.00,
            'subtotal' => 100.00,
        ]);

        $cartService = app(CartService::class);
        $result = $cartService->applyCoupon($cart, 'KNIT20');

        $this->assertSame(20.0, (float) $result['discount']);
        $this->assertDatabaseHas('carts', [
            'id' => $cart->id,
            'coupon_code' => 'KNIT20',
            'discount_amount' => 20.00,
        ]);
    }

    public function test_shipping_zone_specificity_and_method_cost_calculation(): void
    {
        $zone = ShippingZone::create([
            'name' => 'California Priority',
            'countries' => ['US'],
            'states' => ['CA'],
            'is_active' => true,
        ]);

        $method = ShippingMethod::create([
            'zone_id' => $zone->id,
            'code' => 'ca_express',
            'name' => 'California Express',
            'cost' => 18.00,
            'min_order_free' => 150.00,
            'estimated_days_min' => 1,
            'estimated_days_max' => 2,
            'is_active' => true,
        ]);

        $this->assertTrue($zone->matchesAddress('US', 'CA'));
        $this->assertFalse($zone->matchesAddress('US', 'NY'));
        $this->assertSame(18.0, $method->calculateCost(100.00));
        $this->assertSame(0.0, $method->calculateCost(150.00));
    }

    public function test_valid_shipping_address_quote_and_checkout_use_authoritative_zone_shipping(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $category = Category::create(['name' => 'Tops', 'slug' => 'tops', 'is_active' => true]);
        $product = Product::create([
            'name' => 'Cotton Tee',
            'slug' => 'cotton-tee',
            'sku' => 'WD-TEE-1',
            'category_id' => $category->id,
            'regular_price' => 30.00,
            'is_active' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'WD-TEE-1-M',
            'size' => 'M',
            'color_name' => 'White',
            'price' => 30.00,
            'stock' => 20,
            'is_active' => true,
        ]);
        Inventory::create(['variant_id' => $variant->id, 'quantity' => 20, 'reserved_quantity' => 0]);

        $usZone = ShippingZone::create(['name' => 'US Wide', 'countries' => ['US'], 'states' => [], 'is_active' => true]);
        $caZone = ShippingZone::create(['name' => 'California', 'countries' => ['US'], 'states' => ['CA'], 'is_active' => true]);

        ShippingMethod::create([
            'zone_id' => $usZone->id,
            'code' => 'us_std',
            'name' => 'US Standard',
            'cost' => 10.00,
            'min_order_free' => 50.00,
            'estimated_days_min' => 3,
            'estimated_days_max' => 5,
            'is_active' => true,
        ]);
        ShippingMethod::create([
            'zone_id' => $caZone->id,
            'code' => 'ca_express',
            'name' => 'CA Express',
            'cost' => 12.00,
            'min_order_free' => 50.00,
            'estimated_days_min' => 1,
            'estimated_days_max' => 2,
            'is_active' => true,
        ]);
        ShippingMethod::create([
            'zone_id' => null,
            'code' => 'global_flat',
            'name' => 'Global Flat',
            'cost' => 25.00,
            'min_order_free' => null,
            'estimated_days_min' => 5,
            'estimated_days_max' => 10,
            'is_active' => true,
        ]);

        $savedAddress = Address::create([
            'user_id' => $user->id,
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'street' => '100 Market St',
            'city' => 'San Francisco',
            'state' => 'CA',
            'zip_code' => '94105',
            'country' => 'US',
            'phone' => '4155550100',
        ]);

        // Quote uses highest-specificity CA zone and ignores tampered client shipping
        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/checkout/preview', [
                'items' => [['productId' => $product->id, 'variantId' => $variant->id, 'quantity' => 1]],
                'shippingMethodId' => 'ca_express',
                'shipping' => 0.00,
                'shippingAddress' => ['country' => 'US', 'state' => 'CA'],
            ])
            ->assertOk()
            ->assertJsonPath('data.shipping', 12);

        // Final checkout with saved address uses server-calculated $12.00 shipping
        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/checkout/process', [
                'items' => [['productId' => $product->id, 'variantId' => $variant->id, 'quantity' => 1]],
                'shipping_address_id' => $savedAddress->id,
                'shippingMethodId' => 'ca_express',
                'shipping' => 0.00,
                'paymentMethod' => ['type' => 'cod'],
            ])
            ->assertCreated()
            ->assertJsonPath('data.order.shipping', 12);

        // Guest checkout with global method (zone_id = null) succeeds
        $this->postJson('/api/v1/checkout/process', [
            'items' => [['productId' => $product->id, 'variantId' => $variant->id, 'quantity' => 1]],
            'shippingMethodId' => 'global_flat',
            'paymentMethod' => ['type' => 'cod'],
            'customer' => ['name' => 'Guest Buyer', 'email' => 'guest-ship@example.com'],
            'shippingAddress' => [
                'firstName' => 'Guest',
                'lastName' => 'Buyer',
                'street' => '10 Downing St',
                'city' => 'London',
                'state' => 'LDN',
                'zipCode' => 'SW1A 2AA',
                'country' => 'GB',
            ],
        ])
            ->assertCreated()
            ->assertJsonPath('data.order.shipping', 25);
    }

    public function test_checkout_rejects_unsupported_shipping_addresses_without_side_effects(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $category = Category::create(['name' => 'Bottoms', 'slug' => 'bottoms', 'is_active' => true]);
        $product = Product::create([
            'name' => 'Chino Pant',
            'slug' => 'chino-pant',
            'sku' => 'WD-CHINO-1',
            'category_id' => $category->id,
            'regular_price' => 60.00,
            'is_active' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'WD-CHINO-1-32',
            'size' => '32',
            'color_name' => 'Khaki',
            'price' => 60.00,
            'stock' => 20,
            'is_active' => true,
        ]);
        Inventory::create(['variant_id' => $variant->id, 'quantity' => 20, 'reserved_quantity' => 0]);

        $coupon = Coupon::create([
            'code' => 'SAVE10',
            'type' => 'fixed',
            'value' => 10.00,
            'is_active' => true,
            'start_date' => now()->subDay(),
            'end_date' => now()->addDay(),
        ]);

        $cart = Cart::create(['user_id' => $user->id, 'coupon_code' => 'SAVE10']);
        CartItem::create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 1,
            'unit_price' => 60.00,
            'subtotal' => 60.00,
        ]);

        $usZone = ShippingZone::create(['name' => 'US Wide', 'countries' => ['US'], 'states' => [], 'is_active' => true]);
        $caZone = ShippingZone::create(['name' => 'California', 'countries' => ['US'], 'states' => ['CA'], 'is_active' => true]);
        $inactiveZone = ShippingZone::create(['name' => 'UK Inactive', 'countries' => ['GB'], 'states' => [], 'is_active' => false]);

        ShippingMethod::create([
            'zone_id' => $usZone->id,
            'code' => 'us_std',
            'name' => 'US Standard',
            'cost' => 10.00,
            'estimated_days_min' => 3,
            'estimated_days_max' => 5,
            'is_active' => true,
        ]);
        ShippingMethod::create([
            'zone_id' => $caZone->id,
            'code' => 'ca_express',
            'name' => 'CA Express',
            'cost' => 15.00,
            'estimated_days_min' => 1,
            'estimated_days_max' => 2,
            'is_active' => true,
        ]);
        ShippingMethod::create([
            'zone_id' => $inactiveZone->id,
            'code' => 'uk_inactive_zone',
            'name' => 'UK Inactive Zone Method',
            'cost' => 20.00,
            'estimated_days_min' => 3,
            'estimated_days_max' => 6,
            'is_active' => true,
        ]);
        ShippingMethod::create([
            'zone_id' => null,
            'code' => 'inactive_method',
            'name' => 'Inactive Method',
            'cost' => 5.00,
            'estimated_days_min' => 3,
            'estimated_days_max' => 5,
            'is_active' => false,
        ]);
        ShippingMethod::create([
            'zone_id' => null,
            'code' => 'global_flat',
            'name' => 'Global Flat',
            'cost' => 25.00,
            'estimated_days_min' => 5,
            'estimated_days_max' => 10,
            'is_active' => true,
        ]);

        $baseItems = [['productId' => $product->id, 'variantId' => $variant->id, 'quantity' => 1]];

        // Preview rejections
        $invalidPreviews = [
            ['shippingMethodId' => 'ca_express', 'shippingAddress' => ['country' => 'GB', 'state' => 'CA']], // wrong country
            ['shippingMethodId' => 'ca_express', 'shippingAddress' => ['country' => 'US', 'state' => 'NY']], // wrong state
            ['shippingMethodId' => 'us_std', 'shippingAddress' => ['country' => '', 'state' => 'TX']], // missing country
            ['shippingMethodId' => 'uk_inactive_zone', 'shippingAddress' => ['country' => 'GB', 'state' => 'LDN']], // inactive zone
            ['shippingMethodId' => 'us_std', 'shippingAddress' => ['country' => 'US', 'state' => 'CA']], // lower-specificity zone
            ['shippingMethodId' => 'does_not_exist', 'shippingAddress' => ['country' => 'US', 'state' => 'CA']], // nonexistent method
            ['shippingMethodId' => 'inactive_method', 'shippingAddress' => ['country' => 'US', 'state' => 'CA']], // inactive method
        ];

        foreach ($invalidPreviews as $case) {
            $this->actingAs($user, 'sanctum')
                ->postJson('/api/v1/checkout/preview', array_merge(['items' => $baseItems], $case))
                ->assertStatus(422)
                ->assertJsonPath('success', false);
        }

        // Process checkout rejections must create zero side effects
        $invalidCheckouts = [
            ['shippingMethodId' => 'ca_express', 'shippingAddress' => ['firstName' => 'Jane', 'lastName' => 'Doe', 'street' => '1 Main', 'city' => 'London', 'state' => 'CA', 'zipCode' => 'SW1A', 'country' => 'GB']],
            ['shippingMethodId' => 'ca_express', 'shippingAddress' => ['firstName' => 'Jane', 'lastName' => 'Doe', 'street' => '1 Main', 'city' => 'NYC', 'state' => 'NY', 'zipCode' => '10001', 'country' => 'US']],
            ['shippingMethodId' => 'uk_inactive_zone', 'shippingAddress' => ['firstName' => 'Jane', 'lastName' => 'Doe', 'street' => '1 Main', 'city' => 'London', 'state' => 'LDN', 'zipCode' => 'SW1A', 'country' => 'GB']],
            ['shippingMethodId' => 'us_std', 'shippingAddress' => ['firstName' => 'Jane', 'lastName' => 'Doe', 'street' => '1 Main', 'city' => 'LA', 'state' => 'CA', 'zipCode' => '90001', 'country' => 'US']],
        ];

        foreach ($invalidCheckouts as $case) {
            $this->actingAs($user, 'sanctum')
                ->postJson('/api/v1/checkout/process', array_merge([
                    'items' => $baseItems,
                    'couponCode' => 'SAVE10',
                    'paymentMethod' => ['type' => 'cod'],
                ], $case))
                ->assertStatus(422)
                ->assertJsonPath('success', false);
        }

        $this->assertSame(0, Order::count());
        $this->assertSame(0, OrderItem::count());
        $this->assertSame(0, Payment::count());
        $this->assertSame(0, CouponUsage::count());
        $this->assertSame(0, (int) Inventory::first()->reserved_quantity);
        $this->assertSame(20, (int) Inventory::first()->quantity);
        $this->assertSame(1, CartItem::where('cart_id', $cart->id)->count());

        // Legitimate global method remains valid for address outside restricted zones
        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/checkout/process', [
                'items' => $baseItems,
                'shippingMethodId' => 'global_flat',
                'paymentMethod' => ['type' => 'cod'],
                'shippingAddress' => [
                    'firstName' => 'Jane',
                    'lastName' => 'Doe',
                    'street' => '1 George St',
                    'city' => 'Sydney',
                    'state' => 'NSW',
                    'zipCode' => '2000',
                    'country' => 'AU',
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('data.order.shipping', 25);
    }

    public function test_wearday15_min_spend_restrictions_normalization_and_usage_limits_end_to_end(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $category = Category::create(['name' => 'Knitwear', 'slug' => 'knitwear-wd', 'is_active' => true]);
        $product = Product::create([
            'name' => 'Merino Sweater',
            'slug' => 'merino-sweater',
            'sku' => 'WD-MER-1',
            'category_id' => $category->id,
            'regular_price' => 20.00,
            'is_active' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'WD-MER-1-M',
            'size' => 'M',
            'color_name' => 'Navy',
            'price' => 20.00,
            'stock' => 20,
            'is_active' => true,
        ]);
        Inventory::create(['variant_id' => $variant->id, 'quantity' => 20, 'reserved_quantity' => 0]);

        ShippingMethod::create([
            'zone_id' => null,
            'code' => 'standard',
            'name' => 'Standard',
            'cost' => 10.00,
            'min_order_free' => 50.00,
            'estimated_days_min' => 3,
            'estimated_days_max' => 5,
            'is_active' => true,
        ]);

        $wearday15 = Coupon::create([
            'code' => 'WEARDAY15',
            'description' => '15% off orders over $40',
            'type' => 'percentage',
            'value' => 15.00,
            'min_spend' => 40.00,
            'max_discount' => 50.00,
            'usage_limit_total' => 10,
            'usage_limit_per_customer' => 1,
            'is_active' => true,
        ]);

        // 1. Below $40 ($20 item) -> rejected on cart & checkout preview even with tampered client subtotal/discount
        $cart = Cart::create(['user_id' => $user->id]);
        CartItem::create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 1,
            'unit_price' => 20.00,
            'subtotal' => 20.00,
        ]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/cart/coupon', ['code' => '  wearday15  '])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/checkout/preview', [
                'items' => [['productId' => $product->id, 'variantId' => $variant->id, 'quantity' => 1]],
                'couponCode' => '  wearday15 ',
                'subtotal' => 500.00,
                'discount' => 75.00,
                'shippingMethodId' => 'standard',
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        // 2. Exactly $40 (2x $20) -> accepted with $6.00 discount (15%)
        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/checkout/preview', [
                'items' => [['productId' => $product->id, 'variantId' => $variant->id, 'quantity' => 2]],
                'couponCode' => ' wearday15 ',
                'shippingMethodId' => 'standard',
            ])
            ->assertOk()
            ->assertJsonPath('data.couponCode', 'WEARDAY15')
            ->assertJsonPath('data.discount', 6);

        // 3. Final checkout records usage and enforces per-customer limit (1) on repeat order
        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/checkout/process', [
                'items' => [['productId' => $product->id, 'variantId' => $variant->id, 'quantity' => 2]],
                'couponCode' => 'WEARDAY15',
                'shippingMethodId' => 'standard',
                'paymentMethod' => ['type' => 'cod'],
                'shippingAddress' => [
                    'firstName' => 'Jane',
                    'lastName' => 'Doe',
                    'street' => '1 Main St',
                    'city' => 'Austin',
                    'state' => 'TX',
                    'zipCode' => '78701',
                    'country' => 'US',
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('data.order.discount', 6);

        $this->assertSame(1, (int) $wearday15->fresh()->used_count);

        // Second checkout by same customer with usage_limit_per_customer=1 is rejected
        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/checkout/process', [
                'items' => [['productId' => $product->id, 'variantId' => $variant->id, 'quantity' => 2]],
                'couponCode' => 'WEARDAY15',
                'shippingMethodId' => 'standard',
                'paymentMethod' => ['type' => 'cod'],
                'shippingAddress' => [
                    'firstName' => 'Jane',
                    'lastName' => 'Doe',
                    'street' => '1 Main St',
                    'city' => 'Austin',
                    'state' => 'TX',
                    'zipCode' => '78701',
                    'country' => 'US',
                ],
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    }
}
