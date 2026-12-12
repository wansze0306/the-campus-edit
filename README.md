# THE CAMPUS EDIT

**Course:** BMIT3173 – Integrative Programming

THE CAMPUS EDIT is an integrated university campus event management system for TAR UMT. Students discover and register for campus events; club representatives and external partners create and manage events; administrators approve publications and manage users; organisers record attendance with manual check-in and secure QR codes.

This repository contains the complete, integrated group project (four modules, four design patterns, five RESTful web service APIs, and secure-coding controls).

---

## Group members and module allocation

| # | Member | Module |
|---|--------|--------|
| 1 | **Lee Wan Sze** | Module 1 – Event Management |
| 2 | **Gan Li Hui** | Module 2 – Event Registration |
| 3 | **Lee Wen Bin** | Module 3 – Attendance Management |
| 4 | **Rafael Hon Zhong Hang** | Module 4 – User Management |

---

## Project overview

THE CAMPUS EDIT supports the full campus event lifecycle:

- **Event discovery** — public homepage and event directory
- **Event creation and approval** — drafts, pending review, publication, cancellation
- **Student registration** — review, confirm, capacity protection, cancellation
- **Participant management** — organiser participant lists and CSV export
- **QR attendance** — student attendance QR, scanner / manual token input, corrections
- **User and role management** — authentication, roles, profile, admin user tools

Modules communicate through documented HTTP APIs (not by querying another module’s tables directly for those contracts).

---

## Technology stack

Technologies actually used in this project:

- PHP **8.5**
- Laravel **13**
- MySQL **8.4**
- Blade templates
- HTML, CSS, JavaScript
- RESTful HTTP APIs (JSON, IFA envelope)
- **jsQR 1.4.0** (Apache-2.0) for browser QR decoding

---

## Four modules

### Module 1 – Event Management (Lee Wan Sze)

- Event creation, editing, and deletion (where allowed by state)
- Approval workflow and publication
- Event duplication
- Public event directory and organiser dashboard
- Participant and attendance entry points on organiser event pages

Primary code: `app/Http/Controllers/EventManagement/`, `app/Patterns/EventState/`, `resources/views/events/`, `tests/Feature/EventManagement/`

### Module 2 – Event Registration (Gan Li Hui)

- Registration review and confirmation
- My Registrations, cancellation, registration QR
- Participant CSV export
- Capacity protection (including concurrency-aware controls)

Primary code: `app/Http/Controllers/EventRegistration/`, `app/Patterns/RegistrationChain/`, `resources/views/registrations/`, `tests/Feature/EventRegistration/`

### Module 3 – Attendance Management (Lee Wen Bin)

- Attendance dashboard, manual check-in, QR check-in
- Attendance correction and history
- Student My Attendance and attendance QR
- Attendance Information API

Primary code: `app/Http/Controllers/Attendance/`, `app/Patterns/AttendanceStrategy/`, `app/Services/Attendance/`, `resources/views/attendance/`, `tests/Feature/Attendance/`

### Module 4 – User Management (Rafael Hon Zhong Hang)

- Authentication (login / logout / registration flows)
- User management and role-aware behaviour
- Profile management and role-based navigation
- User Information API and shared API client infrastructure

Primary code: `app/Http/Controllers/Auth/`, `app/Http/Controllers/Admin/UserManagementController.php`, `app/Patterns/UserAccount/`, `resources/views/auth/`, `tests/Feature/UserManagement/`

---

## Four design patterns

| Module | Pattern | Purpose | Location |
|--------|---------|---------|----------|
| 1 | **State** | Encapsulate event lifecycle transitions (draft → pending → published / rejected / cancelled) and guard illegal transitions | `app/Patterns/EventState/` |
| 2 | **Chain of Responsibility** | Validate registration step-by-step (published event, deadline, capacity, duplicates) without a single monolithic checker | `app/Patterns/RegistrationChain/` |
| 3 | **Strategy** | Swap manual vs QR check-in algorithms behind a common recorder interface | `app/Patterns/AttendanceStrategy/` |
| 4 | **Factory Method** | Create role-specific user accounts through creators/products without hard-coding every role in one registrar | `app/Patterns/UserAccount/` |

