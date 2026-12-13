import 'bootstrap/dist/css/bootstrap.min.css';
import 'bootstrap-vue-next/dist/bootstrap-vue-next.css';
import '../css/app.css';

import { createApp } from 'vue';
import { createPinia } from 'pinia';
import { createBootstrap } from 'bootstrap-vue-next';

import App from './App.vue';
import router from './router';
import { useAuthStore } from './features/auth/authStore';
import { onUnauthorized } from './shared/http';
import { configureEcho } from '@laravel/echo-vue';

configureEcho({
    broadcaster: 'reverb',
});

const app = createApp(App);
const pinia = createPinia();

app.use(pinia).use(router).use(createBootstrap());
onUnauthorized(() => {
    useAuthStore(pinia).clear();
    router.push({ name: 'login' });
});

app.mount('#app');
