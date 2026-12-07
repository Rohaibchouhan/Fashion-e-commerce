<?php

namespace App\Http\Controllers\Api\V1\Content;

use App\Http\Controllers\Controller;
use App\Mail\NewsletterSubscriptionMail;
use App\Models\EmailLog;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class NewsletterController extends Controller
{
    public function subscribe(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => 'required|email:rfc|max:191',
            'consent_source' => 'nullable|string|max:60',
        ]);

        $email = strtolower(trim($validated['email']));
        $existing = NewsletterSubscriber::where('email', $email)->first();

        if ($existing) {
            if ($existing->status === 'unsubscribed') {
                return response()->json([
                    'success' => false,
                    'message' => 'This email was previously unsubscribed and cannot be reactivated automatically.',
                    'data' => [
                        'status' => 'unsubscribed',
                    ],
                ], 409);
            }

            return response()->json([
                'success' => true,
                'message' => 'You are already subscribed to the WearDay newsletter.',
                'data' => [
                    'status' => 'subscribed',
                    'already_subscribed' => true,
                ],
            ], 200);
        }

        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $consentSource = $validated['consent_source'] ?? 'footer_form';
        $unsubscribeUrl = $this->buildUnsubscribeUrl($rawToken);

        try {
            DB::transaction(function () use ($email, $tokenHash, $consentSource, $request, $unsubscribeUrl) {
                $subscriber = NewsletterSubscriber::create([
                    'email' => $email,
                    'status' => 'subscribed',
                    'unsubscribe_token_hash' => $tokenHash,
                    'consented_at' => now(),
                    'consent_source' => $consentSource,
                    'ip_address' => $request->ip(),
                    'subscribed_at' => now(),
                ]);

                Mail::to($email)->queue(new NewsletterSubscriptionMail($email, $unsubscribeUrl));

                EmailLog::create([
                    'recipient_email' => $email,
                    'subject' => 'Welcome to the WearDay Newsletter',
                    'template_name' => 'emails.newsletter.subscribed',
                    'status' => 'queued',
                    'payload' => [
                        'subscriber_id' => $subscriber->id,
                        'consent_source' => $consentSource,
                    ],
                    'sent_at' => now(),
                ]);
            });
        } catch (Throwable $e) {
            Log::warning('Newsletter subscription confirmation email failed to queue.', [
                'email_hash' => hash('sha256', $email),
                'error' => $e->getMessage(),
            ]);

            try {
                EmailLog::create([
                    'recipient_email' => $email,
                    'subject' => 'Welcome to the WearDay Newsletter',
                    'template_name' => 'emails.newsletter.subscribed',
                    'status' => 'failed',
                    'error_message' => $e->getMessage(),
                    'payload' => [
                        'consent_source' => $consentSource,
                    ],
                ]);
            } catch (Throwable) {
                // Best-effort failure logging; never mask the delivery error response.
            }

            return response()->json([
                'success' => false,
                'message' => 'We could not send your subscription confirmation email right now. Please try again later.',
            ], 503);
        }

        return response()->json([
            'success' => true,
            'message' => 'Thank you for subscribing to the WearDay newsletter! Please check your email for confirmation.',
            'data' => [
                'status' => 'subscribed',
                'already_subscribed' => false,
            ],
        ], 201);
    }

    public function unsubscribe(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'size:64', 'regex:/^[a-f0-9]{64}$/i'],
        ]);

        $tokenHash = hash('sha256', strtolower($validated['token']));
        $subscriber = NewsletterSubscriber::where('unsubscribe_token_hash', $tokenHash)->first();

        if (!$subscriber) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired unsubscribe token.',
            ], 404);
        }

        if ($subscriber->status !== 'unsubscribed') {
            $subscriber->update([
                'status' => 'unsubscribed',
                'unsubscribed_at' => now(),
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'You have been unsubscribed from the WearDay newsletter.',
        ]);
    }

    private function buildUnsubscribeUrl(string $rawToken): string
    {
        $frontendUrl = rtrim((string) config('app.frontend_url', 'http://localhost:3000'), '/');

        if (app()->environment('production') && str_starts_with($frontendUrl, 'http://')) {
            $frontendUrl = 'https://' . substr($frontendUrl, 7);
        }

        return $frontendUrl . '/unsubscribe?token=' . urlencode($rawToken);
    }
}
