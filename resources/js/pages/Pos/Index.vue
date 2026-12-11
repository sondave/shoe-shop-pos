<script setup lang="ts">
import StaticModal from '@/components/pos/StaticModal.vue';
import { usePermission } from '@/composables/usePermission';
import AppLayout from '@/layouts/app/PosLayout.vue';
import { errorClass, fieldError } from '@/lib/form-errors';
import { useForm } from '@inertiajs/vue3';
import { Archive, ArrowRight, CreditCard, Footprints, Minus, PackageCheck, Plus, Search, ShoppingCart, Tag, Trash2, X } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import { Head } from '@inertiajs/vue3';

type Category = { id: number; name: string };
type Subcategory = { id: number; category_id: number; name: string };
type Color = { id: number; name: string; hex_code: string };
type Size = { id: number; eu_size: number | string; sort_order?: number };
type Variant = {
    id: number;
    color_id: number;
    size_id: number;
    sku: string;
    barcode: string | null;
    retail_price: number | string;
    wholesale_price: number | string;
    stock_quantity: number;
    color: Color;
    size: Size;
};
type Product = {
    id: number;
    name: string;
    brand: string | null;
    image_path: string | null;
    category_id: number;
    subcategory_id: number | null;
    category: Category;
    subcategory: Subcategory | null;
    variants: Variant[];
};
type CartLine = { product: Product; variant: Variant; quantity: number; priceMode: 'retail' | 'wholesale'; unitPrice: number };
type ReceiptItem = {
    id: number;
    product_variant_id: number;
    product_name: string;
    sku: string;
    color_name: string;
    eu_size: number | string;
    quantity: number;
    unit_price: string;
    line_total: string;
};
type Receipt = {
    id: number;
    receipt_number: string;
    subtotal: string;
    discount: string;
    discount_reason: string | null;
    tax: string;
    total: string;
    created_at: string;
    user: { name: string };
    items: ReceiptItem[];
    payments: { method: string; amount: string; reference_code: string | null }[];
};
type Payment = { method: 'cash' | 'mpesa'; amount: number };
type CheckoutPayload = {
    discount: number;
    discount_reason: string;
    mpesa_reference: string;
    items: { variant_id: number; quantity: number; price_mode: 'retail' | 'wholesale'; unit_price: number }[];
    payments: Payment[];
};
type ParkedCart = { id: number; lines: CartLine[]; discount: number; discountReason: string };

const props = defineProps<{
    products: Product[];
    categories: Category[];
    subcategories: Subcategory[];
    receipt: Receipt | null;
}>();

const { can } = usePermission();
const search = ref('');
const selectedCategory = ref<number | ''>('');
const selectedSubcategory = ref<number | ''>('');
const cart = ref<CartLine[]>([]);
const discount = ref(0);
const discountReason = ref('');
const mpesaReference = ref('');
const parkedCarts = ref<ParkedCart[]>([]);
const variantModalOpen = ref(false);
const paymentModalOpen = ref(false);
const receiptModalOpen = ref(false);
const exchangeModalOpen = ref(false);
const selectedProduct = ref<Product | null>(null);
const selectedColorId = ref<number | ''>('');
const selectedVariantId = ref<number | ''>('');
const selectedQuantity = ref(1);
const selectedPriceMode = ref<'retail' | 'wholesale'>('retail');
const paymentMode = ref<'cash' | 'mpesa' | 'split'>('cash');
const singlePaymentAmount = ref(0);
const cashAmount = ref(0);
const mpesaAmount = ref(0);
const selectedExchangeItem = ref<ReceiptItem | null>(null);
const cartSection = ref<HTMLElement | null>(null);
const checkoutForm = useForm<CheckoutPayload>({
    discount: 0,
    discount_reason: '',
    mpesa_reference: '',
    items: [],
    payments: [],
});
const exchangeForm = useForm({
    to_variant_id: '' as number | '',
    price_adjustment: 0,
    notes: '',
});

const filteredSubcategories = computed(() =>
    props.subcategories.filter((subcategory) => subcategory.category_id === Number(selectedCategory.value)),
);
const visibleProducts = computed(() => {
    const query = search.value.trim().toLowerCase();
    return props.products.filter((product) => {
        const categoryMatches = selectedCategory.value === '' || product.category_id === Number(selectedCategory.value);
        const subcategoryMatches = selectedSubcategory.value === '' || product.subcategory_id === Number(selectedSubcategory.value);
        const queryMatches = !query || [
            product.name,
            product.brand ?? '',
            product.category.name,
            product.subcategory?.name ?? '',
            ...product.variants.flatMap((variant) => [variant.sku, variant.barcode ?? '', variant.color.name, String(variant.size.eu_size)]),
        ].join(' ').toLowerCase().includes(query);

        return categoryMatches && subcategoryMatches && queryMatches;
    });
});
const availableStyleCount = computed(() => props.products.filter((product) => productStock(product) > 0).length);
const availablePairCount = computed(() => props.products.reduce((total, product) => total + productStock(product), 0));
const cartQuantity = computed(() => cart.value.reduce((total, line) => total + line.quantity, 0));
const subtotal = computed(() => cart.value.reduce((sum, line) => sum + priceFor(line) * line.quantity, 0));
const hasInvalidUnitPrice = computed(() => cart.value.some(isUnitPriceInvalid));
const maximumDiscountCents = computed(() => {
    if (hasInvalidUnitPrice.value) {
        return 0;
    }

    let minimumDiscountCents = 0;
    let maximumDiscountCents = Math.max(Math.round(subtotal.value * 100) - 1, 0);

    while (minimumDiscountCents < maximumDiscountCents) {
        const candidateDiscountCents = Math.ceil((minimumDiscountCents + maximumDiscountCents) / 2);

        if (discountPreservesTierMinimums(candidateDiscountCents)) {
            minimumDiscountCents = candidateDiscountCents;
        } else {
            maximumDiscountCents = candidateDiscountCents - 1;
        }
    }

    return minimumDiscountCents;
});
const safeDiscount = computed(() => Math.min(Math.max(Number(discount.value) || 0, 0), maximumDiscountCents.value / 100));
const discountInvalid = computed(() => {
    const discountAmount = Number(discount.value) || 0;

    return (
        discountAmount < 0 ||
        (subtotal.value > 0 && discountAmount >= subtotal.value) ||
        Math.round(discountAmount * 100) > maximumDiscountCents.value
    );
});
const taxableAmount = computed(() => subtotal.value - safeDiscount.value);
const taxAmount = computed(() => Math.round(taxableAmount.value * 0.16 * 100) / 100);
const total = computed(() => taxableAmount.value + taxAmount.value);
const selectedVariant = computed(() =>
    selectedProduct.value?.variants.find((variant) => variant.id === Number(selectedVariantId.value)) ?? null,
);
const colorsForProduct = computed(() => {
    const variants = selectedProduct.value?.variants ?? [];
    return [...new Map(variants.map((variant) => [variant.color.id, variant.color])).values()];
});
const sizesForColor = computed(() =>
    (selectedProduct.value?.variants ?? [])
        .filter((variant) => variant.color_id === Number(selectedColorId.value))
        .sort((left, right) => Number(left.size.eu_size) - Number(right.size.eu_size)),
);
const exchangeOptions = computed(() => {
    if (!selectedExchangeItem.value) return [];
    const currentVariant = props.products.flatMap((product) => product.variants).find((variant) => variant.id === selectedExchangeItem.value?.product_variant_id);
    if (!currentVariant) return [];
    const product = props.products.find((candidate) => candidate.variants.some((variant) => variant.id === currentVariant.id));
    return product?.variants.filter((variant) => variant.color_id === currentVariant.color_id && variant.id !== currentVariant.id) ?? [];
});

watch(
    () => props.receipt,
    (receipt) => {
        receiptModalOpen.value = Boolean(receipt);
    },
    { immediate: true },
);

function priceFor(line: CartLine): number {
    return Number(line.unitPrice);
}

function minimumPriceFor(line: CartLine): number {
    return Number(line.variant[line.priceMode === 'retail' ? 'retail_price' : 'wholesale_price']);
}

function isUnitPriceInvalid(line: CartLine): boolean {
    const unitPrice = Number(line.unitPrice);

    return !Number.isFinite(unitPrice) || unitPrice < minimumPriceFor(line) || unitPrice > 99999999.99;
}

function discountPreservesTierMinimums(discountCents: number): boolean {
    const lineTotals = cart.value.map((line) => ({
        lineTotalCents: Math.round(priceFor(line) * line.quantity * 100),
        minimumLineTotalCents: Math.round(minimumPriceFor(line) * 100) * line.quantity,
    }));
    const subtotalCents = lineTotals.reduce((totalCents, line) => totalCents + line.lineTotalCents, 0);
    let allocatedDiscountCents = 0;

    return lineTotals.every((line, index) => {
        const lineDiscountCents =
            index === lineTotals.length - 1 || subtotalCents === 0
                ? discountCents - allocatedDiscountCents
                : Math.floor((discountCents * line.lineTotalCents) / subtotalCents);

        allocatedDiscountCents += lineDiscountCents;

        return line.lineTotalCents - lineDiscountCents >= line.minimumLineTotalCents;
    });
}

