# THE CAMPUS EDIT — Interface Agreement (IFA)

Author: Rafael Hon Zhong Hang (shared web service infrastructure and Module 4)

This document defines the RESTful JSON web services exchanged between the four modules of the Campus Event Management and Registration System. Each section is added when the corresponding service is implemented.

### Module integration overview (five APIs)

| # | API | Protocol / function | Provider (source) | Consumer (target) | URL |
| --- | --- | --- | --- | --- | --- |
| 1 | User Information API | HTTP GET — look up one user by ID | Module 4 — User Management (Rafael Hon Zhong Hang) | Module 1 — Event Management (organiser verification); Module 2 — Event Registration (student verification); Module 3 — Attendance (participant names) | `GET /api/v1/users/{userID}` |
| 2 | Event Information API | HTTP GET — list or show published/cancelled events | Module 1 — Event Management (Lee Wan Sze) | Module 2 — Event Registration (event eligibility before register) | `GET /api/v1/events`, `GET /api/v1/events/{eventID}` |
| 3 | Registration Information API | HTTP GET — registrations of one event | Module 2 — Event Registration (Gan Li Hui) | Module 3 — Attendance (verify registration / dashboard / `registeredCount` for Attendance API) | `GET /api/v1/events/{eventID}/registrations` |
| 4 | Registration History API | HTTP GET — registrations of one user | Module 2 — Event Registration (Gan Li Hui) | Module 4 — User Management (profile history panel) | `GET /api/v1/users/{userID}/registrations` |
| 5 | Attendance Information API | HTTP GET — attendance summary and records of one event | Module 3 — Attendance Management (Lee Wen Bin) | Module 1 — Event Management (organiser event detail summary) | `GET /api/v1/events/{eventID}/attendance` |

All five APIs use the shared IFA envelope (`S` / `F` / `E`), `X-API-KEY`, and `requestID` or `timestamp`. Consumers call them over real HTTP through `App\Services\Api\*ServiceClient` classes; no module may query another module's controllers or tables directly for these contracts.

## 1. Common Rules (all services)

| Item | Rule |
| --- | --- |
| Protocol | HTTP/1.1, RESTful, JSON (`Accept: application/json`) |
| Base URL | Value of `SERVICE_BASE_URL` (default `http://127.0.0.1:8001`) |
| Version prefix | `/api/v1` |
| Authentication | Header `X-API-KEY` must equal the shared `SERVICE_API_KEY` |
| Request identifier | Every request must contain `requestID` (query/body or `X-Request-ID` header) **or** `timestamp` |
| Rate limit | 120 requests per minute per client |

### 1.1 Common request parameters

| Field | Location | Type | Mandatory | Description |
| --- | --- | --- | --- | --- |
| `X-API-KEY` | Header | String | Mandatory | Shared inter-module API key |
| `requestID` | Query / Body / `X-Request-ID` header | String (max 64, `A-Z a-z 0-9 - _ . :`) | Mandatory if `timestamp` is absent | Unique identifier of the request |
| `timestamp` | Query / Body | String (ISO 8601 date-time) | Mandatory if `requestID` is absent | Time the request was created |

### 1.2 Common response envelope

| Field | Type | Mandatory | Description |
| --- | --- | --- | --- |
| `status` | String (`S`, `F`, `E`) | Mandatory | `S` = success, `F` = fail (request rejected), `E` = error (server-side problem) |
| `timestamp` | String (ISO 8601 date-time) | Mandatory | Time the response was generated |
| `requestID` | String or null | Mandatory | Echo of the request identifier, null if only `timestamp` was sent |
| `message` | String | Mandatory | Human-readable result description |
| `data` | Object or null | Mandatory | Response payload; null when there is no payload |

### 1.3 Status and HTTP code mapping

| Situation | `status` | HTTP code |
| --- | --- | --- |
| Request processed | `S` | 200 |
| Missing/invalid `requestID` and `timestamp` | `F` | 400 |
| Missing or wrong `X-API-KEY` | `F` | 401 |
| Resource not found / unknown endpoint | `F` | 404 |
| Invalid parameters | `F` | 422 |
| Rate limit exceeded | `F` | 429 |
| Unexpected server error | `E` | 500 |
| Service not configured (no API key set) | `E` | 503 |

