<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Enums\UserRole;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Middleware\PermissionMiddleware;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class RoleManagementAuthorizationTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_role_routes_are_protected_by_admin_users_manage_permission_middleware(): void
    {
        $routeNames = [
            'admin.roles',
            'admin.roles.create',
            'admin.roles.store',
            'admin.roles.show',
            'admin.roles.edit',
            'admin.roles.update',
            'admin.roles.destroy',
        ];

        foreach ($routeNames as $name) {
            $route = Route::getRoutes()->getByName($name);
            $this->assertNotNull($route, "Route {$name} must exist.");
            $this->assertContains('permission:admin_users.manage', $route->gatherMiddleware());
        }
    }

    public function test_permission_middleware_blocks_unauthorized_and_allows_authorized_requests(): void
    {
        $middleware = new PermissionMiddleware();

        $unauthorized = Mockery::mock(User::class)->makePartial();
        $unauthorized->shouldReceive('hasPermission')->with('admin_users.manage')->once()->andReturn(false);

        $request = Request::create('/admin/roles', 'GET');
        $request->setUserResolver(fn () => $unauthorized);

        try {
            $middleware->handle($request, fn () => new Response('ok'), 'admin_users.manage');
            $this->fail('Expected 403 HttpException for unauthorized user.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }

        $authorized = Mockery::mock(User::class)->makePartial();
        $authorized->shouldReceive('hasPermission')->with('admin_users.manage')->once()->andReturn(true);

        $allowedRequest = Request::create('/admin/roles', 'GET');
        $allowedRequest->setUserResolver(fn () => $authorized);

        $resp = $middleware->handle($allowedRequest, fn () => new Response('ok', 200), 'admin_users.manage');
        $this->assertSame(200, $resp->getStatusCode());
    }

    public function test_unauthorized_user_gets_403_in_role_controller(): void
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('hasPermission')->with('admin_users.manage')->andReturn(false);

        $controller = new RoleController();
        $request = Request::create('/admin/roles', 'GET');
        $request->setUserResolver(fn () => $user);

        $this->expectException(HttpException::class);
        try {
            $controller->index($request);
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
            throw $e;
        }
    }

    public function test_non_super_admin_cannot_edit_super_admin_or_admin_or_own_role(): void
    {
        $actor = Mockery::mock(User::class)->makePartial();
        $actor->shouldReceive('hasPermission')->with('admin_users.manage')->andReturn(true);
        $actor->shouldReceive('isSuperAdmin')->andReturn(false);

        $ownRoleQuery = Mockery::mock(BelongsToMany::class);
        $ownRoleQuery->shouldReceive('where')->with('roles.id', 99)->once()->andReturnSelf();
        $ownRoleQuery->shouldReceive('exists')->once()->andReturn(true);
        $actor->shouldReceive('roles')->once()->andReturn($ownRoleQuery);

        $controller = new RoleController();

        $superAdminRole = new Role(['name' => 'Super Admin', 'slug' => UserRole::SUPER_ADMIN->value]);
        $superAdminRole->id = 1;

        $req1 = Request::create('/admin/roles/1/edit', 'GET');
        $req1->setUserResolver(fn () => $actor);

        try {
            $controller->edit($req1, $superAdminRole);
            $this->fail('Expected 403 when non-super-admin edits super_admin role.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }

        $adminRole = new Role(['name' => 'Admin', 'slug' => UserRole::ADMIN->value]);
        $adminRole->id = 2;

        try {
            $controller->edit($req1, $adminRole);
            $this->fail('Expected 403 when non-super-admin edits admin system role.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }

        $ownCustomRole = new Role(['name' => 'Ops', 'slug' => 'ops']);
        $ownCustomRole->id = 99;

        try {
            $controller->edit($req1, $ownCustomRole);
            $this->fail('Expected 403 when non-super-admin edits own assigned role.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
    }

    public function test_non_super_admin_cannot_grant_unheld_permissions(): void
    {
        $actor = Mockery::mock(User::class)->makePartial();
        $actor->shouldReceive('isSuperAdmin')->andReturn(false);

        $heldPerm = (object) ['id' => 10];
        $actorRole = (object) ['permissions' => collect([$heldPerm])];
        $rolesRel = Mockery::mock(BelongsToMany::class);
        $rolesRel->shouldReceive('with')->with('permissions:id')->once()->andReturnSelf();
        $rolesRel->shouldReceive('get')->once()->andReturn(collect([$actorRole]));
        $actor->shouldReceive('roles')->once()->andReturn($rolesRel);

        // Mock Permission::orderBy()->orderBy()->whereIn()->get()
        $permAlias = Mockery::mock('alias:App\Models\Permission');
        $permQuery = Mockery::mock();
        $permQuery->shouldReceive('orderBy')->andReturnSelf();
        $permQuery->shouldReceive('whereIn')->with('id', [10])->once()->andReturnSelf();
        $permQuery->shouldReceive('get')->once()->andReturn(collect([$heldPerm]));
        $permAlias->shouldReceive('orderBy')->with('module')->once()->andReturn($permQuery);

        $controller = new class extends RoleController {
            public function checkPermissions(User $actor, array $ids): void
            {
                $this->assertActorCanAssignPermissions($actor, $ids);
            }
        };

        $this->expectException(HttpException::class);
        try {
            $controller->checkPermissions($actor, [10, 999]);
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
            throw $e;
        }
    }

    public function test_protected_system_role_cannot_be_deleted(): void
    {
        $actor = Mockery::mock(User::class)->makePartial();
        $actor->shouldReceive('hasPermission')->with('admin_users.manage')->andReturn(true);

        $systemRole = new Role(['name' => 'Order Manager', 'slug' => UserRole::ORDER_MANAGER->value]);
        $systemRole->id = 5;

        $controller = new RoleController();
        $request = Request::create('/admin/roles/5', 'DELETE');
        $request->setUserResolver(fn () => $actor);

        $response = $controller->destroy($request, $systemRole);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringContainsString('cannot be deleted', (string) session('error'));
    }

    public function test_custom_role_with_assigned_users_cannot_be_deleted(): void
    {
        $actor = Mockery::mock(User::class)->makePartial();
        $actor->shouldReceive('hasPermission')->with('admin_users.manage')->andReturn(true);

        $usersRel = Mockery::mock(BelongsToMany::class);
        $usersRel->shouldReceive('exists')->once()->andReturn(true);

        $customRole = Mockery::mock(Role::class)->makePartial();
        $customRole->name = 'Merchandiser';
        $customRole->slug = 'merchandiser';
        $customRole->shouldReceive('users')->once()->andReturn($usersRel);

        $controller = new RoleController();
        $request = Request::create('/admin/roles/12', 'DELETE');
        $request->setUserResolver(fn () => $actor);

        $response = $controller->destroy($request, $customRole);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringContainsString('still assigned to users', (string) session('error'));
    }

    #[RunInSeparateProcess]
    public function test_unused_custom_role_deletes_and_writes_activity_log(): void
    {
        $actor = Mockery::mock(User::class)->makePartial();
        $actor->name = 'Super Admin';
        $actor->shouldReceive('hasPermission')->with('admin_users.manage')->andReturn(true);

        $usersRel = Mockery::mock(BelongsToMany::class);
        $usersRel->shouldReceive('exists')->once()->andReturn(false);

        $permsRel = Mockery::mock(BelongsToMany::class);
        $permsRel->shouldReceive('detach')->once()->andReturn(1);

        $customRole = Mockery::mock(Role::class)->makePartial();
        $customRole->id = 14;
        $customRole->name = 'Seasonal Intern';
        $customRole->slug = 'seasonal_intern';
        $customRole->shouldReceive('users')->once()->andReturn($usersRel);
        $customRole->shouldReceive('permissions')->once()->andReturn($permsRel);
        $customRole->shouldReceive('delete')->once()->andReturn(true);

        $activityAlias = Mockery::mock('alias:App\Models\ActivityLog');
        $activityAlias->shouldReceive('log')
            ->once()
            ->with('role.deleted', Mockery::type('string'), null);

        DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(fn (callable $cb) => $cb());

        $controller = new RoleController();
        $request = Request::create('/admin/roles/14', 'DELETE');
        $request->setUserResolver(fn () => $actor);

        $response = $controller->destroy($request, $customRole);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringContainsString('deleted successfully', (string) session('success'));
    }
}
