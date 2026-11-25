<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CacheRevalidationService
{
    /**
     * Trigger on-demand cache revalidation in Next.js storefront for a tag.
     */
    public static function revalidateTag(string $tag = 'footer-pages'): bool
    {
        $frontendUrl = rtrim(env('FRONTEND_URL', 'http://localhost:3000'), '/');
        $secret = env('REVALIDATION_SECRET', 'wearday_revalidation_secret_prod_token_2026');

        if (empty($frontendUrl) || empty($secret)) {
            Log::warning("[CacheRevalidation] Missing FRONTEND_URL or REVALIDATION_SECRET, skipping revalidation.");
            return false;
        }

        $endpoint = "{$frontendUrl}/api/revalidate";

        try {
            $response = Http::timeout(3)
                ->retry(2, 200, function ($exception, $request) {
                    return true;
                }, throw: false)
                ->withHeaders([
                    'x-revalidate-secret' => $secret,
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ])
                ->post($endpoint, [
                    'tag' => $tag,
                ]);

            if ($response->successful()) {
                Log::info("[CacheRevalidation] Successfully revalidated tag '{$tag}' on Next.js ({$endpoint})");
                return true;
            }

            Log::warning("[CacheRevalidation] Failed to revalidate tag '{$tag}' on Next.js ({$endpoint}): Status " . $response->status() . " Body: " . $response->body());
            return false;
        } catch (\Throwable $e) {
            Log::error("[CacheRevalidation] Exception while calling revalidation endpoint ({$endpoint}): " . $e->getMessage());
            return false;
        }
    }
}
