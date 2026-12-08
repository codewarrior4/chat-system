import { createApp } from 'vue';
import App from './App.vue';
import '../css/app.css';

const root = document.querySelector('#app');
createApp(App, { reverb: { ...root.dataset } }).mount(root);
