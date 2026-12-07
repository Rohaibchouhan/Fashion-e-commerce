<?php

namespace Tests\Feature;

require_once __DIR__ . '/../TestCase.php';

use App\Enums\UserRole;
use App\Mail\EmailActivationOtpMail;
use App\Models\EmailVerificationOtp;
use App\Models\Role;
use App\Models\User;
use App\Services\EmailOtpService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class EmailActivationOtpTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        RateLimiter::clear('auth.otp-verify|127.0.0.1');
        RateLimiter::clear('auth.otp-resend|127.0.0.1');
    }

    public function test_registration_creates_pending_user_hashes_otp_and_queues_email_without_plaintext_log(): void
    {
        Mail::fake();

        $capturedOtp = null;
        $res = $this->postJson('/api/v1/auth/register', [
            'name' => 'New Shopper',
            'email' => 'new.shopper@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.requires_activation', true)
            ->assertJsonPath('data.token', null);

        $user = User::where('email', 'new.shopper@example.com')->firstOrFail();
        $this->assertEquals('pending_activation', $user->status);
        $this->assertNull($user->email_verified_at);

        // Unverified user cannot log in or access protected account endpoints
        $this->postJson('/api/v1/auth/login', [
            'email' => 'new.shopper@example.com',
            'password' => 'Password123!',
        ])->assertStatus(422);

        $otpRecord = EmailVerificationOtp::where('user_id', $user->id)->firstOrFail();
        $this->assertEquals(6, strlen($otpRecord->otp_hash) > 6 ? 6 : 0); // Must be bcrypt/argon hash, never 6-char plaintext
        $this->assertNotEquals(6, strlen($otpRecord->otp_hash));

        Mail::assertQueued(EmailActivationOtpMail::class, function ($mail) use (&$capturedOtp, $user) {
            $capturedOtp = $mail->otp;
            return $mail->hasTo($user->email) && strlen($mail->otp) === 6;
        });

        // EmailLog must not contain plaintext OTP
        $this->assertDatabaseHas('email_logs', [
            'recipient_email' => 'new.shopper@example.com',
            'template_name' => 'emails.auth.activation-otp',
            'status' => 'queued',
        ]);
        $logRow = \App\Models\EmailLog::where('recipient_email', 'new.shopper@example.com')->latest('id')->first();
        $this->assertStringNotContainsString($capturedOtp, json_encode($logRow->payload));

        // Successful verification marks user active, verified, and issues token
        $verifyRes = $this->postJson('/api/v1/auth/activation/verify', [
            'email' => 'new.shopper@example.com',
            'code' => $capturedOtp,
        ]);

        $verifyRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['user', 'token']]);

        $this->assertEquals('active', $user->fresh()->status);
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertNotNull($otpRecord->fresh()->consumed_at);

        // Single-use enforcement: reusing the same OTP fails
        $this->postJson('/api/v1/auth/activation/verify', [
            'email' => 'new.shopper@example.com',
            'code' => $capturedOtp,
        ])->assertStatus(422);
    }

    public function test_incorrect_and_expired_otp_are_rejected_and_max_attempts_invalidates(): void
    {
        $user = User::factory()->create(['status' => 'pending_activation', 'email_verified_at' => null]);

        // 1. Expired OTP rejected
        EmailVerificationOtp::create([
            'user_id' => $user->id,
            'purpose' => EmailOtpService::PURPOSE_ACCOUNT_ACTIVATION,
            'otp_hash' => Hash::make('123456'),
            'expires_at' => now()->subMinute(),
            'attempts' => 0,
            'max_attempts' => 5,
            'last_sent_at' => now()->subMinutes(20),
        ]);

        $this->postJson('/api/v1/auth/activation/verify', [
            'email' => $user->email,
            'code' => '123456',
        ])->assertStatus(422);

        // 2. Active OTP rejects wrong code and locks after max_attempts (5)
        $activeOtp = EmailVerificationOtp::create([
            'user_id' => $user->id,
            'purpose' => EmailOtpService::PURPOSE_ACCOUNT_ACTIVATION,
            'otp_hash' => Hash::make('654321'),
            'expires_at' => now()->addMinutes(15),
            'attempts' => 0,
            'max_attempts' => 5,
            'last_sent_at' => now(),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/activation/verify', [
                'email' => $user->email,
                'code' => '000000',
            ])->assertStatus(422);
        }

        $this->assertEquals(5, $activeOtp->fresh()->attempts);
        $this->assertNotNull($activeOtp->fresh()->invalidated_at);

        // Even the real code now fails because max attempts exceeded
        $this->postJson('/api/v1/auth/activation/verify', [
            'email' => $user->email,
            'code' => '654321',
        ])->assertStatus(422);
    }

    public function test_resend_invalidates_previous_otp_and_rate_limits_requests(): void
    {
        Mail::fake();

        $user = User::factory()->create(['status' => 'pending_activation', 'email_verified_at' => null]);
        $firstOtp = EmailVerificationOtp::create([
            'user_id' => $user->id,
            'purpose' => EmailOtpService::PURPOSE_ACCOUNT_ACTIVATION,
            'otp_hash' => Hash::make('111111'),
            'expires_at' => now()->addMinutes(15),
            'attempts' => 0,
            'max_attempts' => 5,
            'last_sent_at' => now()->subMinutes(5),
        ]);

        $this->postJson('/api/v1/auth/activation/resend', [
            'email' => $user->email,
        ])->assertOk();

        $this->assertNotNull($firstOtp->fresh()->invalidated_at);

        // Old OTP 111111 must be rejected
        $this->postJson('/api/v1/auth/activation/verify', [
            'email' => $user->email,
            'code' => '111111',
        ])->assertStatus(422);

        // Unknown email returns generic 200 (no enumeration)
        $this->postJson('/api/v1/auth/activation/resend', [
            'email' => 'nonexistent@example.com',
        ])->assertOk();

        // Rate limit on resend (3/min)
        $this->postJson('/api/v1/auth/activation/resend', ['email' => 'other@example.com'])->assertOk();
        $this->postJson('/api/v1/auth/activation/resend', ['email' => 'other2@example.com'])->assertStatus(429);
    }

    public function test_pending_activation_user_is_blocked_from_protected_account_routes(): void
    {
        $pendingUser = User::factory()->create(['status' => 'pending_activation', 'email_verified_at' => null]);
        $customerRole = Role::where('slug', UserRole::CUSTOMER->value)->first();
        if ($customerRole) {
            $pendingUser->roles()->syncWithoutDetaching([$customerRole->id]);
        }

        $this->actingAs($pendingUser, 'sanctum')
            ->getJson('/api/v1/auth/me')
            ->assertStatus(403);
    }
}
