<script setup lang="ts">
import ReportPage from '@/components/reports/ReportPage.vue';
</script>

<template>
    <ReportPage report-type="inventory" v-bind="$attrs" />
</template>
