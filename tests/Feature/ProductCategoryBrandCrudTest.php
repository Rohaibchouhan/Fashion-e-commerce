<?php

namespace Tests\Feature;

require_once __DIR__ . '/../TestCase.php';

use App\Enums\UserRole;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductCategoryBrandCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $this->admin = User::factory()->create(['status' => 'active']);
        $this->admin->roles()->attach(Role::where('slug', UserRole::ADMIN->value)->firstOrFail());

        $this->customer = User::factory()->create(['status' => 'active']);
        $this->customer->roles()->attach(Role::where('slug', UserRole::CUSTOMER->value)->firstOrFail());
    }

    public function test_unauthorized_user_cannot_create_or_update_catalog_entities(): void
    {
        $this->actingAs($this->customer)
            ->post(route('admin.categories.store'), ['name' => 'Unauthorized Cat'])
            ->assertStatus(403);

        $this->actingAs($this->customer)
            ->post(route('admin.brands.store'), ['name' => 'Unauthorized Brand'])
            ->assertStatus(403);

        $this->actingAs($this->customer)
            ->post(route('admin.products.store'), ['name' => 'Unauthorized Product'])
            ->assertStatus(403);
    }

    public function test_admin_can_create_and_update_category_with_unique_slug(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.categories.store'), [
                'name' => 'Linen Shirts',
                'slug' => 'linen-shirts',
                'is_active' => 1,
            ])
            ->assertRedirect();

        $category = Category::where('slug', 'linen-shirts')->firstOrFail();

        // Update same category with same slug succeeds
        $this->actingAs($this->admin)
            ->put(route('admin.categories.update', $category), [
                'name' => 'Organic Linen Shirts',
                'slug' => 'linen-shirts',
                'is_active' => 1,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Organic Linen Shirts',
            'slug' => 'linen-shirts',
        ]);
    }

    public function test_admin_can_create_and_update_brand(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.brands.store'), [
                'name' => 'WearDay Atelier',
                'slug' => 'wearday-atelier',
                'is_active' => 1,
            ])
            ->assertRedirect();

        $brand = Brand::where('slug', 'wearday-atelier')->firstOrFail();

        $this->actingAs($this->admin)
            ->put(route('admin.brands.update', $brand), [
                'name' => 'WearDay Studio',
                'slug' => 'wearday-studio',
                'is_active' => 1,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('brands', [
            'id' => $brand->id,
            'name' => 'WearDay Studio',
            'slug' => 'wearday-studio',
        ]);
    }

    public function test_admin_can_create_update_and_delete_product(): void
    {
        $category = Category::create(['name' => 'Dresses', 'slug' => 'dresses', 'is_active' => true]);
        $brand = Brand::create(['name' => 'Atelier', 'slug' => 'atelier', 'is_active' => true]);

        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), [
                'name' => 'Silk Wrap Dress',
                'sku' => 'WD-SILK-001',
                'category_id' => $category->id,
                'brand_id' => $brand->id,
                'regular_price' => 145.00,
                'sale_price' => 120.00,
                'short_description' => 'Pure mulberry silk wrap dress.',
                'is_active' => 1,
            ])
            ->assertRedirect();

        $product = Product::where('sku', 'WD-SILK-001')->firstOrFail();

        $this->actingAs($this->admin)
            ->put(route('admin.products.update', $product), [
                'name' => 'Silk Wrap Dress V2',
                'sku' => 'WD-SILK-001',
                'category_id' => $category->id,
                'brand_id' => $brand->id,
                'regular_price' => 155.00,
                'is_active' => 1,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Silk Wrap Dress V2',
            'regular_price' => 155.00,
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.products.destroy', $product))
            ->assertRedirect();

        $this->assertSoftDeleted('products', ['id' => $product->id]);
    }
}
