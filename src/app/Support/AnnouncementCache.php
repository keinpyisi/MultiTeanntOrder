<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Closure;
use DateTimeInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

final class AnnouncementCache
{
    public const DEFAULT_TTL = 15_552_000; // 6 months

    /**
     * Tenant prefix: e.g. "t:fuji"
     */
    private static function tenantKeyPrefix(): string
    {
        $tenant = current_tenant() ?? 'default';

        // normalize to avoid "Fuji", "fuji ", etc. creating different namespaces
        $tenant = trim((string) $tenant);
        $tenant = $tenant !== '' ? $tenant : 'default';

        return "t:{$tenant}";
    }

    /**
     * Version key that we will bump on any category/relationship change
     * Example: "t:fuji:cat:v"
     */
    private static function versionKey(): string
    {
        return self::tenantKeyPrefix().':annc:v';
    }

    /**
     * Get current version (default 1)
     */
    public static function version(): int
    {
        return (int) (Cache::get(self::versionKey()) ?? 1);
    }

    /**
     * Bump/invalidate all category caches for the tenant.
     *
     * Uses a single atomic increment. If the key doesn't exist, Redis will create it.
     * For drivers that don't support atomic increment properly, Laravel still handles it reasonably.
     */
    public static function bump(): void
    {
        // increment returns the new value
        $new = Cache::increment(self::versionKey());

        // If driver returns 1 on first increment, good.
        // If driver can't increment a missing key and returns null/false, ensure it exists.
        if (! is_int($new) || $new <= 0) {
            Cache::forever(self::versionKey(), 2); // set to something > 1
        }
    }

    /**
     * Build a namespaced key including the version.
     * Example: "t:fuji:cat:v12:list:active_with_rel:page:1:q:paper"
     */
    public static function key(string $tail): string
    {
        $tail = trim($tail);

        // keep keys stable even if someone passes accidental spaces/newlines
        $tail = preg_replace('/\s+/', ' ', $tail) ?? $tail;

        return self::tenantKeyPrefix().':cat:v'.self::version().':'.$tail;
    }

    /**
     * Versioned remember wrapper.
     *
     * @param  string  $tail  describes query shape (e.g. 'list:active', 'map:by_cd')
     * @param  Closure  $resolver  returns the value to cache
     * @param  int|DateTimeInterface|CarbonInterface|null  $ttl  seconds OR datetime (Laravel supports both)
     */
    public static function remember(string $tail, Closure $resolver, int|DateTimeInterface|CarbonInterface|null $ttl = null): mixed
    {
        $ttl ??= self::DEFAULT_TTL;

        $key = self::key($tail);

        if (Cache::has($key)) {
            Log::channel('cache_debug')->info("CACHE HIT: {$key}");
        } else {
            Log::channel('cache_debug')->info("CACHE MISS: {$key}");
        }

        return Cache::remember($key, $ttl, $resolver);
    }

    /**
     * Optional helpers (sometimes useful)
     */
    public static function get(string $tail, mixed $default = null): mixed
    {
        return Cache::get(self::key($tail), $default);
    }

    public static function put(string $tail, mixed $value, int|DateTimeInterface|CarbonInterface|null $ttl = null): void
    {
        $ttl ??= self::DEFAULT_TTL;

        Cache::put(self::key($tail), $value, $ttl);
    }

    public static function forget(string $tail): bool
    {
        return (bool) Cache::forget(self::key($tail));
    }

    /**
     * User-specific version key
     */
    private static function userVersionKey(int $userId): string
    {
        return self::tenantKeyPrefix().':annc:user:'.$userId.':v';
    }

    /**
     * Get current user version
     */
    public static function uversion(int $userId): int
    {
        return (int) (Cache::get(self::userVersionKey($userId)) ?? 1);
    }

    /**
     * Bump/invalidate cache for a specific user
     */
    public static function ubump(int $userId): void
    {
        $new = Cache::increment(self::userVersionKey($userId));

        if (! is_int($new) || $new <= 0) {
            Cache::forever(self::userVersionKey($userId), 2);
        }
    }

    /**
     * Build a namespaced key including the global version and user version.
     */
    public static function ukey(int $userId, string $tail): string
    {
        $tail = trim($tail);
        $tail = preg_replace('/\s+/', ' ', $tail) ?? $tail;

        return self::tenantKeyPrefix().':annc:v'.self::version().':user:'.$userId.':v'.self::uversion($userId).':'.$tail;
    }

    /**
     * Versioned remember wrapper for a specific user.
     */
    public static function uremember(int $userId, string $tail, Closure $resolver, int|DateTimeInterface|CarbonInterface|null $ttl = null): mixed
    {
        $ttl ??= self::DEFAULT_TTL;

        $key = self::ukey($userId, $tail);

        if (Cache::has($key)) {
            Log::channel('cache_debug')->info("CACHE HIT: {$key}");
        } else {
            Log::channel('cache_debug')->info("CACHE MISS: {$key}");
        }

        return Cache::remember($key, $ttl, $resolver);
    }
}
