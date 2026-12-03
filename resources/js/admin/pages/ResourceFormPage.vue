<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { onBeforeRouteLeave, useRoute, useRouter } from 'vue-router';
import FormField from '../components/FormField.vue';
import Icon from '../components/Icon.vue';
import StatusBadge from '../components/StatusBadge.vue';
import { api, errorMessage, validationErrors } from '../lib/api';
import { confirm } from '../lib/confirm';
import { formatDate, formatDateTime } from '../lib/format';
import { useOptions } from '../lib/options';
import { toast } from '../lib/toast';
import { resources } from '../resources';

const route = useRoute();
const router = useRouter();
const { load: loadOptions, refresh: refreshOptions, options, label: optionLabel } = useOptions();

const key = route.params.resource;
const resource = resources[key];
const id = route.params.id ? Number(route.params.id) : null;
const isEdit = id !== null;

const form = ref({});
const record = ref(null);
const errors = ref({});
const loading = ref(isEdit);
const saving = ref(false);
const snapshot = ref('');
const related = ref([]);

const SEO_KEYS = ['slug', 'meta_title', 'meta_description'];

/** Every field key the form edits (sent to the API on save). */
const fieldKeys = computed(() => {
    const keys = [...resource.form.main, ...resource.form.side].flatMap((section) => section.fields.map((field) => field.key));
    return resource.seo ? [...keys, ...SEO_KEYS] : keys;
});

const dirty = computed(() => !loading.value && JSON.stringify(form.value) !== snapshot.value);
const title = computed(() => form.value[resource.titleKey] || (isEdit ? `${resource.singular} #${id}` : `New ${resource.singular.toLowerCase()}`));

function markClean() {
    snapshot.value = JSON.stringify(form.value);
}

function initialValues() {
    const values = { ...structuredClone(resource.defaults ?? {}) };

    // Fields that default to an app setting, e.g. currency.
    [...resource.form.main, ...resource.form.side]
        .flatMap((section) => section.fields)
        .filter((field) => field.defaultFrom && values[field.key] === undefined)
        .forEach((field) => (values[field.key] = options.value?.[field.defaultFrom] ?? null));

    // Prefill from the URL, e.g. ?course_id=3 when adding an intake from a course.
    Object.entries(route.query).forEach(([field, value]) => {
        if (fieldKeys.value.includes(field)) {
            values[field] = /^\d+$/.test(value) ? Number(value) : value;
        }
    });

    return values;
}

async function load() {
    await loadOptions();

    if (!isEdit) {
        form.value = initialValues();
        markClean();
        return;
    }

    try {
        const { data } = await api.get(`/${resource.endpoint}/${id}`);
        record.value = data.data;
        form.value = resource.load ? resource.load(data.data) : { ...data.data };
        markClean();
        loadRelated();
    } catch (error) {
        toast.error(`Could not load this ${resource.singular.toLowerCase()}`, errorMessage(error));
        router.replace({ name: 'resource.index', params: { resource: key } });
    } finally {
        loading.value = false;
    }
}

async function loadRelated() {
    if (!resource.related) {
        return;
    }
    const target = resources[resource.related.resource];
    const { data } = await api.get(`/${target.endpoint}`, { params: { filter: { [resource.related.foreignKey]: id }, per_page: 50, sort: '-starts_on' } });
    related.value = data.data;
}

async function save() {
    if (saving.value) {
        return;
    }

    saving.value = true;
    errors.value = {};
    const payload = Object.fromEntries(fieldKeys.value.filter((field) => field in form.value).map((field) => [field, form.value[field]]));

    try {
        const { data } = isEdit ? await api.put(`/${resource.endpoint}/${id}`, payload) : await api.post(`/${resource.endpoint}`, payload);

        form.value = resource.load ? resource.load(data.data) : { ...data.data };
        record.value = data.data;
        markClean();
        refreshOptions();
        toast.success(isEdit ? 'Changes saved' : `${resource.singular} created`, form.value[resource.titleKey]);

        if (!isEdit) {
            router.replace({ name: 'resource.edit', params: { resource: key, id: data.data.id } });
        }
    } catch (error) {
        errors.value = validationErrors(error);
        toast.error(isEdit ? 'Could not save changes' : `Could not create ${resource.singular.toLowerCase()}`, errorMessage(error));
        requestAnimationFrame(() => document.querySelector('.input-error')?.scrollIntoView({ behavior: 'smooth', block: 'center' }));
    } finally {
        saving.value = false;
    }
}

