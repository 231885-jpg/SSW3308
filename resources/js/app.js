/**
 * Entry point bundled by Vite (Lab 5).
 * Each feature lives in its own ES module and only activates when its
 * data-* markup is present, so every page can load this one file.
 * No inline onclick handlers and no global variables.
 */
import { initAvailability } from './modules/availability.js';
import { initEventFilter } from './modules/event-filter.js';
import { initRegistrationForm } from './modules/registration-form.js';

initEventFilter();
initRegistrationForm();
initAvailability();
