<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { confirmState, settleConfirm } from '../lib/confirm';
import Icon from './Icon.vue';

const confirmButton = ref(null);

function onKeydown(event) {
    if (confirmState.open && event.key === 'Escape') {
        settleConfirm(false);
    }
}

watch(
    () => confirmState.open,
    (open) => open && setTimeout(() => confirmButton.value?.focus(), 50),
);

onMounted(() => window.addEventListener('keydown', onKeydown));
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown));
</script>

<template>
    <Teleport to="body">
        <Transition name="fade">
            <div v-if="confirmState.open" class="fixed inset-0 z-[80] bg-ink-950/50 backdrop-blur-sm" @click="settleConfirm(false)" />
        </Transition>
        <Transition name="pop">
            <div v-if="confirmState.open" class="fixed inset-0 z-[81] grid place-items-center p-4" @click.self="settleConfirm(false)">
                <div class="card w-full max-w-md p-6 shadow-lift" role="alertdialog" aria-modal="true" :aria-label="confirmState.title">
                    <div class="flex gap-4">
                        <span
                            class="grid size-11 shrink-0 place-items-center rounded-2xl"
                            :class="confirmState.danger ? 'bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400' : 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-300'"
                        >
                            <Icon :name="confirmState.danger ? 'trash' : 'help'" />
                        </span>
                        <div>
                            <h2 class="text-base font-bold text-ink-900 dark:text-white">{{ confirmState.title }}</h2>
                            <p v-if="confirmState.message" class="mt-1 text-sm text-ink-500 dark:text-ink-300">{{ confirmState.message }}</p>
                        </div>
                    </div>
                    <div class="mt-6 flex justify-end gap-3">
                        <button type="button" class="btn btn-secondary" @click="settleConfirm(false)">Cancel</button>
                        <button
                            ref="confirmButton"
                            type="button"
                            class="btn"
                            :class="confirmState.danger ? 'btn-danger' : 'btn-primary'"
                            @click="settleConfirm(true)"
                        >
                            {{ confirmState.confirmLabel }}
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
