<script setup>
import { ref } from 'vue';
import AlertBox from '../components/AlertBox.vue';
import AuthLayout from '../components/AuthLayout.vue';
import Icon from '../components/Icon.vue';
import { api, errorMessage } from '../lib/api';

const email = ref('');
const sent = ref(false);
const error = ref('');
const submitting = ref(false);

async function submit() {
    submitting.value = true;
    error.value = '';

    try {
        await api.post('/forgot-password', { email: email.value });
        sent.value = true;
    } catch (failure) {
        // Unknown addresses get the same confirmation, so accounts cannot be discovered.
        if (failure.response?.status === 422) {
            sent.value = true;
        } else {
            error.value = errorMessage(failure);
        }
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <AuthLayout title="Reset your password" subtitle="Enter your account email and we will send you a secure reset link.">
        <AlertBox v-if="sent" tone="success">
            If an account exists for <strong>{{ email }}</strong>, a reset link is on its way. The link expires in 60 minutes.
        </AlertBox>

        <form v-else class="space-y-5" novalidate @submit.prevent="submit">
            <AlertBox v-if="error">{{ error }}</AlertBox>
            <div>
                <label for="email" class="field-label">Email address</label>
                <div class="relative">
                    <Icon name="mail" :size="18" class="absolute top-1/2 left-3.5 -translate-y-1/2 text-ink-400" />
                    <input id="email" v-model="email" type="email" autocomplete="username" required autofocus class="input h-12 pl-11" placeholder="you@company.com" />
                </div>
            </div>
            <button type="submit" class="btn btn-primary h-12 w-full" :disabled="submitting || !email">
                <Icon :name="submitting ? 'refresh' : 'mail'" :size="18" :class="{ 'animate-spin': submitting }" />
                {{ submitting ? 'Sending…' : 'Email me a reset link' }}
            </button>
        </form>

        <p class="mt-6 text-center text-sm">
            <RouterLink :to="{ name: 'login' }" class="font-semibold text-brand-600 hover:underline dark:text-brand-300">← Back to sign in</RouterLink>
        </p>
    </AuthLayout>
</template>
