<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import EmptyState from '../components/EmptyState.vue';
import Icon from '../components/Icon.vue';
import StatusBadge from '../components/StatusBadge.vue';
import { api, errorMessage, validationErrors } from '../lib/api';
import { confirm } from '../lib/confirm';
import { formatDateTime, timeAgo } from '../lib/format';
import { useOptions } from '../lib/options';
import { toast } from '../lib/toast';

const { load: loadOptions, options } = useOptions();

const invitations = ref([]);
const roles = ref([]);
const loading = ref(true);
const onlyPending = ref(true);

const showForm = ref(false);
const form = reactive({ email: '', roles: [], department_id: null });
const errors = ref({});
const sending = ref(false);

const assignableRoles = computed(() => roles.value.filter((role) => role.assignable));
const statusTones = { pending: 'brand', accepted: 'success', expired: 'neutral', revoked: 'danger' };

async function load() {
    loading.value = true;
    try {
        const [{ data: list }, { data: roleData }] = await Promise.all([
            api.get('/invitations', { params: { status: onlyPending.value ? 'pending' : undefined } }),
            roles.value.length ? Promise.resolve({ data: { data: roles.value } }) : api.get('/roles'),
        ]);
        invitations.value = list.data;
        roles.value = roleData.data;
    } catch (error) {
        toast.error('Could not load invitations', errorMessage(error));
    } finally {
        loading.value = false;
    }
}

function toggleRole(name) {
    form.roles = form.roles.includes(name) ? form.roles.filter((role) => role !== name) : [...form.roles, name];
}

async function send() {
    sending.value = true;
    errors.value = {};
    try {
        await api.post('/invitations', form);
        toast.success('Invitation sent', `${form.email} will receive a one-time link by email.`);
        Object.assign(form, { email: '', roles: [], department_id: null });
        showForm.value = false;
        load();
    } catch (error) {
        errors.value = validationErrors(error);
        if (error.response?.status !== 423) {
            toast.error('Could not send the invitation', errorMessage(error));
        }
    } finally {
        sending.value = false;
    }
}

async function resend(invitation) {
    try {
        await api.post(`/invitations/${invitation.id}/resend`);
        toast.success('Invitation re-sent', 'The previous link no longer works.');
        load();
    } catch (error) {
        toast.error('Could not resend', errorMessage(error));
    }
}

async function revoke(invitation) {
    if (!(await confirm({ title: 'Revoke this invitation?', message: `The link sent to ${invitation.email} will stop working.`, confirmLabel: 'Revoke', danger: true }))) {
        return;
    }
    try {
        await api.delete(`/invitations/${invitation.id}`);
        toast.success('Invitation revoked');
        load();
    } catch (error) {
        toast.error('Could not revoke', errorMessage(error));
    }
}

onMounted(async () => {
    await loadOptions();
    load();
});
</script>

