import '../css/app.css';

import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createSSRApp, DefineComponent, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import { vReveal } from './directives/reveal';
import { pageTitle } from './pageTitle';
import { listenForToasts } from './toasts';

// From the shared `appName` prop (APP_NAME); set in setup() before any <Head> renders.
let appName = '';

createInertiaApp({
    title: (title) => pageTitle(title, appName),
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob<DefineComponent>('./Pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        appName = String(props.initialPage.props.appName ?? '');
        listenForToasts(props.initialPage.flash);
        createSSRApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .directive('reveal', vReveal)
            .mount(el);
    },
    // Page navigation: Inertia's bar, shown only if a visit passes 200ms.
    // Colour, height and reduced motion are styled in app.css (#nprogress).
    progress: {
        delay: 200,
        showSpinner: false,
    },
});
