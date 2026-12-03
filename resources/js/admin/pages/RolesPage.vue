<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import AlertBox from '../components/AlertBox.vue';
import Icon from '../components/Icon.vue';
import StatusBadge from '../components/StatusBadge.vue';
import { api, errorMessage, validationErrors } from '../lib/api';
import { useAuth } from '../lib/auth';
import { confirm } from '../lib/confirm';
import { toast } from '../lib/toast';

const { can } = useAuth();
const canEdit = computed(() => can('roles.manage'));

const roles = ref([]);
const catalog = ref([]);
const selectedName = ref(null);
const draft = ref([]);
const saving = ref(false);
const loading = ref(true);
const newRoleLabel = ref('');
const error = ref('');

const selected = computed(() => roles.value.find((role) => role.name === selectedName.value));
const dirty = computed(() => selected.value && [...draft.value].sort().join() !== [...selected.value.permissions].sort().join());
const staffRoles = computed(() => roles.value.filter((role) => role.is_staff));
const portalRoles = computed(() => roles.value.filter((role) => !role.is_staff));

async function load(keep = null) {
    const { data } = await api.get('/roles');
    roles.value = data.data;
    catalog.value = data.meta.permissions;
    selectedName.value = keep ?? selectedName.value ?? roles.value[1]?.name ?? roles.value[0]?.name;
    loading.value = false;
}

watch(selected, (role) => {
    draft.value = role ? [...role.permissions] : [];
    error.value = '';
});

function toggle(permission) {
    draft.value = draft.value.includes(permission) ? draft.value.filter((name) => name !== permission) : [...draft.value, permission];
}

function toggleGroup(group) {
    const names = group.permissions.map((permission) => permission.name);
    const allOn = names.every((name) => draft.value.includes(name));
    draft.value = allOn ? draft.value.filter((name) => !names.includes(name)) : [...new Set([...draft.value, ...names])];
}

async function save() {
    saving.value = true;
    error.value = '';
    try {
        await api.put(`/roles/${selected.value.id}`, { permissions: draft.value });
        toast.success('Permissions saved', `${selected.value.label} updated. Affected people see the change on their next request.`);
        await load(selected.value.name);
    } catch (failure) {
        error.value = validationErrors(failure).permissions ?? errorMessage(failure);
    } finally {
        saving.value = false;
    }
}

async function createRole() {
    try {
        const { data } = await api.post('/roles', { label: newRoleLabel.value, permissions: ['admin.access', 'dashboard.view'] });
        newRoleLabel.value = '';
        toast.success('Role created', 'Choose its permissions, then save.');
        await load(data.data.name);
    } catch (failure) {
        if (failure.response?.status !== 423) {
            toast.error('Could not create the role', errorMessage(failure));
        }
    }
}

async function deleteRole() {
    if (!(await confirm({ title: `Delete the ${selected.value.label} role?`, message: 'This cannot be undone.', confirmLabel: 'Delete', danger: true }))) {
        return;
    }
    try {
        await api.delete(`/roles/${selected.value.id}`);
        toast.success('Role deleted');
        selectedName.value = null;
        await load();
    } catch (failure) {
        toast.error('Could not delete the role', errorMessage(failure));
    }
}

onMounted(() => load());
</script>

