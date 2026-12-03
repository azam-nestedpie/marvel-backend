<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { api } from '../lib/api';
import { useAuth } from '../lib/auth';
import { useTheme } from '../lib/theme';
import { navigation } from '../resources';
import Avatar from './Avatar.vue';
import BrandMark from './BrandMark.vue';
import CommandPalette from './CommandPalette.vue';
import Icon from './Icon.vue';

const route = useRoute();
const router = useRouter();
const { user, can, logout } = useAuth();
const { isDark, toggle: toggleTheme } = useTheme();

const mobileOpen = ref(false);
const paletteOpen = ref(false);
const userMenuOpen = ref(false);
const inboxCounts = ref({});

const groups = computed(() =>
    navigation
        .map((group) => ({ ...group, items: group.items.filter((item) => !item.permission || can(item.permission)) }))
        .filter((group) => group.items.length),
);

const isMac = navigator.platform.toUpperCase().includes('MAC');

function isActive(item) {
    const target = router.resolve(item.to);
    return route.path === target.path || (target.path !== '/admin' && route.path.startsWith(`${target.path}/`));
}

/** Poll unhandled submission counts for the sidebar badges. */
async function refreshCounts() {
    if (!can('inbox.view') || user.value?.must_enable_two_factor) {
        return;
    }

    try {
        const { data } = await api.get('/inbox-counts');
        inboxCounts.value = data.data;
    } catch {
        // Badges are a nicety; ignore transient failures.
    }
}

let timer;
onMounted(() => {
    refreshCounts();
    timer = window.setInterval(refreshCounts, 60000);
    window.addEventListener('inbox:changed', refreshCounts);
});
onBeforeUnmount(() => {
    window.clearInterval(timer);
    window.removeEventListener('inbox:changed', refreshCounts);
});

watch(
    () => route.fullPath,
    () => {
        mobileOpen.value = false;
        userMenuOpen.value = false;
    },
);

async function signOut() {
    await logout();
    router.push({ name: 'login' });
}
</script>

