<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AlertBox from '../components/AlertBox.vue';
import Icon from '../components/Icon.vue';
import PasswordStrength from '../components/PasswordStrength.vue';
import StatusBadge from '../components/StatusBadge.vue';
import { api, errorMessage, validationErrors } from '../lib/api';
import { useAuth } from '../lib/auth';
import { confirm } from '../lib/confirm';
import { timeAgo } from '../lib/format';
import { toast } from '../lib/toast';

const route = useRoute();
const router = useRouter();
const { user, refresh } = useAuth();

/* ---- Profile ---------------------------------------------------------- */
const profile = reactive({ name: user.value?.name ?? '', email: user.value?.email ?? '' });
const profileErrors = ref({});
const savingProfile = ref(false);

async function saveProfile() {
    savingProfile.value = true;
    profileErrors.value = {};
    try {
        await api.put('/user/profile-information', profile);
        const emailChanged = profile.email !== user.value.email;
        await refresh();
        toast.success('Profile updated', emailChanged ? 'Check your inbox to verify your new email address.' : '');
    } catch (error) {
        profileErrors.value = validationErrors(error);
        toast.error('Could not update profile', errorMessage(error));
    } finally {
        savingProfile.value = false;
    }
}

/* ---- Password --------------------------------------------------------- */
const passwords = reactive({ current_password: '', password: '', password_confirmation: '' });
const passwordErrors = ref({});
const savingPassword = ref(false);

async function savePassword() {
    savingPassword.value = true;
    passwordErrors.value = {};
    try {
        await api.put('/user/password', passwords);
        Object.assign(passwords, { current_password: '', password: '', password_confirmation: '' });
        toast.success('Password changed', 'Other devices have been signed out.');
        loadSessions();
    } catch (error) {
        passwordErrors.value = validationErrors(error);
        toast.error('Could not change password', errorMessage(error));
    } finally {
        savingPassword.value = false;
    }
}

/* ---- Two-factor ------------------------------------------------------- */
const setup = reactive({ step: 'idle', qr: '', secret: '', code: '', error: '', busy: false }); // idle | scan | codes
const recoveryCodes = ref([]);

async function startTwoFactor() {
    setup.busy = true;
    try {
        await api.post('/user/two-factor-authentication');
        const [{ data: qr }, { data: secret }] = await Promise.all([api.get('/user/two-factor-qr-code'), api.get('/user/two-factor-secret-key')]);
        Object.assign(setup, { step: 'scan', qr: qr.svg, secret: secret.secretKey, code: '', error: '' });
    } catch (error) {
        if (error.response?.status !== 423) {
            toast.error('Could not start setup', errorMessage(error));
        }
    } finally {
        setup.busy = false;
    }
}

async function confirmTwoFactor() {
    setup.busy = true;
    setup.error = '';
    try {
        await api.post('/user/confirmed-two-factor-authentication', { code: setup.code.replace(/\s/g, '') });
        const { data } = await api.get('/user/two-factor-recovery-codes');
        recoveryCodes.value = data;
        setup.step = 'codes';
        await refresh();
        toast.success('Two-factor authentication is on');
    } catch (error) {
        setup.error = validationErrors(error).code ?? errorMessage(error);
    } finally {
        setup.busy = false;
    }
}

async function showRecoveryCodes() {
    const { data } = await api.get('/user/two-factor-recovery-codes');
    recoveryCodes.value = data;
    setup.step = 'codes';
}

async function regenerateRecoveryCodes() {
    if (!(await confirm({ title: 'Generate new recovery codes?', message: 'Your existing recovery codes will stop working.', confirmLabel: 'Generate' }))) {
        return;
    }
    await api.post('/user/two-factor-recovery-codes');
    await showRecoveryCodes();
    toast.success('New recovery codes generated');
}

