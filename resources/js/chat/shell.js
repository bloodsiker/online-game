import { createApp } from 'vue';
import ChatShell from './ChatShell.vue';
import { readPageData } from './channels.js';
import './shell.css';

const root = document.getElementById('chat-shell-app');
const page = readPageData('chat-shell-data');

if (root && page) createApp(ChatShell, { page }).mount(root);
