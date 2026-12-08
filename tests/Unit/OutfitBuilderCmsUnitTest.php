<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Http\Controllers\Admin\CmsController as AdminCmsController;
use App\Http\Controllers\Api\V1\Content\CmsController as ApiCmsController;
use App\Models\Category;
use App\Models\HomepageSection;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;

class OutfitBuilderCmsUnitTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    #[RunInSeparateProcess]
    public function test_admin_rejects_malformed_empty_duplicate_and_missing_product_ids(): void
    {
        $productAlias = Mockery::mock('alias:' . Product::class);
        $query = Mockery::mock();
        $query->shouldReceive('pluck')->with('id')->once()->andReturn(collect([10]));
        $productAlias->shouldReceive('whereIn')->with('id', [10, 999])->once()->andReturn($query);

        $controller = new AdminCmsController();

        // 1. Missing product_ids key
        try {
            $controller->validateOutfitBuilderContent(['foo' => 'bar'], true);
            $this->fail('Expected ValidationException for missing product_ids.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('content_json', $e->errors());
        }

        // 2. Empty product_ids
        try {
            $controller->validateOutfitBuilderContent(['product_ids' => []], true);
            $this->fail('Expected ValidationException for empty product_ids.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('content_json', $e->errors());
        }

        // 3. Non-integer / invalid ID
        try {
            $controller->validateOutfitBuilderContent(['product_ids' => ['abc', -1]], true);
            $this->fail('Expected ValidationException for non-integer product_ids.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('content_json', $e->errors());
        }

        // 4. Duplicate IDs
        try {
            $controller->validateOutfitBuilderContent(['product_ids' => [10, 10]], true);
            $this->fail('Expected ValidationException for duplicate product_ids.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('content_json', $e->errors());
        }

        // 5. Missing or soft-deleted product ID (999 not returned by Product::whereIn)
        try {
            $controller->validateOutfitBuilderContent(['product_ids' => [10, 999]], true);
            $this->fail('Expected ValidationException for non-existent/deleted product_ids.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('999', $e->errors()['content_json'][0]);
        }
    }

    #[RunInSeparateProcess]
    public function test_admin_accepts_valid_unique_existing_product_ids(): void
    {
        $productAlias = Mockery::mock('alias:' . Product::class);
        $query = Mockery::mock();
        $query->shouldReceive('pluck')->with('id')->once()->andReturn(collect([12, 5]));
        $productAlias->shouldReceive('whereIn')->with('id', [12, 5])->once()->andReturn($query);

        $controller = new AdminCmsController();
        $validated = $controller->validateOutfitBuilderContent(['product_ids' => ['12', 5]], true);

        $this->assertSame([12, 5], $validated['product_ids']);
    }

    #[RunInSeparateProcess]
    public function test_inactive_or_empty_outfit_section_returns_no_purchasable_products(): void
    {
        $controller = new ApiCmsController();

        $inactiveSection = new HomepageSection([
            'section_key' => 'outfit_builder',
            'title' => 'Build Your Outfit',
            'is_active' => false,
            'content' => ['product_ids' => [1, 2]],
        ]);
        $this->assertSame([], $controller->resolveOutfitBuilderProducts($inactiveSection));

        $emptySection = new HomepageSection([
            'section_key' => 'outfit_builder',
            'title' => 'Build Your Outfit',
            'is_active' => true,
            'content' => ['product_ids' => []],
        ]);
        $this->assertSame([], $controller->resolveOutfitBuilderProducts($emptySection));
    }

    #[RunInSeparateProcess]
    public function test_resolve_outfit_builder_filters_variants_inventory_reservations_and_preserves_order(): void
    {
        $productAlias = Mockery::mock('alias:' . Product::class);
        $cat = new Category(['name' => 'Tops', 'slug' => 'tops']);

        // Variant helper factory using real ProductVariant instances with loaded Inventory
        $makeVariant = function (int $id, string $sku, string $color, string $size, float $price, int $stock, int $invQty, int $invReserved, bool $active = true): ProductVariant {
            $v = new ProductVariant([
                'sku' => $sku,
                'color' => $color,
                'color_hex' => '#111111',
                'size' => $size,
                'price' => $price,
                'stock' => $stock,
                'is_active' => $active,
            ]);
            $v->id = $id;
            $inv = new Inventory(['quantity' => $invQty, 'reserved_quantity' => $invReserved]);
            $v->setRelation('inventory', $inv);
            return $v;
        };

        $makeProduct = function (int $id, string $slug, string $name, float $price, array $variants) use ($productAlias, $cat): Product {
            $p = clone $productAlias;
            $p->id = $id;
            $p->slug = $slug;
            $p->sku = 'SKU-' . $id;
            $p->name = $name;
            $p->subtitle = '';
            $p->description = '';
            $p->regular_price = $price;
            $p->sale_price = null;
            $p->gender = 'men';
            $p->is_active = true;
            $p->is_sale = false;
            $p->is_new = false;
            $p->is_bestseller = false;
            $p->is_trending = false;
            $p->rating = 4.8;
            $p->review_count = 0;
            $p->details = [];
            $p->care = [];
            $p->fabric = '';
            $p->fit = '';
            $p->in_stock = true;
            $p->outfit_pairings = [];
            $p->category = $cat;
            $p->images = new EloquentCollection([new ProductImage(['url' => "https://cdn.test/{$slug}.jpg"])]);
            $p->variants = new EloquentCollection($variants);
            $p->reviews = new EloquentCollection();
            $p->shouldReceive('setRelation')->with('variants', Mockery::type(EloquentCollection::class))->andReturnUsing(function ($rel, $val) use ($p) {
                $p->variants = $val;
                return $p;
            });
            $p->shouldReceive('relationLoaded')->with('reviews')->andReturn(true);
            $p->shouldReceive('calculateReviewStats')->andReturn(['averageRating' => 4.8, 'totalCount' => 0]);
            return $p;
        };

        // Product 20: 1 purchasable variant (avail 4) + 1 fully reserved variant (stock 5, qty 5, reserved 5 -> avail 0) + 1 zero-stock variant
        $product20 = $makeProduct(20, 'overshirt-real', 'Real Overshirt', 65.00, [
            $makeVariant(201, 'OVR-M', 'Ecru', 'M', 65.00, 10, 10, 6, true),
            $makeVariant(202, 'OVR-L', 'Ecru', 'L', 65.00, 5, 5, 5, true),
            $makeVariant(203, 'OVR-XL', 'Ecru', 'XL', 65.00, 0, 0, 0, true),
        ]);

        // Product 10: 1 purchasable variant (avail 7)
        $product10 = $makeProduct(10, 'chino-real', 'Real Chino', 49.99, [
            $makeVariant(101, 'CHN-32', 'Khaki', '32', 49.99, 7, 7, 0, true),
        ]);

        // Product 30: only fully reserved / out-of-stock variants -> should be excluded completely
        $product30 = $makeProduct(30, 'reserved-tee', 'Reserved Tee', 22.00, [
            $makeVariant(301, 'TEE-S', 'White', 'S', 22.00, 3, 3, 3, true),
        ]);

        // Product 40 (inactive/deleted): omitted from query result (where('is_active', true))
        $q = Mockery::mock();
        $q->shouldReceive('whereIn')->with('id', [20, 30, 40, 10])->once()->andReturnSelf();
        $q->shouldReceive('where')->with('is_active', true)->once()->andReturnSelf();
        $q->shouldReceive('get')->once()->andReturn(new EloquentCollection([$product10, $product20, $product30]));
        $productAlias->shouldReceive('with')->once()->andReturn($q);

        $section = new HomepageSection([
            'section_key' => 'outfit_builder',
            'title' => 'Real Outfit',
            'is_active' => true,
            'content' => ['product_ids' => [20, 30, 40, 10]],
        ]);

        $controller = new ApiCmsController();
        $resolved = $controller->resolveOutfitBuilderProducts($section);

        // Order preserved: [20, 10]; 30 excluded (no purchasable variants); 40 excluded (inactive/deleted)
        $this->assertCount(2, $resolved);
        $this->assertSame('20', $resolved[0]['id']);
        $this->assertSame('10', $resolved[1]['id']);

        // Only purchasable variant (201) survives on product 20, with reservation-adjusted stock 4
        $this->assertCount(1, $resolved[0]['variants']);
        $this->assertSame('201', $resolved[0]['variants'][0]['id']);
        $this->assertSame(65.0, $resolved[0]['variants'][0]['price']);
        $this->assertSame(4, $resolved[0]['variants'][0]['stock']);

        $this->assertCount(1, $resolved[1]['variants']);
        $this->assertSame('101', $resolved[1]['variants'][0]['id']);
        $this->assertSame(49.99, $resolved[1]['variants'][0]['price']);
        $this->assertSame(7, $resolved[1]['variants'][0]['stock']);
    }
}
