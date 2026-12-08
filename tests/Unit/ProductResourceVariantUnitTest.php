<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;
use Tests\TestCase;

class ProductResourceVariantUnitTest extends TestCase
{
    public function test_product_resource_excludes_inactive_variants_and_uses_reservation_adjusted_stock(): void
    {
        $cat = new Category(['name' => 'Shirts', 'slug' => 'shirts']);

        $activeAvailable = new ProductVariant([
            'sku' => 'SHIRT-BLK-M',
            'color' => 'Black',
            'color_hex' => '#000000',
            'size' => 'M',
            'price' => 45.00,
            'stock' => 10,
            'is_active' => true,
        ]);
        $activeAvailable->id = 11;
        $activeAvailable->setRelation('inventory', new Inventory(['quantity' => 10, 'reserved_quantity' => 7]));

        $inactiveVariant = new ProductVariant([
            'sku' => 'SHIRT-RED-L',
            'color' => 'Red',
            'color_hex' => '#ff0000',
            'size' => 'L',
            'price' => 39.00,
            'stock' => 25,
            'is_active' => false,
        ]);
        $inactiveVariant->id = 12;
        $inactiveVariant->setRelation('inventory', new Inventory(['quantity' => 25, 'reserved_quantity' => 0]));

        $product = new Product([
            'slug' => 'linen-shirt',
            'sku' => 'SHIRT-1',
            'name' => 'Linen Shirt',
            'regular_price' => 45.00,
            'gender' => 'men',
            'is_active' => true,
            'rating' => 0,
            'review_count' => 0,
            'size_guide' => [
                ['size' => 'M', 'chest' => '39 in'],
            ],
        ]);
        $product->id = 5;
        $product->setRelation('category', $cat);
        $product->setRelation('images', new EloquentCollection([new ProductImage(['url' => 'https://cdn.test/shirt.jpg'])]));
        $product->setRelation('variants', new EloquentCollection([$activeAvailable, $inactiveVariant]));
        $product->setRelation('reviews', new EloquentCollection());

        $payload = (new ProductResource($product))->resolve(Request::create('/api/v1/products/linen-shirt', 'GET'));

        // Only active variant exposed
        $this->assertCount(1, $payload['variants']);
        $this->assertSame('11', $payload['variants'][0]['id']);
        $this->assertSame(3, $payload['variants'][0]['stock']);

        // Inactive color/size excluded
        $this->assertCount(1, $payload['colors']);
        $this->assertSame('Black', $payload['colors'][0]['name']);
        $this->assertCount(1, $payload['sizes']);
        $this->assertSame('M', $payload['sizes'][0]['name']);
        $this->assertTrue($payload['sizes'][0]['inStock']);
        $this->assertSame(3, $payload['sizes'][0]['stockCount']);

        // Product-level availability & sizeGuide
        $this->assertTrue($payload['inStock']);
        $this->assertSame([['size' => 'M', 'chest' => '39 in']], $payload['sizeGuide']);
    }

    public function test_product_is_out_of_stock_when_only_inactive_or_fully_reserved_variants_exist(): void
    {
        $cat = new Category(['name' => 'Tees', 'slug' => 'tees']);

        $fullyReserved = new ProductVariant([
            'sku' => 'TEE-WHT-S',
            'color' => 'White',
            'color_hex' => '#ffffff',
            'size' => 'S',
            'price' => 25.00,
            'stock' => 6,
            'is_active' => true,
        ]);
        $fullyReserved->id = 21;
        $fullyReserved->setRelation('inventory', new Inventory(['quantity' => 6, 'reserved_quantity' => 6]));

        $inactiveWithStock = new ProductVariant([
            'sku' => 'TEE-NVY-M',
            'color' => 'Navy',
            'color_hex' => '#001133',
            'size' => 'M',
            'price' => 25.00,
            'stock' => 12,
            'is_active' => false,
        ]);
        $inactiveWithStock->id = 22;
        $inactiveWithStock->setRelation('inventory', new Inventory(['quantity' => 12, 'reserved_quantity' => 0]));

        $product = new Product([
            'slug' => 'basic-tee',
            'sku' => 'TEE-1',
            'name' => 'Basic Tee',
            'regular_price' => 25.00,
            'gender' => 'unisex',
            'is_active' => true,
            'rating' => 0,
            'review_count' => 0,
        ]);
        $product->id = 6;
        $product->setRelation('category', $cat);
        $product->setRelation('images', new EloquentCollection());
        $product->setRelation('variants', new EloquentCollection([$fullyReserved, $inactiveWithStock]));
        $product->setRelation('reviews', new EloquentCollection());

        $payload = (new ProductResource($product))->resolve(Request::create('/api/v1/products/basic-tee', 'GET'));

        $this->assertFalse($payload['inStock']);
        $this->assertSame(0, $product->total_stock);
        $this->assertNull($payload['sizeGuide']);
        $this->assertCount(1, $payload['variants']);
        $this->assertSame(0, $payload['variants'][0]['stock']);
    }
}
