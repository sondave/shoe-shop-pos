<script setup lang="ts">
import { Modal } from 'bootstrap';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = withDefaults(
    defineProps<{
        modelValue: boolean;
        title: string;
        size?: 'sm' | 'md' | 'lg' | 'xl';
    }>(),
    { size: 'lg' },
);

const emit = defineEmits<{
    'update:modelValue': [value: boolean];
}>();

const element = ref<HTMLElement | null>(null);
let modal: Modal | null = null;

function showOrHide(isOpen: boolean) {
    if (!modal) {
        return;
    }

    if (isOpen) {
        modal.show();
    } else {
        modal.hide();
    }
}

function handleHidden() {
    if (props.modelValue) {
        emit('update:modelValue', false);
    }
}

onMounted(() => {
    if (!element.value) {
        return;
    }

    modal = Modal.getOrCreateInstance(element.value, {
        backdrop: 'static',
        keyboard: false,
        focus: true,
    });
    element.value.addEventListener('hidden.bs.modal', handleHidden);
    showOrHide(props.modelValue);
});

watch(
    () => props.modelValue,
    (isOpen) => showOrHide(isOpen),
);

onBeforeUnmount(() => {
    element.value?.removeEventListener('hidden.bs.modal', handleHidden);
    modal?.dispose();
});
</script>

<template>
    <div
        ref="element"
        class="modal fade"
        tabindex="-1"
        aria-hidden="true"
        data-bs-backdrop="static"
        data-bs-keyboard="false"
    >
        <div class="modal-dialog modal-dialog-centered" :class="`modal-${size}`">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5">{{ title }}</h2>
                    <button
                        type="button"
                        class="btn-close"
                        aria-label="Close"
                        @click="emit('update:modelValue', false)"
                    />
                </div>
                <div class="modal-body">
                    <slot />
                </div>
                <slot name="footer" />
            </div>
        </div>
    </div>
</template>
