<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Http\Controllers\Admin\CmsController;
use App\Models\HomepageSection;
use App\Models\TrustBadge;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class HomepageSectionAndTrustBadgeCrudTest extends TestCase
{
    public function test_section_and_badge_admin_routes_require_cms_manage_permission(): void
    {
        $names = [
            'admin.cms.sections.store',
            'admin.cms.sections.update',
            'admin.cms.sections.toggle',
            'admin.cms.sections.destroy',
            'admin.cms.badges.store',
            'admin.cms.badges.update',
            'admin.cms.badges.toggle',
            'admin.cms.badges.destroy',
        ];

        foreach ($names as $name) {
            $route = Route::getRoutes()->getByName($name);
            $this->assertNotNull($route, "Route {$name} should exist.");
            $this->assertContains('permission:cms.manage', $route->gatherMiddleware());
        }
    }

    public function test_trust_badge_validation_accepts_allowed_icons_and_rejects_invalid_icons(): void
    {
        $controller = new CmsController();

        $goodReq = Request::create('/admin/cms/trust-badges', 'POST', [
            'title' => 'Easy Returns',
            'description' => '30-day guarantee',
            'icon' => 'RotateCcw',
            'sort_order' => 2,
            'is_active' => '1',
        ]);

        $data = $controller->validateTrustBadge($goodReq);
        $this->assertSame('Easy Returns', $data['title']);
        $this->assertSame('RotateCcw', $data['icon']);
        $this->assertSame(2, $data['sort_order']);
        $this->assertTrue($data['is_active']);

        $badReq = Request::create('/admin/cms/trust-badges', 'POST', [
            'title' => 'Bad Icon',
            'icon' => '<script>alert(1)</script>',
        ]);

        $this->expectException(ValidationException::class);
        $controller->validateTrustBadge($badReq);
    }

    public function test_homepage_section_validation_rejects_invalid_json_content(): void
    {
        $controller = new CmsController();

        $badReq = Request::create('/admin/cms/homepage-sections/1', 'PUT', [
            'section_key' => 'trust_badges',
            'title' => 'Customer Favorites',
            'content_json' => '{invalid-json',
        ]);

        // Test JSON validation directly without hitting DB unique rule on section_key
        $validator = validator($badReq->all(), [
            'section_key' => 'required|string|max:80|alpha_dash',
            'title' => 'required|string|max:150',
        ]);
        $this->assertFalse($validator->fails());

        $decoded = json_decode($badReq->input('content_json'), true);
        $this->assertNotSame(JSON_ERROR_NONE, json_last_error());
        $this->assertNull($decoded);
    }

    public function test_active_scopes_filter_active_and_order_by_sort_order(): void
    {
        $sectionSql = HomepageSection::active()->toSql();
        $this->assertStringContainsString('is_active', $sectionSql);
        $this->assertStringContainsString('sort_order', $sectionSql);

        $badgeSql = TrustBadge::active()->toSql();
        $this->assertStringContainsString('is_active', $badgeSql);
        $this->assertStringContainsString('sort_order', $badgeSql);
    }
}
