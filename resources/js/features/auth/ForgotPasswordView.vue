<script setup>
import { ref } from 'vue';
import { BAlert, BButton, BCard, BForm, BFormGroup, BFormInput } from 'bootstrap-vue-next';

import { authApi } from './authApi';

const email = ref('');
const message = ref('');
const error = ref('');
const loading = ref(false);

async function submit() {
    message.value = '';
    error.value = '';
    loading.value = true;

    try {
        const data = await authApi.forgotPassword(email.value);
        message.value = data.message;
    } catch (e) {
        error.value =
            e.response?.data?.errors?.email?.[0] ||
            (e.response?.status === 429
                ? 'Too many attempts. Please try again later.'
                : 'Something went wrong. Please try again.');
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <div class="row justify-content-center mt-4">
        <div class="col-md-6 col-lg-4">
            <BCard title="Forgot password" class="p-2">
                <BAlert :model-value="!!message" variant="success">{{ message }}</BAlert>
                <BAlert :model-value="!!error" variant="danger">{{ error }}</BAlert>

                <BForm @submit.prevent="submit">
                    <BFormGroup label="E-mail" label-for="email" class="mb-3">
                        <BFormInput id="email" v-model="email" type="email" autocomplete="username" required />
                    </BFormGroup>

                    <BButton type="submit" variant="primary" class="w-100" :disabled="loading">
                        Send reset link
                    </BButton>
                </BForm>

                <div class="mt-3 text-center">
                    <RouterLink :to="{ name: 'login' }">Back to log in</RouterLink>
                </div>
            </BCard>
        </div>
    </div>
</template>
