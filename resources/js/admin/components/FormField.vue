<script setup>
import { computed, ref } from 'vue';
import { useOptions } from '../lib/options';
import Icon from './Icon.vue';
import GalleryInput from './inputs/GalleryInput.vue';
import ImageInput from './inputs/ImageInput.vue';
import KeyValueInput from './inputs/KeyValueInput.vue';
import ListInput from './inputs/ListInput.vue';
import MultiSelect from './inputs/MultiSelect.vue';
import RichEditor from './inputs/RichEditor.vue';
import TagInput from './inputs/TagInput.vue';
import ToggleSwitch from './ToggleSwitch.vue';

const model = defineModel({ default: null });

const props = defineProps({
    field: { type: Object, required: true },
    error: { type: String, default: null },
    errors: { type: Object, default: () => ({}) },
});

const { choices, options } = useOptions();
const revealPassword = ref(false);
const id = `field-${props.field.key}-${Math.random().toString(36).slice(2, 7)}`;

const fieldChoices = computed(() => (props.field.source ? choices(props.field.source) : props.field.options ?? []));

/** Existing tag names, offered as suggestions in the tag input. */
const tagSuggestions = computed(() => (props.field.source === 'tags' ? options.value?.tags ?? [] : []));

/**
 * <input type="datetime-local"> works in local time without a zone. Convert to/from
 * ISO 8601 (UTC) so the server stores the moment the editor actually meant.
 */
const localDateTime = computed({
    get() {
        if (!model.value) {
            return '';
        }
        const date = new Date(model.value);
        const offset = date.getTimezoneOffset() * 60000;
        return new Date(date.getTime() - offset).toISOString().slice(0, 16);
    },
    set(value) {
        model.value = value ? new Date(value).toISOString() : null;
    },
});

const dateOnly = computed({
    get: () => (model.value ? String(model.value).slice(0, 10) : ''),
    set: (value) => (model.value = value || null),
});

const nullableNumber = computed({
    get: () => model.value ?? '',
    set: (value) => (model.value = value === '' || value === null ? null : Number(value)),
});

const textTypes = { text: 'text', url: 'url', email: 'email' };
</script>

<template>
    <div :class="field.span === 'half' ? 'sm:col-span-1' : 'sm:col-span-2'">
        <!-- Toggle renders its own label -->
        <template v-if="field.type === 'toggle'">
            <ToggleSwitch :id="id" v-model="model" :label="field.label" :description="field.help" />
        </template>

        <template v-else>
            <label v-if="field.label" :for="id" class="field-label">
                <span>
                    {{ field.label }}
                    <span v-if="field.required" class="text-brand-500" aria-hidden="true">*</span>
                </span>
                <span v-if="field.maxlength && typeof model === 'string'" class="text-[11px] font-medium text-ink-400">{{ model.length }}/{{ field.maxlength }}</span>
            </label>

            <input
                v-if="textTypes[field.type]"
                :id="id"
                v-model="model"
                :type="textTypes[field.type]"
                :maxlength="field.maxlength"
                :placeholder="field.placeholder ?? (field.type === 'url' ? 'https://' : '')"
                class="input"
                :class="[{ 'input-error': error }, field.large ? 'py-3 text-lg font-bold' : '', field.maxlength === 3 ? 'uppercase' : '']"
            />

            <div v-else-if="field.type === 'password'" class="relative">
                <input
                    :id="id"
                    v-model="model"
                    :type="revealPassword ? 'text' : 'password'"
                    autocomplete="new-password"
                    class="input pr-11"
                    :class="{ 'input-error': error }"
                />
                <button
                    type="button"
                    class="btn-icon absolute top-1/2 right-1 size-8 -translate-y-1/2"
                    :aria-label="revealPassword ? 'Hide password' : 'Show password'"
                    @click="revealPassword = !revealPassword"
                >
                    <Icon :name="revealPassword ? 'eye-off' : 'eye'" :size="16" />
                </button>
            </div>

            <textarea
                v-else-if="field.type === 'textarea'"
                :id="id"
                v-model="model"
                :rows="field.rows ?? 4"
                :placeholder="field.placeholder"
                class="input resize-y leading-relaxed"
                :class="{ 'input-error': error }"
            />

            <input
                v-else-if="field.type === 'number'"
                :id="id"
                v-model="nullableNumber"
                type="number"
                :min="field.min ?? 0"
                :max="field.max"
                class="input"
                :class="{ 'input-error': error }"
            />

            <div v-else-if="field.type === 'money'" class="relative">
                <span class="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-xs font-bold text-ink-400">{{ options?.currency ?? '' }}</span>
                <input :id="id" v-model="nullableNumber" type="number" min="0" step="0.01" class="input pl-12" :class="{ 'input-error': error }" />
            </div>

            <select v-else-if="field.type === 'select'" :id="id" v-model="model" class="input" :class="{ 'input-error': error }">
                <option :value="null">{{ field.required ? 'Select…' : '— None —' }}</option>
                <option v-for="choice in fieldChoices" :key="choice.value" :value="choice.value">{{ choice.label }}</option>
            </select>

            <input v-else-if="field.type === 'date'" :id="id" v-model="dateOnly" type="date" class="input" :class="{ 'input-error': error }" />

            <input
                v-else-if="field.type === 'datetime'"
                :id="id"
                v-model="localDateTime"
                type="datetime-local"
                class="input"
                :class="{ 'input-error': error }"
            />

            <RichEditor v-else-if="field.type === 'richtext'" v-model="model" :invalid="!!error" :tall="field.tall" />
            <ImageInput v-else-if="field.type === 'image'" v-model="model" :folder="field.folder" :round="field.round" />
            <GalleryInput v-else-if="field.type === 'gallery'" v-model="model" :folder="field.folder" />
            <ListInput v-else-if="field.type === 'list'" v-model="model" :placeholder="field.placeholder" :invalid="!!error" />
            <TagInput v-else-if="field.type === 'tags'" v-model="model" :suggestions="tagSuggestions" />
            <MultiSelect v-else-if="field.type === 'multiselect'" v-model="model" :choices="fieldChoices" />
            <KeyValueInput v-else-if="field.type === 'keyvalue'" v-model="model" :keys="field.keys" :errors="errors" :error-prefix="field.key" />

            <p v-if="error" class="mt-1.5 flex items-center gap-1 text-xs font-medium text-rose-600 dark:text-rose-400">
                <Icon name="alert" :size="13" /> {{ error }}
            </p>
            <p v-else-if="field.help" class="mt-1.5 text-xs text-ink-500 dark:text-ink-400">{{ field.help }}</p>
        </template>
    </div>
</template>
