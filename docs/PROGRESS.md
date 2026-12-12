# THE CAMPUS EDIT — Project Progress Checklist

Last updated: 12 December 2026

## Phase 0 — Project Audit

- [x] Repository, database and assignment documents audited
- [x] Checkpoint commit `6d5f495` created before implementation

## Phase 1 — User Management (Module 4, Rafael Hon Zhong Hang)

- [x] MySQL backup before schema changes (`storage/app/private/backups/pre-roles-2026-12-11.sql`, not committed)
- [x] `roles` table created
- [x] Nullable `users.role_id` added
- [x] Four predefined roles seeded (`student`, `club_representative`, `administrator`, `external_organisation`)
- [x] Existing users backfilled from legacy `users.role`
- [x] Role mappings verified (`php artisan roles:verify` -> PASS)
- [x] `users.role_id` enforced as NOT NULL foreign key (`restrictOnDelete`)
- [x] Legacy `users.role` column retained and kept in sync (to be reviewed later)
- [x] `Role` model and `User::assignedRole()` relationship
- [x] `RoleMiddleware` (`role:` alias) and `UserPolicy`
- [x] Login rate limiting (5 failed attempts per email + IP, 60-second lockout)
- [x] Password policy (8+ characters with letters and numbers; administrators 12+ with mixed case, numbers and symbols)
- [x] Profile management (details and password change)
- [x] Administrator user management (list, search, filter, create account, change role, cannot change own role)
- [x] Factory Method design pattern (`UserAccountCreator` + 4 concrete creators + 4 products)
- [x] User Information API (`GET /api/v1/users/{userID}`) with IFA envelope
- [x] Shared web service infrastructure (API key, request identifier, S/F/E envelope, `ApiClient`)
- [x] Feature tests (58 passing)
- [x] Live API evidence on separate API process (port 8001)
- [x] English-only check (no CJK characters in project files)
- [ ] Registration History consumption (depends on Phase 3)

## Phase 2 — Event Management (Module 1, Lee Wan Sze)

- [x] MySQL backup before schema changes (`storage/app/private/backups/pre-phase2-2026-12-11.sql`, not committed)
- [x] Incremental migrations: `organisations`, `users.organisation_id`, `event_categories`, `venues`, `events`, `event_approvals` (existing users and roles preserved)
- [x] Models, relationships, factories and idempotent seeders (`EventReferenceDataSeeder`, `DemoEventSeeder`)
- [x] Category, venue and organisation management for administrators (policies, form requests, in-use records cannot be deleted)
- [x] Organisation membership (club representatives and external organisations linked to their organisation)
- [x] Event CRUD with secure banner upload (JPG/PNG/WebP only, 2 MB, dimension limits, random file names)
- [x] Ownership rules: organisers manage only their organisation's events; other events return 404 (IDOR protection)
- [x] GoF State design pattern (`EventState` + Draft, Pending Approval, Published, Rejected, Cancelled; `Event` is the Context)
- [x] Approval workflow (submit, approve, reject with reason, publish, cancel with reason) with `event_approvals` history
- [x] Event Management dashboard, event listing, create/edit, details and approval queue pages
- [x] Event Information API (`GET /api/v1/events`, `GET /api/v1/events/{eventID}`) with IFA envelope
- [x] `EventServiceClient` (for Module 2) and `services:event-info` command
- [x] User Information API consumed by Module 1 (`OrganiserVerifier`) on event submission and member assignment
- [x] Homepage Event Gallery and Campus Timeline read published events (original design kept, static fallback)
- [x] Security tests: broken access control, IDOR, stored XSS, CSRF, upload validation, approval authorization
- [x] Feature tests (passing in the full suite; see refinements below for the latest count)
- [x] Migrations verified on MySQL (batch 6) and English-only check
- [ ] Registration counts and capacity checks against registrations (depends on Phase 3)

### Phase 2 refinements

