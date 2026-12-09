import '../css/app.css';

import { NotificationProvider } from '@/components/common/notification';
import { applyAppearance, type AppearanceSettings } from '@/lib/theme';
import { type FlashMessages } from '@/types';
import { createInertiaApp, router } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createRoot } from 'react-dom/client';
import { route as routeFn } from 'ziggy-js';

declare global {
    const route: typeof routeFn;
}

const appName = import.meta.env.VITE_APP_NAME || 'IPOS 4.0';

router.on('navigate', (event) => {
    const appearance = (event.detail.page.props as { appearance?: AppearanceSettings }).appearance;
    applyAppearance(appearance);
});

router.on('success', (event) => {
    const appearance = (event.detail.page.props as { appearance?: AppearanceSettings }).appearance;
    applyAppearance(appearance);
});

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) => resolvePageComponent(`./pages/${name}.tsx`, import.meta.glob('./pages/**/*.tsx')),
    setup({ el, App, props }) {
        const root = createRoot(el);
        const pageProps = props.initialPage.props as {
            flash?: FlashMessages;
            appearance?: AppearanceSettings;
        };

        applyAppearance(pageProps.appearance);

        root.render(
            <NotificationProvider initialFlash={pageProps.flash}>
                <App {...props} />
            </NotificationProvider>,
        );
    },
    progress: {
        color: '#1D4ED8',
    },
});
