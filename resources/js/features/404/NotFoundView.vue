<script setup>
import { BButton, BCard } from 'bootstrap-vue-next';
</script>

<template>
    <div class="row justify-content-center mt-4">
        <div class="col-md-6 col-lg-4">
            <BCard class="p-3 text-center">
                <h1 class="display-5 fw-semibold text-primary mb-2">404</h1>
                <p class="text-secondary mb-3">Page not found.</p>
                <BButton to="/" variant="primary">Back to Home</BButton>
            </BCard>
        </div>
    </div>
</template>
