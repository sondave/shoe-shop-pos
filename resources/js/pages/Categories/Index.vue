<script setup lang="ts">
import CatalogManager from '@/components/pos/CatalogManager.vue';
import type { CatalogItem } from '@/components/pos/CatalogManager.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps<{
    items: CatalogItem[];
    categories: { id: number; name: string }[];
}>();
</script>

<template>
    <Head title="Categories" />
    <AppLayout>
        <CatalogManager resource="categories" :items="items" :categories="categories" />
    </AppLayout>
</template>
