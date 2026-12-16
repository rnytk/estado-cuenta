import { createApp } from 'vue';
import EstadoCuenta from './components/EstadoCuenta.vue';

const appElement = document.getElementById('app');
let initialUser = null;

if (appElement?.dataset.user) {
    try {
        initialUser = JSON.parse(appElement.dataset.user);
    } catch {
        initialUser = null;
    }
}

createApp(EstadoCuenta, { usuario: initialUser }).mount('#app');
