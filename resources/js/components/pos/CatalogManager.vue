<script setup lang="ts">
import StaticModal from '@/components/pos/StaticModal.vue';
import { errorClass } from '@/lib/form-errors';
import { router, useForm } from '@inertiajs/vue3';
import { CircleCheck, CircleX, Footprints, PackagePlus, Palette, Ruler, Search, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';

export type CatalogType = 'categories' | 'subcategories' | 'colors' | 'sizes';
type CatalogForm = {
    name: string;
    slug: string;
    description: string;
    is_active: boolean;
    category_id: number | '';
    hex_code: string;
    eu_size: number | '';
    uk_size: number | '';
    us_size: number | '';
    sort_order: number | '';
};
export type CatalogItem = {
    id: number;
    name?: string;
    slug?: string;
    description?: string | null;
    is_active?: boolean;
    category_id?: number;
    category?: { id: number; name: string };
    hex_code?: string;
    eu_size?: number | string;
    uk_size?: number | string;
    us_size?: number | string;
    sort_order?: number;
    subcategories_count?: number;
};
type SizeField = 'eu_size' | 'uk_size' | 'us_size';

const props = defineProps<{
    resource: CatalogType;
    items: CatalogItem[];
    categories: { id: number; name: string }[];
}>();

const modalOpen = ref(false);
const editingId = ref<number | null>(null);
const categoryFilter = ref<number | ''>('');
const subcategorySearch = ref('');
const subcategoryStatus = ref<'all' | 'active' | 'inactive'>('all');
const colorSearch = ref('');
const sizeSearch = ref('');
const form = useForm<CatalogForm>({
    name: '',
    slug: '',
    description: '',
    is_active: true,
    category_id: '',
    hex_code: '#7D263A',
    eu_size: '',
    uk_size: '',
    us_size: '',
    sort_order: 0,
});

const labels: Record<CatalogType, string> = {
    categories: 'Categories',
    subcategories: 'Subcategories',
    colors: 'Colors',
    sizes: 'Sizes',
};
const singularLabels: Record<CatalogType, string> = {
    categories: 'category',
    subcategories: 'subcategory',
    colors: 'color',
    sizes: 'size',
};
const sizeFields: SizeField[] = ['eu_size', 'uk_size', 'us_size'];

const fields = computed(() => {
    if (props.resource === 'categories') return ['name', 'slug', 'description', 'is_active'];
    if (props.resource === 'subcategories') return ['category_id', 'name', 'slug', 'description', 'is_active'];
    if (props.resource === 'colors') return ['name', 'hex_code'];
    return ['eu_size', 'uk_size', 'us_size'];
});

const visibleItems = computed(() => {
    if (props.resource === 'sizes') {
        const search = sizeSearch.value.trim();

        return props.items.filter((item) => search === '' || sizeFields.some((field) => String(item[field] ?? '').includes(search)));
    }

    if (props.resource === 'colors') {
        const search = colorSearch.value.trim().toLowerCase();

        return props.items.filter((item) => search === '' || [item.name, item.hex_code].some((value) => value?.toLowerCase().includes(search)));
    }

    if (props.resource !== 'subcategories') return props.items;

    const search = subcategorySearch.value.trim().toLowerCase();

    return props.items.filter((item) => {
        const matchesCategory = categoryFilter.value === '' || item.category_id === Number(categoryFilter.value);
        const matchesStatus = subcategoryStatus.value === 'all' || (subcategoryStatus.value === 'active' ? item.is_active : !item.is_active);
        const matchesSearch =
            search === '' || [item.name, item.slug, item.description, item.category?.name].some((value) => value?.toLowerCase().includes(search));

        return matchesCategory && matchesStatus && matchesSearch;
    });
});
const categoryOverview = computed(() => ({
    total: props.items.length,
    active: props.items.filter((item) => item.is_active).length,
    subcategories: props.items.reduce((total, item) => total + (item.subcategories_count ?? 0), 0),
}));
const subcategoryOverview = computed(() => ({
    total: props.items.length,
    active: props.items.filter((item) => item.is_active).length,
    inactive: props.items.filter((item) => !item.is_active).length,
    categories: props.categories.length,
}));
const colorOverview = computed(() => ({
    total: props.items.length,
    uniqueShades: new Set(props.items.map((item) => item.hex_code?.toUpperCase()).filter((value): value is string => Boolean(value))).size,
}));
const sizeOverview = computed(() => ({
    total: props.items.length,
    euRange: formatSizeRange('eu_size'),
    ukRange: formatSizeRange('uk_size'),
    usRange: formatSizeRange('us_size'),
}));
const hasSubcategoryFilters = computed(
    () => subcategorySearch.value.trim() !== '' || categoryFilter.value !== '' || subcategoryStatus.value !== 'all',
);
const hasColorSearch = computed(() => colorSearch.value.trim() !== '');
const hasSizeSearch = computed(() => sizeSearch.value.trim() !== '');

function clearSubcategoryFilters() {
    subcategorySearch.value = '';
    categoryFilter.value = '';
    subcategoryStatus.value = 'all';
}

function clearColorSearch() {
    colorSearch.value = '';
}

function clearSizeSearch() {
    sizeSearch.value = '';
}

function formatSizeRange(field: SizeField): string {
    const sizes = props.items
        .map((item) => Number(item[field]))
        .filter((size) => Number.isFinite(size))
        .sort((firstSize, secondSize) => firstSize - secondSize);

    if (sizes.length === 0) {
        return '—';
    }

    const minimum = sizes[0];
    const maximum = sizes[sizes.length - 1];

    return minimum === maximum ? minimum.toFixed(1) : `${minimum.toFixed(1)}–${maximum.toFixed(1)}`;
}

function formatSize(value?: number | string): string {
    if (value === undefined || value === '') {
        return '—';
    }

    const size = Number(value);

    return Number.isFinite(size) ? size.toFixed(1) : String(value);
}

function syncSortOrderFromEuSize() {
    const euSize = Number(form.eu_size);
    form.sort_order = form.eu_size === '' || !Number.isFinite(euSize) ? 0 : Math.round(euSize);
}

function startCreate() {
    editingId.value = null;
    form.reset();
    form.clearErrors();
    form.is_active = true;
    form.hex_code = '#7D263A';
    form.sort_order = 0;
    modalOpen.value = true;
}

function startEdit(item: CatalogItem) {
    editingId.value = item.id;
    form.clearErrors();
    form.name = item.name ?? '';
    form.slug = item.slug ?? '';
    form.description = item.description ?? '';
    form.is_active = item.is_active ?? true;
    form.category_id = item.category_id ?? '';
    form.hex_code = item.hex_code ?? '#7D263A';
    form.eu_size = Number(item.eu_size ?? '') || '';
    form.uk_size = Number(item.uk_size ?? '') || '';
    form.us_size = Number(item.us_size ?? '') || '';
    form.sort_order = item.sort_order ?? 0;
    if (props.resource === 'sizes') {
        syncSortOrderFromEuSize();
    }
    modalOpen.value = true;
}

function submit() {
    if (props.resource === 'sizes') {
        syncSortOrderFromEuSize();
    }

    const url = `/catalog/${props.resource}${editingId.value ? `/${editingId.value}` : ''}`;
    const options = { onSuccess: () => (modalOpen.value = false) };

    if (editingId.value) {
        form.put(url, options);
    } else {
        form.post(url, options);
    }
}

function remove(item: CatalogItem) {
    if (window.confirm(`Delete this ${singularLabels[props.resource]}?`)) {
        router.delete(`/catalog/${props.resource}/${item.id}`);
    }
}

function displayValue(item: CatalogItem, key: string): string {
    if (key === 'category_id') return item.category?.name ?? '';
    if (key === 'subcategories_count') return String(item.subcategories_count ?? 0);
    if (key === 'is_active') return item.is_active ? 'Active' : 'Inactive';
    const value = item[key as keyof CatalogItem];
    return value === null || value === undefined ? '—' : String(value);
}
</script>

<template>
    <div
        class="container-fluid py-4"
        :class="{
            'catalog-manager-categories': resource === 'categories',
            'catalog-manager-subcategories': resource === 'subcategories',
            'catalog-manager-colors': resource === 'colors',
            'catalog-manager-sizes': resource === 'sizes',
        }"
    >
        <template v-if="resource === 'categories'">
            <header class="categories-page-header">
                <div>
                    <span class="categories-eyebrow"><Footprints :size="15" aria-hidden="true" /> Catalog management</span>
                    <h1>Categories</h1>
                    <p>Organize your shoe styles into clear groups and keep the catalog easy to navigate.</p>
                </div>
                <button type="button" class="btn btn-primary categories-add-button" @click="startCreate">
                    <PackagePlus :size="17" aria-hidden="true" />
                    <span>Add category</span>
                </button>
            </header>

            <section class="row g-3 categories-overview mb-4" aria-label="Category summary">
                <div class="col-sm-6 col-xl-4">
                    <article class="category-stat-card">
                        <span class="category-stat-icon is-plum"><Footprints :size="19" aria-hidden="true" /></span>
                        <div>
                            <span>Total categories</span><strong>{{ categoryOverview.total }}</strong
                            ><small>Product groups in your catalog</small>
                        </div>
                    </article>
                </div>
                <div class="col-sm-6 col-xl-4">
                    <article class="category-stat-card">
                        <span class="category-stat-icon is-sage"><span class="category-stat-dot" aria-hidden="true" /></span>
                        <div>
                            <span>Active categories</span><strong>{{ categoryOverview.active }}</strong
                            ><small>Available for product setup</small>
                        </div>
                    </article>
                </div>
                <div class="col-sm-6 col-xl-4">
                    <article class="category-stat-card">
                        <span class="category-stat-icon is-copper"><PackagePlus :size="18" aria-hidden="true" /></span>
                        <div>
                            <span>Subcategories</span><strong>{{ categoryOverview.subcategories }}</strong
                            ><small>Nested groups across categories</small>
                        </div>
                    </article>
                </div>
            </section>

            <section class="categories-directory" aria-labelledby="category-directory-heading">
                <div class="categories-directory-header">
                    <div>
                        <h2 id="category-directory-heading">Category groups</h2>
                        <p>Each category can contain multiple subcategories and shoe styles.</p>
                    </div>
                    <span>{{ categoryOverview.total }} {{ categoryOverview.total === 1 ? 'category' : 'categories' }}</span>
                </div>

                <div v-if="items.length" class="row g-3">
                    <div v-for="item in items" :key="item.id" class="col-md-6 col-xl-4">
                        <article class="category-card">
                            <div class="category-card-top">
                                <span class="category-card-icon"><Footprints :size="20" aria-hidden="true" /></span>
                                <span class="category-status" :class="item.is_active ? 'is-active' : 'is-inactive'">
                                    <span aria-hidden="true" />
                                    {{ item.is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </div>
                            <h3>{{ item.name }}</h3>
                            <p class="category-card-description">{{ item.description || 'No description added yet.' }}</p>
                            <div class="category-slug">
                                <span>Slug</span>
                                <code>{{ item.slug || '—' }}</code>
                            </div>
                            <div class="category-card-footer">
                                <div class="category-subcategory-count">
                                    <strong>{{ item.subcategories_count ?? 0 }}</strong>
                                    <span>{{ (item.subcategories_count ?? 0) === 1 ? 'Subcategory' : 'Subcategories' }}</span>
                                </div>
                                <div class="category-card-actions">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" @click="startEdit(item)">Edit</button>
                                    <button type="button" class="btn btn-sm btn-outline-danger" @click="remove(item)">Delete</button>
                                </div>
                            </div>
                        </article>
                    </div>
                </div>
                <div v-else class="categories-empty-state">
                    <span><Footprints :size="21" aria-hidden="true" /></span>
                    <strong>No categories yet</strong>
                    <small>Create your first category to start organizing shoe styles.</small>
                    <button type="button" class="btn btn-sm btn-primary mt-2" @click="startCreate">Add category</button>
                </div>
            </section>
        </template>

        <template v-else-if="resource === 'subcategories'">
            <header class="subcategories-page-header">
                <div>
                    <span class="subcategories-eyebrow"><Footprints :size="15" aria-hidden="true" /> Catalog management</span>
                    <h1>Subcategories</h1>
                    <p>Keep related shoe styles grouped under the right category.</p>
                </div>
                <button type="button" class="btn btn-primary subcategories-add-button" @click="startCreate">
                    <PackagePlus :size="17" aria-hidden="true" />
                    <span>Add subcategory</span>
                </button>
            </header>

            <section class="row g-3 subcategories-overview mb-4" aria-label="Subcategory summary">
                <div class="col-sm-6 col-xxl-3">
                    <article class="subcategory-stat-card">
                        <span class="subcategory-stat-icon is-plum"><Footprints :size="19" aria-hidden="true" /></span>
                        <div>
                            <span>Total subcategories</span><strong>{{ subcategoryOverview.total }}</strong
                            ><small>Groups in your catalog</small>
                        </div>
                    </article>
                </div>
                <div class="col-sm-6 col-xxl-3">
                    <article class="subcategory-stat-card">
                        <span class="subcategory-stat-icon is-sage"><CircleCheck :size="19" aria-hidden="true" /></span>
                        <div>
                            <span>Active</span><strong>{{ subcategoryOverview.active }}</strong
                            ><small>Available for product setup</small>
                        </div>
                    </article>
                </div>
                <div class="col-sm-6 col-xxl-3">
                    <article class="subcategory-stat-card">
                        <span class="subcategory-stat-icon is-copper"><CircleX :size="18" aria-hidden="true" /></span>
                        <div>
                            <span>Inactive</span><strong>{{ subcategoryOverview.inactive }}</strong
                            ><small>Hidden from product setup</small>
                        </div>
                    </article>
                </div>
                <div class="col-sm-6 col-xxl-3">
                    <article class="subcategory-stat-card">
                        <span class="subcategory-stat-icon is-plum"><PackagePlus :size="18" aria-hidden="true" /></span>
                        <div>
                            <span>Parent categories</span><strong>{{ subcategoryOverview.categories }}</strong
                            ><small>Categories available for grouping</small>
                        </div>
                    </article>
                </div>
            </section>

            <section class="subcategories-table-panel" aria-labelledby="subcategories-table-heading">
                <div class="subcategories-panel-heading">
                    <div>
                        <h2 id="subcategories-table-heading">Subcategory list</h2>
                        <p>Search, filter, and maintain your product groups.</p>
                    </div>
                    <span class="subcategories-result-count">
                        {{ visibleItems.length }} of {{ subcategoryOverview.total }}
                        {{ subcategoryOverview.total === 1 ? 'subcategory' : 'subcategories' }}
                    </span>
                </div>

                <div class="subcategories-toolbar">
                    <label class="subcategory-search-field">
                        <Search :size="17" aria-hidden="true" />
                        <span class="visually-hidden">Search subcategories</span>
                        <input v-model="subcategorySearch" type="search" placeholder="Search name, slug, description..." />
                        <button v-if="subcategorySearch" type="button" aria-label="Clear search" @click="subcategorySearch = ''">
                            <X :size="15" aria-hidden="true" />
                        </button>
                    </label>

                    <label class="subcategory-filter-field">
                        <span>Category</span>
                        <select v-model="categoryFilter" aria-label="Filter by category">
                            <option value="">All categories</option>
                            <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
                        </select>
                    </label>

                    <label class="subcategory-filter-field">
                        <span>Status</span>
                        <select v-model="subcategoryStatus" aria-label="Filter by status">
                            <option value="all">All statuses</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </label>

                    <button v-if="hasSubcategoryFilters" type="button" class="subcategory-clear-filters" @click="clearSubcategoryFilters">
                        Clear filters
                    </button>
                </div>

                <div class="table-responsive subcategories-table-wrap">
                    <table class="subcategories-table mb-0 table align-middle">
                        <thead>
                            <tr>
                                <th scope="col" class="subcategory-row-number">#</th>
                                <th scope="col">Subcategory</th>
                                <th scope="col">Parent category</th>
                                <th scope="col">Slug</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item, index) in visibleItems" :key="item.id">
                                <td class="subcategory-row-number">{{ index + 1 }}</td>
                                <td>
                                    <div class="subcategory-name-cell">
                                        <strong>{{ item.name }}</strong>
                                        <small>{{ item.description || 'No description added' }}</small>
                                    </div>
                                </td>
                                <td>
                                    <span class="subcategory-category-label">{{ item.category?.name ?? 'Unassigned' }}</span>
                                </td>
                                <td>
                                    <code class="subcategory-slug">{{ item.slug || '—' }}</code>
                                </td>
                                <td>
                                    <span class="subcategory-status" :class="item.is_active ? 'is-active' : 'is-inactive'">
                                        <span aria-hidden="true" />
                                        {{ item.is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="text-nowrap text-end">
                                    <button type="button" class="btn btn-sm btn-outline-secondary me-2" @click="startEdit(item)">Edit</button>
                                    <button type="button" class="btn btn-sm btn-outline-danger" @click="remove(item)">Delete</button>
                                </td>
                            </tr>
                            <tr v-if="visibleItems.length === 0">
                                <td colspan="6" class="subcategory-table-empty">
                                    <strong>{{ items.length === 0 ? 'No subcategories yet' : 'No matching subcategories' }}</strong>
                                    <span>
                                        {{
                                            items.length === 0
                                                ? 'Create a subcategory to organize products within a parent category.'
                                                : 'Try adjusting the search or filters to find what you need.'
                                        }}
                                    </span>
                                    <button
                                        v-if="items.length > 0 && hasSubcategoryFilters"
                                        type="button"
                                        class="btn btn-sm btn-outline-secondary mt-2"
                                        @click="clearSubcategoryFilters"
                                    >
                                        Clear filters
                                    </button>
                                    <button v-else-if="items.length === 0" type="button" class="btn btn-sm btn-primary mt-2" @click="startCreate">
                                        Add subcategory
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </template>

        <template v-else-if="resource === 'colors'">
            <header class="colors-page-header">
                <div>
                    <span class="colors-eyebrow"><Palette :size="15" aria-hidden="true" /> Catalog management</span>
                    <h1>Colors</h1>
                    <p>Manage the color palette used to describe shoe variants.</p>
                </div>
                <button type="button" class="btn btn-primary colors-add-button" @click="startCreate">
                    <PackagePlus :size="17" aria-hidden="true" />
                    <span>Add color</span>
                </button>
            </header>

            <section class="row g-3 colors-overview mb-4" aria-label="Color palette summary">
                <div class="col-sm-6 col-xl-4">
                    <article class="color-stat-card">
                        <span class="color-stat-icon"><Palette :size="19" aria-hidden="true" /></span>
                        <div>
                            <span>Palette colors</span>
                            <strong>{{ colorOverview.total }}</strong>
                            <small>Named colors available for variants</small>
                        </div>
                    </article>
                </div>
                <div class="col-sm-6 col-xl-4">
                    <article class="color-stat-card">
                        <span class="color-stat-icon is-neutral"><span aria-hidden="true" /></span>
                        <div>
                            <span>Distinct shades</span>
                            <strong>{{ colorOverview.uniqueShades }}</strong>
                            <small>Unique hex values in the palette</small>
                        </div>
                    </article>
                </div>
            </section>

            <section class="colors-palette-panel" aria-labelledby="colors-palette-heading">
                <div class="colors-panel-heading">
                    <div>
                        <h2 id="colors-palette-heading">Color palette</h2>
                        <p>Browse each swatch, check its hex value, or update the color details.</p>
                    </div>
                    <span class="colors-result-count">
                        {{ visibleItems.length }} of {{ colorOverview.total }} {{ colorOverview.total === 1 ? 'color' : 'colors' }}
                    </span>
                </div>

                <div class="colors-toolbar">
                    <label class="color-search-field">
                        <Search :size="17" aria-hidden="true" />
                        <span class="visually-hidden">Search colors</span>
                        <input v-model="colorSearch" type="search" placeholder="Search by color name or hex..." />
                        <button v-if="colorSearch" type="button" aria-label="Clear color search" @click="clearColorSearch">
                            <X :size="15" aria-hidden="true" />
                        </button>
                    </label>
                    <button v-if="hasColorSearch" type="button" class="color-clear-search" @click="clearColorSearch">Clear search</button>
                </div>

                <div v-if="visibleItems.length" class="row g-3 colors-grid">
                    <div v-for="item in visibleItems" :key="item.id" class="col-sm-6 col-xl-4">
                        <article class="color-palette-card">
                            <div
                                class="color-swatch-preview"
                                :style="{ backgroundColor: item.hex_code }"
                                :aria-label="`${item.name} color swatch`"
                                role="img"
                            >
                                <span>{{ item.hex_code }}</span>
                            </div>
                            <div class="color-card-details">
                                <div class="color-card-identity">
                                    <h3>{{ item.name }}</h3>
                                    <code>{{ item.hex_code }}</code>
                                </div>
                                <div class="color-card-actions">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" @click="startEdit(item)">Edit</button>
                                    <button type="button" class="btn btn-sm btn-outline-danger" @click="remove(item)">Delete</button>
                                </div>
                            </div>
                        </article>
                    </div>
                </div>
                <div v-else class="colors-empty-state">
                    <span><Palette :size="21" aria-hidden="true" /></span>
                    <strong>{{ items.length === 0 ? 'No colors yet' : 'No matching colors' }}</strong>
                    <small>
                        {{
                            items.length === 0
                                ? 'Add your first color to start building the variant palette.'
                                : 'Try another color name or hex value.'
                        }}
                    </small>
                    <button
                        v-if="items.length > 0 && hasColorSearch"
                        type="button"
                        class="btn btn-sm btn-outline-secondary mt-2"
                        @click="clearColorSearch"
                    >
                        Clear search
                    </button>
                    <button v-else-if="items.length === 0" type="button" class="btn btn-sm btn-primary mt-2" @click="startCreate">Add color</button>
                </div>
            </section>
        </template>

        <template v-else-if="resource === 'sizes'">
            <header class="sizes-page-header">
                <div>
                    <span class="sizes-eyebrow"><Ruler :size="15" aria-hidden="true" /> Catalog management</span>
                    <h1>Shoe sizes</h1>
                    <p>Maintain the EU, UK, and US size conversions used when creating variants.</p>
                </div>
                <button type="button" class="btn btn-primary sizes-add-button" @click="startCreate">
                    <PackagePlus :size="17" aria-hidden="true" />
                    <span>Add size</span>
                </button>
            </header>

            <section class="row g-3 sizes-overview mb-4" aria-label="Size conversion summary">
                <div class="col-sm-6 col-xxl-3">
                    <article class="size-stat-card">
                        <span class="size-stat-icon"><Ruler :size="19" aria-hidden="true" /></span>
                        <div>
                            <span>Size options</span>
                            <strong>{{ sizeOverview.total }}</strong>
                            <small>Available conversion records</small>
                        </div>
                    </article>
                </div>
                <div class="col-sm-6 col-xxl-3">
                    <article class="size-stat-card">
                        <span class="size-stat-icon is-plum"><span>EU</span></span>
                        <div>
                            <span>EU range</span>
                            <strong>{{ sizeOverview.euRange }}</strong>
                            <small>European sizing</small>
                        </div>
                    </article>
                </div>
                <div class="col-sm-6 col-xxl-3">
                    <article class="size-stat-card">
                        <span class="size-stat-icon is-sage"><span>UK</span></span>
                        <div>
                            <span>UK range</span>
                            <strong>{{ sizeOverview.ukRange }}</strong>
                            <small>United Kingdom sizing</small>
                        </div>
                    </article>
                </div>
                <div class="col-sm-6 col-xxl-3">
                    <article class="size-stat-card">
                        <span class="size-stat-icon is-copper"><span>US</span></span>
                        <div>
                            <span>US range</span>
                            <strong>{{ sizeOverview.usRange }}</strong>
                            <small>United States sizing</small>
                        </div>
                    </article>
                </div>
            </section>

            <section class="sizes-table-panel" aria-labelledby="sizes-table-heading">
                <div class="sizes-panel-heading">
                    <div>
                        <h2 id="sizes-table-heading">Size conversion table</h2>
                        <p>Compare corresponding size values and maintain the conversion scale.</p>
                    </div>
                    <span class="sizes-result-count">
                        {{ visibleItems.length }} of {{ sizeOverview.total }} {{ sizeOverview.total === 1 ? 'size' : 'sizes' }}
                    </span>
                </div>

                <div class="sizes-toolbar">
                    <label class="size-search-field">
                        <Search :size="17" aria-hidden="true" />
                        <span class="visually-hidden">Search size conversions</span>
                        <input v-model="sizeSearch" type="search" placeholder="Search EU, UK, or US size..." />
                        <button v-if="sizeSearch" type="button" aria-label="Clear size search" @click="clearSizeSearch">
                            <X :size="15" aria-hidden="true" />
                        </button>
                    </label>
                    <button v-if="hasSizeSearch" type="button" class="size-clear-search" @click="clearSizeSearch">Clear search</button>
                </div>

                <div class="table-responsive sizes-table-wrap">
                    <table class="sizes-table mb-0 table align-middle">
                        <thead>
                            <tr>
                                <th scope="col" class="size-row-number">#</th>
                                <th scope="col">EU size</th>
                                <th scope="col">UK size</th>
                                <th scope="col">US size</th>
                                <th scope="col" class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item, index) in visibleItems" :key="item.id">
                                <td class="size-row-number">{{ index + 1 }}</td>
                                <td>
                                    <span class="size-value"
                                        ><small>EU</small><strong>{{ formatSize(item.eu_size) }}</strong></span
                                    >
                                </td>
                                <td>
                                    <span class="size-value"
                                        ><small>UK</small><strong>{{ formatSize(item.uk_size) }}</strong></span
                                    >
                                </td>
                                <td>
                                    <span class="size-value"
                                        ><small>US</small><strong>{{ formatSize(item.us_size) }}</strong></span
                                    >
                                </td>
                                <td class="text-nowrap text-end">
                                    <button type="button" class="btn btn-sm btn-outline-secondary me-2" @click="startEdit(item)">Edit</button>
                                    <button type="button" class="btn btn-sm btn-outline-danger" @click="remove(item)">Delete</button>
                                </td>
                            </tr>
                            <tr v-if="visibleItems.length === 0">
                                <td colspan="5" class="size-table-empty">
                                    <strong>{{ items.length === 0 ? 'No sizes yet' : 'No matching sizes' }}</strong>
                                    <span>
                                        {{
                                            items.length === 0
                                                ? 'Add a size conversion to make it available for product variants.'
                                                : 'Try a different EU, UK, or US size value.'
                                        }}
                                    </span>
                                    <button
                                        v-if="items.length > 0 && hasSizeSearch"
                                        type="button"
                                        class="btn btn-sm btn-outline-secondary mt-2"
                                        @click="clearSizeSearch"
                                    >
                                        Clear search
                                    </button>
                                    <button v-else-if="items.length === 0" type="button" class="btn btn-sm btn-primary mt-2" @click="startCreate">
                                        Add size
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </template>

        <template v-else>
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
                <div>
                    <p class="text-uppercase small fw-semibold mb-1 text-secondary">Catalog setup</p>
                    <h1 class="h3 mb-0">{{ labels[resource] }}</h1>
                </div>
                <button type="button" class="btn btn-primary" @click="startCreate">Add {{ singularLabels[resource] }}</button>
            </div>

            <div v-if="resource === 'subcategories'" class="mb-3" style="max-width: 20rem">
                <label class="form-label" for="category-filter">Filter by category</label>
                <select id="category-filter" v-model="categoryFilter" class="form-select">
                    <option value="">All categories</option>
                    <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
                </select>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="table-responsive">
                    <table class="mb-0 table align-middle">
                        <thead>
                            <tr>
                                <th v-for="field in fields" :key="field" class="text-capitalize">{{ field.replaceAll('_', ' ') }}</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="item in visibleItems" :key="item.id">
                                <td v-for="field in fields" :key="field">
                                    <span v-if="field === 'hex_code'" class="d-inline-flex align-items-center gap-2">
                                        <span
                                            class="rounded-circle border"
                                            :style="{ backgroundColor: item.hex_code, width: '1.1rem', height: '1.1rem' }"
                                        />
                                        {{ item.hex_code }}
                                    </span>
                                    <span v-else>{{ displayValue(item, field) }}</span>
                                </td>
                                <td class="text-nowrap text-end">
                                    <button type="button" class="btn btn-sm btn-outline-secondary me-2" @click="startEdit(item)">Edit</button>
                                    <button type="button" class="btn btn-sm btn-outline-danger" @click="remove(item)">Delete</button>
                                </td>
                            </tr>
                            <tr v-if="visibleItems.length === 0">
                                <td :colspan="fields.length + 1" class="py-5 text-center text-secondary">No entries yet.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </template>

        <StaticModal v-model="modalOpen" :title="`${editingId ? 'Edit' : 'Add'} ${singularLabels[resource]}`" size="md">
            <form @submit.prevent="submit">
                <div v-if="resource === 'subcategories'" class="mb-3">
                    <label class="form-label" for="catalog-category">Parent category</label>
                    <select id="catalog-category" v-model="form.category_id" class="form-select" :class="errorClass(form.errors, 'category_id')">
                        <option value="">Select a category</option>
                        <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
                    </select>
                    <div v-if="form.errors.category_id" class="invalid-feedback">{{ form.errors.category_id }}</div>
                </div>

                <template v-if="resource === 'categories' || resource === 'subcategories'">
                    <div class="mb-3">
                        <label class="form-label" for="catalog-name">Name</label>
                        <input id="catalog-name" v-model="form.name" class="form-control" :class="errorClass(form.errors, 'name')" />
                        <div v-if="form.errors.name" class="invalid-feedback">{{ form.errors.name }}</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="catalog-slug">Slug</label>
                        <input id="catalog-slug" v-model="form.slug" class="form-control" :class="errorClass(form.errors, 'slug')" />
                        <div v-if="form.errors.slug" class="invalid-feedback">{{ form.errors.slug }}</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="catalog-description">Description</label>
                        <textarea
                            id="catalog-description"
                            v-model="form.description"
                            rows="3"
                            class="form-control"
                            :class="errorClass(form.errors, 'description')"
                        />
                        <div v-if="form.errors.description" class="invalid-feedback">{{ form.errors.description }}</div>
                    </div>
                    <div class="form-check">
                        <input id="catalog-active" v-model="form.is_active" class="form-check-input" type="checkbox" />
                        <label class="form-check-label" for="catalog-active">Active</label>
                    </div>
                </template>

                <template v-else-if="resource === 'colors'">
                    <div class="mb-3">
                        <label class="form-label" for="color-name">Color name</label>
                        <input id="color-name" v-model="form.name" class="form-control" :class="errorClass(form.errors, 'name')" />
                        <div v-if="form.errors.name" class="invalid-feedback">{{ form.errors.name }}</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="color-hex">Color swatch</label>
                        <div class="input-group">
                            <input
                                id="color-hex"
                                v-model="form.hex_code"
                                type="color"
                                class="form-control form-control-color"
                                :class="errorClass(form.errors, 'hex_code')"
                            />
                            <input v-model="form.hex_code" class="form-control" :class="errorClass(form.errors, 'hex_code')" />
                        </div>
                        <div v-if="form.errors.hex_code" class="invalid-feedback d-block">{{ form.errors.hex_code }}</div>
                    </div>
                </template>

                <template v-else>
                    <div v-for="field in sizeFields" :key="field" class="mb-3">
                        <label class="form-label text-uppercase" :for="`size-${field}`">{{ field.replace('_', ' ') }}</label>
                        <input
                            :id="`size-${field}`"
                            v-model.number="form[field]"
                            type="number"
                            step="0.5"
                            class="form-control"
                            :class="errorClass(form.errors, field)"
                        />
                        <div v-if="form.errors[field]" class="invalid-feedback">{{ form.errors[field] }}</div>
                    </div>
                </template>

                <div class="d-flex justify-content-end mt-4 gap-2">
                    <button type="button" class="btn btn-light" @click="modalOpen = false">Cancel</button>
                    <button type="submit" class="btn btn-primary" :disabled="form.processing">
                        {{ form.processing ? 'Saving…' : 'Save' }}
                    </button>
                </div>
            </form>
        </StaticModal>
    </div>
</template>

<style scoped>
.catalog-manager-categories {
    --categories-accent: #78283d;
    --categories-ink: #38252c;
    --categories-muted: #817873;
    --categories-border: #ece5df;
}

.categories-page-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1.5rem;
    margin-bottom: 1.5rem;
}

.categories-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    color: var(--categories-accent);
    font-size: 0.72rem;
    font-weight: 750;
    letter-spacing: 0.08em;
    text-transform: uppercase;
}

