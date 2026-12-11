<?php

/**
 * Module: User Management (Module 4) - consumer tests for UserServiceClient.
 * Author: Rafael Hon Zhong Hang
 */

namespace Tests\Feature\WebServices;

use App\Services\Api\UserServiceClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class UserServiceClientTest extends TestCase
{
    private const BASE_URL = 'http://api.campus.test';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.campus_api.base_url' => self::BASE_URL,
            'services.campus_api.key' => 'consumer-test-key',
        ]);

        Http::preventStrayRequests();
    }

    private function client(): UserServiceClient
    {
        return app(UserServiceClient::class);
    }

    public function test_success_response_is_parsed_and_request_follows_ifa(): void
    {
        Http::fake([
            self::BASE_URL.'/api/v1/users/7*' => Http::response([
                'status' => 'S',
                'timestamp' => '2026-12-11T08:00:00+00:00',
                'requestID' => 'echoed-id',
                'message' => 'User information retrieved successfully.',
                'data' => ['userID' => 7, 'name' => 'Club Chloe', 'role' => 'club_representative'],
            ]),
        ]);

        $result = $this->client()->getUser(7);

        $this->assertTrue($result->isSuccess());
        $this->assertSame('Club Chloe', $result->data['name']);
        $this->assertSame('echoed-id', $result->requestId);

        Http::assertSent(function (Request $request) {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return $request->method() === 'GET'
                && str_starts_with($request->url(), self::BASE_URL.'/api/v1/users/7')
                && $request->hasHeader('X-API-KEY', 'consumer-test-key')
                && $request->hasHeader('X-Request-ID')
                && ! empty($query['requestID'])
                && ! empty($query['timestamp']);
        });
    }

    public function test_fail_response_is_reported_as_fail(): void
    {
        Http::fake([
            self::BASE_URL.'/*' => Http::response([
                'status' => 'F',
                'timestamp' => '2026-12-11T08:00:00+00:00',
                'requestID' => 'x',
                'message' => 'User 99 was not found.',
                'data' => null,
            ], 404),
        ]);

        $result = $this->client()->getUser(99);

        $this->assertTrue($result->isFail());
        $this->assertSame(404, $result->httpStatus);
        $this->assertSame('User 99 was not found.', $result->message);
    }

    public function test_error_response_is_reported_as_error(): void
    {
        Http::fake([
            self::BASE_URL.'/*' => Http::response([
                'status' => 'E',
                'timestamp' => '2026-12-11T08:00:00+00:00',
                'requestID' => 'x',
                'message' => 'An unexpected error occurred. Please try again later.',
                'data' => null,
            ], 500),
        ]);

        $this->assertTrue($this->client()->getUser(1)->isError());
    }

    public function test_unreachable_service_returns_error_without_throwing(): void
    {
        Http::fake(fn () => throw new ConnectionException('Connection refused'));

        $result = $this->client()->getUser(1);

        $this->assertTrue($result->isError());
        $this->assertSame('The requested service is currently unavailable.', $result->message);
    }

    public function test_malformed_response_returns_error(): void
    {
        Http::fake([self::BASE_URL.'/*' => Http::response('<html>Not JSON</html>', 200)]);

        $result = $this->client()->getUser(1);

        $this->assertTrue($result->isError());
        $this->assertSame('The service returned an invalid response.', $result->message);
    }

    public function test_user_has_role_checks_the_remote_role(): void
    {
        Http::fake([
            self::BASE_URL.'/api/v1/users/5*' => Http::response([
                'status' => 'S', 'timestamp' => 't', 'requestID' => 'r', 'message' => 'ok',
                'data' => ['userID' => 5, 'role' => 'student'],
            ]),
            self::BASE_URL.'/api/v1/users/6*' => Http::response([
                'status' => 'F', 'timestamp' => 't', 'requestID' => 'r', 'message' => 'not found', 'data' => null,
            ], 404),
        ]);

        $this->assertTrue($this->client()->userHasRole(5, 'student'));
        $this->assertFalse($this->client()->userHasRole(5, 'administrator', 'club_representative'));
        $this->assertFalse($this->client()->userHasRole(6, 'student'));
    }
}
