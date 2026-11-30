<script setup>
import { computed } from 'vue';
import { initials, mediaUrl } from '../lib/format';

const props = defineProps({
    name: { type: String, default: '' },
    src: { type: String, default: null },
    size: { type: String, default: 'md' },
    round: { type: Boolean, default: true },
});

const sizes = { sm: 'size-7 text-[11px]', md: 'size-9 text-xs', lg: 'size-11 text-sm', xl: 'size-16 text-lg' };

/** A stable gradient per name, so the same person always gets the same colour. */
const gradients = [
    'from-brand-500 to-fuchsia-500',
    'from-cyan-500 to-brand-500',
    'from-fuchsia-500 to-rose-400',
    'from-emerald-500 to-cyan-500',
    'from-amber-400 to-rose-500',
    'from-sky-500 to-indigo-500',
];

const gradient = computed(() => {
    const hash = [...(props.name || '?')].reduce((sum, char) => sum + char.charCodeAt(0), 0);
    return gradients[hash % gradients.length];
});

const url = computed(() => mediaUrl(props.src));
</script>

<template>
    <span
        class="inline-flex shrink-0 items-center justify-center overflow-hidden font-bold text-white ring-2 ring-white dark:ring-ink-900"
        :class="[sizes[size], round ? 'rounded-full' : 'rounded-xl', url ? 'bg-ink-100' : ['bg-gradient-to-br', gradient]]"
    >
        <img v-if="url" :src="url" :alt="name" class="size-full object-cover" loading="lazy" />
        <span v-else>{{ initials(name) || '?' }}</span>
    </span>
</template>
