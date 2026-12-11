<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, LoaderCircle, LockKeyhole, Mail, ShieldCheck } from 'lucide-vue-next';

defineProps<{
    status?: string;
}>();

const form = useForm({
    email: '',
});

const submit = () => {
    form.post(route('password.email'), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Forgot password">
        <meta name="description" content="Request a secure password reset link for your Ladies Shoe Shop account." />
    </Head>

    <main class="min-h-svh bg-[#FBF8F4] text-[#2D201C] lg:grid lg:grid-cols-[1.05fr_0.95fr]">
        <section
            class="relative hidden min-h-svh flex-col justify-between overflow-hidden bg-gradient-to-br from-[#9D5A6D] via-[#8A435A] to-[#B76D63] p-10 text-white lg:flex xl:p-14"
        >
            <div
                aria-hidden="true"
                class="absolute inset-0 bg-[radial-gradient(ellipse_at_78%_18%,rgba(241,192,151,0.3),transparent_38%),radial-gradient(ellipse_at_14%_88%,rgba(176,82,91,0.45),transparent_44%)]"
            ></div>
            <div aria-hidden="true" class="absolute -right-16 top-20 size-72 rounded-full bg-[#F0BD92]/20 blur-3xl"></div>
            <div aria-hidden="true" class="absolute -bottom-24 -left-20 size-80 rounded-full bg-[#D98A72]/20 blur-3xl"></div>

            <Link
                :href="route('home')"
                class="relative z-10 inline-flex w-fit items-center gap-3 rounded-full text-white no-underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white"
            >
                <span class="flex size-12 items-center justify-center rounded-2xl bg-white/15 shadow-[0_8px_24px_-10px_rgba(27,10,19,0.65)] ring-1 ring-white/30">
                    <img src="/heel-logo.png" alt="" class="size-10 object-contain" />
                </span>
                <span class="flex flex-col">
                    <span class="font-['Cormorant_Garamond',Georgia,serif] text-2xl font-bold leading-none">Ladies Shoe Shop</span>
                    <span class="mt-1 text-[10px] font-semibold uppercase tracking-[0.2em] text-white/75">Kenya Boutique</span>
                </span>
            </Link>

            <div class="relative z-10 max-w-xl py-12">
                <p
                    class="inline-flex items-center gap-2 rounded-full border border-[#F4D1B2]/35 bg-[#F4D1B2]/15 px-4 py-2 text-[10px] font-semibold uppercase tracking-[0.2em] text-[#FFF1E3] shadow-[0_8px_24px_-14px_rgba(32,9,20,0.6)]"
                >
                    <LockKeyhole class="size-3.5 text-[#FFD2AC]" aria-hidden="true" />
                    Secure account recovery
                </p>
                <h1 class="mt-7 font-['Cormorant_Garamond',Georgia,serif] text-5xl font-semibold leading-[1.02] tracking-tight text-white xl:text-6xl">
                    Your next step
                    <span class="block italic text-[#FFD2AC]">is just an email away.</span>
                </h1>
                <p class="mt-6 max-w-lg text-sm leading-7 text-white/85 xl:text-base">
                    Tell us which email address is linked to your account. We’ll send a secure link to help you choose a new password.
                </p>

                <div class="mt-9 grid gap-3 sm:grid-cols-2">
                    <div class="flex items-center gap-3 rounded-2xl border border-white/20 bg-white/[0.11] p-4 shadow-[0_12px_30px_-20px_rgba(31,8,19,0.7)] backdrop-blur-sm">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-[#F4C39A]/20">
                            <Mail class="size-4 text-[#FFD2AC]" aria-hidden="true" />
                        </span>
                        <span class="text-xs font-medium leading-5 text-white/90">A private link, sent to your inbox</span>
                    </div>
                    <div class="flex items-center gap-3 rounded-2xl border border-white/20 bg-white/[0.11] p-4 shadow-[0_12px_30px_-20px_rgba(31,8,19,0.7)] backdrop-blur-sm">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-[#F4C39A]/20">
                            <ShieldCheck class="size-4 text-[#FFD2AC]" aria-hidden="true" />
                        </span>
                        <span class="text-xs font-medium leading-5 text-white/90">Your account stays protected</span>
                    </div>
                </div>
            </div>

            <p class="relative z-10 text-xs font-medium tracking-wide text-white/70">Reset links are time-limited for your security.</p>
        </section>

        <section class="relative flex min-h-svh flex-col items-center justify-center px-5 py-9 sm:px-8 lg:px-12 xl:px-16">
            <Link
                :href="route('home')"
                class="mb-9 inline-flex w-full max-w-md items-center gap-3 text-[#2D201C] no-underline lg:hidden"
                aria-label="Ladies Shoe Shop home"
            >
                <span class="flex size-11 items-center justify-center rounded-2xl bg-[#78283D] shadow-sm">
                    <img src="/heel-logo.png" alt="" class="size-9 object-contain" />
                </span>
                <span class="flex flex-col">
                    <span class="font-['Cormorant_Garamond',Georgia,serif] text-xl font-bold leading-none">Ladies Shoe Shop</span>
                    <span class="mt-1 text-[9px] font-semibold uppercase tracking-[0.18em] text-[#806D66]">Kenya Boutique</span>
                </span>
            </Link>

            <div class="w-full max-w-md">
                <div class="mb-6">
                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-[#78283D]">Account recovery</p>
                    <h2 class="mt-2 font-['Cormorant_Garamond',Georgia,serif] text-4xl font-semibold leading-tight tracking-tight sm:text-[2.75rem]">
                        Reset your password
                    </h2>
                    <p class="mt-2 text-sm leading-6 text-[#766861]">
                        Enter your account email and we’ll send you a secure link to get back into your shop.
                    </p>
                </div>

                <div class="rounded-[1.75rem] border border-[#EDE3DC] bg-white p-6 shadow-[0_24px_70px_-35px_rgba(74,38,31,0.28)] sm:p-8">
                    <div
                        v-if="status"
                        role="status"
                        aria-live="polite"
                        class="mb-5 flex gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900"
                    >
                        <span class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-lg bg-white text-emerald-700 shadow-sm">
                            <Mail class="size-4" aria-hidden="true" />
                        </span>
                        <span>
                            <span class="block font-semibold">{{ status }}</span>
                            <span class="mt-1 block leading-5 text-emerald-800">If you don’t see it soon, check your spam folder.</span>
                        </span>
                    </div>

                    <form @submit.prevent="submit" class="grid gap-5">
                        <div class="grid gap-2">
                            <Label for="email" class="text-sm font-semibold text-[#382B27]">Email address</Label>
                            <div class="relative">
                                <Mail class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-[#9A8980]" aria-hidden="true" />
                                <Input
                                    id="email"
                                    v-model="form.email"
                                    type="email"
                                    name="email"
                                    required
                                    autofocus
                                    autocomplete="email"
                                    placeholder="you@yourstore.co.ke"
                                    :aria-invalid="Boolean(form.errors.email)"
                                    class="h-12 rounded-xl border-[#E8DED7] bg-[#FEFCFA] pl-12 text-sm placeholder:text-[#AA9A92] focus-visible:ring-[#78283D]"
                                />
                            </div>
                            <InputError :message="form.errors.email" />
                        </div>

                        <Button
                            type="submit"
                            :disabled="form.processing"
                            class="h-12 w-full rounded-xl bg-[#78283D] text-sm font-semibold text-white shadow-[0_12px_25px_-12px_rgba(120,40,61,0.65)] transition hover:bg-[#5F1C30] focus-visible:ring-2 focus-visible:ring-[#78283D] focus-visible:ring-offset-2"
                            aria-live="polite"
                        >
                            <LoaderCircle v-if="form.processing" class="size-4 animate-spin" aria-hidden="true" />
                            <span>{{ form.processing ? 'Sending reset link…' : status ? 'Send another reset link' : 'Email me a reset link' }}</span>
                            <ArrowRight v-if="!form.processing" class="size-4" aria-hidden="true" />
                        </Button>
                    </form>

                    <div class="mt-6 flex items-center justify-center gap-2 border-t border-[#F0E9E4] pt-5 text-xs text-[#8A7B74]">
                        <ShieldCheck class="size-4 text-[#78283D]" aria-hidden="true" />
                        <span>For your privacy, we don’t reveal whether an email is registered.</span>
                    </div>
                </div>

                <Link
                    :href="route('login')"
                    class="mx-auto mt-6 flex w-fit items-center gap-2 text-sm font-medium text-[#766861] no-underline transition hover:text-[#78283D] focus-visible:rounded-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#78283D]"
                >
                    <ArrowLeft class="size-4" aria-hidden="true" />
                    Back to sign in
                </Link>
            </div>
        </section>
    </main>
</template>

<style scoped>
:deep(#email) {
    padding-left: 3rem !important;
}
</style>