## 2. User Information API

| Item | Value |
| --- | --- |
| Function name | Get User Information |
| HTTP method | `GET` |
| Endpoint URL | `/api/v1/users/{userID}` |
| Source module (provider) | Module 4 — User Management (Rafael Hon Zhong Hang) |
| Target modules (consumers) | Module 1 — Event Management (verify event organisers and submitting users); Module 2 — Event Registration (verify registering students) |
| Provider code | `App\Http\Controllers\Api\V1\UserInfoController@show` |
| Consumer code | `App\Services\Api\UserServiceClient` (`getUser()`, `userHasRole()`) |

### 2.1 Request parameters

| Field | Location | Type | Mandatory | Description |
| --- | --- | --- | --- | --- |
| `userID` | Path | Integer | Mandatory | ID of the user to retrieve |
| `X-API-KEY` | Header | String | Mandatory | Shared API key |
| `requestID` | Query or `X-Request-ID` header | String | Mandatory if no `timestamp` | Unique request identifier |
| `timestamp` | Query | String (ISO 8601) | Mandatory if no `requestID` | Request creation time |

### 2.2 Response `data` fields (when `status` = `S`)

| Field | Type | Mandatory | Description |
| --- | --- | --- | --- |
| `userID` | Integer | Mandatory | User ID |
| `name` | String | Mandatory | Full name |
| `email` | String | Mandatory | Email address (lower case) |
| `role` | String | Mandatory | Role name: `student`, `club_representative`, `administrator`, `external_organisation` |
| `roleLabel` | String | Mandatory | Display label of the role |
| `emailVerified` | Boolean | Mandatory | Whether the email address is verified |
| `registeredAt` | String (ISO 8601) | Optional | Account creation time |

Passwords and remember tokens are never returned.

### 2.3 Examples

Request:

```http
GET /api/v1/users/2?requestID=DEMO-001 HTTP/1.1
Host: 127.0.0.1:8001
Accept: application/json
X-API-KEY: <SERVICE_API_KEY>
```

Success response (HTTP 200):

```json
{
  "status": "S",
  "timestamp": "2026-12-11T08:05:08+00:00",
  "requestID": "DEMO-001",
  "message": "User information retrieved successfully.",
  "data": {
    "userID": 2,
    "name": "Computing Club Representative",
    "email": "clubrep@campusedit.test",
    "role": "club_representative",
    "roleLabel": "Club Representative",
    "emailVerified": true,
    "registeredAt": "2026-12-11T08:02:25+00:00"
  }
}
```

Fail response — user not found (HTTP 404):

```json
{
  "status": "F",
  "timestamp": "2026-12-11T08:05:08+00:00",
  "requestID": "DEMO-002",
  "message": "User 9999 was not found.",
  "data": null
}
```

Fail response — missing request identifier (HTTP 400):

```json
{
  "status": "F",
  "timestamp": "2026-12-11T08:05:08+00:00",
  "requestID": null,
  "message": "The request identifier is missing or invalid.",
  "data": {
    "errors": {
      "requestID": ["Either requestID or timestamp is required."],
      "timestamp": ["Either requestID or timestamp is required."]
    }
  }
}
```

### 2.4 Consumption by Module 1 — Event Management

Module 1 calls this API over HTTP through `App\Services\EventManagement\OrganiserVerifier` (which uses `UserServiceClient`):

| When | Check | On `F` / wrong role | On `E` (service unavailable) |
| --- | --- | --- | --- |
| An organiser submits an event for approval (`EventWorkflowController@submit`) | Role is `club_representative`, `external_organisation` or `administrator` | Submission refused, event stays Draft | Submission refused with "service unavailable" message |
| An administrator adds a member to an organisation (`OrganisationController@addMember`) | Role matches the organisation type (club → `club_representative`, external → `external_organisation`) | Member not linked | Member not linked |

## 3. Event Information API

Author: Lee Wan Sze (Module 1 — Event Management)

