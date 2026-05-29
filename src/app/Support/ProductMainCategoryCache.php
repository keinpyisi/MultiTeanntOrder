<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Closure;
use DateTimeInterface;
use Illuminate\Support\Facades\Cache;

final class ProductMainCategoryCache
{
    public const DEFAULT_TTL = 15_552_000; // 6 months

    private static function tenantKeyPrefix(): string
    {
        $tenant = current_tenant() ?? 'default';

        $tenant = trim((string) $tenant);
        $tenant = $tenant !== '' ? $tenant : 'default';

        // pmc = Product Main Category
        return "t:{$tenant}:pmc";
    }

    /** Version key bumped on any product main category / relationship change */
    private static function versionKey(): string
    {
        return self::tenantKeyPrefix().':v';
    }

    /** Current version (default 1) */
    public static function version(): int
    {
        return (int) (Cache::get(self::versionKey()) ?? 1);
    }

    /** Invalidate all product main category caches for the tenant (atomic) */
    public static function bump(): void
    {
        $new = Cache::increment(self::versionKey());

        // safety fallback for odd drivers
        if (! is_int($new) || $new <= 0) {
            Cache::forever(self::versionKey(), 2);
        }
    }

    /**
     * Build a namespaced key including version.
     * Example: "t:fuji:pmc:v12:list:active_dropdown"
     */
    public static function key(string $tail): string
    {
        $tail = trim($tail);
        $tail = preg_replace('/\s+/', ' ', $tail) ?? $tail;

        return self::tenantKeyPrefix().':v'.self::version().':'.$tail;
    }

    /**
     * Versioned remember wrapper.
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
    public static function forget(string $tail): bool
    {
        return (bool) Cache::forget(self::key($tail));
    }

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
}
