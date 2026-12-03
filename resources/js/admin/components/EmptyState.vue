<script setup>
import Icon from './Icon.vue';

defineProps({
    icon: { type: String, default: 'sparkles' },
    title: { type: String, required: true },
    message: { type: String, default: '' },
});
</script>

<template>
    <div class="flex flex-col items-center justify-center px-6 py-16 text-center">
        <div class="relative mb-5">
            <div class="absolute inset-0 scale-150 rounded-full bg-gradient-to-br from-brand-500/25 to-fuchsia-500/20 blur-2xl" />
            <div
                class="relative grid size-16 place-items-center rounded-2xl border border-white/60 bg-gradient-to-br from-white to-brand-50 text-brand-600 shadow-lift dark:border-white/10 dark:from-ink-800 dark:to-ink-900 dark:text-brand-300"
            >
                <Icon :name="icon" :size="28" />
            </div>
        </div>
        <h3 class="text-base font-bold text-ink-900 dark:text-white">{{ title }}</h3>
        <p v-if="message" class="mt-1 max-w-sm text-sm text-ink-500 dark:text-ink-400">{{ message }}</p>
        <div v-if="$slots.default" class="mt-6"><slot /></div>
    </div>
</template>
