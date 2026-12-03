<script setup>
import { mediaUrl } from '../../lib/format';
import Icon from '../Icon.vue';
import ImageInput from './ImageInput.vue';

const model = defineModel({ type: Array, default: () => [] });

defineProps({ folder: { type: String, default: 'general' } });

function add(path) {
    model.value = [...(model.value ?? []), path];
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
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div v-for="(path, index) in model" :key="path" class="group relative aspect-square overflow-hidden rounded-xl bg-ink-100 dark:bg-white/5">
            <img :src="mediaUrl(path)" alt="" class="size-full object-cover" loading="lazy" />
            <div class="absolute inset-0 flex items-end justify-between bg-gradient-to-t from-ink-950/70 to-transparent p-2 opacity-0 transition group-hover:opacity-100">
                <div class="flex gap-1">
                    <button v-if="index > 0" type="button" class="grid size-7 place-items-center rounded-lg bg-white/90 text-ink-800" aria-label="Move left" @click="move(index, -1)">
                        <Icon name="chevron-left" :size="14" />
                    </button>
                    <button
                        v-if="index < model.length - 1"
                        type="button"
                        class="grid size-7 place-items-center rounded-lg bg-white/90 text-ink-800"
                        aria-label="Move right"
                        @click="move(index, 1)"
                    >
                        <Icon name="chevron-right" :size="14" />
                    </button>
                </div>
                <button type="button" class="grid size-7 place-items-center rounded-lg bg-rose-600 text-white" aria-label="Remove image" @click="remove(index)">
                    <Icon name="trash" :size="14" />
                </button>
            </div>
        </div>
        <ImageInput :model-value="null" :folder="folder" compact @uploaded="add" />
    </div>
</template>