- [x] Timezone strategy: UTC storage (`app.timezone`), Malaysia Time display and input (`app.display_timezone` = `Asia/Kuala_Lumpur`) through `App\Support\CampusTime`
- [x] Event form inputs (datetime-local) interpreted as Malaysia Time and converted to UTC before storage; "must be in the future" checks compare in Malaysia Time
- [x] All Blade dates (events, registration closing, approval history, created/updated, homepage, admin pages) shown in Malaysia Time
- [x] Event Information API dates returned as ISO 8601 UTC with `Z`
- [x] MySQL backup before conversion (`storage/app/private/backups/pre-timezone-20261211_185339.sql`, not committed)
- [x] Legacy schedule conversion migration (`2026_12_11_210000_convert_legacy_event_schedules_to_utc`, batch 7): events 1–9 converted from Malaysia wall-clock to UTC (minus 8 hours) on `start_at`, `end_at`, `registration_deadline` only; reversible, guarded by recorded original values
- [x] Verified on MySQL: users, roles, approval history and `created_at`/`updated_at` unchanged (checksums); all nine events show their original Malaysia times on the website
- [x] Event creation now verifies the organiser through the User Information API (in addition to submission and member assignment); clear messages for unavailable service, rejected credentials and unknown users
- [x] Drag-and-drop banner upload (click or keyboard to browse, preview, file name and size, replace, remove, English client-side checks; server-side validation unchanged)
- [x] English-only check (HTML `lang="en"`, `APP_LOCALE=en`, no translation files, no CJK characters)
- [x] Feature tests: 191 passing (Timezone, Organiser Verification and Banner Upload tests added)
- [ ] Native date/time pickers follow the browser's language setting (browser behaviour, not application text)

### Public event directory (Phase 2 extension)

- [x] `GET /events` (`events.index`) replaces the temporary prototype redirect; `GET /events/{event}` (`events.show`), numeric IDs only
- [x] Open to guests and every role; only published events are listed or shown, all other events return 404 (IDOR protection)
- [x] Search by event name, category filter, Upcoming / All published, validated GET parameters, filters kept across pagination (9 per page)
- [x] Eager loading of category, venue and organisation (public columns only); query count does not grow with the number of events
- [x] Public event page: banner, title, category, description, start, end, registration closing time, venue, organiser, status, all in Malaysia Time
- [x] Empty, no-results, invalid-filter (error) and loading states; editorial layout (`layouts/public.blade.php`, `public/css/events-public.css`)
- [x] Homepage: nav Events link, Explore Events buttons and new View All Events link go to `/events`; gallery cards link to event pages; design otherwise unchanged
- [x] Feature tests: 208 passing (17 public directory tests added)

### Final consistency fix (Phase 2)

- [x] Homepage 3D Poster Wall reads published upcoming events from MySQL (same query as the Event Gallery); unpublished, past and prototype events are never shown
- [x] The seven original poster designs, artwork, 3D layout, infinite loop, parallax, hover pause and zoom, dimensions and responsive rules are unchanged; fewer than seven events are repeated to fill every slot, more than seven show the next seven
- [x] Poster banners used when available, original artwork as fallback; poster and Spotlight dates in Malaysia Time; decorative wall (no event data) when nothing is published
- [x] Spotlight "EXPLORE MORE EVENTS" button opens `/events`
- [x] Registration availability badges removed until Module 2 exists ("Open for registration" / "Registration closed" on event pages, "OPEN" flag on directory cards, OPEN/CLOSED in the homepage timeline now "UPCOMING"); registration closing time still shown. The API field `isOpenForRegistration` is kept for Module 2
- [x] Test count reconciled: 48 User Management + 136 Event Management + 31 Web Services + 4 others (`tests/Feature/ExampleTest.php` 1, `tests/Feature/HomepageRegressionTest.php` 2, `tests/Unit/ExampleTest.php` 1)
- [x] Feature tests: 219 passing (9 Poster Wall tests and 2 registration status tests added)

## Phase 3 — Event Registration (Module 2, Gan Li Hui)

### Database (incremental migration only)

- [x] Backup before any change: `storage/app/private/backups/pre-phase3-20261211_235000.sql`
- [x] `registrations` table (`2026_12_12_100000_create_registrations_table`): unique `registration_code`, `event_id`, `user_id`, `status` (`registered` / `cancelled`), `registered_at`, `cancelled_at`, `cancellation_reason`, `cancelled_by`, timestamps
- [x] All date columns are `DATETIME` holding UTC values, displayed in Malaysia Time with `->campus()`; the MySQL connection time zone is not changed
- [x] One active registration per student and event: `active_marker` (true while active, NULL when cancelled) with unique key `registrations_one_active_per_user (event_id, user_id, active_marker)`; cancelled history is kept and re-registration works
- [x] Existing records unchanged (users 5, roles 4, organisations 2, events 10, approvals 13); `DemoRegistrationSeeder` (additive, safe to re-run) registers the demo student for two upcoming events

### Functions

- [x] Register (students only; guests sign in first and return to the event page), confirmation page, cancel before the event starts (seat released immediately), registration history (upcoming / past / cancelled)
- [x] Participant list for the owning organisation and administrators, with status filter and pagination (`/manage/events/{event}/participants`)
- [x] Live OPEN / FULL / CLOSED / PAST badges on All Events cards and the event page panel ("X of Y seats left"), calculated from the event row and active registrations (`App\Support\RegistrationAvailability`)
- [x] Registration QR code (`bacon/bacon-qr-code`, inline SVG) encoding only the public check URL `/registrations/verify/TCE-XXXX-XXXX-XXXX`; the check page shows event, date, venue, initials, code and status only (no name, email, ID or role), is throttled and `noindex`. Attendance check-in is Phase 4

