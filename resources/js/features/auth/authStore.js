import { defineStore } from 'pinia';
import { computed, ref } from 'vue';

import { tokenStorage } from '../../shared/http';
import { authApi } from './authApi';

export const useAuthStore = defineStore('auth', () => {
    const hasToken = ref(!!tokenStorage.getAccessToken());
    const user = ref(null);

    const isAuthenticated = computed(() => hasToken.value);

    function clear() {
        tokenStorage.clear();
        hasToken.value = false;
        user.value = null;
    }

    async function login(credentials) {
        const tokens = await authApi.login(credentials);
        tokenStorage.set(tokens);
        hasToken.value = true;
        await fetchUser();
    }

    async function fetchUser() {
        user.value = await authApi.me();
    }

    async function logout() {
        try {
            await authApi.logout();
        } finally {
            clear();
        }
    }

    return { user, isAuthenticated, login, logout, fetchUser, clear };
});
