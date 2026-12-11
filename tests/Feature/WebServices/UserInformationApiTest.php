<?php

/**
 * Module: User Management (Module 4) - provider tests for the User Information API.
 * Author: Rafael Hon Zhong Hang
 */

namespace Tests\Feature\WebServices;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserInformationApiTest extends TestCase
{
    use RefreshDatabase;

    private const API_KEY = 'test-module-api-key';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.campus_api.key' => self::API_KEY]);
    }

    /**
     * @return array<string, string>
     */
    private function apiHeaders(): array
    {
        return ['X-API-KEY' => self::API_KEY];
    }

    public function test_returns_user_information_in_ifa_envelope(): void
    {
        $user = User::factory()->clubRepresentative()->create([
            'name' => 'Club Chloe',
            'email' => 'chloe@example.com',
        ]);

        $this->getJson("/api/v1/users/{$user->id}?requestID=REQ-0001", $this->apiHeaders())
            ->assertOk()
            ->assertJsonStructure(['status', 'timestamp', 'requestID', 'message', 'data'])
            ->assertJsonPath('status', 'S')
            ->assertJsonPath('requestID', 'REQ-0001')
            ->assertJsonPath('data.userID', $user->id)
            ->assertJsonPath('data.name', 'Club Chloe')
            ->assertJsonPath('data.email', 'chloe@example.com')
            ->assertJsonPath('data.role', 'club_representative')
            ->assertJsonPath('data.roleLabel', 'Club Representative')
            ->assertJsonPath('data.emailVerified', true)
            ->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.remember_token');
    }

    public function test_timestamp_alone_is_accepted_as_request_identifier(): void
    {
        $user = User::factory()->create();

        $this->getJson("/api/v1/users/{$user->id}?timestamp=".urlencode(now()->toIso8601String()), $this->apiHeaders())
            ->assertOk()
            ->assertJsonPath('status', 'S')
            ->assertJsonPath('requestID', null);
    }

    public function test_request_id_header_is_accepted(): void
    {
        $user = User::factory()->create();

        $this->getJson("/api/v1/users/{$user->id}", $this->apiHeaders() + ['X-Request-ID' => 'HDR-42'])
            ->assertOk()
            ->assertJsonPath('requestID', 'HDR-42');
    }

    public function test_missing_request_identifier_returns_fail(): void
    {
        $user = User::factory()->create();

        $this->getJson("/api/v1/users/{$user->id}", $this->apiHeaders())
            ->assertStatus(400)
            ->assertJsonPath('status', 'F')
            ->assertJsonPath('message', 'The request identifier is missing or invalid.');
    }

    public function test_unknown_user_returns_fail_404(): void
    {
        $this->getJson('/api/v1/users/999999?requestID=REQ-404', $this->apiHeaders())
            ->assertNotFound()
            ->assertJsonPath('status', 'F')
            ->assertJsonPath('requestID', 'REQ-404')
            ->assertJsonPath('data', null);
    }

    public function test_missing_or_wrong_api_key_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->getJson("/api/v1/users/{$user->id}?requestID=REQ-1")
            ->assertUnauthorized()
            ->assertJsonPath('status', 'F');

        $this->getJson("/api/v1/users/{$user->id}?requestID=REQ-1", ['X-API-KEY' => 'wrong'])
            ->assertUnauthorized()
            ->assertJsonPath('status', 'F');
    }

    public function test_unconfigured_api_key_returns_error(): void
    {
        config(['services.campus_api.key' => '']);

        $this->getJson('/api/v1/users/1?requestID=REQ-1', ['X-API-KEY' => ''])
            ->assertStatus(503)
            ->assertJsonPath('status', 'E');
    }

    public function test_unknown_api_route_returns_fail_envelope(): void
    {
        $this->getJson('/api/v1/does-not-exist?requestID=REQ-1', $this->apiHeaders())
            ->assertNotFound()
            ->assertJsonPath('status', 'F')
            ->assertJsonStructure(['status', 'timestamp', 'requestID', 'message', 'data']);
    }

    public function test_non_numeric_user_id_is_not_routed(): void
    {
        $this->getJson("/api/v1/users/1%20OR%201=1?requestID=REQ-1", $this->apiHeaders())
            ->assertNotFound()
            ->assertJsonPath('status', 'F');
    }
}
