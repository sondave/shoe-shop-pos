<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, Eye, EyeOff, LoaderCircle, LockKeyhole, Mail, ShieldCheck } from 'lucide-vue-next';
import { ref } from 'vue';

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const showPassword = ref(false);

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head title="Log in">
        <meta name="description" content="Sign in to manage your Ladies Shoe Shop inventory and sales." />
    </Head>

    <main class="min-h-svh bg-[#FBF8F4] text-[#2D201C] lg:grid lg:grid-cols-[1.05fr_0.95fr]">
        <section class="relative hidden min-h-svh flex-col justify-between overflow-hidden bg-gradient-to-br from-[#9D5A6D] via-[#8A435A] to-[#B76D63] p-10 text-white lg:flex xl:p-14">
            <div aria-hidden="true" class="absolute inset-0 bg-[radial-gradient(ellipse_at_78%_18%,rgba(241,192,151,0.3),transparent_38%),radial-gradient(ellipse_at_14%_88%,rgba(176,82,91,0.45),transparent_44%)]"></div>
            <div aria-hidden="true" class="absolute -right-16 top-20 size-72 rounded-full bg-[#F0BD92]/20 blur-3xl"></div>
            <div aria-hidden="true" class="absolute -bottom-24 -left-20 size-80 rounded-full bg-[#D98A72]/20 blur-3xl"></div>

            <Link :href="route('home')" class="relative z-10 inline-flex w-fit items-center gap-3 rounded-full text-white no-underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white">
                <span class="flex size-12 items-center justify-center rounded-2xl bg-white/15 ring-1 ring-white/30 shadow-[0_8px_24px_-10px_rgba(27,10,19,0.65)]">
                    <img src="/heel-logo.png" alt="" class="size-10 object-contain" />
                </span>
                <span class="flex flex-col">
                    <span class="font-['Cormorant_Garamond',Georgia,serif] text-2xl font-bold leading-none">Ladies Shoe Shop</span>
                    <span class="mt-1 text-[10px] font-semibold uppercase tracking-[0.2em] text-white/75">Kenya Boutique</span>
                </span>
            </Link>

            <div class="relative z-10 max-w-xl py-12">
                <p class="inline-flex items-center gap-2 rounded-full border border-[#F4D1B2]/35 bg-[#F4D1B2]/15 px-4 py-2 text-[10px] font-semibold uppercase tracking-[0.2em] text-[#FFF1E3] shadow-[0_8px_24px_-14px_rgba(32,9,20,0.6)]">
                    <span class="size-1.5 rounded-full bg-[#FFD29F] shadow-[0_0_12px_rgba(255,210,159,0.9)]"></span>
                    Your store, in step
                </p>
                <h1 class="mt-7 font-['Cormorant_Garamond',Georgia,serif] text-5xl font-semibold leading-[1.02] tracking-tight text-white xl:text-6xl">
                    Run your shop
                    <span class="block italic text-[#FFD2AC]">with confidence.</span>
                </h1>
                <p class="mt-6 max-w-lg text-sm leading-7 text-white/85 xl:text-base">
                    Keep your products, sales, and everyday store operations moving smoothly from one simple workspace.
                </p>

                <div class="mt-9 grid gap-3 sm:grid-cols-2">
                    <div class="flex items-center gap-3 rounded-2xl border border-white/20 bg-white/[0.11] p-[1rem] shadow-[0_12px_30px_-20px_rgba(31,8,19,0.7)] backdrop-blur-sm">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-[#F4C39A]/20">
                            <Mail class="size-4 text-[#FFD2AC]" aria-hidden="true" />
                        </span>
                        <span class="text-xs font-medium leading-5 text-white/90">Stay on top of your store</span>
                    </div>
                    <div class="flex items-center gap-3 rounded-2xl border border-white/20 bg-white/[0.11] p-[1rem] shadow-[0_12px_30px_-20px_rgba(31,8,19,0.7)] backdrop-blur-sm">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-[#F4C39A]/20">
                            <ShieldCheck class="size-4 text-[#FFD2AC]" aria-hidden="true" />
                        </span>
                        <span class="text-xs font-medium leading-5 text-white/90">A secure sign-in for your team</span>
                    </div>
                </div>
            </div>

            <div aria-hidden="true" class="h-4"></div>
        </section>

        <section class="relative flex min-h-svh flex-col items-center justify-center px-[1.25rem] py-9 sm:px-8 lg:px-12 xl:px-16">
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
                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-[#78283D]">Welcome back</p>
                    <h2 class="mt-2 font-['Cormorant_Garamond',Georgia,serif] text-4xl font-semibold leading-tight tracking-tight sm:text-[2.75rem]">
                        Sign in to your shop
                    </h2>
                    <p class="mt-2 text-sm leading-6 text-[#766861]">Enter your details to continue to your store dashboard.</p>
                </div>

                <div class="rounded-[1.75rem] border border-[#EDE3DC] bg-white p-6 shadow-[0_24px_70px_-35px_rgba(74,38,31,0.28)] sm:p-8">
                    <div
                        v-if="status"
                        role="status"
                        class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-[1rem] py-[0.75rem] text-sm font-medium text-emerald-800"
                    >
                        {{ status }}
                    </div>

                    <form @submit.prevent="submit" class="grid w-full grid-cols-1 gap-[1.25rem]">
                        <div class="grid gap-2">
                            <Label for="email" class="text-sm font-semibold text-[#382B27]">Email address</Label>
                            <div class="relative">
                                <Mail class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-[#9A8980]" aria-hidden="true" />
                                <Input
                                    id="email"
                                    v-model="form.email"
                                    type="email"
                                    required
                                    autofocus
                                    autocomplete="email"
                                    placeholder="you@yourstore.co.ke"
                                    :aria-invalid="Boolean(form.errors.email)"
                                    class="h-12 rounded-xl border-[#E8DED7] bg-[#FEFCFA] text-sm placeholder:text-[#AA9A92] focus-visible:ring-[#78283D]"
                                />
                            </div>
                            <InputError :message="form.errors.email" />
                        </div>

                        <div class="grid gap-2">
                            <div class="flex items-center justify-between gap-3">
                                <Label for="password" class="text-sm font-semibold text-[#382B27]">Password</Label>
                                <Link
                                    v-if="canResetPassword"
                                    :href="route('password.request')"
                                    class="whitespace-nowrap text-xs font-semibold text-[#78283D] no-underline underline-offset-4 transition hover:underline focus-visible:rounded-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#78283D]"
                                >
                                    Forgot password?
                                </Link>
                            </div>
                            <div class="relative">
                                <LockKeyhole
                                    class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-[#9A8980]"
                                    aria-hidden="true"
                                />
                                <Input
                                    id="password"
                                    v-model="form.password"
                                    :type="showPassword ? 'text' : 'password'"
                                    required
                                    autocomplete="current-password"
                                    placeholder="Enter your password"
                                    :aria-invalid="Boolean(form.errors.password)"
                                    class="h-12 rounded-xl border-[#E8DED7] bg-[#FEFCFA] text-sm placeholder:text-[#AA9A92] focus-visible:ring-[#78283D]"
                                />
                                <button
                                    type="button"
                                    :aria-label="showPassword ? 'Hide password' : 'Show password'"
                                    :aria-pressed="showPassword"
                                    class="absolute right-3 top-1/2 flex size-8 -translate-y-1/2 items-center justify-center rounded-lg text-[#806D66] transition hover:bg-[#F4ECE6] hover:text-[#78283D] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[#78283D]"
                                    @click="showPassword = !showPassword"
                                >
                                    <EyeOff v-if="showPassword" class="size-4" aria-hidden="true" />
                                    <Eye v-else class="size-4" aria-hidden="true" />
                                </button>
                            </div>
                            <InputError :message="form.errors.password" />
                        </div>

                        <Label for="remember" class="flex w-fit cursor-pointer items-center gap-2.5 text-sm text-[#766861]">
                            <Checkbox
                                id="remember"
                                v-model:checked="form.remember"
                                class="size-4 rounded border-[#D9CBC2] data-[state=checked]:border-[#78283D] data-[state=checked]:bg-[#78283D]"
                            />
                            <span>Remember me</span>
                        </Label>

                        <Button
                            type="submit"
                            :disabled="form.processing"
                            class="mt-1 h-12 w-full rounded-xl bg-[#78283D] text-sm font-semibold text-white shadow-[0_12px_25px_-12px_rgba(120,40,61,0.65)] transition hover:bg-[#5F1C30] focus-visible:ring-2 focus-visible:ring-[#78283D] focus-visible:ring-offset-2"
                            aria-live="polite"
                        >
                            <LoaderCircle v-if="form.processing" class="size-4 animate-spin" aria-hidden="true" />
                            <span>{{ form.processing ? 'Signing you in…' : 'Sign in to your account' }}</span>
                            <ArrowRight v-if="!form.processing" class="size-4" aria-hidden="true" />
                        </Button>
                    </form>

                    <div class="mt-6 flex items-center justify-center gap-2 border-t border-[#F0E9E4] pt-5 text-xs text-[#8A7B74]">
                        <ShieldCheck class="size-4 text-[#78283D]" aria-hidden="true" />
                        <span>Your account details are protected</span>
                    </div>
                </div>

                <Link
                    :href="route('home')"
                    class="mx-auto mt-6 flex w-fit items-center gap-2 text-sm font-medium text-[#766861] no-underline transition hover:text-[#78283D] focus-visible:rounded-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#78283D]"
                >
                    <ArrowLeft class="size-4" aria-hidden="true" />
                    Back to the shop
                </Link>
            </div>
        </section>
    </main>
</template>

<style scoped>
:deep(#email),
:deep(#password) {
    padding-left: 3rem !important;
}

:deep(#password) {
    padding-right: 3rem !important;
}
</style>