| Item | Value |
| --- | --- |
| Function names | List Events; Get Event Information |
| HTTP method | `GET` |
| Endpoint URLs | `/api/v1/events` and `/api/v1/events/{eventID}` |
| Source module (provider) | Module 1 — Event Management (Lee Wan Sze) |
| Target modules (consumers) | Module 2 — Event Registration (check that an event exists, is published and open for registration; read capacity and deadline); other modules needing event details |
| Provider code | `App\Http\Controllers\Api\V1\EventInfoController@index` / `@show`, `App\Http\Resources\EventInfoResource` |
| Consumer code | `App\Services\Api\EventServiceClient` (`listEvents()`, `getEvent()`, `isOpenForRegistration()`); live check `php artisan services:event-info {eventID?}` |

Visibility rule (State pattern): only events whose state is visible to services are returned — `published` and `cancelled`. Draft, Pending Approval and Rejected events always return `F` 404, so unpublished information never leaves Module 1. Cancelled events are returned so that other modules learn about the cancellation.

### 3.1 Request parameters — `GET /api/v1/events`

| Field | Location | Type | Mandatory | Description |
| --- | --- | --- | --- | --- |
| `X-API-KEY` | Header | String | Mandatory | Shared API key |
| `requestID` / `timestamp` | Query or `X-Request-ID` header | String | One of them mandatory | See section 1.1 |
| `status` | Query | String (`published`, `cancelled`) | Optional | Default `published` |
| `category` | Query | String (category slug, e.g. `workshop`) | Optional | Filter by category |
| `organisationID` | Query | Integer | Optional | Filter by organising organisation |
| `from` / `to` | Query | String (date) | Optional | Event start date range (`to` must not be before `from`) |
| `upcoming` | Query | `1` or `0` | Optional | `1` = only events that have not started |
| `perPage` | Query | Integer 1–50 | Optional | Default 15 |
| `page` | Query | Integer ≥ 1 | Optional | Default 1 |

### 3.2 Request parameters — `GET /api/v1/events/{eventID}`

| Field | Location | Type | Mandatory | Description |
| --- | --- | --- | --- | --- |
| `eventID` | Path | Integer | Mandatory | ID of the event |
| `X-API-KEY` | Header | String | Mandatory | Shared API key |
| `requestID` / `timestamp` | Query or `X-Request-ID` header | String | One of them mandatory | See section 1.1 |

### 3.3 Event object (`data` for a single event; each item of `data.events` for the list)

| Field | Type | Mandatory | Description |
| --- | --- | --- | --- |
| `eventID` | Integer | Mandatory | Event ID |
| `title` | String | Mandatory | Event title |
| `description` | String | Mandatory | Plain-text description (consumers must escape it when displaying) |
| `status` | String | Mandatory | `published` or `cancelled` |
| `statusLabel` | String | Mandatory | Display label of the status |
| `isOpenForRegistration` | Boolean | Mandatory | True when published, not started and the registration deadline has not passed |
| `category` | Object | Mandatory | `categoryID`, `name`, `slug` |
| `venue` | Object | Mandatory | `venueID`, `name`, `location`, `capacity` |
| `organisation` | Object or null | Mandatory | `organisationID`, `name`, `type` (`club` / `external`); null for internal TAR UMT events |
| `organiserName` | String | Mandatory | Organisation name, or `TAR UMT` |
| `createdByUserID` | Integer | Mandatory | User who created the event (can be checked with the User Information API) |
| `capacity` | Integer | Mandatory | Maximum participants |
| `startAt` / `endAt` | String (ISO 8601, UTC with `Z`) | Mandatory | Event schedule (for example `2027-01-14T03:00:00Z` = 11:00 AM Malaysia Time) |
| `registrationDeadline` | String (ISO 8601, UTC with `Z`) or null | Mandatory | Null = registration open until the event starts |
| `bannerUrl` | String or null | Mandatory | Public URL of the banner image |
| `publishedAt` / `cancelledAt` / `updatedAt` | String (ISO 8601, UTC with `Z`) or null | Mandatory | Lifecycle timestamps |

