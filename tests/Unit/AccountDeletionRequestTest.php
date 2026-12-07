<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Mockery;
use Tests\TestCase;

class AccountDeletionRequestTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_incorrect_password_is_rejected(): void
    {
        $user = new User(['password' => Hash::make('CorrectPass123!')]);

        $this->expectException(ValidationException::class);
        (new AuthService())->requestAccountDeletion($user, 'WrongPass');
    }

    public function test_duplicate_deletion_request_is_rejected(): void
    {
        $user = new User([
            'password' => Hash::make('CorrectPass123!'),
            'deletion_requested_at' => now()->subDay(),
        ]);

        try {
            (new AuthService())->requestAccountDeletion($user, 'CorrectPass123!');
            $this->fail('Expected ValidationException for duplicate deletion request.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('account', $e->errors());
        }
    }

    public function test_active_orders_block_deletion_request(): void
    {
        $ordersQuery = Mockery::mock(HasMany::class);
        $ordersQuery->shouldReceive('whereNotIn')->once()->andReturnSelf();
        $ordersQuery->shouldReceive('exists')->once()->andReturn(true);

        $user = Mockery::mock(User::class)->makePartial();
        $user->password = Hash::make('CorrectPass123!');
        $user->deletion_requested_at = null;
        $user->shouldReceive('orders')->once()->andReturn($ordersQuery);

        try {
            (new AuthService())->requestAccountDeletion($user, 'CorrectPass123!');
            $this->fail('Expected ValidationException for active orders.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('active orders', $e->errors()['account'][0]);
        }
    }

    public function test_open_returns_block_deletion_request(): void
    {
        $ordersQuery = Mockery::mock(HasMany::class);
        $ordersQuery->shouldReceive('whereNotIn')->once()->andReturnSelf();
        $ordersQuery->shouldReceive('exists')->once()->andReturn(false);

        $returnsQuery = Mockery::mock(HasMany::class);
        $returnsQuery->shouldReceive('whereNotIn')->once()->andReturnSelf();
        $returnsQuery->shouldReceive('exists')->once()->andReturn(true);

        $user = Mockery::mock(User::class)->makePartial();
        $user->password = Hash::make('CorrectPass123!');
        $user->deletion_requested_at = null;
        $user->shouldReceive('orders')->once()->andReturn($ordersQuery);
        $user->shouldReceive('returnRequests')->once()->andReturn($returnsQuery);

        try {
            (new AuthService())->requestAccountDeletion($user, 'CorrectPass123!');
            $this->fail('Expected ValidationException for open returns.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('open return', $e->errors()['account'][0]);
        }
    }

    public function test_valid_deletion_request_sets_timestamp_and_user_resource_exposes_it(): void
    {
        $ordersQuery = Mockery::mock(HasMany::class);
        $ordersQuery->shouldReceive('whereNotIn')->once()->andReturnSelf();
        $ordersQuery->shouldReceive('exists')->once()->andReturn(false);

        $returnsQuery = Mockery::mock(HasMany::class);
        $returnsQuery->shouldReceive('whereNotIn')->once()->andReturnSelf();
        $returnsQuery->shouldReceive('exists')->once()->andReturn(false);

        $user = Mockery::mock(User::class)->makePartial();
        $user->id = 42;
        $user->name = 'Test Customer';
        $user->email = 'customer@wearday.test';
        $user->password = Hash::make('CorrectPass123!');
        $user->deletion_requested_at = null;
        $user->shouldReceive('orders')->once()->andReturn($ordersQuery);
        $user->shouldReceive('returnRequests')->once()->andReturn($returnsQuery);
        $user->shouldReceive('update')->once()->withArgs(function (array $attrs) use ($user) {
            $user->deletion_requested_at = $attrs['deletion_requested_at'];
            return $attrs['deletion_requested_at'] !== null;
        })->andReturn(true);
        $user->shouldReceive('fresh')->once()->andReturn($user);

        $result = (new AuthService())->requestAccountDeletion($user, 'CorrectPass123!');
        $this->assertNotNull($result->deletion_requested_at);

        $result->setRelation('addresses', new Collection());
        $result->setRelation('roles', new Collection());
        $resource = (new UserResource($result))->toArray(Request::create('/api/v1/auth/me', 'GET'));
        $this->assertNotNull($resource['deletionRequestedAt']);
    }
}
