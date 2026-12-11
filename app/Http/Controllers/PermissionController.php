<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpsertPermissionRequest;
use App\Models\Permission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class PermissionController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Users/Permissions', [
            'groups' => Permission::query()
                ->withCount('roles')
                ->orderBy('group')
                ->orderBy('name')
                ->get()
                ->groupBy(fn (Permission $permission): string => $permission->group ?? 'Ungrouped')
                ->map(fn ($permissions, string $group): array => [
                    'name' => $group,
                    'permissions' => $permissions,
                ])
                ->values(),
            'protectedNames' => Permission::SYSTEM_PERMISSION_NAMES,
        ]);
    }

    public function store(UpsertPermissionRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $permission = Permission::query()->create([
                ...$request->validated(),
                'guard_name' => 'web',
            ]);

            Role::query()
                ->where('name', 'Super Admin')
                ->where('guard_name', 'web')
                ->firstOrFail()
                ->givePermissionTo($permission);
        });

        return back()->with('success', 'Permission created successfully.');
    }

    public function update(UpsertPermissionRequest $request, Permission $permission): RedirectResponse
    {
        $permission->update($request->validated());

        return back()->with('success', 'Permission updated successfully.');
    }
}
