<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Participant names from the User Information API of User Management
 * (Module 4), over real HTTP. Only the name is kept (never the email or
 * role), cached for a short time so a participant list does not call the
 * API for every row on every page view. Failed lookups are not cached.
 */

namespace App\Services\Attendance;

use App\Services\Api\UserServiceClient;
use Illuminate\Support\Facades\Cache;

final class ParticipantNames
{
    public const CACHE_SECONDS = 600;

    public const UNAVAILABLE = 'Name unavailable';

    /** @var array<int, string|null> */
    private array $resolved = [];

    public function __construct(private readonly UserServiceClient $users) {}

    public function name(int $userId): ?string
    {
        if (array_key_exists($userId, $this->resolved)) {
            return $this->resolved[$userId];
        }

        $key = self::cacheKey($userId);
        $name = Cache::get($key);

        if (! is_string($name)) {
            $result = $this->users->getUser($userId);
            $name = $result->isSuccess() && is_string($result->data['name'] ?? null) ? $result->data['name'] : null;

            if ($name !== null) {
                Cache::put($key, $name, self::CACHE_SECONDS);
            }
        }

        return $this->resolved[$userId] = $name;
    }

    /**
     * @param  iterable<int>  $userIds
     * @return array<int, string|null>
     */
    public function many(iterable $userIds): array
    {
        $names = [];

        foreach ($userIds as $userId) {
            $names[(int) $userId] = $this->name((int) $userId);
        }

        return $names;
    }

    public static function cacheKey(int $userId): string
    {
        return "attendance:participant-name:{$userId}";
    }
}
