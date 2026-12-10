# Full System QA Report

**Project:** CS383 – Group 5 Photography Studio Management System<br>
**Date:** 2026-12-09<br>
**Branch:** `main`<br>
**Initial worktree:** clean

> **Phase 2 status:** See section J for the follow-up implementation and verification. The Phase 1 findings below are retained as history; Phase 2 supersedes their “not verified” and “remaining work” statements. Full browser end-to-end coverage is still incomplete, so this report does not claim full system completion.

## A. Executive Summary

The repository contains four Laravel 13 services requiring PHP 8.3. Their route tables load, and each service's `/up` endpoint returned HTTP 200 when started locally. I found and fixed important booking, availability, review integration, dependency, and payment authorization defects.

The Phase 1 isolated test runs passed **47 tests with 155 assertions**. Those tests use PHPUnit's in-memory SQLite databases and mock Auth/Booking HTTP calls where appropriate. Phase 2 results are recorded in section J.

This is not a production-readiness sign-off. Phase 2 used four explicitly named, isolated MySQL QA databases and did not target the configured application databases. It exercised live APIs and the browser UI in part. Full browser journeys, a mobile viewport, and browser console/network inspection remain unverified. No real payment transaction was attempted.

The Phase 1 live run used the configured MySQL-backed services and could not establish the cause of its rating mismatch. Phase 2 reproduced the cross-service profile response on separate MySQL QA databases and verified it against persisted reviews; see section J for the resolved aggregation result and the current test records.

## B. Service-by-Service Results

### Payment Service — port 8000

**Verified:** Laravel route table loads; `/up` returned 200; six PHPUnit tests passed. New tests verify that unauthenticated users cannot read or create payment records, clients cannot read all payments, and admins can read them. Payment and dashboard API routes now validate roles through the Auth Service.

**Not verified:** Payment recording, duplicate attempts, booking/payment status synchronization, dashboard data accuracy, or the browser checkout flow. No transaction was submitted. The dashboard controller still calls booking and user endpoints with contracts that do not match the current services and returns placeholder statistics when calls fail.

### Booking & Packages Service — port 8001

**Verified:** Route table loads; `/up` returned 200; ten PHPUnit tests passed. Coverage includes schedule-form persistence and display, admin availability retrieval, overlap and adjacent-slot behavior, booking creation, duplicate rejection, owner-scoped booking retrieval, status transitions, cancellation/rebooking, and the existing status rules. The booking seeder was aligned with the current schema.

**Fixed:** Registered the missing `/schedule` web routes, corrected the schedule page's date/time mapping and retrieval, added availability update/delete API operations, exposed the owner-scoped booking endpoint required by Reviews, implemented booking status transitions, and released a slot after cancellation. A migration removes the single-booking unique index so a cancelled slot can be booked again; the booking transaction locks the availability row and checks active bookings before creating another booking.

**Not verified:** MySQL lock behavior under truly concurrent requests, photographer-owned availability edits through the API, full admin booking/package screens, or a browser booking flow.

### Authentication & Roles Service — port 8002

**Verified:** Route table loads; `/up` returned 200; 24 PHPUnit tests passed. New tests verify the photographer identity endpoint returns only active photographer identity fields and hides clients and inactive photographers.

**Fixed:** Added the public active-photographer identity endpoint used by Profiles & Reviews. Existing registration, token, and role behavior passed the current suite.

**Not verified:** Live Auth database connectivity, browser login/logout, or multi-service session handoff in a browser.

### Profiles & Reviews Service — port 8003

**Verified:** Route table loads; `/up` returned 200; seven PHPUnit tests passed. New tests cover completed-booking eligibility, client ownership, photographer-role rejection, rating bounds, duplicate-review rejection, and profile rating aggregation using mocked service responses.

**Fixed:** The photographer profile lookup now calls the Auth endpoint that exists. Review creation's Booking Service contract is supported by the new owner-scoped booking detail endpoint.

**Not verified:** The live localhost run's rating aggregation assertion returned false, although the isolated aggregation test passes; its response mismatch was not isolated before stopping the servers.

## C. Bug Register

