<script setup lang="ts">
import AnalyticsChart from '@/components/pos/AnalyticsChart.vue';
import ReportsPagination from '@/components/ReportsPagination.vue';
import StaticModal from '@/components/pos/StaticModal.vue';
import { usePermission } from '@/composables/usePermission';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ArrowDown, ArrowLeftRight, ArrowUp, Banknote, CalendarDays, ChartNoAxesCombined, CircleAlert, CreditCard, Footprints, History, PackageSearch, Percent, ShoppingBag, Smartphone, Users } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

defineOptions({ inheritAttrs: false });

type Amount = number | string;
type PageLink = { url: string | null; label: string; active: boolean };
type Paginated<T> = { data: T[]; links: PageLink[] };
type DetailedPaginated<T> = Paginated<T> & {
    current_page: number;
    from: number | null;
    last_page: number;
    per_page: number;
    to: number | null;
    total: number;
};
type Payment = { method: 'cash' | 'mpesa' | string; amount: Amount; reference_code: string | null };
type SaleItem = {
    id: number;
    product_name: string;
    sku: string;
    color_name: string;
    eu_size: Amount;
    quantity: number;
    unit_price: Amount;
    line_total: Amount;
};
type SaleRow = {
    id: number;
    receipt_number: string;
    subtotal: Amount;
    discount: Amount;
    discount_reason: string | null;
    tax: Amount;
    total: Amount;
    created_at: string;
    user: { name: string };
    items: SaleItem[];
    payments: Payment[];
};
type DiscountItem = SaleItem & {
    original_price: Amount;
    discount_amount: Amount;
    final_price: Amount;
};
type DiscountSale = {
    id: number;
    receipt_number: string;
    discount: Amount;
    discount_reason: string | null;
    created_at: string;
    cashier: string | null;
    items: DiscountItem[];
};
type Variant = {
    id: number;
    sku: string;
    barcode: string | null;
    product: string;
    category: string;
    subcategory: string | null;
    color: string;
    hex_code: string;
    eu_size: Amount;
    stock_quantity: number;
    reorder_level: number;
    cost_price?: Amount;
    retail_price: Amount;
    cost_value?: Amount;
    retail_value: Amount;
    status: 'out_of_stock' | 'low_stock' | 'in_stock';
};
type ExchangeRow = {
    id: number;
    quantity: number;
    price_adjustment: Amount;
    notes: string | null;
    created_at: string;
    sale_item: { sale: { receipt_number: string } };
    from_variant: { product: { name: string }; color: { name: string }; size: { eu_size: Amount } };
    to_variant: { product: { name: string }; color: { name: string }; size: { eu_size: Amount } };
    user: { name: string };
};
type Movement = {
    id: number;
    movement_type: string;
    quantity_change: number;
    unit_cost?: Amount | null;
    notes: string | null;
    created_at: string;
    product_variant: {
        sku: string;
        product: { name: string };
        color: { name: string };
        size: { eu_size: Amount };
    };
    user: { name: string };
    sale: { receipt_number: string } | null;
};
type PerformanceVariant = {
    variant_id: number;
    product_name: string;
    color_name: string;
    sku: string;
    barcode: string | null;
    eu_size: Amount;
    pairs_sold: number;
    gross_revenue: Amount;
    net_revenue: Amount;
    cost_of_goods_sold: Amount;
    gross_profit: Amount;
    margin_percent: Amount;
};
type CategoryPerformance = {
    category_name: string;
    subcategory_name: string | null;
    pairs_sold: number;
    gross_revenue: Amount;
    net_revenue: Amount;
    cost_of_goods_sold: Amount;
    gross_profit: Amount;
    margin_percent: Amount;
};
type ZRow = {
    day: string;
    cashier?: string;
    transactions: number;
    gross_sales: Amount;
    discounts: Amount;
    net_sales: Amount;
    vat: Amount;
    total: Amount;
    pairs_sold: number;
    cash: Amount;
    mpesa: Amount;
};

const props = withDefaults(defineProps<{
    reportType: 'sales' | 'inventory' | 'performance';
    filters: { from: string; to: string };
    zReport?: { daily: ZRow[]; cashiers: ZRow[] };
    sales?: Paginated<SaleRow>;
    discounts?: Paginated<DiscountSale>;
    exchanges?: Paginated<ExchangeRow>;
    inventory?: {
        variants: DetailedPaginated<Variant>;
        low_stock_count: number;
        out_of_stock_count: number;
        totals: { cost_value?: Amount; retail_value: Amount };
    };
    movements?: DetailedPaginated<Movement>;
    performance?: {
        categories: CategoryPerformance[];
        top_variants: PerformanceVariant[];
        top_sizes: { size_id: number; eu_size: Amount; pairs_sold: number; net_revenue: Amount }[];
        profitability: DetailedPaginated<PerformanceVariant>;
    };
}>(), {
    zReport: () => ({ daily: [], cashiers: [] }),
    sales: () => ({ data: [], links: [] }),
    discounts: () => ({ data: [], links: [] }),
    exchanges: () => ({ data: [], links: [] }),
    inventory: () => ({
        variants: { data: [], links: [], current_page: 1, from: null, last_page: 1, per_page: 15, to: null, total: 0 },
        low_stock_count: 0,
        out_of_stock_count: 0,
        totals: { cost_value: 0, retail_value: 0 },
    }),
    movements: () => ({ data: [], links: [], current_page: 1, from: null, last_page: 1, per_page: 15, to: null, total: 0 }),
    performance: () => ({
        categories: [],
        top_variants: [],
        top_sizes: [],
        profitability: { data: [], links: [], current_page: 1, from: null, last_page: 1, per_page: 15, to: null, total: 0 },
    }),
});

const pageSizeOptions = [15, 25, 50, 100];
const filterForm = useForm({
    from: props.filters.from,
    to: props.filters.to,
    variants_per_page: props.inventory.variants.per_page,
    variants_page: props.inventory.variants.current_page,
    movements_per_page: props.movements.per_page,
    movements_page: props.movements.current_page,
});
const { can } = usePermission();
const selectedSale = ref<SaleRow | null>(null);
const receiptModalOpen = ref(false);
const reportTitle = computed(() => ({
    sales: 'Sales & reconciliation',
    inventory: 'Inventory & movements',
    performance: 'Product performance',
})[props.reportType]);

watch(
    () => props.filters,
    (filters) => {
        filterForm.from = filters.from;
        filterForm.to = filters.to;
    },
);

watch(
    () => ({
        variantsPerPage: props.inventory.variants.per_page,
        variantsPage: props.inventory.variants.current_page,
        movementsPerPage: props.movements.per_page,
        movementsPage: props.movements.current_page,
    }),
    ({ variantsPerPage, variantsPage, movementsPerPage, movementsPage }) => {
        filterForm.variants_per_page = variantsPerPage;
        filterForm.variants_page = variantsPage;
        filterForm.movements_per_page = movementsPerPage;
        filterForm.movements_page = movementsPage;
    },
);

const dailyTotals = computed(() =>
    props.zReport.daily.reduce(
        (totals, row) => ({
            transactions: totals.transactions + row.transactions,
            pairs_sold: totals.pairs_sold + row.pairs_sold,
            gross_sales: totals.gross_sales + Number(row.gross_sales),
            discounts: totals.discounts + Number(row.discounts),
            net_sales: totals.net_sales + Number(row.net_sales),
            vat: totals.vat + Number(row.vat),
            total: totals.total + Number(row.total),
            cash: totals.cash + Number(row.cash),
            mpesa: totals.mpesa + Number(row.mpesa),
        }),
        { transactions: 0, pairs_sold: 0, gross_sales: 0, discounts: 0, net_sales: 0, vat: 0, total: 0, cash: 0, mpesa: 0 },
    ),
);

const categorySummaries = computed(() => {
    const summaries = new Map<string, { category_name: string; pairs_sold: number; net_revenue: number }>();

    props.performance.categories.forEach((row) => {
        const summary = summaries.get(row.category_name) ?? {
            category_name: row.category_name,
            pairs_sold: 0,
            net_revenue: 0,
        };
        summary.pairs_sold += Number(row.pairs_sold);
        summary.net_revenue += Number(row.net_revenue);
        summaries.set(row.category_name, summary);
    });

    return Array.from(summaries.values()).sort((first, second) => second.net_revenue - first.net_revenue);
});

const performanceTotals = computed(() => {
    const totals = props.performance.categories.reduce(
        (totals, row) => ({
            pairs_sold: totals.pairs_sold + Number(row.pairs_sold),
            gross_revenue: totals.gross_revenue + Number(row.gross_revenue),
            net_revenue: totals.net_revenue + Number(row.net_revenue),
            cost_of_goods_sold: totals.cost_of_goods_sold + Number(row.cost_of_goods_sold),
            gross_profit: totals.gross_profit + Number(row.gross_profit),
        }),
        { pairs_sold: 0, gross_revenue: 0, net_revenue: 0, cost_of_goods_sold: 0, gross_profit: 0 },
    );

    return {
        ...totals,
        margin_percent: totals.net_revenue === 0 ? 0 : (totals.gross_profit / totals.net_revenue) * 100,
    };
});

const bestCategory = computed(() => categorySummaries.value[0] ?? null);
const topSizeChartData = computed(() => props.performance.top_sizes.slice(0, 8));
const categoryChartLabels = computed(() => categorySummaries.value.map((category) => category.category_name));
const categoryChartValues = computed(() => categorySummaries.value.map((category) => category.net_revenue));
const topSizeChartLabels = computed(() => topSizeChartData.value.map((size) => `EU ${size.eu_size}`));
const topSizeChartValues = computed(() => topSizeChartData.value.map((size) => Number(size.pairs_sold)));
function applyFilters() {
    if (props.reportType === 'inventory') {
        filterForm.variants_page = 1;
        filterForm.movements_page = 1;
        visitInventoryReport();
        return;
    }

    filterForm.transform((data) => ({ from: data.from, to: data.to }));
    filterForm.get(route(`reports.${props.reportType}`), { preserveState: true, preserveScroll: true, replace: true });
}

function visitInventoryReport() {
    filterForm.transform((data) => ({
        from: data.from,
        to: data.to,
        variants_per_page: data.variants_per_page,
        variants_page: data.variants_page,
        movements_per_page: data.movements_per_page,
        movements_page: data.movements_page,
    }));
    filterForm.get(route('reports.inventory'), { preserveState: true, preserveScroll: true, replace: true });
}

function changePageSize(table: 'variants' | 'movements') {
    if (table === 'variants') {
        filterForm.variants_page = 1;
    } else {
        filterForm.movements_page = 1;
    }

    visitInventoryReport();
}

function money(amount: Amount | null): string {
    return new Intl.NumberFormat('en-KE', {
        style: 'currency',
        currency: 'KES',
        minimumFractionDigits: 2,
    }).format(Number(amount ?? 0));
}

function count(amount: number): string {
    return new Intl.NumberFormat('en-KE').format(amount);
}

function dateTime(value: string): string {
    return new Date(value).toLocaleString();
}

function paymentLabel(payments: Payment[]): string {
    if (payments.length > 1) return 'Split';
    return payments[0]?.method === 'mpesa' ? 'M-Pesa' : 'Cash';
}

function inspectReceipt(sale: SaleRow) {
    selectedSale.value = sale;
    receiptModalOpen.value = true;
}

function variantStatus(variant: Variant): string {
    if (variant.status === 'out_of_stock') return 'Out of stock';
    return variant.status === 'low_stock' ? 'Low stock' : 'In stock';
}
</script>

