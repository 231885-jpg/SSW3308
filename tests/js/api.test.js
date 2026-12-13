import { afterEach, describe, expect, it, vi } from 'vitest';
import { ApiError, fetchJson, getAvailability } from '../../resources/js/modules/api.js';

function mockFetch(status, body, contentType = 'application/json') {
    const text = typeof body === 'string' ? body : JSON.stringify(body);
    globalThis.fetch = vi.fn().mockResolvedValue(
        new Response(text, { status, headers: { 'Content-Type': contentType } }),
    );
}

afterEach(() => {
    vi.restoreAllMocks();
});

describe('fetchJson', () => {
    it('returns parsed JSON and asks the server for JSON', async () => {
        mockFetch(200, { data: { remaining: 3 } });

        await expect(fetchJson('/x')).resolves.toEqual({ data: { remaining: 3 } });
        expect(fetch.mock.calls[0][1].headers.Accept).toBe('application/json');
    });

    it('turns a 404 into an ApiError with status 404', async () => {
        mockFetch(404, { message: 'Event not found.' });

        await expect(fetchJson('/x')).rejects.toMatchObject({ name: 'ApiError', status: 404 });
    });

    it('keeps Laravel 422 validation errors on the error object', async () => {
        mockFetch(422, { message: 'The email field is required.', errors: { email: ['The email field is required.'] } });

        const error = await fetchJson('/x').catch((e) => e);
        expect(error).toBeInstanceOf(ApiError);
        expect(error.status).toBe(422);
        expect(error.data.errors.email[0]).toBe('The email field is required.');
    });

    it('reports a 500 HTML error page without crashing on the HTML', async () => {
        mockFetch(500, '<html>Server Error</html>', 'text/html');

        const error = await fetchJson('/x').catch((e) => e);
        expect(error.status).toBe(500);
        expect(error.message).toMatch(/server had a problem/i);
    });

    it('rejects a 200 response whose body is not valid JSON', async () => {
        mockFetch(200, '{not json');

        await expect(fetchJson('/x')).rejects.toThrow(/could not be read/i);
    });

    it('reports network failures with status 0', async () => {
        globalThis.fetch = vi.fn().mockRejectedValue(new TypeError('Failed to fetch'));

        await expect(fetchJson('/x')).rejects.toMatchObject({ status: 0 });
    });

    it('lets AbortError through so callers can ignore cancelled requests', async () => {
        globalThis.fetch = vi.fn().mockRejectedValue(new DOMException('aborted', 'AbortError'));

        await expect(fetchJson('/x')).rejects.toMatchObject({ name: 'AbortError' });
    });

    it('sends JSON bodies with the CSRF token', async () => {
        mockFetch(201, { message: 'ok' });

        await fetchJson('/registrations', { method: 'POST', body: { a: 1 }, csrfToken: 'token-123' });

        const [, options] = fetch.mock.calls[0];
        expect(options.method).toBe('POST');
        expect(options.headers['X-CSRF-TOKEN']).toBe('token-123');
        expect(JSON.parse(options.body)).toEqual({ a: 1 });
    });
});

describe('getAvailability', () => {
    it('calls the availability endpoint for the event', async () => {
        mockFetch(200, { data: { remaining: 1 } });

        await getAvailability(7);
        expect(fetch.mock.calls[0][0]).toBe('/events/7/availability');
    });
});
