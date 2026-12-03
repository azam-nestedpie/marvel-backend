<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import Avatar from '../components/Avatar.vue';
import EmptyState from '../components/EmptyState.vue';
import FormField from '../components/FormField.vue';
import Icon from '../components/Icon.vue';
import PaginationBar from '../components/PaginationBar.vue';
import StatusBadge from '../components/StatusBadge.vue';
import { api, errorMessage, validationErrors } from '../lib/api';
import { useAuth } from '../lib/auth';
import { confirm } from '../lib/confirm';
import { formatBytes, formatDate, formatDateTime, formatMoney, timeAgo, titleCase } from '../lib/format';
import { useOptions } from '../lib/options';
import { toast } from '../lib/toast';
import { inboxes } from '../resources';

const route = useRoute();
const router = useRouter();
const { can } = useAuth();
const { load: loadOptions, choices, label: optionLabel, options } = useOptions();

const key = route.params.inbox;
const inbox = inboxes[key];

const items = ref([]);
const meta = ref(null);
const loading = ref(true);
const state = reactive({ search: '', status: '', page: 1 });

const selected = ref(null);
const detailLoading = ref(false);
const draft = ref({});
const errors = ref({});
const saving = ref(false);

/** Workflow fields this user may change (finance fields need finance.manage). */
const editableFields = computed(() => inbox.editable.filter((field) => !field.permission || can(field.permission)));

const statusTabs = computed(() => [{ value: '', label: 'All' }, ...choices(inbox.statusSource)]);
const dirty = computed(() => selected.value && editableFields.value.some((field) => (draft.value[field.key] ?? null) !== (selected.value[field.key] ?? null)));

async function fetchItems() {
    loading.value = true;
    try {
        const { data } = await api.get(`/${inbox.endpoint}`, {
            params: { search: state.search || undefined, filter: state.status ? { status: state.status } : undefined, page: state.page, per_page: 20 },
        });
        items.value = data.data;
        meta.value = data.meta;
    } catch (error) {
        toast.error(`Could not load ${inbox.label.toLowerCase()}`, errorMessage(error));
    } finally {
        loading.value = false;
    }
}

async function open(id) {
    detailLoading.value = true;
    errors.value = {};
    router.replace({ query: { ...route.query, open: id } });

    try {
        const { data } = await api.get(`/${inbox.endpoint}/${id}`);
        selected.value = data.data;
        resetDraft();

        // Opening a brand-new inquiry marks it as read.
        if (key === 'inquiries' && selected.value.status === 'new') {
            draft.value.status = 'read';
            await save({ silent: true });
        }
    } catch (error) {
        toast.error('Could not open this item', errorMessage(error));
    } finally {
        detailLoading.value = false;
    }
}

function resetDraft() {
    draft.value = Object.fromEntries(editableFields.value.map((field) => [field.key, selected.value[field.key] ?? (field.defaultFrom ? options.value?.[field.defaultFrom] : null)]));
}

async function save({ silent = false } = {}) {
    saving.value = true;
    errors.value = {};

    try {
        const { data } = await api.put(`/${inbox.endpoint}/${selected.value.id}`, draft.value);
        selected.value = { ...selected.value, ...data.data };
        resetDraft();
        const index = items.value.findIndex((item) => item.id === selected.value.id);
        if (index !== -1) {
            items.value[index] = { ...items.value[index], ...data.data };
        }
        window.dispatchEvent(new Event('inbox:changed'));
        if (!silent) {
            toast.success('Updated', inbox.title(selected.value));
        }
    } catch (error) {
        errors.value = validationErrors(error);
        toast.error('Could not update', errorMessage(error));
    } finally {
        saving.value = false;
    }
}

async function quickStatus(status) {
    draft.value.status = status;
    await save();
}

async function remove() {
    const confirmed = await confirm({
        title: `Delete this ${inbox.singular.toLowerCase()}?`,
        message: 'The submission and any attached files will be removed permanently.',
        confirmLabel: 'Delete',
        danger: true,
    });
    if (!confirmed) {
        return;
    }
    try {
        await api.delete(`/${inbox.endpoint}/${selected.value.id}`);
        toast.success(`${inbox.singular} deleted`);
        selected.value = null;
        router.replace({ query: {} });
        window.dispatchEvent(new Event('inbox:changed'));
        fetchItems();
    } catch (error) {
        toast.error('Delete failed', errorMessage(error));
    }
}

function close() {
    selected.value = null;
    router.replace({ query: {} });
}

