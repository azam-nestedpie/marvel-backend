<script setup>
import { titleCase } from '../../lib/format';
import Icon from '../Icon.vue';

const model = defineModel({ type: [Object, Array, null], default: () => ({}) });

defineProps({
    keys: { type: Array, required: true },
    errors: { type: Object, default: () => ({}) },
    errorPrefix: { type: String, default: '' },
});

function update(key, value) {
    const next = { ...(Array.isArray(model.value) ? {} : model.value ?? {}) };

    if (value) {
        next[key] = value;
    } else {
        delete next[key];
    }

    model.value = next;
}
</script>

<template>
    <div class="grid gap-3 sm:grid-cols-2">
        <label v-for="key in keys" :key="key" class="block">
            <span class="field-label">{{ titleCase(key) }}</span>
            <div class="relative">
                <Icon name="globe" :size="16" class="absolute top-1/2 left-3 -translate-y-1/2 text-ink-400" />
                <input
                    :value="model?.[key] ?? ''"
                    type="url"
                    class="input pl-9"
                    :class="{ 'input-error': errors[`${errorPrefix}.${key}`] }"
                    placeholder="https://"
                    @input="update(key, $event.target.value)"
                />
            </div>
            <span v-if="errors[`${errorPrefix}.${key}`]" class="mt-1 block text-xs font-medium text-rose-600">{{ errors[`${errorPrefix}.${key}`] }}</span>
        </label>
    </div>
</template>