.categories-page-header h1 {
    margin: 0.35rem 0 0;
    color: var(--categories-ink);
    font-size: clamp(1.6rem, 2.5vw, 2rem);
    font-weight: 800;
    letter-spacing: -0.035em;
}

.categories-page-header p {
    margin: 0.45rem 0 0;
    color: var(--categories-muted);
    font-size: 0.88rem;
}

.categories-add-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.55rem;
    min-height: 2.8rem;
    padding: 0.65rem 1rem;
    border-color: var(--categories-accent);
    border-radius: 0.75rem;
    background: var(--categories-accent);
    font-size: 0.8rem;
    font-weight: 700;
    white-space: nowrap;
}

.categories-add-button:hover,
.categories-add-button:focus {
    border-color: #5e1e30;
    background: #5e1e30;
}

.categories-overview > div {
    display: flex;
}

.category-stat-card {
    display: flex;
    width: 100%;
    min-height: 7rem;
    align-items: flex-start;
    gap: 0.85rem;
    padding: 1rem;
    border: 1px solid var(--categories-border);
    border-radius: 1rem;
    background: #fff;
    box-shadow: 0 0.35rem 1rem rgba(63, 39, 29, 0.045);
}

.category-stat-icon,
.category-card-icon,
.categories-empty-state > span {
    display: grid;
    flex: 0 0 auto;
    place-items: center;
    border-radius: 0.8rem;
}

