<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Models\EmailLog;
use App\Models\EmailVerificationOtp;
use App\Models\User;
use App\Services\EmailOtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;

class OtpExpiryAndResendUnitTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_otp_configuration_and_route_throttles_match_security_policy(): void
    {
        $this->assertSame(15, (int) config('auth.otp.expiry_minutes'));
        $this->assertSame(5, (int) config('auth.otp.max_attempts'));
        $this->assertSame(60, (int) config('auth.otp.resend_cooldown_seconds'));
        $this->assertSame(10, (int) config('auth.rate_limiting.otp_verify'));
        $this->assertSame(3, (int) config('auth.rate_limiting.otp_resend'));

        $routes = Route::getRoutes();
        $verifyRoute = collect($routes->getRoutes())->first(fn ($r) => $r->uri() === 'api/v1/auth/activation/verify');
        $resendRoute = collect($routes->getRoutes())->first(fn ($r) => $r->uri() === 'api/v1/auth/activation/resend');

        $this->assertNotNull($verifyRoute);
        $this->assertNotNull($resendRoute);
        $this->assertContains('throttle:auth.otp-verify', $verifyRoute->gatherMiddleware());
        $this->assertContains('throttle:auth.otp-resend', $resendRoute->gatherMiddleware());

        // Verify RateLimiter keys include both IP and email|IP
        $verifyLimiter = RateLimiter::limiter('auth.otp-verify');
        $resendLimiter = RateLimiter::limiter('auth.otp-resend');
        $this->assertNotNull($verifyLimiter);
        $this->assertNotNull($resendLimiter);

        $req = Request::create('/api/v1/auth/activation/resend', 'POST', ['email' => 'User@Example.com']);
        $req->server->set('REMOTE_ADDR', '203.0.113.10');
        $limits = $resendLimiter($req);
        $this->assertCount(2, $limits);
        $this->assertSame('203.0.113.10', $limits[0]->key);
        $this->assertSame('user@example.com|203.0.113.10', $limits[1]->key);
        $this->assertSame(3, $limits[0]->maxAttempts);
    }

    #[RunInSeparateProcess]
    public function test_verify_succeeds_before_expiry_and_within_attempt_limit(): void
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(fn ($cb) => $cb());

        $userAlias = Mockery::mock('alias:' . User::class);
        $user = clone $userAlias;
        $user->id = 10;
        $user->status = 'pending_activation';
        $user->shouldReceive('update')->once()->with(Mockery::on(function (array $data): bool {
            return ($data['status'] ?? null) === 'active'
                && array_key_exists('activation_token', $data)
                && $data['activation_token'] === null
                && isset($data['email_verified_at']);
        }))->andReturnTrue();
        $tokenObj = new class {
            public string $plainTextToken = 'sanctum-test-token';
        };
        $user->shouldReceive('createToken')->with('auth-token')->once()->andReturn($tokenObj);
        $user->shouldReceive('fresh')->once()->andReturnSelf();
        $user->shouldReceive('load')->with('customerProfile', 'addresses', 'roles')->once()->andReturnSelf();

        $userQ = Mockery::mock();
        $userQ->shouldReceive('first')->once()->andReturn($user);
        $userAlias->shouldReceive('where')->with('email', 'ok@example.com')->once()->andReturn($userQ);

        $otpAlias = Mockery::mock('alias:' . EmailVerificationOtp::class);
        $record = clone $otpAlias;
        $record->otp_hash = Hash::make('246810');
        $record->expires_at = now()->addMinutes(10);
        $record->attempts = 4;
        $record->max_attempts = 5;
        $record->consumed_at = null;
        $record->invalidated_at = null;
        $record->shouldReceive('update')->once()->with(Mockery::on(fn (array $d) => isset($d['consumed_at'])))->andReturnTrue();

        $otpQ = Mockery::mock();
        $otpQ->shouldReceive('where')->with('purpose', EmailOtpService::PURPOSE_ACCOUNT_ACTIVATION)->once()->andReturnSelf();
        $otpQ->shouldReceive('whereNull')->with('consumed_at')->once()->andReturnSelf();
        $otpQ->shouldReceive('whereNull')->with('invalidated_at')->once()->andReturnSelf();
        $otpQ->shouldReceive('latest')->with('id')->once()->andReturnSelf();
        $otpQ->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $otpQ->shouldReceive('first')->once()->andReturn($record);
        $otpAlias->shouldReceive('where')->with('user_id', 10)->once()->andReturn($otpQ);

        $res = (new EmailOtpService())->verifyActivationOtp('ok@example.com', '246810');
        $this->assertSame('sanctum-test-token', $res['token']);
    }

    #[RunInSeparateProcess]
    public function test_expired_otp_is_rejected_and_invalidated(): void
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(fn ($cb) => $cb());

        $userAlias = Mockery::mock('alias:' . User::class);
        $user = clone $userAlias;
        $user->id = 11;
        $user->status = 'pending_activation';
        $user->shouldNotReceive('update');

        $userQ = Mockery::mock();
        $userQ->shouldReceive('first')->once()->andReturn($user);
        $userAlias->shouldReceive('where')->with('email', 'expired@example.com')->once()->andReturn($userQ);

        $otpAlias = Mockery::mock('alias:' . EmailVerificationOtp::class);
        $record = clone $otpAlias;
        $record->otp_hash = Hash::make('123456');
        $record->expires_at = now()->subSecond();
        $record->attempts = 0;
        $record->max_attempts = 5;
        $record->consumed_at = null;
        $record->invalidated_at = null;
        $record->shouldReceive('update')->once()->with(Mockery::on(fn (array $d) => isset($d['invalidated_at'])))->andReturnTrue();

        $otpQ = Mockery::mock();
        $otpQ->shouldReceive('where')->with('purpose', EmailOtpService::PURPOSE_ACCOUNT_ACTIVATION)->once()->andReturnSelf();
        $otpQ->shouldReceive('whereNull')->with('consumed_at')->once()->andReturnSelf();
        $otpQ->shouldReceive('whereNull')->with('invalidated_at')->once()->andReturnSelf();
        $otpQ->shouldReceive('latest')->with('id')->once()->andReturnSelf();
        $otpQ->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $otpQ->shouldReceive('first')->once()->andReturn($record);
        $otpAlias->shouldReceive('where')->with('user_id', 11)->once()->andReturn($otpQ);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Your verification code has expired. Please request a new code.');
        (new EmailOtpService())->verifyActivationOtp('expired@example.com', '123456');
    }

    #[RunInSeparateProcess]
    public function test_wrong_otp_on_fifth_attempt_invalidates_and_sixth_attempt_is_rejected(): void
    {
        DB::shouldReceive('transaction')->twice()->andReturnUsing(fn ($cb) => $cb());

        $userAlias = Mockery::mock('alias:' . User::class);
        $user = clone $userAlias;
        $user->id = 12;
        $user->status = 'pending_activation';

        $userQ = Mockery::mock();
        $userQ->shouldReceive('first')->twice()->andReturn($user);
        $userAlias->shouldReceive('where')->with('email', 'attempts@example.com')->twice()->andReturn($userQ);

        $otpAlias = Mockery::mock('alias:' . EmailVerificationOtp::class);

        // 5th attempt (attempts=4 -> 5, sets invalidated_at)
        $rec5 = clone $otpAlias;
        $rec5->otp_hash = Hash::make('999999');
        $rec5->expires_at = now()->addMinutes(10);
        $rec5->attempts = 4;
        $rec5->max_attempts = 5;
        $rec5->consumed_at = null;
        $rec5->invalidated_at = null;
        $rec5->shouldReceive('update')->once()->with(Mockery::on(fn (array $d) => $d['attempts'] === 5 && isset($d['invalidated_at'])))->andReturnTrue();

        // 6th attempt even with real code when attempts >= max_attempts
        $rec6 = clone $otpAlias;
        $rec6->otp_hash = Hash::make('999999');
        $rec6->expires_at = now()->addMinutes(10);
        $rec6->attempts = 5;
        $rec6->max_attempts = 5;
        $rec6->consumed_at = null;
        $rec6->invalidated_at = null;
        $rec6->shouldReceive('update')->once()->with(Mockery::on(fn (array $d) => isset($d['invalidated_at'])))->andReturnTrue();

        $otpQ = Mockery::mock();
        $otpQ->shouldReceive('where')->with('purpose', EmailOtpService::PURPOSE_ACCOUNT_ACTIVATION)->twice()->andReturnSelf();
        $otpQ->shouldReceive('whereNull')->with('consumed_at')->twice()->andReturnSelf();
        $otpQ->shouldReceive('whereNull')->with('invalidated_at')->twice()->andReturnSelf();
        $otpQ->shouldReceive('latest')->with('id')->twice()->andReturnSelf();
        $otpQ->shouldReceive('lockForUpdate')->twice()->andReturnSelf();
        $otpQ->shouldReceive('first')->twice()->andReturn($rec5, $rec6);
        $otpAlias->shouldReceive('where')->with('user_id', 12)->twice()->andReturn($otpQ);

        $service = new EmailOtpService();

        try {
            $service->verifyActivationOtp('attempts@example.com', '000000');
            $this->fail('Expected ValidationException on 5th wrong attempt.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Maximum verification attempts exceeded', $e->errors()['code'][0]);
        }

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Maximum verification attempts exceeded. Please request a new code.');
        $service->verifyActivationOtp('attempts@example.com', '999999');
    }

    #[RunInSeparateProcess]
    public function test_resend_enforces_locked_60s_cooldown_and_allows_recovery_when_last_sent_at_is_null(): void
    {
        Mail::fake();
        DB::shouldReceive('transaction')->twice()->andReturnUsing(fn ($cb) => $cb());

        $userAlias = Mockery::mock('alias:' . User::class);
        $user = clone $userAlias;
        $user->id = 13;
        $user->name = 'Cooldown User';
        $user->email = 'cooldown@example.com';

        $lockQ = Mockery::mock();
        $lockQ->shouldReceive('lockForUpdate')->twice()->andReturnSelf();
        $lockQ->shouldReceive('first')->twice()->andReturn($user);
        $userAlias->shouldReceive('where')->with('id', 13)->twice()->andReturn($lockQ);

        $otpAlias = Mockery::mock('alias:' . EmailVerificationOtp::class);

        // 1. Recent OTP sent 10s ago -> blocked by 60s cooldown
        $recentSent = clone $otpAlias;
        $recentSent->last_sent_at = now()->subSeconds(10);

        $cooldownQ1 = Mockery::mock();
        $cooldownQ1->shouldReceive('where')->with('purpose', EmailOtpService::PURPOSE_ACCOUNT_ACTIVATION)->once()->andReturnSelf();
        $cooldownQ1->shouldReceive('whereNull')->with('consumed_at')->once()->andReturnSelf();
        $cooldownQ1->shouldReceive('whereNull')->with('invalidated_at')->once()->andReturnSelf();
        $cooldownQ1->shouldReceive('latest')->with('id')->once()->andReturnSelf();
        $cooldownQ1->shouldReceive('first')->once()->andReturn($recentSent);

        // 2. Failed-mail recovery OTP (last_sent_at = null) -> allowed immediately & invalidates prior OTP
        $failedRecovery = clone $otpAlias;
        $failedRecovery->last_sent_at = null;

        $cooldownQ2 = Mockery::mock();
        $cooldownQ2->shouldReceive('where')->with('purpose', EmailOtpService::PURPOSE_ACCOUNT_ACTIVATION)->once()->andReturnSelf();
        $cooldownQ2->shouldReceive('whereNull')->with('consumed_at')->once()->andReturnSelf();
        $cooldownQ2->shouldReceive('whereNull')->with('invalidated_at')->once()->andReturnSelf();
        $cooldownQ2->shouldReceive('latest')->with('id')->once()->andReturnSelf();
        $cooldownQ2->shouldReceive('first')->once()->andReturn($failedRecovery);

        $invQ = Mockery::mock();
        $invQ->shouldReceive('where')->with('purpose', EmailOtpService::PURPOSE_ACCOUNT_ACTIVATION)->once()->andReturnSelf();
        $invQ->shouldReceive('whereNull')->with('consumed_at')->once()->andReturnSelf();
        $invQ->shouldReceive('whereNull')->with('invalidated_at')->once()->andReturnSelf();
        $invQ->shouldReceive('update')->once()->with(Mockery::on(fn (array $d) => isset($d['invalidated_at'])))->andReturn(1);

        $otpAlias->shouldReceive('where')->with('user_id', 13)->times(3)->andReturn($cooldownQ1, $cooldownQ2, $invQ);

        $newOtp = clone $otpAlias;
        $newOtp->id = 99;
        $otpAlias->shouldReceive('create')->once()->andReturn($newOtp);

        $emailLogAlias = Mockery::mock('alias:' . EmailLog::class);
        $emailLogAlias->shouldReceive('create')->once()->andReturnTrue();

        $service = new EmailOtpService();

        try {
            $service->issueActivationOtp($user, true, true);
            $this->fail('Expected ValidationException for 60s cooldown.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Please wait', $e->errors()['email'][0]);
        }

        $this->assertTrue($service->issueActivationOtp($user, true, true));
    }

    #[RunInSeparateProcess]
    public function test_verify_commits_incremented_attempts_before_throwing_validation_exception(): void
    {
        $transactionCommitted = false;
        DB::shouldReceive('transaction')->once()->andReturnUsing(function ($cb) use (&$transactionCommitted) {
            // If an exception escaped the closure, $transactionCommitted would remain false
            $result = $cb();
            $transactionCommitted = true;
            return $result;
        });

        $userAlias = Mockery::mock('alias:' . User::class);
        $user = clone $userAlias;
        $user->id = 14;
        $user->status = 'pending_activation';

        $userQ = Mockery::mock();
        $userQ->shouldReceive('first')->once()->andReturn($user);
        $userAlias->shouldReceive('where')->with('email', 'commit@example.com')->once()->andReturn($userQ);

        $otpAlias = Mockery::mock('alias:' . EmailVerificationOtp::class);
        $record = clone $otpAlias;
        $record->otp_hash = Hash::make('777777');
        $record->expires_at = now()->addMinutes(10);
        $record->attempts = 0;
        $record->max_attempts = 5;
        $record->consumed_at = null;
        $record->invalidated_at = null;
        $record->shouldReceive('update')->once()->with(['attempts' => 1])->andReturnTrue();

        $otpQ = Mockery::mock();
        $otpQ->shouldReceive('where')->with('purpose', EmailOtpService::PURPOSE_ACCOUNT_ACTIVATION)->once()->andReturnSelf();
        $otpQ->shouldReceive('whereNull')->with('consumed_at')->once()->andReturnSelf();
        $otpQ->shouldReceive('whereNull')->with('invalidated_at')->once()->andReturnSelf();
        $otpQ->shouldReceive('latest')->with('id')->once()->andReturnSelf();
        $otpQ->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $otpQ->shouldReceive('first')->once()->andReturn($record);
        $otpAlias->shouldReceive('where')->with('user_id', 14)->once()->andReturn($otpQ);

        try {
            (new EmailOtpService())->verifyActivationOtp('commit@example.com', '000000');
            $this->fail('Expected ValidationException for wrong OTP.');
        } catch (ValidationException $e) {
            $this->assertTrue($transactionCommitted, 'DB::transaction closure must return cleanly so attempts=1 commits before ValidationException is thrown.');
            $this->assertSame('Invalid or expired verification code.', $e->errors()['code'][0]);
        }
    }
}
