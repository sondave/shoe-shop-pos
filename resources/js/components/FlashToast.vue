<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { onBeforeUnmount, ref, watch } from 'vue';

type FlashData = {
    flash?: {
        success?: string | null;
        error?: string | null;
    };
};
type ToastMessage = {
    tone: 'success' | 'error';
    text: string;
};

const page = usePage();
const toast = ref<ToastMessage | null>(null);
let dismissTimer: ReturnType<typeof setTimeout> | null = null;

watch(
    () => {
        const flash = (page.props as typeof page.props & FlashData).flash;

        return [flash?.success, flash?.error] as const;
    },
    ([success, error]) => {
        const text = success || error;

        if (!text) {
            return;
        }

        toast.value = {
            tone: error ? 'error' : 'success',
            text,
        };

        if (dismissTimer) {
            clearTimeout(dismissTimer);
        }

        dismissTimer = setTimeout(() => {
            toast.value = null;
            dismissTimer = null;
        }, 4500);
    },
    { immediate: true },
);

function dismiss() {
    toast.value = null;

    if (dismissTimer) {
        clearTimeout(dismissTimer);
        dismissTimer = null;
    }
}

onBeforeUnmount(() => {
    if (dismissTimer) {
        clearTimeout(dismissTimer);
    }
});
</script>

<template>
    <div class="flash-toast-host" aria-live="polite" aria-atomic="true">
        <Transition name="flash-toast">
            <div v-if="toast" class="flash-toast-card" :class="`flash-toast-${toast.tone}`" role="status">
                <span class="flash-toast-icon" aria-hidden="true">{{ toast.tone === 'success' ? '✓' : '!' }}</span>
                <div class="flex-grow-1">
                    <div class="flash-toast-title">{{ toast.tone === 'success' ? 'Saved successfully' : 'Action needs attention' }}</div>
                    <div class="flash-toast-message">{{ toast.text }}</div>
                </div>
                <button type="button" class="flash-toast-close" aria-label="Dismiss notification" @click="dismiss">×</button>
            </div>
        </Transition>
    </div>
</template>

<style scoped>
.flash-toast-host {
    position: fixed;
    z-index: 1090;
    top: 1rem;
    right: 1rem;
    width: min(24rem, calc(100vw - 2rem));
    pointer-events: none;
}

.flash-toast-card {
    display: flex;
    align-items: flex-start;
    gap: 0.8rem;
    padding: 1rem 1rem 1rem 0.9rem;
    border: 1px solid #e8ddd7;
    border-left: 4px solid #267653;
    border-radius: 0.85rem;
    color: #342c28;
    background: #fff;
    box-shadow: 0 1rem 2.5rem rgba(46, 31, 25, 0.16);
    pointer-events: auto;
}

.flash-toast-error {
    border-left-color: #b42335;
}

.flash-toast-icon {
    display: grid;
    width: 1.65rem;
    height: 1.65rem;
    flex: 0 0 auto;
    place-items: center;
    border-radius: 50%;
    color: #fff;
    background: #267653;
    font-size: 0.9rem;
    font-weight: 700;
}

.flash-toast-error .flash-toast-icon {
    background: #b42335;
}

.flash-toast-title {
    margin-bottom: 0.15rem;
    font-size: 0.85rem;
    font-weight: 700;
}

.flash-toast-message {
    color: #70645e;
    font-size: 0.83rem;
    line-height: 1.4;
}

.flash-toast-close {
    padding: 0;
    border: 0;
    color: #817873;
    background: transparent;
    font-size: 1.4rem;
    line-height: 1;
}

.flash-toast-enter-active,
.flash-toast-leave-active {
    transition: opacity 180ms ease, transform 180ms ease;
}

.flash-toast-enter-from,
.flash-toast-leave-to {
    opacity: 0;
    transform: translateY(-0.5rem);
}

:global(.dark) .flash-toast-card {
    color: #f1e9e3;
    border-color: #414856;
    background: #1d222d;
}

:global(.dark) .flash-toast-message {
    color: #c3b9b1;
}
</style>
