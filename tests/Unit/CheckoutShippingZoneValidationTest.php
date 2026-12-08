<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Models\Address;
use App\Models\Product;
use App\Models\Setting;
use App\Models\ShippingMethod;
use App\Models\ShippingZone;
use App\Services\AuthService;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\InventoryService;
use App\Services\PaymentService;
use Exception;
use Illuminate\Support\Collection;
use Mockery;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use ReflectionMethod;
use Tests\TestCase;

class CheckoutShippingZoneValidationTest extends TestCase
{
    protected function tearDown(): void
    {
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

    private function invokeZoneValidator(CheckoutService $service, string $code, ?string $country, ?string $state): ShippingMethod
    {
        $method = new ReflectionMethod($service, 'resolveAndValidateShippingMethod');
        $method->setAccessible(true);

        return $method->invoke($service, $code, $country, $state);
    }

    #[RunInSeparateProcess]
    public function test_global_shipping_method_with_null_zone_is_allowed_for_any_address(): void
    {
        $alias = Mockery::mock('alias:' . ShippingMethod::class);
        $alias->zone_id = null;
        $alias->code = 'global_std';
        $alias->name = 'Global Standard';
        $alias->cost = 12.00;
        $alias->is_active = true;

        $query = Mockery::mock();
        $query->shouldReceive('where')->with('code', 'global_std')->once()->andReturnSelf();
        $query->shouldReceive('first')->once()->andReturn($alias);

        $alias->shouldReceive('with')->with('zone')->once()->andReturn($query);

        $result = $this->invokeZoneValidator($this->makeCheckoutService(), 'global_std', '', '');
        $this->assertSame('global_std', $result->code);
    }

    #[RunInSeparateProcess]
    public function test_rejects_wrong_country_wrong_state_missing_country_and_inactive_zone(): void
    {
        $usZone = new ShippingZone([
            'name' => 'US California',
            'countries' => ['US'],
            'states' => ['CA'],
            'is_active' => true,
        ]);
        $usZone->id = 10;

        $inactiveZone = new ShippingZone([
            'name' => 'Inactive Zone',
            'countries' => ['US'],
            'states' => [],
            'is_active' => false,
        ]);
        $inactiveZone->id = 11;

        $alias = Mockery::mock('alias:' . ShippingMethod::class);

        $activeMethod = clone $alias;
        $activeMethod->zone_id = 10;
        $activeMethod->code = 'ca_express';
        $activeMethod->name = 'CA Express';
        $activeMethod->cost = 15.00;
        $activeMethod->is_active = true;
        $activeMethod->zone = $usZone;

        $inactiveZoneMethod = clone $alias;
        $inactiveZoneMethod->zone_id = 11;
        $inactiveZoneMethod->code = 'disabled_zone_ship';
        $inactiveZoneMethod->name = 'Disabled Zone Ship';
        $inactiveZoneMethod->cost = 10.00;
        $inactiveZoneMethod->is_active = true;
        $inactiveZoneMethod->zone = $inactiveZone;

        $q1 = Mockery::mock();
        $q1->shouldReceive('where')->with('code', 'ca_express')->times(3)->andReturnSelf();
        $q1->shouldReceive('first')->times(3)->andReturn($activeMethod);

        $q2 = Mockery::mock();
        $q2->shouldReceive('where')->with('code', 'disabled_zone_ship')->once()->andReturnSelf();
        $q2->shouldReceive('first')->once()->andReturn($inactiveZoneMethod);

        $alias->shouldReceive('with')->with('zone')->times(4)->andReturn($q1, $q1, $q1, $q2);

        $service = $this->makeCheckoutService();

        // Wrong country
        try {
            $this->invokeZoneValidator($service, 'ca_express', 'Canada', 'CA');
            $this->fail('Expected wrong country rejection.');
        } catch (Exception $e) {
            $this->assertStringContainsString('not available for the selected shipping address', $e->getMessage());
        }

        // Wrong state
        try {
            $this->invokeZoneValidator($service, 'ca_express', 'US', 'NY');
            $this->fail('Expected wrong state rejection.');
        } catch (Exception $e) {
            $this->assertStringContainsString('not available for the selected shipping address', $e->getMessage());
        }

        // Missing/empty country (must NOT silently default to US)
        try {
            $this->invokeZoneValidator($service, 'ca_express', '', 'CA');
            $this->fail('Expected empty country rejection.');
        } catch (Exception $e) {
            $this->assertStringContainsString('not available for the selected shipping address', $e->getMessage());
        }

        // Inactive zone
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('shipping zone is inactive');
        $this->invokeZoneValidator($service, 'disabled_zone_ship', 'US', 'CA');
    }

    #[RunInSeparateProcess]
    public function test_rejects_lower_specificity_zone_when_more_specific_matching_zone_takes_precedence(): void
    {
        $usWideZone = new ShippingZone([
            'name' => 'US Wide',
            'countries' => ['US'],
            'states' => [],
            'is_active' => true,
        ]);
        $usWideZone->id = 1;

        $caZone = new ShippingZone([
            'name' => 'California',
            'countries' => ['US'],
            'states' => ['CA'],
            'is_active' => true,
        ]);
        $caZone->id = 2;

        $alias = Mockery::mock('alias:' . ShippingMethod::class);

        $usWideMethod = clone $alias;
        $usWideMethod->zone_id = 1;
        $usWideMethod->code = 'us_std';
        $usWideMethod->name = 'US Standard';
        $usWideMethod->cost = 10.00;
        $usWideMethod->is_active = true;
        $usWideMethod->zone = $usWideZone;

        $caMethod = clone $alias;
        $caMethod->zone_id = 2;
        $caMethod->code = 'ca_std';
        $caMethod->name = 'CA Standard';
        $caMethod->cost = 6.00;
        $caMethod->is_active = true;
        $caMethod->zone = $caZone;

        $singleQuery = Mockery::mock();
        $singleQuery->shouldReceive('where')->with('code', 'us_std')->once()->andReturnSelf();
        $singleQuery->shouldReceive('first')->once()->andReturn($usWideMethod);

        $allActiveQuery = Mockery::mock();
        $allActiveQuery->shouldReceive('where')->with('is_active', true)->twice()->andReturnSelf();
        $allActiveQuery->shouldReceive('whereNotNull')->with('zone_id')->twice()->andReturnSelf();
        $allActiveQuery->shouldReceive('get')->twice()->andReturn(new Collection([$usWideMethod, $caMethod]));

        $caSingleQuery = Mockery::mock();
        $caSingleQuery->shouldReceive('where')->with('code', 'ca_std')->once()->andReturnSelf();
        $caSingleQuery->shouldReceive('first')->once()->andReturn($caMethod);

        $alias->shouldReceive('with')->with('zone')->times(4)->andReturn($singleQuery, $allActiveQuery, $caSingleQuery, $allActiveQuery);

        $service = $this->makeCheckoutService();

        // Submitting lower-specificity US Wide method for US/CA must be rejected
        try {
            $this->invokeZoneValidator($service, 'us_std', 'US', 'CA');
            $this->fail('Expected lower-specificity zone rejection.');
        } catch (Exception $e) {
            $this->assertStringContainsString('not available for the selected shipping address', $e->getMessage());
        }

        // Submitting higher-specificity CA method for US/CA succeeds
        $ok = $this->invokeZoneValidator($service, 'ca_std', 'US', 'CA');
        $this->assertSame('ca_std', $ok->code);
    }

    public function test_resolve_shipping_address_does_not_default_missing_country_to_united_states(): void
    {
        $service = $this->makeCheckoutService();
        $method = new ReflectionMethod($service, 'resolveShippingAddress');
        $method->setAccessible(true);

        $customer = new \App\Models\User(['name' => 'Test User', 'email' => 'test@example.com']);
        $customer->id = 1;

        $resolved = $method->invoke($service, [
            'shippingAddress' => [
                'firstName' => 'Test',
                'lastName' => 'User',
                'street' => '123 Main',
                'city' => 'Toronto',
                'state' => 'ON',
                'zipCode' => 'M5V 2T6',
                'country' => '',
            ],
        ], $customer);

        $this->assertSame('', $resolved['country']);
    }

    #[RunInSeparateProcess]
    public function test_country_specific_zone_and_saved_address_resolution_accept_valid_addresses(): void
    {
        $canadaZone = new ShippingZone([
            'name' => 'Canada Standard',
            'countries' => ['CA'],
            'states' => [],
            'is_active' => true,
        ]);
        $canadaZone->id = 20;

        $smAlias = Mockery::mock('alias:' . ShippingMethod::class);
        $caMethod = clone $smAlias;
        $caMethod->zone_id = 20;
        $caMethod->code = 'ca_standard';
        $caMethod->name = 'Canada Standard';
        $caMethod->cost = 14.00;
        $caMethod->is_active = true;
        $caMethod->zone = $canadaZone;

        $singleQ = Mockery::mock();
        $singleQ->shouldReceive('where')->with('code', 'ca_standard')->once()->andReturnSelf();
        $singleQ->shouldReceive('first')->once()->andReturn($caMethod);

        $allQ = Mockery::mock();
        $allQ->shouldReceive('where')->with('is_active', true)->once()->andReturnSelf();
        $allQ->shouldReceive('whereNotNull')->with('zone_id')->once()->andReturnSelf();
        $allQ->shouldReceive('get')->once()->andReturn(new Collection([$caMethod]));

        $smAlias->shouldReceive('with')->with('zone')->twice()->andReturn($singleQ, $allQ);

        $savedAddress = Mockery::mock('alias:' . Address::class);
        $savedAddress->id = 501;
        $savedAddress->user_id = 77;
        $savedAddress->first_name = 'Maya';
        $savedAddress->last_name = 'Lin';
        $savedAddress->street = '100 King St W';
        $savedAddress->apartment = 'Suite 5';
        $savedAddress->city = 'Toronto';
        $savedAddress->state = 'ON';
        $savedAddress->zip_code = 'M5X 1A9';
        $savedAddress->country = 'CA';
        $savedAddress->phone = '4165550101';
        $savedAddress->shouldReceive('find')->with(501)->once()->andReturn($savedAddress);

        $customer = new \App\Models\User(['name' => 'Maya Lin', 'email' => 'maya@example.com']);
        $customer->id = 77;

        $service = $this->makeCheckoutService();
        $resolveMethod = new ReflectionMethod($service, 'resolveShippingAddress');
        $resolveMethod->setAccessible(true);
        $resolved = $resolveMethod->invoke($service, ['shipping_address_id' => 501], $customer);

        $this->assertSame('CA', $resolved['country']);
        $this->assertSame('ON', $resolved['state']);

        $validated = $this->invokeZoneValidator($service, 'ca_standard', $resolved['country'], $resolved['state']);
        $this->assertSame('ca_standard', $validated->code);
    }

    #[RunInSeparateProcess]
    public function test_calculate_quote_accepts_valid_address_with_matching_zone_and_computes_authoritative_shipping(): void
    {
        $caZone = new ShippingZone([
            'name' => 'California Priority',
            'countries' => ['US'],
            'states' => ['CA'],
            'is_active' => true,
        ]);
        $caZone->id = 30;

        $smAlias = Mockery::mock('alias:' . ShippingMethod::class);
        $caMethod = clone $smAlias;
        $caMethod->zone_id = 30;
        $caMethod->code = 'ca_std';
        $caMethod->name = 'CA Standard';
        $caMethod->cost = 12.00;
        $caMethod->min_order_free = 50.00;
        $caMethod->estimated_days_max = 3;
        $caMethod->is_active = true;
        $caMethod->zone = $caZone;
        $caMethod->shouldReceive('calculateCost')->andReturnUsing(fn (float $sub) => $sub >= 50.00 ? 0.00 : 12.00);

        $singleQ = Mockery::mock();
        $singleQ->shouldReceive('where')->with('code', 'ca_std')->twice()->andReturnSelf();
        $singleQ->shouldReceive('first')->twice()->andReturn($caMethod);

        $allQ = Mockery::mock();
        $allQ->shouldReceive('where')->with('is_active', true)->twice()->andReturnSelf();
        $allQ->shouldReceive('whereNotNull')->with('zone_id')->twice()->andReturnSelf();
        $allQ->shouldReceive('get')->twice()->andReturn(new Collection([$caMethod]));

        $smAlias->shouldReceive('with')->with('zone')->times(4)->andReturn($singleQ, $allQ, $singleQ, $allQ);

        $productAlias = Mockery::mock('alias:' . Product::class);
        $product = clone $productAlias;
        $product->id = 1;
        $product->category_id = 1;
        $product->name = 'Linen Shirt';
        $product->slug = 'linen-shirt';
        $product->sku = 'WD-LIN-1';
        $product->is_active = true;
        $product->effective_price = 35.00;
        $product->variants = new Collection();
        $product->images = new Collection();

        $prodQ = Mockery::mock();
        $prodQ->shouldReceive('findOrFail')->with(1)->twice()->andReturn($product);
        $productAlias->shouldReceive('with')->with(['images', 'variants.inventory'])->twice()->andReturn($prodQ);

        $settingAlias = Mockery::mock('alias:' . Setting::class);
        $settingAlias->shouldReceive('get')->with('tax_rate_percentage', 8.00)->twice()->andReturn(8.00);

        $service = $this->makeCheckoutService();

        // Below $50 free-shipping threshold -> $12.00 shipping (even if client sends price=1 or shipping=0)
        $quotePaid = $service->calculateQuote([
            'items' => [['productId' => 1, 'quantity' => 1, 'price' => 1.00]],
            'shippingMethodId' => 'ca_std',
            'shipping' => 0.00,
            'shippingAddress' => ['country' => 'US', 'state' => 'CA'],
        ]);

        $this->assertSame(35.00, $quotePaid['subtotal']);
        $this->assertSame(12.00, $quotePaid['shipping']);
        $this->assertSame(2.80, $quotePaid['tax']);
        $this->assertSame(49.80, $quotePaid['total']);

        // At/above $50 free-shipping threshold -> $0.00 shipping
        $quoteFree = $service->calculateQuote([
            'items' => [['productId' => 1, 'quantity' => 2]],
            'shippingMethodId' => 'ca_std',
            'shippingAddress' => ['country' => 'US', 'state' => 'CA'],
        ]);

        $this->assertSame(70.00, $quoteFree['subtotal']);
        $this->assertSame(0.00, $quoteFree['shipping']);
        $this->assertSame(5.60, $quoteFree['tax']);
        $this->assertSame(75.60, $quoteFree['total']);
    }

    #[RunInSeparateProcess]
    public function test_rejects_nonexistent_and_inactive_shipping_methods(): void
    {
        $smAlias = Mockery::mock('alias:' . ShippingMethod::class);
        $inactiveMethod = clone $smAlias;
        $inactiveMethod->zone_id = null;
        $inactiveMethod->code = 'overnight_off';
        $inactiveMethod->name = 'Overnight Disabled';
        $inactiveMethod->cost = 30.00;
        $inactiveMethod->is_active = false;

        $missingQ = Mockery::mock();
        $missingQ->shouldReceive('where')->with('code', 'unknown_method')->once()->andReturnSelf();
        $missingQ->shouldReceive('first')->once()->andReturn(null);

        $inactiveQ = Mockery::mock();
        $inactiveQ->shouldReceive('where')->with('code', 'overnight_off')->once()->andReturnSelf();
        $inactiveQ->shouldReceive('first')->once()->andReturn($inactiveMethod);

        $smAlias->shouldReceive('with')->with('zone')->twice()->andReturn($missingQ, $inactiveQ);

        $service = $this->makeCheckoutService();

        try {
            $this->invokeZoneValidator($service, 'unknown_method', 'US', 'CA');
            $this->fail('Expected nonexistent shipping method rejection.');
        } catch (Exception $e) {
            $this->assertStringContainsString('invalid or does not exist', $e->getMessage());
        }

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('currently unavailable');
        $this->invokeZoneValidator($service, 'overnight_off', 'US', 'CA');
    }

    #[RunInSeparateProcess]
    public function test_calculate_quote_rejects_address_outside_shipping_zone(): void
    {
        $caZone = new ShippingZone([
            'name' => 'California Priority',
            'countries' => ['US'],
            'states' => ['CA'],
            'is_active' => true,
        ]);
        $caZone->id = 31;

        $smAlias = Mockery::mock('alias:' . ShippingMethod::class);
        $caMethod = clone $smAlias;
        $caMethod->zone_id = 31;
        $caMethod->code = 'ca_std';
        $caMethod->name = 'CA Standard';
        $caMethod->cost = 12.00;
        $caMethod->is_active = true;
        $caMethod->zone = $caZone;

        $singleQ = Mockery::mock();
        $singleQ->shouldReceive('where')->with('code', 'ca_std')->once()->andReturnSelf();
        $singleQ->shouldReceive('first')->once()->andReturn($caMethod);
        $smAlias->shouldReceive('with')->with('zone')->once()->andReturn($singleQ);

        $productAlias = Mockery::mock('alias:' . Product::class);
        $product = clone $productAlias;
        $product->id = 1;
        $product->category_id = 1;
        $product->name = 'Linen Shirt';
        $product->slug = 'linen-shirt';
        $product->sku = 'WD-LIN-1';
        $product->is_active = true;
        $product->effective_price = 35.00;
        $product->variants = new Collection();
        $product->images = new Collection();

        $prodQ = Mockery::mock();
        $prodQ->shouldReceive('findOrFail')->with(1)->once()->andReturn($product);
        $productAlias->shouldReceive('with')->with(['images', 'variants.inventory'])->once()->andReturn($prodQ);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('not available for the selected shipping address');

        $this->makeCheckoutService()->calculateQuote([
            'items' => [['productId' => 1, 'quantity' => 1]],
            'shippingMethodId' => 'ca_std',
            'shippingAddress' => ['country' => 'US', 'state' => 'NY'],
        ]);
    }
}
