<script setup lang="ts">
import { Chart, registerables } from 'chart.js';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { ChartNoAxesCombined } from 'lucide-vue-next';

Chart.register(...registerables);

const props = defineProps<{
    title: string;
    description?: string;
    emptyMessage?: string;
    type: 'line' | 'bar' | 'doughnut';
    labels: string[];
    values: number[];
    datasetLabel: string;
}>();

const canvas = ref<HTMLCanvasElement | null>(null);
let chart: Chart | null = null;
const palette = [
    { border: '#78283d', background: 'rgba(120, 40, 61, 0.78)' },
    { border: '#b97946', background: 'rgba(185, 121, 70, 0.82)' },
    { border: '#507d73', background: 'rgba(80, 125, 115, 0.82)' },
    { border: '#5869a6', background: 'rgba(88, 105, 166, 0.82)' },
    { border: '#d2a544', background: 'rgba(210, 165, 68, 0.85)' },
    { border: '#8e6e9f', background: 'rgba(142, 110, 159, 0.82)' },
];

const hasData = computed(() => props.values.some((value) => Number(value) > 0));
const fallbackEmptyMessage = computed(() => props.type === 'bar' ? 'No category activity to show yet.' : 'No completed sales to show yet.');

function isCurrencyDataset(): boolean {
    return props.datasetLabel.toLowerCase().includes('kes');
}

function formatValue(value: number): string {
    return isCurrencyDataset()
        ? new Intl.NumberFormat('en-KE', { style: 'currency', currency: 'KES', maximumFractionDigits: 0 }).format(value)
        : new Intl.NumberFormat('en-KE').format(value);
}

function formatTick(value: number): string {
    return new Intl.NumberFormat('en-KE', {
        ...(isCurrencyDataset() ? { style: 'currency' as const, currency: 'KES' } : {}),
        notation: 'compact',
        maximumFractionDigits: 1,
    }).format(value);
}

function renderChart() {
    chart?.destroy();
    chart = null;

    if (!canvas.value || !hasData.value) {
        return;
    }

    const isBarChart = props.type === 'bar';
    const colors = props.labels.map((_, index) => palette[index % palette.length]);

    chart = new Chart(canvas.value, {
        type: props.type,
        data: {
            labels: props.labels,
            datasets: [
                {
                    label: props.datasetLabel,
                    data: props.values,
                    borderColor: isBarChart ? colors.map((color) => color.border) : '#78283d',
                    backgroundColor: props.type === 'doughnut'
                        ? colors.map((color) => color.background)
                        : isBarChart
                          ? colors.map((color) => color.background)
                          : 'rgba(120, 40, 61, 0.14)',
                    borderWidth: props.type === 'doughnut' ? 2 : isBarChart ? 1 : 2,
                    borderRadius: isBarChart ? 7 : 0,
                    borderSkipped: false,
                    barPercentage: isBarChart ? 0.68 : undefined,
                    categoryPercentage: isBarChart ? 0.62 : undefined,
                    maxBarThickness: isBarChart ? 44 : undefined,
                    pointRadius: props.type === 'line' ? 3 : 0,
                    pointHoverRadius: props.type === 'line' ? 5 : 0,
                    pointBackgroundColor: '#ffffff',
                    pointBorderColor: '#78283d',
                    tension: 0.35,
                    fill: props.type === 'line',
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: { duration: 450 },
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: {
                    display: props.type === 'doughnut',
                    position: 'bottom',
                    labels: {
                        color: '#756860',
                        usePointStyle: true,
                        pointStyle: 'circle',
                        padding: 18,
                        boxWidth: 8,
                    },
                },
                tooltip: {
                    backgroundColor: '#322521',
                    padding: 12,
                    callbacks: {
                        label: (context) => {
                            const value = Number(context.raw ?? 0);
                            const label = props.type === 'doughnut' ? context.label : props.datasetLabel;

                            return `${label}: ${formatValue(value)}`;
                        },
                    },
                },
            },
            scales: props.type === 'doughnut'
                ? {}
                : {
                      x: {
                          grid: { display: false },
                          ticks: { color: '#817873', maxRotation: 0 },
                      },
                      y: {
                          beginAtZero: true,
                          grid: { color: 'rgba(129, 120, 115, 0.14)' },
                          ticks: {
                              color: '#817873',
                              precision: 0,
                              callback: (value) => formatTick(Number(value)),
                          },
                      },
                  },
            ...(props.type === 'doughnut' ? { cutout: '68%' } : {}),
        },
    });
}

onMounted(renderChart);
watch(() => [props.labels, props.values, props.type, hasData.value], renderChart, { deep: true, flush: 'post' });
onBeforeUnmount(() => chart?.destroy());
</script>

<template>
    <div class="card analytics-chart-card h-100">
        <div class="card-header analytics-chart-header">
            <div class="analytics-chart-heading">
                <h2 class="h6 mb-0">{{ title }}</h2>
                <p v-if="description" class="analytics-chart-description">{{ description }}</p>
            </div>
            <span class="analytics-chart-mark" aria-hidden="true"><ChartNoAxesCombined /></span>
        </div>
        <div class="card-body">
            <div class="analytics-chart-plot">
                <canvas v-if="hasData" ref="canvas" :aria-label="description ? `${title}. ${description}` : title" role="img" />
                <div v-else class="analytics-chart-empty" role="status">
                    <span class="analytics-chart-empty-icon"><ChartNoAxesCombined aria-hidden="true" /></span>
                    <p>{{ emptyMessage ?? fallbackEmptyMessage }}</p>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.analytics-chart-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 1rem;
    min-height: 4.5rem;
    padding: 1.1rem 1.25rem 0.75rem;
}

.analytics-chart-heading {
    min-width: 0;
}

.analytics-chart-heading h2 {
    color: #322521;
    font-size: 0.9rem;
    font-weight: 700;
    line-height: 1.35;
}

.analytics-chart-description {
    margin: 0.3rem 0 0;
    color: #817873;
    font-size: 0.73rem;
    line-height: 1.4;
}

.analytics-chart-mark,
.analytics-chart-empty-icon {
    display: inline-flex;
    flex: 0 0 auto;
    align-items: center;
    justify-content: center;
    width: 2rem;
    height: 2rem;
    border-radius: 0.7rem;
    background: #f5e8eb;
    color: #78283d;
}

.analytics-chart-mark svg,
.analytics-chart-empty-icon svg {
    width: 1rem;
    height: 1rem;
}

.analytics-chart-card .card-body {
    padding: 0.5rem 1rem 1.1rem;
}

.analytics-chart-plot {
    position: relative;
    height: 17rem;
}

.analytics-chart-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 0.8rem;
    height: 100%;
    padding: 1rem;
    border: 1px dashed #e6ddd6;
    border-radius: 0.9rem;
    background: #fcfaf8;
    color: #817873;
    text-align: center;
}

.analytics-chart-empty p {
    max-width: 18rem;
    margin: 0;
    font-size: 0.82rem;
}

.dark .analytics-chart-heading h2 {
    color: #f1e9e3;
}

.dark .analytics-chart-description {
    color: #b6aaa2;
}

.dark .analytics-chart-mark,
.dark .analytics-chart-empty-icon {
    background: rgba(120, 40, 61, 0.24);
    color: #e5aebb;
}

.dark .analytics-chart-empty {
    border-color: #3a404c;
    background: #202630;
    color: #b6aaa2;
}

@media (max-width: 575.98px) {
    .analytics-chart-header {
        padding-right: 1rem;
        padding-left: 1rem;
    }

    .analytics-chart-plot {
        height: 15.5rem;
    }
}
</style>
