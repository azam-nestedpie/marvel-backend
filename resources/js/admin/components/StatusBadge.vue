<script setup>
import { computed } from 'vue';
import { statusTone, titleCase } from '../lib/format';

const props = defineProps({
    value: { type: [String, Boolean, null], default: null },
    label: { type: String, default: null },
    tone: { type: String, default: null },
});

const tones = {
    brand: 'bg-brand-50 text-brand-700 ring-brand-500/20 dark:bg-brand-500/15 dark:text-brand-200 dark:ring-brand-400/25',
    success: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-400/20',
    warning: 'bg-amber-50 text-amber-800 ring-amber-600/25 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-400/20',
    danger: 'bg-rose-50 text-rose-700 ring-rose-600/20 dark:bg-rose-500/10 dark:text-rose-300 dark:ring-rose-400/20',
    info: 'bg-sky-50 text-sky-700 ring-sky-600/20 dark:bg-sky-500/10 dark:text-sky-300 dark:ring-sky-400/20',
    neutral: 'bg-ink-100 text-ink-600 ring-ink-500/15 dark:bg-white/5 dark:text-ink-300 dark:ring-white/10',
};

const dots = {
    brand: 'bg-brand-500',
    success: 'bg-emerald-500',
    warning: 'bg-amber-500',
    danger: 'bg-rose-500',
    info: 'bg-sky-500',
    neutral: 'bg-ink-400',
};

const resolvedTone = computed(() => props.tone ?? statusTone(props.value));
</script>

<template>
    <span
        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap ring-1 ring-inset"
        :class="tones[resolvedTone]"
    >
        <span class="size-1.5 rounded-full" :class="dots[resolvedTone]" />
        {{ label ?? titleCase(value ?? '') }}
    </span>
</template>