function money(amount: number | string): string {
    return new Intl.NumberFormat('en-KE', { style: 'currency', currency: 'KES', minimumFractionDigits: 2 }).format(Number(amount));
}

function productStock(product: Product): number {
    return product.variants.reduce((totalStock, variant) => totalStock + variant.stock_quantity, 0);
}

function scrollToCart() {
    cartSection.value?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function lowestRetailPrice(product: Product): number {
    const prices = product.variants.map((variant) => Number(variant.retail_price));
    return prices.length ? Math.min(...prices) : 0;
}

function openVariantPicker(product: Product) {
    selectedProduct.value = product;
    selectedQuantity.value = 1;
    selectedPriceMode.value = 'retail';
    const firstColor = product.variants.find((variant) => variant.stock_quantity > 0)?.color_id ?? product.variants[0]?.color_id ?? '';
    selectedColorId.value = firstColor;
    selectedVariantId.value = product.variants.find((variant) => variant.color_id === firstColor && variant.stock_quantity > 0)?.id ?? '';
    variantModalOpen.value = true;
}

function chooseColor(colorId: number) {
    selectedColorId.value = colorId;
    selectedVariantId.value = productVariantsForColor(colorId).find((variant) => variant.stock_quantity > 0)?.id ?? '';
}

function productVariantsForColor(colorId: number): Variant[] {
    return selectedProduct.value?.variants
        .filter((variant) => variant.color_id === colorId)
        .sort((left, right) => Number(left.size.eu_size) - Number(right.size.eu_size)) ?? [];
}

function addVariantToCart(product: Product, variant: Variant, quantity: number, priceMode: 'retail' | 'wholesale') {
    const existing = cart.value.find((line) => line.variant.id === variant.id);
    if (existing) {
        existing.quantity = Math.min(existing.quantity + quantity, variant.stock_quantity);
        if (existing.priceMode !== priceMode) {
            existing.priceMode = priceMode;
            existing.unitPrice = Number(variant[priceMode === 'retail' ? 'retail_price' : 'wholesale_price']);
        }
    } else {
        cart.value.push({
            product,
            variant,
            quantity: Math.min(quantity, variant.stock_quantity),
            priceMode,
            unitPrice: Number(variant[priceMode === 'retail' ? 'retail_price' : 'wholesale_price']),
        });
    }
}

function changePriceMode(line: CartLine, event: Event) {
    const selectedMode = (event.target as HTMLSelectElement).value;

    line.priceMode = selectedMode === 'wholesale' ? 'wholesale' : 'retail';
    line.unitPrice = minimumPriceFor(line);
}

function addSelectedVariant() {
    if (!selectedProduct.value || !selectedVariant.value || selectedVariant.value.stock_quantity < 1) return;
    addVariantToCart(selectedProduct.value, selectedVariant.value, selectedQuantity.value, selectedPriceMode.value);
    variantModalOpen.value = false;
}

function changeQuantity(line: CartLine, change: number) {
    const nextQuantity = line.quantity + change;
    if (nextQuantity < 1) {
        cart.value = cart.value.filter((candidate) => candidate !== line);
        return;
    }
    line.quantity = Math.min(nextQuantity, line.variant.stock_quantity);
}

function parkSale() {
    if (cart.value.length === 0) return;
    parkedCarts.value.push({
        id: Date.now(),
        lines: cart.value.map((line) => ({ ...line })),
        discount: Number(discount.value) || 0,
        discountReason: discountReason.value,
    });
    cart.value = [];
    discount.value = 0;
    discountReason.value = '';
}

function resumeSale(id: number) {
    if (cart.value.length > 0) parkSale();
    const parked = parkedCarts.value.find((candidate) => candidate.id === id);
    if (!parked) return;
    cart.value = parked.lines.map((line) => ({ ...line }));
    discount.value = parked.discount;
    discountReason.value = parked.discountReason;
    parkedCarts.value = parkedCarts.value.filter((candidate) => candidate.id !== id);
}

function openPayment() {
    checkoutForm.clearErrors();
    mpesaReference.value = '';
    paymentMode.value = 'cash';
    singlePaymentAmount.value = Number(total.value.toFixed(2));
    cashAmount.value = Number((total.value / 2).toFixed(2));
    mpesaAmount.value = Number((total.value - cashAmount.value).toFixed(2));
    paymentModalOpen.value = true;
}

function paymentLines(): Payment[] {
    if (paymentMode.value === 'cash' || paymentMode.value === 'mpesa') {
        return [{ method: paymentMode.value, amount: Number(singlePaymentAmount.value) }];
    }
    return [
        { method: 'cash', amount: Number(cashAmount.value) },
        { method: 'mpesa', amount: Number(mpesaAmount.value) },
    ];
}

function completeSale() {
    checkoutForm.transform(() => ({
        discount: Number(discount.value) || 0,
        discount_reason: discountReason.value,
        mpesa_reference: mpesaReference.value,
        items: cart.value.map((line) => ({
            variant_id: line.variant.id,
            quantity: line.quantity,
            price_mode: line.priceMode,
            unit_price: Number(line.unitPrice),
        })),
        payments: paymentLines(),
    }));
    checkoutForm.post('/pos/checkout', {
        onSuccess: () => {
            cart.value = [];
            discount.value = 0;
            discountReason.value = '';
            mpesaReference.value = '';
            paymentModalOpen.value = false;
        },
    });
}

function openExchange(item: ReceiptItem) {
    selectedExchangeItem.value = item;
    exchangeForm.reset();
    exchangeForm.clearErrors();
    exchangeModalOpen.value = true;
}

function submitExchange() {
    if (!selectedExchangeItem.value) return;
    exchangeForm.post(`/pos/sale-items/${selectedExchangeItem.value.id}/exchange`, {
        onSuccess: () => {
            exchangeModalOpen.value = false;
            receiptModalOpen.value = true;
        },
    });
}

function printReceipt() {
    window.print();
}
</script>

<template>
    <Head title="Point of Sale" />
    <AppLayout>
        <div class="container-fluid py-4 pos-page" :class="{ 'pos-page-has-cart': cart.length > 0 }">
            <div class="pos-page-heading d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
                <div>
                    <p class="pos-eyebrow mb-2">Sales workspace</p>
                    <h1 class="h2 mb-1">Point of sale</h1>
                    <p class="text-secondary mb-0">Find a style, choose a size, and build your sale.</p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <div class="pos-summary-pill">
                        <PackageCheck :size="18" aria-hidden="true" />
                        <span><strong>{{ availableStyleCount }}</strong> styles in stock</span>
                    </div>
                    <div class="pos-summary-pill">
                        <Footprints :size="18" aria-hidden="true" />
                        <span><strong>{{ availablePairCount }}</strong> pairs available</span>
                    </div>
                    <div class="pos-summary-pill pos-summary-pill-cart">
                        <ShoppingCart :size="18" aria-hidden="true" />
                        <span><strong>{{ cartQuantity }}</strong> pairs in sale</span>
                    </div>
                </div>
            </div>

            <div class="row g-4 align-items-start">
                <section class="col-xl-8">
                    <div class="card border-0 shadow-sm mb-3 pos-filter-card">
                        <div class="card-body">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                                <div>
                                    <h2 class="h5 mb-1">Find a style</h2>
                                    <p class="small text-secondary mb-0">Search by name, SKU, barcode, or EU size.</p>
                                </div>
                                <span class="pos-result-count">{{ visibleProducts.length }} styles</span>
                            </div>
                            <div class="row g-2 align-items-end">
                                <div class="col-lg-6">
                                    <label class="form-label" for="pos-search">Search catalogue</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><Search :size="17" aria-hidden="true" /></span>
                                        <input id="pos-search" v-model="search" class="form-control" placeholder="Try “loafer” or a barcode" />
                                        <button v-if="search" type="button" class="btn btn-outline-secondary" aria-label="Clear search" @click="search = ''">
                                            <X :size="17" aria-hidden="true" />
                                        </button>
                                    </div>
                                </div>
                                <div class="col-lg-3">
                                    <label class="form-label" for="pos-category">Category</label>
                                    <select id="pos-category" v-model.number="selectedCategory" class="form-select" @change="selectedSubcategory = ''">
                                        <option value="">All categories</option>
                                        <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
                                    </select>
                                </div>
                                <div class="col-lg-3">
                                    <label class="form-label" for="pos-subcategory">Subcategory</label>
                                    <select id="pos-subcategory" v-model.number="selectedSubcategory" class="form-select" :disabled="!selectedCategory">
                                        <option value="">All subcategories</option>
                                        <option v-for="subcategory in filteredSubcategories" :key="subcategory.id" :value="subcategory.id">{{ subcategory.name }}</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div v-for="product in visibleProducts" :key="product.id" class="col-6 col-md-4">
                            <button
                                type="button"
                                class="card product-card border-0 shadow-sm text-start w-100 h-100"
                                :class="{ 'product-card-unavailable': productStock(product) === 0 }"
                                :disabled="productStock(product) === 0"
                                @click="openVariantPicker(product)"
                            >
                                <div class="product-visual">
                                    <img v-if="product.image_path" :src="`/storage/${product.image_path}`" :alt="product.name" class="card-img-top object-fit-cover" />
                                    <div v-else class="product-image-placeholder d-flex flex-column align-items-center justify-content-center gap-2">
                                        <Footprints :size="34" stroke-width="1.5" aria-hidden="true" />
                                        <span>Ladies footwear</span>
                                    </div>
                                    <span class="product-stock-chip" :class="productStock(product) ? 'product-stock-available' : 'product-stock-empty'">
                                        {{ productStock(product) ? `${productStock(product)} pairs` : 'Out of stock' }}
                                    </span>
                                </div>
                                <div class="card-body">
                                    <div class="small text-secondary mb-1">{{ product.category.name }}<span v-if="product.subcategory"> · {{ product.subcategory.name }}</span></div>
                                    <h2 class="h6 product-name mb-3">{{ product.name }}</h2>
                                    <div class="d-flex justify-content-between align-items-end gap-2 product-price-row">
                                        <div>
                                            <span class="product-price-label">Retail from</span>
                                            <div class="fw-bold">{{ money(lowestRetailPrice(product)) }}</div>
                                        </div>
                                        <span class="product-select-hint" :class="{ 'text-muted': !productStock(product) }">
                                            {{ productStock(product) ? 'Choose size' : 'Unavailable' }}
                                            <ArrowRight :size="14" aria-hidden="true" />
                                        </span>
                                    </div>
                                </div>
                            </button>
                        </div>
                        <div v-if="visibleProducts.length === 0" class="col-12">
                            <div class="pos-empty-results text-center">
                                <Search :size="24" aria-hidden="true" />
                                <h3 class="h6 mt-3 mb-1">No styles found</h3>
                                <p class="small text-secondary mb-3">Try another search or clear the selected filters.</p>
                                <button type="button" class="btn btn-sm btn-outline-secondary" @click="search = ''; selectedCategory = ''; selectedSubcategory = ''">Clear search and filters</button>
                            </div>
                        </div>
                    </div>
                </section>

                <aside ref="cartSection" class="col-xl-4 pos-cart-column">
                    <div class="card border-0 shadow-sm pos-cart">
                        <div class="card-header pos-cart-header">
                            <div class="pos-cart-title">
                                <span class="pos-cart-title-icon"><ShoppingCart :size="18" aria-hidden="true" /></span>
                                <div>
                                    <span class="pos-cart-kicker">Sale in progress</span>
                                    <h2>Current sale</h2>
                                    <span class="pos-cart-count">{{ cartQuantity }} {{ cartQuantity === 1 ? 'pair' : 'pairs' }} · {{ cart.length }} {{ cart.length === 1 ? 'style' : 'styles' }}</span>
                                </div>
                            </div>
                            <button type="button" class="pos-hold-button" :disabled="!cart.length" @click="parkSale">
                                <Archive :size="15" aria-hidden="true" />
                                <span>Park sale</span>
                            </button>
                        </div>
                        <div class="card-body pos-cart-body">
                            <div v-if="parkedCarts.length" class="pos-parked-sales">
                                <div class="pos-parked-heading">
                                    <span>Parked sales</span>
                                    <span class="pos-parked-count">{{ parkedCarts.length }}</span>
                                </div>
                                <div class="pos-parked-list">
                                    <button v-for="(parked, index) in parkedCarts" :key="parked.id" type="button" class="pos-parked-sale" @click="resumeSale(parked.id)">
                                        <span>Sale {{ index + 1 }}<small>{{ parked.lines.length }} {{ parked.lines.length === 1 ? 'style' : 'styles' }}</small></span>
                                        <span class="pos-parked-resume">Resume <ArrowRight :size="14" aria-hidden="true" /></span>
                                    </button>
                                </div>
                            </div>
                            <div v-if="cart.length === 0" class="pos-empty-cart">
                                <span class="pos-empty-cart-icon"><ShoppingCart :size="23" aria-hidden="true" /></span>
                                <strong>Your sale is ready to start</strong>
                                <span class="small text-secondary">Choose an in-stock style to add a size.</span>
                            </div>
                            <div v-if="cart.length" class="pos-cart-items">
                                <article v-for="(line, index) in cart" :key="line.variant.id" class="pos-cart-line">
                                    <div class="pos-cart-line-heading">
                                        <span class="pos-cart-line-icon"><Footprints :size="17" aria-hidden="true" /></span>
                                        <div class="pos-cart-line-product">
                                            <strong>{{ line.product.name }}</strong>
                                            <div class="pos-cart-line-meta">
                                                <span>{{ line.variant.color.name }} · EU {{ line.variant.size.eu_size }}</span>
                                                <span class="pos-price-mode-badge">{{ line.priceMode }}</span>
                                            </div>
                                        </div>
                                        <button type="button" class="pos-cart-remove" :aria-label="`Remove ${line.product.name} from sale`" @click="changeQuantity(line, -line.quantity)">
                                            <Trash2 :size="15" aria-hidden="true" />
                                        </button>
                                    </div>
                                    <div class="pos-cart-line-controls">
                                        <div class="pos-quantity-control">
                                            <span class="pos-control-label">Quantity</span>
                                            <div class="pos-quantity-stepper" role="group" :aria-label="`Quantity for ${line.product.name}`">
                                                <button type="button" :aria-label="`Decrease ${line.product.name} quantity`" @click="changeQuantity(line, -1)">
                                                    <Minus :size="14" aria-hidden="true" />
                                                </button>
                                                <span>{{ line.quantity }}</span>
                                                <button type="button" :aria-label="`Increase ${line.product.name} quantity`" :disabled="line.quantity >= line.variant.stock_quantity" @click="changeQuantity(line, 1)">
                                                    <Plus :size="14" aria-hidden="true" />
                                                </button>
                                            </div>
                                        </div>
                                        <div class="pos-line-total">
                                            <span>Line total</span>
                                            <strong>{{ money(priceFor(line) * line.quantity) }}</strong>
                                        </div>
                                    </div>
                                    <div class="pos-price-select">
                                        <label :for="`price-mode-${line.variant.id}`">Price tier</label>
                                        <select :id="`price-mode-${line.variant.id}`" :value="line.priceMode" class="form-select form-select-sm" :aria-label="`Price tier for ${line.product.name}`" @change="changePriceMode(line, $event)">
                                            <option value="retail">Retail · {{ money(line.variant.retail_price) }}</option>
                                            <option value="wholesale">Wholesale · {{ money(line.variant.wholesale_price) }}</option>
                                        </select>
                                        <label :for="`unit-price-${line.variant.id}`">Selling price</label>
                                        <div>
                                            <input
                                                :id="`unit-price-${line.variant.id}`"
                                                v-model.number="line.unitPrice"
                                                type="number"
                                                max="99999999.99"
                                                step="0.01"
                                                class="form-control form-control-sm"
                                                :min="minimumPriceFor(line)"
                                                :class="isUnitPriceInvalid(line) ? 'is-invalid error-field' : errorClass(checkoutForm.errors, `items.${index}.unit_price`)"
                                                :aria-label="`Selling price for ${line.product.name}`"
                                            />
                                            <div class="form-text">Minimum {{ money(minimumPriceFor(line)) }}</div>
                                            <div v-if="fieldError(checkoutForm.errors, `items.${index}.unit_price`)" class="invalid-feedback">
                                                {{ fieldError(checkoutForm.errors, `items.${index}.unit_price`) }}
                                            </div>
                                            <div v-else-if="isUnitPriceInvalid(line)" class="invalid-feedback">
                                                Selling price must meet the selected tier minimum.
                                            </div>
                                        </div>
                                    </div>
                                    <div v-if="fieldError(checkoutForm.errors, `items.${index}.quantity`)" class="text-danger small mt-2">{{ fieldError(checkoutForm.errors, `items.${index}.quantity`) }}</div>
                                </article>
                            </div>
                            <div v-if="cart.length" class="pos-cart-summary">
                                <template v-if="can('pos.apply_discount')">
                                    <div class="pos-discount-panel">
                                        <div class="pos-discount-heading">
                                            <span><Tag :size="15" aria-hidden="true" />Discount</span>
                                            <small>Optional</small>
                                        </div>
                                        <label class="form-label" for="cart-discount">Amount (KES)</label>
                                        <input id="cart-discount" v-model.number="discount" type="number" min="0" step="0.01" class="form-control" :class="discountInvalid ? 'is-invalid error-field' : errorClass(checkoutForm.errors, 'discount')" />
                                        <div v-if="checkoutForm.errors.discount" class="invalid-feedback">{{ checkoutForm.errors.discount }}</div>
                                        <div v-else-if="discountInvalid" class="invalid-feedback">Discount cannot reduce the sale below the selected tier minimums.</div>
                                        <div class="form-text">Discounts cannot reduce an item below its selected tier minimum.</div>
                                        <div class="pos-discount-reason">
                                            <label class="form-label" for="discount-reason">Reason <span>(optional)</span></label>
                                            <input id="discount-reason" v-model="discountReason" type="text" maxlength="1000" class="form-control" :class="errorClass(checkoutForm.errors, 'discount_reason')" />
                                            <div v-if="checkoutForm.errors.discount_reason" class="invalid-feedback">{{ checkoutForm.errors.discount_reason }}</div>
                                        </div>
                                    </div>
                                </template>
                                <div class="pos-total-list">
                                    <div class="pos-total-row"><span>Subtotal</span><strong>{{ money(subtotal) }}</strong></div>
                                    <div class="pos-total-row"><span>Discount</span><strong>− {{ money(safeDiscount) }}</strong></div>
                                    <div class="pos-total-row"><span>VAT <small>(16%)</small></span><strong>{{ money(taxAmount) }}</strong></div>
                                </div>
                                <div class="pos-grand-total">
                                    <span><strong>Total due</strong><small>VAT included</small></span>
                                    <strong>{{ money(total) }}</strong>
                                </div>
                                <div v-if="checkoutForm.errors.items" class="text-danger small mt-2">{{ checkoutForm.errors.items }}</div>
                                <button type="button" class="pos-checkout-button" :disabled="!cart.length || discountInvalid || hasInvalidUnitPrice || total <= 0" @click="openPayment">
                                    <span class="pos-checkout-label"><CreditCard :size="17" aria-hidden="true" />Checkout / Pay</span>
                                    <span class="pos-checkout-amount">{{ money(total) }}<ArrowRight :size="16" aria-hidden="true" /></span>
                                </button>
                            </div>
                        </div>
                    </div>
                </aside>
            </div>
        </div>

        <div v-if="cart.length" class="pos-mobile-cart-bar d-xl-none">
            <button type="button" class="pos-mobile-cart-button" @click="scrollToCart">
                <span class="pos-mobile-cart-summary">
                    <span class="small">{{ cartQuantity }} {{ cartQuantity === 1 ? 'pair' : 'pairs' }} in this sale</span>
                    <strong>{{ money(total) }}</strong>
                </span>
                <span class="pos-mobile-cart-action">Review sale <ArrowRight :size="17" aria-hidden="true" /></span>
            </button>
        </div>

        <StaticModal v-model="variantModalOpen" title="Choose shoe variant" size="lg" class="variant-picker-modal">
            <div v-if="selectedProduct" class="variant-picker">
                <div class="variant-product-summary">
                    <div v-if="selectedProduct.image_path" class="variant-product-image">
                        <img :src="`/storage/${selectedProduct.image_path}`" :alt="selectedProduct.name" />
                    </div>
                    <div v-else class="variant-product-image variant-product-image-placeholder">
                        <Footprints :size="30" stroke-width="1.5" aria-hidden="true" />
                    </div>
                    <div class="variant-product-details">
                        <div class="variant-product-category">
                            {{ selectedProduct.category.name }}<span v-if="selectedProduct.subcategory"> · {{ selectedProduct.subcategory.name }}</span>
                        </div>
                        <h3 class="h5 mb-1">{{ selectedProduct.name }}</h3>
                        <p v-if="selectedProduct.brand" class="small text-secondary mb-0">{{ selectedProduct.brand }}</p>
                    </div>
                    <div class="variant-stock-summary">
                        <PackageCheck :size="17" aria-hidden="true" />
                        <span><strong>{{ productStock(selectedProduct) }}</strong> pairs available</span>
                    </div>
                </div>

                <div class="variant-picker-section">
                    <div class="variant-section-heading">
                        <span class="variant-step">01</span>
                        <div>
                            <h4>Choose a colour</h4>
                            <p>Select the colour requested by your customer.</p>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button
                            v-for="color in colorsForProduct"
                            :key="color.id"
                            type="button"
                            class="variant-color-option"
                            :class="{ 'is-selected': selectedColorId === color.id }"
                            :aria-pressed="selectedColorId === color.id"
                            @click="chooseColor(color.id)"
                        >
                            <span class="variant-color-swatch" :style="{ backgroundColor: color.hex_code }" />
                            <span>{{ color.name }}</span>
                        </button>
                    </div>
                </div>

                <div class="variant-picker-section">
                    <div class="variant-section-heading">
                        <span class="variant-step">02</span>
                        <div>
                            <h4>Choose an EU size</h4>
                            <p>Stock is shown for each size. Sold-out sizes are unavailable.</p>
                        </div>
                    </div>
                    <div class="variant-size-grid">
                        <button
                            v-for="variant in sizesForColor"
                            :key="variant.id"
                            type="button"
                            class="variant-size-option"
                            :class="{ 'is-selected': selectedVariantId === variant.id }"
                            :aria-pressed="selectedVariantId === variant.id"
                            :disabled="variant.stock_quantity === 0"
                            @click="selectedVariantId = variant.id"
                        >
                            <strong>EU {{ variant.size.eu_size }}</strong>
                            <span>{{ variant.stock_quantity }} in stock</span>
                        </button>
                    </div>
                </div>

                <div class="variant-order-panel">
                    <div class="variant-section-heading">
                        <span class="variant-step">03</span>
                        <div>
                            <h4>Set price and quantity</h4>
                            <p>Choose the price tier and number of pairs.</p>
                        </div>
                    </div>
                    <div class="row g-3 align-items-end">
                        <div class="col-md-6">
                            <label class="form-label" for="variant-price-mode">Price mode</label>
                            <select id="variant-price-mode" v-model="selectedPriceMode" class="form-select">
                                <option value="retail">Retail · {{ selectedVariant ? money(selectedVariant.retail_price) : '—' }}</option>
                                <option value="wholesale">Wholesale · {{ selectedVariant ? money(selectedVariant.wholesale_price) : '—' }}</option>
                            </select>
                        </div>
                        <div class="col-md-3 col-6">
                            <label class="form-label" for="variant-quantity">Quantity</label>
                            <input id="variant-quantity" v-model.number="selectedQuantity" type="number" min="1" :max="selectedVariant?.stock_quantity ?? 1" class="form-control" />
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="variant-line-total">
                                <span>Line total</span>
                                <strong>{{ selectedVariant ? money(Number(selectedVariant[selectedPriceMode === 'retail' ? 'retail_price' : 'wholesale_price']) * selectedQuantity) : 'Select a size' }}</strong>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
            <template #footer>
                <div v-if="selectedProduct" class="variant-modal-actions">
                    <button type="button" class="btn btn-light" @click="variantModalOpen = false">Cancel</button>
                    <button type="button" class="btn btn-primary" :disabled="!selectedVariant || selectedVariant.stock_quantity < 1 || selectedQuantity < 1 || selectedQuantity > selectedVariant.stock_quantity" @click="addSelectedVariant">
                        Add to cart <ArrowRight :size="16" aria-hidden="true" />
                    </button>
                </div>
            </template>
        </StaticModal>

        <StaticModal v-model="paymentModalOpen" title="Take payment" size="lg">
            <form @submit.prevent="completeSale">
                <p class="text-secondary">Sale total: <strong class="text-dark">{{ money(total) }}</strong></p>
                <div class="btn-group w-100 mb-3" role="group" aria-label="Payment method">
                    <button type="button" class="btn" :class="paymentMode === 'cash' ? 'btn-primary' : 'btn-outline-primary'" @click="paymentMode = 'cash'; singlePaymentAmount = total">Cash</button>
                    <button type="button" class="btn" :class="paymentMode === 'mpesa' ? 'btn-primary' : 'btn-outline-primary'" @click="paymentMode = 'mpesa'; singlePaymentAmount = total">M-Pesa</button>
                    <button type="button" class="btn" :class="paymentMode === 'split' ? 'btn-primary' : 'btn-outline-primary'" @click="paymentMode = 'split'; cashAmount = Number((total / 2).toFixed(2)); mpesaAmount = Number((total - cashAmount).toFixed(2))">Split payment</button>
                </div>
                <div v-if="paymentMode !== 'split'" class="mb-3">
                    <label class="form-label" for="single-payment">{{ paymentMode === 'cash' ? 'Cash received' : 'M-Pesa received' }} (KES)</label>
                    <input id="single-payment" v-model.number="singlePaymentAmount" type="number" min="0" step="0.01" class="form-control" :class="errorClass(checkoutForm.errors, 'payments.0.amount')" />
                    <div v-if="fieldError(checkoutForm.errors, 'payments.0.amount')" class="invalid-feedback">{{ fieldError(checkoutForm.errors, 'payments.0.amount') }}</div>
                </div>
                <div v-else class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label" for="cash-part">Cash portion (KES)</label>
                        <input id="cash-part" v-model.number="cashAmount" type="number" min="0" step="0.01" class="form-control" :class="errorClass(checkoutForm.errors, 'payments.0.amount')" />
                        <div v-if="fieldError(checkoutForm.errors, 'payments.0.amount')" class="invalid-feedback">{{ fieldError(checkoutForm.errors, 'payments.0.amount') }}</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="mpesa-part">M-Pesa portion (KES)</label>
                        <input id="mpesa-part" v-model.number="mpesaAmount" type="number" min="0" step="0.01" class="form-control" :class="errorClass(checkoutForm.errors, 'payments.1.amount')" />
                        <div v-if="fieldError(checkoutForm.errors, 'payments.1.amount')" class="invalid-feedback">{{ fieldError(checkoutForm.errors, 'payments.1.amount') }}</div>
                    </div>
                </div>
                <div v-if="checkoutForm.errors.payments" class="alert alert-danger py-2">{{ checkoutForm.errors.payments }}</div>
                <div v-if="paymentMode !== 'cash'" class="mb-3">
                    <label class="form-label" for="mpesa-reference">M-Pesa reference <span class="text-secondary">(optional)</span></label>
                    <input id="mpesa-reference" v-model="mpesaReference" type="text" maxlength="100" class="form-control" :class="errorClass(checkoutForm.errors, 'mpesa_reference')" />
                    <div v-if="checkoutForm.errors.mpesa_reference" class="invalid-feedback">{{ checkoutForm.errors.mpesa_reference }}</div>
                </div>
                <div class="d-flex justify-content-between border-top pt-3 mb-3"><span>Allocated</span><strong>{{ money(paymentLines().reduce((sum, item) => sum + item.amount, 0)) }}</strong></div>
                <div class="d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-light" @click="paymentModalOpen = false">Cancel</button>
                    <button type="submit" class="btn btn-success" :disabled="checkoutForm.processing">{{ checkoutForm.processing ? 'Processing…' : 'Complete sale' }}</button>
                </div>
            </form>
        </StaticModal>

        <StaticModal v-model="receiptModalOpen" title="Sale receipt" size="lg">
            <div v-if="receipt">
                <div class="text-center mb-4">
                    <div class="text-uppercase small text-secondary">Shoes by Leah</div>
                    <h3 class="h5 mb-1">{{ receipt.receipt_number }}</h3>
                    <small class="text-secondary">{{ new Date(receipt.created_at).toLocaleString() }} · Served by {{ receipt.user.name }}</small>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead><tr><th>Shoe</th><th>Qty</th><th>Price</th><th class="text-end">Amount</th><th /></tr></thead>
                        <tbody>
                            <tr v-for="item in receipt.items" :key="item.id">
                                <td>{{ item.product_name }}<small class="d-block text-secondary">{{ item.color_name }} · EU {{ item.eu_size }} · {{ item.sku }}</small></td>
                                <td>{{ item.quantity }}</td>
                                <td>{{ money(item.unit_price) }}</td>
                                <td class="text-end">{{ money(item.line_total) }}</td>
                                <td><button v-if="can('pos.exchange_size')" type="button" class="btn btn-sm btn-outline-secondary" @click="openExchange(item)">Exchange size</button></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="ms-auto" style="max-width: 20rem">
                    <div class="d-flex justify-content-between"><span>Subtotal</span><span>{{ money(receipt.subtotal) }}</span></div>
                    <div class="d-flex justify-content-between"><span>Discount</span><span>− {{ money(receipt.discount) }}</span></div>
                    <div v-if="receipt.discount_reason" class="small text-secondary">{{ receipt.discount_reason }}</div>
                    <div class="d-flex justify-content-between"><span>VAT</span><span>{{ money(receipt.tax) }}</span></div>
                    <div class="d-flex justify-content-between border-top mt-2 pt-2 fw-semibold"><span>Total</span><span>{{ money(receipt.total) }}</span></div>
                    <div v-for="payment in receipt.payments" :key="payment.method" class="d-flex justify-content-between small text-secondary"><span>{{ payment.method === 'mpesa' ? 'M-Pesa' : 'Cash' }}<span v-if="payment.reference_code"> · {{ payment.reference_code }}</span></span><span>{{ money(payment.amount) }}</span></div>
                </div>
                <div class="d-flex justify-content-end gap-2 mt-4">
                    <button type="button" class="btn btn-outline-secondary" @click="printReceipt">Print</button>
                    <button type="button" class="btn btn-primary" @click="receiptModalOpen = false">Done</button>
                </div>
            </div>
        </StaticModal>

        <StaticModal v-if="can('pos.exchange_size')" v-model="exchangeModalOpen" title="Exchange shoe size" size="sm">
            <form @submit.prevent="submitExchange">
                <p v-if="selectedExchangeItem" class="text-secondary">{{ selectedExchangeItem.product_name }} · {{ selectedExchangeItem.color_name }} · EU {{ selectedExchangeItem.eu_size }} · {{ selectedExchangeItem.quantity }} pair(s)</p>
                <label class="form-label" for="exchange-variant">Available size</label>
                <select id="exchange-variant" v-model.number="exchangeForm.to_variant_id" class="form-select" :class="errorClass(exchangeForm.errors, 'to_variant_id')">
                    <option value="">Select replacement size</option>
                    <option v-for="variant in exchangeOptions" :key="variant.id" :value="variant.id" :disabled="variant.stock_quantity < (selectedExchangeItem?.quantity ?? 1)">
                        EU {{ variant.size.eu_size }} · {{ variant.stock_quantity }} in stock
                    </option>
                </select>
                <div v-if="exchangeForm.errors.to_variant_id" class="invalid-feedback">{{ exchangeForm.errors.to_variant_id }}</div>
                <div class="mt-3">
                    <label class="form-label" for="exchange-adjustment">Price adjustment (KES)</label>
                    <input id="exchange-adjustment" v-model.number="exchangeForm.price_adjustment" type="number" step="0.01" class="form-control" :class="errorClass(exchangeForm.errors, 'price_adjustment')" />
                    <div v-if="exchangeForm.errors.price_adjustment" class="invalid-feedback">{{ exchangeForm.errors.price_adjustment }}</div>
                    <div class="form-text">Use a positive or negative amount to record the exchange difference. This does not process a payment.</div>
                </div>
                <div class="mt-3">
                    <label class="form-label" for="exchange-notes">Notes <span class="text-secondary">(optional)</span></label>
                    <textarea id="exchange-notes" v-model="exchangeForm.notes" maxlength="1000" rows="2" class="form-control" :class="errorClass(exchangeForm.errors, 'notes')" />
                    <div v-if="exchangeForm.errors.notes" class="invalid-feedback">{{ exchangeForm.errors.notes }}</div>
                </div>
                <div class="d-flex justify-content-end gap-2 mt-4">
                    <button type="button" class="btn btn-light" @click="exchangeModalOpen = false">Cancel</button>
                    <button type="submit" class="btn btn-primary" :disabled="exchangeForm.processing || !exchangeForm.to_variant_id">{{ exchangeForm.processing ? 'Processing…' : 'Confirm exchange' }}</button>
                </div>
            </form>
        </StaticModal>
    </AppLayout>
</template>

<style scoped>
.pos-page-heading h1 {
    color: #38252c;
    font-weight: 750;
    letter-spacing: -0.035em;
}

.pos-eyebrow {
    width: fit-content;
    padding: 0.3rem 0.65rem;
    border-radius: 999px;
    color: #78283d;
    background: #f7edf0;
    font-size: 0.68rem;
    font-weight: 700;
    letter-spacing: 0.1em;
    text-transform: uppercase;
}

.pos-summary-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.55rem;
    padding: 0.6rem 0.8rem;
    border: 1px solid #eee6e1;
    border-radius: 0.9rem;
    color: #75665f;
    background: #fff;
    font-size: 0.78rem;
}

