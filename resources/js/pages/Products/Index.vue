<script setup lang="ts">
import StaticModal from '@/components/pos/StaticModal.vue';
import ReportsPagination from '@/components/ReportsPagination.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { usePermission } from '@/composables/usePermission';
import { errorClass, fieldError } from '@/lib/form-errors';
import { useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { Head } from '@inertiajs/vue3';
import { CircleAlert, Footprints, PackagePlus, Search, X } from 'lucide-vue-next';

type Category = { id: number; name: string };
type Subcategory = { id: number; category_id: number; name: string };
type Color = { id: number; name: string; hex_code: string };
type Size = { id: number; eu_size: number | string };
type Variant = {
    id?: number;
    color_id: number | '';
    size_id: number | '';
    sku: string;
    barcode: string;
    cost_price?: number | '';
    retail_price: number | '';
    wholesale_price: number | '';
    reorder_level: number | '';
    color?: Color;
    size?: Size;
};
type Product = {
    id: number;
    category_id: number;
    subcategory_id: number | null;
    name: string;
    brand: string | null;
    description: string | null;
    image_path: string | null;
    is_active: boolean;
    category: Category;
    subcategory: Subcategory | null;
    variants: Variant[];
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
type ProductForm = {
    category_id: number | '';
    subcategory_id: number | '';
    name: string;
    brand: string;
    description: string;
    is_active: boolean;
    image: File | null;
    variants: Variant[];
};

const props = defineProps<{
    products: Paginated<Product>;
    categories: Category[];
    subcategories: Subcategory[];
    colors: Color[];
    sizes: Size[];
    filters: { search: string };
}>();

const { can } = usePermission();
const modalOpen = ref(false);
const editingId = ref<number | null>(null);
const currentImagePath = ref<string | null>(null);
const pageSizeOptions = [15, 25, 50, 100];
let searchTimeout: ReturnType<typeof setTimeout> | undefined;
const filterForm = useForm({
    search: props.filters.search,
    products_per_page: props.products.per_page,
    products_page: props.products.current_page,
});
const form = useForm<ProductForm>({
    category_id: '',
    subcategory_id: '',
    name: '',
    brand: '',
    description: '',
    is_active: true,
    image: null,
    variants: [],
});

const availableSubcategories = computed(() =>
    props.subcategories.filter((subcategory) => subcategory.category_id === Number(form.category_id)),
);
const hasSearch = computed(() => filterForm.search.trim() !== '');
const imagePreview = computed(() => {
    if (form.image) return URL.createObjectURL(form.image);
    return currentImagePath.value ? `/storage/${currentImagePath.value}` : null;
});

watch(
    () => ({
        search: props.filters.search,
        perPage: props.products.per_page,
        currentPage: props.products.current_page,
    }),
    ({ search, perPage, currentPage }) => {
        filterForm.search = search;
        filterForm.products_per_page = perPage;
        filterForm.products_page = currentPage;
    },
);

function visitProducts(resetPage = false) {
    if (searchTimeout !== undefined) {
        clearTimeout(searchTimeout);
        searchTimeout = undefined;
    }

    filterForm.products_page = resetPage ? 1 : props.products.current_page;
    filterForm.get(route('products.index'), {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function scheduleProductSearch() {
    if (searchTimeout !== undefined) {
        clearTimeout(searchTimeout);
    }

    searchTimeout = setTimeout(() => visitProducts(true), 300);
}

function clearProductSearch() {
    filterForm.search = '';
    visitProducts(true);
}

function changePageSize() {
    visitProducts(true);
}

function priceRange(product: Product): string {
    const prices = product.variants
        .map((variant) => Number(variant.retail_price))
        .filter((price) => Number.isFinite(price));

    if (prices.length === 0) {
        return '—';
    }

    const minimum = Math.min(...prices);
    const maximum = Math.max(...prices);

    return minimum === maximum ? formatPrice(minimum) : `${formatPrice(minimum)} – ${formatPrice(maximum)}`;
}

function formatPrice(price: number): string {
    return new Intl.NumberFormat('en-KE', {
        style: 'currency',
        currency: 'KES',
        maximumFractionDigits: 2,
    }).format(price);
}

function variantColorCount(product: Product): number {
    return new Set(product.variants.map((variant) => variant.color_id)).size;
}

function variantSizeCount(product: Product): number {
    return new Set(product.variants.map((variant) => variant.size_id)).size;
}

function blankVariant(): Variant {
    return {
        color_id: props.colors[0]?.id ?? '',
        size_id: props.sizes[0]?.id ?? '',
        sku: '',
        barcode: '',
        cost_price: '',
        retail_price: '',
        wholesale_price: '',
        reorder_level: 0,
    };
}

function startCreate() {
    editingId.value = null;
    currentImagePath.value = null;
    form.reset();
    form.clearErrors();
    form.is_active = true;
    form.variants = [blankVariant()];
    modalOpen.value = true;
}

function startEdit(product: Product) {
    editingId.value = product.id;
    currentImagePath.value = product.image_path;
    form.clearErrors();
    form.category_id = product.category_id;
    form.subcategory_id = product.subcategory_id ?? '';
    form.name = product.name;
    form.brand = product.brand ?? '';
    form.description = product.description ?? '';
    form.is_active = product.is_active;
    form.image = null;
    form.variants = product.variants.map((variant) => ({
        id: variant.id,
        color_id: variant.color_id,
        size_id: variant.size_id,
        sku: variant.sku,
        barcode: variant.barcode ?? '',
        cost_price: Number(variant.cost_price ?? 0),
        retail_price: Number(variant.retail_price ?? 0),
        wholesale_price: Number(variant.wholesale_price ?? 0),
        reorder_level: variant.reorder_level ?? 0,
    }));
    modalOpen.value = true;
}

function addVariant() {
    form.variants.push(blankVariant());
}

function removeVariant(index: number) {
    form.variants.splice(index, 1);
}

function setImage(event: Event) {
    form.image = (event.target as HTMLInputElement).files?.[0] ?? null;
}

function submit() {
    const url = editingId.value ? `/products/${editingId.value}` : '/products';
    form.transform((data) => (editingId.value ? { ...data, _method: 'put' } : data));
    form.post(url, {
        forceFormData: true,
        onSuccess: () => {
            modalOpen.value = false;
            form.reset();
        },
    });
}
</script>

<template>
    <Head title="Products" />
    <AppLayout>
        <div class="container-fluid py-4 products-page">
            <header class="products-page-header">
                <div>
                    <span class="products-eyebrow"><Footprints :size="15" aria-hidden="true" /> Catalog management</span>
                    <h1>Products</h1>
                    <p>Manage shoe styles, pricing variants, and availability. Pair quantities are managed in Inventory.</p>
                </div>
                <button v-if="can('products.manage')" type="button" class="btn btn-primary products-add-button" @click="startCreate">
                    <PackagePlus :size="17" aria-hidden="true" />
                    <span>Add shoe style</span>
                </button>
            </header>

            <section class="products-panel" aria-labelledby="products-list-heading">
                <div class="products-panel-header">
                    <div class="products-panel-title">
                        <span class="products-panel-icon"><Footprints :size="19" aria-hidden="true" /></span>
                        <div>
                            <h2 id="products-list-heading">Product catalogue</h2>
                            <p>Browse, search, and maintain your styles.</p>
                        </div>
                    </div>
                    <span class="products-result-count">
                        <strong>{{ products.total }}</strong>
                        {{ products.total === 1 ? 'style' : 'styles' }}
                    </span>
                </div>

                <div class="products-toolbar">
                    <form class="products-search-form" role="search" @submit.prevent="visitProducts(true)">
                        <div class="products-search-control">
                            <Search :size="17" aria-hidden="true" />
                            <input
                                v-model="filterForm.search"
                                class="form-control"
                                type="search"
                                placeholder="Search style, brand, category or subcategory"
                                aria-label="Search products"
                                @input="scheduleProductSearch"
                            />
                            <button v-if="hasSearch" type="button" aria-label="Clear product search" @click="clearProductSearch">
                                <X :size="15" aria-hidden="true" />
                            </button>
                        </div>
                    </form>
                    <label class="products-page-size">
                        Records per page
                        <select
                            v-model.number="filterForm.products_per_page"
                            class="form-select form-select-sm"
                            aria-label="Products per page"
                            @change="changePageSize"
                        >
                            <option v-for="pageSize in pageSizeOptions" :key="pageSize" :value="pageSize">{{ pageSize }}</option>
                        </select>
                    </label>
                </div>

                <p class="products-mobile-hint">Swipe horizontally to review all product details.</p>
                <div class="table-responsive products-table-wrap">
                    <table class="table align-middle products-table mb-0">
                        <caption class="visually-hidden">Product styles and their variant, pricing, and status details</caption>
                        <thead>
                            <tr>
                                <th scope="col" class="text-center" aria-label="Row number">#</th>
                                <th scope="col">Style</th>
                                <th scope="col">Category</th>
                                <th scope="col" class="text-center">Variants</th>
                                <th scope="col">Retail price</th>
                                <th scope="col">Status</th>
                                <th v-if="can('products.manage')" scope="col" class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(product, index) in products.data" :key="product.id">
                                <td class="text-center text-secondary">{{ (products.from ?? 1) + index }}</td>
                                <td class="products-style-cell">
                                    <div class="products-style">
                                        <img v-if="product.image_path" :src="`/storage/${product.image_path}`" :alt="product.name" />
                                        <span v-else class="products-style-placeholder" aria-hidden="true"><Footprints :size="19" /></span>
                                        <div>
                                            <strong>{{ product.name }}</strong>
                                            <small>{{ product.brand || 'Unbranded' }}<span v-if="product.description"> · {{ product.description }}</span></small>
                                        </div>
                                    </div>
                                </td>
                                <td class="products-category-cell">
                                    <span>{{ product.category.name }}</span>
                                    <small v-if="product.subcategory">{{ product.subcategory.name }}</small>
                                </td>
                                <td class="text-center">
                                    <strong class="products-variant-count">{{ product.variants.length }}</strong>
                                    <small class="products-variant-detail">
                                        {{ variantColorCount(product) }} {{ variantColorCount(product) === 1 ? 'color' : 'colors' }}
                                        · {{ variantSizeCount(product) }} {{ variantSizeCount(product) === 1 ? 'size' : 'sizes' }}
                                    </small>
                                </td>
                                <td class="products-price-cell">{{ priceRange(product) }}</td>
                                <td>
                                    <span class="products-status" :class="product.is_active ? 'is-active' : 'is-inactive'">
                                        <span aria-hidden="true" />
                                        {{ product.is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td v-if="can('products.manage')" class="text-end">
                                    <button type="button" class="btn btn-sm btn-outline-secondary products-edit-button" @click="startEdit(product)">Edit</button>
                                </td>
                            </tr>
                            <tr v-if="products.data.length === 0">
                                <td :colspan="can('products.manage') ? 7 : 6">
                                    <div class="products-empty-state">
                                        <span><CircleAlert :size="20" aria-hidden="true" /></span>
                                        <strong>{{ hasSearch ? 'No matching products' : 'No products yet' }}</strong>
                                        <small>{{ hasSearch ? 'Try another style, brand, or category.' : 'Add a shoe style to start building your catalogue.' }}</small>
                                        <button v-if="hasSearch" type="button" class="btn btn-sm btn-outline-secondary mt-2" @click="clearProductSearch">Clear search</button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="products-pagination">
                    <span>Showing {{ products.from ?? 0 }}-{{ products.to ?? 0 }} of {{ products.total }} styles</span>
                    <ReportsPagination :links="products.links" aria-label="Product pages" />
                </div>
            </section>

            <StaticModal v-if="can('products.manage')" v-model="modalOpen" :title="editingId ? 'Edit shoe style' : 'Set up shoe style'" size="xl">
                <form @submit.prevent="submit">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="product-name">Product name</label>
                            <input id="product-name" v-model="form.name" class="form-control" :class="errorClass(form.errors, 'name')" />
                            <div v-if="form.errors.name" class="invalid-feedback">{{ form.errors.name }}</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="product-brand">Brand</label>
                            <input id="product-brand" v-model="form.brand" class="form-control" :class="errorClass(form.errors, 'brand')" />
                            <div v-if="form.errors.brand" class="invalid-feedback">{{ form.errors.brand }}</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="product-category">Category</label>
                            <select
                                id="product-category"
                                v-model.number="form.category_id"
                                class="form-select"
                                :class="errorClass(form.errors, 'category_id')"
                                @change="form.subcategory_id = ''"
                            >
                                <option value="">Select category</option>
                                <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
                            </select>
                            <div v-if="form.errors.category_id" class="invalid-feedback">{{ form.errors.category_id }}</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="product-subcategory">Subcategory</label>
                            <select id="product-subcategory" v-model.number="form.subcategory_id" class="form-select" :class="errorClass(form.errors, 'subcategory_id')" :disabled="!form.category_id">
                                <option value="">No subcategory</option>
                                <option v-for="subcategory in availableSubcategories" :key="subcategory.id" :value="subcategory.id">{{ subcategory.name }}</option>
                            </select>
                            <div v-if="form.errors.subcategory_id" class="invalid-feedback">{{ form.errors.subcategory_id }}</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="product-description">Description</label>
                            <textarea id="product-description" v-model="form.description" rows="2" class="form-control" :class="errorClass(form.errors, 'description')" />
                            <div v-if="form.errors.description" class="invalid-feedback">{{ form.errors.description }}</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="product-image">Shoe image</label>
                            <input id="product-image" type="file" accept="image/*" class="form-control" :class="errorClass(form.errors, 'image')" @change="setImage" />
                            <div v-if="form.errors.image" class="invalid-feedback">{{ form.errors.image }}</div>
                            <img v-if="imagePreview" :src="imagePreview" alt="Shoe preview" class="mt-2 rounded object-fit-cover" style="width: 7rem; height: 7rem" />
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <div class="form-check mb-2">
                                <input id="product-active" v-model="form.is_active" type="checkbox" class="form-check-input" />
                                <label class="form-check-label" for="product-active">Active in POS</label>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-4 mb-2">
                        <div>
                            <h3 class="h6 mb-0">Color × size variants</h3>
                            <small class="text-secondary">Stock starts at zero. Add new size/color combinations instead of changing an existing variant.</small>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-primary" @click="addVariant">Add variant</button>
                    </div>
                    <div v-if="form.errors.variants" class="text-danger small mb-2">{{ form.errors.variants }}</div>
                    <div class="table-responsive border rounded">
                        <table class="table table-sm align-middle mb-0" style="min-width: 1050px">
                            <thead>
                                <tr>
                                    <th>Color</th><th>EU size</th><th>SKU</th><th>Barcode</th><th>Cost</th><th>Retail</th><th>Wholesale</th><th>Reorder at</th><th />
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(variant, index) in form.variants" :key="variant.id ?? index">
                                    <td>
                                        <select v-model.number="variant.color_id" class="form-select form-select-sm" :class="errorClass(form.errors, `variants.${index}.color_id`)" :disabled="Boolean(variant.id)">
                                            <option v-for="color in colors" :key="color.id" :value="color.id">{{ color.name }}</option>
                                        </select>
                                        <div v-if="fieldError(form.errors, `variants.${index}.color_id`)" class="text-danger small">{{ fieldError(form.errors, `variants.${index}.color_id`) }}</div>
                                    </td>
                                    <td>
                                        <select v-model.number="variant.size_id" class="form-select form-select-sm" :class="errorClass(form.errors, `variants.${index}.size_id`)" :disabled="Boolean(variant.id)">
                                            <option v-for="size in sizes" :key="size.id" :value="size.id">{{ size.eu_size }}</option>
                                        </select>
                                        <div v-if="fieldError(form.errors, `variants.${index}.size_id`)" class="text-danger small">{{ fieldError(form.errors, `variants.${index}.size_id`) }}</div>
                                    </td>
                                    <td><input v-model="variant.sku" class="form-control form-control-sm" :class="errorClass(form.errors, `variants.${index}.sku`)" /><div v-if="fieldError(form.errors, `variants.${index}.sku`)" class="text-danger small">{{ fieldError(form.errors, `variants.${index}.sku`) }}</div></td>
                                    <td><input v-model="variant.barcode" class="form-control form-control-sm" :class="errorClass(form.errors, `variants.${index}.barcode`)" /><div v-if="fieldError(form.errors, `variants.${index}.barcode`)" class="text-danger small">{{ fieldError(form.errors, `variants.${index}.barcode`) }}</div></td>
                                    <td><input v-model.number="variant.cost_price" type="number" step="0.01" class="form-control form-control-sm" :class="errorClass(form.errors, `variants.${index}.cost_price`)" /><div v-if="fieldError(form.errors, `variants.${index}.cost_price`)" class="text-danger small">{{ fieldError(form.errors, `variants.${index}.cost_price`) }}</div></td>
                                    <td><input v-model.number="variant.retail_price" type="number" step="0.01" class="form-control form-control-sm" :class="errorClass(form.errors, `variants.${index}.retail_price`)" /><div v-if="fieldError(form.errors, `variants.${index}.retail_price`)" class="text-danger small">{{ fieldError(form.errors, `variants.${index}.retail_price`) }}</div></td>
                                    <td><input v-model.number="variant.wholesale_price" type="number" step="0.01" class="form-control form-control-sm" :class="errorClass(form.errors, `variants.${index}.wholesale_price`)" /><div v-if="fieldError(form.errors, `variants.${index}.wholesale_price`)" class="text-danger small">{{ fieldError(form.errors, `variants.${index}.wholesale_price`) }}</div></td>
                                    <td><input v-model.number="variant.reorder_level" type="number" min="0" class="form-control form-control-sm" :class="errorClass(form.errors, `variants.${index}.reorder_level`)" /><div v-if="fieldError(form.errors, `variants.${index}.reorder_level`)" class="text-danger small">{{ fieldError(form.errors, `variants.${index}.reorder_level`) }}</div></td>
                                    <td><button v-if="!variant.id" type="button" class="btn btn-sm btn-outline-danger" aria-label="Remove new variant" @click="removeVariant(index)">×</button></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div v-if="fieldError(form.errors, 'product')" class="text-danger small mt-2">{{ fieldError(form.errors, 'product') }}</div>
                    <div class="d-flex justify-content-end gap-2 mt-4">
                        <button type="button" class="btn btn-light" @click="modalOpen = false">Cancel</button>
                        <button type="submit" class="btn btn-primary" :disabled="form.processing">{{ form.processing ? 'Saving…' : 'Save product setup' }}</button>
                    </div>
                </form>
            </StaticModal>
        </div>
    </AppLayout>
</template>

<style scoped>
.products-page {
    --products-accent: #78283d;
    --products-ink: #38252c;
    --products-muted: #817873;
    --products-border: #ece5df;
}

.products-page-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1.5rem;
    margin-bottom: 1.5rem;
}

.products-page-header h1 {
    margin: 0.35rem 0 0;
    color: var(--products-ink);
    font-size: clamp(1.6rem, 2.5vw, 2rem);
    font-weight: 800;
    letter-spacing: -0.035em;
}

.products-page-header p {
    margin: 0.45rem 0 0;
    color: var(--products-muted);
    font-size: 0.88rem;
}

.products-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    color: var(--products-accent);
    font-size: 0.72rem;
    font-weight: 750;
    letter-spacing: 0.08em;
    text-transform: uppercase;
}

.products-add-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.55rem;
    min-height: 2.8rem;
    padding: 0.65rem 1rem;
    border-color: var(--products-accent);
    border-radius: 0.75rem;
    background: var(--products-accent);
    font-size: 0.8rem;
    font-weight: 700;
    white-space: nowrap;
}

.products-add-button:hover,
.products-add-button:focus {
    border-color: #5e1e30;
    background: #5e1e30;
}

.products-panel {
    overflow: hidden;
    border: 1px solid var(--products-border);
    border-radius: 1rem;
    background: #fff;
    box-shadow: 0 0.45rem 1.35rem rgba(63, 39, 29, 0.05);
}

.products-panel-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding: 1.1rem 1.25rem;
}

.products-panel-title {
    display: flex;
    min-width: 0;
    align-items: center;
    gap: 0.75rem;
}

.products-panel-icon,
.products-style-placeholder,
.products-empty-state > span {
    display: grid;
    flex: 0 0 auto;
    place-items: center;
    border-radius: 0.8rem;
}

.products-panel-icon {
    width: 2.55rem;
    height: 2.55rem;
    color: var(--products-accent);
    background: #f7edf0;
}

.products-panel-title h2 {
    margin: 0;
    color: var(--products-ink);
    font-size: 1rem;
    font-weight: 750;
}

.products-panel-title p {
    margin: 0.25rem 0 0;
    color: var(--products-muted);
    font-size: 0.76rem;
}

.products-result-count {
    flex: 0 0 auto;
    padding: 0.4rem 0.7rem;
    border: 1px solid var(--products-border);
    border-radius: 999px;
    color: var(--products-muted);
    background: #fcfaf9;
    font-size: 0.7rem;
    font-weight: 700;
}

.products-result-count strong {
    color: var(--products-accent);
}

.products-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding: 0 1.25rem 0.85rem;
}

.products-search-form {
    width: min(100%, 33rem);
    margin: 0;
}

.products-search-control {
    position: relative;
    display: flex;
    align-items: center;
}

.products-search-control > svg {
    position: absolute;
    left: 0.8rem;
    color: #9a8b86;
    pointer-events: none;
}

.products-search-control .form-control {
    min-height: 2.65rem;
    padding-right: 2.7rem;
    padding-left: 2.5rem;
    border-color: var(--products-border);
    border-radius: 0.75rem;
    font-size: 0.78rem;
}

.products-search-control .form-control:focus {
    border-color: #bd8a98;
    box-shadow: 0 0 0 0.2rem rgba(120, 40, 61, 0.1);
}

.products-search-control > button {
    position: absolute;
    right: 0.5rem;
    display: grid;
    width: 1.8rem;
    height: 1.8rem;
    place-items: center;
    border: 0;
    border-radius: 0.55rem;
    color: #82736d;
    background: transparent;
}

.products-search-control > button:hover {
    color: var(--products-accent);
    background: #f7edf0;
}

.products-page-size {
    display: flex;
    flex: 0 0 auto;
    align-items: center;
    gap: 0.55rem;
    margin: 0;
    color: var(--products-muted);
    font-size: 0.72rem;
    font-weight: 650;
    white-space: nowrap;
}

.products-page-size select {
    width: auto;
    min-width: 4.5rem;
    border-color: var(--products-border);
    border-radius: 0.6rem;
}

.products-mobile-hint {
    display: none;
}

.products-table-wrap {
    border-top: 1px solid #f0e9e5;
}

.products-table {
    min-width: 920px;
    color: #54454b;
    font-size: 0.77rem;
    --bs-table-color: #54454b;
    --bs-table-bg: #fff;
    --bs-table-border-color: #f0e9e5;
    --bs-table-hover-bg: #fcf8f6;
}

.products-table thead th {
    padding: 0.75rem 0.8rem;
    border-bottom: 1px solid var(--products-border);
    color: #796a64;
    background: #fbf8f6;
    font-size: 0.65rem;
    font-weight: 750;
    letter-spacing: 0.045em;
    text-transform: uppercase;
    white-space: nowrap;
}

.products-table tbody td {
    padding: 0.75rem 0.8rem;
    vertical-align: middle;
}

.products-style-cell {
    min-width: 20rem;
}

.products-style {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    min-width: 0;
}

.products-style > img,
.products-style-placeholder {
    width: 3.25rem;
    height: 3.25rem;
    border-radius: 0.75rem;
    object-fit: cover;
}

.products-style-placeholder {
    color: #96603a;
    background: #fbf1e8;
}

.products-style > div {
    display: flex;
    min-width: 0;
    flex-direction: column;
}

.products-style strong {
    color: var(--products-ink);
    font-size: 0.8rem;
    font-weight: 750;
}

.products-style small {
    max-width: 24rem;
    margin-top: 0.2rem;
    overflow: hidden;
    color: #92837d;
    font-size: 0.68rem;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.products-category-cell > span,
.products-category-cell > small {
    display: block;
}

.products-category-cell > span {
    color: var(--products-ink);
    font-weight: 650;
}

.products-category-cell > small {
    margin-top: 0.2rem;
    color: #92837d;
    font-size: 0.68rem;
}

.products-variant-count {
    display: block;
    color: var(--products-ink);
    font-size: 0.8rem;
}

.products-variant-detail {
    display: block;
    margin-top: 0.18rem;
    color: #92837d;
    font-size: 0.65rem;
    white-space: nowrap;
}

.products-price-cell {
    color: var(--products-ink) !important;
    font-weight: 700;
    white-space: nowrap;
}

.products-status {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.38rem 0.6rem;
    border: 1px solid transparent;
    border-radius: 999px;
    font-size: 0.68rem;
    font-weight: 750;
    white-space: nowrap;
}

.products-status > span {
    width: 0.42rem;
    height: 0.42rem;
    border-radius: 50%;
    background: currentColor;
}

.products-status.is-active {
    border-color: #cce5d4;
    color: #397451;
    background: #eaf5ee;
}

.products-status.is-inactive {
    border-color: #e2d9d4;
    color: #796a64;
    background: #f5f1ee;
}

.products-edit-button {
    min-width: 4rem;
    border-radius: 0.55rem;
    font-size: 0.7rem;
    font-weight: 650;
}

.products-empty-state {
    display: flex;
    min-height: 12rem;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 0.35rem;
    padding: 1.5rem;
    color: var(--products-muted);
    text-align: center;
}

.products-empty-state > span {
    width: 2.6rem;
    height: 2.6rem;
    margin-bottom: 0.3rem;
    color: #96603a;
    background: #fbf1e8;
}

.products-empty-state > strong {
    color: var(--products-ink);
    font-size: 0.85rem;
}

.products-empty-state > small {
    font-size: 0.72rem;
}

.products-pagination {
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

.products-pagination :deep(nav) {
    margin-top: 0 !important;
}

.dark .products-page {
    --products-ink: #f1e9e3;
    --products-muted: #b7aaa3;
    --products-border: #34313a;
}

.dark .products-page-header h1,
.dark .products-panel-title h2,
.dark .products-style strong,
.dark .products-category-cell > span,
.dark .products-variant-count,
.dark .products-price-cell,
.dark .products-empty-state > strong {
    color: var(--products-ink);
}

.dark .products-page-header p,
.dark .products-panel-title p {
    color: var(--products-muted);
}

.dark .products-panel,
.dark .products-search-control .form-control {
    border-color: var(--products-border);
    background: #1d2029;
}

.dark .products-panel-header,
.dark .products-table {
    background: #1d2029;
}

.dark .products-result-count,
.dark .products-page-size,
.dark .products-pagination {
    color: #c3b9b1;
}

.dark .products-result-count {
    border-color: var(--products-border);
    background: #232633;
}

.dark .products-result-count strong {
    color: #f0c1cb;
}

.dark .products-search-control .form-control,
.dark .products-page-size select {
    color: var(--products-ink);
    color-scheme: dark;
}

.dark .products-search-control .form-control::placeholder {
    color: #928a86;
}

.dark .products-panel-icon {
    color: #f0c1cb;
    background: rgba(120, 40, 61, 0.2);
}

.dark .products-style-placeholder,
.dark .products-empty-state > span {
    color: #e0b28f;
    background: rgba(185, 121, 70, 0.16);
}

.dark .products-style small,
.dark .products-category-cell > small,
.dark .products-variant-detail,
.dark .products-mobile-hint {
    color: #b7aaa3;
}

.dark .products-table {
    color: #eee8e2;
    --bs-table-color: #eee8e2;
    --bs-table-bg: #1d2029;
    --bs-table-border-color: #34313a;
    --bs-table-hover-color: #f1e9e3;
    --bs-table-hover-bg: #252a35;
}

.dark .products-table thead th {
    border-color: var(--products-border);
    color: #c3b9b1;
    background: #222834;
}

.dark .products-status.is-active {
    border-color: rgba(157, 208, 173, 0.25);
    color: #9ed0ad;
    background: rgba(57, 116, 81, 0.2);
}

.dark .products-status.is-inactive {
    border-color: #414856;
    color: #c3b9b1;
    background: #232633;
}

.dark .products-table-wrap,
.dark .products-pagination {
    border-color: #34313a;
}

@media (max-width: 767.98px) {
    .products-page-header {
        align-items: stretch;
        flex-direction: column;
    }

    .products-add-button {
        align-self: flex-start;
    }

    .products-panel-header {
        align-items: flex-start;
        flex-direction: column;
        padding: 0.9rem;
    }

    .products-toolbar {
        align-items: stretch;
        flex-direction: column;
        gap: 0.7rem;
        padding: 0 0.9rem 0.65rem;
    }

    .products-search-form {
        width: 100%;
    }

    .products-page-size {
        justify-content: space-between;
    }

    .products-mobile-hint {
        display: block;
        margin: 0;
        padding: 0 0.9rem 0.6rem;
        color: #92837d;
        font-size: 0.68rem;
    }

    .products-pagination {
        padding: 0.85rem 0.9rem;
    }

    .products-pagination :deep(nav) {
        width: 100%;
    }
}
</style>
