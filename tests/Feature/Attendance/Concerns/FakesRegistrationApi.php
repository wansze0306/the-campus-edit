<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 */

namespace Tests\Feature\Attendance\Concerns;

use Closure;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Answers the Registration Information API calls made through
 * RegistrationServiceClient by forwarding them to the real Module 2 API
 * route inside the test application, so the consumer is tested against
 * the provider's actual response schema. Records the transaction level of
 * every call to prove that no web service is called while locks are held.
 */
trait FakesRegistrationApi
{
    protected const SERVICE_KEY = 'attendance-test-key';

    /** @var list<array{url: string, transactionLevel: int}> */
    protected array $registrationApiCalls = [];

    protected int $baselineTransactionLevel = 0;

    protected bool $registrationApiDown = false;

    protected bool $userApiDown = false;

    /** Runs after the API has answered (for example to simulate a change in between). */
    protected ?Closure $afterRegistrationApiCall = null;

    protected function fakeRegistrationApi(): void
    {
        config(['services.campus_api.key' => self::SERVICE_KEY]);
        $this->baselineTransactionLevel = DB::transactionLevel();

        Http::fake(function (Request $request) {
            $this->registrationApiCalls[] = ['url' => $request->url(), 'transactionLevel' => DB::transactionLevel()];

            $parts = parse_url($request->url());
            $isUserApi = str_starts_with($parts['path'] ?? '', '/api/v1/users/');

            if ($isUserApi ? $this->userApiDown : $this->registrationApiDown) {
                return Http::response('Service Unavailable', 503);
            }

            // The API call can happen while a web page request is being handled;
            // keep that outer request (and its route) bound once the API answers.
            $outerRequest = app('request');
            $outerUser = auth()->user();
            $outerFollowRedirects = $this->followRedirects;

            $response = $this->getJson(
                ($parts['path'] ?? '/').(isset($parts['query']) ? '?'.$parts['query'] : ''),
                ['X-API-KEY' => self::SERVICE_KEY]
            );

            app()->instance('request', $outerRequest);
            $this->followRedirects = $outerFollowRedirects;
            if ($outerUser !== null) {
                auth()->setUser($outerUser);
            }

            if ($this->afterRegistrationApiCall !== null) {
                ($this->afterRegistrationApiCall)();
            }

            return Http::response($response->json(), $response->status());
        });
    }

    protected function assertNoApiCallInsideTransaction(): void
    {
        $this->assertNotEmpty($this->registrationApiCalls, 'The Registration Information API was not called.');

        foreach ($this->registrationApiCalls as $call) {
            $this->assertSame($this->baselineTransactionLevel, $call['transactionLevel'], "API call made inside a transaction: {$call['url']}");
        }
    }
}
