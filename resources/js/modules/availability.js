import { getAvailability } from './api.js';

/**
 * Live seat availability for the selected event (Lab 5, Task 4).
 *
 * States: empty (no event chosen), loading, success, full, error.
 * When the selection changes quickly, the previous request is aborted and any
 * late answer is ignored, so stale availability is never shown.
 *
 * Markup contract:
 *   select[data-availability-select]
 *   [data-availability-status]   (aria-live="polite")
 */
const STATE_CLASSES = {
    empty: 'text-body-secondary',
    loading: 'text-body-secondary',
    success: 'text-success',
    full: 'text-danger',
    error: 'text-danger',
};

export function initAvailability(root = document, { baseUrl = '' } = {}) {
    const select = root.querySelector('[data-availability-select]');
    const status = root.querySelector('[data-availability-status]');

    if (!select || !status) {
        return null;
    }

    let controller = null;
    let latestRequest = 0;

    const show = (state, text) => {
        status.dataset.state = state;
        status.textContent = text; // textContent only: never innerHTML
        status.classList.remove(...Object.values(STATE_CLASSES));
        status.classList.add(STATE_CLASSES[state]);
    };

    const update = async () => {
        controller?.abort();
        const eventId = select.value;

        if (!eventId) {
            latestRequest += 1;
            show('empty', 'Choose an event to see how many seats are left.');
            return;
        }

        controller = new AbortController();
        const requestId = ++latestRequest;
        show('loading', 'Checking seats…');

        try {
            const response = await getAvailability(eventId, { signal: controller.signal, baseUrl });

            if (requestId !== latestRequest) {
                return; // a newer selection has already taken over
            }

            const seats = response?.data;
            if (!seats || typeof seats.remaining !== 'number') {
                show('error', 'Seat information is unavailable right now. The server will still check when you submit.');
                return;
            }

            if (seats.remaining === 0) {
                show('full', 'Sorry, this event is full.');
            } else {
                show('success', `${seats.remaining} of ${seats.capacity} seats left.`);
            }
        } catch (error) {
            if (error?.name === 'AbortError' || requestId !== latestRequest) {
                return;
            }

            show('error', error.status === 404
                ? 'This event is no longer open for registration.'
                : `${error.message} You can still submit; the server will check.`);
        }
    };

    select.addEventListener('change', update);
    update();

    return { update };
}
