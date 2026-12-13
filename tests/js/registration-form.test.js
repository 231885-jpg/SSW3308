import { describe, expect, it } from 'vitest';
import { hintFor, initRegistrationForm } from '../../resources/js/modules/registration-form.js';

function render({ withServerErrors = false } = {}) {
    document.body.innerHTML = `
        ${withServerErrors ? '<div id="error-summary" tabindex="-1">Please correct 1 problem</div>' : ''}
        <form data-registration-form novalidate>
            <input id="name" name="name" maxlength="100" minlength="2" required>
            <div data-char-count-for="name"></div>
            <div data-hint-for="name"></div>
            <input id="email" name="email" type="email" required>
            <div data-hint-for="email"></div>
            <input type="radio" name="attendance_mode" id="m1" value="in_person">
            <input type="radio" name="attendance_mode" id="m2" value="online">
            <div data-attendance-details="in_person">In person details</div>
            <div data-attendance-details="online">Online details</div>
            <button type="submit">Send</button>
        </form>
    `;
    return document.querySelector('form');
}

describe('initRegistrationForm', () => {
    it('shows remaining characters and updates while typing', () => {
        const form = render();
        initRegistrationForm();
        const counter = form.querySelector('[data-char-count-for]');

        expect(counter.textContent).toBe('100 characters left');
        const name = form.querySelector('#name');
        name.value = 'Aina';
        name.dispatchEvent(new Event('input'));
        expect(counter.textContent).toBe('96 characters left');
    });

    it('reveals only the details for the chosen attendance mode', () => {
        const form = render();
        initRegistrationForm();
        const [inPerson, online] = form.querySelectorAll('[data-attendance-details]');

        expect(inPerson.hidden).toBe(true);
        expect(online.hidden).toBe(true);

        const radio = form.querySelector('#m2');
        radio.checked = true;
        radio.dispatchEvent(new Event('change'));
        expect(online.hidden).toBe(false);
        expect(inPerson.hidden).toBe(true);
    });

    it('gives an immediate hint after leaving an invalid email field', () => {
        const form = render();
        initRegistrationForm();
        const email = form.querySelector('#email');
        email.value = 'not-an-email';
        email.dispatchEvent(new Event('blur'));

        expect(form.querySelector('[data-hint-for="email"]').textContent).toMatch(/email address/);
        expect(hintFor(email)).not.toBe('');
    });

    it('keeps native constraints: an invalid form is stopped and focus moves to the first problem', () => {
        const form = render();
        initRegistrationForm();

        const submit = new Event('submit', { cancelable: true });
        form.dispatchEvent(submit);

        expect(submit.defaultPrevented).toBe(true);
        expect(document.activeElement).toBe(form.querySelector('#name'));
        expect(form.querySelector('#name').hasAttribute('required')).toBe(true);
    });

    it('moves focus to the server error summary after a failed submission', () => {
        render({ withServerErrors: true });
        initRegistrationForm();

        expect(document.activeElement.id).toBe('error-summary');
    });
});
