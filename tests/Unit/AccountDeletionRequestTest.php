<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Http\Resources\UserResource;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\AuthService;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\EmailOtpService;
use App\Services\InventoryService;
use App\Services\PaymentService;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;

class AccountDeletionRequestTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_delete_account_request_route_requires_sanctum_and_active_user_middleware(): void
    {
        $route = collect(Route::getRoutes()->getRoutes())
            ->first(fn ($r) => $r->uri() === 'api/v1/auth/delete-account-request' && in_array('POST', $r->methods(), true));

        $this->assertNotNull($route);
        $this->assertContains('auth:sanctum', $route->gatherMiddleware());
        $this->assertContains('active.user', $route->gatherMiddleware());
    }

    #[RunInSeparateProcess]
    public function test_incorrect_password_is_rejected_without_audit_log(): void
    {
        $activityMock = Mockery::mock('alias:' . ActivityLog::class);
        $activityMock->shouldNotReceive('log');

        $user = Mockery::mock(User::class)->makePartial();
        $user->id = 10;
        $user->password = Hash::make('CorrectPass123!');
        $user->shouldReceive('isCustomer')->once()->andReturn(true);
        $user->shouldReceive('isAdminStaff')->once()->andReturn(false);

        $this->expectException(ValidationException::class);
        (new AuthService(Mockery::mock(EmailOtpService::class)))->requestAccountDeletion($user, 'WrongPass');
    }

    #[RunInSeparateProcess]
    public function test_role_matrix_rejects_admin_staff_mixed_and_roleless_accounts_without_audit_log(): void
    {
        $activityMock = Mockery::mock('alias:' . ActivityLog::class);
        $activityMock->shouldNotReceive('log');

        $cases = [
            'admin_only' => ['isCustomer' => false, 'isAdminStaff' => true],
            'staff_only' => ['isCustomer' => false, 'isAdminStaff' => true],
            'mixed_customer_and_admin' => ['isCustomer' => true, 'isAdminStaff' => true],
            'roleless' => ['isCustomer' => false, 'isAdminStaff' => false],
        ];

        $service = new AuthService(Mockery::mock(EmailOtpService::class));

        foreach ($cases as $label => $flags) {
            $user = Mockery::mock(User::class)->makePartial();
            $user->id = 20;
            $user->password = Hash::make('CorrectPass123!');
            $user->shouldReceive('isCustomer')->once()->andReturn($flags['isCustomer']);
            if ($flags['isCustomer']) {
                $user->shouldReceive('isAdminStaff')->once()->andReturn($flags['isAdminStaff']);
            } else {
                $user->shouldNotReceive('isAdminStaff');
            }

            try {
                $service->requestAccountDeletion($user, 'CorrectPass123!');
                $this->fail("Expected ValidationException for {$label} account.");
            } catch (ValidationException $e) {
                $this->assertSame(
                    ['Account deletion requests are not available for this account.'],
                    $e->errors()['account']
                );
            }
        }
    }

    #[RunInSeparateProcess]
    public function test_duplicate_deletion_request_is_rejected_inside_locked_transaction(): void
    {
        $activityMock = Mockery::mock('alias:' . ActivityLog::class);
        $activityMock->shouldNotReceive('log');

        $userAlias = Mockery::mock('alias:' . User::class);

        $user = clone $userAlias;
        $user->id = 30;
        $user->password = Hash::make('CorrectPass123!');
        $user->deletion_requested_at = now()->subDay();
        $user->shouldReceive('isCustomer')->twice()->andReturn(true);
        $user->shouldReceive('isAdminStaff')->twice()->andReturn(false);

        $lockQuery = Mockery::mock();
        $lockQuery->shouldReceive('lockForUpdate->firstOrFail')->once()->andReturn($user);
        $userAlias->shouldReceive('where')->with('id', 30)->once()->andReturn($lockQuery);

        DB::shouldReceive('transaction')->once()->with(Mockery::type('callable'), 3)->andReturnUsing(fn (callable $cb) => $cb());

        try {
            (new AuthService(Mockery::mock(EmailOtpService::class)))->requestAccountDeletion($user, 'CorrectPass123!');
            $this->fail('Expected ValidationException for duplicate deletion request.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('account', $e->errors());
        }
    }

    #[RunInSeparateProcess]
    public function test_active_orders_block_deletion_request_without_audit_log(): void
    {
        $activityMock = Mockery::mock('alias:' . ActivityLog::class);
        $activityMock->shouldNotReceive('log');

        $userAlias = Mockery::mock('alias:' . User::class);

        $ordersQuery = Mockery::mock(HasMany::class);
        $ordersQuery->shouldReceive('whereNotIn')->once()->andReturnSelf();
        $ordersQuery->shouldReceive('exists')->once()->andReturn(true);

        $user = clone $userAlias;
        $user->id = 31;
        $user->password = Hash::make('CorrectPass123!');
        $user->deletion_requested_at = null;
        $user->shouldReceive('isCustomer')->twice()->andReturn(true);
        $user->shouldReceive('isAdminStaff')->twice()->andReturn(false);
        $user->shouldReceive('orders')->once()->andReturn($ordersQuery);

        $lockQuery = Mockery::mock();
        $lockQuery->shouldReceive('lockForUpdate->firstOrFail')->once()->andReturn($user);
        $userAlias->shouldReceive('where')->with('id', 31)->once()->andReturn($lockQuery);

        DB::shouldReceive('transaction')->once()->with(Mockery::type('callable'), 3)->andReturnUsing(fn (callable $cb) => $cb());

        try {
            (new AuthService(Mockery::mock(EmailOtpService::class)))->requestAccountDeletion($user, 'CorrectPass123!');
            $this->fail('Expected ValidationException for active orders.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('active orders', $e->errors()['account'][0]);
        }
    }

    #[RunInSeparateProcess]
    public function test_open_returns_block_deletion_request_without_audit_log(): void
    {
        $activityMock = Mockery::mock('alias:' . ActivityLog::class);
        $activityMock->shouldNotReceive('log');

        $userAlias = Mockery::mock('alias:' . User::class);

        $ordersQuery = Mockery::mock(HasMany::class);
        $ordersQuery->shouldReceive('whereNotIn')->once()->andReturnSelf();
        $ordersQuery->shouldReceive('exists')->once()->andReturn(false);

        $returnsQuery = Mockery::mock(HasMany::class);
        $returnsQuery->shouldReceive('whereNotIn')->once()->andReturnSelf();
        $returnsQuery->shouldReceive('exists')->once()->andReturn(true);

        $user = clone $userAlias;
        $user->id = 32;
        $user->password = Hash::make('CorrectPass123!');
        $user->deletion_requested_at = null;
        $user->shouldReceive('isCustomer')->twice()->andReturn(true);
        $user->shouldReceive('isAdminStaff')->twice()->andReturn(false);
        $user->shouldReceive('orders')->once()->andReturn($ordersQuery);
        $user->shouldReceive('returnRequests')->once()->andReturn($returnsQuery);

        $lockQuery = Mockery::mock();
        $lockQuery->shouldReceive('lockForUpdate->firstOrFail')->once()->andReturn($user);
        $userAlias->shouldReceive('where')->with('id', 32)->once()->andReturn($lockQuery);

        DB::shouldReceive('transaction')->once()->with(Mockery::type('callable'), 3)->andReturnUsing(fn (callable $cb) => $cb());

        try {
            (new AuthService(Mockery::mock(EmailOtpService::class)))->requestAccountDeletion($user, 'CorrectPass123!');
            $this->fail('Expected ValidationException for open returns.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('open return', $e->errors()['account'][0]);
        }
    }

    #[RunInSeparateProcess]
    public function test_valid_deletion_request_sets_timestamp_logs_audit_and_user_resource_exposes_it(): void
    {
        $activityMock = Mockery::mock('alias:' . ActivityLog::class);
        $activityMock->shouldReceive('log')
            ->once()
            ->withArgs(function (string $action, string $description, $subject, array $props, ?int $userId) {
                return $action === 'user.deletion_requested'
                    && $userId === 42
                    && ($props['user_id'] ?? null) === 42
                    && ! empty($props['deletion_requested_at'])
                    && ! array_key_exists('password', $props)
                    && ! array_key_exists('current_password', $props);
            });

        $userAlias = Mockery::mock('alias:' . User::class);

        $ordersQuery = Mockery::mock(HasMany::class);
        $ordersQuery->shouldReceive('whereNotIn')->once()->andReturnSelf();
        $ordersQuery->shouldReceive('exists')->once()->andReturn(false);

        $returnsQuery = Mockery::mock(HasMany::class);
        $returnsQuery->shouldReceive('whereNotIn')->once()->andReturnSelf();
        $returnsQuery->shouldReceive('exists')->once()->andReturn(false);

        $user = clone $userAlias;
        $user->id = 42;
        $user->name = 'Test Customer';
        $user->email = 'customer@wearday.test';
        $user->status = 'active';
        $user->password = Hash::make('CorrectPass123!');
        $user->deletion_requested_at = null;
        $user->shouldReceive('isCustomer')->twice()->andReturn(true);
        $user->shouldReceive('isAdminStaff')->twice()->andReturn(false);
        $user->shouldReceive('orders')->once()->andReturn($ordersQuery);
        $user->shouldReceive('returnRequests')->once()->andReturn($returnsQuery);
        $user->shouldReceive('update')->once()->withArgs(function (array $attrs) use ($user) {
            $user->deletion_requested_at = $attrs['deletion_requested_at'];
            return $attrs['deletion_requested_at'] !== null;
        })->andReturn(true);

        $user->shouldReceive('fresh')->once()->andReturn($user);

        $lockQuery = Mockery::mock();
        $lockQuery->shouldReceive('lockForUpdate->firstOrFail')->once()->andReturn($user);
        $userAlias->shouldReceive('where')->with('id', 42)->once()->andReturn($lockQuery);

        DB::shouldReceive('transaction')->once()->with(Mockery::type('callable'), 3)->andReturnUsing(fn (callable $cb) => $cb());

        $result = (new AuthService(Mockery::mock(EmailOtpService::class)))->requestAccountDeletion($user, 'CorrectPass123!');
        $this->assertNotNull($result->deletion_requested_at);
    }

    public function test_user_resource_exposes_deletion_requested_at_with_loaded_relations(): void
    {
        $user = new User([
            'name' => 'Test Customer',
            'email' => 'customer@wearday.test',
            'status' => 'active',
        ]);
        $user->id = 42;
        $user->deletion_requested_at = now();
        $user->setRelation('addresses', new Collection());
        $user->setRelation('roles', new Collection());
        $user->setRelation('customerProfile', null);

        $resource = (new UserResource($user))->toArray(Request::create('/api/v1/auth/me', 'GET'));
        $this->assertNotNull($resource['deletionRequestedAt']);
    }

    #[RunInSeparateProcess]
    public function test_pending_deletion_request_blocks_authenticated_customer_checkout(): void
    {
        $userAlias = Mockery::mock('alias:' . User::class);

        $lockedCustomer = clone $userAlias;
        $lockedCustomer->id = 77;
        $lockedCustomer->deletion_requested_at = now()->subMinutes(5);

        $lockQuery = Mockery::mock();
        $lockQuery->shouldReceive('lockForUpdate->firstOrFail')->once()->andReturn($lockedCustomer);
        $userAlias->shouldReceive('where')->with('id', 77)->once()->andReturn($lockQuery);

        DB::shouldReceive('transaction')->once()->andReturnUsing(fn (callable $cb) => $cb());

        $checkout = new CheckoutService(
            Mockery::mock(AuthService::class),
            Mockery::mock(InventoryService::class),
            Mockery::mock(PaymentService::class),
            Mockery::mock(CartService::class)
        );

        $authUser = clone $userAlias;
        $authUser->id = 77;

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Account deletion has been requested for this account');

        $checkout->processCheckout(['items' => []], $authUser, null);
    }

    public function test_guest_checkout_does_not_check_deletion_requested_at_and_proceeds_to_guest_account_flow(): void
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(fn (callable $cb) => $cb());

        $authService = Mockery::mock(AuthService::class);
        $authService->shouldReceive('findOrCreateCustomerForCheckout')
            ->once()
            ->with(['name' => 'Guest Buyer', 'email' => 'guest@example.com'])
            ->andThrow(new Exception('guest-flow-reached'));

        $checkout = new CheckoutService(
            $authService,
            Mockery::mock(InventoryService::class),
            Mockery::mock(PaymentService::class),
            Mockery::mock(CartService::class)
        );

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('guest-flow-reached');

        $checkout->processCheckout([
            'customer' => ['name' => 'Guest Buyer', 'email' => 'guest@example.com'],
            'items' => [],
        ], null, 'sess_guest_1');
    }

    #[RunInSeparateProcess]
    public function test_role_change_detected_on_locked_user_is_rejected_without_update_or_audit_log(): void
    {
        $activityMock = Mockery::mock('alias:' . ActivityLog::class);
        $activityMock->shouldNotReceive('log');

        $userAlias = Mockery::mock('alias:' . User::class);

        $preLockUser = clone $userAlias;
        $preLockUser->id = 88;
        $preLockUser->password = Hash::make('CorrectPass123!');
        $preLockUser->shouldReceive('isCustomer')->once()->andReturn(true);
        $preLockUser->shouldReceive('isAdminStaff')->once()->andReturn(false);

        // Freshly locked row now has an admin/staff role assigned concurrently
        $lockedUser = clone $userAlias;
        $lockedUser->id = 88;
        $lockedUser->deletion_requested_at = null;
        $lockedUser->shouldReceive('isCustomer')->once()->andReturn(true);
        $lockedUser->shouldReceive('isAdminStaff')->once()->andReturn(true);
        $lockedUser->shouldNotReceive('orders');
        $lockedUser->shouldNotReceive('update');

        $lockQuery = Mockery::mock();
        $lockQuery->shouldReceive('lockForUpdate->firstOrFail')->once()->andReturn($lockedUser);
        $userAlias->shouldReceive('where')->with('id', 88)->once()->andReturn($lockQuery);

        DB::shouldReceive('transaction')->once()->with(Mockery::type('callable'), 3)->andReturnUsing(fn (callable $cb) => $cb());

        try {
            (new AuthService(Mockery::mock(EmailOtpService::class)))->requestAccountDeletion($preLockUser, 'CorrectPass123!');
            $this->fail('Expected ValidationException when lockedUser has admin/staff role.');
        } catch (ValidationException $e) {
            $this->assertSame(
                ['Account deletion requests are not available for this account.'],
                $e->errors()['account']
            );
        }
    }
}
