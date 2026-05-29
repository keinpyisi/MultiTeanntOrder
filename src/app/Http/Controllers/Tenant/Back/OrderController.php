<?php

namespace App\Http\Controllers\Tenant\Back;

use App\Enums\CategoryType;
use App\Enums\DISK;
use App\Enums\Permission;
use App\Enums\ProductStatusType;
use App\Enums\Tenant;
use App\Enums\TenantContextKey;
use App\Http\Controllers\Controller;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\CategoryInput;
use App\Http\Inputs\DeliveryInput;
use App\Http\Inputs\DeptInput;
use App\Http\Inputs\OrderInput;
use App\Http\Inputs\StatusInput;
use App\Http\Inputs\StoreInput;
use App\Http\Inputs\SupplierInput;
use App\Http\Inputs\WidgetInput;
use App\Http\Repositories\Tenant\Back\Json\TenantRepository;
use App\Http\Services\Tenant\Back\Json\CategoryService;
use App\Http\Services\Tenant\Back\Json\DeliveryService;
use App\Http\Services\Tenant\Back\Json\DeptService;
use App\Http\Services\Tenant\Back\Json\OrderService;
use App\Http\Services\Tenant\Back\Json\ProductMainCategoryService;
use App\Http\Services\Tenant\Back\Json\StatusService;
use App\Http\Services\Tenant\Back\Json\StoreService;
use App\Http\Services\Tenant\Back\Json\SupplierService;
use App\Http\Services\Tenant\Back\Json\WidgetService;
use App\Http\Services\Tenant\Back\Json\WorkflowService;
use App\Http\Traits\DeliveryCalculationTrait;
use App\Http\Traits\SecureToken;
use App\Http\Traits\TenantNotificationTrait;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\Category;
use App\Models\Tenant\Back\InvoiceToken;
use App\Models\Tenant\Back\Order;
use App\Models\Tenant\Back\Supplier;
use App\Support\CategoryCache;
use App\Support\DeptCache;
use App\Support\StoreCache;
use App\Support\ThemeCache;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Class HomeController
 *
 * Handles the tenant backend dashboard logic, particularly inventory overview.
 */
class OrderController extends Controller
{
    use DeliveryCalculationTrait;
    use SecureToken;
    use TenantNotificationTrait;
    use UtalityTraits;

    private CategoryService $categoryService;

    private StatusService $statusService;

    private SupplierService $supplierService;

    private WidgetService $widgetService;

    private StoreService $storeService;

    private OrderService $orderService;

    private DeptService $deptService;

    private DeliveryService $deliveryService;

    private ProductMainCategoryService $mainService;

    private WorkflowService $workflowService;

    public function __construct(
        CategoryService $categoryService,
        StatusService $statusService,
        SupplierService $supplierService,
        WidgetService $widgetService,
        StoreService $storeService,
        OrderService $orderService,
        DeptService $deptService,
        DeliveryService $deliveryService,
        ProductMainCategoryService $mainService,
        WorkflowService $workflowService,
    ) {
        $this->categoryService = $categoryService;
        $this->statusService = $statusService;
        $this->supplierService = $supplierService;
        $this->widgetService = $widgetService;
        $this->storeService = $storeService;
        $this->orderService = $orderService;
        $this->deptService = $deptService;
        $this->deliveryService = $deliveryService;
        $this->mainService = $mainService;
        $this->workflowService = $workflowService;
    }

