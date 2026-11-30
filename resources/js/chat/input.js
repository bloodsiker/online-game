import { createApp } from 'vue';
import ChatInput from './ChatInput.vue';
import { readPageData } from './channels.js';
import './input.css';

const root = document.getElementById('chat-input-app');
const page = readPageData('chat-input-data');

if (root && page) createApp(ChatInput, { page }).mount(root);
