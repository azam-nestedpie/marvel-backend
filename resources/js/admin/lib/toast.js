import { reactive } from 'vue';

export const toasts = reactive([]);

let nextId = 1;

function push(type, title, message = '', timeout = 4500) {
    const id = nextId++;
    toasts.push({ id, type, title, message });

    if (timeout) {
        setTimeout(() => dismiss(id), timeout);
    }
}

export function dismiss(id) {
    const index = toasts.findIndex((toast) => toast.id === id);

    if (index !== -1) {
        toasts.splice(index, 1);
    }
}

export const toast = {
    success: (title, message) => push('success', title, message),
    error: (title, message) => push('error', title, message, 7000),
    info: (title, message) => push('info', title, message),
};
