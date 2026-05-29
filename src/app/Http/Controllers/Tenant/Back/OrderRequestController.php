<?php

namespace App\Http\Controllers\Tenant\Back;

use App\Enums\Permission;
use App\Enums\TenantContextKey;
use App\Http\Controllers\Controller;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\DynamicFormInput;
use App\Http\Inputs\StatusInput;
use App\Http\Inputs\StoreInput;
use App\Http\Inputs\SupplierInput;
use App\Http\Services\Tenant\Back\Json\DynamicFormService;
use App\Http\Services\Tenant\Back\Json\ProductMainCategoryService;
use App\Http\Services\Tenant\Back\Json\StatusService;
use App\Http\Services\Tenant\Back\Json\StoreService;
use App\Http\Services\Tenant\Back\Json\SupplierService;
use App\Http\Services\Tenant\Back\Json\WorkflowService;
use App\Http\Traits\SecureToken;
use App\Models\Tenant\Back\DynamicFormMain;
use App\Models\Tenant\Back\InvoiceToken;
use App\Models\Tenant\Back\Supplier;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Class HomeController
 *
 * Handles the tenant backend dashboard logic, particularly inventory overview.
 */
class OrderRequestController extends Controller
{
    use SecureToken;

    private DynamicFormService $dynamicService;

    private StatusService $statusService;

    private SupplierService $supplierService;

    private StoreService $storeService;

    private ProductMainCategoryService $mainService;

    private WorkflowService $workflowService;

    public function __construct(
        DynamicFormService $dynamicService,
        StatusService $statusService,
        StoreService $storeService,
        SupplierService $supplierService,
        ProductMainCategoryService $mainService,
        WorkflowService $workflowService,
    ) {
        $this->statusService = $statusService;
        $this->dynamicService = $dynamicService;
        $this->mainService = $mainService;

        $this->supplierService = $supplierService;
        $this->storeService = $storeService;
        $this->workflowService = $workflowService;
    }

