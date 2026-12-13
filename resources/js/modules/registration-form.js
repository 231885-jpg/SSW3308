/**
 * Registration form enhancements (Lab 5, Task 3).
 *
 * Nothing here replaces validation: the HTML constraints (required, maxlength,
 * type="email") stay in the markup and Laravel's StoreRegistrationRequest is
 * still the final authority.
 *
 * Markup contract (events/_registration-form.blade.php):
 *   form[data-registration-form]
 *   [data-char-count-for="<input id>"]          remaining-characters text
 *   [data-hint-for="<input id>"]                immediate hint text
 *   [data-attendance-details="in_person|online"] extra details for one mode
 *   #error-summary                              server error summary (only after a failed POST)
 */
const HINTS = {
    valueMissing: 'This field is required.',
    typeMismatch: 'This does not look like an email address yet (example: name@example.com).',
    tooShort: 'Please enter a little more.',
    tooLong: 'This is too long.',
};

export function hintFor(input) {
    const { validity } = input;

    if (validity.valid) {
        return '';
    }

    for (const key of Object.keys(HINTS)) {
        if (validity[key]) {
            return HINTS[key];
        }
    }

    return input.validationMessage || 'Please check this field.';
}

function initCharCounters(form) {
    for (const counter of form.querySelectorAll('[data-char-count-for]')) {
        const input = form.querySelector(`#${counter.dataset.charCountFor}`);

        if (!input || input.maxLength < 0) {
            continue;
        }

        const update = () => {
            const left = input.maxLength - input.value.length;
            counter.textContent = `${left} ${left === 1 ? 'character' : 'characters'} left`;
            counter.classList.toggle('text-danger', left <= 10);
        };

        input.addEventListener('input', update);
        update();
    }
}

function initAttendanceDetails(form) {
    const details = [...form.querySelectorAll('[data-attendance-details]')];
    const radios = [...form.querySelectorAll('input[name="attendance_mode"]')];

    if (details.length === 0 || radios.length === 0) {
        return;
    }

    const update = () => {
        const chosen = radios.find((radio) => radio.checked)?.value ?? '';

        for (const panel of details) {
            panel.hidden = panel.dataset.attendanceDetails !== chosen;
        }
    };

    for (const radio of radios) {
        radio.addEventListener('change', update);
    }

    update();
}

function initHints(form) {
    const hints = [...form.querySelectorAll('[data-hint-for]')];

    const show = (hint) => {
        const input = form.querySelector(`#${hint.dataset.hintFor}`);
        if (input) {
            hint.textContent = hintFor(input);
        }
    };

    for (const hint of hints) {
        const input = form.querySelector(`#${hint.dataset.hintFor}`);
        if (!input) {
            continue;
        }

        let touched = false;
        input.addEventListener('blur', () => {
            touched = true;
            show(hint);
        });
        input.addEventListener('input', () => {
            if (touched) {
                show(hint);
            }
        });
    }

    return () => hints.forEach(show);
}

export function initRegistrationForm(root = document) {
    const form = root.querySelector('[data-registration-form]');

    if (!form) {
        return null;
    }

    initCharCounters(form);
    initAttendanceDetails(form);
    const showAllHints = initHints(form);

    // Use the browser's own constraint checks for instant feedback,
    // but let valid forms go to the server as normal.
    form.addEventListener('submit', (event) => {
        if (!form.checkValidity()) {
            event.preventDefault();
            showAllHints();
            form.querySelector(':invalid')?.focus();
        }
    });

    // After a failed server submission, move focus to the error summary.
    const summary = root.querySelector('#error-summary');
    if (summary) {
        summary.focus();
    }

    return { form };
}
