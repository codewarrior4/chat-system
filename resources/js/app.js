import { createApp } from 'vue';
import Chat from './Chat.vue';
import '../css/chat.css';

const root = document.querySelector('#app');
createApp(Chat, { reverb: { ...root.dataset } }).mount(root);