    /**
     * Display the tenant home dashboard with low inventory products.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function index(Request $request)
    {
        $permissions = array_merge(Permission::defaultViewPermissions(), [Permission::VIEW_PROMO_HISTORY]);

        if (! has_any_permission($permissions)) {
            abort(404);
        }
        $user_id = current_user()->id;
        $user_id = $user_id ?? (current_user()?->id ?? 0);
        $currentUserIdJs = json_encode($user_id);
        $theme = include resource_path('views/tenant/Back/layouts/theme_vars.php');
        $btnBaseSm = 'inline-flex items-center rounded-md px-3 py-1.5 text-sm font-medium focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2';

        $btnLinkMuted = $theme['btnLink'] ?? "text-gray-700 hover:bg-gray-100 {$btnBaseSm}";
        $btnGhostUi = $theme['btnLink'] ?? "text-gray-700 hover:bg-gray-100 {$btnBaseSm}";

        $tHull = $theme['color'] ?? 'emerald';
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

        $btnOutlineNeutral = $theme['btnLink'] ?? "text-gray-700 hover:bg-gray-100 {$btnBaseSm}";
        $status_input = StatusInput::fromArray(['sort_order' => 'asc', 'per_page' => 'all', 'status_type' => '販促物']);
        $status_data = $this->statusService->index($status_input);

        if ($status_data instanceof Collection) {
            $status_data_array = $status_data->toArray();
        } elseif ($status_data instanceof LengthAwarePaginator) {
            $status_data_array = $status_data->items();
        } else {
            $status_data_array = [];
        }
        // 1) 既存の ID 群
        $all_status_ids = collect($status_data_array)->pluck('status_id')->map(fn ($id) => (int) $id)->values();

        $raw_status_tabs = TenantContext::get(TenantContextKey::ORDER_REQUEST_LIST_STATUS->value, []);
        if (empty($raw_status_tabs)) {
            $raw_status_tabs = $all_status_ids->all();
        }
        $status_tab_ids = collect($raw_status_tabs)->map(fn ($id) => (int) $id)->values();

        // 2) 並び順マップ（raw 指定順を維持）
        $orderMap = array_flip($status_tab_ids->all());

        // 3) 通常タブ群（raw の並び順にソート）
        $core_tabs = collect($status_data_array)
            ->filter(fn ($s) => in_array((int) ($s['status_id'] ?? ($s->status_id ?? null)), $status_tab_ids->all()))
            ->map(function ($s) {
                $id = is_array($s) ? $s['status_id'] ?? null : $s->status_id ?? null;
                $name = is_array($s) ? $s['status'] ?? '' : $s->status ?? '';

                return ['status_id' => (int) $id, 'status_name' => $name];
            })
            ->sortBy(fn ($t) => $orderMap[$t['status_id']] ?? PHP_INT_MAX)
            ->values();

        // 4) 「全て(0)」を先頭に付与（重複防止）
        $all_tab = collect([['status_id' => 0, 'status_name' => __('lang.status_all')]]);

        $status_tabs = $core_tabs
          // ->concat($core_tabs)
            ->unique('status_id') // 念のため重複除去
            ->values()
            ->all();

        $selected_status_id = collect($status_tabs)->first()['status_id'] ?? null;
        $table_cols = TenantContext::get(TenantContextKey::ORDER_REQUEST_TABLE_LIST->value, DynamicFormMain::allTableList());

        // ===== Store groups for current user (HQ use) =====
        $storesHasUsers = current_user()->stores()->with('store')->get();
        $storeGroupIds = $storesHasUsers
            ->map(fn ($s) => $s->store?->store_group_store_group_id)
            ->filter()
            ->unique()
            ->values();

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

        // showIf expression builder: if super → always true; else call the JS rule
        $ruleExpr = fn (?string $rule) => $isSuperRole ? 'true' : ($rule ? "{$rule}(record)" : 'true');

        // click expression builder (call your page module safely)
        $call = fn (string $name) => "(() => window.OrderListHandlers?.['{$name}']?.(record))()";

        $permissions = array_merge(Permission::defaultViewPermissions(), [Permission::VIEW_PROMO_HISTORY]);

        if (has_any_permission($permissions)) {
            $table_actions = [
                ['class' => $btnLinkMuted, 'icon' => 'fa fa-eye', 'label' => __('lang.action_details'), 'onClick' => '(() => { isDetailOpen = false; openDetail(record) })()'],
            ];
            // $table_actions[] = [
            //     'class' => $btnLinkMuted,
            //     'icon' => 'fa fa-file-invoice', // FontAwesome invoice icon
            //     'label' => __('lang.action_request_form'),
            //     'onClick' => '(() => { isDetailOpen = false; openInvoice(record) })()', // JS handler
            // ];
        }

        if (has_any_permission([Permission::PROMO_STORE_MANAGER_APPROVAL]) || $isSuperRole) {
            $label = has_any_permission([Permission::ADMIN, Permission::SUPPLIER]) ? __('lang.action_approve_reject_admin_store_manager') : __('lang.action_approve_reject');

            $table_actions[] = [
                'class' => $btnOutlineSuccess,
                'icon' => 'fa fa-check',
                'label' => $label,
                'onClick' => '(() => { isDetailOpen = false; approval_reject(record,"store_manager","approval") })()',
                'showIf' => $ruleExpr('storeManagerBtnVisible'),
            ];
        }

        if (has_any_permission([Permission::SUPPLIER, Permission::PROMO_SUPPLIER_APPROVAL]) || $isSuperRole) {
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
        if (has_any_permission([Permission::PROMO_HEADQUARTER_APPROVAL]) || $isSuperRole) {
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
        if (has_any_permission([Permission::PROMO_PROCESS_SHIPPING]) || $isSuperRole) {
            $label = has_any_permission([Permission::ADMIN, Permission::SUPPLIER]) ? __('lang.action_shipping_admin') : __('lang.action_shipping');
            $table_actions[] = [
                'class' => $btnOutlineSuccess,
                'icon' => 'fa fa-check',
                'label' => $label,
                'onClick' => '(() => { isDetailOpen = false; approval_reject(record,null,"delivery") })()',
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
        $header_js_defines = [];
        $order_status_all_rejected_ids = $this->workflowService->getRejectedStatusIds();

        $header_js_variables = [
            'store_groups_id' => $storeGroupIds,
            'order_selected_status_id' => $selected_status_id,
            'supplierIds' => $supplierIds,
            'currentUserId' => (int) $user_id,
            'hqStoreScopeIds' => $hqStoreScopeIds,
            'order_status_all_rejected_ids' => $order_status_all_rejected_ids,
        ];

        return view(
            'tenant.Back.order_request.index',
            compact(
                'header_js_variables',
                'header_js_defines',
                'status_tabs',
                'table_cols',
                'table_actions',
                'status_data_array',
            ),
        );
    }

    /**
     * Process widgets for dashboard statistics
     */
    public function create(Request $request, $tenant_name, $main_category_code)
    {
        $main_category = $this->mainService->show_cd($main_category_code);
        if (empty($main_category)) {
            abort(404);
        }
        $permissions = array_merge(Permission::defaultViewPermissions(), [Permission::CREATE_PROMO_REQUEST]);

        if (! has_any_permission($permissions)) {
            abort(404);
        }
        $toUrl = route('tenant.order_request.index', [
            'tenant' => current_tenant(),
        ]);
        $header_js_variables = ['main_category_id' => $main_category['id'], 'toUrl' => $toUrl];

        return view('tenant.Back.order_request.create', compact('header_js_variables'));
    }