.pos-summary-pill svg {
    flex-shrink: 0;
    color: #78283d;
}

.pos-summary-pill strong {
    color: #38252c;
}

.pos-filter-card,
.pos-cart {
    border-radius: 1rem;
}

.pos-filter-card .card-body {
    padding: 1.15rem;
}

.pos-result-count {
    padding: 0.35rem 0.65rem;
    border-radius: 999px;
    color: #78283d;
    background: #f7edf0;
    font-size: 0.75rem;
    font-weight: 700;
}

.pos-filter-card .input-group-text {
    color: #8e7d75;
    background: #fff;
}

.pos-filter-card .form-control,
.pos-filter-card .form-select {
    min-height: 2.7rem;
}

.product-card {
    overflow: hidden;
    border-radius: 1rem;
    color: inherit;
    transition: transform 160ms ease, box-shadow 160ms ease, opacity 160ms ease;
}

.product-card:not(:disabled):hover {
    transform: translateY(-3px);
    box-shadow: 0 0.7rem 1.5rem rgba(54, 35, 42, 0.12) !important;
}

.product-card:focus-visible {
    outline: 3px solid rgba(120, 40, 61, 0.35);
    outline-offset: 3px;
}

.product-card-unavailable {
    cursor: not-allowed;
    opacity: 0.75;
}