.category-stat-icon {
    width: 2.65rem;
    height: 2.65rem;
}

.category-stat-icon.is-plum {
    color: var(--categories-accent);
    background: #f7edf0;
}

.category-stat-icon.is-sage {
    color: #397451;
    background: #eaf5ee;
}

.category-stat-icon.is-copper {
    color: #96603a;
    background: #fbf1e8;
}

.category-stat-dot,
.category-status > span {
    width: 0.48rem;
    height: 0.48rem;
    border-radius: 50%;
    background: currentColor;
}

.category-stat-card > div {
    display: flex;
    min-width: 0;
    flex-direction: column;
}

.category-stat-card > div > span {
    color: var(--categories-muted);
    font-size: 0.73rem;
    font-weight: 700;
}

.category-stat-card > div > strong {
    margin-top: 0.16rem;
    color: var(--categories-ink);
    font-size: 1.35rem;
    font-weight: 800;
    line-height: 1.15;
}

.category-stat-card > div > small {
    margin-top: 0.28rem;
    color: #9a8b86;
    font-size: 0.68rem;
}

.categories-directory {
    padding: 1.2rem;
    border: 1px solid var(--categories-border);
    border-radius: 1rem;
    background: #fff;
    box-shadow: 0 0.45rem 1.35rem rgba(63, 39, 29, 0.05);
}

