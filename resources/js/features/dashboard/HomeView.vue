<script setup>
import { BButton } from 'bootstrap-vue-next';
import { useCounterStore } from '../../stores/counter';

const counter = useCounterStore();
</script>

<template>
    <h1>Home</h1>
    <p>Count: {{ counter.count }} (double: {{ counter.double }})</p>
    <BButton variant="primary" @click="counter.increment()">Increment</BButton>
</template>