.product-visual {
    position: relative;
    overflow: hidden;
    background: #f6f1ed;
}

.product-visual img {
    width: 100%;
    height: 9.5rem;
    transition: transform 200ms ease;
}

.product-card:not(:disabled):hover .product-visual img {
    transform: scale(1.035);
}

.product-image-placeholder {
    height: 9.5rem;
    color: #a18d84;
    background:
        radial-gradient(circle at 75% 22%, rgba(255, 255, 255, 0.8), transparent 30%),
        linear-gradient(135deg, #faf5f2, #efe2dc);
    font-size: 0.7rem;
    font-weight: 600;
    letter-spacing: 0.04em;
}

.product-image-placeholder svg {
    color: #9c6171;
}

.product-stock-chip {
    position: absolute;
    top: 0.65rem;
    right: 0.65rem;
    padding: 0.3rem 0.55rem;
    border: 1px solid rgba(255, 255, 255, 0.8);
    border-radius: 999px;
    font-size: 0.68rem;
    font-weight: 700;
    backdrop-filter: blur(8px);
}

.product-stock-available {
    color: #276047;
    background: rgba(235, 248, 240, 0.94);
}

.product-stock-empty {
    color: #7b5c5b;
    background: rgba(255, 248, 246, 0.94);
}

.product-card .card-body {
    padding: 0.85rem;
}

.product-name {
    min-height: 2.4rem;
    color: #38252c;
    line-height: 1.25;
}

.product-price-label {
    color: #8e7d75;
    font-size: 0.66rem;
    letter-spacing: 0.05em;
    text-transform: uppercase;
}

.product-select-hint {
    display: inline-flex;
    align-items: center;
    gap: 0.2rem;
    color: #78283d;
    font-size: 0.68rem;
    font-weight: 700;
    white-space: nowrap;
}

.pos-empty-results {
    padding: 2.5rem 1rem;
    border: 1px dashed #e2d6d0;
    border-radius: 1rem;
    color: #9c6171;
    background: rgba(255, 255, 255, 0.7);
}

.pos-cart {
    position: sticky;
    top: 1rem;
    overflow: hidden;
    border: 1px solid #eee6e1;
    border-radius: 1.1rem;
    box-shadow: 0 0.75rem 2rem rgba(54, 35, 42, 0.07) !important;
}

.pos-cart .card-header {
    border-bottom: 1px solid #f0e9e5;
    background: #fffdfa !important;
}

.pos-cart-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    padding: 1rem 1.1rem;
}

