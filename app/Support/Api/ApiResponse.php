<?php

/**
 * Shared Web Service infrastructure (used by all four modules).
 * Author: Rafael Hon Zhong Hang
 *
 * Builds the standard IFA response envelope:
 * { status: S|F|E, timestamp, requestID, message, data }
 *
 *   S = Success - the request was processed.
 *   F = Fail    - the request was understood but rejected
 *                 (invalid input, not found, unauthorised, rate limited).
 *   E = Error   - an unexpected server-side error occurred.
 */

namespace App\Support\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class ApiResponse
{
    public const SUCCESS = 'S';

    public const FAIL = 'F';

    public const ERROR = 'E';

    public static function success(mixed $data, string $message = 'Request processed successfully.', int $httpStatus = 200): JsonResponse
    {
        return self::make(self::SUCCESS, $message, $data, $httpStatus);
    }

    public static function fail(string $message, int $httpStatus = 400, mixed $data = null): JsonResponse
    {
        return self::make(self::FAIL, $message, $data, $httpStatus);
    }

    public static function error(string $message = 'An unexpected error occurred. Please try again later.', int $httpStatus = 500): JsonResponse
    {
        return self::make(self::ERROR, $message, null, $httpStatus);
    }

    /**
     * Convert any exception thrown inside /api/* into the IFA envelope.
     * Internal error details are never exposed to the caller.
     */
    public static function fromException(Throwable $e): JsonResponse
    {
        if ($e instanceof ValidationException) {
            return self::fail('The request parameters are invalid.', 422, ['errors' => $e->errors()]);
        }

        if ($e instanceof HttpExceptionInterface && $e->getStatusCode() < 500) {
            $message = match ($e->getStatusCode()) {
                404 => 'The requested resource was not found.',
                405 => 'The HTTP method is not allowed for this endpoint.',
                429 => 'Too many requests. Please slow down.',
                default => 'The request could not be processed.',
            };

            return self::fail($message, $e->getStatusCode());
        }

        report($e);

        return self::error();
    }

    private static function make(string $status, string $message, mixed $data, int $httpStatus): JsonResponse
    {
        return response()->json([
            'status' => $status,
            'timestamp' => now()->toIso8601String(),
            'requestID' => self::requestId(request()),
            'message' => $message,
            'data' => $data,
        ], $httpStatus);
    }

    private static function requestId(Request $request): ?string
    {
        $requestId = $request->header('X-Request-ID') ?? $request->input('requestID');

        return is_string($requestId) && $requestId !== '' ? mb_substr($requestId, 0, 64) : null;
    }
}
