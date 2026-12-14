# SSW3308 Campus Events Portal — Labs 3–6

A fictional Campus Events Portal built with Laravel 12, Blade, Bootstrap 5.3
and MySQL 8.4. Lab 3 added routes, controllers, Blade and validation. Lab 4
replaces the fixed PHP event array with MySQL tables, Eloquent models,
organizer CRUD and a transaction-safe registration process.

Git tags: `lab03`, `lab04`, `lab05`, `lab06` (one per laboratory; `main` = latest).

## Versions

Exact versions on the development machine are in
[`docs/versions.txt`](docs/versions.txt). Requirements: PHP 8.2+, Composer 2,
MySQL 8.4 LTS (8.0.16+ also enforces the CHECK constraints). No Node build is
needed for the CSS — Bootstrap 5.3.3 is loaded from the official CDN with SRI hashes. Node.js 20+ and npm build the JavaScript (Lab 5 onwards).

## Laboratory notes

- Lab 3 — Server programming: see git tag `lab03` and its README.
- Lab 4 — CRUD and MySQL: sections below.
- Lab 5 — Client-side scripting: [docs/LAB05.md](docs/LAB05.md) and [manual-test.md](manual-test.md).
- **Lab 6 — Vue 3 explorer at `/explorer`: [docs/LAB06.md](docs/LAB06.md)** (component tree, JSON contract, tests).

Vue component tree:

```
EventExplorer (state owner)
├── FilterPanel        → emits update:modelValue
├── EventCard (v-for, :key="event.id")  → emits select / register
└── RegistrationPanel  → emits registered / close
```

Test commands: `php artisan test` (PHP feature tests) and `npm test` (JavaScript + Vue tests).

## 1. Create the MySQL database and a least-privilege user (Task 1)

Run once as the MySQL administrator (`mysql -u root -p`). Pick your own
password and never commit it.

```sql
CREATE DATABASE campus_events CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'campus_app'@'localhost' IDENTIFIED BY 'choose-a-strong-password';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES
    ON campus_events.* TO 'campus_app'@'localhost';
FLUSH PRIVILEGES;
```

The application user can only touch the `campus_events` schema. It has no
global privileges, cannot create users and cannot read other databases.

## 2. Set up from a clean clone

```bash
git clone <repository-url> ssw3308-campus-events
cd ssw3308-campus-events
composer install
cp .env.example .env
php artisan key:generate
```