### Design pattern — Chain of Responsibility (`app/Patterns/RegistrationChain`)

```mermaid
classDiagram
    class RegistrationHandler {
        <<interface>>
        +setNext(RegistrationHandler next) RegistrationHandler
        +handle(RegistrationRequest request) RegistrationDecision
    }
    class AbstractRegistrationHandler {
        <<abstract>>
        -RegistrationHandler next
        +handle(RegistrationRequest request) RegistrationDecision
        #check(RegistrationRequest request) RegistrationDecision
    }
    class PublishedEventHandler
    class DeadlineHandler
    class DuplicateHandler
    class CapacityHandler
    class RegistrationChainBuilder {
        +build() RegistrationHandler
    }
    class RegistrationService {
        +register(User user, int eventId) RegistrationOutcome
        +cancel(Registration registration, User actor, string reason) RegistrationOutcome
    }
    RegistrationHandler <|.. AbstractRegistrationHandler
    AbstractRegistrationHandler <|-- PublishedEventHandler
    AbstractRegistrationHandler <|-- DeadlineHandler
    AbstractRegistrationHandler <|-- DuplicateHandler
    AbstractRegistrationHandler <|-- CapacityHandler
    AbstractRegistrationHandler o--> RegistrationHandler : next
    RegistrationChainBuilder ..> PublishedEventHandler : links
    RegistrationService --> RegistrationChainBuilder
```

- [x] Order: Published → Deadline (also refuses once the event has started) → Duplicate → Capacity; the first failing handler stops the chain with an English message

### Secure coding

- [x] Race conditions: User and Event API calls finish before the transaction; inside `DB::transaction()` the event row is locked with `lockForUpdate()` and the chain decides on the locked row (the API snapshot is never trusted for capacity, deadline or status); the unique key is the final safeguard
- [x] Authorisation on the server (`RegistrationPolicy`): other students' registrations return 404 (no IDOR), participant lists only for the owning organisation or administrators; all writes are POST with CSRF tokens; registration throttled (10 per minute)
- [x] CSRF verified with Laravel's unit-test bypass turned off (`CsrfProtectionTest`) and on the live server with curl (missing or forged token → 419)

### Web services

- [x] Provides: Registration Information API `GET /api/v1/events/{eventID}/registrations` and Registration History API `GET /api/v1/users/{userID}/registrations` (IFA sections 5 and 6, no names or emails)
- [x] Consumes over real HTTP: User Information API (student check) and Event Information API (event exists and is visible); Module 4 profile page consumes the Registration History API through `RegistrationServiceClient`
- [x] Live checks: `php artisan services:registration-info {eventID}` and `--user={userID}`

### Tests

- [x] SQLite suite (`php artisan test`): 330 passing — 48 User Management + 136 Event Management + 42 Web Services (11 new) + 100 Event Registration + 4 others (full list in `docs/TEST_INVENTORY.md`). Every test blocks real network calls (`Http::preventStrayRequests()` in `tests/TestCase.php`)
- [x] MySQL suite (`php vendor/bin/phpunit -c phpunit.mysql.xml`, database `campus_event_system_testing` only; a guard refuses any other database, including `campus_event_system`): 5 passing, repeated 3 times
  - Test A: 10 worker processes race for 1 seat → 1 success, 9 "fully booked", 1 active row
  - Test B: the same student submits twice at once → 1 success, 1 "already registered", 1 active row
  - Schema check (DATETIME columns, unique key), `FOR UPDATE` lock on the event row, UTC storage with Malaysia Time display

### Final acceptance audit (12 Dec 2026)

- [x] Homepage header: plain "My Registrations" link for signed-in students only, using the existing link style (no redesign); guests, organisers and administrators do not see it (`HomepageRegistrationLinkTest`)
- [x] Two registration lists with different purposes, both covered by tests:

  | Page | Purpose | Order |
  | --- | --- | --- |
  | My Registrations (`/my/registrations`, Module 2) | Full personal calendar | Upcoming: event date, soonest first. Past: event date, most recent first. Cancelled: cancellation time, most recent first |
  | Profile (`/profile`, Module 4) | Short "recent activity" summary from the Registration History API (5 items) | Registration time, most recent first, with a link to My Registrations |