.categories-directory-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    margin-bottom: 1rem;
}

.categories-directory-header h2 {
    margin: 0;
    color: var(--categories-ink);
    font-size: 1rem;
    font-weight: 750;
}

.categories-directory-header p {
    margin: 0.25rem 0 0;
    color: var(--categories-muted);
    font-size: 0.76rem;
}

.categories-directory-header > span {
    flex: 0 0 auto;
    padding: 0.38rem 0.65rem;
    border: 1px solid var(--categories-border);
    border-radius: 999px;
    color: var(--categories-muted);
    background: #fcfaf9;
    font-size: 0.7rem;
    font-weight: 700;
}

.category-card {
    display: flex;
    height: 100%;
    min-height: 16rem;
    flex-direction: column;
    padding: 1rem;
    border: 1px solid var(--categories-border);
    border-radius: 0.95rem;
    background: linear-gradient(145deg, #fff 0%, #fdfaf8 100%);
    transition:
        border-color 0.18s ease,
        box-shadow 0.18s ease,
        transform 0.18s ease;
}

.category-card:hover {
    transform: translateY(-2px);
    border-color: #d7bec5;
    box-shadow: 0 0.6rem 1.4rem rgba(63, 39, 29, 0.075);
}

.category-card-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    margin-bottom: 0.9rem;
}

.category-card-icon {
    width: 2.7rem;
    height: 2.7rem;
    color: var(--categories-accent);
    background: #f7edf0;
}

