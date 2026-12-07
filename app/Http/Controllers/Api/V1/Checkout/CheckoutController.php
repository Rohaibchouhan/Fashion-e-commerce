<?php

namespace App\Http\Controllers\Api\V1\Checkout;

use App\Exceptions\IdempotencyConflictException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Checkout\CheckoutRequest;
use App\Http\Resources\OrderResource;
use App\Http\Resources\UserResource;
use App\Models\ShippingMethod;
use App\Services\CheckoutService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function __construct(protected CheckoutService $checkoutService) {}

    /**
     * Return active shipping methods for storefront checkout selection,
     * optionally filtered by shipping address country/state with deterministic zone precedence.
     */
    public function shippingMethods(Request $request): JsonResponse
    {
        $country = $request->query('country');
        $state = $request->query('state');
        $hasAddressFilter = ($country !== null && trim((string) $country) !== '')
            || ($state !== null && trim((string) $state) !== '');

        $allActive = ShippingMethod::with('zone')
            ->where('is_active', true)
            ->orderBy('cost')
            ->get();

        $matchingZoneIds = null;
        if ($hasAddressFilter) {
            $matchingZones = $allActive
                ->pluck('zone')
                ->filter(fn ($z) => $z !== null && $z->matchesAddress($country, $state))
                ->unique('id');

            $maxSpecificity = $matchingZones->max(fn ($z) => $z->specificityScore());
            $matchingZoneIds = $maxSpecificity !== null
                ? $matchingZones
                    ->filter(fn ($z) => $z->specificityScore() === $maxSpecificity)
                    ->sortBy('id')
                    ->take(1)
                    ->pluck('id')
                    ->all()
                : [];
        }

        $methods = $allActive
            ->filter(function (ShippingMethod $m) use ($hasAddressFilter, $matchingZoneIds) {
                if ($m->zone_id === null) {
                    return true;
                }
                if (! $m->zone || ! $m->zone->is_active) {
                    return false;
                }
                if ($hasAddressFilter) {
                    return in_array($m->zone_id, $matchingZoneIds ?? [], true);
                }

                return true;
            })
            ->map(fn (ShippingMethod $m) => [
                'id' => $m->code,
                'code' => $m->code,
                'name' => $m->name,
                'description' => $m->description ?? '',
                'price' => (float) $m->cost,
                'minOrderFree' => $m->min_order_free !== null ? (float) $m->min_order_free : null,
                'estimatedDays' => $m->estimated_days_min === $m->estimated_days_max
                    ? "{$m->estimated_days_min} business days"
                    : "{$m->estimated_days_min}-{$m->estimated_days_max} business days",
                'estimatedDaysMin' => (int) $m->estimated_days_min,
                'estimatedDaysMax' => (int) $m->estimated_days_max,
                'zoneId' => $m->zone_id ? (string) $m->zone_id : null,
                'zoneName' => $m->zone?->name,
            ])
            ->values();

        return response()->json([
            'success' => true,
            'data' => $methods,
        ]);
    }

    /**
     * Preview / Calculate authoritative order totals, shipping, coupon discount, and tax.
     */
    public function preview(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');
        if ($user && $user->status !== 'active') {
            $user->currentAccessToken()?->delete();
            return response()->json([
                'success' => false,
                'message' => 'Your account has been suspended. Please contact customer support.',
            ], 403);
        }

        try {
            $quote = $this->checkoutService->calculateQuote($request->all(), $user);

            return response()->json([
                'success' => true,
                'data' => $quote,
            ]);
        } catch (Exception $e) {
            \Illuminate\Support\Facades\Log::error('Checkout exception: ' . $e->getMessage(), [
                'exception' => $e,
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Process checkout and create an authoritative order with reserved inventory.
     */
    public function process(CheckoutRequest $request): JsonResponse
    {
        $payload = $request->validated();

        // Check for idempotency key in header or payload
        $idempotencyKey = $request->header('X-Idempotency-Key')
            ?? $request->header('Idempotency-Key')
            ?? $request->input('idempotency_key')
            ?? null;

        if ($idempotencyKey) {
            $payload['idempotency_key'] = $idempotencyKey;
        }

        // Check for guest session identifier
        $guestSessionId = $request->header('X-Session-Id')
            ?? $request->header('X-Guest-Session-Id')
            ?? $request->input('session_id')
            ?? $request->input('guest_session_id')
            ?? null;

        $user = $request->user('sanctum');
        if ($user && $user->status !== 'active') {
            $user->currentAccessToken()?->delete();
            return response()->json([
                'success' => false,
                'message' => 'Your account has been suspended. Please contact customer support.',
            ], 403);
        }

        try {
            $result = $this->checkoutService->processCheckout($payload, $user, $guestSessionId);

            $isReplay = $result['idempotent_replay'] ?? false;
            $payment = $result['payment'] ?? $result['order']?->latestPayment;

            return response()->json([
                'success' => true,
                'message' => $isReplay ? 'Order previously placed (idempotent replay).' : 'Order placed successfully!',
                'data' => [
                    'order' => new OrderResource($result['order']),
                    'payment' => $payment ? [
                        'id' => $payment->id,
                        'provider' => $payment->provider ?? $payment->payment_method,
                        'status' => $payment->status->value,
                        'environment' => $payment->environment ?? ($payment->is_test ? 'test' : 'live'),
                        'is_test' => (bool) $payment->is_test,
                        'requires_redirect' => (bool) ($payment->gateway_response['requires_redirect'] ?? false),
                        'checkout_url' => $payment->gateway_response['checkout_url'] ?? null,
                        'provider_checkout_id' => $payment->provider_checkout_id,
                    ] : null,
                    'user' => $result['user'] ? new UserResource($result['user']) : null,
                    'token' => $result['token'],
                    'confirmation_token' => $result['confirmation_token'] ?? null,
                    'is_new_customer' => $result['is_new_customer'] ?? false,
                    'idempotent_replay' => $isReplay,
                ],
            ], 201);
        } catch (IdempotencyConflictException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'error_type' => 'idempotency_conflict',
            ], 409);
        } catch (ValidationException $e) {
            $isAccountExists = isset($e->errors()['email']) && str_contains(implode(' ', $e->errors()['email']), 'sign in');
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'errors' => $e->errors(),
                'requires_auth' => $isAccountExists,
            ], 422);
        } catch (Exception $e) {
            \Illuminate\Support\Facades\Log::error('Checkout exception: ' . $e->getMessage(), [
                'exception' => $e,
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