- [x] Composer audit recorded in `docs/security/COMPOSER_AUDIT.md`: 40 advisories in 7 pre-existing packages (2 high, 31 medium, 7 low); none in the Phase 3 packages; no upgrade performed (team decision)
- [x] Phase 1–3 regression: 312 SQLite tests (328 after Phase 3.1) and 5 MySQL tests passing; live pages respond (public pages 200, protected pages redirect guests to login); all four APIs answer `S` over real HTTP and refuse calls without the API key (401)
- [x] Backup verified (`pre-phase3-20261211_235000.sql`, 30,315 bytes, complete dump, 15 tables, taken before the registrations table existed); main database unchanged apart from registrations created through the application; `campus_event_system_testing` holds no fixture rows after the MySQL suite; the worker guard refuses `campus_event_system` (exit code 3)
- [x] English-only scan: no Chinese, Japanese or Korean characters in the repository content

### Phase 3.1 — Registration experience

UX layer only: `RegistrationService`, the four Chain of Responsibility handlers, `DB::transaction()` + `lockForUpdate()`, the unique key, QR generation, the APIs and the database schema are unchanged.

- [x] Step flow: Event details → Review → Confirmed (progress indicator on each step)
  - REGISTER NOW on the event page is a link to the review page `GET /events/{event}/register`; opening it never creates a record or calls a web service
  - Review page: banner, event name, category, date and time, venue, organisation, registration deadline, seats left, the student's name and email from the signed-in account (not re-entered), registration policy, required checkbox "I confirm that the information above is correct.", CONFIRM REGISTRATION and BACK TO EVENT
  - Only the confirmation `POST /events/{event}/registrations` (with the checkbox, `StoreRegistrationRequest`) creates the registration; every rule is checked again by the chain inside the transaction
- [x] Success page `GET /my/registrations/{registration}/confirmed`: Registration Successful, event, reference, registration time and event schedule in Malaysia Time, venue, status, QR code, VIEW MY REGISTRATIONS, BACK TO EVENT, DOWNLOAD CONFIRMATION
- [x] Download confirmation `GET /my/registrations/{registration}/download`: owner only (others get 404), active registrations only, self-contained HTML file (inline styles and QR, no scripts or external files; restrictive Content-Security-Policy, `no-store`)
- [x] My Registrations: Upcoming / Past / Cancelled cards with banner, event name, category, date and time, venue, reference, status badge, VIEW CONFIRMATION, VIEW QR CODE and CANCEL REGISTRATION (only while the event has not started)
- [x] Cancellation confirmation `GET /my/registrations/{registration}/cancel` (reads only): event, date, venue, reference, consequences (QR no longer valid, seat released immediately, re-registration only if seats remain, cancellation kept in history), optional reason, KEEP MY REGISTRATION and CONFIRM CANCELLATION; the `POST` cancels only when sent by the confirm button (`confirm_cancellation`)
- [x] Server-calculated actions (`App\Support\RegistrationAction`) on the event page panel and All Events cards: REGISTER NOW, VIEW MY REGISTRATION, FULLY BOOKED, REGISTRATION CLOSED, EVENT STARTED, PAST EVENT, REGISTRATION CANCELLED (with REGISTER AGAIN while seats remain). The directory gets them through a view composer with one query per page, so the Module 1 controller is unchanged
- [x] Editorial design continued in `public/css/registrations.css` (coral primary action, serif headings, generous spacing, responsive at 960 / 860 / 560 px)
- [x] Tests: `RegistrationFlowTest` (17 tests) covers review without records, guest redirect, account details, explicit confirmation, success page, QR and download safety, My Registrations sections, VIEW MY REGISTRATION, full events, every action state, cancellation confirmation, keeping a registration, capacity release and preserved history; existing tests updated to send the explicit confirmations
- [x] Results: 328 SQLite tests and 5 MySQL tests passing; no migrations, seeders or scripted writes against the main database

### Phase 3.1 — Final acceptance review

- [x] Public QR page `GET /registrations/verify/{code}`: shows event, date, venue, participant initials, code, status and registration date only; no full name, email, user ID, role or student ID (the `users` table has no student ID column). Checked live against every registration in the main database, without printing personal data
- [x] QR URLs use the random 12-character code (`random_int`, about 60 bits, strict route pattern; sequential IDs and malformed codes return 404), `throttle:30,1` (31st request in a minute returns 429, verified live and by test) and `noindex, nofollow` as both header and meta tag
- [x] Download confirmation: owner only (others 404), guests redirected to login, cancelled registrations 404
- [x] Test count reconciled (308 → 312 → 328 → 330) in `docs/TEST_INVENTORY.md`; 2 tests added to `RegistrationQrTest` (rate limit; guest and cancelled download)
- [x] View-only browser walkthrough of 26 pages (guest, student, administrator) at 1440 px and 390 px: no horizontal overflow, no failed requests, every internal link resolves, every event, deadline and registration time matches the database converted to Malaysia Time
- [x] Fixes from the walkthrough: staff no longer see "Only student accounts can register for events." twice on the event page; the Profile registration panel states that times are in Malaysia Time; the homepage spotlight image no longer starts with an empty `src` (removed a console image error)
- [ ] Noted for the owning modules (not changed): the homepage, `/manage`, `/manage/events` and `/admin/approvals` show correct Malaysia times but no time zone label
- [x] Results: 330 SQLite tests and 5 MySQL tests passing

