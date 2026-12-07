<?php

namespace Tests\Feature;

require_once __DIR__ . '/../TestCase.php';

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\BankTransferProof;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\StockReservation;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentProvider;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\User;
use App\Services\InventoryService;
use App\Services\Payments\PaymentManager;
use App\Services\Payments\PaymentTransactionService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BankTransferPaymentTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        app(PaymentManager::class)->ensureProvidersSeeded();
    }

    protected function createAdminUser(array $roleSlugs = ['super_admin']): User
    {
        $user = User::factory()->create([
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        $roleIds = Role::whereIn('slug', $roleSlugs)->pluck('id')->all();
        if (! empty($roleIds)) {
            $user->roles()->sync($roleIds);
        }

        return $user;
    }

    protected function configureBankProvider(bool $enabled = true): PaymentProvider
    {
        $provider = PaymentProvider::where('code', 'bank')->firstOrFail();
        $provider->update([
            'is_enabled' => $enabled,
            'connection_status' => 'configured',
            'public_config' => [
                'display_name' => 'Bank Transfer',
                'description' => 'Transfer to our official bank account and upload your receipt.',
                'bank_details' => [
                    'bank_name' => 'First Test Commercial Bank',
                    'account_title' => 'WearDay Fashion Ltd',
                    'account_number_or_iban' => 'PK00TEST00001234567890',
                    'instructions' => 'Include your order number as reference.',
                ],
            ],
        ]);

        return $provider->fresh();
    }

    protected function createBankOrderWithStock(int $stockQty = 5, int $orderQty = 1, bool $reserve = true): array
    {
        $customer = User::factory()->create([
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        $category = Category::create([
            'name' => 'Test Dresses ' . Str::random(4),
            'slug' => 'test-dresses-' . Str::lower(Str::random(6)),
            'is_active' => true,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Linen Coat ' . Str::random(4),
            'slug' => 'linen-coat-' . Str::lower(Str::random(6)),
            'sku' => 'SKU-' . Str::upper(Str::random(8)),
            'regular_price' => 120.00,
            'is_active' => true,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'VAR-' . Str::upper(Str::random(8)),
            'color' => 'Ivory',
            'size' => 'M',
            'price' => 120.00,
            'stock' => $stockQty,
        ]);

        Inventory::create([
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => $stockQty,
            'reserved_quantity' => 0,
            'low_stock_threshold' => 2,
        ]);

        $order = Order::create([
            'order_number' => 'WD-BT-' . Str::upper(Str::random(6)),
            'customer_id' => $customer->id,
            'status' => OrderStatus::PLACED,
            'payment_status' => PaymentStatus::PENDING,
            'subtotal' => 120.00 * $orderQty,
            'discount' => 0,
            'shipping' => 0,
            'tax' => 0,
            'total' => 120.00 * $orderQty,
            'shipping_address' => ['street' => '123 Main', 'city' => 'NY', 'state' => 'NY', 'zipCode' => '10001', 'country' => 'US'],
            'billing_address' => ['street' => '123 Main', 'city' => 'NY', 'state' => 'NY', 'zipCode' => '10001', 'country' => 'US'],
            'payment_method' => 'Bank Transfer',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'product_name' => $product->name,
            'product_sku' => $variant->sku,
            'product_slug' => $product->slug,
            'quantity' => $orderQty,
            'unit_price' => 120.00,
            'subtotal' => 120.00 * $orderQty,
            'total' => 120.00 * $orderQty,
        ]);

        if ($reserve && $stockQty >= $orderQty) {
            app(InventoryService::class)->reserveStock((string) $customer->id, [[
                'product_id' => $product->id,
                'variant_id' => $variant->id,
                'quantity' => $orderQty,
            ]], 4320, $order->id);
        }

        $payment = app(PaymentTransactionService::class)->initiateOrderPayment($order, 'bank');

        return [$customer, $order->fresh(), $payment->fresh(), $variant->fresh()];
    }

    public function test_bank_transfer_is_excluded_when_unconfigured_and_exposed_when_configured_by_admin(): void
    {
        $bank = PaymentProvider::where('code', 'bank')->firstOrFail();
        $bank->update([
            'is_enabled' => true,
            'public_config' => ['display_name' => 'Bank Transfer'],
        ]);

        $res = $this->getJson('/api/v1/payments/methods');
        $res->assertOk();
        $codes = collect($res->json('data.methods'))->pluck('code')->all();
        $this->assertNotContains('bank', $codes);

        $admin = $this->createAdminUser(['super_admin']);
        $this->actingAs($admin)
            ->post('/admin/payments/providers/bank', [
                'is_enabled' => '1',
                'bank_details' => [
                    'bank_name' => '',
                    'account_title' => '',
                    'account_number_or_iban' => '',
                ],
            ])
            ->assertSessionHas('error');

        $this->actingAs($admin)
            ->post('/admin/payments/providers/bank', [
                'is_enabled' => '1',
                'display_name' => 'Direct Bank Transfer',
                'bank_details' => [
                    'bank_name' => 'First Test Bank',
                    'account_title' => 'WearDay Apparel',
                    'account_number_or_iban' => 'IBAN-TEST-9988',
                    'instructions' => 'Use order number as memo.',
                ],
            ])
            ->assertSessionHas('success');

        $resConfigured = $this->getJson('/api/v1/payments/methods');
        $resConfigured->assertOk();
        $bankMethod = collect($resConfigured->json('data.methods'))->firstWhere('code', 'bank');

        $this->assertNotNull($bankMethod);
        $this->assertSame('First Test Bank', $bankMethod['bank_details']['bank_name']);
        $this->assertSame('IBAN-TEST-9988', $bankMethod['bank_details']['account_number_or_iban']);
    }

    public function test_bank_transfer_initiation_stays_pending_and_not_cancelled_before_72h(): void
    {
        $this->configureBankProvider(true);
        [, $order, $payment] = $this->createBankOrderWithStock(5, 1, true);

        $this->assertSame(PaymentStatus::PENDING, $payment->status);
        $this->assertSame(PaymentStatus::PENDING, $order->payment_status);
        $this->assertSame(OrderStatus::PLACED, $order->status);

        // Simulate 2 hours passing: standard 60-min card expiry must NOT cancel a Bank Transfer order
        Order::where('id', $order->id)->update(['created_at' => now()->subHours(2)]);
        $cancelledCount = app(InventoryService::class)->cancelExpiredOrders(60);

        $this->assertSame(0, $cancelledCount);
        $this->assertSame(OrderStatus::PLACED, $order->fresh()->status);
    }

    public function test_customer_proof_upload_validates_content_stores_privately_and_enforces_ownership(): void
    {
        Storage::fake('local');
        $this->configureBankProvider(true);
        [$owner, $order] = $this->createBankOrderWithStock(5, 1, true);
        $otherUser = User::factory()->create(['status' => 'active', 'email_verified_at' => now()]);

        // Spoofed PNG payload (plain text pretending to be PNG) must fail content inspection
        Sanctum::actingAs($owner);
        $spoofedFile = UploadedFile::fake()->createWithContent('fake.png', 'not-a-real-png');
        $this->post("/api/v1/orders/{$order->order_number}/bank-transfer-proof", [
            'transfer_reference' => 'TRX-FAKE-01',
            'proof_file' => $spoofedFile,
        ], ['Accept' => 'application/json'])->assertStatus(422);

        // Another user cannot upload proof for owner's order
        Sanctum::actingAs($otherUser);
        $validPng = UploadedFile::fake()->image('receipt.png', 300, 300);
        $this->post("/api/v1/orders/{$order->order_number}/bank-transfer-proof", [
            'transfer_reference' => 'TRX-OTHER-01',
            'proof_file' => $validPng,
        ], ['Accept' => 'application/json'])->assertStatus(403);

        // Owner uploads valid PNG
        Sanctum::actingAs($owner);
        $uploadRes = $this->post("/api/v1/orders/{$order->order_number}/bank-transfer-proof", [
            'transfer_reference' => 'TRX-VALID-1001',
            'notes' => 'Sent from checking account',
            'proof_file' => $validPng,
        ], ['Accept' => 'application/json']);

        $uploadRes->assertStatus(201)
            ->assertJsonPath('payment_status', PaymentStatus::AWAITING_VERIFICATION->value)
            ->assertJsonMissingPath('data.proof_disk')
            ->assertJsonMissingPath('data.proof_path');

        $proof = BankTransferProof::where('order_id', $order->id)->firstOrFail();
        $this->assertSame('local', $proof->proof_disk);
        Storage::disk('local')->assertExists($proof->proof_path);
        $this->assertSame(PaymentStatus::AWAITING_VERIFICATION, $order->fresh()->payment_status);

        // Owner can download protected proof; other user gets 403
        $this->get("/api/v1/bank-transfer-proofs/{$proof->id}/file")->assertOk();
        Sanctum::actingAs($otherUser);
        $this->get("/api/v1/bank-transfer-proofs/{$proof->id}/file")->assertStatus(403);
    }

    public function test_unauthorized_staff_cannot_access_admin_bank_verification_or_proof_file(): void
    {
        Storage::fake('local');
        $this->configureBankProvider(true);
        [$owner, $order, $payment] = $this->createBankOrderWithStock(5, 1, true);

        Sanctum::actingAs($owner);
        $this->post("/api/v1/orders/{$order->order_number}/bank-transfer-proof", [
            'transfer_reference' => 'TRX-AUTHZ-1',
            'proof_file' => UploadedFile::fake()->image('receipt.png', 200, 200),
        ], ['Accept' => 'application/json'])->assertStatus(201);

        $proof = BankTransferProof::where('order_id', $order->id)->firstOrFail();
        $unauthorizedStaff = $this->createAdminUser(['inventory_manager']);

        $this->actingAs($unauthorizedStaff)
            ->get("/admin/payments/bank-proofs/{$proof->id}/file")
            ->assertStatus(403);

        $this->actingAs($unauthorizedStaff)
            ->post("/admin/payments/{$payment->id}/bank-verify", [
                'action' => 'approve',
            ])
            ->assertStatus(403);
    }

    public function test_admin_approval_marks_paid_commits_stock_and_prevents_duplicate_approval(): void
    {
        Storage::fake('local');
        $this->configureBankProvider(true);
        [$owner, $order, $payment, $variant] = $this->createBankOrderWithStock(5, 2, true);

        Sanctum::actingAs($owner);
        $this->post("/api/v1/orders/{$order->order_number}/bank-transfer-proof", [
            'transfer_reference' => 'TRX-APPROVE-77',
            'proof_file' => UploadedFile::fake()->image('receipt.png', 250, 250),
        ], ['Accept' => 'application/json'])->assertStatus(201);

        $proof = BankTransferProof::where('order_id', $order->id)->firstOrFail();
        $admin = $this->createAdminUser(['super_admin']);

        $this->actingAs($admin)
            ->post("/admin/payments/{$payment->id}/bank-verify", [
                'action' => 'approve',
                'proof_id' => $proof->id,
                'notes' => 'Matched bank statement line #88',
            ])
            ->assertSessionHas('success');

        $this->assertSame(PaymentStatus::PAID, $payment->fresh()->status);
        $this->assertSame(PaymentStatus::PAID, $order->fresh()->payment_status);
        $this->assertSame(OrderStatus::PROCESSING, $order->fresh()->status);
        $this->assertSame('approved', $proof->fresh()->status);
        $this->assertSame(3, $variant->fresh()->stock);

        // Duplicate approval attempt must be blocked safely
        $this->actingAs($admin)
            ->post("/admin/payments/{$payment->id}/bank-verify", [
                'action' => 'approve',
                'proof_id' => $proof->id,
            ])
            ->assertSessionHas('error');

        $this->assertSame(3, $variant->fresh()->stock);
    }

    public function test_admin_rejection_requires_reason_and_updates_statuses(): void
    {
        Storage::fake('local');
        $this->configureBankProvider(true);
        [$owner, $order, $payment] = $this->createBankOrderWithStock(5, 1, true);

        Sanctum::actingAs($owner);
        $this->post("/api/v1/orders/{$order->order_number}/bank-transfer-proof", [
            'transfer_reference' => 'TRX-REJ-12',
            'proof_file' => UploadedFile::fake()->image('blurry.png', 200, 200),
        ], ['Accept' => 'application/json'])->assertStatus(201);

        $proof = BankTransferProof::where('order_id', $order->id)->firstOrFail();
        $admin = $this->createAdminUser(['super_admin']);

        $this->actingAs($admin)
            ->post("/admin/payments/{$payment->id}/bank-verify", [
                'action' => 'reject',
                'proof_id' => $proof->id,
                'rejection_reason' => '',
            ])
            ->assertSessionHasErrors('rejection_reason');

        $this->actingAs($admin)
            ->post("/admin/payments/{$payment->id}/bank-verify", [
                'action' => 'reject',
                'proof_id' => $proof->id,
                'rejection_reason' => 'Receipt amount does not match order total.',
            ])
            ->assertSessionHas('success');

        $this->assertSame(PaymentStatus::FAILED, $payment->fresh()->status);
        $this->assertSame(PaymentStatus::FAILED, $order->fresh()->payment_status);
        $this->assertSame('rejected', $proof->fresh()->status);
        $this->assertSame('Receipt amount does not match order total.', $proof->fresh()->rejection_reason);
    }

    public function test_admin_approval_marks_stock_unavailable_when_reservation_expired_and_stock_gone(): void
    {
        Storage::fake('local');
        $this->configureBankProvider(true);
        [$owner, $order, $payment, $variant] = $this->createBankOrderWithStock(2, 2, true);

        // Simulate expired/released reservation and stock depleted by another order
        StockReservation::where('order_id', $order->id)->update([
            'status' => 'released',
            'expires_at' => now()->subHour(),
        ]);
        $variant->update(['stock' => 0]);
        Inventory::where('variant_id', $variant->id)->update([
            'quantity' => 0,
            'reserved_quantity' => 0,
        ]);

        $admin = $this->createAdminUser(['super_admin']);

        $this->actingAs($admin)
            ->post("/admin/payments/{$payment->id}/bank-verify", [
                'action' => 'approve',
            ])
            ->assertSessionHas('success');

        $this->assertSame(PaymentStatus::PAID, $payment->fresh()->status);
        $this->assertSame(PaymentStatus::PAID, $order->fresh()->payment_status);
        $this->assertSame(OrderStatus::PAYMENT_RECEIVED_STOCK_UNAVAILABLE, $order->fresh()->status);
    }
}
