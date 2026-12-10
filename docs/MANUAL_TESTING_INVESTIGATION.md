# Manual Testing Investigation

**Project:** CS383 Group 5 Photography Studio Management System<br>
**Investigation date:** 2026-12-10<br>
**Scope:** Read-only code/configuration/log inspection. No routes, application code, migrations, databases, `.env` files, or services were changed or exercised. No tests were run. The only file created for this request is this report.

## 1. Availability Workflow — Current Behavior

### Photographer form to persistence

The web schedule routes are in `services/booking-service/routes/web.php`:

- `GET /schedule` (`schedule.index`) renders the schedule for admins and photographers.
- `POST /schedule` (`schedule.store`) creates an availability record.
- `PUT /schedule/{id}` (`schedule.update`) edits one.
- `POST /schedule/{id}/delete` (`schedule.destroy`) deletes one.

`resources/views/admin/schedule.blade.php` presents a **Date**, **Start**, and **End** input. The posted field names are `date`, `start_time`, and `end_time`. It does not say whether these times define an availability window or a session. Admins also choose a photographer; photographers do not.

`AdminPageController::storeSlot()` and `updateSlot()` in `app/Http/Controllers/Web/AdminPageController.php` validate the form fields, combine the date with each time using `Carbon::parse()`, and translate them to `starts_at` and `ends_at`. For a photographer, `CallsApi` invokes `AvailabilityController::store()` or `updateOwn()` in-process. For an admin, it invokes `storeForPhotographer()` or `updateForPhotographer()`. This is an adapter between the web form names and the API/database names, not a field-name mismatch: the API accepts `starts_at` and `ends_at`, and the database columns are also `starts_at` and `ends_at`.

The API routes are in `services/booking-service/routes/api.php`:

- Public availability listing: `GET /api/availability` and alias `GET /api/availabilities`, handled by `AvailabilityController::index()`.
- Photographer creation: `POST /api/availability`, handled by `AvailabilityController::store()` under `auth.role:photographer`.
- Photographer-owned operations: `GET /api/photographer/availability`, `PATCH /api/photographer/availability/{availability}`, and `DELETE /api/photographer/availability/{availability}`, handled by `ownIndex()`, `updateOwn()`, and `destroyOwn()` under `auth.role:photographer`.
- Admin operations: `GET/POST /api/admin/availability`, `PATCH/DELETE /api/admin/availability/{availability}`, handled by `adminIndex()`, `storeForPhotographer()`, `updateForPhotographer()`, and `destroy()` under `auth.role:admin`.

The `availabilities` table in `database/migrations/2026_12_08_000001_create_booking_domain_tables.php` stores `photographer_id`, optional copied `photographer_name`, `starts_at`, `ends_at`, and `is_available`. Those `dateTime` columns carry no timezone. `Availability` casts both endpoints to immutable datetimes.

**What `start_time` and `end_time` mean:** In the current UI they become the beginning and end of one dated availability interval. They are not persisted as standalone time-of-day fields. The API stores the combined timestamps as `starts_at`/`ends_at`.

### Package duration and what the client books

`PhotographyPackage` has an integer `duration` field. The schema stores it in `packages.duration`; `PackageController::store()` and `update()` validate 1–1440 minutes. The admin package form exposes it, and `booking/packages.blade.php` and `booking/slots.blade.php` display it.

`BookingWebController::slots()` selects future, available intervals for the package’s photographer. It filters out intervals shorter than the package duration using `ends_at >= starts_at + duration`. The client page then renders a radio button for each availability record, showing the record’s date and full start/end interval. There is no client input for another start time within that interval.

`BookingCreationService::create()` rechecks that the package is active, the interval is in the future, the interval is long enough from its start, the package and interval have the same photographer, the availability flag is true, and no pending/confirmed/completed booking already uses that availability ID. It creates a `pending` booking with `availability_id`; the `bookings` table does not store a booking start or booking end.

**Resulting semantics:** One availability record can be longer than the package session, but it permits at most one booking. The booking is implicitly anchored at `availability.starts_at`; package duration is used only to ensure the interval is long enough. No calculated booking end is saved. If a 90-minute availability interval is offered for a 60-minute package, the client selects the entire interval; one booking consumes that record, and the remaining 30 minutes cannot be booked through it. So it is a window containing one session opportunity, not a reusable window from which multiple client-selected starts are generated.

