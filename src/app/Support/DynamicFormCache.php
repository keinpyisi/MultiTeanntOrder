<?php

namespace App\Support;

use App\Enums\DISK;
use Carbon\CarbonInterface;
use Closure;
use DateTimeInterface;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

final class DynamicFormCache
{
    public const DEFAULT_TTL = 15_552_000; // 6 months

    /**
     * Which cache store to use for DynamicFormCache.
     * - If you want it to follow .env (CACHE_STORE), keep this null and we will use default store.
     * - If you want tenant-file store ALWAYS for dynamic forms, set to 'tenant_file'.
     */
    private const STORE = null; // e.g. 'tenant_file' or null (default)

    private static function store(): CacheRepository
    {
        return self::STORE ? Cache::store(self::STORE) : Cache::store(); // default store
    }

    private static function tenantKeyPrefix(?string $tenantName = null): string
    {
        $tenant = current_tenant() ?? 'default';

        $tenant = trim((string) $tenant);
        $tenant = $tenant !== '' ? $tenant : 'default';

        return "t:{$tenant}";
    }

    /** Version key bumped on any dynamic-form change */
    private static function versionKey(?string $tenantName = null): string
    {
        return self::tenantKeyPrefix($tenantName).':df:v';
    }

    /** Current version (default 1) */
    public static function version(): int
    {
        return (int) (self::store()->get(self::versionKey()) ?? 1);
    }

    /** Invalidate all dynamic-form caches for current tenant (atomic) */
    public static function bump(): void
    {
        $new = self::store()->increment(self::versionKey());

        if (! is_int($new) || $new <= 0) {
            self::store()->forever(self::versionKey(), 2);
        }
    }

    /** Build a namespaced key including version */
    public static function key(string $tail): string
    {
        $tail = trim($tail);
        $tail = preg_replace('/\s+/', ' ', $tail) ?? $tail;

        return self::tenantKeyPrefix().':df:v'.self::version().':'.$tail;
    }

    /**
     * Versioned remember wrapper
     *
     * @param  int|DateTimeInterface|CarbonInterface|null  $ttl  seconds or datetime
     */
    public static function remember(string $tail, Closure $resolver, int|DateTimeInterface|CarbonInterface|null $ttl = null): mixed
    {
        $ttl ??= self::DEFAULT_TTL;

        return self::store()->remember(self::key($tail), $ttl, $resolver);
    }

    /**
     * Bump cache version for an explicit tenant name WITHOUT changing global cache driver.
     * Optionally ensures tenant backend disk cache dir exists (if your tenant_file driver relies on it).
     */
    public static function bumpForTenant(string $tenantName): void
    {
        $tenantName = trim($tenantName);
        $tenantName = $tenantName !== '' ? $tenantName : 'default';

        // If you truly need to ensure a tenant cache directory exists:
        $disk = Storage::disk(DISK::BACKEND->value);
        $cacheDir = "{$tenantName}/cache";

        if (! $disk->exists($cacheDir)) {
            $disk->makeDirectory($cacheDir);
        }

        $store = self::store(); // same store used everywhere else
        $vk = self::versionKey($tenantName);

        $new = $store->increment($vk);
        if (! is_int($new) || $new <= 0) {
            $store->forever($vk, 2);
        }
    }

    /** Optional helpers */
    public static function get(string $tail, mixed $default = null): mixed
    {
        return self::store()->get(self::key($tail), $default);
    }

    public static function put(string $tail, mixed $value, int|DateTimeInterface|CarbonInterface|null $ttl = null): void
    {
        $ttl ??= self::DEFAULT_TTL;
        self::store()->put(self::key($tail), $value, $ttl);
    }

    public static function forget(string $tail): bool
    {
        return (bool) self::store()->forget(self::key($tail));
    }
}