| ID | Severity | Service | Finding and disposition | Regression result |
|---|---|---|---|---|
| QA-01 | High | Booking | The schedule page was not routed. Its controller also queried availability without the required photographer ID, while its form posted `date`/`start_time`/`end_time` to a controller expecting `starts_at`/`ends_at`. This explains an empty schedule and validation/conflict behavior when a saved slot is submitted again. Added routes, corrected the form mapping and list query, and aligned the view with the current timestamp schema. | Fixed; schedule form and persistence/list tests passed. Original MySQL UI behavior was not exercised. |
| QA-02 | High | Booking | Seed data used the old `date`, `start_time`, `end_time`, and `is_booked` schema. It also seeded a package model without the required photographer ID. Updated it to use `PhotographyPackage` and the current availability columns. | Fixed; all four isolated database migrations and Booking seeding completed. |
| QA-03 | High | Booking / Reviews | Reviews calls `GET /api/bookings/{id}`, but the route did not exist. Added a client-authenticated endpoint that returns only the authenticated owner's booking. | Fixed; booking detail and review eligibility feature tests passed. |
| QA-04 | High | Auth / Profiles | Photographer profile lookup called Auth `GET /api/users/{id}`, which was not registered. Added `GET /api/photographers/{id}` for active photographers only and updated the Profiles caller. | Fixed; directory tests passed. |
| QA-05 | High | Booking | Booking status constants referenced by the existing unit test were absent, and no API status transition was registered. Cancellation did not release a slot, while the unique booking index prevented rebooking it. Added explicit transitions, role/ownership checks, cancellation release, active-booking checks, and a migration for the availability index. | Fixed; transition, cancellation, and rebooking tests passed on SQLite. MySQL migration/locking was not run. |
| QA-06 | High | Payment | Payment list/create and dashboard API routes had no Auth Service role validation. Added remote active-user role checks: admin for reads/dashboard and client/admin for creation. | Fixed; access tests passed. Payment recording itself remains untested. |
| QA-07 | Medium | Booking dependencies | `composer.json` had duplicate `require-dev` keys, lacked Sanctum, and omitted PHPUnit/test tooling, so the declared test setup did not match the app. Corrected the manifest and lockfile. | Fixed; `composer validate` passed (license warning remains); Booking suite runs. |
| QA-08 | Medium | Dashboard | Statistics use stale endpoint/response assumptions and hard-coded placeholder data when upstream calls fail. This can display plausible but incorrect totals. | Unresolved; requires a service contract for authenticated booking/user/review aggregates and known-record comparison tests. |

## D. Availability Persistence Investigation

The booking migration stores availability in `availabilities` with `photographer_id`, `starts_at`, `ends_at`, and `is_available`. The admin API creation method inserts that row and the overlap check rejects intersecting intervals. The admin list method returns future rows. Before the fix, however, the web schedule route was absent; the unused page controller queried the client availability endpoint without its required `photographer_id`, and the form field names did not match the API controller's validation fields.

That mismatch explains the reported appearance: a row can be stored while the page's retrieval path yields no usable list, and a repeated submission is then rejected by overlap validation because the row already exists. The regression test now confirms a created row exists in SQLite and appears in the admin list after retrieval. The web feature test confirms the schedule form writes the row and the rendered page displays its date and time.

**Limits:** I did not reproduce the original screen in a browser. The live service request returned a created availability and the admin list returned it, but those QA rows were removed after verification. Timezone behavior through the original UI remains unverified. No conflict rule was removed to mask the issue.

## E. Booking and Review Workflow

The isolated tests verify these steps separately: admin creates and retrieves availability; client availability retrieval returns the slot; client booking creation claims it; a repeated booking is rejected; admin can confirm; the assigned photographer can complete; and a client can review only their own completed booking once. Cancellation restores availability and permits a later booking.

Auth and Booking calls in the feature suites are mocked at service boundaries. The live localhost run used the configured databases and returned successful responses for slot creation/listing, client booking, duplicate rejection, admin confirmation, photographer completion, review creation, and client denial from payment records. Its profile aggregation check was inconclusive, so the complete workflow is **not marked verified**. QA availability ID 3, booking ID 1, review ID 4, and nine generated Auth tokens were removed; follow-up counts verified zero matching records and tokens. Payment was intentionally omitted.

## F. Missing or Incomplete Features

