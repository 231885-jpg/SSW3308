/**
 * Lab 6 entry point: mounts ONE Vue application on #event-explorer.
 * Blade only provides configuration through data-* attributes.
 */
import { createApp } from 'vue';
import EventExplorer from './vue/EventExplorer.vue';

const el = document.getElementById('event-explorer');

if (el) {
    let categories = [];
    try {
        categories = JSON.parse(el.dataset.categories || '[]');
    } catch {
        categories = [];
    }

    createApp(EventExplorer, {
        apiBase: el.dataset.apiBase ?? '',
        csrfToken: el.dataset.csrfToken ?? '',
        categories,
    }).mount(el);
}
