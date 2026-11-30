<script setup>
import { useTheme } from '../lib/theme';
import BrandMark from './BrandMark.vue';
import Icon from './Icon.vue';

defineProps({
    title: { type: String, required: true },
    subtitle: { type: String, default: '' },
});

const { isDark, toggle: toggleTheme } = useTheme();

const highlights = [
    { icon: 'layers', title: '8 departments', text: 'AI, software, design, marketing and more' },
    { icon: 'inbox', title: 'One inbox', text: 'Inquiries, quotes and registrations' },
    { icon: 'shield', title: 'Secure by design', text: 'Roles, two-factor sign-in and full audit trail' },
];
</script>

<template>
    <div class="grid min-h-full lg:grid-cols-[1.1fr_1fr]">
        <!-- Brand panel -->
        <section class="relative hidden overflow-hidden bg-ink-950 p-12 text-white lg:flex lg:flex-col">
            <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_top_left,rgb(109_74_255/0.45),transparent_55%),radial-gradient(ellipse_at_bottom_right,rgb(192_38_211/0.35),transparent_50%)]" />
            <div class="absolute -top-40 -left-40 size-[34rem] animate-aurora rounded-full bg-brand-600/40 blur-3xl" />
            <div class="absolute -right-32 -bottom-48 size-[30rem] animate-aurora rounded-full bg-cyan-500/20 blur-3xl [animation-delay:-9s]" />
            <div
                class="absolute inset-0 opacity-[0.07] [background-image:linear-gradient(rgb(255_255_255)_1px,transparent_1px),linear-gradient(90deg,rgb(255_255_255)_1px,transparent_1px)] [background-size:44px_44px] [mask-image:radial-gradient(ellipse_at_center,black_30%,transparent_75%)]"
            />

            <div class="relative flex items-center gap-3">
                <BrandMark :size="44" />
                <div>
                    <p class="text-lg font-extrabold tracking-tight">Marvel Creative Tech Hub</p>
                    <p class="text-xs font-medium text-white/60">Administration</p>
                </div>
            </div>

            <div class="relative my-auto max-w-lg animate-fade-up">
                <p class="mb-4 inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 px-3 py-1 text-xs font-semibold text-white/80 backdrop-blur">
                    <span class="size-1.5 animate-pulse rounded-full bg-emerald-400" /> Control centre
                </p>
                <h1 class="text-5xl leading-[1.05] font-extrabold tracking-tight">
                    Technology without limits.
                    <span class="gradient-text block">Creativity without boundaries.</span>
                </h1>
                <p class="mt-5 text-base leading-relaxed text-white/65">Manage every service, project, course and client conversation from one beautifully simple place.</p>

                <div class="mt-10 grid gap-3">
                    <div
                        v-for="(item, index) in highlights"
                        :key="item.title"
                        class="glass flex animate-float items-center gap-4 rounded-2xl p-4"
                        :style="{ animationDelay: `${index * -2.3}s`, marginLeft: `${index * 28}px` }"
                    >
                        <span class="grid size-11 place-items-center rounded-xl bg-gradient-to-br from-brand-500 to-fuchsia-500 shadow-glow">
                            <Icon :name="item.icon" />
                        </span>
                        <div>
                            <p class="font-bold">{{ item.title }}</p>
                            <p class="text-sm text-white/60">{{ item.text }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <p class="relative text-xs text-white/40">Solutions that matter. © {{ new Date().getFullYear() }} Marvel Creative Tech Hub</p>
        </section>

        <!-- Content -->
        <section class="relative flex items-center justify-center px-6 py-12 sm:px-12">
            <button type="button" class="btn-icon absolute top-6 right-6" :aria-label="isDark ? 'Switch to light mode' : 'Switch to dark mode'" @click="toggleTheme">
                <Icon :name="isDark ? 'sun' : 'moon'" />
            </button>

            <div class="w-full max-w-sm animate-fade-up">
                <div class="mb-8 flex items-center gap-3 lg:hidden">
                    <BrandMark :size="40" />
                    <p class="text-lg font-extrabold tracking-tight">Marvel Admin</p>
                </div>

                <h2 class="text-3xl font-extrabold tracking-tight text-ink-900 dark:text-white">{{ title }}</h2>
                <p v-if="subtitle" class="mt-2 text-sm text-ink-500 dark:text-ink-400">{{ subtitle }}</p>

                <div class="mt-8">
                    <slot />
                </div>

                <p class="mt-8 flex items-center justify-center gap-1.5 text-xs text-ink-400">
                    <Icon name="shield" :size="14" /> Protected area · All access is logged
                </p>
            </div>
        </section>
    </div>
</template>
