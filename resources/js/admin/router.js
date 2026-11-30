import { createRouter, createWebHistory } from 'vue-router';
import AppShell from './components/AppShell.vue';
import { useAuth } from './lib/auth';
import { inboxes, resources } from './resources';

const resourceCrumb = (route) => {
    const resource = resources[route.params.resource];
    return resource ? { label: resource.label, to: { name: 'resource.index', params: { resource: route.params.resource } } } : null;
};

/** Pages for signed-out visitors (meta.auth === false). */
const guestRoutes = [
    { path: '/login', name: 'login', component: () => import('./pages/LoginPage.vue'), meta: { auth: false, guestOnly: true, title: 'Sign in' } },
    { path: '/forgot-password', name: 'forgot-password', component: () => import('./pages/ForgotPasswordPage.vue'), meta: { auth: false, guestOnly: true, title: 'Forgot password' } },
    { path: '/reset-password', name: 'reset-password', component: () => import('./pages/ResetPasswordPage.vue'), meta: { auth: false, guestOnly: true, title: 'Reset password' } },
    { path: '/invitation/:token', name: 'invitation', component: () => import('./pages/AcceptInvitationPage.vue'), meta: { auth: false, title: 'Accept invitation' } },
];

const routes = [
    ...guestRoutes,
    {
        path: '/verify-email',
        name: 'verify-email',
        component: () => import('./pages/VerifyEmailPage.vue'),
        meta: { title: 'Verify email', allowUnverified: true },
    },
    {
        path: '/',
        component: AppShell,
        children: [
            {
                path: '',
                name: 'dashboard',
                component: () => import('./pages/DashboardPage.vue'),
                meta: { title: 'Dashboard', permission: 'dashboard.view', breadcrumbs: () => [{ label: 'Dashboard' }] },
            },
            {
                path: 'account/security',
                name: 'security',
                component: () => import('./pages/SecurityPage.vue'),
                meta: { title: 'Account security', allowWithoutTwoFactor: true, breadcrumbs: () => [{ label: 'Account' }, { label: 'Security' }] },
            },
            {
                path: 'inbox/:inbox',
                name: 'inbox',
                component: () => import('./pages/InboxPage.vue'),
                beforeEnter: (to) => (inboxes[to.params.inbox] ? true : { name: 'not-found', params: { path: ['inbox', to.params.inbox] } }),
                meta: {
                    permission: 'inbox.view',
                    title: (route) => inboxes[route.params.inbox]?.label,
                    breadcrumbs: (route) => [{ label: 'Inbox' }, { label: inboxes[route.params.inbox]?.label }],
                },
            },
            {
                path: 'settings',
                name: 'settings',
                component: () => import('./pages/SettingsPage.vue'),
                meta: { title: 'Settings', permission: 'settings.manage', breadcrumbs: () => [{ label: 'Settings' }] },
            },
            {
                path: 'invitations',
                name: 'invitations',
                component: () => import('./pages/InvitationsPage.vue'),
                meta: { title: 'Invitations', permission: 'users.manage', breadcrumbs: () => [{ label: 'Administration' }, { label: 'Invitations' }] },
            },
            {
                path: 'roles',
                name: 'roles',
                component: () => import('./pages/RolesPage.vue'),
                meta: { title: 'Roles & permissions', permission: 'users.manage', breadcrumbs: () => [{ label: 'Administration' }, { label: 'Roles & permissions' }] },
            },
            {
                path: 'activity',
                name: 'activity',
                component: () => import('./pages/ActivityPage.vue'),
                meta: { title: 'Activity log', permission: 'activity.view', breadcrumbs: () => [{ label: 'Administration' }, { label: 'Activity log' }] },
            },
            {
                path: ':resource',
                name: 'resource.index',
                component: () => import('./pages/ResourceIndexPage.vue'),
                meta: {
                    title: (route) => resources[route.params.resource]?.label,
                    breadcrumbs: (route) => [{ label: resources[route.params.resource]?.label }],
                },
            },
            {
                path: ':resource/create',
                name: 'resource.create',
                component: () => import('./pages/ResourceFormPage.vue'),
                meta: {
                    title: (route) => `New ${resources[route.params.resource]?.singular.toLowerCase()}`,
                    breadcrumbs: (route) => [resourceCrumb(route), { label: 'New' }],
                },
            },
            {
                path: ':resource/:id(\\d+)',
                name: 'resource.edit',
                component: () => import('./pages/ResourceFormPage.vue'),
                meta: {
                    title: (route) => `Edit ${resources[route.params.resource]?.singular.toLowerCase()}`,
                    breadcrumbs: (route) => [resourceCrumb(route), { label: 'Edit' }],
                },
            },
            {
                path: ':path(.*)*',
                name: 'not-found',
                component: () => import('./pages/NotFoundPage.vue'),
                meta: { title: 'Not found', breadcrumbs: () => [{ label: 'Not found' }] },
            },
        ],
    },
];

export const router = createRouter({
    history: createWebHistory('/admin'),
    routes,
    scrollBehavior: (to, from, saved) => saved ?? (to.path !== from.path ? { top: 0 } : undefined),
});

const notFound = (to) => ({ name: 'not-found', params: { path: to.path.slice(1).split('/') } });

/** First page this user may open (not everyone can see the dashboard). */
export function homeFor(can) {
    return can('dashboard.view') ? { name: 'dashboard' } : { name: 'security' };
}

router.beforeEach(async (to) => {
    const { check, can, logout } = useAuth();
    const user = await check();

    if (to.meta.auth === false) {
        return to.meta.guestOnly && user?.can_access_admin ? homeFor(can) : true;
    }

    if (!user) {
        return { name: 'login', query: to.fullPath !== '/' ? { redirect: to.fullPath } : {} };
    }

    // Signed in, but not a staff account (e.g. a client or student).
    if (!user.can_access_admin) {
        await logout();
        return { name: 'login' };
    }

    if (!user.email_verified && !to.meta.allowUnverified) {
        return { name: 'verify-email' };
    }

    if (user.must_enable_two_factor && !to.meta.allowWithoutTwoFactor) {
        return { name: 'security', query: { required: '1' } };
    }

    const resource = to.params.resource ? resources[to.params.resource] : null;
    if (to.params.resource && !resource) {
        return notFound(to);
    }

    const permission = to.meta.permission ?? resource?.permission;
    if (permission && !can(permission)) {
        return to.name === 'dashboard' ? homeFor(can) : notFound(to);
    }

    if ((resource?.readOnly || resource?.noCreate) && to.name === 'resource.create') {
        return { name: 'resource.index', params: { resource: to.params.resource } };
    }

    return true;
});

router.afterEach((to) => {
    const title = typeof to.meta.title === 'function' ? to.meta.title(to) : to.meta.title;
    document.title = `${title ? `${title} · ` : ''}Marvel Admin`;
});
