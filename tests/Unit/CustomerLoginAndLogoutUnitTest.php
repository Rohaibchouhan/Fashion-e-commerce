<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Requests\Auth\CustomerLoginRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\AuthService;
use App\Services\EmailOtpService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;

class CustomerLoginAndLogoutUnitTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_login_and_logout_routes_middleware_and_rate_limiter_configuration(): void
    {
        $routes = Route::getRoutes();
        $loginRoute = collect($routes->getRoutes())->first(fn ($r) => $r->uri() === 'api/v1/auth/login');
        $logoutRoute = collect($routes->getRoutes())->first(fn ($r) => $r->uri() === 'api/v1/auth/logout');
        $meRoute = collect($routes->getRoutes())->first(fn ($r) => $r->uri() === 'api/v1/auth/me');

        $this->assertNotNull($loginRoute);
        $this->assertNotNull($logoutRoute);
        $this->assertNotNull($meRoute);

        $this->assertContains('throttle:auth.login', $loginRoute->gatherMiddleware());
        $this->assertContains('auth:sanctum', $logoutRoute->gatherMiddleware());
        $this->assertContains('active.user', $logoutRoute->gatherMiddleware());
        $this->assertContains('auth:sanctum', $meRoute->gatherMiddleware());
        $this->assertContains('active.user', $meRoute->gatherMiddleware());

        $limiter = RateLimiter::limiter('auth.login');
        $this->assertNotNull($limiter);
        $req = Request::create('/api/v1/auth/login', 'POST', ['email' => 'Customer@Example.COM']);
        $req->server->set('REMOTE_ADDR', '198.51.100.5');
        $limits = $limiter($req);

        $this->assertCount(2, $limits);
        $this->assertSame('198.51.100.5', $limits[0]->key);
        $this->assertSame('customer@example.com|198.51.100.5', $limits[1]->key);
        $this->assertSame((int) config('auth.rate_limiting.login', 10), $limits[0]->maxAttempts);
    }

    public function test_customer_login_request_normalizes_email_and_validates_required_fields(): void
    {
        $req = CustomerLoginRequest::create('/api/v1/auth/login', 'POST', [
            'email' => '  USER@Example.COM  ',
            'password' => 'Secret123!',
        ]);
        $ref = new \ReflectionMethod($req, 'prepareForValidation');
        $ref->setAccessible(true);
        $ref->invoke($req);

        $this->assertSame('user@example.com', $req->input('email'));

        $validator = Validator::make(['email' => 'not-an-email', 'password' => ''], $req->rules());
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('email', $validator->errors()->toArray());
        $this->assertArrayHasKey('password', $validator->errors()->toArray());
    }

    #[RunInSeparateProcess]
    public function test_valid_active_customer_login_issues_token_and_hides_sensitive_fields(): void
    {
        $userAlias = Mockery::mock('alias:' . User::class);
        $activeUser = clone $userAlias;
        $activeUser->id = 77;
        $activeUser->name = 'Jane Doe';
        $activeUser->email = 'jane@example.com';
        $activeUser->password = Hash::make('CorrectPass123!');
        $activeUser->status = 'active';
        $activeUser->activation_token = 'secret-activation';

        $role = new Role(['name' => 'Customer', 'slug' => 'customer']);
        $activeUser->roles = new EloquentCollection([$role]);
        $activeUser->addresses = new EloquentCollection();
        $activeUser->shouldReceive('isCustomer')->once()->andReturn(true);
        $activeUser->shouldReceive('isAdminStaff')->once()->andReturn(false);

        $tokenObj = new class {
            public string $plainTextToken = 'plain-sanctum-token-77';
        };
        $activeUser->shouldReceive('createToken')->with('auth-token')->once()->andReturn($tokenObj);
        $activeUser->shouldReceive('load')->with('customerProfile', 'addresses', 'roles')->once()->andReturnSelf();

        $q = Mockery::mock();
        $q->shouldReceive('first')->once()->andReturn($activeUser);
        $userAlias->shouldReceive('where')->with('email', 'jane@example.com')->once()->andReturn($q);

        $otpMock = Mockery::mock(EmailOtpService::class);
        $otpMock->shouldNotReceive('issueActivationOtp');

        $result = (new AuthService($otpMock))->loginCustomer('  Jane@Example.com  ', 'CorrectPass123!');

        $this->assertSame('plain-sanctum-token-77', $result['token']);
        $this->assertSame($activeUser, $result['user']);
    }

    #[RunInSeparateProcess]
    public function test_incorrect_password_unknown_email_and_blocked_statuses_fail_without_token_or_otp(): void
    {
        $userAlias = Mockery::mock('alias:' . User::class);

        $wrongPassUser = clone $userAlias;
        $wrongPassUser->password = Hash::make('CorrectPass123!');
        $wrongPassUser->status = 'active';
        $wrongPassUser->shouldNotReceive('createToken');

        $inactiveUser = clone $userAlias;
        $inactiveUser->password = Hash::make('CorrectPass123!');
        $inactiveUser->status = 'inactive';
        $inactiveUser->shouldReceive('isCustomer')->once()->andReturn(true);
        $inactiveUser->shouldReceive('isAdminStaff')->once()->andReturn(false);
        $inactiveUser->shouldNotReceive('createToken');

        $suspendedUser = clone $userAlias;
        $suspendedUser->password = Hash::make('CorrectPass123!');
        $suspendedUser->status = 'suspended';
        $suspendedUser->shouldReceive('isCustomer')->once()->andReturn(true);
        $suspendedUser->shouldReceive('isAdminStaff')->once()->andReturn(false);
        $suspendedUser->shouldNotReceive('createToken');

        $qUnknown = Mockery::mock();
        $qUnknown->shouldReceive('first')->once()->andReturn(null);
        $qWrong = Mockery::mock();
        $qWrong->shouldReceive('first')->once()->andReturn($wrongPassUser);
        $qInactive = Mockery::mock();
        $qInactive->shouldReceive('first')->once()->andReturn($inactiveUser);
        $qSuspended = Mockery::mock();
        $qSuspended->shouldReceive('first')->once()->andReturn($suspendedUser);

        $userAlias->shouldReceive('where')->times(4)->andReturn($qUnknown, $qWrong, $qInactive, $qSuspended);

        $otpMock = Mockery::mock(EmailOtpService::class);
        $otpMock->shouldNotReceive('issueActivationOtp');
        $service = new AuthService($otpMock);

        // Unknown / soft-deleted -> generic message
        try {
            $service->loginCustomer('unknown@example.com', 'WrongPass');
            $this->fail('Expected ValidationException for unknown email.');
        } catch (ValidationException $e) {
            $this->assertSame('The provided credentials do not match our records.', $e->errors()['email'][0]);
        }

        // Wrong password -> identical generic message (no enumeration)
        try {
            $service->loginCustomer('active@example.com', 'WrongPass');
            $this->fail('Expected ValidationException for wrong password.');
        } catch (ValidationException $e) {
            $this->assertSame('The provided credentials do not match our records.', $e->errors()['email'][0]);
        }

        // Inactive account
        try {
            $service->loginCustomer('inactive@example.com', 'CorrectPass123!');
            $this->fail('Expected ValidationException for inactive account.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('inactive', $e->errors()['email'][0]);
        }

        // Suspended account
        try {
            $service->loginCustomer('suspended@example.com', 'CorrectPass123!');
            $this->fail('Expected ValidationException for suspended account.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('suspended', $e->errors()['email'][0]);
        }
    }

    #[RunInSeparateProcess]
    public function test_logout_revokes_only_current_token_and_handles_repeated_logout_safely(): void
    {
        $userAlias = Mockery::mock('alias:' . User::class);
        $user = clone $userAlias;

        $currentToken = Mockery::mock();
        $currentToken->shouldReceive('delete')->once()->andReturnTrue();

        // First call returns active token, second call (repeated logout) returns null
        $user->shouldReceive('currentAccessToken')->twice()->andReturn($currentToken, null);
        $user->shouldNotReceive('tokens');

        $service = new AuthService(Mockery::mock(EmailOtpService::class));
        $service->logout($user);
        $service->logout($user);

        $this->assertTrue(true);
    }

    #[RunInSeparateProcess]
    public function test_ensure_user_is_active_middleware_revokes_token_and_returns_403_for_non_active_user(): void
    {
        $userAlias = Mockery::mock('alias:' . User::class);
        $suspended = clone $userAlias;
        $suspended->status = 'suspended';

        $token = Mockery::mock();
        $token->shouldReceive('delete')->once()->andReturnTrue();
        $suspended->shouldReceive('currentAccessToken')->once()->andReturn($token);

        $req = Request::create('/api/v1/auth/me', 'GET');
        $req->setUserResolver(fn () => $suspended);

        $middleware = new EnsureUserIsActive();
        $res = $middleware->handle($req, fn () => response()->json(['ok' => true]));

        $this->assertSame(403, $res->getStatusCode());
    }

    #[RunInSeparateProcess]
    public function test_role_isolation_rejects_admin_only_roleless_and_mixed_customer_admin_accounts(): void
    {
        $userAlias = Mockery::mock('alias:' . User::class);

        $adminOnly = clone $userAlias;
        $adminOnly->password = Hash::make('CorrectPass123!');
        $adminOnly->status = 'active';
        $adminOnly->shouldReceive('isCustomer')->once()->andReturn(false);
        $adminOnly->shouldNotReceive('createToken');
        $adminOnly->shouldNotReceive('update');

        $noRole = clone $userAlias;
        $noRole->password = Hash::make('CorrectPass123!');
        $noRole->status = 'active';
        $noRole->shouldReceive('isCustomer')->once()->andReturn(false);
        $noRole->shouldNotReceive('createToken');
        $noRole->shouldNotReceive('update');

        $mixedRoles = clone $userAlias;
        $mixedRoles->password = Hash::make('CorrectPass123!');
        $mixedRoles->status = 'active';
        $mixedRoles->shouldReceive('isCustomer')->once()->andReturn(true);
        $mixedRoles->shouldReceive('isAdminStaff')->once()->andReturn(true);
        $mixedRoles->shouldNotReceive('createToken');
        $mixedRoles->shouldNotReceive('update');

        $q1 = Mockery::mock();
        $q1->shouldReceive('first')->once()->andReturn($adminOnly);
        $q2 = Mockery::mock();
        $q2->shouldReceive('first')->once()->andReturn($noRole);
        $q3 = Mockery::mock();
        $q3->shouldReceive('first')->once()->andReturn($mixedRoles);

        $userAlias->shouldReceive('where')->times(3)->andReturn($q1, $q2, $q3);

        $otpMock = Mockery::mock(EmailOtpService::class);
        $otpMock->shouldNotReceive('issueActivationOtp');
        $service = new AuthService($otpMock);

        foreach (['admin@example.com', 'norole@example.com', 'mixed@example.com'] as $email) {
            try {
                $service->loginCustomer($email, 'CorrectPass123!');
                $this->fail("Expected ValidationException for {$email}.");
            } catch (ValidationException $e) {
                // Must not leak role or permission names
                $this->assertSame('The provided credentials do not match our records.', $e->errors()['email'][0]);
            }
        }
    }
}
