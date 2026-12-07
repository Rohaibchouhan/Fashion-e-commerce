<?php

namespace Tests\Feature;

require_once __DIR__ . '/../TestCase.php';

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ReturnImage;
use App\Models\Role;
use App\Models\User;
use App\Services\ReturnPhotoService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReturnPhotoUploadTest extends TestCase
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

    protected function createOrderWithItem(User $customer): array
    {
        $category = Category::firstOrCreate(['slug' => 'returns-test'], ['name' => 'Returns Test', 'is_active' => true]);
        $product = Product::create([
            'name' => 'Linen Shirt ' . Str::random(4),
            'slug' => 'linen-shirt-' . Str::lower(Str::random(5)),
            'sku' => 'WD-RT-' . Str::upper(Str::random(5)),
            'category_id' => $category->id,
            'price' => 80.00,
            'is_active' => true,
        ]);

        $order = Order::create([
            'order_number' => 'WD-RET-' . Str::upper(Str::random(6)),
            'customer_id' => $customer->id,
            'status' => OrderStatus::DELIVERED,
            'payment_status' => PaymentStatus::PAID,
            'subtotal' => 80.00,
            'discount' => 0,
            'shipping' => 0,
            'tax' => 0,
            'total' => 80.00,
            'shipping_address' => ['street' => '1 Main', 'city' => 'NY', 'state' => 'NY', 'zipCode' => '10001', 'country' => 'US'],
            'billing_address' => ['street' => '1 Main', 'city' => 'NY', 'state' => 'NY', 'zipCode' => '10001', 'country' => 'US'],
            'payment_method' => 'stripe',
        ]);

        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_slug' => $product->slug,
            'product_sku' => $product->sku,
            'unit_price' => 80.00,
            'quantity' => 1,
            'subtotal' => 80.00,
            'total' => 80.00,
        ]);

        return [$order, $orderItem];
    }

    public function test_multipart_return_photo_upload_storage_and_authenticated_streaming(): void
    {
        Storage::fake(ReturnPhotoService::DISK);
        $alice = $this->createCustomer();
        $bob = $this->createCustomer();
        [$order, $orderItem] = $this->createOrderWithItem($alice);

        Sanctum::actingAs($alice);

        $photo = UploadedFile::fake()->image('defect.jpg', 200, 200);
        $res = $this->post('/api/v1/returns', [
            'order_id' => $order->id,
            'resolution' => 'refund',
            'items' => [
                [
                    'order_item_id' => $orderItem->id,
                    'quantity' => 1,
                    'reason' => 'damaged_defective',
                    'images' => [$photo],
                ],
            ],
        ], ['Accept' => 'application/json']);

        $res->assertStatus(201)
            ->assertJsonCount(1, 'data.items.0.images');

        $imageRecord = ReturnImage::firstOrFail();
        Storage::disk(ReturnPhotoService::DISK)->assertExists($imageRecord->url);

        // Owner can stream the private return photo
        $this->get("/api/v1/returns/images/{$imageRecord->id}")->assertOk();

        // Another customer is forbidden
        Sanctum::actingAs($bob);
        $this->getJson("/api/v1/returns/images/{$imageRecord->id}")->assertStatus(403);
    }

    public function test_rejects_external_urls_oversized_files_and_too_many_photos(): void
    {
        Storage::fake(ReturnPhotoService::DISK);
        $alice = $this->createCustomer();
        [$order, $orderItem] = $this->createOrderWithItem($alice);

        Sanctum::actingAs($alice);

        // External URL string rejected
        $this->postJson('/api/v1/returns', [
            'order_id' => $order->id,
            'items' => [[
                'order_item_id' => $orderItem->id,
                'quantity' => 1,
                'reason' => 'damaged_defective',
                'images' => ['https://evil.example/fake.jpg'],
            ]],
        ])->assertStatus(422);

        // Too many photos (> 5)
        $tooMany = array_map(fn ($i) => UploadedFile::fake()->image("p{$i}.jpg"), range(1, 6));
        $this->post('/api/v1/returns', [
            'order_id' => $order->id,
            'items' => [[
                'order_item_id' => $orderItem->id,
                'quantity' => 1,
                'reason' => 'damaged_defective',
                'images' => $tooMany,
            ]],
        ], ['Accept' => 'application/json'])->assertStatus(422);

        // Oversized (> 5120 KB)
        $oversized = UploadedFile::fake()->create('huge.jpg', 6000, 'image/jpeg');
        $this->post('/api/v1/returns', [
            'order_id' => $order->id,
            'items' => [[
                'order_item_id' => $orderItem->id,
                'quantity' => 1,
                'reason' => 'damaged_defective',
                'images' => [$oversized],
            ]],
        ], ['Accept' => 'application/json'])->assertStatus(422);
    }
}
