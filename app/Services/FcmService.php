<?php

namespace App\Services;

use App\Models\PushOutbox;
use App\Models\PushToken;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class FcmService
{
    private const OAUTH_TOKEN_URL = 'https://oauth2.googleapis.com/token';
    private const FCM_SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    public function isConfigured(): bool
    {
        $cfg = config('services.firebase', []);

        return ! empty($cfg['enabled'])
            && ! empty($cfg['project_id'])
            && ! empty($cfg['client_email'])
            && ! empty($cfg['private_key']);
    }

    /**
     * Send an FCM HTTP v1 notification to all active tokens for a user + audience.
     * Never throws; returns delivery summary.
     */
    public function sendToUser(int $userId, string $audience, array $payload): array
    {
        if (! $this->isConfigured()) {
            return ['sent' => 0, 'failed' => 0, 'deactivated' => 0, 'skipped' => true];
        }

        $tokens = PushToken::query()
            ->where('user_id', $userId)
            ->forAudience($audience)
            ->active()
            ->get();

        if ($tokens->isEmpty()) {
            return ['sent' => 0, 'failed' => 0, 'deactivated' => 0, 'skipped' => false];
        }

        $accessToken = $this->getAccessToken();
        if (! $accessToken) {
            return ['sent' => 0, 'failed' => $tokens->count(), 'deactivated' => 0, 'skipped' => false];
        }

        $sent = 0;
        $failed = 0;
        $deactivated = 0;

        foreach ($tokens as $pushToken) {
            $result = $this->sendToTokenWithAccessToken($pushToken->token, $payload, $accessToken);
            if ($result['ok']) {
                $sent++;
                $pushToken->forceFill(['last_used_at' => now()])->saveQuietly();
            } else {
                $failed++;
                if ($result['invalid_token']) {
                    $pushToken->forceFill(['is_active' => false])->saveQuietly();
                    $deactivated++;
                }
            }
        }

        return [
            'sent' => $sent,
            'failed' => $failed,
            'deactivated' => $deactivated,
            'skipped' => false,
        ];
    }

    /**
     * Claim and process pending/expired-lease push outbox records atomically (cron-safe).
     */
    public function processOutbox(int $limit = 50): array
    {
        if (! $this->isConfigured()) {
            return ['claimed' => 0, 'sent' => 0, 'retried' => 0, 'failed' => 0, 'skipped' => true];
        }

        $now = now();
        $claimToken = Str::uuid()->toString();

        $candidateIds = $this->outboxQuery()
            ->where(function ($q) use ($now) {
                $q->where('status', PushOutbox::STATUS_PENDING)
                    ->orWhere(function ($q2) use ($now) {
                        $q2->where('status', PushOutbox::STATUS_PROCESSING)
                            ->where('lease_until', '<', $now);
                    });
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('next_attempt_at')
                    ->orWhere('next_attempt_at', '<=', $now);
            })
            ->whereColumn('attempts', '<', 'max_attempts')
            ->orderBy('id')
            ->limit(max(1, min($limit, 200)))
            ->pluck('id');

        $claimedCount = 0;
        $sentCount = 0;
        $retriedCount = 0;
        $failedCount = 0;

        foreach ($candidateIds as $id) {
            $claimed = $this->outboxQuery()
                ->where('id', $id)
                ->where(function ($q) use ($now) {
                    $q->where('status', PushOutbox::STATUS_PENDING)
                        ->orWhere(function ($q2) use ($now) {
                            $q2->where('status', PushOutbox::STATUS_PROCESSING)
                                ->where('lease_until', '<', $now);
                        });
                })
                ->update([
                    'status' => PushOutbox::STATUS_PROCESSING,
                    'claim_token' => $claimToken,
                    'lease_until' => $now->copy()->addSeconds(60),
                    'updated_at' => $now,
                ]);

            if ($claimed !== 1) {
                continue;
            }

            $row = $this->outboxQuery()->where('id', $id)->where('claim_token', $claimToken)->first();
            if (! $row) {
                continue;
            }

            $claimedCount++;

            if (! is_array($row->payload) || empty($row->payload['title']) || empty($row->payload['message'])) {
                $row->update([
                    'status' => PushOutbox::STATUS_FAILED,
                    'attempts' => $row->attempts + 1,
                    'next_attempt_at' => null,
                    'claim_token' => null,
                    'lease_until' => null,
                    'last_error' => 'Malformed push outbox payload: missing title or message.',
                ]);
                $failedCount++;
                continue;
            }

            try {
                $summary = $this->sendToUser((int) $row->user_id, (string) $row->audience, (array) $row->payload);

                // If at least one token succeeded, or no active tokens remain to retry, mark sent.
                if ($summary['sent'] > 0 || $summary['failed'] === 0) {
                    $row->update([
                        'status' => PushOutbox::STATUS_SENT,
                        'sent_at' => now(),
                        'claim_token' => null,
                        'lease_until' => null,
                        'last_error' => null,
                    ]);
                    $sentCount++;
                    continue;
                }

                $nextAttempts = $row->attempts + 1;
                if ($nextAttempts >= $row->max_attempts) {
                    $row->update([
                        'status' => PushOutbox::STATUS_FAILED,
                        'attempts' => $nextAttempts,
                        'claim_token' => null,
                        'lease_until' => null,
                        'last_error' => "FCM delivery failed for {$summary['failed']} token(s).",
                    ]);
                    $failedCount++;
                } else {
                    $backoffSeconds = $this->calculateBackoffSeconds($nextAttempts);
                    $row->update([
                        'status' => PushOutbox::STATUS_PENDING,
                        'attempts' => $nextAttempts,
                        'next_attempt_at' => now()->addSeconds($backoffSeconds),
                        'claim_token' => null,
                        'lease_until' => null,
                        'last_error' => "FCM delivery failed for {$summary['failed']} token(s); scheduled retry.",
                    ]);
                    $retriedCount++;
                }
            } catch (\Throwable $e) {
                $errorClass = $e::class;
                Log::warning('Push outbox row processing exception.', [
                    'outbox_id' => $row->id,
                    'error_class' => $errorClass,
                ]);
                $nextAttempts = $row->attempts + 1;
                $exhausted = $nextAttempts >= $row->max_attempts;
                $row->update([
                    'status' => $exhausted ? PushOutbox::STATUS_FAILED : PushOutbox::STATUS_PENDING,
                    'attempts' => $nextAttempts,
                    'next_attempt_at' => $exhausted ? null : now()->addSeconds($this->calculateBackoffSeconds($nextAttempts)),
                    'claim_token' => null,
                    'lease_until' => null,
                    'last_error' => "Outbox processing error ({$errorClass}).",
                ]);
                if ($exhausted) {
                    $failedCount++;
                } else {
                    $retriedCount++;
                }
            }
        }

        return [
            'claimed' => $claimedCount,
            'sent' => $sentCount,
            'retried' => $retriedCount,
            'failed' => $failedCount,
            'skipped' => false,
        ];
    }

    public function calculateBackoffSeconds(int $attempt): int
    {
        return 30 * (2 ** max(0, $attempt - 1));
    }

    protected function outboxQuery()
    {
        return PushOutbox::query();
    }

    /**
     * Send an FCM HTTP v1 message to a single registration token.
     */
    public function sendToToken(string $token, array $payload): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'invalid_token' => false, 'status' => null];
        }

        $accessToken = $this->getAccessToken();
        if (! $accessToken) {
            return ['ok' => false, 'invalid_token' => false, 'status' => null];
        }

        return $this->sendToTokenWithAccessToken($token, $payload, $accessToken);
    }

    /**
     * Obtain and cache a Google OAuth2 access token using service-account RS256 JWT assertion.
     */
    public function getAccessToken(): ?string
    {
        if (! $this->isConfigured()) {
            return null;
        }

        $projectId = (string) config('services.firebase.project_id');
        $clientEmail = (string) config('services.firebase.client_email');
        $cacheKey = 'fcm_oauth_token_' . sha1($projectId . '|' . $clientEmail);

        if ($cached = Cache::get($cacheKey)) {
            return is_string($cached) ? $cached : null;
        }

        $jwt = $this->createSignedJwt($clientEmail, $this->normalizePrivateKey((string) config('services.firebase.private_key')));
        if (! $jwt) {
            return null;
        }

        try {
            $response = Http::asForm()
                ->timeout(5)
                ->post(self::OAUTH_TOKEN_URL, [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $jwt,
                ]);

            if (! $response->successful()) {
                Log::warning('FCM OAuth2 token request failed', [
                    'status' => $response->status(),
                    'body' => $response->json() ?? $response->body(),
                ]);
                return null;
            }

            $accessToken = $response->json('access_token');
            $expiresIn = (int) ($response->json('expires_in') ?? 3600);
            if (! is_string($accessToken) || $accessToken === '') {
                return null;
            }

            // Cache slightly below expiry (minimum 60s, max 3000s)
            $ttlSeconds = max(60, min(3000, $expiresIn - 300));
            Cache::put($cacheKey, $accessToken, $ttlSeconds);

            return $accessToken;
        } catch (\Throwable $e) {
            Log::warning('FCM OAuth2 token exception: ' . $e->getMessage());
            return null;
        }
    }

    protected function sendToTokenWithAccessToken(string $token, array $payload, string $accessToken): array
    {
        $projectId = (string) config('services.firebase.project_id');
        $timeout = max(1, (int) config('services.firebase.timeout', 3));
        $url = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";

        $title = (string) ($payload['title'] ?? 'WearDay Notification');
        $body = (string) ($payload['message'] ?? $payload['body'] ?? '');
        $link = (string) ($payload['link'] ?? '/');
        $type = (string) ($payload['type'] ?? 'info');
        $notificationId = (string) ($payload['id'] ?? '');

        $message = [
            'message' => [
                'token' => $token,
                'notification' => [
                    'title' => $title,
                    'body' => $body,
                ],
                'data' => [
                    'notification_id' => $notificationId,
                    'title' => $title,
                    'body' => $body,
                    'link' => $link,
                    'type' => $type,
                ],
                'webpush' => [
                    'fcm_options' => [
                        'link' => $link,
                    ],
                ],
            ],
        ];

        try {
            $response = Http::withToken($accessToken)
                ->acceptJson()
                ->timeout($timeout)
                ->post($url, $message);

            if ($response->successful()) {
                return ['ok' => true, 'invalid_token' => false, 'status' => $response->status()];
            }

            $json = $response->json();
            $invalidToken = $this->isInvalidOrUnregisteredTokenError(is_array($json) ? $json : []);

            Log::warning('FCM HTTP v1 delivery failed', [
                'status' => $response->status(),
                'invalid_token' => $invalidToken,
                'error' => $json['error']['status'] ?? $response->body(),
            ]);

            return [
                'ok' => false,
                'invalid_token' => $invalidToken,
                'status' => $response->status(),
            ];
        } catch (\Throwable $e) {
            Log::warning('FCM HTTP v1 request exception: ' . $e->getMessage());
            return ['ok' => false, 'invalid_token' => false, 'status' => null];
        }
    }

    /**
     * Only deactivate a token when Firebase explicitly reports it as unregistered or an invalid registration token.
     */
    public function isInvalidOrUnregisteredTokenError(array $responseJson): bool
    {
        $error = $responseJson['error'] ?? null;
        if (! is_array($error)) {
            return false;
        }

        $details = $error['details'] ?? [];
        if (is_array($details)) {
            foreach ($details as $detail) {
                if (! is_array($detail)) {
                    continue;
                }
                $errorCode = $detail['errorCode'] ?? null;
                if (in_array($errorCode, ['UNREGISTERED', 'SENDER_ID_MISMATCH'], true)) {
                    return true;
                }
            }
        }

        $status = $error['status'] ?? null;
        if ($status === 'NOT_FOUND') {
            return true;
        }

        $message = strtolower((string) ($error['message'] ?? ''));
        if ($status === 'INVALID_ARGUMENT' && (
            str_contains($message, 'registration token')
            || str_contains($message, 'invalid fcm')
        )) {
            return true;
        }

        return false;
    }

    protected function createSignedJwt(string $clientEmail, string $privateKey): ?string
    {
        $now = time();
        $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = $this->base64UrlEncode(json_encode([
            'iss' => $clientEmail,
            'scope' => self::FCM_SCOPE,
            'aud' => self::OAUTH_TOKEN_URL,
            'iat' => $now,
            'exp' => $now + 3600,
        ]));

        $unsigned = "{$header}.{$claims}";
        $signature = '';

        $signed = @openssl_sign($unsigned, $signature, $privateKey, OPENSSL_ALGO_SHA256);
        if (! $signed) {
            Log::warning('FCM failed to sign OAuth2 JWT with configured private key.');
            return null;
        }

        return $unsigned . '.' . $this->base64UrlEncode($signature);
    }

    protected function normalizePrivateKey(string $privateKey): string
    {
        return str_replace(['\\n', "\r\n"], "\n", trim($privateKey));
    }

    protected function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
