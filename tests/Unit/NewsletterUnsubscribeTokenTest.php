<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Http\Controllers\Api\V1\Content\NewsletterController;
use App\Mail\NewsletterSubscriptionMail;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use RuntimeException;
use Tests\TestCase;

class NewsletterUnsubscribeTokenTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    #[RunInSeparateProcess]
    public function test_subscribe_queues_mail_with_raw_token_and_never_exposes_token_or_hash(): void
    {
        Mail::fake();
        Config::set('app.frontend_url', 'http://shop.wearday.test');

        $subscriberAlias = Mockery::mock('alias:' . NewsletterSubscriber::class);
        $emailLogAlias = Mockery::mock('alias:App\Models\EmailLog');

        $emptyQuery = Mockery::mock();
        $emptyQuery->shouldReceive('first')->once()->andReturn(null);
        $subscriberAlias->shouldReceive('where')->with('email', 'alice@example.com')->once()->andReturn($emptyQuery);

        $capturedHash = null;
        $fakeSubscriber = (object) ['id' => 42, 'consent_source' => 'footer_form'];

        $subscriberAlias->shouldReceive('create')
            ->once()
            ->withArgs(function (array $data) use (&$capturedHash) {
                $capturedHash = $data['unsubscribe_token_hash'] ?? null;

                return $data['email'] === 'alice@example.com'
                    && $data['status'] === 'subscribed'
                    && is_string($capturedHash)
                    && strlen($capturedHash) === 64;
            })
            ->andReturn($fakeSubscriber);

        $emailLogAlias->shouldReceive('create')
            ->once()
            ->withArgs(function (array $data) {
                $payloadJson = json_encode($data['payload'] ?? []);

                return $data['recipient_email'] === 'alice@example.com'
                    && $data['status'] === 'queued'
                    && $data['template_name'] === 'emails.newsletter.subscribed'
                    && !str_contains($payloadJson, 'token');
            })
            ->andReturn((object) ['id' => 1]);

        DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(fn (callable $callback) => $callback());

        $request = Request::create('/api/v1/newsletter/subscribe', 'POST', [
            'email' => 'Alice@Example.com',
            'consent_source' => 'footer_form',
        ]);

        $controller = new NewsletterController();
        $response = $controller->subscribe($request);
        $json = $response->getData(true);

        $this->assertSame(201, $response->getStatusCode());
        $this->assertTrue($json['success']);
        $this->assertArrayNotHasKey('token', $json['data']);
        $this->assertArrayNotHasKey('unsubscribe_token_hash', $json['data']);

        Mail::assertQueued(NewsletterSubscriptionMail::class, function (NewsletterSubscriptionMail $mail) use ($capturedHash) {
            $parts = parse_url($mail->unsubscribeUrl);
            parse_str($parts['query'] ?? '', $query);
            $rawToken = $query['token'] ?? '';

            return $mail->hasTo('alice@example.com')
                && $mail->subscriberEmail === 'alice@example.com'
                && preg_match('/^[a-f0-9]{64}$/', $rawToken) === 1
                && hash('sha256', $rawToken) === $capturedHash
                && ($parts['path'] ?? '') === '/unsubscribe';
        });
    }

    public function test_subscribe_uses_https_in_production_and_renders_unsubscribe_link(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        Config::set('app.frontend_url', 'http://wearday.com');

        $controller = new NewsletterController();
        $method = new \ReflectionMethod($controller, 'buildUnsubscribeUrl');
        $method->setAccessible(true);

        $rawToken = str_repeat('ab', 32);
        $url = $method->invoke($controller, $rawToken);

        $this->assertSame("https://wearday.com/unsubscribe?token={$rawToken}", $url);

        $mail = new NewsletterSubscriptionMail('bob@example.com', $url);
        $rendered = $mail->render();

        $this->assertStringContainsString($url, $rendered);
        $this->assertStringContainsString('bob@example.com', $rendered);
    }

    #[RunInSeparateProcess]
    public function test_subscribe_returns_503_when_mail_queue_fails(): void
    {
        Config::set('app.frontend_url', 'https://wearday.com');

        $subscriberAlias = Mockery::mock('alias:' . NewsletterSubscriber::class);
        $emailLogAlias = Mockery::mock('alias:App\Models\EmailLog');

        $emptyQuery = Mockery::mock();
        $emptyQuery->shouldReceive('first')->once()->andReturn(null);
        $subscriberAlias->shouldReceive('where')->with('email', 'fail@example.com')->once()->andReturn($emptyQuery);

        $subscriberAlias->shouldReceive('create')->once()->andReturn((object) ['id' => 99]);

        Mail::shouldReceive('to')->with('fail@example.com')->once()->andThrow(new RuntimeException('SMTP unavailable'));

        $emailLogAlias->shouldReceive('create')
            ->once()
            ->withArgs(fn (array $data) => $data['status'] === 'failed' && $data['recipient_email'] === 'fail@example.com')
            ->andReturn((object) ['id' => 2]);

        DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(fn (callable $callback) => $callback());

        $request = Request::create('/api/v1/newsletter/subscribe', 'POST', [
            'email' => 'fail@example.com',
        ]);

        $controller = new NewsletterController();
        $response = $controller->subscribe($request);
        $json = $response->getData(true);

        $this->assertSame(503, $response->getStatusCode());
        $this->assertFalse($json['success']);
    }

    public function test_unsubscribe_validates_hex_token_and_is_idempotent(): void
    {
        $controller = new NewsletterController();

        $invalidRequest = Request::create('/api/v1/newsletter/unsubscribe', 'POST', [
            'token' => str_repeat('z', 64),
        ]);

        $this->expectException(ValidationException::class);
        $controller->unsubscribe($invalidRequest);
    }

    #[RunInSeparateProcess]
    public function test_unsubscribe_accepts_valid_token_and_stays_idempotent(): void
    {
        $rawToken = bin2hex(random_bytes(32));
        $expectedHash = hash('sha256', $rawToken);

        $subscriberAlias = Mockery::mock('alias:' . NewsletterSubscriber::class);

        $subscriberMock = Mockery::mock();
        $subscriberMock->status = 'subscribed';
        $subscriberMock->shouldReceive('update')
            ->once()
            ->withArgs(function (array $data) use ($subscriberMock) {
                $subscriberMock->status = 'unsubscribed';
                return $data['status'] === 'unsubscribed' && isset($data['unsubscribed_at']);
            })
            ->andReturn(true);

        $query = Mockery::mock();
        $query->shouldReceive('first')->twice()->andReturn($subscriberMock);
        $subscriberAlias->shouldReceive('where')
            ->with('unsubscribe_token_hash', $expectedHash)
            ->twice()
            ->andReturn($query);

        $controller = new NewsletterController();
        $request = Request::create('/api/v1/newsletter/unsubscribe', 'POST', [
            'token' => $rawToken,
        ]);

        $first = $controller->unsubscribe($request);
        $second = $controller->unsubscribe($request);

        $this->assertSame(200, $first->getStatusCode());
        $this->assertSame(200, $second->getStatusCode());
        $this->assertTrue($second->getData(true)['success']);
    }

    #[RunInSeparateProcess]
    public function test_unsubscribe_returns_404_when_token_hash_is_unknown(): void
    {
        $rawToken = bin2hex(random_bytes(32));
        $expectedHash = hash('sha256', $rawToken);

        $subscriberAlias = Mockery::mock('alias:' . NewsletterSubscriber::class);
        $query = Mockery::mock();
        $query->shouldReceive('first')->once()->andReturn(null);
        $subscriberAlias->shouldReceive('where')
            ->with('unsubscribe_token_hash', $expectedHash)
            ->once()
            ->andReturn($query);

        $controller = new NewsletterController();
        $request = Request::create('/api/v1/newsletter/unsubscribe', 'POST', [
            'token' => $rawToken,
        ]);

        $response = $controller->unsubscribe($request);

        $this->assertSame(404, $response->getStatusCode());
        $this->assertFalse($response->getData(true)['success']);
    }
}
