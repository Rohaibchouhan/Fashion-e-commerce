<?php

namespace App\Services\Payments;

use App\Models\PaymentProvider;
use App\Models\Setting;
use Exception;
use Illuminate\Support\Facades\Schema;

class PaymentManager
{
    /**
     * Normalize incoming payment method/provider alias to canonical provider code.
     */
    public function normalizeProviderCode(string $method): string
    {
        return match (strtolower(trim($method))) {
            'stripe', 'card', 'credit_card', 'debit_card', 'apple_pay' => 'stripe',
            'paypal' => 'paypal',
            'cod', 'cash_on_delivery' => 'cod',
            'bank', 'bank_transfer', 'wire' => 'bank',
            'test', 'test_payment', 'sandbox' => 'test',
            default => strtolower(trim($method)),
        };
    }

    /**
     * Resolve the gateway adapter instance.
     */
    public function gateway(string $providerOrMethod): PaymentGatewayInterface
    {
        $code = $this->normalizeProviderCode($providerOrMethod);

        return match ($code) {
            'stripe' => app(StripeGateway::class),
            'paypal' => app(PayPalGateway::class),
            'cod' => app(CodGateway::class),
            'bank' => app(BankGateway::class),
            'test' => app(TestGateway::class),
            default => throw new Exception("Unsupported payment provider: {$providerOrMethod}"),
        };
    }

    /**
     * Ensure default provider rows exist in payment_providers.
     */
    public function ensureProvidersSeeded(): void
    {
        if (!Schema::hasTable('payment_providers')) {
            return;
        }

        $defaults = [
            [
                'code' => 'stripe',
                'name' => 'Stripe',
                'is_enabled' => false,
                'environment' => 'test',
                'connection_status' => 'unconfigured',
                'public_config' => [
                    'display_name' => 'Credit / Debit Card (Stripe)',
                    'description' => 'Pay securely with Visa, Mastercard, or American Express via Stripe Checkout.',
                ],
                'sort_order' => 1,
            ],
            [
                'code' => 'paypal',
                'name' => 'PayPal',
                'is_enabled' => false,
                'environment' => 'test',
                'connection_status' => 'unconfigured',
                'public_config' => [
                    'display_name' => 'PayPal',
                    'description' => 'Complete your purchase safely with your PayPal account.',
                ],
                'sort_order' => 2,
            ],
            [
                'code' => 'cod',
                'name' => 'Cash on Delivery',
                'is_enabled' => true,
                'environment' => 'test',
                'connection_status' => 'connected',
                'public_config' => [
                    'display_name' => 'Cash on Delivery (COD)',
                    'description' => 'Pay in cash when your order is delivered to your doorstep.',
                ],
                'sort_order' => 3,
            ],
            [
                'code' => 'bank',
                'name' => 'Bank Transfer',
                'is_enabled' => false,
                'environment' => 'test',
                'connection_status' => 'unconfigured',
                'public_config' => [
                    'display_name' => 'Bank Transfer',
                    'description' => 'Transfer funds directly to our bank account and upload your transfer receipt for verification.',
                    'bank_details' => null,
                ],
                'sort_order' => 4,
            ],
        ];

        foreach ($defaults as $item) {
            PaymentProvider::firstOrCreate(['code' => $item['code']], $item);
        }
    }

    /**
     * Get global payment operating environment ('test' or 'live').
     * Live mode requires explicit activation in settings.
     */
    public function getGlobalEnvironment(): string
    {
        $env = (string) Setting::get('payment_environment', 'test');
        $liveActivated = (bool) Setting::get('payment_live_mode_activated', false);

        if ($env === 'live' && $liveActivated) {
            return 'live';
        }

        return 'test';
    }

    /**
     * Resolve provider model (if table exists).
     */
    public function getProviderRecord(string $code): ?PaymentProvider
    {
        if (!Schema::hasTable('payment_providers')) {
            return null;
        }

        $this->ensureProvidersSeeded();

        return PaymentProvider::where('code', $this->normalizeProviderCode($code))->first();
    }

    /**
     * Determine the effective operating environment for a provider.
     * Never accidentally uses live credentials in test mode or test credentials in live mode.
     */
    public function resolveEnvironmentForProvider(string $code, ?string $forcedEnvironment = null): string
    {
        if ($forcedEnvironment !== null) {
            return $forcedEnvironment === 'live' ? 'live' : 'test';
        }

        $globalEnv = $this->getGlobalEnvironment();
        if ($globalEnv === 'test') {
            return 'test';
        }

        $provider = $this->getProviderRecord($code);
        if ($provider && $provider->environment === 'live') {
            return 'live';
        }

        return 'test';
    }

