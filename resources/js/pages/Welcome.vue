<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowDown, ArrowRight, Check, Footprints, Heart, Sparkles } from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref } from 'vue';

type ShoeCategory = 'heels' | 'flats' | 'sandals';
type Product = {
    id: number;
    name: string;
    category: ShoeCategory;
    price: number;
    sizes: number[];
    color: string;
};

const props = defineProps<{
    products: Product[];
}>();

const sizeReferences: Record<number, { length: string; uk: string; us: string }> = {
    36: { length: '22.8 cm', uk: 'UK 3.5', us: 'US 6' },
    37: { length: '23.5 cm', uk: 'UK 4', us: 'US 6.5' },
    38: { length: '24.1 cm', uk: 'UK 5', us: 'US 7.5' },
    39: { length: '24.8 cm', uk: 'UK 6', us: 'US 8.5' },
    40: { length: '25.4 cm', uk: 'UK 6.5', us: 'US 9' },
    41: { length: '26.0 cm', uk: 'UK 7.5', us: 'US 10' },
};

const selectedGuideSize = ref(38);
let scrollRevealObserver: IntersectionObserver | undefined;

const availableSizes = computed(() => [...new Set(props.products.flatMap((product) => product.sizes))].sort((first, second) => first - second));
const sizeRange = computed(() => {
    if (availableSizes.value.length === 0) {
        return null;
    }

    return `EU ${availableSizes.value[0]}–${availableSizes.value[availableSizes.value.length - 1]}`;
});
const featuredProduct = computed(() => props.products.find((product) => product.category === 'heels') ?? null);
const selectedReference = computed(() => sizeReferences[selectedGuideSize.value]);

function money(amount: number): string {
    return new Intl.NumberFormat('en-KE', { style: 'currency', currency: 'KES', maximumFractionDigits: 0 }).format(amount);
}

function startingPriceLabel(category: ShoeCategory): string | null {
    const categoryPrices = props.products.filter((product) => product.category === category).map((product) => product.price);

    return categoryPrices.length > 0 ? `From ${money(Math.min(...categoryPrices))}` : null;
}

onMounted(() => {
    if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    scrollRevealObserver = new IntersectionObserver(
        (entries, observer) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-revealed');
                    observer.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.12, rootMargin: '0px 0px -32px 0px' },
    );

    document.querySelectorAll<HTMLElement>('[data-scroll-reveal]').forEach((element) => {
        if (element.getBoundingClientRect().top < window.innerHeight * 0.92) {
            element.classList.add('is-revealed');
            return;
        }

        element.classList.add('will-reveal');
        scrollRevealObserver?.observe(element);
    });
});

onUnmounted(() => scrollRevealObserver?.disconnect());

</script>

