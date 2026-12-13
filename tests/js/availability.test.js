import { afterEach, describe, expect, it, vi } from 'vitest';
import { initAvailability } from '../../resources/js/modules/availability.js';

function render(selected = '') {
    document.body.innerHTML = `
        <select data-availability-select>
            <option value="">Choose…</option>
            <option value="1" ${selected === '1' ? 'selected' : ''}>A</option>
            <option value="2">B</option>
        </select>
        <div data-availability-status aria-live="polite"></div>
    `;
    return {
        select: document.querySelector('select'),
        status: document.querySelector('[data-availability-status]'),
    };
}

function jsonResponse(status, body) {
    return new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } });
}

const flush = () => new Promise((resolve) => setTimeout(resolve, 0));

afterEach(() => vi.restoreAllMocks());

describe('initAvailability', () => {
    it('shows the empty state when no event is chosen', () => {
        globalThis.fetch = vi.fn();
        const { status } = render();
        initAvailability();

        expect(status.dataset.state).toBe('empty');
        expect(fetch).not.toHaveBeenCalled();
    });

    it('shows loading, then remaining seats', async () => {
        globalThis.fetch = vi.fn().mockResolvedValue(jsonResponse(200, { data: { remaining: 4, capacity: 10 } }));
        const { select, status } = render();
        initAvailability();

        select.value = '1';
        select.dispatchEvent(new Event('change'));
        expect(status.dataset.state).toBe('loading');

        await flush();
        expect(status.dataset.state).toBe('success');
        expect(status.textContent).toBe('4 of 10 seats left.');
    });

    it('shows the full state when no seats remain', async () => {
        globalThis.fetch = vi.fn().mockResolvedValue(jsonResponse(200, { data: { remaining: 0, capacity: 5 } }));
        const { status } = render('1');
        initAvailability();

        await flush();
        expect(status.dataset.state).toBe('full');
    });

    it('shows a friendly error for 404 and for 500', async () => {
        globalThis.fetch = vi.fn().mockResolvedValue(jsonResponse(404, { message: 'Event not found.' }));
        const { select, status } = render('1');
        initAvailability();
        await flush();
        expect(status.dataset.state).toBe('error');
        expect(status.textContent).toMatch(/no longer open/);

        fetch.mockResolvedValue(new Response('<h1>oops</h1>', { status: 500 }));
        select.value = '2';
        select.dispatchEvent(new Event('change'));
        await flush();
        expect(status.dataset.state).toBe('error');
        expect(status.textContent).toMatch(/server had a problem/i);
    });

    it('never shows stale availability when the selection changes quickly', async () => {
        let resolveSlow;
        globalThis.fetch = vi.fn((url, { signal }) => {
            if (url.endsWith('/1/availability')) {
                // Slow first request that ignores abort, to prove the late answer is discarded.
                return new Promise((resolve) => {
                    resolveSlow = () => resolve(jsonResponse(200, { data: { remaining: 99, capacity: 99 } }));
                });
            }
            return Promise.resolve(jsonResponse(200, { data: { remaining: 2, capacity: 20 } }));
        });

        const { select, status } = render();
        initAvailability();

        select.value = '1';
        select.dispatchEvent(new Event('change'));
        select.value = '2';
        select.dispatchEvent(new Event('change'));
        await flush();
        expect(status.textContent).toBe('2 of 20 seats left.');

        resolveSlow();
        await flush();
        expect(status.textContent).toBe('2 of 20 seats left.');
    });

    it('aborts the previous request when the selection changes', () => {
        const signals = [];
        globalThis.fetch = vi.fn((url, { signal }) => {
            signals.push(signal);
            return new Promise(() => {});
        });
        const { select } = render();
        initAvailability();

        select.value = '1';
        select.dispatchEvent(new Event('change'));
        select.value = '2';
        select.dispatchEvent(new Event('change'));

        expect(signals[0].aborted).toBe(true);
        expect(signals[1].aborted).toBe(false);
    });
});
