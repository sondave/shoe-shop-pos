<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';

interface Props {
    class?: string;
}

defineProps<Props>();
</script>

<template>
    <div class="flex aspect-square size-9 items-center justify-center rounded-xl bg-[#78283D] p-1 shadow-sm">
        <AppLogoIcon class="size-7 object-contain" />
    </div>
    <div class="ml-1 grid min-w-0 flex-1 text-left leading-tight">
        <span class="truncate text-sm font-bold tracking-tight text-[#322521] dark:text-[#eee8e2]">Shoes by Leah</span>
        <span class="mt-1 truncate text-[9px] font-semibold uppercase tracking-[0.16em] text-[#93837b]">Store management</span>
    </div>
</template>
