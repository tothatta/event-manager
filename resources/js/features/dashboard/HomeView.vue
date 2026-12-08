<script setup>
import { BButton, BCard } from 'bootstrap-vue-next';
import { useCounterStore } from '../../stores/counter';

const counter = useCounterStore();
</script>

<template>
    <BCard class="p-2">
        <h1 class="h4 fw-semibold mb-2">Home</h1>
        <p class="text-secondary mb-3">Count: {{ counter.count }} (double: {{ counter.double }})</p>
        <BButton variant="primary" @click="counter.increment()">Increment</BButton>
    </BCard>
</template>
