<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

withDefaults(defineProps<{
    links: { url: string | null; label: string; active: boolean }[];
    ariaLabel?: string;
}>(), {
    ariaLabel: 'Report pages',
});

function paginationLabel(label: string): string {
    return label.replace(/^(?:&laquo;|«)\s*|\s*(?:&raquo;|»)$/g, '').trim();
}
</script>

<template>
    <nav v-if="links.length > 3" :aria-label="ariaLabel" class="d-flex flex-wrap justify-content-end gap-1 mt-3">
        <template v-for="link in links" :key="link.label">
            <Link
                v-if="link.url"
                :href="link.url"
                preserve-scroll
                class="btn btn-sm"
                :class="link.active ? 'btn-primary' : 'btn-outline-secondary'"
            >
                {{ paginationLabel(link.label) }}
            </Link>
            <span v-else class="btn btn-sm btn-outline-secondary disabled">{{ paginationLabel(link.label) }}</span>
        </template>
    </nav>
</template>