<template>
    <div class="mx-auto max-w-6xl space-y-6">
        <div class="flex items-center gap-4">
            <span class="grid size-12 place-items-center rounded-2xl bg-gradient-to-br from-brand-500 to-fuchsia-500 text-white shadow-glow">
                <Icon name="shield" :size="22" />
            </span>
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-ink-900 dark:text-white">Roles &amp; permissions</h1>
                <p class="text-sm text-ink-500 dark:text-ink-400">What each kind of account can do. Code checks permissions, so roles can be reshaped safely.</p>
            </div>
        </div>

        <AlertBox v-if="!canEdit" tone="info">You can view roles. Only people with the “Edit roles and permissions” permission (Super Admins by default) can change them.</AlertBox>

        <div v-if="loading" class="grid gap-6 lg:grid-cols-[280px_1fr]">
            <div class="skeleton h-96" />
            <div class="skeleton h-96" />
        </div>

        <div v-else class="grid items-start gap-6 lg:grid-cols-[280px_1fr]">
            <!-- Role list -->
            <aside class="card p-3">
                <template v-for="[heading, list] in [['Staff', staffRoles], ['Portal accounts', portalRoles]]" :key="heading">
                    <p class="px-3 pt-3 pb-1 text-[11px] font-bold tracking-wider text-ink-400 uppercase">{{ heading }}</p>
                    <button
                        v-for="role in list"
                        :key="role.name"
                        type="button"
                        class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left transition"
                        :class="selectedName === role.name ? 'bg-brand-50 ring-1 ring-brand-200 dark:bg-brand-500/10 dark:ring-brand-500/30' : 'hover:bg-ink-50 dark:hover:bg-white/[0.03]'"
                        @click="selectedName = role.name"
                    >
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center gap-1.5 text-sm font-semibold text-ink-900 dark:text-white">
                                {{ role.label }}
                                <Icon v-if="role.is_locked" name="lock" :size="13" class="text-ink-400" />
                            </span>
                            <span class="text-xs text-ink-500">{{ role.users_count }} {{ role.users_count === 1 ? 'person' : 'people' }} · {{ role.permissions.length }} permissions</span>
                        </span>
                    </button>
                </template>

                <form v-if="canEdit" class="mt-3 flex gap-2 border-t border-ink-100 p-2 pt-4 dark:border-white/5" @submit.prevent="createRole">
                    <input v-model="newRoleLabel" class="input py-2 text-sm" placeholder="New role name" />
                    <button type="submit" class="btn btn-secondary btn-sm h-auto shrink-0" :disabled="!newRoleLabel.trim()" aria-label="Create role"><Icon name="plus" :size="16" /></button>
                </form>
            </aside>

            <!-- Permission matrix -->
            <section v-if="selected" class="card">
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-ink-100 p-6 dark:border-white/5">
                    <div>
                        <h2 class="flex items-center gap-2 text-lg font-bold text-ink-900 dark:text-white">
                            {{ selected.label }}
                            <StatusBadge v-if="selected.is_system" tone="neutral" label="Built-in" />
                        </h2>
                        <p class="mt-1 max-w-xl text-sm text-ink-500 dark:text-ink-400">{{ selected.description ?? 'Custom role.' }}</p>
                    </div>
                    <div v-if="canEdit && !selected.is_locked" class="flex gap-2">
                        <button v-if="!selected.is_system" type="button" class="btn btn-ghost btn-sm text-rose-600 dark:text-rose-400" @click="deleteRole">Delete role</button>
                        <button type="button" class="btn btn-primary btn-sm" :disabled="!dirty || saving" @click="save">{{ saving ? 'Saving…' : 'Save changes' }}</button>
                    </div>
                </div>

                <AlertBox v-if="selected.is_locked" tone="info" class="m-6 mb-0">The Super Admin role always has every permission and cannot be changed, so the system can never be locked out.</AlertBox>
                <AlertBox v-if="error" class="m-6 mb-0">{{ error }}</AlertBox>

                <div class="divide-y divide-ink-100 dark:divide-white/5">
                    <div v-for="group in catalog" :key="group.group" class="grid gap-3 p-6 md:grid-cols-[180px_1fr]">
                        <div>
                            <p class="text-sm font-bold text-ink-900 dark:text-white">{{ group.group }}</p>
                            <button
                                v-if="canEdit && !selected.is_locked"
                                type="button"
                                class="mt-1 text-xs font-semibold text-brand-600 hover:underline dark:text-brand-300"
                                @click="toggleGroup(group)"
                            >
                                {{ group.permissions.every((permission) => draft.includes(permission.name)) ? 'Clear all' : 'Select all' }}
                            </button>
                        </div>
                        <div class="grid gap-2 sm:grid-cols-2">
                            <label
                                v-for="permission in group.permissions"
                                :key="permission.name"
                                class="flex items-start gap-3 rounded-xl border p-3 transition"
                                :class="[
                                    draft.includes(permission.name) ? 'border-brand-300 bg-brand-50/60 dark:border-brand-500/40 dark:bg-brand-500/10' : 'border-ink-200 dark:border-white/10',
                                    canEdit && !selected.is_locked ? 'cursor-pointer hover:border-brand-300' : 'cursor-default',
                                ]"
                            >
                                <input
                                    type="checkbox"
                                    class="mt-0.5 size-4 shrink-0 rounded accent-brand-500"
                                    :checked="draft.includes(permission.name)"
                                    :disabled="!canEdit || selected.is_locked"
                                    @change="toggle(permission.name)"
                                />
                                <span>
                                    <span class="block text-sm font-medium text-ink-800 dark:text-ink-100">{{ permission.label }}</span>
                                    <code class="text-[11px] text-ink-400">{{ permission.name }}</code>
                                </span>
                            </label>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>
</template>
