<script setup>
import { dismiss, toasts } from '../lib/toast';
import Icon from './Icon.vue';

const styles = {
    success: { icon: 'check-circle', accent: 'text-emerald-500', bar: 'bg-emerald-500' },
    error: { icon: 'alert', accent: 'text-rose-500', bar: 'bg-rose-500' },
    info: { icon: 'info', accent: 'text-brand-500', bar: 'bg-brand-500' },
};
</script>

<template>
    <div class="pointer-events-none fixed inset-x-4 top-4 z-[70] flex flex-col items-end gap-3 sm:inset-x-auto sm:right-6" aria-live="polite">
        <TransitionGroup name="toast">
            <div
                v-for="item in toasts"
                :key="item.id"
                class="pointer-events-auto relative flex w-full max-w-sm overflow-hidden rounded-2xl border border-ink-200/80 bg-white/95 p-4 pr-10 shadow-lift backdrop-blur-xl dark:border-white/10 dark:bg-ink-850/95"
                role="status"
            >
                <span class="absolute inset-y-0 left-0 w-1" :class="styles[item.type].bar" />
                <Icon :name="styles[item.type].icon" :class="styles[item.type].accent" class="mt-0.5 mr-3" />
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-ink-900 dark:text-white">{{ item.title }}</p>
                    <p v-if="item.message" class="mt-0.5 text-sm text-ink-500 dark:text-ink-300">{{ item.message }}</p>
                </div>
                <button type="button" class="btn-icon absolute top-2.5 right-2.5 size-7" aria-label="Dismiss" @click="dismiss(item.id)">
                    <Icon name="x" :size="16" />
                </button>
            </div>
        </TransitionGroup>
    </div>
</template>
