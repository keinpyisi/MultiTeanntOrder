<?php

namespace App\Console\Commands\Tenant;

use App\Enums\DISK;
use App\Enums\TenantContextKey;
use App\Http\Controllers\Tenant\Back\OrderController;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\ProductMainCategoryInput;
use App\Http\Middleware\SetTenantCustomSettings;
use App\Http\Services\Tenant\Back\Json\ProductMainCategoryService;
use App\Http\Traits\UtalityTraits;
use App\Models\Base\Tenant;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class CacheStandardProducts extends Command
{
    use UtalityTraits;

    /**
     * The name and signature of the console command. -> Not Working Due to Layout Problem
     *
     * @var string
     */
    protected $signature = 'tenants:cache-standard-products {--tenant_id= : Optional tenant ID to target}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Cache standard products initialization for tenants -> Not Working Due to Layout Problem';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $tenantId = $this->option('tenant_id');

        $query = Tenant::query()->select(['id', 'domain', 'database']);
        if ($tenantId) {
            $query->where('id', $tenantId);
        }
        $tenants = $query->get();

        $bar = $this->output->createProgressBar(count($tenants));
        $bar->start();

        $initialCachePrefix = config('cache.prefix');
        $initialRedisPrefix = config('database.redis.options.prefix');

        foreach ($tenants as $tenant) {
            try {
                // Reset config to avoid accumulation
                config(['cache.prefix' => $initialCachePrefix]);
                if ($initialRedisPrefix !== null) {
                    config(['database.redis.options.prefix' => $initialRedisPrefix]);
                }

                $this->configureTenant($tenant->database);
                TenantContext::set(TenantContextKey::TENANT_NAME->value, $tenant->domain);

                // Configure Cache Prefix (Redis/File) to match Middleware
                $this->configureCache($tenant->domain, $initialCachePrefix, $initialRedisPrefix);

                // Simulate Middleware Logic to populate TenantContext
                // 1. SetTenantFromPath (partial logic for settings/translations)
                $request = new Request;
                $request->merge(['tenant_name' => $tenant->domain]);

                // We reuse SetTenantFromPath logic via a new instance (simulated)
                // Or better, manually invoke the core setup methods if they were public/static,
                // but since they are private instance methods, we should use a helper or instantiate the middleware.
                // Instantiating middleware is tricky because it expects a closure.
                // Instead, let's replicate the CRITICAL parts: Custom Settings.

                // Instantiate SetTenantCustomSettings to load JSON configs
                $customSettingsMiddleware = new SetTenantCustomSettings;
                // We can't call handle() easily because it expects a Closure. But we can call setBackendTenantConfig via reflection or just make it public?
                // No, we should avoid modifying middleware visibility just for this.
                // Actually, looking at SetTenantCustomSettings, it uses `setBackendTenantConfig` which is private.
                // However, the logic inside `setBackendTenantConfig` is what we need.
                // A workaround: execute the handle method with a dummy closure.

                $customSettingsMiddleware->handle($request, function ($req) {
                    return new Response;
                });

                $this->info("\nProcessing tenant: {$tenant->domain} ({$tenant->database})");

                // 1. Get Main Categories
                /** @var ProductMainCategoryService $mainService */
                $mainService = app(ProductMainCategoryService::class);
                $input = new ProductMainCategoryInput;
                $input->per_page = 'all';
                $mainCategories = $mainService->index($input);

                $items = $mainCategories instanceof LengthAwarePaginator
                    ? $mainCategories->items()
                    : ($mainCategories instanceof Collection ? $mainCategories->all() : (array) $mainCategories);

                $this->line('  - Found '.count($items).' categories.');

                // 2. Resolve Controller
                /** @var OrderController $controller */
                $controller = app(OrderController::class);

                foreach ($items as $cat) {
                    $code = $cat['code'] ?? $cat->code ?? null;
                    if (! $code) {
                        $this->warn('    Skipping category with no code (ID: '.($cat['id'] ?? $cat->id ?? 'unknown').')');

                        continue;
                    }

                    $locales = ['ja', 'en'];
                    foreach ($locales as $locale) {
                        app()->setLocale($locale);
                        $this->line("  - Caching main category: {$code} ({$locale})");

                        // Create dummy request
                        $request = new Request;
                        $request->merge(['tenant' => $tenant->domain]);

                        // Invoke standard_products_init
                        try {
                            $controller->standard_products_init($request, $tenant->domain, $code);
                        } catch (Exception $e) {
                            $this->warn("    Failed to cache {$code} ({$locale}): ".$e->getMessage());
                        }
                    }
                }

                DB::purge('tenant');
                $bar->advance();
            } catch (Exception $e) {
                $this->error("\nError processing tenant {$tenant->database}: ".$e->getMessage());
                DB::purge('tenant');
            }
        }

        $bar->finish();
        $this->info("\nDone!");

        return 0;
    }

    private function configureCache(string $tenantSlug, ?string $initialCachePrefix, ?string $initialRedisPrefix)
    {
        // Check Global Cache Driver
        $globalDriver = env('CACHE_STORE', env('CACHE_DRIVER', 'file'));

        Log::info("Command Cache Debug: Tenant={$tenantSlug}, Driver={$globalDriver}");

        if ($globalDriver === 'redis') {
            // Use Redis with Tenant Prefix
            config(['cache.default' => 'redis']);

            $baseRedisPrefix = env('REDIS_PREFIX', Str::slug(env('APP_NAME', 'laravel'), '_').'_database_');
            $baseRedisPrefix = rtrim($baseRedisPrefix, ':');

            $newRedisPrefix = "{$baseRedisPrefix}:tenant:{$tenantSlug}:";
            Log::info("Command Cache Debug: Redis Prefix={$newRedisPrefix}");

            // Set for global Redis options (System Cache)
            config(['database.redis.options.prefix' => $newRedisPrefix]);

            // Set for Cache Store
            $originalCachePrefix = env('CACHE_PREFIX', Str::slug(env('APP_NAME', 'laravel'), '_').'_cache_');
            $originalCachePrefix = rtrim($originalCachePrefix, ':');
            $newCachePrefix = "{$originalCachePrefix}:tenant:{$tenantSlug}:";
            Log::info("Command Cache Debug: Cache Prefix={$newCachePrefix}");

            config(['cache.prefix' => $newCachePrefix]);

            // Purge resolved instances so they pick up the new config
            try {
                app('cache')->forgetDriver('redis');
                if (app()->bound('redis')) {
                    $redis = app('redis');
                    if (method_exists($redis, 'disconnect')) {
                        $redis->disconnect();
                    }
                }
            } catch (Exception $e) {
                // ignore
            }
        } else {
            // Fallback to File Cache
            $disk = Storage::disk(DISK::BACKEND->value);
            $cacheDir = "{$tenantSlug}/cache";

            if (! $disk->exists($cacheDir)) {
                $disk->makeDirectory($cacheDir);
            }

            $tenantCachePath = $disk->path($cacheDir);
            config(['cache.default' => 'tenant_file']);
            config(['cache.stores.tenant_file.path' => $tenantCachePath]);

            $originalCachePrefix = $initialCachePrefix ?? config('cache.prefix');
            $originalCachePrefix = rtrim($originalCachePrefix, ':');
            config(['cache.prefix' => "{$originalCachePrefix}:tenant:{$tenantSlug}:"]);

            try {
                app('cache')->forgetDriver('tenant_file');
            } catch (Exception $e) {
            }
        }
    }
}
