<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\BankTransferSubmittedEvent;
use App\Events\BankTransferVerifiedEvent;
use App\Events\PaymentOutcomeEvent;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Api\V1\Payments\BankTransferController;
use App\Models\ActivityLog;
use App\Models\BankTransferProof;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentProvider;
use App\Models\PaymentStatusHistory;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Services\CartService;
use App\Services\InventoryService;
use App\Services\PaymentService;
use App\Services\Payments\BankGateway;
use App\Services\Payments\CodGateway;
use App\Services\Payments\PaymentManager;
use App\Services\Payments\PaymentTransactionService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Mockery;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class PaymentCartClearingUnitTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    #[RunInSeparateProcess]
    public function test_confirm_payment_paid_clears_customer_and_guest_cart_once_on_transition(): void
    {
        Event::fake([PaymentOutcomeEvent::class]);
        DB::shouldReceive('transaction')->once()->andReturnUsing(fn ($cb) => $cb());

        $historyRel = Mockery::mock();
        $historyRel->shouldReceive('create')->once()->andReturnTrue();

        $orderAlias = Mockery::mock('alias:' . Order::class);
        $orderAlias->id = 101;
        $orderAlias->order_number = 'WD-PAY101';
        $orderAlias->customer_id = 55;
        $orderAlias->guest_session_id = 'sess_101';
        $orderAlias->status = OrderStatus::PLACED;
        $orderAlias->payment_status = PaymentStatus::PENDING;
        $orderAlias->shouldReceive('update')->once()->andReturn(true);
        $orderAlias->shouldReceive('statusHistories')->once()->andReturn($historyRel);

        $orderLockQ = Mockery::mock();
        $orderLockQ->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $orderLockQ->shouldReceive('firstOrFail')->once()->andReturn($orderAlias);
        $orderAlias->shouldReceive('where')->with('id', 101)->once()->andReturn($orderLockQ);

        $paymentAlias = Mockery::mock('alias:' . Payment::class);
        $paymentAlias->id = 201;
        $paymentAlias->order_id = 101;
        $paymentAlias->status = PaymentStatus::PENDING;
        $paymentAlias->provider = 'stripe';
        $paymentAlias->payment_method = 'stripe';
        $paymentAlias->amount = 80.00;
        $paymentAlias->currency = 'USD';
        $paymentAlias->is_test = true;
        $paymentAlias->environment = 'test';
        $paymentAlias->paid_at = null;
        $paymentAlias->provider_payment_id = null;
        $paymentAlias->gateway_response = [];
        $paymentAlias->shouldReceive('update')->once()->andReturn(true);
        $paymentAlias->shouldReceive('fresh')->once()->andReturn($paymentAlias);

        $payLockQ = Mockery::mock();
        $payLockQ->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $payLockQ->shouldReceive('firstOrFail')->once()->andReturn($paymentAlias);

        $reuseQ = Mockery::mock();
        $reuseQ->shouldReceive('where')->with('order_id', '!=', 101)->once()->andReturnSelf();
        $reuseQ->shouldReceive('exists')->once()->andReturn(false);

        $paymentAlias->shouldReceive('where')->with('id', 201)->once()->andReturn($payLockQ);
        $paymentAlias->shouldReceive('where')->with('transaction_id', 'pi_ok_101')->once()->andReturn($reuseQ);

        $txnAlias = Mockery::mock('alias:' . PaymentTransaction::class);
        $txnAlias->shouldReceive('create')->once()->andReturnTrue();

        $histAlias = Mockery::mock('alias:' . PaymentStatusHistory::class);
        $histAlias->shouldReceive('create')->once()->andReturnTrue();

        $cartAlias = Mockery::mock('alias:' . Cart::class);
        $userCart = clone $cartAlias;
        $guestCart = clone $cartAlias;

        $userCartQ = Mockery::mock();
        $userCartQ->shouldReceive('first')->once()->andReturn($userCart);
        $guestCartQ = Mockery::mock();
        $guestCartQ->shouldReceive('whereNull')->with('user_id')->once()->andReturnSelf();
        $guestCartQ->shouldReceive('first')->once()->andReturn($guestCart);

        $cartAlias->shouldReceive('where')->with('user_id', 55)->once()->andReturn($userCartQ);
        $cartAlias->shouldReceive('where')->with('session_id', 'sess_101')->once()->andReturn($guestCartQ);

        $cartService = Mockery::mock(CartService::class);
        $cartService->shouldReceive('clearCart')->with($userCart)->once();
        $cartService->shouldReceive('clearCart')->with($guestCart)->once();
        $this->app->instance(CartService::class, $cartService);

        $invService = Mockery::mock(InventoryService::class);
        $invService->shouldReceive('commitReservationsForOrder')->with(101)->once();

        $service = new PaymentTransactionService(Mockery::mock(PaymentManager::class), $invService);
        $result = $service->confirmPaymentPaid($orderAlias, $paymentAlias, 'pi_ok_101');

        $this->assertSame(201, $result->id);
    }

    #[RunInSeparateProcess]
    public function test_confirm_payment_paid_duplicate_callback_does_not_clear_new_cart(): void
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(fn ($cb) => $cb());

        $orderAlias = Mockery::mock('alias:' . Order::class);
        $orderAlias->id = 102;
        $orderAlias->payment_status = PaymentStatus::PAID;

        $orderLockQ = Mockery::mock();
        $orderLockQ->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $orderLockQ->shouldReceive('firstOrFail')->once()->andReturn($orderAlias);
        $orderAlias->shouldReceive('where')->with('id', 102)->once()->andReturn($orderLockQ);

        $paymentAlias = Mockery::mock('alias:' . Payment::class);
        $paymentAlias->id = 202;
        $paymentAlias->status = PaymentStatus::PAID;

        $payLockQ = Mockery::mock();
        $payLockQ->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $payLockQ->shouldReceive('firstOrFail')->once()->andReturn($paymentAlias);
        $paymentAlias->shouldReceive('where')->with('id', 202)->once()->andReturn($payLockQ);

        $cartService = Mockery::mock(CartService::class);
        $cartService->shouldNotReceive('clearCart');
        $this->app->instance(CartService::class, $cartService);

        $invService = Mockery::mock(InventoryService::class);
        $invService->shouldNotReceive('commitReservationsForOrder');

        $service = new PaymentTransactionService(Mockery::mock(PaymentManager::class), $invService);
        $result = $service->confirmPaymentPaid($orderAlias, $paymentAlias, 'pi_dup_102');

        $this->assertSame(202, $result->id);
    }

    #[RunInSeparateProcess]
    public function test_mark_payment_failed_or_cancelled_never_clears_cart(): void
    {
        Event::fake([PaymentOutcomeEvent::class]);
        DB::shouldReceive('transaction')->once()->andReturnUsing(fn ($cb) => $cb());

        $orderAlias = Mockery::mock('alias:' . Order::class);
        $orderAlias->id = 103;
        $orderAlias->status = OrderStatus::PLACED;
        $orderAlias->payment_status = PaymentStatus::PENDING;
        $orderAlias->shouldReceive('update')->once()->andReturn(true);

        $paymentAlias = Mockery::mock('alias:' . Payment::class);
        $paymentAlias->id = 203;
        $paymentAlias->order_id = 103;
        $paymentAlias->status = PaymentStatus::PENDING;
        $paymentAlias->provider = 'stripe';
        $paymentAlias->payment_method = 'stripe';
        $paymentAlias->amount = 80.00;
        $paymentAlias->currency = 'USD';
        $paymentAlias->is_test = true;
        $paymentAlias->environment = 'test';
        $paymentAlias->transaction_id = 'cs_cancel_103';
        $paymentAlias->gateway_response = [];
        $paymentAlias->order = $orderAlias;

        $txnAlias = Mockery::mock('alias:' . PaymentTransaction::class);
        $txnAlias->shouldReceive('create')->once()->andReturnTrue();
        $paymentAlias->shouldReceive('update')->once()->andReturn(true);
        $paymentAlias->shouldReceive('fresh')->once()->andReturn($paymentAlias);

        $payLockQ = Mockery::mock();
        $payLockQ->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $payLockQ->shouldReceive('firstOrFail')->once()->andReturn($paymentAlias);
        $paymentAlias->shouldReceive('where')->with('id', 203)->once()->andReturn($payLockQ);

        $histAlias = Mockery::mock('alias:' . PaymentStatusHistory::class);
        $histAlias->shouldReceive('create')->once()->andReturnTrue();

        $cartService = Mockery::mock(CartService::class);
        $cartService->shouldNotReceive('clearCart');
        $this->app->instance(CartService::class, $cartService);

        $invService = Mockery::mock(InventoryService::class);

        $service = new PaymentTransactionService(Mockery::mock(PaymentManager::class), $invService);
        $result = $service->markPaymentFailedOrCancelled($paymentAlias, PaymentStatus::CANCELLED, 'Customer cancelled');

        $this->assertSame(203, $result->id);
    }

    #[RunInSeparateProcess]
    public function test_cod_and_bank_transfer_gateways_initialize_as_pending(): void
    {
        $order = new Order(['order_number' => 'WD-OFFLINE1']);

        $codResult = (new CodGateway())->initiatePayment($order, []);
        $this->assertSame('pending', $codResult['status']);
        $this->assertFalse($codResult['requires_redirect']);

        $providerAlias = Mockery::mock('alias:' . PaymentProvider::class);
        $provider = clone $providerAlias;
        $provider->is_enabled = true;
        $provider->public_config = [
            'bank_details' => [
                'bank_name' => 'Test Bank',
                'account_title' => 'WearDay',
                'account_number_or_iban' => 'IBAN123456',
            ],
        ];
        $q = Mockery::mock();
        $q->shouldReceive('first')->once()->andReturn($provider);
        $providerAlias->shouldReceive('where')->with('code', 'bank')->once()->andReturn($q);

        $bankResult = (new BankGateway())->initiatePayment($order, []);
        $this->assertSame('pending', $bankResult['status']);
        $this->assertFalse($bankResult['requires_redirect']);
    }

    #[RunInSeparateProcess]
    public function test_record_cod_collection_clears_cart_only_when_collected_and_preserves_on_failed_or_duplicate(): void
    {
        DB::shouldReceive('transaction')->times(3)->andReturnUsing(fn ($cb) => $cb());

        $orderAlias = Mockery::mock('alias:' . Order::class);
        $orderAlias->id = 104;
        $orderAlias->order_number = 'WD-COD104';
        $orderAlias->customer_id = 66;
        $orderAlias->guest_session_id = null;
        $orderAlias->payment_status = PaymentStatus::PENDING;
        $orderAlias->shouldReceive('update')->twice()->andReturn(true);

        $orderLockQ = Mockery::mock();
        $orderLockQ->shouldReceive('lockForUpdate')->times(3)->andReturnSelf();
        $orderLockQ->shouldReceive('firstOrFail')->times(3)->andReturn($orderAlias);
        $orderAlias->shouldReceive('where')->with('id', 104)->times(3)->andReturn($orderLockQ);

        $paymentPending = Mockery::mock('alias:' . Payment::class);
        $paymentPending->id = 204;
        $paymentPending->order_id = 104;
        $paymentPending->provider = 'cod';
        $paymentPending->payment_method = 'cod';
        $paymentPending->status = PaymentStatus::PENDING;
        $paymentPending->amount = 50.00;
        $paymentPending->currency = 'USD';
        $paymentPending->transaction_id = 'COD-104';
        $paymentPending->is_test = true;
        $paymentPending->environment = 'test';
        $paymentPending->shouldReceive('update')->twice()->andReturn(true);
        $paymentPending->shouldReceive('fresh')->twice()->andReturn($paymentPending);

        $paymentPaid = clone $paymentPending;
        $paymentPaid->status = PaymentStatus::PAID;

        $payLockQ1 = Mockery::mock();
        $payLockQ1->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $payLockQ1->shouldReceive('firstOrFail')->once()->andReturn($paymentPending);

        $payLockQ2 = Mockery::mock();
        $payLockQ2->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $payLockQ2->shouldReceive('firstOrFail')->once()->andReturn($paymentPaid);

        $payLockQ3 = Mockery::mock();
        $payLockQ3->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $payLockQ3->shouldReceive('firstOrFail')->once()->andReturn($paymentPending);

        $paymentPending->shouldReceive('where')->with('id', 204)->times(3)->andReturn($payLockQ1, $payLockQ2, $payLockQ3);

        $txnAlias = Mockery::mock('alias:' . PaymentTransaction::class);
        $txnAlias->shouldReceive('create')->twice()->andReturnTrue();

        $histAlias = Mockery::mock('alias:' . PaymentStatusHistory::class);
        $histAlias->shouldReceive('create')->twice()->andReturnTrue();

        $activityAlias = Mockery::mock('alias:' . ActivityLog::class);
        $activityAlias->shouldReceive('log')->twice()->andReturnNull();

        $cartAlias = Mockery::mock('alias:' . Cart::class);
        $userCart = clone $cartAlias;
        $userCartQ = Mockery::mock();
        $userCartQ->shouldReceive('first')->once()->andReturn($userCart);
        $cartAlias->shouldReceive('where')->with('user_id', 66)->once()->andReturn($userCartQ);

        $cartService = Mockery::mock(CartService::class);
        $cartService->shouldReceive('clearCart')->with($userCart)->once();
        $this->app->instance(CartService::class, $cartService);

        $invService = Mockery::mock(InventoryService::class);
        $invService->shouldReceive('commitReservationsForOrder')->with(104)->once();

        $actor = new User(['name' => 'Admin']);
        $actor->id = 1;

        $service = new PaymentTransactionService(Mockery::mock(PaymentManager::class), $invService);

        // 1. COD collected -> clears cart once
        $service->recordCodCollection($paymentPending, 'collected', 'Paid cash', $actor);
        // 2. Duplicate COD collected -> idempotent early return, does NOT clear cart again
        $service->recordCodCollection($paymentPaid, 'collected', 'Dup', $actor);
        // 3. COD failed -> never clears cart
        $service->recordCodCollection($paymentPending, 'failed', 'Customer unavailable', $actor);

        $this->assertTrue(true);
    }

    #[RunInSeparateProcess]
    public function test_bank_transfer_pending_and_awaiting_verification_preserve_cart(): void
    {
        Event::fake([BankTransferSubmittedEvent::class]);
        Storage::fake('local');
        DB::shouldReceive('transaction')->once()->andReturnUsing(fn ($cb) => $cb());

        $providerAlias = Mockery::mock('alias:' . PaymentProvider::class);
        $providerQ = Mockery::mock();
        $providerQ->shouldReceive('first')->once()->andReturn($providerAlias);
        $providerAlias->is_enabled = true;
        $providerAlias->public_config = [
            'bank_details' => [
                'bank_name' => 'WearDay Bank',
                'account_title' => 'WearDay',
                'account_number_or_iban' => 'PK00TEST0001',
            ],
        ];
        $providerAlias->shouldReceive('where')->with('code', 'bank')->once()->andReturn($providerQ);

        $order = Mockery::mock('alias:' . Order::class);
        $order->id = 301;
        $order->order_number = 'WD-BT301';
        $order->customer_id = 71;
        $order->guest_session_id = null;
        $order->payment_method = 'bank transfer';
        $order->status = OrderStatus::PLACED;
        $order->payment_status = PaymentStatus::PENDING;
        $order->total_amount = 2500.0;

        $payment = Mockery::mock('alias:' . Payment::class);
        $payment->id = 401;
        $payment->order_id = 301;
        $payment->provider = 'bank';
        $payment->payment_method = 'bank';
        $payment->status = PaymentStatus::PENDING;

        // 1. Pending Bank Transfer initiation returns pending (not paid)
        $initResult = (new BankGateway())->initiatePayment($order, [], []);
        $this->assertSame('pending', $initResult['status']);
        $this->assertFalse($initResult['requires_redirect']);

        // 2. Uploading proof transitions to awaiting_verification without clearing cart
        $orderLookupQ = Mockery::mock();
        $orderLookupQ->shouldReceive('firstOrFail')->once()->andReturn($order);
        $orderLockQ = Mockery::mock();
        $orderLockQ->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $orderLockQ->shouldReceive('firstOrFail')->once()->andReturn($order);
        $order->shouldReceive('where')->with('order_number', 'WD-BT301')->once()->andReturn($orderLookupQ);
        $order->shouldReceive('where')->with('id', 301)->once()->andReturn($orderLockQ);
        $order->shouldReceive('update')->once()->with(['payment_status' => PaymentStatus::AWAITING_VERIFICATION])->andReturn(true);

        $payLatestQ = Mockery::mock();
        $payLatestQ->shouldReceive('latest')->with('id')->once()->andReturnSelf();
        $payLatestQ->shouldReceive('first')->once()->andReturn($payment);
        $payLockQ = Mockery::mock();
        $payLockQ->shouldReceive('latest')->with('id')->once()->andReturnSelf();
        $payLockQ->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $payLockQ->shouldReceive('first')->once()->andReturn($payment);
        $payment->shouldReceive('where')->with('order_id', 301)->twice()->andReturn($payLatestQ, $payLockQ);
        $payment->shouldReceive('update')->once()->with(['status' => PaymentStatus::AWAITING_VERIFICATION])->andReturn(true);

        $proofAlias = Mockery::mock('alias:' . BankTransferProof::class);
        $proofCreated = clone $proofAlias;
        $proofCreated->id = 501;
        $proofCreated->transfer_reference = 'TXN-BT-301';
        $proofAlias->shouldReceive('create')->once()->andReturn($proofCreated);

        $histAlias = Mockery::mock('alias:' . PaymentStatusHistory::class);
        $histAlias->shouldReceive('create')->once()->andReturnTrue();

        $cartService = Mockery::mock(CartService::class);
        $cartService->shouldNotReceive('clearCart');
        $this->app->instance(CartService::class, $cartService);

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $tmpFile = tempnam(sys_get_temp_dir(), 'btproof_');
        file_put_contents($tmpFile, $pngBytes);
        $uploaded = new UploadedFile($tmpFile, 'receipt.png', 'image/png', null, true);

        $user = new User(['name' => 'Customer']);
        $user->id = 71;

        $request = Request::create('/api/v1/orders/WD-BT301/bank-transfer/proof', 'POST', [
            'transfer_reference' => 'TXN-BT-301',
        ], [], ['proof_file' => $uploaded]);
        $request->setUserResolver(fn () => $user);

        $response = (new BankTransferController())->storeProof($request, 'WD-BT301');
        @unlink($tmpFile);

        $this->assertSame(201, $response->getStatusCode());
        $payload = $response->getData(true);
        $this->assertSame(PaymentStatus::AWAITING_VERIFICATION->value, $payload['payment_status']);
    }

    #[RunInSeparateProcess]
    public function test_bank_transfer_authorized_approval_marks_paid_and_clears_correct_cart(): void
    {
        Event::fake([BankTransferVerifiedEvent::class]);
        DB::shouldReceive('transaction')->once()->andReturnUsing(fn ($cb) => $cb());

        $payment = Mockery::mock('alias:' . Payment::class);
        $payment->id = 402;
        $payment->order_id = 302;
        $payment->provider = 'bank';
        $payment->payment_method = 'bank';
        $payment->amount = 3200.0;
        $payment->paid_at = null;
        $payment->status = PaymentStatus::AWAITING_VERIFICATION;

        $payLockQ = Mockery::mock();
        $payLockQ->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $payLockQ->shouldReceive('firstOrFail')->once()->andReturn($payment);
        $payment->shouldReceive('where')->with('id', 402)->once()->andReturn($payLockQ);
        $payment->shouldReceive('update')->once()->with(Mockery::on(function (array $data): bool {
            return ($data['status'] ?? null) === PaymentStatus::PAID
                && ($data['amount_captured'] ?? null) === 3200.0
                && array_key_exists('failure_reason', $data)
                && $data['failure_reason'] === null;
        }))->andReturn(true);

        $order = Mockery::mock('alias:' . Order::class);
        $order->id = 302;
        $order->order_number = 'WD-BT302';
        $order->customer_id = 77;
        $order->guest_session_id = 'guest_bt_77';
        $order->status = OrderStatus::PLACED;
        $order->payment_status = PaymentStatus::AWAITING_VERIFICATION;
        $order->paid_at = null;

        $orderLockQ = Mockery::mock();
        $orderLockQ->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $orderLockQ->shouldReceive('firstOrFail')->once()->andReturn($order);
        $order->shouldReceive('where')->with('id', 302)->once()->andReturn($orderLockQ);
        $order->shouldReceive('update')->once()->with(Mockery::on(function (array $data): bool {
            return ($data['payment_status'] ?? null) === PaymentStatus::PAID;
        }))->andReturn(true);
        $order->shouldReceive('update')->once()->with(['status' => OrderStatus::PROCESSING])->andReturn(true);

        $proofAlias = Mockery::mock('alias:' . BankTransferProof::class);
        $proofQ = Mockery::mock();
        $proofQ->shouldReceive('latest')->with('id')->once()->andReturnSelf();
        $proofQ->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $proofQ->shouldReceive('first')->once()->andReturn(null);
        $proofAlias->shouldReceive('where')->with('order_id', 302)->once()->andReturn($proofQ);

        $histAlias = Mockery::mock('alias:' . PaymentStatusHistory::class);
        $histAlias->shouldReceive('create')->once()->andReturnTrue();

        $activityAlias = Mockery::mock('alias:' . ActivityLog::class);
        $activityAlias->shouldReceive('log')->once()->andReturnNull();

        $invService = Mockery::mock(InventoryService::class);
        $invService->shouldReceive('commitReservationsForOrder')->with(302)->once();
        $this->app->instance(InventoryService::class, $invService);

        $cartAlias = Mockery::mock('alias:' . Cart::class);
        $userCart = clone $cartAlias;
        $guestCart = clone $cartAlias;

        $userCartQ = Mockery::mock();
        $userCartQ->shouldReceive('first')->once()->andReturn($userCart);
        $guestCartQ = Mockery::mock();
        $guestCartQ->shouldReceive('whereNull')->with('user_id')->once()->andReturnSelf();
        $guestCartQ->shouldReceive('first')->once()->andReturn($guestCart);

        $cartAlias->shouldReceive('where')->with('user_id', 77)->once()->andReturn($userCartQ);
        $cartAlias->shouldReceive('where')->with('session_id', 'guest_bt_77')->once()->andReturn($guestCartQ);

        $cartService = Mockery::mock(CartService::class);
        $cartService->shouldReceive('clearCart')->with($userCart)->once();
        $cartService->shouldReceive('clearCart')->with($guestCart)->once();
        $this->app->instance(CartService::class, $cartService);

        $admin = Mockery::mock(User::class)->makePartial();
        $admin->id = 1;
        $admin->shouldReceive('isSuperAdmin')->andReturn(false);
        $admin->shouldReceive('hasRole')->andReturn(false);
        $admin->shouldReceive('hasPermission')->with('payments.manage')->andReturn(true);

        $request = Request::create('/admin/payments/402/bank-verify', 'POST', [
            'action' => 'approve',
            'notes' => 'Verified on bank statement',
        ]);
        $request->setUserResolver(fn () => $admin);

        $controller = new AdminPaymentController(
            Mockery::mock(PaymentService::class),
            Mockery::mock(PaymentManager::class)
        );
        $response = $controller->verifyBankTransfer($request, $payment);
        $this->assertTrue($response->isRedirect());
        $this->assertSame('Bank transfer payment verified and order moved to processing.', session('success'));
    }

    #[RunInSeparateProcess]
    public function test_bank_transfer_duplicate_approval_does_not_clear_newer_cart(): void
    {
        Event::fake([BankTransferVerifiedEvent::class]);
        DB::shouldReceive('transaction')->once()->andReturnUsing(fn ($cb) => $cb());

        $payment = Mockery::mock('alias:' . Payment::class);
        $payment->id = 403;
        $payment->order_id = 303;
        $payment->provider = 'bank';
        $payment->payment_method = 'bank';
        $payment->status = PaymentStatus::PAID;

        $payLockQ = Mockery::mock();
        $payLockQ->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $payLockQ->shouldReceive('firstOrFail')->once()->andReturn($payment);
        $payment->shouldReceive('where')->with('id', 403)->once()->andReturn($payLockQ);
        $payment->shouldNotReceive('update');

        $order = Mockery::mock('alias:' . Order::class);
        $order->id = 303;
        $order->payment_status = PaymentStatus::PAID;

        $orderLockQ = Mockery::mock();
        $orderLockQ->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $orderLockQ->shouldReceive('firstOrFail')->once()->andReturn($order);
        $order->shouldReceive('where')->with('id', 303)->once()->andReturn($orderLockQ);
        $order->shouldNotReceive('update');

        $cartService = Mockery::mock(CartService::class);
        $cartService->shouldNotReceive('clearCart');
        $this->app->instance(CartService::class, $cartService);

        $admin = Mockery::mock(User::class)->makePartial();
        $admin->id = 1;
        $admin->shouldReceive('isSuperAdmin')->andReturn(true);

        $request = Request::create('/admin/payments/403/bank-verify', 'POST', [
            'action' => 'approve',
        ]);
        $request->setUserResolver(fn () => $admin);

        $controller = new AdminPaymentController(
            Mockery::mock(PaymentService::class),
            Mockery::mock(PaymentManager::class)
        );
        $response = $controller->verifyBankTransfer($request, $payment);
        $this->assertTrue($response->isRedirect());
        $this->assertSame('Payment has already been verified and marked paid.', session('error'));
    }

    #[RunInSeparateProcess]
    public function test_bank_transfer_rejection_preserves_cart(): void
    {
        Event::fake([BankTransferVerifiedEvent::class]);
        DB::shouldReceive('transaction')->once()->andReturnUsing(fn ($cb) => $cb());

        $payment = Mockery::mock('alias:' . Payment::class);
        $payment->id = 404;
        $payment->order_id = 304;
        $payment->provider = 'bank';
        $payment->payment_method = 'bank';
        $payment->status = PaymentStatus::AWAITING_VERIFICATION;

        $payLockQ = Mockery::mock();
        $payLockQ->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $payLockQ->shouldReceive('firstOrFail')->once()->andReturn($payment);
        $payment->shouldReceive('where')->with('id', 404)->once()->andReturn($payLockQ);
        $payment->shouldReceive('update')->once()->with([
            'status' => PaymentStatus::FAILED,
            'failure_reason' => 'Slip amount mismatch',
        ])->andReturn(true);

        $order = Mockery::mock('alias:' . Order::class);
        $order->id = 304;
        $order->order_number = 'WD-BT304';
        $order->payment_status = PaymentStatus::AWAITING_VERIFICATION;

        $orderLockQ = Mockery::mock();
        $orderLockQ->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $orderLockQ->shouldReceive('firstOrFail')->once()->andReturn($order);
        $order->shouldReceive('where')->with('id', 304)->once()->andReturn($orderLockQ);
        $order->shouldReceive('update')->once()->with(['payment_status' => PaymentStatus::FAILED])->andReturn(true);

        $proofAlias = Mockery::mock('alias:' . BankTransferProof::class);
        $proofQ = Mockery::mock();
        $proofQ->shouldReceive('latest')->with('id')->once()->andReturnSelf();
        $proofQ->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $proofQ->shouldReceive('first')->once()->andReturn(null);
        $proofAlias->shouldReceive('where')->with('order_id', 304)->once()->andReturn($proofQ);

        $histAlias = Mockery::mock('alias:' . PaymentStatusHistory::class);
        $histAlias->shouldReceive('create')->once()->andReturnTrue();

        $activityAlias = Mockery::mock('alias:' . ActivityLog::class);
        $activityAlias->shouldReceive('log')->once()->andReturnNull();

        $cartService = Mockery::mock(CartService::class);
        $cartService->shouldNotReceive('clearCart');
        $this->app->instance(CartService::class, $cartService);

        $admin = Mockery::mock(User::class)->makePartial();
        $admin->id = 1;
        $admin->shouldReceive('isSuperAdmin')->andReturn(true);

        $request = Request::create('/admin/payments/404/bank-verify', 'POST', [
            'action' => 'reject',
            'rejection_reason' => 'Slip amount mismatch',
        ]);
        $request->setUserResolver(fn () => $admin);

        $controller = new AdminPaymentController(
            Mockery::mock(PaymentService::class),
            Mockery::mock(PaymentManager::class)
        );
        $response = $controller->verifyBankTransfer($request, $payment);
        $this->assertTrue($response->isRedirect());
        $this->assertSame('Bank transfer proof rejected with reason recorded.', session('success'));
    }

    #[RunInSeparateProcess]
    public function test_bank_transfer_unauthorized_approval_aborts_403_and_preserves_cart(): void
    {
        $route = Route::getRoutes()->getByName('admin.payments.bank_verify');
        $this->assertNotNull($route);
        $this->assertContains('permission:payments.manage', $route->gatherMiddleware());

        $payment = Mockery::mock('alias:' . Payment::class);
        $payment->id = 405;

        $cartService = Mockery::mock(CartService::class);
        $cartService->shouldNotReceive('clearCart');
        $this->app->instance(CartService::class, $cartService);

        $customer = Mockery::mock(User::class)->makePartial();
        $customer->id = 99;
        $customer->shouldReceive('isSuperAdmin')->andReturn(false);
        $customer->shouldReceive('hasRole')->with(['super_admin', 'admin'])->andReturn(false);
        $customer->shouldReceive('hasPermission')->with('payments.manage')->andReturn(false);

        $request = Request::create('/admin/payments/405/bank-verify', 'POST', [
            'action' => 'approve',
        ]);
        $request->setUserResolver(fn () => $customer);

        try {
            $controller = new AdminPaymentController(
                Mockery::mock(PaymentService::class),
                Mockery::mock(PaymentManager::class)
            );
            $controller->verifyBankTransfer($request, $payment);
            $this->fail('Expected 403 HttpException for unauthorized user.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
    }

    #[RunInSeparateProcess]
    public function test_clear_order_cart_scopes_customer_and_guest_carts_strictly(): void
    {
        $cartAlias = Mockery::mock('alias:' . Cart::class);
        $customerCart = clone $cartAlias;
        $guestCart = clone $cartAlias;

        $customerCartQ = Mockery::mock();
        $customerCartQ->shouldReceive('first')->once()->andReturn($customerCart);
        $cartAlias->shouldReceive('where')->with('user_id', 88)->once()->andReturn($customerCartQ);

        $guestCartQ = Mockery::mock();
        $guestCartQ->shouldReceive('whereNull')->with('user_id')->once()->andReturnSelf();
        $guestCartQ->shouldReceive('first')->once()->andReturn($guestCart);
        $cartAlias->shouldReceive('where')->with('session_id', 'guest_only_99')->once()->andReturn($guestCartQ);

        $cartService = Mockery::mock(CartService::class);
        $cartService->shouldReceive('clearCart')->with($customerCart)->once();
        $cartService->shouldReceive('clearCart')->with($guestCart)->once();
        $this->app->instance(CartService::class, $cartService);

        $service = new PaymentTransactionService(Mockery::mock(PaymentManager::class), Mockery::mock(InventoryService::class));

        $customerOrder = new Order(['customer_id' => 88, 'guest_session_id' => null]);
        $service->clearOrderCart($customerOrder);

        $guestOrder = new Order(['customer_id' => null, 'guest_session_id' => 'guest_only_99']);
        $service->clearOrderCart($guestOrder);

        $this->assertTrue(true);
    }
}
