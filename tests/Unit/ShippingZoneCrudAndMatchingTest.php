<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Http\Controllers\Admin\ShippingController;
use App\Models\ShippingZone;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Route;
use Mockery;
use Tests\TestCase;

class ShippingZoneCrudAndMatchingTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_shipping_zone_routes_require_shipping_manage_permission(): void
    {
        $store = Route::getRoutes()->getByName('admin.shipping.zone.store');
        $update = Route::getRoutes()->getByName('admin.shipping.zone.update');
        $destroy = Route::getRoutes()->getByName('admin.shipping.zone.destroy');

        $this->assertNotNull($store);
        $this->assertNotNull($update);
        $this->assertNotNull($destroy);
        $this->assertContains('permission:shipping.manage', $store->gatherMiddleware());
        $this->assertContains('permission:shipping.manage', $update->gatherMiddleware());
        $this->assertContains('permission:shipping.manage', $destroy->gatherMiddleware());
    }

    public function test_country_wide_and_regional_zone_matching_and_missing_address_rejection(): void
    {
        $countryWide = new ShippingZone([
            'name' => 'United States',
            'countries' => ['UNITED STATES'],
            'states' => [],
            'is_active' => true,
        ]);

        $this->assertTrue($countryWide->matchesAddress('United States', 'TX'));
        $this->assertTrue($countryWide->matchesAddress('united states', ''));
        $this->assertFalse($countryWide->matchesAddress('Canada', 'ON'));
        $this->assertFalse($countryWide->matchesAddress('', 'CA'));
        $this->assertFalse($countryWide->matchesAddress(null, null));

        $regional = new ShippingZone([
            'name' => 'US West/East Express',
            'countries' => ['UNITED STATES'],
            'states' => ['CA', 'NY'],
            'is_active' => true,
        ]);

        $this->assertTrue($regional->matchesAddress('United States', 'ca'));
        $this->assertFalse($regional->matchesAddress('United States', 'TX'));
        $this->assertFalse($regional->matchesAddress('United States', ''));
    }

    public function test_inactive_zone_never_matches_and_precedence_prefers_most_specific(): void
    {
        $inactive = new ShippingZone([
            'name' => 'Disabled Zone',
            'countries' => ['UNITED STATES'],
            'states' => [],
            'is_active' => false,
        ]);
        $this->assertFalse($inactive->matchesAddress('United States', 'NY'));

        $global = new ShippingZone(['countries' => [], 'states' => [], 'is_active' => true]);
        $country = new ShippingZone(['countries' => ['UNITED STATES'], 'states' => [], 'is_active' => true]);
        $regional = new ShippingZone(['countries' => ['UNITED STATES'], 'states' => ['NY'], 'is_active' => true]);

        $this->assertSame(1, $global->specificityScore());
        $this->assertSame(2, $country->specificityScore());
        $this->assertSame(3, $regional->specificityScore());
    }

    public function test_destroy_zone_deactivates_when_methods_exist_and_deletes_when_empty(): void
    {
        $hasMethodsRel = Mockery::mock(HasMany::class);
        $hasMethodsRel->shouldReceive('exists')->once()->andReturn(true);

        $assignedZone = Mockery::mock(ShippingZone::class)->makePartial();
        $assignedZone->name = 'North America';
        $assignedZone->shouldReceive('methods')->once()->andReturn($hasMethodsRel);
        $assignedZone->shouldReceive('update')->once()->with(['is_active' => false])->andReturn(true);
        $assignedZone->shouldNotReceive('delete');

        $res1 = (new ShippingController())->destroyZone($assignedZone);
        $this->assertSame(302, $res1->getStatusCode());
        $this->assertTrue(session()->has('warning'));

        $emptyRel = Mockery::mock(HasMany::class);
        $emptyRel->shouldReceive('exists')->once()->andReturn(false);

        $emptyZone = Mockery::mock(ShippingZone::class)->makePartial();
        $emptyZone->name = 'Unused Zone';
        $emptyZone->shouldReceive('methods')->once()->andReturn($emptyRel);
        $emptyZone->shouldReceive('delete')->once()->andReturn(true);

        $res2 = (new ShippingController())->destroyZone($emptyZone);
        $this->assertSame(302, $res2->getStatusCode());
        $this->assertTrue(session()->has('success'));
    }
}