List responses wrap the events as `data.events` (array) plus `data.pagination` (`currentPage`, `perPage`, `total`, `lastPage`). An empty list is still `S` with the message "No events match the request."

### 3.4 Examples (captured from the API server on port 8001)

Request:

```http
GET /api/v1/events/4?requestID=1318613b-680b-4b01-8d3b-536a266f6218 HTTP/1.1
Host: 127.0.0.1:8001
Accept: application/json
X-API-KEY: <SERVICE_API_KEY>
```

Success response (HTTP 200):

```json
{
  "status": "S",
  "timestamp": "2026-12-11T09:58:57+00:00",
  "requestID": "1318613b-680b-4b01-8d3b-536a266f6218",
  "message": "Event information retrieved successfully.",
  "data": {
    "eventID": 4,
    "title": "Innovation and Technology Forum",
    "description": "Explore new perspectives on technology, innovation and the ideas shaping tomorrow.",
    "status": "published",
    "statusLabel": "Published",
    "isOpenForRegistration": true,
    "category": { "categoryID": 1, "name": "Seminar", "slug": "seminar" },
    "venue": { "venueID": 4, "name": "Lecture Theatre 1", "location": "Block D, Ground Floor", "capacity": 300 },
    "organisation": { "organisationID": 2, "name": "Partner University Career Network", "type": "external" },
    "organiserName": "Partner University Career Network",
    "createdByUserID": 3,
    "capacity": 250,
    "startAt": "2027-01-14T03:00:00Z",
    "endAt": "2027-01-14T06:00:00Z",
    "registrationDeadline": "2027-01-12T03:00:00Z",
    "bannerUrl": null,
    "publishedAt": "2026-12-11T09:39:17Z",
    "cancelledAt": null,
    "updatedAt": "2026-12-11T09:39:17Z"
  }
}
```

Fail response — event not published (Pending Approval) (HTTP 404):

```json
{
  "status": "F",
  "timestamp": "2026-12-11T09:58:57+00:00",
  "requestID": "cb4701a6-5831-4509-a792-2cc7b0fce386",
  "message": "Event 5 was not found.",
  "data": null
}
```

List request and response (shortened):

```http
GET /api/v1/events?requestID=DEMO-EVT-LIST&perPage=2&status=published HTTP/1.1
```

```json
{
  "status": "S",
  "timestamp": "2026-12-11T09:58:57+00:00",
  "requestID": "DEMO-EVT-LIST",
  "message": "Event list retrieved successfully.",
  "data": {
    "events": [ { "eventID": 1, "title": "Career Development Workshop", "...": "..." }, { "eventID": 2, "...": "..." } ],
    "pagination": { "currentPage": 1, "perPage": 2, "total": 4, "lastPage": 2 }
  }
}
```

Fail response — invalid parameters (HTTP 422), e.g. `status=draft`:

```json
{
  "status": "F",
  "timestamp": "2026-12-11T09:58:57+00:00",
  "requestID": "DEMO-EVT-BAD",
  "message": "The request parameters are invalid.",
  "data": { "errors": { "status": ["The selected status is invalid."] } }
}
```

## 4. Running the services locally

The web application and the API server are two processes of the same code base. Calling the API on a separate process prevents a web request from waiting on a request to itself (the PHP built-in server handles one request at a time). This works on macOS and Windows.

```bash
# Terminal 1 - web application
php artisan serve --port=8000

# Terminal 2 - API server (SERVICE_BASE_URL)
php artisan serve --port=8001
```

Consumer check over real HTTP:

```bash
php artisan services:user-info 1
php artisan services:event-info      # upcoming published events
php artisan services:event-info 4    # one event
php artisan services:registration-info 4         # registrations of event 4
php artisan services:registration-info --user=3  # registration history of user 3
php artisan services:attendance-info 4           # attendance summary of event 4
```

Automated tests: provider tests call the routes directly; consumer tests use `Http::fake()` with `Http::preventStrayRequests()` so no real network call is made.

## 5. Registration Information API

Author: Gan Li Hui (Module 2 — Event Registration)

