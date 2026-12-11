<?php

namespace App\Models;

use Spatie\Permission\Models\Permission as SpatiePermission;

class Permission extends SpatiePermission
{
    public const SYSTEM_PERMISSION_NAMES = [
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
        'users.manage',
        'roles.manage',
        'permissions.manage',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'guard_name',
        'group',
        'description',
    ];
}
