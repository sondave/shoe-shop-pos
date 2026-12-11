<script setup lang="ts">
import AnalyticsChart from '@/components/pos/AnalyticsChart.vue';
import { usePermission } from '@/composables/usePermission';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Archive, ArrowRight, ChartNoAxesCombined, Footprints, PackageSearch, ShoppingCart, Sparkles, Tag } from 'lucide-vue-next';
import { computed, type Component, watch } from 'vue';

type ChartSeries = {
    labels: string[];
    values: number[];
};

type DashboardMetric = {
    label: string;
    value: string;
    detail: string;
    icon: Component;
    tone: 'burgundy' | 'copper' | 'sage' | 'amber' | 'blue';
};

type DashboardInsight = {
    label: string;
    value: string;
    detail: string;
    icon: Component;
    tone: 'burgundy' | 'copper' | 'sage' | 'blue';
};

const props = defineProps<{
    filters: {
        from: string;
        to: string;
    };
    stats: {
        periodRevenue: number;
        periodOrders: number;
        periodPairs: number;
        lowStockVariants: number;
        inventoryValue?: number;
        catalogStyles: number;
        trackedVariants: number;
    };
    charts: {
        dailySales: ChartSeries;
        payments: ChartSeries;
        categories: ChartSeries;
        stockByCategory: ChartSeries;
    };
}>();

const { can } = usePermission();
const filterForm = useForm({
    from: props.filters.from,
    to: props.filters.to,
});

watch(
    () => props.filters,
    (filters) => {
        filterForm.from = filters.from;
        filterForm.to = filters.to;
    },
);

