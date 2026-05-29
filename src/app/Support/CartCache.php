<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Closure;
use DateTimeInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

final class CartCache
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
     * Version key that we will bump on any cart change for a specific user
     * Example: "t:fuji:u:123:cart:v"
     */
    private static function versionKey(int $userId): string
    {
        return self::tenantKeyPrefix().":u:{$userId}:cart:v";
    }

    /**
     * Get current version (default 1)
     */
    public static function version(int $userId): int
    {
        return (int) (Cache::get(self::versionKey($userId)) ?? 1);
    }

    /**
     * Bump/invalidate all cart caches for the specific user.
     */
    public static function bump(int $userId): void
    {
        // increment returns the new value
        $new = Cache::increment(self::versionKey($userId));

        // If driver returns 1 on first increment, good.
        // If driver can't increment a missing key and returns null/false, ensure it exists.
        if (! is_int($new) || $new <= 1) {
            Cache::forever(self::versionKey($userId), 2); // set to something > 1
        }
    }

    /**
     * Build a namespaced key including the version.
     * Example: "t:fuji:u:123:cart:v5:main:1:page:1"
     */
    public static function key(int $userId, string $tail): string
    {
        $tail = trim($tail);

        // keep keys stable even if someone passes accidental spaces/newlines
        $tail = preg_replace('/\s+/', ' ', $tail) ?? $tail;

        return self::tenantKeyPrefix().":u:{$userId}:cart:v".self::version($userId).':'.$tail;
    }

    /**
     * Versioned remember wrapper.
     *
     * @param  int  $userId  User ID to scope the cache to
     * @param  string  $tail  describes query shape (e.g. 'main:1:page:2')
     * @param  Closure  $resolver  returns the value to cache
     * @param  int|DateTimeInterface|CarbonInterface|null  $ttl  seconds OR datetime (Laravel supports both)
     */
    public static function remember(int $userId, string $tail, Closure $resolver, int|DateTimeInterface|CarbonInterface|null $ttl = null): mixed
    {
        $ttl ??= self::DEFAULT_TTL;

        $key = self::key($userId, $tail);

        $value = Cache::get($key);

        if (! is_null($value)) {
            Log::channel('cache_debug')->info("CART CACHE HIT: {$key}");

            return $value;
        }

        Log::channel('cache_debug')->info("CART CACHE MISS: {$key}");

        $value = $resolver();
        Cache::put($key, $value, $ttl);

        return $value;
    }

    /**
     * Optional helpers
     */
    public static function forget(int $userId, string $tail): bool
    {
        return (bool) Cache::forget(self::key($userId, $tail));
    }
}
