<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    /**
     * Authoritative schema for editable storefront settings.
     *
     * @var array<string, array{rule: string, group: string, type: string, description: string}>
     */
    public const SETTING_DEFINITIONS = [
        'store_name' => [
            'rule' => 'required|string|max:120',
            'group' => 'general',
            'type' => 'string',
            'description' => 'Storefront brand name',
        ],
        'store_tagline' => [
            'rule' => 'nullable|string|max:255',
            'group' => 'general',
            'type' => 'string',
            'description' => 'Storefront tagline',
        ],
        'store_email' => [
            'rule' => 'nullable|email|max:255',
            'group' => 'general',
            'type' => 'string',
            'description' => 'Customer support email address',
        ],
        'store_phone' => [
            'rule' => 'nullable|string|max:40',
            'group' => 'general',
            'type' => 'string',
            'description' => 'Customer support phone number',
        ],
        'store_address' => [
            'rule' => 'nullable|string|max:255',
            'group' => 'general',
            'type' => 'string',
            'description' => 'Store & warehouse address',
        ],
        'currency' => [
            'rule' => 'required|string|size:3|alpha',
            'group' => 'localization',
            'type' => 'string',
            'description' => 'ISO 4217 base currency code',
        ],
        'currency_symbol' => [
            'rule' => 'required|string|max:5',
            'group' => 'localization',
            'type' => 'string',
            'description' => 'Currency display symbol',
        ],
        'timezone' => [
            'rule' => 'required|string|timezone',
            'group' => 'localization',
            'type' => 'string',
            'description' => 'Operational timezone',
        ],
        'tax_rate_percentage' => [
            'rule' => 'required|numeric|min:0|max:100',
            'group' => 'financial',
            'type' => 'float',
            'description' => 'Sales tax rate percentage',
        ],
        'free_shipping_threshold' => [
            'rule' => 'required|numeric|min:0',
            'group' => 'shipping',
            'type' => 'float',
            'description' => 'Order subtotal threshold for free standard shipping',
        ],
        'flat_shipping_rate' => [
            'rule' => 'required|numeric|min:0',
            'group' => 'shipping',
            'type' => 'float',
            'description' => 'Flat-rate shipping fee',
        ],
        'return_window_days' => [
            'rule' => 'required|integer|min:1|max:365',
            'group' => 'returns',
            'type' => 'integer',
            'description' => 'Eligible return window in days',
        ],
        'show_all_homepage_categories' => [
            'rule' => 'nullable|boolean',
            'group' => 'general',
            'type' => 'boolean',
            'description' => 'Show all active categories in homepage slider',
        ],
    ];

    public function index()
    {
        $settings = Setting::all()->groupBy('group');
        return view('admin.settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $validated = $this->validateSettings($request);

        foreach ($validated as $key => $val) {
            $meta = self::SETTING_DEFINITIONS[$key];
            Setting::set($key, $val, $meta['group'], $meta['type'], $meta['description']);
        }

        ActivityLog::log('settings.updated', 'Updated store configuration settings');

        return back()->with('success', 'Store settings updated successfully.');
    }

    /**
     * Validate and normalize all allowlisted settings, including explicit boolean false for unchecked checkboxes.
     *
     * @return array<string, mixed>
     */
    public function validateSettings(Request $request): array
    {
        $rules = [];
        foreach (self::SETTING_DEFINITIONS as $key => $meta) {
            $rules[$key] = $meta['rule'];
        }

        $validated = $request->validate($rules);

        $normalized = [];
        foreach (self::SETTING_DEFINITIONS as $key => $meta) {
            if ($meta['type'] === 'boolean') {
                $normalized[$key] = $request->boolean($key);
                continue;
            }

            $val = $validated[$key] ?? '';
            if ($key === 'currency') {
                $val = strtoupper(trim((string) $val));
            } elseif ($meta['type'] === 'float') {
                $val = (float) $val;
            } elseif ($meta['type'] === 'integer') {
                $val = (int) $val;
            } else {
                $val = $val === null ? '' : trim((string) $val);
            }

            $normalized[$key] = $val;
        }

        return $normalized;
    }
}