async function disableTwoFactor() {
    const message = user.value.must_enable_two_factor || requiredByRole.value ? 'Your role requires two-factor authentication: you will have to set it up again before using the admin panel.' : 'Your account will be protected by your password only.';
    if (!(await confirm({ title: 'Turn off two-factor authentication?', message, confirmLabel: 'Turn off', danger: true }))) {
        return;
    }
    try {
        await api.delete('/user/two-factor-authentication');
        Object.assign(setup, { step: 'idle' });
        recoveryCodes.value = [];
        await refresh();
        toast.info('Two-factor authentication is off');
    } catch (error) {
        toast.error('Could not turn it off', errorMessage(error));
    }
}

function copyCodes() {
    navigator.clipboard?.writeText(recoveryCodes.value.join('\n'));
    toast.success('Recovery codes copied');
}

function downloadCodes() {
    const blob = new Blob([`Marvel Creative Tech Hub recovery codes for ${user.value.email}\n\n${recoveryCodes.value.join('\n')}\n`], { type: 'text/plain' });
    const link = Object.assign(document.createElement('a'), { href: URL.createObjectURL(blob), download: 'marvel-recovery-codes.txt' });
    link.click();
    URL.revokeObjectURL(link.href);
}

const requiredByRole = computed(() => ['super-admin', 'admin', 'finance-manager'].some((role) => user.value?.roles?.includes(role)));

async function finishSetup() {
    setup.step = 'idle';
    recoveryCodes.value = [];
    if (route.query.welcome || route.query.required) {
        router.replace({ name: 'dashboard' });
    }
}

/* ---- Sessions --------------------------------------------------------- */
const sessions = ref([]);
const sessionsSupported = ref(true);

async function loadSessions() {
    const { data } = await api.get('/account/sessions');
    sessions.value = data.data;
    sessionsSupported.value = data.meta.supported;
}

async function revokeSession(session) {
    try {
        await api.delete(`/account/sessions/${session.id}`);
        toast.success('Device signed out');
        loadSessions();
    } catch (error) {
        if (error.response?.status !== 423) {
            toast.error('Could not sign out that device', errorMessage(error));
        }
    }
}

async function revokeOthers() {
    try {
        await api.delete('/account/sessions');
        toast.success('Signed out of all other devices');
        loadSessions();
    } catch (error) {
        if (error.response?.status !== 423) {
            toast.error('Could not sign out other devices', errorMessage(error));
        }
    }
}

onMounted(() => {
    loadSessions();
    if (user.value?.two_factor_pending) {
        startTwoFactor();
    }
});
</script>