Each pattern keeps module rules local while the integrated system stays consistent at HTTP and policy boundaries.

---

## Five web service APIs

Shared rules (see `docs/api/IFA.md`):

- Header `X-API-KEY` must match `SERVICE_API_KEY`
- Request identity via `requestID` / `X-Request-ID` and/or `timestamp`
- JSON **IFA envelope**: `status` = **`S`** (success), **`F`** (fail), **`E`** (error), plus `timestamp`, `requestID`, `message`, `data`
- Response timestamps use ISO 8601 (UTC-oriented application time handling)

| # | API | Provider | Consumer | Endpoints |
|---|-----|----------|----------|-----------|
| 1 | User Information | Module 4 | Modules 1, 2, 3 | `GET /api/v1/users/{userId}` |
| 2 | Event Information | Module 1 | Module 2 | `GET /api/v1/events`, `GET /api/v1/events/{eventId}` |
| 3 | Registration Information | Module 2 | Module 3 | `GET /api/v1/events/{eventId}/registrations` |
| 4 | Registration History | Module 2 | Module 4 | `GET /api/v1/users/{userId}/registrations` |
| 5 | Attendance Information | Module 3 | Module 1 | `GET /api/v1/events/{eventId}/attendance` |

Routes: `routes/api.php`
Clients: `app/Services/Api/*ServiceClient.php`

Nested example: Attendance Information loads `registeredCount` from the Registration Information API over real HTTP (not by reading Module 2 tables inside the Attendance API transaction path).

---

## Secure coding

Security is implemented in Laravel policies, middleware, validation, services, database constraints, and automated tests — for example:

- **Broken Access Control / IDOR** — policies return 403/404 for cross-user or cross-organisation access
- **Stored XSS** — Blade escaping and validated uploads (banners reject unsafe types)
- **CSRF** — web form POSTs require CSRF tokens
- **Registration capacity concurrency** — transactional checks and unique/active registration constraints
- **HMAC-SHA256 attendance QR** — signed short-lived tokens; nonce hashed at rest
- **Replay prevention** — one-time consume / revoke semantics for attendance QR tokens
- **Login rate limiting** — lockout after repeated failed attempts
- **Password rules and role restrictions** — validated registration / account creation by role

Further detail: `docs/attendance/SECURITY.md`, `docs/PROGRESS.md`, and feature tests under `tests/Feature/`.

---

## Project structure

```text
app/                 Application code (controllers, models, policies, services, patterns)
config/              Laravel and project configuration (including services / attendance)
database/
  migrations/        Authoritative schema evolution for development
  seeders/           Synthetic demo seeders for Laravel installs
  sql/               Academic SQL setup scripts for lecturer checklist (see below)
public/              Public assets (CSS/JS, jsQR vendor build)
resources/views/     Blade UI for all four modules
routes/              web.php (UI) and api.php (five APIs)
tests/               Feature, security, and MySQL isolation tests
docs/                Progress, IFA, attendance docs, licences
```

---

## Database setup

See **[`database/sql/README.md`](database/sql/README.md)** for full instructions.

Two supported methods (choose one for the initial schema):

1. **Method A — SQL scripts** — import `01_create_database.sql` → `02_create_schema.sql` → `03_initial_data.sql`
2. **Method B — Laravel** — create the database, then `php artisan migrate` and `php artisan db:seed`

Do **not** import the full schema SQL and then re-run the historical CREATE migrations against an empty migration ledger on the same database.

Database name used by the SQL scripts: `campus_event_system`.

---

## Licences / third-party

- Application code in this repository is submitted for BMIT3173 coursework.
- **jsQR 1.4.0** is vendored under **Apache-2.0** (not MIT).
  See [`docs/licenses/THIRD_PARTY.md`](docs/licenses/THIRD_PARTY.md) and [`docs/licenses/jsqr-1.4.0/`](docs/licenses/jsqr-1.4.0/).

---

## Repository

Private GitHub repository: [https://github.com/wansze0306/the-campus-edit](https://github.com/wansze0306/the-campus-edit)

Default branch: `main`
