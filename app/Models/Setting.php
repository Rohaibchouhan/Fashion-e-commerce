<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'value',
        'group',
        'type',
        'description',
    ];

    public static function get(string $key, mixed $default = null): mixed
    {
        return Cache::rememberForever("setting.{$key}", function () use ($key, $default) {
            $setting = static::where('key', $key)->first();
            if (!$setting) {
                return $default;
            }

            return match ($setting->type) {
                'boolean' => filter_var($setting->value, FILTER_VALIDATE_BOOLEAN),
                'integer' => (int) $setting->value,
                'float' => (float) $setting->value,
                'json', 'array' => json_decode($setting->value, true) ?? $default,
                default => $setting->value,
            };
        });
    }

    public static function serializeValue(mixed $value, string $type = 'string'): string
    {
        if ($type === 'boolean' || is_bool($value)) {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN) ? '1' : '0';
        }

        if (is_array($value) || is_object($value)) {
            return (string) json_encode($value);
        }

        return $value === null ? '' : (string) $value;
    }

    public static function set(string $key, mixed $value, ?string $group = null, ?string $type = null, ?string $description = null): void
    {
        $existing = static::where('key', $key)->first();
        $resolvedGroup = $group ?? $existing?->group ?? 'general';
        $resolvedType = $type ?? $existing?->type ?? (is_bool($value) ? 'boolean' : 'string');
        $resolvedDescription = $description ?? $existing?->description;

        $storedValue = static::serializeValue($value, $resolvedType);

        static::updateOrCreate(
            ['key' => $key],
            [
                'value' => $storedValue,
                'group' => $resolvedGroup,
                'type' => $resolvedType,
                'description' => $resolvedDescription,
            ]
        );

        Cache::forget("setting.{$key}");
    }
}

