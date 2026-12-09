import { createApp, h } from 'vue';
import { createInertiaApp, router } from '@inertiajs/vue3';

// Preserve multi-tab ?as=<user_id> on all Inertia visits
router.on('before', (event) => {
    const tabUserId = sessionStorage.getItem('pulsechat_as');
    if (!tabUserId) return;
    const url = event.detail.visit.url;
    if (url.pathname.startsWith('/accounts/switch/') || url.pathname === '/accounts/add') return;
    if (!url.searchParams.has('as')) {
        url.searchParams.set('as', tabUserId);
    }
});

createInertiaApp({
    title: (title) => title ? `${title} — PulseChat` : 'PulseChat',
    resolve: (name) => {
        const pages = import.meta.glob('./Pages/**/*.vue', { eager: true });
        return pages[`./Pages/${name}.vue`];
    },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el);
    },
});
