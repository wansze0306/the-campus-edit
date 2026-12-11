<?php

/**
 * Shared Web Service infrastructure (used by all four modules).
 * Author: Rafael Hon Zhong Hang
 */

namespace App\Http\Middleware;

use App\Support\Api\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\Response;

/**
 * IFA rule: every request must carry a requestID or a timestamp.
 * requestID may be sent as a parameter or as the X-Request-ID header.
 */
class EnsureRequestIdentifier
{
    public function handle(Request $request, Closure $next): Response
    {
        $input = [
            'requestID' => $request->header('X-Request-ID') ?? $request->input('requestID'),
            'timestamp' => $request->input('timestamp'),
        ];

        $validator = Validator::make($input, [
            'requestID' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9\-_.:]+$/', 'required_without:timestamp'],
            'timestamp' => ['nullable', 'date', 'required_without:requestID'],
        ], [
            'requestID.required_without' => 'Either requestID or timestamp is required.',
            'timestamp.required_without' => 'Either requestID or timestamp is required.',
        ]);

        if ($validator->fails()) {
            return ApiResponse::fail('The request identifier is missing or invalid.', 400, [
                'errors' => $validator->errors()->toArray(),
            ]);
        }

        return $next($request);
    }
}
