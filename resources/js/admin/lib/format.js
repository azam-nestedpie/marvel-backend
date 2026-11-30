/**
 * Display helpers shared by tables, forms and the dashboard.
 */

export function mediaUrl(path) {
    if (!path) {
        return null;
    }

    return /^https?:\/\//.test(path) ? path : `/storage/${path}`;
}

export function formatDate(value, options = { day: 'numeric', month: 'short', year: 'numeric' }) {
    if (!value) {
        return '—';
    }

    return new Intl.DateTimeFormat(undefined, options).format(new Date(value));
}

export function formatDateTime(value) {
    return formatDate(value, { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
}

export function timeAgo(value) {
    if (!value) {
        return '—';
    }

    const seconds = Math.round((new Date(value).getTime() - Date.now()) / 1000);
    const units = [
        ['year', 31536000],
        ['month', 2592000],
        ['week', 604800],
        ['day', 86400],
        ['hour', 3600],
        ['minute', 60],
    ];
    const formatter = new Intl.RelativeTimeFormat(undefined, { numeric: 'auto' });

    for (const [unit, size] of units) {
        if (Math.abs(seconds) >= size) {
            return formatter.format(Math.round(seconds / size), unit);
        }
    }

    return 'just now';
}

export function formatMoney(amount, currency = 'USD') {
    if (amount === null || amount === undefined || amount === '') {
        return '—';
    }

    try {
        return new Intl.NumberFormat(undefined, { style: 'currency', currency, maximumFractionDigits: 2 }).format(amount);
    } catch {
        return `${currency} ${Number(amount).toLocaleString()}`;
    }
}

export function formatNumber(value) {
    return new Intl.NumberFormat().format(value ?? 0);
}

export function formatBytes(bytes) {
    if (!bytes) {
        return '0 B';
    }

    const units = ['B', 'KB', 'MB', 'GB'];
    const exponent = Math.min(Math.floor(Math.log(bytes) / Math.log(1024)), units.length - 1);

    return `${(bytes / 1024 ** exponent).toFixed(exponent ? 1 : 0)} ${units[exponent]}`;
}

export function initials(name = '') {
    return name
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0].toUpperCase())
        .join('');
}

export function titleCase(value = '') {
    return String(value)
        .replace(/[_-]+/g, ' ')
        .replace(/\b\w/g, (letter) => letter.toUpperCase());
}

/**
 * Status value → badge tone. Tones are always shown with a text label, never color alone.
 */
const STATUS_TONES = {
    new: 'brand',
    read: 'neutral',
    replied: 'success',
    archived: 'neutral',
    spam: 'danger',
    reviewing: 'info',
    quoted: 'warning',
    accepted: 'success',
    in_progress: 'info',
    completed: 'success',
    declined: 'danger',
    closed: 'neutral',
    pending: 'warning',
    approved: 'info',
    enrolled: 'success',
    rejected: 'danger',
    cancelled: 'neutral',
    unpaid: 'danger',
    partial: 'warning',
    paid: 'success',
    refunded: 'neutral',
    draft: 'neutral',
    scheduled: 'info',
    published: 'success',
    concept: 'neutral',
    in_development: 'info',
    beta: 'warning',
    live: 'success',
    retired: 'neutral',
    upcoming: 'info',
    open: 'success',
    full: 'warning',
    ongoing: 'brand',
    low: 'neutral',
    normal: 'info',
    high: 'warning',
    urgent: 'danger',
    admin: 'brand',
    editor: 'info',
};

export function statusTone(value) {
    return STATUS_TONES[value] ?? 'neutral';
}
