<?php

namespace App\Http\Controllers\Tenant\Back;

use App\Enums\DISK;
use App\Enums\Permission;
use App\Enums\TenantContextKey;
use App\Http\Controllers\Controller;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\StoreAreaInput;
use App\Http\Inputs\StoreInput;
use App\Http\Services\Tenant\Back\Json\CategoryService;
use App\Http\Services\Tenant\Back\Json\ExpenseCategoryService;
use App\Http\Services\Tenant\Back\Json\ExpenseService;
use App\Http\Services\Tenant\Back\Json\StoreAreaService;
use App\Http\Services\Tenant\Back\Json\StoreService;
use App\Http\Services\Tenant\Back\Json\WidgetService;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\ExpensesOrder;
use Exception;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\Response;

/**
 * Class HomeController
 *
 * Handles the tenant backend dashboard logic, particularly inventory overview.
 */
class ExpenseController extends Controller
{
    use UtalityTraits;

    private WidgetService $widgetService;

    private CategoryService $categoryService;

    private ExpenseCategoryService $expenseCategoryService;

    private StoreService $storeService;

    private StoreAreaService $storeAreaService;

    private ExpenseService $expenseService;

    public function __construct(
        WidgetService $widgetService,
        CategoryService $categoryService,
        ExpenseCategoryService $expenseCategoryService,
        StoreService $storeService,
        StoreAreaService $storeAreaService,
        ExpenseService $expenseService,
    ) {
        $this->widgetService = $widgetService;
        $this->categoryService = $categoryService;
        $this->expenseCategoryService = $expenseCategoryService;
        $this->storeService = $storeService;
        $this->storeAreaService = $storeAreaService;
        $this->expenseService = $expenseService;
    }

