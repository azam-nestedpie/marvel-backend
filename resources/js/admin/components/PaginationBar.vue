<script setup>
import { computed } from 'vue';
import Icon from './Icon.vue';

const props = defineProps({
    meta: { type: Object, required: true },
});

const emit = defineEmits(['change']);

/** Page numbers with ellipses: 1 … 4 5 [6] 7 8 … 20 */
const pages = computed(() => {
    const { current_page: current, last_page: last } = props.meta;
    const list = [];

    for (let page = 1; page <= last; page++) {
        if (page === 1 || page === last || Math.abs(page - current) <= 1) {
            list.push(page);
        } else if (list[list.length - 1] !== '…') {
            list.push('…');
        }
    }

    return list;
});
</script>

<template>
    <div class="flex flex-col items-center justify-between gap-3 px-5 py-4 text-sm sm:flex-row">
        <p class="text-ink-500 dark:text-ink-400">
            Showing <span class="font-semibold text-ink-800 dark:text-ink-100">{{ meta.from ?? 0 }}–{{ meta.to ?? 0 }}</span> of
            <span class="font-semibold text-ink-800 dark:text-ink-100">{{ meta.total }}</span>
        </p>
        <nav v-if="meta.last_page > 1" class="flex items-center gap-1" aria-label="Pagination">
            <button type="button" class="btn-icon size-8" :disabled="meta.current_page === 1" aria-label="Previous page" @click="emit('change', meta.current_page - 1)">
                <Icon name="chevron-left" :size="16" />
            </button>
            <template v-for="(page, index) in pages" :key="index">
                <span v-if="page === '…'" class="px-1.5 text-ink-400">…</span>
                <button
                    v-else
                    type="button"
                    class="h-8 min-w-8 rounded-lg px-2 text-[13px] font-semibold transition"
                    :class="
                        page === meta.current_page
                            ? 'bg-ink-900 text-white shadow-soft dark:bg-white dark:text-ink-900'
                            : 'text-ink-600 hover:bg-ink-100 dark:text-ink-300 dark:hover:bg-white/5'
                    "
                    :aria-current="page === meta.current_page ? 'page' : undefined"
                    @click="emit('change', page)"
                >
                    {{ page }}
                </button>
            </template>
            <button
                type="button"
                class="btn-icon size-8"
                :disabled="meta.current_page === meta.last_page"
                aria-label="Next page"
                @click="emit('change', meta.current_page + 1)"
            >
                <Icon name="chevron-right" :size="16" />
            </button>
        </nav>
    </div>
</template>
