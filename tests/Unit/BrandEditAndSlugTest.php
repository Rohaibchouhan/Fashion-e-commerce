<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Http\Controllers\Admin\BrandController;
use App\Models\Brand;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use ReflectionMethod;
use Tests\TestCase;

class BrandEditAndSlugTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_brand_edit_and_update_routes_require_products_edit_permission(): void
    {
        $editRoute = Route::getRoutes()->getByName('admin.brands.edit');
        $updateRoute = Route::getRoutes()->getByName('admin.brands.update');

        $this->assertNotNull($editRoute);
        $this->assertNotNull($updateRoute);
        $this->assertContains('permission:products.edit', $editRoute->gatherMiddleware());
        $this->assertContains('permission:products.edit', $updateRoute->gatherMiddleware());
    }

    #[RunInSeparateProcess]
    public function test_resolve_unique_slug_allows_self_and_rejects_collision(): void
    {
        $selfQuery = Mockery::mock();
        $selfQuery->shouldReceive('when')->once()->andReturnSelf();
        $selfQuery->shouldReceive('exists')->once()->andReturn(false);

        $dupQuery = Mockery::mock();
        $dupQuery->shouldReceive('when')->once()->andReturnSelf();
        $dupQuery->shouldReceive('exists')->once()->andReturn(true);

        $brandMock = Mockery::mock('alias:' . Brand::class);
        $brandMock->shouldReceive('where')->with('slug', 'atelier-nord')->twice()->andReturn($selfQuery, $dupQuery);

        $controller = new BrandController();

        $this->assertSame('atelier-nord', $controller->resolveUniqueSlug('atelier-nord', 'Atelier Nord', 4));

        $this->expectException(ValidationException::class);
        $controller->resolveUniqueSlug('Atelier Nord', 'Atelier Nord', 8);
    }

    #[RunInSeparateProcess]
    public function test_auto_generated_slug_appends_suffix_on_collision(): void
    {
        $q1 = Mockery::mock();
        $q1->shouldReceive('when')->once()->andReturnSelf();
        $q1->shouldReceive('exists')->once()->andReturn(true);

        $q2 = Mockery::mock();
        $q2->shouldReceive('when')->once()->andReturnSelf();
        $q2->shouldReceive('exists')->once()->andReturn(false);

        $brandMock = Mockery::mock('alias:' . Brand::class);
        $brandMock->shouldReceive('where')->with('slug', 'wearday-studio')->once()->andReturn($q1);
        $brandMock->shouldReceive('where')->with('slug', 'wearday-studio-2')->once()->andReturn($q2);

        $controller = new BrandController();
        $this->assertSame('wearday-studio-2', $controller->resolveUniqueSlug(null, 'WearDay Studio'));
    }

    public function test_store_logo_file_uploads_to_public_brands_disk(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->image('brand-logo.png', 200, 200);
        $controller = new BrandController();

        $method = new ReflectionMethod(BrandController::class, 'storeLogoFile');
        $url = $method->invoke($controller, $file);

        $this->assertStringContainsString('/storage/brands/', $url);
        $files = Storage::disk('public')->files('brands');
        $this->assertCount(1, $files);
    }

    public function test_destroy_blocks_deletion_when_products_exist(): void
    {
        $productsRel = Mockery::mock(HasMany::class);
        $productsRel->shouldReceive('exists')->once()->andReturn(true);

        $brand = Mockery::mock(Brand::class)->makePartial();
        $brand->name = 'Atelier Nord';
        $brand->shouldReceive('products')->once()->andReturn($productsRel);
        $brand->shouldNotReceive('delete');

        $response = (new BrandController())->destroy($brand);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertTrue(session()->has('error'));
    }
}