.pos-cart-title {
    display: flex;
    min-width: 0;
    align-items: center;
    gap: 0.75rem;
}

.pos-cart-title-icon,
.pos-cart-line-icon {
    display: grid;
    flex: 0 0 auto;
    place-items: center;
    border-radius: 0.8rem;
    color: #78283d;
    background: #f7edf0;
}

.pos-cart-title-icon {
    width: 2.65rem;
    height: 2.65rem;
}

.pos-cart-kicker {
    display: block;
    margin-bottom: 0.1rem;
    color: #98747c;
    font-size: 0.62rem;
    font-weight: 800;
    letter-spacing: 0.09em;
    text-transform: uppercase;
}

.pos-cart-title h2 {
    margin: 0;
    color: #38252c;
    font-size: 1.02rem;
    font-weight: 750;
}

.pos-cart-count {
    display: block;
    margin-top: 0.15rem;
    color: #8e7d75;
    font-size: 0.72rem;
}

.pos-hold-button {
    display: inline-flex;
    min-height: 2.35rem;
    flex: 0 0 auto;
    align-items: center;
    justify-content: center;
    gap: 0.4rem;
    padding: 0.45rem 0.65rem;
    border: 1px solid #e8dce0;
    border-radius: 0.7rem;
    color: #78283d;
    background: #fff;
    font-size: 0.72rem;
    font-weight: 700;
    transition: background-color 140ms ease, border-color 140ms ease;
}