<template>
    <Head :title="reportTitle" />
    <AppLayout>
        <div class="container-fluid py-4" :class="{ 'sales-report': reportType === 'sales', 'inventory-report-page': reportType === 'inventory', 'performance-report-page': reportType === 'performance' }">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4" :class="{ 'sales-report-header': reportType === 'sales', 'inventory-report-header': reportType === 'inventory', 'performance-report-header': reportType === 'performance' }">
                <div>
                    <p class="text-uppercase text-secondary small fw-semibold mb-1">Store insights</p>
                    <h1 class="h3 mb-0">{{ reportTitle }}</h1>
                    <p v-if="reportType === 'sales'" class="sales-report-intro mb-0">Reconcile daily sales, payment methods, discounts, and exchanges.</p>
                    <p v-else-if="reportType === 'inventory'" class="inventory-report-intro mb-0">Review current stock value, stock health, and movements for the selected period.</p>
                    <p v-else-if="reportType === 'performance'" class="performance-report-intro mb-0">See which categories, styles, and sizes drive sales and profit.</p>
                </div>
                <form class="row g-2 align-items-end" :class="{ 'sales-report-date-filters': reportType === 'sales', 'inventory-report-date-filters': reportType === 'inventory', 'performance-report-date-filters': reportType === 'performance' }" @submit.prevent="applyFilters">
                    <div class="col-auto">
                        <label class="form-label small mb-1" for="reports-from">From</label>
                        <input id="reports-from" v-model="filterForm.from" type="date" class="form-control" :class="filterForm.errors.from ? 'is-invalid error-field' : ''" />
                        <div v-if="filterForm.errors.from" class="invalid-feedback">{{ filterForm.errors.from }}</div>
                    </div>
                    <div class="col-auto">
                        <label class="form-label small mb-1" for="reports-to">To</label>
                        <input id="reports-to" v-model="filterForm.to" type="date" class="form-control" :class="filterForm.errors.to ? 'is-invalid error-field' : ''" />
                        <div v-if="filterForm.errors.to" class="invalid-feedback">{{ filterForm.errors.to }}</div>
                    </div>
                    <div class="col-auto">
                        <button class="btn btn-primary" type="submit" :disabled="filterForm.processing">
                            {{ filterForm.processing ? 'Updating...' : 'Apply dates' }}
                        </button>
                    </div>
                </form>
            </div>

            <div class="card border-0 shadow-sm mb-4" :class="{ 'sales-report-period': reportType === 'sales', 'inventory-report-period': reportType === 'inventory', 'performance-report-period': reportType === 'performance' }">
                <div class="card-body">
                    <span v-if="reportType === 'sales'" class="sales-period-icon" aria-hidden="true"><CalendarDays :size="19" /></span>
                    <span v-else-if="reportType === 'inventory'" class="inventory-period-icon" aria-hidden="true"><CalendarDays :size="19" /></span>
                    <span v-else-if="reportType === 'performance'" class="performance-period-icon" aria-hidden="true"><CalendarDays :size="19" /></span>
                    <div>
                        <div class="fw-semibold">Report period</div>
                        <div class="text-secondary small">{{ filters.from }} through {{ filters.to }}</div>
                    </div>
                </div>
            </div>

            <section v-if="reportType === 'sales'">
                <nav class="sales-section-jump mb-4" aria-label="Sales report sections">
                    <a href="#sales-daily">Daily summary</a>
                    <a href="#sales-cashiers">Cashier summary</a>
                    <a href="#sales-payments">Sales & payments</a>
                    <a href="#sales-discounts">Discounts</a>
                    <a href="#sales-exchanges">Exchanges</a>
                </nav>

                <section class="row g-3 mb-4 sales-summary" aria-label="Sales summary">
                    <div class="col-sm-6 col-xl-3">
                        <article class="sales-metric-card">
                            <span class="sales-metric-icon is-plum"><ChartNoAxesCombined :size="19" aria-hidden="true" /></span>
                            <div class="sales-metric-copy">
                                <span>Net sales</span>
                                <strong>{{ money(dailyTotals.net_sales) }}</strong>
                                <small>After discounts, before VAT</small>
                            </div>
                        </article>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <article class="sales-metric-card">
                            <span class="sales-metric-icon is-copper"><ShoppingBag :size="19" aria-hidden="true" /></span>
                            <div class="sales-metric-copy">
                                <span>Transactions / pairs</span>
                                <strong>{{ dailyTotals.transactions }} <small>/ {{ dailyTotals.pairs_sold }}</small></strong>
                                <small>Completed sales in this period</small>
                            </div>
                        </article>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <article class="sales-metric-card">
                            <span class="sales-metric-icon is-cash"><Banknote :size="19" aria-hidden="true" /></span>
                            <div class="sales-metric-copy">
                                <span>Cash collected</span>
                                <strong>{{ money(dailyTotals.cash) }}</strong>
                                <small>Cash tender received</small>
                            </div>
                        </article>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <article class="sales-metric-card">
                            <span class="sales-metric-icon is-mpesa"><Smartphone :size="19" aria-hidden="true" /></span>
                            <div class="sales-metric-copy">
                                <span>M-Pesa collected</span>
                                <strong>{{ money(dailyTotals.mpesa) }}</strong>
                                <small>Mobile money received</small>
                            </div>
                        </article>
                    </div>
                </section>

                <section id="sales-daily" class="card border-0 shadow-sm mb-4 sales-report-section" aria-labelledby="sales-daily-heading">
                    <div class="card-header sales-report-section-header">
                        <div class="sales-section-title">
                            <span class="sales-section-icon is-plum"><ChartNoAxesCombined :size="18" aria-hidden="true" /></span>
                            <div>
                                <h2 id="sales-daily-heading">Daily sales & reconciliation</h2>
                                <p>Compare gross sales, discounts, VAT, and collected payments by day.</p>
                            </div>
                        </div>
                        <span class="sales-section-count">{{ zReport.daily.length }} {{ zReport.daily.length === 1 ? 'day' : 'days' }}</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 sales-report-table sales-daily-table">
                            <thead><tr><th>Date</th><th>Transactions</th><th>Pairs</th><th>Gross</th><th>Discounts</th><th>Net sales</th><th>VAT</th><th>Cash</th><th>M-Pesa</th><th>Total</th></tr></thead>
                            <tbody>
                                <tr v-for="row in zReport.daily" :key="row.day">
                                    <td>{{ row.day }}</td><td class="text-center">{{ row.transactions }}</td><td class="text-center">{{ row.pairs_sold }}</td><td class="text-end">{{ money(row.gross_sales) }}</td><td class="text-end">{{ money(row.discounts) }}</td><td class="text-end">{{ money(row.net_sales) }}</td><td class="text-end">{{ money(row.vat) }}</td><td class="text-end">{{ money(row.cash) }}</td><td class="text-end">{{ money(row.mpesa) }}</td><td class="text-end fw-semibold">{{ money(row.total) }}</td>
                                </tr>
                                <tr v-if="!zReport.daily.length"><td colspan="10" class="sales-report-empty">No completed sales in this date range.</td></tr>
                            </tbody>
                            <tfoot v-if="zReport.daily.length" class="table-light fw-semibold">
                                <tr><td>Period total</td><td class="text-center">{{ dailyTotals.transactions }}</td><td class="text-center">{{ dailyTotals.pairs_sold }}</td><td class="text-end">{{ money(dailyTotals.gross_sales) }}</td><td class="text-end">{{ money(dailyTotals.discounts) }}</td><td class="text-end">{{ money(dailyTotals.net_sales) }}</td><td class="text-end">{{ money(dailyTotals.vat) }}</td><td class="text-end">{{ money(dailyTotals.cash) }}</td><td class="text-end">{{ money(dailyTotals.mpesa) }}</td><td class="text-end">{{ money(dailyTotals.total) }}</td></tr>
                            </tfoot>
                        </table>
                    </div>
                </section>

                <section id="sales-cashiers" class="card border-0 shadow-sm mb-4 sales-report-section" aria-labelledby="sales-cashiers-heading">
                    <div class="card-header sales-report-section-header">
                        <div class="sales-section-title">
                            <span class="sales-section-icon is-copper"><Users :size="18" aria-hidden="true" /></span>
                            <div>
                                <h2 id="sales-cashiers-heading">Daily cashier summary</h2>
                                <p>Review transaction and tender totals by staff member and date.</p>
                            </div>
                        </div>
                        <span class="sales-section-count">{{ zReport.cashiers.length }} {{ zReport.cashiers.length === 1 ? 'summary' : 'summaries' }}</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 sales-report-table sales-cashier-table">
                            <thead><tr><th>Date</th><th>Cashier</th><th>Transactions</th><th>Pairs</th><th>Gross</th><th>Discounts</th><th>Net sales</th><th>VAT</th><th>Cash</th><th>M-Pesa</th></tr></thead>
                            <tbody>
                                <tr v-for="(row, index) in zReport.cashiers" :key="`${row.day}-${row.cashier}-${index}`">
                                    <td>{{ row.day }}</td><td class="fw-semibold">{{ row.cashier }}</td><td class="text-center">{{ row.transactions }}</td><td class="text-center">{{ row.pairs_sold }}</td><td class="text-end">{{ money(row.gross_sales) }}</td><td class="text-end">{{ money(row.discounts) }}</td><td class="text-end">{{ money(row.net_sales) }}</td><td class="text-end">{{ money(row.vat) }}</td><td class="text-end">{{ money(row.cash) }}</td><td class="text-end">{{ money(row.mpesa) }}</td>
                                </tr>
                                <tr v-if="!zReport.cashiers.length"><td colspan="10" class="sales-report-empty">No cashier totals to show.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section id="sales-payments" class="card border-0 shadow-sm mb-4 sales-report-section" aria-labelledby="sales-payments-heading">
                    <div class="card-header sales-report-section-header">
                        <div class="sales-section-title">
                            <span class="sales-section-icon is-mpesa"><CreditCard :size="18" aria-hidden="true" /></span>
                            <div>
                                <h2 id="sales-payments-heading">Sales & payment methods</h2>
                                <p>Inspect each completed receipt and its cash or M-Pesa tender breakdown.</p>
                            </div>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 sales-report-table sales-payments-table">
                            <thead><tr><th>Receipt</th><th>Date</th><th>Cashier</th><th>Payment</th><th>Cash</th><th>M-Pesa</th><th>Reference</th><th>Total</th><th /></tr></thead>
                            <tbody>
                                <tr v-for="sale in sales.data" :key="sale.id">
                                    <td class="fw-semibold">{{ sale.receipt_number }}</td><td>{{ dateTime(sale.created_at) }}</td><td>{{ sale.user.name }}</td>
                                    <td><span class="badge sales-payment-badge" :class="`is-${paymentLabel(sale.payments).toLowerCase().replaceAll(' ', '-')}`">{{ paymentLabel(sale.payments) }}</span></td>
                                    <td class="text-end">{{ money(sale.payments.filter((payment) => payment.method === 'cash').reduce((total, payment) => total + Number(payment.amount), 0)) }}</td>
                                    <td class="text-end">{{ money(sale.payments.filter((payment) => payment.method === 'mpesa').reduce((total, payment) => total + Number(payment.amount), 0)) }}</td>
                                    <td>{{ sale.payments.filter((payment) => payment.reference_code).map((payment) => payment.reference_code).join(', ') || '—' }}</td>
                                    <td class="text-end fw-semibold">{{ money(sale.total) }}</td><td><button type="button" class="btn btn-sm btn-outline-primary" @click="inspectReceipt(sale)">Receipt</button></td>
                                </tr>
                                <tr v-if="!sales.data.length"><td colspan="9" class="sales-report-empty">No sales to show for this period.</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="card-body"><ReportsPagination :links="sales.links" /></div>
                </section>

                <section id="sales-discounts" class="card border-0 shadow-sm mb-4 sales-report-section" aria-labelledby="sales-discounts-heading">
                    <div class="card-header sales-report-section-header">
                        <div class="sales-section-title">
                            <span class="sales-section-icon is-discount"><Percent :size="18" aria-hidden="true" /></span>
                            <div>
                                <h2 id="sales-discounts-heading">Discounts by sale item</h2>
                                <p>Discounts are apportioned across items to show each final selling price.</p>
                            </div>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 sales-report-table sales-discounts-table">
                            <thead><tr><th>Receipt / date</th><th>Cashier</th><th>Item</th><th>Original price</th><th>Discount</th><th>Final price</th><th>Reason / notes</th></tr></thead>
                            <tbody>
                                <template v-for="sale in discounts.data" :key="sale.id">
                                    <tr v-for="item in sale.items" :key="`${sale.id}-${item.id}`">
                                        <td>{{ sale.receipt_number }}<small class="d-block text-secondary">{{ dateTime(sale.created_at) }}</small></td>
                                        <td>{{ sale.cashier || '—' }}</td>
                                        <td>{{ item.product_name }}<small class="d-block text-secondary">{{ item.color_name }} · EU {{ item.eu_size }} · {{ item.sku }} · Qty {{ item.quantity }}</small></td>
                                        <td class="text-end">{{ money(item.original_price) }}</td><td class="text-end text-danger">{{ money(item.discount_amount) }}</td><td class="text-end fw-semibold">{{ money(item.final_price) }}</td><td>{{ sale.discount_reason || '—' }}</td>
                                    </tr>
                                </template>
                                <tr v-if="!discounts.data.length"><td colspan="7" class="sales-report-empty">No discounted sales in this period.</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="card-body"><ReportsPagination :links="discounts.links" /></div>
                </section>

                <section id="sales-exchanges" class="card border-0 shadow-sm sales-report-section" aria-labelledby="sales-exchanges-heading">
                    <div class="card-header sales-report-section-header">
                        <div class="sales-section-title">
                            <span class="sales-section-icon is-exchange"><ArrowLeftRight :size="18" aria-hidden="true" /></span>
                            <div>
                                <h2 id="sales-exchanges-heading">Size exchanges</h2>
                                <p>Track returned and replacement variants, including any price adjustment.</p>
                            </div>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 sales-report-table sales-exchanges-table">
                            <thead><tr><th>Date</th><th>Receipt</th><th>Returned variant</th><th>Replacement variant</th><th>Pairs</th><th>Adjustment</th><th>Cashier</th><th>Notes</th></tr></thead>
                            <tbody>
                                <tr v-for="exchange in exchanges.data" :key="exchange.id">
                                    <td>{{ dateTime(exchange.created_at) }}</td><td>{{ exchange.sale_item.sale.receipt_number }}</td>
                                    <td>{{ exchange.from_variant.product.name }} · {{ exchange.from_variant.color.name }} · EU {{ exchange.from_variant.size.eu_size }}</td>
                                    <td>{{ exchange.to_variant.product.name }} · {{ exchange.to_variant.color.name }} · EU {{ exchange.to_variant.size.eu_size }}</td>
                                    <td class="text-center">{{ exchange.quantity }}</td><td class="text-end" :class="Number(exchange.price_adjustment) < 0 ? 'text-danger' : 'text-success'">{{ money(exchange.price_adjustment) }}</td><td>{{ exchange.user.name }}</td><td>{{ exchange.notes || '—' }}</td>
                                </tr>
                                <tr v-if="!exchanges.data.length"><td colspan="8" class="sales-report-empty">No size exchanges in this period.</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="card-body"><ReportsPagination :links="exchanges.links" /></div>
                </section>
            </section>

            <section v-else-if="reportType === 'inventory'" class="inventory-report">
                <section class="row g-3 mb-4 inventory-report-metrics" aria-label="Inventory summary">
                    <div v-if="can('reports.profit')" class="col-sm-6 col-xl-3">
                        <article class="inventory-report-metric">
                            <span class="inventory-report-metric-icon is-plum"><PackageSearch :size="19" aria-hidden="true" /></span>
                            <div><span>Current cost value</span><strong>{{ money(inventory.totals.cost_value ?? 0) }}</strong><small>Based on stock on hand</small></div>
                        </article>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <article class="inventory-report-metric">
                            <span class="inventory-report-metric-icon is-copper"><Footprints :size="19" aria-hidden="true" /></span>
                            <div><span>Current retail value</span><strong>{{ money(inventory.totals.retail_value) }}</strong><small>Potential value at retail price</small></div>
                        </article>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <article class="inventory-report-metric">
                            <span class="inventory-report-metric-icon is-warning"><CircleAlert :size="19" aria-hidden="true" /></span>
                            <div><span>Low-stock variants</span><strong>{{ inventory.low_stock_count }}</strong><small>At or below reorder level</small></div>
                        </article>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <article class="inventory-report-metric">
                            <span class="inventory-report-metric-icon is-danger"><CircleAlert :size="19" aria-hidden="true" /></span>
                            <div><span>Out-of-stock variants</span><strong>{{ inventory.out_of_stock_count }}</strong><small>Variants with no pairs left</small></div>
                        </article>
                    </div>
                </section>

                <section class="card inventory-report-panel mb-4" aria-labelledby="inventory-valuation-heading">
                    <div class="inventory-report-panel-header">
                        <div class="inventory-report-panel-title">
                            <span class="inventory-report-panel-icon is-plum"><PackageSearch :size="18" aria-hidden="true" /></span>
                            <div>
                                <h2 id="inventory-valuation-heading">Current stock valuation</h2>
                                <p>Current on-hand inventory and estimated stock value.</p>
                            </div>
                        </div>
                        <div class="inventory-report-result-count">
                            <strong>{{ inventory.variants.from ?? 0 }}-{{ inventory.variants.to ?? 0 }}</strong>
                            <span>of {{ inventory.variants.total }} variants</span>
                        </div>
                    </div>
                    <div class="inventory-report-toolbar">
                        <p class="inventory-report-mobile-hint">Swipe horizontally to review all valuation details.</p>
                        <label class="inventory-report-page-size">
                            Records per page
                            <select
                                v-model.number="filterForm.variants_per_page"
                                class="form-select form-select-sm"
                                aria-label="Stock valuation records per page"
                                @change="changePageSize('variants')"
                            >
                                <option v-for="pageSize in pageSizeOptions" :key="pageSize" :value="pageSize">{{ pageSize }}</option>
                            </select>
                        </label>
                    </div>
                    <div class="table-responsive inventory-report-table-wrap">
                        <table class="table align-middle inventory-report-table inventory-valuation-table mb-0">
                            <caption class="visually-hidden">Current stock valuation by product variant</caption>
                            <thead>
                                <tr>
                                    <th scope="col" class="text-center" aria-label="Row number">#</th>
                                    <th scope="col">Product / category</th>
                                    <th scope="col">Color</th>
                                    <th scope="col">EU size</th>
                                    <th scope="col">SKU / barcode</th>
                                    <th scope="col">Stock</th>
                                    <th scope="col">Reorder</th>
                                    <th scope="col">Status</th>
                                    <th v-if="can('reports.profit')" scope="col">Unit cost</th>
                                    <th scope="col">Unit retail</th>
                                    <th v-if="can('reports.profit')" scope="col">Cost value</th>
                                    <th scope="col">Retail value</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(variant, index) in inventory.variants.data" :key="variant.id">
                                    <td class="text-center text-secondary">{{ (inventory.variants.from ?? 1) + index }}</td>
                                    <td class="inventory-report-product">
                                        <strong>{{ variant.product }}</strong>
                                        <small>{{ variant.category }}<span v-if="variant.subcategory"> / {{ variant.subcategory }}</span></small>
                                    </td>
                                    <td><span class="inventory-report-color"><span :style="{ backgroundColor: variant.hex_code }" aria-hidden="true" />{{ variant.color }}</span></td>
                                    <td><span class="inventory-report-size">EU {{ variant.eu_size }}</span></td>
                                    <td class="inventory-report-code"><code>{{ variant.sku }}</code><small>{{ variant.barcode || 'No barcode' }}</small></td>
                                    <td>{{ variant.stock_quantity }} <small class="inventory-report-unit">pairs</small></td>
                                    <td>{{ variant.reorder_level }} <small class="inventory-report-unit">pairs</small></td>
                                    <td><span class="inventory-report-status" :class="`is-${variant.status.replaceAll('_', '-')}`">{{ variantStatus(variant) }}</span></td>
                                    <td v-if="can('reports.profit')" class="text-end">{{ money(variant.cost_price ?? 0) }}</td>
                                    <td class="text-end">{{ money(variant.retail_price) }}</td>
                                    <td v-if="can('reports.profit')" class="text-end">{{ money(variant.cost_value ?? 0) }}</td>
                                    <td class="text-end fw-semibold">{{ money(variant.retail_value) }}</td>
                                </tr>
                                <tr v-if="inventory.variants.data.length === 0">
                                    <td :colspan="can('reports.profit') ? 12 : 10">
                                        <div class="inventory-report-empty">
                                            <span><PackageSearch :size="19" aria-hidden="true" /></span>
                                            <strong>No product variants to show</strong>
                                            <small>Product variants will appear here once they are added to the catalogue.</small>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="inventory-report-pagination">
                        <span>Showing {{ inventory.variants.from ?? 0 }}-{{ inventory.variants.to ?? 0 }} of {{ inventory.variants.total }} variants</span>
                        <ReportsPagination :links="inventory.variants.links" aria-label="Stock valuation pages" />
                    </div>
                </section>

                <section class="card inventory-report-panel" aria-labelledby="inventory-movements-heading">
                    <div class="inventory-report-panel-header">
                        <div class="inventory-report-panel-title">
                            <span class="inventory-report-panel-icon is-history"><History :size="18" aria-hidden="true" /></span>
                            <div>
                                <h2 id="inventory-movements-heading">Stock movement history</h2>
                                <p>Deliveries and inventory changes within the selected date range.</p>
                            </div>
                        </div>
                        <div class="inventory-report-result-count">
                            <strong>{{ movements.from ?? 0 }}-{{ movements.to ?? 0 }}</strong>
                            <span>of {{ movements.total }} movements</span>
                        </div>
                    </div>
                    <div class="inventory-report-toolbar">
                        <p class="inventory-report-mobile-hint">Swipe horizontally to review all movement details.</p>
                        <label class="inventory-report-page-size">
                            Records per page
                            <select
                                v-model.number="filterForm.movements_per_page"
                                class="form-select form-select-sm"
                                aria-label="Stock movements per page"
                                @change="changePageSize('movements')"
                            >
                                <option v-for="pageSize in pageSizeOptions" :key="pageSize" :value="pageSize">{{ pageSize }}</option>
                            </select>
                        </label>
                    </div>
                    <div class="table-responsive inventory-report-table-wrap">
                        <table class="table align-middle inventory-report-table inventory-movements-table mb-0">
                            <caption class="visually-hidden">Inventory movements during the selected report period</caption>
                            <thead>
                                <tr>
                                    <th scope="col" class="text-center" aria-label="Row number">#</th>
                                    <th scope="col">Date and time</th>
                                    <th scope="col">Movement</th>
                                    <th scope="col">Product / variant</th>
                                    <th scope="col">Quantity change</th>
                                    <th v-if="can('reports.profit')" scope="col">Unit cost</th>
                                    <th scope="col">Receipt</th>
                                    <th scope="col">Staff</th>
                                    <th scope="col">Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(movement, index) in movements.data" :key="movement.id">
                                    <td class="text-center text-secondary">{{ (movements.from ?? 1) + index }}</td>
                                    <td>{{ dateTime(movement.created_at) }}</td>
                                    <td><span class="inventory-report-movement-type">{{ movement.movement_type.replaceAll('_', ' ') }}</span></td>
                                    <td class="inventory-report-product">
                                        <strong>{{ movement.product_variant.product.name }} · {{ movement.product_variant.color.name }} · EU {{ movement.product_variant.size.eu_size }}</strong>
                                        <small>{{ movement.product_variant.sku }}</small>
                                    </td>
                                    <td>
                                        <span class="inventory-report-change" :class="movement.quantity_change > 0 ? 'is-incoming' : 'is-outgoing'">
                                            <ArrowUp v-if="movement.quantity_change > 0" :size="14" aria-hidden="true" />
                                            <ArrowDown v-else :size="14" aria-hidden="true" />
                                            {{ movement.quantity_change > 0 ? '+' : '' }}{{ movement.quantity_change }}
                                        </span>
                                    </td>
                                    <td v-if="can('reports.profit')" class="text-end">{{ movement.unit_cost ? money(movement.unit_cost) : '—' }}</td>
                                    <td>{{ movement.sale?.receipt_number || '—' }}</td>
                                    <td>{{ movement.user.name }}</td>
                                    <td class="inventory-report-notes">{{ movement.notes || '—' }}</td>
                                </tr>
                                <tr v-if="movements.data.length === 0">
                                    <td :colspan="can('reports.profit') ? 9 : 8">
                                        <div class="inventory-report-empty">
                                            <span><History :size="19" aria-hidden="true" /></span>
                                            <strong>No stock movements in this date range</strong>
                                            <small>Recorded deliveries and stock changes will appear here.</small>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="inventory-report-pagination">
                        <span>Showing {{ movements.from ?? 0 }}-{{ movements.to ?? 0 }} of {{ movements.total }} movements</span>
                        <ReportsPagination :links="movements.links" aria-label="Stock movement pages" />
                    </div>
                </section>
            </section>

            <section v-else-if="reportType === 'performance'" class="performance-report">
                <nav class="performance-section-jump mb-4" aria-label="Performance report sections">
                    <a href="#performance-trends">Sales trends</a>
                    <a href="#performance-categories">Category breakdown</a>
                    <a href="#performance-rankings">Top sellers</a>
                    <a href="#performance-profitability">Profitability</a>
                </nav>

                <section class="row g-3 mb-4 performance-summary" aria-label="Performance summary">
                    <div class="col-sm-6 col-xl-3">
                        <article class="performance-metric">
                            <span class="performance-metric-icon is-plum"><ChartNoAxesCombined :size="19" aria-hidden="true" /></span>
                            <div><span>Net revenue</span><strong>{{ money(performanceTotals.net_revenue) }}</strong><small>After discounts, before VAT</small></div>
                        </article>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <article class="performance-metric">
                            <span class="performance-metric-icon is-copper"><Footprints :size="19" aria-hidden="true" /></span>
                            <div><span>Pairs sold</span><strong>{{ count(performanceTotals.pairs_sold) }}</strong><small>Across {{ categorySummaries.length }} {{ categorySummaries.length === 1 ? 'category' : 'categories' }}</small></div>
                        </article>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <article class="performance-metric">
                            <span class="performance-metric-icon is-blue"><PackageSearch :size="19" aria-hidden="true" /></span>
                            <div><span>Leading category</span><strong class="performance-metric-category">{{ bestCategory?.category_name ?? 'No sales yet' }}</strong><small>{{ bestCategory ? `${money(bestCategory.net_revenue)} net revenue` : 'No category activity for this period' }}</small></div>
                        </article>
                    </div>
                    <div v-if="can('reports.profit')" class="col-sm-6 col-xl-3">
                        <article class="performance-metric">
                            <span class="performance-metric-icon is-sage"><Percent :size="19" aria-hidden="true" /></span>
                            <div><span>Gross profit</span><strong>{{ money(performanceTotals.gross_profit) }}</strong><small>{{ Number(performanceTotals.margin_percent).toFixed(1) }}% weighted margin</small></div>
                        </article>
                    </div>
                </section>

                <section id="performance-trends" class="row g-3 mb-4 performance-chart-grid" aria-label="Sales performance charts">
                    <div class="col-12 col-xl-7">
                        <AnalyticsChart
                            title="Net revenue by category"
                            description="Category totals for the selected report period."
                            empty-message="No category revenue to chart for this period."
                            type="doughnut"
                            :labels="categoryChartLabels"
                            :values="categoryChartValues"
                            dataset-label="Net revenue (KES)"
                        />
                    </div>
                    <div class="col-12 col-xl-5">
                        <AnalyticsChart
                            title="Pairs sold by size"
                            description="Top eight EU sizes ranked by pairs sold."
                            empty-message="No size sales to chart for this period."
                            type="bar"
                            :labels="topSizeChartLabels"
                            :values="topSizeChartValues"
                            dataset-label="Pairs sold"
                        />
                    </div>
                </section>

                <section id="performance-categories" class="card performance-report-panel mb-4" aria-labelledby="performance-categories-heading">
                    <div class="performance-panel-header">
                        <div class="performance-panel-title">
                            <span class="performance-panel-icon is-plum"><ChartNoAxesCombined :size="18" aria-hidden="true" /></span>
                            <div>
                                <h2 id="performance-categories-heading">Category & subcategory performance</h2>
                                <p>Compare sales volume, revenue, and profitability across your catalogue.</p>
                            </div>
                        </div>
                        <span class="performance-panel-count">{{ performance.categories.length }} {{ performance.categories.length === 1 ? 'result' : 'results' }}</span>
                    </div>
                    <div class="table-responsive performance-table-wrap">
                        <table class="table align-middle performance-table performance-category-table mb-0">
                            <caption class="visually-hidden">Sales by product category and subcategory</caption>
                            <thead>
                                <tr>
                                    <th scope="col" class="text-center" aria-label="Row number">#</th>
                                    <th scope="col">Category</th>
                                    <th scope="col">Subcategory</th>
                                    <th scope="col" class="text-center">Pairs</th>
                                    <th scope="col" class="text-end">Gross revenue</th>
                                    <th scope="col" class="text-end">Net revenue</th>
                                    <th v-if="can('reports.profit')" scope="col" class="text-end">Cost of goods</th>
                                    <th v-if="can('reports.profit')" scope="col" class="text-end">Gross profit</th>
                                    <th v-if="can('reports.profit')" scope="col" class="text-end">Margin</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(row, index) in performance.categories" :key="`${row.category_name}-${row.subcategory_name}-${index}`">
                                    <td class="text-center text-secondary">{{ index + 1 }}</td>
                                    <td class="fw-semibold">{{ row.category_name }}</td>
                                    <td>{{ row.subcategory_name || '—' }}</td>
                                    <td class="text-center">{{ count(row.pairs_sold) }}</td>
                                    <td class="text-end">{{ money(row.gross_revenue) }}</td>
                                    <td class="text-end performance-revenue-cell">
                                        <strong>{{ money(row.net_revenue) }}</strong>
                                    </td>
                                    <td v-if="can('reports.profit')" class="text-end">{{ money(row.cost_of_goods_sold) }}</td>
                                    <td v-if="can('reports.profit')" class="text-end" :class="Number(row.gross_profit) >= 0 ? 'text-success' : 'text-danger'">{{ money(row.gross_profit) }}</td>
                                    <td v-if="can('reports.profit')" class="text-end">{{ Number(row.margin_percent).toFixed(1) }}%</td>
                                </tr>
                                <tr v-if="!performance.categories.length">
                                    <td :colspan="can('reports.profit') ? 9 : 6">
                                        <div class="performance-empty-state">
                                            <span><ChartNoAxesCombined :size="19" aria-hidden="true" /></span>
                                            <strong>No sales performance data</strong>
                                            <small>Completed sales by category will appear for this date range.</small>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section id="performance-rankings" class="row g-3 mb-4 performance-rankings" aria-label="Top-selling products and sizes">
                    <div class="col-12 col-xl-7">
                        <section class="card performance-report-panel h-100" aria-labelledby="performance-variants-heading">
                            <div class="performance-panel-header">
                                <div class="performance-panel-title">
                                    <span class="performance-panel-icon is-copper"><Footprints :size="18" aria-hidden="true" /></span>
                                    <div>
                                        <h2 id="performance-variants-heading">Top-selling variants</h2>
                                        <p>Best performers ranked by pairs sold.</p>
                                    </div>
                                </div>
                                <span class="performance-panel-count">Top {{ performance.top_variants.length }}</span>
                            </div>
                            <div class="table-responsive performance-table-wrap">
                                <table class="table align-middle performance-table performance-ranking-table mb-0">
                                    <caption class="visually-hidden">Top-selling shoe variants</caption>
                                    <thead><tr><th scope="col">#</th><th scope="col">Variant</th><th scope="col">Pairs sold</th><th scope="col" class="text-end">Net revenue</th></tr></thead>
                                    <tbody>
                                        <tr v-for="(variant, index) in performance.top_variants" :key="variant.variant_id">
                                            <td><span class="performance-rank-number">{{ String(index + 1).padStart(2, '0') }}</span></td>
                                            <td class="performance-product-cell"><strong>{{ variant.product_name }} · {{ variant.color_name }} · EU {{ variant.eu_size }}</strong><small>{{ variant.sku }}</small></td>
                                            <td class="performance-volume-cell">
                                                <strong>{{ count(variant.pairs_sold) }}</strong>
                                            </td>
                                            <td class="text-end fw-semibold">{{ money(variant.net_revenue) }}</td>
                                        </tr>
                                        <tr v-if="!performance.top_variants.length">
                                            <td colspan="4"><div class="performance-empty-state"><strong>No variants to rank</strong><small>Variant rankings appear after completed sales.</small></div></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </div>
                    <div class="col-12 col-xl-5">
                        <section class="card performance-report-panel h-100" aria-labelledby="performance-sizes-heading">
                            <div class="performance-panel-header">
                                <div class="performance-panel-title">
                                    <span class="performance-panel-icon is-blue"><Footprints :size="18" aria-hidden="true" /></span>
                                    <div>
                                        <h2 id="performance-sizes-heading">Top-selling EU sizes</h2>
                                        <p>Demand ranked by pairs sold.</p>
                                    </div>
                                </div>
                                <span class="performance-panel-count">{{ performance.top_sizes.length }} sizes</span>
                            </div>
                            <div class="table-responsive performance-table-wrap">
                                <table class="table align-middle performance-table performance-ranking-table mb-0">
                                    <caption class="visually-hidden">Top-selling shoe sizes</caption>
                                    <thead><tr><th scope="col">#</th><th scope="col">Size</th><th scope="col">Pairs sold</th><th scope="col" class="text-end">Net revenue</th></tr></thead>
                                    <tbody>
                                        <tr v-for="(size, index) in performance.top_sizes" :key="size.size_id">
                                            <td><span class="performance-rank-number">{{ String(index + 1).padStart(2, '0') }}</span></td>
                                            <td><span class="performance-size-pill">EU {{ size.eu_size }}</span></td>
                                            <td class="performance-volume-cell">
                                                <strong>{{ count(size.pairs_sold) }}</strong>
                                            </td>
                                            <td class="text-end fw-semibold">{{ money(size.net_revenue) }}</td>
                                        </tr>
                                        <tr v-if="!performance.top_sizes.length">
                                            <td colspan="4"><div class="performance-empty-state"><strong>No sizes to rank</strong><small>Size rankings appear after completed sales.</small></div></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </div>
                </section>

                <section v-if="can('reports.profit')" id="performance-profitability" class="card performance-report-panel" aria-labelledby="performance-profitability-heading">
                    <div class="performance-panel-header">
                        <div class="performance-panel-title">
                            <span class="performance-panel-icon is-sage"><Percent :size="18" aria-hidden="true" /></span>
                            <div>
                                <h2 id="performance-profitability-heading">Profit & margin by variant</h2>
                                <p>Legacy items use current variant cost when no checkout cost snapshot exists.</p>
                            </div>
                        </div>
                        <span class="performance-panel-count">{{ performance.profitability.total }} variants</span>
                    </div>
                    <div class="table-responsive performance-table-wrap">
                        <table class="table align-middle performance-table performance-profit-table mb-0">
                            <caption class="visually-hidden">Profitability and margin by shoe variant</caption>
                            <thead>
                                <tr>
                                    <th scope="col" class="text-center" aria-label="Row number">#</th>
                                    <th scope="col">Variant</th>
                                    <th scope="col" class="text-center">Pairs</th>
                                    <th scope="col" class="text-end">Net revenue</th>
                                    <th scope="col" class="text-end">Cost of goods</th>
                                    <th scope="col" class="text-end">Gross profit</th>
                                    <th scope="col" class="text-end">Margin</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(variant, index) in performance.profitability.data" :key="variant.variant_id">
                                    <td class="text-center text-secondary">{{ (performance.profitability.from ?? 1) + index }}</td>
                                    <td class="performance-product-cell"><strong>{{ variant.product_name }} · {{ variant.color_name }} · EU {{ variant.eu_size }}</strong><small>{{ variant.sku }}</small></td>
                                    <td class="text-center">{{ count(variant.pairs_sold) }}</td>
                                    <td class="text-end">{{ money(variant.net_revenue) }}</td>
                                    <td class="text-end">{{ money(variant.cost_of_goods_sold) }}</td>
                                    <td class="text-end fw-semibold" :class="Number(variant.gross_profit) >= 0 ? 'text-success' : 'text-danger'">{{ money(variant.gross_profit) }}</td>
                                    <td class="text-end"><span class="performance-margin-pill" :class="Number(variant.margin_percent) >= 0 ? 'is-positive' : 'is-negative'">{{ Number(variant.margin_percent).toFixed(1) }}%</span></td>
                                </tr>
                                <tr v-if="!performance.profitability.data.length">
                                    <td colspan="7"><div class="performance-empty-state"><strong>No profitability data</strong><small>Variant margins appear after completed sales.</small></div></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="performance-pagination">
                        <span>Showing {{ performance.profitability.from ?? 0 }}-{{ performance.profitability.to ?? 0 }} of {{ performance.profitability.total }} variants</span>
                        <ReportsPagination :links="performance.profitability.links" aria-label="Profitability pages" />
                    </div>
                </section>
            </section>
        </div>

        <StaticModal v-model="receiptModalOpen" title="Sale receipt details" size="xl">
            <div v-if="selectedSale">
                <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                    <div><div class="fw-semibold">{{ selectedSale.receipt_number }}</div><div class="small text-secondary">{{ dateTime(selectedSale.created_at) }} · Served by {{ selectedSale.user.name }}</div></div>
                    <span class="badge text-bg-light border align-self-start">{{ paymentLabel(selectedSale.payments) }}</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle"><thead><tr><th>Item</th><th>Qty</th><th>Unit price</th><th class="text-end">Line total</th></tr></thead>
                        <tbody><tr v-for="item in selectedSale.items" :key="item.id"><td>{{ item.product_name }}<small class="d-block text-secondary">{{ item.color_name }} · EU {{ item.eu_size }} · {{ item.sku }}</small></td><td>{{ item.quantity }}</td><td>{{ money(item.unit_price) }}</td><td class="text-end">{{ money(item.line_total) }}</td></tr></tbody>
                    </table>
                </div>
                <div class="row g-4">
                    <div class="col-md-6">
                        <div v-for="payment in selectedSale.payments" :key="payment.method" class="d-flex justify-content-between border-bottom py-2">
                            <span>{{ payment.method === 'mpesa' ? 'M-Pesa' : 'Cash' }}<small v-if="payment.reference_code" class="d-block text-secondary">{{ payment.reference_code }}</small></span><strong>{{ money(payment.amount) }}</strong>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="d-flex justify-content-between"><span>Subtotal</span><span>{{ money(selectedSale.subtotal) }}</span></div>
                        <div class="d-flex justify-content-between"><span>Discount</span><span>− {{ money(selectedSale.discount) }}</span></div>
                        <div v-if="selectedSale.discount_reason" class="small text-secondary">{{ selectedSale.discount_reason }}</div>
                        <div class="d-flex justify-content-between"><span>VAT</span><span>{{ money(selectedSale.tax) }}</span></div>
                        <div class="d-flex justify-content-between border-top mt-2 pt-2 fw-semibold"><span>Total</span><span>{{ money(selectedSale.total) }}</span></div>
                    </div>
                </div>
            </div>
        </StaticModal>
    </AppLayout>
