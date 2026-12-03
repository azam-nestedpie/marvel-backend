<script setup>
import { computed, ref } from 'vue';
import Icon from '../Icon.vue';

const model = defineModel({ type: Array, default: () => [] });

const props = defineProps({
    suggestions: { type: Array, default: () => [] },
});

const draft = ref('');
const focused = ref(false);

const matches = computed(() => {
    const term = draft.value.trim().toLowerCase();
    const chosen = new Set((model.value ?? []).map((tag) => tag.toLowerCase()));

    return props.suggestions.filter((tag) => !chosen.has(tag.toLowerCase()) && (!term || tag.toLowerCase().includes(term))).slice(0, 6);
});

function add(value = draft.value) {
    const tag = value.trim().replace(/,$/, '');

    if (tag && !(model.value ?? []).some((existing) => existing.toLowerCase() === tag.toLowerCase())) {
        model.value = [...(model.value ?? []), tag];
    }
    draft.value = '';
}

/** Delay so a click on a suggestion registers before the list closes. */
function onBlur() {
    window.setTimeout(() => (focused.value = false), 150);
}

function onKeydown(event) {
    if (event.key === 'Enter' || event.key === ',') {
        event.preventDefault();
        add();
    } else if (event.key === 'Backspace' && !draft.value && model.value?.length) {
        model.value = model.value.slice(0, -1);
    }
}
</script>

<template>
    <div class="relative">
        <div
            class="input flex min-h-11 flex-wrap items-center gap-1.5 py-1.5"
            :class="{ 'border-brand-500 ring-4 ring-brand-500/15 dark:border-brand-400': focused }"
            @click="$refs.field.focus()"
        >
            <span
                v-for="tag in model"
                :key="tag"
                class="inline-flex items-center gap-1 rounded-lg bg-brand-50 py-1 pr-1 pl-2 text-xs font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-200"
            >
                # {{ tag }}
                <button type="button" class="grid size-4 place-items-center rounded hover:bg-brand-100 dark:hover:bg-white/10" :aria-label="`Remove ${tag}`" @click.stop="model = model.filter((item) => item !== tag)">
                    <Icon name="x" :size="12" :stroke-width="2.5" />
                </button>
            </span>
            <input
                ref="field"
                v-model="draft"
                class="min-w-24 flex-1 bg-transparent py-1 text-sm outline-none placeholder:text-ink-400"
                placeholder="Add tag…"
                @keydown="onKeydown"
                @focus="focused = true"
                @blur="onBlur"
            />
        </div>
        <Transition name="pop">
            <ul v-if="focused && matches.length" class="card absolute inset-x-0 top-full z-20 mt-1.5 overflow-hidden p-1 shadow-lift">
                <li v-for="tag in matches" :key="tag">
                    <button type="button" class="w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-ink-50 dark:hover:bg-white/5" @mousedown.prevent="add(tag)">
                        # {{ tag }}
                    </button>
                </li>
            </ul>
        </Transition>
    </div>
</template>
