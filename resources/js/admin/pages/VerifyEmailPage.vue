<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import AlertBox from '../components/AlertBox.vue';
import AuthLayout from '../components/AuthLayout.vue';
import Icon from '../components/Icon.vue';
import { api, errorMessage } from '../lib/api';
import { useAuth } from '../lib/auth';

const router = useRouter();
const { user, logout, refresh } = useAuth();

const sent = ref(false);
const error = ref('');
const busy = ref(false);

async function resend() {
    busy.value = true;
    error.value = '';
    try {
        await api.post('/email/verification-notification');
        sent.value = true;
    } catch (failure) {
        error.value = errorMessage(failure);
    } finally {
        busy.value = false;
    }
}

async function check() {
    const fresh = await refresh();
    if (fresh?.email_verified) {
        router.replace({ name: 'dashboard' });
    } else {
        error.value = 'Your email address is not verified yet. Click the link in the email first.';
    }
}

async function signOut() {
    await logout();
    router.replace({ name: 'login' });
}
</script>

<template>
    <AuthLayout title="Verify your email" :subtitle="`We need to confirm ${user?.email ?? 'your email address'} before you can continue.`">
        <div class="space-y-5">
            <AlertBox v-if="sent" tone="success">A new verification link has been sent. It expires in 60 minutes.</AlertBox>
            <AlertBox v-if="error">{{ error }}</AlertBox>

            <button type="button" class="btn btn-primary h-12 w-full" :disabled="busy" @click="resend">
                <Icon :name="busy ? 'refresh' : 'mail'" :size="18" :class="{ 'animate-spin': busy }" /> Send verification email
            </button>
            <button type="button" class="btn btn-secondary h-12 w-full" @click="check">I have verified, continue</button>
            <button type="button" class="w-full text-center text-sm font-semibold text-ink-500 hover:text-ink-800 dark:hover:text-ink-200" @click="signOut">Sign out</button>
        </div>
    </AuthLayout>
</template>
