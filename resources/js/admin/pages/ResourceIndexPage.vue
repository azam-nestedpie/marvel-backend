<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import Avatar from '../components/Avatar.vue';
import EmptyState from '../components/EmptyState.vue';
import Icon from '../components/Icon.vue';
import PaginationBar from '../components/PaginationBar.vue';
import StatusBadge from '../components/StatusBadge.vue';
import { api, errorMessage } from '../lib/api';
import { confirm } from '../lib/confirm';
import { formatDate, formatMoney, mediaUrl, timeAgo } from '../lib/format';
import { useOptions } from '../lib/options';
import { toast } from '../lib/toast';
import { resources } from '../resources';

const route = useRoute();
const router = useRouter();
const { load: loadOptions, choices, label: optionLabel, options } = useOptions();

const key = computed(() => route.params.resource);
const resource = computed(() => resources[key.value]);

const rows = ref([]);
const meta = ref(null);
const loading = ref(true);
const state = reactive({
    search: '',
    filters: {},
    sort: null,
    page: 1,
});

/** Filters sent as their own query parameter (e.g. ?role=) rather than filter[...]. */
const paramFilters = computed(() => (resource.value.filters ?? []).filter((filter) => filter.param).map((filter) => filter.key));

function activeFilters() {
    return Object.entries(state.filters).filter(([, value]) => value !== '' && value !== null && value !== undefined);
}

async function fetchRows() {
    loading.value = true;

    try {
        const { data } = await api.get(`/${resource.value.endpoint}`, {
            params: {
                search: state.search || undefined,
                filter: Object.fromEntries(activeFilters().filter(([key]) => !paramFilters.value.includes(key))),
                ...Object.fromEntries(activeFilters().filter(([key]) => paramFilters.value.includes(key))),
                sort: state.sort || undefined,
                page: state.page,
                per_page: 15,
            },
        });
        rows.value = data.data;
        meta.value = data.meta;
    } catch (error) {
        toast.error(`Could not load ${resource.value.label.toLowerCase()}`, errorMessage(error));
    } finally {
        loading.value = false;
    }
}

let searchTimer;
watch(
    () => state.search,
    () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {
            state.page = 1;
            fetchRows();
        }, 300);
    },
);

function setFilter(filterKey, value) {
    state.filters[filterKey] = value;
    state.page = 1;
    fetchRows();
}

function clearFilters() {
    state.filters = {};
    state.search = '';
    state.page = 1;
    fetchRows();
}

const hasFilters = computed(() => state.search || Object.values(state.filters).some((value) => value !== '' && value !== null && value !== undefined));

function toggleSort(column) {
    if (!column.sortable) {
        return;
    }
    state.sort = state.sort === column.key ? `-${column.key}` : column.key;
    fetchRows();
}