`AvailabilityController::index()` does not accept a package ID or duration. It returns future, available intervals for a required `photographer_id` and optional `from`. Therefore the API list can include an interval too short for a particular package; the web page filters by duration and `BookingCreationService` rejects it at creation. The list and booking contracts are not package-aware in the same way.

### Overlap, ownership, booking, and cancellation rules

Availability creation checks interval overlap with `existing.starts_at < new.ends_at && existing.ends_at > new.starts_at`; adjacent intervals are allowed. The checks in `AvailabilityController::store()`, `storeForPhotographer()`, and `updateForPhotographer()` are ordinary read-before-write checks, not protected by a transaction or a database interval-exclusion constraint. The schema has only a unique `(photographer_id, starts_at)` key. Concurrent requests with different start times can pass the overlap check and create intersecting intervals. Existing intersecting intervals can then lead to overlapping bookings because `BookingCreationService` checks only the selected availability row and does not compare the booking’s implied time interval with other bookings for that photographer.

Booking creation uses `DB::transaction()` and `Availability::lockForUpdate()` for the selected slot. It prevents two active bookings on the same availability record. `Booking::TRANSITIONS` allows pending→confirmed/cancelled and confirmed→completed/cancelled. `BookingController::update()` releases the availability flag when the booking becomes cancelled. The migration `2026_12_09_000001_allow_rebooking_cancelled_availability.php` removed the old unique booking-per-availability constraint so history can remain while the slot is reused.

There is a **confirmed static inconsistency after cancellation**:

- API availability listing excludes only bookings whose status is pending, confirmed, or completed; a cancelled booking does not hide the slot.
- `BookingCreationService::create()` also treats cancelled bookings as inactive, so it can reuse a cancelled slot if submitted directly.
- `BookingWebController::slots()` uses `whereNotIn('id', Booking::select('availability_id'))`, which excludes a slot if it has *any* booking history, including cancelled bookings. The client web page therefore will not offer the cancelled slot again.
- `AdminPageController::schedule()` sets `is_booked` from `withCount('bookings') > 0`, including cancelled rows. The schedule view labels that interval **Booked**, hides Edit/Delete, and shows “Booked slots are locked.” `AvailabilityController::updateOwn()`, `updateForPhotographer()`, `destroyOwn()`, and `destroy()` also reject any slot with any booking history.

So cancellation restores the `is_available` boolean but the web client path and schedule management still treat the historical row as booked. This report did not execute a live cancellation/rebooking test; the mismatch follows from the current query predicates.

Photographers can create their own availability through the schedule page or `POST /api/availability`. The page filters schedule rows by session photographer ID; `updateSlot()`/`destroySlot()` verify the row owner, and the API `updateOwn()`/`destroyOwn()` independently compare `photographer_id` with the authenticated user. Booked/history rows are protected. “Unused” in this implementation means **no booking record exists**, not “no active booking”; a cancelled historical booking still blocks edits and deletion.

## 2. Booking Workflow — Current Behavior

1. The client starts through the profile-to-booking handoff. `/packages` (`booking.packages`) lists active packages. Booking requires the session’s `booking_intent`; `BookingWebController::slots()` returns 403 if the client opens a package slot URL without starting through “Book a Session” on their profile.
2. The client chooses a package. The page shows its price, duration, and photographer, then lists eligible availability records as radio choices. It displays both the full interval and package duration but does not show a computed appointment end.
3. The client submits `POST /bookings` (`booking.create`) with `package_id` and `availability_id`. `BookingWebController::create()` re-verifies the client with Auth, requires the selected package/availability to be present in session data, then calls `BookingCreationService::create()`.
4. `BookingCreationService` creates a pending booking and sets `is_available=false`. The web controller then creates a signed payment handoff and redirects to Payment. It includes the availability start in the handoff but does not persist a booking end time.
5. The API equivalent is `POST /api/bookings` (`BookingController::store()`), guarded by `auth.client`. The API accepts the same two IDs; it does not accept a client-selected start/end.

There is no explicit `booking_start`/`booking_end` column in the Booking model or migration. The record links to an availability row and a package. The current implementation uses the package duration as a minimum-fit check, not as a persisted appointment interval.

## 3. UX Problems and Confusing Terminology

