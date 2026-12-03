<script setup>
import { computed, ref } from 'vue';
import { api, errorMessage, validationErrors } from '../../lib/api';
import { mediaUrl } from '../../lib/format';
import { toast } from '../../lib/toast';
import Icon from '../Icon.vue';

const model = defineModel({ type: String, default: null });

const props = defineProps({
    folder: { type: String, default: 'general' },
    round: { type: Boolean, default: false },
    compact: { type: Boolean, default: false },
});

const emit = defineEmits(['uploaded']);

const input = ref(null);
const uploading = ref(false);
const progress = ref(0);
const dragging = ref(false);

const preview = computed(() => mediaUrl(model.value));

async function upload(file) {
    if (!file) {
        return;
    }

    if (!file.type.startsWith('image/')) {
        toast.error('Unsupported file', 'Please choose a JPG, PNG, WebP or GIF image.');
        return;
    }

    const form = new FormData();
    form.append('file', file);
    form.append('folder', props.folder);

    uploading.value = true;
    progress.value = 0;

    try {
        const { data } = await api.post('/uploads', form, {
            onUploadProgress: (event) => {
                progress.value = event.total ? Math.round((event.loaded / event.total) * 100) : 0;
            },
        });
        model.value = data.data.path;
        emit('uploaded', data.data.path);
    } catch (error) {
        toast.error('Upload failed', validationErrors(error).file ?? errorMessage(error));
    } finally {
        uploading.value = false;
        if (input.value) {
            input.value.value = '';
        }
    }
}

function onDrop(event) {
    dragging.value = false;
    upload(event.dataTransfer.files[0]);
}
</script>

<template>
    <div>
        <div
            class="group relative overflow-hidden border-2 border-dashed transition"
            :class="[
                round ? 'mx-auto size-36 rounded-full' : compact ? 'aspect-square rounded-xl' : 'aspect-[16/10] rounded-2xl',
                dragging ? 'border-brand-500 bg-brand-50 dark:bg-brand-500/10' : 'border-ink-200 bg-ink-50/60 hover:border-brand-300 dark:border-white/10 dark:bg-white/[0.02]',
            ]"
            @dragover.prevent="dragging = true"
            @dragleave.prevent="dragging = false"
            @drop.prevent="onDrop"
        >
            <img v-if="preview" :src="preview" alt="" class="absolute inset-0 size-full object-cover" />

            <button
                type="button"
                class="absolute inset-0 flex flex-col items-center justify-center gap-2 text-center transition"
                :class="preview ? 'bg-ink-950/0 text-transparent group-hover:bg-ink-950/55 group-hover:text-white' : 'text-ink-500 dark:text-ink-400'"
                :disabled="uploading"
                @click="input.click()"
            >
                <span
                    v-if="!preview"
                    class="grid size-11 place-items-center rounded-2xl bg-white text-brand-600 shadow-soft dark:bg-white/5 dark:text-brand-300"
                >
                    <Icon name="upload" />
                </span>
                <Icon v-else name="refresh" />
                <span v-if="!compact" class="px-4 text-xs font-semibold">{{ preview ? 'Replace image' : 'Drop an image or click to upload' }}</span>
                <span v-if="!preview && !compact" class="text-[11px] text-ink-400">JPG, PNG, WebP · up to 4 MB</span>
            </button>

            <div v-if="uploading" class="absolute inset-x-4 bottom-4">
                <div class="h-1.5 overflow-hidden rounded-full bg-white/50 dark:bg-white/10">
                    <div class="h-full rounded-full bg-gradient-to-r from-brand-500 to-fuchsia-500 transition-all" :style="{ width: `${progress}%` }" />
                </div>
            </div>
        </div>

        <div v-if="preview && !compact" class="mt-2 flex justify-center">
            <button type="button" class="btn btn-ghost btn-sm text-rose-600 dark:text-rose-400" @click="model = null">
                <Icon name="trash" :size="15" /> Remove
            </button>
        </div>

        <input ref="input" type="file" accept="image/jpeg,image/png,image/webp,image/gif" class="hidden" @change="upload($event.target.files[0])" />
    </div>
</template>
