import { createApp } from 'vue';
import PostPage from './PostPage.vue';
import './post.css';
const mount = document.getElementById('post-app');
const data = document.getElementById('post-data');
if (mount && data && window.GameActionRequest) createApp(PostPage, JSON.parse(data.textContent)).mount(mount);
