<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentProvider extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'is_enabled',
        'environment',
        'test_credentials',
        'live_credentials',
        'public_config',
        'connection_status',
        'last_verified_at',
        'last_verification_message',
        'sort_order',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'test_credentials' => 'encrypted:array',
        'live_credentials' => 'encrypted:array',
        'public_config' => 'array',
        'last_verified_at' => 'datetime',
        'sort_order' => 'integer',
    ];

    protected $hidden = [
        'test_credentials',
        'live_credentials',
    ];

    /**
     * Get credentials strictly for the requested environment ('test' or 'live').
     */
    public function getCredentialsForEnvironment(string $environment): array
    {
        $env = $environment === 'live' ? 'live' : 'test';
        $creds = $env === 'live' ? $this->live_credentials : $this->test_credentials;

        return is_array($creds) ? $creds : [];
    }

    /**
     * Check whether required secret fields exist for the given environment without exposing values.
     */
    public function hasCredentialsForEnvironment(string $environment): bool
    {
        $creds = $this->getCredentialsForEnvironment($environment);

        return match ($this->code) {
            'stripe' => !empty($creds['secret_key']),
            'paypal' => !empty($creds['client_id']) && !empty($creds['client_secret']),
            'cod' => true,
            default => false,
        };
    }

    /**
     * Return masked credential indicators safe for admin UI rendering.
     */
    public function maskedCredentialSummary(string $environment): array
    {
        $creds = $this->getCredentialsForEnvironment($environment);
        $summary = [];

        foreach ($creds as $key => $value) {
            if (!is_string($value) || $value === '') {
                $summary[$key] = ['configured' => false, 'preview' => null];
                continue;
            }

            $isPublic = in_array($key, ['publishable_key', 'client_id'], true);
            if ($isPublic) {
                $summary[$key] = ['configured' => true, 'preview' => $value];
            } else {
                $tail = strlen($value) > 4 ? substr($value, -4) : '****';
                $summary[$key] = ['configured' => true, 'preview' => '••••••••' . $tail];
            }
        }

        return $summary;
    }
}
