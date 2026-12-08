<script setup>
import { reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { BAlert, BButton, BCard, BForm, BFormGroup, BFormInput } from 'bootstrap-vue-next';

import { useAuthStore } from './authStore';

const auth = useAuthStore();
const router = useRouter();
const route = useRoute();

const form = reactive({ email: '', password: '' });
const error = ref('');
const loading = ref(false);

async function submit() {
    error.value = '';
    loading.value = true;

    try {
        await auth.login(form);
        router.push(route.query.redirect || '/');
    } catch (e) {
        error.value =
            e.response?.status === 401
                ? 'Invalid e-mail or password.'
                : e.response?.data?.message || 'Something went wrong. Please try again.';
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <div class="row justify-content-center mt-4">
        <div class="col-md-6 col-lg-4">
            <BCard title="Log in" class="p-2">
                <BAlert :model-value="route.query.reset === '1'" variant="success">
                    Your password has been reset. You can now log in.
                </BAlert>
                <BAlert :model-value="!!error" variant="danger">{{ error }}</BAlert>

                <BForm @submit.prevent="submit">
                    <BFormGroup label="E-mail" label-for="email" class="mb-3">
                        <BFormInput id="email" v-model="form.email" type="email" autocomplete="username" required />
                    </BFormGroup>

                    <BFormGroup label="Password" label-for="password" class="mb-3">
                        <BFormInput
                            id="password"
                            v-model="form.password"
                            type="password"
                            autocomplete="current-password"
                            required
                        />
                    </BFormGroup>

                    <BButton type="submit" variant="primary" class="w-100" :disabled="loading">Log in</BButton>
                </BForm>

                <div class="mt-3 text-center">
                    <RouterLink :to="{ name: 'forgot-password' }">Forgot your password?</RouterLink>
                </div>
            </BCard>
        </div>
    </div>
</template>
