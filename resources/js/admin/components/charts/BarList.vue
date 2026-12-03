<script setup>
import { computed } from 'vue';

/**
 * Horizontal bar list: one hue (magnitude, not identity), label + value as text,
 * 4px rounded data-ends, hover highlight. Reads as a ranked table.
 */
const props = defineProps({
    items: { type: Array, required: true }, // [{ key, label, value }]
});

const max = computed(() => Math.max(...props.items.map((item) => item.value), 1));
const total = computed(() => props.items.reduce((sum, item) => sum + item.value, 0));
</script>

<template>
    <ul class="space-y-2.5">
        <li v-for="item in items" :key="item.key" class="group">
            <div class="mb-1 flex items-baseline justify-between gap-3 text-sm">
                <span class="font-medium text-ink-700 dark:text-ink-200">{{ item.label }}</span>
                <span class="font-semibold text-ink-900 tabular-nums dark:text-white">
                    {{ item.value }}
                    <span class="ml-1 text-xs font-medium text-ink-400">{{ total ? Math.round((item.value / total) * 100) : 0 }}%</span>
                </span>
            </div>
            <div class="h-2 rounded bg-ink-100 dark:bg-white/[0.06]">
                <div
                    class="h-full rounded bg-chart transition-[width,opacity] duration-700 ease-out group-hover:opacity-80 dark:bg-chart-dark"
                    :style="{ width: item.value ? `${Math.max((item.value / max) * 100, 2)}%` : '0%' }"
                />
            </div>
        </li>
    </ul>
</template>
