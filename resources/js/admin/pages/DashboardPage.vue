<script setup>
import { computed, onMounted, ref } from 'vue';
import Avatar from '../components/Avatar.vue';
import AreaChart from '../components/charts/AreaChart.vue';
import BarList from '../components/charts/BarList.vue';
import EmptyState from '../components/EmptyState.vue';
import Icon from '../components/Icon.vue';
import StatCard from '../components/StatCard.vue';
import StatusBadge from '../components/StatusBadge.vue';
import { api, errorMessage } from '../lib/api';
import { useAuth } from '../lib/auth';
import { formatNumber, timeAgo } from '../lib/format';
import { toast } from '../lib/toast';

const { user } = useAuth();
const data = ref(null);
const loading = ref(true);

async function load() {
    loading.value = true;
    try {
        const response = await api.get('/dashboard');
        data.value = response.data.data;
    } catch (error) {
        toast.error('Could not load the dashboard', errorMessage(error));
    } finally {
        loading.value = false;
    }
}

onMounted(load);

const greeting = computed(() => {
    const hour = new Date().getHours();
    return hour < 12 ? 'Good morning' : hour < 18 ? 'Good afternoon' : 'Good evening';
});

const firstName = computed(() => user.value?.name?.split(' ')[0] ?? '');
const today = new Intl.DateTimeFormat(undefined, { weekday: 'long', day: 'numeric', month: 'long' }).format(new Date());

const trend = computed(() =>
    (data.value?.submissions_trend ?? []).map((day) => {
        const date = new Date(`${day.date}T00:00:00`);
        return {
            date: day.date,
            value: day.total,
            label: new Intl.DateTimeFormat(undefined, { day: 'numeric', month: 'short' }).format(date),
            tooltipLabel: new Intl.DateTimeFormat(undefined, { weekday: 'short', day: 'numeric', month: 'short' }).format(date),
            detail: `${day.inquiries} inquiries · ${day.project_requests} requests · ${day.registrations} registrations`,
        };
    }),
);

const trendTotal = computed(() => trend.value.reduce((sum, day) => sum + day.value, 0));
const lastWeek = computed(() => trend.value.slice(-7).reduce((sum, day) => sum + day.value, 0));
const previousWeek = computed(() => trend.value.slice(-14, -7).reduce((sum, day) => sum + day.value, 0));
const weekChange = computed(() => (previousWeek.value ? Math.round(((lastWeek.value - previousWeek.value) / previousWeek.value) * 100) : null));

const pipeline = computed(() =>
    (data.value?.project_requests_by_status ?? []).map((row) => ({ key: row.status, label: row.label, value: row.count })),
);

const stats = computed(() => data.value?.stats ?? {});

const recentRoutes = {
    inquiry: 'inquiries',
    project_request: 'project-requests',
    registration: 'student-registrations',
};
const recentLabels = { inquiry: 'Inquiry', project_request: 'Project request', registration: 'Registration' };

const quickActions = [
    { label: 'Write an article', icon: 'pencil', to: { name: 'resource.create', params: { resource: 'posts' } } },
    { label: 'Add a portfolio project', icon: 'briefcase', to: { name: 'resource.create', params: { resource: 'projects' } } },
    { label: 'Schedule an intake', icon: 'calendar', to: { name: 'resource.create', params: { resource: 'course-batches' } } },
    { label: 'Add a service', icon: 'sparkles', to: { name: 'resource.create', params: { resource: 'services' } } },
];
</script>