async function remove() {
    const confirmed = await confirm({
        title: `Delete this ${resource.singular.toLowerCase()}?`,
        message: `“${title.value}” will be removed from the website.`,
        confirmLabel: 'Delete',
        danger: true,
    });

    if (!confirmed) {
        return;
    }

    try {
        await api.delete(`/${resource.endpoint}/${id}`);
        markClean();
        toast.success(`${resource.singular} deleted`, title.value);
        router.push({ name: 'resource.index', params: { resource: key } });
    } catch (error) {
        toast.error('Delete failed', errorMessage(error));
    }
}

/* --- Extra record actions (e.g. send a password reset) ------------------ */
const visibleActions = computed(() => (isEdit && record.value ? (resource.actions ?? []).filter((action) => !action.when || action.when(record.value)) : []));

async function runAction(action) {
    if (action.confirm && !(await confirm(action.confirm))) {
        return;
    }

    try {
        await api[action.method](action.path(id));
        toast.success(action.success ?? 'Done');
        const { data } = await api.get(`/${resource.endpoint}/${id}`);
        record.value = data.data;
    } catch (error) {
        if (error.response?.status !== 423) {
            toast.error(`Could not ${action.label.toLowerCase()}`, errorMessage(error));
        }
    }
}

/* --- SEO preview ------------------------------------------------------- */
const seoTitle = computed(() => form.value.meta_title || form.value[resource.seo?.titleFrom] || 'Page title');
const seoDescription = computed(() => {
    const fallback = String(form.value[resource.seo?.descriptionFrom] ?? '').replace(/<[^>]+>/g, '');
    return (form.value.meta_description || fallback || 'Add a summary to control how this page appears in search results.').slice(0, 170);
});
const seoSlug = computed(
    () =>
        form.value.slug ||
        String(form.value[resource.seo?.titleFrom] ?? '')
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-|-$/g, '') ||
        'your-page',
);

/* --- Unsaved-changes protection and keyboard shortcut --------------------- */
onBeforeRouteLeave(async () => {
    if (!dirty.value) {
        return true;
    }
    return confirm({ title: 'Discard unsaved changes?', message: 'You have edits that have not been saved yet.', confirmLabel: 'Discard', danger: true });
});

function onBeforeUnload(event) {
    if (dirty.value) {
        event.preventDefault();
    }
}

function onKeydown(event) {
    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 's') {
        event.preventDefault();
        save();
    }
}