    /**
     * Resolve credentials strictly for the given provider and environment ('test' or 'live').
     */
    public function getCredentials(string $code, string $environment): array
    {
        $canonical = $this->normalizeProviderCode($code);
        $env = $environment === 'live' ? 'live' : 'test';
        $provider = $this->getProviderRecord($canonical);

        $dbCreds = $provider ? $provider->getCredentialsForEnvironment($env) : [];
        if (!empty($dbCreds)) {
            return $dbCreds;
        }

        // Strict fallback to config/services.php only when key prefix/mode matches requested environment
        return match ($canonical) {
            'stripe' => $this->resolveStripeConfigFallback($env),
            'paypal' => $this->resolvePayPalConfigFallback($env),
            default => [],
        };
    }

    protected function resolveStripeConfigFallback(string $env): array
    {
        $secret = (string) config('services.stripe.api_key', '');
        $pub = (string) config('services.stripe.publishable_key', '');
        $webhook = (string) config('services.stripe.webhook_secret', '');

        if ($secret !== '') {
            $isTestKey = str_starts_with($secret, 'sk_test_') || str_starts_with($secret, 'rk_test_');
            $isLiveKey = str_starts_with($secret, 'sk_live_') || str_starts_with($secret, 'rk_live_');

            if ($env === 'live' && $isTestKey) {
                return [];
            }
            if ($env === 'test' && $isLiveKey) {
                return [];
            }
        }

        return array_filter([
            'secret_key' => $secret ?: null,
            'publishable_key' => $pub ?: null,
            'webhook_secret' => $webhook ?: null,
        ]);
    }

    protected function resolvePayPalConfigFallback(string $env): array
    {
        $mode = strtolower((string) config('services.paypal.mode', 'sandbox'));
        $configEnv = ($mode === 'live' || $mode === 'production') ? 'live' : 'test';

        if ($configEnv !== $env) {
            return [];
        }

        return array_filter([
            'client_id' => config('services.paypal.client_id'),
            'client_secret' => config('services.paypal.client_secret'),
            'webhook_id' => config('services.paypal.webhook_id'),
        ]);
    }

    /**
     * Check if a provider is enabled for customer checkout.
     */
    public function isProviderEnabled(string $code): bool
    {
        $canonical = $this->normalizeProviderCode($code);

        if ($canonical === 'bank') {
            $provider = $this->getProviderRecord('bank');
            $details = $provider?->public_config['bank_details'] ?? null;
            return (bool) (
                $provider &&
                $provider->is_enabled &&
                !empty($details['bank_name']) &&
                !empty($details['account_title']) &&
                !empty($details['account_number_or_iban'])
            );
        }

        if ($canonical === 'test') {
            return !app()->environment('production')
                && (bool) Setting::get('test_payment_mode_enabled', config('services.test_payment.enabled', false));
        }

        $provider = $this->getProviderRecord($canonical);
        if (!$provider) {
            return $canonical === 'cod';
        }

        return (bool) $provider->is_enabled;
    }

    /**
     * Return public-safe payment methods list for Next.js checkout (never includes secrets).
     */
    public function getEnabledPublicMethods(): array
    {
        $this->ensureProvidersSeeded();
        $globalEnv = $this->getGlobalEnvironment();

        $providers = PaymentProvider::where('is_enabled', true)
            ->whereIn('code', ['stripe', 'paypal', 'cod', 'bank'])
            ->orderBy('sort_order')
            ->get()
            ->filter(function (PaymentProvider $provider) {
                if ($provider->code === 'bank') {
                    $details = $provider->public_config['bank_details'] ?? null;
                    return !empty($details['bank_name'])
                        && !empty($details['account_title'])
                        && !empty($details['account_number_or_iban']);
                }
                return true;
            });

        return $providers->map(function (PaymentProvider $provider) use ($globalEnv) {
            $env = $this->resolveEnvironmentForProvider($provider->code);
            $public = $provider->public_config ?? [];

            $item = [
                'code' => $provider->code,
                'name' => $public['display_name'] ?? $provider->name,
                'description' => $public['description'] ?? '',
                'environment' => $env,
                'is_test' => $env === 'test',
                'requires_redirect' => in_array($provider->code, ['stripe', 'paypal'], true),
                'global_environment' => $globalEnv,
            ];

            if ($provider->code === 'bank') {
                $item['bank_details'] = $public['bank_details'] ?? null;
            }

            return $item;
        })->values()->all();
    }
}
