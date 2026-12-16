/**
 * Admin dashboard entry point.
 *
 * Both widgets live behind this single lazy chunk so the dashboard does not
 * grow the shared app bundle, and neither widget boots on pages that lack it.
 */
import { initAnalytics } from './drilldown.js';
import { initFocusTimer } from './focus-timer.js';

const boot = () => {
    document.querySelectorAll('[data-analytics-root]').forEach(initAnalytics);
    document.querySelectorAll('[data-focus-root]').forEach(initFocusTimer);
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot, { once: true });
} else {
    boot();
}