- **Photographer form is underspecified.** It says “Add an available time” with labels **Start** and **End**. It does not say “availability window,” explain that the client will be offered the interval’s start, or explain that only one booking can consume the record.
- **Package duration is disconnected from schedule entry.** Photographers create times without a package/duration context. The booking list displays package duration, but not the appointment’s calculated end.
- **Client cannot choose a specific start inside a longer window.** A radio choice displays “10:00–11:30” while a selected package may last 60 minutes. The UI does not tell the client whether the appointment ends at 11:00 or 11:30. In code, it starts at 10:00 and the package lasts 60 minutes, but the whole availability record is reserved.
- **The API and web picker can disagree.** `GET /api/availability` does not know the package duration; the web picker applies the fit filter. A consumer of the API can see a slot that a booking request will reject.
- **Booked vs. cancelled is ambiguous.** The schedule counts all history as booked; the client API treats cancelled history as released; the client web picker suppresses it. Booked rows disappear from the client list rather than being shown as unavailable, so clients cannot distinguish “booked” from “not scheduled.”
- **Time-zone labels are absent.** `type="date"` and `type="time"` controls are presented without a named timezone. The actual Booking `.env` contains `APP_TIMEZONE=Asia/Riyadh`, but `config/app.php` hardcodes UTC rather than reading it. All four services configure UTC, and the database stores timezone-free `DATETIME` values. The Booking environment setting is therefore not applied. Local wall-clock intent and API timestamp meaning can diverge, especially across services or clients in different zones.
- **Single-date form cannot express overnight availability.** `storeSlot()` combines both time values with one `date`; if End is before Start the downstream `ends_at > starts_at` validation rejects the interval.
- **Auth lookup failures can look like an empty directory.** `AuthDirectory::photographers()` returns `null` for timeout, unsuccessful status, missing URL, or missing token. The admin package/schedule views coalesce this to an empty collection, so the photographer selector can appear empty without explaining that Auth may be unavailable.
- **Recommended product flow:** choose and document one model. If a row means one appointment, call the fields **Session date**, **Session start**, and **Session end**, bind the row to package duration (or require an exact duration), and show that exact interval to the client. If a row means working availability, label it **Available from/to**, generate package-duration appointment starts (with an explicit buffer rule), show each exact appointment start/end to the client, and reserve only that appointment interval. Either design needs a timezone policy and consistent availability/booking/cancellation status rules.

## 4. Service Configuration and Port Verification

The four actual `.env` files and four `.env.example` files were read with only URL/timezone keys inspected; password and secret values were not printed. Actual `APP_URL` values are `localhost` on the requested normal ports; examples use `127.0.0.1` on the same ports.

| Service | Normal port | Actual `APP_URL` | Service-to-service targets |
|---|---:|---|---|
| Payment | 8000 | `http://localhost:8000` | Auth 8002; Booking 8001; Profiles 8003 |
| Booking | 8001 | `http://localhost:8001` | Auth 8002; Profiles 8003; Payment 8000; self 8001 |
| Auth | 8002 | `http://localhost:8002` | Profiles 8003; Booking 8001; Payment 8000 |
| Profiles & Reviews | 8003 | `http://localhost:8003` | Auth 8002; Booking 8001; Payment 8000 |

The matching service URLs are present in `.env`/`.env.example` where set, and in the `config/services.php` fallbacks where optional. Sanctum stateful defaults are Auth 8002, Booking 8001, Profiles 8003, and Payment 8000. The local startup instructions in `docs/LOCAL_DEVELOPMENT.md` also use the requested ports. No repository startup scripts were found.

Frontend/API URL inspection found:

- Auth admin JavaScript sets `AUTH_API` from `window.location.origin` and uses `BOOKING_API = http://127.0.0.1:8001/api`; Payment handoff URLs come from service config.
- Payment dashboard fetches the same-origin `/dashboard/data`; Payment home reads Booking `http://127.0.0.1:8001/api/packages`.
- Public navigation links across Auth, Booking, Profiles, and Payment use the expected normal ports (8000–8003).
- No normal application code or browser-facing view references QA ports 18100–18103. Those occur in the isolated Profiles integration-test assertion and QA documentation only.

There is a **hostname inconsistency**, though the ports are right: actual `.env` `APP_URL` values use `localhost`, while cross-service browser links and `BOOKING_API` use `127.0.0.1`. Those are different browser origins. The Auth dashboard’s Booking fetch can therefore require CORS handling when the admin opened Auth as `localhost:8002`. No per-service `config/cors.php` was found, and this investigation did not run a browser request or verify CORS headers. Treat this as a suspected browser integration issue, not a confirmed 503 cause.

