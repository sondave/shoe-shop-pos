<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpsertUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(): Response
    {
        $actor = request()->user();

        return Inertia::render('Users/Index', [
            'users' => User::query()
                ->with('roles:id,name')
                ->orderBy('name')
                ->get()
                ->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'is_active' => $user->is_active,
                    'roles' => $user->roles->pluck('name')->all(),
                ]),
            'roles' => Role::query()
                ->with('permissions:id,name')
                ->orderBy('name')
                ->get()
                ->filter(fn (Role $role): bool => $this->canAssignRole($actor, $role))
                ->map(fn (Role $role): array => ['id' => $role->id, 'name' => $role->name])
                ->values(),
        ]);
    }

    public function store(UpsertUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $role = Role::query()->with('permissions')->where('name', $validated['role'])->firstOrFail();
        abort_unless($this->canAssignRole($request->user(), $role), 403);

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'is_active' => $validated['is_active'],
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->syncRoles($role);

        return back()->with('success', 'User created successfully.');
    }

    public function update(UpsertUserRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();
        $actor = $request->user();
        $role = Role::query()->with('permissions')->where('name', $validated['role'])->firstOrFail();

        if ($user->is($actor) && ! $validated['is_active']) {
            throw ValidationException::withMessages([
                'is_active' => 'You cannot deactivate your own account.',
            ]);
        }

        if ($user->is($actor) && $user->getRoleNames()->all() !== [$role->name]) {
            throw ValidationException::withMessages([
                'role' => 'You cannot change your own role.',
            ]);
        }

        if ($user->hasRole('Super Admin')
            && $user->is_active
            && ! $validated['is_active']
            && User::role('Super Admin')->where('is_active', true)->count() === 1) {
            throw ValidationException::withMessages([
                'is_active' => 'The last active Super Admin cannot be deactivated.',
            ]);
        }

        abort_unless($this->canAssignRole($actor, $role), 403);

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'is_active' => $validated['is_active'],
        ]);

        if ($validated['password'] ?? false) {
            $user->password = $validated['password'];
        }

        $user->save();
        $user->syncRoles($role);

        return back()->with('success', 'User updated successfully.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->is(request()->user())) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        if ($user->hasRole('Super Admin')) {
            return back()->with('error', 'A Super Admin account cannot be deleted here.');
        }

        $user->delete();

        return back()->with('success', 'User deleted successfully.');
    }

    private function canAssignRole(User $actor, Role $role): bool
    {
        if ($actor->hasRole('Super Admin')) {
            return true;
        }

        if ($role->name === 'Super Admin') {
            return false;
        }

        $actorPermissionNames = $actor->getAllPermissions()->pluck('name');

        return $role->permissions
            ->pluck('name')
            ->diff($actorPermissionNames)
            ->isEmpty();
    }
}
