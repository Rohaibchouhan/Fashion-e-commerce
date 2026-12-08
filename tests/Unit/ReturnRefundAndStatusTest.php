<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Enums\ReturnStatus;
use App\Events\ReturnStatusUpdatedEvent;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\ReturnRequest;
use App\Services\InventoryService;
use App\Services\PaymentService;
use App\Services\ReturnPhotoService;
use App\Services\ReturnService;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Mockery;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;

class ReturnRefundAndStatusTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    private function makeService(?PaymentService $paymentService = null): ReturnService
    {
        return new ReturnService(
            Mockery::mock(InventoryService::class),
            $paymentService ?? Mockery::mock(PaymentService::class),
            new ReturnPhotoService()
        );
    }

    public function test_valid_and_invalid_return_status_transitions(): void
    {
        $this->assertTrue(ReturnStatus::REQUESTED->canTransitionTo(ReturnStatus::APPROVED));
        $this->assertTrue(ReturnStatus::REQUESTED->canTransitionTo(ReturnStatus::REJECTED));
        $this->assertFalse(ReturnStatus::REQUESTED->canTransitionTo(ReturnStatus::REFUNDED));
        $this->assertFalse(ReturnStatus::REQUESTED->canTransitionTo(ReturnStatus::INSPECTED));

        $this->assertTrue(ReturnStatus::APPROVED->canTransitionTo(ReturnStatus::INSPECTED));
        $this->assertTrue(ReturnStatus::INSPECTED->canTransitionTo(ReturnStatus::REFUNDED));
        $this->assertTrue(ReturnStatus::INSPECTED->canTransitionTo(ReturnStatus::REFUND_PROCESSING));
        $this->assertTrue(ReturnStatus::REFUND_PROCESSING->canTransitionTo(ReturnStatus::REFUNDED));

        $this->assertSame([], ReturnStatus::REJECTED->allowedNextStatuses());
        $this->assertSame([], ReturnStatus::COMPLETED->allowedNextStatuses());
    }

    public function test_approve_return_does_not_mark_order_or_return_as_refunded(): void
    {
        Event::fake([ReturnStatusUpdatedEvent::class]);

        $returnRequest = Mockery::mock(ReturnRequest::class)->makePartial();
        $returnRequest->status = ReturnStatus::REQUESTED;
        $returnRequest->rma_number = 'RMA-APP1';
        $returnRequest->shouldReceive('update')->once()->andReturnUsing(function (array $attrs) use ($returnRequest) {
            foreach ($attrs as $k => $v) {
                $returnRequest->{$k} = $v;
            }
            return true;
        });

        $result = $this->makeService()->approveReturn($returnRequest);

        $this->assertSame(ReturnStatus::APPROVED, $result->status);
        $this->assertNotSame(ReturnStatus::REFUNDED, $result->status);
    }

    public function test_invalid_transition_throws_clear_exception(): void
    {
        $returnRequest = new ReturnRequest([
            'rma_number' => 'RMA-INV1',
            'status' => ReturnStatus::REJECTED,
            'resolution' => 'refund',
            'refund_amount' => 50.00,
        ]);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage("Invalid return status transition from 'rejected' to 'approved'");

        $this->makeService()->approveReturn($returnRequest);
    }

    public function test_duplicate_refund_on_already_refunded_return_is_rejected(): void
    {
        $returnRequest = new ReturnRequest([
            'rma_number' => 'RMA-DUP1',
            'status' => ReturnStatus::REFUNDED,
            'resolution' => 'refund',
            'refund_amount' => 50.00,
        ]);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('has already been refunded');

        $this->makeService()->processApprovedRefund($returnRequest);
    }

    #[RunInSeparateProcess]
    public function test_null_payment_records_manual_required_and_does_not_mark_return_refunded(): void
    {
        Event::fake([ReturnStatusUpdatedEvent::class]);
        DB::shouldReceive('transaction')->once()->andReturnUsing(fn ($cb) => $cb());

        $refundQuery = Mockery::mock();
        $refundQuery->shouldReceive('whereIn')->once()->andReturnSelf();
        $refundQuery->shouldReceive('exists')->once()->andReturn(false);

        $orderRefundQuery = Mockery::mock();
        $orderRefundQuery->shouldReceive('whereIn')->once()->andReturnSelf();
        $orderRefundQuery->shouldReceive('sum')->with('amount')->once()->andReturn(0);

        $createdRefund = Mockery::mock('alias:' . Refund::class);
        $createdRefund->shouldReceive('where')->with('return_id', 10)->once()->andReturn($refundQuery);
        $createdRefund->shouldReceive('where')->with('order_id', 55)->once()->andReturn($orderRefundQuery);
        $createdRefund->status = 'manual_required';
        $createdRefund->payment_id = null;
        $createdRefund->refund_number = 'REF-MANUAL1';
        $createdRefund->notes = 'No payment record found on order; manual refund handling required.';

        $createdRefund->shouldReceive('create')->once()->withArgs(function (array $attrs) {
            return $attrs['payment_id'] === null
                && $attrs['status'] === 'manual_required'
                && str_contains($attrs['notes'], 'manual refund handling required');
        })->andReturn($createdRefund);

        $paymentsRel = Mockery::mock(\Illuminate\Database\Eloquent\Relations\HasMany::class);
        $paymentsRel->shouldReceive('latest->first')->andReturn(null);

        $orderMock = Mockery::mock('alias:' . Order::class);
        $orderMock->id = 55;
        $orderMock->order_number = 'ORD-NULLPAY';
        $orderMock->total = 100.00;
        $orderMock->latestPayment = null;
        $orderMock->shouldReceive('payments')->andReturn($paymentsRel);

        $orderLockQuery = Mockery::mock();
        $orderLockQuery->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $orderLockQuery->shouldReceive('first')->once()->andReturn($orderMock);
        $orderMock->shouldReceive('where')->with('id', 55)->once()->andReturn($orderLockQuery);

        $returnRequest = Mockery::mock(ReturnRequest::class)->makePartial();
        $returnRequest->id = 10;
        $returnRequest->exists = false;
        $returnRequest->rma_number = 'RMA-NULL1';
        $returnRequest->status = ReturnStatus::INSPECTED;
        $returnRequest->resolution = 'refund';
        $returnRequest->refund_amount = 45.00;
        $returnRequest->setRelation('order', $orderMock);
        $returnRequest->shouldReceive('update')->once()->with(['status' => ReturnStatus::REFUND_PROCESSING])
            ->andReturnUsing(function (array $attrs) use ($returnRequest) {
                $returnRequest->status = $attrs['status'];
                return true;
            });

        $paymentService = Mockery::mock(PaymentService::class);
        $paymentService->shouldNotReceive('refundPayment');

        $refund = $this->makeService($paymentService)->processApprovedRefund($returnRequest, 1);

        $this->assertSame('manual_required', $refund->status);
        $this->assertNull($refund->payment_id);
        $this->assertSame(ReturnStatus::REFUND_PROCESSING, $returnRequest->status);
    }

    #[RunInSeparateProcess]
    public function test_refund_amount_exceeding_payment_amount_is_rejected(): void
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(fn ($cb) => $cb());

        $refundQuery = Mockery::mock();
        $refundQuery->shouldReceive('whereIn')->once()->andReturnSelf();
        $refundQuery->shouldReceive('exists')->once()->andReturn(false);

        $orderRefundQuery = Mockery::mock();
        $orderRefundQuery->shouldReceive('whereIn')->once()->andReturnSelf();
        $orderRefundQuery->shouldReceive('sum')->with('amount')->once()->andReturn(0);

        $refundMock = Mockery::mock('alias:' . Refund::class);
        $refundMock->shouldReceive('where')->with('return_id', 11)->once()->andReturn($refundQuery);
        $refundMock->shouldReceive('where')->with('order_id', 56)->once()->andReturn($orderRefundQuery);

        $payment = new Payment(['amount' => 30.00]);
        $payment->id = 77;

        $order = Mockery::mock('alias:' . Order::class);
        $order->id = 56;
        $order->order_number = 'ORD-EXC1';
        $order->total = 100.00;
        $order->latestPayment = $payment;

        $orderLockQuery = Mockery::mock();
        $orderLockQuery->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $orderLockQuery->shouldReceive('first')->once()->andReturn($order);
        $order->shouldReceive('where')->with('id', 56)->once()->andReturn($orderLockQuery);

        $returnRequest = new ReturnRequest([
            'rma_number' => 'RMA-EXC1',
            'status' => ReturnStatus::INSPECTED,
            'resolution' => 'refund',
            'refund_amount' => 50.00,
        ]);
        $returnRequest->id = 11;
        $returnRequest->setRelation('order', $order);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('exceeds payment amount');

        $this->makeService()->processApprovedRefund($returnRequest, 1);
    }

    #[RunInSeparateProcess]
    public function test_successful_and_failed_refund_with_existing_payment(): void
    {
        Event::fake([ReturnStatusUpdatedEvent::class]);
        DB::shouldReceive('transaction')->twice()->andReturnUsing(fn ($cb) => $cb());

        $refundQuery = Mockery::mock();
        $refundQuery->shouldReceive('whereIn')->twice()->andReturnSelf();
        $refundQuery->shouldReceive('exists')->twice()->andReturn(false);

        $orderRefundQuery = Mockery::mock();
        $orderRefundQuery->shouldReceive('whereIn')->twice()->andReturnSelf();
        $orderRefundQuery->shouldReceive('sum')->with('amount')->twice()->andReturn(0);

        $refundMock = Mockery::mock('alias:' . Refund::class);
        $refundMock->shouldReceive('where')->with('return_id', 12)->twice()->andReturn($refundQuery);
        $refundMock->shouldReceive('where')->with('order_id', 57)->twice()->andReturn($orderRefundQuery);
        $refundMock->id = 900;
        $refundMock->status = 'pending';
        $refundMock->shouldReceive('update')->once()->withArgs(function (array $attrs) use ($refundMock) {
            $refundMock->status = $attrs['status'];
            return $attrs['status'] === 'processed' && $attrs['gateway_refund_id'] === 'gw_ref_1';
        })->andReturn(true);

        $refundMock->shouldReceive('create')->twice()->andReturn($refundMock);

        $txnMock = Mockery::mock('alias:\App\Models\RefundTransaction');
        $txnMock->shouldReceive('create')->once()->andReturnTrue();

        $payment = new Payment(['amount' => 100.00, 'payment_method' => 'stripe', 'provider' => 'stripe']);
        $payment->id = 88;

        $order = Mockery::mock('alias:' . Order::class);
        $order->id = 57;
        $order->order_number = 'ORD-OK1';
        $order->total = 100.00;
        $order->latestPayment = $payment;

        $orderLockQuery = Mockery::mock();
        $orderLockQuery->shouldReceive('lockForUpdate')->twice()->andReturnSelf();
        $orderLockQuery->shouldReceive('first')->twice()->andReturn($order);
        $order->shouldReceive('where')->with('id', 57)->twice()->andReturn($orderLockQuery);

        $returnRequest = Mockery::mock(ReturnRequest::class)->makePartial();
        $returnRequest->id = 12;
        $returnRequest->exists = false;
        $returnRequest->rma_number = 'RMA-OK1';
        $returnRequest->status = ReturnStatus::INSPECTED;
        $returnRequest->resolution = 'refund';
        $returnRequest->refund_amount = 40.00;
        $returnRequest->setRelation('order', $order);
        $returnRequest->shouldReceive('update')->once()->with(['status' => ReturnStatus::REFUNDED])
            ->andReturnUsing(function (array $attrs) use ($returnRequest) {
                $returnRequest->status = $attrs['status'];
                return true;
            });

        $paymentService = Mockery::mock(PaymentService::class);
        $paymentService->shouldReceive('refundPayment')->once()->andReturn([
            'success' => true,
            'refund_id' => 'gw_ref_1',
        ]);

        $refund = $this->makeService($paymentService)->processApprovedRefund($returnRequest, 1);
        $this->assertSame('processed', $refund->status);
        $this->assertSame(ReturnStatus::REFUNDED, $returnRequest->status);

        // Failed gateway refund does NOT mark return as refunded
        $failedReturn = new ReturnRequest([
            'rma_number' => 'RMA-FAIL1',
            'status' => ReturnStatus::INSPECTED,
            'resolution' => 'refund',
            'refund_amount' => 40.00,
        ]);
        $failedReturn->id = 12;
        $failedReturn->setRelation('order', $order);

        $failingPaymentService = Mockery::mock(PaymentService::class);
        $failingPaymentService->shouldReceive('refundPayment')->once()->andReturn([
            'success' => false,
            'message' => 'Gateway error',
        ]);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Gateway error');
        $this->makeService($failingPaymentService)->processApprovedRefund($failedReturn, 1);
    }

    public function test_return_timeline_handles_all_canonical_statuses_and_preserves_rejected_history(): void
    {
        $rejected = new ReturnRequest([
            'status' => ReturnStatus::REJECTED,
            'resolution' => 'refund',
        ]);
        $rejected->created_at = now()->subDay();
        $rejected->updated_at = now();

        $rejectedTimeline = $rejected->timeline;
        $this->assertCount(2, $rejectedTimeline);
        $this->assertSame('rejected', $rejectedTimeline[1]['status']);
        $this->assertTrue($rejectedTimeline[1]['completed']);
        $this->assertTrue($rejectedTimeline[1]['current']);

        $refundProcessing = new ReturnRequest([
            'status' => ReturnStatus::REFUND_PROCESSING,
            'resolution' => 'refund',
        ]);
        $refundProcessing->updated_at = now();
        $tl = $refundProcessing->timeline;
        $this->assertCount(5, $tl);
        $this->assertTrue($tl[3]['completed']);
        $this->assertTrue($tl[3]['current']);
        $this->assertFalse($tl[4]['completed']);
    }

    #[RunInSeparateProcess]
    public function test_null_payment_refund_exceeding_remaining_order_total_is_rejected(): void
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(fn ($cb) => $cb());

        $refundQuery = Mockery::mock();
        $refundQuery->shouldReceive('whereIn')->once()->andReturnSelf();
        $refundQuery->shouldReceive('exists')->once()->andReturn(false);

        $orderRefundQuery = Mockery::mock();
        $orderRefundQuery->shouldReceive('whereIn')->once()->andReturnSelf();
        $orderRefundQuery->shouldReceive('sum')->with('amount')->once()->andReturn(60.00);

        $refundMock = Mockery::mock('alias:' . Refund::class);
        $refundMock->shouldReceive('where')->with('return_id', 15)->once()->andReturn($refundQuery);
        $refundMock->shouldReceive('where')->with('order_id', 59)->once()->andReturn($orderRefundQuery);

        $paymentsRel = Mockery::mock(\Illuminate\Database\Eloquent\Relations\HasMany::class);
        $paymentsRel->shouldReceive('latest->first')->andReturn(null);

        $orderMock = Mockery::mock('alias:' . Order::class);
        $orderMock->id = 59;
        $orderMock->order_number = 'ORD-CAP1';
        $orderMock->total = 100.00;
        $orderMock->latestPayment = null;
        $orderMock->shouldReceive('payments')->andReturn($paymentsRel);

        $orderLockQuery = Mockery::mock();
        $orderLockQuery->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $orderLockQuery->shouldReceive('first')->once()->andReturn($orderMock);
        $orderMock->shouldReceive('where')->with('id', 59)->once()->andReturn($orderLockQuery);

        $returnRequest = new ReturnRequest([
            'rma_number' => 'RMA-CAP1',
            'status' => ReturnStatus::INSPECTED,
            'resolution' => 'refund',
            'refund_amount' => 50.00,
        ]);
        $returnRequest->id = 15;
        $returnRequest->setRelation('order', $orderMock);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('exceeds remaining refundable order amount');

        $this->makeService()->processApprovedRefund($returnRequest, 1);
    }

    #[RunInSeparateProcess]
    public function test_complete_manual_refund_prevents_duplicate_completion(): void
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(fn ($cb) => $cb());

        $refundAlias = Mockery::mock('alias:' . Refund::class);
        $refundAlias->id = 301;
        $refundAlias->refund_number = 'REF-DONE1';
        $refundAlias->payment_id = null;
        $refundAlias->status = 'processed';
        $refundAlias->amount = 25.00;

        $lockQuery = Mockery::mock();
        $lockQuery->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $lockQuery->shouldReceive('firstOrFail')->once()->andReturn($refundAlias);

        $refundAlias->shouldReceive('where')->with('id', 301)->once()->andReturn($lockQuery);

        $actor = new \App\Models\User(['name' => 'Admin']);
        $actor->id = 1;

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('has already been completed');

        $this->makeService()->completeManualRefund($refundAlias, $actor, 'BANK-1');
    }

    #[RunInSeparateProcess]
    public function test_reject_manual_refund_requires_reason_and_does_not_mark_return_refunded(): void
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(fn ($cb) => $cb());

        $refundAlias = Mockery::mock('alias:' . Refund::class);
        $refundAlias->id = 302;
        $refundAlias->refund_number = 'REF-MAN2';
        $refundAlias->payment_id = null;
        $refundAlias->status = 'manual_required';
        $refundAlias->shouldReceive('update')->once()->withArgs(function (array $attrs) use ($refundAlias) {
            $refundAlias->status = $attrs['status'];
            return $attrs['status'] === 'rejected'
                && $attrs['processed_by'] === 7
                && $attrs['notes'] === 'Customer bank details invalid';
        })->andReturn(true);
        $refundAlias->shouldReceive('fresh')->once()->andReturn($refundAlias);

        $lockQuery = Mockery::mock();
        $lockQuery->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $lockQuery->shouldReceive('firstOrFail')->once()->andReturn($refundAlias);

        $refundAlias->shouldReceive('where')->with('id', 302)->once()->andReturn($lockQuery);

        $activityAlias = Mockery::mock('alias:' . \App\Models\ActivityLog::class);
        $activityAlias->shouldReceive('log')->once()->andReturnNull();

        $actor = new \App\Models\User(['name' => 'Admin']);
        $actor->id = 7;

        $result = $this->makeService()->rejectManualRefund($refundAlias, $actor, 'Customer bank details invalid');
        $this->assertSame('rejected', $result->status);
    }

    public function test_manual_refund_admin_routes_require_refunds_process_permission(): void
    {
        $completeRoute = app('router')->getRoutes()->getByName('admin.refunds.complete_manual');
        $rejectRoute = app('router')->getRoutes()->getByName('admin.refunds.reject_manual');

        $this->assertNotNull($completeRoute);
        $this->assertNotNull($rejectRoute);
        $this->assertContains('permission:refunds.process', $completeRoute->gatherMiddleware());
        $this->assertContains('permission:refunds.process', $rejectRoute->gatherMiddleware());
    }

    #[RunInSeparateProcess]
    public function test_complete_manual_refund_full_amount_updates_refund_return_and_order_payment_status(): void
    {
        Event::fake([ReturnStatusUpdatedEvent::class]);
        DB::shouldReceive('transaction')->once()->andReturnUsing(fn ($cb) => $cb());

        $refundAlias = Mockery::mock('alias:' . Refund::class);
        $refundAlias->id = 401;
        $refundAlias->refund_number = 'REF-FULL1';
        $refundAlias->payment_id = null;
        $refundAlias->order_id = 801;
        $refundAlias->return_id = 901;
        $refundAlias->status = 'manual_required';
        $refundAlias->amount = 100.00;
        $refundAlias->gateway_refund_id = null;
        $refundAlias->notes = 'Initial note';

        $refundLockQuery = Mockery::mock();
        $refundLockQuery->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $refundLockQuery->shouldReceive('firstOrFail')->once()->andReturn($refundAlias);

        $otherProcessedQuery = Mockery::mock();
        $otherProcessedQuery->shouldReceive('where')->with('id', '!=', 401)->once()->andReturnSelf();
        $otherProcessedQuery->shouldReceive('where')->with('status', 'processed')->once()->andReturnSelf();
        $otherProcessedQuery->shouldReceive('sum')->with('amount')->once()->andReturn(0);

        $refundAlias->shouldReceive('where')->with('id', 401)->once()->andReturn($refundLockQuery);
        $refundAlias->shouldReceive('where')->with('order_id', 801)->once()->andReturn($otherProcessedQuery);

        $refundAlias->shouldReceive('update')->once()->withArgs(function (array $attrs) use ($refundAlias) {
            $refundAlias->status = $attrs['status'];
            $refundAlias->gateway_refund_id = $attrs['gateway_refund_id'];
            $refundAlias->processed_by = $attrs['processed_by'];
            $refundAlias->notes = $attrs['notes'];
            return $attrs['status'] === 'processed'
                && $attrs['gateway_refund_id'] === 'BANK-999'
                && $attrs['processed_by'] === 12
                && $attrs['notes'] === 'Transferred via IBFT';
        })->andReturn(true);
        $refundAlias->shouldReceive('fresh')->once()->andReturn($refundAlias);

        $orderAlias = Mockery::mock('alias:' . Order::class);
        $orderAlias->id = 801;
        $orderAlias->order_number = 'WD-801';
        $orderAlias->total = 100.00;
        $orderAlias->shouldReceive('update')->once()->with(['payment_status' => \App\Enums\PaymentStatus::REFUNDED])->andReturn(true);

        $orderLockQuery = Mockery::mock();
        $orderLockQuery->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $orderLockQuery->shouldReceive('first')->once()->andReturn($orderAlias);
        $orderAlias->shouldReceive('where')->with('id', 801)->once()->andReturn($orderLockQuery);

        $txnAlias = Mockery::mock('alias:' . \App\Models\RefundTransaction::class);
        $txnAlias->shouldReceive('create')->once()->withArgs(function (array $attrs) {
            return $attrs['refund_id'] === 401
                && (float) $attrs['amount'] === 100.00
                && $attrs['gateway'] === 'manual'
                && $attrs['reference'] === 'BANK-999'
                && $attrs['status'] === 'success';
        })->andReturnTrue();

        $returnAlias = Mockery::mock('alias:' . ReturnRequest::class);
        $returnAlias->id = 901;
        $returnAlias->rma_number = 'RMA-901';
        $returnAlias->status = ReturnStatus::REFUND_PROCESSING;
        $returnAlias->shouldReceive('update')->once()->with(['status' => ReturnStatus::REFUNDED])->andReturnUsing(function (array $attrs) use ($returnAlias) {
            $returnAlias->status = $attrs['status'];
            return true;
        });

        $returnLockQuery = Mockery::mock();
        $returnLockQuery->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $returnLockQuery->shouldReceive('first')->once()->andReturn($returnAlias);
        $returnAlias->shouldReceive('where')->with('id', 901)->once()->andReturn($returnLockQuery);

        $activityAlias = Mockery::mock('alias:' . \App\Models\ActivityLog::class);
        $activityAlias->shouldReceive('log')->once()->andReturnNull();

        $actor = new \App\Models\User(['name' => 'Admin']);
        $actor->id = 12;

        $result = $this->makeService()->completeManualRefund($refundAlias, $actor, 'BANK-999', 'Transferred via IBFT');

        $this->assertSame('processed', $result->status);
        $this->assertSame('BANK-999', $result->gateway_refund_id);
        $this->assertSame(ReturnStatus::REFUNDED, $returnAlias->status);
        Event::assertDispatched(ReturnStatusUpdatedEvent::class);
    }

    #[RunInSeparateProcess]
    public function test_complete_manual_refund_partial_amount_sets_order_partially_refunded(): void
    {
        Event::fake([ReturnStatusUpdatedEvent::class]);
        DB::shouldReceive('transaction')->once()->andReturnUsing(fn ($cb) => $cb());

        $refundAlias = Mockery::mock('alias:' . Refund::class);
        $refundAlias->id = 402;
        $refundAlias->refund_number = 'REF-PART1';
        $refundAlias->payment_id = null;
        $refundAlias->order_id = 802;
        $refundAlias->return_id = null;
        $refundAlias->status = 'manual_required';
        $refundAlias->amount = 40.00;
        $refundAlias->gateway_refund_id = null;
        $refundAlias->notes = null;

        $refundLockQuery = Mockery::mock();
        $refundLockQuery->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $refundLockQuery->shouldReceive('firstOrFail')->once()->andReturn($refundAlias);

        $otherProcessedQuery = Mockery::mock();
        $otherProcessedQuery->shouldReceive('where')->with('id', '!=', 402)->once()->andReturnSelf();
        $otherProcessedQuery->shouldReceive('where')->with('status', 'processed')->once()->andReturnSelf();
        $otherProcessedQuery->shouldReceive('sum')->with('amount')->once()->andReturn(0);

        $refundAlias->shouldReceive('where')->with('id', 402)->once()->andReturn($refundLockQuery);
        $refundAlias->shouldReceive('where')->with('order_id', 802)->once()->andReturn($otherProcessedQuery);
        $refundAlias->shouldReceive('update')->once()->andReturn(true);
        $refundAlias->shouldReceive('fresh')->once()->andReturn($refundAlias);

        $orderAlias = Mockery::mock('alias:' . Order::class);
        $orderAlias->id = 802;
        $orderAlias->order_number = 'WD-802';
        $orderAlias->total = 100.00;
        $orderAlias->shouldReceive('update')->once()->with(['payment_status' => \App\Enums\PaymentStatus::PARTIALLY_REFUNDED])->andReturn(true);

        $orderLockQuery = Mockery::mock();
        $orderLockQuery->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $orderLockQuery->shouldReceive('first')->once()->andReturn($orderAlias);
        $orderAlias->shouldReceive('where')->with('id', 802)->once()->andReturn($orderLockQuery);

        $txnAlias = Mockery::mock('alias:' . \App\Models\RefundTransaction::class);
        $txnAlias->shouldReceive('create')->once()->andReturnTrue();

        $activityAlias = Mockery::mock('alias:' . \App\Models\ActivityLog::class);
        $activityAlias->shouldReceive('log')->once()->andReturnNull();

        $actor = new \App\Models\User(['name' => 'Admin']);
        $actor->id = 12;

        $result = $this->makeService()->completeManualRefund($refundAlias, $actor);
        $this->assertSame(402, $result->id);
    }

    #[RunInSeparateProcess]
    public function test_complete_manual_refund_rejects_when_amount_exceeds_remaining_order_balance(): void
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(fn ($cb) => $cb());

        $refundAlias = Mockery::mock('alias:' . Refund::class);
        $refundAlias->id = 403;
        $refundAlias->refund_number = 'REF-OVER1';
        $refundAlias->payment_id = null;
        $refundAlias->order_id = 803;
        $refundAlias->status = 'manual_required';
        $refundAlias->amount = 40.00;

        $refundLockQuery = Mockery::mock();
        $refundLockQuery->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $refundLockQuery->shouldReceive('firstOrFail')->once()->andReturn($refundAlias);

        $otherProcessedQuery = Mockery::mock();
        $otherProcessedQuery->shouldReceive('where')->with('id', '!=', 403)->once()->andReturnSelf();
        $otherProcessedQuery->shouldReceive('where')->with('status', 'processed')->once()->andReturnSelf();
        $otherProcessedQuery->shouldReceive('sum')->with('amount')->once()->andReturn(70.00);

        $refundAlias->shouldReceive('where')->with('id', 403)->once()->andReturn($refundLockQuery);
        $refundAlias->shouldReceive('where')->with('order_id', 803)->once()->andReturn($otherProcessedQuery);

        $orderAlias = Mockery::mock('alias:' . Order::class);
        $orderAlias->id = 803;
        $orderAlias->total = 100.00;

        $orderLockQuery = Mockery::mock();
        $orderLockQuery->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $orderLockQuery->shouldReceive('first')->once()->andReturn($orderAlias);
        $orderAlias->shouldReceive('where')->with('id', 803)->once()->andReturn($orderLockQuery);

        $actor = new \App\Models\User(['name' => 'Admin']);
        $actor->id = 12;

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('exceeds remaining refundable order amount');

        $this->makeService()->completeManualRefund($refundAlias, $actor);
    }

    #[RunInSeparateProcess]
    public function test_complete_manual_refund_rejects_non_null_payment_and_rejected_status(): void
    {
        DB::shouldReceive('transaction')->twice()->andReturnUsing(fn ($cb) => $cb());

        $refundAlias = Mockery::mock('alias:' . Refund::class);
        $refundAlias->id = 404;
        $refundAlias->refund_number = 'REF-PAID1';
        $refundAlias->payment_id = 55;
        $refundAlias->status = 'pending';

        $lock1 = Mockery::mock();
        $lock1->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $lock1->shouldReceive('firstOrFail')->once()->andReturn($refundAlias);

        $rejectedRefund = Mockery::mock();
        $rejectedRefund->id = 405;
        $rejectedRefund->refund_number = 'REF-REJ1';
        $rejectedRefund->payment_id = null;
        $rejectedRefund->status = 'rejected';

        $lock2 = Mockery::mock();
        $lock2->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $lock2->shouldReceive('firstOrFail')->once()->andReturn($rejectedRefund);

        $refundAlias->shouldReceive('where')->with('id', 404)->once()->andReturn($lock1);
        $refundAlias->shouldReceive('where')->with('id', 405)->once()->andReturn($lock2);

        $actor = new \App\Models\User(['name' => 'Admin']);
        $actor->id = 12;

        try {
            $this->makeService()->completeManualRefund($refundAlias, $actor);
            $this->fail('Expected exception for payment-linked refund.');
        } catch (Exception $e) {
            $this->assertStringContainsString('linked to a payment record', $e->getMessage());
        }

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('has been rejected and cannot be completed');
        $refundAlias->id = 405;
        $this->makeService()->completeManualRefund($refundAlias, $actor);
    }

    public function test_reject_manual_refund_rejects_empty_reason(): void
    {
        $refund = new Refund(['refund_number' => 'REF-EMPTY', 'payment_id' => null, 'status' => 'manual_required']);
        $actor = new \App\Models\User(['name' => 'Admin']);
        $actor->id = 1;

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('rejection reason is required');

        $this->makeService()->rejectManualRefund($refund, $actor, '   ');
    }

    public function test_admin_refund_controller_blocks_unauthorized_user_with_403_on_manual_actions(): void
    {
        $user = Mockery::mock(\App\Models\User::class)->makePartial();
        $user->shouldReceive('isSuperAdmin')->andReturn(false);
        $user->shouldReceive('hasRole')->with(['super_admin', 'admin'])->andReturn(false);
        $user->shouldReceive('hasPermission')->with('refunds.process')->andReturn(false);

        $request = \Illuminate\Http\Request::create('/admin/refunds/1/complete-manual', 'POST');
        $request->setUserResolver(fn () => $user);

        $controller = new \App\Http\Controllers\Admin\RefundController();
        $refund = new Refund(['refund_number' => 'REF-UNAUTH']);

        try {
            $controller->completeManual($request, $refund, $this->makeService());
            $this->fail('Expected 403 abort on completeManual.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }

        try {
            $controller->rejectManual($request, $refund, $this->makeService());
            $this->fail('Expected 403 abort on rejectManual.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
    }

    #[RunInSeparateProcess]
    public function test_process_approved_refund_locks_order_before_calculating_remaining_balance(): void
    {
        Event::fake([ReturnStatusUpdatedEvent::class]);
        DB::shouldReceive('transaction')->once()->andReturnUsing(fn ($cb) => $cb());

        $sequence = [];

        $paymentsRel = Mockery::mock(\Illuminate\Database\Eloquent\Relations\HasMany::class);
        $paymentsRel->shouldReceive('latest->first')->andReturn(null);

        $orderMock = Mockery::mock('alias:' . Order::class);
        $orderMock->id = 60;
        $orderMock->order_number = 'ORD-LOCK1';
        $orderMock->total = 100.00;
        $orderMock->latestPayment = null;
        $orderMock->shouldReceive('payments')->andReturn($paymentsRel);

        $orderLockQuery = Mockery::mock();
        $orderLockQuery->shouldReceive('lockForUpdate')->once()->andReturnUsing(function () use (&$sequence, $orderLockQuery) {
            $sequence[] = 'order_lock';
            return $orderLockQuery;
        });
        $orderLockQuery->shouldReceive('first')->once()->andReturn($orderMock);
        $orderMock->shouldReceive('where')->with('id', 60)->once()->andReturn($orderLockQuery);

        $returnIdQuery = Mockery::mock();
        $returnIdQuery->shouldReceive('whereIn')->once()->andReturnSelf();
        $returnIdQuery->shouldReceive('exists')->once()->andReturn(false);

        $orderIdQuery = Mockery::mock();
        $orderIdQuery->shouldReceive('whereIn')->once()->andReturnSelf();
        $orderIdQuery->shouldReceive('sum')->with('amount')->once()->andReturnUsing(function () use (&$sequence) {
            $sequence[] = 'sum_existing_refunds';
            return 0;
        });

        $refundMock = Mockery::mock('alias:' . Refund::class);
        $refundMock->status = 'manual_required';
        $refundMock->shouldReceive('where')->with('return_id', 16)->once()->andReturn($returnIdQuery);
        $refundMock->shouldReceive('where')->with('order_id', 60)->once()->andReturn($orderIdQuery);
        $refundMock->shouldReceive('create')->once()->andReturn($refundMock);

        $returnRequest = Mockery::mock(ReturnRequest::class)->makePartial();
        $returnRequest->id = 16;
        $returnRequest->order_id = 60;
        $returnRequest->exists = false;
        $returnRequest->rma_number = 'RMA-LOCK1';
        $returnRequest->status = ReturnStatus::INSPECTED;
        $returnRequest->resolution = 'refund';
        $returnRequest->refund_amount = 40.00;
        $returnRequest->setRelation('order', $orderMock);
        $returnRequest->shouldReceive('update')->once()->andReturn(true);

        $this->makeService()->processApprovedRefund($returnRequest, 1);

        $this->assertSame(['order_lock', 'sum_existing_refunds'], $sequence);
    }
}