- The configured MySQL-backed workflow was exercised, but migration histories, schema upgrades, concurrency, and rollback behavior were not tested against MySQL.
- Package management and admin booking management do not have registered web pages, even though some views/controllers and README entries suggest otherwise; API endpoints exist for some operations.
- Photographer API availability update/delete routes are incomplete; current API update/delete routes are admin-only.
- Dashboard totals and charts are not backed by reliable cross-service contracts and can fall back to fabricated sample values.
- Payment status is not automatically reconciled when a booking is cancelled or completed.
- Browser UI behavior, Arabic/English rendering, responsive layouts, console errors, and failed network requests were not inspected.
- Concurrent booking requests, MySQL transaction locking, review/profile aggregation on persistent service databases, and database failure handling were not independently verified.

## G. Changed Files

- `services/booking-service/app/Http/Controllers/Api/AvailabilityController.php` — availability update/delete, active-booking filters, and photographer name persistence.
- `services/booking-service/app/Http/Controllers/Api/BookingController.php` — owner-scoped detail and role-aware status transitions.
- `services/booking-service/app/Http/Controllers/Web/AdminPageController.php` — current-schema schedule listing and date/time form mapping.
- `services/booking-service/app/Models/Booking.php` — declared statuses and transition map.
- `services/booking-service/app/Services/BookingCreationService.php` — checks active bookings while locking the availability row.
- `services/booking-service/app/Support/CallsApi.php` — session token and role attributes for the in-process API call.
- `services/booking-service/bootstrap/app.php` — middleware aliases.
- `services/booking-service/routes/api.php` — availability aliases/CRUD and booking detail/status routes.
- `services/booking-service/routes/web.php` — schedule page routes.
- `services/booking-service/resources/views/admin/schedule.blade.php` — current timestamp display and flash messages.
- `services/booking-service/database/migrations/2026_12_09_000001_allow_rebooking_cancelled_availability.php` — permits retaining cancelled history while reusing a slot.
- `services/booking-service/database/seeders/BookingSeeder.php` — uses current package and availability schema.
- `services/booking-service/composer.json`, `services/booking-service/composer.lock` — corrected dependencies and test tooling.
- `services/booking-service/tests/Feature/AvailabilityAndBookingApiTest.php` — availability, schedule, booking, privacy, status, and cancellation regression tests.
- `services/booking-service/README.md` — corrected endpoint and page documentation.
- `services/auth-service/routes/api.php` — active photographer identity endpoint.
- `services/auth-service/tests/Feature/PhotographerDirectoryTest.php` — public directory contract tests.
- `services/profiles-reviews-service/app/Http/Controllers/Api/ProfileController.php` — uses the registered Auth photographer endpoint.
- `services/profiles-reviews-service/tests/Feature/ReviewEligibilityTest.php` — review eligibility and duplicate tests.
- `services/payment-service/app/Http/Middleware/RemoteRole.php` — Auth-backed role validation.
- `services/payment-service/bootstrap/app.php`, `services/payment-service/routes/api.php` — protected payment/dashboard routes.
- `services/payment-service/tests/Feature/PaymentAccessTest.php` — access control tests.
- `docs/QA_FULL_SYSTEM_REPORT.md` — this report.

No project files were deleted. Temporary SQLite QA files were removed after testing.

## H. Test Execution Summary

Final commands and results:

| Service | Command | Result |
|---|---|---|
| Payment | `php artisan test` | 6 passed, 8 assertions |
| Booking | `php artisan test` | 10 passed, 28 assertions |
| Auth | `php artisan test` | 24 passed, 103 assertions |
| Profiles & Reviews | `php artisan test` | 7 passed, 16 assertions |

Additional checks:

- `php artisan route:list` in each service — completed; the new routes appear in the Booking and Auth route tables.
- `php -l` on changed PHP sources, tests, and migration — no syntax errors.
- `composer validate --no-check-publish` in Booking — valid; warns that no license is specified.
- Four temporary SQLite databases — migrations passed; Auth and Booking seeders passed. These files were removed afterward.
- Local `/up` endpoints on ports 8000–8003 — each returned 200 during the HTTP health check.
- MySQL port 3306 — listening during the live run. No migrations were run against it. QA availability ID 3, booking ID 1, review ID 4, and nine Auth tokens were removed and verified absent; no payment row referenced the QA booking.
- Real payment transaction — not attempted.

