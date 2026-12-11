<script setup lang="ts">
import AppShell from '@/components/AppShell.vue';
import FlashToast from '@/components/FlashToast.vue';
import PosTopNavigation from '@/components/pos/PosTopNavigation.vue';
</script>

<template>
    <AppShell variant="header">
        <PosTopNavigation />
        <main class="w-full flex-1">
            <FlashToast />
            <slot />
        </main>
    </AppShell>
</template>
