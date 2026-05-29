<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Closure;
use DateTimeInterface;
use Illuminate\Support\Facades\Cache;

final class DeliveryCache
{
    public const DEFAULT_TTL = 15_552_000; // 6 months

    private static function tenantKeyPrefix(): string
    {
        $tenant = current_tenant() ?? 'default';

        // normalize to avoid "fuji", "fuji ", etc. becoming different namespaces
        $tenant = trim((string) $tenant);
        $tenant = $tenant !== '' ? $tenant : 'default';

        return "t:{$tenant}";
    }

    /**
     * Version key for all delivery-related caches within a tenant
     * Example: "t:fuji:delivery:v"
     */
    private static function versionKey(): string
    {
        return self::tenantKeyPrefix().':delivery:v';
    }

    /**
     * Current version (default 1)
     */
    public static function version(): int
    {
        return (int) (Cache::get(self::versionKey()) ?? 1);
    }

    /**
     * Invalidate all delivery caches for tenant.
     *
     * Prefer a single atomic increment:
     * - Redis: creates key if missing
     * - Others: Laravel handles reasonably
     */
    public static function bump(): void
    {
        $new = Cache::increment(self::versionKey());

        // Fallback safety if increment doesn't behave as expected on a driver
        if (! is_int($new) || $new <= 0) {
            Cache::forever(self::versionKey(), 2);
        }
    }

    /**
     * Build a namespaced key including version.
     * Example: "t:fuji:delivery:v12:times:list:active"
     */
    public static function key(string $tail): string
    {
        $tail = trim($tail);
        $tail = preg_replace('/\s+/', ' ', $tail) ?? $tail;

        return self::tenantKeyPrefix().':delivery:v'.self::version().':'.$tail;
    }

    /**
     * Versioned remember.
     *
     * @param  int|DateTimeInterface|CarbonInterface|null  $ttl  seconds OR datetime
     */
    public static function remember(string $tail, Closure $resolver, int|DateTimeInterface|CarbonInterface|null $ttl = null): mixed
    {
        $ttl ??= self::DEFAULT_TTL;

        return Cache::remember(self::key($tail), $ttl, $resolver);
    }

    /** Optional helpers */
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
}