    public function index(Request $request)
    {
        // Gate
        if (! has_any_permission([Permission::SUPPLIER, Permission::VIEW_ORDER_HISTORY])) {
            abort(403, 'No permission to access this page.');
        }
        $user_id = current_user()->id;
        $user_id = $user_id ?? (current_user()?->id ?? 0);
        $currentUserIdJs = json_encode($user_id);

        // ===== Theme tokens =====
        $theme = include resource_path('views/tenant/Back/layouts/theme_vars.php');

        // Use Ghost variants from theme (includes border + text + hover bg)
        // If not found, fallback to manual construct using same logic
        $btnBaseSm = 'inline-flex items-center rounded-md px-3 py-1.5 text-sm font-medium focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2';

        $btnLinkMuted = $theme['btnLink'] ??
            "text-gray-700 hover:bg-gray-100 {$btnBaseSm}";

        $btnGhostUi = $theme['btnLink'] ?? "text-gray-700 hover:bg-gray-100 {$btnBaseSm}";
        $tHull = $theme['color'] ?? 'emerald';
        // Outline / border-only style (theme btnSuccessOutline; avoid mixing with x-back::button ghost base)
        $btnOutlineSuccess = trim(
            ($theme['btnSuccessOutline'] ?? $theme['btnPrimaryOutline'] ??
                "border-2 border-{$tHull}-600 text-{$tHull}-700 bg-transparent hover:bg-{$tHull}-50").
                ' '.
                $btnBaseSm,
        ).' px-4 py-2';

        $dHull = $theme['danger']['color'] ?? 'rose';
        $btnOutlineDanger = ($theme['btnDangerOutline'] ??
            "border border-{$dHull}-500 text-{$dHull}-600 hover:bg-{$dHull}-50 {$btnBaseSm}").' px-4 py-2';

        $wHull = $theme['warning']['color'] ?? 'amber';
        $btnOutlineWarning = ($theme['btnWarningOutline'] ??
            "border border-{$wHull}-500 text-{$wHull}-600 hover:bg-{$wHull}-50 {$btnBaseSm}").' px-4 py-2';

        // Neutral
        $btnOutlineNeutral = $theme['btnGhost'] ??
            "border border-gray-300 text-gray-700 hover:bg-gray-50 {$btnBaseSm}";

        // Manual override for specific padding if needed, but theme vars are preferred.
        // If the theme vars have px-3.5 and we need px-3, we might accept the slight change or regex replace.
        // For consistency, let's trust the theme vars if they exist.

        // ===== Store groups for current user (HQ use) =====
        $storesHasUsers = current_user()->stores()->with('store')->get();
        $storeGroupIds = $storesHasUsers
            ->map(fn ($s) => $s->store?->store_group_store_group_id)
            ->filter()
            ->unique()
            ->values();

        $status_input = StatusInput::fromArray(['sort_order' => 'asc', 'per_page' => 'all']);
        $status_data = $this->statusService->index($status_input);

        if ($status_data instanceof Collection) {
            $status_data_array = $status_data->toArray();
        } elseif ($status_data instanceof LengthAwarePaginator) {
            $status_data_array = $status_data->items();
        } else {
            $status_data_array = [];
        }

        $all_status_ids = collect($status_data_array)->pluck('status_id')->map(fn ($id) => (int) $id)->values();

        $selected_status_id = collect($all_status_ids)->first()['status_id'] ?? null;
        $tenantSettingPath = current_tenant().'/settings';
        // Load visibility JSON
        $visibility = $this->getJson('visibility.json', $tenantSettingPath, DISK::SETTING->value);
        $visibility_items = $visibility['order'] ?? [];

        // ===== Table columns =====
        $table_cols = TenantContext::get(TenantContextKey::ORDER_TABLE_LIST->value, Order::allTableList());
        if (empty($table_cols)) {
            $table_cols = Order::allTableList();
        }
        foreach ($table_cols as $key => $col) {
            if (isset($col['field']) && preg_match('/item_(\d+)/', $col['field'], $m)) {
                $no = (int) $m[1]; // extract the number, e.g. 88
                if (
                    empty($visibility_items) ||
                    (isset($visibility_items["item_{$no}"]) && $visibility_items["item_{$no}"] === false)
                ) {
                    unset($table_cols[$key]);

                    continue; // ⛔ skip hidden items
                }
                // Apply translated label
                $table_cols[$key]['label'] = tenant_trans("lang.order.item_{$no}");
            }
        }
        $tenantSettingPath = current_tenant().'/settings';
        // Load visibility JSON
        $visibility = $this->getJson('visibility.json', $tenantSettingPath, DISK::SETTING->value);

        // ===== Product table columns =====
        $product_table_cols = TenantContext::get(
            TenantContextKey::ORDER_PRODUCT_TABLE_LIST->value,
            Order::getAllProductTable(),
        );
        if (empty($product_table_cols)) {
            $product_table_cols = Order::getAllProductTable();
        }

        $visibility_products = $visibility['order_product'] ?? [];

        $visibility_items = $visibility['product'] ?? [];

        $visibility_products_customized = $visibility['order_product_customized'] ?? [];

        $visibility_items_customized = $visibility['order_product_customized'] ?? [];
        foreach ($product_table_cols as $key => $col) {
            // -----------------------------
            // 1) product.tenant_define.item_xx  → uses $visibility_items
            // -----------------------------
            if (isset($col['field']) && preg_match('/^product\.tenant_define\.item_(\d+)$/', $col['field'], $m)) {
                $no = (int) $m[1]; // e.g. item_88

                if (
                    empty($visibility_items) ||
                    (isset($visibility_items["item_{$no}"]) && $visibility_items["item_{$no}"] === false)
                ) {
                    unset($product_table_cols[$key]);

                    continue;
                }

                // label from product側の翻訳
                $product_table_cols[$key]['label'] = tenant_trans("lang.product.item_{$no}");

                continue;
            }

            // -----------------------------
            // 2) order.products + defined.item_xx → uses $visibility_products
            //    "field"    = "order.products"
            //    "valueKey" = "defined.item_87"
            // -----------------------------
            $path = ($col['field'] ?? '').'.'.($col['valueKey'] ?? ''); // "order.products.defined.item_87"

            if (preg_match('/^order\.products\.defined\.item_(\d+)$/', $path, $m)) {
                $no = (int) $m[1]; // e.g. 87

                if (
                    empty($visibility_products) ||
                    (isset($visibility_products["item_{$no}"]) && $visibility_products["item_{$no}"] === false)
                ) {
                    unset($product_table_cols[$key]);

                    continue;
                }
                // 例2: order_product用のキーを分けたい場合はこっちに変更
                $product_table_cols[$key]['label'] = tenant_trans("lang.order_product.item_{$no}");
            }
            // -----------------------------
            // 3) order.tenantProductDefine.item_xx → uses $visibility_products_customized
            // -----------------------------
            $path2 = ($col['field'] ?? '').'.'.($col['valueKey'] ?? '');

            // 例: "order.tenantProductDefine.item_6"

            if (preg_match('/^order\.tenant_product_define\.item_(\d+)$/', $path2, $m)) {
                $no = (int) $m[1];

                // visibility check（order_product_customized）
                if (
                    ! empty($visibility_products_customized) &&
                    isset($visibility_products_customized["item_{$no}"]) &&
                    $visibility_products_customized["item_{$no}"] === false
                ) {
                    unset($product_table_cols[$key]);

                    continue;
                }

                // ラベル（翻訳キーは order_product_customized 用を使う方が自然）
                $product_table_cols[$key]['label'] = tenant_trans("lang.order_product_customized.item_{$no}");

                continue;
            }
        }
        $product_table_cols = array_values($product_table_cols);
        // ===== Supplier scope for current user =====
        $permissions = current_user()->getAllPermissions();
        $supplierKeys = $permissions
            ->pluck('name')
            ->filter(fn ($n) => str_starts_with($n, Supplier::$prefix))
            ->unique()
            ->values();

        $suppliers = $this->supplierService->getBySupplierKeys(
            SupplierInput::fromArray(['supplier_keys' => $supplierKeys->all()]),
        );
        $supplierIds = $suppliers->pluck('supplier_id')->map(fn ($v) => (int) $v)->values()->all();

        // ===== HQ store scope =====
        $hqStoreScopeIds = [];
        if (has_any_permission([Permission::HEADQUARTER_APPROVAL, Permission::STORE_MANAGER_APPROVAL])) {
            $storeIds = current_user()?->stores?->pluck('store_store_id')->unique()->values() ?? collect();
            $hqStoreScopeIds = $storeIds->map(fn ($v) => (int) $v)->values()->all();
        }
        if (has_any_permission([Permission::ADMIN])) {
            $store_input = StoreInput::fromArray(['sort_order' => 'asc', 'per_page' => 'all']);
            $store_data = $this->storeService->index($store_input);
            $collection =
              $store_data instanceof LengthAwarePaginator
                ? $store_data->getCollection()
                : collect($store_data);
            $hqStoreScopeIds = $collection->pluck('store_id')->map(fn ($v) => (int) $v)->values()->all();
        }

        // ===== SUPER ROLE: ADMIN or SUPPLIER see all buttons =====
        $isSuperRole = has_any_permission([Permission::ADMIN, Permission::SUPPLIER]);

        // showIf expression builder: call the JS rule if provided, else true
        $ruleExpr = fn (?string $rule) => $rule ? "{$rule}(record)" : 'true';

        // click expression builder (call your page module safely)
        $call = fn (string $name) => "(() => window.OrderListHandlers?.['{$name}']?.(record))()";

        // ===== Actions (use onClick/showIf strings) =====
        $table_actions = [
            ['class' => $btnLinkMuted, 'icon' => 'fa fa-eye', 'label' => __('lang.action_details'), 'onClick' => '() => openDetail(record)'],
        ];

        // Invoice
        $invoiceUrlTemplate = '';
        $requestFormUrlTemplate = '';
        $permission = array_merge(Permission::defaultViewPermissions(), [Permission::VIEW_ORDER_HISTORY]);
        if (has_any_permission($permission) || $isSuperRole) {
            $invoiceUrlTemplate = route('tenant.order.show_invoice', [
                'tenant' => current_tenant(),
                'order_no' => '___ORDER_NO___',
            ]);

            $table_actions[] = [
                'class' => $btnGhostUi ?? $btnOutlineNeutral,
                'icon' => 'fa-solid fa-file-invoice',
                'label' => __('lang.action_invoice'),
                'onClick' => '(() => { isDetailOpen = false; invoiceView(record) })()',
                'showIf' => $ruleExpr('invoiceVisible'),
            ];

        }
        if (has_any_permission([Permission::VIEW_REQUEST_FORM]) || $isSuperRole) {
            $requestFormUrlTemplate = route('tenant.order.show_request_form', [
                'tenant' => current_tenant(),
                'order_no' => '___ORDER_NO___',
            ]);

            // Order Form (発注書)
            $table_actions[] = [
                'class' => $btnGhostUi ?? $btnOutlineNeutral,
                'icon' => 'fa-solid fa-file-alt',
                'label' => tenant_trans('lang.action_request_form'),
                'onClick' => '(() => { isDetailOpen = false; requestFormView(record) })()',
                'showIf' => $ruleExpr('requestFormVisible'),
            ];
        }

        // Reorder
        if (has_any_permission([Permission::CREATE_STANDARD_ORDER]) || $isSuperRole) {
            $table_actions[] = [
                'class' => $btnGhostUi ?? $btnOutlineNeutral,
                'icon' => 'fa fa-redo',
                'label' => __('lang.action_reorder'),
                'onClick' => '(() => { isDetailOpen = false; reorder(record) })()',
                'showIf' => $ruleExpr(null),
            ];
        }
        if (has_any_permission([Permission::STORE_MANAGER_APPROVAL]) || $isSuperRole) {
            $label = has_any_permission([Permission::ADMIN, Permission::SUPPLIER]) ? __('lang.action_approve_reject_admin_store_manager') : __('lang.action_approve_reject');

            $table_actions[] = [
                'class' => $btnOutlineSuccess,
                'icon' => 'fa fa-check',
                'label' => $label,
                'onClick' => '(() => { isDetailOpen = false; approval_reject(record,"store_manager","approval") })()',
                'showIf' => $ruleExpr('storeManagerBtnVisible'),
            ];
        }

        if (has_any_permission([Permission::SUPPLIER, Permission::SUPPLIER_APPROVAL]) || $isSuperRole) {
            $label = has_any_permission([Permission::ADMIN, Permission::SUPPLIER]) ? __('lang.action_approve_reject_admin_supplier') : __('lang.action_approve_reject');
            $table_actions[] = [
                'class' => $btnOutlineSuccess,
                'icon' => 'fa fa-check',
                'label' => $label,
                'onClick' => '(() => { isDetailOpen = false; approval_reject(record,"supplier","approval") })()',
                'showIf' => $ruleExpr('supplierBtnVisible'),
            ];
        }

        // HQ approve/reject
        if (has_any_permission([Permission::HEADQUARTER_APPROVAL]) || $isSuperRole) {
            $label = has_any_permission([Permission::ADMIN, Permission::SUPPLIER]) ? __('lang.action_approve_reject_admin_hq') : __('lang.action_approve_reject');
            $table_actions[] = [
                'class' => $btnOutlineSuccess,
                'icon' => 'fa fa-check',
                'label' => $label,
                'onClick' => '(() => { isDetailOpen = false; approval_reject(record,"hq_manager","approval") })()',
                'showIf' => $ruleExpr('hqBtnVisible'),
            ];
        }

        // Deliver / reject
        if (has_any_permission([Permission::PROCESS_SHIPPING]) || $isSuperRole) {
            $label = has_any_permission([Permission::ADMIN, Permission::SUPPLIER]) ? __('lang.action_shipping_admin') : __('lang.action_shipping');
            $table_actions[] = [
                'class' => $btnOutlineSuccess,
                'icon' => 'fa fa-check',
                'label' => $label,
                'onClick' => '(() => { isDetailOpen = false; approval_reject(record,"supplier","delivery") })()',
                'showIf' => $ruleExpr('deliverGateVisible'),
            ];
        }
        $label = has_any_permission([Permission::ADMIN, Permission::SUPPLIER]) ? __('lang.action_must_confirm_admin') : __('lang.action_must_confirm');

        $table_actions[] = [
            'class' => $btnOutlineWarning,
            'icon' => 'fa-solid fa-xmark', // 却下アイコン
            'label' => $label,
            'onClick' => '(() => { isDetailOpen = false; rejected_confirm(record) })()',
            'showIf' => $ruleExpr('rejectConfirmVisiable'),
        ];

        // Widgets (unchanged)
        $widgets = $this->widgetService->index(new WidgetInput);
        $widget_inputs = new WidgetInput;
        $widget_inputs->widget_type = 'ORDER';
        $get_selected_widgets = $this->widgetService->get_selected($widget_inputs);

        $dashboard_stats = $this->processDashboardStats($widgets, $get_selected_widgets);

        // Dedup actions by label (original behavior)
        $table_actions = collect($table_actions)->unique('label')->values()->all();

        $delivery_inputs = DeliveryInput::fromArray([
            'sort_order' => 'asc',
            'sort_by' => 'delivery_id',
            'per_page' => 'all',
        ]);
        $deliveries = $this->deliveryService->index($delivery_inputs);
        $order_status_all_rejected_ids = $this->workflowService->getRejectedStatusIds();

        // Identify categories with request form templates
        $tenant_name = current_tenant();
        $templates = $this->getJson('templates.json', $tenant_name.'/settings', DISK::SETTING->value) ?? [];
        $category_layout = TenantContext::get(TenantContextKey::CATEGORY_LAYOUT->value) ?? [];

        $templatesWithRequestForm = [];
        $templatesWithInvoice = [];
        $tenantRepo = app(TenantRepository::class);
        foreach ($templates as $key => $tmpl) {
            // Request Form
            $requestFormLayout = $tmpl['request_form_layout'] ?? '';
            if (is_string($requestFormLayout) && trim($requestFormLayout) !== '') {
                $content = $tenantRepo->readTemplateFileContent($tenant_name, $requestFormLayout);
                if ($content && trim($content) !== '') {
                    $templatesWithRequestForm[] = "template.{$key}.list_layout";
                }
            }
            // Invoice
            $invoiceLayout = $tmpl['invoice_layout'] ?? '';
            if (is_string($invoiceLayout) && trim($invoiceLayout) !== '') {
                $content = $tenantRepo->readTemplateFileContent($tenant_name, $invoiceLayout);
                if ($content && trim($content) !== '') {
                    $templatesWithInvoice[] = "template.{$key}.list_layout";
                }
            }
        }

        $categoriesWithRequestForm = [];
        $categoriesWithInvoice = [];

        // Fetch parent main category IDs for the categories in the layout
        $allCatIds = collect($category_layout)->pluck('category_id')->filter()->unique()->all();
        $catToMainMap = Category::whereIn('category_id', $allCatIds)
            ->pluck('product_main_category_id', 'category_id')
            ->all();

        foreach ($category_layout as $layout) {
            $catId = $layout['category_id'] ?? null;
            $layoutKey = $layout['list_layout']['layout'] ?? '';
            $mainCatId = $catToMainMap[$catId] ?? null;

            if ($catId) {
                if (in_array($layoutKey, $templatesWithRequestForm)) {
                    $categoriesWithRequestForm[] = (int) $catId;
                    if ($mainCatId) {
                        $categoriesWithRequestForm[] = (int) $mainCatId;
                    }
                }
                if (in_array($layoutKey, $templatesWithInvoice)) {
                    $categoriesWithInvoice[] = (int) $catId;
                    if ($mainCatId) {
                        $categoriesWithInvoice[] = (int) $mainCatId;
                    }
                }
            }
        }
        $categoriesWithRequestForm = array_values(array_unique($categoriesWithRequestForm));
        $categoriesWithInvoice = array_values(array_unique($categoriesWithInvoice));

        // ===== JS config payload =====
        $header_js_variables = [
            'store_groups_id' => $storeGroupIds,
            'order_selected_status_id' => $selected_status_id,
            'productColumns' => $product_table_cols,

            'invoiceUrlTemplate' => $invoiceUrlTemplate,
            'requestFormUrlTemplate' => $requestFormUrlTemplate,
            'categoriesWithRequestForm' => $categoriesWithRequestForm,
            'categoriesWithInvoice' => $categoriesWithInvoice,
            'supplierIds' => $supplierIds,
            'currentUserId' => (int) $user_id,
            'hqStoreScopeIds' => $hqStoreScopeIds,
            'deliveries' => $deliveries->toArray(),
            'themeColor' => $theme['color'] ?? 'emerald', // e.g. 'emerald'
            'order_status_all_rejected_ids' => $order_status_all_rejected_ids,
        ];
        $header_js_defines = ['resources/js/tenants/orders/default.js'];
        $header_js_variables['isSuperRole'] = $isSuperRole; // true/false

        $categoryTypes = CategoryType::toArray();
        $header_js_variables['categoryTypes'] = $categoryTypes;
        $status_input = StatusInput::fromArray(['sort_order' => 'asc', 'per_page' => 'all']);
        $status_data = $this->statusService->index($status_input);

        // ===== Render =====
        return view(
            'tenant.Back.order.list',
            compact(
                'header_js_variables',
                'table_cols',
                'table_actions',
                'dashboard_stats',
                'status_data_array',
                'product_table_cols',
                'deliveries',
                'status_data',
            ),
        );
    }

