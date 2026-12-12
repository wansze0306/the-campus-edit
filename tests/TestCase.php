<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tests never reach a real web service (for example the API server on
        // port 8001); every inter-module call must be answered by Http::fake().
        config(['services.campus_api.base_url' => 'http://campus-api.test']);
        Http::preventStrayRequests();
    }

    /**
     * Stub the Attendance Information API for Module 1 organiser event pages.
     * Http::fake() merges stubs, so this is safe to call alongside other fakes.
     *
     * @param  array{registeredCount?: int, checkedInCount?: int, remainingCount?: int, attendanceRate?: float}|null  $summary
     */
    protected function stubAttendanceInformationApi(?array $summary = null, string $status = 'S', int $httpStatus = 200): void
    {
        $summary ??= [
            'registeredCount' => 0,
            'checkedInCount' => 0,
            'remainingCount' => 0,
            'attendanceRate' => 0.0,
        ];

        Http::fake(function (Request $request) use ($summary, $status, $httpStatus) {
            if (! str_contains((string) parse_url($request->url(), PHP_URL_PATH), '/attendance')) {
                return;
            }

            return Http::response([
                'status' => $status,
                'timestamp' => now()->toIso8601String(),
                'requestID' => 'TEST-ATT',
                'message' => $status === 'S' ? 'Attendance information retrieved successfully.' : 'Unavailable.',
                'data' => $status === 'S' ? [
                    'event' => ['eventID' => 0, 'title' => '', 'status' => 'published', 'capacity' => 0],
                    'summary' => $summary,
                    'attendances' => [],
                    'pagination' => ['currentPage' => 1, 'perPage' => 1, 'total' => 0, 'lastPage' => 1],
                ] : null,
            ], $httpStatus);
        });
    }
}