## 5. Possible Causes of HTTP 503

### Calls that explicitly return 503

| Calling service/path | Upstream call and code path | 503 condition |
|---|---|---|
| Booking web client flow | `BookingWebController::verifyClient()` → Auth `GET /api/user`; `create()`/`continueHome()` → Auth `POST /api/profile-handoff` | Auth URL missing, connection/5-second timeout on caught `ConnectionException`, missing secure handoff configuration, or failed handoff issue. `verifyClient()` maps a non-401 unsuccessful response to 403, not 503. |
| Booking API auth | `RemoteAuth::handle()` → Auth `GET /api/user`; `AuthenticateRole`/`AuthenticateClient` also validate callers | Missing Auth URL, connection exception, or non-401 unsuccessful Auth response. |
| Booking admin mutations | `PackageController::verifyPhotographer()`, `AvailabilityController::storeForPhotographer()` / `updateForPhotographer()`, `AdminBookingController::verifyActiveClient()` → Auth `/api/admin/photographers` or `/api/admin/users` | Missing URL, 5-second connection/timeout, or non-success response. |
| Profiles & Reviews | `ProfileController::photographerProfile()` → Auth `GET /api/photographers/{id}`; `ReviewController::store()` → Auth `/api/user` then Booking `/api/bookings/{id}`; `ExternalServiceHandoffController::go()` / `manageBooking()` → Auth | Missing URL, connection/5-second timeout, invalid response shape, or a non-401 upstream failure. Review submission explicitly returns 503 when it cannot verify the booking. |
| Payment checkout | `PaymentCheckoutController` handoff/session methods → Auth `/api/user`, `/api/profile-handoff`, or `/api/profile-handoff/redeem`; `BookingPaymentVerifier::verify()` → Booking booking-detail endpoint | Missing handoff/payment configuration, connection/5-second timeout, or an upstream failure while validating a session/payment. |
| Payment dashboard | `DashboardPageController::verifiedAdmin()` → Auth `/api/user`; `DashboardController::serviceList()` → Booking `/api/admin/bookings`, `/api/packages`, Auth `/api/admin/users`, `/api/admin/photographers`, Profiles `/api/reviews` | Any required URL missing, connection/5-second timeout, non-success response, wrong response shape, or booking lacking availability timestamps. Any required source can take down the aggregate with a 503. |

The referenced API endpoints are registered in the inspected `routes/api.php` files. In particular, Booking has both client `GET /api/bookings/{booking}` and admin `GET /api/admin/bookings/{booking}`; Auth has `/api/user`, `/api/admin/users`, `/api/admin/photographers`, and `/api/photographers/{id}`; Profiles has `/api/photographers/{id}/profile` and `/api/reviews`. No missing endpoint or wrong normal port was found for these calls.

### Error presentation

- Booking server-rendered paths use `abort(503, ...)`; because `CallsApi` catches only `ValidationException`, these upstream/configuration aborts bubble out rather than becoming a friendly flash message. API paths return JSON messages through Laravel’s API exception rendering.
- Payment dashboard JavaScript catches `/dashboard/data` failures, displays an `UNAVAILABLE` badge, and places the response message in its error region.
- Payment home catches a Booking `ConnectionException` and renders an empty package list, which hides “Booking is down” behind the same state as “no packages.”
- `AuthDirectory` returns `null` on Auth failures; admin forms can show empty photographer/client choices without an unavailable indicator.
- Reviews page `loadBookings()` catches errors, clears the list, and logs a console warning; the visible UI then looks like no completed bookings are available.

### Read-only log inspection

Laravel log headers were scanned without printing log messages, request data, tokens, or secrets. Current file summaries:

| Service log | Error entries | Upstream/connection markers | Explicit 503 markers | Database error entries |
|---|---:|---:|---:|---:|
| Auth `storage/logs/laravel.log` | 15 | 0 | 0 | 1 (`HY000/1049`, unknown database) |
| Booking `storage/logs/laravel.log` | 34 | 0 | 0 | 26 (codes include table-exists, unknown-column, and unknown-database classes) |
| Profiles & Reviews `storage/logs/laravel.log` | 6 | 0 | 0 | 3 (missing-table class) |
| Payment `storage/logs/laravel.log` | 13 | 0 | 0 | 0 |

