import '../css/app.css';
import '@fontsource/inter/latin-400.css';
import '@fontsource/inter/latin-500.css';
import '@fontsource/inter/latin-600.css';
import '@fontsource/cormorant-garamond/latin-400.css';
import '@fontsource/cormorant-garamond/latin-600.css';
import './bootstrap';

import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import { MotionPlugin } from '@vueuse/motion';
import { autoAnimatePlugin } from '@formkit/auto-animate/vue';
import { installAlerts } from './alerts';

const appName = import.meta.env.VITE_APP_NAME || 'Paroisses';
const accentCss = getComputedStyle(document.documentElement).getPropertyValue('--accent').trim();

// Le service worker est chargé à la demande (code PWA hors bundle principal).
if ('serviceWorker' in navigator && window.isSecureContext) {
    import('./pwa').then(({ registerServiceWorker }) => registerServiceWorker());
}

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        installAlerts(props.initialPage);
        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .use(MotionPlugin)
            .use(autoAnimatePlugin)
            .mount(el);
    },
    progress: {
        color: accentCss ? `rgb(${accentCss})` : '#1E40AF',
        showSpinner: false,
    },
});

// Respecter prefers-reduced-motion
const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// Configuration globale des transitions Inertia
router.on('start', () => {
    // Progress bar géré automatiquement par Inertia
});

router.on('finish', (event) => {
    // Scroll to top après navigation (sauf ancre ou visite qui préserve le défilement)
    if (!window.location.hash && !event.detail?.visit?.preserveScroll) {
        window.scrollTo({ top: 0, behavior: prefersReducedMotion ? 'auto' : 'smooth' });
    }
});

