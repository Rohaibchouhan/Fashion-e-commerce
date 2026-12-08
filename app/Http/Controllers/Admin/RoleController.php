<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeManage($request);

        $roles = Role::withCount(['users', 'permissions'])
            ->orderByRaw('CASE WHEN slug = ? THEN 0 ELSE 1 END', [UserRole::SUPER_ADMIN->value])
            ->orderBy('name')
            ->get();

        $systemSlugs = UserRole::values();

        return view('admin.roles.index', compact('roles', 'systemSlugs'));
    }

    public function create(Request $request): View
    {
        $actor = $this->authorizeManage($request);
        $groupedPermissions = $this->assignablePermissionsFor($actor)->groupBy('module');

        return view('admin.roles.create', compact('groupedPermissions'));
    }

    public function store(Request $request): RedirectResponse
    {
        $actor = $this->authorizeManage($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:roles,name'],
            'slug' => ['nullable', 'string', 'max:100', 'alpha_dash', 'unique:roles,slug'],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);

        $slug = !empty($validated['slug'])
            ? strtolower(trim($validated['slug']))
            : Str::slug($validated['name'], '_');

        if ($slug === '' || in_array($slug, UserRole::values(), true)) {
            throw ValidationException::withMessages([
                'slug' => ['This role slug is reserved for a protected system role or is invalid.'],
            ]);
        }

        if (Role::where('slug', $slug)->exists()) {
            throw ValidationException::withMessages([
                'slug' => ['A role with this slug already exists.'],
            ]);
        }

        $permissionIds = array_values(array_unique(array_map('intval', $validated['permissions'] ?? [])));
        $this->assertActorCanAssignPermissions($actor, $permissionIds);

        $role = DB::transaction(function () use ($validated, $slug, $permissionIds, $actor) {
            $role = Role::create([
                'name' => trim($validated['name']),
                'slug' => $slug,
                'description' => isset($validated['description']) ? trim($validated['description']) : null,
            ]);

            $role->permissions()->sync($permissionIds);

            ActivityLog::log(
                'role.created',
                "Created custom role '{$role->name}' ({$role->slug}) with " . count($permissionIds) . " permission(s) by " . $actor->name,
                $role
            );

            return $role;
        });

        return redirect()->route('admin.roles.show', $role)->with('success', "Role '{$role->name}' created successfully.");
    }

    public function show(Request $request, Role $role): View
    {
        $this->authorizeManage($request);

        $role->load(['permissions' => fn ($q) => $q->orderBy('module')->orderBy('name')]);
        $groupedPermissions = $role->permissions->groupBy('module');
        $assignedUsers = $role->users()->select('users.id', 'users.name', 'users.email', 'users.status')->latest('users.created_at')->take(25)->get();
        $totalUsersCount = $role->users()->count();
        $isSystemRole = in_array($role->slug, UserRole::values(), true);

        return view('admin.roles.show', compact('role', 'groupedPermissions', 'assignedUsers', 'totalUsersCount', 'isSystemRole'));
    }

    public function edit(Request $request, Role $role): View
    {
        $actor = $this->authorizeManage($request);
        $this->assertActorCanModifyRole($actor, $role);

        $role->load('permissions');
        $isSystemRole = in_array($role->slug, UserRole::values(), true);
        $isSuperAdminRole = $role->slug === UserRole::SUPER_ADMIN->value;
        $groupedPermissions = $this->assignablePermissionsFor($actor)->groupBy('module');
        $assignedPermissionIds = $role->permissions->pluck('id')->all();

        return view('admin.roles.edit', compact(
            'role',
            'isSystemRole',
            'isSuperAdminRole',
            'groupedPermissions',
            'assignedPermissionIds'
        ));
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $actor = $this->authorizeManage($request);
        $this->assertActorCanModifyRole($actor, $role);

        $isSystemRole = in_array($role->slug, UserRole::values(), true);
        $isSuperAdminRole = $role->slug === UserRole::SUPER_ADMIN->value;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('roles', 'name')->ignore($role->id)],
            'slug' => [
                'nullable',
                'string',
                'max:100',
                'alpha_dash',
                Rule::unique('roles', 'slug')->ignore($role->id),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);

        if ($isSystemRole && !empty($validated['slug']) && strtolower(trim($validated['slug'])) !== $role->slug) {
            throw ValidationException::withMessages([
                'slug' => ['System role identifiers cannot be renamed.'],
            ]);
        }

        $permissionIds = array_values(array_unique(array_map('intval', $validated['permissions'] ?? [])));

        if (!$isSuperAdminRole) {
            $this->assertActorCanAssignPermissions($actor, $permissionIds);
        }

        DB::transaction(function () use ($role, $validated, $isSystemRole, $isSuperAdminRole, $permissionIds, $actor) {
            $updateData = [
                'name' => trim($validated['name']),
                'description' => isset($validated['description']) ? trim($validated['description']) : null,
            ];

            if (!$isSystemRole && !empty($validated['slug'])) {
                $newSlug = strtolower(trim($validated['slug']));
                if (in_array($newSlug, UserRole::values(), true)) {
                    throw ValidationException::withMessages([
                        'slug' => ['This role slug is reserved for a protected system role.'],
                    ]);
                }
                $updateData['slug'] = $newSlug;
            }

            $role->update($updateData);

            if (!$isSuperAdminRole) {
                $role->permissions()->sync($permissionIds);
            }

            ActivityLog::log(
                'role.updated',
                "Updated role '{$role->name}' ({$role->slug}) by " . $actor->name,
                $role
            );
        });

        return redirect()->route('admin.roles.show', $role)->with('success', "Role '{$role->name}' updated successfully.");
    }

    public function destroy(Request $request, Role $role): RedirectResponse
    {
        $actor = $this->authorizeManage($request);

        if (in_array($role->slug, UserRole::values(), true)) {
            return back()->with('error', "Protected system role '{$role->name}' cannot be deleted.");
        }

        if ($role->users()->exists()) {
            return back()->with('error', "Role '{$role->name}' is still assigned to users. Reassign those users before deleting.");
        }

        DB::transaction(function () use ($role, $actor) {
            $roleName = $role->name;
            $roleSlug = $role->slug;

            $role->permissions()->detach();
            $role->delete();

            ActivityLog::log(
                'role.deleted',
                "Deleted custom role '{$roleName}' ({$roleSlug}) by " . $actor->name,
                null
            );
        });

        return redirect()->route('admin.roles')->with('success', "Role '{$role->name}' deleted successfully.");
    }

    protected function authorizeManage(Request $request): User
    {
        $user = $request->user();
        if (!$user || !$user->hasPermission('admin_users.manage')) {
            abort(403, 'Unauthorized. Administrative permission (admin_users.manage) required.');
        }

        return $user;
    }

    protected function assertActorCanModifyRole(User $actor, Role $role): void
    {
        if ($role->slug === UserRole::SUPER_ADMIN->value && !$actor->isSuperAdmin()) {
            abort(403, 'Only Super Administrators can view or modify the Super Admin role.');
        }

        if (!$actor->isSuperAdmin() && $role->slug === UserRole::ADMIN->value) {
            abort(403, 'Only Super Administrators can modify the Admin system role.');
        }

        if (!$actor->isSuperAdmin() && $actor->roles()->where('roles.id', $role->id)->exists()) {
            abort(403, 'You cannot modify permissions on a role assigned to your own account.');
        }
    }

    /**
     * @param array<int, int> $permissionIds
     */
    protected function assertActorCanAssignPermissions(User $actor, array $permissionIds): void
    {
        if ($actor->isSuperAdmin() || empty($permissionIds)) {
            return;
        }

        $allowedIds = $this->assignablePermissionsFor($actor)->pluck('id')->all();
        $disallowed = array_diff($permissionIds, $allowedIds);

        if (!empty($disallowed)) {
            abort(403, 'Privilege escalation denied: you cannot grant permissions you do not hold.');
        }
    }

    protected function assignablePermissionsFor(User $actor): Collection
    {
        $query = Permission::orderBy('module')->orderBy('name');

        if ($actor->isSuperAdmin()) {
            return $query->get();
        }

        $actorPermissionIds = $actor->roles()
            ->with('permissions:id')
            ->get()
            ->pluck('permissions')
            ->flatten()
            ->pluck('id')
            ->unique()
            ->values()
            ->all();

        return $query->whereIn('id', $actorPermissionIds)->get();
    }
}