onMounted(() => {
    load();
    window.addEventListener('beforeunload', onBeforeUnload);
    window.addEventListener('keydown', onKeydown);
});
onBeforeUnmount(() => {
    window.removeEventListener('beforeunload', onBeforeUnload);
    window.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <form class="mx-auto max-w-7xl pb-24" novalidate @submit.prevent="save">
        <!-- Header -->
        <div class="mb-6 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <div class="flex min-w-0 items-center gap-3">
                <RouterLink :to="{ name: 'resource.index', params: { resource: key } }" class="btn-icon shrink-0 border border-ink-200 bg-white dark:border-white/10 dark:bg-white/5" aria-label="Back to list">
                    <Icon name="arrow-left" :size="18" />
                </RouterLink>
                <div class="min-w-0">
                    <p class="text-xs font-semibold tracking-wide text-brand-600 uppercase dark:text-brand-300">{{ isEdit ? `Edit ${resource.singular.toLowerCase()}` : 'Create' }}</p>
                    <h1 class="truncate text-2xl font-extrabold tracking-tight text-ink-900 dark:text-white">
                        <span v-if="loading" class="skeleton inline-block h-7 w-64 align-middle" />
                        <template v-else>{{ title }}</template>
                    </h1>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <span v-if="dirty" class="mr-1 hidden items-center gap-1.5 text-xs font-semibold text-amber-600 sm:inline-flex dark:text-amber-400">
                    <span class="size-1.5 animate-pulse rounded-full bg-amber-500" /> Unsaved changes
                </span>
                <span v-else-if="record?.updated_at" class="mr-1 hidden text-xs text-ink-400 sm:inline">Saved {{ formatDateTime(record.updated_at) }}</span>
                <button v-for="action in visibleActions" :key="action.label" type="button" class="btn btn-secondary" @click="runAction(action)">
                    <Icon :name="action.icon" :size="17" /> {{ action.label }}
                </button>
                <button v-if="isEdit" type="button" class="btn btn-ghost text-rose-600 dark:text-rose-400" @click="remove">
                    <Icon name="trash" :size="17" /> Delete
                </button>
                <button type="submit" class="btn btn-primary min-w-32" :disabled="saving || loading || (isEdit && !dirty)">
                    <Icon :name="saving ? 'refresh' : 'save'" :size="17" :class="{ 'animate-spin': saving }" />
                    {{ saving ? 'Saving…' : isEdit ? 'Save changes' : `Create ${resource.singular.toLowerCase()}` }}
                </button>
            </div>
        </div>

        <div v-if="loading" class="grid gap-6 lg:grid-cols-3">
            <div class="card space-y-5 p-6 lg:col-span-2">
                <div v-for="index in 5" :key="index" class="space-y-2">
                    <div class="skeleton h-3 w-24" />
                    <div class="skeleton h-10 w-full" />
                </div>
            </div>
            <div class="card space-y-5 p-6">
                <div v-for="index in 3" :key="index" class="skeleton h-10 w-full" />
            </div>
        </div>

        <div v-else class="grid items-start gap-6 lg:grid-cols-3">
            <!-- Main column -->
            <div class="space-y-6 lg:col-span-2">
                <section v-for="section in resource.form.main" :key="section.title" class="card animate-fade-up p-6">
                    <h2 class="mb-5 text-sm font-bold text-ink-900 dark:text-white">{{ section.title }}</h2>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <FormField v-for="field in section.fields" :key="field.key" v-model="form[field.key]" :field="field" :error="errors[field.key]" :errors="errors" />
                    </div>
                </section>

                <!-- SEO -->
                <section v-if="resource.seo" class="card animate-fade-up p-6">
                    <div class="mb-5 flex items-center justify-between">
                        <h2 class="text-sm font-bold text-ink-900 dark:text-white">Search engine listing</h2>
                        <span class="inline-flex items-center gap-1.5 text-xs font-medium text-ink-400"><Icon name="globe" :size="14" /> Live preview</span>
                    </div>
                    <div class="mb-6 rounded-2xl border border-ink-100 bg-ink-50/50 p-5 dark:border-white/5 dark:bg-white/[0.02]">
                        <p class="truncate text-xs text-ink-500 dark:text-ink-400">marvelhub.com › {{ resource.seo.path }} › {{ seoSlug }}</p>
                        <p class="mt-1 truncate text-lg font-medium text-[#1a0dab] dark:text-[#8ab4f8]">{{ seoTitle }}</p>
                        <p class="mt-1 line-clamp-2 text-sm text-ink-600 dark:text-ink-300">{{ seoDescription }}</p>
                    </div>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <FormField
                            v-model="form.slug"
                            :field="{ key: 'slug', label: 'URL slug', type: 'text', placeholder: seoSlug, help: 'Leave blank to generate it from the title.' }"
                            :error="errors.slug"
                        />
                        <FormField v-model="form.meta_title" :field="{ key: 'meta_title', label: 'Meta title', type: 'text', maxlength: 70, placeholder: seoTitle }" :error="errors.meta_title" />
                        <FormField
                            v-model="form.meta_description"
                            :field="{ key: 'meta_description', label: 'Meta description', type: 'textarea', rows: 3, maxlength: 170, help: 'About 150–160 characters works best.' }"
                            :error="errors.meta_description"
                        />
                    </div>
                </section>

                <!-- Related records (e.g. a course's intakes) -->
                <section v-if="resource.related && isEdit" class="card animate-fade-up overflow-hidden">
                    <div class="flex items-center justify-between p-6 pb-4">
                        <div>
                            <h2 class="text-sm font-bold text-ink-900 dark:text-white">{{ resource.related.title }}</h2>
                            <p class="text-xs text-ink-500 dark:text-ink-400">{{ resource.related.description }}</p>
                        </div>
                        <RouterLink
                            :to="{ name: 'resource.create', params: { resource: resource.related.resource }, query: { [resource.related.foreignKey]: id } }"
                            class="btn btn-secondary btn-sm"
                        >
                            <Icon name="plus" :size="15" /> Add
                        </RouterLink>
                    </div>
                    <ul v-if="related.length" class="divide-y divide-ink-100 dark:divide-white/5">
                        <li v-for="item in related" :key="item.id">
                            <RouterLink
                                :to="{ name: 'resource.edit', params: { resource: resource.related.resource, id: item.id } }"
                                class="flex items-center gap-4 px-6 py-3 transition hover:bg-ink-50/70 dark:hover:bg-white/[0.02]"
                            >
                                <span class="grid size-10 place-items-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-300">
                                    <Icon name="calendar" :size="18" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold text-ink-900 dark:text-white">{{ item.name }}</p>
                                    <p class="text-xs text-ink-500 dark:text-ink-400">
                                        Starts {{ formatDate(item.starts_on) }} · {{ item.registrations_count }} / {{ item.capacity ?? '∞' }} registered
                                    </p>
                                </div>
                                <StatusBadge :value="item.status" :label="optionLabel('enum:batch_status', item.status)" />
                            </RouterLink>
                        </li>
                    </ul>
                    <p v-else class="px-6 pb-6 text-sm text-ink-500 dark:text-ink-400">No intakes scheduled yet.</p>
                </section>
            </div>

            <!-- Side column -->
            <aside class="space-y-6 lg:sticky lg:top-24">
                <section v-for="section in resource.form.side" :key="section.title" class="card animate-fade-up p-6">
                    <h2 class="mb-5 text-sm font-bold text-ink-900 dark:text-white">{{ section.title }}</h2>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <FormField v-for="field in section.fields" :key="field.key" v-model="form[field.key]" :field="field" :error="errors[field.key]" :errors="errors" />
                    </div>
                </section>

                <section v-if="record" class="card p-6 text-xs text-ink-500 dark:text-ink-400">
                    <dl class="space-y-2">
                        <div class="flex justify-between"><dt>Created</dt><dd class="font-medium text-ink-700 dark:text-ink-200">{{ formatDateTime(record.created_at) }}</dd></div>
                        <div class="flex justify-between"><dt>Last updated</dt><dd class="font-medium text-ink-700 dark:text-ink-200">{{ formatDateTime(record.updated_at) }}</dd></div>
                        <div v-if="record.author" class="flex justify-between"><dt>Author</dt><dd class="font-medium text-ink-700 dark:text-ink-200">{{ record.author.name }}</dd></div>
                    </dl>
                </section>
            </aside>
        </div>

        <!-- Floating save bar (appears when there are unsaved edits) -->
        <Transition name="pop">
            <div v-if="dirty" class="fixed inset-x-4 bottom-5 z-30 mx-auto flex max-w-lg items-center gap-3 rounded-2xl bg-ink-950/95 p-2.5 pl-5 text-white shadow-lift backdrop-blur lg:left-72">
                <Icon name="info" :size="18" class="text-brand-300" />
                <p class="flex-1 text-sm font-medium">You have unsaved changes</p>
                <kbd class="hidden rounded-md border border-white/15 px-1.5 py-0.5 font-mono text-[10px] text-white/60 sm:inline">⌘ S</kbd>
                <button type="submit" class="btn btn-primary btn-sm h-9" :disabled="saving">{{ saving ? 'Saving…' : 'Save' }}</button>
            </div>
        </Transition>
    </form>
</template>
