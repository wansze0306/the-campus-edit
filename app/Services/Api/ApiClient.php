<?php

/**
 * Shared Web Service infrastructure (used by all four modules).
 * Author: Rafael Hon Zhong Hang
 */

namespace App\Services\Api;

use App\Support\Api\ApiResponse;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Sends real HTTP requests to another module's web service and returns
 * the IFA envelope as an ApiResult. Never throws: connection problems and
 * malformed responses are reported as status E.
 */
class ApiClient
{
    /**
     * @param  array<string, scalar|null>  $query
     */
    public function get(string $path, array $query = []): ApiResult
    {
        $requestId = (string) Str::uuid();

        try {
            $response = Http::baseUrl((string) config('services.campus_api.base_url'))
                ->withHeaders([
                    'X-API-KEY' => (string) config('services.campus_api.key'),
                    'X-Request-ID' => $requestId,
                ])
                ->acceptJson()
                ->timeout((int) config('services.campus_api.timeout', 5))
                ->retry(2, 200, fn (Throwable $e) => $e instanceof ConnectionException, throw: false)
                ->get($path, array_merge($query, [
                    'requestID' => $requestId,
                    'timestamp' => now()->toIso8601String(),
                ]));
        } catch (ConnectionException) {
            return ApiResult::error($requestId, 'The requested service is currently unavailable.');
        }

        $body = $response->json();

        if (! is_array($body) || ! in_array($body['status'] ?? null, [ApiResponse::SUCCESS, ApiResponse::FAIL, ApiResponse::ERROR], true)) {
            return ApiResult::error($requestId, 'The service returned an invalid response.', $response->status());
        }

        return new ApiResult(
            status: $body['status'],
            message: (string) ($body['message'] ?? ''),
            data: $body['data'] ?? null,
            requestId: $body['requestID'] ?? $requestId,
            timestamp: $body['timestamp'] ?? null,
            httpStatus: $response->status(),
        );
    }
}