During development, one newly added cancellation test exposed a missing Availability import; it was fixed and the suite passed. An initial Reviews test reused an HTTP fake in one test method; it was split into separate cases and passed. These intermediate failures are not present in the final test run.

## I. Remaining Work (Priority Order)

1. Run migrations and a full service-to-service workflow against explicitly isolated MySQL databases, including simultaneous booking requests and cancellation/rebooking.
2. Replace DashboardController placeholder data with authenticated, documented contracts and add known-count integration tests.
3. Complete the admin package/booking UI and photographer-owned availability edit/delete API, or remove stale links and documentation for unavailable pages.
4. Verify the payment-to-booking status lifecycle and persistent review/profile aggregation without using a real payment provider.
5. Inspect browser layouts, language switching, console/network errors, and accessibility on desktop and mobile.

## J. Phase 2 — Implementation and Integration Results

**Status:** Most requested backend and management features are implemented and exercised. The full 10-step browser-only journey has not been completed, so this report does not claim end-to-end completion.

### Completed

- **Profiles and reviews:** Reproduced profile aggregation against persistent MySQL review rows and the live Auth photographer endpoint. Auth returned photographer ID 2 with the expected role; Profiles returned the reviews stored for photographer 2 and their calculated average. The seed-only average is 4.5 (ratings 5 and 4); after the live integration review, the actual API average is **4.6666666667** across three persisted reviews. The MySQL integration test now compares the API response to the real rows, rather than a brittle seed-only constant.
- **Admin management:** Added `/admin/packages` and `/admin/bookings` pages using the existing API logic. Package create/edit/activate/deactivate/delete controls are available; packages with booking history cannot be deleted. The schedule page supports availability create/edit/delete; booked availability is protected. Booking filters, detail, and status transitions are wired to existing service endpoints. A browser admin session created “Phase 2 Browser QA Portrait”; the success message and new row were visible.
- **Photographer availability:** Photographer sign-in hands off to their profile and then to their own schedule. API routes scope list/edit/delete to the signed-in photographer and reject access to another photographer’s slots. Slots with booking history cannot be changed or deleted. Backend tests exercise owner checks; the browser loaded the photographer schedule and showed their own rows.
- **Dashboard:** The payment dashboard now aggregates live bookings, packages, users, photographers, reviews, and payment rows, and returns 503 on missing or malformed upstream data instead of fabricated values. With the isolated QA data, its contract reported **4 bookings / 2 pending / 1 completed**, **2 payments / SAR 550 paid revenue**, and photographer rating **4.6666666667**. These values matched the Booking and Payment service rows at the time of comparison.
- **Payments:** Payment records require an authenticated client/admin and a signed, verified pending booking with matching client, package, and amount. Only `card` and `online` record methods are accepted. Repeated attempts for a booking reuse one record; a unique booking constraint closes the concurrent first-insert race. Client payment-list access returned 403. This project records payment metadata only: there is no gateway charge, automatic refund, or payment-status reconciliation when a booking is cancelled/completed.
- **MySQL:** Created and used only the isolated schemas `qa2_auth_20261209`, `qa2_booking_20261209`, `qa2_profiles_20261209`, and `qa2_payment_20261209`. Temporary listeners mapped Payment to 18100, Booking to 18101, Auth to 18102, and Profiles & Reviews to 18103; these ports were process-scoped QA settings. Migrations and seeders ran for all four services. Booking’s MySQL index migration was corrected and reapplied; its latest migration was rolled back and reapplied successfully. A two-process barrier test against Booking’s `BookingCreationService` yielded one booking and one rejection for the same slot, with exactly one active row. A forced exception inside an outer transaction left no booking and restored slot availability. MySQL cancellation followed by rebooking also passed.
- **Cross-service API workflow:** On the isolated databases, created and retrieved availability, booked a session, rejected a duplicate attempt, confirmed and completed a booking, recorded and retried a signed test payment, denied client access to the payment list, submitted a review, rendered it in the photographer profile, and compared dashboard values with service rows. No real payment provider or transaction was used.
- **Browser and localization:** Verified the admin login/dashboard and package creation, photographer login/profile handoff, and English/Arabic schedule rendering on desktop. Arabic correctly rendered right-to-left.
- **Browser configuration fix:** The Auth admin dashboard had a hard-coded API origin pointing at port 8002. It now uses the current origin, allowing dashboard token validation to stay on the isolated Auth service.

