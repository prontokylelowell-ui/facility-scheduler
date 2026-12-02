# Word of Life Camp & Conference Center — System Reviewer (File-by-File)

> Study/reviewer aid for the COMP 016 / COMP 018 Midterm Project.
> Every application file in this folder is listed with **what it does** and **how it connects** to the rest of the system.
> Excludes `vendor/`, `node_modules/`, `.git/`, and compiled caches (these are framework/third-party, not our code).

---

## 0. The Big Picture (read this first)

**What it is:** A web-based reservation system for the **Word of Life Camp & Conference Center** (Brgy. Perez, Calauan, Laguna). Guests register, browse facilities, and request bookings. Admins approve/reject them. Double-booking is impossible because the rule is enforced **in PostgreSQL**, not only in PHP.

**Tech stack:** Laravel 12 (PHP 8.3) · PostgreSQL · Blade templates · hand-written CSS · vanilla JS.

**Request lifecycle (memorize this chain):**

```
Browser
  └─ public/index.php                (front controller: boots Laravel)
       └─ bootstrap/app.php          (builds app, registers middleware aliases)
            └─ routes/web.php        (picks the route)
                 └─ Middleware        auth → set.rls → role:app_admin
                      └─ Controller    app/Http/Controllers/Web/*
                           └─ Model    app/Models/* (Eloquent)
                                └─ PostgreSQL  (connects as app_user + RLS)
                           └─ View     resources/views/*.blade.php
       ← HTML response back to Browser
```

**Two parallel entry surfaces** share the same models + database rules:

| Surface | Routes file | Controllers | Output |
|---|---|---|---|
| Web UI | `routes/web.php` | `app/Http/Controllers/Web/*` | Blade HTML |
| JSON API | `routes/api.php` | `app/Http/Controllers/*` (root) | JSON |

**Three database roles (from migration 000011 + `database/sql/`):**

| Role | Who | Access |
|---|---|---|
| `app_user` | the running app (`.env`) | least privilege: read catalogue, write own bookings |
| `app_admin` | elevated when an admin logs in | full DML (via `SET ROLE app_admin`) |
| `report_viewer` | reporting only | SELECT on views |

**Seeded logins (for demo):** `admin@pup.edu.ph` / `admin123` · `report@pup.edu.ph` / `report123` · any guest e.g. `juan.delacruz@gmail.com` / `password123`.

---

## 1. Root & Meta Files

