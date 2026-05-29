<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Closure;
use DateTimeInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

final class ProductCache
{
    public const DEFAULT_TTL = 15_552_000; // 6 months

    // ─────────────────────────────────────────
    // Tenant key scaffolding
    // ─────────────────────────────────────────
    private static function tenantKeyPrefix(): string
    {
        $tenant = current_tenant() ?? 'default';

        $tenant = trim((string) $tenant);
        $tenant = $tenant !== '' ? $tenant : 'default';

        return "t:{$tenant}";
    }

    // ─────────────────────────────────────────
    // Global product version (lists / maps / counts)
    // ─────────────────────────────────────────
    private static function versionKey(): string
    {
        return self::tenantKeyPrefix().':prod:v';
    }

    /** Current global product cache version (default=1) */
    public static function version(): int
    {
        return (int) (Cache::get(self::versionKey()) ?? 1);
    }

    /** Invalidate ALL product list-like caches for this tenant (atomic) */
    public static function bump(): void
    {
        $new = Cache::increment(self::versionKey());

        // If new is 1, it means it started from 0 (missing).
        // Since version defaults to 1, we must skip 1.
        if ($new === 1) {
            $new = Cache::increment(self::versionKey());
        }

        // safety fallback for odd drivers
        if (! is_int($new) || $new <= 0) {
            Cache::forever(self::versionKey(), 2);
        }
    }

    /** Build a global versioned key for list-like caches */
    public static function key(string $tail): string
    {
        $tail = trim($tail);
        $tail = preg_replace('/\s+/', ' ', $tail) ?? $tail;

        // e.g. "t:fuji:prod:v12:list:active:q=paper:page=2"
        return self::tenantKeyPrefix().':prod:v'.self::version().':'.$tail;
    }

    /**
     * Versioned remember for list/aggregate shapes
     */
    public static function remember(
        string $tail,
        Closure $resolver,
        int|DateTimeInterface|CarbonInterface|null $ttl = null
    ): mixed {
        $ttl ??= self::DEFAULT_TTL;

        return Cache::remember(self::key($tail), $ttl, $resolver);
    }

    // ─────────────────────────────────────────
    // Per-product version (detail blobs)
    // ─────────────────────────────────────────
    private static function pVersionKey(int $productId): string
    {
        return self::tenantKeyPrefix().":prod:{$productId}:v";
    }

    /** Current per-product version (default=1) */
    public static function pversion(int $productId): int
    {
        return (int) (Cache::get(self::pVersionKey($productId)) ?? 1);
    }

    /** Invalidate ONLY this product’s caches (atomic) */
    public static function pbump(int $productId): void
    {
        $vk = self::pVersionKey($productId);
        $new = Cache::increment($vk);

        // If new is 1, it means it started from 0 (missing).
        // Since pversion defaults to 1, we must skip 1 to avoid collision.
        if ($new === 1) {
            $new = Cache::increment($vk);
        }

        if (! is_int($new) || $new <= 0) {
            Cache::forever($vk, 2);
        }
    }

    /** Build a per-product versioned key */
    public static function pkey(int $productId, string $tail = 'show'): string
    {
        $tail = trim($tail);
        $tail = preg_replace('/\s+/', ' ', $tail) ?? $tail;

        $ver = self::pversion($productId);
        $key = self::tenantKeyPrefix().":prod:{$productId}:v{$ver}:{$tail}";
        // Log::info('[ProductCache::pkey]', ['productId' => $productId, 'version' => $ver, 'key' => $key]);

        return $key;
    }

    /**
     * Versioned remember for a single product payload
     */
    public static function premember(
        int $productId,
        string $tail,
        Closure $resolver,
        int|DateTimeInterface|CarbonInterface|null $ttl = null
    ): mixed {
        $ttl ??= self::DEFAULT_TTL;

        return Cache::remember(self::pkey($productId, $tail), $ttl, $resolver);
    }

    // ─────────────────────────────────────────
    // Convenience JSON wrappers
    // ─────────────────────────────────────────
    public static function rememberJson(
        string $tail,
        Closure $resolver,
        int|DateTimeInterface|CarbonInterface|null $ttl = null
    ): string {
        $v = self::remember(
            $tail,
            function () use ($resolver) {
                $val = $resolver();

                return is_string($val)
                    ? $val
                    : json_encode($val, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            },
            $ttl,
        );

        // Cache::remember can return null if resolver returns null
        return is_string($v) ? $v : (string) $v;
    }

    public static function prememberJson(
        int $productId,
        string $tail,
        Closure $resolver,
        int|DateTimeInterface|CarbonInterface|null $ttl = null
    ): string {
        $v = self::premember(
            $productId,
            $tail,
            function () use ($resolver) {
                $val = $resolver();

                return is_string($val)
                    ? $val
                    : json_encode($val, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            },
            $ttl,
        );

        return is_string($v) ? $v : (string) $v;
    }

    // ─────────────────────────────────────────
    // Optional helpers (sometimes handy)
    // ─────────────────────────────────────────
    public static function forget(string $tail): bool
    {
        return (bool) Cache::forget(self::key($tail));
    }

    public static function pforget(int $productId, string $tail = 'show'): bool
    {
        return (bool) Cache::forget(self::pkey($productId, $tail));
    }
}