The inspected log headers range through 2026-12-09. They do not identify an upstream outage or logged 503. The SQL errors may reflect prior migration/setup/test activity; the logs alone cannot establish their cause or connect them to the reported manual 503. Caught HTTP connection failures may not be logged, so absence of a log marker does not rule them out.

## 6. Confirmed Bugs Versus Suspected Issues

### Confirmed from implementation

1. **Availability-window and booking-duration semantics are not communicated.** The client chooses an availability record, not a start time. One booking consumes the whole row; package duration only checks fit and is not persisted as a booking end.
2. **Cancelled-slot behavior diverges across web/API paths.** Cancellation sets `is_available=true`; API availability and booking creation treat cancelled rows as released, while the web picker excludes every historical booking and schedule management treats every historical booking as booked/locked.
3. **Package-aware availability contracts differ.** The web picker filters by package duration; `AvailabilityController::index()` cannot because it accepts no package identifier/duration.
4. **Timezone configuration is inconsistent.** Booking `.env` says `APP_TIMEZONE=Asia/Riyadh`, but `config/app.php` sets `timezone` to UTC literally. The database columns have no timezone and the form has no timezone label.
5. **Availability overlap checks are not atomic.** Creation and admin update perform read-before-write overlap queries without a common lock/transaction or database overlap constraint. The schema’s unique start timestamp prevents only identical starts, not intersecting intervals.
6. **HTTP 503 is an intentional failure response on multiple upstream paths.** The code uses five-second HTTP timeouts and maps connection failures, non-success responses, missing URLs/secrets, and invalid dashboard payloads to 503 in the paths listed above.
7. **Some upstream failures are presented as empty data rather than service errors.** This is confirmed in Payment home, `AuthDirectory`, and Reviews `loadBookings()`.

### Suspected or not dynamically verified

1. **The reported manual 503’s actual cause is unconfirmed.** No services were called/restarted and no live failure was reproduced, as requested. Logs contain no explicit 503 or upstream connection marker.
2. **Mixed `localhost`/`127.0.0.1` may cause browser-origin/CORS issues.** The URLs are on correct ports but are distinct origins. CORS behavior was not tested.
3. **Overlapping bookings can result if intersecting availability rows exist.** The booking method lacks a cross-row overlap check, and slot creation’s overlap check can race. This follows from source structure but was not reproduced.
4. **Timezone shifts depend on the user’s intended zone and browser/API consumer.** The UTC code path and ignored Riyadh setting are confirmed, but no live timestamp was inserted or compared during this read-only investigation.
5. **SQL log errors may reflect earlier migrations or QA setup.** Their error classes are recorded, but the logs do not prove they caused this user’s 503.

## 7. Recommended Fixes, Ordered by Priority

1. **Choose and enforce appointment semantics.** Prefer explicit availability windows that generate discrete package-duration start choices, with a buffer rule; persist the selected booking start/end and reserve the interval. If the product instead wants one session per record, require/document that model and do not permit a window that implies a different appointment end.
2. **Unify cancellation and historical status predicates.** Define “available” from active bookings consistently across the web picker, API, schedule labels, and edit/delete guards. Decide whether a cancelled slot with history may be edited/deleted without corrupting its booking history.
3. **Make overlap prevention atomic.** Serialize writes per photographer/calendar range or use a database-supported interval constraint/locking strategy; make booking creation check overlapping active appointments, not only duplicate availability IDs.
4. **Set one explicit timezone policy.** Read `APP_TIMEZONE` from config (or remove the unused variable), normalize stored timestamps to UTC, convert at input/output using a configured studio timezone, and label the timezone in schedule and booking screens.
5. **Make the availability API package-aware.** Accept package identity or duration, or return enough information for clients to apply the same fit rule; share one eligibility predicate between API listing, web listing, and booking creation.
6. **Clarify the UI.** Rename Start/End to “Available from/to” or “Session start/end,” show exact booked start and computed end, identify the timezone and package duration, and distinguish available, pending/held, confirmed, completed, and cancelled states.
7. **Improve upstream outage diagnostics and user messages.** Preserve dependency name, endpoint, and timeout/status in structured server logs without secrets; return a clear unavailable state instead of empty lists; present actionable UI messages for Auth, Booking, Profiles, Payment, and dashboard outages.
8. **Normalize local origins.** Use configured service URLs or one consistent host (`localhost` or `127.0.0.1`) for frontend fetches and links, then verify CORS only if cross-origin calls remain necessary.

No application changes, migrations, database operations, service restarts, or test runs were performed for this investigation.
