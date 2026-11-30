<script setup>
defineProps({ size: { type: Number, default: 36 } });
</script>

<template>
    <!-- Marvel Creative Tech Hub mark: a faceted "M" on a violet→fuchsia→cyan gem. -->
    <svg :width="size" :height="size" viewBox="0 0 40 40" aria-hidden="true">
        <defs>
            <linearGradient id="mark-bg" x1="0" y1="0" x2="40" y2="40" gradientUnits="userSpaceOnUse">
                <stop offset="0" stop-color="#7c5cff" />
                <stop offset="0.55" stop-color="#c026d3" />
                <stop offset="1" stop-color="#22d3ee" />
            </linearGradient>
            <linearGradient id="mark-shine" x1="20" y1="0" x2="20" y2="24" gradientUnits="userSpaceOnUse">
                <stop offset="0" stop-color="#fff" stop-opacity="0.35" />
                <stop offset="1" stop-color="#fff" stop-opacity="0" />
            </linearGradient>
        </defs>
        <rect width="40" height="40" rx="11" fill="url(#mark-bg)" />
        <rect width="40" height="22" rx="11" fill="url(#mark-shine)" />
        <path d="M10 28V12.5l10 9 10-9V28" fill="none" stroke="#fff" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" />
        <circle cx="20" cy="21.5" r="1.8" fill="#fff" />
    </svg>
</template>
