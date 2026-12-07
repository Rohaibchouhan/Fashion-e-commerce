<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Http\Controllers\Admin\SettingController;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;

class AdminSettingsValidationTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_settings_routes_require_settings_manage_permission(): void
    {
        $index = Route::getRoutes()->getByName('admin.settings');
        $update = Route::getRoutes()->getByName('admin.settings.update');

        $this->assertNotNull($index);
        $this->assertNotNull($update);
        $this->assertContains('permission:settings.manage', $index->gatherMiddleware());
        $this->assertContains('permission:settings.manage', $update->gatherMiddleware());
    }

    public function test_checkbox_transitions_and_protected_key_filtering(): void
    {
        $controller = new SettingController();

        $basePayload = [
            'store_name' => 'WearDay',
            'store_tagline' => '',
            'store_email' => 'support@wearday.com',
            'store_phone' => '',
            'store_address' => '',
            'currency' => 'usd',
            'currency_symbol' => '$',
            'timezone' => 'America/New_York',
            'tax_rate_percentage' => '8.5',
            'free_shipping_threshold' => '50',
            'flat_shipping_rate' => '10',
            'return_window_days' => '30',
            // Attempted injection of protected payment setting & arbitrary key
            'payment_live_mode_activated' => '1',
            'arbitrary_key' => 'evil',
        ];

        // Checked -> true
        $checkedReq = Request::create('/admin/settings', 'POST', array_merge($basePayload, [
            'show_all_homepage_categories' => '1',
        ]));
        $checkedOut = $controller->validateSettings($checkedReq);
        $this->assertTrue($checkedOut['show_all_homepage_categories']);
        $this->assertSame('USD', $checkedOut['currency']);
        $this->assertSame(8.5, $checkedOut['tax_rate_percentage']);
        $this->assertArrayNotHasKey('payment_live_mode_activated', $checkedOut);
        $this->assertArrayNotHasKey('arbitrary_key', $checkedOut);

        // Unchecked ('0' or omitted) -> false
        $uncheckedReq = Request::create('/admin/settings', 'POST', array_merge($basePayload, [
            'show_all_homepage_categories' => '0',
        ]));
        $uncheckedOut = $controller->validateSettings($uncheckedReq);
        $this->assertFalse($uncheckedOut['show_all_homepage_categories']);

        $omittedReq = Request::create('/admin/settings', 'POST', $basePayload);
        $omittedOut = $controller->validateSettings($omittedReq);
        $this->assertFalse($omittedOut['show_all_homepage_categories']);
    }

    public function test_invalid_settings_values_are_rejected_with_validation_errors(): void
    {
        $controller = new SettingController();

        $badReq = Request::create('/admin/settings', 'POST', [
            'store_name' => 'WearDay',
            'store_email' => 'not-an-email',
            'currency' => 'US',
            'currency_symbol' => '$',
            'timezone' => 'Mars/Olympus',
            'tax_rate_percentage' => '150',
            'free_shipping_threshold' => '-10',
            'flat_shipping_rate' => '10',
            'return_window_days' => '0',
        ]);

        try {
            $controller->validateSettings($badReq);
            $this->fail('Expected ValidationException for invalid settings.');
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('store_email', $errors);
            $this->assertArrayHasKey('currency', $errors);
            $this->assertArrayHasKey('timezone', $errors);
            $this->assertArrayHasKey('tax_rate_percentage', $errors);
            $this->assertArrayHasKey('free_shipping_threshold', $errors);
            $this->assertArrayHasKey('return_window_days', $errors);
        }
    }

    public function test_setting_serialize_value_normalizes_booleans_and_nulls(): void
    {
        $this->assertSame('0', Setting::serializeValue(false, 'boolean'));
        $this->assertSame('0', Setting::serializeValue('0', 'boolean'));
        $this->assertSame('1', Setting::serializeValue(true, 'boolean'));
        $this->assertSame('1', Setting::serializeValue('1', 'boolean'));
        $this->assertSame('', Setting::serializeValue(null, 'string'));
        $this->assertSame('8.5', Setting::serializeValue(8.5, 'float'));
    }
}
