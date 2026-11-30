import { computed, ref } from 'vue';
import { api } from './api';

const user = ref(null);
const checked = ref(false);

/**
 * Session authentication against Fortify (/admin/api). Signing in may need a
 * second step (two-factor challenge) before the session exists.
 */
export function useAuth() {
    async function refresh() {
        try {
            const { data } = await api.get('/me');
            user.value = data.data;
        } catch {
            user.value = null;
        } finally {
            checked.value = true;
        }

        return user.value;
    }

    return {
        user,
        checked,

        /** Permission check mirroring the server (Super Admins pass everything). */
        can: (permission) => Boolean(user.value?.is_super_admin || user.value?.permissions?.includes(permission)),

        canAccessAdmin: computed(() => Boolean(user.value?.can_access_admin)),

        check: () => (checked.value ? Promise.resolve(user.value) : refresh()),

        refresh,

        /**
         * Step 1. Resolves to { twoFactor: true } when a code is still needed.
         */
        async login(credentials) {
            const { data } = await api.post('/login', credentials);

            if (data.two_factor) {
                return { twoFactor: true };
            }

            return { twoFactor: false, user: await refresh() };
        },

        /**
         * Step 2 (only when two-factor is on): a TOTP code or a recovery code.
         */
        async completeTwoFactor({ code, recovery_code }) {
            await api.post('/two-factor-challenge', code ? { code } : { recovery_code });

            return refresh();
        },

        async logout() {
            try {
                await api.post('/logout');
            } finally {
                user.value = null;
            }
        },

        clear() {
            user.value = null;
        },
    };
}
