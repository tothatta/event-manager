import { createRouter, createWebHistory } from 'vue-router';

import { useAuthStore } from '../features/auth/authStore';
import EventsIndex from '@/features/events/Index.vue';
import HelpdeskIndex from '@/features/helpdesk/Index.vue';
import DashboardIndex from '@/features/dashboard/Index.vue';
import NotFoundView from '../features/404/NotFoundView.vue';
import LoginView from '../features/auth/LoginView.vue';
import ForgotPasswordView from '../features/auth/ForgotPasswordView.vue';
import ResetPasswordView from '../features/auth/ResetPasswordView.vue';

const router = createRouter({
    history: createWebHistory(),
    routes: [
        { path: '/', name: 'home', component: DashboardIndex, meta: { requiresAuth: true } },
        { path: '/login', name: 'login', component: LoginView, meta: { guestOnly: true } },
        { path: '/forgot-password', name: 'forgot-password', component: ForgotPasswordView, meta: { guestOnly: true } },
        { path: '/reset-password', name: 'reset-password', component: ResetPasswordView, meta: { guestOnly: true } },
        { path: '/events', name: 'events', component: EventsIndex, meta: { requiresAuth: true } },
        { path: '/helpdesk', name: 'helpdesk', component: HelpdeskIndex, meta: { requiresAuth: true } },
        { path: '/:pathMatch(.*)*', name: 'not-found', component: NotFoundView },
    ],
});

router.beforeEach(async (to) => {
    const auth = useAuthStore();

    // Restore the user after a page reload when a token is still stored.
    if (auth.isAuthenticated && !auth.user) {
        try {
            await auth.fetchUser();
        } catch {
            auth.clear();
        }
    }

    if (to.meta.requiresAuth && !auth.isAuthenticated) {
        return { name: 'login', query: { redirect: to.fullPath } };
    }

    if (to.meta.guestOnly && auth.isAuthenticated) {
        return { name: 'home' };
    }
});

export default router;