<template>
    <div class="mx-auto max-w-4xl space-y-6">
        <div class="flex items-center gap-4">
            <span class="grid size-12 place-items-center rounded-2xl bg-gradient-to-br from-brand-500 to-fuchsia-500 text-white shadow-glow">
                <Icon name="shield" :size="22" />
            </span>
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-ink-900 dark:text-white">Account security</h1>
                <p class="text-sm text-ink-500 dark:text-ink-400">Your profile, password, two-factor sign-in and devices.</p>
            </div>
        </div>

        <AlertBox v-if="user?.must_enable_two_factor" tone="warning">
            <strong>Two-factor authentication is required for your role.</strong> Set it up below to start using the admin panel.
        </AlertBox>
        <AlertBox v-else-if="route.query.welcome" tone="success">Welcome to the team, {{ user?.name }}! Your account is ready.</AlertBox>

        <!-- Two-factor -->
        <section class="card p-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="flex gap-4">
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl" :class="user?.two_factor_enabled ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400' : 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400'">
                        <Icon name="lock" />
                    </span>
                    <div>
                        <h2 class="flex items-center gap-2 font-bold text-ink-900 dark:text-white">
                            Two-factor authentication
                            <StatusBadge :tone="user?.two_factor_enabled ? 'success' : 'warning'" :label="user?.two_factor_enabled ? 'On' : 'Off'" />
                        </h2>
                        <p class="mt-1 max-w-lg text-sm text-ink-500 dark:text-ink-400">
                            Sign in with your password and a 6-digit code from an authenticator app such as Google Authenticator, Microsoft Authenticator or 1Password.
                        </p>
                    </div>
                </div>
                <div v-if="setup.step === 'idle'" class="flex gap-2">
                    <template v-if="user?.two_factor_enabled">
                        <button type="button" class="btn btn-secondary btn-sm" @click="showRecoveryCodes">Recovery codes</button>
                        <button type="button" class="btn btn-ghost btn-sm text-rose-600 dark:text-rose-400" @click="disableTwoFactor">Turn off</button>
                    </template>
                    <button v-else type="button" class="btn btn-primary" :disabled="setup.busy" @click="startTwoFactor">
                        <Icon name="shield" :size="17" /> Set up
                    </button>
                </div>
            </div>

            <!-- Scan + confirm -->
            <div v-if="setup.step === 'scan'" class="mt-6 grid gap-6 rounded-2xl border border-ink-100 p-5 md:grid-cols-[200px_1fr] dark:border-white/5">
                <div class="grid aspect-square place-items-center rounded-xl bg-white p-3 [&_svg]:size-full" v-html="setup.qr" />
                <form class="space-y-4" @submit.prevent="confirmTwoFactor">
                    <ol class="list-decimal space-y-1.5 pl-5 text-sm text-ink-600 dark:text-ink-300">
                        <li>Open your authenticator app and scan the QR code.</li>
                        <li>Can't scan? Enter this key manually: <code class="rounded bg-ink-100 px-1.5 py-0.5 font-mono text-xs break-all dark:bg-white/10">{{ setup.secret }}</code></li>
                        <li>Enter the 6-digit code the app shows.</li>
                    </ol>
                    <input
                        v-model="setup.code"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        maxlength="7"
                        class="input h-12 max-w-48 text-center font-mono text-xl font-bold tracking-[0.4em]"
                        :class="{ 'input-error': setup.error }"
                        placeholder="000000"
                    />
                    <p v-if="setup.error" class="text-xs font-medium text-rose-600 dark:text-rose-400">{{ setup.error }}</p>
                    <div class="flex gap-2">
                        <button type="submit" class="btn btn-primary" :disabled="setup.busy || setup.code.replace(/\s/g, '').length < 6">Confirm and turn on</button>
                        <button type="button" class="btn btn-ghost" @click="setup.step = 'idle'">Cancel</button>
                    </div>
                </form>
            </div>

            <!-- Recovery codes -->
            <div v-if="setup.step === 'codes'" class="mt-6 rounded-2xl border border-amber-200 bg-amber-50/60 p-5 dark:border-amber-500/20 dark:bg-amber-500/5">
                <p class="text-sm font-semibold text-ink-900 dark:text-white">Save your recovery codes</p>
                <p class="mt-1 text-sm text-ink-600 dark:text-ink-300">Each code works once if you lose your phone. Store them in a password manager or print them. They will not be shown again.</p>
                <div class="mt-4 grid grid-cols-2 gap-2 font-mono text-sm sm:grid-cols-4">
                    <code v-for="code in recoveryCodes" :key="code" class="rounded-lg bg-white px-2 py-1.5 text-center text-ink-800 dark:bg-ink-950 dark:text-ink-100">{{ code }}</code>
                </div>
                <div class="mt-4 flex flex-wrap gap-2">
                    <button type="button" class="btn btn-secondary btn-sm" @click="copyCodes"><Icon name="check" :size="15" /> Copy</button>
                    <button type="button" class="btn btn-secondary btn-sm" @click="downloadCodes"><Icon name="download" :size="15" /> Download</button>
                    <button type="button" class="btn btn-ghost btn-sm" @click="regenerateRecoveryCodes"><Icon name="refresh" :size="15" /> Generate new codes</button>
                    <button type="button" class="btn btn-primary btn-sm ml-auto" @click="finishSetup">I've saved them</button>
                </div>
            </div>
        </section>

        <!-- Profile -->
        <form class="card grid gap-6 p-6 md:grid-cols-[220px_1fr]" @submit.prevent="saveProfile">
            <div>
                <h2 class="font-bold text-ink-900 dark:text-white">Profile</h2>
                <p class="mt-1 text-sm text-ink-500 dark:text-ink-400">Changing your email requires verifying the new address.</p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block">
                    <span class="field-label">Name</span>
                    <input v-model="profile.name" class="input" :class="{ 'input-error': profileErrors.name }" />
                    <span v-if="profileErrors.name" class="mt-1 block text-xs text-rose-600">{{ profileErrors.name }}</span>
                </label>
                <label class="block">
                    <span class="field-label">Email</span>
                    <input v-model="profile.email" type="email" class="input" :class="{ 'input-error': profileErrors.email }" />
                    <span v-if="profileErrors.email" class="mt-1 block text-xs text-rose-600">{{ profileErrors.email }}</span>
                </label>
                <div class="flex items-center justify-between gap-3 sm:col-span-2">
                    <p class="text-xs text-ink-500">Roles: <strong class="text-ink-700 dark:text-ink-200">{{ user?.role_label ?? '—' }}</strong></p>
                    <button type="submit" class="btn btn-primary btn-sm" :disabled="savingProfile">Save profile</button>
                </div>
            </div>
        </form>

        <!-- Password -->
        <form class="card grid gap-6 p-6 md:grid-cols-[220px_1fr]" @submit.prevent="savePassword">
            <div>
                <h2 class="font-bold text-ink-900 dark:text-white">Password</h2>
                <p class="mt-1 text-sm text-ink-500 dark:text-ink-400">Changing it signs you out on every other device.</p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block sm:col-span-2">
                    <span class="field-label">Current password</span>
                    <input v-model="passwords.current_password" type="password" autocomplete="current-password" class="input" :class="{ 'input-error': passwordErrors.current_password }" />
                    <span v-if="passwordErrors.current_password" class="mt-1 block text-xs text-rose-600">{{ passwordErrors.current_password }}</span>
                </label>
                <label class="block">
                    <span class="field-label">New password</span>
                    <input v-model="passwords.password" type="password" autocomplete="new-password" class="input" :class="{ 'input-error': passwordErrors.password }" />
                    <span v-if="passwordErrors.password" class="mt-1 block text-xs text-rose-600">{{ passwordErrors.password }}</span>
                    <PasswordStrength :password="passwords.password" />
                </label>
                <label class="block">
                    <span class="field-label">Confirm new password</span>
                    <input v-model="passwords.password_confirmation" type="password" autocomplete="new-password" class="input" />
                </label>
                <div class="flex justify-end sm:col-span-2">
                    <button type="submit" class="btn btn-primary btn-sm" :disabled="savingPassword || !passwords.password">Change password</button>
                </div>
            </div>
        </form>

        <!-- Sessions -->
        <section class="card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 p-6 pb-4">
                <div>
                    <h2 class="font-bold text-ink-900 dark:text-white">Signed-in devices</h2>
                    <p class="text-sm text-ink-500 dark:text-ink-400">If you don't recognise a device, sign it out and change your password.</p>
                </div>
                <button v-if="sessions.length > 1" type="button" class="btn btn-secondary btn-sm" @click="revokeOthers">Sign out other devices</button>
            </div>
            <p v-if="!sessionsSupported" class="px-6 pb-6 text-sm text-ink-500">Device management needs the database session driver (SESSION_DRIVER=database).</p>
            <ul v-else class="divide-y divide-ink-100 dark:divide-white/5">
                <li v-for="session in sessions" :key="session.id" class="flex items-center gap-4 px-6 py-3.5">
                    <span class="grid size-10 place-items-center rounded-xl bg-ink-100 text-ink-500 dark:bg-white/5"><Icon name="globe" :size="18" /></span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold text-ink-900 dark:text-white">
                            {{ session.device }}
                            <StatusBadge v-if="session.is_current" tone="success" label="This device" class="ml-1" />
                        </p>
                        <p class="text-xs text-ink-500">{{ session.ip_address ?? 'Unknown IP' }} · active {{ timeAgo(session.last_active_at) }}</p>
                    </div>
                    <button v-if="!session.is_current" type="button" class="btn btn-ghost btn-sm text-rose-600 dark:text-rose-400" @click="revokeSession(session)">Sign out</button>
                </li>
            </ul>
        </section>
    </div>
</template>
