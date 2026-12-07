<?php

namespace Tests\Feature;

require_once __DIR__ . '/../TestCase.php';

use App\Enums\UserRole;
use App\Models\NewsletterSubscriber;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class NewsletterBackendTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        RateLimiter::clear('newsletter.subscribe|127.0.0.1');
    }

    protected function userWithRole(string $roleSlug): User
    {
        $role = Role::where('slug', $roleSlug)->firstOrFail();
        $user = User::factory()->create(['status' => 'active']);
        $user->roles()->sync([$role->id]);

        return $user;
    }

    public function test_valid_subscription_normalizes_email_persists_and_hides_private_fields(): void
    {
        $res = $this->postJson('/api/v1/newsletter/subscribe', [
            'email' => '  Alex.Reader@Example.COM ',
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'subscribed')
            ->assertJsonMissingPath('data.email')
            ->assertJsonMissingPath('data.unsubscribe_token_hash')
            ->assertJsonMissingPath('data.ip_address');

        $this->assertDatabaseHas('newsletter_subscribers', [
            'email' => 'alex.reader@example.com',
            'status' => 'subscribed',
        ]);
    }

    public function test_invalid_email_is_rejected(): void
    {
        $this->postJson('/api/v1/newsletter/subscribe', ['email' => 'bad-email'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_duplicate_subscription_does_not_create_duplicate_and_unsubscribed_is_not_silently_reactivated(): void
    {
        $this->postJson('/api/v1/newsletter/subscribe', ['email' => 'dup@example.com'])->assertStatus(201);

        // Duplicate subscribed email returns 200 without creating second row
        $this->postJson('/api/v1/newsletter/subscribe', ['email' => 'DUP@EXAMPLE.COM'])
            ->assertStatus(200)
            ->assertJsonPath('data.already_subscribed', true);

        $this->assertEquals(1, NewsletterSubscriber::where('email', 'dup@example.com')->count());

        // Unsubscribe via token
        $rawToken = bin2hex(random_bytes(32));
        NewsletterSubscriber::where('email', 'dup@example.com')->update([
            'unsubscribe_token_hash' => hash('sha256', $rawToken),
        ]);

        $this->postJson('/api/v1/newsletter/unsubscribe', ['token' => $rawToken])
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertEquals('unsubscribed', NewsletterSubscriber::where('email', 'dup@example.com')->first()->status);

        // Resubmitting unsubscribed email must NOT silently reactivate it
        $this->postJson('/api/v1/newsletter/subscribe', ['email' => 'dup@example.com'])
            ->assertStatus(409)
            ->assertJsonPath('data.status', 'unsubscribed');

        $this->assertEquals('unsubscribed', NewsletterSubscriber::where('email', 'dup@example.com')->first()->status);
    }

    public function test_newsletter_subscription_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/newsletter/subscribe', ['email' => "rl{$i}@example.com"])
                ->assertStatus(201);
        }

        $this->postJson('/api/v1/newsletter/subscribe', ['email' => 'rl6@example.com'])
            ->assertStatus(429);
    }

    public function test_admin_newsletter_authorization_and_status_management(): void
    {
        $sub = NewsletterSubscriber::create([
            'email' => 'sub.admin@example.com',
            'status' => 'subscribed',
            'unsubscribe_token_hash' => hash('sha256', bin2hex(random_bytes(32))),
            'subscribed_at' => now(),
        ]);

        // Unauthorized staff blocked
        $productManager = $this->userWithRole(UserRole::PRODUCT_MANAGER->value);
        $this->actingAs($productManager)->get(route('admin.newsletter'))->assertForbidden();
        $this->actingAs($productManager)->post(route('admin.newsletter.status', $sub), ['status' => 'unsubscribed'])->assertForbidden();

        // Authorized staff allowed
        $support = $this->userWithRole(UserRole::CUSTOMER_SUPPORT->value);
        $this->actingAs($support)->get(route('admin.newsletter'))->assertOk()->assertSee('sub.admin@example.com');

        $this->actingAs($support)->post(route('admin.newsletter.status', $sub), ['status' => 'unsubscribed'])
            ->assertRedirect();

        $this->assertEquals('unsubscribed', $sub->fresh()->status);
        $this->assertNotNull($sub->fresh()->unsubscribed_at);
    }
}
