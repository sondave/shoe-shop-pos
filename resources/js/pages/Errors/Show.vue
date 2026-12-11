<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, Footprints } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    status: number;
}>();

const errorMessages: Record<number, { label: string; title: string; description: string }> = {
    400: {
        label: 'Invalid request',
        title: "That request didn't go through.",
        description: 'Check the link or details and try again.',
    },
    401: {
        label: 'Sign-in required',
        title: 'Please sign in again.',
        description: 'Your session may have ended. Sign in to continue to your store.',
    },
    403: {
        label: 'Access restricted',
        title: "You can't access this page.",
        description: "You may not have permission to view this page. Head back to the shop or sign in with another account.",
    },
    404: {
        label: 'Page not found',
        title: "We can't find that page.",
        description: 'The link may be incorrect, or the page may have moved. You can return to the shop and find your way from there.',
    },
    405: {
        label: 'Action unavailable',
        title: "That action isn't available here.",
        description: 'Try returning to the shop and opening the page again.',
    },
    408: {
        label: 'Request timed out',
        title: 'That took a little too long.',
        description: 'The request timed out before it could finish. Please try again.',
    },
    419: {
        label: 'Session expired',
        title: 'Your session has expired.',
        description: 'Refresh the page or sign in again to continue securely.',
    },
    422: {
        label: 'Request not processed',
        title: "We couldn't process that request.",
        description: 'Check the information and try again.',
    },
    429: {
        label: 'Too many requests',
        title: 'One moment, please.',
        description: "We've received too many requests in a short time. Wait a little and try again.",
    },
    500: {
        label: 'Server error',
        title: 'Something went wrong.',
        description: "We've hit an unexpected problem. Please try again in a moment.",
    },
    502: {
        label: 'Service unavailable',
        title: "We're having trouble reaching the shop.",
        description: 'The service returned an unexpected response. Please try again shortly.',
    },
    503: {
        label: 'Temporarily unavailable',
        title: "We're taking a short pause.",
        description: 'The store is temporarily unavailable. Please check back soon.',
    },
    504: {
        label: 'Gateway timeout',
        title: 'The shop is taking too long to respond.',
        description: 'Please wait a moment, then try again.',
    },
};

const details = computed(
    () =>
        errorMessages[props.status] ?? {
            label: 'Unexpected error',
            title: 'We hit a snag.',
            description: 'We could not complete that request. Please return to the shop and try again.',
        },
);
const pageTitle = computed(() => `${props.status} | ${details.value.label}`);
</script>