## Phase 4 — Attendance Management (Module 3, Lee Wen Bin)

### Phase 4.0 — Backup and baseline

- [x] Baseline at `3c916ac`: 330 SQLite tests and 5 MySQL tests passing; one pre-existing intermittent Module 1 test (`EventInformationApiTest::test_index_filters_by_category_organisation_and_date`, random factory date inside the filter window) made deterministic
- [x] Backup `storage/app/private/backups/pre-phase4-20261212_025914.sql` (53,662 bytes, 16 tables, complete, SHA-256 `8cc8110ab06b46c9db9172836fbce8b3e27f8762a2855037ed0f3eb3118c2639`)

### Phase 4.1 — Database and models

- [x] Additive migrations `2026_12_12_300000_create_attendance_qr_tokens_table` and `2026_12_12_300100_create_attendances_table`, reviewed with `--pretend`, run on `campus_event_system` after explicit approval (batch 9); existing rows verified unchanged (140 of 140 identical to the backup)
- [x] `attendances`: no `event_id` (the event is reached through the registration), `unique(registration_id, active_marker)` (one current check-in, voided rows kept), unique `qr_token_id`, all foreign keys `RESTRICT`, UTC `DATETIME` columns
- [x] `attendance_qr_tokens`: SHA-256 `nonce_hash` (unique), `expires_at`, `consumed_at`/`consumed_by`, `revoked_at`
- [x] Models `Attendance`, `AttendanceQrToken`, relations on `Registration` and `Event`, factories, `config/attendance.php` (60-minute early window, 120-second token lifetime, QR secret), `AttendanceSchemaTest` (10 tests)

### Phase 4.2 — Strategy pattern and services

- [x] Strategy pattern: `AttendanceStrategy` interface, `ManualAttendanceStrategy`, `QrAttendanceStrategy`, context `AttendanceRecorder`; strategies tagged in the container and injected into the recorder; selection with `using()` or `forMethod()` (map lookup, no switch); invalid execution refused (no strategy, unknown method, method mismatch). Class diagram and justification in `docs/attendance/STRATEGY_PATTERN.md`
- [x] Shared services: `RegistrationVerifier` (Registration Information API over real HTTP, before any transaction), `AttendanceWriter` (one transaction, lock order Event → Registration → Attendance QR token, rechecks publication, check-in window and registration status, conditional token consumption, unique-key backstop), `CheckInWindow`, `AttendanceQrTokenService` (HMAC-SHA256 payload `TCEA1.nonce.expires.signature`, `random_bytes`, `hash_equals`, issuance with the same lock order and revocation of older tokens)
- [x] Tests: `AttendanceRecorderTest` (9), `ManualAttendanceStrategyTest` (13), `QrAttendanceStrategyTest` (21); Registration API answered by the real Module 2 API route through `Http::fake`, with proof that no API call happens inside a transaction
- [x] Results: 383 SQLite tests passing (1,910 assertions), Pint clean, MySQL suite 5 of 5 on `campus_event_system_testing` only

### Phase 4.3 — Organiser dashboard, manual check-in and corrections

- [x] Attendance dashboard `GET /manage/events/{event}/attendance`: event name, date and time (MYT), venue, check-in window state; registered (Registration Information API `registeredCount`), checked in (current attendances of active registrations), remaining and attendance rate (one decimal place)
- [x] Participant list: registrations from the Registration Information API (all pages, real HTTP), names from the User Information API (name only, cached 10 minutes, failures not cached, "Name unavailable" fallback); reference, registration status, attendance status, check-in time (MYT) and method; 25 per page; search by name or reference; registration and attendance filters; clear notices when the Registration API is unavailable or the event is not published
- [x] Manual check-in: review page (participant, event, eligibility checklist) → `POST /manage/events/{event}/attendance/check-in` (`ManualCheckInRequest`, CSRF, throttled) → `AttendanceRecorder::forMethod('manual')` → `ManualAttendanceStrategy` → `AttendanceWriter`; the server rechecks everything (unregistered, cancelled, unpublished, outside the window, duplicate) and the result is shown on the dashboard
- [x] Corrections: records page with every check-in, including corrected ones; `POST /manage/events/{event}/attendance/records/{attendance}/correct` (`CorrectAttendanceRequest`, reason 5–255 characters) → `AttendanceCorrectionService` (one transaction, lock order Event → Registration → Attendance; only while the check-in window is open); the record is voided (`active_marker` NULL, `voided_at`, `voided_by`, `void_reason`), never deleted, and the participant can check in again
- [x] Access: `AttendancePolicy` (administrators for every event; club representatives and external organisation users only for events of their own active organisation; others receive 404); students are refused by the `role:` middleware (403) and cannot check themselves in; an attendance ID from another event returns 404
- [x] Editorial UI in `public/css/attendance.css` (desktop and 390 px breakpoints); "Open attendance" link on the Module 1 event page (marked as added by Module 3)
- [x] Tests: `AttendanceDashboardTest` (17), `ManualCheckInTest` (16), `AttendanceCorrectionTest` (11)
- [x] Results: 427 SQLite tests passing (2,078 assertions), Pint clean on all Phase 4.3 files, MySQL suite 5 of 5 on `campus_event_system_testing` only; main database unchanged (no migrations, no seeders)

