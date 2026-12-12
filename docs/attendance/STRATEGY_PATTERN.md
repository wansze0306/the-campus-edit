# Strategy Pattern – Attendance Management (Module 3)

Module: Attendance Management (Module 3)
Author: Lee Wen Bin

## 1. Description

The Strategy pattern (Gamma et al., 1994) defines a family of algorithms, puts each one in its own class behind a common interface, and lets the client choose one at run time without changing the code that uses it.

Attendance can be recorded in two ways that solve the same task (mark one registration as attended) but need different checks:

| Strategy | Input | Extra checks before recording |
| --- | --- | --- |
| `ManualAttendanceStrategy` | Registration ID chosen by an organiser from the participant list | none beyond the shared eligibility checks |
| `QrAttendanceStrategy` | Payload scanned from the student's attendance QR code | HMAC-SHA256 signature, expiry, one-time nonce (not used, not revoked), token belongs to the scanned event |

Both strategies then use the same collaborators: `RegistrationVerifier` (Registration Information API, real HTTP, before any transaction) and `AttendanceWriter` (one transaction with the lock order Event → Registration → Attendance QR token).

## 2. Participants

| Role in the pattern | Class (path) |
| --- | --- |
| Strategy (interface) | `App\Patterns\AttendanceStrategy\AttendanceStrategy` (`app/Patterns/AttendanceStrategy/AttendanceStrategy.php`) |
| Concrete strategy | `App\Patterns\AttendanceStrategy\ManualAttendanceStrategy` |
| Concrete strategy | `App\Patterns\AttendanceStrategy\QrAttendanceStrategy` |
| Context | `App\Services\Attendance\AttendanceRecorder` (`app/Services/Attendance/AttendanceRecorder.php`) |
| Shared input / output | `AttendanceRequest`, `AttendanceResult` (`app/Patterns/AttendanceStrategy/`) |
| Shared services used by the strategies | `RegistrationVerifier`, `AttendanceWriter`, `AttendanceQrTokenService`, `CheckInWindow` (`app/Services/Attendance/`) |

## 3. Class diagram (matches the code)

```mermaid
classDiagram
    direction LR
    class AttendanceStrategy {
        <<interface>>
        +method() string
        +record(AttendanceRequest request) AttendanceResult
    }
    class ManualAttendanceStrategy {
        -RegistrationVerifier verifier
        -AttendanceWriter writer
        +method() string
        +record(AttendanceRequest request) AttendanceResult
    }
    class QrAttendanceStrategy {
        -AttendanceQrTokenService tokens
        -RegistrationVerifier verifier
        -AttendanceWriter writer
        +method() string
        +record(AttendanceRequest request) AttendanceResult
    }
    class AttendanceRecorder {
        -array~string, AttendanceStrategy~ strategies
        -AttendanceStrategy strategy
        +__construct(iterable strategies)
        +using(AttendanceStrategy strategy) AttendanceRecorder
        +forMethod(string method) AttendanceRecorder
        +methods() list~string~
        +record(AttendanceRequest request) AttendanceResult
    }
    class AttendanceRequest {
        +string method
        +Event event
        +User actor
        +int registrationId
        +string qrPayload
        +manual(Event, User, int)$ AttendanceRequest
        +qr(Event, User, string)$ AttendanceRequest
    }
    class AttendanceResult {
        +bool successful
        +Attendance attendance
        +string reason
        +string message
        +success(Attendance)$ AttendanceResult
        +failure(string, string)$ AttendanceResult
    }
    class RegistrationVerifier {
        +check(Event, int registrationId) AttendanceResult
    }
    class AttendanceWriter {
        +record(Event, int, string, User, AttendanceQrToken) AttendanceResult
    }
    class AttendanceQrTokenService {
        +issue(Registration, User) IssuedAttendanceToken
        +resolve(string payload, Event) AttendanceQrToken
    }
    class CheckInWindow {
        +opensAt(Event) CarbonImmutable
        +isOpen(Event, CarbonInterface) bool
    }
    class RegistrationServiceClient {
        +getEventRegistrations(int eventId, array filters) ApiResult
    }

    AttendanceStrategy <|.. ManualAttendanceStrategy
    AttendanceStrategy <|.. QrAttendanceStrategy
    AttendanceRecorder o-- "0..*" AttendanceStrategy : injected
    AttendanceRecorder --> AttendanceStrategy : delegates to selected
    AttendanceStrategy ..> AttendanceRequest
    AttendanceStrategy ..> AttendanceResult
    ManualAttendanceStrategy --> RegistrationVerifier
    ManualAttendanceStrategy --> AttendanceWriter
    QrAttendanceStrategy --> AttendanceQrTokenService
    QrAttendanceStrategy --> RegistrationVerifier
    QrAttendanceStrategy --> AttendanceWriter
    AttendanceWriter --> CheckInWindow
    AttendanceQrTokenService --> CheckInWindow
    RegistrationVerifier --> RegistrationServiceClient
```

