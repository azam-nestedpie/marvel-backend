import { createApp } from 'vue';
import App from './App.vue';
import { setSecurityHandlers } from './lib/api';
import { useAuth } from './lib/auth';
import { toast } from './lib/toast';
import { router } from './router';

setSecurityHandlers({
    // Session expired, signed out elsewhere, or account deactivated.
    unauthenticated() {
        const { user, clear } = useAuth();

        if (user.value && router.currentRoute.value.meta.auth !== false) {
            clear();
            toast.info('Your session has ended', 'Please sign in again.');
            router.push({ name: 'login', query: { redirect: router.currentRoute.value.fullPath } });
        }
    },

    // The account's role requires 2FA and it is not set up yet.
    async twoFactorRequired() {
        await useAuth().refresh();

        if (router.currentRoute.value.name !== 'security') {
            router.push({ name: 'security' });
        }
    },

    async unverified() {
        await useAuth().refresh();
        router.push({ name: 'verify-email' });
    },
});

createApp(App).use(router).mount('#admin');
