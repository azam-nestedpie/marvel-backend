<script setup>
import { onMounted, reactive, ref, watch } from 'vue';
import Avatar from '../components/Avatar.vue';
import EmptyState from '../components/EmptyState.vue';
import Icon from '../components/Icon.vue';
import PaginationBar from '../components/PaginationBar.vue';
import { api, errorMessage } from '../lib/api';
import { formatDateTime, timeAgo } from '../lib/format';
import { toast } from '../lib/toast';

const entries = ref([]);
const meta = ref(null);
const loading = ref(true);
const expanded = ref(null);
const filters = reactive({ event: '', search: '', from: '', to: '', page: 1 });

const categories = [
    { value: '', label: 'All activity' },
    { value: 'auth', label: 'Sign-ins & security' },
    { value: 'user', label: 'Staff changes' },
    { value: 'invitation', label: 'Invitations' },
    { value: 'role', label: 'Roles & permissions' },
    { value: 'settings', label: 'Settings' },
];

/** Security-relevant events stand out (red dot) in the timeline. */
const alerting = ['auth.failed', 'auth.lockout', 'auth.two_factor_failed', 'auth.two_factor_disabled', 'user.deactivated', 'user.two_factor_reset', 'role.updated'];

const icons = { auth: 'lock', user: 'users', invitation: 'mail', role: 'shield', settings: 'cog', media: 'image', attachment: 'paperclip' };

async function load() {
    loading.value = true;
    try {
        const { data } = await api.get('/activity', { params: Object.fromEntries(Object.entries(filters).filter(([, value]) => value !== '')) });
        entries.value = data.data;
        meta.value = data.meta;
    } catch (error) {
        toast.error('Could not load activity', errorMessage(error));
    } finally {
        loading.value = false;
    }
}

let timer;
watch(
    () => [filters.event, filters.search, filters.from, filters.to],
    () => {
        clearTimeout(timer);
        timer = setTimeout(() => {
            filters.page = 1;
            load();
        }, 300);
    },
);

onMounted(load);
</script>

<template>
    <div class="mx-auto max-w-5xl space-y-6">
        <div class="flex items-center gap-4">
            <span class="grid size-12 place-items-center rounded-2xl bg-gradient-to-br from-brand-500 to-fuchsia-500 text-white shadow-glow">
                <Icon name="clock" :size="22" />
            </span>
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-ink-900 dark:text-white">Activity log</h1>
                <p class="text-sm text-ink-500 dark:text-ink-400">Every sign-in, security event and change made in the admin panel.</p>
            </div>
        </div>

        <div class="card overflow-hidden">
            <div class="grid gap-3 border-b border-ink-100 p-4 md:grid-cols-[1fr_200px_150px_150px] dark:border-white/5">
                <div class="relative">
                    <Icon name="search" :size="17" class="absolute top-1/2 left-3.5 -translate-y-1/2 text-ink-400" />
                    <input v-model="filters.search" type="search" class="input pl-10" placeholder="Search descriptions, emails…" />
                </div>
                <select v-model="filters.event" class="input" aria-label="Category">
                    <option v-for="category in categories" :key="category.value" :value="category.value">{{ category.label }}</option>
                </select>
                <input v-model="filters.from" type="date" class="input" aria-label="From date" />
                <input v-model="filters.to" type="date" class="input" aria-label="To date" />
            </div>

            <ul v-if="loading && !entries.length" class="space-y-4 p-6">
                <li v-for="index in 6" :key="index" class="flex gap-4">
                    <div class="skeleton size-9 rounded-full" />
                    <div class="flex-1 space-y-2"><div class="skeleton h-3.5 w-2/3" /><div class="skeleton h-3 w-1/3" /></div>
                </li>
            </ul>

            <ol v-else-if="entries.length" class="relative p-6" :class="{ 'opacity-60': loading }">
                <span class="absolute top-6 bottom-6 left-[42px] w-px bg-ink-100 dark:bg-white/5" aria-hidden="true" />
                <li v-for="entry in entries" :key="entry.id" class="relative flex gap-4 pb-5 last:pb-0">
                    <div class="relative">
                        <Avatar v-if="entry.user" :name="entry.user.name" size="md" />
                        <span v-else class="grid size-9 place-items-center rounded-full bg-ink-100 text-ink-500 ring-2 ring-white dark:bg-white/5 dark:ring-ink-900">
                            <Icon :name="icons[entry.category] ?? 'info'" :size="16" />
                        </span>
                        <span v-if="alerting.includes(entry.event)" class="absolute -top-0.5 -right-0.5 size-2.5 rounded-full bg-rose-500 ring-2 ring-white dark:ring-ink-900" aria-label="Security event" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <button type="button" class="w-full text-left" @click="expanded = expanded === entry.id ? null : entry.id">
                            <p class="text-sm text-ink-900 dark:text-white">
                                <span v-if="entry.user" class="font-semibold">{{ entry.user.name }}</span>
                                <span v-else class="font-semibold text-ink-500">System</span>
                                · {{ entry.description }}
                            </p>
                            <p class="mt-0.5 flex flex-wrap items-center gap-x-2 text-xs text-ink-500 dark:text-ink-400">
                                <code class="rounded bg-ink-100 px-1.5 py-px text-[11px] dark:bg-white/5">{{ entry.event }}</code>
                                <span :title="formatDateTime(entry.created_at)">{{ timeAgo(entry.created_at) }}</span>
                                <span v-if="entry.ip_address">· {{ entry.ip_address }}</span>
                            </p>
                        </button>
                        <Transition name="fade">
                            <dl v-if="expanded === entry.id" class="mt-2 grid gap-x-4 gap-y-1 rounded-xl bg-ink-50 p-3 text-xs sm:grid-cols-[120px_1fr] dark:bg-white/[0.03]">
                                <dt class="text-ink-500">When</dt><dd class="text-ink-800 dark:text-ink-200">{{ formatDateTime(entry.created_at) }}</dd>
                                <template v-if="entry.subject_type"><dt class="text-ink-500">Record</dt><dd class="text-ink-800 dark:text-ink-200">{{ entry.subject_type }} #{{ entry.subject_id }}</dd></template>
                                <template v-if="entry.user"><dt class="text-ink-500">By</dt><dd class="text-ink-800 dark:text-ink-200">{{ entry.user.email }}</dd></template>
                                <template v-if="entry.user_agent"><dt class="text-ink-500">Browser</dt><dd class="break-all text-ink-800 dark:text-ink-200">{{ entry.user_agent }}</dd></template>
                                <template v-for="(value, key) in entry.properties ?? {}" :key="key">
                                    <dt class="text-ink-500">{{ key }}</dt>
                                    <dd class="font-mono break-all text-ink-800 dark:text-ink-200">{{ typeof value === 'object' ? JSON.stringify(value) : value }}</dd>
                                </template>
                            </dl>
                        </Transition>
                    </div>
                </li>
            </ol>

            <EmptyState v-else icon="clock" title="No activity found" message="Try a different filter or date range." />

            <div v-if="meta && meta.last_page > 1" class="border-t border-ink-100 dark:border-white/5">
                <PaginationBar :meta="meta" @change="(page) => ((filters.page = page), load())" />
            </div>
        </div>
    </div>
</template>
