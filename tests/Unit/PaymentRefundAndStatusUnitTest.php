<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Enums\PaymentStatus;
use App\Enums\ReturnStatus;
use App\Events\ReturnStatusUpdatedEvent;
use App\Http\Resources\ReturnResource;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\RefundAttempt;
use App\Models\RefundTransaction;
use App\Models\ReturnRequest;
use App\Services\Payments\PaymentManager;
use App\Services\Payments\PaymentRefundService;
use App\Services\Payments\PaymentTransactionService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Mockery;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;

class PaymentRefundAndStatusUnitTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    private function makeRefundService(): PaymentRefundService
    {
        return new PaymentRefundService(
            Mockery::mock(PaymentManager::class),
            Mockery::mock(PaymentTransactionService::class)
        );
    }

    public function test_refund_payment_rejects_zero_or_negative_amount(): void
    {
        $payment = new Payment(['amount' => 50.00, 'status' => PaymentStatus::PAID]);
        $payment->id = 1;

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Refund amount must be greater than zero');

        $this->makeRefundService()->refundPayment($payment, 0.00);
    }

    #[RunInSeparateProcess]
    public function test_refund_payment_rejects_unpaid_or_failed_payment(): void
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(fn ($cb) => $cb());

        $paymentAlias = Mockery::mock('alias:' . Payment::class);
        $paymentAlias->id = 10;
        $paymentAlias->status = PaymentStatus::PENDING;

        $lockQuery = Mockery::mock();
        $lockQuery->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $lockQuery->shouldReceive('firstOrFail')->once()->andReturn($paymentAlias);
        $paymentAlias->shouldReceive('where')->with('id', 10)->once()->andReturn($lockQuery);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Only paid or partially refunded payments can be refunded');

        $this->makeRefundService()->refundPayment($paymentAlias, 20.00);
    }

    #[RunInSeparateProcess]
    public function test_retry_refund_blocks_processed_rejected_null_payment_and_manual_required(): void
    {
        DB::shouldReceive('transaction')->times(4)->andReturnUsing(fn ($cb) => $cb());

        $processed = Mockery::mock('alias:' . Refund::class);
        $processed->id = 1;
        $processed->refund_number = 'REF-P1';
        $processed->status = 'processed';
        $processed->payment_id = 10;

        $rejected = Mockery::mock();
        $rejected->id = 2;
        $rejected->refund_number = 'REF-R1';
        $rejected->status = 'rejected';
        $rejected->payment_id = 10;

        $nullPay = Mockery::mock();
        $nullPay->id = 3;
        $nullPay->refund_number = 'REF-N1';
        $nullPay->status = 'pending';
        $nullPay->payment_id = null;

        $manualReq = Mockery::mock();
        $manualReq->id = 4;
        $manualReq->refund_number = 'REF-M1';
        $manualReq->status = 'manual_required';
        $manualReq->payment_id = 10;

        foreach ([1 => $processed, 2 => $rejected, 3 => $nullPay, 4 => $manualReq] as $id => $obj) {
            $q = Mockery::mock();
            $q->shouldReceive('lockForUpdate')->once()->andReturnSelf();
            $q->shouldReceive('firstOrFail')->once()->andReturn($obj);
            $processed->shouldReceive('where')->with('id', $id)->once()->andReturn($q);
        }

        $service = $this->makeRefundService();

        try {
            $service->retryRefund($processed);
            $this->fail('Expected processed refund to be rejected for retry.');
        } catch (Exception $e) {
            $this->assertStringContainsString('already been processed', $e->getMessage());
        }

        try {
            $processed->id = 2;
            $service->retryRefund($processed);
            $this->fail('Expected rejected refund to be rejected for retry.');
        } catch (Exception $e) {
            $this->assertStringContainsString("status 'rejected' is not eligible for retry", $e->getMessage());
        }

        try {
            $processed->id = 3;
            $service->retryRefund($processed);
            $this->fail('Expected null-payment refund to be rejected for retry.');
        } catch (Exception $e) {
            $this->assertStringContainsString('requires manual handling', $e->getMessage());
        }

        $this->expectException(Exception::class);
        $this->expectExceptionMessage("status 'manual_required' is not eligible for retry");
        $processed->id = 4;
        $service->retryRefund($processed);
    }

    #[RunInSeparateProcess]
    public function test_retry_refund_blocks_when_in_flight_or_unknown_attempt_exists(): void
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(fn ($cb) => $cb());

        $refund = Mockery::mock('alias:' . Refund::class);
        $refund->id = 5;
        $refund->refund_number = 'REF-UNK1';
        $refund->status = 'failed';
        $refund->payment_id = 10;

        $q = Mockery::mock();
        $q->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $q->shouldReceive('firstOrFail')->once()->andReturn($refund);
        $refund->shouldReceive('where')->with('id', 5)->once()->andReturn($q);

        $attemptQ = Mockery::mock();
        $attemptQ->shouldReceive('whereIn')->with('status', ['dispatched', 'unknown'])->once()->andReturnSelf();
        $attemptQ->shouldReceive('exists')->once()->andReturn(true);

        $attemptAlias = Mockery::mock('alias:' . RefundAttempt::class);
        $attemptAlias->shouldReceive('where')->with('refund_id', 5)->once()->andReturn($attemptQ);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('must be reconciled before retrying');

        $this->makeRefundService()->retryRefund($refund);
    }

    public function test_customer_return_resource_displays_truthful_status_for_manual_and_completed_refunds(): void
    {
        $order = new Order(['order_number' => 'WD-1001']);

        $manualReturn = new ReturnRequest([
            'rma_number' => 'RMA-M1',
            'order_id' => 1,
            'status' => ReturnStatus::REFUND_PROCESSING,
            'resolution' => 'refund',
            'refund_amount' => 50.00,
        ]);
        $manualReturn->id = 1;
        $manualReturn->created_at = now();
        $manualReturn->updated_at = now();
        $manualReturn->setRelation('order', $order);
        $manualReturn->setRelation('items', collect());

        $manualPayload = (new ReturnResource($manualReturn))->toArray(Request::create('/api/v1/returns/RMA-M1'));
        $this->assertSame('refund_processing', $manualPayload['status']);
        $this->assertNotSame('refunded', $manualPayload['status']);

        $completedReturn = new ReturnRequest([
            'rma_number' => 'RMA-C1',
            'order_id' => 1,
            'status' => ReturnStatus::REFUNDED,
            'resolution' => 'refund',
            'refund_amount' => 50.00,
        ]);
        $completedReturn->id = 2;
        $completedReturn->created_at = now();
        $completedReturn->updated_at = now();
        $completedReturn->setRelation('order', $order);
        $completedReturn->setRelation('items', collect());

        $completedPayload = (new ReturnResource($completedReturn))->toArray(Request::create('/api/v1/returns/RMA-C1'));
        $this->assertSame('refunded', $completedPayload['status']);
    }

    #[RunInSeparateProcess]
    public function test_retry_refund_success_transitions_linked_return_request_to_refunded_and_dispatches_event(): void
    {
        Event::fake([ReturnStatusUpdatedEvent::class]);
        DB::shouldReceive('transaction')->twice()->andReturnUsing(fn ($cb) => $cb());

        $refundAlias = Mockery::mock('alias:' . Refund::class);
        $refundAlias->id = 501;
        $refundAlias->refund_number = 'REF-RET501';
        $refundAlias->status = 'failed';
        $refundAlias->payment_id = 801;
        $refundAlias->return_id = 901;
        $refundAlias->amount = 45.00;
        $refundAlias->reason = 'Damaged';
        $refundAlias->order = null;

        $lockQuery = Mockery::mock();
        $lockQuery->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $lockQuery->shouldReceive('firstOrFail')->once()->andReturn($refundAlias);
        $refundAlias->shouldReceive('where')->with('id', 501)->once()->andReturn($lockQuery);
        $refundAlias->shouldReceive('findOrFail')->with(501)->once()->andReturn($refundAlias);
        $refundAlias->shouldReceive('update')->twice()->andReturnUsing(function (array $attrs) use ($refundAlias) {
            foreach ($attrs as $k => $v) {
                $refundAlias->{$k} = $v;
            }
            return true;
        });
        $refundAlias->shouldReceive('fresh')->once()->andReturn($refundAlias);

        $attemptQ = Mockery::mock();
        $attemptQ->shouldReceive('whereIn')->with('status', ['dispatched', 'unknown'])->once()->andReturnSelf();
        $attemptQ->shouldReceive('exists')->once()->andReturn(false);

        $attemptAlias = Mockery::mock('alias:' . RefundAttempt::class);
        $attemptAlias->shouldReceive('where')->with('refund_id', 501)->twice()->andReturn($attemptQ);
        $attemptQ->shouldReceive('count')->once()->andReturn(1);

        $paymentAlias = Mockery::mock('alias:' . Payment::class);
        $paymentAlias->id = 801;
        $paymentAlias->provider = 'stripe';
        $paymentAlias->payment_method = 'stripe';
        $paymentAlias->shouldReceive('findOrFail')->with(801)->once()->andReturn($paymentAlias);

        $txnAlias = Mockery::mock('alias:' . RefundTransaction::class);
        $txnAlias->shouldReceive('create')->once()->andReturnTrue();

        $returnAlias = Mockery::mock('alias:' . ReturnRequest::class);
        $returnAlias->id = 901;
        $returnAlias->rma_number = 'RMA-901';
        $returnAlias->status = ReturnStatus::INSPECTED;
        $returnAlias->shouldReceive('update')->once()->with(['status' => ReturnStatus::REFUNDED])->andReturnUsing(function (array $attrs) use ($returnAlias) {
            $returnAlias->status = $attrs['status'];
            return true;
        });

        $returnLockQ = Mockery::mock();
        $returnLockQ->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $returnLockQ->shouldReceive('first')->once()->andReturn($returnAlias);
        $returnAlias->shouldReceive('where')->with('id', 901)->once()->andReturn($returnLockQ);

        $activityAlias = Mockery::mock('alias:' . ActivityLog::class);
        $activityAlias->shouldReceive('log')->once()->andReturnNull();

        $service = Mockery::mock(PaymentRefundService::class, [
            Mockery::mock(PaymentManager::class),
            Mockery::mock(PaymentTransactionService::class),
        ])->makePartial();
        $service->shouldReceive('refundPayment')->once()->andReturn([
            'success' => true,
            'refund_id' => 're_retry_501',
        ]);

        $result = $service->retryRefund($refundAlias);

        $this->assertSame('processed', $result->status);
        $this->assertSame(ReturnStatus::REFUNDED, $returnAlias->status);
        Event::assertDispatched(ReturnStatusUpdatedEvent::class, function ($event) {
            return $event->previousStatus === 'inspected' && $event->newStatus === 'refunded';
        });
    }

    #[RunInSeparateProcess]
    public function test_retry_refund_success_skips_already_refunded_return_without_duplicate_event(): void
    {
        Event::fake([ReturnStatusUpdatedEvent::class]);
        DB::shouldReceive('transaction')->twice()->andReturnUsing(fn ($cb) => $cb());

        $refundAlias = Mockery::mock('alias:' . Refund::class);
        $refundAlias->id = 502;
        $refundAlias->refund_number = 'REF-RET502';
        $refundAlias->status = 'failed';
        $refundAlias->payment_id = 802;
        $refundAlias->return_id = 902;
        $refundAlias->amount = 30.00;
        $refundAlias->reason = 'Duplicate check';
        $refundAlias->order = null;

        $lockQuery = Mockery::mock();
        $lockQuery->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $lockQuery->shouldReceive('firstOrFail')->once()->andReturn($refundAlias);
        $refundAlias->shouldReceive('where')->with('id', 502)->once()->andReturn($lockQuery);
        $refundAlias->shouldReceive('findOrFail')->with(502)->once()->andReturn($refundAlias);
        $refundAlias->shouldReceive('update')->twice()->andReturn(true);
        $refundAlias->shouldReceive('fresh')->once()->andReturn($refundAlias);

        $attemptQ = Mockery::mock();
        $attemptQ->shouldReceive('whereIn')->once()->andReturnSelf();
        $attemptQ->shouldReceive('exists')->once()->andReturn(false);
        $attemptQ->shouldReceive('count')->once()->andReturn(0);

        $attemptAlias = Mockery::mock('alias:' . RefundAttempt::class);
        $attemptAlias->shouldReceive('where')->with('refund_id', 502)->twice()->andReturn($attemptQ);

        $paymentAlias = Mockery::mock('alias:' . Payment::class);
        $paymentAlias->id = 802;
        $paymentAlias->provider = 'stripe';
        $paymentAlias->payment_method = 'stripe';
        $paymentAlias->shouldReceive('findOrFail')->with(802)->once()->andReturn($paymentAlias);

        $txnAlias = Mockery::mock('alias:' . RefundTransaction::class);
        $txnAlias->shouldReceive('create')->once()->andReturnTrue();

        $returnAlias = Mockery::mock('alias:' . ReturnRequest::class);
        $returnAlias->id = 902;
        $returnAlias->status = ReturnStatus::REFUNDED;
        $returnAlias->shouldNotReceive('update');

        $returnLockQ = Mockery::mock();
        $returnLockQ->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $returnLockQ->shouldReceive('first')->once()->andReturn($returnAlias);
        $returnAlias->shouldReceive('where')->with('id', 902)->once()->andReturn($returnLockQ);

        $activityAlias = Mockery::mock('alias:' . ActivityLog::class);
        $activityAlias->shouldReceive('log')->once()->andReturnNull();

        $service = Mockery::mock(PaymentRefundService::class, [
            Mockery::mock(PaymentManager::class),
            Mockery::mock(PaymentTransactionService::class),
        ])->makePartial();
        $service->shouldReceive('refundPayment')->once()->andReturn(['success' => true, 'refund_id' => 're_502']);

        $service->retryRefund($refundAlias);

        Event::assertNotDispatched(ReturnStatusUpdatedEvent::class);
    }

    #[RunInSeparateProcess]
    public function test_retry_refund_failure_does_not_transition_linked_return_request(): void
    {
        Event::fake([ReturnStatusUpdatedEvent::class]);
        DB::shouldReceive('transaction')->once()->andReturnUsing(fn ($cb) => $cb());

        $refundAlias = Mockery::mock('alias:' . Refund::class);
        $refundAlias->id = 503;
        $refundAlias->refund_number = 'REF-RET503';
        $refundAlias->status = 'failed';
        $refundAlias->payment_id = 803;
        $refundAlias->return_id = 903;
        $refundAlias->amount = 30.00;
        $refundAlias->reason = 'Failure check';

        $lockQuery = Mockery::mock();
        $lockQuery->shouldReceive('lockForUpdate')->once()->andReturnSelf();
        $lockQuery->shouldReceive('firstOrFail')->once()->andReturn($refundAlias);
        $refundAlias->shouldReceive('where')->with('id', 503)->once()->andReturn($lockQuery);
        $refundAlias->shouldReceive('findOrFail')->with(503)->once()->andReturn($refundAlias);
        $refundAlias->shouldReceive('update')->twice()->andReturn(true);

        $attemptQ = Mockery::mock();
        $attemptQ->shouldReceive('whereIn')->once()->andReturnSelf();
        $attemptQ->shouldReceive('exists')->once()->andReturn(false);
        $attemptQ->shouldReceive('count')->once()->andReturn(0);

        $unknownQ = Mockery::mock();
        $unknownQ->shouldReceive('where')->with('status', 'unknown')->once()->andReturnSelf();
        $unknownQ->shouldReceive('exists')->once()->andReturn(false);

        $attemptAlias = Mockery::mock('alias:' . RefundAttempt::class);
        $attemptAlias->shouldReceive('where')->with('refund_id', 503)->times(3)->andReturn($attemptQ, $attemptQ, $unknownQ);

        $paymentAlias = Mockery::mock('alias:' . Payment::class);
        $paymentAlias->id = 803;
        $paymentAlias->provider = 'stripe';
        $paymentAlias->payment_method = 'stripe';
        $paymentAlias->shouldReceive('findOrFail')->with(803)->once()->andReturn($paymentAlias);

        $txnAlias = Mockery::mock('alias:' . RefundTransaction::class);
        $txnAlias->shouldReceive('create')->once()->andReturnTrue();

        $returnAlias = Mockery::mock('alias:' . ReturnRequest::class);
        $returnAlias->shouldNotReceive('where');

        $activityAlias = Mockery::mock('alias:' . ActivityLog::class);
        $activityAlias->shouldReceive('log')->once()->andReturnNull();

        $service = Mockery::mock(PaymentRefundService::class, [
            Mockery::mock(PaymentManager::class),
            Mockery::mock(PaymentTransactionService::class),
        ])->makePartial();
        $service->shouldReceive('refundPayment')->once()->andThrow(new Exception('Gateway declined'));

        try {
            $service->retryRefund($refundAlias);
            $this->fail('Expected gateway exception.');
        } catch (Exception $e) {
            $this->assertSame('Gateway declined', $e->getMessage());
        }

        Event::assertNotDispatched(ReturnStatusUpdatedEvent::class);
    }
}
