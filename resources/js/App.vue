<script setup>
import { useRouter } from 'vue-router';
import { BButton, BContainer, BNavbar, BNavbarBrand, BNavbarNav, BNavItem } from 'bootstrap-vue-next';

import { useAuthStore } from './features/auth/authStore';

const auth = useAuthStore();
const router = useRouter();

async function logout() {
    await auth.logout();
    router.push({ name: 'login' });
}
</script>

<template>
    <BNavbar data-bs-theme="dark" variant="dark" class="mb-4">
        <BContainer>
            <BNavbarBrand to="/">Event Manager</BNavbarBrand>
            <BNavbarNav v-if="auth.isAuthenticated" class="me-auto">
                <BNavItem to="/">Home</BNavItem>
            </BNavbarNav>
            <div v-if="auth.isAuthenticated" class="d-flex align-items-center gap-3 text-light">
                <span v-if="auth.user">{{ auth.user.name }}</span>
                <BButton size="sm" variant="outline-light" @click="logout">Log out</BButton>
            </div>
        </BContainer>
    </BNavbar>

    <BContainer>
        <RouterView />
    </BContainer>
</template>
