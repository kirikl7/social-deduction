import {createApp} from 'vue';import {createPinia} from 'pinia';
import {useDraft} from './stores/draft';
import App from './App.vue';import {router} from './router';
import 'bootstrap/dist/css/bootstrap.min.css';import 'bootstrap-icons/font/bootstrap-icons.css';import './style.css';
const app=createApp(App);const pinia=createPinia();app.use(pinia);useDraft(pinia).restore();app.use(router);app.mount('#app');