let searchTimer;
watch(
    () => state.search,
    () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {
            state.page = 1;
            fetchItems();
        }, 300);
    },
);

function setStatus(value) {
    state.status = value;
    state.page = 1;
    fetchItems();
}

/** Submitted details shown in the detail panel, per inbox type. */
const details = computed(() => {
    const item = selected.value;
    if (!item) {
        return [];
    }
    const rows = {
        inquiries: [
            ['Company', item.company],
            ['Department', item.department?.name],
            ['Source', titleCase(item.source ?? '')],
            ['Handled by', item.handler?.name],
            ['Replied', item.replied_at && formatDateTime(item.replied_at)],
        ],
        'project-requests': [
            ['Reference', item.reference],
            ['Company', item.company],
            ['Website', item.company_website],
            ['Service', item.service?.name],
            ['Department', item.department?.name],
            ['Budget', item.budget_range],
            ['Timeline', item.timeline],
            ['Preferred start', item.preferred_start_date && formatDate(item.preferred_start_date)],
            ['Quote', item.quoted_amount && formatMoney(item.quoted_amount, item.currency ?? options.value?.currency)],
        ],
        'student-registrations': [
            ['Reference', item.reference],
            ['Course', item.course?.title],
            ['Intake', item.batch?.name],
            ['Preferred mode', titleCase(item.preferred_mode ?? '')],
            ['Gender', titleCase(item.gender ?? '')],
            ['Date of birth', item.date_of_birth && formatDate(item.date_of_birth)],
            ['City', item.city],
            ['Address', item.address],
            ['Education', item.education_level],
            ['Occupation', item.occupation],
            ['Heard about us', item.how_heard],
            ['Payment', optionLabel('enum:payment_status', item.payment_status)],
            ['Reviewed by', item.reviewer?.name],
        ],
    };
    return rows[key].filter(([, value]) => value);
});

const longText = computed(() => {
    const item = selected.value;
    if (!item) {
        return [];
    }
    return [
        ['Message', item.message],
        ['Project description', item.description],
        ['Goals', item.goals],
        ['Prior experience', item.prior_experience],
    ].filter(([, value]) => value);
});

onMounted(async () => {
    await loadOptions();
    await fetchItems();
    if (route.query.open) {
        open(Number(route.query.open));
    }
});
</script>