function applyFilters() {
    filterForm.get(route('dashboard'), {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function money(amount: number): string {
    return new Intl.NumberFormat('en-KE', { style: 'currency', currency: 'KES', maximumFractionDigits: 0 }).format(amount);
}

function count(amount: number): string {
    return new Intl.NumberFormat('en-KE').format(amount);
}

const metrics = computed<DashboardMetric[]>(() => {
    const items: DashboardMetric[] = [
        {
            label: 'Revenue in period',
            value: money(props.stats.periodRevenue),
            detail: 'Completed sales for selected dates',
            icon: ChartNoAxesCombined,
            tone: 'burgundy',
        },
        {
            label: 'Orders in period',
            value: count(props.stats.periodOrders),
            detail: 'Completed transactions',
            icon: ShoppingCart,
            tone: 'copper',
        },
        {
            label: 'Pairs sold in period',
            value: count(props.stats.periodPairs),
            detail: 'Pairs checked out on selected dates',
            icon: Footprints,
            tone: 'sage',
        },
        {
            label: 'Low-stock variants',
            value: count(props.stats.lowStockVariants),
            detail: 'At or below reorder level',
            icon: Archive,
            tone: 'amber',
        },
    ];

    if (can('reports.profit') && props.stats.inventoryValue !== undefined) {
        items.push({
            label: 'Inventory cost value',
            value: money(props.stats.inventoryValue),
            detail: 'Estimated cost of current stock',
            icon: Archive,
            tone: 'blue',
        });
    }

    items.push(
        {
            label: 'Catalog styles',
            value: count(props.stats.catalogStyles),
            detail: 'Products in your catalogue',
            icon: Tag,
            tone: 'burgundy',
        },
        {
            label: 'Tracked variants',
            value: count(props.stats.trackedVariants),
            detail: 'Size and colour combinations',
            icon: PackageSearch,
            tone: 'sage',
        },
    );

    return items;
});

const chartInsights = computed<DashboardInsight[]>(() => {
    const sum = (values: number[]) => values.reduce((total, value) => total + Number(value), 0);
    const categoryIndex = props.charts.categories.values.reduce(
        (bestIndex, value, index, values) => (value > (values[bestIndex] ?? 0) ? index : bestIndex),
        -1,
    );
    const categoryValue = categoryIndex >= 0 ? props.charts.categories.values[categoryIndex] : 0;
    const categoryName = categoryValue > 0 ? props.charts.categories.labels[categoryIndex] : null;
    const paymentIndex = props.charts.payments.values.reduce(
        (bestIndex, value, index, values) => (value > (values[bestIndex] ?? 0) ? index : bestIndex),
        -1,
    );
    const paymentValue = paymentIndex >= 0 ? props.charts.payments.values[paymentIndex] : 0;
    const paymentName = paymentValue > 0 ? props.charts.payments.labels[paymentIndex] : null;

    return [
        {
            label: 'Revenue · selected period',
            value: money(sum(props.charts.dailySales.values)),
            detail: 'Completed sales for selected dates',
            icon: ChartNoAxesCombined,
            tone: 'burgundy',
        },
        {
            label: 'Top category · selected period',
            value: categoryName ?? 'No sales yet',
            detail: categoryName ? `${count(categoryValue)} pairs sold` : 'No completed category sales',
            icon: Tag,
            tone: 'copper',
        },
        {
            label: 'Leading payment · selected period',
            value: paymentName ?? 'No payments yet',
            detail: paymentName ? `${money(paymentValue)} received` : 'No completed payments',
            icon: ShoppingCart,
            tone: 'sage',
        },
        {
            label: 'Pairs currently in stock',
            value: count(sum(props.charts.stockByCategory.values)),
            detail: 'Available units across categories',
            icon: Archive,
            tone: 'blue',
        },
    ];
});

const hasReportsAccess = computed(() => can('reports.sales') || can('reports.inventory') || can('reports.profit'));
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout>
        <div class="container-fluid py-4 dashboard-page">
            <section class="dashboard-welcome mb-4">
                <div class="dashboard-welcome-copy">
                    <p class="dashboard-eyebrow"><Sparkles aria-hidden="true" /> Store overview</p>
                    <h1>Welcome to your dashboard</h1>
                    <p class="dashboard-welcome-description">A clear view of sales for your selected dates, current stock, and the health of your catalogue.</p>
                </div>

                <Link v-if="can('pos.access')" :href="route('pos.index')" class="btn btn-primary dashboard-primary-action">
                    <ShoppingCart aria-hidden="true" />
                    <span>Open point of sale</span>
                    <ArrowRight aria-hidden="true" />
                </Link>
            </section>

            <form class="dashboard-date-filters card border-0 shadow-sm mb-4" @submit.prevent="applyFilters">
                <div class="card-body">
                    <div class="dashboard-date-filters-copy">
                        <strong>Filter sales by date</strong>
                        <span>Stock and catalogue figures always show current values.</span>
                    </div>
                    <div class="dashboard-date-field">
                        <label for="dashboard-from" class="form-label">From</label>
                        <input
                            id="dashboard-from"
                            v-model="filterForm.from"
                            type="date"
                            class="form-control"
                            :class="{ 'is-invalid': filterForm.errors.from }"
                        />
                        <div v-if="filterForm.errors.from" class="invalid-feedback">{{ filterForm.errors.from }}</div>
                    </div>
                    <div class="dashboard-date-field">
                        <label for="dashboard-to" class="form-label">To</label>
                        <input
                            id="dashboard-to"
                            v-model="filterForm.to"
                            type="date"
                            class="form-control"
                            :class="{ 'is-invalid': filterForm.errors.to }"
                        />
                        <div v-if="filterForm.errors.to" class="invalid-feedback">{{ filterForm.errors.to }}</div>
                    </div>
                    <button class="btn btn-primary dashboard-date-submit" type="submit" :disabled="filterForm.processing">
                        {{ filterForm.processing ? 'Updating...' : 'Apply dates' }}
                    </button>
                </div>
            </form>

            <section v-if="can('inventory.view') && props.stats.lowStockVariants > 0" class="dashboard-stock-alert mb-4" role="status">
                <span class="dashboard-stock-alert-icon"><Archive aria-hidden="true" /></span>
                <div class="dashboard-stock-alert-copy">
                    <strong>Stock needs attention</strong>
                    <span>{{ count(props.stats.lowStockVariants) }} variants are at or below their reorder level.</span>
                </div>
                <Link :href="route('inventory.index')" class="dashboard-stock-alert-link">
                    Review inventory <ArrowRight aria-hidden="true" />
                </Link>
            </section>

            <section class="mb-4" aria-labelledby="dashboard-metrics-heading">
                <div class="dashboard-section-heading">
                    <div>
                        <h2 id="dashboard-metrics-heading">Selected period</h2>
                        <p>Sales totals for the dates you selected.</p>
                    </div>
                    <span class="dashboard-period-badge">{{ props.filters.from }} through {{ props.filters.to }}</span>
                </div>

                <div class="row g-3">
                    <div v-for="metric in metrics" :key="metric.label" class="col-12 col-sm-6 col-xl-3">
                        <article class="card metric-card dashboard-metric-card h-100">
                            <div class="card-body">
                                <div class="dashboard-metric-topline">
                                    <div class="dashboard-metric-copy">
                                        <p class="dashboard-metric-label">{{ metric.label }}</p>
                                        <p class="dashboard-metric-value">{{ metric.value }}</p>
                                    </div>
                                    <span class="dashboard-metric-icon" :class="`is-${metric.tone}`">
                                        <component :is="metric.icon" aria-hidden="true" />
                                    </span>
                                </div>
                                <p class="dashboard-metric-detail">{{ metric.detail }}</p>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <section
                v-if="can('pos.access') || can('products.view') || can('products.manage') || can('inventory.view') || hasReportsAccess"
                class="dashboard-shortcuts mb-4"
                aria-labelledby="dashboard-shortcuts-heading"
            >
               
            </section>

            <section aria-labelledby="dashboard-insights-heading">
                <div class="dashboard-section-heading">
                    <div>
                        <h2 id="dashboard-insights-heading">Store insights</h2>
                        <p>Sales and payment trends for the selected period, alongside current inventory.</p>
                    </div>
                    <span class="dashboard-period-badge">{{ props.filters.from }} through {{ props.filters.to }}</span>
                </div>

                <div class="dashboard-insight-grid mb-3">
                    <article v-for="insight in chartInsights" :key="insight.label" class="dashboard-insight-card">
                        <span class="dashboard-insight-icon" :class="`is-${insight.tone}`">
                            <component :is="insight.icon" aria-hidden="true" />
                        </span>
                        <div class="dashboard-insight-copy">
                            <span>{{ insight.label }}</span>
                            <strong>{{ insight.value }}</strong>
                            <small>{{ insight.detail }}</small>
                        </div>
                    </article>
                </div>

                <div class="row g-3">
                    <div class="col-12 col-xl-6">
                        <AnalyticsChart
                            title="Revenue trend · selected period"
                            description="Completed sales only, with all amounts in KES."
                            empty-message="No completed sales recorded in the selected period."
                            type="line"
                            :labels="props.charts.dailySales.labels"
                            :values="props.charts.dailySales.values"
                            dataset-label="Revenue (KES)"
                        />
                    </div>
                    <div class="col-12 col-xl-6">
                        <AnalyticsChart
                            title="Revenue by payment method · selected period"
                            description="Completed payment totals for cash and M-Pesa."
                            empty-message="No completed payments in the selected period."
                            type="doughnut"
                            :labels="props.charts.payments.labels"
                            :values="props.charts.payments.values"
                            dataset-label="Revenue (KES)"
                        />
                    </div>
                    <div class="col-12 col-xl-6">
                        <AnalyticsChart
                            title="Pairs sold by shoe category · selected period"
                            description="Pair quantities from completed sales."
                            empty-message="No pairs were sold in the selected period."
                            type="bar"
                            :labels="props.charts.categories.labels"
                            :values="props.charts.categories.values"
                            dataset-label="Pairs sold"
                        />
                    </div>
                    <div class="col-12 col-xl-6">
                        <AnalyticsChart
                            title="Current pairs in stock by shoe category"
                            description="Current on-hand inventory, grouped by category."
                            empty-message="No pairs are currently recorded in stock."
                            type="bar"
                            :labels="props.charts.stockByCategory.labels"
                            :values="props.charts.stockByCategory.values"
                            dataset-label="Pairs in stock"
                        />
                    </div>
                </div>
            </section>
        </div>
    </AppLayout>
</template>

<style scoped>
.dashboard-page {
    --dashboard-ink: #322521;
    --dashboard-muted: #817873;
    --dashboard-border: #ece5df;
}

.dashboard-welcome {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1.5rem;
    padding: clamp(1.25rem, 3vw, 2rem);
    border: 1px solid var(--dashboard-border);
    border-radius: 1.25rem;
    background:
        radial-gradient(circle at 95% 0%, rgba(185, 121, 70, 0.12), transparent 13rem),
        linear-gradient(120deg, #fff 0%, #fbf7f3 100%);
}

.dashboard-welcome-copy {
    max-width: 42rem;
}

.dashboard-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    margin: 0 0 0.5rem;
    color: #78283d;
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.14em;
    text-transform: uppercase;
}

.dashboard-eyebrow svg {
    width: 1rem;
    height: 1rem;
}

.dashboard-welcome h1 {
    margin: 0;
    color: var(--dashboard-ink);
    font-size: clamp(1.7rem, 3vw, 2.3rem);
    font-weight: 700;
    letter-spacing: -0.045em;
}

.dashboard-welcome-description {
    margin: 0.55rem 0 0;
    color: var(--dashboard-muted);
    font-size: 0.95rem;
}

.dashboard-primary-action {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.6rem;
    min-height: 2.9rem;
    padding: 0.7rem 1rem;
    white-space: nowrap;
}

.dashboard-primary-action svg {
    width: 1rem;
    height: 1rem;
}

.dashboard-stock-alert {
    display: flex;
    align-items: center;
    gap: 0.9rem;
    padding: 1rem 1.15rem;
    border: 1px solid #f1d8b8;
    border-radius: 1rem;
    background: #fffaf1;
    color: #684715;
}

.dashboard-stock-alert-icon,
.dashboard-metric-icon,
.dashboard-shortcut-icon {
    display: inline-flex;
    flex: 0 0 auto;
    align-items: center;
    justify-content: center;
}

.dashboard-stock-alert-icon {
    width: 2.5rem;
    height: 2.5rem;
    border-radius: 0.8rem;
    background: #f7e9d1;
}

.dashboard-stock-alert-icon svg {
    width: 1.2rem;
    height: 1.2rem;
}

.dashboard-stock-alert-copy {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 0.15rem;
    min-width: 0;
    font-size: 0.84rem;
}

.dashboard-stock-alert-copy strong {
    font-size: 0.9rem;
}

.dashboard-stock-alert-link {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    color: #684715;
    font-size: 0.82rem;
    font-weight: 700;
    text-decoration: none;
    white-space: nowrap;
}

.dashboard-stock-alert-link svg {
    width: 0.95rem;
    height: 0.95rem;
}

.dashboard-section-heading {
    display: flex;
    align-items: end;
    justify-content: space-between;
    gap: 1rem;
    margin-bottom: 0.9rem;
}

.dashboard-date-filters .card-body {
    display: flex;
    align-items: end;
    gap: 0.85rem;
}

.dashboard-date-filters-copy {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 0.2rem;
    min-width: 13rem;
    padding-bottom: 0.35rem;
}

.dashboard-date-filters-copy strong {
    color: var(--dashboard-ink);
    font-size: 0.88rem;
}

.dashboard-date-filters-copy span {
    color: var(--dashboard-muted);
    font-size: 0.75rem;
}

.dashboard-date-field {
    width: 10.5rem;
}

.dashboard-date-field .form-label {
    margin-bottom: 0.3rem;
    color: var(--dashboard-muted);
    font-size: 0.72rem;
    font-weight: 600;
}

.dashboard-date-submit {
    white-space: nowrap;
}

.dashboard-section-heading h2 {
    margin: 0;
    color: var(--dashboard-ink);
    font-size: 1.2rem;
    font-weight: 700;
    letter-spacing: -0.025em;
}

.dashboard-section-heading p {
    margin: 0.25rem 0 0;
    color: var(--dashboard-muted);
    font-size: 0.82rem;
}

.dashboard-period-badge {
    flex: 0 0 auto;
    padding: 0.35rem 0.65rem;
    border: 1px solid var(--dashboard-border);
    border-radius: 999px;
    background: #fff;
    color: #6f625c;
    font-size: 0.72rem;
    font-weight: 600;
}

.dashboard-insight-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 0.75rem;
}

.dashboard-insight-card {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    min-width: 0;
    padding: 1rem;
    border: 1px solid var(--dashboard-border);
    border-radius: 1rem;
    background: #fff;
}

.dashboard-insight-icon {
    display: inline-flex;
    flex: 0 0 auto;
    align-items: center;
    justify-content: center;
    width: 2.4rem;
    height: 2.4rem;
    border-radius: 0.8rem;
}

.dashboard-insight-icon svg {
    width: 1.1rem;
    height: 1.1rem;
}

.dashboard-insight-copy {
    display: flex;
    flex-direction: column;
    gap: 0.2rem;
    min-width: 0;
}

.dashboard-insight-copy > span {
    color: var(--dashboard-muted);
    font-size: 0.68rem;
    font-weight: 600;
    line-height: 1.35;
}

.dashboard-insight-copy strong {
    overflow-wrap: anywhere;
    color: var(--dashboard-ink);
    font-size: 0.96rem;
    line-height: 1.25;
}

.dashboard-insight-copy small {
    color: #938780;
    font-size: 0.68rem;
    line-height: 1.35;
}

.dashboard-metric-card .card-body {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    min-height: 8.6rem;
    padding: 1.15rem 1.25rem;
}

.dashboard-metric-topline {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 0.75rem;
}

.dashboard-metric-copy {
    min-width: 0;
}

.dashboard-metric-label {
    margin: 0 0 0.4rem;
    color: var(--dashboard-muted);
    font-size: 0.78rem;
    font-weight: 600;
}

.dashboard-metric-value {
    overflow-wrap: anywhere;
    margin: 0;
    color: var(--dashboard-ink);
    font-size: clamp(1.35rem, 1.7vw, 1.75rem);
    font-weight: 700;
    letter-spacing: -0.04em;
    line-height: 1.15;
    font-variant-numeric: tabular-nums;
}

.dashboard-metric-detail {
    margin: 0.9rem 0 0;
    color: #938780;
    font-size: 0.74rem;
}

.dashboard-metric-icon {
    width: 2.65rem;
    height: 2.65rem;
    border-radius: 0.9rem;
}

.dashboard-metric-icon svg {
    width: 1.2rem;
    height: 1.2rem;
}

.is-burgundy {
    background: #f5e8eb;
    color: #78283d;
}

.is-copper {
    background: #f8eee5;
    color: #9c6030;
}

.is-sage {
    background: #e8f1ed;
    color: #467260;
}

.is-amber {
    background: #fbf1dc;
    color: #9a6a17;
}

.is-blue {
    background: #eaf0f8;
    color: #4a6793;
}

.dashboard-shortcut-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 14rem), 1fr));
    gap: 0.75rem;
}