.category-status {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.35rem 0.55rem;
    border: 1px solid transparent;
    border-radius: 999px;
    font-size: 0.66rem;
    font-weight: 750;
    white-space: nowrap;
}

.category-status.is-active {
    border-color: #cce5d4;
    color: #397451;
    background: #eaf5ee;
}

.category-status.is-inactive {
    border-color: #e2d9d4;
    color: #796a64;
    background: #f5f1ee;
}

.category-status > span {
    width: 0.4rem;
    height: 0.4rem;
}

.category-card h3 {
    margin: 0;
    color: var(--categories-ink);
    font-size: 1.05rem;
    font-weight: 800;
    letter-spacing: -0.02em;
}

.category-card-description {
    min-height: 2.5rem;
    margin: 0.4rem 0 0.85rem;
    color: var(--categories-muted);
    font-size: 0.75rem;
    line-height: 1.55;
}

.category-slug {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.6rem;
    padding: 0.45rem 0.6rem;
    border: 1px solid #f0e9e5;
    border-radius: 0.6rem;
    background: #fcfaf9;
}

.category-slug > span {
    color: #92837d;
    font-size: 0.65rem;
    font-weight: 700;
    text-transform: uppercase;
}

.category-slug code {
    overflow: hidden;
    color: #765a61;
    font-size: 0.68rem;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.category-card-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    margin-top: auto;
    padding-top: 0.9rem;
}

.category-subcategory-count {
    display: flex;
    flex-direction: column;
}

.category-subcategory-count > strong {
    color: var(--categories-ink);
    font-size: 1.05rem;
    font-weight: 800;
    line-height: 1.1;
}

.category-subcategory-count > span {
    margin-top: 0.15rem;
    color: var(--categories-muted);
    font-size: 0.66rem;
}

.category-card-actions {
    display: flex;
    gap: 0.4rem;
}

.category-card-actions .btn {
    min-width: 3.8rem;
    border-radius: 0.55rem;
    font-size: 0.68rem;
    font-weight: 650;
}

.categories-empty-state {
    display: flex;
    min-height: 14rem;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 0.35rem;
    color: var(--categories-muted);
    text-align: center;
}

.categories-empty-state > span {
    width: 2.7rem;
    height: 2.7rem;
    margin-bottom: 0.2rem;
    color: var(--categories-accent);
    background: #f7edf0;
}

.categories-empty-state > strong {
    color: var(--categories-ink);
    font-size: 0.85rem;
}

.categories-empty-state > small {
    font-size: 0.72rem;
}

.dark .catalog-manager-categories {
    --categories-ink: #f1e9e3;
    --categories-muted: #b7aaa3;
    --categories-border: #34313a;
}

.dark .categories-page-header h1,
.dark .category-stat-card > div > strong,
.dark .categories-directory-header h2,
.dark .category-card h3,
.dark .category-subcategory-count > strong,
.dark .categories-empty-state > strong {
    color: var(--categories-ink);
}

.dark .categories-page-header p,
.dark .categories-directory-header p {
    color: var(--categories-muted);
}

.dark .category-stat-card,
.dark .categories-directory {
    border-color: var(--categories-border);
    background: #1d2029;
}

.dark .category-stat-icon.is-plum,
.dark .category-card-icon,
.dark .categories-empty-state > span {
    color: #f0c1cb;
    background: rgba(120, 40, 61, 0.2);
}

.dark .category-stat-icon.is-sage,
.dark .category-status.is-active {
    border-color: rgba(157, 208, 173, 0.25);
    color: #9ed0ad;
    background: rgba(57, 116, 81, 0.2);
}

.dark .category-stat-icon.is-copper {
    color: #e0b28f;
    background: rgba(185, 121, 70, 0.16);
}

.dark .category-stat-card > div > span,
.dark .category-stat-card > div > small,
.dark .category-card-description,
.dark .category-subcategory-count > span,
.dark .categories-empty-state {
    color: var(--categories-muted);
}

.dark .categories-directory-header > span,
.dark .category-slug {
    border-color: var(--categories-border);
    color: var(--categories-muted);
    background: #232633;
}

.dark .category-card {
    border-color: var(--categories-border);
    background: linear-gradient(145deg, #1d2029 0%, #222631 100%);
}

.dark .category-card:hover {
    border-color: #674550;
    box-shadow: 0 0.6rem 1.4rem rgba(0, 0, 0, 0.2);
}

.dark .category-status.is-inactive {
    border-color: #414856;
    color: #c3b9b1;
    background: #232633;
}

.dark .category-slug > span {
    color: #b7aaa3;
}

.dark .category-slug code {
    color: #e5aebb;
}

@media (max-width: 767.98px) {
    .categories-page-header {
        align-items: stretch;
        flex-direction: column;
    }

    .categories-add-button {
        align-self: flex-start;
    }

    .categories-directory {
        padding: 0.9rem;
    }

    .categories-directory-header {
        align-items: flex-start;
        flex-direction: column;
    }

    .category-card {
        min-height: 15rem;
    }
}

.catalog-manager-subcategories {
    --subcategories-accent: #78283d;
    --subcategories-ink: #38252c;
    --subcategories-muted: #817873;
    --subcategories-border: #ece5df;
}

.subcategories-page-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1.5rem;
    margin-bottom: 1.5rem;
}

.subcategories-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    color: var(--subcategories-accent);
    font-size: 0.72rem;
    font-weight: 750;
    letter-spacing: 0.08em;
    text-transform: uppercase;
}

.subcategories-page-header h1 {
    margin: 0.35rem 0 0;
    color: var(--subcategories-ink);
    font-size: clamp(1.6rem, 2.5vw, 2rem);
    font-weight: 800;
    letter-spacing: -0.035em;
}

.subcategories-page-header p {
    margin: 0.45rem 0 0;
    color: var(--subcategories-muted);
    font-size: 0.88rem;
}

.subcategories-add-button {
    display: inline-flex;
    min-height: 2.8rem;
    align-items: center;
    justify-content: center;
    gap: 0.55rem;
    padding: 0.65rem 1rem;
    border-color: var(--subcategories-accent);
    border-radius: 0.75rem;
    background: var(--subcategories-accent);
    font-size: 0.8rem;
    font-weight: 700;
    white-space: nowrap;
}

.subcategories-add-button:hover,
.subcategories-add-button:focus {
    border-color: #5e1e30;
    background: #5e1e30;
}

.subcategories-overview > div {
    display: flex;
}

.subcategory-stat-card {
    display: flex;
    width: 100%;
    min-height: 6.7rem;
    align-items: flex-start;
    gap: 0.85rem;
    padding: 1rem;
    border: 1px solid var(--subcategories-border);
    border-radius: 1rem;
    background: #fff;
    box-shadow: 0 0.35rem 1rem rgba(63, 39, 29, 0.045);
}

.subcategory-stat-icon {
    display: grid;
    width: 2.6rem;
    height: 2.6rem;
    flex: 0 0 auto;
    place-items: center;
    border-radius: 0.8rem;
}

.subcategory-stat-icon.is-plum {
    color: var(--subcategories-accent);
    background: #f7edf0;
}

.subcategory-stat-icon.is-sage {
    color: #397451;
    background: #eaf5ee;
}

.subcategory-stat-icon.is-copper {
    color: #96603a;
    background: #fbf1e8;
}

.subcategory-stat-card > div {
    display: flex;
    min-width: 0;
    flex-direction: column;
}

.subcategory-stat-card > div > span {
    color: var(--subcategories-muted);
    font-size: 0.73rem;
    font-weight: 700;
}

.subcategory-stat-card > div > strong {
    margin-top: 0.16rem;
    color: var(--subcategories-ink);
    font-size: 1.35rem;
    font-weight: 800;
    line-height: 1.15;
}

.subcategory-stat-card > div > small {
    margin-top: 0.28rem;
    color: #9a8b86;
    font-size: 0.68rem;
}

.subcategories-table-panel {
    overflow: hidden;
    border: 1px solid var(--subcategories-border);
    border-radius: 1rem;
    background: #fff;
    box-shadow: 0 0.45rem 1.35rem rgba(63, 39, 29, 0.05);
}

.subcategories-panel-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding: 1.2rem 1.2rem 1rem;
}

.subcategories-panel-heading h2 {
    margin: 0;
    color: var(--subcategories-ink);
    font-size: 1rem;
    font-weight: 750;
}

.subcategories-panel-heading p {
    margin: 0.25rem 0 0;
    color: var(--subcategories-muted);
    font-size: 0.76rem;
}

.subcategories-result-count {
    flex: 0 0 auto;
    padding: 0.38rem 0.65rem;
    border: 1px solid var(--subcategories-border);
    border-radius: 999px;
    color: var(--subcategories-muted);
    background: #fcfaf9;
    font-size: 0.7rem;
    font-weight: 700;
}

.subcategories-toolbar {
    display: flex;
    align-items: flex-end;
    gap: 0.7rem;
    padding: 0 1.2rem 1rem;
}

.subcategory-search-field {
    display: flex;
    min-width: 15rem;
    height: 2.65rem;
    flex: 1 1 18rem;
    align-items: center;
    gap: 0.55rem;
    padding: 0 0.75rem;
    border: 1px solid var(--subcategories-border);
    border-radius: 0.65rem;
    color: #968983;
    background: #fff;
}

