<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Http\Controllers\Admin\ShippingController;
use App\Models\Order;
use App\Models\ShippingMethod;
use Illuminate\Support\Facades\Route;
use Mockery;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;

class ShippingMethodCrudTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_shipping_admin_and_api_routes_exist_with_proper_middleware(): void
    {
        $store = Route::getRoutes()->getByName('admin.shipping.method.store');
        $update = Route::getRoutes()->getByName('admin.shipping.method.update');
        $destroy = Route::getRoutes()->getByName('admin.shipping.method.destroy');

        $this->assertNotNull($store);
        $this->assertNotNull($update);
        $this->assertNotNull($destroy);
        $this->assertContains('permission:shipping.manage', $store->gatherMiddleware());
        $this->assertContains('permission:shipping.manage', $update->gatherMiddleware());
        $this->assertContains('permission:shipping.manage', $destroy->gatherMiddleware());

        $apiMatch = collect(Route::getRoutes()->getRoutes())
            ->first(fn ($r) => $r->uri() === 'api/v1/shipping/methods');
        $this->assertNotNull($apiMatch);
    }

    public function test_shipping_method_calculate_cost_respects_free_threshold(): void
    {
        $method = new ShippingMethod([
            'cost' => 14.99,
            'min_order_free' => 100.00,
        ]);

        $this->assertSame(14.99, $method->calculateCost(99.99));
        $this->assertSame(0.00, $method->calculateCost(100.00));
    }

    public function test_estimated_days_max_must_be_gte_min(): void
    {
        $validator = validator([
            'estimated_days_min' => 5,
            'estimated_days_max' => 2,
        ], [
            'estimated_days_min' => 'required|integer|min:1',
            'estimated_days_max' => 'required|integer|min:1|gte:estimated_days_min',
        ]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('estimated_days_max', $validator->errors()->toArray());
    }

    #[RunInSeparateProcess]
    public function test_destroy_method_deactivates_when_referenced_by_orders_and_deletes_when_unused(): void
    {
        $usedQuery = Mockery::mock();
        $usedQuery->shouldReceive('orWhere')->once()->andReturnSelf();
        $usedQuery->shouldReceive('exists')->once()->andReturn(true);

        $unusedQuery = Mockery::mock();
        $unusedQuery->shouldReceive('orWhere')->once()->andReturnSelf();
        $unusedQuery->shouldReceive('exists')->once()->andReturn(false);

        $orderMock = Mockery::mock('alias:' . Order::class);
        $orderMock->shouldReceive('where')->with('shipping_method', 'express')->once()->andReturn($usedQuery);
        $orderMock->shouldReceive('where')->with('shipping_method', 'drone')->once()->andReturn($unusedQuery);

        $usedMethod = Mockery::mock(ShippingMethod::class)->makePartial();
        $usedMethod->code = 'express';
        $usedMethod->name = 'Express Air';
        $usedMethod->shouldReceive('update')->once()->with(['is_active' => false])->andReturn(true);
        $usedMethod->shouldNotReceive('delete');

        $res1 = (new ShippingController())->destroyMethod($usedMethod);
        $this->assertSame(302, $res1->getStatusCode());
        $this->assertTrue(session()->has('warning'));

        $unusedMethod = Mockery::mock(ShippingMethod::class)->makePartial();
        $unusedMethod->code = 'drone';
        $unusedMethod->name = 'Drone Courier';
        $unusedMethod->shouldReceive('delete')->once()->andReturn(true);

        $res2 = (new ShippingController())->destroyMethod($unusedMethod);
        $this->assertSame(302, $res2->getStatusCode());
        $this->assertTrue(session()->has('success'));
    }
}