### Phase 4.4 — Secure QR attendance check-in

- [x] Student attendance QR `GET /my/registrations/{registration}/attendance-qr` (owner only, active registration, published event, check-in window open); issues through `AttendanceQrTokenService` (HMAC-SHA256, `random_bytes`, nonce hash only, 120 s TTL, previous unused tokens revoked); countdown + automatic refresh (`POST .../refresh`, CSRF, rate-limited); separate from the Phase 3 registration QR; no personal data in the payload
- [x] Organiser scanner `GET /manage/events/{event}/attendance/scan`: manual token input, HTTPS camera note, participant preview (`POST .../preview` never consumes), explicit confirm (`POST .../confirm` → `QrAttendanceStrategy`); jsQR not installed (reserved for Phase 4.6)
- [x] Security: forged / modified / expired / unknown / revoked / replayed tokens, registration QR, wrong event, cancelled registration, unpublished event, outside window; atomic consume; unique attendance; IDOR (students 403 on manage routes, other orgs 404); CSRF; rate limits
- [x] Module 2 cancellation (attribution preserved): refuse cancel when a current attendance exists; revoke unused attendance QR tokens on successful cancel; cancel page blocked after check-in
- [x] Lock order kept (Event → Registration → Attendance QR Token); Registration API calls before the transaction
- [x] Tests: `StudentAttendanceQrTest` (10), `QrScanHttpTest` (12), `CancellationAttendanceGuardTest` (4), +1 window issuance case on `QrAttendanceStrategyTest`
- [x] Results: 454 SQLite tests passing (2,231 assertions), Pint clean on Phase 4.4 files, CJK scan 0; main database unchanged (attendances 0, tokens 0); no jsQR package; no commit or push

### Phase 4.5 — Attendance Information API and Module 1 consumption

- [x] `GET /api/v1/events/{eventID}/attendance` (`AttendanceInfoController`, `AttendanceInfoResource`): IFA envelope `S`/`F`/`E`; `VerifyApiKey` + `EnsureRequestIdentifier`; event info; summary (`registeredCount` from the Registration Information API over real HTTP, `checkedInCount` of current non-voided rows, `remainingCount`, `attendanceRate`); paginated current attendances; UTC ISO 8601 `Z` timestamps; no emails, passwords, QR secrets or nonces
- [x] `AttendanceServiceClient` + Module 1 organiser event detail (`EventController@show`, attribution preserved, comment "Added by Module 3 – Attendance API Integration."): attendance summary component for authorised organisers/administrators only; graceful unavailable state; API key never sent to the browser; no direct Module 3 model or controller access
- [x] Module 3 continues to consume Registration and User Information APIs over real HTTP outside transactions
- [x] `php artisan services:attendance-info {eventId}` (supplementary live HTTP check)
- [x] `docs/api/IFA.md`: five-API integration table + section 7 Attendance Information API (request/response, examples for S/F/E)
- [x] Tests: `AttendanceInformationApiTest` (7), `AttendanceServiceClientTest` (5); Module 1 event-page tests stub the Attendance API
- [x] Results: 466 SQLite tests passing (2,321 assertions); live HTTP `services:attendance-info` returned `S` against a published event (nested Registration call via a second API process); main database unchanged (attendances 0); Pint clean on Phase 4.5 files; CJK scan 0; no commit or push

### Phase 4.6 — Frontend and QR scanner

