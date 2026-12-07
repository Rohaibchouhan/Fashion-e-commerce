<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Http\Controllers\Admin\InventoryController;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Mockery;
use Tests\TestCase;

class InventoryQueryFilterTest extends TestCase
{
    private InventoryController $controller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->controller = new InventoryController(Mockery::mock(InventoryService::class));
    }

    public function test_low_stock_without_search_applies_low_stock_clause_only(): void
    {
        $sql = $this->controller->buildIndexQuery(Request::create('/admin/inventory', 'GET', [
            'low_stock' => '1',
        ]))->toSql();

        $this->assertStringContainsString('`quantity` <= `low_stock_threshold`', $sql);
        $this->assertStringNotContainsString('exists', strtolower($sql));
    }

    public function test_search_without_low_stock_applies_product_or_variant_search(): void
    {
        $query = $this->controller->buildIndexQuery(Request::create('/admin/inventory', 'GET', [
            'search' => 'Cashmere',
        ]));
        $sql = strtolower($query->toSql());

        $this->assertStringNotContainsString('`quantity` <= `low_stock_threshold`', $sql);
        $this->assertStringContainsString('exists', $sql);
        $this->assertSame(['%Cashmere%', '%Cashmere%', '%Cashmere%'], $query->getBindings());
    }

    public function test_low_stock_combined_with_search_wraps_or_search_in_parentheses(): void
    {
        $query = $this->controller->buildIndexQuery(Request::create('/admin/inventory', 'GET', [
            'low_stock' => '1',
            'search' => 'WD-VAR-01',
        ]));
        $sql = $query->toSql();

        // Must be: where `quantity` <= `low_stock_threshold` and (exists (...) or exists (...))
        $this->assertMatchesRegularExpression(
            '/`quantity`\s*<=\s*`low_stock_threshold`\s+and\s+\(exists\s*\(/i',
            $sql
        );
        $this->assertMatchesRegularExpression(
            '/\)\s+or\s+exists\s*\(/i',
            $sql
        );
        $this->assertSame(['%WD-VAR-01%', '%WD-VAR-01%', '%WD-VAR-01%'], $query->getBindings());
    }

    public function test_whitespace_only_search_does_not_add_search_filter(): void
    {
        $query = $this->controller->buildIndexQuery(Request::create('/admin/inventory', 'GET', [
            'low_stock' => '1',
            'search' => '   ',
        ]));
        $sql = $query->toSql();

        $this->assertStringContainsString('`quantity` <= `low_stock_threshold`', $sql);
        $this->assertStringNotContainsString('exists', strtolower($sql));
    }

    public function test_latest_ordering_is_preserved(): void
    {
        $sql = $this->controller->buildIndexQuery(Request::create('/admin/inventory', 'GET', [
            'low_stock' => '1',
            'search' => 'Tee',
        ]))->toSql();

        $this->assertStringContainsString('order by `created_at` desc', strtolower($sql));
    }
}
