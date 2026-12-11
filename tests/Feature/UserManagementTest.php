<?php

use App\Models\Permission;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Spatie\Permission\Models\Role;

test('role seeder grants configured defaults to the requested existing admin account', function () {
    $admin = User::factory()->create(['email' => 'savitech.sols@gmail.com']);

    $this->seed(RolesAndPermissionsSeeder::class);

    expect($admin->fresh()->hasRole('Super Admin'))->toBeTrue();
    expect(Role::findByName('Store Manager')->hasPermissionTo('inventory.capture'))->toBeTrue();
    expect(Role::findByName('Store Manager')->hasAnyPermission('users.manage', 'roles.manage', 'permissions.manage'))->toBeFalse();
    expect(Role::findByName('Cashier')->hasPermissionTo('pos.access'))->toBeTrue();
    expect(Role::findByName('Cashier')->hasAnyPermission('pos.apply_discount', 'pos.exchange_size', 'inventory.capture'))->toBeFalse();
});

test('user management routes return forbidden without the required permission', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/users')->assertForbidden();

    grantPermissions($user, ['users.manage']);

    $this->get('/users')->assertInertia(fn ($page) => $page->component('Users/Index'));
});

test('user creation assigns the selected role and verifies the staff email', function () {
    $actor = User::factory()->create();
    grantPermissions($actor, ['users.manage']);
    $actor->assignRole(Role::create(['name' => 'Super Admin', 'guard_name' => 'web']));
    $cashierRole = Role::create(['name' => 'Cashier', 'guard_name' => 'web']);

    $this->actingAs($actor)->post('/users', [
        'name' => 'New Cashier',
        'email' => 'cashier@example.com',
        'password' => 'secure-password',
        'password_confirmation' => 'secure-password',
        'role' => $cashierRole->name,
        'is_active' => true,
    ])->assertRedirect();

    $cashier = User::query()->where('email', 'cashier@example.com')->firstOrFail();
    expect($cashier->hasRole('Cashier'))->toBeTrue();
    expect($cashier->email_verified_at)->not->toBeNull();
    expect($cashier->is_active)->toBeTrue();
});

test('a user cannot deactivate or delete their own account', function () {
    $user = User::factory()->create();
    grantPermissions($user, ['users.manage']);
    $role = Role::create(['name' => 'Administrator', 'guard_name' => 'web']);
    $user->assignRole($role);

    $this->actingAs($user)->put("/users/{$user->id}", [
        'name' => $user->name,
        'email' => $user->email,
        'password' => '',
        'password_confirmation' => '',
        'role' => $role->name,
        'is_active' => false,
    ])->assertSessionHasErrors('is_active');

    $this->delete("/users/{$user->id}")
        ->assertSessionHas('error', 'You cannot delete your own account.');

    expect($user->fresh()->is_active)->toBeTrue();
});

test('roles cannot grant permissions the acting user does not have', function () {
    $actor = User::factory()->create();
    grantPermissions($actor, ['roles.manage']);
    $restrictedPermission = Permission::findOrCreate('permissions.manage', 'web');

    $this->actingAs($actor)->post('/roles', [
        'name' => 'Escalated Role',
        'permission_ids' => [$restrictedPermission->id],
    ])->assertForbidden();

    $this->assertDatabaseMissing('roles', ['name' => 'Escalated Role']);
});

test('catalog permissions do not authorize a different setup resource', function () {
    $user = User::factory()->create();
    grantPermissions($user, ['categories.manage']);

    $this->actingAs($user)->get('/catalog/categories')->assertOk();
    $this->get('/catalog/sizes')->assertForbidden();
});

test('checkout discounts require the dedicated permission', function () {
    $user = User::factory()->create();
    grantPermissions($user, ['pos.access']);

    $this->actingAs($user)->post('/pos/checkout', ['discount' => 1])->assertForbidden();
});

test('super admin and roles assigned to active users cannot be deleted', function () {
    $actor = User::factory()->create();
    grantPermissions($actor, ['roles.manage']);
    $superAdmin = Role::create(['name' => 'Super Admin', 'guard_name' => 'web']);
    $activeRole = Role::create(['name' => 'Active Role', 'guard_name' => 'web']);
    User::factory()->create()->assignRole($activeRole);

    $this->actingAs($actor)->delete("/roles/{$superAdmin->id}")
        ->assertSessionHas('error', 'The Super Admin role cannot be deleted.');

    $this->delete("/roles/{$activeRole->id}")
        ->assertSessionHas('error', 'This role is assigned to active users and cannot be deleted.');

    $this->assertDatabaseHas('roles', ['id' => $superAdmin->id]);
    $this->assertDatabaseHas('roles', ['id' => $activeRole->id]);
});

test('system permission names cannot be renamed through permission management', function () {
    $user = User::factory()->create();
    grantPermissions($user, ['permissions.manage']);
    $permission = Permission::findOrCreate('dashboard.view', 'web');

    $this->actingAs($user)->put("/permissions/{$permission->id}", [
        'name' => 'dashboard.manage',
        'group' => 'Dashboard',
        'description' => 'Updated description',
    ])->assertSessionHasErrors('name');

    $this->assertDatabaseHas('permissions', ['id' => $permission->id, 'name' => 'dashboard.view']);
});
