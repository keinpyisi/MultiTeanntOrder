<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Closure;
use DateTimeInterface;
use Illuminate\Support\Facades\Cache;

final class DeptCache
{
    public const DEFAULT_TTL = 15_552_000; // 6 months

    /**
     * Tenant prefix: e.g. "t:fuji"
     * Use ONE source of truth for tenant everywhere.
     */
    private static function tenantKeyPrefix(): string
    {
        $tenant = current_tenant() ?? 'default';

        $tenant = trim((string) $tenant);
        $tenant = $tenant !== '' ? $tenant : 'default';

        return "t:{$tenant}";
    }

    /**
     * Single version knob for all dept caches in the tenant
     * Example: "t:fuji:dept:v"
     */
    private static function versionKey(): string
    {
        return self::tenantKeyPrefix().':dept:v';
    }

    /**
     * Current version (default 1)
     */
    private static function version(): int
    {
        return (int) (Cache::get(self::versionKey()) ?? 1);
    }

    /**
     * Invalidate all dept caches for the tenant (atomic)
     */
    public static function bump(): void
    {
        $new = Cache::increment(self::versionKey());

        // Safety fallback for drivers that may not behave as expected
        if (! is_int($new) || $new <= 0) {
            Cache::forever(self::versionKey(), 2);
        }
    }

    /**
     * Final key example:
     * "t:fuji:dept:v12:list:active"
     */
    private static function key(string $tail): string
    {
        $tail = trim($tail);
        $tail = preg_replace('/\s+/', ' ', $tail) ?? $tail;

        return self::tenantKeyPrefix().':dept:v'.self::version().':'.$tail;
    }

    /**
     * Versioned remember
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