<template>
    <div class="mx-auto max-w-5xl space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="flex items-center gap-4">
                <span class="grid size-12 place-items-center rounded-2xl bg-gradient-to-br from-brand-500 to-fuchsia-500 text-white shadow-glow">
                    <Icon name="mail" :size="22" />
                </span>
                <div>
                    <h1 class="text-2xl font-extrabold tracking-tight text-ink-900 dark:text-white">Invitations</h1>
                    <p class="text-sm text-ink-500 dark:text-ink-400">New accounts are created only by invitation. Invitees choose their own password.</p>
                </div>
            </div>
            <button type="button" class="btn btn-primary" @click="showForm = !showForm">
                <Icon :name="showForm ? 'x' : 'plus'" :size="18" /> {{ showForm ? 'Close' : 'Invite someone' }}
            </button>
        </div>

        <Transition name="pop">
            <form v-if="showForm" class="card space-y-5 p-6" novalidate @submit.prevent="send">
                <div class="grid gap-5 sm:grid-cols-2">
                    <label class="block">
                        <span class="field-label">Email address</span>
                        <input v-model="form.email" type="email" class="input" :class="{ 'input-error': errors.email }" placeholder="name@company.com" autofocus />
                        <span v-if="errors.email" class="mt-1 block text-xs text-rose-600">{{ errors.email }}</span>
                    </label>
                    <label class="block">
                        <span class="field-label">Department (optional)</span>
                        <select v-model="form.department_id" class="input">
                            <option :value="null">— None —</option>
                            <option v-for="department in options?.departments ?? []" :key="department.id" :value="department.id">{{ department.name }}</option>
                        </select>
                    </label>
                </div>

                <div>
                    <span class="field-label">Roles</span>
                    <div class="grid gap-2 sm:grid-cols-2">
                        <button
                            v-for="role in assignableRoles"
                            :key="role.name"
                            type="button"
                            class="flex items-start gap-3 rounded-xl border p-3 text-left transition"
                            :class="form.roles.includes(role.name) ? 'border-brand-500 bg-brand-50 ring-2 ring-brand-500/20 dark:bg-brand-500/10' : 'border-ink-200 hover:border-brand-300 dark:border-white/10'"
                            :aria-pressed="form.roles.includes(role.name)"
                            @click="toggleRole(role.name)"
                        >
                            <span class="mt-0.5 grid size-5 shrink-0 place-items-center rounded-md border" :class="form.roles.includes(role.name) ? 'border-brand-500 bg-brand-500 text-white' : 'border-ink-300 dark:border-white/20'">
                                <Icon v-if="form.roles.includes(role.name)" name="check" :size="13" :stroke-width="3" />
                            </span>
                            <span>
                                <span class="block text-sm font-semibold text-ink-900 dark:text-white">{{ role.label }}</span>
                                <span class="block text-xs text-ink-500 dark:text-ink-400">{{ role.description ?? `${role.permissions.length} permissions` }}</span>
                            </span>
                        </button>
                    </div>
                    <p v-if="errors.roles" class="mt-1.5 text-xs text-rose-600">{{ errors.roles }}</p>
                </div>

                <div class="flex items-center justify-between gap-3 border-t border-ink-100 pt-4 dark:border-white/5">
                    <p class="text-xs text-ink-500">The link expires in {{ options?.invitation_expiry_hours ?? 72 }} hours and works once. You'll be asked to confirm your password.</p>
                    <button type="submit" class="btn btn-primary" :disabled="sending || !form.email || !form.roles.length">
                        <Icon :name="sending ? 'refresh' : 'mail'" :size="17" :class="{ 'animate-spin': sending }" /> Send invitation
                    </button>
                </div>
            </form>
        </Transition>

        <div class="card overflow-hidden">
            <div class="flex items-center justify-between border-b border-ink-100 px-5 py-3 dark:border-white/5">
                <div class="flex gap-1">
                    <button
                        v-for="tab in [{ value: true, label: 'Pending' }, { value: false, label: 'All' }]"
                        :key="tab.label"
                        type="button"
                        class="rounded-lg px-3 py-1.5 text-xs font-semibold transition"
                        :class="onlyPending === tab.value ? 'bg-ink-900 text-white dark:bg-white dark:text-ink-900' : 'text-ink-500 hover:bg-ink-100 dark:hover:bg-white/5'"
                        @click="(onlyPending = tab.value), load()"
                    >
                        {{ tab.label }}
                    </button>
                </div>
            </div>

            <ul v-if="loading" class="space-y-3 p-5">
                <li v-for="index in 3" :key="index" class="skeleton h-12 w-full" />
            </ul>
            <ul v-else-if="invitations.length" class="divide-y divide-ink-100 dark:divide-white/5">
                <li v-for="invitation in invitations" :key="invitation.id" class="flex flex-wrap items-center gap-4 px-5 py-4">
                    <span class="grid size-10 place-items-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-300"><Icon name="mail" :size="18" /></span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-ink-900 dark:text-white">{{ invitation.email }}</p>
                        <p class="text-xs text-ink-500 dark:text-ink-400">
                            {{ invitation.role_label }} · invited {{ timeAgo(invitation.created_at) }}<template v-if="invitation.invited_by"> by {{ invitation.invited_by }}</template>
                            <template v-if="invitation.status === 'pending'"> · expires {{ formatDateTime(invitation.expires_at) }}</template>
                        </p>
                    </div>
                    <StatusBadge :tone="statusTones[invitation.status]" :label="invitation.status[0].toUpperCase() + invitation.status.slice(1)" />
                    <div v-if="invitation.status !== 'accepted'" class="flex gap-1">
                        <button type="button" class="btn btn-ghost btn-sm" @click="resend(invitation)"><Icon name="refresh" :size="15" /> Resend</button>
                        <button v-if="invitation.status === 'pending'" type="button" class="btn btn-ghost btn-sm text-rose-600 dark:text-rose-400" @click="revoke(invitation)">Revoke</button>
                    </div>
                </li>
            </ul>
            <EmptyState v-else icon="mail" :title="onlyPending ? 'No pending invitations' : 'No invitations yet'" message="Invite colleagues to give them access to the admin panel." />
        </div>
    </div>
</template>