.subcategory-search-field:focus-within {
    border-color: #bd8c99;
    box-shadow: 0 0 0 0.2rem rgba(120, 40, 61, 0.1);
}

.subcategory-search-field input {
    width: 100%;
    min-width: 0;
    padding: 0;
    border: 0;
    outline: 0;
    color: var(--subcategories-ink);
    background: transparent;
    font-size: 0.76rem;
}

.subcategory-search-field input:focus {
    box-shadow: none;
}

.subcategory-search-field input::placeholder {
    color: #a39791;
}

.subcategory-search-field input::-webkit-search-cancel-button {
    display: none;
}

.subcategory-search-field button {
    display: grid;
    width: 1.6rem;
    height: 1.6rem;
    flex: 0 0 auto;
    place-items: center;
    padding: 0;
    border: 0;
    border-radius: 50%;
    color: #82736e;
    background: transparent;
}

.subcategory-search-field button:hover {
    color: var(--subcategories-accent);
    background: #f7edf0;
}

.subcategory-filter-field {
    display: flex;
    min-width: 8.5rem;
    flex-direction: column;
    gap: 0.3rem;
    color: var(--subcategories-muted);
    font-size: 0.66rem;
    font-weight: 700;
}

.subcategory-filter-field select {
    height: 2.65rem;
    padding: 0.45rem 2rem 0.45rem 0.7rem;
    border: 1px solid var(--subcategories-border);
    border-radius: 0.65rem;
    color: var(--subcategories-ink);
    background-color: #fff;
    font-size: 0.75rem;
}

.subcategory-clear-filters {
    min-height: 2.65rem;
    padding: 0 0.55rem;
    border: 0;
    color: var(--subcategories-accent);
    background: transparent;
    font-size: 0.72rem;
    font-weight: 700;
    white-space: nowrap;
}

.subcategory-clear-filters:hover {
    text-decoration: underline;
}

.subcategories-table-wrap {
    border-top: 1px solid var(--subcategories-border);
}

.subcategories-table {
    min-width: 48rem;
}

.subcategories-table thead th {
    padding: 0.75rem 0.9rem;
    border-bottom: 1px solid var(--subcategories-border);
    color: #8c7d77;
    background: #fcfaf9;
    font-size: 0.66rem;
    font-weight: 750;
    letter-spacing: 0.045em;
    text-transform: uppercase;
    white-space: nowrap;
}

.subcategories-table tbody td {
    padding: 0.82rem 0.9rem;
    border-color: #f2ece8;
    color: var(--subcategories-ink);
    font-size: 0.76rem;
}

.subcategories-table tbody tr:last-child td {
    border-bottom: 0;
}

.subcategories-table tbody tr:not(:last-child):hover {
    background: #fdfaf9;
}

.subcategories-table .subcategory-row-number {
    width: 3.25rem;
    color: #988982;
    font-size: 0.7rem;
    text-align: center;
}

.subcategory-name-cell {
    display: flex;
    min-width: 11rem;
    flex-direction: column;
    gap: 0.18rem;
}

.subcategory-name-cell strong {
    color: var(--subcategories-ink);
    font-size: 0.78rem;
    font-weight: 750;
}

.subcategory-name-cell small {
    max-width: 19rem;
    overflow: hidden;
    color: var(--subcategories-muted);
    font-size: 0.67rem;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.subcategory-category-label {
    display: inline-flex;
    align-items: center;
    padding: 0.35rem 0.55rem;
    border: 1px solid #eee4e1;
    border-radius: 999px;
    color: #765a61;
    background: #fcf7f6;
    font-size: 0.68rem;
    font-weight: 650;
    white-space: nowrap;
}

.subcategory-slug {
    color: #765a61;
    font-size: 0.7rem;
    white-space: nowrap;
}

.subcategory-status {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.35rem 0.55rem;
    border: 1px solid transparent;
    border-radius: 999px;
    font-size: 0.66rem;
    font-weight: 750;
    white-space: nowrap;
}

.subcategory-status > span {
    width: 0.4rem;
    height: 0.4rem;
    border-radius: 50%;
    background: currentColor;
}

.subcategory-status.is-active {
    border-color: #cce5d4;
    color: #397451;
    background: #eaf5ee;
}

.subcategory-status.is-inactive {
    border-color: #e2d9d4;
    color: #796a64;
    background: #f5f1ee;
}

.subcategories-table tbody .subcategory-table-empty {
    height: 12rem;
    padding: 1.5rem;
    color: var(--subcategories-muted);
    text-align: center;
}

.subcategory-table-empty strong,
.subcategory-table-empty span {
    display: block;
}

.subcategory-table-empty strong {
    color: var(--subcategories-ink);
    font-size: 0.85rem;
}

.subcategory-table-empty span {
    margin-top: 0.35rem;
    font-size: 0.72rem;
}

.dark .catalog-manager-subcategories {
    --subcategories-ink: #f1e9e3;
    --subcategories-muted: #b7aaa3;
    --subcategories-border: #34313a;
}

.dark .subcategories-page-header h1,
.dark .subcategory-stat-card > div > strong,
.dark .subcategories-panel-heading h2,
.dark .subcategory-name-cell strong,
.dark .subcategory-table-empty strong {
    color: var(--subcategories-ink);
}

.dark .subcategories-page-header p,
.dark .subcategories-panel-heading p {
    color: var(--subcategories-muted);
}

.dark .subcategory-stat-card,
.dark .subcategories-table-panel {
    border-color: var(--subcategories-border);
    background: #1d2029;
}

.dark .subcategory-stat-icon.is-plum {
    color: #f0c1cb;
    background: rgba(120, 40, 61, 0.2);
}

.dark .subcategory-stat-icon.is-sage,
.dark .subcategory-status.is-active {
    border-color: rgba(157, 208, 173, 0.25);
    color: #9ed0ad;
    background: rgba(57, 116, 81, 0.2);
}

.dark .subcategory-stat-icon.is-copper {
    color: #e0b28f;
    background: rgba(185, 121, 70, 0.16);
}

.dark .subcategory-stat-card > div > span,
.dark .subcategory-stat-card > div > small,
.dark .subcategory-name-cell small {
    color: var(--subcategories-muted);
}

.dark .subcategories-result-count,
.dark .subcategory-search-field,
.dark .subcategory-filter-field select {
    border-color: var(--subcategories-border);
    color: var(--subcategories-muted);
    background: #232633;
}

.dark .subcategory-search-field input,
.dark .subcategory-filter-field select {
    color: var(--subcategories-ink);
}

.dark .subcategory-search-field input::placeholder {
    color: #968a84;
}

.dark .subcategory-search-field button {
    color: #c1b4ae;
}

.dark .subcategory-search-field button:hover {
    color: #f0c1cb;
    background: rgba(120, 40, 61, 0.2);
}

.dark .subcategories-table-wrap,
.dark .subcategories-table thead th,
.dark .subcategories-table tbody td {
    border-color: var(--subcategories-border);
}

.dark .subcategories-table thead th {
    color: #b7aaa3;
    background: #232633;
}

.dark .subcategories-table tbody td {
    color: var(--subcategories-ink);
}

.dark .subcategories-table tbody tr:not(:last-child):hover {
    background: #232633;
}

.dark .subcategories-table .subcategory-row-number,
.dark .subcategory-table-empty {
    color: var(--subcategories-muted);
}

.dark .subcategory-category-label {
    border-color: #414856;
    color: #e5aebb;
    background: #282632;
}

.dark .subcategory-slug {
    color: #e5aebb;
}

.dark .subcategory-status.is-inactive {
    border-color: #414856;
    color: #c3b9b1;
    background: #232633;
}

@media (max-width: 767.98px) {
    .subcategories-page-header {
        align-items: stretch;
        flex-direction: column;
    }

    .subcategories-add-button {
        align-self: flex-start;
    }

    .subcategories-panel-heading {
        align-items: flex-start;
        flex-direction: column;
        padding: 1rem 0.9rem;
    }

    .subcategories-toolbar {
        align-items: stretch;
        flex-direction: column;
        padding: 0 0.9rem 0.9rem;
    }

    .subcategory-search-field,
    .subcategory-filter-field {
        min-width: 0;
        width: 100%;
        flex-basis: auto;
    }

    .subcategory-clear-filters {
        align-self: flex-start;
    }
}

.catalog-manager-colors {
    --colors-accent: #78283d;
    --colors-ink: #38252c;
    --colors-muted: #817873;
    --colors-border: #ece5df;
}

.colors-page-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1.5rem;
    margin-bottom: 1.5rem;
}

.colors-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    color: var(--colors-accent);
    font-size: 0.72rem;
    font-weight: 750;
    letter-spacing: 0.08em;
    text-transform: uppercase;
}

.colors-page-header h1 {
    margin: 0.35rem 0 0;
    color: var(--colors-ink);
    font-size: clamp(1.6rem, 2.5vw, 2rem);
    font-weight: 800;
    letter-spacing: -0.035em;
}

.colors-page-header p {
    margin: 0.45rem 0 0;
    color: var(--colors-muted);
    font-size: 0.88rem;
}

