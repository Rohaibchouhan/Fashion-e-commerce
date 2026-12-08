<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Http\Requests\Auth\CustomerProfileRequest;
use App\Http\Resources\UserResource;
use App\Models\EmailLog;
use App\Models\EmailVerificationOtp;
use App\Models\Role;
use App\Models\User;
use App\Services\AuthService;
use App\Services\EmailOtpService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use RuntimeException;
use Tests\TestCase;

class CustomerProfileUnitTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_profile_routes_require_sanctum_and_active_user_middleware(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes());

        $meRoute = $routes->first(fn ($r) => $r->uri() === 'api/v1/auth/me' && in_array('GET', $r->methods(), true));
        $profileRoute = $routes->first(fn ($r) => $r->uri() === 'api/v1/auth/profile' && in_array('PUT', $r->methods(), true));

        $this->assertNotNull($meRoute);
        $this->assertNotNull($profileRoute);

        $this->assertContains('auth:sanctum', $meRoute->gatherMiddleware());
        $this->assertContains('active.user', $meRoute->gatherMiddleware());
        $this->assertContains('auth:sanctum', $profileRoute->gatherMiddleware());
        $this->assertContains('active.user', $profileRoute->gatherMiddleware());
    }

    public function test_customer_profile_request_normalizes_accepts_all_supported_fields_and_rejects_unsupported_fields(): void
    {
        $guestRequest = CustomerProfileRequest::create('/api/v1/auth/profile', 'PUT', []);
        $guestRequest->setUserResolver(fn () => null);
        $this->assertFalse($guestRequest->authorize());

        $user = new User();
        $user->id = 42;

        $authRequest = CustomerProfileRequest::create('/api/v1/auth/profile', 'PUT', [
            'name' => 'Jane Doe',
            'email' => '  Customer.New@Example.COM  ',
            'phone' => '+1 (555) 123-4567',
            'avatar' => 'https://cdn.example.com/avatar.jpg',
            'date_of_birth' => '1995-04-12',
            'gender' => 'women',
            'preferred_currency' => ' eur ',
            'marketing_opt_in' => true,
        ]);
        $authRequest->setUserResolver(fn () => $user);

        $this->assertTrue($authRequest->authorize());

        $prepareMethod = new \ReflectionMethod(CustomerProfileRequest::class, 'prepareForValidation');
        $prepareMethod->setAccessible(true);
        $prepareMethod->invoke($authRequest);

        $this->assertSame('customer.new@example.com', $authRequest->input('email'));
        $this->assertSame('EUR', $authRequest->input('preferred_currency'));

        $rules = $authRequest->rules();
        $this->assertStringContainsString('unique:users,email,42', $rules['email']);
        $this->assertSame('prohibited', $rules['first_name']);
        $this->assertSame('prohibited', $rules['last_name']);
        $this->assertSame('nullable|string|max:500', $rules['avatar']);
        $this->assertSame('nullable|date|before:today', $rules['date_of_birth']);

        // Strip DB-backed unique rule for pure unit validation
        $unitRules = $rules;
        $unitRules['email'] = 'nullable|string|email|max:255';

        $validValidator = Validator::make($authRequest->all(), $unitRules, $authRequest->messages());
        $this->assertFalse($validValidator->fails());

        $unsupportedValidator = Validator::make([
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'phone' => 'invalid!phone',
            'gender' => 'invalid-gender',
            'date_of_birth' => '2999-01-01',
        ], $unitRules, $authRequest->messages());

        $this->assertTrue($unsupportedValidator->fails());
        $errors = $unsupportedValidator->errors()->toArray();
        $this->assertArrayHasKey('first_name', $errors);
        $this->assertArrayHasKey('last_name', $errors);
        $this->assertArrayHasKey('phone', $errors);
        $this->assertArrayHasKey('gender', $errors);
        $this->assertArrayHasKey('date_of_birth', $errors);
    }

    public function test_update_profile_persists_all_supported_fields_including_customer_profile_columns(): void
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->id = 12;
        $user->name = 'Original Name';
        $user->email = 'customer@example.com';
        $user->status = 'active';

        $profileRelation = Mockery::mock(HasOne::class);
        $profileRelation->shouldReceive('updateOrCreate')
            ->once()
            ->with(
                ['user_id' => 12],
                [
                    'date_of_birth' => '1994-06-15',
                    'gender' => 'men',
                    'preferred_currency' => 'GBP',
                    'marketing_opt_in' => false,
                ]
            )
            ->andReturn(new \App\Models\CustomerProfile());

        $user->shouldReceive('update')
            ->once()
            ->with([
                'name' => 'New Name',
                'phone' => '+15550199',
                'avatar' => 'https://cdn.example.com/new.png',
            ])
            ->andReturn(true);
        $user->shouldReceive('customerProfile')->once()->andReturn($profileRelation);
        $user->shouldNotReceive('tokens');
        $user->shouldReceive('fresh')
            ->once()
            ->with(['customerProfile', 'addresses', 'roles'])
            ->andReturnSelf();

        DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(fn (callable $callback) => $callback());

        $otpService = Mockery::mock(EmailOtpService::class);
        $otpService->shouldNotReceive('issueActivationOtp');

        $service = new AuthService($otpService);
        $result = $service->updateProfile($user, [
            'name' => '  New Name ',
            'email' => 'Customer@Example.COM',
            'phone' => ' +15550199 ',
            'avatar' => 'https://cdn.example.com/new.png',
            'date_of_birth' => '1994-06-15',
            'gender' => 'men',
            'preferred_currency' => ' gbp ',
            'marketing_opt_in' => false,
        ]);

        $this->assertSame($user, $result);
    }

    public function test_update_profile_preserves_omitted_fields_and_ignores_protected_fields(): void
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->id = 10;
        $user->name = 'Original Name';
        $user->email = 'customer@example.com';
        $user->status = 'active';

        $user->shouldReceive('update')
            ->once()
            ->with(['name' => 'Updated Name'])
            ->andReturn(true);
        $user->shouldNotReceive('customerProfile');
        $user->shouldNotReceive('tokens');
        $user->shouldReceive('fresh')
            ->once()
            ->with(['customerProfile', 'addresses', 'roles'])
            ->andReturnSelf();

        DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(fn (callable $callback) => $callback());

        $otpService = Mockery::mock(EmailOtpService::class);
        $otpService->shouldNotReceive('issueActivationOtp');

        $service = new AuthService($otpService);
        $result = $service->updateProfile($user, [
            'name' => '  Updated Name  ',
            'role' => 'admin',
            'status' => 'suspended',
            'id' => 999,
            'email_verified_at' => '2026-01-01T00:00:00Z',
            'activation_token' => 'tampered-token',
        ]);

        $this->assertSame($user, $result);
    }

    public function test_update_profile_revokes_tokens_inside_transaction_and_issues_otp_after_commit(): void
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->id = 15;
        $user->name = 'Jane Doe';
        $user->email = 'old@example.com';
        $user->status = 'active';

        $sequence = [];

        $tokensRelation = Mockery::mock(MorphMany::class);
        $tokensRelation->shouldReceive('delete')->once()->andReturnUsing(function () use (&$sequence) {
            $sequence[] = 'tokens_deleted';
            return 1;
        });

        $user->shouldReceive('update')
            ->once()
            ->with([
                'email' => 'new@example.com',
                'email_verified_at' => null,
                'status' => 'pending_activation',
            ])
            ->andReturnUsing(function () use (&$sequence) {
                $sequence[] = 'user_updated';
                return true;
            });
        $user->shouldReceive('tokens')->once()->andReturn($tokensRelation);
        $user->shouldReceive('fresh')
            ->once()
            ->with(['customerProfile', 'addresses', 'roles'])
            ->andReturnSelf();

        DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(function (callable $callback) use (&$sequence) {
                $sequence[] = 'tx_begin';
                $res = $callback();
                $sequence[] = 'tx_commit';
                return $res;
            });

        $otpService = Mockery::mock(EmailOtpService::class);
        $otpService->shouldReceive('issueActivationOtp')
            ->once()
            ->with($user, false, false)
            ->andReturnUsing(function () use (&$sequence) {
                $sequence[] = 'otp_issued';
                return true;
            });

        $service = new AuthService($otpService);
        $result = $service->updateProfile($user, [
            'email' => '  NEW@Example.COM ',
        ]);

        $this->assertSame($user, $result);
        $this->assertSame(
            ['tx_begin', 'user_updated', 'tokens_deleted', 'tx_commit', 'otp_issued'],
            $sequence
        );
    }

    #[RunInSeparateProcess]
    public function test_otp_dispatch_failure_after_email_change_resets_cooldown_for_resend_recovery(): void
    {
        Mail::fake();
        Mail::shouldReceive('to->queue')->once()->andThrow(new RuntimeException('Queue unavailable'));

        $user = new User();
        $user->id = 55;
        $user->name = 'Jane Doe';
        $user->email = 'new@example.com';

        $otpRecord = Mockery::mock(EmailVerificationOtp::class)->makePartial();
        $otpRecord->shouldReceive('update')->once()->with(['last_sent_at' => null])->andReturn(true);

        $emailLogMock = Mockery::mock('alias:' . EmailLog::class);
        $emailLogMock->shouldReceive('create')
            ->once()
            ->withArgs(fn (array $data) => $data['status'] === 'failed' && $data['recipient_email'] === 'new@example.com');

        $service = new EmailOtpService();
        $dispatched = $service->dispatchActivationOtpEmail($user, $otpRecord, '123456', 15, false);

        $this->assertFalse($dispatched);
    }

    #[RunInSeparateProcess]
    public function test_login_behavior_for_old_email_pending_activation_new_email_and_activated_new_email(): void
    {
        $userMock = Mockery::mock('alias:' . User::class);

        $pendingUser = clone $userMock;
        $pendingUser->id = 77;
        $pendingUser->email = 'new@example.com';
        $pendingUser->password = Hash::make('Secret123!');
        $pendingUser->status = 'pending_activation';
        $pendingUser->shouldReceive('isCustomer')->twice()->andReturn(true);
        $pendingUser->shouldReceive('isAdminStaff')->twice()->andReturn(false);

        $oldEmailQuery = Mockery::mock();
        $oldEmailQuery->shouldReceive('first')->once()->andReturn(null);

        $newEmailQuery = Mockery::mock();
        $newEmailQuery->shouldReceive('first')->twice()->andReturn($pendingUser);

        $userMock->shouldReceive('where')
            ->with('email', 'old@example.com')
            ->once()
            ->andReturn($oldEmailQuery);
        $userMock->shouldReceive('where')
            ->with('email', 'new@example.com')
            ->twice()
            ->andReturn($newEmailQuery);

        $authService = new AuthService(Mockery::mock(EmailOtpService::class));

        // 1. Old email cannot authenticate
        try {
            $authService->loginCustomer('old@example.com', 'Secret123!');
            $this->fail('Expected ValidationException for old email.');
        } catch (ValidationException $e) {
            $this->assertSame(
                ['The provided credentials do not match our records.'],
                $e->errors()['email']
            );
        }

        // 2. New email cannot authenticate while pending_activation
        try {
            $authService->loginCustomer('new@example.com', 'Secret123!');
            $this->fail('Expected ValidationException for pending_activation email.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('requires email activation', $e->errors()['email'][0]);
        }

        // 3. New email succeeds once status becomes active
        $pendingUser->status = 'active';
        $pendingUser->shouldReceive('createToken')
            ->once()
            ->with('auth-token')
            ->andReturn((object) ['plainTextToken' => 'plain-sanctum-token']);
        $pendingUser->shouldReceive('load')
            ->once()
            ->with('customerProfile', 'addresses', 'roles')
            ->andReturnSelf();

        $loginResult = $authService->loginCustomer('new@example.com', 'Secret123!');
        $this->assertSame('plain-sanctum-token', $loginResult['token']);
    }

    public function test_user_resource_excludes_sensitive_authentication_fields(): void
    {
        $user = new User();
        $user->id = 7;
        $user->name = 'Jane Doe';
        $user->email = 'jane@example.com';
        $user->status = 'active';
        $user->password = 'hashed-secret-password';
        $user->remember_token = 'secret-remember-token';
        $user->activation_token = 'secret-activation-token';
        $user->setRelation('roles', new EloquentCollection());
        $user->setRelation('addresses', new EloquentCollection());
        $user->setRelation('customerProfile', null);

        $payload = (new UserResource($user))->toArray(Request::create('/api/v1/auth/me', 'GET'));

        $this->assertSame('Jane Doe', $payload['name']);
        $this->assertSame('jane@example.com', $payload['email']);
        $this->assertSame('active', $payload['status']);
        $this->assertNull($payload['customerProfile']);
        $this->assertArrayNotHasKey('password', $payload);
        $this->assertArrayNotHasKey('remember_token', $payload);
        $this->assertArrayNotHasKey('activation_token', $payload);
    }

    public function test_user_resource_exposes_customer_profile_fields_and_excludes_internal_attributes(): void
    {
        $profile = new \App\Models\CustomerProfile([
            'user_id' => 7,
            'date_of_birth' => '1995-04-12',
            'gender' => 'women',
            'preferred_currency' => 'EUR',
            'marketing_opt_in' => true,
            'notes' => 'VIP internal staff note',
        ]);
        $profile->id = 99;

        $user = new User();
        $user->id = 7;
        $user->name = 'Jane Doe';
        $user->email = 'jane@example.com';
        $user->status = 'active';
        $user->avatar = 'https://cdn.example.com/avatar.png';
        $user->setRelation('roles', new EloquentCollection());
        $user->setRelation('addresses', new EloquentCollection());
        $user->setRelation('customerProfile', $profile);

        $payload = (new UserResource($user))->toArray(Request::create('/api/v1/auth/me', 'GET'));

        $this->assertSame('https://cdn.example.com/avatar.png', $payload['avatar']);
        $this->assertSame([
            'dateOfBirth' => '1995-04-12',
            'gender' => 'women',
            'preferredCurrency' => 'EUR',
            'marketingOptIn' => true,
        ], $payload['customerProfile']);

        $this->assertArrayNotHasKey('notes', $payload['customerProfile']);
        $this->assertArrayNotHasKey('user_id', $payload['customerProfile']);
        $this->assertArrayNotHasKey('id', $payload['customerProfile']);
    }

    public function test_user_resource_normalizes_nullable_customer_profile_values_consistently(): void
    {
        $profile = new \App\Models\CustomerProfile([
            'date_of_birth' => null,
            'gender' => null,
            'preferred_currency' => null,
            'marketing_opt_in' => null,
        ]);

        $user = new User();
        $user->id = 8;
        $user->name = 'Alex Smith';
        $user->email = 'alex@example.com';
        $user->status = 'active';
        $user->setRelation('roles', new EloquentCollection());
        $user->setRelation('addresses', new EloquentCollection());
        $user->setRelation('customerProfile', $profile);

        $payload = (new UserResource($user))->toArray(Request::create('/api/v1/auth/me', 'GET'));

        $this->assertSame([
            'dateOfBirth' => null,
            'gender' => 'unspecified',
            'preferredCurrency' => 'USD',
            'marketingOptIn' => false,
        ], $payload['customerProfile']);
    }
}