    /**
     * Display the tenant home dashboard with low inventory products.
     *
     * @return View
     */
    public function index(Request $request)
    {
        try {
            if (! has_any_permission([Permission::VIEW_EXPENSE_SUMMARY])) {
                abort(Response::HTTP_UNAUTHORIZED);
            }
            // ✅ normalize + exception-safe

            $storeInputs = StoreInput::fromArray(['per_page' => 'all']);
            $stores = $this->storeService->index($storeInputs);
            $store_groups = $this->storeService->group_index($storeInputs);

            $areaInputs = StoreAreaInput::fromArray(['per_page' => 'all']);
            $store_areas = $this->storeAreaService->index($areaInputs);

            // Filter search conditions based on user's default stores
            $userStoreIds = current_user()->stores()->pluck('store_store_id')->toArray();
            if (! empty($userStoreIds)) {
                $stores = $stores->whereIn('store_id', $userStoreIds);

                $filteredGroupIds = $stores->pluck('store_group_store_group_id')->filter()->unique()->toArray();
                $store_groups = $store_groups->whereIn('store_group_id', $filteredGroupIds);

                $filteredAreaIds = $stores->pluck('store_area_store_area_id')->filter()->unique()->toArray();
                $store_areas = $store_areas->whereIn('store_area_id', $filteredAreaIds);
            }

            $tenantSettingPath = current_tenant().'/settings';
            // Load visibility JSON
            $visibility = $this->getJson('visibility.json', $tenantSettingPath, DISK::SETTING->value);
            $visibility_items = $visibility['third_party_order'] ?? [];

            $table_cols = TenantContext::get(TenantContextKey::EXPENSE_TABLE_LIST->value, ExpensesOrder::allTableList());
            if (empty($table_cols)) {
                $table_cols = ExpensesOrder::allTableList();
            }
            // Filter and update labels
            foreach ($table_cols as $key => $col) {
                $field = (string) ($col['field'] ?? '');
                if ($field === '') {
                    continue;
                }

                // ==========================================
                // 1) Header tenant define: tenantDefine.item_#
                // ==========================================
                if (preg_match('/tenantDefine\.item_(\d{1,3})\b/', $field, $m)) {
                    $no = (int) $m[1];

                    if (
                        empty($visibility_items) ||
                        (array_key_exists("item_{$no}", $visibility_items) && $visibility_items["item_{$no}"] === false)
                    ) {
                        unset($table_cols[$key]);

                        continue;
                    }

                    // ✅ label translation key for expense header items
                    $table_cols[$key]['label'] = tenant_trans("lang.third_party_order.item_{$no}");

                    continue;
                }

                // ==========================================
                // 2) Line "defined" items: defined.item_#
                //    (ex: expense.products -> valueKey = defined.item_#)
                // ==========================================
                if (preg_match('/\bdefined\.item_(\d{1,3})\b/', $field, $m)) {
                    $no = (int) $m[1];

                    if (
                        empty($visibility_items) ||
                        (array_key_exists("item_{$no}", $visibility_items) && $visibility_items["item_{$no}"] === false)
                    ) {
                        unset($table_cols[$key]);

                        continue;
                    }

                    $table_cols[$key]['label'] = tenant_trans("lang.third_party_order.product_defined.item_{$no}");

                    continue;
                }

                // ==========================================
                // 3) Customized items (your tables often expose just "item_#" somewhere)
                //    We only apply when the column label indicates customized define
                // ==========================================
                $label = (string) ($col['label'] ?? '');
                if (str_contains($label, '経費商品カスタマイズ定義') && preg_match('/item_(\d{1,3})\b/', $field, $m)) {
                    $no = (int) $m[1];

                    if (
                        empty($visibility_items) ||
                        (array_key_exists("item_{$no}", $visibility_items) && $visibility_items["item_{$no}"] === false)
                    ) {
                        unset($table_cols[$key]);

                        continue;
                    }

                    $table_cols[$key]['label'] = tenant_trans("lang.third_party_order.product_customized.item_{$no}");

                    continue;
                }
            }
            $table_actions = [];
            // (optional) reindex
            $table_cols = array_values($table_cols);
            // ===== Product table columns (EXPENSE) =====
            $product_table_cols = TenantContext::get(
                TenantContextKey::EXPENSE_PRODUCT_TABLE_LIST->value, // ✅ change key
                ExpensesOrder::getAllExpenseProductTable(), // ✅ change source
            );

            if (empty($product_table_cols)) {
                $product_table_cols = ExpensesOrder::getAllExpenseProductTable();
            }

            // Visibility maps (rename buckets to match your UI config)
            $visibility_products = $visibility['expense_product'] ?? []; // defined.item_n (line)
            $visibility_items = $visibility['product'] ?? []; // product.tenant_define.item_n (master)
            $visibility_products_customized = $visibility['expense_product_customized'] ?? []; // customized item_n (line)

            foreach ($product_table_cols as $key => $col) {
                // -----------------------------
                // 1) product.tenant_define.item_xx  → uses $visibility_items
                // -----------------------------
                $field = (string) ($col['field'] ?? '');
                if (preg_match('/^product\.tenant_define\.item_(\d+)$/', $field, $m)) {
                    $no = (int) $m[1];

                    if (
                        empty($visibility_items) ||
                        (isset($visibility_items["item_{$no}"]) && $visibility_items["item_{$no}"] === false)
                    ) {
                        unset($product_table_cols[$key]);

                        continue;
                    }

                    $product_table_cols[$key]['label'] = tenant_trans("lang.product.item_{$no}");

                    continue;
                }

                // Build path: "{field}.{valueKey}" for matching "expense.products.defined.item_n"
                $path = (string) ($col['field'] ?? '').'.'.(string) ($col['valueKey'] ?? '');

                // -----------------------------
                // 2) expense.products + defined.item_xx → uses $visibility_products
                //    field    = "expense.products"
                //    valueKey = "defined.item_87"
                // -----------------------------
                if (preg_match('/^expense\.products\.defined\.item_(\d+)$/', $path, $m)) {
                    $no = (int) $m[1];

                    if (
                        empty($visibility_products) ||
                        (isset($visibility_products["item_{$no}"]) && $visibility_products["item_{$no}"] === false)
                    ) {
                        unset($product_table_cols[$key]);

                        continue;
                    }

                    // ✅ expense line defined translation
                    $product_table_cols[$key]['label'] = tenant_trans("lang.expense_product.item_{$no}");

                    continue;
                }

                // -----------------------------
                // 3) expense.tenant_product_define + item_xx → uses $visibility_products_customized
                //    field    = "expense.tenant_product_define"
                //    valueKey = "item_6"
                // -----------------------------
                if (preg_match('/^expense\.tenant_product_define\.item_(\d+)$/', $path, $m)) {
                    $no = (int) $m[1];

                    if (
                        ! empty($visibility_products_customized) &&
                        isset($visibility_products_customized["item_{$no}"]) &&
                        $visibility_products_customized["item_{$no}"] === false
                    ) {
                        unset($product_table_cols[$key]);

                        continue;
                    }

                    // ✅ expense line customized translation
                    $product_table_cols[$key]['label'] = tenant_trans("lang.expense_product_customized.item_{$no}");

                    continue;
                }
            }

            $product_table_cols = array_values($product_table_cols);
            // ===== Theme tokens =====
            $theme = include resource_path('views/tenant/Back/layouts/theme_vars.php');

            $btnBaseSm =
              $theme['btn_base_sm'] ??
              'inline-flex items-center rounded-md px-3 py-1.5 text-sm font-medium focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2';
            $btnLinkMuted = trim(
                ($theme['btn_link_muted'] ?? 'border border-transparent text-gray-800 hover:underline').' '.$btnBaseSm,
            );
            $tHull = $theme['color'] ?? 'emerald';
            $btnOutlineSuccess = trim(
                ($theme['btnSuccessOutline'] ?? $theme['btnPrimaryOutline'] ??
                    "border-2 border-{$tHull}-600 text-{$tHull}-700 bg-transparent hover:bg-{$tHull}-50").
                    ' '.
                    $btnBaseSm,
            );
            $dHull = $theme['danger']['color'] ?? 'rose';
            $btnOutlineDanger = ($theme['btnDangerOutline'] ??
                "border border-{$dHull}-500 text-{$dHull}-600 hover:bg-{$dHull}-50 {$btnBaseSm}").' px-4 py-2';

            $wHull = $theme['warning']['color'] ?? 'amber';
            $btnOutlineWarning = ($theme['btnWarningOutline'] ??
                "border border-{$wHull}-500 text-{$wHull}-600 hover:bg-{$wHull}-50 {$btnBaseSm}").' px-4 py-2';
            $btnOutlineNeutral = trim(
                ($theme['btn_outline_neutral'] ?? 'border border-transparent border-gray-300 text-gray-700 hover:bg-gray-50').
                  ' '.
                  $btnBaseSm,
            );
            $isSuperRole = has_any_permission([Permission::ADMIN, Permission::SUPPLIER]);
            // showIf expression builder: if super → always true; else call the JS rule
            $ruleExpr = fn (?string $rule) => $isSuperRole ? 'true' : ($rule ? "{$rule}(record)" : 'true');
            $ruleExpr = fn (?string $rule) => "{$rule}(record)";
            $table_actions = [];
            // if (has_any_permission([Permission::VIEW_EXPENSE_SUMMARY])) {
            //   $table_actions = [
            //     ['class' => $btnLinkMuted, 'icon' => 'fa fa-eye', 'label' => '詳細', 'onClick' => '() => openDetail(record)'],
            //   ];
            // }
            if (has_any_permission([Permission::DELETE_IMPORTED_EXPENSE_DATA])) {
                $table_actions[] = [
                    'class' => $btnOutlineDanger,
                    'icon' => 'fa-solid fa-trash-can',
                    'label' => '削除',
                    'onClick' => '() => removeRecord(record)',
                    'showIf' => $ruleExpr('deleteBtnVisible'),
                ];
            }
            // ====== サマリータブを権限で制御 ======
            $summaryTabs = [];

            if (has_any_permission([Permission::VIEW_EXPENSE_SUMMARY_GRAPH_CATEGORY])) {
                $summaryTabs[] = [
                    'key' => 'main_category',
                    'label' => 'メインカテゴリ',
                ];
                $summaryTabs[] = [
                    'key' => 'parent_category',
                    'label' => '親カテゴリ',
                ];
                $summaryTabs[] = [
                    'key' => 'category',
                    'label' => 'カテゴリ',
                ];
            }

            if (has_any_permission([Permission::VIEW_EXPENSE_SUMMARY_GRAPH_SHOP])) {
                $summaryTabs[] = [
                    'key' => 'store',
                    'label' => tenant_trans('lang.amount_by_store'),
                ];
            }

            if (has_any_permission([Permission::VIEW_EXPENSE_SUMMARY_GRAPH_SHOP_AREA])) {
                $summaryTabs[] = [
                    'key' => 'area',
                    'label' => tenant_trans('lang.amount_by_area'),
                ];
            }
            // Calculate default accounting month based on cutoff day
            $cutoffDay = (int) (TenantContext::get(TenantContextKey::DASHBOARD_CUT_OFF_DAY->value) ?? 20);
            $today = now();
            $referenceMonth = $today->day >= $cutoffDay ? $today->copy()->addMonth() : $today;
            $defaultAccountingMonth = $referenceMonth->format('Y-m');

            $header_js_variables = [
                'productColumns' => $product_table_cols,
                'table_cols' => $table_cols,
                'defaultAccountingMonth' => $defaultAccountingMonth,
                'cutoffDay' => $cutoffDay,
            ];

            return view(
                'tenant.Back.expense.index',
                compact(
                    'header_js_variables',
                    'stores',
                    'store_groups',
                    'store_areas',
                    'table_cols',
                    'table_actions',
                    'summaryTabs',
                    'product_table_cols',
                ),
            );
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * @param  mixed  $result
     *
     * @throws Exception
     */
    private function normalizeToCollection($result): Collection
    {
        if ($result instanceof Exception) {
            log_message($result);
            // keep your existing error behavior, or wrap to your API error format
            throw $result;
        }

        if ($result instanceof LengthAwarePaginator) {
            return $result->getCollection();
        }

        if ($result instanceof Collection) {
            return $result;
        }

        // array / stdClass / whatever → just wrap
        return collect($result);
    }

    public function product_expenses(Request $request)
    {
        if (! has_any_permission([Permission::VIEW_PRODUCT_DELIVERED_EXPENSE])) {
            abort(Response::HTTP_UNAUTHORIZED);
        }
        $table_cols = [
            ['label' => tenant_trans('lang.product_id'), 'field' => 'product_product_id'],
            ['label' => tenant_trans('lang.product_name'), 'field' => 'product_name'],
            ['label' => tenant_trans('lang.category'), 'field' => 'category_name_1'],
            ['label' => tenant_trans('lang.supplier'), 'field' => 'supplier_name'],
            ['label' => tenant_trans('lang.quantity'), 'field' => 'quantity', 'empty' => '0'],
            ['label' => tenant_trans('lang.lots'), 'field' => 'lots', 'empty' => '0'],
            ['label' => tenant_trans('lang.amount'), 'field' => 'accounted_total_price', 'type' => 'currency', 'empty' => '0'],
            ['label' => tenant_trans('lang.tax'), 'field' => 'tax_amount', 'type' => 'currency', 'empty' => '0'],
            ['label' => tenant_trans('lang.total'), 'field' => 'total_with_tax', 'type' => 'currency', 'empty' => '0'],
        ];
        $header_js_variables = [
            'table_cols' => $table_cols,
        ];

        return view('tenant.Back.expense.supplier_index', compact('header_js_variables', 'table_cols'));
    }
}
