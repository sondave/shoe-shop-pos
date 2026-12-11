<script setup lang="ts">
import StaticModal from '@/components/pos/StaticModal.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { usePermission } from '@/composables/usePermission';
import { errorClass } from '@/lib/form-errors';
import ReportsPagination from '@/components/ReportsPagination.vue';
import { useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { Head } from '@inertiajs/vue3';
import { CircleAlert, Footprints, PackagePlus, Search, SlidersHorizontal, X } from 'lucide-vue-next';

type Variant = {
    id: number;
    sku: string;
    barcode: string | null;
    stock_quantity: number;
    reorder_level: number;
    product: {
        name: string;
        category_id: number;
        subcategory_id: number | null;
        category: { name: string };
        subcategory: { name: string } | null;
    };
    color: { name: string; hex_code: string };
    size: { eu_size: number | string };
};
type CategoryOption = { id: number; name: string };
type SubcategoryOption = { id: number | null; name: string };
type Paginated<T> = {
    data: T[];
    current_page: number;
    from: number | null;
    last_page: number;
    links: { url: string | null; label: string; active: boolean }[];
    per_page: number;
    to: number | null;
    total: number;
};
type InventorySummary = {
    trackedVariants: number;
    pairsOnHand: number;
    lowStockCount: number;
    outOfStockCount: number;
};
type InventoryFilters = {
    search: string;
    category_id: number | null;
    stock_status: 'all' | 'in_stock' | 'low_stock' | 'out_of_stock';
};

const props = defineProps<{
    variants: Paginated<Variant>;
    captureOptions: Variant[];
    summary: InventorySummary;
    filters: InventoryFilters;
}>();
const { can } = usePermission();
const modalOpen = ref(false);
const scannerSearch = ref('');
const selectedCategoryId = ref<number | ''>('');
const selectedSubcategoryId = ref<number | 'none' | ''>('');
const pageSizeOptions = [15, 25, 50, 100];
let searchTimeout: ReturnType<typeof setTimeout> | undefined;
const form = useForm({
    product_variant_id: '' as number | '',
    quantity: 1,
    unit_cost: '' as number | '',
    notes: '',
});
const filterForm = useForm({
    search: props.filters.search,
    category_id: props.filters.category_id ?? '',
    stock_status: props.filters.stock_status,
    variants_per_page: props.variants.per_page,
    variants_page: props.variants.current_page,
});

const categories = computed<CategoryOption[]>(() => {
    const options = new Map<number, string>();

    props.captureOptions.forEach((variant) => {
        options.set(variant.product.category_id, variant.product.category.name);
    });

    return Array.from(options, ([id, name]) => ({ id, name })).sort((first, second) => first.name.localeCompare(second.name));
});

const subcategories = computed<SubcategoryOption[]>(() => {
    if (selectedCategoryId.value === '') {
        return [];
    }

    const options = new Map<number | null, string>();

    props.captureOptions
        .filter((variant) => variant.product.category_id === selectedCategoryId.value)
        .forEach((variant) => {
            options.set(variant.product.subcategory_id, variant.product.subcategory?.name ?? 'No subcategory');
        });

    return Array.from(options, ([id, name]) => ({ id, name })).sort((first, second) => first.name.localeCompare(second.name));
});

const captureVariants = computed(() => {
    if (selectedCategoryId.value === '' || selectedSubcategoryId.value === '') {
        return [];
    }

    return props.captureOptions.filter((variant) => {
        const matchesCategory = variant.product.category_id === selectedCategoryId.value;
        const matchesSubcategory = selectedSubcategoryId.value === 'none'
            ? variant.product.subcategory_id === null
            : variant.product.subcategory_id === selectedSubcategoryId.value;

        return matchesCategory && matchesSubcategory;
    });
});

const hasInventoryFilters = computed(() =>
    Boolean(filterForm.search.trim()) || filterForm.category_id !== '' || filterForm.stock_status !== 'all',
);

watch(
    () => ({
        filters: props.filters,
        variantsPerPage: props.variants.per_page,
    }),
    ({ filters, variantsPerPage }) => {
        filterForm.search = filters.search;
        filterForm.category_id = filters.category_id ?? '';
        filterForm.stock_status = filters.stock_status;
        filterForm.variants_per_page = variantsPerPage;
    },
);

watch(
    selectedCategoryId,
    () => {
        selectedSubcategoryId.value = '';
        form.product_variant_id = '';
        form.clearErrors('product_variant_id');
    },
    { flush: 'sync' },
);

watch(
    selectedSubcategoryId,
    () => {
        form.product_variant_id = '';
        form.clearErrors('product_variant_id');
    },
    { flush: 'sync' },
);

function visitInventory(resetVariantsPage = false) {
    if (searchTimeout !== undefined) {
        clearTimeout(searchTimeout);
        searchTimeout = undefined;
    }

    filterForm.variants_page = resetVariantsPage ? 1 : props.variants.current_page;
    filterForm.get(route('inventory.index'), {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function scheduleInventorySearch() {
    if (searchTimeout !== undefined) {
        clearTimeout(searchTimeout);
    }

    searchTimeout = setTimeout(() => visitInventory(true), 300);
}

function changePageSize() {
    visitInventory(true);
}

function capture() {
    form.post('/inventory/capture', {
        onSuccess: () => {
            modalOpen.value = false;
            form.reset();
            form.quantity = 1;
        },
    });
}

function openCapture() {
    form.reset();
    form.clearErrors();
    form.quantity = 1;
    selectedCategoryId.value = '';
    selectedSubcategoryId.value = '';
    scannerSearch.value = '';
    modalOpen.value = true;
}

function findScannedVariant() {
    const code = scannerSearch.value.trim().toLowerCase();
    if (!code) return;
    const match = props.captureOptions.find((variant) => variant.sku.toLowerCase() === code || variant.barcode?.toLowerCase() === code);
    if (match) {
        selectedCategoryId.value = match.product.category_id;
        selectedSubcategoryId.value = match.product.subcategory_id ?? 'none';
        form.product_variant_id = match.id;
        form.clearErrors('product_variant_id');
    } else {
        form.product_variant_id = '';
        form.setError('product_variant_id', 'No variant matches this SKU or barcode.');
    }
}

function clearInventoryFilters() {
    filterForm.search = '';
    filterForm.category_id = '';
    filterForm.stock_status = 'all';
    visitInventory(true);
}

function clearInventorySearch() {
    filterForm.search = '';
    visitInventory(true);
}

function stockStatus(variant: Variant): { label: string; className: string } {
    if (variant.stock_quantity === 0) return { label: 'Out of stock', className: 'is-out-of-stock' };
    if (variant.stock_quantity <= variant.reorder_level) return { label: 'Low stock', className: 'is-low-stock' };
    return { label: 'In stock', className: 'is-in-stock' };
}
</script>

<template>
    <Head title="Stock Overview" />
    <AppLayout>
        <div class="container-fluid py-4 inventory-page">
            <header class="inventory-page-header">
                <div>
                    <span class="inventory-eyebrow"><Footprints :size="14" aria-hidden="true" /> Stock control</span>
                    <h1>Stock Overview</h1>
                    <p>Track shoe variants, spot stock that needs attention, and record deliveries.</p>
                </div>
                <button v-if="can('inventory.capture')" type="button" class="btn btn-primary inventory-capture-button" @click="openCapture">
                    <PackagePlus :size="17" aria-hidden="true" />
                    <span>Capture incoming stock</span>
                </button>
            </header>

            <section class="row g-3 mb-4 inventory-metrics" aria-label="Inventory summary">
                <div class="col-sm-6 col-xl-3">
                    <article class="inventory-metric-card">
                        <span class="inventory-metric-icon is-plum"><Footprints :size="19" aria-hidden="true" /></span>
                        <div class="inventory-metric-copy">
                            <span>Variants on this page</span>
                            <strong>{{ variants.data.length }}</strong>
                            <small>Page {{ variants.current_page }} of {{ variants.last_page }}</small>
                        </div>
                    </article>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <article class="inventory-metric-card">
                        <span class="inventory-metric-icon is-copper"><PackagePlus :size="19" aria-hidden="true" /></span>
                        <div class="inventory-metric-copy">
                            <span>Pairs on hand</span>
                            <strong>{{ summary.pairsOnHand }}</strong>
                            <small>Across all shoe sizes</small>
                        </div>
                    </article>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <article class="inventory-metric-card">
                        <span class="inventory-metric-icon is-warning"><CircleAlert :size="19" aria-hidden="true" /></span>
                        <div class="inventory-metric-copy">
                            <span>Low stock</span>
                            <strong>{{ summary.lowStockCount }}</strong>
                            <small>At or below reorder level</small>
                        </div>
                    </article>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <article class="inventory-metric-card">
                        <span class="inventory-metric-icon is-danger"><CircleAlert :size="19" aria-hidden="true" /></span>
                        <div class="inventory-metric-copy">
                            <span>Out of stock</span>
                            <strong>{{ summary.outOfStockCount }}</strong>
                            <small>Variants with no pairs left</small>
                        </div>
                    </article>
                </div>
            </section>

            <section class="card inventory-panel inventory-stock-panel" aria-labelledby="inventory-stock-heading">
                <div class="inventory-panel-header">
                    <div class="inventory-panel-title">
                        <span class="inventory-panel-icon"><SlidersHorizontal :size="18" aria-hidden="true" /></span>
                        <div>
                            <h2 id="inventory-stock-heading">Stock overview</h2>
                            <p>Search and filter the full variant list.</p>
                        </div>
                    </div>
                    <div class="inventory-result-count">
                        <strong>{{ variants.from ?? 0 }}-{{ variants.to ?? 0 }}</strong>
                        <span>of {{ variants.total }} variants</span>
                    </div>
                </div>

                <div class="inventory-filter-bar">
                    <div class="inventory-search-control">
                        <Search :size="17" aria-hidden="true" />
                        <input
                            id="inventory-search"
                            v-model="filterForm.search"
                            class="form-control"
                            type="search"
                            placeholder="Search style, colour, size, SKU or barcode"
                            aria-label="Search inventory"
                            @input="scheduleInventorySearch"
                            @keydown.enter.prevent="visitInventory(true)"
                        />
                        <button v-if="filterForm.search" type="button" aria-label="Clear inventory search" @click="clearInventorySearch">
                            <X :size="15" aria-hidden="true" />
                        </button>
                    </div>
                    <select
                        v-model.number="filterForm.category_id"
                        class="form-select inventory-filter-select"
                        aria-label="Filter inventory by category"
                        @change="visitInventory(true)"
                    >
                        <option value="">All categories</option>
                        <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
                    </select>
                    <select
                        v-model="filterForm.stock_status"
                        class="form-select inventory-filter-select"
                        aria-label="Filter inventory by stock status"
                        @change="visitInventory(true)"
                    >
                        <option value="all">All stock levels</option>
                        <option value="in_stock">In stock</option>
                        <option value="low_stock">Low stock</option>
                        <option value="out_of_stock">Out of stock</option>
                    </select>
                    <button v-if="hasInventoryFilters" type="button" class="inventory-clear-filters" @click="clearInventoryFilters">
                        <X :size="14" aria-hidden="true" />
                        Clear
                    </button>
                </div>

                <p class="inventory-mobile-hint">Swipe horizontally to see all stock details.</p>
                <div class="inventory-table-toolbar">
                    <label class="inventory-page-size-control">
                        Records per page
                        <select
                            v-model.number="filterForm.variants_per_page"
                            class="form-select form-select-sm"
                            aria-label="Inventory variants per page"
                            @change="changePageSize"
                        >
                            <option v-for="pageSize in pageSizeOptions" :key="pageSize" :value="pageSize">{{ pageSize }}</option>
                        </select>
                    </label>
                </div>
                <div class="table-responsive inventory-table-wrap">
                    <table class="table align-middle inventory-table mb-0">
                        <caption class="visually-hidden">Inventory stock by product variant</caption>
                        <thead>
                            <tr>
                                <th scope="col" class="text-center" aria-label="Row number">#</th>
                                <th scope="col">Style</th>
                                <th scope="col">Colour</th>
                                <th scope="col">Size</th>
                                <th scope="col">SKU / barcode</th>
                                <th scope="col">On hand</th>
                                <th scope="col">Reorder at</th>
                                <th scope="col">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(variant, index) in variants.data" :key="variant.id">
                                <td class="text-center text-secondary">{{ (variants.from ?? 1) + index }}</td>
                                <td class="inventory-product-cell">
                                    <div class="inventory-product-icon"><Footprints :size="16" aria-hidden="true" /></div>
                                    <div>
                                        <strong>{{ variant.product.name }}</strong>
                                        <small>{{ variant.product.category.name }}<span v-if="variant.product.subcategory"> · {{ variant.product.subcategory.name }}</span></small>
                                    </div>
                                </td>
                                <td>
                                    <span class="inventory-colour-cell">
                                        <span class="inventory-colour-swatch" :style="{ backgroundColor: variant.color.hex_code }" aria-hidden="true" />
                                        {{ variant.color.name }}
                                    </span>
                                </td>
                                <td><span class="inventory-size-pill">EU {{ variant.size.eu_size }}</span></td>
                                <td class="inventory-code-cell">
                                    <code>{{ variant.sku }}</code>
                                    <small>{{ variant.barcode || 'No barcode' }}</small>
                                </td>
                                <td>
                                    <span class="inventory-stock-quantity" :class="stockStatus(variant).className">{{ variant.stock_quantity }}</span>
                                    <span class="inventory-stock-unit">pairs</span>
                                </td>
                                <td>
                                    <strong class="inventory-reorder-value">{{ variant.reorder_level }}</strong>
                                    <small class="inventory-stock-unit">pairs</small>
                                </td>
                                <td><span class="inventory-status-badge" :class="stockStatus(variant).className">{{ stockStatus(variant).label }}</span></td>
                            </tr>
                            <tr v-if="variants.data.length === 0">
                                <td colspan="8">
                                    <div class="inventory-empty-state">
                                        <span><Search :size="19" aria-hidden="true" /></span>
                                        <strong>{{ summary.trackedVariants ? 'No matching variants' : 'No inventory to show yet' }}</strong>
                                        <small>{{ summary.trackedVariants ? 'Try another search or clear the selected filters.' : 'Product variants will appear here once they are added to the catalogue.' }}</small>
                                        <button v-if="hasInventoryFilters" type="button" @click="clearInventoryFilters">Clear filters</button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="inventory-pagination-footer">
                    <span>Showing {{ variants.from ?? 0 }}-{{ variants.to ?? 0 }} of {{ variants.total }} variants</span>
                    <ReportsPagination :links="variants.links" aria-label="Inventory variant pages" />
                </div>
            </section>

            <StaticModal v-if="can('inventory.capture')" v-model="modalOpen" title="Capture incoming inventory" size="lg">
                <form class="inventory-capture-form" @submit.prevent="capture">
                    <div class="inventory-capture-intro">
                        <span><PackagePlus :size="20" aria-hidden="true" /></span>
                        <div>
                            <strong>Record a delivery</strong>
                            <p>Choose the shoe variant and enter the number of pairs received.</p>
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                        <label class="form-label" for="capture-category">Category</label>
                        <select id="capture-category" v-model.number="selectedCategoryId" class="form-select">
                            <option value="">Select a category</option>
                            <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
                        </select>
                        </div>
                        <div class="col-md-6">
                        <label class="form-label" for="capture-subcategory">Subcategory</label>
                        <select id="capture-subcategory" v-model="selectedSubcategoryId" class="form-select" :disabled="selectedCategoryId === ''">
                            <option value="">Select a subcategory</option>
                            <option v-for="subcategory in subcategories" :key="subcategory.id ?? 'none'" :value="subcategory.id ?? 'none'">
                                {{ subcategory.name }}
                            </option>
                        </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="variant-select">Variant</label>
                        <select
                            id="variant-select"
                            v-model.number="form.product_variant_id"
                            class="form-select"
                            :class="errorClass(form.errors, 'product_variant_id')"
                            :disabled="selectedSubcategoryId === ''"
                        >
                            <option value="">Select a variant</option>
                            <option v-for="variant in captureVariants" :key="variant.id" :value="variant.id">
                                {{ variant.product.name }} / {{ variant.color.name }} / EU {{ variant.size.eu_size }} / {{ variant.sku }}
                            </option>
                        </select>
                        <div v-if="form.errors.product_variant_id" class="invalid-feedback">{{ form.errors.product_variant_id }}</div>
                    </div>
                    <div class="mb-3 inventory-scan-field">
                        <label class="form-label" for="variant-scan">Or scan SKU / barcode</label>
                        <div class="input-group">
                            <input id="variant-scan" v-model="scannerSearch" class="form-control" placeholder="Enter or scan a SKU/barcode" @keydown.enter.prevent="findScannedVariant" />
                            <button type="button" class="btn btn-outline-secondary" @click="findScannedVariant"><Search :size="15" aria-hidden="true" /> Find</button>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="capture-quantity">Incoming pairs</label>
                            <input id="capture-quantity" v-model.number="form.quantity" type="number" min="1" class="form-control" :class="errorClass(form.errors, 'quantity')" />
                            <div v-if="form.errors.quantity" class="invalid-feedback">{{ form.errors.quantity }}</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="capture-cost">Unit cost (optional)</label>
                            <input id="capture-cost" v-model.number="form.unit_cost" type="number" min="0" step="0.01" class="form-control" :class="errorClass(form.errors, 'unit_cost')" />
                            <div v-if="form.errors.unit_cost" class="invalid-feedback">{{ form.errors.unit_cost }}</div>
                        </div>
                    </div>
                    <div class="mt-3">
                        <label class="form-label" for="capture-notes">Notes (optional)</label>
                        <textarea id="capture-notes" v-model="form.notes" rows="2" class="form-control" :class="errorClass(form.errors, 'notes')" />
                        <div v-if="form.errors.notes" class="invalid-feedback">{{ form.errors.notes }}</div>
                    </div>
                    <div class="d-flex justify-content-end gap-2 mt-4">
                        <button type="button" class="btn btn-light" @click="modalOpen = false">Cancel</button>
                        <button type="submit" class="btn btn-primary" :disabled="form.processing">{{ form.processing ? 'Saving…' : 'Add stock' }}</button>
                    </div>
                </form>
            </StaticModal>
        </div>
    </AppLayout>
</template>

<style scoped>
.inventory-page {
    --inventory-accent: #78283d;
    --inventory-copper: #b97946;
    --inventory-ink: #38252c;
    --inventory-muted: #817873;
    --inventory-border: #ece5df;
}

.inventory-page-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1.25rem;
    margin-bottom: 1.5rem;
}

.inventory-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    margin-bottom: 0.35rem;
    color: var(--inventory-accent);
    font-size: 0.68rem;
    font-weight: 800;
    letter-spacing: 0.11em;
    text-transform: uppercase;
}

.inventory-page-header h1 {
    margin-bottom: 0.25rem;
    color: var(--inventory-ink);
    font-size: clamp(1.7rem, 2.4vw, 2.15rem);
    font-weight: 750;
}

.inventory-page-header p {
    margin: 0;
    color: var(--inventory-muted);
    font-size: 0.88rem;
}

.inventory-capture-button {
    display: inline-flex;
    min-height: 2.8rem;
    align-items: center;
    gap: 0.55rem;
    padding: 0.65rem 1rem;
    white-space: nowrap;
}

.inventory-metric-card {
    display: flex;
    min-height: 7rem;
    align-items: flex-start;
    gap: 0.85rem;
    padding: 1rem;
    border: 1px solid var(--inventory-border);
    border-radius: 1rem;
    background: #fff;
    box-shadow: 0 0.35rem 1rem rgba(63, 39, 29, 0.045);
}

.inventory-metric-icon,
.inventory-panel-icon,
.inventory-product-icon {
    display: grid;
    flex: 0 0 auto;
    place-items: center;
    border-radius: 0.8rem;
}

.inventory-metric-icon {
    width: 2.65rem;
    height: 2.65rem;
}

.inventory-metric-icon.is-plum {
    color: var(--inventory-accent);
    background: #f7edf0;
}

.inventory-metric-icon.is-copper {
    color: #96603a;
    background: #fbf1e8;
}

.inventory-metric-icon.is-warning {
    color: #94631d;
    background: #fff5df;
}

.inventory-metric-icon.is-danger {
    color: #a63d4d;
    background: #fff0f2;
}

.inventory-metric-copy {
    display: flex;
    min-width: 0;
    flex-direction: column;
}

.inventory-metric-copy > span {
    color: #786a64;
    font-size: 0.72rem;
    font-weight: 650;
}

.inventory-metric-copy > strong {
    margin-top: 0.15rem;
    color: var(--inventory-ink);
    font-size: 1.55rem;
    font-weight: 800;
    line-height: 1.15;
}

.inventory-metric-copy > small {
    margin-top: 0.3rem;
    color: #9a8b86;
    font-size: 0.65rem;
}

.inventory-panel {
    overflow: hidden;
    margin-bottom: 1.25rem;
    border: 1px solid var(--inventory-border) !important;
    border-radius: 1rem !important;
    background: #fff;
    box-shadow: 0 0.45rem 1.35rem rgba(63, 39, 29, 0.05) !important;
}

.inventory-panel-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding: 1.1rem 1.25rem;
}

.inventory-panel-title {
    display: flex;
    min-width: 0;
    align-items: center;
    gap: 0.75rem;
}

.inventory-panel-icon {
    width: 2.55rem;
    height: 2.55rem;
    color: var(--inventory-accent);
    background: #f7edf0;
}

.inventory-panel-title h2 {
    margin: 0;
    color: var(--inventory-ink);
    font-size: 0.98rem;
    font-weight: 750;
}

.inventory-panel-title p {
    margin: 0.18rem 0 0;
    color: var(--inventory-muted);
    font-size: 0.72rem;
}

.inventory-result-count {
    display: flex;
    flex: 0 0 auto;
    align-items: baseline;
    gap: 0.3rem;
    color: #8e7d75;
    font-size: 0.7rem;
}

.inventory-result-count strong {
    color: var(--inventory-accent);
    font-size: 0.86rem;
}

.inventory-filter-bar {
    display: grid;
    grid-template-columns: minmax(14rem, 1.6fr) minmax(10rem, 0.85fr) minmax(10rem, 0.85fr) auto;
    align-items: center;
    gap: 0.65rem;
    padding: 0 1.25rem 1rem;
}

.inventory-search-control {
    position: relative;
    display: flex;
    min-width: 0;
    align-items: center;
}

.inventory-search-control > svg {
    position: absolute;
    left: 0.8rem;
    z-index: 1;
    color: #a18d84;
    pointer-events: none;
}

.inventory-search-control .form-control {
    min-width: 0;
    padding-right: 2.5rem;
    padding-left: 2.45rem;
    font-size: 0.78rem;
}

.inventory-search-control > button {
    position: absolute;
    right: 0.45rem;
    display: grid;
    width: 1.75rem;
    height: 1.75rem;
    place-items: center;
    border: 0;
    border-radius: 0.45rem;
    color: #8e7d75;
    background: transparent;
}

.inventory-search-control > button:hover {
    color: var(--inventory-accent);
    background: #f7edf0;
}

.inventory-filter-select {
    min-width: 0;
    min-height: 2.7rem;
    color: #61534e;
    font-size: 0.76rem;
}

.inventory-table-toolbar {
    display: flex;
    justify-content: flex-end;
    padding: 0 1.25rem 0.65rem;
}

.inventory-page-size-control {
    display: flex;
    align-items: center;
    gap: 0.55rem;
    margin: 0;
    color: #8e7d75;
    font-size: 0.7rem;
    white-space: nowrap;
}

.inventory-page-size-control select {
    width: auto;
    min-width: 4.5rem;
}

.inventory-clear-filters {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.3rem;
    min-height: 2.5rem;
    padding: 0.4rem 0.55rem;
    border: 0;
    border-radius: 0.6rem;
    color: #8d5c66;
    background: transparent;
    font-size: 0.72rem;
    font-weight: 650;
    white-space: nowrap;
}

.inventory-clear-filters:hover {
    color: var(--inventory-accent);
    background: #f7edf0;
}

.inventory-table-wrap {
    border-top: 1px solid #f0e9e5;
}

.inventory-pagination-footer {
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

.inventory-pagination-footer label {
    display: flex;
    align-items: center;
    gap: 0.55rem;
    white-space: nowrap;
}

.inventory-pagination-footer select {
    width: auto;
    min-width: 4.5rem;
}

.inventory-pagination-footer :deep(nav) {
    width: 100%;
    margin-top: 0 !important;
}

.inventory-table {
    min-width: 850px;
    --bs-table-color: #54454b;
    --bs-table-bg: #fff;
    --bs-table-border-color: #f0e9e5;
}

.inventory-table thead th {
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

.inventory-table tbody td {
    padding: 0.8rem 0.9rem;
    border-color: #f2ece8;
    font-size: 0.77rem;
    vertical-align: middle;
}

.inventory-table tbody tr {
    transition: background-color 140ms ease;
}

.inventory-table tbody tr:hover {
    --bs-table-bg: #fdf9f7;
}

.inventory-product-cell {
    display: flex;
    min-width: 12rem;
    align-items: center;
    gap: 0.65rem;
}

.inventory-product-cell > div:last-child {
    display: flex;
    min-width: 0;
    flex-direction: column;
    gap: 0.18rem;
}

.inventory-product-cell strong {
    color: #413038;
    font-size: 0.78rem;
    font-weight: 700;
}

.inventory-product-cell small,
.inventory-code-cell small {
    display: block;
    color: #92837d;
    font-size: 0.65rem;
}

.inventory-product-icon {
    width: 2.2rem;
    height: 2.2rem;
    color: var(--inventory-accent);
    background: #f7edf0;
}

.inventory-colour-cell {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    white-space: nowrap;
}

.inventory-colour-swatch {
    width: 1rem;
    height: 1rem;
    flex: 0 0 1rem;
    border: 1px solid rgba(42, 30, 34, 0.2);
    border-radius: 50%;
    box-shadow: inset 0 0 0 2px rgba(255, 255, 255, 0.3);
}

.inventory-size-pill {
    display: inline-flex;
    align-items: center;
    padding: 0.25rem 0.45rem;
    border: 1px solid #eee6e1;
    border-radius: 0.5rem;
    color: #6b585f;
    background: #fffdfa;
    font-size: 0.7rem;
    font-weight: 700;
    white-space: nowrap;
}

.inventory-code-cell code {
    color: #684553;
    font-size: 0.72rem;
    font-weight: 650;
    white-space: nowrap;
}

.inventory-stock-quantity {
    color: #413038;
    font-size: 0.9rem;
    font-weight: 800;
}

.inventory-stock-quantity.is-low-stock {
    color: #94631d;
}

.inventory-stock-quantity.is-out-of-stock {
    color: #a63d4d;
}

.inventory-stock-unit {
    display: inline-block;
    margin-left: 0.25rem;
    color: #9a8b86;
    font-size: 0.64rem;
}

.inventory-reorder-value {
    color: #54454b;
    font-size: 0.76rem;
}

.inventory-status-badge {
    display: inline-flex;
    align-items: center;
    padding: 0.28rem 0.55rem;
    border-radius: 999px;
    font-size: 0.64rem;
    font-weight: 750;
    white-space: nowrap;
}

.inventory-status-badge.is-in-stock {
    color: #276047;
    background: #eaf5ee;
}

.inventory-status-badge.is-low-stock {
    color: #8a5b16;
    background: #fff3d8;
}

.inventory-status-badge.is-out-of-stock {
    color: #9b3346;
    background: #ffedf0;
}

.inventory-empty-state {
    display: flex;
    min-height: 13rem;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 0.4rem;
    padding: 1.5rem;
    text-align: center;
}

.inventory-empty-state > span {
    display: grid;
    width: 2.65rem;
    height: 2.65rem;
    margin-bottom: 0.2rem;
    place-items: center;
    border-radius: 0.8rem;
    color: var(--inventory-accent);
    background: #f7edf0;
}

.inventory-empty-state > strong {
    color: var(--inventory-ink);
    font-size: 0.82rem;
}

.inventory-empty-state > small {
    max-width: 25rem;
    color: #92837d;
    font-size: 0.7rem;
}

.inventory-empty-state > button {
    margin-top: 0.3rem;
    padding: 0.35rem 0.65rem;
    border: 1px solid #e8dce0;
    border-radius: 0.55rem;
    color: var(--inventory-accent);
    background: #fff;
    font-size: 0.7rem;
    font-weight: 700;
}

.inventory-mobile-hint {
    display: none;
}

.inventory-capture-form {
    display: flex;
    flex-direction: column;
    gap: 0.2rem;
}

.inventory-capture-intro {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    margin-bottom: 0.6rem;
    padding: 0.85rem;
    border: 1px solid #f0e7e2;
    border-radius: 0.85rem;
    background: linear-gradient(120deg, #fffdfa, #fbf4f4);
}

.inventory-capture-intro > span {
    display: grid;
    width: 2.5rem;
    height: 2.5rem;
    flex: 0 0 auto;
    place-items: center;
    border-radius: 0.7rem;
    color: var(--inventory-accent);
    background: #f7edf0;
}

.inventory-capture-intro strong {
    color: var(--inventory-ink);
    font-size: 0.82rem;
}

.inventory-capture-intro p {
    margin: 0.12rem 0 0;
    color: #8e7d75;
    font-size: 0.7rem;
}

.inventory-scan-field .input-group {
    flex-wrap: nowrap;
}

.inventory-scan-field .btn {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
}

.inventory-capture-form .form-label {
    margin-bottom: 0.35rem;
}

.inventory-capture-form .form-control,
.inventory-capture-form .form-select {
    font-size: 0.82rem;
}

.dark .inventory-page-header h1,
.dark .inventory-metric-copy > strong,
.dark .inventory-panel-title h2,
.dark .inventory-product-cell strong,
.dark .inventory-reorder-value,
.dark .inventory-empty-state > strong,
.dark .inventory-capture-intro strong {
    color: #f1e9e3;
}

.dark .inventory-page-header p,
.dark .inventory-panel-title p,
.dark .inventory-metric-copy > small,
.dark .inventory-product-cell small,
.dark .inventory-code-cell small,
.dark .inventory-capture-intro p {
    color: #b7aaa3;
}

.dark .inventory-metric-card,
.dark .inventory-panel {
    border-color: #34313a !important;
    background: #1d2029;
}

.dark .inventory-metric-copy > span,
.dark .inventory-result-count,
.dark .inventory-table {
    color: #c3b9b1;
}

.dark .inventory-metric-icon.is-plum,
.dark .inventory-panel-icon,
.dark .inventory-product-icon,
.dark .inventory-empty-state > span {
    color: #f0c1cb;
    background: rgba(120, 40, 61, 0.2);
}

.dark .inventory-metric-icon.is-copper {
    color: #e0b28f;
    background: rgba(185, 121, 70, 0.16);
}

.dark .inventory-metric-icon.is-warning {
    color: #e8c178;
    background: rgba(148, 99, 29, 0.18);
}

.dark .inventory-metric-icon.is-danger {
    color: #f0a3b0;
    background: rgba(166, 61, 77, 0.18);
}

.dark .inventory-filter-select,
.dark .inventory-search-control .form-control {
    border-color: #414856;
    color: #f1e9e3;
    background-color: #1c222d;
}

.dark .inventory-pagination-footer {
    border-color: #34313a;
    color: #c3b9b1;
}

.dark .inventory-pagination-footer select {
    border-color: #414856;
    color: #f1e9e3;
    background-color: #1c222d;
}

.dark .inventory-page-size-control {
    color: #c3b9b1;
}

.dark .inventory-page-size-control select {
    border-color: #414856;
    color: #f1e9e3;
    background-color: #1c222d;
}

.dark .inventory-table-wrap {
    border-color: #34313a;
}

.dark .inventory-table {
    --bs-table-color: #eee8e2;
    --bs-table-bg: #1d2029;
    --bs-table-border-color: #34313a;
}

.dark .inventory-table thead th {
    color: #c3b9b1;
    background: #222834;
}

.dark .inventory-table tbody tr:hover {
    --bs-table-bg: #252b37;
}

.dark .inventory-size-pill {
    border-color: #414856;
    color: #ded2cb;
    background: #252b37;
}

.dark .inventory-code-cell code,
.dark .inventory-stock-quantity {
    color: #eee8e2;
}

.dark .inventory-stock-quantity.is-low-stock {
    color: #e8c178;
}

.dark .inventory-stock-quantity.is-out-of-stock {
    color: #f0a3b0;
}

.dark .inventory-status-badge.is-in-stock {
    color: #a5d6b8;
    background: rgba(39, 96, 71, 0.24);
}

.dark .inventory-status-badge.is-low-stock {
    color: #e8c178;
    background: rgba(138, 91, 22, 0.24);
}

.dark .inventory-status-badge.is-out-of-stock {
    color: #f0a3b0;
    background: rgba(155, 51, 70, 0.22);
}

.dark .inventory-empty-state > small {
    color: #b7aaa3;
}

.dark .inventory-empty-state > button {
    border-color: #5b3e48;
    color: #f0c1cb;
    background: #252b37;
}

.dark .inventory-capture-intro {
    border-color: #3b3438;
    background: linear-gradient(120deg, #29262d, #24232a);
}

.dark .inventory-capture-intro > span {
    color: #f0c1cb;
    background: #453039;
}

@media (max-width: 991.98px) {
    .inventory-filter-bar {
        grid-template-columns: minmax(0, 1fr) minmax(10rem, 0.8fr);
    }

    .inventory-clear-filters {
        justify-self: start;
    }
}

@media (max-width: 767.98px) {
    .inventory-page-header {
        align-items: flex-start;
        flex-direction: column;
        gap: 0.9rem;
    }

    .inventory-capture-button {
        width: 100%;
        justify-content: center;
    }

    .inventory-metric-card {
        min-height: 6.4rem;
        padding: 0.85rem;
    }

    .inventory-panel-header {
        padding: 0.95rem 1rem;
    }

    .inventory-filter-bar {
        grid-template-columns: 1fr;
        padding: 0 1rem 0.9rem;
    }

    .inventory-filter-select {
        width: 100%;
    }

    .inventory-table-toolbar {
        justify-content: flex-start;
        padding: 0 1rem 0.65rem;
    }

    .inventory-pagination-footer {
        align-items: flex-start;
        flex-direction: column;
        padding: 0.85rem 1rem;
    }

    .inventory-pagination-footer :deep(nav) {
        justify-content: flex-start !important;
    }

    .inventory-mobile-hint {
        display: block;
        margin: 0;
        padding: 0 1rem 0.55rem;
        color: #9a8b86;
        font-size: 0.64rem;
    }

    .inventory-table thead th {
        padding: 0.7rem;
    }

    .inventory-table tbody td {
        padding: 0.7rem;
    }
}

@media (max-width: 420px) {
    .inventory-page-header p {
        max-width: 22rem;
        font-size: 0.8rem;
    }

    .inventory-result-count {
        flex-direction: column;
        align-items: flex-end;
        gap: 0;
    }

    .inventory-panel-header {
        align-items: flex-start;
    }

    .inventory-panel-title {
        gap: 0.55rem;
    }

    .inventory-panel-icon {
        width: 2.25rem;
        height: 2.25rem;
    }

    .inventory-panel-title h2 {
        font-size: 0.88rem;
    }
}
</style>