- [x] jsQR 1.4.0 accepted under Apache-2.0 (Option 1): official npm package vendored locally as unmodified `dist/jsQR.js` → `public/js/vendor/jsQR-1.4.0.js` (not renamed to `jsQR.min.js`); complete upstream LICENSE in `docs/licenses/jsqr-1.4.0/`; upstream package has no NOTICE file (`NOTICE-STATUS.txt`); attribution in `ATTRIBUTION.md` and `docs/licenses/THIRD_PARTY.md`; never labelled MIT; no source modifications
- [x] Organiser scanner: `getUserMedia` rear-camera preference + local jsQR decode loop; START/STOP camera; secure-context (HTTPS / localhost) messaging; duplicate-scan guard; camera stopped on successful confirm and page leave; SCAN → PREVIEW (never consumes) → CONFIRM; same server checks for camera and pasted tokens; manual token fallback and noscript form retained
- [x] Student Attendance QR page: event banner when present, venue, MYT schedule, countdown + refresh, checked-in / not-checked-in status
- [x] Student My Attendance (`GET /my/attendance`): own registrations only, attendance status, method, MYT check-in time, links to Attendance QR / confirmation; public nav link; registration index/show/success show attendance status and Attendance QR when eligible
- [x] Dashboard: Manual check-ins / QR check-ins figures, quick links to scanner and records; attendance tabs keep Manual / QR / Records sections
- [x] Local asset verified over HTTP (`GET /js/vendor/jsQR-1.4.0.js` → 200, webpack UMD header, 256,885 bytes); scanner page references local path only (no CDN)
- [x] Tests: `JsQrVendorTest` (2), `StudentAttendanceExperienceTest` (6); scanner and dashboard assertions extended for local jsQR and method counts
- [x] Results: 474 SQLite tests passing (2,395 assertions), Pint clean on dirty Phase 4.6 PHP files; main database unchanged (no migrations, no seeders, no production record edits); no Composer packages added for this phase; no commit or push

### Phase 4.7 — Security and MySQL integration testing

- [x] QR forgery matrix (forged HMAC, modified nonce/expiry, wrong secret, invalid format, registration QR, wrong event, unknown/revoked) via `AttendanceThreatMatrixTest` plus existing strategy/HTTP tests; `hash_equals()`; secrets and nonce hashes never exposed in responses
- [x] Replay matrix (consumed, expired, revoked, post-correction, post-cancellation) plus atomic consume/insert rollback coverage
- [x] MySQL concurrency on `campus_event_system_testing` only (`phpunit.mysql.xml` + DB guard): parallel process races A–E in `ParallelAttendanceTest` (QR replay, manual vs QR, cancel vs check-in, correction vs re-check-in, integrity); workers under `tests/MySql/bin/attendance-*-worker.php`
- [x] CSRF enforcement with unit-test bypass disabled (`AttendanceCsrfTest`); live curl confirm without token → 419; IDOR/guest/student/other-org checks; Attendance API key → 401 without key
- [x] Real HTTP dual-process evidence: Attendance on `:8011` nesting Registration on `:8012` → IFA **S**; Module 1 `services:attendance-info` → **S**; no email/secret leakage
- [x] Browser: desktop Chrome + 390px screenshots in `docs/attendance/evidence/`; scanner UI and secure-context messaging verified; **live camera decode not claimed** (events outside open window; no HTTPS tunnel/package added)
- [x] Docs: `docs/attendance/SECURITY.md`, `docs/attendance/WORKFLOW.md`; `docs/PROGRESS.md` and `docs/TEST_INVENTORY.md` updated
- [x] Results: 492 SQLite tests passing (2,478 assertions); MySQL suite 10 of 10 on `campus_event_system_testing` only; Pint clean on dirty files; main `campus_event_system` not used for concurrency; no production record edits for tests; no commit or push
- [ ] Phase 4.8 (documentation wrap-up / assessment preparation as scoped later)

## Full System UI/UX Final Polish

- [x] Shared Lucide-style SVG icon partial (`resources/views/partials/icon.blade.php`) + `public/css/ui-polish.css`
- [x] Navigation icons on public + app layouts; Event Management section tabs; Attendance tabs
- [x] Clickable homepage posters (navigate to Event Details), gallery media/title links, timeline event links
- [x] Directory card hover overlay + meaningful banner alt text; Manage Events clickable thumbnails
- [x] Action icons (Create / Edit / Duplicate / Export / Filter / Search / Manage Attendance / Approve / Reject / Scan)
- [x] Status badge icons; card hover elevation; focus-visible; prefers-reduced-motion
- [x] Registration / Attendance / Admin / Profile / Auth action polish (icons, overlays, back links)
- [x] Responsive checks at 1440 / 768 / 390 / 320: no horizontal overflow, no nested anchors
- [x] Baseline before polish: SQLite 505; after polish: SQLite 505, MySQL 10 on `campus_event_system_testing`, Pint clean, CJK scan 0
- [x] Assertion updates only (homepage gallery title link, registration media class, cancel KEEP button, cancelled QR vs nav SVG)
- [x] Homepage Event Gallery click fix: deferred drag-to-scroll (threshold) so VIEW EVENT / image / title anchors navigate; genuine drag still scrolls and suppresses click
- [ ] Individual Reports (not started — wait for instruction)
- [ ] No commit or push (stopped for review)