    public function show_form_invoice(Request $request, string $tenant_name, int $id)
    {
        try {
            // ===== 1) Permission check (adjust permission as needed) =====
            // $permissions = [
            //   Permission::VIEW_DYNAMIC_FORM, // ← あれば
            //   // 他にも必要なら足す
            // ];

            // if (!has_any_permission($permissions)) {
            //   abort(Response::HTTP_FORBIDDEN);
            // }

            // ===== 2) Get DynamicFormMain payload via your existing show logic =====
            $input = new DynamicFormInput;
            // set anything needed on $input if your service requires
            $input->id = $id;

            // If form_show is on a service: $this->dynamicFormService->form_show(...)
            // If it's on this controller, just call $this->form_show(...)
            $form = $this->dynamicService->form_show($input, $id);

            if (empty($form) || $form instanceof Exception) {
                throw new Exception('form not found');
            }

            // ===== 3) Build minimal payload for validation token =====
            $payload = [
                'tenant' => $tenant_name,
                'dynamic_form_main_id' => $form['id'] ?? null,
                'dynamic_form_id' => $form['dynamic_form_id'] ?? null,
                'create_order_no' => $form['create_order_no'] ?? null,
                'issued_at' => now()->timestamp,
            ];

            // ----- Token + short barcode -----
            $validationToken = $this->encryptPayload($payload); // URL-safe encoded string
            $barcodeValue = $this->barcodeFromToken($validationToken); // short 22 chars, etc.

            // Save for later validation (reuse your InvoiceToken or create another model)
            InvoiceToken::updateOrCreate(
                ['code' => $barcodeValue],
                [
                    'token_hash' => hash('sha256', $validationToken),
                    'token_encrypted' => Crypt::encryptString($validationToken),
                    'order_no' => $form['create_order_no'] ?? '', // reuse column as "番号"
                ],
            );

            // ===== 4) Resolve invoice view (simple version) =====
            // You can later add tenant-specific override logic like in show_invoice()
            $invoice_view = 'tenant.Back.invoice.order_request_template'; // resources/views/tenant/Back/dynamic_form/invoice.blade.php

            if (! View::exists($invoice_view)) {
                // fallback to a default if needed
                $invoice_view = 'tenant.Back.invoice.order_request_template';
            }

            // ===== 5) Render invoice =====
            return view($invoice_view, [
                'form' => $form, // payload from form_show()
                'validationToken' => $validationToken,
                'barcodeValue' => $barcodeValue,
            ]);
        } catch (Exception $ex) {
            abort(Response::HTTP_NOT_FOUND);
        }
    }
}