.dashboard-shortcut {
    display: flex;
    align-items: center;
    gap: 0.8rem;
    min-width: 0;
    padding: 0.85rem 1rem;
    border: 1px solid var(--dashboard-border);
    border-radius: 1rem;
    background: #fff;
    color: var(--dashboard-ink);
    text-decoration: none;
    transition: border-color 150ms ease, box-shadow 150ms ease, transform 150ms ease;
}

.dashboard-shortcut:hover {
    transform: translateY(-1px);
    border-color: #d7bec2;
    box-shadow: 0 0.45rem 1.2rem rgba(63, 39, 29, 0.07);
    color: var(--dashboard-ink);
}

.dashboard-shortcut:focus-visible,
.dashboard-stock-alert-link:focus-visible {
    outline: 2px solid #78283d;
    outline-offset: 3px;
}

.dashboard-shortcut-icon {
    width: 2.5rem;
    height: 2.5rem;
    border-radius: 0.8rem;
}

.dashboard-shortcut-icon svg {
    width: 1.1rem;
    height: 1.1rem;
}

.dashboard-shortcut-copy {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 0.15rem;
    min-width: 0;
}

.dashboard-shortcut-copy strong {
    font-size: 0.85rem;
}

.dashboard-shortcut-copy small {
    overflow: hidden;
    color: var(--dashboard-muted);
    font-size: 0.73rem;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.dashboard-shortcut-arrow {
    width: 1rem;
    height: 1rem;
    color: #9d8e86;
}

.dark .dashboard-page {
    --dashboard-ink: #f1e9e3;
    --dashboard-muted: #b6aaa2;
    --dashboard-border: #303541;
}

.dark .dashboard-welcome {
    border-color: var(--dashboard-border);
    background:
        radial-gradient(circle at 95% 0%, rgba(185, 121, 70, 0.12), transparent 13rem),
        linear-gradient(120deg, #1d222d 0%, #222834 100%);
}

.dark .dashboard-welcome h1,
.dark .dashboard-section-heading h2,
.dark .dashboard-metric-value {
    color: var(--dashboard-ink);
}

.dark .dashboard-period-badge,
.dark .dashboard-shortcut,
.dark .dashboard-insight-card {
    border-color: var(--dashboard-border);
    background: #1d222d;
    color: var(--dashboard-ink);
}

.dark .dashboard-date-filters {
    background: #1d222d;
}

.dark .dashboard-date-filters .form-control {
    border-color: #454b59;
    background-color: #252b37;
    color: var(--dashboard-ink);
    color-scheme: dark;
}

.dark .dashboard-insight-copy strong {
    color: var(--dashboard-ink);
}

.dark .dashboard-shortcut:hover {
    border-color: #5b444c;
    color: var(--dashboard-ink);
}

.dark .dashboard-stock-alert {
    border-color: #5d492b;
    background: #30291f;
    color: #f0d7aa;
}

.dark .dashboard-stock-alert-icon {
    background: #463821;
}

.dark .dashboard-stock-alert-link {
    color: #f0d7aa;
}

@media (max-width: 767.98px) {
    .dashboard-welcome {
        align-items: flex-start;
        flex-direction: column;
    }

    .dashboard-primary-action {
        width: 100%;
    }

    .dashboard-date-filters .card-body {
        align-items: stretch;
        flex-wrap: wrap;
    }

    .dashboard-date-filters-copy {
        flex-basis: 100%;
    }

    .dashboard-date-field {
        flex: 1 1 9rem;
        width: auto;
    }

    .dashboard-date-submit {
        width: 100%;
    }

    .dashboard-stock-alert {
        align-items: flex-start;
        flex-wrap: wrap;
    }

    .dashboard-stock-alert-link {
        margin-left: 3.4rem;
    }
}

@media (max-width: 991.98px) {
    .dashboard-insight-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 420px) {
    .dashboard-insight-grid {
        grid-template-columns: 1fr;
    }

    .dashboard-section-heading {
        align-items: flex-start;
    }

    .dashboard-period-badge {
        margin-top: 0.1rem;
    }
}
</style>