| File | What it is / how it connects |
|---|---|
| `.env` | **Not committed.** The runtime secret file read by `config/*`. Sets `APP_NAME="Word of Life Camp & Conference Center"`, `DB_USERNAME=app_user`, `DB_PASSWORD=app_user_pass_2026`, `SESSION_DRIVER=file`. The app connects to Postgres as the limited `app_user` role from here. |
| `.env.example` | Committed template of the above. Its comment block explains that migrations must be run as the `postgres` superuser while the runtime uses `app_user`. |
| `.gitignore` | Keeps `vendor/`, `node_modules/`, `.env`, logs, cached views, and `backups/*.dump` out of Git. |
| `composer.json` | Declares the dependency set (`laravel/framework ^12`, dev: `pint`, `phpunit`, `faker`) and the PSR-4 autoload maps (`App\` → `app/`, `Database\Factories\` → `database/factories/`). |
| `composer.lock` | Exact resolved versions of every package; guarantees the same install everywhere. |
| `artisan` | The Laravel CLI entry script (`php artisan serve`, `migrate`, `db:seed`). Calls into `bootstrap/app.php`. |
| `backup.bat` | Windows `pg_dump -Fc` backup script. Writes a timestamped `.dump` + `.log` into `backups/` and prints restore instructions. Pairs with `database/sql/04_backup_restore_proof.sql`. |
| `backup.sh` | Bash twin of `backup.bat` for Linux/macOS (`set -euo pipefail`, same `pg_dump -Fc`). |

---

## 2. `bootstrap/` — Application Bootstrapping

| File | What it does / how it connects |
|---|---|
| `bootstrap/app.php` | **The heart of the wiring.** Builds the `Application`, registers the middleware **aliases** (`auth`, `role`, `set.rls`) used by the routes, and prepends `StartSession` to the `api` group so the session-based API auth works. Also declares the web/api route files and the `web`/`api` groups. |
| `bootstrap/providers.php` | Lists the app's service providers (Laravel 11+ slim skeleton). Contains only `AppServiceProvider`; framework providers are auto-registered. |

---

## 3. `routes/` — URL → Controller Mapping

| File | What it does / how it connects |
|---|---|
| `routes/web.php` | **Blade UI routes.** `'/'` redirects to facilities. A `guest` group holds login/register. An `auth`+`set.rls` group holds logout, facilities read, and bookings; nested `role:app_admin` groups lock facility writes and approve/reject. Names here (`facilities.index`, `bookings.store`, …) are what every Blade view's `route()` helper calls. |
| `routes/api.php` | **JSON API routes**, same models/policies as the web. Public: register/login/facility read + availability. `auth`+`set.rls` group: logout, `/me`, bookings CRUD, admin-only approve/reject and facility writes. |
| `routes/console.php` | Console-only routes; keeps Laravel's demo `inspire` command. Not used by the app logic. |

---

## 4. `config/` — Configuration (read by `env()`)

| File | What it does / how it connects |
|---|---|
| `config/app.php` | App name (`Word of Life Camp & Conference Center`), env, debug, timezone (`UTC`), locale, encryption cipher/key. |
| `config/auth.php` | **Both `web` and `api` guards use the `session` driver**, both backed by the `users` provider → `App\Models\User`. This is why the app is "token-free" and why `StartSession` matters on the API. |
| `config/database.php` | The `pgsql` connection: host/port/db/`app_user` credentials, `search_path = public`, `sslmode = prefer`. Default connection is `pgsql`. |
| `config/session.php` | File-based sessions, cookie name `fs_session`, `http_only`, `same_site=lax`, 120-min lifetime. |
| `config/cache.php` | File cache, key prefix `facility_scheduler_`. |
| `config/view.php` | Where Blade views (`resources/views`) and compiled views (`storage/framework/views`) live. |
| `config/hashing.php` | Password hashing (bcrypt by default) — used by `Hash::make()` in registration/seeding. |
| `config/logging.php` | Log channel/level (`stack`); writes to `storage/logs`. |
| `config/mail.php` | Mailer config. The runtime `.env` points it at **SMTP** (`MAIL_MAILER=smtp`, host `mailpit`), while `.env.example` ships the `log` driver. Not used by app logic but kept complete. |
| `config/filesystems.php` | Local disk + storage paths — keeps the skeleton complete. |

---

## 5. `public/` — Web Server Entry

| File | What it does / how it connects |
|---|---|
| `public/index.php` | The **single front controller**. Every HTTP request hits this file: it loads the Composer autoloader, requires `bootstrap/app.php`, resolves the HTTP Kernel, handles the request, and sends the response. Document root for `php artisan serve`. |

---

## 6. `app/Http/Middleware/` — Request Guards

| File | What it does / how it connects |
|---|---|
| `Authenticate.php` | Extends Laravel's auth middleware; `redirectTo()` sends unauthenticated **browser** requests to `route('login')` (JSON requests get a 401 instead). Registered as alias `auth`. |
| `EnsureUserHasRole.php` | **Role guard.** `role:app_admin` (alias `role`) checks `Auth::user()->role->name` against the allowed list in `roles` table; aborts 403 otherwise. Used by the admin-only route groups. |
| `SetAppUserIdForRls.php` | **The RLS bridge (alias `set.rls`).** On each authenticated request it runs `set_config('app.user_id', <id>, false)` so Postgres RLS policies know who the caller is, then `SET ROLE app_admin` for admins / `RESET ROLE` for everyone else. Without this, every bookings query would return nothing (or everything). |

---

## 7. `app/Http/Controllers/Web/` — Blade Controllers

| File | What it does / how it connects |
|---|---|
| `LoginController.php` | Form/session auth for the UI: `showLogin`, `login` (`Auth::attempt` + sets `app.user_id`), `showRegister`, `register` (forces role to `app_user`), `logout`. The **web twin** of `AuthController`. Renders `auth.login` / `auth.register`. |
| `FacilityPageController.php` | Blade CRUD for facilities: `index` (search + type filter + paginated, eager-loads `facilityType`+`foodOptions`), `store`, `update` (both validate `address`/`map_url`), `destroy` (catches FK RESTRICT). Feeds `facilities.index` view. |
| `BookingPageController.php` | Blade CRUD for bookings: `index` (own bookings for guests, all + status filter for admins; eager-loads facility+foodOptions, facilitator, foodPackage, paymentMethod, activities; passes the catalogue lists to the view), `store` (validates guest_count/facilitator/food package/payment/activities, enforces `guest_count <= capacity`, syncs activities, sends the confirmation **email**, flashes the `popup`), `cancel`, `approve`, `reject` (each with server-side status guards). Feeds `bookings.index` view. |

---

## 8. `app/Http/Controllers/` — JSON API Controllers

| File | What it does / how it connects |
|---|---|
| `Controller.php` | Base controller; pulls in `AuthorizesRequests` + `ValidatesRequests`. All controllers extend it. |
| `AuthController.php` | **API twin** of `LoginController`: `register`, `login`, `logout`, `me` returning JSON. Uses `set_config()` for RLS and `session()->regenerate()`. |
| `FacilityController.php` | JSON facilities: `index`, `show` (both include `foodOptions`), `availability` (calls the DB function `is_facility_available`), `store/update/destroy` (admin; validate `address`/`map_url`). Same models as the web controller. |
| `BookingController.php` | JSON bookings: `index` (filters + pagination, eager-loads the new relations), `store` (availability check + guest_count/capacity + add-on validation, creates in a transaction, syncs activities, returns 201), `show`, `approve`, `reject`, `cancel`. Enforces the same pending-only rules as the web controller. |

---

## 9. `app/Models/` — Eloquent Models (the M in MVC)

| File | Table | Key connections |
|---|---|---|
| `Role.php` | `roles` | `hasMany(User)`. Source of truth for role names referenced by middleware and RLS. |
| `User.php` | `users` | Implements Laravel's `Authenticatable`; `belongsTo(Role)`, `hasMany(Booking)`, `isAdmin()`, `getFullNameAttribute()` (`full_name`). Used by both auth controllers. |
| `FacilityType.php` | `facility_types` | `hasMany(Facility)`. Categories: Swimming Pool, Function Hall, Cabin / Accommodation, Sports Facility, Camp Grounds, Riverside. |
| `Facility.php` | `facilities` | `belongsTo(FacilityType)`, `hasMany(OperatingHour, BlackoutDate, Booking)`, `belongsToMany(FoodOption)` (pivot `facility_food_option`); `address`/`map_url` columns; `isAvailable()` calls the DB function, `isBusy()` checks current usage. Central entity #1. |
| `OperatingHour.php` | `operating_hours` | `belongsTo(Facility)`. Open/close per `day_of_week` (1=Mon…7=Sun) — consumed inside `is_facility_available()`. |
| `BlackoutDate.php` | `blackout_dates` | `belongsTo(Facility)`. Whole-facility or global unavailable dates; checked by `is_facility_available()`. |
| `Booking.php` | `bookings` | **Core entity #2.** `belongsTo(User, Facility, Facilitator, FoodPackage, PaymentMethod)`, `belongsToMany(Activity)` (pivot `booking_activity`), `hasMany(BookingStatusLog)`; status constants + `validStatuses()`; `approve()/reject()/cancel()`; new `guest_count` column. The exclusion constraint `no_overlap` protects this table. |
| `Facilitator.php` | `facilitators` | Booking add-on: `hasMany(Booking)`. A staff member (specialization, phone, email) assignable to a booking. |
| `FoodOption.php` | `food_options` | On-site meal option (meal_type, price): `belongsToMany(Facility)` via `facility_food_option`. Shown per facility on the booking form. |
| `FoodPackage.php` | `food_packages` | Set meal bundle with `price_per_head`/`min_guests`/`inclusions`: `hasMany(Booking)`. |
| `Activity.php` | `activities` | Add-on activity (price, duration): `belongsToMany(Booking)` via `booking_activity`. |
| `PaymentMethod.php` | `payment_methods` | Payment option (Online Payment / Cash on Arrival) with instructions: `hasMany(Booking)`. |
| `BookingStatusLog.php` | `booking_status_log` | `belongsTo(Booking)`, `belongsTo(User, 'changed_by_user_id')`. Overrides `$table` (singular) and disables timestamps. Written automatically by the DB trigger. |

---

## 10. `app/Providers/`

| File | What it does / how it connects |
|---|---|
| `AppServiceProvider.php` | Empty register/boot hooks — the place to add global bindings later. Registered via `bootstrap/providers.php`. |

---

## 10b. `app/Mail/` — Outbound Email

| File | What it does / how it connects |
|---|---|
| `BookingConfirmation.php` | Mailable sent after a guest submits a booking. `__construct(Booking $booking)`; `envelope()` sets the subject (booking request received + facility name); `content()` renders `emails.booking-confirmation`. Sent best-effort from `BookingPageController::store()` via `Mail::to(Auth::user()->email)` inside a `try/catch` so a mail failure never blocks the booking. |

---

## 11. `database/migrations/` — Schema (run in filename order)

| File | Creates / does | Connects to |
|---|---|---|
| `..._000000_create_roles_table.php` | `roles` table (schema only — the 3 role rows are seeded by `DatabaseSeeder`). | Referenced by `users.role_id`, middleware, RLS. |
| `..._000001_create_users_table.php` | `users` table; FK `role_id` → `roles` (RESTRICT). | Login/register controllers. |
| `..._000002_create_facility_types_table.php` | `facility_types` table (schema only — the 6 camp categories are seeded by `DatabaseSeeder`). | `facilities.facility_type_id`. |
| `..._000003_create_facilities_table.php` | `facilities` (name unique, type FK, location, capacity, is_active). | Core entity #1. |
| `..._000004_create_operating_hours_table.php` | `operating_hours` + CHECK `day_of_week BETWEEN 1 AND 7` and `close_time > open_time`. | Read by `is_facility_available()`. |
| `..._000005_create_blackout_dates_table.php` | `blackout_dates` (nullable facility = global). | Read by `is_facility_available()`. |
| `..._000006_create_bookings_table.php` | `bookings` + indexes + CHECK (`end_time > start_time`, status list). | Core entity #2; trigger + exclusion constraint attach here. |
| `..._000007_create_booking_status_log_table.php` | `booking_status_log` audit table. | Target of the trigger. |
| `..._000008_add_exclusion_constraint.php` | Enables `btree_gist` and adds the **`no_overlap` GiST exclusion constraint** (blocks overlapping pending/approved bookings per facility). | The DB-level double-booking defense. |
| `..._000009_create_availability_function.php` | Creates **`is_facility_available()`** (`SECURITY DEFINER`) — checks operating hours + overlaps + blackouts. | Called by `Facility::isAvailable()` and the API `availability` endpoint. |
| `..._000010_create_status_trigger.php` | Creates **`log_booking_status_change()`** + trigger on `bookings` INSERT/UPDATE. | Auto-writes `booking_status_log`. |
| `..._000011_create_roles_rls_and_views.php` | Creates the 3 Postgres LOGIN roles, GRANTs (least privilege), **RLS policies** on `bookings`/`booking_status_log`, and the 2 reporting **views**. | Ties the app identity (`app_user`) to DB security. |
| `..._000012_create_resort_catalogs_and_booking_details.php` | Creates the **camp catalogues** (`facilitators`, `food_options`, `food_packages`, `activities`, `payment_methods`) + pivots (`facility_food_option`, `booking_activity`); adds `facilities.address/map_url` and `bookings.guest_count/facilitator_id/food_package_id/payment_method_id` (+ `guest_count` CHECK); issues the GRANTs/RLS that `000011` could not (its table list was hardcoded). | The 7 booking features; grants + RLS for the new tables. |

---

## 12. `database/seeders/`

| File | What it does / how it connects |
|---|---|
| `DatabaseSeeder.php` | Seeds the **reference data** first (3 roles + 6 facility types), then 1 admin + 1 report viewer + 6 guests, **14 Word of Life Laguna Camp facilities** (with `address`/`map_url`), operating hours for all 7 days, 2 blackout dates, and ~30 bookings (skipping overlap conflicts). Also seeds the camp catalogues from the client's published data — 6 facilitators, 4 food options, 7 food packages (real rates), 6 activities, 2 payment methods — links food options to facilities, and attaches activities/food/facilitator/payment/guest_count to bookings. Sets `app.user_id` while seeding so RLS policies allow the inserts. |

## 13. `database/factories/`

| File | What it does / how it connects |
|---|---|
| `UserFactory.php` | Fakes users; `admin()` / `reportViewer()` states map to real role ids. |
| `FacilityTypeFactory.php` | Fakes facility types. |
| `FacilityFactory.php` | Fakes facilities; `ofType()` helper. |
| `BookingFactory.php` | Fakes bookings; `pending()/approved()/rejected()/cancelled()` states. |
| `.gitignore` | Ignores nothing meaningful; keeps the folder tracked. |

## 14. `database/sql/` — Standalone DB Scripts (no-PHP demo path)

| File | What it does / how it connects |
|---|---|
| `00_master_setup.sql` | **Full DB from scratch**: creations, constraints, the exclusion constraint, functions, trigger, roles/GRANTs/RLS, views, and seed data — for demoing the database without `php artisan migrate`. |
| `01_explain_analyze_demo.sql` | `EXPLAIN ANALYZE` runs showing index usage + lists the table's indexes and constraints (defense evidence). |
| `02_constraints_triggers_functions.sql` | Live demos that **fail-proof** the CHECK constraints, the `no_overlap` exclusion, the availability function, and the audit trigger. |
| `03_roles_rls_demo.sql` | `SET ROLE` demos proving RLS (users see only their own bookings), admin bypass, and report_viewer read-only; prints grants + policies. |
| `04_backup_restore_proof.sql` | Row-count "before/after" proof for the `pg_dump`/`pg_restore` flow, plus logical-vs-physical backup talking points. |

---

## 15. `resources/views/` — Blade Templates (the V in MVC)

| File | What it does / how it connects |
|---|---|
| `layouts/app.blade.php` | **Master layout**: `<head>`, Inter font, the whole design system in `<style>` (variables, nav, cards, tables, alerts). Every other view `@extends` it and fills `@section('content')`. Also renders flash `success`/`error` messages. |
| `partials/pagination.blade.php` | Reusable styled pager (`@include`d by facilities/bookings index). Reads a `$paginator`. |
| `auth/login.blade.php` | Login screen: split layout, `@csrf` form posting to `login`, validation errors, demo-credential panel. |
| `auth/register.blade.php` | Registration screen: name/email/password + confirmation, posts to `register`. |
| `facilities/index.blade.php` | Facilities page: guest hero + read-only table; admin add-form + Delete; search + type filter; pagination partial. Calls `facilities.store/destroy` routes. Admin form now captures **address** + **map link**; the table shows an **On-site food** column and a Location cell with address + "View map". |
| `bookings/index.blade.php` | Bookings page: guest request form + own history; admin workspace with Approve/Reject/Cancel; status filter; pagination partial. Calls `bookings.store/cancel/approve/reject`. The request form now captures **number of guests, facilitator, food package, payment method, and activities** (with a per-facility on-site food hint + capacity guard); the history table adds **Guests** and **Add-ons** columns. |
| `emails/booking-confirmation.blade.php` | Table-based HTML **email** rendered by the `BookingConfirmation` mailable — booking #, facility + location/map, schedule, guests, facilitator, food package, payment method, and activities. |

---

## 16. `tests/` & `storage/`

| File | What it does / how it connects |
|---|---|
| `tests/Feature/.gitignore` | Placeholder; where HTTP/feature tests would go. |
| `tests/Unit/.gitignore` | Placeholder; where pure unit tests would go. |
| `storage/app/.gitignore` | Keeps the runtime storage folder tracked while ignoring its contents. |

---

## 17. One-Minute Revision Cheat-Sheet

- **Where is "who am I" decided?** `config/auth.php` (session guards) → `LoginController`/`AuthController` (`Auth::attempt` / `Auth::login`).
- **Where is "what am I allowed to do" decided?** Two layers: `EnsureUserHasRole` middleware (app) + RLS policies in migration `000011` (database).
- **Where is RLS activated per request?** `SetAppUserIdForRls` middleware → `set_config('app.user_id', …)`.
- **Where is double-booking prevented?** Migration `000008` (GiST `no_overlap` exclusion) + `000009` `is_facility_available()`.
- **Where is the audit trail written?** Migration `000010` trigger → `booking_status_log` → read through `BookingStatusLog`.
- **Why can't RLS break login?** RLS is intentionally **off** on `users` (chicken-and-egg on `app.user_id`).
- **Where do the 7 booking features live?** Catalogues (`facilitators`, `food_options`, `food_packages`, `activities`, `payment_methods`) + pivots are created by migration `000012`; bound through the new models; captured by the bookings request form; stored via `Booking`'s new columns/relations.
- **Why are GRANTs in `000012` and not `000011`?** `000011` hardcodes its table list, so it runs before the new tables exist — the new tables must grant their own privileges in the migration that creates them.
- **Where is the confirmation email sent?** `BookingPageController::store()` → `BookingConfirmation` mailable → `emails.booking-confirmation` view (best-effort, wrapped in `try/catch`).
- **Web vs API:** same models + same DB rules; only routes and controllers differ.