<template>
    <div class="mx-auto max-w-7xl space-y-6">
        <!-- Hero -->
        <section class="relative overflow-hidden rounded-3xl bg-ink-950 p-6 text-white shadow-lift ring-1 ring-white/10 sm:p-8">
            <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,rgb(109_74_255/0.55),transparent_60%),radial-gradient(ellipse_at_bottom_left,rgb(34_211_238/0.18),transparent_55%)]" />
            <div class="absolute -top-24 right-10 size-72 animate-aurora rounded-full bg-fuchsia-600/30 blur-3xl" />
            <div
                class="absolute inset-0 opacity-[0.06] [background-image:linear-gradient(rgb(255_255_255)_1px,transparent_1px),linear-gradient(90deg,rgb(255_255_255)_1px,transparent_1px)] [background-size:36px_36px] [mask-image:linear-gradient(to_left,black,transparent_70%)]"
            />
            <div class="relative flex flex-col gap-6 md:flex-row md:items-end md:justify-between">
                <div>
                    <p class="text-sm font-medium text-white/60">{{ today }}</p>
                    <h1 class="mt-1 text-3xl font-extrabold tracking-tight sm:text-4xl">
                        {{ greeting }}, <span class="gradient-text">{{ firstName }}</span>
                    </h1>
                    <p class="mt-2 max-w-xl text-sm text-white/65">
                        <template v-if="loading">Gathering the latest activity…</template>
                        <template v-else>
                            {{ formatNumber(stats.new_inquiries) }} new inquiries, {{ formatNumber(stats.open_project_requests) }} open project requests and
                            {{ formatNumber(stats.pending_registrations) }} registrations waiting for review.
                        </template>
                    </p>
                </div>
                <div class="flex gap-3">
                    <RouterLink :to="{ name: 'inbox', params: { inbox: 'inquiries' } }" class="btn glass !border-white/15 text-white hover:!bg-white/20">
                        <Icon name="inbox" :size="18" /> Open inbox
                    </RouterLink>
                    <RouterLink :to="{ name: 'resource.create', params: { resource: 'posts' } }" class="btn bg-white text-ink-900 hover:bg-white/90">
                        <Icon name="plus" :size="18" /> New article
                    </RouterLink>
                </div>
            </div>
        </section>

        <!-- KPI tiles -->
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard
                label="New inquiries"
                :value="stats.new_inquiries"
                icon="inbox"
                hint="Awaiting a reply"
                :loading="loading"
                :to="{ name: 'inbox', params: { inbox: 'inquiries' } }"
            />
            <StatCard
                label="Open project requests"
                :value="stats.open_project_requests"
                icon="rocket"
                hint="In the sales pipeline"
                accent="from-fuchsia-500 to-rose-500"
                :loading="loading"
                :to="{ name: 'inbox', params: { inbox: 'project-requests' } }"
            />
            <StatCard
                label="Pending registrations"
                :value="stats.pending_registrations"
                icon="academic"
                hint="Digital Academy"
                accent="from-cyan-500 to-brand-500"
                :loading="loading"
                :to="{ name: 'inbox', params: { inbox: 'student-registrations' } }"
            />
            <StatCard
                label="Newsletter subscribers"
                :value="stats.active_subscribers"
                icon="mail"
                hint="Active subscribers"
                accent="from-emerald-500 to-cyan-500"
                :loading="loading"
            />
        </section>

        <section class="grid gap-6 xl:grid-cols-3">
            <!-- Submissions chart -->
            <div class="card min-w-0 p-6 xl:col-span-2">
                <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 class="text-base font-bold text-ink-900 dark:text-white">Submissions</h2>
                        <p class="text-sm text-ink-500 dark:text-ink-400">Inquiries, project requests and registrations · last 30 days</p>
                    </div>
                    <div class="text-right">
                        <p class="text-2xl font-extrabold tracking-tight text-ink-900 tabular-nums dark:text-white">{{ formatNumber(trendTotal) }}</p>
                        <p v-if="weekChange !== null" class="flex items-center justify-end gap-1 text-xs font-semibold" :class="weekChange >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'">
                            <Icon :name="weekChange >= 0 ? 'arrow-up' : 'arrow-down'" :size="13" :stroke-width="2.5" />
                            {{ Math.abs(weekChange) }}% vs previous week
                        </p>
                        <p v-else class="text-xs text-ink-400">this month</p>
                    </div>
                </div>
                <div v-if="loading" class="skeleton h-60 w-full" />
                <AreaChart v-else :points="trend" series-label="Submissions" />
            </div>

            <!-- Pipeline -->
            <div class="card p-6">
                <h2 class="text-base font-bold text-ink-900 dark:text-white">Project pipeline</h2>
                <p class="mb-6 text-sm text-ink-500 dark:text-ink-400">Client requests by stage</p>
                <div v-if="loading" class="space-y-4">
                    <div v-for="index in 6" :key="index" class="skeleton h-7 w-full" />
                </div>
                <BarList v-else-if="pipeline.some((item) => item.value)" :items="pipeline" />
                <EmptyState v-else icon="rocket" title="No requests yet" message="Client project requests will appear here." />
            </div>
        </section>

        <section class="grid items-start gap-6 xl:grid-cols-3">
            <!-- Recent activity -->
            <div class="card min-w-0 xl:col-span-2">
                <div class="flex items-center justify-between px-6 pt-6 pb-4">
                    <div>
                        <h2 class="text-base font-bold text-ink-900 dark:text-white">Recent activity</h2>
                        <p class="text-sm text-ink-500 dark:text-ink-400">The latest messages from the website</p>
                    </div>
                    <button type="button" class="btn btn-ghost btn-sm" :disabled="loading" @click="load">
                        <Icon name="refresh" :size="15" :class="{ 'animate-spin': loading }" /> Refresh
                    </button>
                </div>
                <ul v-if="loading" class="space-y-4 px-6 pb-6">
                    <li v-for="index in 5" :key="index" class="flex items-center gap-4">
                        <div class="skeleton size-10 rounded-full" />
                        <div class="flex-1 space-y-2">
                            <div class="skeleton h-3.5 w-1/2" />
                            <div class="skeleton h-3 w-1/3" />
                        </div>
                    </li>
                </ul>
                <ul v-else-if="data?.recent?.length" class="divide-y divide-ink-100 dark:divide-white/5">
                    <li v-for="item in data.recent" :key="`${item.type}-${item.id}`">
                        <RouterLink
                            :to="{ name: 'inbox', params: { inbox: recentRoutes[item.type] }, query: { open: item.id } }"
                            class="flex items-center gap-4 px-6 py-3.5 transition hover:bg-ink-50/70 dark:hover:bg-white/[0.02]"
                        >
                            <Avatar :name="item.name" size="md" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-ink-900 dark:text-white">{{ item.title }}</p>
                                <p class="truncate text-xs text-ink-500 dark:text-ink-400">{{ recentLabels[item.type] }} · {{ item.name }} · {{ timeAgo(item.created_at) }}</p>
                            </div>
                            <StatusBadge :value="item.status" />
                        </RouterLink>
                    </li>
                </ul>
                <EmptyState v-else icon="inbox" title="All quiet" message="New submissions from the website will show up here." />
            </div>

            <!-- Content health + quick actions -->
            <div class="space-y-6">
                <div class="card p-6">
                    <h2 class="text-base font-bold text-ink-900 dark:text-white">Live on the website</h2>
                    <dl class="mt-4 grid grid-cols-2 gap-3">
                        <div v-for="item in [
                            { label: 'Services', value: stats.active_services, icon: 'sparkles' },
                            { label: 'Projects', value: stats.published_projects, icon: 'briefcase' },
                            { label: 'Courses', value: stats.published_courses, icon: 'academic' },
                            { label: 'Articles', value: stats.published_posts, icon: 'pencil' },
                        ]" :key="item.label" class="rounded-2xl bg-ink-50 p-4 dark:bg-white/[0.03]">
                            <dt class="flex items-center gap-1.5 text-xs font-semibold text-ink-500 dark:text-ink-400"><Icon :name="item.icon" :size="14" /> {{ item.label }}</dt>
                            <dd class="mt-1 text-2xl font-extrabold text-ink-900 tabular-nums dark:text-white">
                                <span v-if="loading" class="skeleton inline-block h-7 w-10" />
                                <template v-else>{{ formatNumber(item.value) }}</template>
                            </dd>
                        </div>
                    </dl>
                </div>

                <div class="card p-6">
                    <h2 class="text-base font-bold text-ink-900 dark:text-white">Quick actions</h2>
                    <div class="mt-4 grid gap-2">
                        <RouterLink
                            v-for="action in quickActions"
                            :key="action.label"
                            :to="action.to"
                            class="group flex items-center gap-3 rounded-xl border border-ink-100 px-3.5 py-3 text-sm font-semibold text-ink-700 transition hover:border-brand-200 hover:bg-brand-50/60 hover:text-brand-700 dark:border-white/5 dark:text-ink-200 dark:hover:border-brand-500/30 dark:hover:bg-brand-500/10 dark:hover:text-brand-200"
                        >
                            <span class="grid size-8 place-items-center rounded-lg bg-ink-100 text-ink-500 transition group-hover:bg-brand-500 group-hover:text-white dark:bg-white/5">
                                <Icon :name="action.icon" :size="16" />
                            </span>
                            {{ action.label }}
                            <Icon name="arrow-right" :size="16" class="ml-auto opacity-0 transition group-hover:translate-x-0.5 group-hover:opacity-100" />
                        </RouterLink>
                    </div>
                </div>
            </div>
        </section>
    </div>
</template>
