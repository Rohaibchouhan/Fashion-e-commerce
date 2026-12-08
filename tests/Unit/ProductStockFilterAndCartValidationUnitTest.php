<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\CartService;
use App\Services\ProductService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Mockery;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;

class ProductStockFilterAndCartValidationUnitTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_in_stock_only_query_checks_active_variants_stock_and_inventory_reservations(): void
    {
        $service = new ProductService();

        $inStockSql = $service->buildFilteredProductsQuery(['inStockOnly' => 1])->toSql();
        $lowerSql = strtolower($inStockSql);

        $this->assertStringContainsString('`product_variants`', $lowerSql);
        $this->assertStringContainsString('`is_active` = ?', $lowerSql);
        $this->assertStringContainsString('`stock` > ?', $lowerSql);
        $this->assertStringContainsString('not exists', $lowerSql);
        $this->assertStringContainsString('quantity > reserved_quantity', $lowerSql);

        $defaultSql = strtolower($service->buildFilteredProductsQuery([])->toSql());
        $this->assertStringNotContainsString('quantity > reserved_quantity', $defaultSql);
        $this->assertStringNotContainsString('`product_variants`', $defaultSql);
    }

    public function test_effective_price_and_gender_filters_use_coalesce_and_unisex_semantics(): void
    {
        $service = new ProductService();

        $query = $service->buildFilteredProductsQuery([
            'minPrice' => 20,
            'maxPrice' => 80,
            'gender' => 'men',
        ]);
        $sql = strtolower($query->toSql());
        $bindings = $query->getBindings();

        $this->assertStringContainsString('coalesce(sale_price, regular_price) >= ?', $sql);
        $this->assertStringContainsString('coalesce(sale_price, regular_price) <= ?', $sql);
        $this->assertStringContainsString('`gender` in (?, ?)', $sql);
        $this->assertContains('men', $bindings);
        $this->assertContains('unisex', $bindings);
        $this->assertContains(20.0, $bindings);
        $this->assertContains(80.0, $bindings);
    }

    public function test_variant_available_stock_handles_missing_inventory_and_reservations(): void
    {
        $noInv = new ProductVariant(['stock' => 9, 'is_active' => true]);
        $this->assertSame(9, $noInv->available_stock);

        $partialReserved = new ProductVariant(['stock' => 10, 'is_active' => true]);
        $partialReserved->setRelation('inventory', new Inventory(['quantity' => 8, 'reserved_quantity' => 5]));
        $this->assertSame(3, $partialReserved->available_stock);

        $fullyReserved = new ProductVariant(['stock' => 10, 'is_active' => true]);
        $fullyReserved->setRelation('inventory', new Inventory(['quantity' => 5, 'reserved_quantity' => 5]));
        $this->assertSame(0, $fullyReserved->available_stock);

        $overReserved = new ProductVariant(['stock' => 10, 'is_active' => true]);
        $overReserved->setRelation('inventory', new Inventory(['quantity' => 3, 'reserved_quantity' => 6]));
        $this->assertSame(0, $overReserved->available_stock);
    }

    #[RunInSeparateProcess]
    public function test_cart_service_rejects_missing_variant_for_product_with_active_variants(): void
    {
        $productAlias = Mockery::mock('alias:' . Product::class);
        $product = clone $productAlias;
        $product->id = 10;
        $product->name = 'Linen Shirt';
        $product->is_active = true;

        $activeVarQuery = Mockery::mock();
        $activeVarQuery->shouldReceive('where')->with('is_active', true)->once()->andReturnSelf();
        $activeVarQuery->shouldReceive('exists')->once()->andReturn(true);
        $product->shouldReceive('variants')->once()->andReturn($activeVarQuery);
        $productAlias->shouldReceive('findOrFail')->with(10)->once()->andReturn($product);

        $cart = Mockery::mock('alias:' . Cart::class);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage("Please select an available size and color option for 'Linen Shirt'.");
        (new CartService())->addItem($cart, 10, null, 1);
    }

    #[RunInSeparateProcess]
    public function test_cart_service_rejects_inactive_foreign_and_over_stock_variants(): void
    {
        $productAlias = Mockery::mock('alias:' . Product::class);
        $product = clone $productAlias;
        $product->id = 11;
        $product->name = 'Overshirt';
        $product->is_active = true;
        $productAlias->shouldReceive('findOrFail')->with(11)->times(3)->andReturn($product);

        $variantAlias = Mockery::mock('alias:' . ProductVariant::class);

        // 1. Inactive variant
        $inactiveVar = clone $variantAlias;
        $inactiveVar->is_active = false;
        $q1 = Mockery::mock();
        $q1->shouldReceive('findOrFail')->with(201)->once()->andReturn($inactiveVar);

        // 2. Foreign variant (belongs to another product -> ModelNotFoundException)
        $q2 = Mockery::mock();
        $q2->shouldReceive('findOrFail')->with(999)->once()->andThrow(new ModelNotFoundException());

        // 3. Over-stock variant (available_stock = 2, requested = 4)
        $lowStockVar = clone $variantAlias;
        $lowStockVar->is_active = true;
        $lowStockVar->size = 'M';
        $lowStockVar->color = 'Ecru';
        $lowStockVar->price = 65.00;
        $lowStockVar->available_stock = 2;
        $q3 = Mockery::mock();
        $q3->shouldReceive('findOrFail')->with(202)->once()->andReturn($lowStockVar);

        $variantAlias->shouldReceive('where')->with('product_id', 11)->times(3)->andReturn($q1, $q2, $q3);

        $cart = Mockery::mock('alias:' . Cart::class);
        $service = new CartService();

        try {
            $service->addItem($cart, 11, 201, 1);
            $this->fail('Expected Exception for inactive variant.');
        } catch (Exception $e) {
            $this->assertSame('Selected size/color option is currently unavailable.', $e->getMessage());
        }

        try {
            $service->addItem($cart, 11, 999, 1);
            $this->fail('Expected ModelNotFoundException for foreign variant.');
        } catch (ModelNotFoundException $e) {
            $this->assertTrue(true);
        }

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Selected size/color combination has only 2 units in stock.');
        $service->addItem($cart, 11, 202, 4);
    }

    #[RunInSeparateProcess]
    public function test_cart_service_accepts_valid_variant_and_variant_free_product(): void
    {
        $productAlias = Mockery::mock('alias:' . Product::class);
        $variantAlias = Mockery::mock('alias:' . ProductVariant::class);
        $cartItemAlias = Mockery::mock('alias:' . CartItem::class);

        // Case A: Valid active variant
        $prodA = clone $productAlias;
        $prodA->id = 12;
        $prodA->is_active = true;
        $productAlias->shouldReceive('findOrFail')->with(12)->once()->andReturn($prodA);

        $varA = clone $variantAlias;
        $varA->is_active = true;
        $varA->size = 'L';
        $varA->color = 'Black';
        $varA->price = 49.99;
        $varA->available_stock = 5;
        $varQ = Mockery::mock();
        $varQ->shouldReceive('findOrFail')->with(301)->once()->andReturn($varA);
        $variantAlias->shouldReceive('where')->with('product_id', 12)->once()->andReturn($varQ);

        // Case B: Variant-free product (no variants at all)
        $prodB = clone $productAlias;
        $prodB->id = 13;
        $prodB->is_active = true;
        $prodB->effective_price = 18.00;
        $productAlias->shouldReceive('findOrFail')->with(13)->once()->andReturn($prodB);

        $noActiveQ = Mockery::mock();
        $noActiveQ->shouldReceive('where')->with('is_active', true)->once()->andReturnSelf();
        $noActiveQ->shouldReceive('exists')->once()->andReturn(false);
        $noAnyQ = Mockery::mock();
        $noAnyQ->shouldReceive('exists')->once()->andReturn(false);
        $prodB->shouldReceive('variants')->twice()->andReturn($noActiveQ, $noAnyQ);

        $cart = Mockery::mock('alias:' . Cart::class);
        $itemsRel1 = Mockery::mock();
        $itemsRel1->shouldReceive('where')->with('product_id', 12)->once()->andReturnSelf();
        $itemsRel1->shouldReceive('where')->with('variant_id', 301)->once()->andReturnSelf();
        $itemsRel1->shouldReceive('first')->once()->andReturn(null);

        $createdA = clone $cartItemAlias;
        $createdA->unit_price = 49.99;
        $itemsRel2 = Mockery::mock();
        $itemsRel2->shouldReceive('create')->once()->andReturn($createdA);

        $itemsRel3 = Mockery::mock();
        $itemsRel3->shouldReceive('where')->with('product_id', 13)->once()->andReturnSelf();
        $itemsRel3->shouldReceive('where')->with('variant_id', null)->once()->andReturnSelf();
        $itemsRel3->shouldReceive('first')->once()->andReturn(null);

        $createdB = clone $cartItemAlias;
        $createdB->unit_price = 18.00;
        $itemsRel4 = Mockery::mock();
        $itemsRel4->shouldReceive('create')->once()->andReturn($createdB);

        $cart->shouldReceive('items')->times(4)->andReturn($itemsRel1, $itemsRel2, $itemsRel3, $itemsRel4);
        $cart->shouldReceive('recalculateTotals')->twice()->andReturnNull();

        $service = new CartService();
        $itemA = $service->addItem($cart, 12, 301, 2);
        $this->assertSame(49.99, $itemA->unit_price);

        $itemB = $service->addItem($cart, 13, null, 1);
        $this->assertSame(18.00, $itemB->unit_price);
    }
}
