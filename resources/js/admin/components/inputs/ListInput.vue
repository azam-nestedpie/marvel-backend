<script setup>
import { ref } from 'vue';
import Icon from '../Icon.vue';

const model = defineModel({ type: Array, default: () => [] });

defineProps({
    placeholder: { type: String, default: 'Add an item and press Enter' },
    invalid: { type: Boolean, default: false },
});

const draft = ref('');

function add() {
    const value = draft.value.trim();

    if (value) {
        model.value = [...(model.value ?? []), value];
        draft.value = '';
    }
}

function update(index, value) {
    model.value = model.value.map((item, position) => (position === index ? value : item));
}

function remove(index) {
    model.value = model.value.filter((_, position) => position !== index);
}

function move(index, offset) {
    const items = [...model.value];
    const target = index + offset;
    [items[index], items[target]] = [items[target], items[index]];
    model.value = items;
}
</script>

<template>
    <div class="space-y-2">
        <TransitionGroup name="fade" tag="ol" class="space-y-2">
            <li v-for="(item, index) in model" :key="index" class="group flex items-center gap-2">
                <span class="grid size-7 shrink-0 place-items-center rounded-lg bg-brand-50 text-xs font-bold text-brand-700 dark:bg-brand-500/15 dark:text-brand-200">
                    {{ index + 1 }}
                </span>
                <input :value="item" class="input py-2" @input="update(index, $event.target.value)" />
                <div class="flex shrink-0 opacity-40 transition group-hover:opacity-100">
                    <button type="button" class="btn-icon size-8" :disabled="index === 0" aria-label="Move up" @click="move(index, -1)">
                        <Icon name="arrow-up" :size="15" />
                    </button>
                    <button type="button" class="btn-icon size-8" :disabled="index === model.length - 1" aria-label="Move down" @click="move(index, 1)">
                        <Icon name="arrow-down" :size="15" />
                    </button>
                    <button type="button" class="btn-icon size-8 hover:text-rose-600" aria-label="Remove" @click="remove(index)">
                        <Icon name="x" :size="15" />
                    </button>
                </div>
            </li>
        </TransitionGroup>
        <div class="flex gap-2">
            <input v-model="draft" class="input py-2" :class="{ 'input-error': invalid }" :placeholder="placeholder" @keydown.enter.prevent="add" />
            <button type="button" class="btn btn-secondary shrink-0" :disabled="!draft.trim()" @click="add">
                <Icon name="plus" :size="16" /> Add
            </button>
        </div>
    </div>
</template>
