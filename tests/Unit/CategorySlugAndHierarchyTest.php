<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Http\Controllers\Admin\CategoryController;
use App\Models\Category;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;

class CategorySlugAndHierarchyTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_category_edit_and_update_routes_require_products_edit_permission(): void
    {
        $editRoute = Route::getRoutes()->getByName('admin.categories.edit');
        $updateRoute = Route::getRoutes()->getByName('admin.categories.update');

        $this->assertNotNull($editRoute);
        $this->assertNotNull($updateRoute);
        $this->assertContains('permission:products.edit', $editRoute->gatherMiddleware());
        $this->assertContains('permission:products.edit', $updateRoute->gatherMiddleware());
    }

    #[RunInSeparateProcess]
    public function test_resolve_unique_slug_rejects_duplicate_and_allows_self_slug(): void
    {
        $dupQuery = Mockery::mock();
        $dupQuery->shouldReceive('when')->once()->andReturnSelf();
        $dupQuery->shouldReceive('exists')->once()->andReturn(true);

        $selfQuery = Mockery::mock();
        $selfQuery->shouldReceive('when')->once()->andReturnSelf();
        $selfQuery->shouldReceive('exists')->once()->andReturn(false);

        $catMock = Mockery::mock('alias:' . Category::class);
        $catMock->shouldReceive('where')->with('slug', 'outerwear')->twice()->andReturn($selfQuery, $dupQuery);

        $controller = new CategoryController();

        // Allows retaining own slug when ignoreCategoryId matches
        $this->assertSame('outerwear', $controller->resolveUniqueSlug('outerwear', 'Outerwear', 5));

        // Rejects collision with another category
        $this->expectException(ValidationException::class);
        $controller->resolveUniqueSlug('Outerwear', 'Outerwear', 9);
    }

    #[RunInSeparateProcess]
    public function test_auto_generated_slug_appends_incrementing_suffix_on_collision(): void
    {
        $q1 = Mockery::mock();
        $q1->shouldReceive('when')->once()->andReturnSelf();
        $q1->shouldReceive('exists')->once()->andReturn(true);

        $q2 = Mockery::mock();
        $q2->shouldReceive('when')->once()->andReturnSelf();
        $q2->shouldReceive('exists')->once()->andReturn(false);

        $catMock = Mockery::mock('alias:' . Category::class);
        $catMock->shouldReceive('where')->with('slug', 'shirts')->once()->andReturn($q1);
        $catMock->shouldReceive('where')->with('slug', 'shirts-2')->once()->andReturn($q2);

        $controller = new CategoryController();
        $this->assertSame('shirts-2', $controller->resolveUniqueSlug(null, 'Shirts'));
    }

    #[RunInSeparateProcess]
    public function test_would_create_cycle_detects_self_and_descendant_loops(): void
    {
        $catMock = Mockery::mock('alias:' . Category::class);
        $catMock->id = 1;

        $catB = (object) ['id' => 2, 'parent_id' => 1]; // B is child of A
        $catC = (object) ['id' => 3, 'parent_id' => null];

        $catMock->shouldReceive('find')->with(2)->andReturn($catB);
        $catMock->shouldReceive('find')->with(1)->andReturn($catMock);
        $catMock->shouldReceive('find')->with(3)->andReturn($catC);

        $controller = new CategoryController();

        $this->assertFalse($controller->wouldCreateCycle($catMock, null));
        $this->assertTrue($controller->wouldCreateCycle($catMock, 1)); // self-parent
        $this->assertTrue($controller->wouldCreateCycle($catMock, 2)); // cycle A -> B -> A
        $this->assertFalse($controller->wouldCreateCycle($catMock, 3)); // valid unrelated parent
    }

    public function test_destroy_blocks_deletion_when_products_are_associated(): void
    {
        $productsRel = Mockery::mock(HasMany::class);
        $productsRel->shouldReceive('exists')->once()->andReturn(true);

        $category = Mockery::mock(Category::class)->makePartial();
        $category->name = 'Dresses';
        $category->shouldReceive('products')->once()->andReturn($productsRel);
        $category->shouldNotReceive('delete');

        $response = (new CategoryController())->destroy($category);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertTrue(session()->has('error'));
    }
}
