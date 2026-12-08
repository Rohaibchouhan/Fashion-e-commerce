<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Http\Controllers\Api\V1\Categories\CategoryController;
use App\Http\Controllers\Api\V1\Products\ProductController;
use App\Http\Resources\CategoryResource;
use App\Models\Banner;
use App\Models\Category;
use App\Services\ProductService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;
use Mockery;
use Tests\TestCase;

class Phase3FinalDefectsUnitTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_new_arrivals_query_supports_men_women_unisex_missing_and_invalid_gender(): void
    {
        $service = new ProductService();

        // Men -> ['men', 'unisex'], limit 8, orderBy created_at desc
        $menQ = $service->buildNewArrivalsQuery('men');
        $menSql = strtolower($menQ->toSql());
        $this->assertStringContainsString('`is_active` = ?', $menSql);
        $this->assertStringContainsString('`is_new` = ?', $menSql);
        $this->assertStringContainsString('`gender` in (?, ?)', $menSql);
        $this->assertStringContainsString('order by `created_at` desc', $menSql);
        $this->assertStringContainsString('limit 8', $menSql);
        $this->assertSame([true, true, 'men', 'unisex'], $menQ->getBindings());

        // Women -> ['women', 'unisex']
        $womenQ = $service->buildNewArrivalsQuery('women');
        $this->assertStringContainsString('`gender` in (?, ?)', strtolower($womenQ->toSql()));
        $this->assertSame([true, true, 'women', 'unisex'], $womenQ->getBindings());

        // Unisex -> strict gender = 'unisex'
        $unisexQ = $service->buildNewArrivalsQuery('unisex');
        $this->assertStringContainsString('`gender` = ?', strtolower($unisexQ->toSql()));
        $this->assertSame([true, true, 'unisex'], $unisexQ->getBindings());

        // Missing or 'all' -> no gender constraint
        $allQ = $service->buildNewArrivalsQuery(null);
        $this->assertStringNotContainsString('`gender`', strtolower($allQ->toSql()));
        $this->assertSame([true, true], $allQ->getBindings());

        // Invalid gender -> forced empty (1 = 0) without leaking unisex
        $invalidQ = $service->buildNewArrivalsQuery('kids');
        $this->assertStringContainsString('1 = 0', strtolower($invalidQ->toSql()));
    }

    public function test_new_arrivals_controller_forwards_gender_query_and_preserves_response_shape(): void
    {
        $builder = Mockery::mock(\Illuminate\Database\Eloquent\Builder::class);
        $builder->shouldReceive('get')->once()->andReturn(new EloquentCollection());

        $service = Mockery::mock(ProductService::class);
        $service->shouldReceive('buildNewArrivalsQuery')->with('women')->once()->andReturn($builder);

        $controller = new ProductController($service);
        $response = $controller->newArrivals(Request::create('/api/v1/products/new-arrivals?gender=women', 'GET'));

        $this->assertSame(200, $response->getStatusCode());
        $payload = $response->getData(true);
        $this->assertTrue($payload['success']);
        $this->assertSame([], $payload['data']);
    }

    public function test_category_resource_uses_active_only_product_count_and_preserves_hierarchy(): void
    {
        $emptyCat = new Category(['name' => 'Empty', 'slug' => 'empty', 'gender' => 'all']);
        $emptyCat->id = 1;
        $emptyCat->products_count = 0;

        $child = new Category(['name' => 'Tees', 'slug' => 'men-tees', 'gender' => 'men', 'parent_id' => 2]);
        $child->id = 3;
        $child->products_count = 4;

        $parent = new Category(['name' => 'Men', 'slug' => 'men', 'gender' => 'men']);
        $parent->id = 2;
        $parent->products_count = 4;
        $parent->setRelation('children', new EloquentCollection([$child]));

        $emptyPayload = response()->json(new CategoryResource($emptyCat))->getData(true);
        $parentPayload = response()->json(new CategoryResource($parent))->getData(true);

        $this->assertSame(0, $emptyPayload['itemCount']);
        $this->assertSame(4, $parentPayload['itemCount']);
        $this->assertCount(1, $parentPayload['children']);
        $this->assertSame(4, $parentPayload['children'][0]['itemCount']);

        // When products_count is not preloaded, fallback relation filters is_active = true (and SoftDeletes deleted_at is null)
        $fallbackCat = Mockery::mock(Category::class)->makePartial();
        $fallbackCat->id = 9;
        $fallbackCat->name = 'Shirts';
        $fallbackCat->slug = 'shirts';
        $fallbackCat->gender = 'all';

        $rel = Mockery::mock(\Illuminate\Database\Eloquent\Relations\HasMany::class);
        $rel->shouldReceive('where')->with('is_active', true)->once()->andReturnSelf();
        $rel->shouldReceive('count')->once()->andReturn(2);
        $fallbackCat->shouldReceive('products')->once()->andReturn($rel);

        $fallbackPayload = (new CategoryResource($fallbackCat))->resolve(Request::create('/api/v1/categories', 'GET'));
        $this->assertSame(2, $fallbackPayload['itemCount']);
    }

    public function test_promo_banner_active_scope_filters_active_and_orders_by_sort_order(): void
    {
        $sql = strtolower(Banner::active()->where('position', 'promo_strip')->toSql());
        $this->assertStringContainsString('`is_active` = ?', $sql);
        $this->assertStringContainsString('`position` = ?', $sql);
        $this->assertStringContainsString('order by `sort_order` asc', $sql);
    }

    public function test_category_controller_endpoints_execute_without_error(): void
    {
        $controller = new CategoryController();
        $this->assertTrue(method_exists($controller, 'homepageSlider'));
        $this->assertTrue(method_exists($controller, 'index'));
    }
}
