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

- [ ] Not started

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
