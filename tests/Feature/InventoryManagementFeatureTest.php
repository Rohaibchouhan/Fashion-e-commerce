<?php

namespace Tests\Feature;

require_once __DIR__ . '/../TestCase.php';

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryManagementFeatureTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->admin = User::factory()->create(['status' => 'active']);
        $this->admin->roles()->attach(Role::where('slug', UserRole::ADMIN->value)->firstOrFail());
    }

    public function test_admin_can_adjust_stock_and_filter_low_stock_variants(): void
    {
        $category = Category::create(['name' => 'Tops', 'slug' => 'tops', 'is_active' => true]);
        $product = Product::create([
            'name' => 'Ribbed Tee',
            'slug' => 'ribbed-tee',
            'sku' => 'WD-TEE-01',
            'category_id' => $category->id,
            'regular_price' => 45.00,
            'is_active' => true,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'WD-TEE-01-M',
            'size' => 'M',
            'color_name' => 'Ivory',
            'is_active' => true,
        ]);

        Inventory::create([
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 3,
            'reserved_quantity' => 0,
            'low_stock_threshold' => 5,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.inventory', ['filter' => 'low_stock']))
            ->assertOk()
            ->assertSee('WD-TEE-01-M');

        $this->actingAs($this->admin)
            ->post(route('admin.inventory.adjust', $variant->id), [
                'adjustment_type' => 'restock',
                'quantity_change' => 10,
                'reason' => 'Supplier restock',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('inventories', [
            'variant_id' => $variant->id,
            'quantity' => 13,
        ]);
    }

    public function test_stock_adjustment_cannot_reduce_inventory_below_zero(): void
    {
        $category = Category::create(['name' => 'Bottoms', 'slug' => 'bottoms', 'is_active' => true]);
        $product = Product::create([
            'name' => 'Tailored Trouser',
            'slug' => 'tailored-trouser',
            'sku' => 'WD-TRS-01',
            'category_id' => $category->id,
            'regular_price' => 110.00,
            'is_active' => true,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'WD-TRS-01-S',
            'size' => 'S',
            'color_name' => 'Black',
            'is_active' => true,
        ]);

        Inventory::create([
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 2,
            'reserved_quantity' => 0,
            'low_stock_threshold' => 5,
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.inventory.adjust', $variant->id), [
                'adjustment_type' => 'deduct',
                'quantity_change' => 5,
                'reason' => 'Invalid deduction',
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseHas('inventories', [
            'variant_id' => $variant->id,
            'quantity' => 2,
        ]);
    }
}
