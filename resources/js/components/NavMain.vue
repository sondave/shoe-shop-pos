<script setup lang="ts">
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/components/ui/collapsible';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenuSub,
    SidebarMenuSubButton,
    SidebarMenuSubItem,
} from '@/components/ui/sidebar';
import type { AppNavItem, AppNavLink } from '@/lib/app-navigation';
import { type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { ChevronDown } from 'lucide-vue-next';
import { computed, reactive, watch } from 'vue';
import { usePermission } from '@/composables/usePermission';

const props = defineProps<{
    items: AppNavItem[];
}>();

const page = usePage<SharedData>();
const { can } = usePermission();
const openGroups = reactive<Record<string, boolean>>({});
const visibleItems = computed(() => props.items.flatMap((item) => {
    if (item.items) {
        const items = item.items.filter((child) => hasAnyPermission(child));
        return items.length ? [{ ...item, items }] : [];
    }

    return hasAnyPermission(item) ? [item] : [];
}));

function hasAnyPermission(item: AppNavItem | AppNavLink): boolean {
    if (item.permissions?.length) {
        return item.permissions.some((permission) => can(permission));
    }

    return item.permission ? can(item.permission) : true;
}

function isCurrent(url: string): boolean {
    return page.url.split('?')[0] === url;
}

function isGroupActive(item: AppNavItem): boolean {
    return item.items?.some((child) => child.url && isCurrent(child.url)) ?? false;
}

watch(
    () => page.url,
    () => {
        visibleItems.value.forEach((item) => {
            if (isGroupActive(item)) {
                openGroups[item.title] = true;
            }
        });
    },
    { immediate: true },
);
</script>

<template>
    <SidebarGroup class="px-2 py-0">
        <SidebarGroupLabel>Main</SidebarGroupLabel>
        <SidebarMenu>
            <SidebarMenuItem v-for="item in visibleItems" :key="item.title">
                <Collapsible v-if="item.items" v-model:open="openGroups[item.title]" class="group/collapsible">
                    <CollapsibleTrigger as-child>
                        <SidebarMenuButton :is-active="isGroupActive(item)">
                            <component :is="item.icon" />
                            <span>{{ item.title }}</span>
                            <ChevronDown class="ml-auto transition-transform group-data-[state=open]/collapsible:rotate-180" />
                        </SidebarMenuButton>
                    </CollapsibleTrigger>
                    <CollapsibleContent>
                        <SidebarMenuSub>
                            <SidebarMenuSubItem v-for="child in item.items" :key="child.title">
                                <SidebarMenuSubButton as-child :is-active="child.url ? isCurrent(child.url) : false">
                                    <Link :href="child.url">
                                        <component :is="child.icon" />
                                        <span>{{ child.title }}</span>
                                    </Link>
                                </SidebarMenuSubButton>
                            </SidebarMenuSubItem>
                        </SidebarMenuSub>
                    </CollapsibleContent>
                </Collapsible>
                <SidebarMenuButton v-else-if="item.url" as-child :is-active="isCurrent(item.url)">
                    <Link :href="item.url">
                        <component :is="item.icon" />
                        <span>{{ item.title }}</span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>
</template>