## 4. How it works in the code

1. `AppServiceProvider::register()` tags both concrete strategies as `attendance.strategies` and tells the container to inject that tagged collection into `AttendanceRecorder`. Each strategy receives its own collaborators by constructor injection.
2. A caller selects the algorithm either directly, `$recorder->using($qrStrategy)`, or by method name, `$recorder->forMethod('qr')`. `forMethod()` is a map lookup keyed by each strategy's `method()`; there is no `switch` or `if` on the method.
3. `AttendanceRecorder::record()` refuses to run without a selected strategy (`LogicException`) and refuses a request whose method does not match the selected strategy (`InvalidArgumentException`), then delegates to `$strategy->record($request)`.
4. Every strategy returns an `AttendanceResult`, so controllers handle success and failure the same way for both methods.

```php
// Context delegates to whichever strategy was selected.
$result = $recorder->forMethod(Attendance::METHOD_QR)
    ->record(AttendanceRequest::qr($event, $organiser, $scannedPayload));
```

## 5. Justification

- **Different algorithms, one task.** Manual and QR check-in end in the same record but differ in their verification steps. Putting each in its own class keeps the QR security checks (signature, expiry, nonce) out of the manual path and avoids one large conditional method.
- **Open for extension.** A future method (for example NFC student cards) is a new class implementing `AttendanceStrategy` plus one tag entry; the recorder, controllers and existing strategies do not change.
- **Testable in isolation.** Each strategy is tested on its own (`ManualAttendanceStrategyTest`, `QrAttendanceStrategyTest`); the context is tested with spy strategies (`AttendanceRecorderTest`).
- **Shared consistency rules.** Both strategies reuse `RegistrationVerifier` and `AttendanceWriter`, so the cross-module rules (API check outside transactions, lock order, unique keys) are written once.
- **Distinct from the other modules.** Module 1 uses State, Module 2 uses Chain of Responsibility, Module 4 uses Factory Method; Strategy is unique to Module 3.

## 6. Test evidence

| Test class | Tests | Covers |
| --- | --- | --- |
| `Tests\Feature\Attendance\AttendanceRecorderTest` | 9 | container injection of both strategies, delegation, selection by method, unknown method, no strategy, method mismatch, common contract |
| `Tests\Feature\Attendance\ManualAttendanceStrategyTest` | 13 | success, unregistered, cancelled, cancellation after the API check, duplicate, re-check-in after a void, window boundaries, configurable window, unpublished event, service outage, lock order |
| `Tests\Feature\Attendance\QrAttendanceStrategyTest` | 21 | valid QR, opaque payload, forged, modified, other secret, expiry, configurable TTL, unknown nonce, revoked, replay, reuse after correction, locked recheck, registration QR rejected, wrong event, cancellation after issue, rollback, lock order, issuance rules, secret handling |

## References

Gamma, E., Helm, R., Johnson, R., & Vlissides, J. (1994). *Design patterns: Elements of reusable object-oriented software*. Addison-Wesley.