## Full System Interactive UI Fixes (post-audit)

- [x] Task 1 — Poster Wall: published posters are native `<a href>` anchors; decorative slots stay `<article>`; loop duplicates use `tabindex="-1"` / `aria-hidden`; JS-only `data-url` navigation removed; 3D / parallax / pause-on-hover kept
- [x] Task 2 — My Attendance in `layouts/app.blade.php` (and public layout) for students via `@can('viewAny', Registration::class)`; active state + shared icon; guests / non-students not shown
- [x] Task 3 — Triple local `artisan serve` documented in `docs/attendance/WORKFLOW.md` (`8000` web → `8001` Attendance → `8002` Registration); live nested HTTP verified `S` / graceful `E` when nested server down; organiser Event Detail Attendance Summary shows real API figures
- [x] Task 4 — Management / attendance / public / app nav rows: single-line horizontal overflow scroll, touch pan, focused/active `scrollIntoView`
- [x] Task 5 — Homepage hamburger ≤700px: `aria-expanded` / `aria-controls`, Escape + link close, body scroll lock
- [x] Task 6 — Student-facing nav label standardised to “My Attendance”
- [x] Regression: SQLite **506**, MySQL **10** on `campus_event_system_testing`, Pint clean, CJK scan 0
- [x] Targeted fix: Attendance participant table mobile overflow — dedicated `.attendance-table-scroll` region (`overflow-x: auto`, touch/overscroll, `aria-label` / `tabindex="0"`, `contain: paint` so Chromium does not inflate `documentElement.scrollWidth`); verified 320 / 390 / 768 / 1440 with wrapper scroll and no page overflow; Attendance **151** + SQLite **506** green
- [x] Role-Based Visual Identity — Lucide icons + labels (not colour-only); login informational role guide (no role selection); authenticated nav identity on home / public / app layouts; role welcome headers; My Profile role identity (org when linked); users cannot self-assign roles; `RoleVisualIdentityTest` + SQLite **511** green
- [x] Final Acceptance Gap Closure (13 Dec 2026) — Club Rep attendance participant list re-verified at **320px** (`docW==vw`, independent `.attendance-table-scroll`); public nav wrap so **Campus Life** is fully readable; External Organisation create/edit/submit + own attendance + cross-org **404**; Admin create/role-assign synthetic user + profile/password (demo passwords restored); keyboard focus on nav/poster/forms/attendance tabs/QR controls; Approval panel summary vs primary **APPROVE AND PUBLISH** clarified (State Pattern unchanged); SQLite **511** / MySQL **10** / Pint / English-only green; physical camera remains **NOT TESTED**
- [ ] Individual Reports (not started — wait for instruction)
- [ ] No commit or push (stopped for review)

## Module 1 & 2 enhancement stage (UI/UX + features)

- [x] Public Event Detail layout: full-width About + balanced info/registration columns (Task 1.1)
- [x] MANAGE ATTENDANCE coral button + Manage Events list ATTENDANCE shortcut (Task 1.2)
- [x] Attendance Summary API diagnosis: nested `php artisan serve` deadlock on SERVICE_BASE_URL; dual-API startup documented in `.env.example`; summary fetch gated to service-visible events; genuine API messages surfaced (Task 1.3)
- [x] Duplicate Event → new Draft via State Pattern defaults + EventDuplicator allowlist (Task 1.4)
- [x] Registration UX polish (review / success / cancel / my registrations CSS hierarchy) (Task 2.1)
- [x] EXPORT PARTICIPANTS CSV with User Information API names + formula escaping (Task 2.2)
- [x] Participant registration statistics (total / active / cancelled / seats / rate) (Task 2.3)
- [x] Feature tests: `DuplicateEventTest`, `ParticipantExportTest`; layout/attendance/registration regressions updated
- [ ] Individual Reports (not started — wait for instruction)

## Phase 5–7 — Integration, documentation and assessment preparation

- [ ] Not started

## Demo accounts (seeded by `php artisan db:seed`, safe to re-run)

| Role | Email | Password |
| --- | --- | --- |
| Administrator | admin@campusedit.test | Admin@Campus2026 |
| Club Representative | clubrep@campusedit.test | Campus2026 |
| External Organisation | partner@campusedit.test | Campus2026 |
| Student | student@campusedit.test | Campus2026 |

The club representative belongs to Computing Club and the external organisation account belongs to Partner University Career Network.

Change or remove these accounts before any real deployment.
