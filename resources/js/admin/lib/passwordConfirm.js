import axios from 'axios';
import { reactive } from 'vue';

/**
 * Global "confirm your password" dialog, shown when the server answers 423
 * (Laravel's password.confirm middleware) for a sensitive action.
 */
export const passwordPrompt = reactive({ open: false, error: '', busy: false, resolve: null });

let pending = null;

export function requestPasswordConfirmation() {
    pending ??= new Promise((resolve) => {
        Object.assign(passwordPrompt, { open: true, error: '', busy: false, resolve });
    }).finally(() => {
        pending = null;
    });

    return pending;
}

/**
 * Uses a bare axios call (not the shared client) so a failure here cannot
 * re-trigger the prompt.
 */
export async function submitPasswordConfirmation(password) {
    passwordPrompt.busy = true;
    passwordPrompt.error = '';

    try {
        await axios.post('/admin/api/user/confirm-password', { password }, { headers: { Accept: 'application/json' }, withXSRFToken: true });
        passwordPrompt.resolve?.(true);
        Object.assign(passwordPrompt, { open: false, resolve: null });
    } catch (error) {
        passwordPrompt.error = error.response?.data?.errors?.password?.[0] ?? 'That password is not correct.';
    } finally {
        passwordPrompt.busy = false;
    }
}

export function cancelPasswordConfirmation() {
    passwordPrompt.resolve?.(false);
    Object.assign(passwordPrompt, { open: false, resolve: null });
}
