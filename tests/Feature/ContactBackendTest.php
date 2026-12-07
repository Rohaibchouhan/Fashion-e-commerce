<?php

namespace Tests\Feature;

require_once __DIR__ . '/../TestCase.php';

use App\Enums\UserRole;
use App\Mail\ContactMessageNotificationMail;
use App\Models\ContactMessage;
use App\Models\EmailLog;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class ContactBackendTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        RateLimiter::clear('contact.submit|127.0.0.1');
    }

    protected function userWithRole(string $roleSlug): User
    {
        $role = Role::where('slug', $roleSlug)->firstOrFail();
        $user = User::factory()->create(['status' => 'active']);
        $user->roles()->sync([$role->id]);

        return $user;
    }

    public function test_successful_contact_submission_persists_message_and_queues_notification(): void
    {
        Mail::fake();
        config(['mail.contact_recipient' => 'concierge@wearday.test']);

        $response = $this->postJson('/api/v1/contact', [
            'name' => 'Jane Doe',
            'email' => 'jane.doe@example.com',
            'order_number' => 'WD-10045',
            'topic' => 'order_inquiry',
            'message' => 'Hello, I would like an update on my recent linen jacket order.',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['id', 'ticket_number', 'status', 'created_at']]);

        $ticket = $response->json('data.ticket_number');
        $this->assertStringStartsWith('WD-MSG-', $ticket);

        $this->assertDatabaseHas('contact_messages', [
            'ticket_number' => $ticket,
            'email' => 'jane.doe@example.com',
            'order_number' => 'WD-10045',
            'topic' => 'order_inquiry',
            'status' => 'unread',
        ]);

        Mail::assertQueued(ContactMessageNotificationMail::class, function ($mail) {
            return $mail->hasTo('concierge@wearday.test');
        });

        $this->assertDatabaseHas('email_logs', [
            'recipient_email' => 'concierge@wearday.test',
            'template_name' => 'emails.contact.notification',
            'status' => 'queued',
        ]);
    }

    public function test_contact_submission_validates_required_fields_and_invalid_email(): void
    {
        $this->postJson('/api/v1/contact', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'topic', 'message']);

        $this->postJson('/api/v1/contact', [
            'name' => 'Jane Doe',
            'email' => 'not-an-email',
            'topic' => 'sizing',
            'message' => 'Please advise on chest measurements for size M.',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_contact_submission_is_rate_limited(): void
    {
        Mail::fake();

        $payload = [
            'name' => 'Spam Tester',
            'email' => 'spam@example.com',
            'topic' => 'general',
            'message' => 'Testing rate limit enforcement on the contact endpoint.',
        ];

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/contact', $payload)->assertStatus(201);
        }

        $this->postJson('/api/v1/contact', $payload)->assertStatus(429);
    }

    public function test_unauthorized_staff_cannot_access_admin_contacts_and_authorized_staff_can_manage_status(): void
    {
        $message = ContactMessage::create([
            'ticket_number' => 'WD-MSG-TEST01',
            'name' => 'Alex Customer',
            'email' => 'alex@example.com',
            'topic' => 'returns',
            'message' => 'Need help returning a pair of trousers.',
            'status' => 'unread',
        ]);

        // Unauthorized staff (product_manager lacks customers.view / customers.manage)
        $productManager = $this->userWithRole(UserRole::PRODUCT_MANAGER->value);
        $this->actingAs($productManager)->get(route('admin.contacts'))->assertForbidden();
        $this->actingAs($productManager)->get(route('admin.contacts.show', $message))->assertForbidden();
        $this->actingAs($productManager)->post(route('admin.contacts.status', $message), ['status' => 'resolved'])->assertForbidden();

        // Authorized staff (customer_support has customers.view & customers.manage)
        $support = $this->userWithRole(UserRole::CUSTOMER_SUPPORT->value);
        $this->actingAs($support)->get(route('admin.contacts'))->assertOk()->assertSee('WD-MSG-TEST01');

        // Viewing unread message marks it read
        $this->actingAs($support)->get(route('admin.contacts.show', $message))->assertOk();
        $this->assertEquals('read', $message->fresh()->status);

        // Updating status to resolved records resolved_by and resolved_at
        $this->actingAs($support)->post(route('admin.contacts.status', $message), [
            'status' => 'resolved',
            'admin_notes' => 'Sent return label instructions.',
        ])->assertRedirect();

        $fresh = $message->fresh();
        $this->assertEquals('resolved', $fresh->status);
        $this->assertEquals($support->id, $fresh->resolved_by);
        $this->assertNotNull($fresh->resolved_at);
        $this->assertEquals('Sent return label instructions.', $fresh->admin_notes);
    }
}
