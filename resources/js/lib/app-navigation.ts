import { Archive, ChartNoAxesCombined, History, KeyRound, LayoutGrid, PackageSearch, Palette, Ruler, Settings2, ShieldCheck, ShoppingCart, Tag, Tags, UserCog, Users } from 'lucide-vue-next';
import type { Component } from 'vue';

export interface AppNavLink {
    title: string;
    url: string;
    icon: Component;
    permission?: string;
    permissions?: string[];
}

export interface AppNavItem {
    title: string;
    icon: Component;
    url?: string;
    permission?: string;
    permissions?: string[];
    items?: AppNavLink[];
}

export const appNavigation: AppNavItem[] = [
    {
        title: 'Dashboard',
        url: '/dashboard',
        icon: LayoutGrid,
        permission: 'dashboard.view',
    },
    {
        title: 'Point of Sale',
        url: '/pos',
        icon: ShoppingCart,
        permission: 'pos.access',
    },
    {
        title: 'Inventory',
        icon: Archive,
        items: [
            {
                title: 'Stock Overview',
                url: '/inventory',
                icon: Archive,
                permission: 'inventory.view',
            },
            {
                title: 'Stock Movements',
                url: '/inventory/movements',
                icon: History,
                permission: 'inventory.view',
            },
        ],
    },
    {
        title: 'Reports',
        icon: ChartNoAxesCombined,
        items: [
            {
                title: 'Sales & Reconciliation',
                url: '/reports/sales',
                icon: ChartNoAxesCombined,
                permission: 'reports.sales',
            },
            {
                title: 'Inventory Reports',
                url: '/reports/inventory',
                icon: Archive,
                permission: 'reports.inventory',
            },
            {
                title: 'Product Performance',
                url: '/reports/performance',
                icon: PackageSearch,
                permission: 'reports.profit',
            },
        ],
    },
    {
        title: 'Configurations',
        icon: Settings2,
        items: [
            {
                title: 'Products',
                url: '/products',
                icon: PackageSearch,
                permissions: ['products.view', 'products.manage'],
            },
            {
                title: 'Categories',
                url: '/catalog/categories',
                icon: Tags,
                permission: 'categories.manage',
            },
            {
                title: 'Subcategories',
                url: '/catalog/subcategories',
                icon: Tag,
                permission: 'subcategories.manage',
            },
            {
                title: 'Colors',
                url: '/catalog/colors',
                icon: Palette,
                permission: 'attributes.manage',
            },
            {
                title: 'Sizes',
                url: '/catalog/sizes',
                icon: Ruler,
                permission: 'attributes.manage',
            },
        ],
    },
    {
        title: 'User Management',
        icon: Users,
        items: [
            {
                title: 'Users',
                url: '/users',
                icon: UserCog,
                permission: 'users.manage',
            },
            {
                title: 'Roles',
                url: '/roles',
                icon: ShieldCheck,
                permission: 'roles.manage',
            },
            {
                title: 'Permissions',
                url: '/permissions',
                icon: KeyRound,
                permission: 'permissions.manage',
            },
        ],
    },
];
