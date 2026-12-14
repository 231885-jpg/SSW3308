# Lab 6 — Web Client Framework (Vue 3)

One Vue 3 application mounted on `#event-explorer` in
`resources/views/explorer.blade.php` (`/explorer`). Blade passes only
configuration (API base URL, CSRF token, category list) through `data-*`
attributes; Vue owns everything inside that element.

## Commands

```bash
npm install
npm run build        # or npm run dev
npm test             # includes tests/js/vue/*.test.js
php artisan test     # includes tests/Feature/EventJsonTest.php
```

## Component tree

```
EventExplorer.vue            state owner: filters, events, meta, status, selectedId
├── FilterPanel.vue          props: modelValue, categories → emits update:modelValue (new object)
├── EventCard.vue  (v-for, :key="event.id")
│                            props: event (validated), selected → emits select(id), register(id)
└── RegistrationPanel.vue    props: event, api → emits registered(updatedEvent), close
services/events-api.js       listEvents(filters), register(payload) — built on Lab 5's fetchJson()
```

- Children never change their props: FilterPanel edits a local copy and emits
  a new object; EventExplorer replaces an event object after registration.
- `ref` / `computed` / `onMounted` drive loading, empty, error and retry states.
- Filters are mirrored in the URL (`?q=&category=&availability=&page=`) with
  `history.pushState`; a `popstate` listener reloads them, so refresh and the
  Back button keep the same view.

## JSON contract

`GET /json/events?q=&category=&availability=available|full&page=` →
`EventResource::collection(...)` (6 per page):

```json
{ "data": [ { "id": 2, "title": "...", "category": "Career", "venue": "...",
              "starts_at": "2027-02-04T14:00:00+00:00", "capacity": 30,
              "registered_count": 3, "remaining": 27, "is_full": false,
              "url": "http://127.0.0.1:8000/events/2" } ],
  "links": { ... }, "meta": { "current_page": 1, "last_page": 2, "per_page": 6, "total": 8 } }
```

`POST /registrations` with `Accept: application/json` and `X-CSRF-TOKEN`:

- `201 { "message": "Registration received.", "data": { "id": 77, "event": { ...EventResource } } }`
- `422 { "message": "...", "errors": { "email": ["..."], "terms": ["..."] } }` — the
  same Form Request and transaction as the HTML form, so the server stays the authority.

## Task-to-file map

| Task | Evidence |
|---|---|
| 1 Mount one Vue app | `vite.config.js` (`@vitejs/plugin-vue`), `resources/js/explorer.js`, `resources/views/explorer.blade.php` |
| 2 Component tree | `resources/js/vue/EventExplorer.vue`, `components/EventCard.vue`, `FilterPanel.vue`, `RegistrationPanel.vue`, this file |
| 3 Load and filter | `EventExplorer.vue` (`load()`, URL sync), `app/Http/Controllers/EventJsonController.php`, `app/Http/Resources/EventResource.php` |
| 4 Registration | `RegistrationPanel.vue`, `services/events-api.js`, JSON branch in `RegistrationController@store` |
| 5 Verify | `tests/js/vue/*.test.js`, `tests/Feature/EventJsonTest.php`, manual checks below |

## Automated tests

- `EventExplorer.test.js` — loading → cards, API failure + retry, empty state,
  filters sent to API and URL, filters restored on reload, Back button, select
  shows details, 422 mapped to fields with focus on the summary, success updates
  seats without reloading the list.
- `EventCard.test.js` — emits select/register, full event disabled, prop never mutated.
- `events-api.test.js` — query string, list URL, JSON POST with CSRF token.

## Manual checks (fill in Actual)

| # | Steps | Expected | Actual |
|---|---|---|---|
| V1 | Open `/explorer` | Spinner, then event cards | |
| V2 | Choose category, then press browser Back | Filter and list return to the previous state | |
| V3 | Reload with `?availability=full` in the URL | Seats filter shows “Full”, only full events | |
| V4 | Stop MySQL in XAMPP, click Search | Red error with “Try again”; start MySQL, click Try again → list returns | |
| V5 | Register with an empty form | Summary gets focus; each field shows its own error | |
| V6 | Register correctly | Success message with reference; seats on the card drop by 1 without page reload | |
| V7 | Keyboard only (Tab / Shift+Tab / Enter / Space) | Every control reachable and usable, focus always visible | |
| V8 | Browser zoom 200% | No horizontal page scrolling; everything usable | |
| V9 | DevTools Console during V1–V8 | No Vue warnings and no errors | |