| Item | Value |
| --- | --- |
| Function name | Get Event Registrations |
| HTTP method | `GET` |
| Endpoint URL | `/api/v1/events/{eventID}/registrations` |
| Source module (provider) | Module 2 — Event Registration (Gan Li Hui) |
| Target modules (consumers) | Module 3 — Attendance (list of registered participants to check in); Module 1 — Event Management (seat usage) |
| Provider code | `App\Http\Controllers\Api\V1\RegistrationInfoController@index`, `App\Http\Resources\RegistrationInfoResource` |
| Consumer code | `App\Services\Api\RegistrationServiceClient::getEventRegistrations()`; live check `php artisan services:registration-info {eventID}` |

Visibility rule: same as the Event Information API — only `published` and `cancelled` events are answered; other events return `F` 404. Privacy rule: no names or email addresses are returned. Consumers that need contact details call the User Information API with `userID`.

### 5.1 Request parameters

| Field | Location | Type | Mandatory | Description |
| --- | --- | --- | --- | --- |
| `eventID` | Path | Integer | Mandatory | ID of the event |
| `X-API-KEY` | Header | String | Mandatory | Shared API key |
| `requestID` / `timestamp` | Query or `X-Request-ID` header | String | One of them mandatory | See section 1.1 |
| `status` | Query | String (`registered`, `cancelled`) | Optional | Filter by registration status; default all |
| `perPage` | Query | Integer 1–100 | Optional | Default 50 |
| `page` | Query | Integer ≥ 1 | Optional | Default 1 |

### 5.2 Response `data` fields (when `status` = `S`)

| Field | Type | Mandatory | Description |
| --- | --- | --- | --- |
| `event.eventID` | Integer | Mandatory | Event ID |
| `event.title` | String | Mandatory | Event title |
| `event.status` | String | Mandatory | `published` or `cancelled` |
| `event.capacity` | Integer | Mandatory | Seats offered |
| `event.registeredCount` | Integer | Mandatory | Active (not cancelled) registrations |
| `event.remainingSeats` | Integer | Mandatory | `capacity - registeredCount`, never below 0 |
| `registrations[]` | Array | Mandatory | Registration objects (section 5.3), oldest first |
| `pagination` | Object | Mandatory | `currentPage`, `perPage`, `total`, `lastPage` |

### 5.3 Registration object (also used by section 6)

| Field | Type | Mandatory | Description |
| --- | --- | --- | --- |
| `registrationID` | Integer | Mandatory | Registration ID |
| `registrationCode` | String | Mandatory | Public code `TCE-XXXX-XXXX-XXXX` (not a credential) |
| `eventID` | Integer | Mandatory | Event ID |
| `userID` | Integer | Mandatory | Registered user ID |
| `status` | String | Mandatory | `registered` or `cancelled` |
| `registeredAt` | String (ISO 8601, UTC `Z`) | Mandatory | Time of registration |
| `cancelledAt` | String (ISO 8601, UTC `Z`) | Optional | Time of cancellation; `null` when active |
| `event` | Object | Optional | Only in section 6: `eventID`, `title`, `status`, `startAt`, `endAt`, `venueName` |

### 5.4 Examples

Request:

```http
GET /api/v1/events/4/registrations?requestID=DEMO-REG-001&status=registered HTTP/1.1
X-API-KEY: <shared key>
Accept: application/json
```

Success response (HTTP 200):

```json
{
  "status": "S",
  "timestamp": "2026-12-11T10:00:00+00:00",
  "requestID": "DEMO-REG-001",
  "message": "Registration information retrieved successfully.",
  "data": {
    "event": { "eventID": 4, "title": "Career Development Workshop", "status": "published", "capacity": 80, "registeredCount": 1, "remainingSeats": 79 },
    "registrations": [
      { "registrationID": 1, "registrationCode": "TCE-7KQM-3XPA-9HRT", "eventID": 4, "userID": 3, "status": "registered", "registeredAt": "2026-12-11T09:30:00Z", "cancelledAt": null }
    ],
    "pagination": { "currentPage": 1, "perPage": 50, "total": 1, "lastPage": 1 }
  }
}
```

Fail response (HTTP 404, unknown or unpublished event):

