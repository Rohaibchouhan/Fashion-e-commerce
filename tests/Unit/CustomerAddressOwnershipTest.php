<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Http\Requests\Auth\CustomerAddressRequest;
use App\Http\Requests\Auth\CustomerAddressUpdateRequest;
use App\Http\Resources\AddressResource;
use App\Http\Resources\UserResource;
use App\Models\Address;
use App\Models\User;
use App\Services\AuthService;
use App\Services\EmailOtpService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Mockery;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;

class CustomerAddressOwnershipTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_address_routes_require_sanctum_and_active_user_middleware(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes());

        $addRoute = $routes->first(fn ($r) => $r->uri() === 'api/v1/auth/addresses' && in_array('POST', $r->methods(), true));
        $updateRoute = $routes->first(fn ($r) => $r->uri() === 'api/v1/auth/addresses/{id}' && in_array('PUT', $r->methods(), true));
        $deleteRoute = $routes->first(fn ($r) => $r->uri() === 'api/v1/auth/addresses/{id}' && in_array('DELETE', $r->methods(), true));

        $this->assertNotNull($addRoute);
        $this->assertNotNull($updateRoute);
        $this->assertNotNull($deleteRoute);

        foreach ([$addRoute, $updateRoute, $deleteRoute] as $route) {
            $middleware = $route->gatherMiddleware();
            $this->assertContains('auth:sanctum', $middleware);
            $this->assertContains('active.user', $middleware);
        }
    }

    public function test_customer_address_request_validates_required_fields_phone_and_prohibits_is_default(): void
    {
        $guestRequest = CustomerAddressRequest::create('/api/v1/auth/addresses', 'POST', []);
        $guestRequest->setUserResolver(fn () => null);
        $this->assertFalse($guestRequest->authorize());

        $user = new User();
        $user->id = 5;

        $authRequest = CustomerAddressRequest::create('/api/v1/auth/addresses', 'POST', []);
        $authRequest->setUserResolver(fn () => $user);
        $this->assertTrue($authRequest->authorize());

        $rules = $authRequest->rules();
        $messages = $authRequest->messages();

        $invalidValidator = Validator::make([
            'phone' => 'bad!phone#',
            'is_default' => true,
            'user_id' => 999,
            'type' => 'shipping',
            'id' => 123,
        ], $rules, $messages);

        $this->assertTrue($invalidValidator->fails());
        $errors = $invalidValidator->errors()->toArray();
        $this->assertArrayHasKey('first_name', $errors);
        $this->assertArrayHasKey('last_name', $errors);
        $this->assertArrayHasKey('street', $errors);
        $this->assertArrayHasKey('city', $errors);
        $this->assertArrayHasKey('state', $errors);
        $this->assertArrayHasKey('zip_code', $errors);
        $this->assertArrayHasKey('country', $errors);
        $this->assertArrayHasKey('phone', $errors);
        $this->assertArrayHasKey('is_default', $errors);
        $this->assertArrayHasKey('user_id', $errors);
        $this->assertArrayHasKey('type', $errors);
        $this->assertArrayHasKey('id', $errors);

        $validValidator = Validator::make([
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'company' => null,
            'street' => '123 Main St',
            'apartment' => null,
            'city' => 'New York',
            'state' => 'NY',
            'zip_code' => '10001',
            'country' => 'United States',
            'phone' => '+1 (555) 234-5678',
            'is_default_shipping' => true,
            'is_default_billing' => false,
        ], $rules, $messages);

        $this->assertFalse($validValidator->fails());
    }

    #[RunInSeparateProcess]
    public function test_add_address_locks_user_clears_prior_defaults_and_ignores_protected_fields(): void
    {
        $userLockQuery = Mockery::mock();
        $userLockQuery->shouldReceive('lockForUpdate->first')->once()->andReturn(new \stdClass());

        $userAlias = Mockery::mock('alias:' . User::class);
        $userAlias->shouldReceive('where')->with('id', 11)->once()->andReturn($userLockQuery);

        $user = clone $userAlias;
        $user->id = 11;

        $createdAddress = new Address([
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'street' => '123 Main St',
            'city' => 'New York',
            'state' => 'NY',
            'zip_code' => '10001',
            'country' => 'United States',
            'is_default_shipping' => true,
        ]);
        $createdAddress->id = 33;

        $existsRelation = Mockery::mock(HasMany::class);
        $existsRelation->shouldReceive('exists')->once()->andReturn(true);

        $resetShippingRelation = Mockery::mock(HasMany::class);
        $resetShippingRelation->shouldReceive('update')->once()->with(['is_default_shipping' => false])->andReturn(1);

        $createRelation = Mockery::mock(HasMany::class);
        $createRelation->shouldReceive('create')
            ->once()
            ->with([
                'first_name' => 'Jane',
                'last_name' => 'Doe',
                'street' => '123 Main St',
                'city' => 'New York',
                'state' => 'NY',
                'zip_code' => '10001',
                'country' => 'United States',
                'is_default_shipping' => true,
            ])
            ->andReturn($createdAddress);

        $user->shouldReceive('addresses')->times(3)->andReturn($existsRelation, $resetShippingRelation, $createRelation);

        DB::shouldReceive('transaction')
            ->once()
            ->with(Mockery::type('callable'), 3)
            ->andReturnUsing(fn (callable $callback) => $callback());

        $service = new AuthService(Mockery::mock(EmailOtpService::class));
        $result = $service->addAddress($user, [
            'user_id' => 999,
            'type' => 'billing',
            'id' => 888,
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'street' => '123 Main St',
            'city' => 'New York',
            'state' => 'NY',
            'zip_code' => '10001',
            'country' => 'United States',
            'is_default_shipping' => true,
        ]);

        $this->assertSame($createdAddress, $result);
    }

    #[RunInSeparateProcess]
    public function test_update_address_enforces_user_ownership_and_rejects_other_or_missing_id(): void
    {
        $userLockQuery = Mockery::mock();
        $userLockQuery->shouldReceive('lockForUpdate->first')->once()->andReturn(new \stdClass());

        $userAlias = Mockery::mock('alias:' . User::class);
        $userAlias->shouldReceive('where')->with('id', 11)->once()->andReturn($userLockQuery);

        $relation = Mockery::mock(HasMany::class);
        $relation->shouldReceive('findOrFail')
            ->with(999)
            ->once()
            ->andThrow(new ModelNotFoundException());

        $user = clone $userAlias;
        $user->id = 11;
        $user->shouldReceive('addresses')->once()->andReturn($relation);

        DB::shouldReceive('transaction')
            ->once()
            ->with(Mockery::type('callable'), 3)
            ->andReturnUsing(fn (callable $callback) => $callback());

        $this->expectException(ModelNotFoundException::class);

        (new AuthService(Mockery::mock(EmailOtpService::class)))->updateAddress($user, 999, ['city' => 'Dhaka']);
    }

    #[RunInSeparateProcess]
    public function test_update_address_updates_owned_address_strips_protected_fields_and_toggles_default_shipping(): void
    {
        $userLockQuery = Mockery::mock();
        $userLockQuery->shouldReceive('lockForUpdate->first')->once()->andReturn(new \stdClass());

        $userAlias = Mockery::mock('alias:' . User::class);
        $userAlias->shouldReceive('where')->with('id', 11)->once()->andReturn($userLockQuery);

        $address = Mockery::mock(Address::class)->makePartial();
        $address->id = 12;
        $address->is_default_billing = true;
        $address->shouldReceive('update')
            ->once()
            ->with(['street' => '450 Park Ave', 'is_default_shipping' => true])
            ->andReturnUsing(function (array $attrs) use ($address) {
                foreach ($attrs as $k => $v) {
                    $address->{$k} = $v;
                }
                return true;
            });

        $findRelation = Mockery::mock(HasMany::class);
        $findRelation->shouldReceive('findOrFail')->with(12)->once()->andReturn($address);

        $resetQuery = Mockery::mock();
        $resetQuery->shouldReceive('update')->with(['is_default_shipping' => false])->once()->andReturn(1);

        $resetRelation = Mockery::mock(HasMany::class);
        $resetRelation->shouldReceive('where')->with('id', '!=', 12)->once()->andReturn($resetQuery);

        $user = clone $userAlias;
        $user->id = 11;
        $user->shouldReceive('addresses')->twice()->andReturn($findRelation, $resetRelation);

        DB::shouldReceive('transaction')
            ->once()
            ->with(Mockery::type('callable'), 3)
            ->andReturnUsing(fn (callable $callback) => $callback());

        $updated = (new AuthService(Mockery::mock(EmailOtpService::class)))->updateAddress($user, 12, [
            'user_id' => 999,
            'type' => 'billing',
            'street' => '450 Park Ave',
            'is_default_shipping' => true,
        ]);

        $this->assertSame('450 Park Ave', $updated->street);
        $this->assertTrue((bool) $updated->is_default_shipping);
        $this->assertTrue((bool) $updated->is_default_billing);
    }

    #[RunInSeparateProcess]
    public function test_delete_address_promotes_remaining_address_when_deleting_default_and_blocks_cross_user_delete(): void
    {
        $userLockQuery = Mockery::mock();
        $userLockQuery->shouldReceive('lockForUpdate->first')->twice()->andReturn(new \stdClass());

        $userAlias = Mockery::mock('alias:' . User::class);
        $userAlias->shouldReceive('where')->with('id', 11)->twice()->andReturn($userLockQuery);

        // 1. Deleting owned default shipping + billing address promotes replacement
        $deletedAddress = Mockery::mock(Address::class)->makePartial();
        $deletedAddress->id = 21;
        $deletedAddress->is_default_shipping = true;
        $deletedAddress->is_default_billing = true;
        $deletedAddress->shouldReceive('delete')->once()->andReturn(true);

        $replacementAddress = Mockery::mock(Address::class)->makePartial();
        $replacementAddress->id = 22;
        $replacementAddress->shouldReceive('update')
            ->once()
            ->with(['is_default_shipping' => true, 'is_default_billing' => true])
            ->andReturn(true);

        $findRelation = Mockery::mock(HasMany::class);
        $findRelation->shouldReceive('findOrFail')->with(21)->once()->andReturn($deletedAddress);

        $latestQuery = Mockery::mock();
        $latestQuery->shouldReceive('first')->once()->andReturn($replacementAddress);
        $remainingRelation = Mockery::mock(HasMany::class);
        $remainingRelation->shouldReceive('latest')->with('id')->once()->andReturn($latestQuery);

        $user = clone $userAlias;
        $user->id = 11;
        $user->shouldReceive('addresses')->twice()->andReturn($findRelation, $remainingRelation);

        DB::shouldReceive('transaction')
            ->twice()
            ->with(Mockery::type('callable'), 3)
            ->andReturnUsing(fn (callable $callback) => $callback());

        $service = new AuthService(Mockery::mock(EmailOtpService::class));
        $service->deleteAddress($user, 21);

        // 2. Deleting another user's address throws ModelNotFoundException
        $otherRelation = Mockery::mock(HasMany::class);
        $otherRelation->shouldReceive('findOrFail')->with(500)->once()->andThrow(new ModelNotFoundException());

        $otherUser = clone $userAlias;
        $otherUser->id = 11;
        $otherUser->shouldReceive('addresses')->once()->andReturn($otherRelation);

        $this->expectException(ModelNotFoundException::class);
        $service->deleteAddress($otherUser, 500);
    }

    public function test_address_resource_and_user_resource_exclude_internal_fields_and_handle_empty_list(): void
    {
        $address = new Address([
            'user_id' => 77,
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'company' => 'WearDay',
            'street' => '100 Broadway',
            'apartment' => '4B',
            'city' => 'New York',
            'state' => 'NY',
            'zip_code' => '10005',
            'country' => 'United States',
            'phone' => '+15550101',
            'type' => 'both',
            'is_default_shipping' => true,
            'is_default_billing' => false,
        ]);
        $address->id = 9;

        $resourcePayload = (new AddressResource($address))->toArray(Request::create('/api/v1/auth/addresses', 'POST'));

        $this->assertSame([
            'id' => '9',
            'firstName' => 'Jane',
            'lastName' => 'Doe',
            'company' => 'WearDay',
            'street' => '100 Broadway',
            'apartment' => '4B',
            'city' => 'New York',
            'state' => 'NY',
            'zipCode' => '10005',
            'country' => 'United States',
            'phone' => '+15550101',
            'isDefaultShipping' => true,
            'isDefaultBilling' => false,
        ], $resourcePayload);

        $this->assertArrayNotHasKey('user_id', $resourcePayload);
        $this->assertArrayNotHasKey('type', $resourcePayload);
        $this->assertArrayNotHasKey('created_at', $resourcePayload);
        $this->assertArrayNotHasKey('updated_at', $resourcePayload);

        $user = new User();
        $user->id = 77;
        $user->name = 'Jane Doe';
        $user->email = 'jane@example.com';
        $user->status = 'active';
        $user->setRelation('roles', new EloquentCollection());
        $user->setRelation('addresses', new EloquentCollection());
        $user->setRelation('customerProfile', null);

        $userPayload = (new UserResource($user))->toArray(Request::create('/api/v1/auth/me', 'GET'));
        $this->assertSame([], $userPayload['addresses']);
    }

    public function test_customer_address_update_request_supports_partial_updates_and_prohibits_protected_fields(): void
    {
        $guestRequest = CustomerAddressUpdateRequest::create('/api/v1/auth/addresses/1', 'PUT', []);
        $guestRequest->setUserResolver(fn () => null);
        $this->assertFalse($guestRequest->authorize());

        $user = new User();
        $user->id = 5;

        $authRequest = CustomerAddressUpdateRequest::create('/api/v1/auth/addresses/1', 'PUT', []);
        $authRequest->setUserResolver(fn () => $user);
        $this->assertTrue($authRequest->authorize());

        $rules = $authRequest->rules();
        $messages = $authRequest->messages();

        $partialValidator = Validator::make([
            'is_default_shipping' => true,
            'company' => 'WearDay Studio',
        ], $rules, $messages);
        $this->assertFalse($partialValidator->fails());

        $invalidValidator = Validator::make([
            'street' => '',
            'phone' => 'bad!phone',
            'is_default' => true,
            'user_id' => 99,
            'type' => 'billing',
            'id' => 44,
        ], $rules, $messages);

        $this->assertTrue($invalidValidator->fails());
        $errors = $invalidValidator->errors()->toArray();
        $this->assertArrayHasKey('street', $errors);
        $this->assertArrayHasKey('phone', $errors);
        $this->assertArrayHasKey('is_default', $errors);
        $this->assertArrayHasKey('user_id', $errors);
        $this->assertArrayHasKey('type', $errors);
        $this->assertArrayHasKey('id', $errors);
    }

    #[RunInSeparateProcess]
    public function test_first_address_becomes_default_shipping_and_subsequent_without_flags_preserves_defaults(): void
    {
        $userLockQuery = Mockery::mock();
        $userLockQuery->shouldReceive('lockForUpdate->first')->twice()->andReturn(new \stdClass());

        $userAlias = Mockery::mock('alias:' . User::class);
        $userAlias->shouldReceive('where')->with('id', 11)->twice()->andReturn($userLockQuery);

        $user = clone $userAlias;
        $user->id = 11;

        // 1. First address (exists() === false) automatically sets is_default_shipping = true without forcing billing
        $firstAddress = new Address([
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'street' => '1 First St',
            'city' => 'Austin',
            'state' => 'TX',
            'zip_code' => '78701',
            'country' => 'United States',
            'is_default_shipping' => true,
        ]);
        $firstAddress->id = 1;

        $firstExistsRel = Mockery::mock(HasMany::class);
        $firstExistsRel->shouldReceive('exists')->once()->andReturn(false);

        $firstResetRel = Mockery::mock(HasMany::class);
        $firstResetRel->shouldReceive('update')->once()->with(['is_default_shipping' => false])->andReturn(0);

        $firstCreateRel = Mockery::mock(HasMany::class);
        $firstCreateRel->shouldReceive('create')
            ->once()
            ->with([
                'first_name' => 'Jane',
                'last_name' => 'Doe',
                'street' => '1 First St',
                'city' => 'Austin',
                'state' => 'TX',
                'zip_code' => '78701',
                'country' => 'United States',
                'is_default_shipping' => true,
            ])
            ->andReturn($firstAddress);

        // 2. Subsequent address without default flags (exists() === true) does not reset existing defaults
        $secondAddress = new Address([
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'street' => '2 Second St',
            'city' => 'Austin',
            'state' => 'TX',
            'zip_code' => '78702',
            'country' => 'United States',
        ]);
        $secondAddress->id = 2;

        $secondExistsRel = Mockery::mock(HasMany::class);
        $secondExistsRel->shouldReceive('exists')->once()->andReturn(true);

        $secondCreateRel = Mockery::mock(HasMany::class);
        $secondCreateRel->shouldReceive('create')
            ->once()
            ->with([
                'first_name' => 'Jane',
                'last_name' => 'Doe',
                'street' => '2 Second St',
                'city' => 'Austin',
                'state' => 'TX',
                'zip_code' => '78702',
                'country' => 'United States',
            ])
            ->andReturn($secondAddress);

        $user->shouldReceive('addresses')
            ->times(5)
            ->andReturn($firstExistsRel, $firstResetRel, $firstCreateRel, $secondExistsRel, $secondCreateRel);

        DB::shouldReceive('transaction')
            ->twice()
            ->with(Mockery::type('callable'), 3)
            ->andReturnUsing(fn (callable $callback) => $callback());

        $service = new AuthService(Mockery::mock(EmailOtpService::class));

        $res1 = $service->addAddress($user, [
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'street' => '1 First St',
            'city' => 'Austin',
            'state' => 'TX',
            'zip_code' => '78701',
            'country' => 'United States',
        ]);
        $this->assertSame($firstAddress, $res1);

        $res2 = $service->addAddress($user, [
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'street' => '2 Second St',
            'city' => 'Austin',
            'state' => 'TX',
            'zip_code' => '78702',
            'country' => 'United States',
        ]);
        $this->assertSame($secondAddress, $res2);
    }

    public function test_create_and_update_address_requests_reject_null_default_flags_and_accept_omitted_or_boolean(): void
    {
        $user = new User();
        $user->id = 5;

        $createRequest = CustomerAddressRequest::create('/api/v1/auth/addresses', 'POST', []);
        $createRequest->setUserResolver(fn () => $user);
        $createRules = $createRequest->rules();

        $baseAddress = [
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'street' => '123 Main St',
            'city' => 'Austin',
            'state' => 'TX',
            'zip_code' => '78701',
            'country' => 'United States',
        ];

        // 1 & 2. Create with null is_default_shipping / is_default_billing is rejected
        $createNullValidator = Validator::make($baseAddress + [
            'is_default_shipping' => null,
            'is_default_billing' => null,
        ], $createRules);
        $this->assertTrue($createNullValidator->fails());
        $this->assertArrayHasKey('is_default_shipping', $createNullValidator->errors()->toArray());
        $this->assertArrayHasKey('is_default_billing', $createNullValidator->errors()->toArray());

        // Create with omitted default flags passes
        $createOmittedValidator = Validator::make($baseAddress, $createRules);
        $this->assertFalse($createOmittedValidator->fails());

        $updateRequest = CustomerAddressUpdateRequest::create('/api/v1/auth/addresses/1', 'PUT', []);
        $updateRequest->setUserResolver(fn () => $user);
        $updateRules = $updateRequest->rules();

        // 3. Update with omitted flags passes
        $updateOmittedValidator = Validator::make(['city' => 'Dallas'], $updateRules);
        $this->assertFalse($updateOmittedValidator->fails());

        // 4. Update with null is_default_shipping / is_default_billing is rejected
        $updateNullValidator = Validator::make([
            'is_default_shipping' => null,
            'is_default_billing' => null,
        ], $updateRules);
        $this->assertTrue($updateNullValidator->fails());
        $this->assertArrayHasKey('is_default_shipping', $updateNullValidator->errors()->toArray());
        $this->assertArrayHasKey('is_default_billing', $updateNullValidator->errors()->toArray());

        // 5. Update with true / false passes
        $updateBoolValidator = Validator::make([
            'is_default_shipping' => true,
            'is_default_billing' => false,
        ], $updateRules);
        $this->assertFalse($updateBoolValidator->fails());
    }
}