<template>
    <div class="mx-auto max-w-7xl">
        <div class="mb-6 flex items-center gap-4">
            <span class="grid size-12 place-items-center rounded-2xl bg-gradient-to-br from-brand-500 to-fuchsia-500 text-white shadow-glow">
                <Icon :name="inbox.icon" :size="22" />
            </span>
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-ink-900 dark:text-white">{{ inbox.label }}</h1>
                <p class="text-sm text-ink-500 dark:text-ink-400">{{ inbox.description }}</p>
            </div>
        </div>

        <div class="card grid min-h-[70vh] overflow-hidden lg:grid-cols-[minmax(0,400px)_1fr]">
            <!-- List -->
            <div class="flex min-w-0 flex-col border-ink-100 lg:border-r dark:border-white/5" :class="{ 'hidden lg:flex': selected }">
                <div class="space-y-3 border-b border-ink-100 p-4 dark:border-white/5">
                    <div class="relative">
                        <Icon name="search" :size="17" class="absolute top-1/2 left-3.5 -translate-y-1/2 text-ink-400" />
                        <input v-model="state.search" type="search" class="input pl-10" placeholder="Search name, email, reference…" />
                    </div>
                    <div class="scrollbar-thin -mx-1 flex gap-1 overflow-x-auto px-1 pb-1">
                        <button
                            v-for="tab in statusTabs"
                            :key="tab.value"
                            type="button"
                            class="shrink-0 rounded-lg px-3 py-1.5 text-xs font-semibold transition"
                            :class="state.status === tab.value ? 'bg-ink-900 text-white dark:bg-white dark:text-ink-900' : 'text-ink-500 hover:bg-ink-100 dark:text-ink-400 dark:hover:bg-white/5'"
                            @click="setStatus(tab.value)"
                        >
                            {{ tab.label }}
                        </button>
                    </div>
                </div>

                <ul v-if="loading && !items.length" class="space-y-1 p-2">
                    <li v-for="index in 7" :key="index" class="flex gap-3 rounded-xl p-3">
                        <div class="skeleton size-10 rounded-full" />
                        <div class="flex-1 space-y-2">
                            <div class="skeleton h-3.5 w-2/3" />
                            <div class="skeleton h-3 w-1/2" />
                        </div>
                    </li>
                </ul>

                <ul v-else-if="items.length" class="scrollbar-thin flex-1 space-y-1 overflow-y-auto p-2" :class="{ 'opacity-60': loading }">
                    <li v-for="item in items" :key="item.id">
                        <button
                            type="button"
                            class="relative flex w-full gap-3 rounded-xl p-3 text-left transition"
                            :class="selected?.id === item.id ? 'bg-brand-50 ring-1 ring-brand-200 dark:bg-brand-500/10 dark:ring-brand-500/30' : 'hover:bg-ink-50 dark:hover:bg-white/[0.03]'"
                            @click="open(item.id)"
                        >
                            <span v-if="item.status === inbox.unreadStatus" class="absolute top-1/2 left-1 size-1.5 -translate-y-1/2 rounded-full bg-brand-500" aria-label="Unread" />
                            <Avatar :name="inbox.person(item)" />
                            <div class="min-w-0 flex-1">
                                <div class="flex items-baseline justify-between gap-2">
                                    <p class="truncate text-sm text-ink-900 dark:text-white" :class="item.status === inbox.unreadStatus ? 'font-bold' : 'font-semibold'">{{ inbox.person(item) }}</p>
                                    <span class="shrink-0 text-[11px] text-ink-400">{{ timeAgo(item.created_at) }}</span>
                                </div>
                                <p class="truncate text-[13px] text-ink-600 dark:text-ink-300">{{ inbox.title(item) }}</p>
                                <div class="mt-1.5 flex items-center gap-2">
                                    <StatusBadge :value="item.status" :label="optionLabel(inbox.statusSource, item.status)" />
                                    <span v-if="item.reference" class="font-mono text-[10px] text-ink-400">{{ item.reference }}</span>
                                    <StatusBadge v-if="item.priority && item.priority !== 'normal'" :value="item.priority" :label="optionLabel('enum:priority', item.priority)" />
                                </div>
                            </div>
                        </button>
                    </li>
                </ul>

                <EmptyState v-else :icon="inbox.icon" title="Nothing here" :message="state.search || state.status ? 'No submissions match this view.' : 'New submissions from the website will land here.'" class="flex-1" />

                <div v-if="meta && meta.last_page > 1" class="border-t border-ink-100 dark:border-white/5">
                    <PaginationBar :meta="meta" @change="(page) => ((state.page = page), fetchItems())" />
                </div>
            </div>

            <!-- Detail -->
            <div class="min-w-0" :class="{ 'hidden lg:block': !selected }">
                <div v-if="detailLoading && !selected" class="space-y-4 p-8">
                    <div class="skeleton h-6 w-1/2" />
                    <div class="skeleton h-4 w-1/3" />
                    <div class="skeleton mt-8 h-32 w-full" />
                </div>

                <article v-else-if="selected" class="flex h-full flex-col">
                    <header class="border-b border-ink-100 p-6 dark:border-white/5">
                        <div class="mb-4 flex items-center justify-between gap-2">
                            <button type="button" class="btn btn-ghost btn-sm -ml-2 lg:hidden" @click="close"><Icon name="arrow-left" :size="16" /> Back</button>
                            <div class="ml-auto flex items-center gap-1">
                                <button v-if="can('submissions.delete')" type="button" class="btn-icon hover:!bg-rose-50 hover:!text-rose-600 dark:hover:!bg-rose-500/10" aria-label="Delete" title="Delete" @click="remove">
                                    <Icon name="trash" :size="18" />
                                </button>
                                <button type="button" class="btn-icon hidden lg:inline-flex" aria-label="Close" @click="close"><Icon name="x" :size="18" /></button>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-start gap-4">
                            <Avatar :name="inbox.person(selected)" size="lg" />
                            <div class="min-w-0 flex-1">
                                <h2 class="text-xl font-extrabold tracking-tight text-ink-900 dark:text-white">{{ inbox.title(selected) }}</h2>
                                <p class="mt-0.5 text-sm text-ink-500 dark:text-ink-400">
                                    {{ inbox.person(selected) }} · {{ formatDateTime(selected.created_at) }}
                                </p>
                                <div class="mt-3 flex flex-wrap gap-2">
                                    <a :href="`mailto:${selected.email}`" class="btn btn-secondary btn-sm"><Icon name="mail" :size="15" /> {{ selected.email }}</a>
                                    <a v-if="selected.phone" :href="`tel:${selected.phone}`" class="btn btn-secondary btn-sm"><Icon name="phone" :size="15" /> {{ selected.phone }}</a>
                                </div>
                            </div>
                            <StatusBadge :value="selected.status" :label="optionLabel(inbox.statusSource, selected.status)" />
                        </div>
                    </header>

                    <div class="grid flex-1 gap-6 p-6 xl:grid-cols-[1fr_300px]">
                        <div class="min-w-0 space-y-6">
                            <section v-for="[label, text] in longText" :key="label">
                                <h3 class="mb-2 text-xs font-bold tracking-wider text-ink-400 uppercase">{{ label }}</h3>
                                <p class="rounded-2xl bg-ink-50 p-4 text-[15px] leading-relaxed whitespace-pre-line text-ink-800 dark:bg-white/[0.03] dark:text-ink-100">{{ text }}</p>
                            </section>

                            <section v-if="details.length">
                                <h3 class="mb-2 text-xs font-bold tracking-wider text-ink-400 uppercase">Details</h3>
                                <dl class="grid gap-x-6 gap-y-3 rounded-2xl border border-ink-100 p-4 sm:grid-cols-2 dark:border-white/5">
                                    <div v-for="[label, value] in details" :key="label" class="min-w-0">
                                        <dt class="text-xs text-ink-500 dark:text-ink-400">{{ label }}</dt>
                                        <dd class="truncate text-sm font-semibold text-ink-900 dark:text-white" :class="{ 'font-mono': label === 'Reference' }">{{ value }}</dd>
                                    </div>
                                </dl>
                            </section>

                            <section v-if="selected.attachments?.length">
                                <h3 class="mb-2 text-xs font-bold tracking-wider text-ink-400 uppercase">Attachments</h3>
                                <ul class="grid gap-2 sm:grid-cols-2">
                                    <li v-for="file in selected.attachments" :key="file.id">
                                        <a
                                            :href="`/admin/api/attachments/${file.id}/download`"
                                            class="group flex items-center gap-3 rounded-xl border border-ink-200 p-3 transition hover:border-brand-300 hover:bg-brand-50/50 dark:border-white/10 dark:hover:border-brand-500/40 dark:hover:bg-brand-500/5"
                                        >
                                            <span class="grid size-10 place-items-center rounded-lg bg-ink-100 text-ink-500 dark:bg-white/5"><Icon name="paperclip" :size="18" /></span>
                                            <span class="min-w-0 flex-1">
                                                <span class="block truncate text-sm font-semibold text-ink-800 dark:text-ink-100">{{ file.original_name }}</span>
                                                <span class="text-xs text-ink-500">{{ formatBytes(file.size) }}</span>
                                            </span>
                                            <Icon name="download" :size="17" class="text-ink-400 transition group-hover:text-brand-600" />
                                        </a>
                                    </li>
                                </ul>
                            </section>
                        </div>

                        <!-- Workflow -->
                        <aside class="space-y-4">
                            <div class="rounded-2xl border border-ink-100 p-4 dark:border-white/5">
                                <h3 class="mb-4 text-xs font-bold tracking-wider text-ink-400 uppercase">Manage</h3>
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <FormField v-for="field in editableFields" :key="field.key" v-model="draft[field.key]" :field="field" :error="errors[field.key]" />
                                </div>
                                <button type="button" class="btn btn-primary mt-4 w-full" :disabled="!dirty || saving" @click="save()">
                                    <Icon :name="saving ? 'refresh' : 'check'" :size="17" :class="{ 'animate-spin': saving }" />
                                    {{ saving ? 'Saving…' : 'Save' }}
                                </button>
                            </div>

                            <div v-if="key === 'inquiries'" class="flex gap-2">
                                <button type="button" class="btn btn-secondary btn-sm flex-1" :disabled="saving" @click="quickStatus('replied')"><Icon name="check" :size="15" /> Mark replied</button>
                                <button type="button" class="btn btn-secondary btn-sm flex-1" :disabled="saving" @click="quickStatus('archived')"><Icon name="folder" :size="15" /> Archive</button>
                            </div>
                        </aside>
                    </div>
                </article>

                <EmptyState v-else :icon="inbox.icon" :title="`Select ${inbox.singular.toLowerCase() === 'inquiry' ? 'an' : 'a'} ${inbox.singular.toLowerCase()}`" message="Pick an item from the list to read it and manage its status." class="h-full" />
            </div>
        </div>
    </div>
</template>
