<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Models\Address;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Mockery;
use Tests\TestCase;

class CustomerAddressOwnershipTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_update_address_enforces_user_ownership_and_rejects_other_or_missing_id(): void
    {
        $relation = Mockery::mock(HasMany::class);
        $relation->shouldReceive('findOrFail')
            ->with(999)
            ->once()
            ->andThrow(new ModelNotFoundException());

        $user = Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('addresses')->once()->andReturn($relation);

        $this->expectException(ModelNotFoundException::class);

        (new AuthService())->updateAddress($user, 999, ['city' => 'Dhaka']);
    }

    public function test_update_address_updates_owned_address_and_toggles_default_shipping_only(): void
    {
        $address = Mockery::mock(Address::class)->makePartial();
        $address->id = 12;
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

        $user = Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('addresses')->twice()->andReturn($findRelation, $resetRelation);

        $updated = (new AuthService())->updateAddress($user, 12, [
            'street' => '450 Park Ave',
            'is_default_shipping' => true,
        ]);

        $this->assertSame('450 Park Ave', $updated->street);
        $this->assertTrue((bool) $updated->is_default_shipping);
    }
}