.pos-hold-button:not(:disabled):hover {
    border-color: #d7bdc4;
    background: #fff8fa;
}

.pos-hold-button:disabled {
    cursor: not-allowed;
    opacity: 0.45;
}

.pos-cart-body {
    padding: 1rem;
}

.pos-parked-sales {
    margin-bottom: 0.9rem;
    padding: 0.75rem;
    border: 1px solid #eee6e1;
    border-radius: 0.85rem;
    background: #fffdfa;
}

.pos-parked-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 0.5rem;
    color: #54454b;
    font-size: 0.74rem;
    font-weight: 750;
}

.pos-parked-count {
    display: grid;
    min-width: 1.35rem;
    height: 1.35rem;
    place-items: center;
    border-radius: 999px;
    color: #78283d;
    background: #f7edf0;
    font-size: 0.67rem;
}

.pos-parked-list {
    display: grid;
    gap: 0.4rem;
}

.pos-parked-sale {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    padding: 0.55rem 0.65rem;
    border: 1px solid #eee6e1;
    border-radius: 0.65rem;
    color: #54454b;
    background: #fff;
    text-align: left;
}

.pos-parked-sale > span:first-child {
    display: flex;
    flex-direction: column;
    gap: 0.1rem;
    font-size: 0.74rem;
    font-weight: 700;
}

.pos-parked-sale small {
    color: #8e7d75;
    font-size: 0.66rem;
    font-weight: 500;
}

.pos-parked-resume {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    color: #78283d;
    font-size: 0.7rem;
    font-weight: 700;
}

.pos-cart-items {
    display: grid;
    max-height: min(34rem, 43vh);
    gap: 0.65rem;
    overflow-y: auto;
    padding: 0.05rem 0.2rem 0.2rem 0;
    overscroll-behavior: contain;
}

.pos-cart-line {
    padding: 0.8rem;
    border: 1px solid #eee6e1;
    border-radius: 0.9rem;
    background: #fff;
}

.pos-cart-line-heading {
    display: flex;
    align-items: flex-start;
    gap: 0.6rem;
}

.pos-cart-line-icon {
    width: 2.15rem;
    height: 2.15rem;
    border-radius: 0.65rem;
}

.pos-cart-line-product {
    min-width: 0;
    flex: 1;
    padding-top: 0.05rem;
}

.pos-cart-line-product > strong {
    display: block;
    overflow-wrap: anywhere;
    color: #38252c;
    font-size: 0.82rem;
    line-height: 1.3;
}

.pos-cart-line-meta {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.35rem;
    margin-top: 0.25rem;
    color: #8e7d75;
    font-size: 0.67rem;
}

.pos-price-mode-badge {
    padding: 0.12rem 0.42rem;
    border-radius: 999px;
    color: #78283d;
    background: #f7edf0;
    font-size: 0.61rem;
    font-weight: 750;
    text-transform: capitalize;
}

.pos-cart-remove {
    display: grid;
    width: 2rem;
    height: 2rem;
    flex: 0 0 auto;
    place-items: center;
    border: 0;
    border-radius: 0.6rem;
    color: #a45b67;
    background: transparent;
}

.pos-cart-remove:hover {
    color: #8d263c;
    background: #fff0f2;
}

.pos-cart-line-controls {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 0.75rem;
    margin-top: 0.75rem;
}

.pos-quantity-control {
    display: flex;
    flex-direction: column;
    gap: 0.3rem;
}

.pos-control-label,
.pos-line-total > span {
    color: #8e7d75;
    font-size: 0.64rem;
    font-weight: 650;
}

.pos-quantity-stepper {
    display: inline-flex;
    height: 2.15rem;
    align-items: center;
    overflow: hidden;
    border: 1px solid #e8dfd9;
    border-radius: 0.65rem;
    background: #fffdfa;
}

.pos-quantity-stepper button {
    display: grid;
    width: 2.05rem;
    height: 100%;
    place-items: center;
    border: 0;
    color: #78283d;
    background: transparent;
}

.pos-quantity-stepper button:hover:not(:disabled) {
    background: #f7edf0;
}

.pos-quantity-stepper button:disabled {
    cursor: not-allowed;
    color: #c9bec0;
}

.pos-quantity-stepper > span {
    min-width: 1.7rem;
    color: #38252c;
    font-size: 0.78rem;
    font-weight: 750;
    text-align: center;
}

.pos-line-total {
    display: flex;
    flex-direction: column;
    gap: 0.2rem;
    text-align: right;
}

.pos-line-total strong {
    color: #38252c;
    font-size: 0.86rem;
    white-space: nowrap;
}

.pos-price-select {
    display: grid;
    grid-template-columns: 4.1rem minmax(0, 1fr);
    align-items: center;
    gap: 0.45rem;
    margin-top: 0.7rem;
}

