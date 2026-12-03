<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { useTheme } from '../../lib/theme';

/**
 * Single-series area chart (no legend: the card title names the series).
 * 2px line, faint gridlines, crosshair + tooltip on hover, and a table
 * fallback for screen readers.
 */
const props = defineProps({
    points: { type: Array, required: true }, // [{ label, value, date }]
    height: { type: Number, default: 240 },
    seriesLabel: { type: String, default: 'Value' },
});

const { isDark } = useTheme();
const container = ref(null);
const width = ref(280);
const hover = ref(null);

const padding = { top: 16, right: 12, bottom: 28, left: 32 };

let observer;
onMounted(() => {
    observer = new ResizeObserver(([entry]) => (width.value = Math.max(280, entry.contentRect.width)));
    observer.observe(container.value);
});
onBeforeUnmount(() => observer?.disconnect());

const color = computed(() => (isDark.value ? '#9178ff' : '#6d4aff'));

/** A "nice" axis maximum and 4 evenly spaced ticks. */
const scale = computed(() => {
    const max = Math.max(...props.points.map((point) => point.value), 0);
    const step = max <= 4 ? 1 : Math.ceil(max / 4 / (10 ** Math.floor(Math.log10(max / 4)))) * 10 ** Math.floor(Math.log10(max / 4));
    const top = Math.max(step * 4, 4);
    return { top, ticks: [0, 1, 2, 3, 4].map((index) => (top / 4) * index) };
});

const plot = computed(() => ({
    width: width.value - padding.left - padding.right,
    height: props.height - padding.top - padding.bottom,
}));

const coords = computed(() => {
    const count = Math.max(props.points.length - 1, 1);
    return props.points.map((point, index) => ({
        ...point,
        x: padding.left + (index / count) * plot.value.width,
        y: padding.top + plot.value.height - (point.value / scale.value.top) * plot.value.height,
    }));
});

/** Smooth path through the points (monotone-ish cubic segments). */
const linePath = computed(() =>
    coords.value
        .map((point, index, all) => {
            if (index === 0) {
                return `M${point.x},${point.y}`;
            }
            const previous = all[index - 1];
            const midX = (previous.x + point.x) / 2;
            return `C${midX},${previous.y} ${midX},${point.y} ${point.x},${point.y}`;
        })
        .join(' '),
);

const areaPath = computed(() => {
    if (!coords.value.length) {
        return '';
    }
    const baseline = padding.top + plot.value.height;
    const first = coords.value[0];
    const last = coords.value[coords.value.length - 1];
    return `${linePath.value} L${last.x},${baseline} L${first.x},${baseline} Z`;
});

/** Label roughly every 7th day so x-axis text never collides. */
const xLabels = computed(() => {
    const last = coords.value.length - 1;
    return coords.value.filter((_, index) => (index % 7 === 0 && last - index >= 4) || index === last);
});

function onMove(event) {
    const bounds = container.value.getBoundingClientRect();
    const x = event.clientX - bounds.left;
    let closest = coords.value[0];
    for (const point of coords.value) {
        if (Math.abs(point.x - x) < Math.abs(closest.x - x)) {
            closest = point;
        }
    }
    hover.value = closest;
}

const gradientId = `area-${Math.random().toString(36).slice(2, 8)}`;
</script>

<template>
    <div ref="container" class="relative w-full min-w-0 overflow-hidden select-none" :style="{ height: `${height}px` }" @mousemove="onMove" @mouseleave="hover = null">
        <svg :width="width" :height="height" class="overflow-visible" role="img" :aria-label="`${seriesLabel} over time`">
            <defs>
                <linearGradient :id="gradientId" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" :stop-color="color" stop-opacity="0.28" />
                    <stop offset="100%" :stop-color="color" stop-opacity="0" />
                </linearGradient>
            </defs>

            <!-- Recessive grid + y-axis ticks -->
            <g v-for="tick in scale.ticks" :key="tick">
                <line
                    :x1="padding.left"
                    :x2="width - padding.right"
                    :y1="padding.top + plot.height - (tick / scale.top) * plot.height"
                    :y2="padding.top + plot.height - (tick / scale.top) * plot.height"
                    class="stroke-ink-100 dark:stroke-white/[0.06]"
                    :stroke-dasharray="tick === 0 ? '' : '3 4'"
                />
                <text
                    :x="padding.left - 8"
                    :y="padding.top + plot.height - (tick / scale.top) * plot.height + 4"
                    text-anchor="end"
                    class="fill-ink-400 text-[11px] font-medium"
                >
                    {{ tick }}
                </text>
            </g>

            <text v-for="(point, index) in xLabels" :key="point.date" :x="point.x" :y="height - 6" :text-anchor="index === 0 ? 'start' : index === xLabels.length - 1 ? 'end' : 'middle'" class="fill-ink-400 text-[11px] font-medium">
                {{ point.label }}
            </text>

            <path :d="areaPath" :fill="`url(#${gradientId})`" />
            <path :d="linePath" fill="none" :stroke="color" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />

            <g v-if="hover">
                <line :x1="hover.x" :x2="hover.x" :y1="padding.top" :y2="padding.top + plot.height" class="stroke-ink-300 dark:stroke-white/20" stroke-dasharray="3 3" />
                <circle :cx="hover.x" :cy="hover.y" r="5" :fill="color" class="stroke-white dark:stroke-ink-900" stroke-width="2" />
            </g>
        </svg>

        <Transition name="fade">
            <div
                v-if="hover"
                class="pointer-events-none absolute top-0 z-10 rounded-xl border border-ink-200/80 bg-white/95 px-3 py-2 shadow-lift backdrop-blur dark:border-white/10 dark:bg-ink-850/95"
                :style="{ left: `${Math.min(Math.max(hover.x - 70, 0), width - 150)}px` }"
            >
                <p class="text-[11px] font-semibold tracking-wide text-ink-500 uppercase dark:text-ink-400">{{ hover.tooltipLabel ?? hover.label }}</p>
                <p class="text-sm font-bold text-ink-900 dark:text-white">
                    {{ hover.value }} <span class="font-medium text-ink-500 dark:text-ink-400">{{ seriesLabel.toLowerCase() }}</span>
                </p>
                <p v-if="hover.detail" class="mt-0.5 text-[11px] text-ink-500 dark:text-ink-400">{{ hover.detail }}</p>
            </div>
        </Transition>

        <table class="sr-only">
            <caption>{{ seriesLabel }} per day</caption>
            <tbody>
                <tr v-for="point in points" :key="point.date">
                    <th scope="row">{{ point.tooltipLabel ?? point.label }}</th>
                    <td>{{ point.value }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
