<script setup lang="ts">
import ReportsPagination from '@/components/ReportsPagination.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { useForm } from '@inertiajs/vue3';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, History } from 'lucide-vue-next';
import { watch } from 'vue';

type Movement = {
    id: number;
    movement_type: string;
    quantity_change: number;
    notes: string | null;
    created_at: string;
    product_variant: { sku: string; product: { name: string } };
};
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

const props = defineProps<{ movements: Paginated<Movement> }>();
const pageSizeOptions = [15, 25, 50, 100];
const form = useForm({
    movements_per_page: props.movements.per_page,
    movements_page: props.movements.current_page,
});

watch(
    () => props.movements.per_page,
    (perPage) => {
        form.movements_per_page = perPage;
    },
);

function changePageSize() {
    form.movements_page = 1;
    form.get(route('inventory.movements'), {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}
</script>

<template>
    <Head title="Recent Stock Movements" />
    <AppLayout>
        <div class="container-fluid py-4 inventory-page">
            <header class="inventory-page-header">
                <div>
                    <span class="inventory-eyebrow"><History :size="14" aria-hidden="true" /> Inventory activity</span>
                    <h1>Recent Stock Movements</h1>
                    <p>Review deliveries and other recorded changes to stock.</p>
                </div>
                <Link :href="route('inventory.index')" class="btn btn-outline-primary inventory-overview-link">
                    <History :size="16" aria-hidden="true" />
                    <span>Stock Overview</span>
                </Link>
            </header>

            <section class="card inventory-panel inventory-movements-panel" aria-labelledby="inventory-movements-heading">
                <div class="inventory-panel-header">
                    <div class="inventory-panel-title">
                        <span class="inventory-panel-icon is-history"><History :size="18" aria-hidden="true" /></span>
                        <div>
                            <h2 id="inventory-movements-heading">Recent stock movements</h2>
                            <p>A record of deliveries and stock changes.</p>
                        </div>
                    </div>
                    <div class="inventory-result-count">
                        <strong>{{ movements.total }}</strong>
                        <span>{{ movements.total === 1 ? 'movement' : 'movements' }}</span>
                    </div>
                </div>

                <p class="inventory-mobile-hint">Swipe horizontally to review movement details.</p>
                <div class="inventory-table-toolbar">
                    <label class="inventory-page-size-control">
                        Records per page
                        <select
                            v-model.number="form.movements_per_page"
                            class="form-select form-select-sm"
                            aria-label="Stock movements per page"
                            @change="changePageSize"
                        >
                            <option v-for="pageSize in pageSizeOptions" :key="pageSize" :value="pageSize">{{ pageSize }}</option>
                        </select>
                    </label>
                </div>

                <div class="table-responsive inventory-table-wrap">
                    <table class="table align-middle inventory-movement-table mb-0">
                        <caption class="visually-hidden">Recent inventory movement history</caption>
                        <thead>
                            <tr>
                                <th scope="col" class="text-center" aria-label="Row number">#</th>
                                <th scope="col">Date and time</th>
                                <th scope="col">Style / SKU</th>
                                <th scope="col">Movement</th>
                                <th scope="col">Change</th>
                                <th scope="col">Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(movement, index) in movements.data" :key="movement.id">
                                <td class="text-center text-secondary">{{ (movements.from ?? 1) + index }}</td>
                                <td>
                                    <time class="inventory-movement-date" :datetime="movement.created_at">
                                        <span>{{ new Date(movement.created_at).toLocaleDateString() }}</span>
                                        <small>{{ new Date(movement.created_at).toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' }) }}</small>
                                    </time>
                                </td>
                                <td class="inventory-product-cell">
                                    <div>
                                        <strong>{{ movement.product_variant.product.name }}</strong>
                                        <small>{{ movement.product_variant.sku }}</small>
                                    </div>
                                </td>
                                <td>
                                    <span class="inventory-movement-type" :class="movement.quantity_change > 0 ? 'is-incoming' : 'is-outgoing'">
                                        {{ movement.movement_type.replaceAll('_', ' ') }}
                                    </span>
                                </td>
                                <td>
                                    <span class="inventory-movement-change" :class="movement.quantity_change > 0 ? 'is-incoming' : 'is-outgoing'">
                                        <ArrowUp v-if="movement.quantity_change > 0" :size="14" aria-hidden="true" />
                                        <ArrowDown v-else :size="14" aria-hidden="true" />
                                        {{ movement.quantity_change > 0 ? '+' : '' }}{{ movement.quantity_change }}
                                    </span>
                                </td>
                                <td>
                                    <span class="inventory-movement-notes" :title="movement.notes || undefined">
                                        {{ movement.notes || 'No notes' }}
                                    </span>
                                </td>
                            </tr>
                            <tr v-if="movements.data.length === 0">
                                <td colspan="6">
                                    <div class="inventory-empty-state inventory-movement-empty">
                                        <span><History :size="19" aria-hidden="true" /></span>
                                        <strong>No stock movements recorded</strong>
                                        <small>Incoming deliveries and other changes will appear here.</small>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="inventory-pagination-footer">
                    <span>Showing {{ movements.from ?? 0 }}-{{ movements.to ?? 0 }} of {{ movements.total }} movements</span>
                    <ReportsPagination :links="movements.links" aria-label="Inventory movement pages" />
                </div>
            </section>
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

.inventory-overview-link {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    white-space: nowrap;
}

.inventory-panel {
    overflow: hidden;
    margin-bottom: 0;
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
    display: grid;
    flex: 0 0 auto;
    width: 2.55rem;
    height: 2.55rem;
    place-items: center;
    border-radius: 0.8rem;
    color: #96603a;
    background: #fbf1e8;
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

.inventory-mobile-hint {
    display: none;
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

.inventory-table-wrap {
    border-top: 1px solid #f0e9e5;
}

.inventory-movement-table {
    min-width: 760px;
    --bs-table-color: #54454b;
    --bs-table-bg: #fff;
    --bs-table-border-color: #f0e9e5;
}

.inventory-movement-table thead th {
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

.inventory-movement-table tbody td {
    padding: 0.8rem 0.9rem;
    border-color: #f2ece8;
    font-size: 0.77rem;
    vertical-align: middle;
}

.inventory-movement-table tbody tr {
    transition: background-color 140ms ease;
}

.inventory-movement-table tbody tr:hover {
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

.inventory-product-cell small {
    display: block;
    color: #92837d;
    font-size: 0.65rem;
}

.inventory-movement-date {
    display: flex;
    flex-direction: column;
    gap: 0.16rem;
    color: #54454b;
    font-size: 0.73rem;
    white-space: nowrap;
}

.inventory-movement-date small {
    color: #92837d;
    font-size: 0.64rem;
}

.inventory-movement-type {
    display: inline-flex;
    align-items: center;
    padding: 0.28rem 0.55rem;
    border-radius: 999px;
    font-size: 0.64rem;
    font-weight: 750;
    white-space: nowrap;
}

.inventory-movement-type.is-incoming {
    color: #276047;
    background: #eaf5ee;
}

.inventory-movement-type.is-outgoing {
    color: #9b3346;
    background: #ffedf0;
}

.inventory-movement-change {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    font-size: 0.78rem;
    font-weight: 800;
    white-space: nowrap;
}

.inventory-movement-change.is-incoming {
    color: #276047;
}

.inventory-movement-change.is-outgoing {
    color: #a63d4d;
}

.inventory-movement-notes {
    display: block;
    max-width: 18rem;
    overflow: hidden;
    color: #766861;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.inventory-empty-state {
    display: flex;
    min-height: 10rem;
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

.inventory-pagination-footer :deep(nav) {
    width: 100%;
    margin-top: 0 !important;
}

.dark .inventory-page-header h1,
.dark .inventory-panel-title h2,
.dark .inventory-product-cell strong,
.dark .inventory-empty-state > strong {
    color: #f1e9e3;
}

.dark .inventory-page-header p,
.dark .inventory-panel-title p,
.dark .inventory-product-cell small,
.dark .inventory-movement-date small,
.dark .inventory-movement-notes,
.dark .inventory-empty-state > small {
    color: #b7aaa3;
}

.dark .inventory-panel {
    border-color: #34313a !important;
    background: #1d2029;
}

.dark .inventory-panel-icon,
.dark .inventory-empty-state > span {
    color: #e0b28f;
    background: rgba(185, 121, 70, 0.16);
}

.dark .inventory-result-count,
.dark .inventory-movement-table {
    color: #c3b9b1;
}

.dark .inventory-page-size-control,
.dark .inventory-pagination-footer {
    color: #c3b9b1;
}

.dark .inventory-page-size-control select {
    border-color: #414856;
    color: #f1e9e3;
    background-color: #1c222d;
}

.dark .inventory-table-wrap,
.dark .inventory-pagination-footer {
    border-color: #34313a;
}

.dark .inventory-movement-table {
    --bs-table-color: #eee8e2;
    --bs-table-bg: #1d2029;
    --bs-table-border-color: #34313a;
}

.dark .inventory-movement-table thead th {
    color: #c3b9b1;
    background: #222834;
}

.dark .inventory-movement-table tbody tr:hover {
    --bs-table-bg: #252b37;
}

.dark .inventory-movement-date {
    color: #eee8e2;
}

.dark .inventory-movement-type.is-incoming {
    color: #a5d6b8;
    background: rgba(39, 96, 71, 0.24);
}

.dark .inventory-movement-type.is-outgoing {
    color: #f0a3b0;
    background: rgba(155, 51, 70, 0.22);
}

.dark .inventory-movement-change.is-incoming {
    color: #a5d6b8;
}

.dark .inventory-movement-change.is-outgoing {
    color: #f0a3b0;
}

@media (max-width: 767.98px) {
    .inventory-page-header {
        align-items: flex-start;
        flex-direction: column;
        gap: 0.9rem;
    }

    .inventory-overview-link {
        width: 100%;
        justify-content: center;
    }

    .inventory-panel-header {
        padding: 0.95rem 1rem;
    }

    .inventory-mobile-hint {
        display: block;
        margin: 0;
        padding: 0 1rem 0.55rem;
        color: #9a8b86;
        font-size: 0.64rem;
    }

    .inventory-table-toolbar {
        justify-content: flex-start;
        padding: 0 1rem 0.65rem;
    }

    .inventory-movement-table thead th,
    .inventory-movement-table tbody td {
        padding: 0.7rem;
    }

    .inventory-pagination-footer {
        align-items: flex-start;
        flex-direction: column;
        padding: 0.85rem 1rem;
    }

    .inventory-pagination-footer :deep(nav) {
        justify-content: flex-start !important;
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
