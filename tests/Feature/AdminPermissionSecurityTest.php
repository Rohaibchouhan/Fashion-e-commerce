<?php

namespace Tests\Feature;

require_once __DIR__ . '/../TestCase.php';

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ReturnStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Permission;
use App\Models\ReturnRequest;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminPermissionSecurityTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    protected function userWithRole(string $roleSlug): User
    {
        $role = Role::where('slug', $roleSlug)->firstOrFail();
        $user = User::factory()->create(['status' => 'active']);
        $user->roles()->sync([$role->id]);

        return $user;
    }

    public function test_super_admin_retains_access_to_all_protected_modules(): void
    {
        $superAdmin = $this->userWithRole(UserRole::SUPER_ADMIN->value);

        $this->actingAs($superAdmin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($superAdmin)->get(route('admin.products'))->assertOk();
        $this->actingAs($superAdmin)->get(route('admin.categories'))->assertOk();
        $this->actingAs($superAdmin)->get(route('admin.brands'))->assertOk();
        $this->actingAs($superAdmin)->get(route('admin.inventory'))->assertOk();
        $this->actingAs($superAdmin)->get(route('admin.shipping'))->assertOk();
        $this->actingAs($superAdmin)->get(route('admin.returns'))->assertOk();
        $this->actingAs($superAdmin)->get(route('admin.customers'))->assertOk();
        $this->actingAs($superAdmin)->get(route('admin.coupons'))->assertOk();
        $this->actingAs($superAdmin)->get(route('admin.cms.pages'))->assertOk();
        $this->actingAs($superAdmin)->get(route('admin.settings'))->assertOk();
        $this->actingAs($superAdmin)->get(route('admin.activity_logs'))->assertOk();
        $this->actingAs($superAdmin)->get(route('admin.email_logs'))->assertOk();
        $this->actingAs($superAdmin)->get(route('admin.payments'))->assertOk();
    }

    public function test_restricted_staff_can_access_dashboard_without_financial_kpis_and_is_blocked_from_unauthorized_modules(): void
    {
        $productManager = $this->userWithRole(UserRole::PRODUCT_MANAGER->value);

        // Basic dashboard landing works without 403, but financial KPIs are hidden
        $this->actingAs($productManager)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('TOTAL REVENUE (LIFETIME)');

        // Allowed module
        $this->actingAs($productManager)->get(route('admin.products'))->assertOk();
        $this->actingAs($productManager)->get(route('admin.categories'))->assertOk();
        $this->actingAs($productManager)->get(route('admin.brands'))->assertOk();

        // Denied modules (must return 403)
        $this->actingAs($productManager)->get(route('admin.settings'))->assertForbidden();
        $this->actingAs($productManager)->post(route('admin.settings.update'), [])->assertForbidden();
        $this->actingAs($productManager)->get(route('admin.coupons'))->assertForbidden();
        $this->actingAs($productManager)->get(route('admin.customers'))->assertForbidden();
        $this->actingAs($productManager)->get(route('admin.inventory'))->assertForbidden();
        $this->actingAs($productManager)->get(route('admin.shipping'))->assertForbidden();
        $this->actingAs($productManager)->get(route('admin.returns'))->assertForbidden();
        $this->actingAs($productManager)->get(route('admin.cms.pages'))->assertForbidden();
        $this->actingAs($productManager)->get(route('admin.activity_logs'))->assertForbidden();
        $this->actingAs($productManager)->get(route('admin.email_logs'))->assertForbidden();
        $this->actingAs($productManager)->get(route('admin.payments'))->assertForbidden();
    }

    public function test_customer_support_cannot_issue_return_refund_without_refunds_process(): void
    {
        $support = $this->userWithRole(UserRole::CUSTOMER_SUPPORT->value);
        $customer = $this->userWithRole(UserRole::CUSTOMER->value);
        $order = Order::create([
            'order_number' => 'WD-SUP-' . Str::upper(Str::random(6)),
            'customer_id' => $customer->id,
            'status' => OrderStatus::DELIVERED,
            'payment_status' => PaymentStatus::PAID,
            'subtotal' => 50,
            'discount' => 0,
            'shipping' => 0,
            'tax' => 0,
            'total' => 50,
            'shipping_address' => ['street' => '1 Main', 'city' => 'NY', 'state' => 'NY', 'zipCode' => '10001', 'country' => 'US'],
            'billing_address' => ['street' => '1 Main', 'city' => 'NY', 'state' => 'NY', 'zipCode' => '10001', 'country' => 'US'],
            'payment_method' => 'Stripe',
        ]);
        $returnRequest = ReturnRequest::create([
            'rma_number' => 'RMA-' . Str::upper(Str::random(6)),
            'order_id' => $order->id,
            'user_id' => $customer->id,
            'status' => ReturnStatus::APPROVED,
            'resolution' => 'refund',
            'refund_amount' => 50,
        ]);

        $this->actingAs($support)->get(route('admin.returns'))->assertOk();
        $this->actingAs($support)->get(route('admin.customers'))->assertOk();
        $this->actingAs($support)->post(route('admin.returns.refund', ['return' => $returnRequest->id]))->assertForbidden();
        $this->actingAs($support)->post(route('admin.coupons.store'), [])->assertForbidden();
        $this->actingAs($support)->get(route('admin.settings'))->assertForbidden();
    }

    public function test_seeder_preserves_custom_role_permissions_and_seeds_payments_manage_and_logs_view(): void
    {
        $this->assertNotNull(Permission::where('slug', 'payments.manage')->first());
        $this->assertNotNull(Permission::where('slug', 'logs.view')->first());

        $orderManager = Role::where('slug', UserRole::ORDER_MANAGER->value)->firstOrFail();
        $extraPerm = Permission::where('slug', 'logs.view')->firstOrFail();
        $orderManager->permissions()->syncWithoutDetaching([$extraPerm->id]);

        // Re-running seeder must NOT wipe out custom permission assignment
        $this->seed(RolePermissionSeeder::class);

        $this->assertTrue(
            $orderManager->fresh()->permissions()->where('slug', 'logs.view')->exists()
        );
    }

    public function test_role_specific_permissions_for_order_inventory_and_store_managers(): void
    {
        $orderManager = $this->userWithRole(UserRole::ORDER_MANAGER->value);
        $this->actingAs($orderManager)->get(route('admin.shipping'))->assertOk();
        $this->actingAs($orderManager)->get(route('admin.products'))->assertForbidden();
        $this->actingAs($orderManager)->get(route('admin.inventory'))->assertForbidden();
        $this->actingAs($orderManager)->get(route('admin.cms.pages'))->assertForbidden();

        $inventoryManager = $this->userWithRole(UserRole::INVENTORY_MANAGER->value);
        $this->actingAs($inventoryManager)->get(route('admin.inventory'))->assertOk();
        $this->actingAs($inventoryManager)->get(route('admin.products'))->assertOk();
        $this->actingAs($inventoryManager)->get(route('admin.coupons'))->assertForbidden();
        $this->actingAs($inventoryManager)->get(route('admin.customers'))->assertForbidden();

        $storeManager = $this->userWithRole(UserRole::STORE_MANAGER->value);
        $this->actingAs($storeManager)->get(route('admin.coupons'))->assertOk();
        $this->actingAs($storeManager)->get(route('admin.customers'))->assertOk();
        $this->actingAs($storeManager)->get(route('admin.cms.pages'))->assertForbidden();
        $this->actingAs($storeManager)->get(route('admin.settings'))->assertForbidden();
        $this->actingAs($storeManager)->get(route('admin.activity_logs'))->assertForbidden();
        $this->actingAs($storeManager)->get(route('admin.email_logs'))->assertForbidden();
    }
}
