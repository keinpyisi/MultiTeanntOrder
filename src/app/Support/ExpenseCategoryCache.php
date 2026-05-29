<?php

namespace App\Support;

use App\Http\Facades\TenantContext;
use Carbon\CarbonInterface;
use Closure;
use DateTimeInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\LazyCollection;

final class ExpenseCategoryCache
{
    public const DEFAULT_TTL = 15_552_000; // 6 months

    /**
     * Tenant prefix: e.g. "t:fuji"
     */
    private static function tenantKeyPrefix(): string
    {
        // Prefer TenantContext (set by middleware). Fallback to current_tenant() for cases
        // where TenantContext isn't initialized (some web routes / jobs).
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
        return self::tenantKeyPrefix().':expense_cat:v';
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
        $vk = self::versionKey();
        $new = Cache::increment($vk);

        // Since version() defaults to 1 when missing, we MUST skip 1 to ensure a bump
        // actually changes the effective version.
        if ($new === 1) {
            $new = Cache::increment($vk); // should become 2
        }

        // If driver returns 1 on first increment, good.
        // If driver can't increment a missing key and returns null/false, ensure it exists.
        if (! is_int($new) || $new <= 0) {
            Cache::forever($vk, 2); // set to something > 1
        }
    }

    /**
     * Force-clear all expense cache namespace for current tenant.
     *
     * We cannot efficiently delete every historical key in all cache drivers,
     * so we rotate the namespace version to a fresh high-resolution value.
     * This guarantees all previous expense cache entries become unreachable.
     */
    public static function clearAllExpenseCaches(): void
    {
        $vk = self::versionKey();
        Cache::forget($vk);

        $fresh = (int) floor(microtime(true) * 1000);
        if ($fresh <= 1) {
            $fresh = 2;
        }
        Cache::forever($vk, $fresh);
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

        return self::tenantKeyPrefix().':expense_cat:v'.self::version().':'.$tail;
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

        return Cache::remember($key, $ttl, function () use ($resolver) {
            $value = $resolver();

            // Normalize paginator results (safer across cache drivers)
            if ($value instanceof LengthAwarePaginator || $value instanceof Paginator) {
                return json_decode(json_encode($value, JSON_UNESCAPED_UNICODE), true) ?? [];
            }

            // Normalize collections if returned
            if ($value instanceof Collection || $value instanceof LazyCollection) {
                return json_decode(json_encode($value, JSON_UNESCAPED_UNICODE), true) ?? [];
            }

            return $value;
        });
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
}
