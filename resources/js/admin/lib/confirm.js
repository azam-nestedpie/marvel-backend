import { reactive } from 'vue';

export const confirmState = reactive({
    open: false,
    title: '',
    message: '',
    confirmLabel: 'Confirm',
    danger: false,
    resolve: null,
});

/**
 * Promise-based confirmation dialog: `if (await confirm({...})) { ... }`.
 */
export function confirm({ title, message = '', confirmLabel = 'Confirm', danger = false }) {
    return new Promise((resolve) => {
        Object.assign(confirmState, { open: true, title, message, confirmLabel, danger, resolve });
    });
}

export function settleConfirm(result) {
    confirmState.resolve?.(result);
    Object.assign(confirmState, { open: false, resolve: null });
}