```json
{
  "status": "F",
  "timestamp": "2026-12-11T10:00:00+00:00",
  "requestID": "DEMO-REG-404",
  "message": "Event 999 was not found.",
  "data": null
}
```

## 6. Registration History API

Author: Gan Li Hui (Module 2 — Event Registration)

| Item | Value |
| --- | --- |
| Function name | Get User Registration History |
| HTTP method | `GET` |
| Endpoint URL | `/api/v1/users/{userID}/registrations` |
| Source module (provider) | Module 2 — Event Registration (Gan Li Hui) |
| Target modules (consumers) | Module 4 — User Management (registration history panel on the profile page); Module 3 — Attendance |
| Provider code | `App\Http\Controllers\Api\V1\RegistrationHistoryController@index`, `App\Http\Resources\RegistrationInfoResource` |
| Consumer code | `App\Services\Api\RegistrationServiceClient::getUserRegistrations()`, used by `ProfileController@edit`; live check `php artisan services:registration-info --user={userID}` |

### 6.1 Request parameters

| Field | Location | Type | Mandatory | Description |
| --- | --- | --- | --- | --- |
| `userID` | Path | Integer | Mandatory | ID of the user |
| `X-API-KEY` | Header | String | Mandatory | Shared API key |
| `requestID` / `timestamp` | Query or `X-Request-ID` header | String | One of them mandatory | See section 1.1 |
| `status` | Query | String (`registered`, `cancelled`) | Optional | Filter by registration status |
| `limit` | Query | Integer 1–100 | Optional | Default 50; newest registrations first |

### 6.2 Response `data` fields (when `status` = `S`)

| Field | Type | Mandatory | Description |
| --- | --- | --- | --- |
| `userID` | Integer | Mandatory | User ID from the path |
| `registrations[]` | Array | Mandatory | Registration objects (section 5.3) including the `event` summary; empty array when the user has none |

### 6.3 Example

```json
{
  "status": "S",
  "timestamp": "2026-12-11T10:00:00+00:00",
  "requestID": "DEMO-HIS-001",
  "message": "Registration history retrieved successfully.",
  "data": {
    "userID": 3,
    "registrations": [
      {
        "registrationID": 1, "registrationCode": "TCE-7KQM-3XPA-9HRT", "eventID": 4, "userID": 3,
        "status": "registered", "registeredAt": "2026-12-11T09:30:00Z", "cancelledAt": null,
        "event": { "eventID": 4, "title": "Career Development Workshop", "status": "published", "startAt": "2027-01-10T02:00:00Z", "endAt": "2027-01-10T05:00:00Z", "venueName": "Dewan Utama" }
      }
    ]
  }
}
```

An unknown `userID` returns `F` with HTTP 404 (`"User 999 was not found."`). If the API is unavailable, the profile page shows "Your registration history is temporarily unavailable." and the rest of the page still works.

## 7. Attendance Information API

Author: Lee Wen Bin (Module 3 — Attendance Management)

| Item | Value |
| --- | --- |
| Protocol | HTTP/1.1, RESTful, JSON |
| Function name | Get Event Attendance |
| Description | Returns the attendance summary and the current (non-voided) check-in records of one event. `registeredCount` is taken from the Registration Information API over real HTTP; it is never invented locally. |
| Source module (provider) | Module 3 — Attendance Management (Lee Wen Bin) |
| Target module (consumer) | Module 1 — Event Management (attendance summary on the organiser event detail page) |
| Endpoint URL | `/api/v1/events/{eventID}/attendance` |
| HTTP method | `GET` |
| Provider code | `App\Http\Controllers\Api\V1\AttendanceInfoController@index`, `App\Http\Resources\AttendanceInfoResource` |
| Consumer code | `App\Services\Api\AttendanceServiceClient::getEventAttendance()`, used by `EventController@show`; live check `php artisan services:attendance-info {eventID}` |

Visibility rule: same as the Event and Registration Information APIs — only `published` and `cancelled` events are answered; other events return `F` 404. Privacy rule: no names, emails, passwords, QR secrets or nonce values are returned. Voided (corrected) attendance rows are excluded from the list and from `checkedInCount`.

### 7.1 Request parameters

