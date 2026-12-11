<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 */

namespace Tests\Feature\EventRegistration\Concerns;

use App\Http\Controllers\Api\V1\EventInfoController;
use App\Http\Controllers\Api\V1\RegistrationHistoryController;
use App\Http\Controllers\Api\V1\RegistrationInfoController;
use App\Http\Controllers\Api\V1\UserInfoController;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Answers the outgoing HTTP calls of the service clients with the real API
 * controllers reading the test database, so the IFA shapes are the genuine
 * ones. Every call is recorded with the transaction level at that moment,
 * which lets tests prove that no web service call happens inside a
 * database transaction.
 */
trait FakesCampusApis
{
    /** @var list<array{path: string, transactionLevel: int}> */
    protected array $campusApiCalls = [];

    /** Transaction level of the test itself (RefreshDatabase wraps each test in one). */
    protected int $baselineTransactionLevel = 0;

    /** @var array<string, mixed> */
    private array $campusApiOverrides = [];

    private bool $campusApisFaked = false;

    /**
     * @param  array<string, mixed>  $overrides  Http::fake() stubs that take priority (for example an unavailable service).
     */
    protected function fakeCampusApis(array $overrides = []): void
    {
        config([
            'services.campus_api.base_url' => 'http://campus-api.test',
            'services.campus_api.key' => 'test-key',
        ]);

        // Http::fake() stubs are matched in registration order, so overrides
        // are kept here and checked first by the single catch-all stub.
        $this->campusApiOverrides = $overrides;

        if ($this->campusApisFaked) {
            return;
        }

        $this->campusApisFaked = true;
        $this->baselineTransactionLevel = DB::transactionLevel();

        Http::preventStrayRequests();
        Http::fake([
            'campus-api.test/*' => fn (ClientRequest $request) => $this->answerFromDatabase($request),
        ]);
    }

    private function answerFromDatabase(ClientRequest $request): mixed
    {
        foreach ($this->campusApiOverrides as $pattern => $response) {
            if (Str::is(Str::start($pattern, '*'), $request->url())) {
                return $response;
            }
        }

        $path = (string) parse_url($request->url(), PHP_URL_PATH);
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        $this->campusApiCalls[] = ['path' => $path, 'transactionLevel' => DB::transactionLevel()];

        $incoming = Request::create($path, 'GET', $query);

        try {
            $response = match (true) {
                (bool) preg_match('#^/api/v1/users/(\d+)$#', $path, $m) => app(UserInfoController::class)->show($incoming, (int) $m[1]),
                (bool) preg_match('#^/api/v1/users/(\d+)/registrations$#', $path, $m) => app(RegistrationHistoryController::class)->index($incoming, (int) $m[1]),
                (bool) preg_match('#^/api/v1/events/(\d+)$#', $path, $m) => app(EventInfoController::class)->show($incoming, (int) $m[1]),
                (bool) preg_match('#^/api/v1/events/(\d+)/registrations$#', $path, $m) => app(RegistrationInfoController::class)->index($incoming, (int) $m[1]),
                default => ApiResponse::fail('The requested resource was not found.', 404),
            };
        } catch (Throwable $e) {
            $response = ApiResponse::fromException($e);
        }

        /** @var JsonResponse $response */
        return Http::response($response->getData(true), $response->getStatusCode());
    }

    protected function assertNoApiCallInsideTransaction(): void
    {
        $this->assertNotEmpty($this->campusApiCalls, 'Expected at least one web service call.');

        foreach ($this->campusApiCalls as $call) {
            $this->assertSame($this->baselineTransactionLevel, $call['transactionLevel'], "Web service call {$call['path']} was made inside a database transaction.");
        }
    }
}