</template>

<style scoped>
.sales-report {
    --sales-accent: #78283d;
    --sales-ink: #32242a;
    --sales-muted: #806f69;
    --sales-border: #eee5e1;
}

.sales-report-header {
    align-items: center !important;
}

.sales-report-header > div:first-child {
    min-width: 15rem;
}

.sales-report-header .text-uppercase {
    color: var(--sales-accent) !important;
    letter-spacing: 0.1em;
}

.sales-report-header h1 {
    color: var(--sales-ink);
    font-weight: 800;
    letter-spacing: -0.035em;
}

.sales-report-intro {
    margin-top: 0.45rem;
    color: var(--sales-muted);
    font-size: 0.9rem;
}

.sales-report-date-filters {
    display: grid !important;
    grid-template-columns: repeat(2, minmax(8.5rem, 1fr)) auto;
    gap: 0.65rem;
    width: min(100%, 37rem);
    margin: 0;
    padding: 0.8rem;
    border: 1px solid var(--sales-border);
    border-radius: 1rem;
    background: #fff;
    box-shadow: 0 0.35rem 1rem rgba(63, 39, 29, 0.045);
}

.sales-report-date-filters > .col-auto {
    width: auto;
    padding: 0;
}

.sales-report-date-filters .form-label {
    color: var(--sales-muted);
    font-weight: 650;
}

