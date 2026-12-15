import React from 'react';
import './bootstrap';
import '../css/app.css';

import { createRoot } from 'react-dom/client';
import { createInertiaApp } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { MotionConfig } from 'framer-motion';

const appBase = (() => {
  try {
    const meta = document.querySelector('meta[name="app-base"]');
    const raw = meta?.getAttribute('content') || '';
    if (!raw) return '';
    return raw.startsWith('http') ? new URL(raw).pathname.replace(/\/+$/, '') : raw.replace(/\/+$/, '');
  } catch (e) {
    return '';
  }
})();

window.APP_BASE = appBase;
window.appUrl = (path = '') => `${appBase}${path}`;

const appName = 'TicketClub';

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) => resolvePageComponent(`./Pages/${name}.jsx`, import.meta.glob('./Pages/**/*.jsx')),
    setup({ el, App, props }) {
        const root = createRoot(el);

        // Honour the OS "reduce motion" setting. Beyond being the right thing
        // to do for motion-sensitive users, it stops the entrance animations
        // from being sampled mid-fade, which made partially transparent text
        // look like a colour-contrast failure to automated audits.
        root.render(
            <MotionConfig reducedMotion="user">
                <App {...props} />
            </MotionConfig>
        );
    },
    progress: {
        color: '#E30613',
    },
});
