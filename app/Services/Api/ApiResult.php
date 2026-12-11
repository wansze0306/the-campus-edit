<?php

/**
 * Shared Web Service infrastructure (used by all four modules).
 * Author: Rafael Hon Zhong Hang
 */

namespace App\Services\Api;

use App\Support\Api\ApiResponse;

/**
 * The parsed IFA envelope returned by another module's web service.
 */
final readonly class ApiResult
{
    public function __construct(
        public string $status,
        public string $message,
        public mixed $data,
        public ?string $requestId,
        public ?string $timestamp,
        public ?int $httpStatus = null,
    ) {}

    public static function error(string $requestId, string $message, ?int $httpStatus = null): self
    {
        return new self(ApiResponse::ERROR, $message, null, $requestId, now()->toIso8601String(), $httpStatus);
    }

    public function isSuccess(): bool
    {
        return $this->status === ApiResponse::SUCCESS;
    }

    public function isFail(): bool
    {
        return $this->status === ApiResponse::FAIL;
    }

    public function isError(): bool
    {
        return $this->status === ApiResponse::ERROR;
    }
}