    protected function processDashboardStats(array $widgets, array $selectedWidgets): array
    {
        return collect($widgets)
            ->filter(fn ($w) => in_array($w['label'], $selectedWidgets, true))
            ->map(
                fn ($w) => [
                    'label' => $w['label'],
                    'keys' => $w['id'],
                    'url' => $w['url'],
                ],
            )
            ->values()
            ->all();
    }

    /**
     * Display the order list of products.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function standard_products(Request $request, $tenant_name, $main_category_code)
    {
        $main_category = $this->mainService->show_cd($main_category_code);
        if (empty($main_category)) {
            abort(404);
        }

        $tenant = current_tenant() ?? 'default';
        $mainId = (int) ($main_category['id'] ?? 0);
        $userId = current_user()->id ?? 0;

        $lang = app()->getLocale();
        $category_side_bar_default = TenantContext::get(TenantContextKey::DEFAULT_SIDEBAR_OPEN->value, false);
        $defaultTax = TenantContext::get(TenantContextKey::DEFAULT_TAX->value);
        $taxPct = is_array($defaultTax) ? (int) ($defaultTax['tax_percentage'] ?? 0) : 0;

        $isAdmin = has_any_permission([Permission::ADMIN]);
        $sidebarKey = (int) $category_side_bar_default;
        $adminTag = $isAdmin ? 'admin' : 'user';
        $cacheKey = "{$tenant}:{$lang}:order:standard_products:view:main:{$mainId}:{$adminTag}:user:{$userId}:sidebar:{$sidebarKey}:tax:{$taxPct}:v4";

        return ThemeCache::remember($cacheKey, function () use ($request, $tenant_name, $main_category_code, $mainId, $category_side_bar_default, $isAdmin) {
            // -------------------------
            // A) User-scoped (cheap)
            // -------------------------
            $storesHasUsers = current_user()->stores()->with('store')->get();

            $isAdmin = has_any_permission([Permission::ADMIN]);
            if ($isAdmin) {
                $sgResults = $this->storeService->group_index(StoreInput::fromArray(['per_page' => 'all']));
                $storeGroupIds = ($sgResults instanceof LengthAwarePaginator ? $sgResults->getCollection() : $sgResults)->pluck('store_group_id')->toArray();

                $deptResults = $this->deptService->index(DeptInput::fromArray(['per_page' => 'all']));
                $depts_id = ($deptResults instanceof LengthAwarePaginator ? $deptResults->getCollection() : $deptResults)->pluck('dept_id')->toArray();
            } else {
                $storeGroupIds = $storesHasUsers
                    ->map(fn ($s) => $s->store?->store_group_store_group_id)
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                $depts_id = (current_user()->depts?->pluck('dept_id')->map(fn ($v) => (int) $v)->values()->all() ?? []);
            }

            // -------------------------
            // B) Minimal boot payload
            // -------------------------
            $initUrl = route('tenant.order.standard_products_init', [
                'tenant' => $tenant_name,
                'code' => $main_category_code,
            ]);

            $holidays = $this->getJson('holidays.json', 'settings', DISK::PRIVATE->value);
            $holidays = is_array($holidays) ? $holidays : [];
            $holidayMap = $holidays['holidays'] ?? [];
            $holidayMap = is_array($holidayMap) ? $holidayMap : [];
            $jp_holidays = array_keys($holidayMap);

            // IMPORTANT: keep this SMALL (no categories/tree here)
            $header_js_variables = [
                'init_url' => $initUrl,

                'store_groups_id' => $storeGroupIds,
                'depts_id' => $depts_id,

                'parent_main_category_id' => $mainId,
                'main_category_code' => $main_category_code,
                'default_sidebar_open' => $category_side_bar_default,
                'jp_holidays' => $jp_holidays,
            ];

            // keep old view contract but start empty;
            // JS will fill after init endpoint returns.
            // FIX: Cart modal needs this data immediately for server-side rendering
            $category_layout = TenantContext::get(TenantContextKey::CATEGORY_LAYOUT->value);
            $category_layout = is_array($category_layout) ? $category_layout : [];
            $layoutIndex = [
                'knownCategoryIds' => [],
                'knownCategoryTypes' => [],
                'typeResolved' => [],
                'idResolved' => [],
            ];

            return view(
                'tenant.Back.order.list_products',
                compact('category_layout', 'layoutIndex', 'header_js_variables', 'main_category_code'),
            )->render();
        });
    }

    public function standard_products_init(Request $request, $tenant_name, $code)
    {
        $main_category = $this->mainService->show_cd($code);
        if (empty($main_category)) {
            return response()->json(['message' => 'Not Found'], 404);
        }

        $tenant = current_tenant() ?? 'default';
        $mainId = (int) ($main_category['id'] ?? 0);

        // ------------------------------------------------------------
        // 1) Payload (heavy) cached
        // ------------------------------------------------------------
        $lang = app()->getLocale();
        $isAdmin = has_any_permission([Permission::ADMIN]);
        $adminTag = $isAdmin ? 'admin' : 'user';
        $userId = current_user()->id ?? 0;
        $payloadKey = "{$tenant}:{$lang}:order:standard_products:payload:main:{$mainId}:{$adminTag}:u:{$userId}:v7";

        $payload = ThemeCache::remember($payloadKey, function () use ($tenant, $mainId, $isAdmin) {
            $depts = [];
            if ($isAdmin) {
                $input = DeptInput::fromArray([
                    'sort_order' => 'asc',
                    'sort_by' => 'dept_id',
                    'per_page' => 'all',
                ]);
                $rows = $this->deptService->index($input);
                $arr = $rows instanceof LengthAwarePaginator ? $rows->items() : $rows->toArray();
                $depts = array_reduce($arr, function ($acc, $row) {
                    $acc[(int) $row['dept_id']] = $row['dept_name'];

                    return $acc;
                }, []);
            } else {
                // Dept map (tenant-wide)
                $deptMapKey = "{$tenant}:dept:map:v1";
                $depts = DeptCache::remember($deptMapKey, function () {
                    $input = DeptInput::fromArray([
                        'sort_order' => 'asc',
                        'sort_by' => 'dept_id',
                        'per_page' => 'all',
                    ]);

                    /** @var DeptService $svc */
                    $svc = app(DeptService::class);
                    $rows = $svc->index($input);

