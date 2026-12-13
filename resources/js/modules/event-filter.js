/**
 * Progressive event filtering (Lab 5, Task 2).
 *
 * The server-side filter form still works on its own. When JavaScript runs,
 * typing or changing a filter immediately hides cards that do not match,
 * updates the visible count and announces the result politely.
 *
 * Markup contract (set in events/index.blade.php):
 *   form[data-event-filter]   with fields q, category, availability
 *   [data-event-card]         data-title, data-venue, data-category, data-available="1|0"
 *   [data-result-count]       visible count text (role="status")
 *   [data-filter-empty]       message shown when nothing matches
 */
export function matchesFilters(card, { q = '', category = '', availability = '' } = {}) {
    const text = q.trim().toLowerCase();
    const haystack = `${card.dataset.title ?? ''} ${card.dataset.venue ?? ''}`.toLowerCase();

    if (text && !haystack.includes(text)) {
        return false;
    }

    if (category && card.dataset.category !== category) {
        return false;
    }

    if (availability === 'available' && card.dataset.available !== '1') {
        return false;
    }

    if (availability === 'full' && card.dataset.available !== '0') {
        return false;
    }

    return true;
}

export function filterCards(cards, filters) {
    let visible = 0;

    for (const card of cards) {
        const show = matchesFilters(card, filters);
        card.hidden = !show;
        if (show) {
            visible += 1;
        }
    }

    return visible;
}

export function initEventFilter(root = document, { announceDelay = 400 } = {}) {
    const form = root.querySelector('[data-event-filter]');
    const cards = [...root.querySelectorAll('[data-event-card]')];

    if (!form || cards.length === 0) {
        return null;
    }

    const count = root.querySelector('[data-result-count]');
    const empty = root.querySelector('[data-filter-empty]');
    let timer = null;

    const readFilters = () => ({
        q: form.elements.q?.value ?? '',
        category: form.elements.category?.value ?? '',
        availability: form.elements.availability?.value ?? '',
    });

    const apply = () => {
        const visible = filterCards(cards, readFilters());

        if (empty) {
            empty.hidden = visible !== 0;
        }

        // Debounce the live-region text so screen readers are not flooded while typing.
        clearTimeout(timer);
        timer = setTimeout(() => {
            if (count) {
                count.textContent = `Showing ${visible} of ${cards.length} ${cards.length === 1 ? 'event' : 'events'} on this page.`;
            }
        }, announceDelay);

        return visible;
    };

    form.addEventListener('input', apply);
    form.addEventListener('change', apply);

    return { apply };
}
