<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Models\PushOutbox;
use App\Models\PushToken;
use App\Models\User;
use App\Services\FcmService;
use App\Services\NotificationService;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class PushOutboxReliabilityTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_backoff_schedule_is_exponential(): void
    {
        $service = new FcmService();

        $this->assertSame(30, $service->calculateBackoffSeconds(1));
        $this->assertSame(60, $service->calculateBackoffSeconds(2));
        $this->assertSame(120, $service->calculateBackoffSeconds(3));
    }

    public function test_process_outbox_claims_sends_and_marks_sent(): void
    {
        Config::set('services.firebase', [
            'enabled' => true,
            'project_id' => 'proj',
            'client_email' => 'svc@proj.iam.gserviceaccount.com',
            'private_key' => 'key',
        ]);

        $candidateQuery = Mockery::mock();
        $candidateQuery->shouldReceive('where')->andReturnSelf();
        $candidateQuery->shouldReceive('whereColumn')->andReturnSelf();
        $candidateQuery->shouldReceive('orderBy')->andReturnSelf();
        $candidateQuery->shouldReceive('limit')->andReturnSelf();
        $candidateQuery->shouldReceive('pluck')->with('id')->once()->andReturn(collect([101]));

        $claimQuery = Mockery::mock();
        $claimQuery->shouldReceive('where')->andReturnSelf();
        $claimQuery->shouldReceive('update')->once()->andReturn(1);

        $row = Mockery::mock();
        $row->id = 101;
        $row->user_id = 7;
        $row->audience = PushToken::AUDIENCE_CUSTOMER;
        $row->attempts = 0;
        $row->max_attempts = 3;
        $row->payload = ['title' => 'Order Confirmed', 'message' => 'Your order is confirmed.'];
        $row->shouldReceive('update')
            ->once()
            ->withArgs(function (array $data) {
                return $data['status'] === PushOutbox::STATUS_SENT
                    && $data['claim_token'] === null
                    && $data['lease_until'] === null
                    && $data['last_error'] === null
                    && isset($data['sent_at']);
            })
            ->andReturn(true);

        $fetchQuery = Mockery::mock();
        $fetchQuery->shouldReceive('where')->andReturnSelf();
        $fetchQuery->shouldReceive('first')->once()->andReturn($row);

        $queries = [$candidateQuery, $claimQuery, $fetchQuery];

        $service = new class($queries) extends FcmService {
            public function __construct(private array $queries) {}
            protected function outboxQuery()
            {
                return array_shift($this->queries);
            }
            public function sendToUser(int $userId, string $audience, array $payload): array
            {
                return ['sent' => 1, 'failed' => 0, 'deactivated' => 0, 'skipped' => false];
            }
        };

        $result = $service->processOutbox(50);

        $this->assertSame(['claimed' => 1, 'sent' => 1, 'retried' => 0, 'failed' => 0, 'skipped' => false], $result);
    }

    public function test_process_outbox_retries_temporary_failure_and_marks_permanent_failure_on_exhaustion(): void
    {
        Config::set('services.firebase', [
            'enabled' => true,
            'project_id' => 'proj',
            'client_email' => 'svc@proj.iam.gserviceaccount.com',
            'private_key' => 'key',
        ]);

        $candidateQuery = Mockery::mock();
        $candidateQuery->shouldReceive('where')->andReturnSelf();
        $candidateQuery->shouldReceive('whereColumn')->andReturnSelf();
        $candidateQuery->shouldReceive('orderBy')->andReturnSelf();
        $candidateQuery->shouldReceive('limit')->andReturnSelf();
        $candidateQuery->shouldReceive('pluck')->with('id')->once()->andReturn(collect([201, 202]));

        $claimQuery1 = Mockery::mock();
        $claimQuery1->shouldReceive('where')->andReturnSelf();
        $claimQuery1->shouldReceive('update')->once()->andReturn(1);

        $claimQuery2 = Mockery::mock();
        $claimQuery2->shouldReceive('where')->andReturnSelf();
        $claimQuery2->shouldReceive('update')->once()->andReturn(1);

        $row1 = Mockery::mock();
        $row1->id = 201;
        $row1->user_id = 8;
        $row1->audience = PushToken::AUDIENCE_CUSTOMER;
        $row1->attempts = 0;
        $row1->max_attempts = 3;
        $row1->payload = ['title' => 'T1', 'message' => 'M1'];
        $row1->shouldReceive('update')
            ->once()
            ->withArgs(function (array $data) {
                return $data['status'] === PushOutbox::STATUS_PENDING
                    && $data['attempts'] === 1
                    && isset($data['next_attempt_at'])
                    && $data['claim_token'] === null;
            })
            ->andReturn(true);

        $row2 = Mockery::mock();
        $row2->id = 202;
        $row2->user_id = 9;
        $row2->audience = PushToken::AUDIENCE_ADMIN;
        $row2->attempts = 2;
        $row2->max_attempts = 3;
        $row2->payload = ['title' => 'T2', 'message' => 'M2'];
        $row2->shouldReceive('update')
            ->once()
            ->withArgs(function (array $data) {
                return $data['status'] === PushOutbox::STATUS_FAILED
                    && $data['attempts'] === 3
                    && $data['claim_token'] === null;
            })
            ->andReturn(true);

        $fetchQuery1 = Mockery::mock();
        $fetchQuery1->shouldReceive('where')->andReturnSelf();
        $fetchQuery1->shouldReceive('first')->once()->andReturn($row1);

        $fetchQuery2 = Mockery::mock();
        $fetchQuery2->shouldReceive('where')->andReturnSelf();
        $fetchQuery2->shouldReceive('first')->once()->andReturn($row2);

        $queries = [$candidateQuery, $claimQuery1, $fetchQuery1, $claimQuery2, $fetchQuery2];

        $service = new class($queries) extends FcmService {
            public function __construct(private array $queries) {}
            protected function outboxQuery()
            {
                return array_shift($this->queries);
            }
            public function sendToUser(int $userId, string $audience, array $payload): array
            {
                return ['sent' => 0, 'failed' => 1, 'deactivated' => 0, 'skipped' => false];
            }
        };

        $result = $service->processOutbox(50);

        $this->assertSame(['claimed' => 2, 'sent' => 0, 'retried' => 1, 'failed' => 1, 'skipped' => false], $result);
    }

    public function test_concurrent_claim_conflict_skips_row_without_sending(): void
    {
        Config::set('services.firebase', [
            'enabled' => true,
            'project_id' => 'proj',
            'client_email' => 'svc@proj.iam.gserviceaccount.com',
            'private_key' => 'key',
        ]);

        $candidateQuery = Mockery::mock();
        $candidateQuery->shouldReceive('where')->andReturnSelf();
        $candidateQuery->shouldReceive('whereColumn')->andReturnSelf();
        $candidateQuery->shouldReceive('orderBy')->andReturnSelf();
        $candidateQuery->shouldReceive('limit')->andReturnSelf();
        $candidateQuery->shouldReceive('pluck')->with('id')->once()->andReturn(collect([301]));

        $claimQuery = Mockery::mock();
        $claimQuery->shouldReceive('where')->andReturnSelf();
        $claimQuery->shouldReceive('update')->once()->andReturn(0);

        $queries = [$candidateQuery, $claimQuery];

        $service = new class($queries) extends FcmService {
            public bool $called = false;
            public function __construct(private array $queries) {}
            protected function outboxQuery()
            {
                return array_shift($this->queries);
            }
            public function sendToUser(int $userId, string $audience, array $payload): array
            {
                $this->called = true;
                return ['sent' => 1, 'failed' => 0, 'deactivated' => 0, 'skipped' => false];
            }
        };

        $result = $service->processOutbox(50);

        $this->assertFalse($service->called);
        $this->assertSame(0, $result['claimed']);
    }

    public function test_malformed_payload_fails_immediately_and_exception_logs_without_secrets(): void
    {
        Config::set('services.firebase', [
            'enabled' => true,
            'project_id' => 'proj',
            'client_email' => 'svc@proj.iam.gserviceaccount.com',
            'private_key' => 'key',
        ]);

        $candidateQuery = Mockery::mock();
        $candidateQuery->shouldReceive('where')->andReturnSelf();
        $candidateQuery->shouldReceive('whereColumn')->andReturnSelf();
        $candidateQuery->shouldReceive('orderBy')->andReturnSelf();
        $candidateQuery->shouldReceive('limit')->andReturnSelf();
        $candidateQuery->shouldReceive('pluck')->with('id')->once()->andReturn(collect([401, 402]));

        $claimQuery1 = Mockery::mock();
        $claimQuery1->shouldReceive('where')->andReturnSelf();
        $claimQuery1->shouldReceive('update')->once()->andReturn(1);

        $claimQuery2 = Mockery::mock();
        $claimQuery2->shouldReceive('where')->andReturnSelf();
        $claimQuery2->shouldReceive('update')->once()->andReturn(1);

        $row1 = Mockery::mock();
        $row1->id = 401;
        $row1->attempts = 0;
        $row1->max_attempts = 3;
        $row1->payload = ['title' => ''];
        $row1->shouldReceive('update')
            ->once()
            ->withArgs(fn (array $data) => $data['status'] === PushOutbox::STATUS_FAILED && str_contains($data['last_error'], 'Malformed'))
            ->andReturn(true);

        $row2 = Mockery::mock();
        $row2->id = 402;
        $row2->user_id = 12;
        $row2->audience = PushToken::AUDIENCE_CUSTOMER;
        $row2->attempts = 0;
        $row2->max_attempts = 3;
        $row2->payload = ['title' => 'Valid', 'message' => 'Body'];
        $row2->shouldReceive('update')
            ->once()
            ->withArgs(function (array $data) {
                return $data['status'] === PushOutbox::STATUS_PENDING
                    && $data['attempts'] === 1
                    && !str_contains($data['last_error'], 'private_key_secret')
                    && isset($data['next_attempt_at']);
            })
            ->andReturn(true);

        $fetchQuery1 = Mockery::mock();
        $fetchQuery1->shouldReceive('where')->andReturnSelf();
        $fetchQuery1->shouldReceive('first')->once()->andReturn($row1);

        $fetchQuery2 = Mockery::mock();
        $fetchQuery2->shouldReceive('where')->andReturnSelf();
        $fetchQuery2->shouldReceive('first')->once()->andReturn($row2);

        Log::shouldReceive('warning')
            ->once()
            ->withArgs(function (string $msg, array $ctx) {
                return ($ctx['outbox_id'] ?? null) === 402
                    && !str_contains(json_encode($ctx), 'private_key_secret');
            });

        $queries = [$candidateQuery, $claimQuery1, $fetchQuery1, $claimQuery2, $fetchQuery2];

        $service = new class($queries) extends FcmService {
            public function __construct(private array $queries) {}
            protected function outboxQuery()
            {
                return array_shift($this->queries);
            }
            public function sendToUser(int $userId, string $audience, array $payload): array
            {
                throw new RuntimeException('Failed with private_key_secret=xyz');
            }
        };

        $result = $service->processOutbox(50);

        $this->assertSame(['claimed' => 2, 'sent' => 0, 'retried' => 1, 'failed' => 1, 'skipped' => false], $result);
    }

    public function test_customer_notification_dedupe_prevents_duplicate_events_and_enforces_audience(): void
    {
        $notifRel = Mockery::mock(MorphMany::class);
        $notifRel->shouldReceive('where')->with('audience', PushToken::AUDIENCE_CUSTOMER)->once()->andReturnSelf();
        $notifRel->shouldReceive('where')->with('data->dedupe_key', 'order_placed:42')->once()->andReturnSelf();
        $notifRel->shouldReceive('exists')->once()->andReturn(true);

        $user = Mockery::mock(User::class)->makePartial();
        $user->id = 42;
        $user->shouldReceive('notifications')->once()->andReturn($notifRel);

        $service = new NotificationService(new FcmService());
        $created = $service->sendCustomerNotification(
            $user,
            'Order Confirmed',
            'Thanks!',
            '/account/orders/42',
            'order_update',
            ['order_id' => 42],
            'order_placed:42'
        );

        $this->assertFalse($created);
    }
}
