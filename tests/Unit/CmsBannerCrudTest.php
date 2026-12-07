<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Http\Controllers\Admin\CmsController;
use App\Models\Banner;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CmsBannerCrudTest extends TestCase
{
    public function test_banner_admin_routes_require_cms_manage_permission(): void
    {
        foreach (['admin.cms.banners', 'admin.cms.banners.store', 'admin.cms.banners.edit', 'admin.cms.banners.update', 'admin.cms.banners.toggle', 'admin.cms.banners.destroy'] as $name) {
            $route = Route::getRoutes()->getByName($name);
            $this->assertNotNull($route, "Route {$name} should exist.");
            $this->assertContains('permission:cms.manage', $route->gatherMiddleware());
        }
    }

    public function test_safe_banner_url_validator_blocks_javascript_and_data_schemes(): void
    {
        $this->assertTrue(CmsController::isSafeBannerUrl('/shop'));
        $this->assertTrue(CmsController::isSafeBannerUrl('/products/linen-shirt?ref=hero'));
        $this->assertTrue(CmsController::isSafeBannerUrl('https://wearday.com/sale'));
        $this->assertTrue(CmsController::isSafeBannerUrl('http://localhost:3000/shop'));

        $this->assertFalse(CmsController::isSafeBannerUrl('javascript:alert(1)'));
        $this->assertFalse(CmsController::isSafeBannerUrl('JAVASCRIPT:void(0)'));
        $this->assertFalse(CmsController::isSafeBannerUrl('data:text/html,<script>alert(1)</script>'));
        $this->assertFalse(CmsController::isSafeBannerUrl('//evil.example.com'));
    }

    public function test_banner_validation_rejects_unsafe_button_url_and_uploads_to_public_disk(): void
    {
        Storage::fake('public');
        $controller = new CmsController();

        $badReq = Request::create('/admin/cms/banners', 'POST', [
            'title' => 'Summer Launch',
            'image_desktop' => 'https://images.unsplash.com/photo-1.jpg',
            'button_url' => 'javascript:alert(1)',
            'position' => 'hero_main',
        ]);

        try {
            $controller->validateAndPrepareBanner($badReq);
            $this->fail('Expected ValidationException for unsafe button_url.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('button_url', $e->errors());
        }

        $file = UploadedFile::fake()->image('hero-banner.jpg', 1200, 600);
        $goodReq = Request::create('/admin/cms/banners', 'POST', [
            'title' => 'Autumn Capsule',
            'subtitle' => 'New arrivals',
            'button_text' => 'Explore',
            'button_url' => '/new-arrivals',
            'position' => 'hero_main',
            'sort_order' => 2,
            'is_active' => '1',
        ], [], ['image_desktop_file' => $file]);

        $data = $controller->validateAndPrepareBanner($goodReq);
        $this->assertStringContainsString('/storage/banners/', $data['image_desktop']);
        $this->assertCount(1, Storage::disk('public')->files('banners'));
        $this->assertSame('/new-arrivals', $data['button_url']);
        $this->assertSame(2, $data['sort_order']);
    }

    public function test_banner_update_preserves_existing_images_when_no_replacement_uploaded(): void
    {
        $existing = new Banner([
            'title' => 'Old Title',
            'image_desktop' => 'https://cdn.example.com/desktop.jpg',
            'image_mobile' => 'https://cdn.example.com/mobile.jpg',
            'position' => 'hero_main',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $req = Request::create('/admin/cms/banners/1', 'PUT', [
            'title' => 'Updated Title',
            'position' => 'promo_strip',
            'sort_order' => 3,
            'is_active' => '1',
        ]);

        $data = (new CmsController())->validateAndPrepareBanner($req, $existing);

        $this->assertSame('Updated Title', $data['title']);
        $this->assertSame('https://cdn.example.com/desktop.jpg', $data['image_desktop']);
        $this->assertSame('https://cdn.example.com/mobile.jpg', $data['image_mobile']);
        $this->assertSame('promo_strip', $data['position']);
        $this->assertSame(3, $data['sort_order']);
    }
}
