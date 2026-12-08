<?php

namespace Tests\Feature;

require_once __DIR__ . '/../TestCase.php';

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentProvider;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\ShippingMethod;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OrderAndCheckoutFeatureTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $owner;
    private User $otherCustomer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $this->admin = User::factory()->create(['status' => 'active']);
        $this->admin->roles()->attach(Role::where('slug', UserRole::ADMIN->value)->firstOrFail());

        $this->owner = User::factory()->create(['status' => 'active']);
        $this->owner->roles()->attach(Role::where('slug', UserRole::CUSTOMER->value)->firstOrFail());

        $this->otherCustomer = User::factory()->create(['status' => 'active']);
        $this->otherCustomer->roles()->attach(Role::where('slug', UserRole::CUSTOMER->value)->firstOrFail());
    }

    public function test_customer_cannot_view_another_customers_order(): void
    {
        $order = Order::create([
            'order_number' => 'WD-99001',
            'customer_id' => $this->owner->id,
            'status' => OrderStatus::PLACED,
            'payment_status' => PaymentStatus::PAID,
            'subtotal' => 100.00,
            'discount' => 0.00,
            'shipping' => 0.00,
            'tax' => 8.00,
            'total' => 108.00,
            'shipping_address' => ['country' => 'US', 'city' => 'NYC'],
            'billing_address' => ['country' => 'US', 'city' => 'NYC'],
            'payment_method' => 'card',
        ]);

        $this->actingAs($this->otherCustomer)
            ->getJson("/api/v1/orders/{$order->order_number}")
            ->assertStatus(403);

        $this->actingAs($this->owner)
            ->getJson("/api/v1/orders/{$order->order_number}")
            ->assertOk()
            ->assertJsonPath('data.orderNumber', 'WD-99001');
    }

    public function test_admin_can_transition_order_status_and_cancel_restores_stock(): void
    {
        $category = Category::create(['name' => 'Outerwear', 'slug' => 'outerwear', 'is_active' => true]);
        $product = Product::create([
            'name' => 'Wool Coat',
            'slug' => 'wool-coat',
            'sku' => 'WD-COAT-1',
            'category_id' => $category->id,
            'regular_price' => 250.00,
            'is_active' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'WD-COAT-1-L',
            'size' => 'L',
            'color_name' => 'Camel',
            'is_active' => true,
        ]);
        Inventory::create([
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 5,
            'reserved_quantity' => 0,
            'low_stock_threshold' => 2,
        ]);

        $order = Order::create([
            'order_number' => 'WD-99002',
            'customer_id' => $this->owner->id,
            'status' => OrderStatus::PLACED,
            'payment_status' => PaymentStatus::PENDING,
            'subtotal' => 250.00,
            'discount' => 0.00,
            'shipping' => 0.00,
            'tax' => 20.00,
            'total' => 270.00,
            'shipping_address' => ['country' => 'US', 'city' => 'NYC'],
            'billing_address' => ['country' => 'US', 'city' => 'NYC'],
            'payment_method' => 'cod',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'product_name' => $product->name,
            'product_sku' => $variant->sku,
            'product_slug' => $product->slug,
            'unit_price' => 250.00,
            'quantity' => 2,
            'subtotal' => 500.00,
            'tax_amount' => 40.00,
            'discount_amount' => 0.00,
            'total' => 540.00,
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.orders.status', $order), [
                'status' => OrderStatus::CONFIRMED->value,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => OrderStatus::CONFIRMED->value,
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.orders.cancel', $order), [
                'reason' => 'Customer requested cancellation',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => OrderStatus::CANCELLED->value,
        ]);

        $this->assertDatabaseHas('inventories', [
            'variant_id' => $variant->id,
            'quantity' => 7,
        ]);
    }

    public function test_authenticated_and_guest_checkout_ownership_and_session_isolation(): void
    {
        $category = Category::create(['name' => 'Jackets', 'slug' => 'jackets-auth', 'is_active' => true]);
        $product = Product::create([
            'name' => 'Denim Jacket',
            'slug' => 'denim-jacket',
            'sku' => 'WD-JKT-1',
            'category_id' => $category->id,
            'regular_price' => 80.00,
            'is_active' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'WD-JKT-1-L',
            'size' => 'L',
            'color_name' => 'Indigo',
            'price' => 80.00,
            'stock' => 20,
            'is_active' => true,
        ]);
        Inventory::create(['variant_id' => $variant->id, 'quantity' => 20, 'reserved_quantity' => 0]);

        ShippingMethod::create([
            'zone_id' => null,
            'code' => 'standard',
            'name' => 'Standard',
            'cost' => 10.00,
            'min_order_free' => 50.00,
            'estimated_days_min' => 3,
            'estimated_days_max' => 5,
            'is_active' => true,
        ]);

        $ownerAddress = Address::create([
            'user_id' => $this->owner->id,
            'first_name' => 'Owner',
            'last_name' => 'User',
            'street' => '100 Owner St',
            'city' => 'Austin',
            'state' => 'TX',
            'zip_code' => '78701',
            'country' => 'US',
        ]);
        $otherAddress = Address::create([
            'user_id' => $this->otherCustomer->id,
            'first_name' => 'Other',
            'last_name' => 'User',
            'street' => '200 Other St',
            'city' => 'Dallas',
            'state' => 'TX',
            'zip_code' => '75201',
            'country' => 'US',
        ]);

        $items = [['productId' => $product->id, 'variantId' => $variant->id, 'quantity' => 1]];

        // Authenticated user cannot use another customer's saved address
        $this->actingAs($this->owner, 'sanctum')
            ->postJson('/api/v1/checkout/process', [
                'items' => $items,
                'shipping_address_id' => $otherAddress->id,
                'shippingMethodId' => 'standard',
                'paymentMethod' => ['type' => 'cod'],
            ])
            ->assertStatus(422);

        // Authenticated user succeeds with own saved address; tampered customer_id is ignored
        $authResp = $this->actingAs($this->owner, 'sanctum')
            ->postJson('/api/v1/checkout/process', [
                'customer_id' => $this->otherCustomer->id,
                'items' => $items,
                'shipping_address_id' => $ownerAddress->id,
                'shippingMethodId' => 'standard',
                'paymentMethod' => ['type' => 'cod'],
            ])
            ->assertCreated();

        $authOrderNumber = $authResp->json('data.order.orderNumber');
        $this->assertDatabaseHas('orders', [
            'order_number' => $authOrderNumber,
            'customer_id' => $this->owner->id,
            'guest_session_id' => null,
        ]);

        // Guest cannot auto-register with an existing customer's email (prevents account takeover)
        $this->postJson('/api/v1/checkout/process', [
            'items' => $items,
            'shippingMethodId' => 'standard',
            'paymentMethod' => ['type' => 'cod'],
            'autoRegister' => ['name' => 'Impersonator', 'email' => $this->owner->email],
            'shippingAddress' => [
                'firstName' => 'Imp',
                'lastName' => 'User',
                'street' => '1 Main',
                'city' => 'NYC',
                'state' => 'NY',
                'zipCode' => '10001',
                'country' => 'US',
            ],
        ])
            ->assertStatus(422)
            ->assertJsonPath('requires_auth', true);

        // Legitimate guest checkout creates order + confirmation_token and restricts confirmation without token
        $guestResp = $this->withHeaders(['X-Session-Id' => 'sess_guest_211'])
            ->postJson('/api/v1/checkout/process', [
                'items' => $items,
                'shippingMethodId' => 'standard',
                'paymentMethod' => ['type' => 'cod'],
                'autoRegister' => ['name' => 'Guest Buyer', 'email' => 'guest-211@example.com'],
                'shippingAddress' => [
                    'firstName' => 'Guest',
                    'lastName' => 'Buyer',
                    'street' => '500 Guest Ave',
                    'city' => 'Boston',
                    'state' => 'MA',
                    'zipCode' => '02101',
                    'country' => 'US',
                ],
            ])
            ->assertCreated();

        $guestOrderId = $guestResp->json('data.order.id');
        $confirmToken = $guestResp->json('data.confirmation_token');
        $this->assertNotEmpty($confirmToken);

        $this->postJson("/api/v1/orders/{$guestOrderId}/confirmation", [])
            ->assertStatus(401);

        $this->withHeaders(['X-Order-Confirmation-Token' => $confirmToken])
            ->postJson("/api/v1/orders/{$guestOrderId}/confirmation", [])
            ->assertOk()
            ->assertJsonPath('access', 'guest_token');
    }

    public function test_redirect_payment_preserves_cart_until_payment_confirmed_and_keeps_cart_on_cancel(): void
    {
        app(\App\Services\Payments\PaymentManager::class)->ensureProvidersSeeded();
        PaymentProvider::where('code', 'stripe')->firstOrFail()->update([
            'is_enabled' => true,
            'environment' => 'test',
            'test_credentials' => [
                'publishable_key' => 'pk_test_123',
                'secret_key' => 'sk_test_1234567890',
                'webhook_secret' => 'whsec_test_123',
            ],
        ]);

        $category = Category::create(['name' => 'Shoes', 'slug' => 'shoes-cart', 'is_active' => true]);
        $product = Product::create([
            'name' => 'Leather Loafers',
            'slug' => 'leather-loafers',
            'sku' => 'WD-SHOE-1',
            'category_id' => $category->id,
            'regular_price' => 90.00,
            'is_active' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'WD-SHOE-1-42',
            'size' => '42',
            'color_name' => 'Black',
            'price' => 90.00,
            'stock' => 10,
            'is_active' => true,
        ]);
        Inventory::create(['variant_id' => $variant->id, 'quantity' => 10, 'reserved_quantity' => 0]);

        ShippingMethod::create([
            'zone_id' => null,
            'code' => 'standard',
            'name' => 'Standard',
            'cost' => 10.00,
            'min_order_free' => 50.00,
            'estimated_days_min' => 3,
            'estimated_days_max' => 5,
            'is_active' => true,
        ]);

        $cart = Cart::create(['user_id' => $this->owner->id]);
        CartItem::create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 1,
            'unit_price' => 90.00,
            'subtotal' => 90.00,
        ]);

        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions' => Http::response([
                'id' => 'cs_test_212',
                'url' => 'https://checkout.stripe.com/c/pay/cs_test_212',
            ], 200),
            'https://api.stripe.com/v1/checkout/sessions/cs_test_212*' => Http::response([
                'id' => 'cs_test_212',
                'status' => 'complete',
                'payment_status' => 'paid',
                'payment_intent' => 'pi_test_212',
                'amount_total' => 9720,
                'currency' => 'usd',
            ], 200),
        ]);

        $checkoutResp = $this->actingAs($this->owner, 'sanctum')
            ->postJson('/api/v1/checkout/process', [
                'items' => [['productId' => $product->id, 'variantId' => $variant->id, 'quantity' => 1]],
                'shippingMethodId' => 'standard',
                'paymentMethod' => ['type' => 'stripe'],
                'shippingAddress' => [
                    'firstName' => 'Owner',
                    'lastName' => 'User',
                    'street' => '100 Owner St',
                    'city' => 'Austin',
                    'state' => 'TX',
                    'zipCode' => '78701',
                    'country' => 'US',
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('data.payment.requires_redirect', true);

        $orderNumber = $checkoutResp->json('data.order.orderNumber');

        // Cart MUST still exist while Stripe payment is pending
        $this->assertSame(1, CartItem::where('cart_id', $cart->id)->count());

        // Cancelling payment MUST preserve cart
        $this->postJson('/api/v1/payments/cancel', [
            'order_number' => $orderNumber,
            'provider' => 'stripe',
        ])->assertOk();
        $this->assertSame(1, CartItem::where('cart_id', $cart->id)->count());

        // Confirming payment clears cart
        $this->postJson('/api/v1/payments/verify-return', [
            'order_number' => $orderNumber,
            'provider' => 'stripe',
            'session_id' => 'cs_test_212',
        ])->assertOk();
        $this->assertSame(0, CartItem::where('cart_id', $cart->id)->count());
    }
}
