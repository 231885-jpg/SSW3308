/**
 * The Vue explorer's only door to Laravel. Every request goes through the
 * shared fetchJson() from Lab 5, so 404/422/500, bad JSON and network
 * failures are handled the same way everywhere.
 */
import { fetchJson } from '../../modules/api.js';

export const FILTER_KEYS = ['q', 'category', 'availability', 'page'];

export function toQueryString(filters = {}) {
    const params = new URLSearchParams();

    for (const key of FILTER_KEYS) {
        const value = filters[key];
        if (value === undefined || value === null || value === '') {
            continue;
        }
        if (key === 'page' && Number(value) <= 1) {
            continue;
        }
        params.set(key, String(value));
    }

    return params.toString();
}

export function createEventsApi({ baseUrl = '', csrfToken = '' } = {}) {
    const root = baseUrl.replace(/\/$/, '');

    return {
        /** GET /json/events?q=&category=&availability=&page= */
        listEvents(filters = {}, { signal } = {}) {
            const qs = toQueryString(filters);
            return fetchJson(`${root}/json/events${qs ? `?${qs}` : ''}`, { signal });
        },

        /** POST /registrations (JSON) → 201 { message, data: { id, event } } or 422 { errors } */
        register(payload) {
            return fetchJson(`${root}/registrations`, { method: 'POST', body: payload, csrfToken });
        },
    };
}
