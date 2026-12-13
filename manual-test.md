# Lab 5 — Manual test matrix (failure modes)

Run with `php artisan serve` and a fresh `php artisan migrate:fresh --seed`.
Open the browser DevTools Console before starting: it must show **no uncaught
errors** during any test.

**Browser used:** __________________ (name + version)

Automated coverage for the same failure paths is in `tests/js/*.test.js`
(`npm test`) and `tests/Feature/EventAvailabilityTest.php` (`php artisan test`).

| # | Case | Steps | Expected result | Actual result |
|---|---|---|---|---|
| F1 | Normal filter | On `/`, type `cloud` in Search | Cards that don't match disappear at once; count reads “Showing N of M events on this page.” | |
| F2 | Filter, no match | Type `zzzz` | “No published events match your filters.” appears; count shows 0 | |
| F3 | Seats filter | Choose Seats = Full | Only full events (e.g. Campus Coding Night) stay visible | |
| F4 | Availability success | In the form, choose an event with seats | “Checking seats…” then “X of Y seats left.” in green | |
| F5 | Slow network | DevTools → Network → throttling **Slow 4G**, choose an event | “Checking seats…” stays visible until the answer arrives; no frozen page | |
| F6 | Rapid changes | With Slow 4G, switch quickly between three events | Only the **last** chosen event's seats are shown; earlier requests show as *(canceled)* in the Network tab | |
| F7 | 404 | Open `/organizer/events` in a second tab, set a published event to **draft**, then choose it in the first tab's form | “This event is no longer open for registration.” in red | |
| F8a | Validation (form) | Register with an email already used for that event | Laravel redirects back (302), keeps your input, shows the error summary; focus moves to the summary | |
| F8b | 422 (JSON) | In the Console run: `await fetch('/registrations',{method:'POST',headers:{Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content}}).then(r=>r.status)` | `422` (JSON clients get field errors instead of a redirect) | |
| F9 | 500 | Stop MySQL in XAMPP, then choose an event in the form | “The server had a problem…” in red; page still usable. Start MySQL again afterwards. | |
| F10 | Invalid client input | Type `abc` in Email, press Tab | Hint “This does not look like an email address yet…” appears immediately | |
| F11 | Character count | Type in Full name | “N characters left” counts down; turns red at 10 or fewer | |
| F12 | Attendance details | Choose Online, then In person | Only the matching details paragraph is shown | |
| F13 | JavaScript disabled | DevTools → ⌘⇧P → “Disable JavaScript”, reload `/` | All cards show; Filter button still filters on the server; both attendance paragraphs show; registration still works | |
| F14 | Console clean | Repeat F1–F12 with Console open | No uncaught errors | |

Fill the **Actual result** column with what you really saw, then commit this file.