.colors-add-button {
    display: inline-flex;
    min-height: 2.8rem;
    align-items: center;
    justify-content: center;
    gap: 0.55rem;
    padding: 0.65rem 1rem;
    border-color: var(--colors-accent);
    border-radius: 0.75rem;
    background: var(--colors-accent);
    font-size: 0.8rem;
    font-weight: 700;
    white-space: nowrap;
}

.colors-add-button:hover,
.colors-add-button:focus {
    border-color: #5e1e30;
    background: #5e1e30;
}

.colors-overview > div {
    display: flex;
}

.color-stat-card {
    display: flex;
    width: 100%;
    min-height: 6.7rem;
    align-items: flex-start;
    gap: 0.85rem;
    padding: 1rem;
    border: 1px solid var(--colors-border);
    border-radius: 1rem;
    background: #fff;
    box-shadow: 0 0.35rem 1rem rgba(63, 39, 29, 0.045);
}

.color-stat-icon,
.colors-empty-state > span {
    display: grid;
    width: 2.6rem;
    height: 2.6rem;
    flex: 0 0 auto;
    place-items: center;
    border-radius: 0.8rem;
    color: var(--colors-accent);
    background: #f7edf0;
}

.color-stat-icon.is-neutral {
    position: relative;
    overflow: hidden;
    background: conic-gradient(#78283d 0 25%, #f5d6c6 25% 50%, #d2e0d1 50% 75%, #e3c9df 75% 100%);
}

.color-stat-icon.is-neutral > span {
    width: 1.2rem;
    height: 1.2rem;
    border: 2px solid rgba(255, 255, 255, 0.9);
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.55);
}

.color-stat-card > div {
    display: flex;
    min-width: 0;
    flex-direction: column;
}

.color-stat-card > div > span {
    color: var(--colors-muted);
    font-size: 0.73rem;
    font-weight: 700;
}

.color-stat-card > div > strong {
    margin-top: 0.16rem;
    color: var(--colors-ink);
    font-size: 1.35rem;
    font-weight: 800;
    line-height: 1.15;
}

.color-stat-card > div > small {
    margin-top: 0.28rem;
    color: #9a8b86;
    font-size: 0.68rem;
}

.colors-palette-panel {
    padding: 1.2rem;
    border: 1px solid var(--colors-border);
    border-radius: 1rem;
    background: #fff;
    box-shadow: 0 0.45rem 1.35rem rgba(63, 39, 29, 0.05);
}

.colors-panel-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    margin-bottom: 1rem;
}

.colors-panel-heading h2 {
    margin: 0;
    color: var(--colors-ink);
    font-size: 1rem;
    font-weight: 750;
}

.colors-panel-heading p {
    margin: 0.25rem 0 0;
    color: var(--colors-muted);
    font-size: 0.76rem;
}

.colors-result-count {
    flex: 0 0 auto;
    padding: 0.38rem 0.65rem;
    border: 1px solid var(--colors-border);
    border-radius: 999px;
    color: var(--colors-muted);
    background: #fcfaf9;
    font-size: 0.7rem;
    font-weight: 700;
}

.colors-toolbar {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    margin-bottom: 1rem;
}

.color-search-field {
    display: flex;
    width: min(100%, 28rem);
    height: 2.65rem;
    align-items: center;
    gap: 0.55rem;
    padding: 0 0.75rem;
    border: 1px solid var(--colors-border);
    border-radius: 0.65rem;
    color: #968983;
    background: #fff;
}

.color-search-field:focus-within {
    border-color: #bd8c99;
    box-shadow: 0 0 0 0.2rem rgba(120, 40, 61, 0.1);
}

.color-search-field input {
    width: 100%;
    min-width: 0;
    padding: 0;
    border: 0;
    outline: 0;
    color: var(--colors-ink);
    background: transparent;
    font-size: 0.76rem;
}

.color-search-field input:focus {
    box-shadow: none;
}

.color-search-field input::placeholder {
    color: #a39791;
}

.color-search-field input::-webkit-search-cancel-button {
    display: none;
}

.color-search-field button {
    display: grid;
    width: 1.6rem;
    height: 1.6rem;
    flex: 0 0 auto;
    place-items: center;
    padding: 0;
    border: 0;
    border-radius: 50%;
    color: #82736e;
    background: transparent;
}

.color-search-field button:hover {
    color: var(--colors-accent);
    background: #f7edf0;
}

.color-clear-search {
    padding: 0.4rem 0.55rem;
    border: 0;
    color: var(--colors-accent);
    background: transparent;
    font-size: 0.72rem;
    font-weight: 700;
}

.color-clear-search:hover {
    text-decoration: underline;
}

.color-palette-card {
    height: 100%;
    overflow: hidden;
    border: 1px solid var(--colors-border);
    border-radius: 0.9rem;
    background: #fff;
    transition:
        border-color 0.18s ease,
        box-shadow 0.18s ease,
        transform 0.18s ease;
}

.color-palette-card:hover {
    transform: translateY(-2px);
    border-color: #d7bec5;
    box-shadow: 0 0.6rem 1.4rem rgba(63, 39, 29, 0.075);
}

.color-swatch-preview {
    position: relative;
    display: flex;
    min-height: 7rem;
    align-items: flex-end;
    padding: 0.7rem;
}

.color-swatch-preview > span {
    padding: 0.3rem 0.5rem;
    border: 1px solid rgba(255, 255, 255, 0.28);
    border-radius: 999px;
    color: #fff;
    background: rgba(22, 18, 19, 0.48);
    font-family: var(--bs-font-monospace);
    font-size: 0.65rem;
    font-weight: 650;
    letter-spacing: 0.025em;
    text-shadow: 0 1px 2px rgba(0, 0, 0, 0.25);
}

.color-card-details {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.6rem;
    padding: 0.8rem;
}

.color-card-identity {
    display: flex;
    min-width: 0;
    flex-direction: column;
    gap: 0.2rem;
}

.color-card-identity h3 {
    overflow: hidden;
    margin: 0;
    color: var(--colors-ink);
    font-size: 0.82rem;
    font-weight: 750;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.color-card-identity code {
    color: var(--colors-muted);
    font-size: 0.68rem;
}

.color-card-actions {
    display: flex;
    flex: 0 0 auto;
    gap: 0.35rem;
}

.color-card-actions .btn {
    min-width: 3.2rem;
    border-radius: 0.55rem;
    font-size: 0.66rem;
    font-weight: 650;
}

.colors-empty-state {
    display: flex;
    min-height: 14rem;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 0.35rem;
    color: var(--colors-muted);
    text-align: center;
}

.colors-empty-state > strong {
    color: var(--colors-ink);
    font-size: 0.85rem;
}

.colors-empty-state > small {
    font-size: 0.72rem;
}

.dark .catalog-manager-colors {
    --colors-ink: #f1e9e3;
    --colors-muted: #b7aaa3;
    --colors-border: #34313a;
}

.dark .colors-page-header h1,
.dark .color-stat-card > div > strong,
.dark .colors-panel-heading h2,
.dark .color-card-identity h3,
.dark .colors-empty-state > strong {
    color: var(--colors-ink);
}

.dark .colors-page-header p,
.dark .colors-panel-heading p {
    color: var(--colors-muted);
}

.dark .color-stat-card,
.dark .colors-palette-panel {
    border-color: var(--colors-border);
    background: #1d2029;
}

.dark .color-stat-icon {
    color: #f0c1cb;
    background: rgba(120, 40, 61, 0.2);
}

.dark .color-stat-card > div > span,
.dark .color-stat-card > div > small,
.dark .color-card-identity code,
.dark .colors-empty-state {
    color: var(--colors-muted);
}

.dark .colors-result-count,
.dark .color-search-field {
    border-color: var(--colors-border);
    color: var(--colors-muted);
    background: #232633;
}

.dark .color-search-field input {
    color: var(--colors-ink);
}

.dark .color-search-field input::placeholder {
    color: #968a84;
}

.dark .color-search-field button {
    color: #c1b4ae;
}

.dark .color-search-field button:hover {
    color: #f0c1cb;
    background: rgba(120, 40, 61, 0.2);
}

.dark .color-palette-card {
    border-color: var(--colors-border);
    background: #1d2029;
}

.dark .color-palette-card:hover {
    border-color: #674550;
    box-shadow: 0 0.6rem 1.4rem rgba(0, 0, 0, 0.2);
}

@media (max-width: 767.98px) {
    .colors-page-header {
        align-items: stretch;
        flex-direction: column;
    }

    .colors-add-button {
        align-self: flex-start;
    }

    .colors-palette-panel {
        padding: 0.9rem;
    }

    .colors-panel-heading {
        align-items: flex-start;
        flex-direction: column;
    }

    .color-search-field {
        width: 100%;
    }

    .color-card-details {
        align-items: flex-start;
        flex-direction: column;
    }
}

.catalog-manager-sizes {
    --sizes-accent: #78283d;
    --sizes-ink: #38252c;
    --sizes-muted: #817873;
    --sizes-border: #ece5df;
}

.sizes-page-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1.5rem;
    margin-bottom: 1.5rem;
}

.sizes-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    color: var(--sizes-accent);
    font-size: 0.72rem;
    font-weight: 750;
    letter-spacing: 0.08em;
    text-transform: uppercase;
}

.sizes-page-header h1 {
    margin: 0.35rem 0 0;
    color: var(--sizes-ink);
    font-size: clamp(1.6rem, 2.5vw, 2rem);
    font-weight: 800;
    letter-spacing: -0.035em;
}

