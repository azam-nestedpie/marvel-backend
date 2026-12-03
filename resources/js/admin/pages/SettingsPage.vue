<script setup>
import { computed, onMounted, ref } from 'vue';
import FormField from '../components/FormField.vue';
import Icon from '../components/Icon.vue';
import { api, errorMessage, validationErrors } from '../lib/api';
import { toast } from '../lib/toast';

const settings = ref([]);
const values = ref({});
const snapshot = ref('');
const errors = ref({});
const loading = ref(true);
const saving = ref(false);

const groupMeta = {
    contact: { title: 'Contact details', description: 'Shown in the website footer and contact page.', icon: 'phone' },
    social: { title: 'Social media', description: 'Links to the company’s social profiles.', icon: 'globe' },
    seo: { title: 'Search defaults', description: 'Used when a page has no title or description of its own.', icon: 'search' },
    notifications: { title: 'Notifications', description: 'Where form submission alerts are sent.', icon: 'mail' },
};

const groups = computed(() =>
    Object.entries(groupMeta)
        .map(([group, meta]) => ({ group, ...meta, settings: settings.value.filter((setting) => setting.group === group) }))
        .filter((group) => group.settings.length),
);

const dirty = computed(() => JSON.stringify(values.value) !== snapshot.value);

function apply(data) {
    settings.value = data;
    values.value = Object.fromEntries(data.map((setting) => [setting.key, setting.value ?? '']));
    snapshot.value = JSON.stringify(values.value);
}

async function load() {
    try {
        const { data } = await api.get('/settings');
        apply(data.data);
    } catch (error) {
        toast.error('Could not load settings', errorMessage(error));
    } finally {
        loading.value = false;
    }
}

/** The API expects nested groups: { contact: { email: … } }. */
function nested() {
    const payload = {};
    for (const [key, value] of Object.entries(values.value)) {
        const [group, name] = key.split('.');
        payload[group] ??= {};
        payload[group][name] = value === '' ? null : value;
    }
    return payload;
}

async function save() {
    saving.value = true;
    errors.value = {};
    try {
        const { data } = await api.put('/settings', { settings: nested() });
        apply(data.data);
        toast.success('Settings saved', 'The website will use the new values right away.');
    } catch (error) {
        errors.value = Object.fromEntries(Object.entries(validationErrors(error)).map(([field, message]) => [field.replace(/^settings\./, ''), message]));
        toast.error('Could not save settings', errorMessage(error));
    } finally {
        saving.value = false;
    }
}

function fieldFor(setting) {
    return { key: setting.key, label: setting.label, type: setting.type === 'string' ? 'text' : setting.type === 'text' ? 'textarea' : setting.type, rows: 3 };
}

onMounted(load);
</script>

<template>
    <form class="mx-auto max-w-4xl space-y-6" novalidate @submit.prevent="save">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="flex items-center gap-4">
                <span class="grid size-12 place-items-center rounded-2xl bg-gradient-to-br from-brand-500 to-fuchsia-500 text-white shadow-glow">
                    <Icon name="cog" :size="22" />
                </span>
                <div>
                    <h1 class="text-2xl font-extrabold tracking-tight text-ink-900 dark:text-white">Settings</h1>
                    <p class="text-sm text-ink-500 dark:text-ink-400">Company details used across the website.</p>
                </div>
            </div>
            <button type="submit" class="btn btn-primary" :disabled="!dirty || saving">
                <Icon :name="saving ? 'refresh' : 'save'" :size="17" :class="{ 'animate-spin': saving }" />
                {{ saving ? 'Saving…' : 'Save settings' }}
            </button>
        </div>

        <template v-if="loading">
            <div v-for="index in 3" :key="index" class="card space-y-4 p-6">
                <div class="skeleton h-4 w-40" />
                <div class="skeleton h-10 w-full" />
                <div class="skeleton h-10 w-full" />
            </div>
        </template>

        <section v-for="group in groups" v-else :key="group.group" class="card grid animate-fade-up gap-6 p-6 md:grid-cols-[220px_1fr]">
            <div>
                <span class="mb-3 grid size-10 place-items-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-300">
                    <Icon :name="group.icon" :size="19" />
                </span>
                <h2 class="text-sm font-bold text-ink-900 dark:text-white">{{ group.title }}</h2>
                <p class="mt-1 text-xs leading-relaxed text-ink-500 dark:text-ink-400">{{ group.description }}</p>
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <FormField v-for="setting in group.settings" :key="setting.key" v-model="values[setting.key]" :field="fieldFor(setting)" :error="errors[setting.key]" />
            </div>
        </section>
    </form>
</template>
