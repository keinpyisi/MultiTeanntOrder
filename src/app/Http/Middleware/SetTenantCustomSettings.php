<?php

namespace App\Http\Middleware;

use App\Enums\ACCESS;
use App\Enums\DISK;
use App\Enums\Permission;
use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\ExpensesOrder;
use App\Models\Tenant\Back\Product;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class SetTenantCustomSettings
{
    use UtalityTraits;

    // ✅ cache TTLs (tune freely)
    private int $ttlSettingsSeconds = 15552000; // 6 months

    private int $ttlPermissionsSeconds = 60; // 1 min (depends on your permission changes)

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $path = $request->path();
        $segments = explode('/', $path);

        if (count($segments) >= 2 && $segments[0] === ACCESS::BACKEND->value) {
            $tenant_name = $segments[1];
            $this->setBackendTenantConfig($request, $tenant_name);
        } elseif (count($segments) >= 2 && $segments[0] === ACCESS::FRONTEND->value) {
            $tenant_name = $segments[1];
            $this->setFrontendTenantConfig($request, $tenant_name);
        } elseif (count($segments) >= 3 && $segments[1] === ACCESS::BACKEND->value) {
            $tenant_name = $segments[2];
            $this->setBackendTenantConfig($request, $tenant_name);
        } elseif (count($segments) >= 3 && $segments[1] === ACCESS::FRONTEND->value) {
            $tenant_name = $segments[2];
            $this->setFrontendTenantConfig($request, $tenant_name);
        }

        /**
         * ❌ DO NOT do this in middleware:
         * new Product();
         * new ExpensesOrder();
         *
         * If you need model boot methods, they run automatically when the model is used.
         * Instantiating models here adds overhead to every request.
         */

        return $next($request);
    }

    /**
     * Cache wrapper around getJson()
     * - tenant scoped
     * - folder + file scoped
     * - always returns array
     */
    private function getJsonCached(string $tenant, string $folder, string $file, ?int $ttlSeconds = null): array
    {
        // Use the trait's robust cached reader (auto-invalidates via mtime)
        return $this->getJsonCachedData($file, $folder, DISK::SETTING->value, $ttlSeconds ?? $this->ttlSettingsSeconds, $tenant) ?? [];
    }

    /**
     * Cache permissions snapshot per user+tenant (permission checks can be expensive)
     */
    private function getPermissionsCached(string $tenant): array
    {
        $userId = auth('tenants')->id() ?? (auth()->id() ?? 0);
        $key = "tenant:{$tenant}:user:{$userId}:permissions:v1";

        return Cache::remember($key, $this->ttlPermissionsSeconds, function () {
            // Note: has_any_permission() likely hits DB/Spatie cache; this reduces repeated calls.
            return collect(Permission::cases())->mapWithKeys(fn ($p) => [$p->name => has_any_permission([$p->value])])->all();
        });
    }

    private function setBackendTenantConfig($request, $tenant_name)
    {
        // ------------------------------------------------------------
        // order settings
        // ------------------------------------------------------------
        $tenantSettingPath = $tenant_name.'/settings/order';

        $category_layout = $this->getJsonCached($tenant_name, $tenantSettingPath, 'category_layout.json');
        TenantContext::set(TenantContextKey::CATEGORY_LAYOUT->value, $category_layout);
        $request->merge([TenantContextKey::CATEGORY_LAYOUT->value => $category_layout]);

        $order_status = $this->getJsonCached($tenant_name, $tenantSettingPath, 'order_status.json');
        if (! empty($order_status['invoice_template_id'])) {
            TenantContext::set(TenantContextKey::INVOICE_LAYOUT->value, $order_status['invoice_template_id']);
        }

        if (! empty($order_status['order_table_list_defined'])) {
            $order_status['order_table_list_defined'] = array_values($order_status['order_table_list_defined']);
            TenantContext::set(TenantContextKey::ORDER_TABLE_LIST->value, $order_status['order_table_list_defined']);
        }

        if (! empty($order_status['order_product_table_list_defined'])) {
            $order_status['order_product_table_list_defined'] = array_values(
                $order_status['order_product_table_list_defined'],
            );
            TenantContext::set(
                TenantContextKey::ORDER_PRODUCT_TABLE_LIST->value,
                $order_status['order_product_table_list_defined'],
            );
        }
        // dd($order_status['order_product_table_list_defined']);

        $request_order_status = $this->getJsonCached($tenant_name, $tenantSettingPath, 'request_order_status.json');
        if (! empty($request_order_status['request_start_status_id'])) {
            TenantContext::set(
                TenantContextKey::ORDER_REQUEST_STATUS_START->value,
                $request_order_status['request_start_status_id'],
            );
        }
        if (! empty($request_order_status['request_list_status_id'])) {
            TenantContext::set(
                TenantContextKey::ORDER_REQUEST_LIST_STATUS->value,
                $request_order_status['request_list_status_id'],
            );
        }
        if (! empty($request_order_status['order_request_table_list_defined'])) {
            $request_order_status['order_request_table_list_defined'] = array_values(
                $request_order_status['order_request_table_list_defined']
            );
            TenantContext::set(
                TenantContextKey::ORDER_REQUEST_TABLE_LIST->value,
                $request_order_status['order_request_table_list_defined'],
            );
        }

        $order_settings = $this->getJsonCached($tenant_name, $tenantSettingPath, 'order_settings.json');

        if (isset($order_settings['supplier_delivery_slip'])) {
            TenantContext::set(TenantContextKey::SUPPLIER_DELIVERY_SLIP->value, $order_settings['supplier_delivery_slip']);
        }
        if (isset($order_settings['supplier_delivery_service'])) {
            TenantContext::set(
                TenantContextKey::SUPPLIER_DELIVERY_SERVICE->value,
                $order_settings['supplier_delivery_service'],
            );
        }
        if (isset($order_settings['supplier_delivery_time'])) {
            TenantContext::set(TenantContextKey::SUPPLIER_DELIVERY_TIME->value, $order_settings['supplier_delivery_time']);
        }

        if (isset($order_settings['hq_delivery_slip'])) {
            TenantContext::set(TenantContextKey::HQ_DELIVERY_SLIP->value, $order_settings['hq_delivery_slip']);
        }
        if (isset($order_settings['hq_delivery_service'])) {
            TenantContext::set(TenantContextKey::HQ_DELIVERY_SERVICE->value, $order_settings['hq_delivery_service']);
        }
        if (isset($order_settings['hq_delivery_time'])) {
            TenantContext::set(TenantContextKey::HQ_DELIVERY_TIME->value, $order_settings['hq_delivery_time']);
        }
        if (isset($order_settings['default_sidebar_open'])) {
            TenantContext::set(
                TenantContextKey::DEFAULT_SIDEBAR_OPEN->value,
                $order_settings['default_sidebar_open']
            );
        }

        if (isset($order_settings['use_inventory_management'])) {
            TenantContext::set(
                TenantContextKey::USE_INVENTORY_MANAGEMENT->value,
                (bool) ($order_settings['use_inventory_management'] ?? true)
            );
        }

        TenantContext::set(
            TenantContextKey::ORDER_PRICE_POLICY->value,
            $order_settings['order_price_policy'] ?? 'fixed_at_cart'
        );

        TenantContext::set(
            TenantContextKey::ORDER_DATA_REGISTER_END_DATE->value,
            isset($order_settings['data_register_end_days']) ? (int) $order_settings['data_register_end_days'] : 7,
        );
        TenantContext::set(
            TenantContextKey::ORDER_FINAL_APPROVAL_DATE->value,
            isset($order_settings['final_approval_days']) ? (int) $order_settings['final_approval_days'] : 14,
        );

        $rental_json = $this->getJsonCached($tenant_name, $tenantSettingPath, 'rental_settings.json');
        TenantContext::set(TenantContextKey::RENTAL_SETTINGS->value, $rental_json);

        // ------------------------------------------------------------
        // common settings folder
        // ------------------------------------------------------------
        $tenantSettingPath = $tenant_name.'/settings';

        // ------------------------------------------------------------
        // GTM & Firebase settings
        // ------------------------------------------------------------
        $gtm = $this->getJsonCached($tenant_name, $tenantSettingPath, 'gtm.json');
        $request->merge(['gtm' => $gtm]);
        TenantContext::set(TenantContextKey::GTM->value, $gtm);

        $firebase = $this->getJsonCached($tenant_name, $tenantSettingPath, 'firebase.json');
        $request->merge(['firebase' => $firebase]);
        TenantContext::set(TenantContextKey::FIREBASE->value, $firebase);

        $visibility = $this->getJsonCached($tenant_name, $tenantSettingPath, 'visibility.json');
        $request->merge(['visibility' => $visibility]);

        $zoom_api = $this->getJsonCached($tenant_name, $tenantSettingPath, 'zooms.json');
        if (! empty($zoom_api)) {
            $request->merge(['zoom_active' => $zoom_api['zoom_active'] ?? false]);
            TenantContext::set(TenantContextKey::ZOOM_AUTH_TOGGLE->value, $zoom_api['zoom_active'] ?? false);
        }

        $teams_api = $this->getJsonCached($tenant_name, $tenantSettingPath, 'teams_automate.json');
        if (! empty($teams_api)) {
            $request->merge(['teams_active' => $teams_api['teams_active'] ?? false]);
            TenantContext::set(TenantContextKey::TEAMS_AUTH_TOGGLE->value, $teams_api['teams_active'] ?? false);
        }

        $noti_api = $this->getJsonCached($tenant_name, $tenantSettingPath, 'settings.json');

        if (array_key_exists('notifications_active', $noti_api)) {
            $request->merge(['noti_api' => (bool) $noti_api['notifications_active']]);
            TenantContext::set(TenantContextKey::NOTI_AUTH_TOGGLE->value, (bool) $noti_api['notifications_active']);
        } else {
            $request->merge(['noti_api' => true]);
            TenantContext::set(TenantContextKey::NOTI_AUTH_TOGGLE->value, true);
        }

        if (array_key_exists('email_active', $noti_api)) {
            $request->merge(['email_active' => (bool) $noti_api['email_active']]);
            TenantContext::set(TenantContextKey::EMAIL_AUTH_TOGGLE->value, (bool) $noti_api['email_active']);
        } else {
            $request->merge(['email_active' => false]);
            TenantContext::set(TenantContextKey::EMAIL_AUTH_TOGGLE->value, false);
        }

        // ------------------------------------------------------------
        // cart settings
        // ------------------------------------------------------------
        $tenantSettingPath = $tenant_name.'/settings/cart';

        $cart_calculations = $this->getJsonCached($tenant_name, $tenantSettingPath, 'cart_calculations.json');
        TenantContext::set(TenantContextKey::CART_CALCULATIONS->value, $cart_calculations);
        $request->merge([TenantContextKey::CART_CALCULATIONS->value => $cart_calculations]);

        // ------------------------------------------------------------
        // permissions (cached)
        // ------------------------------------------------------------
        $request->merge(['UserPermissions' => $this->getPermissionsCached($tenant_name)]);

        // ------------------------------------------------------------
        // product settings
        // ------------------------------------------------------------
        $tenantSettingPath = $tenant_name.'/settings/product';

        $product_status = $this->getJsonCached($tenant_name, $tenantSettingPath, 'product_status.json');
        if (! empty($product_status['product_table_list_defined'])) {
            $product_status['product_table_list_defined'] = array_values($product_status['product_table_list_defined']);
            TenantContext::set(TenantContextKey::PRODUCT_TABLE_LIST->value, $product_status['product_table_list_defined']);
        }

        $productData = $this->getJsonCached($tenant_name, $tenantSettingPath, 'product_import.json');
        if (! empty($productData['pattern_name'])) {
            TenantContext::set(TenantContextKey::PRODUCT_IMPORT_SETTINGS->value, $productData['pattern_name']);
        }

        $productExportData = $this->getJsonCached($tenant_name, $tenantSettingPath, 'product_export.json');
        if (! empty($productExportData['pattern_name'])) {
            TenantContext::set(TenantContextKey::PRODUCT_EXPORT_SETTINGS->value, $productExportData['pattern_name']);
        }

        // ------------------------------------------------------------
        // default tax (settings.json already cached above)
        // ------------------------------------------------------------
        $tenantSettingPath = $tenant_name.'/settings';
        $settings = $this->getJsonCached($tenant_name, $tenantSettingPath, 'settings.json');

        // Use default_tax if available, fallback to tax (legacy), then to default
        if (! empty($settings['default_tax'])) {
            TenantContext::set(TenantContextKey::DEFAULT_TAX->value, $settings['default_tax']);
        } elseif (! empty($settings['tax'])) {
            // Legacy: convert old tax format to new format with defaults
            $legacyTax = $settings['tax'];
            TenantContext::set(TenantContextKey::DEFAULT_TAX->value, [
                'tax_id' => $legacyTax['tax_id'] ?? 0,
                'tax_name' => $legacyTax['tax_name'] ?? 'default',
                'tax_percentage' => $legacyTax['tax_percentage'] ?? 10,
                'tax_type' => 'exclusive', // default for legacy
                'rounding_mode' => 'round', // default for legacy
                'rounding_unit' => 1, // default for legacy
                'apply_scope' => 'total', // default for legacy
                'updated_at' => $legacyTax['updated_at'] ?? Carbon::now()->format('Y-m-d H:i:s'),
            ]);
        } else {
            // Full default with all fields
            TenantContext::set(TenantContextKey::DEFAULT_TAX->value, [
                'tax_id' => 0,
                'tax_name' => 'default',
                'tax_percentage' => 10,
                'tax_type' => 'exclusive',
                'rounding_mode' => 'round',
                'rounding_unit' => 1,
                'apply_scope' => 'total',
                'updated_at' => Carbon::now()->format('Y-m-d H:i:s'),
            ]);
        }

        if (! empty($settings['dashboard_cut_off_day'])) {
            TenantContext::set(TenantContextKey::DASHBOARD_CUT_OFF_DAY->value, $settings['dashboard_cut_off_day']);
        }
        $tenantSettingPath = $tenant_name.'/settings';

        // ---- Load cached JSON ----
        $settings = $this->getJsonCached($tenant_name, $tenantSettingPath, 'settings.json') ?? [];

        // ---- Token → JSON → TenantContext mapping ----
        $map = [
            'primary' => ['json' => 'brand_primary', 'ctx' => TenantContextKey::BRAND_PRIMARY],
            'accent' => ['json' => 'brand_accent', 'ctx' => TenantContextKey::BRAND_ACCENT],
            'success' => ['json' => 'status_success', 'ctx' => TenantContextKey::STATUS_SUCCESS],
            'warning' => ['json' => 'status_warning', 'ctx' => TenantContextKey::STATUS_WARNING],
            'danger' => ['json' => 'status_danger', 'ctx' => TenantContextKey::STATUS_DANGER],
            'info' => ['json' => 'status_info', 'ctx' => TenantContextKey::STATUS_INFO],
            'surface' => ['json' => 'ui_surface_base', 'ctx' => TenantContextKey::UI_SURFACE_BASE],
            'header' => ['json' => 'ui_header_bg', 'ctx' => TenantContextKey::UI_HEADER_BG],
        ];

        // ---- Apply mapped settings ----
        foreach ($map as $token => $cfg) {
            $value = $settings[$cfg['json']] ?? null;

            if (! empty($value)) {
                TenantContext::set($cfg['ctx']->value, $value);
            }
        }

        // ------------------------------------------------------------
        // expense settings
        // ------------------------------------------------------------
        $tenantSettingPath = $tenant_name.'/settings/expense';

        $expense_status = $this->getJsonCached($tenant_name, $tenantSettingPath, 'expense_status.json');
        if (! empty($expense_status['expense_table_list_defined'])) {
            TenantContext::set(TenantContextKey::EXPENSE_TABLE_LIST->value, $expense_status['expense_table_list_defined']);
        }
        if (! empty($expense_status['calculated_expense_table'])) {
            TenantContext::set(
                TenantContextKey::CALCULATED_EXPENSE_TABLE->value,
                $expense_status['calculated_expense_table']['field'] ?? 'total_cost',
            );
        }

        $expense_import = $this->getJsonCached($tenant_name, $tenantSettingPath, 'expense_import.json');
        if (! empty($expense_import['pattern_name'])) {
            TenantContext::set(TenantContextKey::EXPENSE_IMPORT_SETTINGS->value, $expense_import['pattern_name']);
        }
        $expense_export = $this->getJsonCached($tenant_name, $tenantSettingPath, 'expense_export.json');
        if (! empty($expense_export['pattern_name'])) {
            TenantContext::set(TenantContextKey::EXPENSE_EXPORT_SETTINGS->value, $expense_export['pattern_name']);
        }

        // ------------------------------------------------------------
        // store settings
        // ------------------------------------------------------------
        $tenantSettingPath = $tenant_name.'/settings/store';

        $store_status = $this->getJsonCached($tenant_name, $tenantSettingPath, 'store_status.json');
        if (! empty($store_status['store_table_list_defined'])) {
            $store_status['store_table_list_defined'] = array_values($store_status['store_table_list_defined']);
            TenantContext::set(TenantContextKey::STORE_TABLE_LIST->value, $store_status['store_table_list_defined']);
        }

        $tenantSettingPath = $tenant_name.'/settings/order';
        // Use a distinct JSON file for Expert patterns
        $orderData = $this->getJsonCached($tenant_name, $tenantSettingPath, 'order_expert.json');
        $order_export_pattern = $orderData['pattern_name'] ?? 'common_1';
        TenantContext::set(TenantContextKey::ORDER_EXPORT_LIST->value, $order_export_pattern);
    }

    private function setFrontendTenantConfig($request, $tenant_name)
    {
        // TODO: implement (and use getJsonCached() when you add json reads)
    }
}