.sizes-page-header p {
    margin: 0.45rem 0 0;
    color: var(--sizes-muted);
    font-size: 0.88rem;
}

.sizes-add-button {
    display: inline-flex;
    min-height: 2.8rem;
    align-items: center;
    justify-content: center;
    gap: 0.55rem;
    padding: 0.65rem 1rem;
    border-color: var(--sizes-accent);
    border-radius: 0.75rem;
    background: var(--sizes-accent);
    font-size: 0.8rem;
    font-weight: 700;
    white-space: nowrap;
}

.sizes-add-button:hover,
.sizes-add-button:focus {
    border-color: #5e1e30;
    background: #5e1e30;
}

.sizes-overview > div {
    display: flex;
}

.size-stat-card {
    display: flex;
    width: 100%;
    min-height: 6.7rem;
    align-items: flex-start;
    gap: 0.85rem;
    padding: 1rem;
    border: 1px solid var(--sizes-border);
    border-radius: 1rem;
    background: #fff;
    box-shadow: 0 0.35rem 1rem rgba(63, 39, 29, 0.045);
}

.size-stat-icon {
    display: grid;
    width: 2.6rem;
    height: 2.6rem;
    flex: 0 0 auto;
    place-items: center;
    border-radius: 0.8rem;
    color: var(--sizes-accent);
    background: #f7edf0;
    font-size: 0.65rem;
    font-weight: 800;
}

.size-stat-icon.is-plum {
    color: #78283d;
    background: #f7edf0;
}

.size-stat-icon.is-sage {
    color: #397451;
    background: #eaf5ee;
}

.size-stat-icon.is-copper {
    color: #96603a;
    background: #fbf1e8;
}

.size-stat-card > div {
    display: flex;
    min-width: 0;
    flex-direction: column;
}

.size-stat-card > div > span {
    color: var(--sizes-muted);
    font-size: 0.73rem;
    font-weight: 700;
}

.size-stat-card > div > strong {
    margin-top: 0.16rem;
    color: var(--sizes-ink);
    font-size: 1.15rem;
    font-weight: 800;
    line-height: 1.25;
}

.size-stat-card > div > small {
    margin-top: 0.28rem;
    color: #9a8b86;
    font-size: 0.68rem;
}

.sizes-table-panel {
    overflow: hidden;
    border: 1px solid var(--sizes-border);
    border-radius: 1rem;
    background: #fff;
    box-shadow: 0 0.45rem 1.35rem rgba(63, 39, 29, 0.05);
}

.sizes-panel-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding: 1.2rem 1.2rem 1rem;
}

.sizes-panel-heading h2 {
    margin: 0;
    color: var(--sizes-ink);
    font-size: 1rem;
    font-weight: 750;
}

.sizes-panel-heading p {
    margin: 0.25rem 0 0;
    color: var(--sizes-muted);
    font-size: 0.76rem;
}

.sizes-result-count {
    flex: 0 0 auto;
    padding: 0.38rem 0.65rem;
    border: 1px solid var(--sizes-border);
    border-radius: 999px;
    color: var(--sizes-muted);
    background: #fcfaf9;
    font-size: 0.7rem;
    font-weight: 700;
}

.sizes-toolbar {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0 1.2rem 1rem;
}

.size-search-field {
    display: flex;
    width: min(100%, 28rem);
    height: 2.65rem;
    align-items: center;
    gap: 0.55rem;
    padding: 0 0.75rem;
    border: 1px solid var(--sizes-border);
    border-radius: 0.65rem;
    color: #968983;
    background: #fff;
}

.size-search-field:focus-within {
    border-color: #bd8c99;
    box-shadow: 0 0 0 0.2rem rgba(120, 40, 61, 0.1);
}

.size-search-field input {
    width: 100%;
    min-width: 0;
    padding: 0;
    border: 0;
    outline: 0;
    color: var(--sizes-ink);
    background: transparent;
    font-size: 0.76rem;
}

.size-search-field input:focus {
    box-shadow: none;
}

.size-search-field input::placeholder {
    color: #a39791;
}

.size-search-field input::-webkit-search-cancel-button {
    display: none;
}

.size-search-field button {
    display: grid;
    width: 1.6rem;
    height: 1.6rem;
    flex: 0 0 auto;
    place-items: center;
    padding: 0;
    border: 0;
    border-radius: 50%;
    color: #82736e;
    background: transparent;
}

.size-search-field button:hover {
    color: var(--sizes-accent);
    background: #f7edf0;
}

.size-clear-search {
    padding: 0.4rem 0.55rem;
    border: 0;
    color: var(--sizes-accent);
    background: transparent;
    font-size: 0.72rem;
    font-weight: 700;
}

.size-clear-search:hover {
    text-decoration: underline;
}

.sizes-table-wrap {
    border-top: 1px solid var(--sizes-border);
}

.sizes-table {
    min-width: 42rem;
}

.sizes-table thead th {
    padding: 0.75rem 0.9rem;
    border-bottom: 1px solid var(--sizes-border);
    color: #8c7d77;
    background: #fcfaf9;
    font-size: 0.66rem;
    font-weight: 750;
    letter-spacing: 0.045em;
    text-transform: uppercase;
    white-space: nowrap;
}

.sizes-table tbody td {
    padding: 0.82rem 0.9rem;
    border-color: #f2ece8;
    color: var(--sizes-ink);
    font-size: 0.76rem;
}

.sizes-table tbody tr:last-child td {
    border-bottom: 0;
}

.sizes-table tbody tr:not(:last-child):hover {
    background: #fdfaf9;
}

.sizes-table .size-row-number {
    width: 3.25rem;
    color: #988982;
    font-size: 0.7rem;
    text-align: center;
}

.size-value {
    display: inline-flex;
    min-width: 4.3rem;
    align-items: center;
    justify-content: space-between;
    gap: 0.65rem;
    padding: 0.4rem 0.55rem;
    border: 1px solid #eee4e1;
    border-radius: 0.6rem;
    background: #fcf7f6;
}

.size-value > small {
    color: #907f79;
    font-size: 0.6rem;
    font-weight: 750;
}

.size-value > strong {
    color: var(--sizes-ink);
    font-size: 0.76rem;
    font-weight: 800;
}

.sizes-table tbody .size-table-empty {
    height: 12rem;
    padding: 1.5rem;
    color: var(--sizes-muted);
    text-align: center;
}

.size-table-empty strong,
.size-table-empty span {
    display: block;
}

.size-table-empty strong {
    color: var(--sizes-ink);
    font-size: 0.85rem;
}

.size-table-empty span {
    margin-top: 0.35rem;
    font-size: 0.72rem;
}

.dark .catalog-manager-sizes {
    --sizes-ink: #f1e9e3;
    --sizes-muted: #b7aaa3;
    --sizes-border: #34313a;
}

.dark .sizes-page-header h1,
.dark .size-stat-card > div > strong,
.dark .sizes-panel-heading h2,
.dark .size-value > strong,
.dark .size-table-empty strong {
    color: var(--sizes-ink);
}

.dark .sizes-page-header p,
.dark .sizes-panel-heading p {
    color: var(--sizes-muted);
}

.dark .size-stat-card,
.dark .sizes-table-panel {
    border-color: var(--sizes-border);
    background: #1d2029;
}

.dark .size-stat-icon {
    color: #f0c1cb;
    background: rgba(120, 40, 61, 0.2);
}

.dark .size-stat-icon.is-sage {
    color: #9ed0ad;
    background: rgba(57, 116, 81, 0.2);
}

.dark .size-stat-icon.is-copper {
    color: #e0b28f;
    background: rgba(185, 121, 70, 0.16);
}

.dark .size-stat-card > div > span,
.dark .size-stat-card > div > small,
.dark .size-table-empty,
.dark .sizes-table .size-row-number {
    color: var(--sizes-muted);
}

.dark .sizes-result-count,
.dark .size-search-field {
    border-color: var(--sizes-border);
    color: var(--sizes-muted);
    background: #232633;
}

.dark .size-search-field input {
    color: var(--sizes-ink);
}

.dark .size-search-field input::placeholder {
    color: #968a84;
}

.dark .size-search-field button {
    color: #c1b4ae;
}

.dark .size-search-field button:hover {
    color: #f0c1cb;
    background: rgba(120, 40, 61, 0.2);
}

.dark .sizes-table-wrap,
.dark .sizes-table thead th,
.dark .sizes-table tbody td {
    border-color: var(--sizes-border);
}

.dark .sizes-table thead th {
    color: #b7aaa3;
    background: #232633;
}

.dark .sizes-table tbody td {
    color: var(--sizes-ink);
}

.dark .sizes-table tbody tr:not(:last-child):hover {
    background: #232633;
}

.dark .size-value {
    border-color: #414856;
    background: #282632;
}

.dark .size-value > small {
    color: #b7aaa3;
}

@media (max-width: 767.98px) {
    .sizes-page-header {
        align-items: stretch;
        flex-direction: column;
    }

    .sizes-add-button {
        align-self: flex-start;
    }

    .sizes-panel-heading {
        align-items: flex-start;
        flex-direction: column;
        padding: 1rem 0.9rem;
    }

    .sizes-toolbar {
        padding: 0 0.9rem 0.9rem;
    }

    .size-search-field {
        width: 100%;
    }
}
</style>