<template>
    <div class="flex h-full">
        <!-- Mobile backdrop -->
        <Transition name="fade">
            <div v-if="mobileOpen" class="fixed inset-0 z-40 bg-ink-950/60 backdrop-blur-sm lg:hidden" @click="mobileOpen = false" />
        </Transition>

        <!-- Sidebar -->
        <aside
            class="fixed inset-y-0 left-0 z-50 flex w-72 flex-col overflow-hidden bg-ink-950 text-ink-300 transition-transform duration-300 lg:translate-x-0"
            :class="mobileOpen ? 'translate-x-0' : '-translate-x-full'"
        >
            <!-- Aurora glow -->
            <div class="pointer-events-none absolute -top-32 -left-24 size-80 animate-aurora rounded-full bg-brand-600/30 blur-3xl" />
            <div class="pointer-events-none absolute top-1/2 -right-40 size-72 animate-aurora rounded-full bg-fuchsia-600/15 blur-3xl [animation-delay:-6s]" />

            <div class="relative flex h-18 items-center gap-3 px-6 pt-2">
                <BrandMark :size="38" />
                <div class="leading-tight">
                    <p class="text-[15px] font-extrabold tracking-tight text-white">Marvel</p>
                    <p class="text-[11px] font-medium text-ink-400">Creative Tech Hub</p>
                </div>
                <button type="button" class="btn-icon ml-auto text-ink-400 lg:hidden" aria-label="Close menu" @click="mobileOpen = false">
                    <Icon name="x" />
                </button>
            </div>

            <button
                type="button"
                class="relative mx-4 mt-4 flex items-center gap-2.5 rounded-xl border border-white/10 bg-white/5 px-3 py-2.5 text-left text-sm text-ink-400 transition hover:border-white/20 hover:bg-white/10"
                @click="paletteOpen = true"
            >
                <Icon name="search" :size="17" />
                <span class="flex-1">Search…</span>
                <kbd class="rounded-md border border-white/10 px-1.5 py-0.5 font-mono text-[10px]">{{ isMac ? '⌘' : 'Ctrl' }} K</kbd>
            </button>

            <nav class="scrollbar-thin relative mt-4 flex-1 space-y-6 overflow-y-auto px-4 pb-6">
                <div v-for="group in groups" :key="group.label">
                    <p class="mb-2 px-3 text-[11px] font-bold tracking-[0.12em] text-ink-500 uppercase">{{ group.label }}</p>
                    <ul class="space-y-0.5">
                        <li v-for="item in group.items" :key="item.label">
                            <RouterLink
                                :to="item.to"
                                class="group relative flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition"
                                :class="isActive(item) ? 'bg-white/[0.08] text-white' : 'hover:bg-white/[0.04] hover:text-white'"
                            >
                                <span
                                    v-if="isActive(item)"
                                    class="absolute inset-y-1.5 -left-4 w-1 rounded-r-full bg-gradient-to-b from-brand-400 to-fuchsia-500"
                                />
                                <Icon
                                    :name="item.icon"
                                    :size="18"
                                    :class="isActive(item) ? 'text-brand-300' : 'text-ink-500 transition group-hover:text-ink-300'"
                                />
                                <span class="flex-1">{{ item.label }}</span>
                                <span
                                    v-if="item.badge && inboxCounts[item.badge]"
                                    class="min-w-5 rounded-full bg-gradient-to-r from-brand-500 to-fuchsia-500 px-1.5 py-0.5 text-center text-[11px] font-bold text-white shadow-glow"
                                >
                                    {{ inboxCounts[item.badge] > 99 ? '99+' : inboxCounts[item.badge] }}
                                </span>
                            </RouterLink>
                        </li>
                    </ul>
                </div>
            </nav>

            <div class="relative border-t border-white/5 p-4">
                <div class="glass flex items-center gap-3 rounded-2xl !border-white/10 !bg-white/[0.04] p-3">
                    <Avatar :name="user?.name" :src="user?.avatar" size="md" class="!ring-ink-950" />
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-white">{{ user?.name }}</p>
                        <p class="truncate text-xs text-ink-400">{{ user?.role_label }}</p>
                    </div>
                    <button type="button" class="btn-icon size-8 text-ink-400 hover:!bg-white/10 hover:!text-white" aria-label="Sign out" title="Sign out" @click="signOut">
                        <Icon name="logout" :size="17" />
                    </button>
                </div>
            </div>
        </aside>

        <!-- Main column -->
        <div class="flex min-w-0 flex-1 flex-col lg:pl-72">
            <header
                class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-ink-200/60 bg-ink-50/80 px-4 backdrop-blur-xl sm:px-6 lg:px-8 dark:border-white/5 dark:bg-ink-950/80"
            >
                <button type="button" class="btn-icon lg:hidden" aria-label="Open menu" @click="mobileOpen = true">
                    <Icon name="menu" />
                </button>

                <nav class="flex min-w-0 items-center gap-2 text-sm" aria-label="Breadcrumb">
                    <RouterLink :to="{ name: 'dashboard' }" class="hidden font-medium text-ink-400 hover:text-ink-700 sm:inline dark:hover:text-ink-200">Admin</RouterLink>
                    <template v-for="crumb in (route.meta.breadcrumbs?.(route) ?? []).filter(Boolean)" :key="crumb.label">
                        <Icon name="chevron-right" :size="14" class="hidden text-ink-300 sm:inline dark:text-ink-600" />
                        <RouterLink v-if="crumb.to" :to="crumb.to" class="truncate font-medium text-ink-400 hover:text-ink-700 dark:hover:text-ink-200">{{ crumb.label }}</RouterLink>
                        <span v-else class="truncate font-semibold text-ink-900 dark:text-white">{{ crumb.label }}</span>
                    </template>
                </nav>

                <div class="ml-auto flex items-center gap-1.5">
                    <button type="button" class="btn-icon" aria-label="Search" @click="paletteOpen = true">
                        <Icon name="search" />
                    </button>
                    <button type="button" class="btn-icon" :aria-label="isDark ? 'Switch to light mode' : 'Switch to dark mode'" @click="toggleTheme">
                        <Transition name="fade" mode="out-in">
                            <Icon :key="isDark ? 'sun' : 'moon'" :name="isDark ? 'sun' : 'moon'" />
                        </Transition>
                    </button>
                    <a href="/" target="_blank" rel="noopener" class="btn-icon" aria-label="Open website" title="Open website">
                        <Icon name="globe" />
                    </a>
                    <div class="relative ml-1">
                        <button type="button" class="flex items-center rounded-full" aria-label="Account menu" @click="userMenuOpen = !userMenuOpen">
                            <Avatar :name="user?.name" :src="user?.avatar" size="md" />
                        </button>
                        <Transition name="pop">
                            <div v-if="userMenuOpen" class="card absolute right-0 mt-2 w-60 origin-top-right p-1.5 shadow-lift">
                                <div class="px-3 py-2.5">
                                    <p class="truncate text-sm font-semibold text-ink-900 dark:text-white">{{ user?.name }}</p>
                                    <p class="truncate text-xs text-ink-500">{{ user?.email }}</p>
                                </div>
                                <div class="my-1 h-px bg-ink-100 dark:bg-white/5" />
                                <RouterLink
                                    :to="{ name: 'security' }"
                                    class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium text-ink-700 hover:bg-ink-50 dark:text-ink-200 dark:hover:bg-white/5"
                                >
                                    <Icon name="lock" :size="17" /> Account security
                                    <span v-if="!user?.two_factor_enabled" class="ml-auto size-2 rounded-full bg-amber-500" aria-label="Two-factor is off" />
                                </RouterLink>
                                <button
                                    type="button"
                                    class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/10"
                                    @click="signOut"
                                >
                                    <Icon name="logout" :size="17" /> Sign out
                                </button>
                            </div>
                        </Transition>
                    </div>
                </div>
            </header>

            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <RouterView v-slot="{ Component, route: viewRoute }">
                    <Transition name="page" mode="out-in">
                        <component :is="Component" :key="viewRoute.path" />
                    </Transition>
                </RouterView>
            </main>
        </div>

        <CommandPalette v-model:open="paletteOpen" />
        <div v-if="userMenuOpen" class="fixed inset-0 z-20" @click="userMenuOpen = false" />
    </div>
</template>
