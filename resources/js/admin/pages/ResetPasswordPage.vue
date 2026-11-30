<script setup>
import { reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AlertBox from '../components/AlertBox.vue';
import AuthLayout from '../components/AuthLayout.vue';
import Icon from '../components/Icon.vue';
import PasswordStrength from '../components/PasswordStrength.vue';
import { api, errorMessage, validationErrors } from '../lib/api';

const route = useRoute();
const router = useRouter();

const form = reactive({
    token: String(route.query.token ?? ''),
    email: String(route.query.email ?? ''),
    password: '',
    password_confirmation: '',
});
const errors = ref({});
const message = ref('');
const submitting = ref(false);

async function submit() {
    submitting.value = true;
    errors.value = {};
    message.value = '';

    try {
        await api.post('/reset-password', form);
        router.replace({ name: 'login', query: { reset: '1' } });
    } catch (error) {
        errors.value = validationErrors(error);
        message.value = errors.value.email ?? (Object.keys(errors.value).length ? '' : errorMessage(error));
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <AuthLayout title="Choose a new password" :subtitle="form.email ? `For ${form.email}` : ''">
        <AlertBox v-if="!form.token" tone="warning">
            This page needs the link from your reset email. <RouterLink :to="{ name: 'forgot-password' }" class="font-semibold underline">Request a new link</RouterLink>.
        </AlertBox>

        <form v-else class="space-y-5" novalidate @submit.prevent="submit">
            <AlertBox v-if="message">
                {{ message }}
                <RouterLink v-if="errors.email" :to="{ name: 'forgot-password' }" class="mt-1 block font-semibold underline">Request a new link</RouterLink>
            </AlertBox>

            <div>
                <label for="password" class="field-label">New password</label>
                <input id="password" v-model="form.password" type="password" autocomplete="new-password" class="input h-12" :class="{ 'input-error': errors.password }" />
                <p v-if="errors.password" class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ errors.password }}</p>
                <PasswordStrength :password="form.password" />
            </div>
            <div>
                <label for="password_confirmation" class="field-label">Confirm new password</label>
                <input id="password_confirmation" v-model="form.password_confirmation" type="password" autocomplete="new-password" class="input h-12" />
            </div>

            <button type="submit" class="btn btn-primary h-12 w-full" :disabled="submitting || !form.password">
                <Icon :name="submitting ? 'refresh' : 'lock'" :size="18" :class="{ 'animate-spin': submitting }" />
                {{ submitting ? 'Saving…' : 'Reset password' }}
            </button>
        </form>
    </AuthLayout>
</template>
