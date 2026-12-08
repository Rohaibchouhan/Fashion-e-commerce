<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Services\FcmService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FcmServiceTest extends TestCase
{
    private function makeTestService(): FcmService
    {
        return new class extends FcmService {
            protected function createSignedJwt(string $clientEmail, string $privateKey): ?string
            {
                return 'mock.jwt.assertion';
            }
        };
    }

    public function test_is_configured_returns_false_when_disabled_or_missing_credentials(): void
    {
        Config::set('services.firebase', [
            'enabled' => false,
            'project_id' => 'demo',
            'client_email' => 'svc@demo.iam.gserviceaccount.com',
            'private_key' => 'key',
        ]);

        $service = new FcmService();
        $this->assertFalse($service->isConfigured());

        Config::set('services.firebase.enabled', true);
        Config::set('services.firebase.private_key', null);
        $this->assertFalse($service->isConfigured());
    }

    public function test_oauth_token_is_cached_and_fcm_v1_payload_is_sent(): void
    {
        Cache::flush();

        Config::set('services.firebase', [
            'enabled' => true,
            'project_id' => 'wearday-test-proj',
            'client_email' => 'fcm-test@wearday-test-proj.iam.gserviceaccount.com',
            'private_key' => '-----BEGIN PRIVATE KEY-----\nMOCK\n-----END PRIVATE KEY-----',
            'timeout' => 3,
        ]);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'ya29.mock-access-token',
                'expires_in' => 3600,
                'token_type' => 'Bearer',
            ], 200),
            'https://fcm.googleapis.com/v1/projects/wearday-test-proj/messages:send' => Http::response([
                'name' => 'projects/wearday-test-proj/messages/0:12345',
            ], 200),
        ]);

        $service = $this->makeTestService();

        $res1 = $service->sendToToken('fcm-device-token-1234567890', [
            'id' => 'notif-1',
            'title' => 'Order Confirmed',
            'message' => 'Your order #WD-1001 is confirmed.',
            'link' => '/account/orders/1',
            'type' => 'order_update',
        ]);

        $res2 = $service->sendToToken('fcm-device-token-1234567890', [
            'id' => 'notif-2',
            'title' => 'Order Shipped',
            'message' => 'Your order #WD-1001 shipped.',
            'link' => '/account/orders/1',
            'type' => 'order_update',
        ]);

        $this->assertTrue($res1['ok']);
        $this->assertFalse($res1['invalid_token']);
        $this->assertTrue($res2['ok']);

        // OAuth2 endpoint called only once due to caching
        Http::assertSentCount(3);
        Http::assertSent(function ($request) {
            return $request->url() === 'https://fcm.googleapis.com/v1/projects/wearday-test-proj/messages:send'
                && $request->hasHeader('Authorization', 'Bearer ya29.mock-access-token')
                && ($request['message']['token'] ?? null) === 'fcm-device-token-1234567890'
                && ($request['message']['notification']['title'] ?? null) === 'Order Confirmed'
                && ($request['message']['data']['link'] ?? null) === '/account/orders/1';
        });
    }

    public function test_invalid_token_detection_only_flags_unregistered_or_invalid_registration_tokens(): void
    {
        $service = new FcmService();

        $this->assertTrue($service->isInvalidOrUnregisteredTokenError([
            'error' => [
                'code' => 404,
                'status' => 'NOT_FOUND',
                'details' => [['errorCode' => 'UNREGISTERED']],
            ],
        ]));

        $this->assertTrue($service->isInvalidOrUnregisteredTokenError([
            'error' => [
                'code' => 400,
                'status' => 'INVALID_ARGUMENT',
                'message' => 'The registration token is not a valid FCM registration token',
            ],
        ]));

        // Arbitrary HTTP 400 payload error must NOT deactivate token
        $this->assertFalse($service->isInvalidOrUnregisteredTokenError([
            'error' => [
                'code' => 400,
                'status' => 'INVALID_ARGUMENT',
                'message' => 'Invalid JSON payload received.',
            ],
        ]));
    }

    public function test_fcm_http_exceptions_are_isolated_and_do_not_throw(): void
    {
        Cache::flush();

        Config::set('services.firebase', [
            'enabled' => true,
            'project_id' => 'wearday-test-proj',
            'client_email' => 'fcm-test@wearday-test-proj.iam.gserviceaccount.com',
            'private_key' => '-----BEGIN PRIVATE KEY-----\nMOCK\n-----END PRIVATE KEY-----',
            'timeout' => 1,
        ]);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'tok', 'expires_in' => 3600], 200),
            'https://fcm.googleapis.com/v1/*' => Http::response(['error' => ['status' => 'UNAVAILABLE']], 503),
        ]);

        $service = $this->makeTestService();
        $result = $service->sendToToken('token-abc-123456789012345', ['title' => 'Test', 'message' => 'Body']);

        $this->assertFalse($result['ok']);
        $this->assertFalse($result['invalid_token']);
        $this->assertSame(503, $result['status']);
    }

    public function test_process_outbox_skips_cleanly_when_fcm_is_unconfigured(): void
    {
        Config::set('services.firebase.enabled', false);

        $service = new FcmService();
        $result = $service->processOutbox(50);

        $this->assertTrue($result['skipped'] ?? false);
        $this->assertSame(0, $result['claimed']);
        $this->assertSame(0, $result['sent']);
        $this->assertSame(0, $result['retried']);
        $this->assertSame(0, $result['failed']);
    }
}
