# Attendance workflows (Module 3)

Author: Lee Wen Bin
Phase: 4.7

All times shown to users are Malaysia Time (MYT, UTC+8). Storage is UTC
`DATETIME` without changing the MySQL session time zone.

## Check-in window

Opens `ATTENDANCE_EARLY_CHECKIN_MINUTES` (default 60) before `events.start_at`
and closes at `events.end_at`. Outside the window: no QR issue, no manual or
QR check-in, no correction.

## Manual check-in

1. Organiser opens `GET /manage/events/{event}/attendance`.
2. **Manual check-in** tab and dashboard **Quick link** both go to
   `#participant-list` on the same page (real Participants section — not an
   empty anchor). `public/js/attendance-nav.js` forces same-page hash scroll
   and tab highlight; full page loads still work without JS.
3. Chooses a registered participant → review page.
4. `POST .../check-in` (CSRF, throttle) → `ManualAttendanceStrategy` →
   Registration Information API (before any transaction) →
   `AttendanceWriter` (locks Event → Registration).
5. Result flash on the dashboard. Duplicate / cancelled / unpublished /
   outside window are refused by the server.

## QR check-in

### Student

1. `GET /my/registrations/{registration}/attendance-qr` (owner only).
2. `AttendanceQrTokenService` issues `TCEA1…` (120 s TTL by default), revokes
   earlier unused tokens, renders SVG (bacon/QR).
3. Countdown + `POST .../refresh` (CSRF, throttle).

### Organiser

1. `GET /manage/events/{event}/attendance/scan`.
2. Camera (`getUserMedia` + local jsQR 1.4.0) or paste token.
3. `POST .../preview` — verifies, never consumes.
4. Explicit `POST .../confirm` — `QrAttendanceStrategy` → API pre-check →
   atomic consume + insert.
5. Scanning alone never records attendance.

## Correction

1. Records page lists current and voided check-ins.
2. `POST .../records/{attendance}/correct` with `void_reason` (CSRF).
3. Row is voided (`active_marker` NULL), never deleted; participant may
   check in again with a new QR or manual action. Consumed QR nonces are not
   reused.

## Cancellation interaction (Module 2)

- Cancel is refused when a current attendance exists.
- Successful cancel revokes unused attendance QR tokens.
- Attribution on `RegistrationService` remains Module 2; Module 3 additions
  are marked in comments.

## Inter-module HTTP

| Consumer | Provider | Path |
| --- | --- | --- |
| Module 3 | Module 2 Registration Information | `GET /api/v1/events/{id}/registrations` |
| Module 3 | Module 4 User Information | `GET /api/v1/users/{id}` |
| Module 1 | Module 3 Attendance Information | `GET /api/v1/events/{id}/attendance` |

All use `X-API-KEY`, request identifiers and the IFA `S` / `F` / `E` envelope.
Nested Attendance → Registration calls need two local HTTP processes (see
`docs/attendance/SECURITY.md`).

## Evidence index (Phase 4.7)

| Item | Location |
| --- | --- |
| Security matrix | `docs/attendance/SECURITY.md` |
| Browser screenshots | `docs/attendance/evidence/p47-*.png` |
| MySQL races | `tests/MySql/ParallelAttendanceTest.php` |
| CSRF | `tests/Feature/Attendance/AttendanceCsrfTest.php` |
| Forgery / replay matrix | `tests/Feature/Attendance/AttendanceThreatMatrixTest.php` |

## Local development: three `artisan serve` processes

A single PHP built-in server process cannot reliably handle nested HTTP
calls (the Attendance Information endpoint calls Registration Information
over HTTP). Use three local servers:

| Process | Port | Role |
| --- | --- | --- |
| Main website | `8000` | Blade UI; `SERVICE_BASE_URL` → Attendance API `:8001` |
| Registration API | `8002` | Nested Registration Information provider |
| Attendance API | `8001` | Attendance Information; its process `SERVICE_BASE_URL` → `:8002` |

Required communication path:

```text
Browser / Web UI (:8000)
  → Attendance Information API (:8001)
    → Registration Information API (:8002)
```

### Exact startup (three terminals)

Keep the project `.env` pointing the web app at the Attendance API:

```env
SERVICE_BASE_URL=http://127.0.0.1:8001
SERVICE_API_KEY=<same shared key as X-API-KEY>
```

Then start the processes in this order:

```bash
# Terminal 1 — Main Website
php artisan serve --host=127.0.0.1 --port=8000

# Terminal 2 — Registration API (nested provider)
php artisan serve --host=127.0.0.1 --port=8002

# Terminal 3 — Attendance API (overrides SERVICE_BASE_URL for nested calls only)
SERVICE_BASE_URL=http://127.0.0.1:8002 php artisan serve --host=127.0.0.1 --port=8001
```

Do not change the committed `.env` / `.env.example` `SERVICE_BASE_URL` away
from `:8001`. Terminal 3 overrides it for that process only so Attendance can
reach Registration on `:8002`.

### Verification checklist

1. API key: requests without `X-API-KEY` receive `401` / IFA `E`.
2. Request ID: send `X-Request-ID` (or rely on server generation); responses
   echo `requestID` in the IFA envelope.
3. Nested HTTP: `GET /api/v1/events/{id}/attendance` on `:8001` returns
   `status: "S"` when `:8002` is up; if `:8002` is down, expect a graceful
   `E` / unavailable message (never fake counts).
4. Web summary: organiser Event Detail on `:8000` shows live Attendance
   Summary figures from the API, or the English unavailable message when a
   required server is down.
5. Optional artisan probe: `php artisan services:attendance-info {eventId}`
   against the same `.env` (calls `:8001`).

Do not hardcode attendance statistics in Blade. Do not expose API keys in
views, URLs or client-side JavaScript. API contracts stay unchanged.

See also `.env.example` and `docs/attendance/SECURITY.md`.
