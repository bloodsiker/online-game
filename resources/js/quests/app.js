import { createApp } from 'vue';
import QuestListPage from './QuestListPage.vue';
import QuestDetailPage from './QuestDetailPage.vue';
import './quests.css';

const detailMount = document.getElementById('quest-detail-app');
const detailData = document.getElementById('quest-detail-data');
if (detailMount && detailData) createApp(QuestDetailPage, { initialPage: JSON.parse(detailData.textContent) }).mount(detailMount);

const mount = document.getElementById('quests-app');
const data = document.getElementById('quests-data');
if (mount && data && window.GameActionRequest) createApp(QuestListPage, JSON.parse(data.textContent)).mount(mount);
