<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpsertRoleRequest;
use App\Models\Permission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index(): Response
    {
        $actor = request()->user();

        return Inertia::render('Users/Roles', [
            'roles' => Role::query()
                ->with('permissions:id')
                ->withCount(['users', 'permissions'])
                ->orderBy('name')
                ->get()
                ->map(fn (Role $role): array => [
                    'id' => $role->id,
                    'name' => $role->name,
                    'users_count' => $role->users_count,
                    'permissions_count' => $role->permissions_count,
                    'permission_ids' => $role->permissions->pluck('id')->all(),
                    'can_edit' => $actor->hasRole('Super Admin') || $role->name !== 'Super Admin',
                ]),
            'permissionGroups' => Permission::query()
                ->orderBy('group')
                ->orderBy('name')
                ->get(['id', 'name', 'group', 'description'])
                ->groupBy(fn (Permission $permission): string => $permission->group ?? 'Ungrouped')
                ->map(fn ($permissions, string $group): array => [
                    'name' => $group,
                    'permissions' => $permissions->map(fn (Permission $permission): array => [
                        'id' => $permission->id,
                        'name' => $permission->name,
                        'description' => $permission->description,
                    ])->values(),
                ])
                ->values(),
        ]);
    }

    public function store(UpsertRoleRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $this->ensureCanGrantPermissions($request, $validated['permission_ids']);

        if ($validated['name'] === 'Super Admin' && ! $request->user()->hasRole('Super Admin')) {
            abort(403);
        }

        $role = Role::query()->create([
            'name' => $validated['name'],
            'guard_name' => 'web',
        ]);
        $role->syncPermissions($validated['permission_ids']);

        return back()->with('success', 'Role created successfully.');
    }

    public function update(UpsertRoleRequest $request, Role $role): RedirectResponse
    {
        $validated = $request->validated();
        $actor = $request->user();

        if ($role->name === 'Super Admin') {
            if (! $actor->hasRole('Super Admin')) {
                abort(403);
            }

            if ($validated['name'] !== 'Super Admin') {
                throw ValidationException::withMessages([
                    'name' => 'The Super Admin role name cannot be changed.',
                ]);
            }

            $allPermissionIds = Permission::query()->orderBy('id')->pluck('id')->all();
            $selectedPermissionIds = collect($validated['permission_ids'])->map(fn ($id): int => (int) $id)->sort()->values()->all();

            if ($selectedPermissionIds !== $allPermissionIds) {
                throw ValidationException::withMessages([
                    'permission_ids' => 'The Super Admin role must retain every permission.',
                ]);
            }
        } elseif ($validated['name'] === 'Super Admin') {
            abort(403);
        }

        $this->ensureCanGrantPermissions($request, $validated['permission_ids']);

        $role->update(['name' => $validated['name']]);
        $role->syncPermissions($validated['permission_ids']);

        return back()->with('success', 'Role updated successfully.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        if ($role->name === 'Super Admin') {
            return back()->with('error', 'The Super Admin role cannot be deleted.');
        }

        if ($role->users()->where('is_active', true)->exists()) {
            return back()->with('error', 'This role is assigned to active users and cannot be deleted.');
        }

        $role->delete();

        return back()->with('success', 'Role deleted successfully.');
    }

    /**
     * @param  array<int, int>  $permissionIds
     */
    private function ensureCanGrantPermissions(UpsertRoleRequest $request, array $permissionIds): void
    {
        $actor = $request->user();

        if ($actor->hasRole('Super Admin')) {
            return;
        }

        $requestedNames = Permission::query()->whereIn('id', $permissionIds)->pluck('name');
        $actorPermissionNames = $actor->getAllPermissions()->pluck('name');

        abort_if($requestedNames->diff($actorPermissionNames)->isNotEmpty(), 403);
    }
}
