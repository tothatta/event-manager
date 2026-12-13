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
    <BNavbar data-bs-theme="dark" :container="false" class="app-navbar navbar-expand mb-4">
        <BContainer class="d-flex align-items-center flex-nowrap gap-3">
            <BNavbarBrand to="/" class="fw-semibold mb-0 text-nowrap">Event Manager</BNavbarBrand>
            <BNavbarNav v-if="auth.isAuthenticated" class="flex-row gap-2">
                <BNavItem to="/">Home</BNavItem>
                <BNavItem to="/events">Events</BNavItem>
            </BNavbarNav>
            <div v-if="auth.isAuthenticated" class="ms-auto d-flex align-items-center gap-3 text-light flex-nowrap text-nowrap">
                <span v-if="auth.user" class="small fw-medium">{{ auth.user.name }}</span>
                <BButton size="sm" variant="outline-light" @click="logout">Log out</BButton>
            </div>
        </BContainer>
    </BNavbar>

    <main class="py-2">
        <BContainer>
            <RouterView />
        </BContainer>
    </main>
</template>