| Field | Location | Type | Mandatory | Description |
| --- | --- | --- | --- | --- |
| `eventID` | Path | Integer | Mandatory | ID of the event |
| `X-API-KEY` | Header | String | Mandatory | Shared API key |
| `requestID` / `timestamp` | Query or `X-Request-ID` header | String | One of them mandatory | See section 1.1 |
| `perPage` | Query | Integer 1–100 | Optional | Default 50 |
| `page` | Query | Integer ≥ 1 | Optional | Default 1 |

### 7.2 Response `data` fields (when `status` = `S`)

| Field | Type | Mandatory | Description |
| --- | --- | --- | --- |
| `event.eventID` | Integer | Mandatory | Event ID |
| `event.title` | String | Mandatory | Event title |
| `event.status` | String | Mandatory | `published` or `cancelled` |
| `event.capacity` | Integer | Mandatory | Seats offered |
| `summary.registeredCount` | Integer | Mandatory | Active registrations from the Registration Information API |
| `summary.checkedInCount` | Integer | Mandatory | Current (non-voided) attendance records |
| `summary.remainingCount` | Integer | Mandatory | `max(0, registeredCount - checkedInCount)` |
| `summary.attendanceRate` | Number | Mandatory | Percentage to one decimal place (`0` when nobody is registered) |
| `attendances[]` | Array | Mandatory | Current attendance objects (section 7.3), newest first |
| `pagination` | Object | Mandatory | `currentPage`, `perPage`, `total`, `lastPage` |

### 7.3 Attendance object

| Field | Type | Mandatory | Description |
| --- | --- | --- | --- |
| `attendanceID` | Integer | Mandatory | Attendance ID |
| `registrationID` | Integer | Mandatory | Registration ID |
| `registrationCode` | String | Mandatory | Public registration code |
| `userID` | Integer | Mandatory | Participant user ID (use the User Information API for the name) |
| `attendanceMethod` | String | Mandatory | `manual` or `qr` |
| `checkedInAt` | String (ISO 8601, UTC `Z`) | Mandatory | Check-in time |
| `checkedInBy` | Integer | Mandatory | User ID of the organiser or administrator who recorded the check-in |

### 7.4 Examples

Request:

```http
GET /api/v1/events/4/attendance?requestID=DEMO-ATT-001&perPage=50 HTTP/1.1
Host: 127.0.0.1:8001
Accept: application/json
X-API-KEY: <SERVICE_API_KEY>
```

Successful response (HTTP 200):

```json
{
  "status": "S",
  "timestamp": "2026-12-12T03:00:00+00:00",
  "requestID": "DEMO-ATT-001",
  "message": "Attendance information retrieved successfully.",
  "data": {
    "event": { "eventID": 4, "title": "Career Development Workshop", "status": "published", "capacity": 80 },
    "summary": { "registeredCount": 40, "checkedInCount": 12, "remainingCount": 28, "attendanceRate": 30.0 },
    "attendances": [
      {
        "attendanceID": 9,
        "registrationID": 1,
        "registrationCode": "TCE-7KQM-3XPA-9HRT",
        "userID": 3,
        "attendanceMethod": "qr",
        "checkedInAt": "2026-12-12T02:15:00Z",
        "checkedInBy": 2
      }
    ],
    "pagination": { "currentPage": 1, "perPage": 50, "total": 12, "lastPage": 1 }
  }
}
```

Failed response (HTTP 404, unknown or unpublished event):

```json
{
  "status": "F",
  "timestamp": "2026-12-12T03:00:00+00:00",
  "requestID": "DEMO-ATT-404",
  "message": "Event 999 was not found.",
  "data": null
}
```

Error response (HTTP 503, Registration Information API unavailable):

```json
{
  "status": "E",
  "timestamp": "2026-12-12T03:00:00+00:00",
  "requestID": "DEMO-ATT-503",
  "message": "The Registration Information service is currently unavailable.",
  "data": null
}
```

If the Attendance Information API is unavailable, Module 1's organiser event detail page shows "Attendance figures are temporarily unavailable." and the rest of the page still works. The API key is never sent to the browser.
