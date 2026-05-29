<?php

namespace App\Http\Services\Tenant\Back\Json;

use App\Enums\DISK;
use App\Enums\Permission;
use App\Enums\TenantContextKey;
use App\Http\Controllers\Controller;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\Admin\MaitainenceInput;
use App\Http\Inputs\TenantInput;
use App\Http\Repositories\Tenant\Back\Json\TenantRepository;
use App\Http\Requests\Tenant\Back\Json\TenantRequest;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\DynamicFormMain;
use App\Models\Tenant\Back\ExpensesOrder;
use App\Models\Tenant\Back\Order;
use App\Models\Tenant\Back\Product;
use App\Models\Tenant\Back\Store;
use App\Support\ExpenseCategoryCache;
use App\Support\PerformanceProfiler;
use App\Support\ThemeCache;
use Exception;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class TenantService extends Controller
{
    use UtalityTraits;

    protected $repository;

    public function __construct(TenantRepository $repository)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->repository = $repository;
    }

    public function show(TenantInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->show($inputs, $tenant_name, $id);
    }

    public function update(TenantInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->update($inputs, $tenant_name, $id);
    }

    public function lang_show(TenantInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->lang_show($inputs, $tenant_name, $id);
    }

    public function lang_update(TenantInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->lang_update($inputs, $tenant_name, $id);
    }

    public function color_update(TenantInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        // settings.json のロード
        $tenantSettingPath = $tenant_name.'/settings';
        $settings = $this->getJson('settings.json', $tenantSettingPath, DISK::SETTING->value) ?? [];

        // token -> 保存キー(JSON) / TenantContextKey マッピング
        $map = [
            'primary' => ['json' => 'brand_primary', 'ctx' => TenantContextKey::BRAND_PRIMARY],
            'accent' => ['json' => 'brand_accent', 'ctx' => TenantContextKey::BRAND_ACCENT],
            'success' => ['json' => 'status_success', 'ctx' => TenantContextKey::STATUS_SUCCESS],
            'warning' => ['json' => 'status_warning', 'ctx' => TenantContextKey::STATUS_WARNING],
            'danger' => ['json' => 'status_danger', 'ctx' => TenantContextKey::STATUS_DANGER],
            'info' => ['json' => 'status_info', 'ctx' => TenantContextKey::STATUS_INFO],
            'surface' => ['json' => 'ui_surface_base', 'ctx' => TenantContextKey::UI_SURFACE_BASE],
            'header' => ['json' => 'ui_header_bg', 'ctx' => TenantContextKey::UI_HEADER_BG],
            'neutral' => ['json' => 'ui_neutral_hue', 'ctx' => TenantContextKey::UI_NEUTRAL_HUE],
            'radius' => ['json' => 'ui_radius', 'ctx' => TenantContextKey::UI_RADIUS],
        ];

        // バリデーション
        $isValid = function (string $tk, ?string $v): bool {
            if (! is_string($v) || $v === '') {
                return false;
            }
            if ($tk === 'neutral') {
                return (bool) preg_match('/^[a-z]+$/i', $v);
            }
            if ($tk === 'radius') {
                return in_array($v, ['none', 'sm', 'md', 'lg', 'xl', '2xl', 'full'], true);
            }

            // Support both single colors and Tailwind gradients
            // Single: bg-blue-500
            // Gradient: bg-gradient-to-r from-yellow-400 to-orange-500
            $classes = explode(' ', trim($v));
            foreach ($classes as $class) {
                // Allow bg-*, from-*, to-*, via-* Tailwind classes
                if (! preg_match('/^(bg|from|to|via)-([a-z0-9-]+)(?:-(\d{2,3}))?$/i', $class)) {
                    return false;
                }
            }

            return true;
        };

        // 一括更新か単発更新かを判定
        // 1) 一括: colors = ['primary' => 'bg-emerald-600', ...]
        $bulk = $inputs->colors ?? null;

        // 2) 単発(新API): token + value
        $token = $inputs->token ?? null;
        $value = $inputs->value ?? null;

        // 3) 単発(旧API後方互換): tenant_color は primary として扱う
        if (! $bulk && ! $token && ! $value && isset($inputs->tenant_color)) {
            $token = 'primary';
            $value = $inputs->tenant_color;
        }

        // 何も来ていなければエラー
        if (! $bulk && (! $token || ! $value)) {
            throw ValidationException::withMessages([
                'color' => '更新内容が見つかりません。（colors配列、または token+value を指定してください）',
            ]);
        }

        // 反映処理（JSON + TenantContext）
        $apply = function (string $tk, string $val) use (&$settings, $map, $isValid) {
            if (! array_key_exists($tk, $map)) {
                // 未対応トークンは無視（要件に応じて ValidationException にしてもOK）
                return;
            }
            if (! $isValid($tk, $val)) {
                throw ValidationException::withMessages([
                    $tk => "不正な値です: {$val}",
                ]);
            }

            // JSON へ保存
            $jsonKey = $map[$tk]['json'];
            $settings[$jsonKey] = $val;

            // TenantContext へ即時反映
            $ctxKey = $map[$tk]['ctx'];
            TenantContext::set($ctxKey->value, $val);

            // 後方互換: primary は旧 'tenant_color' と 'BUTTON_COLOR' も更新
            if ($tk === 'primary') {
                $settings['tenant_color'] = $val; // 旧JSONキー互換
                TenantContext::set(TenantContextKey::BUTTON_COLOR->value, $val); // 旧コンテキスト互換
            }
        };

        // 一括 or 単発
        if (is_array($bulk)) {
            foreach ($bulk as $tk => $val) {
                if ($val === null || $val === '') {
                    continue;
                }
                $apply((string) $tk, (string) $val);
            }
        } else {
            $apply((string) $token, (string) $value);
        }

        // 保存
        $this->saveJson('settings.json', $settings, $tenantSettingPath, DISK::SETTING->value);
        Cache::forget("tenant:{$tenant_name}:settings");

        // Clear tenant cache
        Cache::forget($this->getTenantJsonCacheKey($tenant_name, $tenantSettingPath, 'settings.json'));
        $this->touchDirectory($tenantSettingPath, DISK::SETTING->value);
        ThemeCache::bump();

        // 最新を返す
        return $this->getJson('settings.json', $tenantSettingPath, DISK::SETTING->value);
    }

    /**
     * Get maintenance modal HTML and existing JSON config for a given tenant.
     */
    public function get_one_maitainence(MaitainenceInput $inputs, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->get_one_maitainence($inputs, $tenant_name);
    }

    /**
     * Update or save maintenance settings as JSON for the specified tenant.
     *
     * @param  Request  $request
     */
    public function update_one_maitainence(TenantRequest $request, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->update_one_maitainence($request, $tenant_name);
    }

    /**
     * Get One template as JSON for the specified tenant.
     */
    public function get_one_template(TenantInput $input, $tenant_name, $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->get_one_template($input, $tenant_name, $id);
    }

    /**
     * Get All template as JSON for the specified tenant.
     */
    public function get_all_template(TenantInput $input, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->get_all_template($input, $tenant_name);
    }

    /**
     * Create A template as JSON for the specified tenant.
     */
    public function create_template(TenantInput $input, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->create_template($input, $tenant_name);
    }

    /**
     * Get One template as JSON for the specified tenant.
     */
    public function delete_template(TenantInput $input, $tenant_name, $template_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->delete_template($input, $tenant_name, $template_id);
    }

    public function set_template_by_category(TenantInput $input, string $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->set_template_by_category($input, $tenant_name);
    }

    public function get_template_by_category(TenantInput $input, string $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->get_template_by_category($input, $tenant_name);
    }

    public function update_formulas(TenantInput $input, string $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->update_formulas($input, $tenant_name);
    }

    public function set_order_status(TenantInput $input, string $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        // -----------------------------
        // Helpers
        // -----------------------------
        $filterTableList = static function (?array $customIndexes, array $allTable) {
            if ($customIndexes === null) {
                return null; // do not touch
            }
            $indexes = array_map('intval', $customIndexes);
            $out = [];
            foreach ($indexes as $idx) {
                if (isset($allTable[$idx])) {
                    $item = $allTable[$idx];
                    $item['id'] = $idx;
                    $out[] = $item;
                }
            }

            return $out; // can be empty => clear
        };

        // -----------------------------
        // ORDER SETTINGS
        // -----------------------------
        $tenantSettingPathOrder = $tenant_name.'/settings/order';
        $order_status = $this->getJson('order_status.json', $tenantSettingPathOrder, DISK::SETTING->value) ?: [];
        // Never persist product list prefs in order_status.json (see get_order_status merge).
        unset($order_status['product_table_list_defined']);

        if ($input->invoice_template !== null) {
            $order_status['invoice_template_id'] = (int) $input->invoice_template;
        }
        if ($input->order_table_list !== null && ! empty($input->order_table_list)) {
            $order_status['order_table_list_defined'] = $filterTableList($input->order_table_list, Order::allTableList());
        }

        if ($input->order_product_table_list !== null && ! empty($input->order_product_table_list)) {
            $order_status['order_product_table_list_defined'] = $filterTableList(
                $input->order_product_table_list,
                Order::getAllProductTable(),
            );
        }

        $this->saveJson('order_status.json', $order_status, $tenantSettingPathOrder, DISK::SETTING->value);

        // -----------------------------
        // PRODUCT SETTINGS
        // -----------------------------
        $tenantSettingPathProduct = $tenant_name.'/settings/product';
        $product_status = $this->getJson('product_status.json', $tenantSettingPathProduct, DISK::SETTING->value) ?: [];

        if ($input->product_table_list !== null) {
            // Must match indices from Product::allTableList() in TenantJson::get_order_status (商品リスト列 UI).
            $product_status['product_table_list_defined'] = $filterTableList(
                $input->product_table_list,
                Product::allTableList(),
            );
            $this->saveJson('product_status.json', $product_status, $tenantSettingPathProduct, DISK::SETTING->value);
            $this->touchDirectory($tenantSettingPathProduct, DISK::SETTING->value);
        }

        // Clear tenant cache
        Cache::forget($this->getTenantJsonCacheKey($tenant_name, $tenantSettingPathOrder, 'order_status.json'));
        Cache::forget($this->getTenantJsonCacheKey($tenant_name, $tenant_name.'/settings/product', 'product_status.json'));
        $this->touchDirectory($tenantSettingPathOrder, DISK::SETTING->value);

        // Return merged payload so clients see product_table_list_defined from product_status.json.
        return $order_status + $product_status;
    }

    public function set_store_status(TenantInput $input, string $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        // -----------------------------
        // Helpers
        // -----------------------------
        $setInt = static function (&$arr, string $key, $val): void {
            if ($val !== null) {
                $arr[$key] = is_array($val) ? array_map('intval', $val) : (int) $val;
            }
        };

        $setRaw = static function (&$arr, string $key, $val): void {
            if ($val !== null) {
                $arr[$key] = $val;
            }
        };

        $filterTableList = static function (?array $customIndexes, array $allTable) {
            if ($customIndexes === null) {
                return null;
            }
            $indexes = array_map('intval', $customIndexes);
            $out = [];
            foreach ($indexes as $idx) {
                if (isset($allTable[$idx])) {
                    $out[$idx] = $allTable[$idx];
                }
            }

            return $out;
        };

        // -----------------------------
        // Load current settings (order)
        // -----------------------------
        $tenantSettingPathOrder = $tenant_name.'/settings/store';
        $order_status = $this->getJson('store_status.json', $tenantSettingPathOrder, DISK::SETTING->value) ?: [];

        // -----------------------------
        // Update simple scalar fields (IDs & counts)
        // Only when provided (non-null)
        // -----------------------------

        // -----------------------------
        // Filter and save table definitions (order)
        // -----------------------------
        if ($input->store_table_list !== null) {
            $filtered = $filterTableList($input->store_table_list, Store::allTableList());
            if ($filtered !== null) {
                $order_status['store_table_list_defined'] = $filtered;
            }
        }

        // Persist order settings
        $this->saveJson('store_status.json', $order_status, $tenantSettingPathOrder, DISK::SETTING->value);

        // Clear tenant cache
        Cache::forget($this->getTenantJsonCacheKey($tenant_name, $tenantSettingPathOrder, 'store_status.json'));
        $this->touchDirectory($tenantSettingPathOrder, DISK::SETTING->value);

        return $order_status;
    }

    public function set_expense_status(TenantInput $input, string $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        // -----------------------------
        // Helpers
        // -----------------------------
        $setInt = static function (&$arr, string $key, $val): void {
            if ($val !== null) {
                $arr[$key] = is_array($val) ? array_map('intval', $val) : (int) $val;
            }
        };

        $setRaw = static function (&$arr, string $key, $val): void {
            if ($val !== null) {
                $arr[$key] = $val;
            }
        };

        $filterTableList = static function (?array $customIndexes, array $allTable) {
            if ($customIndexes === null) {
                return null;
            }
            $indexes = array_map('intval', $customIndexes);
            $out = [];
            foreach ($indexes as $idx) {
                if (isset($allTable[$idx])) {
                    $out[$idx] = $allTable[$idx];
                }
            }

            return $out;
        };

        // -----------------------------
        // Load current settings (order)
        // -----------------------------
        $tenantSettingPathOrder = $tenant_name.'/settings/expense';
        $order_status = $this->getJson('expense_status.json', $tenantSettingPathOrder, DISK::SETTING->value) ?: [];

        // -----------------------------
        // Update simple scalar fields (IDs & counts)
        // Only when provided (non-null)
        // -----------------------------

        // -----------------------------
        // Filter and save table definitions (order)
        // -----------------------------
        if ($input->expense_table_list !== null) {
            $filtered = $filterTableList($input->expense_table_list, ExpensesOrder::allTableList());
            if ($filtered !== null) {
                $order_status['expense_table_list_defined'] = $filtered;
            }
        }
        if ($input->calculated_expense_table !== null) {
            $filtered = $filterTableList([$input->calculated_expense_table], ExpensesOrder::allTableList());

            if (! empty($filtered)) {
                // $filtered is like: [3 => ['label' => '合計価格', 'field' => 'total_cost', 'type' => 'currency']]
                // → pick the first value
                $colDef = reset($filtered); // or array_values($filtered)[0]

                // now $colDef is: ['label' => '合計価格', 'field' => 'total_cost', 'type' => 'currency']
                $field = $colDef['field'] ?? null;
                $isNumeric = false;
                if ($field !== null) {
                    $isNumeric = ExpensesOrder::isNumericFieldByDb($field);
                }
                if ($isNumeric) {
                    $colDef['id'] = $input->calculated_expense_table;
                    $order_status['calculated_expense_table'] = $colDef;
                } else {
                    return new Exception('経理集計商品発注定義計算するコラムのデータは数字でしてください。');
                }
            }
        }
        ExpenseCategoryCache::bump();
        // Persist order settings
        $this->saveJson('expense_status.json', $order_status, $tenantSettingPathOrder, DISK::SETTING->value);

        // Clear tenant cache
        Cache::forget($this->getTenantJsonCacheKey($tenant_name, $tenantSettingPathOrder, 'expense_status.json'));
        $this->touchDirectory($tenantSettingPathOrder, DISK::SETTING->value);

        return $order_status;
    }

    public function set_order_request_status(TenantInput $input, string $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        // -----------------------------
        // Helpers
        // -----------------------------
        $setInt = static function (&$arr, string $key, $val): void {
            if ($val !== null) {
                $arr[$key] = is_array($val) ? array_map('intval', $val) : (int) $val;
            }
        };
        $setRaw = static function (&$arr, string $key, $val): void {
            if ($val !== null) {
                $arr[$key] = $val;
            }
        };

        // -----------------------------
        // Load current settings (order)
        // -----------------------------
        $tenantSettingPathOrder = $tenant_name.'/settings/order';
        $order_status = $this->getJson('request_order_status.json', $tenantSettingPathOrder, DISK::SETTING->value) ?: [];

        // -----------------------------
        // Update simple scalar fields (IDs & counts)
        // Only when provided (non-null)
        // -----------------------------

        // Basics
        $setInt($order_status, 'request_start_status_id', $input->request_start_status_id);

        $setRaw($order_status, 'request_list_status_id', $input->request_list_status_id);

        if ($input->order_request_table_list !== null && ! empty($input->order_request_table_list)) {
            $filterTableList = static function (?array $customIndexes, array $allTable) {
                if ($customIndexes === null) {
                    return null; // do not touch
                }
                $indexes = array_map('intval', $customIndexes);
                $out = [];
                foreach ($indexes as $idx) {
                    if (isset($allTable[$idx])) {
                        $item = $allTable[$idx];
                        $item['id'] = $idx;
                        $out[] = $item;
                    }
                }

                return $out;
            };

            $order_status['order_request_table_list_defined'] = $filterTableList($input->order_request_table_list, DynamicFormMain::allTableList());
        }

        // Persist order settings
        // Persist order settings
        // Persist order settings
        // Persist order settings
        $this->saveJson('request_order_status.json', $order_status, $tenantSettingPathOrder, DISK::SETTING->value);

        // Clear tenant cache
        Cache::forget($this->getTenantJsonCacheKey($tenant_name, $tenantSettingPathOrder, 'request_order_status.json'));
        $this->touchDirectory($tenantSettingPathOrder, DISK::SETTING->value);

        return $order_status;
    }

    public function set_metrics_list(TenantInput $input, string $tenant_name, $metric_lists)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $tenantSettingPath = $tenant_name.'/settings/charts';
        if (empty($input->chart_name) || ! is_array($input->chart_name)) {
            $this->saveJson('metrics.json', [], $tenantSettingPath, DISK::SETTING->value);

            return [];
        }
        $metrics = $this->getJson('metrics.json', $tenantSettingPath, DISK::SETTING->value) ?: [];
        if (! is_null($input->chart_name) && is_array($input->chart_name)) {
            // chart_name に対応する keys を metric_lists から抽出

            $selected = collect($input->chart_name)
                ->map(function ($label) use ($metric_lists) {
                    $match = collect($metric_lists)->firstWhere('label', $label);

                    return $match ? $match : null;
                })
                ->filter()
                ->values()
                ->toArray();

            $metrics = $selected;
        }

        // Save back to file
        $this->saveJson('metrics.json', $metrics, $tenantSettingPath, DISK::SETTING->value);

        // Clear tenant cache
        Cache::forget($this->getTenantJsonCacheKey($tenant_name, $tenantSettingPath, 'metrics.json'));
        $this->touchDirectory($tenantSettingPath, DISK::SETTING->value);

        return $metrics;
    }

    public function get_selected_metrics($metric_lists): array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $tenant_name = TenantContext::get(TenantContextKey::TENANT_NAME->value);
        $tenantSettingPath = $tenant_name.'/settings/charts';

        $metrics = $this->getJson('metrics.json', $tenantSettingPath, DISK::SETTING->value);

        // 空 or 不正な形式なら、$chart_metrics の最初の2件を返す
        if (! is_array($metrics) || empty($metrics)) {
            return array_slice($metric_lists, 0, 2);
        }

        // Normalize each chart’s permission field
        return array_map(function ($chart) {
            if (isset($chart['permission'])) {
                $chart['permission'] = Permission::normalizeArray($chart['permission']);
            } else {
                $chart['permission'] = []; // safe fallback
            }

            return $chart;
        }, $metrics);
    }

    /**
     * Save or update an .htpasswd entry with the hashed password.
     *
     * @return string The raw password (useful for showing to admin)
     */
    public function saveOrUpdateHtpasswdEntry(string $domain, string $plainPassword): string
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        // Use crypt() with CRYPT_MD5 for Apache compatibility
        $hashedPassword = crypt($plainPassword, '$1$'.substr(md5($domain), 0, 8).'$');
        $entry = "{$domain}:{$hashedPassword}";

        $lines = [];

        $htpasswdFile = '.htpasswd';

        if (Storage::disk(DISK::BACKEND->value)->exists($htpasswdFile)) {
            $lines = explode(PHP_EOL, trim(Storage::disk(DISK::BACKEND->value)->get($htpasswdFile)));

            // Remove existing user entry
            $lines = array_filter($lines, fn ($line) => ! str_starts_with($line, "{$domain}:"));
        }

        $lines[] = $entry;

        Storage::disk(DISK::BACKEND->value)->put($htpasswdFile, implode(PHP_EOL, $lines).PHP_EOL);

        // Clear tenant cache (requires extracting tenant name from context or passed arg, likely current_tenant() if not available)
        // However, saveOrUpdateHtpasswdEntry is called from TenantJson with current_tenant()
        // We don't have $tenant_name arg here. But we can get it from TenantContext or argument?
        // The method signature is saveOrUpdateHtpasswdEntry(string $domain, string $plainPassword). $domain is usually tenant name.
        // Artisan::call('tenants:clear-cache', ['--tenant' => $domain]);
        // Note: .htpasswd usually isn't cached in TenantContext in a way that requires manual clearing unless used somewhere special.
        // Leaving it alone or handling if necessary.

        return $plainPassword;
    }

    public function getLoginHistory(TenantInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->getLoginHistory($inputs);
    }

    public function batch_logs(TenantInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->batch_logs($inputs);
    }

    public function batch_queue_logs(TenantInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->batch_queue_logs($inputs);
    }

    /**
     * Notification Pattern list
     * List with pagination + optional keyword
     */
    public function noti_pattern_index(TenantInput $input)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->noti_pattern_index($input);
    }

    /**
     * Create Notification Patterns
     */
    public function noti_pattern_store(TenantInput $input)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $res = $this->repository->noti_pattern_store($input);

        // Clear tenant cache
        // noti_pattern_store in repo uses TenantContext to get tenant name, valid.
        $tenant_name = TenantContext::get(TenantContextKey::TENANT_NAME->value);
        // Note: Notification patterns might not be cached in SetTenantCustomSettings individually?
        // Checking noti_pattern_index...
        // But if they are cached, we should clear.
        // Assuming they are NOT cached in the granular middleware cache unless proven otherwise.
        // Removing global clear.

        return $res;
    }

    /**
     * GET
     * Show one Notification Pattern (for edit)
     */
    public function noti_pattern_edit(TenantInput $input, $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->noti_pattern_edit($input, $id);
    }

    /**
     * Update a Notification Pattern
     */
    public function noti_pattern_update(TenantInput $input, $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $res = $this->repository->noti_pattern_update($input, $id);

        // $tenant_name = TenantContext::get(TenantContextKey::TENANT_NAME->value);
        // if ($tenant_name) {
        //    Artisan::call('tenants:clear-cache', ['--tenant' => $tenant_name]);
        // }

        return $res;
    }

    /**
     * Delete a Notification Pattern
     */
    public function noti_pattern_delete(TenantInput $input, $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $res = $this->repository->noti_pattern_delete($input, $id);

        // $tenant_name = TenantContext::get(TenantContextKey::TENANT_NAME->value);
        // if ($tenant_name) {
        //    Artisan::call('tenants:clear-cache', ['--tenant' => $tenant_name]);
        // }

        return $res;
    }

    public function get_rental_settings(string $tenant_name): array
    {
        return $this->repository->get_rental_settings($tenant_name);
    }

    public function set_rental_settings(TenantInput $inputs, string $tenant_name): bool
    {
        return $this->repository->set_rental_settings($inputs, $tenant_name);
    }
}