### Verification Results by Category

| Category | Result |
|---|---|
| SQLite | Auth 27 tests / 116 assertions; Booking 15 / 69; Profiles & Reviews 7 / 16; Payment 11 / 41. **60 tests / 242 assertions passed.** |
| MySQL | Four isolated schemas migrated and seeded; live profile integration 1 test / 16 assertions passed; booking race 1 created + 1 rejected; cancellation/rebooking passed; forced transaction rollback passed. |
| API integration | Live Auth→Profiles aggregation passed against persisted rows; booking/payment/review/dashboard workflow passed. Payment duplicate reused row 2; client payment-list request returned 403. Dashboard and source counts matched at 4 bookings, 2 pending, 1 completed; 2 payments, SAR 550 revenue. |
| Browser | Admin package creation and photographer profile/schedule handoff passed. Desktop English and Arabic RTL schedule views rendered. Full booking/payment/review UI journey, mobile viewport, browser console inspection, and deliberate network-failure UI check were not completed. |

### Remaining Blockers and Limits

1. Finish the complete browser-only journey through client booking, checkout record, admin booking actions, review submission, and dashboard; API coverage does not substitute for this UI verification.
2. Verify mobile breakpoints and inspect browser console/network errors and service-unavailable states in a browser.
3. The native date input did not accept the automation’s date entry during the photographer schedule UI pass. The API creation/retrieval path passed, but browser availability creation is not counted as verified.
4. Payment records do not trigger real processing, refunds, or automatic booking/payment reconciliation. This is intentional for the implemented scope; no provider integration was invented.

No payment transaction was attempted. The four isolated QA schemas contain only seeded and QA workflow records and were left available for review. Temporary worker scripts and outputs were removed. Browser screenshots were inspected during the session, but no screenshot files were exported into the repository.

### Commands and Procedures Executed

Commands below were run from each service directory unless a working directory is shown.

| Scope | Command / procedure | Result |
|---|---|---|
| Auth SQLite | `php artisan test` | 27 passed, 116 assertions |
| Booking SQLite | `php artisan test` | 15 passed, 69 assertions |
| Profiles SQLite | `php artisan test` | 7 passed, 16 assertions |
| Payment SQLite | `php artisan test` | 11 passed, 41 assertions |
| Profiles↔Auth MySQL integration | `$env:DB_CONNECTION='mysql'; $env:DB_DATABASE='qa2_profiles_20261209'; $env:AUTH_SERVICE_URL='http://127.0.0.1:18102'; php artisan test tests/Integration/IsolatedMySqlProfileIntegrationTest.php` | 1 passed, 16 assertions |
| Four-service MySQL setup | For each service, set `DB_CONNECTION=mysql` and only its `qa2_*_20261209` schema, then run `php artisan migrate --force` and the service seeder. Booking’s last migration was also rolled back and reapplied in its isolated schema. | Migrations and seeders passed |
| Booking race | Two independent `php` worker processes bootstrapped Booking and waited on one barrier before calling `BookingCreationService::create(3, 6, $slotId)` against `qa2_booking_20261209`. | One created; one validation rejection; one active booking |
| Booking rollback | Bootstrapped Booking on `qa2_booking_20261209`; called `BookingCreationService::create` inside an outer `DB::transaction`, deliberately threw, then checked booking count and `is_available`. | No booking persisted; availability restored |
| Booking cancel/rebook | Authenticated client used `POST /api/bookings`, `PUT /api/bookings/{id}` with `{"status":"cancelled"}`, then booked the same slot again. | Cancelled booking retained; new pending booking created |
| Payment duplicate/access | Sent the same signed `POST /api/payments` twice to isolated Payment; then queried `GET /api/payments` with the client token. | Same payment row returned twice; client received 403 |
| Dashboard count comparison | Queried `GET /api/dashboard/stats`, `GET /api/admin/bookings`, and admin `GET /api/payments` on the isolated service ports. | Aggregates matched source row counts and paid sum |
| Source checks | `php artisan route:list`, `php -l` for changed PHP files, `composer validate --no-check-publish` (Booking), `git diff --check` | Routes/syntax passed; composer license warning remains; diff check clean |

