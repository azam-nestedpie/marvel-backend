<script setup>
const model = defineModel({ type: Boolean, default: false });

defineProps({
    label: { type: String, default: '' },
    description: { type: String, default: '' },
    id: { type: String, default: null },
});
</script>

<template>
    <label class="group flex cursor-pointer items-center justify-between gap-4 select-none">
        <span v-if="label || description" class="min-w-0">
            <span class="block text-sm font-semibold text-ink-800 dark:text-ink-100">{{ label }}</span>
            <span v-if="description" class="block text-xs text-ink-500 dark:text-ink-400">{{ description }}</span>
        </span>
        <span class="relative inline-flex shrink-0">
            <input :id="id" v-model="model" type="checkbox" role="switch" class="peer sr-only" />
            <span
                class="h-6 w-11 rounded-full bg-ink-200 transition-colors duration-200 peer-checked:bg-gradient-to-r peer-checked:from-brand-500 peer-checked:to-fuchsia-500 peer-focus-visible:ring-4 peer-focus-visible:ring-brand-500/25 dark:bg-white/10"
            />
            <span
                class="absolute top-0.5 left-0.5 size-5 rounded-full bg-white shadow-md transition-transform duration-200 ease-[cubic-bezier(0.2,0.9,0.3,1.3)] peer-checked:translate-x-5"
            />
        </span>
    </label>
</template>
