import { createInertiaApp } from '@inertiajs/vue3';
import { definePreset } from '@primeuix/themes';
import Aura from '@primeuix/themes/aura';
import 'primeicons/primeicons.css';
import PrimeVue from 'primevue/config';
import ToastService from 'primevue/toastservice';
import Tooltip from 'primevue/tooltip';
import { createApp, h } from 'vue';
import ToastHost from './Components/ToastHost.vue';

const theme = definePreset(Aura, {
    semantic: {
        primary: Object.fromEntries(
            [50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950].map((shade) => [shade, `{blue.${shade}}`]),
        ),
        colorScheme: {
            light: {
                primary: { color: '#1546ff' },
            },
        },
    },
});

createInertiaApp({
    resolve: (name) => import.meta.glob('./Pages/**/*.vue', { eager: true })[`./Pages/${name}.vue`],
    setup({ el, App, props, plugin }) {
        createApp({ render: () => [h(App, props), h(ToastHost, { initialFlash: props.initialPage.props.flash })] })
            .use(plugin)
            .use(PrimeVue, {
                theme: {
                    preset: theme,
                    options: {
                        darkModeSelector: false,
                        cssLayer: { name: 'primevue', order: 'theme, base, primevue, utilities' },
                    },
                },
            })
            .use(ToastService)
            .directive('tooltip', Tooltip)
            .mount(el);
    },
});
