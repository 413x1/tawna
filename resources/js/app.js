import '../css/app.css';
import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import AppLayout from './Layouts/AppLayout.vue';

const halaman = import.meta.glob('./Pages/**/*.vue');

createInertiaApp({
    title: (judul) => (judul ? `${judul} · TAWNA` : 'TAWNA'),
    resolve: async (nama) => {
        const muat = halaman[`./Pages/${nama}.vue`];
        if (!muat) throw new Error(`Halaman tidak ditemukan: ${nama}`);
        const mod = await muat();
        // Tata letak default untuk semua halaman kecuali halaman masuk.
        if (mod.default.layout === undefined && !nama.startsWith('Auth/')) {
            mod.default.layout = AppLayout;
        }
        return mod;
    },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) }).use(plugin).mount(el);
    },
    progress: { color: '#1d4ed8' },
});
