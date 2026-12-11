<?php

/**
 * Shared Web Service infrastructure (used by all four modules).
 * Author: Rafael Hon Zhong Hang
 */

namespace App\Http\Middleware;

use App\Support\Api\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Only callers that present the shared module API key in the X-API-KEY
 * header may use the inter-module web services.
 */
class VerifyApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $expectedKey = (string) config('services.campus_api.key');

        if ($expectedKey === '') {
            return ApiResponse::error('The web service is not configured.', 503);
        }

        $providedKey = $request->header('X-API-KEY');

        if (! is_string($providedKey) || ! hash_equals($expectedKey, $providedKey)) {
            return ApiResponse::fail('A valid API key is required.', 401);
        }

        return $next($request);
    }
}
