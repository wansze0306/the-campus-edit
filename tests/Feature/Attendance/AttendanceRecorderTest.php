<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Strategy pattern context: dependency injection, delegation, selection
 * and refusal of invalid strategy execution.
 */

namespace Tests\Feature\Attendance;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\User;
use App\Patterns\AttendanceStrategy\AttendanceRequest;
use App\Patterns\AttendanceStrategy\AttendanceResult;
use App\Patterns\AttendanceStrategy\AttendanceStrategy;
use App\Patterns\AttendanceStrategy\ManualAttendanceStrategy;
use App\Patterns\AttendanceStrategy\QrAttendanceStrategy;
use App\Services\Attendance\AttendanceRecorder;
use InvalidArgumentException;
use LogicException;
use ReflectionClass;
use Tests\TestCase;

class AttendanceRecorderTest extends TestCase
{
    public function test_container_injects_both_concrete_strategies(): void
    {
        $recorder = app(AttendanceRecorder::class);

        $this->assertSame([Attendance::METHOD_MANUAL, Attendance::METHOD_QR], $recorder->methods());
        $this->assertInstanceOf(ManualAttendanceStrategy::class, $recorder->forMethod(Attendance::METHOD_MANUAL)->strategy());
        $this->assertInstanceOf(QrAttendanceStrategy::class, $recorder->forMethod(Attendance::METHOD_QR)->strategy());
    }

    public function test_recorder_delegates_to_the_selected_strategy(): void
    {
        $strategy = $this->spyStrategy(Attendance::METHOD_MANUAL);
        $request = $this->manualRequest();

        $result = (new AttendanceRecorder)->using($strategy)->record($request);

        $this->assertSame([$request], $strategy->received);
        $this->assertFalse($result->successful);
        $this->assertSame('spy', $result->reason);
    }

    public function test_for_method_selects_the_injected_strategy_by_its_method(): void
    {
        $manual = $this->spyStrategy(Attendance::METHOD_MANUAL);
        $qr = $this->spyStrategy(Attendance::METHOD_QR);
        $recorder = new AttendanceRecorder([$manual, $qr]);

        $this->assertSame($qr, $recorder->forMethod(Attendance::METHOD_QR)->strategy());
        $this->assertSame($manual, $recorder->forMethod(Attendance::METHOD_MANUAL)->strategy());
    }

    public function test_selecting_a_strategy_does_not_change_the_shared_recorder(): void
    {
        $recorder = new AttendanceRecorder([$this->spyStrategy(Attendance::METHOD_MANUAL)]);

        $selected = $recorder->forMethod(Attendance::METHOD_MANUAL);

        $this->assertNotSame($recorder, $selected);
        $this->assertNull($recorder->strategy());
    }

    public function test_unknown_method_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('No attendance strategy is registered for [nfc].');

        app(AttendanceRecorder::class)->forMethod('nfc');
    }

    public function test_recording_without_a_strategy_is_rejected(): void
    {
        $this->expectException(LogicException::class);

        (new AttendanceRecorder)->record($this->manualRequest());
    }

    public function test_a_request_cannot_run_on_another_methods_strategy(): void
    {
        $strategy = $this->spyStrategy(Attendance::METHOD_QR);

        try {
            (new AttendanceRecorder)->using($strategy)->record($this->manualRequest());
            $this->fail('A manual request was executed by the QR strategy.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('[manual] attendance request cannot be recorded by the [qr] strategy', $e->getMessage());
        }

        $this->assertSame([], $strategy->received);
    }

    public function test_both_strategies_follow_the_common_contract(): void
    {
        foreach ([ManualAttendanceStrategy::class, QrAttendanceStrategy::class] as $class) {
            $reflection = new ReflectionClass($class);

            $this->assertTrue($reflection->implementsInterface(AttendanceStrategy::class), "{$class} must implement AttendanceStrategy.");
            $this->assertSame(AttendanceResult::class, (string) $reflection->getMethod('record')->getReturnType());
            $this->assertSame(AttendanceRequest::class, (string) $reflection->getMethod('record')->getParameters()[0]->getType());
        }
    }

    public function test_strategies_receive_their_collaborators_from_the_container(): void
    {
        foreach ([ManualAttendanceStrategy::class, QrAttendanceStrategy::class] as $class) {
            $this->assertInstanceOf($class, app($class));
        }
    }

    private function manualRequest(): AttendanceRequest
    {
        return AttendanceRequest::manual((new Event)->forceFill(['id' => 1]), (new User)->forceFill(['id' => 1]), 10);
    }

    /**
     * @return AttendanceStrategy&object{received: list<AttendanceRequest>}
     */
    private function spyStrategy(string $method): AttendanceStrategy
    {
        return new class($method) implements AttendanceStrategy
        {
            /** @var list<AttendanceRequest> */
            public array $received = [];

            public function __construct(private readonly string $name) {}

            public function method(): string
            {
                return $this->name;
            }

            public function record(AttendanceRequest $request): AttendanceResult
            {
                $this->received[] = $request;

                return AttendanceResult::failure('spy', 'Recorded by the spy strategy.');
            }
        };
    }
}
