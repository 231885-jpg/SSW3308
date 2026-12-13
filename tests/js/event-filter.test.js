import { beforeEach, describe, expect, it, vi } from 'vitest';
import { filterCards, initEventFilter } from '../../resources/js/modules/event-filter.js';

function render() {
    document.body.innerHTML = `
        <form data-event-filter>
            <input name="q" value="">
            <select name="category">
                <option value="">All</option><option>Technology</option><option>Arts</option>
            </select>
            <select name="availability">
                <option value="">Any</option><option value="available">Seats left</option><option value="full">Full</option>
            </select>
        </form>
        <p data-result-count>Showing 3 of 3 events.</p>
        <div data-filter-empty hidden>No match</div>
        <div data-event-card data-title="Campus Coding Night" data-venue="Lab 2" data-category="Technology" data-available="0"></div>
        <div data-event-card data-title="Watercolour Session" data-venue="Art Room" data-category="Arts" data-available="1"></div>
        <div data-event-card data-title="Cloud Workshop" data-venue="Seminar Room A" data-category="Technology" data-available="1"></div>
    `;
    return [...document.querySelectorAll('[data-event-card]')];
}

describe('filterCards', () => {
    let cards;
    beforeEach(() => {
        cards = render();
    });

    it('matches title or venue text case-insensitively', () => {
        expect(filterCards(cards, { q: 'SEMINAR' })).toBe(1);
        expect(cards[2].hidden).toBe(false);
        expect(cards[0].hidden).toBe(true);
    });

    it('filters by category', () => {
        expect(filterCards(cards, { category: 'Technology' })).toBe(2);
    });

    it('filters by availability', () => {
        expect(filterCards(cards, { availability: 'full' })).toBe(1);
        expect(filterCards(cards, { availability: 'available' })).toBe(2);
    });

    it('combines filters and can match nothing', () => {
        expect(filterCards(cards, { category: 'Arts', availability: 'full' })).toBe(0);
    });
});

describe('initEventFilter', () => {
    it('filters on input, shows the empty message and updates the live count', () => {
        vi.useFakeTimers();
        render();
        initEventFilter(document, { announceDelay: 100 });

        const q = document.querySelector('[name="q"]');
        q.value = 'no such event';
        q.dispatchEvent(new Event('input', { bubbles: true }));

        expect(document.querySelector('[data-filter-empty]').hidden).toBe(false);

        vi.advanceTimersByTime(100);
        expect(document.querySelector('[data-result-count]').textContent).toBe('Showing 0 of 3 events on this page.');
        vi.useRealTimers();
    });

    it('does nothing on pages without cards', () => {
        document.body.innerHTML = '<form data-event-filter></form>';
        expect(initEventFilter()).toBeNull();
    });
});