### Phase 2 Files Changed

- **Auth:** `services/auth-service/app/Http/Controllers/API/Auth/ProfileHandoffController.php`; `services/auth-service/config/services.php`; `services/auth-service/lang/ar/ui.php`; `services/auth-service/lang/en/ui.php`; `services/auth-service/resources/views/admin/dashboard.blade.php`; `services/auth-service/routes/api.php`; `services/auth-service/tests/Feature/ProfileHandoffTest.php`; `services/auth-service/tests/Feature/PhotographerDirectoryTest.php`.
- **Booking:** `services/booking-service/README.md`; `services/booking-service/app/Http/Controllers/Api/AdminBookingController.php`; `services/booking-service/app/Http/Controllers/Api/AvailabilityController.php`; `services/booking-service/app/Http/Controllers/Api/BookingController.php`; `services/booking-service/app/Http/Controllers/Api/PackageController.php`; `services/booking-service/app/Http/Controllers/AuthHandoffController.php`; `services/booking-service/app/Http/Controllers/Web/AdminPageController.php`; `services/booking-service/app/Models/Availability.php`; `services/booking-service/app/Models/Booking.php`; `services/booking-service/app/Models/PhotographyPackage.php`; `services/booking-service/app/Services/BookingCreationService.php`; `services/booking-service/app/Support/CallsApi.php`; `services/booking-service/bootstrap/app.php`; `services/booking-service/composer.json`; `services/booking-service/composer.lock`; `services/booking-service/database/migrations/2026_12_09_000001_allow_rebooking_cancelled_availability.php`; `services/booking-service/database/seeders/BookingSeeder.php`; `services/booking-service/resources/views/admin/bookings.blade.php`; `services/booking-service/resources/views/admin/packages.blade.php`; `services/booking-service/resources/views/admin/schedule.blade.php`; `services/booking-service/resources/views/layouts/app.blade.php`; `services/booking-service/routes/api.php`; `services/booking-service/routes/web.php`; `services/booking-service/tests/Feature/AvailabilityAndBookingApiTest.php`.
- **Payment:** `services/payment-service/app/Http/Controllers/DashboardController.php`; `services/payment-service/app/Http/Controllers/DashboardPageController.php`; `services/payment-service/app/Http/Controllers/PaymentCheckoutController.php`; `services/payment-service/app/Http/Controllers/PaymentController.php`; `services/payment-service/app/Http/Middleware/RemoteRole.php`; `services/payment-service/app/Services/BookingPaymentVerifier.php`; `services/payment-service/app/Services/PaymentRecordingService.php`; `services/payment-service/bootstrap/app.php`; `services/payment-service/config/services.php`; `services/payment-service/database/migrations/2026_12_09_000001_unique_payment_per_booking.php`; `services/payment-service/resources/views/dashboard.blade.php`; `services/payment-service/routes/api.php`; `services/payment-service/routes/web.php`; `services/payment-service/tests/Feature/PaymentAccessTest.php`.
- **Profiles & Reviews:** `services/profiles-reviews-service/app/Http/Controllers/Api/ProfileController.php`; `services/profiles-reviews-service/app/Http/Controllers/ExternalServiceHandoffController.php`; `services/profiles-reviews-service/resources/views/profiles/photographer.blade.php`; `services/profiles-reviews-service/routes/web.php`; `services/profiles-reviews-service/tests/Feature/ReviewEligibilityTest.php`; `services/profiles-reviews-service/tests/Integration/IsolatedMySqlProfileIntegrationTest.php`.
- **Report:** `docs/QA_FULL_SYSTEM_REPORT.md`.
- **Normal port audit and startup instructions:** `README.md`; `docs/LOCAL_DEVELOPMENT.md`; `services/booking-service/config/sanctum.php`; `services/booking-service/config/sanctum.php.disabled`; `services/profiles-reviews-service/config/sanctum.php`.
