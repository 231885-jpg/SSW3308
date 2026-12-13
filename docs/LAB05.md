# Lab 5 — Client-side Scripting

Modern JavaScript (ES modules bundled by Vite) enhancing the Blade pages.
Everything still works with JavaScript turned off.

## Commands

```bash
npm install
npm run build        # or: npm run dev (keep it running next to php artisan serve)
npm test             # Vitest + jsdom: tests/js/*.test.js
php artisan test     # includes tests/Feature/EventAvailabilityTest.php
```

## Modules

| File | Responsibility |
|---|---|
| `resources/js/app.js` | Entry point; starts each feature only if its `data-*` markup exists |
| `resources/js/modules/api.js` | `fetchJson()` + `getAvailability()`: checks `response.ok`, handles invalid JSON, network errors, 404/419/422/5xx, lets `AbortError` through |
| `resources/js/modules/event-filter.js` | Instant card filtering by text, category and seats; result count in a polite live region |
| `resources/js/modules/registration-form.js` | Character counter, attendance details, immediate hints, focus to server error summary |
| `resources/js/modules/availability.js` | Live seat check with loading / success / full / empty / error states; aborts and ignores stale requests |

No inline `onclick`, no global variables, no `innerHTML` for user text
(only `textContent`).

## Task-to-file map

| Task | Evidence |
|---|---|
| 1 Modules | `vite.config.js`, `resources/js/app.js`, `resources/js/modules/*`, `@vite` in `layouts/app.blade.php` |
| 2 Progressive filtering | `events/index.blade.php` (`data-event-filter`, `data-event-card`, `data-result-count`), `event-filter.js`, server-side `availability` filter in `EventController@index` + `Event::scopeFilter()` |
| 3 Form enhancement | `events/_registration-form.blade.php` (`data-registration-form`, `data-char-count-for`, `data-hint-for`, `data-attendance-details`), `registration-form.js` |
| 4 Availability JSON | `routes/web.php` (`events.availability`), `app/Http/Controllers/EventAvailabilityController.php`, `availability.js` |
| 5 Failure modes | `manual-test.md`, `tests/js/*.test.js`, `tests/Feature/EventAvailabilityTest.php` |

## JSON endpoint

`GET /events/{id}/availability` → `200`

```json
{ "data": { "id": 1, "title": "Campus Coding Night", "capacity": 5,
            "registered_count": 5, "remaining": 0, "is_full": true } }
```

Unknown or unpublished event → `404 {"message": "..."}`.

## Automated JS tests

- `api.test.js` — success, 404, 422 errors kept, 500 HTML page, invalid JSON, network failure, abort, CSRF header.
- `event-filter.test.js` — text/category/seat filters, empty state, debounced live count.
- `availability.test.js` — empty, loading→success, full, 404 and 500 errors, stale answer ignored, previous request aborted.
- `registration-form.test.js` — character counter, attendance details, email hint, native constraints stop invalid submit, focus to error summary.

Latest output: `docs/evidence/lab05-js-test-output.txt`, `docs/evidence/lab05-test-output.txt`.
