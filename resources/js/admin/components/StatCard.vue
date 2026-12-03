<script setup>
import { formatNumber } from '../lib/format';
import Icon from './Icon.vue';

defineProps({
    label: { type: String, required: true },
    value: { type: Number, default: null },
    icon: { type: String, required: true },
    hint: { type: String, default: '' },
    accent: { type: String, default: 'from-brand-500 to-fuchsia-500' },
    to: { type: [Object, String], default: null },
    loading: { type: Boolean, default: false },
});
</script>

<template>
    <component
        :is="to ? 'RouterLink' : 'div'"
        :to="to"
        class="card group relative block overflow-hidden p-5 transition duration-300 hover:-translate-y-0.5 hover:shadow-lift"
    >
        <div class="absolute -top-10 -right-10 size-32 rounded-full bg-gradient-to-br opacity-[0.12] blur-2xl transition group-hover:opacity-25" :class="accent" />
        <div class="relative flex items-start justify-between">
            <p class="text-[13px] font-semibold text-ink-500 dark:text-ink-400">{{ label }}</p>
            <span class="grid size-10 place-items-center rounded-xl bg-gradient-to-br text-white shadow-lg" :class="accent">
                <Icon :name="icon" :size="19" />
            </span>
        </div>
        <div class="relative mt-3">
            <div v-if="loading" class="skeleton h-9 w-20" />
            <p v-else class="text-3xl font-extrabold tracking-tight text-ink-900 tabular-nums dark:text-white">{{ formatNumber(value) }}</p>
            <p class="mt-1 flex items-center gap-1 text-xs font-medium text-ink-500 dark:text-ink-400">
                {{ hint }}
                <Icon v-if="to" name="arrow-right" :size="13" class="opacity-0 transition group-hover:translate-x-0.5 group-hover:opacity-100" />
            </p>
        </div>
    </component>
</template>