.sales-report-date-filters .form-control,
.sales-report-date-filters .btn {
    min-height: 2.65rem;
    border-radius: 0.7rem;
}

.sales-report-date-filters .btn {
    white-space: nowrap;
}

.sales-report-period {
    border: 1px solid var(--sales-border) !important;
    border-radius: 1rem !important;
    background: #fff;
    box-shadow: 0 0.35rem 1rem rgba(63, 39, 29, 0.035) !important;
}

.sales-report-period .card-body {
    display: flex;
    align-items: center;
    gap: 0.8rem;
    padding: 0.9rem 1rem;
}

.sales-period-icon,
.sales-metric-icon,
.sales-section-icon {
    display: grid;
    flex: 0 0 auto;
    place-items: center;
    border-radius: 0.8rem;
}

.sales-period-icon {
    width: 2.55rem;
    height: 2.55rem;
    color: var(--sales-accent);
    background: #f7edf0;
}

.sales-report-period .fw-semibold {
    color: var(--sales-ink);
}

.sales-report-period .text-secondary {
    color: var(--sales-muted) !important;
}

.sales-section-jump {
    display: flex;
    gap: 0.45rem;
    overflow-x: auto;
    padding: 0.45rem;
    border: 1px solid var(--sales-border);
    border-radius: 0.9rem;
    background: #fff;
    scrollbar-width: thin;
}

