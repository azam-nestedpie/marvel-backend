<script setup>
import { nextTick, ref, watch } from 'vue';
import { cancelPasswordConfirmation, passwordPrompt, submitPasswordConfirmation } from '../lib/passwordConfirm';
import Icon from './Icon.vue';

const password = ref('');
const input = ref(null);

watch(
    () => passwordPrompt.open,
    async (open) => {
        password.value = '';
        if (open) {
            await nextTick();
            input.value?.focus();
        }
    },
);
</script>

<template>
    <Teleport to="body">
        <Transition name="fade">
            <div v-if="passwordPrompt.open" class="fixed inset-0 z-[90] bg-ink-950/60 backdrop-blur-sm" />
        </Transition>
        <Transition name="pop">
            <div v-if="passwordPrompt.open" class="fixed inset-0 z-[91] grid place-items-center p-4">
                <form class="card w-full max-w-sm p-6 shadow-lift" role="dialog" aria-modal="true" aria-label="Confirm your password" @submit.prevent="submitPasswordConfirmation(password)">
                    <span class="mb-4 grid size-12 place-items-center rounded-2xl bg-gradient-to-br from-brand-500 to-fuchsia-500 text-white shadow-glow">
                        <Icon name="lock" />
                    </span>
                    <h2 class="text-lg font-bold text-ink-900 dark:text-white">Confirm it's you</h2>
                    <p class="mt-1 text-sm text-ink-500 dark:text-ink-400">This is a sensitive action. Enter your password to continue. You won't be asked again for a few hours.</p>

                    <input
                        ref="input"
                        v-model="password"
                        type="password"
                        autocomplete="current-password"
                        class="input mt-5"
                        :class="{ 'input-error': passwordPrompt.error }"
                        placeholder="Your password"
                        @keydown.esc="cancelPasswordConfirmation"
                    />
                    <p v-if="passwordPrompt.error" class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ passwordPrompt.error }}</p>

                    <div class="mt-6 flex justify-end gap-3">
                        <button type="button" class="btn btn-secondary" @click="cancelPasswordConfirmation">Cancel</button>
                        <button type="submit" class="btn btn-primary" :disabled="!password || passwordPrompt.busy">
                            {{ passwordPrompt.busy ? 'Checking…' : 'Confirm' }}
                        </button>
                    </div>
                </form>
            </div>
        </Transition>
    </Teleport>
</template>
