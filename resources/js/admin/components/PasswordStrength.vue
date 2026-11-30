<script setup>
import { computed } from 'vue';

/**
 * Live checklist for the server's password rules (10+ chars, upper + lower
 * case, a number). The server stays the source of truth; in production it
 * also rejects passwords found in known data breaches.
 */
const props = defineProps({ password: { type: String, default: '' } });

const rules = computed(() => [
    { label: 'At least 10 characters', met: props.password.length >= 10 },
    { label: 'Upper and lower case letters', met: /[a-z]/.test(props.password) && /[A-Z]/.test(props.password) },
    { label: 'At least one number', met: /\d/.test(props.password) },
]);

const score = computed(() => rules.value.filter((rule) => rule.met).length + (props.password.length >= 14 ? 1 : 0));
const colors = ['bg-ink-200 dark:bg-white/10', 'bg-rose-500', 'bg-amber-500', 'bg-emerald-500', 'bg-emerald-500'];
</script>

<template>
    <div class="mt-2.5">
        <div class="flex gap-1.5" aria-hidden="true">
            <span v-for="index in 4" :key="index" class="h-1 flex-1 rounded-full transition-colors" :class="index <= score ? colors[score] : colors[0]" />
        </div>
        <ul class="mt-2 space-y-1">
            <li v-for="rule in rules" :key="rule.label" class="flex items-center gap-1.5 text-xs" :class="rule.met ? 'text-emerald-600 dark:text-emerald-400' : 'text-ink-400'">
                <span class="grid size-3.5 place-items-center rounded-full text-[9px] font-bold" :class="rule.met ? 'bg-emerald-500 text-white' : 'bg-ink-200 dark:bg-white/10'">{{ rule.met ? '✓' : '' }}</span>
                {{ rule.label }}
            </li>
        </ul>
    </div>
</template>
