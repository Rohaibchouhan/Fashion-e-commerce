<?php

namespace Tests\Feature;

require_once __DIR__ . '/../TestCase.php';

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WishlistApiTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    protected function createCustomer(): User
    {
        $user = User::factory()->create([
            'status' => 'active',
            'email_verified_at' => now(),
        ]);
        $role = Role::where('slug', 'customer')->first();
        if ($role) {
            $user->roles()->sync([$role->id]);
        }

        return $user;
    }

    protected function createProduct(): Product
    {
        $category = Category::firstOrCreate(
            ['slug' => 'test-apparel'],
            ['name' => 'Test Apparel', 'is_active' => true]
        );

        return Product::create([
            'name' => 'Merino Knit ' . Str::random(5),
            'slug' => 'merino-knit-' . Str::lower(Str::random(6)),
            'sku' => 'WD-WL-' . Str::upper(Str::random(5)),
            'category_id' => $category->id,
            'price' => 145.00,
            'is_active' => true,
        ]);
    }

    public function test_unauthenticated_wishlist_requests_are_rejected(): void
    {
        $this->getJson('/api/v1/wishlist')->assertStatus(401);
        $this->postJson('/api/v1/wishlist', ['product_id' => 1])->assertStatus(401);
        $this->deleteJson('/api/v1/wishlist/1')->assertStatus(401);
    }

    public function test_authenticated_customer_can_fetch_add_deduplicate_and_remove_wishlist_items(): void
    {
        $alice = $this->createCustomer();
        $bob = $this->createCustomer();
        $product = $this->createProduct();

        Sanctum::actingAs($alice);

        // Empty initially
        $this->getJson('/api/v1/wishlist')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        // Add product
        $this->postJson('/api/v1/wishlist', ['product_id' => $product->id])
            ->assertStatus(201)
            ->assertJsonPath('data.productId', (string) $product->id);

        // Duplicate addition does not create duplicate row
        $this->postJson('/api/v1/wishlist', ['product_id' => $product->id])
            ->assertStatus(201);

        $this->getJson('/api/v1/wishlist')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.productId', (string) $product->id);

        // Bob cannot see Alice's wishlist
        Sanctum::actingAs($bob);
        $this->getJson('/api/v1/wishlist')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        // Alice removes product
        Sanctum::actingAs($alice);
        $this->deleteJson("/api/v1/wishlist/{$product->id}")->assertOk();
        $this->getJson('/api/v1/wishlist')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_move_to_cart_enforces_backend_variant_stock_and_preserves_wishlist_on_failure(): void
    {
        $customer = $this->createCustomer();
        $product = $this->createProduct();
        $inStockVariant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'WD-WL-VAR-1',
            'size' => 'M',
            'color' => 'Black',
            'price' => 145.00,
            'stock' => 2,
            'is_active' => true,
        ]);
        $outOfStockVariant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'WD-WL-VAR-0',
            'size' => 'L',
            'color' => 'Black',
            'price' => 145.00,
            'stock' => 0,
            'is_active' => true,
        ]);

        Sanctum::actingAs($customer);
        $this->postJson('/api/v1/wishlist', ['product_id' => $product->id])->assertStatus(201);

        // Out-of-stock variant is rejected with 422 and wishlist remains intact
        $this->postJson('/api/v1/cart/items', [
            'product_id' => $product->id,
            'variant_id' => $outOfStockVariant->id,
            'quantity' => 1,
        ])->assertStatus(422);
        $this->getJson('/api/v1/wishlist')->assertOk()->assertJsonCount(1, 'data');

        // Exceeding available stock is rejected with 422
        $this->postJson('/api/v1/cart/items', [
            'product_id' => $product->id,
            'variant_id' => $inStockVariant->id,
            'quantity' => 5,
        ])->assertStatus(422);

        // Valid stock succeeds and allows wishlist removal
        $this->postJson('/api/v1/cart/items', [
            'product_id' => $product->id,
            'variant_id' => $inStockVariant->id,
            'quantity' => 1,
        ])->assertOk();
        $this->deleteJson("/api/v1/wishlist/{$product->id}")->assertOk();
        $this->getJson('/api/v1/wishlist')->assertOk()->assertJsonCount(0, 'data');
    }
}
