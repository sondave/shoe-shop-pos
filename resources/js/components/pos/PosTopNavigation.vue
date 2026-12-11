<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import UserMenuContent from '@/components/UserMenuContent.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { useInitials } from '@/composables/useInitials';
import { usePermission } from '@/composables/usePermission';
import { appNavigation, type AppNavItem, type AppNavLink } from '@/lib/app-navigation';
import type { SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage<SharedData>();
const { can } = usePermission();
const { getInitials } = useInitials();
const user = computed(() => page.props.auth.user);
const currentPath = computed(() => page.url.split('?')[0]);

const visibleItems = computed(() =>
    appNavigation.flatMap((item) => {
        if (item.items) {
            const links = item.items.filter(hasAnyPermission);

            return links.length > 0 ? [{ ...item, items: links }] : [];
        }

        return hasAnyPermission(item) ? [item] : [];
    }),
);

function hasAnyPermission(item: AppNavItem | AppNavLink): boolean {
    if (item.permissions?.length) {
        return item.permissions.some((permission) => can(permission));
    }

    return item.permission ? can(item.permission) : true;
}

function isCurrent(url: string): boolean {
    return currentPath.value === url || (url !== '/dashboard' && currentPath.value.startsWith(`${url}/`));
}

function isGroupCurrent(item: AppNavItem): boolean {
    return item.items?.some((link) => isCurrent(link.url)) ?? false;
}
</script>

<template>
    <nav class="pos-top-navigation border-bottom bg-white px-3 py-2" aria-label="Main navigation">
        <div class="container-fluid d-flex flex-nowrap align-items-center gap-2">
            <Link href="/dashboard" class="navbar-brand d-flex flex-shrink-0 align-items-center gap-2 me-2">
                <AppLogoIcon class="h-8 w-8 fill-current text-primary" />
                <span class="pos-nav-brand-name fs-6 fw-semibold">Shoes by Leah</span>
            </Link>

            <ul class="nav pos-nav-links d-flex min-w-0 flex-grow-1 flex-nowrap gap-1 overflow-x-auto">
                <li v-for="item in visibleItems" :key="item.title" class="nav-item flex-shrink-0" :class="{ dropdown: item.items }">
                    <Link
                        v-if="item.url"
                        :href="item.url"
                        class="nav-link d-flex align-items-center text-nowrap"
                        :class="{ active: isCurrent(item.url) }"
                        :aria-current="isCurrent(item.url) ? 'page' : undefined"
                        :aria-label="item.title"
                        :title="item.title"
                    >
                        <component :is="item.icon" :size="17" class="me-2" />
                        <span class="pos-nav-label">{{ item.title }}</span>
                    </Link>

                    <DropdownMenu v-else-if="item.items">
                        <DropdownMenuTrigger as-child>
                            <button
                                class="nav-link dropdown-toggle d-flex align-items-center text-nowrap"
                                :class="{ active: isGroupCurrent(item) }"
                                type="button"
                                :aria-label="item.title"
                                :title="item.title"
                            >
                                <component :is="item.icon" :size="17" class="me-2" />
                                <span class="pos-nav-label">{{ item.title }}</span>
                            </button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent side="bottom" align="start" class="min-w-48 pos-top-menu-content">
                            <DropdownMenuItem
                                v-for="link in item.items"
                                :key="link.title"
                                :as-child="true"
                                class="dropdown-item d-flex align-items-center pos-top-menu-item"
                            >
                                <Link
                                    :href="link.url"
                                    :class="{ active: isCurrent(link.url) }"
                                    :aria-current="isCurrent(link.url) ? 'page' : undefined"
                                >
                                    <component :is="link.icon" :size="16" class="me-2" />
                                    {{ link.title }}
                                </Link>
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </li>
            </ul>

            <div class="ms-auto flex-shrink-0">
                <DropdownMenu>
                    <DropdownMenuTrigger :as-child="true">
                        <Button variant="ghost" size="icon" class="relative size-10 w-auto rounded-full p-1">
                            <Avatar class="size-8 overflow-hidden rounded-full">
                                <AvatarImage v-if="user.avatar" :src="user.avatar" :alt="user.name" />
                                <AvatarFallback class="rounded-lg bg-neutral-200 font-semibold text-black dark:bg-neutral-700 dark:text-white">
                                    {{ getInitials(user.name) }}
                                </AvatarFallback>
                            </Avatar>
                            <span class="visually-hidden">Open user menu</span>
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" class="w-56">
                        <UserMenuContent :user="user" />
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </div>
    </nav>
</template>

<style scoped>
@media (max-width: 1279.98px) {
    .pos-top-navigation {
        padding-right: 0.5rem !important;
        padding-left: 0.5rem !important;
    }

    .pos-top-navigation > div {
        gap: 0.15rem !important;
    }

    .pos-nav-links {
        justify-content: space-around;
        gap: 0 !important;
        overflow-x: hidden !important;
    }

    .pos-nav-links .nav-link {
        width: 1.75rem;
        height: 2.3rem;
        justify-content: center;
        padding: 0.25rem;
        border-radius: 0.75rem;
    }

    .pos-nav-links .nav-link svg {
        flex-shrink: 0;
        margin-right: 0 !important;
    }

    .pos-nav-label,
    .pos-nav-brand-name {
        display: none;
    }
}
</style>
