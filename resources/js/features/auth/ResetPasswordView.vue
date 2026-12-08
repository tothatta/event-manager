<script setup>
import { reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { BAlert, BButton, BCard, BForm, BFormGroup, BFormInput } from 'bootstrap-vue-next';

import { authApi } from './authApi';

const route = useRoute();
const router = useRouter();

const form = reactive({
    token: route.query.token || '',
    email: route.query.email || '',
    password: '',
    password_confirmation: '',
});
const errors = ref({});
const error = ref('');
const loading = ref(false);

async function submit() {
    errors.value = {};
    error.value = '';
    loading.value = true;

    try {
        await authApi.resetPassword(form);
        router.push({ name: 'login', query: { reset: '1' } });
    } catch (e) {
        if (e.response?.status === 422) {
            errors.value = e.response.data.errors || {};
        } else {
            error.value = 'Something went wrong. Please try again.';
        }
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <div class="row justify-content-center mt-4">
        <div class="col-md-6 col-lg-4">
            <BCard title="Reset password" class="p-2">
                <BAlert :model-value="!!error" variant="danger">{{ error }}</BAlert>

                <BForm @submit.prevent="submit">
                    <BFormGroup
                        label="E-mail"
                        label-for="email"
                        class="mb-3"
                        :state="errors.email ? false : null"
                        :invalid-feedback="errors.email?.[0]"
                    >
                        <BFormInput
                            id="email"
                            v-model="form.email"
                            type="email"
                            autocomplete="username"
                            :state="errors.email ? false : null"
                            required
                        />
                    </BFormGroup>

                    <BFormGroup
                        label="New password"
                        label-for="password"
                        class="mb-3"
                        :state="errors.password ? false : null"
                        :invalid-feedback="errors.password?.[0]"
                    >
                        <BFormInput
                            id="password"
                            v-model="form.password"
                            type="password"
                            autocomplete="new-password"
                            :state="errors.password ? false : null"
                            required
                        />
                    </BFormGroup>

                    <BFormGroup label="Confirm new password" label-for="password_confirmation" class="mb-3">
                        <BFormInput
                            id="password_confirmation"
                            v-model="form.password_confirmation"
                            type="password"
                            autocomplete="new-password"
                            required
                        />
                    </BFormGroup>

                    <BButton type="submit" variant="primary" class="w-100" :disabled="loading">
                        Reset password
                    </BButton>
                </BForm>
            </BCard>
        </div>
    </div>
</template>
