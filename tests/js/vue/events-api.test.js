import { afterEach, describe, expect, it, vi } from 'vitest';
import { createEventsApi, toQueryString } from '../../../resources/js/vue/services/events-api.js';

afterEach(() => vi.restoreAllMocks());

describe('events-api', () => {
    it('builds a query string with only the filters that are set', () => {
        expect(toQueryString({ q: 'cloud', category: '', availability: 'available', page: 1 })).toBe('q=cloud&availability=available');
        expect(toQueryString({ page: 3 })).toBe('page=3');
    });

    it('lists events from /json/events', async () => {
        globalThis.fetch = vi.fn().mockResolvedValue(new Response(JSON.stringify({ data: [], meta: {} }), { status: 200 }));
        const api = createEventsApi({ baseUrl: 'http://127.0.0.1:8000/' });

        await api.listEvents({ category: 'Arts', page: 2 });

        expect(fetch.mock.calls[0][0]).toBe('http://127.0.0.1:8000/json/events?category=Arts&page=2');
    });

    it('posts registrations as JSON with the CSRF token', async () => {
        globalThis.fetch = vi.fn().mockResolvedValue(new Response(JSON.stringify({ data: { id: 1 } }), { status: 201 }));
        const api = createEventsApi({ csrfToken: 'abc' });

        await api.register({ event_id: 1 });

        const [url, options] = fetch.mock.calls[0];
        expect(url).toBe('/registrations');
        expect(options.method).toBe('POST');
        expect(options.headers['X-CSRF-TOKEN']).toBe('abc');
        expect(options.headers.Accept).toBe('application/json');
    });
});
