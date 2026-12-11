# THE CAMPUS EDIT — Interface Agreement (IFA)

Author: Rafael Hon Zhong Hang (shared web service infrastructure and Module 4)

This document defines the RESTful JSON web services exchanged between the four modules of the Campus Event Management and Registration System. Each section is added when the corresponding service is implemented.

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

## 3. Running the services locally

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
```

Automated tests: provider tests call the routes directly; consumer tests use `Http::fake()` with `Http::preventStrayRequests()` so no real network call is made.