Edit only `.env` (git-ignored):

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=campus_events
DB_USERNAME=campus_app
DB_PASSWORD=your-local-password
```

Then:

```bash
php artisan migrate:status          # proves the MySQL connection works
php artisan migrate:fresh --seed    # schema + 14 fictional events + registrations
npm install
npm run build                       # bundles resources/js (incl. Vue) with Vite
php artisan serve                   # http://127.0.0.1:8000
```

Test (uses an in-memory SQLite database from `phpunit.xml`, so it never
touches your MySQL data):

```bash
php artisan test
```

Inspect the constraints in MySQL (Task 6):

```sql
SHOW CREATE TABLE events\G
SHOW CREATE TABLE registrations\G
```

## Pages

| Area | URL | What it does |
|---|---|---|
| Public | `/` | Published events, search + category filter, pagination, registration form |
| Public | `/events/{id}` | Published event details (draft/cancelled/unknown → 404) |
| Public | `/registrations/confirmation` | Saved registration with reference number |
| Organizer | `/organizer/events` | Paginated table, title search + status filter |
| Organizer | `/organizer/events/create` | Create form |
| Organizer | `/organizer/events/{id}` | Details + registration list |
| Organizer | `/organizer/events/{id}/edit` | Edit form |
| Organizer | `/organizer/events/{id}/delete` | Delete confirmation step |

Route list: [`docs/evidence/lab04-route-list.txt`](docs/evidence/lab04-route-list.txt).
The organizer area has no login yet; authentication and ownership are Lab 7.

## Schema (Task 2)

**events**

| Column | Type | Notes |
|---|---|---|
| id | BIGINT UNSIGNED PK | auto increment |
| title | VARCHAR(150) | required |
| description | TEXT | required |
| category | VARCHAR(50) | indexed; one of Technology, Career, Sustainability, Arts, Sports |
| starts_at | DATETIME | indexed together with status |
| venue | VARCHAR(150) | required |
| capacity | INT UNSIGNED | `CHECK (capacity > 0)` |
| registered_count | INT UNSIGNED, default 0 | `CHECK (registered_count <= capacity)` |
| status | VARCHAR(20), default `draft` | draft / published / cancelled / completed |
| created_at, updated_at | TIMESTAMP | |

**registrations**

| Column | Type | Notes |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| event_id | BIGINT UNSIGNED FK → events.id | `ON DELETE RESTRICT`, `ON UPDATE CASCADE` |
| name | VARCHAR(100) | |
| email | VARCHAR(255) | indexed |
| attendance_mode | VARCHAR(20) | in_person / online |
| created_at, updated_at | TIMESTAMP | |
| | UNIQUE (event_id, email) | one registration per email per event |

**Delete rule — why RESTRICT.** Deleting an event that people have registered
for would either orphan their registrations or silently erase attendance
history. RESTRICT makes MySQL refuse the delete; the organizer is told to set
the status to *cancelled* instead. Events with no registrations can be deleted.

## Data integrity (Task 5)

`RegistrationController@store` runs two writes in one `DB::transaction()`:

1. insert the registration;
2. increase `events.registered_count` by one.

Before writing, the event row is read with `lockForUpdate()`, so two people
cannot take the last seat at the same moment. Inside the transaction the
controller re-checks that the event is published and not full. Duplicate
emails are rejected by the Form Request, and the UNIQUE index catches any
race that slips past validation. If either write fails, both are rolled back
— proven by `test_transaction_rolls_back_when_second_operation_fails`, which
forces write 2 to throw and then checks that write 1 left no row behind.

## Task-to-file map

| Task | Evidence |
|---|---|
| 1 Connect to MySQL | `.env.example` (placeholders only), SQL above, `php artisan migrate:status` |
| 2 Schema | `database/migrations/2026_12_02_000001_create_events_table.php`, `..._000002_create_registrations_table.php` |
| 3 Models + seed | `app/Models/Event.php`, `Registration.php`, `database/factories/*`, `database/seeders/EventSeeder.php` |
| 4 Full CRUD | `routes/web.php`, `app/Http/Controllers/Organizer/EventController.php`, `app/Http/Requests/StoreEventRequest.php`, `UpdateEventRequest.php`, `resources/views/organizer/events/*` |
| 5 Integrity | `app/Http/Controllers/RegistrationController.php`, `app/Http/Requests/StoreRegistrationRequest.php` |
| 6 Fresh database | `migrate:fresh --seed`, `php artisan test`, `SHOW CREATE TABLE` |

## Seed data (Task 3)

`php artisan migrate:fresh --seed` creates 14 events: 8 published (including
the three Lab 1–3 events), 2 draft, 2 cancelled and 2 completed. *Campus
Coding Night* has capacity 5 and is seeded exactly full, so the “event is
full” case can be demonstrated immediately. Every other event receives fewer
registrations than its capacity.

## Automated tests

- `tests/Feature/EventPageTest.php` — public pages: published-only list,
  category filter, detail 200, unknown/draft/non-numeric 404, invalid
  registration 302 with errors, valid registration saved and confirmed,
  escaped output.
- `tests/Feature/EventCrudTest.php` — pagination with preserved filters,
  create (valid, invalid + repopulated form, no mass-assigned counter),
  update (valid, capacity below seats taken rejected, exact boundary allowed),
  delete (needs confirmation, succeeds, blocked when registrations exist),
  registration (saved, duplicate rejected, same email on another event
  allowed, full event rejected, last seat allowed, draft rejected),
  transaction rollback, and database-level unique and foreign-key constraints.

Latest output: [`docs/evidence/lab04-test-output.txt`](docs/evidence/lab04-test-output.txt).

## Manual tests

Run after `migrate:fresh --seed` against MySQL. Fill in **Actual** yourself.

| # | Steps | Expected | Actual |
|---|---|---|---|
| M1 | Open `/organizer/events` | 10 rows per page, pagination links at the bottom | |
| M2 | Filter status = draft, then go to page 2 if present | Filter stays selected and in the URL | |
| M3 | Create an event with valid data | Redirect to details with “was created” message | |
| M4 | Create with empty title and capacity 0 | Error summary, field errors, other values kept | |
| M5 | Edit an event and change the venue | “was updated” message, new venue shown | |
| M6 | Edit an event with registrations, set capacity below seats taken | Capacity error, nothing saved | |
| M7 | Delete an event with no registrations without ticking the box | “Tick the box to confirm” error | |
| M8 | Delete the same event with the box ticked | Redirect to list, “was deleted” message | |
| M9 | Try deleting an event that has registrations | Red message: cannot be deleted, cancel instead | |
| M10 | Register for a published event | Confirmation with reference number; seats left drops by 1 | |
| M11 | Register again with the same email for the same event | Email error: already registered | |
| M12 | Choose Campus Coding Night (full) | Option disabled; a forced request is rejected with “event is full” | |
| M13 | `SHOW CREATE TABLE registrations\G` | Shows FOREIGN KEY … ON DELETE RESTRICT and the UNIQUE key | |
