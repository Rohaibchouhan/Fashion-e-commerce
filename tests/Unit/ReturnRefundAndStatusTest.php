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

        $createdRefund = Mockery::mock('alias:' . Refund::class);
        $createdRefund->shouldReceive('where')->with('return_id', 10)->once()->andReturn($refundQuery);
        $createdRefund->status = 'manual_required';
        $createdRefund->payment_id = null;
        $createdRefund->refund_number = 'REF-MANUAL1';
        $createdRefund->notes = 'No payment record found on order; manual refund handling required.';

        $createdRefund->shouldReceive('create')->once()->withArgs(function (array $attrs) {
            return $attrs['payment_id'] === null
                && $attrs['status'] === 'manual_required'
                && str_contains($attrs['notes'], 'manual refund handling required');
        })->andReturn($createdRefund);

        $order = new Order(['order_number' => 'ORD-NULLPAY']);
        $order->id = 55;
        $order->setRelation('latestPayment', null);
        $paymentsRel = Mockery::mock(\Illuminate\Database\Eloquent\Relations\HasMany::class);
        $paymentsRel->shouldReceive('latest->first')->andReturn(null);

        $orderMock = Mockery::mock($order)->makePartial();
        $orderMock->shouldReceive('payments')->andReturn($paymentsRel);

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

        $refundMock = Mockery::mock('alias:' . Refund::class);
        $refundMock->shouldReceive('where')->with('return_id', 11)->once()->andReturn($refundQuery);

        $payment = new Payment(['amount' => 30.00]);
        $payment->id = 77;

        $order = new Order(['order_number' => 'ORD-EXC1']);
        $order->id = 56;
        $order->setRelation('latestPayment', $payment);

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

        $refundMock = Mockery::mock('alias:' . Refund::class);
        $refundMock->shouldReceive('where')->with('return_id', 12)->twice()->andReturn($refundQuery);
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

        $order = new Order(['order_number' => 'ORD-OK1']);
        $order->id = 57;
        $order->setRelation('latestPayment', $payment);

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
}
