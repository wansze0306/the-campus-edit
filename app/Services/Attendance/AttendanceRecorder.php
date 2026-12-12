<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Design Pattern: Strategy - Context.
 *
 * Holds the selected AttendanceStrategy and delegates recording to it.
 * Strategies are injected by the service container (tagged
 * "attendance.strategies") and selected either directly with using() or by
 * method name with forMethod(); there is no conditional on the method.
 * using() and forMethod() return a new recorder, so a shared instance is
 * never left holding another caller's strategy.
 */

namespace App\Services\Attendance;

use App\Patterns\AttendanceStrategy\AttendanceRequest;
use App\Patterns\AttendanceStrategy\AttendanceResult;
use App\Patterns\AttendanceStrategy\AttendanceStrategy;
use InvalidArgumentException;
use LogicException;

final class AttendanceRecorder
{
    /** @var array<string, AttendanceStrategy> */
    private array $strategies = [];

    private ?AttendanceStrategy $strategy = null;

    /**
     * @param  iterable<AttendanceStrategy>  $strategies
     */
    public function __construct(iterable $strategies = [])
    {
        foreach ($strategies as $strategy) {
            $this->strategies[$strategy->method()] = $strategy;
        }
    }

    public function using(AttendanceStrategy $strategy): self
    {
        $recorder = clone $this;
        $recorder->strategy = $strategy;

        return $recorder;
    }

    public function forMethod(string $method): self
    {
        $strategy = $this->strategies[$method]
            ?? throw new InvalidArgumentException("No attendance strategy is registered for [{$method}].");

        return $this->using($strategy);
    }

    /**
     * @return list<string>
     */
    public function methods(): array
    {
        return array_keys($this->strategies);
    }

    public function strategy(): ?AttendanceStrategy
    {
        return $this->strategy;
    }

    public function record(AttendanceRequest $request): AttendanceResult
    {
        if ($this->strategy === null) {
            throw new LogicException('Select an attendance strategy before recording attendance.');
        }

        if ($request->method !== $this->strategy->method()) {
            throw new InvalidArgumentException(
                "A [{$request->method}] attendance request cannot be recorded by the [{$this->strategy->method()}] strategy."
            );
        }

        return $this->strategy->record($request);
    }
}
