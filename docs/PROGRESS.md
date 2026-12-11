# THE CAMPUS EDIT — Project Progress Checklist

Last updated: 11 December 2026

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

- [ ] Not started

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
