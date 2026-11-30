import axios from 'axios';
import { requestPasswordConfirmation } from './passwordConfirm';

/**
 * Axios client for the admin JSON API. Session cookies are sent automatically
 * (same origin) and axios echoes Laravel's XSRF-TOKEN cookie as X-XSRF-TOKEN,
 * so every state-changing request is CSRF protected.
 */
export const api = axios.create({
    baseURL: '/admin/api',
    headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    },
    withXSRFToken: true,
});

const handlers = {
    unauthenticated: () => {},
    twoFactorRequired: () => {},
    unverified: () => {},
};

/**
 * Register app-level reactions to security responses (set up in main.js).
 */
export function setSecurityHandlers(overrides) {
    Object.assign(handlers, overrides);
}

api.interceptors.response.use(
    (response) => response,
    async (error) => {
        const { response, config } = error;
        const status = response?.status;

        // Sensitive action: ask for the password, confirm it, then retry once.
        if (status === 423 && !config.__passwordRetried) {
            const confirmed = await requestPasswordConfirmation();

            if (confirmed) {
                return api.request({ ...config, __passwordRetried: true });
            }
        }

        if (status === 401) {
            handlers.unauthenticated();
        }

        if (status === 403 && response.data?.code === 'two_factor_setup_required') {
            handlers.twoFactorRequired();
        }

        if (status === 403 && /email address is not verified/i.test(response.data?.message ?? '')) {
            handlers.unverified();
        }

        // CSRF token expired (e.g. the tab was open for hours): reload for a fresh one.
        if (status === 419) {
            window.location.reload();
        }

        return Promise.reject(error);
    },
);

/**
 * Laravel validation errors as { field: 'first message' }.
 */
export function validationErrors(error) {
    const errors = error.response?.status === 422 ? error.response.data.errors ?? {} : {};

    return Object.fromEntries(Object.entries(errors).map(([field, messages]) => [field, messages[0]]));
}

/**
 * A human-readable message for any failed request.
 */
export function errorMessage(error) {
    const status = error.response?.status;
    const serverMessage = error.response?.data?.message;

    if (status === 422) {
        return serverMessage ?? 'Please check the highlighted fields.';
    }
    if (status === 403) {
        return serverMessage && serverMessage !== 'This action is unauthorized.' ? serverMessage : 'You do not have permission to do that.';
    }
    if (status === 404) {
        return serverMessage && serverMessage !== 'Not Found' ? serverMessage : 'That item no longer exists.';
    }
    if (status === 423) {
        return 'Please confirm your password to continue.';
    }
    if (status === 429) {
        return 'Too many attempts. Please wait a moment and try again.';
    }
    if (!error.response) {
        return 'Network error. Check your connection and try again.';
    }

    return serverMessage || 'Something went wrong. Please try again.';
}