.sales-section-jump a {
    flex: 0 0 auto;
    padding: 0.55rem 0.8rem;
    border-radius: 0.65rem;
    color: #66544e;
    font-size: 0.78rem;
    font-weight: 700;
    text-decoration: none;
    transition: color 0.15s ease, background-color 0.15s ease;
}

.sales-section-jump a:hover,
.sales-section-jump a:focus-visible {
    color: var(--sales-accent);
    background: #f7edf0;
    outline: none;
}

.sales-metric-card {
    display: flex;
    min-height: 7.25rem;
    align-items: flex-start;
    gap: 0.85rem;
    padding: 1rem;
    border: 1px solid var(--sales-border);
    border-radius: 1rem;
    background: #fff;
    box-shadow: 0 0.35rem 1rem rgba(63, 39, 29, 0.045);
}

.sales-metric-icon {
    width: 2.65rem;
    height: 2.65rem;
}

.sales-metric-icon.is-plum,
.sales-section-icon.is-plum {
    color: var(--sales-accent);
    background: #f7edf0;
}

.sales-metric-icon.is-copper,
.sales-section-icon.is-copper {
    color: #96603a;
    background: #fbf1e8;
}

.sales-metric-icon.is-cash {
    color: #397451;
    background: #eaf5ee;
}

.sales-metric-icon.is-mpesa,
.sales-section-icon.is-mpesa {
    color: #19745d;
    background: #e8f5f0;
}

.sales-section-icon.is-discount {
    color: #a63d4d;
    background: #fff0f2;
}

.sales-section-icon.is-exchange {
    color: #5865a1;
    background: #eef0fb;
}

.sales-metric-copy {
    display: flex;
    min-width: 0;
    flex-direction: column;
}

.sales-metric-copy > span {
    color: var(--sales-muted);
    font-size: 0.73rem;
    font-weight: 700;
}

.sales-metric-copy > strong {
    margin-top: 0.18rem;
    color: var(--sales-ink);
    font-size: clamp(1.05rem, 1.45vw, 1.45rem);
    font-weight: 800;
    line-height: 1.2;
    overflow-wrap: anywhere;
}

.sales-metric-copy > strong small {
    color: var(--sales-muted);
    font-size: 0.82em;
    font-weight: 650;
}

.sales-metric-copy > small {
    margin-top: 0.3rem;
    color: #9a8b86;
    font-size: 0.68rem;
}

.sales-report-section {
    scroll-margin-top: 1rem;
    overflow: hidden;
    border: 1px solid var(--sales-border) !important;
    border-radius: 1rem !important;
    background: #fff;
    box-shadow: 0 0.45rem 1.35rem rgba(63, 39, 29, 0.05) !important;
}

.sales-report-section-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding: 1rem 1.15rem;
    border-bottom: 1px solid #f1e9e5;
    background: #fff;
}

.sales-section-title {
    display: flex;
    min-width: 0;
    align-items: center;
    gap: 0.75rem;
}

.sales-section-icon {
    width: 2.5rem;
    height: 2.5rem;
}

.sales-section-title h2 {
    margin: 0;
    color: var(--sales-ink);
    font-size: 1rem;
    font-weight: 750;
}

.sales-section-title p {
    margin: 0.25rem 0 0;
    color: var(--sales-muted);
    font-size: 0.76rem;
}

.sales-section-count {
    flex: 0 0 auto;
    padding: 0.35rem 0.65rem;
    border: 1px solid var(--sales-border);
    border-radius: 999px;
    color: var(--sales-muted);
    background: #fcfaf9;
    font-size: 0.7rem;
    font-weight: 700;
}

.sales-report-table {
    margin-bottom: 0;
    color: #574842;
    font-size: 0.78rem;
    --bs-table-hover-bg: #fcf8f6;
}

.sales-report-table.sales-daily-table {
    min-width: 1080px;
}

.sales-report-table.sales-cashier-table {
    min-width: 1080px;
}

.sales-report-table.sales-payments-table {
    min-width: 1120px;
}

.sales-report-table.sales-discounts-table {
    min-width: 1000px;
}

.sales-report-table.sales-exchanges-table {
    min-width: 1100px;
}