.pos-price-select label {
    margin: 0;
    color: #8e7d75;
    font-size: 0.65rem;
    font-weight: 650;
}

.pos-price-select .form-select {
    min-height: 2.1rem;
    padding-top: 0.3rem;
    padding-bottom: 0.3rem;
    font-size: 0.7rem;
}

.pos-cart-summary {
    margin-top: 0.8rem;
    padding-top: 0.9rem;
    border-top: 1px solid #f0e9e5;
}

.pos-discount-panel {
    margin-bottom: 0.9rem;
    padding: 0.8rem;
    border: 1px solid #eee6e1;
    border-radius: 0.85rem;
    background: #fffdfa;
}

.pos-discount-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 0.6rem;
}

.pos-discount-heading > span {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    color: #54454b;
    font-size: 0.75rem;
    font-weight: 750;
}

.pos-discount-heading svg {
    color: #78283d;
}

.pos-discount-heading small,
.pos-discount-reason .form-label span {
    color: #9a8b86;
    font-size: 0.65rem;
    font-weight: 500;
}

.pos-discount-panel .form-label {
    margin-bottom: 0.3rem;
    color: #6d5e59;
    font-size: 0.67rem;
    font-weight: 650;
}

.pos-discount-panel .form-control {
    min-height: 2.35rem;
    font-size: 0.8rem;
}

.pos-discount-reason {
    margin-top: 0.7rem;
}

.pos-total-list {
    display: grid;
    gap: 0.55rem;
}

.pos-total-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    color: #766861;
    font-size: 0.76rem;
}

.pos-total-row > strong {
    color: #54454b;
    font-size: 0.76rem;
    font-weight: 700;
}

.pos-total-row small {
    color: #9a8b86;
    font-size: 0.67rem;
}

.pos-grand-total {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    margin-top: 0.8rem;
    padding: 0.8rem 0;
    border-top: 1px dashed #e5d9d4;
}

.pos-grand-total > span {
    display: flex;
    flex-direction: column;
    gap: 0.1rem;
}

.pos-grand-total > span strong {
    color: #38252c;
    font-size: 0.88rem;
}

.pos-grand-total small {
    color: #8e7d75;
    font-size: 0.66rem;
}

.pos-grand-total > strong {
    color: #78283d;
    font-size: 1.12rem;
    font-weight: 800;
    white-space: nowrap;
}

