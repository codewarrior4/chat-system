import { createApp } from 'vue';
import App from './App.vue';
import '../css/chat.css';

const root = document.querySelector('#app');
createApp(App, { reverb: { ...root.dataset } }).mount(root);