.sales-report-table thead th {
    padding: 0.75rem 0.8rem;
    border-bottom: 1px solid var(--sales-border);
    color: #796a64;
    background: #fbf8f6;
    font-size: 0.65rem;
    font-weight: 750;
    letter-spacing: 0.045em;
    text-transform: uppercase;
    white-space: nowrap;
}

.sales-report-table tbody td,
.sales-report-table tfoot td {
    padding: 0.78rem 0.8rem;
    vertical-align: middle;
}

.sales-report-table tbody td.text-end,
.sales-report-table tbody td.text-center,
.sales-report-table tfoot td {
    white-space: nowrap;
}

.sales-report-table tbody td small {
    color: #8d7f79 !important;
    font-size: 0.7rem;
}

.sales-report-table tfoot td {
    border-top: 1px solid var(--sales-border);
    color: var(--sales-ink);
}

.sales-report-empty {
    padding: 2rem 1rem !important;
    color: #8d7f79 !important;
    background: #fcfaf9;
    text-align: center;
}

.sales-payment-badge {
    padding: 0.4rem 0.65rem;
    border: 1px solid transparent;
    font-size: 0.68rem;
    font-weight: 700;
}

.sales-payment-badge.is-cash {
    border-color: #cce5d4;
    color: #397451;
    background: #eaf5ee;
}

.sales-payment-badge.is-m-pesa {
    border-color: #c8e7dc;
    color: #19745d;
    background: #e8f5f0;
}

.sales-payment-badge.is-split {
    border-color: #e7d5bd;
    color: #8a5b25;
    background: #fbf1e8;
}

.dark .sales-report {
    --sales-ink: #f1e9e3;
    --sales-muted: #b7aaa3;
    --sales-border: #34313a;
}

.dark .sales-report-header h1,
.dark .sales-section-title h2,
.dark .sales-metric-copy > strong,
.dark .sales-report-period .fw-semibold {
    color: var(--sales-ink);
}

.dark .sales-report-intro,
.dark .sales-report-period .text-secondary,
.dark .sales-section-title p,
.dark .sales-metric-copy > span,
.dark .sales-metric-copy > small {
    color: var(--sales-muted) !important;
}

.dark .sales-report-date-filters,
.dark .sales-report-period,
.dark .sales-section-jump,
.dark .sales-metric-card,
.dark .sales-report-section,
.dark .sales-report-section-header {
    border-color: var(--sales-border) !important;
    background: #1d2029;
}

.dark .sales-report-date-filters .form-control {
    border-color: #414856;
    color: var(--sales-ink);
    background-color: #1c222d;
    color-scheme: dark;
}

.dark .sales-section-jump a {
    color: #c3b9b1;
}

.dark .sales-section-jump a:hover,
.dark .sales-section-jump a:focus-visible {
    color: #f0c1cb;
    background: rgba(120, 40, 61, 0.2);
}

.dark .sales-period-icon,
.dark .sales-metric-icon.is-plum,
.dark .sales-section-icon.is-plum {
    color: #f0c1cb;
    background: rgba(120, 40, 61, 0.2);
}

.dark .sales-metric-icon.is-copper,
.dark .sales-section-icon.is-copper {
    color: #e0b28f;
    background: rgba(185, 121, 70, 0.16);
}

.dark .sales-metric-icon.is-cash {
    color: #9ed0ad;
    background: rgba(57, 116, 81, 0.2);
}

.dark .sales-metric-icon.is-mpesa,
.dark .sales-section-icon.is-mpesa {
    color: #8bd1bb;
    background: rgba(25, 116, 93, 0.2);
}

.dark .sales-section-icon.is-discount {
    color: #f0a3b0;
    background: rgba(166, 61, 77, 0.18);
}

.dark .sales-section-icon.is-exchange {
    color: #b7bef0;
    background: rgba(88, 101, 161, 0.2);
}

.dark .sales-section-count {
    border-color: var(--sales-border);
    color: var(--sales-muted);
    background: #232633;
}

.dark .sales-report-table {
    color: #c3b9b1;
    --bs-table-color: #c3b9b1;
    --bs-table-bg: transparent;
    --bs-table-border-color: #34313a;
    --bs-table-hover-color: #f1e9e3;
    --bs-table-hover-bg: rgba(255, 255, 255, 0.035);
}

.dark .sales-report-table thead th {
    border-color: var(--sales-border);
    color: #c3b9b1;
    background: #232633;
}

.dark .sales-report-table tbody td small {
    color: #b7aaa3 !important;
}

.dark .sales-report-table tfoot td {
    color: #f1e9e3;
    background: #232633;
}

.dark .sales-report-empty {
    color: #b7aaa3 !important;
    background: #232633;
}

.dark .sales-payment-badge.is-cash {
    border-color: rgba(157, 208, 173, 0.25);
    color: #9ed0ad;
    background: rgba(57, 116, 81, 0.2);
}

.dark .sales-payment-badge.is-m-pesa {
    border-color: rgba(139, 209, 187, 0.25);
    color: #8bd1bb;
    background: rgba(25, 116, 93, 0.2);
}

.dark .sales-payment-badge.is-split {
    border-color: rgba(224, 178, 143, 0.25);
    color: #e0b28f;
    background: rgba(185, 121, 70, 0.16);
}

.inventory-report-page {
    --report-inventory-accent: #78283d;
    --report-inventory-ink: #38252c;
    --report-inventory-muted: #817873;
    --report-inventory-border: #ece5df;
}

.inventory-report-header {
    align-items: center !important;
}

.inventory-report-header > div:first-child {
    min-width: 15rem;
}

.inventory-report-header .text-uppercase {
    color: var(--report-inventory-accent) !important;
    letter-spacing: 0.1em;
}

.inventory-report-header h1 {
    color: var(--report-inventory-ink);
    font-weight: 800;
    letter-spacing: -0.035em;
}

.inventory-report-intro {
    margin-top: 0.45rem;
    color: var(--report-inventory-muted);
    font-size: 0.9rem;
}

.inventory-report-date-filters {
    display: grid !important;
    grid-template-columns: repeat(2, minmax(8.5rem, 1fr)) auto;
    gap: 0.65rem;
    width: min(100%, 37rem);
    margin: 0;
    padding: 0.8rem;
    border: 1px solid var(--report-inventory-border);
    border-radius: 1rem;
    background: #fff;
    box-shadow: 0 0.35rem 1rem rgba(63, 39, 29, 0.045);
}

.inventory-report-date-filters > .col-auto {
    width: auto;
    padding: 0;
}

.inventory-report-date-filters .form-label {
    color: var(--report-inventory-muted);
    font-weight: 650;
}

.inventory-report-date-filters .form-control,
.inventory-report-date-filters .btn {
    min-height: 2.65rem;
    border-radius: 0.7rem;
}

.inventory-report-date-filters .btn {
    white-space: nowrap;
}

.inventory-report-period {
    border: 1px solid var(--report-inventory-border) !important;
    border-radius: 1rem !important;
    background: #fff;
    box-shadow: 0 0.35rem 1rem rgba(63, 39, 29, 0.035) !important;
}

.inventory-report-period .card-body {
    display: flex;
    align-items: center;
    gap: 0.8rem;
    padding: 0.9rem 1rem;
}

.inventory-period-icon,
.inventory-report-metric-icon,
.inventory-report-panel-icon,
.inventory-report-empty > span {
    display: grid;
    flex: 0 0 auto;
    place-items: center;
    border-radius: 0.8rem;
}

.inventory-period-icon {
    width: 2.55rem;
    height: 2.55rem;
    color: var(--report-inventory-accent);
    background: #f7edf0;
}

.inventory-report-period .fw-semibold {
    color: var(--report-inventory-ink);
}

.inventory-report-period .text-secondary {
    color: var(--report-inventory-muted) !important;
}

.inventory-report-metric {
    display: flex;
    min-height: 7.25rem;
    align-items: flex-start;
    gap: 0.85rem;
    padding: 1rem;
    border: 1px solid var(--report-inventory-border);
    border-radius: 1rem;
    background: #fff;
    box-shadow: 0 0.35rem 1rem rgba(63, 39, 29, 0.045);
}

.inventory-report-metric-icon {
    width: 2.65rem;
    height: 2.65rem;
}

.inventory-report-metric-icon.is-plum,
.inventory-report-panel-icon.is-plum {
    color: var(--report-inventory-accent);
    background: #f7edf0;
}

.inventory-report-metric-icon.is-copper {
    color: #96603a;
    background: #fbf1e8;
}

.inventory-report-metric-icon.is-warning {
    color: #94631d;
    background: #fff5df;
}

.inventory-report-metric-icon.is-danger {
    color: #a63d4d;
    background: #fff0f2;
}

.inventory-report-metric > div {
    display: flex;
    min-width: 0;
    flex-direction: column;
}

.inventory-report-metric > div > span {
    color: var(--report-inventory-muted);
    font-size: 0.73rem;
    font-weight: 700;
}

.inventory-report-metric > div > strong {
    margin-top: 0.18rem;
    color: var(--report-inventory-ink);
    font-size: clamp(1.05rem, 1.45vw, 1.45rem);
    font-weight: 800;
    line-height: 1.2;
    overflow-wrap: anywhere;
}

.inventory-report-metric > div > small {
    margin-top: 0.3rem;
    color: #9a8b86;
    font-size: 0.68rem;
}

.inventory-report-panel {
    overflow: hidden;
    border: 1px solid var(--report-inventory-border) !important;
    border-radius: 1rem !important;
    background: #fff;
    box-shadow: 0 0.45rem 1.35rem rgba(63, 39, 29, 0.05) !important;
}

.inventory-report-panel-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding: 1.1rem 1.25rem;
}

.inventory-report-panel-title {
    display: flex;
    min-width: 0;
    align-items: center;
    gap: 0.75rem;
}

.inventory-report-panel-icon {
    width: 2.55rem;
    height: 2.55rem;
}

.inventory-report-panel-icon.is-history {
    color: #96603a;
    background: #fbf1e8;
}

.inventory-report-panel-title h2 {
    margin: 0;
    color: var(--report-inventory-ink);
    font-size: 1rem;
    font-weight: 750;
}

.inventory-report-panel-title p {
    margin: 0.25rem 0 0;
    color: var(--report-inventory-muted);
    font-size: 0.76rem;
}

.inventory-report-result-count {
    display: flex;
    flex: 0 0 auto;
    align-items: baseline;
    gap: 0.25rem;
    color: var(--report-inventory-muted);
    font-size: 0.72rem;
}

.inventory-report-result-count strong {
    color: var(--report-inventory-accent);
    font-size: 0.86rem;
}

.inventory-report-toolbar {
    display: flex;
    justify-content: flex-end;
    padding: 0 1.25rem 0.65rem;
}

.inventory-report-page-size {
    display: flex;
    align-items: center;
    gap: 0.55rem;
    margin: 0;
    color: #8e7d75;
    font-size: 0.7rem;
    white-space: nowrap;
}

.inventory-report-page-size select {
    width: auto;
    min-width: 4.5rem;
}

.inventory-report-mobile-hint {
    display: none;
}

.inventory-report-table-wrap {
    border-top: 1px solid #f0e9e5;
}

.inventory-report-table {
    color: #54454b;
    --bs-table-color: #54454b;
    --bs-table-bg: #fff;
    --bs-table-border-color: #f0e9e5;
    --bs-table-hover-bg: #fdf9f7;
}

.inventory-valuation-table {
    min-width: 1120px;
}

.inventory-movements-table {
    min-width: 1080px;
}

.inventory-report-table thead th {
    position: sticky;
    z-index: 1;
    top: 0;
    padding: 0.8rem 0.9rem;
    color: #8e7d75;
    background: #fcfaf8;
    font-size: 0.64rem;
    font-weight: 750;
    letter-spacing: 0.07em;
    text-transform: uppercase;
    white-space: nowrap;
}

