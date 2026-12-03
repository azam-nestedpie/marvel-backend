<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import Icon from '../Icon.vue';

/**
 * Lightweight rich text editor (contenteditable) producing clean HTML:
 * headings, bold, italic, lists, quotes and links. Pasted content is reduced to
 * plain text so formatting from Word or web pages cannot sneak in.
 */
const model = defineModel({ type: String, default: '' });

const props = defineProps({
    invalid: { type: Boolean, default: false },
    tall: { type: Boolean, default: false },
    placeholder: { type: String, default: 'Start writing…' },
});

const editor = ref(null);
const focused = ref(false);
const words = computed(() => (model.value ?? '').replace(/<[^>]+>/g, ' ').trim().split(/\s+/).filter(Boolean).length);

const tools = [
    { icon: 'heading', label: 'Heading', command: 'formatBlock', value: 'h2' },
    { icon: 'bold', label: 'Bold', command: 'bold' },
    { icon: 'italic', label: 'Italic', command: 'italic' },
    { icon: 'list', label: 'Bulleted list', command: 'insertUnorderedList' },
    { icon: 'list-ordered', label: 'Numbered list', command: 'insertOrderedList' },
    { icon: 'blockquote', label: 'Quote', command: 'formatBlock', value: 'blockquote' },
    { icon: 'link', label: 'Link', command: 'link' },
    { icon: 'undo', label: 'Clear formatting', command: 'clear' },
];

function run(tool) {
    editor.value.focus();

    if (tool.command === 'link') {
        const url = window.prompt('Link address (https://…)');
        if (url && /^https?:\/\//i.test(url)) {
            document.execCommand('createLink', false, url);
        }
    } else if (tool.command === 'clear') {
        document.execCommand('removeFormat');
        document.execCommand('formatBlock', false, 'p');
    } else {
        document.execCommand(tool.command, false, tool.value ?? null);
    }

    sync();
}

function sync() {
    const html = editor.value.innerHTML;
    model.value = html === '<br>' || html === '<p><br></p>' ? '' : html;
}

function onPaste(event) {
    event.preventDefault();
    const text = event.clipboardData.getData('text/plain');
    document.execCommand('insertText', false, text);
}

onMounted(() => {
    document.execCommand('defaultParagraphSeparator', false, 'p');
    editor.value.innerHTML = model.value ?? '';
});

watch(model, (value) => {
    if (editor.value && value !== editor.value.innerHTML && !focused.value) {
        editor.value.innerHTML = value ?? '';
    }
});
</script>

<template>
    <div
        class="overflow-hidden rounded-xl border bg-white transition dark:bg-ink-950/60"
        :class="[
            invalid ? 'border-rose-400' : focused ? 'border-brand-500 ring-4 ring-brand-500/15 dark:border-brand-400' : 'border-ink-200 dark:border-white/10',
        ]"
    >
        <div class="flex flex-wrap items-center gap-0.5 border-b border-ink-100 bg-ink-50/70 px-2 py-1.5 dark:border-white/5 dark:bg-white/[0.02]">
            <button
                v-for="tool in tools"
                :key="tool.label"
                type="button"
                class="btn-icon size-8"
                :title="tool.label"
                :aria-label="tool.label"
                @mousedown.prevent="run(tool)"
            >
                <Icon :name="tool.icon" :size="16" />
            </button>
            <span class="ml-auto pr-2 text-[11px] font-medium text-ink-400">{{ words }} words · {{ Math.max(1, Math.ceil(words / 200)) }} min read</span>
        </div>
        <div
            ref="editor"
            contenteditable="true"
            role="textbox"
            aria-multiline="true"
            :data-placeholder="placeholder"
            class="prose-admin scrollbar-thin overflow-y-auto px-4 py-3 outline-none empty:before:text-ink-400 empty:before:content-[attr(data-placeholder)]"
            :class="tall ? 'min-h-96 max-h-[70vh]' : 'min-h-40 max-h-96'"
            @input="sync"
            @focus="focused = true"
            @blur="focused = false"
            @paste="onPaste"
        />
    </div>
</template>
