<?php

namespace App\Support;

use Closure;
use DateTimeInterface;
use Illuminate\Support\Facades\Cache;

final class UserPermissionCache
{
    public const DEFAULT_TTL = 86_400; // 1 day

    private static function tenantKeyPrefix(): string
    {
        $tenant = current_tenant() ?? 'default';
        $tenant = trim((string) $tenant);
        $tenant = $tenant !== '' ? $tenant : 'default';

        return "t:{$tenant}";
    }

    private static function versionKey(int $userId): string
    {
        return self::tenantKeyPrefix().":u:{$userId}:perm:v";
    }

    public static function version(int $userId): int
    {
        return (int) (Cache::get(self::versionKey($userId)) ?? 1);
    }

    /**
     * Bump version for a single user (e.g. on user store/update or permission changes).
     */
    public static function bump(int $userId): void
    {
        $vk = self::versionKey($userId);
        $new = Cache::increment($vk);

        if (! is_int($new) || $new <= 0) {
            Cache::forever($vk, 2);
        }
    }

    private static function key(int $userId, string $tail): string
    {
        $tail = trim($tail);
        $tail = preg_replace('/\s+/', ' ', $tail) ?? $tail;

        return self::tenantKeyPrefix().":u:{$userId}:perm:v".self::version($userId).':'.$tail;
    }

    /**
     * Remember a user permission-related value with per-user versioning.
     */
    public static function remember(int $userId, string $tail, Closure $resolver, int|DateTimeInterface|null $ttl = null): mixed
    {
        $ttl ??= self::DEFAULT_TTL;

        return Cache::remember(self::key($userId, $tail), $ttl, $resolver);
    }

    public static function forget(int $userId, string $tail): bool
    {
        return (bool) Cache::forget(self::key($userId, $tail));
    }
}
