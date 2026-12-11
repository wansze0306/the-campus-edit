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

- [ ] Not started (awaiting approval)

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

Change or remove these accounts before any real deployment.
