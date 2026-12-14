import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import EventExplorer from '../../../resources/js/vue/EventExplorer.vue';
import { ApiError } from '../../../resources/js/modules/api.js';

const EVENTS = [
    { id: 1, title: 'Campus Coding Night', category: 'Technology', venue: 'Lab 2', description: 'Pairs.', starts_at: '2027-01-14T19:00:00+08:00', capacity: 5, registered_count: 5, remaining: 0, is_full: true },
    { id: 2, title: 'Intro to Cloud Workshop', category: 'Career', venue: 'Seminar Room A', description: 'Servers.', starts_at: '2027-02-04T14:00:00+08:00', capacity: 30, registered_count: 3, remaining: 27, is_full: false },
];

function page(data = EVENTS, meta = {}) {
    return { data, meta: { current_page: 1, last_page: 1, total: data.length, ...meta } };
}

function makeApi(overrides = {}) {
    return {
        listEvents: vi.fn().mockResolvedValue(page()),
        register: vi.fn(),
        ...overrides,
    };
}

function mountExplorer(api) {
    return mount(EventExplorer, {
        props: { api, categories: ['Technology', 'Career', 'Arts'] },
        attachTo: document.body,
    });
}

beforeEach(() => {
    window.history.replaceState(null, '', '/explorer');
});

afterEach(() => {
    document.body.innerHTML = '';
});

describe('EventExplorer', () => {
    it('shows a loading state, then one card per event keyed by database id', async () => {
        const api = makeApi();
        const wrapper = mountExplorer(api);

        expect(wrapper.find('[data-test="loading"]').exists()).toBe(true);

        await flushPromises();
        const cards = wrapper.findAll('[data-test="event-card"]');
        expect(cards).toHaveLength(2);
        expect(wrapper.find('[data-test="announcement"]').text()).toBe('2 events found.');
        wrapper.unmount();
    });

    it('shows an error with a working retry when the API fails', async () => {
        const api = makeApi({
            listEvents: vi.fn()
                .mockRejectedValueOnce(new ApiError('The server had a problem. Please try again in a moment.', { status: 500 }))
                .mockResolvedValueOnce(page()),
        });
        const wrapper = mountExplorer(api);
        await flushPromises();

        expect(wrapper.find('[data-test="error"]').text()).toContain('The server had a problem');

        await wrapper.find('[data-test="retry"]').trigger('click');
        await flushPromises();

        expect(api.listEvents).toHaveBeenCalledTimes(2);
        expect(wrapper.findAll('[data-test="event-card"]')).toHaveLength(2);
        wrapper.unmount();
    });

    it('shows an empty state when nothing matches', async () => {
        const wrapper = mountExplorer(makeApi({ listEvents: vi.fn().mockResolvedValue(page([])) }));
        await flushPromises();

        expect(wrapper.find('[data-test="empty"]').exists()).toBe(true);
        wrapper.unmount();
    });

    it('sends filters to the API and mirrors them in the URL', async () => {
        const api = makeApi();
        const wrapper = mountExplorer(api);
        await flushPromises();

        await wrapper.find('[data-test="category"]').setValue('Career');
        await flushPromises();

        expect(api.listEvents).toHaveBeenLastCalledWith(
            expect.objectContaining({ category: 'Career', page: 1 }),
            expect.anything(),
        );
        expect(window.location.search).toBe('?category=Career');
        wrapper.unmount();
    });

    it('restores filters from the URL on reload', async () => {
        window.history.replaceState(null, '', '/explorer?category=Arts&availability=available&page=2');
        const api = makeApi();
        const wrapper = mountExplorer(api);
        await flushPromises();

        expect(api.listEvents).toHaveBeenCalledWith(
            { q: '', category: 'Arts', availability: 'available', page: 2 },
            expect.anything(),
        );
        expect(wrapper.find('[data-test="category"]').element.value).toBe('Arts');
        wrapper.unmount();
    });

    it('reloads the previous filters when the browser Back button is used', async () => {
        const api = makeApi();
        const wrapper = mountExplorer(api);
        await flushPromises();

        await wrapper.find('[data-test="category"]').setValue('Career');
        await flushPromises();

        window.history.replaceState(null, '', '/explorer'); // simulate where Back lands
        window.dispatchEvent(new PopStateEvent('popstate'));
        await flushPromises();

        expect(api.listEvents).toHaveBeenLastCalledWith(
            expect.objectContaining({ category: '' }),
            expect.anything(),
        );
        wrapper.unmount();
    });

    it('selecting an event shows its details', async () => {
        const wrapper = mountExplorer(makeApi());
        await flushPromises();

        await wrapper.findAll('[data-test="select"]')[1].trigger('click');

        expect(wrapper.find('[data-test="details"]').text()).toContain('Intro to Cloud Workshop');
        wrapper.unmount();
    });

    it('maps 422 errors to fields and moves focus to the summary', async () => {
        const api = makeApi({
            register: vi.fn().mockRejectedValue(new ApiError('The email field is required.', {
                status: 422,
                data: {
                    message: 'The email field is required. (and 1 more error)',
                    errors: {
                        email: ['The email field is required.'],
                        terms: ['You must accept the terms before registering.'],
                    },
                },
            })),
        });
        const wrapper = mountExplorer(api);
        await flushPromises();

        await wrapper.findAll('[data-test="register"]')[1].trigger('click');
        await wrapper.find('[data-test="name"]').setValue('Aina Test');
        await wrapper.find('form[novalidate]').trigger('submit');
        await flushPromises();

        expect(wrapper.find('[data-test="email-error"]').text()).toBe('The email field is required.');
        expect(wrapper.find('[data-test="email"]').classes()).toContain('is-invalid');
        expect(wrapper.find('[data-test="summary"]').text()).toContain('Please correct 2 problems');
        expect(document.activeElement).toBe(wrapper.find('[data-test="summary"]').element);
        wrapper.unmount();
    });

    it('updates the seat count after a successful registration without reloading', async () => {
        const updated = { ...EVENTS[1], registered_count: 4, remaining: 26 };
        const api = makeApi({
            register: vi.fn().mockResolvedValue({ message: 'Registration received.', data: { id: 77, event: updated } }),
        });
        const wrapper = mountExplorer(api);
        await flushPromises();

        await wrapper.findAll('[data-test="register"]')[1].trigger('click');
        await wrapper.find('[data-test="name"]').setValue('Aina Test');
        await wrapper.find('[data-test="email"]').setValue('aina@example.test');
        await wrapper.find('[data-test="mode-in"]').setValue(true);
        await wrapper.find('[data-test="terms"]').setValue(true);
        await wrapper.find('form[novalidate]').trigger('submit');
        await flushPromises();

        expect(api.register).toHaveBeenCalledWith({
            name: 'Aina Test',
            email: 'aina@example.test',
            event_id: 2,
            attendance_mode: 'in_person',
            terms: true,
        });
        expect(wrapper.find('[data-test="success"]').text()).toContain('#77');
        expect(wrapper.findAll('[data-test="seats"]')[0].text()).toBe('26 seats left');
        expect(api.listEvents).toHaveBeenCalledTimes(1); // no full reload
        wrapper.unmount();
    });
});
