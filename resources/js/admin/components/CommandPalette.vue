<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { useAuth } from '../lib/auth';
import { useTheme } from '../lib/theme';
import { navigation, resources } from '../resources';
import Icon from './Icon.vue';

/**
 * ⌘K / Ctrl+K: jump to any page or start creating any content type.
 */
const open = defineModel('open', { type: Boolean, default: false });

const router = useRouter();
const { can, logout } = useAuth();
const { toggle: toggleTheme } = useTheme();

const query = ref('');
const active = ref(0);
const input = ref(null);

const commands = computed(() => {
    const pages = navigation
        .flatMap((group) => group.items.map((item) => ({ ...item, group: group.label })))
        .filter((item) => !item.permission || can(item.permission))
        .map((item) => ({ id: `go-${item.label}`, label: item.label, hint: item.group, icon: item.icon, run: () => router.push(item.to) }));

    const creates = Object.entries(resources)
        .filter(([, resource]) => !resource.readOnly && !resource.noCreate && (!resource.permission || can(resource.permission)))
        .map(([key, resource]) => ({
            id: `new-${key}`,
            label: `New ${resource.singular.toLowerCase()}`,
            hint: 'Create',
            icon: 'plus',
            run: () => router.push({ name: 'resource.create', params: { resource: key } }),
        }));

    const actions = [
        { id: 'theme', label: 'Toggle dark mode', hint: 'Appearance', icon: 'moon', run: toggleTheme },
        {
            id: 'logout',
            label: 'Sign out',
            hint: 'Account',
            icon: 'logout',
            run: async () => {
                await logout();
                router.push({ name: 'login' });
            },
        },
    ];

    return [...pages, ...creates, ...actions];
});

const results = computed(() => {
    const term = query.value.trim().toLowerCase();
    if (!term) {
        return commands.value.slice(0, 12);
    }
    return commands.value.filter((command) => `${command.label} ${command.hint}`.toLowerCase().includes(term)).slice(0, 12);
});

watch(query, () => (active.value = 0));
watch(open, async (isOpen) => {
    if (isOpen) {
        query.value = '';
        active.value = 0;
        await nextTick();
        input.value?.focus();
    }
});

function execute(command) {
    open.value = false;
    command?.run();
}

function onKeydown(event) {
    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        open.value = !open.value;
        return;
    }
    if (!open.value) {
        return;
    }
    if (event.key === 'Escape') {
        open.value = false;
    } else if (event.key === 'ArrowDown') {
        event.preventDefault();
        active.value = (active.value + 1) % Math.max(results.value.length, 1);
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        active.value = (active.value - 1 + results.value.length) % Math.max(results.value.length, 1);
    } else if (event.key === 'Enter') {
        event.preventDefault();
        execute(results.value[active.value]);
    }
}

onMounted(() => window.addEventListener('keydown', onKeydown));
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown));
</script>

<template>
    <Teleport to="body">
        <Transition name="fade">
            <div v-if="open" class="fixed inset-0 z-[60] bg-ink-950/50 backdrop-blur-sm" @click="open = false" />
        </Transition>
        <Transition name="pop">
            <div v-if="open" class="fixed inset-x-4 top-[12vh] z-[61] mx-auto max-w-xl" role="dialog" aria-modal="true" aria-label="Command palette">
                <div class="card overflow-hidden shadow-lift">
                    <div class="flex items-center gap-3 border-b border-ink-100 px-4 dark:border-white/5">
                        <Icon name="search" class="text-ink-400" />
                        <input
                            ref="input"
                            v-model="query"
                            class="h-14 flex-1 bg-transparent text-[15px] outline-none placeholder:text-ink-400"
                            placeholder="Jump to a page or create something…"
                        />
                        <kbd class="rounded-md border border-ink-200 px-1.5 py-0.5 font-mono text-[10px] text-ink-400 dark:border-white/10">ESC</kbd>
                    </div>
                    <ul class="scrollbar-thin max-h-[50vh] overflow-y-auto p-2" role="listbox">
                        <li v-for="(command, index) in results" :key="command.id" role="option" :aria-selected="index === active">
                            <button
                                type="button"
                                class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm transition"
                                :class="index === active ? 'bg-gradient-to-r from-brand-500 to-fuchsia-500 text-white shadow-glow' : 'text-ink-700 dark:text-ink-200'"
                                @mouseenter="active = index"
                                @click="execute(command)"
                            >
                                <Icon :name="command.icon" :size="18" :class="index === active ? 'text-white' : 'text-ink-400'" />
                                <span class="flex-1 font-semibold">{{ command.label }}</span>
                                <span class="text-xs" :class="index === active ? 'text-white/80' : 'text-ink-400'">{{ command.hint }}</span>
                            </button>
                        </li>
                        <li v-if="!results.length" class="px-3 py-10 text-center text-sm text-ink-400">No matching commands</li>
                    </ul>
                    <div class="flex items-center gap-4 border-t border-ink-100 px-4 py-2.5 text-[11px] text-ink-400 dark:border-white/5">
                        <span><kbd class="font-mono">↑↓</kbd> navigate</span>
                        <span><kbd class="font-mono">↵</kbd> open</span>
                        <span class="ml-auto">Marvel Admin</span>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
