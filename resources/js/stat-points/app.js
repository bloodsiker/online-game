import { createApp } from 'vue';
import StatPointsForm from './StatPointsForm.vue';

window.mountStatPoints = function (mountPoint, data, actions) {
    const app = createApp(StatPointsForm, { data, actions });
    app.mount(mountPoint);
    return () => app.unmount();
};
