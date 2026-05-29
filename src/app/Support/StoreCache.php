<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Closure;
use DateTimeInterface;
use Illuminate\Support\Facades\Cache;

final class StoreCache
{
    public const DEFAULT_TTL = 15_552_000; // 6 months

    private static function tenant(): string
    {
        $tenant = current_tenant() ?? 'default';

        $tenant = trim((string) $tenant);

        return $tenant !== '' ? $tenant : 'default';
    }

    /**
     * Version key per tenant
     * Example: "t:fuji:store:v"
     */
    private static function versionKey(): string
    {
        return 't:'.self::tenant().':store:v';
    }

    private static function version(): int
    {
        return (int) (Cache::get(self::versionKey()) ?? 1);
    }

    /**
     * Invalidate all store caches for tenant (atomic).
     * Call after commit if you can (observer afterCommit / dispatched events).
     */
    public static function bump(): void
    {
        $new = Cache::increment(self::versionKey());

        // safety fallback for odd drivers
        if (! is_int($new) || $new <= 0) {
            Cache::forever(self::versionKey(), 2);
        }
    }

    private static function key(string $tail): string
    {
        $tail = trim($tail);
        $tail = preg_replace('/\s+/', ' ', $tail) ?? $tail;

        // Example: "t:fuji:store:v12:list:active:page:1"
        return 't:'.self::tenant().':store:v'.self::version().':'.$tail;
    }

    /**
     * Versioned remember
     *
     * @param  int|DateTimeInterface|CarbonInterface|null  $ttl  seconds or datetime
     */
    public static function remember(
        string $tail,
        Closure $resolver,
        int|DateTimeInterface|CarbonInterface|null $ttl = null
    ): mixed {
        $ttl ??= self::DEFAULT_TTL;

        return Cache::remember(self::key($tail), $ttl, $resolver);
    }

    /** Optional helpers */
    public static function get(string $tail, mixed $default = null): mixed
    {
        return Cache::get(self::key($tail), $default);
    }

    /**
     * @param  int|DateTimeInterface|CarbonInterface|null  $ttl  seconds or datetime
     */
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
     * NOTE:
     * Prefer bump() over prefix deletion.
     * If you still need "forgetPrefix", implement it driver-specifically
     * and avoid Redis KEYS in production.
     */
}
