<script setup>
import { nextTick, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AlertBox from '../components/AlertBox.vue';
import AuthLayout from '../components/AuthLayout.vue';
import Icon from '../components/Icon.vue';
import { errorMessage, validationErrors } from '../lib/api';
import { useAuth } from '../lib/auth';

const router = useRouter();
const route = useRoute();
const { login, completeTwoFactor, logout } = useAuth();

const step = ref('credentials'); // credentials | two-factor
const useRecovery = ref(false);
const form = reactive({ email: '', password: '', remember: true });
const challenge = reactive({ code: '', recovery_code: '' });
const errors = ref({});
const message = ref('');
const submitting = ref(false);
const showPassword = ref(false);
const codeInput = ref(null);

function destination() {
    const redirect = route.query.redirect;
    return typeof redirect === 'string' && redirect.startsWith('/') && !redirect.startsWith('//') ? redirect : { name: 'dashboard' };
}

async function finish(user) {
    // Signed in, but this account (e.g. a client or student) has no admin access.
    if (!user?.can_access_admin) {
        await logout();
        step.value = 'credentials';
        message.value = 'This account does not have access to the admin panel.';
        return;
    }

    router.replace(destination());
}

async function submitCredentials() {
    submitting.value = true;
    errors.value = {};
    message.value = '';

    try {
        const result = await login(form);

        if (result.twoFactor) {
            step.value = 'two-factor';
            await nextTick();
            codeInput.value?.focus();
            return;
        }

        await finish(result.user);
    } catch (error) {
        errors.value = validationErrors(error);
        message.value = Object.keys(errors.value).length ? '' : errorMessage(error);
    } finally {
        submitting.value = false;
    }
}

async function submitChallenge() {
    submitting.value = true;
    errors.value = {};
    message.value = '';

    try {
        await finish(await completeTwoFactor(useRecovery.value ? { recovery_code: challenge.recovery_code.trim() } : { code: challenge.code.replace(/\s/g, '') }));
    } catch (error) {
        errors.value = validationErrors(error);
        message.value = error.response?.status === 422 ? 'That code is not valid. Try again.' : errorMessage(error);
        challenge.code = '';
    } finally {
        submitting.value = false;
    }
}

function backToCredentials() {
    step.value = 'credentials';
    challenge.code = '';
    challenge.recovery_code = '';
    message.value = '';
}
</script>

<template>
    <AuthLayout
        :title="step === 'credentials' ? 'Welcome back' : 'Two-factor check'"
        :subtitle="
            step === 'credentials'
                ? 'Sign in with your staff account to continue.'
                : useRecovery
                  ? 'Enter one of your emergency recovery codes.'
                  : 'Enter the 6-digit code from your authenticator app.'
        "
    >
        <AlertBox v-if="message" class="mb-6">{{ message }}</AlertBox>
        <AlertBox v-else-if="route.query.reset === '1'" tone="success" class="mb-6">Your password has been reset. Sign in with your new password.</AlertBox>

        <!-- Step 1: email + password -->
        <form v-if="step === 'credentials'" class="space-y-5" novalidate @submit.prevent="submitCredentials">
            <div>
                <label for="email" class="field-label">Email address</label>
                <div class="relative">
                    <Icon name="mail" :size="18" class="absolute top-1/2 left-3.5 -translate-y-1/2 text-ink-400" />
                    <input
                        id="email"
                        v-model="form.email"
                        type="email"
                        autocomplete="username"
                        required
                        autofocus
                        class="input h-12 pl-11"
                        :class="{ 'input-error': errors.email }"
                        placeholder="you@company.com"
                    />
                </div>
                <p v-if="errors.email" class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ errors.email }}</p>
            </div>

            <div>
                <label for="password" class="field-label">
                    Password
                    <RouterLink :to="{ name: 'forgot-password' }" class="text-xs font-semibold text-brand-600 hover:underline dark:text-brand-300">Forgot password?</RouterLink>
                </label>
                <div class="relative">
                    <Icon name="lock" :size="18" class="absolute top-1/2 left-3.5 -translate-y-1/2 text-ink-400" />
                    <input
                        id="password"
                        v-model="form.password"
                        :type="showPassword ? 'text' : 'password'"
                        autocomplete="current-password"
                        required
                        class="input h-12 pr-11 pl-11"
                        :class="{ 'input-error': errors.password }"
                        placeholder="••••••••••"
                    />
                    <button
                        type="button"
                        class="btn-icon absolute top-1/2 right-1.5 size-9 -translate-y-1/2"
                        :aria-label="showPassword ? 'Hide password' : 'Show password'"
                        @click="showPassword = !showPassword"
                    >
                        <Icon :name="showPassword ? 'eye-off' : 'eye'" :size="18" />
                    </button>
                </div>
                <p v-if="errors.password" class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ errors.password }}</p>
            </div>

            <label class="flex items-center gap-2.5 text-sm text-ink-600 select-none dark:text-ink-300">
                <input v-model="form.remember" type="checkbox" class="size-4 rounded border-ink-300 accent-brand-500" />
                Keep me signed in on this device
            </label>

            <button type="submit" class="btn btn-primary h-12 w-full text-[15px]" :disabled="submitting">
                <Icon v-if="submitting" name="refresh" :size="18" class="animate-spin" />
                {{ submitting ? 'Signing in…' : 'Sign in' }}
                <Icon v-if="!submitting" name="arrow-right" :size="18" />
            </button>
        </form>

        <!-- Step 2: two-factor challenge -->
        <form v-else class="space-y-5" novalidate @submit.prevent="submitChallenge">
            <div v-if="!useRecovery">
                <label for="code" class="field-label">Authentication code</label>
                <input
                    id="code"
                    ref="codeInput"
                    v-model="challenge.code"
                    inputmode="numeric"
                    autocomplete="one-time-code"
                    maxlength="7"
                    class="input h-14 text-center font-mono text-2xl font-bold tracking-[0.5em]"
                    placeholder="000000"
                />
            </div>
            <div v-else>
                <label for="recovery" class="field-label">Recovery code</label>
                <input id="recovery" v-model="challenge.recovery_code" autocomplete="off" class="input h-12 font-mono" placeholder="xxxxxxxxxx-xxxxxxxxxx" />
            </div>

            <button type="submit" class="btn btn-primary h-12 w-full text-[15px]" :disabled="submitting || (useRecovery ? !challenge.recovery_code : challenge.code.replace(/\s/g, '').length < 6)">
                <Icon :name="submitting ? 'refresh' : 'shield'" :size="18" :class="{ 'animate-spin': submitting }" />
                {{ submitting ? 'Verifying…' : 'Verify and sign in' }}
            </button>

            <div class="flex items-center justify-between text-sm">
                <button type="button" class="font-semibold text-ink-500 hover:text-ink-800 dark:hover:text-ink-200" @click="backToCredentials">← Back</button>
                <button type="button" class="font-semibold text-brand-600 hover:underline dark:text-brand-300" @click="useRecovery = !useRecovery">
                    {{ useRecovery ? 'Use authenticator app' : 'Use a recovery code' }}
                </button>
            </div>
        </form>
    </AuthLayout>
</template>