                    $arr = $rows instanceof LengthAwarePaginator ? $rows->items() : $rows->toArray();

                    return array_reduce(
                        $arr,
                        function ($acc, $row) {
                            $acc[(int) $row['dept_id']] = $row['dept_name'];

                            return $acc;
                        },
                        [],
                    );
                });

                $user = current_user();
                $myDepts = $user->depts->pluck('dept_id')->toArray();
                $depts = array_filter($depts, fn ($id) => in_array((int) $id, $myDepts), ARRAY_FILTER_USE_KEY);
            }

            $store_groups = [];
            if ($isAdmin) {
                $input = StoreInput::fromArray([
                    'sort_order' => 'asc',
                    'sort_by' => 'store_group_id',
                    'per_page' => 'all',
                ]);
                $rows = $this->storeService->group_index($input);
                $arr = $rows instanceof LengthAwarePaginator ? $rows->items() : $rows->toArray();
                $store_groups = array_reduce($arr, function ($acc, $row) {
                    $acc[(int) $row['store_group_id']] = $row['group_name'];

                    return $acc;
                }, []);
            } else {
                // Store group map (tenant-wide)
                $groupMapKey = "{$tenant}:store_group:map:v1";
                $store_groups = StoreCache::remember($groupMapKey, function () {
                    $input = StoreInput::fromArray([
                        'sort_order' => 'asc',
                        'sort_by' => 'store_group_id',
                        'per_page' => 'all',
                    ]);

                    /** @var StoreService $svc */
                    $svc = app(StoreService::class);
                    $rows = $svc->group_index($input);

                    $arr = $rows instanceof LengthAwarePaginator ? $rows->items() : $rows->toArray();

                    return array_reduce(
                        $arr,
                        function ($acc, $row) {
                            $acc[(int) $row['store_group_id']] = $row['group_name'];

                            return $acc;
                        },
                        [],
                    );
                });

                $user = current_user();
                $myGroupsFromTable = $user->storeGroups->pluck('store_group_id')->toArray();
                $myGroupsFromStores = $user->stores()
                    ->with('store')
                    ->get()
                    ->map(fn ($s) => $s->store?->store_group_store_group_id)
                    ->filter()
                    ->unique()
                    ->toArray();

                $myGroups = array_unique(array_merge($myGroupsFromTable, $myGroupsFromStores));
                $store_groups = array_filter($store_groups, fn ($id) => in_array((int) $id, $myGroups), ARRAY_FILTER_USE_KEY);
            }
            // Categories list (per main category)
            $catsKey = "{$tenant}:categories:list:main:{$mainId}:v2";
            $categories = CategoryCache::remember($catsKey, function () use ($mainId) {
                $input = CategoryInput::fromArray([
                    'sort_order' => 'asc',
                    'sort_by' => 'display_order',
                    'per_page' => 'all',
                    'product_main_category_id' => $mainId,
                    'visibility_flag' => true,
                ]);

                /** @var CategoryService $svc */
                $svc = app(CategoryService::class);
                $rows = $svc->index($input);

                return $rows instanceof LengthAwarePaginator ? $rows->items() : $rows->toArray();
            });

            // Build tree
            $categoryTree = static::build($categories);
            $selected_category = $categoryTree['primary_root_id'] ?? null;

            // Tenant context/settings
            $cartCalcSettings = TenantContext::get(TenantContextKey::CART_CALCULATIONS->value);
            $cartCalcSettingsJson = $cartCalcSettings ? json_encode($cartCalcSettings) : '{}';

            $category_layout = TenantContext::get(TenantContextKey::CATEGORY_LAYOUT->value);
            $category_layout = is_array($category_layout) ? $category_layout : [];

            // Product status arrays
            $product_status_type = [ProductStatusType::PUBLIC->name];

            $productStatusTypes = CategoryCache::remember("{$tenant}:product_status_types:v1", function () {
                return collect(ProductStatusType::cases())
                    ->map(function ($s) {
                        return [
                            'key' => $s->name,
                            'value' => $s->value,
                            'desc' => $s->description(),
                        ];
                    })
                    ->values()
                    ->all();
            });

            $holidays = $this->getJson('holidays.json', 'settings', DISK::PRIVATE->value);
            $holidays = is_array($holidays) ? $holidays : [];
            $holidayMap = $holidays['holidays'] ?? [];
            $holidayMap = is_array($holidayMap) ? $holidayMap : [];
            $jp_holidays = array_keys($holidayMap);

            return [
                'depts' => $depts,
                'store_groups' => $store_groups,
                'categories' => $categories,
                'categoryTree' => $categoryTree,
                'selected_category' => $selected_category,
                'cart_calculations' => $cartCalcSettingsJson,
                'product_status_type' => $product_status_type,
                'productStatusTypes' => $productStatusTypes,
                'category_layout' => $category_layout,
                'jp_holidays' => $jp_holidays,
            ];
        });

        // ------------------------------------------------------------
        // 2) Layout index cached (derived ONLY from category_layout)
        // ------------------------------------------------------------
        $lang = app()->getLocale();
        $layoutKey = "{$tenant}:{$lang}:order:layout_index:v4";

        $layoutIndex = ThemeCache::remember($layoutKey, function () use ($payload) {
            $category_layout = $payload['category_layout'] ?? [];

            $layoutById = [];
            $layoutByType = [];

            foreach ($category_layout ?? [] as $L) {
                $cid = $L['category_id'] ?? null;
                $ctype = $L['category_type'] ?? null;

                if ($cid !== null) {
                    $layoutById[(int) $cid] = $L;
                }
                if ($ctype && ! isset($layoutByType[$ctype])) {
                    $layoutByType[$ctype] = $L;
                }
            }

            $knownCategoryIds = array_values(array_map('intval', array_keys($layoutById)));
            $knownCategoryTypes = array_values(array_keys($layoutByType));

            $resolve = static function (array $layout): array {
                $list = 'tenant_custom_layout::'.($layout['list_layout']['layout'] ?? '');
                $grid = 'tenant_custom_layout::'.($layout['grid_layout']['layout'] ?? '');
                $detail = isset($layout['detail_layout']['layout'])
                  ? 'tenant_custom_layout::'.$layout['detail_layout']['layout']
                  : null;

                // Resolve cart (modal) layout with fallbacks
                $cartKey = $layout['cart_modal_row_layout']['layout']
                    ?? ($layout['cart_modal_layout']['layout']
                    ?? ($layout['cart_layout']['layout']
                    ?? ($layout['modal_layout']['layout'] ?? null)));
                $cart = $cartKey ? 'tenant_custom_layout::'.$cartKey : null;

                // Resolve cart_detail layout specifically
                $cartDetailKey = $layout['cart_detail_layout']['layout'] ?? null;
                $cart_detail = $cartDetailKey ? 'tenant_custom_layout::'.$cartDetailKey : null;

                return [$list, $grid, $detail, $cart, $cart_detail];
            };

            $typeResolved = [];
            foreach ($layoutByType as $type => $layout) {
                [$list, $grid, $detail, $cart, $cart_detail] = $resolve($layout);
                $typeResolved[] = [
                    'type' => $type,
                    'list' => $list,
                    'grid' => $grid,
                    'detail' => $detail,
                    'cart' => $cart,
                    'cart_detail' => $cart_detail,
                ];
            }

            $idResolved = [];
            foreach ($layoutById as $cid => $layout) {
                [$list, $grid, $detail, $cart, $cart_detail] = $resolve($layout);
                $idResolved[] = [
                    'id' => (int) $cid,
                    'list' => $list,
                    'grid' => $grid,
                    'detail' => $detail,
                    'cart' => $cart,
                    'cart_detail' => $cart_detail,
                ];
            }

            return [
                'knownCategoryIds' => $knownCategoryIds,
                'knownCategoryTypes' => $knownCategoryTypes,
                'typeResolved' => $typeResolved,
                'idResolved' => $idResolved,
            ];
        });

        // ------------------------------------------------------------
        // 3) Layout HTML (server-rendered) cached
        //    - This is what you will use in Blade/Alpine via x-html
        // ------------------------------------------------------------
        $lang = app()->getLocale();
        $layoutHtmlKey = "{$tenant}:{$lang}:order:layout_html:main:{$mainId}:v5";

        $layoutHtml = ThemeCache::remember($layoutHtmlKey, function () use ($layoutIndex, $payload) {
            $theme = include resource_path('views/tenant/Back/layouts/theme_vars.php');
            $focusRing = $theme['focus_ring'] ?? 'focus-visible:ring-emerald-500 focus-visible:ring-2 focus-visible:ring-offset-2';

            // Provide common data to layouts (add more if your custom layouts expect them)
            $renderCtx = array_merge(
                // 1) Everything shared via View::share(...)
                app('view')->getShared(),

                // 2) Explicit tenant context values (safe + predictable)
                [
                    'category_layout' => $payload['category_layout'] ?? [],
                    'focusRing' => $focusRing, // Pass specifically for cart modal
                    'theme' => $theme, // Pass entire theme just in case

                    // Translations

                    // Translations
                    'translations' => TenantContext::get(TenantContextKey::TRANSLATIONS->value),

                    // Tenant product fields
                    'tenantFields' => data_get(
                        TenantContext::get(TenantContextKey::TRANSLATIONS->value),
                        'ja.product',
                        [],
                    ),

                    // Theme / UI tokens
                    'bgClass' => TenantContext::get(TenantContextKey::BUTTON_COLOR->value) ?? 'bg-emerald-600',

                    // Cart / calculation settings
                    'cart_calculations' => $payload['cart_calculations'] ?? '{}',

                    // Product status
                    'product_status_type' => $payload['product_status_type'] ?? [],
                    'productStatusTypes' => $payload['productStatusTypes'] ?? [],
                ],

                // 3) Request-bound data (important for old Blade logic)
                [
                    'request' => request(),
                    'authUser' => current_user(),
                ],
            );

            $default = [
                'list' => view('tenant.Back.order.partials.list', $renderCtx)->render(),
                'grid' => view('tenant.Back.order.partials.grid', $renderCtx)->render(),
                'detail' => view('tenant.Back.order.partials.master_detail', $renderCtx)->render(),
                'cart' => view('tenant.Back.order.partials.cart_modal_default', $renderCtx)->render(),
                'cart_detail' => view('tenant.Back.order.partials.cart_detail_products', $renderCtx)->render(),
            ];

            $out = [
                'type' => [], // [type => {list, grid, detail, cart}]
                'id' => [], // [id => {list, grid, detail, cart}]
                'default' => $default,
            ];

            foreach ($layoutIndex['typeResolved'] ?? [] as $row) {
                $type = (string) ($row['type'] ?? '');
                if ($type === '') {
                    continue;
                }

                $listView = $row['list'] ?? null;
                $gridView = $row['grid'] ?? null;
                $detailView = $row['detail'] ?? null;
                $cartView = $row['cart'] ?? null;
                $cartDetailView = $row['cart_detail'] ?? null;

                $out['type'][$type] = [
                    'list' => $this->renderLayoutView($listView, $renderCtx) ?? $default['list'],
                    'grid' => $this->renderLayoutView($gridView, $renderCtx) ?? $default['grid'],
                    'detail' => $this->renderLayoutView($detailView, $renderCtx) ?? $default['detail'],
                    'cart' => $this->renderLayoutView($cartView, $renderCtx) ?? $default['cart'],
                    'cart_detail' => $this->renderLayoutView($cartDetailView, $renderCtx) ?? $default['cart_detail'],
                ];
            }

            foreach ($layoutIndex['idResolved'] ?? [] as $row) {
                $id = (int) ($row['id'] ?? 0);
                if ($id <= 0) {
                    continue;
                }

                $listView = $row['list'] ?? null;
                $gridView = $row['grid'] ?? null;
                $detailView = $row['detail'] ?? null;
                $cartView = $row['cart'] ?? null;
                $cartDetailView = $row['cart_detail'] ?? null;

                $out['id'][$id] = [
                    'list' => $this->renderLayoutView($listView, $renderCtx) ?? $default['list'],
                    'grid' => $this->renderLayoutView($gridView, $renderCtx) ?? $default['grid'],
                    'detail' => $this->renderLayoutView($detailView, $renderCtx) ?? $default['detail'],
                    'cart' => $this->renderLayoutView($cartView, $renderCtx) ?? $default['cart'],
                    'cart_detail' => $this->renderLayoutView($cartDetailView, $renderCtx) ?? $default['cart_detail'],
                ];
            }

            return [
                'type' => (object) $out['type'],
                'id' => (object) $out['id'],
                'default' => $out['default'],
            ];
        });

        return response()->json([
            'payload' => $payload,
            'layoutIndex' => $layoutIndex,
            'layoutHtml' => $layoutHtml, // ✅ rendered HTML
            'main_category_code' => $code,
            'main_id' => $mainId,
        ]);
    }

    private function renderLayoutView(?string $view, array $data = []): ?string
    {
        if (! $view) {
            return null;
        }

        // Prevent invalid "tenant_custom_layout::" empty view name
        if (! is_string($view) || trim($view) === '' || str_ends_with($view, '::')) {
            return null;
        }

        if (! view()->exists($view)) {
            return null;
        }

        return view($view, $data)->render();
    }

    /**
     * Display the order cart details of products.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function display_cart_details(Request $request, $tenant_name, $code)
    {
        $main_category = $this->mainService->show_cd($code);
        if (empty($main_category)) {
            abort(404);
        }
        $main_category_code = $code;
        $category_layout = $request->{TenantContextKey::CATEGORY_LAYOUT->value};
        $cartCalcSettings = TenantContext::get(TenantContextKey::CART_CALCULATIONS->value);
        $cartCalcSettingsJson = $cartCalcSettings ? json_encode($cartCalcSettings) : '{}';

        $storesHasUsers = current_user()
            ->stores()
            ->with('store') // eager load Store relation
            ->get();
        $storeGroupIds = $storesHasUsers
            ->map(fn ($storeHasUser) => $storeHasUser->store?->store_group_store_group_id)
            ->filter() // remove nulls if any stores not loaded
            ->unique()
            ->values();

        $productStatusTypes = collect(ProductStatusType::cases())->map(function ($status) {
            return [
                'key' => $status->name, // e.g. ACTIVE
                'value' => $status->value, // e.g. 販売中
                'desc' => $status->description(), // optional description in English
            ];
        });
        $holidays = $this->getJson('holidays.json', 'settings', DISK::PRIVATE->value);

        // Normalize
        $holidays = is_array($holidays) ? $holidays : [];

        // Pull only the "holidays" map (date => meta)
        $holidayMap = $holidays['holidays'] ?? [];
        $holidayMap = is_array($holidayMap) ? $holidayMap : [];

        // ✅ JS needs: ['YYYY-MM-DD', ...]
        $jp_holidays = array_keys($holidayMap);
        $initUrl = route('tenant.order.standard_products_init', [
            'tenant' => $tenant_name,
            'code' => $code,
        ]);
        $header_js_variables = [
            'cart_calculations' => $cartCalcSettingsJson,
            'store_groups_id' => $storeGroupIds,
            'productStatusTypes' => $productStatusTypes,
            'parent_main_category_id' => $main_category['id'],
            'jp_holidays' => $jp_holidays,
            'init_url' => $initUrl,
        ];

        // Load visibility from this tenant so cart_detail / order_info get correct order + cart keys
        $tenantSettingPath = $tenant_name.'/settings';
        $visibility = $this->getJson('visibility.json', $tenantSettingPath, DISK::SETTING->value) ?? [];
        $visibleOrder = $visibility['order'] ?? [];
        $visibleCart = $visibility['cart'] ?? [];

        return view(
            'tenant.Back.order.cart_detail',
            compact('category_layout', 'header_js_variables', 'main_category_code', 'visibleOrder', 'visibleCart'),
        );
    }

    public function show_invoice(Request $request, $tenant_name, $order_no)
    {
        try {
            $permissions = array_merge(Permission::defaultViewPermissions(), [Permission::VIEW_ORDER_HISTORY]);

            if (! has_any_permission($permissions)) {
                abort(Response::HTTP_FORBIDDEN);
            }
            $input = new OrderInput;
            $input->order_no = $order_no;
            $order = $this->orderService->show($input, current_tenant(), current_user()->id);
            if (empty($order) || $order instanceof Exception) {
                throw new Exception;
            } else {
                // Minimal payload you want to validate later
                $payload = [
                    'tenant' => $tenant_name,
                    'order_id' => $order['order_id'] ?? null,
                    'order_no' => $order['order_no'] ?? null,
                    'invoice_id' => $invoice['invoice_id'] ?? null,
                    'invoice_cd' => $invoice['invoice_cd'] ?? null,
                    'issued_at' => now()->timestamp,
                ];

                // Token + short barcode using the trait
                $validationToken = $this->encryptPayload($payload); // URL-safe
                $barcodeValue = $this->barcodeFromToken($validationToken); // 22 chars
                InvoiceToken::updateOrCreate(
                    ['code' => $barcodeValue],
                    [
                        'token_hash' => hash('sha256', $validationToken),
                        'token_encrypted' => Crypt::encryptString($validationToken),
                        'order_no' => $order['order_no'] ?? '',
                    ],
                );
                $invoice_template_name = TenantContext::get(TenantContextKey::INVOICE_LAYOUT->value) ?? null;
                $invoice_view = 'tenant.Back.invoice.template'; // default

                if ($invoice_template_name) {
                    $tenantSettingPath = $tenant_name.'/settings';
                    $templates = $this->getJson('templates.json', $tenantSettingPath, DISK::SETTING->value);

                    // e.g., $invoice_template_name === 'Test'
                    $layoutDot = $templates[$invoice_template_name]['invoice_layout'] ?? null; // "template.Test.invoice_template"

                    if ($layoutDot) {
                        // Normalize a candidate view name:
                        // - If already namespaced like "tenant_custom_layout::...", use as-is after cleanup.
                        // - Otherwise, prefix with our tenant namespace.
                        $normalize = static function (string $s): string {
                            $s = preg_replace('/\.blade\.php$/', '', $s);
                            $s = str_replace(['/', '\\'], '.', $s);

                            return $s;
                        };

                        $candidate = Str::contains($layoutDot, '::')
                          ? $normalize($layoutDot)
                          : 'tenant_custom_layout::'.$normalize($layoutDot);

                        if (View::exists($candidate)) {
                            $invoice_view = $candidate;
                        } else {
                            // Sensible alternates if someone saved e.g. "Test" or "invoice_template" oddly
                            $alt1 = 'tenant_custom_layout::template.'.$normalize($invoice_template_name).'.invoice_template';
                            $alt2 = 'tenant_custom_layout::'.$normalize($invoice_template_name).'.invoice_template';

                            if (View::exists($alt1)) {
                                $invoice_view = $alt1;
                            } elseif (View::exists($alt2)) {
                                $invoice_view = $alt2;
                            } else {
                                log_message('Invoice view override not found; using default.', [
                                    'tenant' => $tenant_name,
                                    'name' => $invoice_template_name,
                                    'layout' => $layoutDot,
                                    'tried' => [$candidate, $alt1, $alt2],
                                ]);
                            }
                        }
                    }
                }

                // build your token/barcode as you do now...
                return view($invoice_view, compact('order', 'validationToken', 'barcodeValue'));
            }
        } catch (Exception $ex) {
            abort(Response::HTTP_NOT_FOUND);
        }
    }

    /**
     * Display the request form (依頼書) for a specific order.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function show_request_form($tenant_name, $order_no)
    {
        try {
            // Permission check for viewing request form
            if (! has_any_permission([Permission::VIEW_REQUEST_FORM])) {
                abort(Response::HTTP_FORBIDDEN);
            }

            $tenant = current_tenant() ?? 'default';
            $lang = app()->getLocale();
            $userId = current_user()->id ?? 0;
            $input = new OrderInput;
            $input->order_no = $order_no;
            $order = $this->orderService->show($input, $tenant, $userId);

            if (empty($order) || $order instanceof Exception) {
                throw new Exception;
            }
            $order = $order->toArray();
            
            // Pre-calculate rental amounts for Fuji tenant
            if (current_tenant() == Tenant::FUJI->value) {
                $this->enrichOrderWithRentalFees($order, $order_no);
            }
            //log_message($order);
            $mainCategoryId = $order['main_category']['id'] ?? $order['product_main_category_id'] ?? null;

            // Determine template name for cache key
            $category_layout = TenantContext::get(TenantContextKey::CATEGORY_LAYOUT->value) ?? [];
            $request_form_template_name = null;

            // Get the first category that belongs to this main category
            $categoryId = null;
            if ($mainCategoryId) {
                $category = $this->categoryService->getFirstCategoryByMainCategoryId($mainCategoryId);
                $categoryId = $category['category_id'] ?? null;
            }

            // Find the layout for this category
            foreach ($category_layout as $layout) {
                if (isset($layout['category_id']) && $layout['category_id'] == $categoryId) {
                    // Extract template name from any layout field (e.g., "template.hansoku.list_layout" -> "hansoku")
                    $layoutString = $layout['list_layout']['layout'] ?? $layout['detail_layout']['layout'] ?? null;
                    if ($layoutString && preg_match('/^template\.([^.]+)\./', $layoutString, $matches)) {
                        $request_form_template_name = $matches[1];
                        break;
                    }
                }
            }

            // Cache key includes: tenant, locale, order_no, user_id, and template name
            $templateKey = $request_form_template_name ?? 'default';
            $cacheKey = "{$tenant}:{$lang}:request_form:view:order:{$order_no}:user:{$userId}:template:{$templateKey}:v8";

            return ThemeCache::remember($cacheKey, function () use ($tenant_name, $order, $request_form_template_name) {
                // Token generation (similar to invoice)
                $payload = [
                    'tenant' => $tenant_name,
                    'order_id' => $order['order_id'] ?? null,
                    'order_no' => $order['order_no'] ?? null,
                    'issued_at' => now()->timestamp,
                ];

                $validationToken = $this->encryptPayload($payload);
                $barcodeValue = $this->barcodeFromToken($validationToken);

                // Get template name from category_layout based on order's main category
                $request_form_view = 'tenant.Back.request_form.template'; // default view

                if ($request_form_template_name) {
                    $tenantSettingPath = $tenant_name.'/settings';
                    $templates = $this->getJson('templates.json', $tenantSettingPath, DISK::SETTING->value);

                    // Get request_form_layout from templates.json
                    $layoutDot = $templates[$request_form_template_name]['request_form_layout'] ?? null;

                    if ($layoutDot) {
                        // Normalize view name
                        $normalize = static function (string $s): string {
                            $s = preg_replace('/\.blade\.php$/', '', $s);
                            $s = str_replace(['/', '\\'], '.', $s);

                            return $s;
                        };

                        $candidate = Str::contains($layoutDot, '::')
                          ? $normalize($layoutDot)
                          : 'tenant_custom_layout::'.$normalize($layoutDot);

                        if (View::exists($candidate)) {
                            $request_form_view = $candidate;
                        } else {
                            // Fallback alternatives
                            $alt1 = 'tenant_custom_layout::template.'.$normalize($request_form_template_name).'.request_form_template';
                            $alt2 = 'tenant_custom_layout::'.$normalize($request_form_template_name).'.request_form_template';

                            if (View::exists($alt1)) {
                                $request_form_view = $alt1;
                            } elseif (View::exists($alt2)) {
                                $request_form_view = $alt2;
                            } else {
                                log_message('Request form view override not found; using default.', [
                                    'tenant' => $tenant_name,
                                    'name' => $request_form_template_name,
                                    'layout' => $layoutDot,
                                    'tried' => [$candidate, $alt1, $alt2],
                                ]);
                            }
                        }
                    }
                }

                return view($request_form_view, compact('order', 'validationToken', 'barcodeValue'))->render();
            });
        } catch (Exception $ex) {
            abort(Response::HTTP_NOT_FOUND);
        }
    }

    /**
     * Enrich order products with pre-calculated rental fees for Fuji tenant
     *
     * @param  array  $order  Order array by reference
     * @param  string  $order_no  Order number for logging
     */
    private function enrichOrderWithRentalFees(array &$order, string $order_no): void
    {
        if (empty($order['products'])) {
            return;
        }

        $tenant = current_tenant() ?? 'default';
        $cacheKey = "rental_fees:{$tenant}:order:{$order_no}:v9";
        // Get tax settings from the order, fallback to tenant default
        $taxSettings = $order['tax'] ?? TenantContext::get(TenantContextKey::DEFAULT_TAX->value);

        $rentalFees = ThemeCache::remember($cacheKey, function () use ($order, $order_no) {
            $fees = [];

            // Get store context from the order - check both standard and delivery relations
            $stores = null;
            $allOrderStores = array_merge(
                array_values($order['order_has_stores'] ?? []),
                array_values($order['order_has_stores_delivery'] ?? [])
            );

            if (! empty($allOrderStores) && isset($allOrderStores[0]['store'])) {
                $stores = $allOrderStores[0]['store'];
            }

            // Fallback: If still no store, try to get store group from TenantContext
            if (! $stores) {
                //$stores = TenantContext::get(TenantContextKey::STORE->value);
            }

            // Get tax settings from the order, fallback to tenant default
            $taxSettings = $order['tax'] ?? TenantContext::get(TenantContextKey::DEFAULT_TAX->value);
            foreach ($order['products'] as $product) {
                $productId = $product['product_product_id'] ?? null;
                $fees[$productId] = [
                    'days' => 0,
                    'tier' => null,
                    'base_price' => 0.0,
                    'tax_amount' => 0.0,
                    'total_with_tax' => 0.0,
                ];

                // NEW: Handle both model-to-array formats (root columns vs 'defined' array)
                $item1 = $product['item_1'] ?? ($product['defined']['item_1'] ?? null);
                $item2 = $product['item_2'] ?? ($product['defined']['item_2'] ?? null);

                // Only calculate if product has rental dates
                if (! empty($item1) && ! empty($item2)) {
                    try {
                        // Use the proper rental fee calculation (which includes price tier matching)
                        $fees[$productId] = $this->calculateRentalFee(
                            $item1,
                            $item2,
                            $productId,
                            $product['quantity'] ?? 1,
                            $taxSettings,
                            $stores // Pass the store context
                        );
                    } catch (Exception $e) {
                        log_message('Rental fee enrichment failed for product: '.$productId, ['error' => $e->getMessage()]);
                    }
                }
            }

            return $fees;
        });

        // Apply cached rental fees to products and prepare for overall tax recalculation
        $itemsForTax = [];
        foreach ($order['products'] as &$product) {
            $productId = $product['product_product_id'] ?? null;
            $fee = $rentalFees[$productId] ?? [
                'days' => 0,
                'tier' => null,
                'base_price' => 0.0,
                'tax_amount' => 0.0,
                'total_with_tax' => 0.0,
            ];
            // Fuji Specific: Round the rental fee to the nearest integer.
            // Analysis shows that 'round' (nearest) matches the cart's ¥29,850 total, 
            // whereas 'ceil' produces ¥29,852.
            $roundingMode = 'round'; 
            $roundingUnit = 1;
            $fee['base_price'] = $this->roundToUnit($fee['base_price'], $roundingUnit, $roundingMode);
            
            // Ensure total_with_tax is also updated (for Alpine.js footer summation)
            // Since Fuji tax is 0%, total_with_tax should equal the rounded base_price.
            if (($taxSettings['tax_percentage'] ?? 0) == 0) {
                $fee['total_with_tax'] = $fee['base_price'];
                $fee['tax_amount'] = 0.0;
            } else {
                // If there were tax, we'd need to recalculate it here, 
                // but for now, we align with the 0% case.
                $fee['total_with_tax'] = $fee['base_price'] + ($fee['tax_amount'] ?? 0);
            }
            
            $product['rental_fee'] = $fee;

            $itemsForTax[] = [
                'amount' => (float) ($fee['base_price'] > 0 ? $fee['base_price'] : ($product['price'] * ($product['quantity'] ?? 1))),
                'tax' => $taxSettings,
            ];
        }
        // Use the same aggregation logic as the tax/calculate API
        $defaultScope = (string) ($taxSettings['apply_scope'] ?? 'total');

        $totalBreakdown = $this->calcMany(
            $itemsForTax,
            fn ($it) => (float) $it['amount'],
            fn ($it) => $it['tax'],
            ['defaultScope' => $defaultScope]
        );

        $order['tax_amount'] = (float) $totalBreakdown['tax'];
        $order['total_amount'] = (float) $totalBreakdown['total'];
        $order['subtotal'] = (float) $totalBreakdown['base'];

        log_message('Order enriched with rental fees', [
            'order_no' => $order_no,
            'subtotal' => $order['subtotal'],
            'tax' => $order['tax_amount'],
            'total' => $order['total_amount'],
            'product_count' => count($order['products'] ?? [])
        ]);
    }

    /**
     * @param  array<int, array{
     *   category_id:int,
     *   category_cd:string|null,
     *   category_name:string|null,
     *   category_type:string|null,
     *   updated_at?: string|Carbon|null,
     *   relations?:array<int, array{
     *     parent_category_id:int|null,
     *     child_category_id:int|null
     *   }>
     * }>  $categories
     * @return array{
     *   roots: array<int, array>,          // tree with children[]
     *   categories: array<int, array>,     // original (normalized)
     *   parents_of: array<int, int[]>      // id => [parentIds...]
     * }
     */
    public static function build(array $categories): array
    {
        // tenant-aware, versioned (via CategoryCache), input-stable key tail
        $tenant = current_tenant() ?? 'default';
        $sig = static::categoriesSignature($categories); // stable hash of the input
        $tail = sprintf('tenant:%s:category_tree:build:%s', $tenant, $sig);

        return CategoryCache::remember($tail, function () use ($categories) {
            // ---- Normalize + index ----
            $byId = [];
            foreach ($categories as $c) {
                $c['relations'] = array_values(
                    array_filter(
                        $c['relations'] ?? [],
                        fn ($r) => array_key_exists('parent_category_id', $r) && array_key_exists('child_category_id', $r),
                    ),
                );
                $byId[(int) $c['category_id']] = $c + [
                    'unique_key' => (string) ($c['unique_key'] ?? $c['category_id']),
                ];
            }

            // children_of[parentId] = [childId...]
            $children_of = [];
            // parents_of[childId]  = [parentId...]
            $parents_of = [];
            foreach ($byId as $id => $_) {
                $children_of[$id] = $children_of[$id] ?? [];
                $parents_of[$id] = $parents_of[$id] ?? [];
            }

            // ---- Build adjacency (supports "middle" relations like parent -> middle -> child) ----
            foreach ($byId as $cat) {
                $categoryId = (int) $cat['category_id'];
                foreach ($cat['relations'] as $rel) {
                    $pId = $rel['parent_category_id'];
                    $cId = $rel['child_category_id'];

                    if ($pId !== null && $cId !== null && $categoryId !== $pId && $categoryId !== $cId) {
                        // 3-node chain: parent -> (this category) -> child
                        if (isset($byId[$pId], $byId[$categoryId])) {
                            static::link($children_of, $parents_of, (int) $pId, $categoryId);
                        }
                        if (isset($byId[$categoryId], $byId[$cId])) {
                            static::link($children_of, $parents_of, $categoryId, (int) $cId);
                        }
                    } else {
                        // Normal 2-node link
                        $parentId = null;
                        $childId = null;
                        if ($pId !== null && $cId !== null) {
                            $parentId = (int) $pId;
                            $childId = (int) $cId;
                        } elseif ($pId !== null) {
                            $parentId = (int) $pId;
                            $childId = $categoryId;
                        } elseif ($cId !== null) {
                            $parentId = $categoryId;
                            $childId = (int) $cId;
                        }

                        if ($parentId !== null && $childId !== null && isset($byId[$parentId], $byId[$childId])) {
                            static::link($children_of, $parents_of, $parentId, $childId);
                        }
                    }
                }
            }

            // ---- Sort helpers (ja-JP, numeric) ----
            $collator = class_exists(\Collator::class) ? new \Collator('ja_JP@colNumeric=yes;colAlternate=shifted') : null;

            $cmp = function (array $a, array $b) use ($collator): int {
                // 1) Sort by display_order first (numeric comparison)
                $orderA = (int) ($a['display_order'] ?? 0);
                $orderB = (int) ($b['display_order'] ?? 0);
                if ($orderA !== $orderB) {
                    return $orderA <=> $orderB;
                }

                // 2) Then by category_cd (using collator for Japanese text)
                $sa = (string) ($a['category_cd'] ?? '');
                $sb = (string) ($b['category_cd'] ?? '');

                if ($collator) {
                    $r = $collator->compare($sa, $sb);
                    if ($r !== 0) {
                        return $r;
                    }
                } else {
                    $r = strnatcmp($sa, $sb);
                    if ($r !== 0) {
                        return $r;
                    }
                }

                // 3) Finally by category_name
                return strcmp((string) ($a['category_name'] ?? ''), (string) ($b['category_name'] ?? ''));
            };
            // ---- Find roots (no parents) ----
            $rootIds = [];
            foreach ($byId as $id => $_) {
                if (empty($parents_of[$id])) {
                    $rootIds[] = (int) $id;
                }
            }

            // ---- Build tree recursively ----
            $toNode = function (int $id) use (&$toNode, $byId, $children_of, $cmp): array {
                $node = $byId[$id];
                $kids = [];
                foreach ($children_of[$id] ?? [] as $childId) {
                    $kids[] = $toNode($childId);
                }
                if (! empty($kids)) {
                    usort($kids, $cmp);
                }
                $node['children'] = $kids;

                return $node;
            };

            $roots = [];
            foreach ($rootIds as $rid) {
                $roots[] = $toNode($rid);
            }
            if (! empty($roots)) {
                usort($roots, $cmp);
            }

            // Primary root is the first root after sorting (by display_order)
            $primaryRootId = ! empty($roots) ? (int) $roots[0]['category_id'] : null;

            return [
                'roots' => array_values($roots),
                'categories' => array_values($byId),
                'parents_of' => $parents_of,
                'primary_root_id' => $primaryRootId,
            ];
        });
    }

    /**
     * Build a compact, stable signature of the categories payload so we can cache
     * the computed tree. We only include fields that affect structure/sorting.
     *
     * @param  array<int, array>  $categories
     */
    private static function categoriesSignature(array $categories): string
    {
        // Normalize minimal info: id, updated_at, cd, name, display_order, and relation edges
        $rows = [];
        foreach ($categories as $c) {
            $id = (int) ($c['category_id'] ?? 0);
            $cd = (string) ($c['category_cd'] ?? '');
            $name = (string) ($c['category_name'] ?? '');
            $upd = (string) ($c['updated_at'] ?? '');
            $order = (int) ($c['display_order'] ?? 0);

            $edges = [];
            foreach ((array) ($c['relations'] ?? []) as $r) {
                $p = $r['parent_category_id'] ?? null;
                $h = $r['child_category_id'] ?? null;
                // store as "p:{pid}-c:{cid}" with nulls preserved; only pairs affect structure
                $edges[] = sprintf('p:%s-c:%s', $p === null ? 'null' : (int) $p, $h === null ? 'null' : (int) $h);
            }
            sort($edges, SORT_STRING);

            $rows[] = [
                'id' => $id,
                'cd' => $cd,
                'name' => $name,
                'upd' => $upd,
                'order' => $order,
                'edges' => $edges,
            ];
        }

        // sort rows by id to make signature order-independent
        usort($rows, fn ($a, $b) => $a['id'] <=> $b['id']);

        return md5(json_encode($rows, JSON_UNESCAPED_UNICODE));
    }

    private static function link(array &$children_of, array &$parents_of, int $parentId, int $childId): void
    {
        if (! in_array($childId, $children_of[$parentId] ?? [], true)) {
            $children_of[$parentId][] = $childId;
        }
        if (! in_array($parentId, $parents_of[$childId] ?? [], true)) {
            $parents_of[$childId][] = $parentId;
        }
    }
}