<template>
    <Head title="Ladies' Shoes in Kenya">
        <meta
            name="description"
            content="Discover ladies' heels, flats, and sandals for every day and occasion, right here in Kenya."
        />
        <link rel="preconnect" href="https://fonts.googleapis.com" />
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin="anonymous" />
        <link
            href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,400;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
            rel="stylesheet"
        />
    </Head>

    <div class="min-h-screen overflow-x-hidden bg-[#FBF8F4] font-['Plus_Jakarta_Sans',sans-serif] text-[#2D201C] selection:bg-[#78283D] selection:text-white">
        <div class="bg-[#78283D] px-4 py-2 text-center text-[10px] font-semibold uppercase tracking-[0.14em] text-white sm:text-[11px] sm:tracking-[0.18em]">
            Made for every occasion <span class="px-1 text-[#D9A77C]">·</span> Ladies' Footwear in Kenya <span class="px-1 text-[#D9A77C]">·</span>
        </div>

        <header class="sticky top-0 z-40 border-b border-[#E9DFD7]/80 bg-[#FBF8F4]/95 backdrop-blur-lg">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-2 px-3 py-3 sm:gap-4 sm:px-8 sm:py-3.5 lg:px-10">
                <Link href="/" class="group flex min-w-0 shrink items-center gap-2 text-[#2D201C] no-underline sm:gap-2.5" aria-label="Shoes by Leah home">
                    <span class="flex size-9 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-[#78283D] shadow-sm transition-transform group-hover:scale-105 sm:size-10 sm:rounded-2xl">
                        <img src="/heel-logo.png" alt="" class="size-8 object-contain sm:size-9" />
                    </span>
                    <span class="flex min-w-0 flex-col">
                        <span class="truncate font-['Cormorant_Garamond',Georgia,serif] text-base font-bold leading-none tracking-tight sm:text-xl">Shoes by Leah</span>
                        <span class="mt-1 hidden text-[9px] font-medium uppercase tracking-[0.18em] text-[#6E5E58] sm:block">Kenya Boutique</span>
                    </span>
                </Link>

                <nav class="hidden items-center gap-6 text-xs font-medium lg:flex xl:gap-8 xl:text-sm" aria-label="Main navigation">
                    <a href="#collections" class="text-[#6E5E58] no-underline transition hover:text-[#78283D]">Collections</a>
                    
                    <a href="#find-your-fit" class="text-[#6E5E58] no-underline transition hover:text-[#78283D]">Size &amp; Fit Guide</a>
                    <a href="#about" class="text-[#6E5E58] no-underline transition hover:text-[#78283D]">Our Approach</a>
                </nav>

                <div class="flex shrink-0 items-center gap-1.5 sm:gap-3">
                    <Link
                        href="/login"
                        class="inline-flex min-h-10 shrink-0 items-center gap-1.5 rounded-full bg-[#78283D] px-3 text-[11px] font-semibold text-white no-underline shadow-sm transition hover:bg-[#5C1B2D] active:scale-95 sm:gap-2 sm:px-5 sm:py-2.5 sm:text-sm"
                    >
                        <span class="sm:hidden">Staff</span>
                        <span class="hidden sm:inline">Staff POS</span>
                        <ArrowRight class="size-3.5 sm:size-4" />
                    </Link>
                </div>
            </div>

            <nav class="flex gap-2 overflow-x-auto border-t border-[#E9DFD7]/60 bg-[#FDFBF9]/80 px-3 py-2.5 md:px-4 lg:hidden" aria-label="Quick navigation">
                <a href="#collections" class="shrink-0 rounded-full bg-[#78283D] px-3.5 py-1.5 text-xs font-semibold text-white no-underline shadow-sm">Collections</a>
                <a href="#heels" class="shrink-0 rounded-full bg-white px-3.5 py-1.5 text-xs font-medium text-[#6E5E58] no-underline shadow-sm transition hover:text-[#78283D]">Heels</a>
                <a href="#flats" class="shrink-0 rounded-full bg-white px-3.5 py-1.5 text-xs font-medium text-[#6E5E58] no-underline shadow-sm transition hover:text-[#78283D]">Flats</a>
                <a href="#sandals" class="shrink-0 rounded-full bg-white px-3.5 py-1.5 text-xs font-medium text-[#6E5E58] no-underline shadow-sm transition hover:text-[#78283D]">Sandals</a>
                <a href="#find-your-fit" class="shrink-0 rounded-full bg-white px-3.5 py-1.5 text-xs font-medium text-[#6E5E58] no-underline shadow-sm transition hover:text-[#78283D]">EU Sizing</a>
            </nav>
        </header>

        <main>
            <section class="relative isolate overflow-hidden">
                <div class="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_80%_30%,rgba(226,200,182,0.45),transparent_50%),linear-gradient(180deg,#FBF8F4_0%,#F6EDE4_100%)]"></div>
                <div data-scroll-reveal class="mx-auto grid grid-cols-1 max-w-7xl items-center gap-10 px-4 pb-14 pt-9 sm:gap-12 sm:px-8 sm:pb-24 sm:pt-14 lg:grid-cols-[1.08fr_0.92fr] lg:gap-16 lg:px-10 lg:pb-28 lg:pt-20">
                    <div class="min-w-0 max-w-2xl">
                        <div class="inline-flex items-center gap-2 rounded-full border border-[#78283D]/15 bg-white/90 px-3.5 py-2 text-[10px] font-semibold uppercase tracking-[0.14em] text-[#78283D] shadow-sm sm:px-4 sm:text-[11px] sm:tracking-[0.16em]">
                            <Sparkles class="size-3.5 text-[#B97946]" />
                            Your style, your stride
                        </div>

                        <h1 class="mt-5 max-w-[13ch] font-['Cormorant_Garamond',Georgia,serif] text-[clamp(2rem,10vw,2.6rem)] font-semibold leading-[0.98] tracking-[-0.035em] text-[#2D201C] sm:mt-6 sm:text-6xl lg:text-[4.25rem]">
                            Walk into your
                            <span class="block font-normal italic text-[#78283D]">own kind of</span>
                            beautiful.
                        </h1>

                        <p class="mt-5 max-w-xl text-sm leading-7 text-[#6E5E58] sm:mt-6 sm:text-lg sm:leading-8">
                            From the everyday commute to the once-in-a-while celebration, discover ladies’ shoes that feel unmistakably like you. Explore stylish heels, flats, and sandals, right here in Kenya.
                        </p>

                        <div class="mt-7 flex flex-col gap-3 sm:mt-8 min-[520px]:flex-row min-[520px]:items-center">
                            <a href="#collections" class="inline-flex min-h-12 min-w-0 w-full items-center justify-center gap-2 rounded-full bg-[#78283D] px-4 py-3.5 text-sm font-semibold text-white no-underline shadow-[0_25px_60px_-15px_rgba(120,40,61,0.18)] transition duration-200 hover:-translate-y-0.5 hover:bg-[#5C1B2D] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#78283D] sm:w-auto sm:gap-3 sm:px-6">
                                <span class="min-w-0 text-center">Browse Collections</span>
                                <ArrowRight class="size-4" />
                            </a>
                            <a href="#find-your-fit" class="inline-flex min-h-12 min-w-0 w-full items-center justify-center gap-2 rounded-full border border-[#E9DFD7] bg-white/70 px-5 py-3.5 text-sm font-semibold text-[#2D201C] no-underline transition hover:bg-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#78283D] sm:w-auto">
                                <span>EU Size &amp; Fit Guide</span>
                                <ArrowDown class="size-4 text-[#6E5E58]" />
                            </a>
                        </div>

                        <div class="mt-8 flex flex-wrap items-center gap-x-5 gap-y-3 border-t border-[#E9DFD7] pt-5 text-xs font-medium text-[#6E5E58] sm:mt-10 sm:gap-x-6 sm:pt-6 sm:text-sm">
                            <span class="inline-flex items-center gap-2"><span class="size-2 rounded-full bg-[#78283D]"></span>Evening Heels</span>
                            <span class="inline-flex items-center gap-2"><span class="size-2 rounded-full bg-[#B97946]"></span>All-Day Flats</span>
                            <span class="inline-flex items-center gap-2"><span class="size-2 rounded-full bg-[#4F6B5D]"></span>Breezy Sandals</span>
                            <span v-if="sizeRange" class="rounded-md bg-[#F6ECEE] px-2.5 py-1 text-[10px] font-bold text-[#78283D] sm:ml-auto sm:text-xs">{{ sizeRange }}</span>
                        </div>
                    </div>

                    <div v-if="featuredProduct" class="relative mx-auto w-full max-w-[30rem] px-2 pt-2 sm:px-4">
                        <div class="absolute inset-4 rotate-3 rounded-[2rem] bg-[#DFC3B2]/80 transition-transform duration-500 hover:rotate-6"></div>
                        <div class="absolute inset-3 -rotate-2 rounded-[2rem] bg-[#EADBD0]"></div>
                        <div class="relative rounded-[1.7rem] border border-white bg-white/90 p-3.5 shadow-[0_20px_50px_-20px_rgba(45,32,28,0.12)] backdrop-blur-md sm:rounded-[1.8rem] sm:p-6">
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <p class="text-[9px] font-bold uppercase tracking-[0.2em] text-[#968680] sm:text-[10px]">Featured Edit</p>
                                    <p class="mt-0.5 font-['Cormorant_Garamond',Georgia,serif] text-xl font-semibold italic text-[#78283D] sm:text-2xl">The Occasion Lift</p>
                                </div>
                            </div>

                            <div class="relative mt-3 flex aspect-[4/3] items-center justify-center overflow-hidden rounded-[1.3rem] bg-[radial-gradient(circle_at_50%_45%,#FFFFFF_0%,#F8F1EB_60%,#EBDDD2_100%)] p-3 sm:mt-4 sm:rounded-[1.4rem] sm:p-6">
                                <div class="absolute left-5 top-5 size-14 rounded-full border border-white/80 sm:left-6 sm:top-6 sm:size-20"></div>
                                <div class="absolute bottom-4 right-5 size-20 rounded-full bg-[#B97946]/10 blur-xl sm:right-6 sm:size-28"></div>
                                <img
                                    src="/images/featured-heel.png"
                                    :alt="`A pair of ${featuredProduct.color} high-heel pumps`"
                                    class="relative z-10 h-full w-full max-w-[88%] object-contain drop-shadow-[0_18px_18px_rgba(45,32,28,0.18)] transition-transform duration-500 hover:scale-105"
                                    fetchpriority="high"
                                />
                            </div>

                            <div class="mt-3 flex items-center justify-between gap-2 px-1 sm:mt-4 sm:gap-3">
                                <div class="min-w-0">
                                    <p class="truncate font-['Cormorant_Garamond',Georgia,serif] text-lg font-semibold text-[#2D201C] sm:text-xl">Made to feel like you.</p>
                                    <p class="text-[10px] text-[#6E5E58] sm:text-xs">Sizes in catalogue: EU {{ featuredProduct.sizes.join(', ') }}</p>
                                </div>
                               
                            </div>
                        </div>

                        <div class="mt-3 flex items-center gap-3 rounded-2xl border border-[#E9DFD7] bg-white px-4 py-3 shadow-[0_10px_30px_-10px_rgba(45,32,28,0.08)] sm:absolute sm:-bottom-5 sm:-left-6 sm:mt-0">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-[#F6ECEE] text-[#78283D]"><Check class="size-5" /></span>
                            <div>
                                <p class="text-[9px] font-bold uppercase tracking-[0.15em] text-[#968680] sm:text-[10px]">Your next favorite pair</p>
                                <p class="text-[11px] font-semibold text-[#2D201C] sm:text-xs">Find a pair that feels like you.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="border-y border-[#E9DFD7] bg-white">
                <div data-scroll-reveal class="mx-auto grid max-w-7xl grid-cols-1 divide-y divide-[#E9DFD7] px-4 sm:grid-cols-2 sm:divide-x sm:divide-y-0 sm:px-8 lg:grid-cols-3 lg:px-10">
                    <div class="group flex items-center gap-3.5 rounded-2xl py-4 transition-all duration-300 hover:-translate-y-1 hover:bg-[#FBF8F4] hover:shadow-md motion-reduce:transition-none sm:px-4 lg:py-6">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-[#F6ECEE] text-[#78283D] transition-transform duration-300 group-hover:scale-110 motion-reduce:transition-none"><Heart class="size-4" /></span>
                        <div><p class="text-sm font-semibold text-[#2D201C]">Styles for your day</p><p class="text-xs text-[#6E5E58]">A considered collection</p></div>
                    </div>
                    <div class="group flex items-center gap-3.5 rounded-2xl py-4 transition-all duration-300 hover:-translate-y-1 hover:bg-[#FBF8F4] hover:shadow-md motion-reduce:transition-none sm:px-4 lg:py-6">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-[#F6ECEE] text-[#78283D] transition-transform duration-300 group-hover:scale-110 motion-reduce:transition-none"><Sparkles class="size-4" /></span>
                        <div><p class="text-sm font-semibold text-[#2D201C]">Occasion-ready finds</p><p class="text-xs text-[#6E5E58]">For plans big and small</p></div>
                    </div>
                    <div class="group flex items-center gap-3.5 border-t border-[#E9DFD7] py-4 transition-all duration-300 hover:-translate-y-1 hover:bg-[#FBF8F4] hover:shadow-md motion-reduce:transition-none sm:border-t sm:px-4 lg:border-t-0 lg:py-6">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-[#F6ECEE] text-[#78283D] transition-transform duration-300 group-hover:scale-110 motion-reduce:transition-none"><Footprints class="size-4" /></span>
                        <div><p class="text-sm font-semibold text-[#2D201C]">EU size references</p><p class="text-xs text-[#6E5E58]">Compare before choosing</p></div>
                    </div>
                </div>
            </section>

            <section id="collections" class="scroll-mt-32 bg-[#FBF8F4] py-14 sm:py-20 lg:py-24">
                <div data-scroll-reveal class="mx-auto max-w-7xl px-4 sm:px-8 lg:px-10">
                    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-[#B97946] sm:text-xs">Find your feeling</p>
                            <h2 class="mt-2 font-['Cormorant_Garamond',Georgia,serif] text-3xl font-semibold tracking-tight text-[#2D201C] sm:text-5xl">A pair for every plan.</h2>
                        </div>
                        <p class="max-w-md text-sm leading-relaxed text-[#6E5E58] sm:text-base">What’s on your calendar? Choose a collection to explore its styles.</p>
                    </div>

                    <div class="mt-8 grid gap-4 md:mt-10 md:grid-cols-3 md:gap-6">
                        <a href="#heels" class="group relative flex min-h-64 flex-col justify-between overflow-hidden rounded-[1.75rem] border border-[#E5D3C8] bg-[#F2E4DC] p-5 text-[#2D201C] no-underline transition-all duration-300 hover:-translate-y-1 hover:shadow-[0_20px_50px_-20px_rgba(45,32,28,0.12)] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#78283D] sm:min-h-72 sm:p-7">
                            <div class="absolute -right-8 -top-8 size-44 rounded-full border border-white/70 transition-transform duration-500 group-hover:scale-110"></div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="flex size-11 items-center justify-center rounded-2xl bg-white/85 text-[#78283D] shadow-sm"><Sparkles class="size-5" /></span>
                                <span v-if="startingPriceLabel('heels')" class="rounded-full bg-white/70 px-3 py-1 text-[10px] font-semibold text-[#78283D] sm:text-[11px]">{{ startingPriceLabel('heels') }}</span>
                            </div>
                            <div class="relative mt-8">
                                <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-[#968680]">01 · The statement</p>
                                <h3 class="mt-1.5 font-['Cormorant_Garamond',Georgia,serif] text-3xl font-semibold">Heels</h3>
                                <p class="mt-2 max-w-xs text-sm leading-relaxed text-[#6E5E58]">A little lift for weddings, dinners, and plans that call for something special.</p>
                                <span class="mt-5 inline-flex items-center gap-2 text-sm font-bold text-[#78283D]">Browse heels <ArrowRight class="size-4 transition-transform group-hover:translate-x-1" /></span>
                            </div>
                        </a>

                        <a href="#flats" class="group relative flex min-h-64 flex-col justify-between overflow-hidden rounded-[1.75rem] border border-[#E5DEC9] bg-[#F3EFE4] p-5 text-[#2D201C] no-underline transition-all duration-300 hover:-translate-y-1 hover:shadow-[0_20px_50px_-20px_rgba(45,32,28,0.12)] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#78283D] sm:min-h-72 sm:p-7">
                            <div class="absolute -right-8 -top-8 size-44 rounded-full border border-white/80 transition-transform duration-500 group-hover:scale-110"></div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="flex size-11 items-center justify-center rounded-2xl bg-white/85 text-[#B97946] shadow-sm"><Heart class="size-5" /></span>
                                <span v-if="startingPriceLabel('flats')" class="rounded-full bg-white/70 px-3 py-1 text-[10px] font-semibold text-[#9A6338] sm:text-[11px]">{{ startingPriceLabel('flats') }}</span>
                            </div>
                            <div class="relative mt-8">
                                <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-[#968680]">02 · The everyday</p>
                                <h3 class="mt-1.5 font-['Cormorant_Garamond',Georgia,serif] text-3xl font-semibold">Flats</h3>
                                <p class="mt-2 max-w-xs text-sm leading-relaxed text-[#6E5E58]">Easy-to-style loafers, mules, and ballet pairs for long days and little detours.</p>
                                <span class="mt-5 inline-flex items-center gap-2 text-sm font-bold text-[#78283D]">Browse flats <ArrowRight class="size-4 transition-transform group-hover:translate-x-1" /></span>
                            </div>
                        </a>

                        <a href="#sandals" class="group relative flex min-h-64 flex-col justify-between overflow-hidden rounded-[1.75rem] border border-[#D4DFD3] bg-[#EAF0E9] p-5 text-[#2D201C] no-underline transition-all duration-300 hover:-translate-y-1 hover:shadow-[0_20px_50px_-20px_rgba(45,32,28,0.12)] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#78283D] sm:min-h-72 sm:p-7">
                            <div class="absolute -right-8 -top-8 size-44 rounded-full border border-white/80 transition-transform duration-500 group-hover:scale-110"></div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="flex size-11 items-center justify-center rounded-2xl bg-white/85 text-[#4F6B5D] shadow-sm"><Footprints class="size-5" /></span>
                                <span v-if="startingPriceLabel('sandals')" class="rounded-full bg-white/70 px-3 py-1 text-[10px] font-semibold text-[#4F6B5D] sm:text-[11px]">{{ startingPriceLabel('sandals') }}</span>
                            </div>
                            <div class="relative mt-8">
                                <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-[#7D9182]">03 · The sunshine</p>
                                <h3 class="mt-1.5 font-['Cormorant_Garamond',Georgia,serif] text-3xl font-semibold">Sandals</h3>
                                <p class="mt-2 max-w-xs text-sm leading-relaxed text-[#637267]">Relaxed, breathable styles for sunny afternoons and weekends.</p>
                                <span class="mt-5 inline-flex items-center gap-2 text-sm font-bold text-[#4F6B5D]">Browse sandals <ArrowRight class="size-4 transition-transform group-hover:translate-x-1" /></span>
                            </div>
                        </a>
                    </div>
                </div>
            </section>

            <section id="find-your-fit" class="scroll-mt-32 border-y border-[#E9DFD7] bg-white py-14 sm:py-20 lg:py-24">
                <div data-scroll-reveal class="mx-auto max-w-7xl px-4 sm:px-8 lg:px-10">
                    <div class="grid gap-8 lg:grid-cols-[0.85fr_1.15fr] lg:items-start lg:gap-16">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-[#B97946] sm:text-xs">A little help choosing</p>
                            <h2 class="mt-2.5 font-['Cormorant_Garamond',Georgia,serif] text-3xl font-semibold tracking-tight text-[#2D201C] sm:text-4xl">Find your kind of pair.</h2>
                            <p class="mt-4 text-sm leading-relaxed text-[#6E5E58] sm:text-base sm:leading-7">
                                Start with the moment, then choose the feel that suits you. Tap an EU size to see a general foot-length and size reference.
                            </p>

                            <div class="mt-6 rounded-2xl border border-[#E9DFD7] bg-[#FBF8F4] p-4 sm:p-5">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-[#78283D] sm:text-xs">Quick EU Size Reference</p>
                                <div class="mt-3 flex flex-wrap gap-2" aria-label="Choose an EU size">
                                    <button v-for="size in Object.keys(sizeReferences).map(Number)" :key="size" type="button" class="rounded-xl border px-3 py-2 text-xs font-bold transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#78283D]" :class="selectedGuideSize === size ? 'border-[#78283D] bg-[#78283D] text-white' : 'border-[#E9DFD7] bg-white text-[#2D201C] hover:border-[#78283D]'" :aria-pressed="selectedGuideSize === size" @click="selectedGuideSize = size">
                                        EU {{ size }}
                                    </button>
                                </div>
                                <div class="mt-4 grid grid-cols-3 gap-1 rounded-xl bg-white p-3 text-center shadow-sm sm:p-3.5">
                                    <div>
                                        <span class="block text-[8px] font-semibold uppercase tracking-wide text-[#968680] sm:text-[10px]">Foot Length</span>
                                        <span class="mt-1 block text-xs font-bold text-[#2D201C] sm:text-sm">{{ selectedReference.length }}</span>
                                    </div>
                                    <div class="border-x border-[#E9DFD7]">
                                        <span class="block text-[8px] font-semibold uppercase tracking-wide text-[#968680] sm:text-[10px]">UK Size</span>
                                        <span class="mt-1 block text-xs font-bold text-[#2D201C] sm:text-sm">{{ selectedReference.uk }}</span>
                                    </div>
                                    <div>
                                        <span class="block text-[8px] font-semibold uppercase tracking-wide text-[#968680] sm:text-[10px]">US Women</span>
                                        <span class="mt-1 block text-xs font-bold text-[#2D201C] sm:text-sm">{{ selectedReference.us }}</span>
                                    </div>
                                </div>
                                <p class="mt-3 text-[10px] leading-4 text-[#968680]">Size conversion is a general guide. Fit can vary between styles and brands.</p>
                            </div>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-3 sm:gap-4">
                            <article id="heels" class="scroll-mt-32 flex flex-col justify-between rounded-2xl border border-[#EFE2D8] bg-[#FBF7F3] p-5 transition-all duration-300 hover:-translate-y-1 hover:shadow-md motion-reduce:transition-none sm:p-6">
                                <div>
                                    <span class="inline-flex size-8 items-center justify-center rounded-full bg-white text-xs font-bold text-[#B97946] shadow-sm">01</span>
                                    <h3 class="mt-4 font-['Cormorant_Garamond',Georgia,serif] text-2xl font-semibold text-[#2D201C]">For a little lift</h3>
                                    <p class="mt-2.5 text-xs leading-relaxed text-[#6E5E58] sm:text-sm">Explore heels for celebrations, dinners, and the days you want to dress up.</p>
                                </div>
                            </article>
                            <article id="flats" class="scroll-mt-32 flex flex-col justify-between rounded-2xl border border-[#EAE3D5] bg-[#F8F5EF] p-5 transition-all duration-300 hover:-translate-y-1 hover:shadow-md motion-reduce:transition-none sm:p-6">
                                <div>
                                    <span class="inline-flex size-8 items-center justify-center rounded-full bg-white text-xs font-bold text-[#B97946] shadow-sm">02</span>
                                    <h3 class="mt-4 font-['Cormorant_Garamond',Georgia,serif] text-2xl font-semibold text-[#2D201C]">For all-day plans</h3>
                                    <p class="mt-2.5 text-xs leading-relaxed text-[#6E5E58] sm:text-sm">Look to loafers and flats for easy styling from busy mornings to laid-back afternoons.</p>
                                </div>
                            </article>
                            <article id="sandals" class="scroll-mt-32 flex flex-col justify-between rounded-2xl border border-[#DCE5DB] bg-[#F2F5F1] p-5 transition-all duration-300 hover:-translate-y-1 hover:shadow-md motion-reduce:transition-none sm:p-6">
                                <div>
                                    <span class="inline-flex size-8 items-center justify-center rounded-full bg-white text-xs font-bold text-[#4F6B5D] shadow-sm">03</span>
                                    <h3 class="mt-4 font-['Cormorant_Garamond',Georgia,serif] text-2xl font-semibold text-[#2D201C]">For sunny days</h3>
                                    <p class="mt-2.5 text-xs leading-relaxed text-[#637267] sm:text-sm">Choose sandals for relaxed comfort and an effortless warm-weather feel.</p>
                                </div>
                            </article>
                        </div>
                    </div>
                </div>
            </section>

            <section id="about" class="scroll-mt-32 bg-[#78283D] text-white">
                <div data-scroll-reveal class="mx-auto grid max-w-7xl gap-8 px-4 py-14 sm:px-8 sm:py-20 lg:grid-cols-[1.1fr_0.9fr] lg:items-center lg:gap-16 lg:px-10">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-[#E8C6B0] sm:text-xs">A local shoe edit</p>
                        <h2 class="mt-3 max-w-2xl font-['Cormorant_Garamond',Georgia,serif] text-3xl font-semibold leading-tight tracking-tight sm:text-5xl">
                            Good shoes make room for <span class="font-normal italic text-[#EFCFB9]">good days.</span>
                        </h2>
                    </div>
                    <div>
                        <p class="text-sm leading-7 text-white/85 sm:text-base">
                            Your style is yours. We bring together ladies’ heels, flats, and sandals for the everyday, the occasion, and everything in between—with prices in Kenyan shillings.
                        </p>
                        <a href="#collections" class="mt-6 inline-flex min-h-11 items-center gap-2 rounded-full bg-white px-5 py-3 text-sm font-semibold text-[#78283D] no-underline transition hover:bg-[#F5EDE4]">
                            Find your style <ArrowRight class="size-4" />
                        </a>
                    </div>
                </div>
            </section>
        </main>

        <footer class="border-t border-[#E9DFD7] bg-[#F5EDE4]">
            <div class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-7 text-xs text-[#6E5E58] sm:flex-row sm:items-center sm:justify-between sm:px-8 sm:text-sm lg:px-10">
                <Link href="/" class="flex items-center gap-3 text-[#2D201C] no-underline">
                    <span class="flex size-8 items-center justify-center overflow-hidden rounded-xl bg-[#78283D]"><img src="/heel-logo.png" alt="" class="size-7 object-contain" /></span>
                    <span class="font-['Cormorant_Garamond',Georgia,serif] text-lg font-bold">Shoes by Leah</span>
                </Link>
                <p>Designed and developed by <a href="https://savitech.co.ke/" target="_blank" class="font-semibold text-[#78283D] no-underline transition hover:text-[#5C1B2D]">Savitech Solutions</a></p>
                <Link href="/login" class="font-semibold text-[#78283D] no-underline transition hover:text-[#5C1B2D]">Staff POS Sign In <span aria-hidden="true">→</span></Link>
            </div>
        </footer>

    </div>
</template>

<style scoped>
[data-scroll-reveal].will-reveal {
    opacity: 0;
    transform: translateY(1.5rem);
    transition:
        opacity 650ms ease,
        transform 650ms cubic-bezier(0.2, 0.7, 0.2, 1);
}

[data-scroll-reveal].will-reveal.is-revealed {
    opacity: 1;
    transform: translateY(0);
}

@media (prefers-reduced-motion: reduce) {
    [data-scroll-reveal].will-reveal {
        opacity: 1;
        transform: none;
        transition: none;
    }
}
</style>
