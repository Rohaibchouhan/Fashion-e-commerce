<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use Mockery;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;

class GuestToCustomerJourneyUnitTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    #[RunInSeparateProcess]
    public function test_guest_cart_is_strictly_scoped_by_session_id_and_null_user_id(): void
    {
        $cartAlias = Mockery::mock('alias:' . Cart::class);
        $guestCart = clone $cartAlias;
        $guestCart->id = 50;
        $guestCart->shouldReceive('recalculateTotals')->once()->andReturnNull();
        $guestCart->shouldReceive('fresh')->with(['items.product.images', 'items.variant'])->once()->andReturnSelf();

        $q = Mockery::mock();
        $q->shouldReceive('firstOrCreate')->once()->with(['session_id' => 'sess_guest_a', 'user_id' => null])->andReturn($guestCart);
        $cartAlias->shouldReceive('with')->with(['items.product.images', 'items.variant'])->once()->andReturn($q);

        $res = (new CartService())->getOrCreateCart(null, 'sess_guest_a');
        $this->assertSame($guestCart, $res);
    }

    #[RunInSeparateProcess]
    public function test_authenticated_cart_merges_guest_cart_clamps_stock_skips_inactive_and_deletes_source(): void
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(fn ($cb) => $cb());

        $cartAlias = Mockery::mock('alias:' . Cart::class);
        $customerCart = clone $cartAlias;
        $customerCart->id = 100;
        $customerCart->coupon_code = null;

        $guestCart = clone $cartAlias;
        $guestCart->id = 50;
        $guestCart->coupon_code = 'WELCOME10';

        // Src item 1: duplicate (product 1, variant 11), guest qty 3 + customer qty 4, available_stock = 5 -> clamped to 5
        $prod1 = new Product(['is_active' => true]);
        $var1 = new ProductVariant(['stock' => 5, 'is_active' => true]);

        $srcItem1 = Mockery::mock(CartItem::class)->makePartial();
        $srcItem1->product_id = 1;
        $srcItem1->variant_id = 11;
        $srcItem1->quantity = 3;
        $srcItem1->setRelation('product', $prod1);
        $srcItem1->setRelation('variant', $var1);

        $destItem1 = Mockery::mock(CartItem::class)->makePartial();
        $destItem1->quantity = 4;
        $destItem1->shouldReceive('update')->once()->with(['quantity' => 5])->andReturnTrue();

        // Src item 2: unique item (product 2, variant 22), qty 2, available_stock = 10 -> transferred to customerCart
        $prod2 = new Product(['is_active' => true]);
        $var2 = new ProductVariant(['stock' => 10, 'is_active' => true]);

        $srcItem2 = Mockery::mock(CartItem::class)->makePartial();
        $srcItem2->product_id = 2;
        $srcItem2->variant_id = 22;
        $srcItem2->quantity = 2;
        $srcItem2->setRelation('product', $prod2);
        $srcItem2->setRelation('variant', $var2);
        $srcItem2->shouldReceive('update')->once()->with(['cart_id' => 100, 'quantity' => 2])->andReturnTrue();

        // Src item 3: inactive product -> skipped
        $prodInactive = new Product(['is_active' => false]);
        $srcItem3 = Mockery::mock(CartItem::class)->makePartial();
        $srcItem3->product_id = 3;
        $srcItem3->variant_id = 33;
        $srcItem3->quantity = 1;
        $srcItem3->setRelation('product', $prodInactive);
        $srcItem3->setRelation('variant', null);
        $srcItem3->shouldNotReceive('update');

        $guestCart->items = new EloquentCollection([$srcItem1, $srcItem2, $srcItem3]);
        $guestCart->shouldReceive('delete')->once()->andReturnTrue();

        $destQ1 = Mockery::mock();
        $destQ1->shouldReceive('where')->with('product_id', 1)->once()->andReturnSelf();
        $destQ1->shouldReceive('where')->with('variant_id', 11)->once()->andReturnSelf();
        $destQ1->shouldReceive('first')->once()->andReturn($destItem1);

        $destQ2 = Mockery::mock();
        $destQ2->shouldReceive('where')->with('product_id', 2)->once()->andReturnSelf();
        $destQ2->shouldReceive('where')->with('variant_id', 22)->once()->andReturnSelf();
        $destQ2->shouldReceive('first')->once()->andReturn(null);

        $customerCart->shouldReceive('items')->twice()->andReturn($destQ1, $destQ2);
        $customerCart->shouldReceive('save')->once()->andReturnTrue();
        $customerCart->shouldReceive('recalculateTotals')->once()->andReturnNull();
        $customerCart->shouldReceive('fresh')->with(['items.product.images', 'items.variant'])->once()->andReturnSelf();

        $custInitQ = Mockery::mock();
        $custInitQ->shouldReceive('firstOrCreate')->once()->with(['user_id' => 77])->andReturn($customerCart);

        $guestLookupQ = Mockery::mock();
        $guestLookupQ->shouldReceive('where')->with('session_id', 'sess_guest_merge')->once()->andReturnSelf();
        $guestLookupQ->shouldReceive('whereNull')->with('user_id')->once()->andReturnSelf();
        $guestLookupQ->shouldReceive('first')->once()->andReturn($guestCart);

        $lockSrcQ = Mockery::mock();
        $lockSrcQ->shouldReceive('where')->with('id', 50)->once()->andReturnSelf();
        $lockSrcQ->shouldReceive('whereNull')->with('user_id')->once()->andReturnSelf();
        $lockSrcQ->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $lockSrcQ->shouldReceive('first')->once()->andReturn($guestCart);

        $lockTgtQ = Mockery::mock();
        $lockTgtQ->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $lockTgtQ->shouldReceive('first')->once()->andReturn($customerCart);

        $cartAlias->shouldReceive('with')->with(['items.product.images', 'items.variant'])->once()->andReturn($custInitQ);
        $cartAlias->shouldReceive('with')->with('items')->once()->andReturn($guestLookupQ);
        $cartAlias->shouldReceive('with')->with(['items.product', 'items.variant.inventory'])->once()->andReturn($lockSrcQ);
        $cartAlias->shouldReceive('where')->with('id', 100)->once()->andReturn($lockTgtQ);

        $user = new User(['name' => 'Customer']);
        $user->id = 77;

        $res = (new CartService())->getOrCreateCart($user, 'sess_guest_merge');
        $this->assertSame($customerCart, $res);
        $this->assertSame('WELCOME10', $customerCart->coupon_code);
    }

    #[RunInSeparateProcess]
    public function test_concurrent_duplicate_merge_is_idempotent_when_locked_source_already_deleted(): void
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(fn ($cb) => $cb());

        $cartAlias = Mockery::mock('alias:' . Cart::class);
        $customerCart = clone $cartAlias;
        $customerCart->id = 100;
        $customerCart->shouldNotReceive('items');
        $customerCart->shouldNotReceive('save');
        $customerCart->shouldReceive('recalculateTotals')->once()->andReturnNull();
        $customerCart->shouldReceive('fresh')->with(['items.product.images', 'items.variant'])->once()->andReturnSelf();

        $staleGuestCart = clone $cartAlias;
        $staleGuestCart->id = 50;
        $staleGuestCart->shouldNotReceive('delete');

        $custInitQ = Mockery::mock();
        $custInitQ->shouldReceive('firstOrCreate')->once()->with(['user_id' => 77])->andReturn($customerCart);

        $guestLookupQ = Mockery::mock();
        $guestLookupQ->shouldReceive('where')->with('session_id', 'sess_race')->once()->andReturnSelf();
        $guestLookupQ->shouldReceive('whereNull')->with('user_id')->once()->andReturnSelf();
        $guestLookupQ->shouldReceive('first')->once()->andReturn($staleGuestCart);

        // Inside lockForUpdate transaction, source cart is already deleted by winning concurrent request -> returns null
        $lockSrcQ = Mockery::mock();
        $lockSrcQ->shouldReceive('where')->with('id', 50)->once()->andReturnSelf();
        $lockSrcQ->shouldReceive('whereNull')->with('user_id')->once()->andReturnSelf();
        $lockSrcQ->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $lockSrcQ->shouldReceive('first')->once()->andReturn(null);

        $cartAlias->shouldReceive('with')->with(['items.product.images', 'items.variant'])->once()->andReturn($custInitQ);
        $cartAlias->shouldReceive('with')->with('items')->once()->andReturn($guestLookupQ);
        $cartAlias->shouldReceive('with')->with(['items.product', 'items.variant.inventory'])->once()->andReturn($lockSrcQ);

        $user = new User(['name' => 'Customer']);
        $user->id = 77;

        $res = (new CartService())->getOrCreateCart($user, 'sess_race');
        $this->assertSame($customerCart, $res);
    }
}
