<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShippingZone extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'countries',
        'states',
        'is_active',
    ];

    protected $casts = [
        'countries' => 'array',
        'states' => 'array',
        'is_active' => 'boolean',
    ];

    public function methods(): HasMany
    {
        return $this->hasMany(ShippingMethod::class, 'zone_id');
    }

    /**
     * Determine whether an address matches this active shipping zone.
     * Missing address data never silently matches a country/state-restricted zone.
     */
    public function matchesAddress(?string $country, ?string $state): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $countries = self::normalizeRegionList($this->countries ?? []);
        $states = self::normalizeRegionList($this->states ?? []);

        $normCountry = strtoupper(trim((string) $country));
        $normState = strtoupper(trim((string) $state));

        if (! empty($countries)) {
            if ($normCountry === '') {
                return false;
            }
            if (! in_array('*', $countries, true) && ! in_array($normCountry, $countries, true)) {
                return false;
            }
        }

        if (! empty($states)) {
            if ($normState === '') {
                return false;
            }
            if (! in_array('*', $states, true) && ! in_array($normState, $states, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Specificity score for deterministic precedence when multiple zones match:
     * 3 = country + state, 2 = country-only or state-only, 1 = global fallback.
     */
    public function specificityScore(): int
    {
        $hasCountries = ! empty(self::normalizeRegionList($this->countries ?? []));
        $hasStates = ! empty(self::normalizeRegionList($this->states ?? []));

        if ($hasCountries && $hasStates) {
            return 3;
        }
        if ($hasCountries || $hasStates) {
            return 2;
        }

        return 1;
    }

    /**
     * @param  array<int, string>|string|null  $input
     * @return array<int, string>
     */
    public static function normalizeRegionList(array|string|null $input): array
    {
        $items = is_array($input) ? $input : explode(',', (string) $input);
        $normalized = array_values(array_unique(array_filter(array_map(
            fn ($v) => strtoupper(trim((string) $v)),
            $items
        ), fn ($v) => $v !== '')));

        sort($normalized);

        return $normalized;
    }
}

