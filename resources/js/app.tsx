import '../css/app.css';

import { NotificationProvider } from '@/components/common/notification';
import { type FlashMessages } from '@/types';
import { createInertiaApp } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createRoot } from 'react-dom/client';
import { route as routeFn } from 'ziggy-js';

declare global {
    const route: typeof routeFn;
}

const appName = import.meta.env.VITE_APP_NAME || 'IPOS 4.0';

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) => resolvePageComponent(`./pages/${name}.tsx`, import.meta.glob('./pages/**/*.tsx')),
    setup({ el, App, props }) {
        const root = createRoot(el);
        const initialFlash = (props.initialPage.props as { flash?: FlashMessages }).flash;

        root.render(
            <NotificationProvider initialFlash={initialFlash}>
                <App {...props} />
            </NotificationProvider>,
        );
    },
    progress: {
        color: '#1D4ED8',
    },
});
