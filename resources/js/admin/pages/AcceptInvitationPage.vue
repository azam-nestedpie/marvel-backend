<script setup>
import { onMounted, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AlertBox from '../components/AlertBox.vue';
import AuthLayout from '../components/AuthLayout.vue';
import Icon from '../components/Icon.vue';
import PasswordStrength from '../components/PasswordStrength.vue';
import { api, errorMessage, validationErrors } from '../lib/api';
import { useAuth } from '../lib/auth';
import { formatDateTime } from '../lib/format';

const route = useRoute();
const router = useRouter();
const { refresh } = useAuth();

const token = String(route.params.token);
const invitation = ref(null);
const loading = ref(true);
const invalid = ref('');
const form = reactive({ name: '', password: '', password_confirmation: '' });
const errors = ref({});
const message = ref('');
const submitting = ref(false);

onMounted(async () => {
    try {
        const { data } = await api.get(`/invitations/${encodeURIComponent(token)}`);
        invitation.value = data.data;
    } catch (error) {
        invalid.value = errorMessage(error);
    } finally {
        loading.value = false;
    }
});

async function submit() {
    submitting.value = true;
    errors.value = {};
    message.value = '';

    try {
        await api.post(`/invitations/${encodeURIComponent(token)}/accept`, form);
        const user = await refresh();
        router.replace(user?.must_enable_two_factor ? { name: 'security', query: { welcome: '1' } } : { name: 'dashboard' });
    } catch (error) {
        errors.value = validationErrors(error);
        message.value = Object.keys(errors.value).length ? '' : errorMessage(error);
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <AuthLayout title="Join the team" :subtitle="invitation ? `You have been invited as ${invitation.role_label}.` : 'Set up your account.'">
        <div v-if="loading" class="space-y-4">
            <div class="skeleton h-12 w-full" />
            <div class="skeleton h-12 w-full" />
        </div>

        <AlertBox v-else-if="invalid" tone="warning">{{ invalid }}</AlertBox>

        <form v-else class="space-y-5" novalidate @submit.prevent="submit">
            <div class="rounded-2xl border border-brand-200 bg-brand-50/60 p-4 text-sm dark:border-brand-500/20 dark:bg-brand-500/10">
                <p class="font-semibold text-ink-900 dark:text-white">{{ invitation.email }}</p>
                <p class="text-ink-500 dark:text-ink-300">
                    <template v-if="invitation.invited_by">Invited by {{ invitation.invited_by }} · </template>expires {{ formatDateTime(invitation.expires_at) }}
                </p>
            </div>

            <AlertBox v-if="message">{{ message }}</AlertBox>

            <div>
                <label for="name" class="field-label">Your full name</label>
                <input id="name" v-model="form.name" autocomplete="name" autofocus class="input h-12" :class="{ 'input-error': errors.name }" />
                <p v-if="errors.name" class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ errors.name }}</p>
            </div>
            <div>
                <label for="password" class="field-label">Choose a password</label>
                <input id="password" v-model="form.password" type="password" autocomplete="new-password" class="input h-12" :class="{ 'input-error': errors.password }" />
                <p v-if="errors.password" class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ errors.password }}</p>
                <PasswordStrength :password="form.password" />
            </div>
            <div>
                <label for="password_confirmation" class="field-label">Confirm password</label>
                <input id="password_confirmation" v-model="form.password_confirmation" type="password" autocomplete="new-password" class="input h-12" />
            </div>

            <button type="submit" class="btn btn-primary h-12 w-full" :disabled="submitting || !form.name || !form.password">
                <Icon :name="submitting ? 'refresh' : 'check'" :size="18" :class="{ 'animate-spin': submitting }" />
                {{ submitting ? 'Creating your account…' : 'Create my account' }}
            </button>
        </form>
    </AuthLayout>
</template>