.inventory-report-table tbody td {
    padding: 0.8rem 0.9rem;
    border-color: #f2ece8;
    font-size: 0.77rem;
    vertical-align: middle;
}

.inventory-report-table tbody td.text-end,
.inventory-report-table tbody td.text-center {
    white-space: nowrap;
}

.inventory-report-product {
    min-width: 13rem;
}

.inventory-report-product strong,
.inventory-report-product small,
.inventory-report-code code,
.inventory-report-code small {
    display: block;
}

.inventory-report-product strong {
    color: #433138;
    font-size: 0.78rem;
}

.inventory-report-product small,
.inventory-report-code small {
    margin-top: 0.2rem;
    color: #92837d;
    font-size: 0.68rem;
}

.inventory-report-color {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    white-space: nowrap;
}

.inventory-report-color > span {
    width: 0.9rem;
    height: 0.9rem;
    border: 1px solid rgba(0, 0, 0, 0.12);
    border-radius: 50%;
}

.inventory-report-size {
    display: inline-flex;
    padding: 0.25rem 0.5rem;
    border: 1px solid #eee5e1;
    border-radius: 0.55rem;
    color: #66544e;
    background: #fcfaf9;
    font-size: 0.7rem;
    font-weight: 700;
    white-space: nowrap;
}

.inventory-report-code {
    min-width: 9rem;
}

.inventory-report-code code {
    color: #78283d;
    font-size: 0.7rem;
    white-space: nowrap;
}

.inventory-report-unit {
    color: #92837d;
    font-size: 0.66rem;
}

.inventory-report-status,
.inventory-report-movement-type {
    display: inline-flex;
    padding: 0.34rem 0.58rem;
    border: 1px solid transparent;
    border-radius: 999px;
    font-size: 0.66rem;
    font-weight: 750;
    white-space: nowrap;
}

.inventory-report-status.is-in-stock {
    border-color: #cce5d4;
    color: #397451;
    background: #eaf5ee;
}

.inventory-report-status.is-low-stock {
    border-color: #f0ddb4;
    color: #94631d;
    background: #fff5df;
}

.inventory-report-status.is-out-of-stock {
    border-color: #f1cbd1;
    color: #a63d4d;
    background: #fff0f2;
}

.inventory-report-movement-type {
    border-color: #eee5e1;
    color: #66544e;
    background: #fcfaf9;
}

.inventory-report-change {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    font-weight: 750;
    white-space: nowrap;
}

.inventory-report-change.is-incoming {
    color: #397451;
}

.inventory-report-change.is-outgoing {
    color: #a63d4d;
}

.inventory-report-notes {
    min-width: 10rem;
    max-width: 18rem;
    color: #786a64;
}

.inventory-report-empty {
    display: flex;
    min-height: 10rem;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 0.35rem;
    color: #92837d;
    text-align: center;
}

.inventory-report-empty > span {
    width: 2.5rem;
    height: 2.5rem;
    margin-bottom: 0.25rem;
    color: #96603a;
    background: #fbf1e8;
}

.inventory-report-empty > strong {
    color: var(--report-inventory-ink);
    font-size: 0.82rem;
}

.inventory-report-empty > small {
    color: #92837d;
    font-size: 0.7rem;
}

.inventory-report-pagination {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem 1rem;
    padding: 0.9rem 1.25rem;
    border-top: 1px solid #f0e9e5;
    color: #8e7d75;
    font-size: 0.7rem;
}

.inventory-report-pagination :deep(nav) {
    width: 100%;
    margin-top: 0 !important;
}

.dark .inventory-report-page {
    --report-inventory-ink: #f1e9e3;
    --report-inventory-muted: #b7aaa3;
    --report-inventory-border: #34313a;
}

.dark .inventory-report-header h1,
.dark .inventory-report-panel-title h2,
.dark .inventory-report-metric > div > strong,
.dark .inventory-report-empty > strong,
.dark .inventory-report-period .fw-semibold {
    color: var(--report-inventory-ink);
}

.dark .inventory-report-intro,
.dark .inventory-report-panel-title p,
.dark .inventory-report-metric > div > span,
.dark .inventory-report-metric > div > small,
.dark .inventory-report-period .text-secondary {
    color: var(--report-inventory-muted) !important;
}

.dark .inventory-report-date-filters,
.dark .inventory-report-period,
.dark .inventory-report-metric,
.dark .inventory-report-panel {
    border-color: var(--report-inventory-border) !important;
    background: #1d2029;
}

.dark .inventory-report-date-filters .form-control {
    border-color: #414856;
    color: var(--report-inventory-ink);
    background-color: #1c222d;
    color-scheme: dark;
}

.dark .inventory-period-icon,
.dark .inventory-report-panel-icon.is-plum,
.dark .inventory-report-empty > span {
    color: #f0c1cb;
    background: rgba(120, 40, 61, 0.2);
}

.dark .inventory-report-metric-icon.is-plum {
    color: #f0c1cb;
    background: rgba(120, 40, 61, 0.2);
}

.dark .inventory-report-metric-icon.is-copper,
.dark .inventory-report-panel-icon.is-history {
    color: #e0b28f;
    background: rgba(185, 121, 70, 0.16);
}

.dark .inventory-report-metric-icon.is-warning {
    color: #e8c178;
    background: rgba(148, 99, 29, 0.18);
}

.dark .inventory-report-metric-icon.is-danger {
    color: #f0a3b0;
    background: rgba(166, 61, 77, 0.18);
}

.dark .inventory-report-result-count,
.dark .inventory-report-page-size,
.dark .inventory-report-pagination {
    color: #c3b9b1;
}

.dark .inventory-report-result-count strong {
    color: #f0c1cb;
}

.dark .inventory-report-page-size select {
    border-color: #414856;
    color: #f1e9e3;
    background-color: #1c222d;
}

.dark .inventory-report-table {
    color: #eee8e2;
    --bs-table-color: #eee8e2;
    --bs-table-bg: #1d2029;
    --bs-table-border-color: #34313a;
    --bs-table-hover-color: #f1e9e3;
    --bs-table-hover-bg: #252a35;
}

.dark .inventory-report-table thead th {
    color: #c3b9b1;
    background: #222834;
}

.dark .inventory-report-product strong {
    color: #f1e9e3;
}

.dark .inventory-report-product small,
.dark .inventory-report-code small,
.dark .inventory-report-unit,
.dark .inventory-report-notes,
.dark .inventory-report-empty,
.dark .inventory-report-empty > small {
    color: #b7aaa3;
}

.dark .inventory-report-code code {
    color: #f0c1cb;
}

.dark .inventory-report-size,
.dark .inventory-report-movement-type {
    border-color: #414856;
    color: #c3b9b1;
    background: #232633;
}

.dark .inventory-report-status.is-in-stock {
    border-color: rgba(157, 208, 173, 0.25);
    color: #9ed0ad;
    background: rgba(57, 116, 81, 0.2);
}

.dark .inventory-report-status.is-low-stock {
    border-color: rgba(232, 193, 120, 0.25);
    color: #e8c178;
    background: rgba(148, 99, 29, 0.18);
}

.dark .inventory-report-status.is-out-of-stock {
    border-color: rgba(240, 163, 176, 0.25);
    color: #f0a3b0;
    background: rgba(166, 61, 77, 0.18);
}

.dark .inventory-report-table-wrap,
.dark .inventory-report-pagination {
    border-color: #34313a;
}

@media (max-width: 767.98px) {
    .sales-report-header {
        align-items: stretch !important;
    }

    .sales-report-date-filters {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        width: 100%;
    }

    .sales-report-date-filters > .col-auto:last-child {
        grid-column: 1 / -1;
    }

    .sales-report-date-filters .btn {
        width: 100%;
    }

    .sales-report-section-header {
        align-items: flex-start;
        padding: 0.9rem;
    }

    .sales-section-title {
        align-items: flex-start;
    }

    .sales-section-icon {
        width: 2.2rem;
        height: 2.2rem;
    }

    .inventory-report-header {
        align-items: stretch !important;
    }

    .inventory-report-date-filters {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        width: 100%;
    }

    .inventory-report-date-filters > .col-auto:last-child {
        grid-column: 1 / -1;
    }

    .inventory-report-date-filters .btn {
        width: 100%;
    }

    .inventory-report-panel-header {
        align-items: flex-start;
        flex-direction: column;
        padding: 0.9rem;
    }

    .inventory-report-toolbar {
        align-items: flex-start;
        flex-direction: column;
        gap: 0.5rem;
        padding: 0 0.9rem 0.65rem;
    }

    .inventory-report-mobile-hint {
        display: block;
        margin: 0;
        color: #92837d;
        font-size: 0.68rem;
    }

    .inventory-report-pagination {
        padding: 0.85rem 0.9rem;
    }
}

.performance-report-page {
    --report-performance-accent: #78283d;
    --report-performance-ink: #38252c;
    --report-performance-muted: #817873;
    --report-performance-border: #ece5df;
}

.performance-report-header {
    align-items: center !important;
}

.performance-report-header > div:first-child {
    min-width: 15rem;
}

.performance-report-header .text-uppercase {
    color: var(--report-performance-accent) !important;
    letter-spacing: 0.1em;
}

.performance-report-header h1 {
    color: var(--report-performance-ink);
    font-weight: 800;
    letter-spacing: -0.035em;
}

.performance-report-intro {
    margin-top: 0.45rem;
    color: var(--report-performance-muted);
    font-size: 0.9rem;
}

.performance-report-date-filters {
    display: grid !important;
    grid-template-columns: repeat(2, minmax(8.5rem, 1fr)) auto;
    gap: 0.65rem;
    width: min(100%, 37rem);
    margin: 0;
    padding: 0.8rem;
    border: 1px solid var(--report-performance-border);
    border-radius: 1rem;
    background: #fff;
    box-shadow: 0 0.35rem 1rem rgba(63, 39, 29, 0.045);
}

.performance-report-date-filters > .col-auto {
    width: auto;
    padding: 0;
}

.performance-report-date-filters .form-label {
    color: var(--report-performance-muted);
    font-weight: 650;
}

.performance-report-date-filters .form-control,
.performance-report-date-filters .btn {
    min-height: 2.65rem;
    border-radius: 0.7rem;
}

.performance-report-date-filters .btn {
    white-space: nowrap;
}

.performance-report-period {
    border: 1px solid var(--report-performance-border) !important;
    border-radius: 1rem !important;
    background: #fff;
    box-shadow: 0 0.35rem 1rem rgba(63, 39, 29, 0.035) !important;
}

.performance-report-period .card-body {
    display: flex;
    align-items: center;
    gap: 0.8rem;
    padding: 0.9rem 1rem;
}

.performance-period-icon,
.performance-metric-icon,
.performance-panel-icon,
.performance-empty-state > span {
    display: grid;
    flex: 0 0 auto;
    place-items: center;
    border-radius: 0.8rem;
}

.performance-period-icon {
    width: 2.55rem;
    height: 2.55rem;
    color: var(--report-performance-accent);
    background: #f7edf0;
}

.performance-report-period .fw-semibold {
    color: var(--report-performance-ink);
}

.performance-report-period .text-secondary {
    color: var(--report-performance-muted) !important;
}

.performance-section-jump {
    display: flex;
    gap: 0.45rem;
    overflow-x: auto;
    padding: 0.45rem;
    border: 1px solid var(--report-performance-border);
    border-radius: 0.9rem;
    background: #fff;
    scrollbar-width: thin;
}

.performance-section-jump a {
    flex: 0 0 auto;
    padding: 0.55rem 0.8rem;
    border-radius: 0.65rem;
    color: #66544e;
    font-size: 0.78rem;
    font-weight: 700;
    text-decoration: none;
    transition: color 0.15s ease, background-color 0.15s ease;
}