.pos-checkout-button {
    display: flex;
    width: 100%;
    min-height: 3.1rem;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    margin-top: 0.25rem;
    padding: 0.7rem 0.85rem;
    border: 0;
    border-radius: 0.8rem;
    color: #fff;
    background: linear-gradient(110deg, #78283d, #963c53);
    box-shadow: 0 0.35rem 0.85rem rgba(120, 40, 61, 0.2);
    font-size: 0.78rem;
    font-weight: 750;
    transition: box-shadow 140ms ease, transform 140ms ease, opacity 140ms ease;
}

.pos-checkout-button:not(:disabled):hover {
    transform: translateY(-1px);
    box-shadow: 0 0.55rem 1rem rgba(120, 40, 61, 0.26);
}

.pos-checkout-button:disabled {
    cursor: not-allowed;
    opacity: 0.5;
}

.pos-checkout-label,
.pos-checkout-amount {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    white-space: nowrap;
}

.pos-checkout-amount {
    gap: 0.55rem;
    font-size: 0.76rem;
}

.pos-cart-column {
    scroll-margin-top: 1rem;
}

.pos-empty-cart {
    display: flex;
    min-height: 11rem;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    padding: 1rem;
    text-align: center;
}

.pos-empty-cart > strong {
    color: #54454b;
    font-size: 0.85rem;
}

.pos-empty-cart-icon {
    display: grid;
    width: 3rem;
    height: 3rem;
    margin-bottom: 0.35rem;
    place-items: center;
    border-radius: 1rem;
    color: #78283d;
    background: #f7edf0;
}

.pos-mobile-cart-bar {
    position: fixed;
    z-index: 1030;
    right: 0;
    bottom: 0;
    left: 0;
    padding: 0.7rem 1rem calc(0.7rem + env(safe-area-inset-bottom));
    border-top: 1px solid #eee6e1;
    background: rgba(255, 253, 250, 0.96);
    box-shadow: 0 -0.5rem 1.5rem rgba(54, 35, 42, 0.08);
    backdrop-filter: blur(14px);
}

.pos-mobile-cart-button {
    display: flex;
    width: 100%;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding: 0.75rem 1rem;
    border: 0;
    border-radius: 0.9rem;
    color: #fff;
    background: #78283d;
    text-align: left;
}

.pos-mobile-cart-summary {
    display: flex;
    flex-direction: column;
    gap: 0.1rem;
}

.pos-mobile-cart-summary .small {
    color: rgba(255, 255, 255, 0.78);
}

.pos-mobile-cart-action {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    font-size: 0.82rem;
    font-weight: 700;
}

.dark .pos-page-heading h1,
.dark .product-name,
.dark .pos-summary-pill strong {
    color: #f4e9e5;
}

.dark .pos-summary-pill,
.dark .pos-filter-card,
.dark .pos-cart,
.dark .pos-empty-results {
    border-color: #3b3438;
    color: #e5d9d4;
    background-color: #24232a;
}

.dark .pos-filter-card .input-group-text,
.dark .pos-cart .card-header {
    border-color: #3b3438;
    color: #e5d9d4;
    background: #29262d !important;
}

.dark .pos-cart {
    border-color: #3b3438;
    box-shadow: 0 0.75rem 2rem rgba(0, 0, 0, 0.18) !important;
}

.dark .pos-cart-header,
.dark .pos-cart-summary {
    border-color: #3b3438;
}

.dark .pos-cart-title h2,
.dark .pos-cart-line-product > strong,
.dark .pos-line-total strong,
.dark .pos-quantity-stepper > span,
.dark .pos-grand-total > span strong,
.dark .pos-empty-cart > strong {
    color: #f0e5e1;
}

.dark .pos-cart-title-icon,
.dark .pos-cart-line-icon,
.dark .pos-price-mode-badge,
.dark .pos-parked-count {
    color: #f2c9d2;
    background: #453039;
}

.dark .pos-cart-count,
.dark .pos-cart-line-meta,
.dark .pos-control-label,
.dark .pos-line-total > span,
.dark .pos-price-select label,
.dark .pos-grand-total small {
    color: #b7a9a6;
}

.dark .pos-hold-button,
.dark .pos-parked-sale,
.dark .pos-cart-line,
.dark .pos-quantity-stepper,
.dark .pos-discount-panel,
.dark .pos-parked-sales {
    border-color: #454047;
    color: #e5d9d4;
    background: #2c2930;
}

.dark .pos-hold-button:not(:disabled):hover,
.dark .pos-parked-sale:hover,
.dark .pos-quantity-stepper button:hover:not(:disabled) {
    background: #3a3038;
}

.dark .pos-parked-heading,
.dark .pos-discount-heading > span,
.dark .pos-total-row > strong {
    color: #e5d9d4;
}

.dark .pos-parked-sale small,
.dark .pos-discount-panel .form-label,
.dark .pos-total-row {
    color: #b7a9a6;
}

.dark .pos-price-select .form-select,
.dark .pos-price-select .form-control,
.dark .pos-discount-panel .form-control {
    border-color: #454047;
    color: #f0e5e1;
    background-color: #24232a;
}

.dark .pos-grand-total {
    border-color: #454047;
}

.dark .pos-empty-cart-icon {
    color: #f2c9d2;
    background: #453039;
}

.pos-hold-button:focus-visible,
.pos-cart-remove:focus-visible,
.pos-quantity-stepper button:focus-visible,
.pos-parked-sale:focus-visible,
.pos-checkout-button:focus-visible {
    outline: 3px solid rgba(120, 40, 61, 0.35);
    outline-offset: 2px;
}

.dark .product-visual {
    background: #302b30;
}

.dark .product-image-placeholder {
    color: #c7b5ad;
    background:
        radial-gradient(circle at 75% 22%, rgba(255, 255, 255, 0.08), transparent 30%),
        linear-gradient(135deg, #352c32, #29262d);
}

.dark .pos-mobile-cart-bar {
    border-color: #3b3438;
    background: rgba(32, 30, 36, 0.96);
}

@media print {
    body * {
        visibility: hidden;
    }

    .modal.show,
    .modal.show * {
        visibility: visible;
    }
}

@media (max-width: 767.98px) {
    .pos-page {
        padding-right: 0.75rem;
        padding-left: 0.75rem;
    }

    .pos-page-heading {
        align-items: flex-start !important;
    }

    .pos-filter-card .card-body {
        padding: 1rem;
    }

    .product-visual img,
    .product-image-placeholder {
        height: 7.25rem;
    }

    .product-card .card-body {
        padding: 0.7rem 0.65rem;
    }

    .product-name {
        min-height: 2.25rem;
        font-size: 0.85rem;
    }

    .product-select-hint {
        font-size: 0.62rem;
    }

    .product-price-row {
        align-items: flex-start !important;
        flex-direction: column;
        gap: 0.25rem !important;
    }

    .pos-page-has-cart {
        padding-bottom: 6.5rem !important;
    }
}

.variant-picker {
    display: flex;
    flex-direction: column;
    gap: 1.15rem;
}

.variant-product-summary {
    display: grid;
    grid-template-columns: 4.5rem minmax(0, 1fr) auto;
    align-items: center;
    gap: 0.9rem;
    padding: 0.9rem;
    border: 1px solid #f0e7e2;
    border-radius: 1rem;
    background: linear-gradient(120deg, #fffdfa, #fbf4f4);
}

.variant-product-image {
    display: grid;
    width: 4.5rem;
    height: 4.5rem;
    overflow: hidden;
    place-items: center;
    border-radius: 0.85rem;
    color: #9c6171;
    background: #f2e7e4;
}

.variant-product-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.variant-product-details {
    min-width: 0;
}

.variant-product-details h3 {
    overflow-wrap: anywhere;
    color: #38252c;
    font-weight: 700;
}

.variant-product-category {
    margin-bottom: 0.25rem;
    color: #8e7d75;
    font-size: 0.68rem;
    font-weight: 600;
    letter-spacing: 0.04em;
    text-transform: uppercase;
}

.variant-stock-summary {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.45rem 0.6rem;
    border: 1px solid #dceee2;
    border-radius: 999px;
    color: #276047;
    background: #f2faf4;
    font-size: 0.72rem;
    white-space: nowrap;
}

.variant-picker-section {
    display: flex;
    flex-direction: column;
    gap: 0.7rem;
}

.variant-section-heading {
    display: flex;
    align-items: flex-start;
    gap: 0.65rem;
}

.variant-step {
    display: grid;
    width: 1.7rem;
    height: 1.7rem;
    flex: 0 0 1.7rem;
    place-items: center;
    border-radius: 0.55rem;
    color: #78283d;
    background: #f7edf0;
    font-size: 0.66rem;
    font-weight: 800;
}

.variant-section-heading h4 {
    margin: 0 0 0.15rem;
    color: #38252c;
    font-size: 0.9rem;
    font-weight: 700;
}

.variant-section-heading p {
    margin: 0;
    color: #8e7d75;
    font-size: 0.75rem;
}

.variant-color-option {
    display: inline-flex;
    min-height: 2.65rem;
    align-items: center;
    gap: 0.55rem;
    padding: 0.45rem 0.75rem;
    border: 1px solid #e8dfd9;
    border-radius: 0.75rem;
    color: #54454b;
    background: #fff;
    font-size: 0.82rem;
    font-weight: 600;
    transition: border-color 140ms ease, background-color 140ms ease, box-shadow 140ms ease;
}

.variant-color-option:hover {
    border-color: #c7a4ae;
}

.variant-color-option.is-selected {
    border-color: #78283d;
    color: #78283d;
    background: #fff8fa;
    box-shadow: 0 0 0 2px rgba(120, 40, 61, 0.1);
}

.variant-color-swatch {
    width: 1.25rem;
    height: 1.25rem;
    flex: 0 0 1.25rem;
    border: 1px solid rgba(42, 30, 34, 0.16);
    border-radius: 50%;
    box-shadow: inset 0 0 0 2px rgba(255, 255, 255, 0.35);
}

.variant-size-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(7rem, 1fr));
    gap: 0.55rem;
}

.variant-size-option {
    display: flex;
    min-height: 3.6rem;
    flex-direction: column;
    align-items: flex-start;
    justify-content: center;
    gap: 0.18rem;
    padding: 0.55rem 0.7rem;
    border: 1px solid #e8dfd9;
    border-radius: 0.75rem;
    color: #54454b;
    background: #fff;
    text-align: left;
    transition: border-color 140ms ease, background-color 140ms ease, color 140ms ease;
}

.variant-size-option strong {
    font-size: 0.82rem;
}

.variant-size-option span {
    color: #8e7d75;
    font-size: 0.68rem;
}

.variant-size-option:hover:not(:disabled) {
    border-color: #c7a4ae;
    background: #fff8fa;
}

.variant-size-option.is-selected {
    border-color: #78283d;
    color: #fff;
    background: #78283d;
    box-shadow: 0 0.25rem 0.6rem rgba(120, 40, 61, 0.18);
}

.variant-size-option.is-selected span {
    color: rgba(255, 255, 255, 0.78);
}

.variant-size-option:disabled {
    cursor: not-allowed;
    color: #a9a0a0;
    background: #f6f4f3;
    opacity: 0.72;
}

.variant-size-option:focus-visible,
.variant-color-option:focus-visible {
    outline: 3px solid rgba(120, 40, 61, 0.25);
    outline-offset: 2px;
}

.variant-order-panel {
    padding: 0.9rem;
    border: 1px solid #efe6e1;
    border-radius: 1rem;
    background: #faf8f6;
}

.variant-order-panel .form-label {
    margin-bottom: 0.35rem;
    color: #75665f;
    font-size: 0.75rem;
    font-weight: 600;
}

.variant-order-panel .form-select,
.variant-order-panel .form-control {
    min-height: 2.7rem;
}

.variant-line-total {
    display: flex;
    min-height: 2.7rem;
    flex-direction: column;
    justify-content: center;
    gap: 0.1rem;
}

.variant-line-total span {
    color: #8e7d75;
    font-size: 0.67rem;
    text-transform: uppercase;
}

.variant-line-total strong {
    color: #78283d;
    font-size: 0.95rem;
}

.variant-modal-actions {
    display: flex;
    justify-content: flex-end;
    gap: 0.65rem;
    padding: 0.8rem 1.3rem;
    border-top: 1px solid #f0e7e2;
    background: #fffdfa;
}

.variant-modal-actions .btn-primary {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.45rem;
    min-width: 9.5rem;
}

.variant-picker-modal :deep(.modal-dialog) {
    max-width: 820px;
    max-height: calc(100vh - 2rem);
}

.variant-picker-modal :deep(.modal-content) {
    max-height: calc(100vh - 2rem);
    overflow: hidden;
    border: 0;
    border-radius: 1.15rem;
    box-shadow: 0 1.5rem 4rem rgba(35, 20, 27, 0.22);
}

.variant-picker-modal :deep(.modal-header) {
    flex: 0 0 auto;
    padding: 1rem 1.3rem;
    border-bottom: 1px solid #f0e7e2;
    background: linear-gradient(110deg, #fffdfa, #fbf4f4);
}

.variant-picker-modal :deep(.modal-title) {
    color: #38252c;
    font-weight: 750;
    letter-spacing: -0.02em;
}

.variant-picker-modal :deep(.modal-body) {
    min-height: 0;
    overflow-y: auto;
    padding: 1.15rem 1.3rem;
    overscroll-behavior: contain;
}

.dark .variant-product-summary,
.dark .variant-order-panel {
    border-color: #3b3438;
    background: #29262d;
}

.dark .variant-product-details h3,
.dark .variant-section-heading h4 {
    color: #f4e9e5;
}

.dark .variant-color-option,
.dark .variant-size-option {
    border-color: #494047;
    color: #e5d9d4;
    background: #24232a;
}

.dark .variant-color-option.is-selected,
.dark .variant-size-option.is-selected {
    border-color: #d88da0;
    color: #f4e9e5;
    background: #57303d;
}

.dark .variant-size-option:disabled {
    color: #9d9294;
    background: #302d33;
}

.dark .variant-picker-modal :deep(.modal-content),
.dark .variant-picker-modal :deep(.modal-header) {
    border-color: #3b3438;
    background: #24232a;
}

.dark .variant-picker-modal :deep(.modal-header) {
    background: #24232a !important;
}

.dark .variant-picker-modal :deep(.variant-modal-actions) {
    border-color: #3b3438;
    background: #24232a;
}

.dark .variant-picker-modal :deep(.modal-title) {
    color: #f4e9e5;
}

@media (max-width: 575.98px) {
    .variant-product-summary {
        grid-template-columns: 3.75rem minmax(0, 1fr);
        gap: 0.7rem;
        padding: 0.7rem;
    }

    .variant-product-image {
        width: 3.75rem;
        height: 3.75rem;
    }

    .variant-stock-summary {
        grid-column: 1 / -1;
        justify-self: start;
    }

    .variant-size-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .variant-size-option {
        min-height: 3.35rem;
        padding: 0.45rem 0.5rem;
    }

    .variant-order-panel {
        padding: 0.75rem;
    }

    .variant-line-total strong {
        font-size: 0.83rem;
    }

    .variant-picker-modal :deep(.modal-body) {
        padding: 0.9rem;
    }

    .variant-modal-actions {
        padding: 0.7rem 0.9rem;
    }

    .variant-modal-actions .btn {
        flex: 1;
    }
}
</style>
