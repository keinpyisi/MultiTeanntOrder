<?php

namespace App\Http\Repositories\Tenant\Back\Json;

use App\Enums\DISK;
use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\Admin\MaitainenceInput;
use App\Http\Inputs\TenantInput;
use App\Http\Requests\Tenant\Back\Json\TenantRequest;
use App\Http\Traits\TracksActivityTrait;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\BatchLog;
use App\Models\Tenant\Back\Category;
use App\Models\Tenant\Back\NotificationPattern;
use App\Models\Tenant\Back\Product;
use App\Models\Tenant\Back\TenantLoginHistory;
use App\Models\Tenant\Tenant;
use App\Support\CategoryCache;
use App\Support\DeliveryCache;
use App\Support\DeptCache;
use App\Support\ExpenseCategoryCache;
use App\Support\FileIOBenchmark;
use App\Support\PerformanceProfiler;
use App\Support\ProductCache;
use App\Support\ProductMainCategoryCache;
use App\Support\StoreCache;
use Exception;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Class TenantRepository
 *
 * Manages tenant configurations including updates, logo uploads,
 * and JSON-based multilingual language configuration.
 */
class TenantRepository
{
    use TracksActivityTrait;
    use UtalityTraits;

    /**
     * Display details of a specific tenant with creator and updator info.
     *
     * @return array|Exception
     */
    public function show(TenantInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $tenantSettingPath = $tenant_name.'/settings';

            // Load JSON settings
            $settings = $this->getJsonCachedData('settings.json', $tenantSettingPath, DISK::SETTING->value, 15552000, $tenant_name) ?? [];

            // Find tenant model
            $tenant = Tenant::with(['creator', 'updator'])->findOrFail($id);

            // Convert tenant to array for easier merging
            $tenantArray = $tenant->toArray();

            // Overwrite or append keys from JSON
            foreach ($settings as $key => $value) {
                $tenantArray[$key] = $value;
            }

            // Return merged array or wrap back into a model if needed
            return $tenantArray;
        } catch (Exception $ex) {
            throw $ex;
        }
    }

    /**
     * Update tenant details and handle logo upload to backend/frontend storage.
     *
     * @return Tenant
     *
     * @throws Exception
     */
    public function update(TenantInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        DB::beginTransaction();
        try {
            $tenant = Tenant::findOrFail($id);
            $validatedData = [];

            // Handle logo upload
            if ($inputs->logo instanceof UploadedFile) {
                $backendDisk = DISK::BACKEND->value; // 'tenant'
                $frontendDisk = DISK::FRONTEND->value; // 'front_tenant'
                $settingDisk = DISK::SETTING->value;

                $backend = Storage::disk($backendDisk);
                $frontend = Storage::disk($frontendDisk);

                $extension = $inputs->logo->getClientOriginalExtension();
                $logoName = 'logo.'.$extension;
                $subdir = $tenant->domain.'/logo'; // e.g., ascon3/logo
                $relative = $subdir.'/'.$logoName;

                // Ensure dirs exist
                if (! $backend->exists($subdir)) {
                    $backend->makeDirectory($subdir);
                }
                if (! $frontend->exists($subdir)) {
                    $frontend->makeDirectory($subdir);
                }

                // --- Absolute backend path targets ---
                $backendDirAbs = $backend->path($subdir);
                $backendFileAbs = $backend->path($relative);

                // SAFETY: make sure backend dir is there & writable
                if (! is_dir($backendDirAbs)) {
                    @mkdir($backendDirAbs, 02775, true);
                }
                if (! is_writable($backendDirAbs)) {
                    throw new \RuntimeException("Backend dir not writable: {$backendDirAbs}");
                }

                // ===== 1) Native move (bypasses Flysystem stream issues) =====
                // This moves /tmp/phpXXXX -> {backend}/ascon3/logo/logo.jpg
                $inputs->logo->move($backendDirAbs, $logoName);

                // Double-check it landed
                if (! file_exists($backendFileAbs) || filesize($backendFileAbs) <= 0) {
                    throw new \RuntimeException("Native move failed: {$backendFileAbs}");
                }

                $frontend = Storage::disk(DISK::FRONTEND->value);

                $relative = $tenant->domain.'/logo/logo.'.$inputs->logo->getClientOriginalExtension(); // e.g. ascon3/logo/logo.jpg
                $frontendDirAbs = $frontend->path(dirname($relative)); // /home/.../storage/app/public/tenants/ascon3/logo
                $frontendFileAbs = $frontend->path($relative);

                // Preflight logging (helps catch path/perm mismatch)
                log_message('Frontend preflight', [
                    'disk_root' => $frontend->path(''),
                    'dir_abs' => $frontendDirAbs,
                    'dir_exists' => is_dir($frontendDirAbs),
                    'dir_writable' => is_writable($frontendDirAbs),
                    'backend_abs' => $backendFileAbs,
                    'backend_exists' => file_exists($backendFileAbs),
                    'backend_size' => @filesize($backendFileAbs),
                    'relative' => $relative,
                ]);

                // Ensure dir exists (idempotent)
                if (! is_dir($frontendDirAbs)) {
                    @mkdir($frontendDirAbs, 02775, true);
                }

                // Native copy (bypass Flysystem stream quirks)
                $copied = @copy($backendFileAbs, $frontendFileAbs);

                if (! $copied) {
                    $err = error_get_last();
                    log_message('Frontend native copy failed', [
                        'from' => $backendFileAbs,
                        'to' => $frontendFileAbs,
                        'err' => $err['message'] ?? null,
                    ]);
                    throw new \RuntimeException("Frontend native copy failed: {$relative}");
                }

                // Normalize perms (optional)
                @chmod($frontendFileAbs, 0664);

                // Flush stat cache then verify
                clearstatcache(true, $frontendFileAbs);
                if (! file_exists($frontendFileAbs) || filesize($frontendFileAbs) <= 0) {
                    log_message('Frontend post-copy missing or empty', [
                        'to' => $frontendFileAbs,
                        'exists' => file_exists($frontendFileAbs),
                        'size' => @filesize($frontendFileAbs),
                    ]);
                    throw new \RuntimeException("Frontend verification failed: {$relative}");
                }

                log_message('Frontend logo copy OK', ['frontend_abs' => $frontendFileAbs]);

                // Persist path as before
                $validatedData['logo'] = $relative;

                $tenantSettingPath = $tenant_name.'/settings';
                $settings = $this->getJson('settings.json', $tenantSettingPath, $settingDisk) ?? [];
                $settings['logo'] = $relative;
                $this->updateJson('settings.json', $settings, $tenantSettingPath, $settingDisk, $tenant_name);

                log_message('Logo uploaded successfully (native move fallback)', [
                    'backend_abs' => $backendFileAbs,
                    'frontend_abs' => $frontend->path($relative),
                ]);
            }

            // Process required fields
            $requiredFields = ['client_name', 'kana'];
            foreach ($requiredFields as $field) {
                if (empty($inputs->$field)) {
                    throw new Exception(__('lang.field_required', ['field' => $field]));
                }
                $validatedData[$field] = $inputs->$field;
            }

            // Process optional fields
            $optionalFields = [
                'genre',
                'person_in_charge',
                'tel',
                'address',
                'post_code',
                'fax_number',
                'e_mail',
                'homepage',
                'support_mail',
                'note',
            ];

            foreach ($optionalFields as $field) {
                $validatedData[$field] = $inputs->$field ?? null;
            }

            // Update tenant information
            $tenant->fill($validatedData);
            // Explicitly set update_user_id if not handled by model events
            if (! $tenant->isDirty('update_user_id')) {
                $tenant->update_user_id = Auth::guard('sanctum')->id();
            }

            $tenant->save();

            DB::commit();
            // Refresh the model to get the latest data
            $tenant->refresh();
            $setting = [
                'client_name' => $inputs->client_name ?? '',
                'tenant_color' => 'bg-emerald-600',
                'per_page' => $inputs->per_page,
                'dashboard_cut_off_day' => $inputs->dashboard_cut_off_day,
            ];
            $tenantSettingPath = $tenant_name.'/settings';
            $this->updateJson('settings.json', $setting, $tenantSettingPath, DISK::SETTING->value, $tenant_name);
            $this->addRecentActivity('テナント情報を更新しました', [], null, $tenant);

            return $tenant;
        } catch (Exception $e) {
            DB::rollBack();
            log_message('Error occurred during tenant update', [
                'exception' => $e->getMessage(),
                'tenant_id' => $id,
                'tenant_name' => $tenant_name,
            ]);

            throw $e;
        }
    }

    public function lang_show(TenantInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        try {
            $defaultsCacheKey = 'lang:defaults:v4'; // bump

            $defaultLang = Cache::remember($defaultsCacheKey, 15552000, function () {
                $merged = [];

                $jaDir = resource_path('lang/ja');
                $enDir = resource_path('lang/en');

                // ---------
                // 1) PHP files (FLATTENED)
                // ---------
                $files = File::exists($jaDir) ? File::files($jaDir) : [];
                foreach ($files as $fileObj) {
                    if ($fileObj->getExtension() !== 'php') {
                        continue;
                    }

                    $filename = $fileObj->getFilenameWithoutExtension();

                    $jaRaw = include $fileObj->getPathname();
                    $jaRaw = is_array($jaRaw) ? $jaRaw : [];

                    $enFile = $enDir.'/'.$filename.'.php';
                    $enRaw = File::exists($enFile) ? include $enFile : [];
                    $enRaw = is_array($enRaw) ? $enRaw : [];

                    // Flatten to dot keys so values become leaf scalars
                    $jaFlat = Arr::dot($jaRaw);
                    $enFlat = Arr::dot($enRaw);

                    $allKeys = array_unique(array_merge(array_keys($jaFlat), array_keys($enFlat)));

                    foreach ($allKeys as $k) {
                        $merged[$filename][$k] = [
                            'ja' => $this->langScalar($jaFlat[$k] ?? ''),
                            'en' => $this->langScalar($enFlat[$k] ?? ''),
                        ];
                    }
                }

                // ---------
                // 2) GLOBAL JSON files (FLATTENED)
                // ---------
                $merged['_json'] = $merged['_json'] ?? [];

                $jsonJaPath = resource_path('lang/ja.json');
                $jsonEnPath = resource_path('lang/en.json');

                $jsonJa = File::exists($jsonJaPath) ? json_decode(File::get($jsonJaPath), true) : [];
                $jsonEn = File::exists($jsonEnPath) ? json_decode(File::get($jsonEnPath), true) : [];

                $jsonJa = is_array($jsonJa) ? $jsonJa : [];
                $jsonEn = is_array($jsonEn) ? $jsonEn : [];

                $flatJa = Arr::dot($jsonJa);
                $flatEn = Arr::dot($jsonEn);

                $allJsonKeys = array_unique(array_merge(array_keys($flatJa), array_keys($flatEn)));

                foreach ($allJsonKeys as $dotKey) {
                    $pair = [
                        'ja' => $this->langScalar($flatJa[$dotKey] ?? ''),
                        'en' => $this->langScalar($flatEn[$dotKey] ?? ''),
                    ];

                    // keep under _json
                    $merged['_json'][$dotKey] = $pair;

                    // ALSO distribute into file bucket: order.item_1 => order / item_1
                    $parts = explode('.', $dotKey, 2);
                    if (count($parts) === 2) {
                        [$file, $k] = $parts;

                        $merged[$file] = $merged[$file] ?? [];
                        $merged[$file][$k] = $merged[$file][$k] ?? ['ja' => '', 'en' => ''];

                        $merged[$file][$k]['ja'] = $pair['ja'];
                        $merged[$file][$k]['en'] = $pair['en'];
                    }
                }

                return $merged;
            });

            // ---------
            // Tenant layer
            // ---------
            $tenantKey = $tenant_name ?: 'default';
            $tenantCacheKey = "tenant:{$tenantKey}:lang:v4";
            $data = Cache::remember($tenantCacheKey, 15552000, function () use ($defaultLang, $tenantKey) {
                $merged = $defaultLang;

                if (! $tenantKey || $tenantKey === 'default') {
                    return $merged;
                }

                $tenantPath = base_path("tenant/{$tenantKey}/langs");
                $settingsPath = base_path("tenant/{$tenantKey}/settings");

                $jaFile = $tenantPath.'/ja.json';
                $enFile = $tenantPath.'/en.json';
                $visFile = $settingsPath.'/visibility.json';

                $jaOverrides = File::exists($jaFile) ? json_decode(File::get($jaFile), true) : [];
                $enOverrides = File::exists($enFile) ? json_decode(File::get($enFile), true) : [];
                $visOverrides = File::exists($visFile) ? json_decode(File::get($visFile), true) : [];

                $jaOverrides = is_array($jaOverrides) ? $jaOverrides : [];
                $enOverrides = is_array($enOverrides) ? $enOverrides : [];
                $visOverrides = is_array($visOverrides) ? $visOverrides : [];

                // Flatten nested structure (cart.item_1) back to dot keys for the loop below
                $jaOverrides = Arr::dot($jaOverrides);
                $enOverrides = Arr::dot($enOverrides);
                $visOverrides = Arr::dot($visOverrides);

                // Apply overrides (dotKey => scalar)
                $merged['_json'] = $merged['_json'] ?? [];

                foreach ($jaOverrides as $dotKey => $val) {
                    $this->applyOverrideScalar($merged, $dotKey, 'ja', $val);
                }
                foreach ($enOverrides as $dotKey => $val) {
                    $this->applyOverrideScalar($merged, $dotKey, 'en', $val);
                }
                foreach ($visOverrides as $dotKey => $val) {
                    $this->applyVisibilityOverride($merged, $dotKey, $val);
                }

                return $merged;
            });

            return $data;

        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Convert any value into a safe string for UI/JSON.
     * If an array/object slips in, encode it (or return '' if you prefer).
     */
    private function langScalar($value): string
    {
        if (is_null($value)) {
            return '';
        }
        if (is_bool($value)) {
            // Frontend expects specific values? JS check is: v === true || v === 'true' || v === 1 || v === '1'
            // So 'true'/'false' string is fine.
            return $value ? 'true' : 'false';
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }
        if (is_string($value)) {
            return $value;
        }

        // arrays/objects -> JSON string to avoid "Array to string conversion"
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
    }

    private function applyOverrideScalar(array &$merged, string $dotKey, string $lang, $val): void
    {
        $val = $this->langScalar($val);

        // mirror into _json
        if (! isset($merged['_json'][$dotKey])) {
            $merged['_json'][$dotKey] = ['ja' => '', 'en' => ''];
        }
        $merged['_json'][$dotKey][$lang] = $val;

        // distribute into file bucket
        $parts = explode('.', $dotKey, 2);
        if (count($parts) !== 2) {
            return;
        }

        [$file, $k] = $parts;
        $merged[$file] = $merged[$file] ?? [];
        $merged[$file][$k] = $merged[$file][$k] ?? ['ja' => '', 'en' => ''];
        $merged[$file][$k][$lang] = $val;
    }

    private function applyVisibilityOverride(array &$merged, string $dotKey, $val): void
    {
        // Frontend expects "item_1_visible" => true/false within the section (e.g. order_product)
        // dotKey is e.g. "order_product.item_1"
        // We want $merged['order_product']['item_1_visible'] = $val;

        $parts = explode('.', $dotKey, 2);
        if (count($parts) !== 2) {
            return;
        }

        [$file, $k] = $parts;

        // Construct key with suffix
        $visKey = $k.'_visible';

        // Value normalization
        $boolVal = filter_var($val, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if (is_null($boolVal)) {
            $boolVal = $val;
        } // keep original if not boolean-ish (e.g. "true")

        // Ensure section exists
        $merged[$file] = $merged[$file] ?? [];

        // Set as sibling key
        $merged[$file][$visKey] = $boolVal;

        // Also add to _json for completeness?
        // JS uses _json for something? Maybe not for visibility.
        // But for consistency:
        // $merged['_json'][$dotKey . '.visible'] = $boolVal; // optional
    }

    /**
     * Update specific keys in the tenant's language files.
     *
     * - default tenant: updates PHP lang files (resources/lang/ja/*.php, en/*.php)
     * - non-default tenant: updates tenant override JSON files (tenant/{tenant}/langs/ja.json, en.json)
     *
     * Payload supports:
     *  [
     *    'order' => [
     *      'save' => ['ja'=>'保存','en'=>'Save'],
     *      'item_1' => ['ja'=>'...', 'en'=>'...'], // ok (will become order.item_1 in overrides)
     *    ],
     *    '_json' => [
     *      'order.item_1' => ['ja'=>'...', 'en'=>'...'], // ok (already dot)
     *    ]
     *  ]
     *
     * @return array|Exception
     */
    public function lang_update(TenantInput $inputs, string $tenant_name, string $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        try {
            $payload = $inputs->data ?? [];
            if (empty($payload) && ! empty($inputs->update)) {
                $payload = $inputs->update;
            }

            if (empty($payload) || ! is_array($payload)) {
                return ['message' => 'No data to update'];
            }

            $tenantKey = $tenant_name ?: 'default';

            $jaPath = resource_path('lang/ja');
            $enPath = resource_path('lang/en');

            // ----------------------------
            // DEFAULT tenant => update PHP files (and optionally global JSON if you want)
            // ----------------------------
            if ($tenantKey === 'default') {
                foreach ($payload as $filename => $keys) {
                    if (! is_array($keys)) {
                        continue;
                    }

                    // ignore path traversal
                    if (strpos($filename, '.') !== false || strpos($filename, '/') !== false || strpos($filename, '\\') !== false) {
                        continue;
                    }

                    // If UI sends '_json' on default tenant: we update resources/lang/ja.json, en.json
                    if ($filename === '_json') {
                        $this->updateGlobalJsonFiles($keys);

                        continue;
                    }

                    $jaFile = $jaPath.'/'.$filename.'.php';
                    $enFile = $enPath.'/'.$filename.'.php';

                    $currentJa = File::exists($jaFile) ? include $jaFile : [];
                    $currentEn = File::exists($enFile) ? include $enFile : [];

                    $currentJa = is_array($currentJa) ? $currentJa : [];
                    $currentEn = is_array($currentEn) ? $currentEn : [];

                    foreach ($keys as $key => $langs) {
                        if (! is_array($langs)) {
                            continue;
                        }

                        if (array_key_exists('ja', $langs)) {
                            $currentJa[$key] = $langs['ja'];
                        }
                        if (array_key_exists('en', $langs)) {
                            $currentEn[$key] = $langs['en'];
                        }
                    }

                    $this->writePhpArray($jaFile, $currentJa);
                    $this->writePhpArray($enFile, $currentEn);
                }
            }

            // ----------------------------
            // Non-default tenant => update override JSON (dot-key)
            // ----------------------------
            if ($tenantKey !== 'default') {
                $tenantPath = base_path("tenant/{$tenantKey}/langs");
                $tenantSettingPath = base_path("tenant/{$tenantKey}/settings");
                if (! File::exists($tenantPath)) {
                    File::makeDirectory($tenantPath, 0755, true);
                }

                $jaJsonFile = $tenantPath.'/ja.json';
                $enJsonFile = $tenantPath.'/en.json';
                $visJsonFile = $tenantSettingPath.'/visibility.json'; // New file for visibility

                $jaOverrides = File::exists($jaJsonFile) ? json_decode(File::get($jaJsonFile), true) : [];
                $enOverrides = File::exists($enJsonFile) ? json_decode(File::get($enJsonFile), true) : [];
                $visOverrides = File::exists($visJsonFile) ? json_decode(File::get($visJsonFile), true) : [];

                $jaOverrides = is_array($jaOverrides) ? $jaOverrides : [];
                $enOverrides = is_array($enOverrides) ? $enOverrides : [];
                $visOverrides = is_array($visOverrides) ? $visOverrides : [];

                // --------------------------------------------------------
                // Handle Flat Keys (e.g. "cart.item_1.ja" => "Value")
                // --------------------------------------------------------
                foreach ($payload as $keyString => $val) {
                    if (is_array($val)) {
                        continue; // Skip nested arrays (handled below)
                    }

                    // Check for ending .ja / .en / .visible
                    if (substr($keyString, -3) === '.ja') {
                        $k = substr($keyString, 0, -3); // remove .ja
                        data_set($jaOverrides, $k, $val);
                    } elseif (substr($keyString, -3) === '.en') {
                        $k = substr($keyString, 0, -3); // remove .en
                        data_set($enOverrides, $k, $val);
                    } elseif (substr($keyString, -8) === '.visible') {
                        $k = substr($keyString, 0, -8); // remove .visible
                        // Convert "true"/"false" strings to boolean if needed, or keep as is.
                        // Usually frontend sends string "true"/"false".
                        $boolVal = filter_var($val, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                        if (is_null($boolVal)) {
                            $boolVal = $val;
                        } // keep original if not boolean-ish

                        data_set($visOverrides, $k, $boolVal);
                    }
                }

                foreach ($payload as $filename => $keys) {
                    if (! is_array($keys)) {
                        continue;
                    }

                    foreach ($keys as $key => $langs) {
                        if (! is_array($langs)) {
                            continue;
                        }

                        // Convert to dot key:
                        // - if filename is _json => key is already dot (order.item_1)
                        // - else => filename.key (order.item_1)
                        $flatKey = ($filename === '_json') ? $key : ($filename.'.'.$key);

                        if (array_key_exists('ja', $langs)) {
                            data_set($jaOverrides, $flatKey, $langs['ja']);
                        }
                        if (array_key_exists('en', $langs)) {
                            data_set($enOverrides, $flatKey, $langs['en']);
                        }
                        if (array_key_exists('visible', $langs)) {
                            $val = $langs['visible'];
                            $boolVal = filter_var($val, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                            if (is_null($boolVal)) {
                                $boolVal = $val;
                            }
                            data_set($visOverrides, $flatKey, $boolVal);
                        }
                    }
                }

                File::put($jaJsonFile, json_encode($jaOverrides, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                File::put($enJsonFile, json_encode($enOverrides, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                File::put($visJsonFile, json_encode($visOverrides, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

                // Force update directory timestamp so middleware cache key changes
                touch($jaJsonFile);
                touch($enJsonFile);
                touch($visJsonFile);
                touch($tenantPath); // <--- CRITICAL: Middleware checks DIRECTORY mtime, not file mtime!
            }

            $this->addRecentActivity('用語マスタを更新しました');

            // ----------------------------
            // Cache clear (match keys used above)
            // ----------------------------
            Cache::forget('lang:defaults:v4');
            Cache::forget("tenant:{$tenantKey}:lang:v4");

            // Translations: clear from current store AND from every store that might hold it
            // (web/queue may use redis, file, or database so clear all)
            $translationsKey = "tenant:{$tenantKey}:translations:v1";
            Cache::forget($translationsKey);
            foreach (['database', 'file', 'redis'] as $store) {
                try {
                    Cache::store($store)->forget($translationsKey);
                } catch (\Throwable $e) {
                    // store may not exist or be unavailable
                }
            }

            // Clear tenant-prefixed keys from Redis (same logic as php artisan tenants:clear-cache)
            // so any Redis-held tenant cache (e.g. translations) is dropped even if key format differs
            try {
                if (Redis::connection()) {
                    $prefix = config('cache.prefix').":tenant:{$tenantKey}:";
                    $redis = Redis::connection();
                    $cursor = '0';
                    do {
                        [$cursor, $keys] = $redis->scan($cursor, 'MATCH', $prefix.'*', 'COUNT', 1000);
                        if (! empty($keys)) {
                            $redis->del($keys);
                        }
                    } while ($cursor !== '0');
                }
            } catch (\Throwable $e) {
                // Redis may not be configured or connection may fail
            }

            // Your other caches
            CategoryCache::bump();
            ProductCache::bump();
            StoreCache::bump();
            DeliveryCache::bump();
            DeptCache::bump();
            ExpenseCategoryCache::bump();
            ProductMainCategoryCache::bump();

            // framework caches
            // Artisan::call('cache:clear'); // Removed to preserve ThemeCache

            return [
                'message' => __('lang.update_success', ['attribute' => 'lang']),
            ];

        } catch (Exception $ex) {
            return $ex;
        }
    }

    // ============================================================
    // Helpers
    // ============================================================

    /**
     * Merge global JSON translations into the merged array.
     * - Adds $merged['_json'][dotKey] = ['ja'=>..,'en'=>..]
     * - Distributes dot keys into file buckets: $merged['order']['item_1']
     */
    private function mergeGlobalJsonIntoMerged(array $merged): array
    {
        $jsonJaPath = resource_path('lang/ja.json');
        $jsonEnPath = resource_path('lang/en.json');

        $jsonJa = File::exists($jsonJaPath) ? json_decode(File::get($jsonJaPath), true) : [];
        $jsonEn = File::exists($jsonEnPath) ? json_decode(File::get($jsonEnPath), true) : [];

        $jsonJa = is_array($jsonJa) ? $jsonJa : [];
        $jsonEn = is_array($jsonEn) ? $jsonEn : [];

        if (empty($jsonJa) && empty($jsonEn)) {
            return $merged;
        }

        $flatJa = Arr::dot($jsonJa);
        $flatEn = Arr::dot($jsonEn);

        $allJsonKeys = array_unique(array_merge(array_keys($flatJa), array_keys($flatEn)));

        // store as virtual file
        $merged['_json'] = $merged['_json'] ?? [];

        foreach ($allJsonKeys as $dotKey) {
            $pair = [
                'ja' => $flatJa[$dotKey] ?? '',
                'en' => $flatEn[$dotKey] ?? '',
            ];

            // always keep raw dot key under _json
            $merged['_json'][$dotKey] = $pair;

            // distribute: order.item_1 => $merged['order']['item_1']
            $parts = explode('.', $dotKey, 2);
            if (count($parts) === 2) {
                [$file, $k] = $parts;

                if (! isset($merged[$file])) {
                    $merged[$file] = [];
                }
                if (! isset($merged[$file][$k])) {
                    $merged[$file][$k] = ['ja' => '', 'en' => ''];
                }

                // JSON overwrites (change if you want PHP to win)
                $merged[$file][$k]['ja'] = $pair['ja'];
                $merged[$file][$k]['en'] = $pair['en'];
            }
        }

        return $merged;
    }

    /**
     * Apply override map like:
     *  ["order.save" => "保存", "order.item_1" => "..."]
     * into:
     *  $merged['order']['save']['ja'] = ...
     *  $merged['_json']['order.item_1']['ja'] = ...
     * And creates missing keys if needed.
     */
    private function applyOverrideMap(array &$merged, array $overrideMap, string $lang): void
    {
        $merged['_json'] = $merged['_json'] ?? [];

        foreach ($overrideMap as $dotKey => $value) {
            $value = is_string($value) ? $value : (is_null($value) ? '' : (string) $value);

            // Always update _json mirror (create if missing)
            if (! isset($merged['_json'][$dotKey])) {
                $merged['_json'][$dotKey] = ['ja' => '', 'en' => ''];
            }
            $merged['_json'][$dotKey][$lang] = $value;

            // Distribute to file buckets
            $parts = explode('.', $dotKey, 2);
            if (count($parts) !== 2) {
                continue;
            }

            [$file, $k] = $parts;

            if (! isset($merged[$file])) {
                $merged[$file] = [];
            }
            if (! isset($merged[$file][$k])) {
                $merged[$file][$k] = ['ja' => '', 'en' => ''];
            }

            $merged[$file][$k][$lang] = $value;
        }
    }

    /**
     * Update resources/lang/ja.json and resources/lang/en.json using dot keys.
     * Input: ['order.item_1' => ['ja'=>'..','en'=>'..'], ...]
     */
    private function updateGlobalJsonFiles(array $dotKeyPayload): void
    {
        $jaFile = resource_path('lang/ja.json');
        $enFile = resource_path('lang/en.json');

        $ja = File::exists($jaFile) ? json_decode(File::get($jaFile), true) : [];
        $en = File::exists($enFile) ? json_decode(File::get($enFile), true) : [];

        $ja = is_array($ja) ? $ja : [];
        $en = is_array($en) ? $en : [];

        foreach ($dotKeyPayload as $dotKey => $langs) {
            if (! is_array($langs)) {
                continue;
            }

            if (array_key_exists('ja', $langs)) {
                Arr::set($ja, $dotKey, $langs['ja']);
            }
            if (array_key_exists('en', $langs)) {
                Arr::set($en, $dotKey, $langs['en']);
            }
        }

        File::put($jaFile, json_encode($ja, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        File::put($enFile, json_encode($en, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    /**
     * Get maintenance modal HTML and existing JSON config for a given tenant.
     */
    public function get_one_maitainence(MaitainenceInput $inputs, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $ip = request()->header('X-Forwarded-For') ?? (request()->ip() ?? request()->getClientIp());
            $settingPath = $inputs->tenant_name.'/files/_settings/';
            $jsonFileName = 'maintenance.json';
            $fullJsonPath = $settingPath.$jsonFileName;

            // Check if the maintenance.json file exists and read its contents
            // Check if the maintenance.json file exists and read its contents
            $json_data = $this->getJsonCachedData('maintenance.json', $settingPath, DISK::BACKEND->value, 15552000, $inputs->tenant_name) ?? [];
            $json_data['ip'] = $ip;

            // Return the rendered HTML content as a JSON response
            return $json_data;
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Update or save maintenance settings as JSON for the specified tenant.
     */
    public function update_one_maitainence(TenantRequest $input, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            log_message('Parsed MaintenanceInput:', $input->toArray());

            $jsonData = json_encode($input->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            $settingPath = "{$tenant_name}/files/_settings";
            $jsonFileName = 'maintenance.json';

            $saved = $this->saveJson($jsonFileName, $input->toArray(), $settingPath, DISK::BACKEND->value, $tenant_name);

            if (! $saved) {
                log_message('Failed to save maintenance.json');
            }
            $this->addRecentActivity('メンテナンス設定を更新しました');

            // Clear tenant cache
            Artisan::call('tenants:clear-cache', ['--tenant' => $tenant_name]);

            return ['tenant' => $tenant_name];
        } catch (Exception $ex) {
            log_message('Maintenance update error', ['exception' => $ex->getMessage()]);

            return $ex;
        }
    }

    /**
     * Get One template as JSON for the specified tenant.
     */
    public function get_one_template(TenantInput $input, $tenant_name, $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            // log_message('Parsed TenantInput:', $input->toArray());
            $tenantSettingPath = $tenant_name.'/settings';

            $existingTemplate = $this->getJson('templates.json', $tenantSettingPath, DISK::SETTING->value);

            // Check if existingTemplate and input->name exist and are arrays
            if (
                ! is_array($existingTemplate) ||
                ! isset($existingTemplate[$input->name]) ||
                ! is_array($existingTemplate[$input->name])
            ) {
                return new Exception("Template '{$input->name}' not found in existing templates.");
            }

            $templateData = $existingTemplate[$input->name];

            $detail_content = null;
            $list_content = null;
            $grid_content = null;
            $cart_detail_content = null;
            $invoice_layout = null;
            $request_form_layout = null;
            $cart_modal_layout = null;

            if (isset($templateData['detail_layout'])) {
                $detail_content = $this->readTemplateFileContent($tenant_name, $templateData['detail_layout']);
            }

            if (isset($templateData['list_layout'])) {
                $list_content = $this->readTemplateFileContent($tenant_name, $templateData['list_layout']);
            }

            if (isset($templateData['grid_layout'])) {
                $grid_content = $this->readTemplateFileContent($tenant_name, $templateData['grid_layout']);
            }
            if (isset($templateData['cart_detail_layout'])) {
                $cart_detail_content = $this->readTemplateFileContent($tenant_name, $templateData['cart_detail_layout']);
            }
            if (isset($templateData['invoice_layout'])) {
                $invoice_layout = $this->readTemplateFileContent($tenant_name, $templateData['invoice_layout']);
            }
            if (isset($templateData['request_form_layout'])) {
                $request_form_layout = $this->readTemplateFileContent($tenant_name, $templateData['request_form_layout']);
            }
            if (isset($templateData['cart_modal_layout'])) {
                $cart_modal_layout = $this->readTemplateFileContent($tenant_name, $templateData['cart_modal_layout']);
            }

            // Return or process the contents as needed
            return [
                'name' => $input->name,
                'default_list' => $list_content,
                'default_grid' => $grid_content,
                'default_detail' => $detail_content,
                'default_detail_cart' => $cart_detail_content,
                'default_invoice_layout' => $invoice_layout,
                'default_request_form_layout' => $request_form_layout,
                'default_cart_modal_layout' => $cart_modal_layout,
            ];
        } catch (Exception $ex) {
            log_message('TenantInput update error', ['exception' => $ex->getMessage()]);

            return $ex;
        }
    }

    /**
     * Get All template as JSON for the specified tenant.
     */
    public function get_all_template(TenantInput $input, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            // log_message('Parsed TenantInput:', $input->toArray());
            $tenantSettingPath = $tenant_name.'/settings';
            $existingTemplate = $this->getJson('templates.json', $tenantSettingPath, DISK::SETTING->value);

            $detail_path = resource_path('views/tenant/Back/order/partials/detail.blade.php');
            $list_path = resource_path('views/tenant/Back/order/partials/list.blade.php');
            $grid_path = resource_path('views/tenant/Back/order/partials/grid.blade.php');
            $cart_detail_path = resource_path('views/tenant/Back/order/partials/cart_detail_products.blade.php');
            $invoice_layout_path = resource_path('views/tenant/Back/invoice/template.blade.php');
            $request_form_layout_path = resource_path('views/tenant/Back/request_form/template.blade.php');
            $cart_modal_layout_path = resource_path('views/tenant/Back/order/partials/cart_modal_default.blade.php');

            $detail_content = File::get($detail_path);
            $list_content = File::get($list_path);
            $grid_content = File::get($grid_path);
            $cart_detail_content = File::get($cart_detail_path);
            $invoice_content = File::get($invoice_layout_path);
            $request_form_content = File::get($request_form_layout_path);
            $cart_modal_content = File::get($cart_modal_layout_path);

            return [
                'list' => $existingTemplate,
                'default_list' => $list_content,
                'default_grid' => $grid_content,
                'default_detail' => $detail_content,
                'default_detail_cart' => $cart_detail_content,
                'default_invoice_layout' => $invoice_content,
                'default_request_form_layout' => $request_form_content,
                'default_cart_modal_layout' => $cart_modal_content,
            ];
        } catch (Exception $ex) {
            log_message('TenantInput update error', ['exception' => $ex->getMessage()]);

            return $ex;
        }
    }

    /**
     * Create A template as JSON for the specified tenant.
     */
    public function create_template(TenantInput $input, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            // log_message('Parsed TenantInput:', $input->toArray());
            $list_layout = $input->list_layout;
            $grid_layout = $input->grid_layout;
            $detail_layout = $input->detail_layout;
            $cart_detail_layout = $input->cart_detail_layout;
            $cart_modal_layout = $input->cart_modal_layout;

            $invoice_layout = $input->invoice_layout;
            $request_form_layout = $input->request_form_layout;
            $name = $input->name;
            $tenant_name = TenantContext::get(TenantContextKey::TENANT_NAME->value);
            $path = [];
            $path[] = $this->saveFile(
                "{$tenant_name}/layouts/template/{$name}/list_layout.blade.php",
                $list_layout,
                DISK::SETTING->value,
            );
            $path[] = $this->saveFile(
                "{$tenant_name}/layouts/template/{$name}/grid_layout.blade.php",
                $grid_layout,
                DISK::SETTING->value,
            );
            $path[] = $this->saveFile(
                "{$tenant_name}/layouts/template/{$name}/detail_layout.blade.php",
                $detail_layout,
                DISK::SETTING->value,
            );
            $path[] = $this->saveFile(
                "{$tenant_name}/layouts/template/{$name}/cart_detail_layout.blade.php",
                $cart_detail_layout,
                DISK::SETTING->value,
            );
            $path[] = $this->saveFile(
                "{$tenant_name}/layouts/template/{$name}/cart_modal_layout.blade.php",
                $cart_modal_layout,
                DISK::SETTING->value,
            );
            $path[] = $this->saveFile(
                "{$tenant_name}/layouts/template/{$name}/invoice_template.blade.php",
                $invoice_layout,
                DISK::SETTING->value,
            );
            $path[] = $this->saveFile(
                "{$tenant_name}/layouts/template/{$name}/request_form_template.blade.php",
                $request_form_layout,
                DISK::SETTING->value,
            );
            $tenantSettingPath = $tenant_name.'/settings';
            $existingTemplate = $this->getJson('templates.json', $tenantSettingPath, DISK::SETTING->value);

            // Create associative array keyed by template name
            $template_data_assoc = [
                $name => [
                    'name' => $name,
                    'list_layout' => 'template.'.$name.'.list_layout',
                    'grid_layout' => 'template.'.$name.'.grid_layout',
                    'detail_layout' => 'template.'.$name.'.detail_layout',
                    'cart_detail_layout' => 'template.'.$name.'.cart_detail_layout',
                    'invoice_layout' => 'template.'.$name.'.invoice_template',
                    'request_form_layout' => 'template.'.$name.'.request_form_template',
                    'cart_modal_layout' => 'template.'.$name.'.cart_modal_layout',
                ],
            ];

            // Merge existing templates with new template data
            // New templates overwrite old templates with same name
            $mergedTemplate = array_replace_recursive($existingTemplate ?? [], $template_data_assoc);
            $this->saveJson('templates.json', $mergedTemplate, $tenantSettingPath, DISK::SETTING->value);
            $this->addRecentActivity('雛形を作成しました（'.$name.'）');

            // Clear tenant cache
            Artisan::call('tenants:clear-cache', ['--tenant' => $tenant_name]);

            return $path;
        } catch (Exception $ex) {
            log_message('TenantInput update error', ['exception' => $ex->getMessage()]);

            return $ex;
        }
    }

    /**
     * Delete a template by name (template_id from URL = template name).
     */
    public function delete_template(TenantInput $input, $tenant_name, $template_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $template_name = $template_id;
        try {
            $tenantSettingPath = $tenant_name.'/settings';
            $templatesJsonPath = 'templates.json';

            // Load existing templates JSON (assumed to be associative array)
            $existingTemplates = $this->getJson($templatesJsonPath, $tenantSettingPath, DISK::SETTING->value);

            if (! is_array($existingTemplates) || ! isset($existingTemplates[$template_name])) {
                throw new Exception("Template '{$template_name}' does not exist.");
            }

            $templateData = $existingTemplates[$template_name];

            // Delete files associated with this template
            foreach (['list_layout', 'grid_layout', 'detail_layout', 'cart_detail_layout', 'cart_modal_layout', 'invoice_layout', 'request_form_layout'] as $key) {
                if (! empty($templateData[$key])) {
                    $filePath = $tenant_name.'/layouts/'.str_replace('.', '/', $templateData[$key]).'.blade.php';
                    if (Storage::disk(DISK::SETTING->value)->exists($filePath)) {
                        Storage::disk(DISK::SETTING->value)->delete($filePath);
                    }
                }
            }

            // Remove template entry from JSON array
            unset($existingTemplates[$template_name]);

            // Save updated JSON
            $this->saveJson($templatesJsonPath, $existingTemplates, $tenantSettingPath, DISK::SETTING->value);
            $this->addRecentActivity('雛形を削除しました（'.$template_name.'）');

            // Clear tenant cache
            Artisan::call('tenants:clear-cache', ['--tenant' => $tenant_name]);

            return true;
        } catch (Exception $ex) {
            log_message('Template deletion error', ['exception' => $ex->getMessage()]);

            return false;
        }
    }

    public function readTemplateFileContent(
        string $tenant_name,
        string $templateReference,
        string $disk = DISK::SETTING->value,
    ): ?string {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        // Convert dot notation to path
        // e.g. "template.test3678.detail_layout" => "template/test3678/detail_layout"
        $relativePath = str_replace('.', '/', $templateReference).'.blade.php';

        // Full path inside tenant folder
        $fullPath = $tenant_name.'/layouts/'.$relativePath;

        $exists = FileIOBenchmark::wrapStorageOperation(
            fn () => Storage::disk($disk)->exists($fullPath),
            'storage_exists',
            $fullPath,
            ['disk' => $disk, 'method' => 'readTemplateFileContent']
        );

        if ($exists) {
            return FileIOBenchmark::wrapStorageOperation(
                fn () => Storage::disk($disk)->get($fullPath),
                'storage_get',
                $fullPath,
                ['disk' => $disk, 'method' => 'readTemplateFileContent']
            );
        }

        return null; // File not found
    }

    public function set_template_by_category(TenantInput $input, string $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $tenantSettingPath = $tenant_name.'/settings/order';

            // ---- normalize inputs (arrays, ints) ----
            $categoryIds = is_array($input->category_id) ? $input->category_id : [$input->category_id];
            $templateIndices = is_array($input->template_name) ? $input->template_name : [$input->template_name];

            if (count($categoryIds) !== count($templateIndices)) {
                throw new Exception('Category IDs count and Template indices count do not match.');
            }

            $pairs = [];
            foreach ($categoryIds as $i => $cid) {
                if (! isset($templateIndices[$i])) {
                    continue;
                }
                $pairs[] = [(int) $cid, (int) $templateIndices[$i]];
            }

            // ---- load templates (as numerically indexed array) ----
            $settingPath = $tenant_name.'/settings';
            $existingTemplates = $this->getJson('templates.json', $settingPath, DISK::SETTING->value) ?? [];
            $existingTemplates = array_values($existingTemplates); // reindex

            // quick validator for template index existence
            $assertTpl = function (int $tplIdx) use ($existingTemplates) {
                if (! array_key_exists($tplIdx, $existingTemplates)) {
                    throw new Exception('雛形を登録してください。 (template index: '.$tplIdx.')');
                }
            };

            // ---- 1) explicit assignments (child wins) ----
            $explicit = []; // cat_id => tpl_idx
            foreach ($pairs as [$cid, $tplIdx]) {
                $assertTpl($tplIdx);
                $explicit[$cid] = $tplIdx;
            }

            // ---- 2) inheritance: parent -> descendants (but do not override explicit child) ----
            $inherited = [];
            foreach ($explicit as $rootCatId => $tplIdx) {
                $expanded = Category::expandWithDescendantsPortable([$rootCatId]); // includes root + all descendants
                foreach ($expanded as $cid) {
                    if ($cid === $rootCatId) {
                        continue;
                    } // skip root (already explicit)
                    if (array_key_exists($cid, $explicit)) {
                        continue;
                    } // child has explicit choice
                    if (! array_key_exists($cid, $inherited)) {
                        // closest ancestor wins (first time we touch this cid)
                        $inherited[$cid] = $tplIdx;
                    }
                }
            }

            // ---- 3) resolved = inherited + explicit (explicit overwrites inherited) ----
            $resolved = $inherited;
            foreach ($explicit as $cid => $tplIdx) {
                $resolved[$cid] = $tplIdx;
            }

            // Nothing new? Then just keep existing file as-is (but still return it).
            $current = $this->getJson('category_layout.json', $tenantSettingPath, DISK::SETTING->value) ?? [];
            if (empty($resolved) && ! empty($current)) {
                return $current;
            }

            // ---- 4) fetch category info in 1 query ----
            $allCatIds = array_map('intval', array_keys($resolved));
            $cats = ! empty($allCatIds)
              ? Category::query()
                  ->whereIn('category_id', $allCatIds)
                  ->get(['category_id', 'category_type'])
                  ->keyBy('category_id')
              : collect();

            // ---- 5) build new rows for the just-resolved set ----
            $newById = []; // category_id => row
            foreach ($resolved as $cid => $tplIdx) {
                $assertTpl($tplIdx);
                $tpl = $existingTemplates[$tplIdx] ?? [];
                $catType = optional($cats->get((int) $cid))->category_type;

                $newById[(int) $cid] = [
                    'category_id' => (int) $cid,
                    'list_layout' => ['layout' => $tpl['list_layout'] ?? null],
                    'grid_layout' => ['layout' => $tpl['grid_layout'] ?? null],
                    'detail_layout' => ['layout' => $tpl['detail_layout'] ?? null],
                    'cart_detail_layout' => ['layout' => $tpl['cart_detail_layout'] ?? null],
                    'category_type' => $catType,
                    'cart_modal_layout' => ['layout' => $tpl['cart_modal_layout'] ?? null],
                ];
            }

            // ---- 6) merge with existing: do NOT overwrite unrelated categories.
            //         If same category_id exists -> overwrite with new row.
            $existingById = [];
            foreach ($current as $row) {
                if (! isset($row['category_id'])) {
                    continue;
                }
                $existingById[(int) $row['category_id']] = $row;
            }

            // start from existing, overwrite / add incoming
            $mergedById = $existingById;
            foreach ($newById as $cid => $row) {
                $mergedById[$cid] = $row; // overwrite same id, keep others
            }

            // Stable output: sort by category_id
            ksort($mergedById, SORT_NUMERIC);
            $final = array_values($mergedById);

            // ---- 7) persist & return ----
            $this->saveJson('category_layout.json', $final, $tenantSettingPath, DISK::SETTING->value);
            $this->addRecentActivity('カテゴリー別雛形設定を更新しました');

            // Clear tenant cache
            Artisan::call('tenants:clear-cache', ['--tenant' => $tenant_name]);

            return $this->getJson('category_layout.json', $tenantSettingPath, DISK::SETTING->value);
        } catch (Exception $ex) {
            return $ex;
        }
    }

    public function get_template_by_category(TenantInput $input, string $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $tenantSettingPath = $tenant_name.'/settings/order';
            $category_data = $this->getJson('category_layout.json', $tenantSettingPath, DISK::SETTING->value) ?? [];

            $settingPath = $tenant_name.'/settings';
            $existingTemplates = $this->getJson('templates.json', $settingPath, DISK::SETTING->value) ?? [];

            $templateKeys = array_keys($existingTemplates);
            $result = [];

            foreach ($category_data as $category) {
                $listLayout = $category['list_layout']['layout'];

                preg_match('/template\.([^.]+)\.list_layout/', $listLayout, $matches);

                if (! empty($matches[1])) {
                    $templateKey = $matches[1];
                    $index = array_search($templateKey, $templateKeys, true);

                    if ($index !== false) {
                        $result[] = [
                            'category_id' => $category['category_id'],
                            'template_index' => $index,
                        ];
                    } else {
                        // Template key not found, skip or add with null
                        $result[] = [
                            'category_id' => $category['category_id'],
                            'template_index' => null,
                        ];
                    }
                } else {
                    $result[] = [
                        'category_id' => $category['category_id'],
                        'template_index' => null,
                    ];
                }
            }

            return $result;
        } catch (Exception $ex) {
            return $ex;
        }
    }

    public function update_formulas(TenantInput $input, string $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $tenantSettingPath = $tenant_name.'/settings/cart';
        $cart_calculations = $this->getJson('cart_calculations.json', $tenantSettingPath, DISK::SETTING->value);
        $cart_calculations = $cart_calculations ?: [];
        // Prepare the new formulas for the specified category
        $newFormulas = ['category_id_'.$input->category_id => $input->formulas];

        // Check if the category already exists in the cart calculations
        if (isset($cart_calculations['category_id_'.$input->category_id])) {
            // Update the existing formulas for this category
            $cart_calculations['category_id_'.$input->category_id] = $input->formulas;
        } else {
            // Add the new category and its formulas
            $cart_calculations = array_merge($cart_calculations, $newFormulas);
        }

        // Save the updated cart calculations back to the JSON file
        $this->saveJson('cart_calculations.json', $cart_calculations, $tenantSettingPath, DISK::SETTING->value);
        $this->addRecentActivity('カートの計算方法を更新しました');

        return $cart_calculations;
    }

    public function getLoginHistory(TenantInput $request)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $query = TenantLoginHistory::query()->with([
                'user:id,login_id,user_name', // eager-load user basic info only
            ]);

            // ── Filtering ───────────────────────────────────────────────
            if ($request->keyword) {
                $keyword = trim($request->keyword);
                $query->where(function ($q) use ($keyword) {
                    $q->where('ip_address', 'LIKE', "%{$keyword}%")
                        ->orWhere('user_agent', 'LIKE', "%{$keyword}%")
                        ->orWhere('system_name', 'LIKE', "%{$keyword}%");
                });
            }

            if ($request->user_id && $request->user_id !== 'all') {
                $userIds = $request->user_id;

                if (is_array($userIds)) {
                    // Multiple users → WHERE IN
                    $query->whereIn('user_id', $userIds);
                } else {
                    // Single user → normal WHERE
                    $query->where('user_id', $userIds);
                }
            }

            // Date range filter
            if ($request->from_date && $request->to_date) {
                $query->whereBetween('logged_in_at', [$request->from_date.' 00:00:00', $request->to_date.' 23:59:59']);
            } elseif ($request->from_date) {
                $query->where('logged_in_at', '>=', $request->from_date.' 00:00:00');
            } elseif ($request->to_date) {
                $query->where('logged_in_at', '<=', $request->to_date.' 23:59:59');
            }

            // ── Sorting ────────────────────────────────────────────────
            $allowedSortFields = [
                'id',
                'user_id',
                'ip_address',
                'logged_in_at',
                'created_at',
                'updated_at',
                'sso_accessed_time',
            ];
            $sortField = in_array($request->sort_by ?? 'logged_in_at', $allowedSortFields, true)
              ? $request->sort_by
              : 'logged_in_at';

            $sortOrder = strtolower($request->sort_order ?? 'desc');
            $sortOrder = in_array($sortOrder, ['asc', 'desc'], true) ? $sortOrder : 'desc';

            $query->orderBy($sortField, $sortOrder);
            // ── Pagination ─────────────────────────────────────────────
            $perPage = $request->per_page ?? (TenantContext::get(TenantContextKey::SETTINGS->value)['per_page'] ?? 10); // clamp safe range

            $results = $query->paginate($perPage);

            return $results;
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Display a listing of the batch logs with filters.
     *
     * @param  string  $tenant
     */
    public function batch_logs(TenantInput $request)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $query = BatchLog::query()
            ->where('log_type', '!=', 'queue')
            ->with(['user:id,login_id,user_name']);

        // ─── Filters ───────────────────────────────────────────────────────────

        // // Log type
        // if ($request->log_type && $request->log_type !== 'all') {
        //   $query->where('log_type', $request->log_type);
        // }

        // // User filter (supports single or multiple IDs)
        // $userIds = $request->user_id;
        // if ($userIds && $userIds !== 'all') {
        //   if (is_array($userIds)) {
        //     $query->whereIn('user_id', $userIds);
        //   } else {
        //     $query->where('user_id', $userIds);
        //   }
        // }

        // // Date range
        // if ($request->from_date) {
        //   $query->whereDate('created_at', '>=', $request->from_date);
        // }
        // if ($request->to_date) {
        //   $query->whereDate('created_at', '<=', $request->to_date);
        // }

        // // Keyword (searches message or target_table)
        // if ($keyword = trim($request->keyword)) {
        //   $query->where(function ($q) use ($keyword) {
        //     $q->where('message', 'ILIKE', "%{$keyword}%")->orWhere('target_table', 'ILIKE', "%{$keyword}%");
        //   });
        // }

        // // Sorting
        $sortBy = $request->sort_by;
        $sortOrder = strtolower($request->sort_order ?? 'desc');
        $sortOrder = in_array($sortOrder, ['asc', 'desc'], true) ? $sortOrder : 'desc';
        $query->orderBy($sortBy, $sortOrder);

        // ─── Pagination ────────────────────────────────────────────────────────
        $perPage = $request->per_page ?? (TenantContext::get(TenantContextKey::SETTINGS->value)['per_page'] ?? 10); // clamp safe range
        $logs = $query->paginate($perPage);

        // ─── Response ─────────────────────────────────────────────────────────
        return $logs;
    }

    /**
     * Display a listing of the batch logs with filters.
     *
     * @param  string  $tenant
     */
    public function batch_queue_logs(TenantInput $request)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $query = BatchLog::query()
            ->where('log_type', '=', 'queue')
            ->with(['user:id,login_id,user_name']);

        // Keyword (searches message text)
        $keyword = trim((string) ($request->keyword ?? ''));
        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('message', 'ILIKE', "%{$keyword}%");
            });
        }

        // Date / datetime range on created_at
        $from = $request->from_date ? str_replace('T', ' ', $request->from_date) : null;
        $to = $request->to_date ? str_replace('T', ' ', $request->to_date) : null;

        if ($from && $to) {
            $query->whereBetween('created_at', [$from, $to]);
        } elseif ($from) {
            $query->where('created_at', '>=', $from);
        } elseif ($to) {
            $query->where('created_at', '<=', $to);
        }

        // Sorting
        $sortBy = $request->sort_by;
        $sortOrder = strtolower($request->sort_order ?? 'desc');
        $sortOrder = in_array($sortOrder, ['asc', 'desc'], true) ? $sortOrder : 'desc';
        $query->orderBy($sortBy, $sortOrder);

        // ─── Pagination ────────────────────────────────────────────────────────
        $perPage = $request->per_page ?? (TenantContext::get(TenantContextKey::SETTINGS->value)['per_page'] ?? 10); // clamp safe range
        $logs = $query->paginate($perPage);

        // ─── Response ─────────────────────────────────────────────────────────
        $logs->getCollection()->transform(function ($log) {
            $status = $log->message ?? '';

            // Extract parts
            preg_match('/\[(.*?)\]/', $status, $statusMatch);
            preg_match('/\b(?:[A-Z][A-Za-z0-9_]*\\\\)+[A-Z][A-Za-z0-9_]+\b/', $status, $jobMatch);
            preg_match('/queue=([^|]+)/', $status, $queueMatch);
            preg_match('/jobId=([^|]+)/', $status, $jobIdMatch);
            preg_match('/uuid=([^|]+)/', $status, $uuidMatch);
            preg_match('/attempts=([0-9]+)/', $status, $attemptsMatch);

            $log->status_text = $statusMatch[1] ?? null;
            $log->job_class = isset($jobMatch[0]) ? trim($jobMatch[0]) : null;
            $log->queue = trim($queueMatch[1] ?? '');
            $log->job_id = trim($jobIdMatch[1] ?? '');
            $log->uuid = trim($uuidMatch[1] ?? '');
            $log->attempts = (int) ($attemptsMatch[1] ?? 0);

            return $log;
        });

        // ─── Response ─────────────────────────────────────────────────────────
        return $logs;
    }

    /**
     * Notification Pattern list
     * List with pagination + optional keyword
     */
    public function noti_pattern_index(TenantInput $input)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $keyword = trim((string) ($input->keyword ?? ''));
            $sortField = $input->sort_by ?? 'id';
            $sortOrder = strtolower($input->sort_order ?? 'asc');
            $sortOrder = $sortOrder === 'desc' ? 'desc' : 'asc';

            // Default per page (tenant setting if needed)
            $defaultPerPage = TenantContext::get(TenantContextKey::SETTINGS->value)['per_page'] ?? 20;
            $perPageRaw = $input->per_page ?? $defaultPerPage;

            // Allow "all" to return full collection
            $perPage = is_numeric($perPageRaw) && (int) $perPageRaw > 0 ? (int) $perPageRaw : null;

            $query = NotificationPattern::query()
                ->select(['id', 'name', 'store_scope', 'supplier_scope', 'kinds', 'hq_scope', 'created_at', 'updated_at'])
                ->when($keyword !== '', function ($q) use ($keyword) {
                    $q->where('name', 'LIKE', "%{$keyword}%");
                });

            // Allowed sorts
            $allowedSort = ['id', 'name', 'created_at', 'updated_at'];
            if (in_array($sortField, $allowedSort, true)) {
                $query->orderBy($sortField, $sortOrder);
            } else {
                $query->orderBy('id', 'asc');
            }

            // Pagination OR return all
            if ($perPage) {
                return $query->paginate($perPage);
            }

            // Return all rows
            return $query->get();
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Create Notification Patterns
     */
    public function noti_pattern_store(TenantInput $input)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            // default kinds if client omitted some keys
            $defaults = method_exists(NotificationPattern::class, 'defaultKinds')
              ? NotificationPattern::defaultKinds()
              : [
                  'order_placed' => ['enabled' => false, 'message' => ''],
                  'hq_approved' => ['enabled' => false, 'message' => ''],
                  'hq_rejected' => ['enabled' => false, 'message' => ''],
                  'supplier_approved' => ['enabled' => false, 'message' => ''],
                  'supplier_rejected' => ['enabled' => false, 'message' => ''],
                  'force_rejected' => ['enabled' => false, 'message' => ''],
                  'shipped' => ['enabled' => false, 'message' => ''],
                  'shipped_rejected' => ['enabled' => false, 'message' => ''],
              ];

            $kinds = array_replace_recursive($defaults, (array) $input->kinds);

            $pattern = NotificationPattern::create([
                'name' => $input->name,
                'store_scope' => $input->store_scope ?? 'none',
                'supplier_scope' => $input->supplier_scope ?? 'none',
                'hq_scope' => $input->hq_scope ?? 'none',
                'kinds' => $kinds,
            ]);
            DB::commit();
            $this->addRecentActivity('通知パターンを作成しました', [], null, $pattern);

            return $pattern;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * GET
     * Show one Notification Pattern (for edit)
     */
    public function noti_pattern_edit(TenantInput $input, $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $pattern = NotificationPattern::findOrFail($id);

            return $pattern;
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Update a Notification Pattern
     */
    public function noti_pattern_update(TenantInput $input, $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $pattern = NotificationPattern::findOrFail($id);

            $data = [];
            if (isset($input->name)) {
                $data['name'] = $input->name;
            }
            if (isset($input->store_scope)) {
                $data['store_scope'] = $input->store_scope;
            }
            if (isset($input->supplier_scope)) {
                $data['supplier_scope'] = $input->supplier_scope;
            }
            if (isset($input->hq_scope)) {
                $data['hq_scope'] = $input->hq_scope;
            }

            if (isset($input->kinds)) {
                $current = is_array($pattern->kinds) ? $pattern->kinds : (array) $pattern->kinds;
                $incoming = (array) $input->kinds;
                $data['kinds'] = array_replace_recursive($current, $incoming);
            }

            $pattern->fill($data)->save();
            DB::commit();
            $this->addRecentActivity('通知パターンを更新しました', [], null, $pattern);

            return $pattern;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Delete a Notification Pattern
     */
    public function noti_pattern_delete(TenantInput $input, $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $pattern = NotificationPattern::findOrFail($id);
            $pattern->delete();

            DB::commit();
            $this->addRecentActivity('通知パターンを削除しました', [], null, $pattern);

            return $pattern;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    public function get_rental_settings(string $tenant_name): array
    {
        $tenantSettingPath = $tenant_name.'/settings/order';
        $cacheFile = Storage::disk(DISK::SETTING->value)->path($tenantSettingPath.'/rental_settings_cache.php');

        if (file_exists($cacheFile)) {
            $settings = require $cacheFile;
        } else {
            $settings = $this->getJsonCachedData('rental_settings.json', $tenantSettingPath, DISK::SETTING->value);
        }

        $settings = $settings ?? [
            'enable_rental_system' => true,
            'rental_lead_time_default' => 3,
            'rental_lead_time_buffer' => 2,
            'rental_delivery_days' => [1, 2, 3, 4, 5],
            'rental_hq_order_weekdays' => [],
            'lead_time_rules' => [],
            'default_lead_time_rule' => null,
        ];

        // Ensure rules have IDs for stable rename tracking
        if (isset($settings['lead_time_rules']) && is_array($settings['lead_time_rules'])) {
            foreach ($settings['lead_time_rules'] as &$rule) {
                // Handle both array and object
                if (is_array($rule)) {
                    if (! isset($rule['id']) && isset($rule['name'])) {
                        $rule['id'] = $rule['name'];
                    }
                } elseif (is_object($rule)) {
                    if (! isset($rule->id) && isset($rule->name)) {
                        $rule->id = $rule->name;
                    }
                }
            }
        }

        return $settings;
    }

    public function set_rental_settings(TenantInput $inputs, string $tenant_name): bool
    {
        try {
            $oldSettings = $this->get_rental_settings($tenant_name);
            $tenantSettingPath = $tenant_name.'/settings/order';
            $rules = $inputs->lead_time_rules ?? [];

            // Ensure rules have IDs (fallback if JS didn't send them)
            foreach ($rules as &$rule) {
                if (is_array($rule)) {
                    if (empty($rule['id'])) {
                        $rule['id'] = (string) Str::uuid();
                    }
                } elseif (is_object($rule)) {
                    if (empty($rule->id)) {
                        $rule->id = (string) Str::uuid();
                    }
                }
            }

            $data = [
                'enable_rental_system' => (bool) ($inputs->enable_rental_system ?? true),
                'rental_lead_time_default' => (int) ($inputs->rental_lead_time_default ?? 3),
                'rental_lead_time_buffer' => (int) ($inputs->rental_lead_time_buffer ?? 2),
                'rental_delivery_days' => array_map('intval', $inputs->rental_delivery_days ?? [1, 2, 3, 4, 5]),
                'rental_hq_order_weekdays' => array_map('intval', $inputs->rental_hq_order_weekdays ?? []),
                'lead_time_rules' => $rules,
                'default_lead_time_rule' => $inputs->default_lead_time_rule ?? null,
            ];

            $result = $this->saveJson('rental_settings.json', $data, $tenantSettingPath, DISK::SETTING->value);

            // Check for renames to sync products
            $oldRules = collect($oldSettings['lead_time_rules'] ?? [])->keyBy(function ($r) {
                return is_array($r) ? ($r['id'] ?? null) : ($r->id ?? null);
            });

            $defaultRule = $inputs->default_lead_time_rule ?? null;
            $renamedDefault = false;

            foreach ($rules as $newRule) {
                $ruleId = is_array($newRule) ? ($newRule['id'] ?? null) : ($newRule->id ?? null);
                $newName = is_array($newRule) ? ($newRule['name'] ?? null) : ($newRule->name ?? null);

                if ($ruleId && $newName && $oldRules->has($ruleId)) {
                    $oldRule = $oldRules->get($ruleId);
                    $oldName = is_array($oldRule) ? ($oldRule['name'] ?? null) : ($oldRule->name ?? null);

                    if ($oldName && $oldName !== $newName) {
                        log_message("[RentalSync] Renaming rule from '{$oldName}' to '{$newName}' (ID: {$ruleId})");

                        // Rule was renamed! Update all products using this rule name
                        try {
                            $affected = Product::where('rental_lead_time', $oldName)
                                ->update(['rental_lead_time' => $newName]);
                            log_message("[RentalSync] Updated {$affected} products.");
                        } catch (\Throwable $dbEx) {
                            log_message('[RentalSync] Database update failed: '.$dbEx->getMessage());
                        }

                        // Also sync the default rule if it matches the old name
                        if ($defaultRule === $oldName) {
                            $defaultRule = $newName;
                            $renamedDefault = true;
                        }
                    }
                }
            }

            // If the default rule name was updated due to a rename, we need to re-save the settings
            if ($renamedDefault) {
                $data['default_lead_time_rule'] = $defaultRule;
                $this->saveJson('rental_settings.json', $data, $tenantSettingPath, DISK::SETTING->value);
            }

            // Also write a PHP cache file
            // NOTE: This cache is used by Product.php accessors (rental_rule/rental_rules)
            $this->addRecentActivity('レンタル設定を更新しました');
            $cachePath = Storage::disk(DISK::SETTING->value)->path($tenantSettingPath.'/rental_settings_cache.php');
            $this->writePhpArray($cachePath, $data);

            return $result !== false; // Return true as long as it didn't strictly fail write
        } catch (\Throwable $e) {
            log_message('[RentalSync] Failed to set rental settings: '.$e->getMessage());
            throw $e;
        }
    }
}