function goToPage(page) {
    state.page = page;
    fetchRows();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function edit(row) {
    if (!resource.value.readOnly) {
        router.push({ name: 'resource.edit', params: { resource: key.value, id: row.id } });
    }
}

async function remove(row) {
    const title = row[resource.value.titleKey] ?? `#${row.id}`;
    const confirmed = await confirm({
        title: `Delete ${resource.value.singular.toLowerCase()}?`,
        message: `“${title}” will be removed from the website. This cannot be undone from the admin panel.`,
        confirmLabel: 'Delete',
        danger: true,
    });

    if (!confirmed) {
        return;
    }

    try {
        await api.delete(`/${resource.value.endpoint}/${row.id}`);
        toast.success(`${resource.value.singular} deleted`, title);
        if (rows.value.length === 1 && state.page > 1) {
            state.page -= 1;
        }
        fetchRows();
    } catch (error) {
        toast.error('Delete failed', errorMessage(error));
    }
}

function filterChoices(filter) {
    return filter.source ? choices(filter.source) : filter.options;
}

function relationName(row, column) {
    const related = row[column.key];
    return related ? related[column.relationKey ?? 'name'] : null;
}

onMounted(async () => {
    await loadOptions();
    fetchRows();
});
</script>

<template>
    <div v-if="resource" class="mx-auto max-w-7xl space-y-6">
        <!-- Page header -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="flex items-center gap-4">
                <span class="grid size-12 place-items-center rounded-2xl bg-gradient-to-br from-brand-500 to-fuchsia-500 text-white shadow-glow">
                    <Icon :name="resource.icon" :size="22" />
                </span>
                <div>
                    <h1 class="flex items-center gap-2.5 text-2xl font-extrabold tracking-tight text-ink-900 dark:text-white">
                        {{ resource.label }}
                        <span v-if="meta" class="rounded-full bg-ink-100 px-2 py-0.5 text-xs font-bold text-ink-500 dark:bg-white/5 dark:text-ink-300">{{ meta.total }}</span>
                    </h1>
                    <p class="text-sm text-ink-500 dark:text-ink-400">{{ resource.description }}</p>
                </div>
            </div>
            <div class="flex gap-2">
                <a v-if="resource.exportUrl" :href="resource.exportUrl" class="btn btn-secondary">
                    <Icon name="download" :size="17" /> Export CSV
                </a>
                <RouterLink v-if="resource.noCreate" :to="resource.noCreate.to" class="btn btn-primary">
                    <Icon name="mail" :size="18" /> {{ resource.noCreate.label }}
                </RouterLink>
                <RouterLink v-else-if="!resource.readOnly" :to="{ name: 'resource.create', params: { resource: key } }" class="btn btn-primary">
                    <Icon name="plus" :size="18" /> New {{ resource.singular.toLowerCase() }}
                </RouterLink>
            </div>
        </div>

        <div class="card overflow-hidden">
            <!-- Toolbar -->
            <div class="flex flex-col gap-3 border-b border-ink-100 p-4 lg:flex-row lg:items-center dark:border-white/5">
                <div class="relative flex-1">
                    <Icon name="search" :size="17" class="absolute top-1/2 left-3.5 -translate-y-1/2 text-ink-400" />
                    <input v-model="state.search" type="search" class="input pl-10" :placeholder="`Search ${resource.label.toLowerCase()}…`" />
                </div>
                <div class="flex flex-wrap gap-2">
                    <select
                        v-for="filter in resource.filters"
                        :key="filter.key"
                        class="input w-auto min-w-40"
                        :value="state.filters[filter.key] ?? ''"
                        :aria-label="filter.label"
                        @change="setFilter(filter.key, $event.target.value)"
                    >
                        <option value="">{{ filter.label }}: All</option>
                        <option v-for="choice in filterChoices(filter)" :key="choice.value" :value="choice.value">{{ choice.label }}</option>
                    </select>
                    <button v-if="hasFilters" type="button" class="btn btn-ghost" @click="clearFilters">
                        <Icon name="x" :size="16" /> Clear
                    </button>
                </div>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-ink-100 bg-ink-50/60 dark:border-white/5 dark:bg-white/[0.015]">
                            <th
                                v-for="column in resource.columns"
                                :key="column.key"
                                scope="col"
                                class="px-5 py-3 text-[11px] font-bold tracking-wider whitespace-nowrap text-ink-500 uppercase dark:text-ink-400"
                            >
                                <button v-if="column.sortable" type="button" class="inline-flex items-center gap-1 uppercase hover:text-ink-800 dark:hover:text-ink-100" @click="toggleSort(column)">
                                    {{ column.label }}
                                    <Icon
                                        :name="state.sort === column.key ? 'arrow-up' : state.sort === `-${column.key}` ? 'arrow-down' : 'sort'"
                                        :size="13"
                                        :class="state.sort?.replace('-', '') === column.key ? 'text-brand-500' : 'opacity-50'"
                                    />
                                </button>
                                <template v-else>{{ column.label }}</template>
                            </th>
                            <th scope="col" class="w-24 px-5 py-3"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>

                    <tbody v-if="loading && !rows.length">
                        <tr v-for="index in 6" :key="index" class="border-b border-ink-100 last:border-0 dark:border-white/5">
                            <td v-for="column in resource.columns" :key="column.key" class="px-5 py-4">
                                <div v-if="column.type === 'title'" class="flex items-center gap-3">
                                    <div class="skeleton size-10 rounded-xl" />
                                    <div class="space-y-2">
                                        <div class="skeleton h-3.5 w-40" />
                                        <div class="skeleton h-3 w-24" />
                                    </div>
                                </div>
                                <div v-else class="skeleton h-3.5 w-20" />
                            </td>
                            <td />
                        </tr>
                    </tbody>

                    <TransitionGroup v-else tag="tbody" name="fade" :class="{ 'opacity-60 transition-opacity': loading }">
                        <tr
                            v-for="row in rows"
                            :key="row.id"
                            class="group border-b border-ink-100 transition last:border-0 hover:bg-brand-50/40 dark:border-white/5 dark:hover:bg-white/[0.02]"
                            :class="{ 'cursor-pointer': !resource.readOnly }"
                            @click="edit(row)"
                        >
                            <td v-for="column in resource.columns" :key="column.key" class="px-5 py-3.5 align-middle">
                                <!-- Title with thumbnail -->
                                <div v-if="column.type === 'title'" class="flex max-w-md items-center gap-3">
                                    <template v-if="column.image || column.initials">
                                        <Avatar v-if="column.round || column.initials" :name="row[column.key]" :src="column.image ? row[column.image] : null" />
                                        <span v-else class="size-10 shrink-0 overflow-hidden rounded-xl bg-gradient-to-br from-ink-100 to-ink-200 dark:from-white/5 dark:to-white/10">
                                            <img v-if="row[column.image]" :src="mediaUrl(row[column.image])" alt="" class="size-full object-cover" loading="lazy" />
                                            <Icon v-else :name="resource.icon" :size="18" class="m-[11px] text-ink-400" />
                                        </span>
                                    </template>
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold text-ink-900 group-hover:text-brand-700 dark:text-white dark:group-hover:text-brand-200">{{ row[column.key] }}</p>
                                        <p v-if="column.subtitle && row[column.subtitle]" class="truncate text-xs text-ink-500 dark:text-ink-400">{{ row[column.subtitle] }}</p>
                                    </div>
                                </div>

                                <StatusBadge
                                    v-else-if="column.type === 'badge'"
                                    :value="row[column.key]"
                                    :tone="column.tone"
                                    :label="column.source ? optionLabel(column.source, row[column.key]) : null"
                                />

                                <StatusBadge
                                    v-else-if="column.type === 'bool' && (row[column.key] || !column.quiet)"
                                    :value="row[column.key] ? 'published' : 'draft'"
                                    :tone="row[column.key] ? (column.quiet ? 'brand' : 'success') : 'neutral'"
                                    :label="row[column.key] ? column.on : column.off"
                                />
                                <span v-else-if="column.type === 'bool'" class="text-ink-300 dark:text-ink-600">—</span>

                                <span
                                    v-else-if="column.type === 'subscription'"
                                    class="text-xs font-semibold"
                                    :class="row.unsubscribed_at ? 'text-ink-400' : row.confirmed_at ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400'"
                                >
                                    {{ row.unsubscribed_at ? 'Unsubscribed' : row.confirmed_at ? 'Confirmed' : 'Unconfirmed' }}
                                </span>

                                <span v-else-if="column.type === 'roles'" class="flex flex-wrap gap-1">
                                    <StatusBadge v-for="role in row.roles" :key="role.name" :value="role.name" :label="optionLabel('roles', role.name)" />
                                </span>

                                <span v-else-if="column.type === 'relation'" class="text-ink-600 dark:text-ink-300">{{ relationName(row, column) ?? '—' }}</span>
                                <span v-else-if="column.type === 'count'" class="inline-flex min-w-8 justify-center rounded-lg bg-ink-100 px-2 py-0.5 text-xs font-bold text-ink-700 tabular-nums dark:bg-white/5 dark:text-ink-200">
                                    {{ row[column.key] ?? 0 }}
                                </span>
                                <span v-else-if="column.type === 'capacity'" class="text-xs font-semibold text-ink-700 tabular-nums dark:text-ink-200">
                                    {{ row.registrations_count ?? 0 }}<span class="text-ink-400"> / {{ row.capacity ?? '∞' }}</span>
                                </span>
                                <span v-else-if="column.type === 'money'" class="font-semibold text-ink-800 tabular-nums dark:text-ink-100">
                                    {{ formatMoney(row[column.key], row[column.currencyKey] ?? options?.currency) }}
                                </span>
                                <span v-else-if="column.type === 'date'" class="whitespace-nowrap text-ink-600 dark:text-ink-300">{{ formatDate(row[column.key]) }}</span>
                                <span v-else-if="column.type === 'ago'" class="whitespace-nowrap text-ink-500 dark:text-ink-400" :title="row[column.key]">{{ timeAgo(row[column.key]) }}</span>
                                <span v-else-if="column.type === 'rating'" class="inline-flex text-amber-400" :aria-label="`${row[column.key] ?? 0} out of 5`">
                                    <Icon v-for="star in 5" :key="star" name="star" :size="14" :class="star <= (row[column.key] ?? 0) ? 'fill-current' : 'text-ink-200 dark:text-ink-700'" />
                                </span>
                                <span v-else class="text-ink-600 dark:text-ink-300" :class="{ 'line-clamp-1 max-w-xs': column.truncate }">{{ row[column.key] ?? '—' }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-right" @click.stop>
                                <div class="flex justify-end gap-1 opacity-60 transition group-hover:opacity-100">
                                    <RouterLink
                                        v-if="!resource.readOnly"
                                        :to="{ name: 'resource.edit', params: { resource: key, id: row.id } }"
                                        class="btn-icon size-8"
                                        :aria-label="`Edit ${row[resource.titleKey]}`"
                                    >
                                        <Icon name="pencil" :size="16" />
                                    </RouterLink>
                                    <button type="button" class="btn-icon size-8 hover:!bg-rose-50 hover:!text-rose-600 dark:hover:!bg-rose-500/10" :aria-label="`Delete ${row[resource.titleKey]}`" @click="remove(row)">
                                        <Icon name="trash" :size="16" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </TransitionGroup>
                </table>
            </div>

            <EmptyState
                v-if="!loading && !rows.length"
                :icon="hasFilters ? 'search' : resource.icon"
                :title="hasFilters ? 'No matches' : `No ${resource.label.toLowerCase()} yet`"
                :message="hasFilters ? 'Try a different search or clear the filters.' : resource.description"
            >
                <button v-if="hasFilters" type="button" class="btn btn-secondary" @click="clearFilters">Clear filters</button>
                <RouterLink v-else-if="!resource.readOnly && !resource.noCreate" :to="{ name: 'resource.create', params: { resource: key } }" class="btn btn-primary">
                    <Icon name="plus" :size="18" /> Create the first one
                </RouterLink>
            </EmptyState>

            <div v-if="meta && rows.length" class="border-t border-ink-100 dark:border-white/5">
                <PaginationBar :meta="meta" @change="goToPage" />
            </div>
        </div>
    </div>
</template>
