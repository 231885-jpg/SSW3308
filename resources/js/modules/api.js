/**
 * Small fetch wrapper shared by every client-side feature.
 * - always asks Laravel for JSON
 * - checks response.ok instead of assuming success
 * - turns invalid JSON and network failures into readable ApiError objects
 * - lets AbortError through so callers can ignore cancelled requests
 */
export class ApiError extends Error {
    constructor(message, { status = 0, data = null } = {}) {
        super(message);
        this.name = 'ApiError';
        this.status = status;
        this.data = data;
    }
}

export async function fetchJson(url, { method = 'GET', body, csrfToken, signal } = {}) {
    const headers = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    };

    if (body !== undefined) {
        headers['Content-Type'] = 'application/json';
    }

    if (csrfToken) {
        headers['X-CSRF-TOKEN'] = csrfToken;
    }

    let response;
    let text;

    try {
        response = await fetch(url, {
            method,
            headers,
            body: body === undefined ? undefined : JSON.stringify(body),
            credentials: 'same-origin',
            signal,
        });
        text = await response.text();
    } catch (error) {
        if (error?.name === 'AbortError') {
            throw error;
        }

        throw new ApiError('Network problem. Check your connection and try again.', { status: 0 });
    }

    let data = null;

    if (text) {
        try {
            data = JSON.parse(text);
        } catch {
            if (response.ok) {
                throw new ApiError('The server sent a response that could not be read.', { status: response.status });
            }
        }
    }

    if (!response.ok) {
        throw new ApiError(messageFor(response.status, data), { status: response.status, data });
    }

    return data;
}

function messageFor(status, data) {
    if (status === 422 && data?.message) {
        return data.message;
    }

    if (status === 404) {
        return 'That item could not be found.';
    }

    if (status === 419) {
        return 'Your session expired. Refresh the page and try again.';
    }

    if (status >= 500) {
        return 'The server had a problem. Please try again in a moment.';
    }

    return data?.message || `Request failed (${status}).`;
}

/**
 * GET /events/{id}/availability
 */
export function getAvailability(eventId, { signal, baseUrl = '' } = {}) {
    return fetchJson(`${baseUrl}/events/${encodeURIComponent(eventId)}/availability`, { signal });
}