<template>
    <Head :title="pageTitle">
        <meta name="robots" content="noindex, nofollow" />
    </Head>

    <main class="relative isolate flex min-h-svh overflow-hidden bg-[#FBF8F4] text-[#2D201C]">
        <div
            aria-hidden="true"
            class="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_8%_12%,rgba(217,167,124,0.2),transparent_35%),radial-gradient(ellipse_at_90%_88%,rgba(120,40,61,0.1),transparent_38%)]"
        ></div>

        <div class="mx-auto flex min-h-svh w-full max-w-7xl flex-col px-4 py-5 sm:px-8 sm:py-7 lg:px-10">
            <header class="flex items-center justify-between gap-4">
                <Link
                    href="/"
                    class="inline-flex min-w-0 items-center gap-3 text-[#2D201C] no-underline focus-visible:rounded-xl focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#78283D]"
                >
                    <span class="flex size-11 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-[#78283D] shadow-sm">
                        <img src="/heel-logo.png" alt="" class="size-9 object-contain" />
                    </span>
                    <span class="flex min-w-0 flex-col">
                        <span class="truncate font-['Cormorant_Garamond',Georgia,serif] text-xl font-bold leading-none sm:text-2xl">Shoes by Leah</span>
                        <span class="mt-1 text-[9px] font-semibold uppercase tracking-[0.18em] text-[#806D66]">Kenya Boutique</span>
                    </span>
                </Link>

                <Link
                    href="/login"
                    class="shrink-0 rounded-full border border-[#E9DFD7] bg-white/80 px-4 py-2.5 text-xs font-semibold text-[#78283D] no-underline shadow-sm transition hover:border-[#78283D]/30 hover:bg-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#78283D] sm:px-5 sm:text-sm"
                >
                    Staff sign in
                </Link>
            </header>

            <div class="flex flex-1 items-center justify-center py-10 sm:py-14">
                <div class="grid w-full max-w-5xl items-center gap-6 sm:gap-8 lg:grid-cols-[0.85fr_1.15fr] lg:gap-12">
                    <section
                        class="relative isolate flex min-h-64 flex-col items-center justify-center overflow-hidden rounded-[2rem] bg-gradient-to-br from-[#78283D] via-[#944B57] to-[#C17A65] px-6 py-10 text-center text-white shadow-[0_30px_70px_-35px_rgba(74,38,31,0.45)] sm:min-h-80 sm:px-10"
                        aria-label="Error status"
                    >
                        <div
                            aria-hidden="true"
                            class="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_78%_18%,rgba(241,192,151,0.3),transparent_42%),radial-gradient(ellipse_at_12%_88%,rgba(176,82,91,0.45),transparent_46%)]"
                        ></div>
                        <span class="flex size-14 items-center justify-center rounded-2xl border border-white/25 bg-white/10 text-[#FFD2AC] shadow-sm">
                            <Footprints class="size-7" aria-hidden="true" />
                        </span>
                        <p class="mt-5 text-[10px] font-bold uppercase tracking-[0.24em] text-white/75">Error code</p>
                        <p class="mt-1 font-['Cormorant_Garamond',Georgia,serif] text-7xl font-semibold leading-none tracking-tight sm:text-8xl">
                            {{ status }}
                        </p>
                        <p class="mt-4 rounded-full border border-white/20 bg-white/10 px-4 py-2 text-[10px] font-semibold uppercase tracking-[0.16em] text-white/90 sm:text-xs">
                            {{ details.label }}
                        </p>
                    </section>

                    <section class="rounded-[2rem] border border-[#E9DFD7] bg-white/90 p-6 shadow-[0_24px_70px_-40px_rgba(74,38,31,0.35)] backdrop-blur-sm sm:p-9 lg:p-11">
                        <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-[#B97946]">A small detour</p>
                        <h1 class="mt-3 font-['Cormorant_Garamond',Georgia,serif] text-3xl font-semibold leading-tight tracking-tight text-[#2D201C] sm:text-4xl lg:text-5xl">
                            {{ details.title }}
                        </h1>
                        <p class="mt-4 max-w-xl text-sm leading-7 text-[#6E5E58] sm:text-base">
                            {{ details.description }}
                        </p>

                        <div class="mt-8 flex flex-col gap-3 min-[480px]:flex-row min-[480px]:items-center">
                            <Link
                                href="/"
                                class="inline-flex min-h-12 items-center justify-center gap-2 rounded-full bg-[#78283D] px-6 py-3 text-sm font-semibold text-white no-underline shadow-[0_12px_25px_-12px_rgba(120,40,61,0.65)] transition hover:-translate-y-0.5 hover:bg-[#5F1C30] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#78283D]"
                            >
                                Back to the shop
                                <ArrowRight class="size-4" aria-hidden="true" />
                            </Link>
                            <Link
                                href="/login"
                                class="inline-flex min-h-12 items-center justify-center rounded-full border border-[#E9DFD7] px-6 py-3 text-sm font-semibold text-[#6E5E58] no-underline transition hover:border-[#78283D]/30 hover:bg-[#FBF8F4] hover:text-[#78283D] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#78283D]"
                            >
                                Staff sign in
                            </Link>
                        </div>

                        <p class="mt-8 border-t border-[#F0E9E4] pt-5 text-xs leading-5 text-[#8A7B74]">
                            If you continue to see this page, please try again later.
                        </p>
                    </section>
                </div>
            </div>

            <footer class="flex flex-wrap items-center justify-between gap-2 border-t border-[#E9DFD7] pt-4 text-[10px] font-medium uppercase tracking-[0.14em] text-[#968680] sm:text-xs">
                <span>Shoes by Leah</span>
                <span>Kenya Boutique</span>
            </footer>
        </div>
    </main>
</template>
