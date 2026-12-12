# Attendance security (Module 3)

Author: Lee Wen Bin
Phase: 4.7 — Security and MySQL integration testing

This document records the mandatory threat checks for Attendance Management.
Automated coverage lives under `tests/Feature/Attendance/` and
`tests/MySql/ParallelAttendanceTest.php`. Live HTTP and browser evidence is
summarised at the end.

## Threat 1 — QR forgery

Payload format: `TCEA1.{nonce}.{expires}.{signature}`
HMAC-SHA256 with `hash_equals()` in `AttendanceQrTokenService::resolve()`.
The payload never carries registration ID, user ID, name or email. Only the
SHA-256 of the nonce is stored.

| Attack | Expected outcome | Primary tests |
| --- | --- | --- |
| Forged HMAC signature | `forged_token` | `AttendanceThreatMatrixTest`, `QrAttendanceStrategyTest`, `QrScanHttpTest` |
| Modified nonce | `forged_token` | same |
| Modified expiration | `forged_token` | same |
| Incorrect signing secret | `forged_token` | same |
| Invalid token format | `invalid_token` | same |
| Registration QR / confirmation URL | `invalid_token` | same |
| Token for another event | `wrong_event` | same |
| Unknown nonce | `unknown_token` | same |
| Revoked token | `token_revoked` | same |

Responses never include `ATTENDANCE_QR_SECRET`, raw nonce bytes, `nonce_hash`,
emails or passwords (`AttendanceThreatMatrixTest::assertSafeResponse`,
`AttendanceInformationApiTest`).

## Threat 2 — Replay

| Attack | Expected outcome | Primary tests |
| --- | --- | --- |
| Reuse of a consumed token | `token_already_used` | `AttendanceThreatMatrixTest`, `QrAttendanceStrategyTest`, `QrScanHttpTest` |
| Expired token | `expired_token` | same |
| Revoked token | `token_revoked` | same |
| Two simultaneous confirmations | Exactly one attendance; token consumed once | `ParallelAttendanceTest::test_a_qr_replay_race_*` (MySQL) |
| Reuse after correction | `token_already_used` (nonce stays consumed) | `AttendanceThreatMatrixTest`, `QrAttendanceStrategyTest` |
| Reuse after cancellation | `token_revoked` or `registration_cancelled` | `AttendanceThreatMatrixTest`, `CancellationAttendanceGuardTest` |

Token consumption and attendance insert run in one transaction
(`AttendanceWriter`). If the insert fails, consumption rolls back
(`QrAttendanceStrategyTest::test_failed_insert_rolls_back_the_token_consumption`).

## CSRF

Laravel skips CSRF while `runningUnitTests()` is true. Phase 4.7 binds a
subclass of `PreventRequestForgery` that returns false from that method
(`AttendanceCsrfTest`), so missing or wrong tokens return **419**.

Covered POSTs: manual check-in, QR confirm, attendance correction, attendance
QR refresh, registration cancellation. Live curl against the web process also
returned **419** (`CSRF token mismatch`) for
`POST /manage/events/1/attendance/scan/confirm` without a token after login.

## Access control and IDOR

| Actor | Manage attendance | Student QR / My Attendance |
| --- | --- | --- |
| Guest | redirect to login | redirect to login |
| Student | 403 | own records only; other students' IDs → 404 |
| Other organisation club rep | 404 | n/a |
| Owning organiser / administrator | allowed | n/a |

Attendance Information API requires `X-API-KEY` (`hash_equals`) and a request
identifier. Missing or wrong key → IFA status `F` with HTTP 401.

## MySQL concurrency (`campus_event_system_testing` only)

Run: `php vendor/bin/phpunit -c phpunit.mysql.xml`

`MySqlTestCase::assertTestingDatabase()` and every worker refuse
`campus_event_system`. Workers use `Illuminate\Support\Facades\Process::pool`
with independent PHP processes and connections.

| Case | Result (12 Dec 2026) |
| --- | --- |
| A. QR replay race | Exactly one success; one current attendance; token consumed once |
| B. Manual vs QR race | Exactly one success; one current attendance |
| C. Cancel vs check-in race | Consistent: either cancelled with no attendance, or checked in with cancel refused (`already_checked_in`) |
| D. Correction vs re-check-in | At most one `active_marker` current row |
| E. Integrity | DATETIME columns, unique indexes, FKs, UTC storage, voided history kept |

## Real HTTP integration

Nested Attendance → Registration calls deadlock on a single
`php artisan serve` process. Evidence used two processes:

- Outer Attendance API: `127.0.0.1:8011` with `SERVICE_BASE_URL=http://127.0.0.1:8012`
- Nested Registration / User APIs: `127.0.0.1:8012`

Observed:

- Attendance `GET /api/v1/events/1/attendance` → IFA **S**, UTC `timestamp` with offset, no email/secret leakage
- Missing API key → **401** / IFA **F**
- `php artisan services:attendance-info 1` (Module 1 client) → **S** against 8011
- Registration Information API on 8012 → **S**

## Browser and camera

Screenshots: `docs/attendance/evidence/`.

| Surface | Desktop | 390px mobile |
| --- | --- | --- |
| Attendance dashboard | `p47-desktop-dashboard.png` | (dashboard visited; scanner/records captured at 390px) |
| QR scanner UI | `p47-desktop-scanner.png` | `p47-mobile-390-scanner.png` |
| Records | — | `p47-mobile-390-records.png` |
| My Attendance | `p47-desktop-my-attendance.png` | — |
| Student Attendance QR | `p47-desktop-student-qr.png` | — |

Camera: UI loads local `jsQR-1.4.0.js`, shows START/STOP, HTTPS/localhost
guidance, and disables the camera when the check-in window is closed. **No
live camera decode or physical QR scan was performed in Phase 4.7** (demo
events were outside the open window; no HTTPS tunnel or new package was
added). Camera decode behaviour remains covered by the local asset tests and
the preview → confirm HTTP path with pasted tokens.
