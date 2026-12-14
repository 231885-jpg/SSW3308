import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import EventCard from '../../../resources/js/vue/components/EventCard.vue';

const open = { id: 2, title: 'Intro to Cloud Workshop', category: 'Career', venue: 'Seminar Room A', starts_at: '2027-02-04T14:00:00+08:00', capacity: 30, registered_count: 3, remaining: 27, is_full: false };

describe('EventCard', () => {
    it('emits select and register with the event id', async () => {
        const wrapper = mount(EventCard, { props: { event: open } });

        await wrapper.find('[data-test="select"]').trigger('click');
        await wrapper.find('[data-test="register"]').trigger('click');

        expect(wrapper.emitted('select')).toEqual([[2]]);
        expect(wrapper.emitted('register')).toEqual([[2]]);
    });

    it('disables registration for a full event', () => {
        const wrapper = mount(EventCard, { props: { event: { ...open, remaining: 0, is_full: true } } });

        expect(wrapper.find('[data-test="register"]').attributes('disabled')).toBeDefined();
    });

    it('never mutates the event prop', async () => {
        const event = Object.freeze({ ...open });
        const wrapper = mount(EventCard, { props: { event, selected: true } });

        await wrapper.find('[data-test="register"]').trigger('click');
        expect(event).toEqual(open);
        expect(wrapper.find('article').attributes('aria-current')).toBe('true');
    });
});
