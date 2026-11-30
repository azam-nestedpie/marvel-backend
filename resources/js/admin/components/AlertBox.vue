<script setup>
import Icon from './Icon.vue';

defineProps({
    tone: { type: String, default: 'error' },
});

const styles = {
    error: { box: 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300', icon: 'alert' },
    success: { box: 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300', icon: 'check-circle' },
    info: { box: 'border-brand-200 bg-brand-50 text-brand-700 dark:border-brand-500/20 dark:bg-brand-500/10 dark:text-brand-200', icon: 'info' },
    warning: { box: 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300', icon: 'alert' },
};
</script>

<template>
    <div class="flex items-start gap-2.5 rounded-xl border p-3 text-sm" :class="styles[tone].box" :role="tone === 'error' ? 'alert' : 'status'">
        <Icon :name="styles[tone].icon" :size="18" class="mt-px" />
        <div class="min-w-0"><slot /></div>
    </div>
</template>