.performance-section-jump a:hover,
.performance-section-jump a:focus-visible {
    color: var(--report-performance-accent);
    background: #f7edf0;
    outline: none;
}

.performance-summary > div {
    display: flex;
}

.performance-metric {
    display: flex;
    width: 100%;
    min-height: 7.25rem;
    align-items: flex-start;
    gap: 0.85rem;
    padding: 1rem;
    border: 1px solid var(--report-performance-border);
    border-radius: 1rem;
    background: #fff;
    box-shadow: 0 0.35rem 1rem rgba(63, 39, 29, 0.045);
}

.performance-metric-icon {
    width: 2.65rem;
    height: 2.65rem;
}

.performance-metric-icon.is-plum,
.performance-panel-icon.is-plum {
    color: var(--report-performance-accent);
    background: #f7edf0;
}

.performance-metric-icon.is-copper,
.performance-panel-icon.is-copper {
    color: #96603a;
    background: #fbf1e8;
}

.performance-metric-icon.is-blue,
.performance-panel-icon.is-blue {
    color: #5865a1;
    background: #eef0fb;
}

.performance-metric-icon.is-sage,
.performance-panel-icon.is-sage {
    color: #397451;
    background: #eaf5ee;
}

.performance-metric > div {
    display: flex;
    min-width: 0;
    flex-direction: column;
}

.performance-metric > div > span {
    color: var(--report-performance-muted);
    font-size: 0.73rem;
    font-weight: 700;
}

.performance-metric > div > strong {
    margin-top: 0.18rem;
    color: var(--report-performance-ink);
    font-size: clamp(1.05rem, 1.45vw, 1.45rem);
    font-weight: 800;
    line-height: 1.2;
    overflow-wrap: anywhere;
}

.performance-metric > div > strong.performance-metric-category {
    font-size: clamp(0.95rem, 1.15vw, 1.2rem);
}

.performance-metric > div > small {
    margin-top: 0.3rem;
    color: #9a8b86;
    font-size: 0.68rem;
}

.performance-chart-grid > div {
    display: flex;
}

.performance-chart-grid :deep(.analytics-chart-card) {
    width: 100%;
    overflow: hidden;
    border: 1px solid var(--report-performance-border);
    border-radius: 1rem;
    background: #fff;
    box-shadow: 0 0.45rem 1.35rem rgba(63, 39, 29, 0.05);
}

.performance-report-panel {
    scroll-margin-top: 1rem;
    overflow: hidden;
    border: 1px solid var(--report-performance-border) !important;
    border-radius: 1rem !important;
    background: #fff;
    box-shadow: 0 0.45rem 1.35rem rgba(63, 39, 29, 0.05) !important;
}

.performance-panel-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding: 1.1rem 1.25rem;
}

.performance-panel-title {
    display: flex;
    min-width: 0;
    align-items: center;
    gap: 0.75rem;
}

.performance-panel-icon {
    width: 2.55rem;
    height: 2.55rem;
}

.performance-panel-title h2 {
    margin: 0;
    color: var(--report-performance-ink);
    font-size: 1rem;
    font-weight: 750;
}

.performance-panel-title p {
    margin: 0.25rem 0 0;
    color: var(--report-performance-muted);
    font-size: 0.76rem;
}

.performance-panel-count {
    flex: 0 0 auto;
    padding: 0.35rem 0.65rem;
    border: 1px solid var(--report-performance-border);
    border-radius: 999px;
    color: var(--report-performance-muted);
    background: #fcfaf9;
    font-size: 0.7rem;
    font-weight: 700;
}

.performance-table-wrap {
    border-top: 1px solid #f0e9e5;
}

.performance-table {
    color: #54454b;
    font-size: 0.77rem;
    --bs-table-color: #54454b;
    --bs-table-bg: #fff;
    --bs-table-border-color: #f0e9e5;
    --bs-table-hover-bg: #fcf8f6;
}

.performance-category-table {
    min-width: 900px;
}

.performance-ranking-table {
    min-width: 650px;
}

.performance-profit-table {
    min-width: 850px;
}

.performance-table thead th {
    padding: 0.75rem 0.8rem;
    border-bottom: 1px solid var(--report-performance-border);
    color: #796a64;
    background: #fbf8f6;
    font-size: 0.65rem;
    font-weight: 750;
    letter-spacing: 0.045em;
    text-transform: uppercase;
    white-space: nowrap;
}

.performance-table tbody td {
    padding: 0.8rem;
    vertical-align: middle;
}

.performance-category-table tbody td:nth-child(2) {
    color: var(--report-performance-ink);
}

.performance-revenue-cell {
    min-width: 9.5rem;
}

.performance-revenue-cell strong {
    display: block;
    color: var(--report-performance-ink);
    white-space: nowrap;
}

.performance-product-cell {
    min-width: 15rem;
}

.performance-product-cell strong,
.performance-product-cell small {
    display: block;
}

.performance-product-cell strong {
    color: var(--report-performance-ink);
    font-size: 0.77rem;
    font-weight: 700;
}

.performance-product-cell small {
    margin-top: 0.2rem;
    color: #92837d;
    font-size: 0.68rem;
}

.performance-volume-cell {
    min-width: 7rem;
}

.performance-volume-cell > strong {
    color: var(--report-performance-ink);
    font-size: 0.75rem;
}

.performance-rank-number {
    display: inline-grid;
    width: 1.9rem;
    height: 1.9rem;
    place-items: center;
    border-radius: 0.65rem;
    color: var(--report-performance-accent);
    background: #f7edf0;
    font-size: 0.68rem;
    font-weight: 800;
}

.performance-size-pill {
    display: inline-flex;
    padding: 0.35rem 0.55rem;
    border: 1px solid var(--report-performance-border);
    border-radius: 0.6rem;
    color: var(--report-performance-ink);
    background: #fcfaf9;
    font-size: 0.72rem;
    font-weight: 750;
    white-space: nowrap;
}

.performance-margin-pill {
    display: inline-flex;
    padding: 0.35rem 0.55rem;
    border: 1px solid transparent;
    border-radius: 999px;
    font-size: 0.68rem;
    font-weight: 750;
    white-space: nowrap;
}

.performance-margin-pill.is-positive {
    border-color: #cce5d4;
    color: #397451;
    background: #eaf5ee;
}

.performance-margin-pill.is-negative {
    border-color: #f1ccd2;
    color: #a63d4d;
    background: #fff0f2;
}

.performance-empty-state {
    display: flex;
    min-height: 8rem;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 0.35rem;
    padding: 1.25rem;
    color: var(--report-performance-muted);
    text-align: center;
}

.performance-empty-state > span {
    width: 2.5rem;
    height: 2.5rem;
    margin-bottom: 0.25rem;
    color: var(--report-performance-accent);
    background: #f7edf0;
}

.performance-empty-state > strong {
    color: var(--report-performance-ink);
    font-size: 0.82rem;
}

.performance-empty-state > small {
    color: #92837d;
    font-size: 0.7rem;
}

.performance-pagination {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem 1rem;
    padding: 0.9rem 1.25rem;
    border-top: 1px solid #f0e9e5;
    color: #8e7d75;
    font-size: 0.7rem;
}

.performance-pagination :deep(nav) {
    margin-top: 0 !important;
}

.dark .performance-report-page {
    --report-performance-ink: #f1e9e3;
    --report-performance-muted: #b7aaa3;
    --report-performance-border: #34313a;
}

.dark .performance-report-header h1,
.dark .performance-report-period .fw-semibold,
.dark .performance-metric > div > strong,
.dark .performance-panel-title h2,
.dark .performance-product-cell strong,
.dark .performance-revenue-cell strong,
.dark .performance-volume-cell > strong,
.dark .performance-size-pill,
.dark .performance-empty-state > strong {
    color: var(--report-performance-ink);
}

.dark .performance-report-intro,
.dark .performance-report-period .text-secondary,
.dark .performance-metric > div > span,
.dark .performance-metric > div > small,
.dark .performance-panel-title p {
    color: var(--report-performance-muted) !important;
}

.dark .performance-report-date-filters,
.dark .performance-report-period,
.dark .performance-section-jump,
.dark .performance-metric,
.dark .performance-report-panel,
.dark .performance-chart-grid :deep(.analytics-chart-card) {
    border-color: var(--report-performance-border) !important;
    background: #1d2029;
}

.dark .performance-report-date-filters .form-control {
    border-color: #414856;
    color: var(--report-performance-ink);
    background-color: #1c222d;
    color-scheme: dark;
}

.dark .performance-period-icon,
.dark .performance-metric-icon.is-plum,
.dark .performance-panel-icon.is-plum,
.dark .performance-empty-state > span {
    color: #f0c1cb;
    background: rgba(120, 40, 61, 0.2);
}

.dark .performance-section-jump a {
    color: #c3b9b1;
}

.dark .performance-section-jump a:hover,
.dark .performance-section-jump a:focus-visible {
    color: #f0c1cb;
    background: rgba(120, 40, 61, 0.2);
}

.dark .performance-metric-icon.is-copper,
.dark .performance-panel-icon.is-copper {
    color: #e0b28f;
    background: rgba(185, 121, 70, 0.16);
}

.dark .performance-metric-icon.is-blue,
.dark .performance-panel-icon.is-blue {
    color: #b7bef0;
    background: rgba(88, 101, 161, 0.2);
}

.dark .performance-metric-icon.is-sage,
.dark .performance-panel-icon.is-sage {
    color: #9ed0ad;
    background: rgba(57, 116, 81, 0.2);
}

.dark .performance-panel-count,
.dark .performance-size-pill {
    border-color: var(--report-performance-border);
    color: var(--report-performance-muted);
    background: #232633;
}

.dark .performance-table {
    color: #eee8e2;
    --bs-table-color: #eee8e2;
    --bs-table-bg: #1d2029;
    --bs-table-border-color: #34313a;
    --bs-table-hover-color: #f1e9e3;
    --bs-table-hover-bg: #252a35;
}

.dark .performance-table thead th {
    border-color: var(--report-performance-border);
    color: #c3b9b1;
    background: #222834;
}

.dark .performance-product-cell small,
.dark .performance-empty-state,
.dark .performance-empty-state > small,
.dark .performance-pagination {
    color: #b7aaa3;
}

.dark .performance-rank-number {
    color: #f0c1cb;
    background: rgba(120, 40, 61, 0.2);
}

.dark .performance-margin-pill.is-positive {
    border-color: rgba(157, 208, 173, 0.25);
    color: #9ed0ad;
    background: rgba(57, 116, 81, 0.2);
}

.dark .performance-margin-pill.is-negative {
    border-color: rgba(240, 163, 176, 0.25);
    color: #f0a3b0;
    background: rgba(166, 61, 77, 0.18);
}

.dark .performance-table-wrap,
.dark .performance-pagination {
    border-color: #34313a;
}

@media (max-width: 767.98px) {
    .performance-report-header {
        align-items: stretch !important;
    }

    .performance-report-date-filters {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        width: 100%;
    }

    .performance-report-date-filters > .col-auto:last-child {
        grid-column: 1 / -1;
    }

    .performance-report-date-filters .btn {
        width: 100%;
    }

    .performance-panel-header {
        align-items: flex-start;
        flex-direction: column;
        padding: 0.9rem;
    }

    .performance-panel-title {
        align-items: flex-start;
    }

    .performance-panel-icon {
        width: 2.2rem;
        height: 2.2rem;
    }

    .performance-pagination {
        padding: 0.85rem 0.9rem;
    }

    .performance-pagination :deep(nav) {
        width: 100%;
    }
}
</style>
