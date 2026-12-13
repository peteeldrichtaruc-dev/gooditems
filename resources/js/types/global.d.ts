import { PageProps as InertiaPageProps } from '@inertiajs/core';
import { route as ziggyRoute } from 'ziggy-js';
import type { vReveal } from '../directives/reveal';
import { PageProps as AppPageProps, Toast } from './';

declare global {
    /* eslint-disable no-var */
    var route: typeof ziggyRoute;
}

declare module 'vue' {
    interface ComponentCustomProperties {
        route: typeof ziggyRoute;
    }

    interface GlobalDirectives {
        vReveal: typeof vReveal;
    }
}

declare module '@inertiajs/core' {
    interface PageProps extends InertiaPageProps, AppPageProps {}

    // One-time flash data (Inertia::flash on the server). Shown by <Toaster>.
    interface InertiaConfig {
        flashDataType: {
            toast?: Toast;
        };
    }
}
