<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RolesAndPermissionsSeeder extends Seeder
{
    private const PRIMARY_ADMIN_EMAIL = 'savitech.sols@gmail.com';

    /**
     * @var array<string, array{group: string, description: string}>
     */
    private const PERMISSIONS = [
        'dashboard.view' => ['group' => 'Dashboard', 'description' => 'View dashboard summaries and analytics.'],
        'categories.manage' => ['group' => 'Categories', 'description' => 'Create and manage product categories.'],
        'subcategories.manage' => ['group' => 'Subcategories', 'description' => 'Create and manage product subcategories.'],
        'attributes.manage' => ['group' => 'Attributes', 'description' => 'Manage product colors and sizes.'],
        'products.view' => ['group' => 'Products', 'description' => 'View the product catalog.'],
        'products.manage' => ['group' => 'Products', 'description' => 'Create, update, and delete products and variants.'],
        'inventory.view' => ['group' => 'Inventory', 'description' => 'View current inventory levels.'],
        'inventory.capture' => ['group' => 'Inventory', 'description' => 'Capture incoming inventory.'],
        'pos.access' => ['group' => 'Point of Sale', 'description' => 'Access checkout and complete sales.'],
        'pos.apply_discount' => ['group' => 'Point of Sale', 'description' => 'Apply discounts during checkout.'],
        'pos.exchange_size' => ['group' => 'Point of Sale', 'description' => 'Exchange a sold item for another size.'],
        'reports.sales' => ['group' => 'Reports', 'description' => 'View sales and payment reconciliation reports.'],
        'reports.inventory' => ['group' => 'Reports', 'description' => 'View inventory and stock movement reports.'],
        'reports.profit' => ['group' => 'Reports', 'description' => 'View product performance, profit, and margin reports.'],
        'users.manage' => ['group' => 'Users', 'description' => 'Create and manage staff user accounts.'],
        'roles.manage' => ['group' => 'Roles', 'description' => 'Create roles and assign permitted permissions.'],
        'permissions.manage' => ['group' => 'Permissions', 'description' => 'Create and edit permission definitions.'],
    ];

    public function run(): void
    {
        $permissions = collect(self::PERMISSIONS)->mapWithKeys(
            fn (array $metadata, string $name): array => [
                $name => Permission::query()->updateOrCreate(
                    ['name' => $name, 'guard_name' => 'web'],
                    $metadata,
                ),
            ],
        );

        $operationalPermissions = [
            'dashboard.view',
            'categories.manage',
            'subcategories.manage',
            'attributes.manage',
            'products.view',
            'products.manage',
            'inventory.view',
            'inventory.capture',
            'pos.access',
            'pos.apply_discount',
            'pos.exchange_size',
            'reports.sales',
            'reports.inventory',
            'reports.profit',
        ];
        $rolePermissions = [
            'Super Admin' => array_keys(self::PERMISSIONS),
            'Store Manager' => $operationalPermissions,
            'Cashier' => [
                'dashboard.view',
                'products.view',
                'inventory.view',
                'pos.access',
            ],
        ];
        $roles = [];

        foreach ($rolePermissions as $roleName => $permissionNames) {
            $role = Role::query()->firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);
            $role->syncPermissions($permissions->only($permissionNames)->values());
            $roles[$roleName] = $role;
        }

        $primaryAdmin = User::query()->where('email', self::PRIMARY_ADMIN_EMAIL)->first();

        if ($primaryAdmin) {
            $primaryAdmin->syncRoles($roles['Super Admin']);
        } else {
            $this->command?->warn(
                'The configured primary admin account was not found; no user received the Super Admin role.',
            );
        }
    }
}
