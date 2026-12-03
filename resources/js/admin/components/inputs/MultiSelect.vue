<script setup>
import { computed, ref } from 'vue';
import Icon from '../Icon.vue';

const model = defineModel({ type: Array, default: () => [] });

const props = defineProps({
    choices: { type: Array, default: () => [] },
});

const search = ref('');

/**
 * Choices selected when the form opened are listed first, so existing picks are
 * visible without scrolling. The order is fixed at that moment so chips don't
 * jump around while the user clicks.
 */
const initiallySelected = new Set((model.value ?? []).map(String));

const ordered = computed(() => [
    ...props.choices.filter((choice) => initiallySelected.has(String(choice.value))),
    ...props.choices.filter((choice) => !initiallySelected.has(String(choice.value))),
]);

const filtered = computed(() => {
    const term = search.value.trim().toLowerCase();
    return term ? ordered.value.filter((choice) => choice.label.toLowerCase().includes(term)) : ordered.value;
});

/** Values compared as strings so both numeric IDs and role names work. */
const selected = computed(() => new Set((model.value ?? []).map(String)));

function toggle(value) {
    model.value = selected.value.has(String(value)) ? model.value.filter((item) => String(item) !== String(value)) : [...(model.value ?? []), value];
}
</script>

<template>
    <div class="rounded-xl border border-ink-200 dark:border-white/10">
        <div class="relative border-b border-ink-200 dark:border-white/10">
            <Icon name="search" :size="16" class="absolute top-1/2 left-3 -translate-y-1/2 text-ink-400" />
            <input v-model="search" class="w-full rounded-t-xl bg-transparent py-2.5 pr-3 pl-9 text-sm outline-none placeholder:text-ink-400" placeholder="Search…" />
            <span v-if="selected.size" class="absolute top-1/2 right-3 -translate-y-1/2 text-xs font-semibold text-brand-600 dark:text-brand-300">
                {{ selected.size }} selected
            </span>
        </div>
        <div class="scrollbar-thin flex max-h-52 flex-wrap gap-2 overflow-y-auto p-3">
            <button
                v-for="choice in filtered"
                :key="choice.value"
                type="button"
                class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-semibold transition"
                :class="
                    selected.has(String(choice.value))
                        ? 'border-brand-500 bg-brand-500 text-white shadow-glow'
                        : 'border-ink-200 text-ink-600 hover:border-brand-300 hover:text-brand-700 dark:border-white/10 dark:text-ink-300 dark:hover:border-brand-400'
                "
                :aria-pressed="selected.has(String(choice.value))"
                @click="toggle(choice.value)"
            >
                <Icon v-if="selected.has(String(choice.value))" name="check" :size="13" :stroke-width="2.5" />
                {{ choice.label }}
            </button>
            <p v-if="!filtered.length" class="w-full py-3 text-center text-xs text-ink-400">No matches</p>
        </div>
    </div>
</template>
