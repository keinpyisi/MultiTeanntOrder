<?php

namespace App\Http\Repositories\Tenant\Back\Json;

use App\Enums\DISK;
use App\Enums\Permission;
use App\Enums\Tenant;
use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\ProductMainCategoryInput;
use App\Http\Inputs\StatusInput;
use App\Http\Inputs\SupplierInput;
use App\Http\Inputs\WidgetInput;
use App\Http\Services\Tenant\Back\Json\ProductMainCategoryService;
use App\Http\Services\Tenant\Back\Json\StatusService;
use App\Http\Services\Tenant\Back\Json\SupplierService;
use App\Http\Traits\AccountingMonthHelper;
use App\Http\Traits\TracksActivityTrait;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\Dept;
use App\Models\Tenant\Back\DynamicFormData;
use App\Models\Tenant\Back\DynamicFormHasApprove;
use App\Models\Tenant\Back\DynamicFormMain;
use App\Models\Tenant\Back\DynamicFormMainStatus;
use App\Models\Tenant\Back\Order;
use App\Models\Tenant\Back\OrderApproveHistory;
use App\Models\Tenant\Back\OrderHasApprove;
use App\Models\Tenant\Back\OrderHasProduct;
use App\Models\Tenant\Back\OrderHasStatus;
use App\Models\Tenant\Back\OrderHasStore;
use App\Models\Tenant\Back\OrderLog;
use App\Models\Tenant\Back\ProductTenantDefine;
use App\Models\Tenant\Back\RecentActivity;
use App\Models\Tenant\Back\Status;
use App\Models\Tenant\Back\Store;
use App\Models\Tenant\Back\StoreMainCategoryPrice;
use App\Models\Tenant\Back\Supplier;
use App\Models\Tenant\Back\TenantLoginHistory;
use App\Models\Tenant\Back\User;
use App\Models\Tenant\Back\Workflow;
use App\Models\Tenant\Back\WorkflowStep;
use App\Support\PerformanceProfiler;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Class TaxRepository
 *
 * Handles CRUD operations and bulk imports for tax settings.
 */
class WidgetRepository
{
    use AccountingMonthHelper;
    use TracksActivityTrait;
    use UtalityTraits;

    private ?array $_cachedStoreIds = null;

    private ?array $_cachedMainCategoryIds = null;

    private ?array $_cachedDeptIds = null;

    private static array $_cachedWorkflowSteps = [];

    private StatusService $statusService;

    private SupplierService $supplierService;

    private ProductMainCategoryService $productMainCategoryService;

    public function __construct(
        StatusService $statusService,
        SupplierService $supplierService,
        ProductMainCategoryService $productMainCategoryService,
    ) {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->statusService = $statusService;
        $this->supplierService = $supplierService;
        $this->productMainCategoryService = $productMainCategoryService;

        if (current_tenant() == Tenant::FUJI->value) {
        }
    }

    // Name => Key
    private static $widgetLists = [
        '今月の発注件数' => 'monthly_order',
        '今月の発注金額' => 'monthly_usage',
        '【定番商品発注】今月の発注件数' => 'assigned_store_monthly_order',
        '【定番商品発注】店長承認まち件数' => 'store_manager_pending_monthly_order',
        '【販促物作成依頼】店長承認まち件数' => 'hansoku_store_manager_pending_monthly_order',
        '【定番商品発注】本部承認まち件数' => 'headquarter_pending_monthly_order',
        '【販促物作成依頼】本部承認まち件数' => 'hansoku_headquarter_pending_monthly_order',
        '【定番商品発注】業者承認まち件数' => 'supplier_pending_monthly_order',
        '【販促物作成依頼】業者承認まち件数' => 'hansoku_supplier_pending_monthly_order',
        '【定番商品発注】出荷まち件数' => 'delivery_pending_monthly_order',
        '【販促物作成依頼】出荷まち件数' => 'hansoku_delivery_pending_monthly_order',
        '【定番商品発注】未確認の却下件数' => 'unconfirmed_rejected_orders',
        '【販促物作成依頼】未確認の却下件数' => 'hansoku_unconfirmed_rejected_orders',
        '【販促物作成依頼】今月の依頼件数' => 'hansoku_monthly_requests_by_promotion_dept',
        // ToDo 開発必要
        // '今月の販促依頼' => 'monthly_request',
        // '今月の経費合計' => 'monthly_expenses',
        // '未処理件数' => 'number_of_unprocessed_cases',
    ];

    private static $widgetIcons = [
        'monthly_order' => 'fa-solid fa-file-invoice',
        'monthly_usage' => 'fa-solid fa-yen-sign',
        'assigned_store_monthly_order' => 'fa-solid fa-store',
        'store_manager_pending_monthly_order' => 'fa-solid fa-user-clock',
        'hansoku_store_manager_pending_monthly_order' => 'fa-solid fa-user-clock',
        'headquarter_pending_monthly_order' => 'fa-solid fa-building',
        'hansoku_headquarter_pending_monthly_order' => 'fa-solid fa-building',
        'supplier_pending_monthly_order' => 'fa-solid fa-hourglass-half',
        'hansoku_supplier_pending_monthly_order' => 'fa-solid fa-hourglass-half',
        'delivery_pending_monthly_order' => 'fa-solid fa-truck-fast',
        'hansoku_delivery_pending_monthly_order' => 'fa-solid fa-truck-fast',
        'unconfirmed_rejected_orders' => 'fa-solid fa-triangle-exclamation',
        'hansoku_unconfirmed_rejected_orders' => 'fa-solid fa-triangle-exclamation',
        'hansoku_monthly_requests_by_promotion_dept' => 'fa-solid fa-bullhorn',
        // 'number_of_unprocessed_cases' => 'fa-solid fa-spinner',
        // dynamic keys like status_1, status_2, etc., can have fallback or default icon
        'default' => 'fa-solid fa-chart-bar',
    ];

    private $chart_metrics = [
        [
            'label' => '発注件数の推移',
            'keys' => 'order_volume',
            'description' => '日・週・月ごとの発注数の推移',
            'type' => 'line',
            'duration' => 'daily',
            'permission' => [Permission::CHART_ORDER_VOLUME, Permission::ADMIN, Permission::SUPPLIER],
        ],
        [
            'label' => 'コスト内訳の推移',
            'keys' => 'cost_breakdown',
            'description' => 'カテゴリ別や日付別のコスト内訳',
            'type' => 'bar',
            'duration' => 'daily',
            'permission' => [Permission::CHART_COST_BREAKDOWN, Permission::ADMIN, Permission::SUPPLIER],
        ],
        [
            'label' => '見積 vs 実績コスト',
            'keys' => 'estimate_vs_actual',
            'description' => '予算と実支出の比較',
            'type' => 'bar',
            'duration' => 'daily',
            'permission' => [Permission::CHART_ESTIMATE_VS_ACTUAL, Permission::ADMIN, Permission::SUPPLIER],
        ],
        [
            'label' => 'ステータス別の注文数',
            'keys' => 'orders_by_status',
            'description' => '最新ステータス別の注文件数',
            'type' => 'pie',
            'duration' => 'daily',
            'permission' => [Permission::CHART_ORDERS_BY_STATUS, Permission::ADMIN, Permission::SUPPLIER],
        ],
        [
            'label' => '発注ログタイムライン',
            'keys' => 'log_timeline',
            'description' => 'システム発注のタイムライン表示',
            'type' => 'line',
            'duration' => 'daily',
            'permission' => [Permission::CHART_LOG_TIMELINE, Permission::ADMIN, Permission::SUPPLIER],
        ],
        [
            'label' => 'アクティビティタイムライン',
            'keys' => 'activity_timeline',
            'description' => 'ユーザー活動ログのタイムライン',
            'type' => 'line',
            'duration' => 'daily',
            'permission' => [Permission::CHART_ACTIVITY_TIMELINE, Permission::ADMIN, Permission::SUPPLIER],
        ],
        [
            'label' => 'アクティブ vs 非アクティブユーザー',
            'keys' => 'active_vs_idle',
            'description' => '期間内のユーザーの稼働状況',
            'type' => 'donut',
            'duration' => 'daily',
            'permission' => [Permission::CHART_ACTIVE_VS_IDLE, Permission::ADMIN, Permission::SUPPLIER],
        ],
        [
            'label' => '注文ライフサイクル',
            'keys' => 'order_lifecycle',
            'description' => '各注文の状態遷移のフロー',
            'type' => 'area',
            'duration' => 'daily',
            'permission' => [Permission::CHART_ORDER_LIFECYCLE, Permission::ADMIN, Permission::SUPPLIER],
        ],
        [
            'label' => '店舗ごとのコスト効率',
            'keys' => 'cost_efficiency',
            'description' => '1件あたりのコストなどを指標とした効率性分析',
            'type' => 'bar',
            'duration' => 'daily',
            'permission' => [Permission::CHART_COST_EFFICIENCY, Permission::ADMIN, Permission::SUPPLIER],
        ],
        [
            'label' => '承認遅延',
            'keys' => 'approval_delay',
            'description' => '申請から承認までにかかる平均時間',
            'type' => 'bar',
            'duration' => 'daily',
            'permission' => [Permission::CHART_APPROVAL_DELAY, Permission::ADMIN, Permission::SUPPLIER],
        ],
        [
            'label' => '承認詰まりポイント(ヒートマップ)',
            'keys' => 'order_approval_stuck_heatmap',
            'description' => '承認ステップ別の滞留状況を可視化',
            'type' => 'heatmap',
            'duration' => 'daily',
            'permission' => [Permission::CHART_ORDER_APPROVAL_STUCK_HEATMAP, Permission::ADMIN, Permission::SUPPLIER],
        ],
        [
            'label' => '承認ステップ遷移マップ(サンキー)',
            'keys' => 'order_workflow_transition_sankey',
            'description' => '承認ステップ遷移(前→次)の流れを可視化',
            'type' => 'sankey',
            'duration' => 'daily',
            'permission' => [Permission::CHART_ORDER_WORKFLOW_TRANSITION_SANKEY, Permission::ADMIN, Permission::SUPPLIER],
        ],
        [
            'label' => 'ワークフロー×商品主カテゴリ(トレemap)',
            'keys' => 'order_workflow_coverage_treemap',
            'description' => 'ワークフロー割当のカバレッジを可視化',
            'type' => 'treemap',
            'duration' => 'daily',
            'permission' => [Permission::CHART_ORDER_WORKFLOW_COVERAGE_TREEMAP, Permission::ADMIN, Permission::SUPPLIER],
        ],
        [
            'label' => '予算フラグ×承認結果(バブル)',
            'keys' => 'order_approval_outcomes_vs_budget_bubble',
            'description' => '予算フラグと承認結果の関係を可視化',
            'type' => 'bubble',
            'duration' => 'daily',
            'permission' => [Permission::CHART_ORDER_APPROVAL_OUTCOMES_VS_BUDGET_BUBBLE, Permission::ADMIN, Permission::SUPPLIER],
        ],
        [
            'label' => 'ログイン時間帯ヒートマップ',
            'keys' => 'tenant_login_heatmap',
            'description' => '時間帯ごとのアクセス傾向を可視化',
            'type' => 'heatmap',
            'duration' => 'daily',
            'permission' => [Permission::CHART_TENANT_LOGIN_HEATMAP, Permission::ADMIN, Permission::SUPPLIER],
        ],
        [
            'label' => '承認ステップ別の注文数',
            'keys' => 'order_workflow_step_distribution',
            'description' => '承認処理(オーダー)のステップ別件数',
            'type' => 'pie',
            'duration' => 'daily',
            'permission' => [Permission::CHART_ORDER_WORKFLOW_STEP_DISTRIBUTION, Permission::ADMIN, Permission::SUPPLIER],
        ],
        [
            'label' => '承認者別の承認負荷',
            'keys' => 'order_approver_workload',
            'description' => '承認者別の作業負荷(承認行数ベース)',
            'type' => 'pie',
            'duration' => 'daily',
            'permission' => [Permission::CHART_ORDER_APPROVER_WORKLOAD, Permission::ADMIN, Permission::SUPPLIER],
        ],
        [
            'label' => '承認ファネル(初回→最終)',
            'keys' => 'order_approval_funnel',
            'description' => '初回承認から最終承認までの通過状況',
            'type' => 'pie',
            'duration' => 'daily',
            'permission' => [Permission::CHART_ORDER_APPROVAL_FUNNEL, Permission::ADMIN, Permission::SUPPLIER],
        ],
        [
            'label' => '承認までの処理時間分布',
            'keys' => 'order_cycle_time_bins',
            'description' => '申請(受付)→承認までの処理時間分布',
            'type' => 'bar',
            'duration' => 'daily',
            'permission' => [Permission::CHART_ORDER_CYCLE_TIME_BINS, Permission::ADMIN, Permission::SUPPLIER],
        ],
        [
            'label' => '承認ステップ別の却下率',
            'keys' => 'order_rejection_rate_by_workflow_step',
            'description' => '各承認ステップで却下となった割合',
            'type' => 'bar',
            'duration' => 'daily',
            'permission' => [Permission::CHART_ORDER_REJECTION_RATE_BY_WORKFLOW_STEP, Permission::ADMIN, Permission::SUPPLIER],
        ],
        [
            'label' => 'ステップ滞在時間(平均)',
            'keys' => 'order_time_in_step_avg',
            'description' => '承認ステップごとの平均滞在時間',
            'type' => 'bar',
            'duration' => 'daily',
            'permission' => [Permission::CHART_ORDER_TIME_IN_STEP_AVG, Permission::ADMIN, Permission::SUPPLIER],
        ],
        [
            'label' => '承認ステップ遷移数',
            'keys' => 'order_workflow_transition_counts',
            'description' => '承認ステップの遷移(前→次)の件数',
            'type' => 'bar',
            'duration' => 'daily',
            'permission' => [Permission::CHART_ORDER_WORKFLOW_TRANSITION_COUNTS, Permission::ADMIN, Permission::SUPPLIER],
        ],
        [
            'label' => '店長承認率(ステップ別)',
            'keys' => 'order_store_manager_confirmed_rate_by_workflow_step',
            'description' => '各ステップでの店長承認率',
            'type' => 'bar',
            'duration' => 'daily',
            'permission' => [Permission::CHART_ORDER_STORE_MANAGER_CONFIRMED_RATE_BY_WORKFLOW_STEP, Permission::ADMIN, Permission::SUPPLIER],
        ],
        [
            'label' => '承認履歴密度',
            'keys' => 'order_approval_audit_density',
            'description' => '1注文あたりの承認履歴イベント数の分布',
            'type' => 'bar',
            'duration' => 'daily',
            'permission' => [Permission::CHART_ORDER_APPROVAL_AUDIT_DENSITY, Permission::ADMIN, Permission::SUPPLIER],
        ],
        [
            'label' => '通知設定がある承認フロー',
            'keys' => 'order_workflow_notification_usage',
            'description' => '通知設定がある承認フローの利用状況',
            'type' => 'pie',
            'duration' => 'daily',
            'permission' => [Permission::CHART_ORDER_WORKFLOW_NOTIFICATION_USAGE, Permission::ADMIN, Permission::SUPPLIER],
        ],
        [
            'label' => '販促依頼ステータス別件数',
            'keys' => 'dynamic_form_latest_status_distribution',
            'description' => '販促依頼の最新ステータス別件数',
            'type' => 'pie',
            'duration' => 'daily',
            'permission' => [Permission::CHART_DYNAMIC_FORM_LATEST_STATUS_DISTRIBUTION, Permission::ADMIN, Permission::SUPPLIER],
        ],
        [
            'label' => '販促承認ステップ別件数',
            'keys' => 'dynamic_form_workflow_step_distribution',
            'description' => '販促承認処理のステップ別件数',
            'type' => 'pie',
            'duration' => 'daily',
            'permission' => [Permission::CHART_DYNAMIC_FORM_WORKFLOW_STEP_DISTRIBUTION, Permission::ADMIN, Permission::SUPPLIER],
        ],
        [
            'label' => '販促承認までの処理時間分布',
            'keys' => 'dynamic_form_cycle_time_bins',
            'description' => '申請(受付)→承認までの処理時間分布(販促)',
            'type' => 'bar',
            'duration' => 'daily',
            'permission' => [Permission::CHART_DYNAMIC_FORM_CYCLE_TIME_BINS, Permission::ADMIN, Permission::SUPPLIER],
        ],
        [
            'label' => '部門別の却下率(販促)',
            'keys' => 'dynamic_form_rejection_rate_by_dept',
            'description' => '部門別の却下割合(販促)',
            'type' => 'bar',
            'duration' => 'daily',
            'permission' => [Permission::CHART_DYNAMIC_FORM_REJECTION_RATE_BY_DEPT, Permission::ADMIN, Permission::SUPPLIER],
        ],
        [
            'label' => '確認状況(販促)',
            'keys' => 'dynamic_form_confirmation_coverage',
            'description' => '確認フラグ(店長/本部/納品/業者)のカバレッジ',
            'type' => 'pie',
            'duration' => 'daily',
            'permission' => [Permission::CHART_DYNAMIC_FORM_CONFIRMATION_COVERAGE, Permission::ADMIN, Permission::SUPPLIER],
        ],
        [
            'label' => 'データ充足度と却下',
            'keys' => 'dynamic_form_data_completeness_vs_rejection',
            'description' => 'データの充足と却下の関係(概算)',
            'type' => 'pie',
            'duration' => 'daily',
            'permission' => [Permission::CHART_DYNAMIC_FORM_DATA_COMPLETENESS_VS_REJECTION, Permission::ADMIN, Permission::SUPPLIER],
        ],
    ];

    /**
     * Display a paginated listing of tax records with optional filtering and sorting.
     */
    public function index(WidgetInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $status_input = StatusInput::fromArray([
            'sort_order' => 'asc',
            'per_page' => 'all',
        ]);

        $status_data = $this->statusService->index($status_input);
        if (is_iterable($status_data)) {
            foreach ($status_data as $status) {
                // Safely extract values whether $status is an array or object
                $statusValue = null;
                $statusId = null;

                if (is_object($status)) {
                    $statusValue = $status->status ?? null;
                    $statusId = $status->status_id ?? null;
                } elseif (is_array($status)) {
                    $statusValue = $status['status'] ?? null;
                    $statusId = $status['status_id'] ?? null;
                }

                // Only set if both values are valid
                if (! empty($statusValue) && ! empty($statusId)) {
                    self::$widgetLists[$statusValue] = 'status_'.$statusId;
                }
            }
        } else {
            // Optionally log or handle unexpected type
            log_message('StatusService@index returned non-iterable result.', [
                'type' => gettype($status_data),
            ]);
        }
        // =========================
        // Product Main Category widgets (Monthly Usage)
        // =========================
        $productMainCategoryInput = ProductMainCategoryInput::fromArray([
            'per_page' => 'all',
            'sort_by' => 'sort_order',
            'sort_order' => 'asc',
        ]);

        $productMainCategories = $this->productMainCategoryService->index($productMainCategoryInput);

        // Normalize to iterable collection
        if (is_object($productMainCategories) && method_exists($productMainCategories, 'getCollection')) {
            $productMainCategories = $productMainCategories->getCollection();
        }

        foreach ($productMainCategories as $cat) {
            $catId = is_object($cat) ? $cat->id ?? null : $cat['id'] ?? null;
            $catName = is_object($cat) ? $cat->name ?? null : $cat['name'] ?? null;
            $catType = is_object($cat) ? $cat->type ?? null : $cat['type'] ?? null;
            $catCode = is_object($cat) ? $cat->code ?? null : $cat['code'] ?? null;

            if (! $catId || ! $catName || ! $catCode) {
                continue;
            }

            $prefix = match ($catType) {
                'product' => '【定番商品発注】',
                'dynamic_form' => '【販促物作成依頼】',
                default => null,
            };
            if (! $prefix) {
                continue;
            }

            // ✅ must match rename rule
            $label = $prefix.'今月の発注金額('.$catName.')';

            self::$widgetLists[$label] = 'monthly_usage_main_category_'.$catCode;
        }

        // Convert to array of ['id' => ..., 'label' => ...]
        $indexed = [];
        $tenantParam = ['tenant' => current_tenant()];
        $baseOrderUrl = route('tenant.order.index', $tenantParam);
        $baseHansokuUrl = route('tenant.order_request.index', $tenantParam);

        $allWorkflowSteps = WorkflowStep::query()->get();

        foreach (self::$widgetLists as $label => $id) {
            $icon = self::$widgetIcons[$id] ?? self::$widgetIcons['default'];
            $url = null;

            switch ($id) {
                // =========================
                // 1) 店長（store_manager）
                // =========================
                case 'store_manager_pending_monthly_order':
                case 'hansoku_store_manager_pending_monthly_order':
                    // hansoku 系だけ base を order_request にする
                    $baseUrl = str_starts_with($id, 'hansoku_') ? $baseHansokuUrl : $baseOrderUrl;

                    $blankStatusIds = $allWorkflowSteps
                        ->where('permission_type', 'store_manager')
                        ->where('step_type', 'approval')
                        ->whereNotNull('order_status_blank_id')
                        ->pluck('order_status_blank_id')
                        ->unique()
                        ->values()
                        ->all();

                    $matchedStatuses = $status_data->whereIn('status_id', $blankStatusIds);
                    $statusKeys = $matchedStatuses->pluck('status_id')->values()->all();

                    if (! empty($statusKeys)) {
                        $query = http_build_query(['status_key' => $statusKeys]);
                        $url = $baseUrl.'?'.$query;
                    } else {
                        $url = $baseUrl;
                    }
                    break;

                    // =========================
                    // 2) 本部（hq_manager）
                    // =========================
                case 'headquarter_pending_monthly_order':
                case 'hansoku_headquarter_pending_monthly_order':
                    $baseUrl = str_starts_with($id, 'hansoku_') ? $baseHansokuUrl : $baseOrderUrl;

                    $blankStatusIds = $allWorkflowSteps
                        ->where('permission_type', 'hq_manager')
                        ->where('step_type', 'approval')
                        ->whereNotNull('order_status_blank_id')
                        ->pluck('order_status_blank_id')
                        ->unique()
                        ->values()
                        ->all();

                    $matchedStatuses = $status_data->whereIn('status_id', $blankStatusIds);
                    $statusKeys = $matchedStatuses->pluck('status_id')->values()->all();

                    if (! empty($statusKeys)) {
                        $query = http_build_query(['status_key' => $statusKeys]);
                        $url = $baseUrl.'?'.$query;
                    } else {
                        $url = $baseUrl;
                    }
                    break;

                    // =========================
                    // 3) 納品先（supplier）
                    // =========================
                case 'supplier_pending_monthly_order':
                case 'hansoku_supplier_pending_monthly_order':
                    $baseUrl = str_starts_with($id, 'hansoku_') ? $baseHansokuUrl : $baseOrderUrl;

                    $blankStatusIds = $allWorkflowSteps
                        ->where('permission_type', 'supplier')
                        ->where('step_type', 'approval')
                        ->whereNotNull('order_status_blank_id')
                        ->pluck('order_status_blank_id')
                        ->unique()
                        ->values()
                        ->all();

                    $matchedStatuses = $status_data->whereIn('status_id', $blankStatusIds);
                    $statusKeys = $matchedStatuses->pluck('status_id')->values()->all();

                    if (! empty($statusKeys)) {
                        $query = http_build_query(['status_key' => $statusKeys]);
                        $url = $baseUrl.'?'.$query;
                    } else {
                        $url = $baseUrl;
                    }
                    break;

                    // =========================
                    // 4) 納品（delivery）
                    // =========================
                case 'delivery_pending_monthly_order':
                case 'hansoku_delivery_pending_monthly_order':
                    $baseUrl = str_starts_with($id, 'hansoku_') ? $baseHansokuUrl : $baseOrderUrl;

                    $blankStatusIds = $allWorkflowSteps
                        ->where('step_type', 'delivery')
                        ->whereNotNull('order_status_blank_id')
                        ->pluck('order_status_blank_id')
                        ->unique()
                        ->values()
                        ->all();

                    $matchedStatuses = $status_data->whereIn('status_id', $blankStatusIds);
                    $statusKeys = $matchedStatuses->pluck('status_id')->values()->all();

                    if (! empty($statusKeys)) {
                        $query = http_build_query(['status_key' => $statusKeys]);
                        $url = $baseUrl.'?'.$query;
                    } else {
                        $url = $baseUrl;
                    }
                    break;

                    // =========================
                    // 5) 却下未確認（共通）
                    // =========================
                case 'unconfirmed_rejected_orders':
                case 'hansoku_unconfirmed_rejected_orders':
                    // これは常に order.index 側
                    $baseUrl = str_starts_with($id, 'hansoku_') ? $baseHansokuUrl : $baseOrderUrl;

                    $rejectStatusIds = $allWorkflowSteps
                        ->whereNotNull('order_status_all_rejected_id')
                        ->pluck('order_status_all_rejected_id')
                        ->unique()
                        ->values()
                        ->all();

                    $matchedStatuses = $status_data->whereIn('status_id', $rejectStatusIds);
                    $statusKeys = $matchedStatuses->pluck('status_id')->values()->all();

                    if (! empty($statusKeys)) {
                        $query = http_build_query(['status_key' => $statusKeys]);
                        $url = $baseUrl.'?'.$query;
                    } else {
                        $url = $baseUrl;
                    }
                    break;

                case 'hansoku_monthly_requests_by_promotion_dept':
                    // 販促物作成依頼一覧
                    $url = $baseHansokuUrl;
                    break;

                    // =========================
                    // default
                    // =========================
                default:
                    $url = null;
                    break;
            }

            $designType = 'default';

            if (str_starts_with($id, 'monthly_usage_main_category_')) {
                $designType = 'monthly-category';
                $icon = 'fa-solid fa-layer-group';
            }

            $indexed[] = [
                'id' => $id,
                'url' => $url,
                'label' => $label,
                'icon' => $icon,
                'type' => $designType, // 👈 UI controller
            ];
        }

        return $indexed;
    }

    /**
     * Store a newly created widget setting.
     *
     * @return array|Exception
     */
    public function store(WidgetInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        // Handle single or multiple widget names
        $widget_keys = is_array($inputs->widget_name) ? $inputs->widget_name : [$inputs->widget_name];
        $widget_type = $inputs->widget_type;

        $tenantSettingPath = TenantContext::get(TenantContextKey::TENANT_NAME->value).'/settings';

        // Get current widgets or initialize to empty array
        $widgets = $this->getJson('widget.json', $tenantSettingPath, DISK::SETTING->value) ?? [];
        foreach ($widget_keys as $widget) {
            $widgets[] = [
                'type' => $widget_type,
                'key' => $widget,
            ];
        }

        // Save updated widgets
        $this->saveJson('widget.json', $widgets, $tenantSettingPath, DISK::SETTING->value);
        $this->addRecentActivity('ウィジェットを登録しました');

        // Optionally return or log success
        return $widget_keys;
    }

    /**
     * Display a specific widget record.
     *
     * @return array|Exception
     */
    public function show(WidgetInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $widget_type = $inputs->widget_type;

        $tenantSettingPath = TenantContext::get(TenantContextKey::TENANT_NAME->value).'/settings';
        $widgets = $this->getJson('widget.json', $tenantSettingPath, DISK::SETTING->value) ?? [];

        // Step 1: Filter widgets by type
        $filtered_widgets = array_filter($widgets, function ($widget) use ($widget_type) {
            return isset($widget['type'], $widget['key']) && $widget['type'] === $widget_type;
        });

        // Step 2: Build full key map (static + status)
        $widgetLabelToKey = self::$widgetLists;

        $status_input = StatusInput::fromArray([
            'sort_order' => 'asc',
            'per_page' => 'all',
        ]);
        $status_data = $this->statusService->index($status_input);

        $productMainCategoryInput = ProductMainCategoryInput::fromArray([
            'per_page' => 'all',
            'sort_by' => 'sort_order',
            'sort_order' => 'asc',
        ]);

        $productMainCategories = $this->productMainCategoryService->index($productMainCategoryInput);

        foreach ($status_data as $status) {
            $widgetLabelToKey[$status->status] = 'status_'.$status->status_id;
        }
        // Normalize to iterable collection (same as index())
        if (is_object($productMainCategories) && method_exists($productMainCategories, 'getCollection')) {
            $productMainCategories = $productMainCategories->getCollection();
        }

        foreach ($productMainCategories as $cat) {
            $catName = is_object($cat) ? $cat->name ?? null : $cat['name'] ?? null;
            $catType = is_object($cat) ? $cat->type ?? null : $cat['type'] ?? null;
            $catCode = is_object($cat) ? $cat->code ?? null : $cat['code'] ?? null;

            if (! $catName || ! $catCode) {
                continue;
            }

            $prefix = match ($catType) {
                'product' => '【定番商品発注】',
                'dynamic_form' => '【販促物作成依頼】',
                default => null,
            };
            if (! $prefix) {
                continue;
            }

            $label = $prefix.'今月の発注金額('.$catName.')';
            $widgetLabelToKey[$label] = 'monthly_usage_main_category_'.$catCode;
        }

        // Step 3: If nothing selected, fallback to first 4 keys
        if (empty($filtered_widgets)) {
            $first4Keys = array_slice(array_values($widgetLabelToKey), 0, 4);
            $filtered_widgets = array_map(fn ($key) => ['key' => $key, 'type' => $widget_type], $first4Keys);
        }
        // Step 4: Generate output
        $data = [];
        foreach ($filtered_widgets as $widget) {
            $key = $widget['key'] ?? '';
            // $labelToKey = self::$widgetLists;
            if (isset($widgetLabelToKey[$key])) {
                $data[$widgetLabelToKey[$key]] = $this->calculateWidget(
                    $widgetLabelToKey[$key],
                    $widgetLabelToKey,
                    $status_data,
                );
                $data[$widgetLabelToKey[$key]]['icon'] =
                  self::$widgetIcons[$widgetLabelToKey[$key]] ?? self::$widgetIcons['default'];
            } else {
                $data[$key] = $this->calculateWidget($key, $widgetLabelToKey, $status_data);
                $data[$key]['icon'] = self::$widgetIcons[$key] ?? self::$widgetIcons['default'];
            }
        }

        return $data;
    }

    /**
     * Calculate Widget Data Based On Keys.
     *
     * @param  string  $widget_key
     * @param  array  $widget_data
     * @param  Collection|array  $status_data  // must contain status_id,status
     * @return array
     */
    private function calculateWidget($widget_key, $widget_data, $status_data)
    {
        $created_user_id = null;
        $supplier_ids = [];

        // ---- permissions -> supplier / user scoping ----
        if (has_permission([Permission::ADMIN]) || has_permission([Permission::SUPPLIER])) {
            $supplier_ids = []; // admin/supplier: all suppliers
        } else {
            $permissions = current_user()->getAllPermissions();
            $supplierKeys = $permissions
                ->pluck('name')
                ->filter(fn ($name) => str_starts_with($name, Supplier::$prefix))
                ->unique()
                ->values();

            if ($supplierKeys->isNotEmpty()) {
                $suppliers = $this->supplierService->getBySupplierKeys(
                    SupplierInput::fromArray(['supplier_keys' => $supplierKeys->all()]),
                );
                $supplier_ids = $suppliers->pluck('supplier_id')->all();
            } else {
                // fallback: scope to creator
                $created_user_id = current_user()->id;
            }
        }

        $unit = '件';
        $price_unit = '円';
        $now = Carbon::now();
        $user = current_user();

        // ---- cache user context ----
        if ($this->_cachedMainCategoryIds === null) {
            $this->_cachedMainCategoryIds = $user
                ->productMainCategories()
                ->pluck('product_main_category_id')
                ->filter()
                ->unique()
                ->toArray();
        }
        $main_cat_ids = $this->_cachedMainCategoryIds;

        if ($this->_cachedDeptIds === null) {
            $this->_cachedDeptIds = $user->depts()
                ->pluck('dept_id')
                ->filter(fn ($v) => $v !== null)
                ->map(fn ($v) => (int) $v)
                ->unique()
                ->values()
                ->all() ?? [];
        }
        $deptIds = $this->_cachedDeptIds;

        if ($this->_cachedStoreIds === null) {
            $this->_cachedStoreIds = $user->stores()
                ->with('store')
                ->get()
                ->map(fn ($s) => $s->store->store_id ?? ($s->store_id ?? null))
                ->filter(fn ($v) => filled($v))
                ->unique()
                ->values()
                ->all();
        }
        $storeIdsFromUser = collect($this->_cachedStoreIds);

        if (empty(self::$_cachedWorkflowSteps)) {
            self::$_cachedWorkflowSteps = WorkflowStep::query()->get()->all();
        }
        $allWorkflowSteps = collect(self::$_cachedWorkflowSteps);

        $filters = is_array($widget_data['filters'] ?? null) ? $widget_data['filters'] : [];
        // 2) Candidate IDs from request filters (now highest priority so API callers can override user stores)
        $storeIdsFromFilters = collect($filters['storeIds'] ?? [])
            ->filter(fn ($v) => filled($v))
            ->map(fn ($v) => (string) $v) // normalize type if needed
            ->unique()
            ->values();

        // 3) Final precedence: filters > user > none
        $finalStoreIds = $storeIdsFromFilters->isNotEmpty()
          ? $storeIdsFromFilters
          : ($storeIdsFromUser->isNotEmpty()
            ? $storeIdsFromUser
            : collect());

        // ---- base query: keep light columns + needed relations ----
        $baseQuery = Order::active()
            ->select(['order_id', 'user_id', 'updated_at', 'total_cost'])
            ->with([
                // only single current status row
                'latestActiveStatus' => function ($q) {
                    $q->select([
                        'order_has_status.order_status_id',
                        'order_has_status.order_order_id',
                        'order_has_status.status_status_id',
                        'order_has_status.updated_at',
                        'order_has_status.del_flag',
                    ]);
                },

                'latestActiveStatus.status:status_id,status,status_type',

                // your product eager loads (kept as-is, but narrowed where possible)
                'products' => function ($q) {
                    // ここは order_has_product の列だけ
                    $q->select([
                        'product_order_id',
                        'order_order_id',
                        'product_product_id',
                        'hq_confirmed',
                        'supplier_confirmed',
                        'quantity',
                        'delivery_date',
                    ]);
                },

                'products.product' => function ($q) use ($supplier_ids) {
                    // ここが product テーブル
                    $q->select([
                        'product_id',
                        'product_name',
                        'chirashi_id',
                        'chirashi_thumbnail',
                        'size',
                        'supplier_supplier_id',
                        'product_cd',
                        'shipping_days',
                        'lots',
                        'material',
                        'product_status_product_status_id',
                    ])
                        ->when(! empty($supplier_ids), fn ($qq) => $qq->whereIn('supplier_supplier_id', $supplier_ids))
                        ->with([
                            'product_categories' => function ($q) {
                                /* ここはそのまま */
                            },
                            'tenantDefine:product_tenant_define_id,product_product_id,'.
                            implode(',', array_map(fn ($i) => "item_$i", range(1, ProductTenantDefine::total_items))),
                            'supplier:supplier_id,supplier_name',
                            'status:product_status_id,product_status',
                            'images:product_image_id,image_image_id,product_product_id',
                            'images.image:image_id,image_filename,dl_file,image_size',
                        ]);
                },
            ])
          // product presence + supplier scope（発注行の supplier と商品マスタの supplier のどちらかが一致すれば対象。業者キー権限のみのユーザーは $supplier_ids が埋まる）
            ->when(
                ! empty($supplier_ids),
                function ($q) use ($supplier_ids) {
                    $ids = array_values(array_filter(array_map('intval', (array) $supplier_ids), fn ($v) => $v > 0));
                    if ($ids === []) {
                        $q->whereHas('products.product', function ($pq) {
                            // no-op: 注文に明細があることのみ
                        });

                        return;
                    }
                    $q->where(function ($outer) use ($ids) {
                        $outer
                            ->whereHas('products', fn ($qq) => $qq->whereIn('supplier_supplier_id', $ids))
                            ->orWhereHas('products.product', fn ($pq) => $pq->whereIn('supplier_supplier_id', $ids));
                    });
                },
                function ($q) {
                    $q->whereHas('products.product', function ($pq) {
                        // no-op: 注文に明細があることのみ（ADMIN / サプライヤー権限など supplier_ids 空のとき）
                    });
                },
            )
            ->when(isset($finalStoreIds) && $finalStoreIds->isNotEmpty(), function ($q) use ($finalStoreIds) {
                $q->whereHas('order_has_stores', function ($sub) use ($finalStoreIds) {
                    $sub->whereIn('store_store_id', $finalStoreIds)->where('store_delivery', false);
                });
            })
            ->when(! empty($main_cat_ids), function ($q) use ($main_cat_ids) {
                $q->whereIn('product_main_category_id', $main_cat_ids);
            })
            ->when(! empty($deptIds), function ($q) use ($deptIds) {
                $q->whereHas('products.product.depts', function ($sub) use ($deptIds) {
                    $sub->whereIn('dept_id', $deptIds);
                });
            });

        $baseHansokuQuery = DynamicFormMain::query()
            ->when(! empty($supplier_ids), fn ($qq) => $qq->whereIn('supplier_supplier_id', (array) $supplier_ids))
            ->when(! empty($deptIds), fn ($qq) => $qq->whereIn('dept_dept_id', (array) $deptIds))
            ->when(! empty($main_cat_ids), function ($qq) use ($main_cat_ids) {
                $qq->whereHas('form.mainCategory', function ($mm) use ($main_cat_ids) {
                    $mm->whereIn('product_main_category_id', $main_cat_ids);
                });
            });

        if (has_any_permission([Permission::VIEW_CREATED_USER_DATA_ONLY]) && $created_user_id) {
            $baseQuery->where('user_id', (int) $created_user_id);
        }
        // -----------------------------
        // 共通初期値
        // -----------------------------
        $now = Carbon::now();
        $thisMonthStart = $now->copy()->startOfMonth();
        $thisMonthEnd = $now->copy()->endOfMonth();

        $lastMonthStart = $now->copy()->subMonths(2)->startOfMonth();
        $lastMonthEnd = $now->copy()->subMonths(2)->endOfMonth();

        $result = [
            'this_month' => 0,
            'last_month' => 0,
        ];

        if (str_starts_with($widget_key, 'status_')) {
            // resolve $statusId (your current code is fine)
            $label = array_search($widget_key, $widget_data, true);
            $statusRow = collect($status_data)->firstWhere('status', $label);
            if (! $statusRow) {
                return ['widget_key' => $widget_key, 'count' => 0, 'diff' => '+0件', 'unit' => '件'];
            }
            $statusId = (int) ($statusRow['status_id'] ?? ($statusRow->status_id ?? 0));

            // try Mermaid 11 mapping
            $flowCount = $this->countOrdersForFlowStatus($statusId);

            if ($flowCount >= 0) {
                return [
                    'widget_key' => $widget_key,
                    'count' => (int) $flowCount, // ← now counting DISTINCT orders
                    'diff' => '+0件',
                    'unit' => '件',
                ];
            }

            // default (non-Mermaid statuses): your existing latestActiveStatus logic
            $scoped = (clone $baseQuery)->whereHas('latestActiveStatus', fn ($q) => $q->where('status_status_id', $statusId));
            $thisCount = $scoped->count();

            return [
                'widget_key' => $widget_key,
                'count' => $thisCount,
                'diff' => '+0件',
                'unit' => '件',
            ];
        }
        /*
  |--------------------------------------------------------------------------
  | ② PRODUCT MAIN CATEGORY MONTHLY USAGE
  |    monthly_usage_main_category_{code}
  |--------------------------------------------------------------------------
  */
        if (str_starts_with($widget_key, 'monthly_usage_main_category_')) {
            // -----------------------------
            // カテゴリ取得（Service 経由）
            // -----------------------------
            $code = str_replace('monthly_usage_main_category_', '', $widget_key);

            $category = $this->productMainCategoryService->show_cd($code);
            if (empty($category)) {
                return $result; // 安全に空返却
            }

            $categoryId = $category['id'];
            $widgetBaseQuery = Order::active()
              // ✅ invoice 側に accounting_date がある前提で、請求日が入ってる注文だけ対象にする
                ->whereHas('invoices', function ($inv) {
                    $inv->whereNotNull('accounting_date');
                })
                ->when(! empty($supplier_ids), function ($q) use ($supplier_ids) {
                    $q->whereHas('products.product', function ($sub) use ($supplier_ids) {
                        $sub->whereIn('supplier_supplier_id', $supplier_ids);
                    });
                })
                ->when(isset($finalStoreIds) && $finalStoreIds->isNotEmpty(), function ($q) use ($finalStoreIds) {
                    $q->whereHas('order_has_stores', function ($sub) use ($finalStoreIds) {
                        $sub->whereIn('store_store_id', $finalStoreIds)->where('store_delivery', false);
                    });
                })
                ->when(! empty($categoryId), function ($q) use ($categoryId) {
                    $q->where('product_main_category_id', $categoryId);
                })
                ->when(! empty($deptIds), function ($q) use ($deptIds) {
                    $q->whereHas('products.product.depts', function ($sub) use ($deptIds) {
                        $sub->whereIn('dept_id', $deptIds);
                    });
                });
            // if($category['id'] == 2){
            //   dd((clone $widgetBaseQuery)->get());
            // }
            // -----------------------------
            // 今月（cutoff ルールで決める月）
            //   - テナント設定が未ロード / 未設定の場合でも
            //     getDashboardCutOffDay() 経由で必ず 1〜28 の
            //     有効な締め日になるようにする
            // -----------------------------
            $cutOffDay = $this->getDashboardCutOffDay(current_tenant());

            // 現在の締め日ルールに基づく「利用期間」（例: 締め日20日の場合）
            //  - 3/13 → 2/21〜3/20（= 3月利用）
            //  - 3/21 → 3/21〜4/20（= 4月利用）
            $today = CarbonImmutable::now();
            [$rangeStart, $rangeEnd] = $this->monthRangeByCutoff($today, $cutOffDay);

            // 直前の1期間分（前月利用分）も同じロジックで算出
            $previousAnchor = $today->subMonthNoOverflow();
            [$lastRangeStart, $lastRangeEnd] = $this->monthRangeByCutoff($previousAnchor, $cutOffDay);

            $thisMonthTotal = (clone $widgetBaseQuery)
                ->whereHas('invoices', function ($inv) use ($rangeStart, $rangeEnd) {
                    $inv->whereBetween('accounting_date', [$rangeStart->toDateString(), $rangeEnd->toDateString()]);
                })
                ->sum('total_cost');

            $lastMonthTotal = (clone $widgetBaseQuery)
                ->whereHas('invoices', function ($inv) use ($lastRangeStart, $lastRangeEnd) {
                    $inv->whereBetween('accounting_date', [$lastRangeStart->toDateString(), $lastRangeEnd->toDateString()]);
                })
                ->sum('total_cost');
            $accountingMonth = $this->resolveAccountingMonth(now(), $cutOffDay);

            // Dynamic budget calculation: Sum price from StoreMainCategoryPrice for assigned stores and accounting month
            $budgetQuery = StoreMainCategoryPrice::where('product_main_category_id', (int) $categoryId)
                ->where('year_month', $accountingMonth);

            // If user is not admin and has specific store assignments, filter by those stores
            if (! has_permission([Permission::ADMIN]) && $finalStoreIds->isNotEmpty()) {
                $budgetQuery->whereIn('store_store_id', $finalStoreIds);
            }

            $budget = $budgetQuery->sum('price');

            return [
                'this_month' => (int) $thisMonthTotal,
                'last_month' => (int) $lastMonthTotal,
                'budget' => $budget,
                'this' => [$rangeStart->toDateString(), $rangeEnd->toDateString()],
                'last' => [$lastRangeStart->toDateString(), $lastRangeEnd->toDateString()],
            ];
        }

        // ---- other widgets ----
        switch ($widget_key) {
            case 'monthly_order':
                // This month
                $thisMonthOrders = (clone $baseQuery)
                    ->whereYear('updated_at', $now->year)
                    ->whereMonth('updated_at', $now->month)
                    ->count();

                $thisMonthHansoku = (clone $baseHansokuQuery)
                    ->whereYear('updated_at', $now->year)
                    ->whereMonth('updated_at', $now->month)
                    ->count();

                $thisMonthCount = $thisMonthOrders + $thisMonthHansoku;

                // Last month
                $lastMonth = $now->copy()->subMonth();

                $lastMonthOrders = (clone $baseQuery)
                    ->whereYear('updated_at', $lastMonth->year)
                    ->whereMonth('updated_at', $lastMonth->month)
                    ->count();

                $lastMonthHansoku = (clone $baseHansokuQuery)
                    ->whereYear('updated_at', $lastMonth->year)
                    ->whereMonth('updated_at', $lastMonth->month)
                    ->count();

                $lastMonthCount = $lastMonthOrders + $lastMonthHansoku;

                // Diff
                $diff = $thisMonthCount - $lastMonthCount;
                $diffLabel = ($diff >= 0 ? '+' : '').$diff.$unit;

                return [
                    'widget_key' => $widget_key,
                    'count' => $thisMonthCount,
                    'diff' => $diffLabel,
                    'unit' => $unit,
                ];

            case 'monthly_usage':
                $thisMonthTotal = (clone $baseQuery)->whereMonth('updated_at', $now->month)->sum('total_cost');

                $lastMonth = $now->copy()->subMonth();
                $lastMonthTotal = (clone $baseQuery)
                    ->whereYear('updated_at', $lastMonth->year)
                    ->whereMonth('updated_at', $lastMonth->month)
                    ->sum('total_cost');

                $diff = $thisMonthTotal - $lastMonthTotal;
                $diffLabel = ($diff >= 0 ? '+' : '').number_format($diff).$price_unit;

                return [
                    'widget_key' => $widget_key,
                    'count' => number_format($thisMonthTotal),
                    'diff' => $diffLabel,
                    'unit' => $price_unit,
                ];

            case 'number_of_unprocessed_cases':
                $unprocessedStatusId = 1;

                // ---- This month ----
                $thisMonthOrders = (clone $baseQuery)
                    ->when($created_user_id, fn ($q) => $q->where('user_id', (int) $created_user_id))
                    ->whereYear('updated_at', $now->year)
                    ->whereMonth('updated_at', $now->month)
                    ->whereHas('latestActiveStatus', fn ($q) => $q->where('status_status_id', $unprocessedStatusId))
                    ->count();

                $thisMonthHansoku = (clone $baseHansokuQuery)
                    ->when($created_user_id, fn ($q) => $q->where('user_id', (int) $created_user_id))
                    ->whereYear('updated_at', $now->year)
                    ->whereMonth('updated_at', $now->month)
                    ->whereHas('latestStatusLink', fn ($q) => $q->where('status_status_id', $unprocessedStatusId))
                    ->count();

                $thisMonthCount = $thisMonthOrders + $thisMonthHansoku;

                // ---- Last month ----
                $lastMonth = $now->copy()->subMonth();

                $lastMonthOrders = (clone $baseQuery)
                    ->when($created_user_id, fn ($q) => $q->where('user_id', (int) $created_user_id))
                    ->whereYear('updated_at', $lastMonth->year)
                    ->whereMonth('updated_at', $lastMonth->month)
                    ->whereHas('latestActiveStatus', fn ($q) => $q->where('status_status_id', $unprocessedStatusId))
                    ->count();

                $lastMonthHansoku = (clone $baseHansokuQuery)
                    ->when($created_user_id, fn ($q) => $q->where('user_id', (int) $created_user_id))
                    ->whereYear('updated_at', $lastMonth->year)
                    ->whereMonth('updated_at', $lastMonth->month)
                    ->whereHas('latestStatusLink', fn ($q) => $q->where('status_status_id', $unprocessedStatusId))
                    ->count();

                $lastMonthCount = $lastMonthOrders + $lastMonthHansoku;

                // ---- Diff ----
                $diff = $thisMonthCount - $lastMonthCount;
                $diffLabel = ($diff >= 0 ? '+' : '').$diff.$unit; // $unit = '件' など

                return [
                    'widget_key' => $widget_key,
                    'count' => $thisMonthCount,
                    'diff' => $diffLabel,
                    'unit' => $unit,
                ];

            case 'assigned_store_monthly_order':
                // 担当店舗が発注した数 (Number of orders placed by the assigned store)
                $unit = '件';

                // 1) Resolve store IDs in the current user's scope
                $storeIds = $this->resolveAssignedStoreIds(); // returns int[] or collection

                // 2) Base = your common baseQuery + 担当店舗 filter
                //    baseQuery already has: active(), supplier_ids, main_cat_ids, deptIds, finalStoreIds (if any), etc.
                $storeScopedBaseQuery = (clone $baseQuery)->when(! empty($storeIds), function ($query) use ($storeIds) {
                    $query->whereHas('order_has_stores', function ($q) use ($storeIds) {
                        $q->whereIn('store_store_id', $storeIds)->where('store_delivery', false); // or del_flag if that's your active flag
                    });
                });

                // 3) This month
                $thisMonthCount = (clone $storeScopedBaseQuery)
                    ->whereYear('updated_at', $now->year)
                    ->whereMonth('updated_at', $now->month)
                    ->count();

                // 4) Last month
                $lastMonth = $now->copy()->subMonth();

                $lastMonthCount = (clone $storeScopedBaseQuery)
                    ->whereYear('updated_at', $lastMonth->year)
                    ->whereMonth('updated_at', $lastMonth->month)
                    ->count();

                // 5) Diff
                $diff = $thisMonthCount - $lastMonthCount;
                $diffLabel = ($diff >= 0 ? '+' : '').$diff.$unit;

                return [
                    'widget_key' => $widget_key,
                    'count' => $thisMonthCount,
                    'diff' => $diffLabel,
                    'unit' => $unit,
                ];

            case 'store_manager_pending_monthly_order':
                $unit = '件';

                // 1) Assigned stores in current user scope
                $storeIds = $this->resolveAssignedStoreIds(); // int[] or collection

                // 2) Blank-status IDs for store_manager approval steps
                $storeManagerBlankStatusIds = $allWorkflowSteps
                    ->where('permission_type', 'store_manager')
                    ->where('step_type', 'approval')
                    ->whereNotNull('order_status_blank_id')
                    ->pluck('order_status_blank_id')
                    ->unique()
                    ->values()
                    ->all();

                if (empty($storeManagerBlankStatusIds)) {
                    return [
                        'widget_key' => $widget_key,
                        'count' => 0,
                        'diff' => '+0'.$unit,
                        'unit' => $unit,
                    ];
                }

                // 3) Optional: workflow name filter (if you want to scope to specific flows)
                $workflowNames = null; // or resolveProductCategoryNames() などを入れる

                // 4) Base = your common baseQuery + 担当店舗 + workflow + blank-status
                /** @var Carbon $now */
                $storeManagerBase = (clone $baseQuery)
                  // 担当店舗フィルタ
                    ->when(! empty($storeIds), function ($query) use ($storeIds) {
                        $query->whereHas('order_has_stores', function ($q) use ($storeIds) {
                            $q->whereIn('store_store_id', $storeIds)->where('del_flag', OrderHasStore::STATUS_ACTIVE);
                            // or ->where('store_delivery', false); if that’s your “normal” flag
                        });
                    })

                  // 任意のワークフロー名フィルタ
                    ->when(! empty($workflowNames), function ($q) use ($workflowNames) {
                        $q->whereHas('mainCategory.workflow', function ($qq) use ($workflowNames) {
                            $qq->whereIn('name', $workflowNames);
                        });
                    })

                  // 最新ステータスが「store_manager の blank status」に含まれるもの
                    ->whereHas('latestActiveStatus', function ($q) use ($storeManagerBlankStatusIds) {
                        $q->whereIn('status_status_id', $storeManagerBlankStatusIds);
                    })
                  // ② ただし「全商品 rejected=true」の注文は除外
                  //     = rejected=false が1つでも存在する注文だけを残す
                    ->whereHas('products', function ($qq) {
                        $qq->where('rejected', false);
                    });

                // ---- 3 Months Rolling Window ----
                $threeMonthsStart = $now->copy()->subMonths(2)->startOfMonth();

                // 5) This period (last 3 months)
                $thisMonthCount = (clone $storeManagerBase)
                    ->where('updated_at', '>=', $threeMonthsStart)
                    ->count();

                // 6) Comparison period (3 months before that)
                $prevThreeMonthsStart = $now->copy()->subMonths(5)->startOfMonth();
                $prevThreeMonthsEnd = $now->copy()->subMonths(3)->endOfMonth();

                $lastMonthCount = (clone $storeManagerBase)
                    ->whereBetween('updated_at', [$prevThreeMonthsStart, $prevThreeMonthsEnd])
                    ->count();

                // 7) Diff
                $diff = $thisMonthCount - $lastMonthCount;
                $diffLabel = ($diff >= 0 ? '+' : '').$diff.$unit;

                return [
                    'widget_key' => $widget_key,
                    'count' => $thisMonthCount,
                    'diff' => $diffLabel,
                    'unit' => $unit,
                ];

            case 'hansoku_store_manager_pending_monthly_order':
                $unit = '件';

                // 1) Workflow name filter: from DynamicFormMainCategory assigned to this user
                //    （必要になったら実装）例: $workflowNames = $this->resolveHansokuWorkflowNames();
                $workflowNames = null; // array<string> or null

                // 2) Blank-status IDs for store_manager steps
                $storeManagerBlankStatusIds = $allWorkflowSteps
                    ->where('permission_type', 'store_manager')
                    ->where('step_type', 'approval')
                    ->whereNotNull('order_status_blank_id')
                    ->pluck('order_status_blank_id')
                    ->unique()
                    ->values()
                    ->all();

                if (empty($storeManagerBlankStatusIds)) {
                    return [
                        'widget_key' => $widget_key,
                        'count' => 0,
                        'diff' => '+0'.$unit,
                        'unit' => $unit,
                    ];
                }

                /** @var Carbon $now */
                // $now は他の widget と同様、このメソッドの上部で定義済み想定
                // $now = Carbon::now();

                // 3) Base = $baseHansokuQuery + workflow 名 + store_manager blank status
                $hansokuStoreManagerBase = (clone $baseHansokuQuery)
                  // 任意のワークフロー名フィルタ
                    ->when(! empty($workflowNames), function ($q) use ($workflowNames) {
                        $q->whereHas('form.mainCategory.workflow', function ($qq) use ($workflowNames) {
                            $qq->whereIn('name', $workflowNames);
                        });
                    })
                  // 最新ステータスが store_manager 用 blank-status のいずれか
                    ->whereHas('latestStatusLink', function ($q) use ($storeManagerBlankStatusIds) {
                        $q->whereIn('status_status_id', $storeManagerBlankStatusIds);
                    });

                // ---- 3 Months Rolling Window ----
                $threeMonthsStart = $now->copy()->subMonths(2)->startOfMonth();

                // 4) This period (last 3 months)
                $thisMonthCount = (clone $hansokuStoreManagerBase)
                    ->where('updated_at', '>=', $threeMonthsStart)
                    ->count();

                // 5) Comparison period (3 months before that)
                $prevThreeMonthsStart = $now->copy()->subMonths(5)->startOfMonth();
                $prevThreeMonthsEnd = $now->copy()->subMonths(3)->endOfMonth();

                $lastMonthCount = (clone $hansokuStoreManagerBase)
                    ->whereBetween('updated_at', [$prevThreeMonthsStart, $prevThreeMonthsEnd])
                    ->count();

                // 6) Diff
                $diff = $thisMonthCount - $lastMonthCount;
                $diffLabel = ($diff >= 0 ? '+' : '').$diff.$unit;

                return [
                    'widget_key' => $widget_key,
                    'count' => $thisMonthCount,
                    'diff' => $diffLabel,
                    'unit' => $unit,
                ];
            case 'headquarter_pending_monthly_order':
                $unit = '件';

                // Product main categories + workflow names for HQ scope
                $productMainCategoryIds = $this->resolveProductCategoryID(); // int[]
                $workflowNames = $this->resolveProductCategoryNames(); // string[]

                // HQ sees orders of assigned stores (same helper as others)
                $storeIds = $this->resolveAssignedStoreIds(); // int[] or collection

                // Blank-status IDs for HQ manager steps (pending)
                $hqManagerBlankStatusIds = $allWorkflowSteps
                    ->where('permission_type', 'hq_manager')
                    ->where('step_type', 'approval')
                    ->whereNotNull('order_status_blank_id')
                    ->pluck('order_status_blank_id')
                    ->unique()
                    ->values()
                    ->all();

                if (empty($hqManagerBlankStatusIds)) {
                    return [
                        'widget_key' => $widget_key,
                        'count' => 0,
                        'diff' => '+0'.$unit,
                        'unit' => $unit,
                    ];
                }

                // Base = your common baseQuery + HQ-specific filters
                $hqBase = (clone $baseQuery)
                  // 担当店舗フィルタ（HQが見られる店舗）
                    ->when(! empty($storeIds), function ($query) use ($storeIds) {
                        $query->whereHas('order_has_stores', function ($q) use ($storeIds) {
                            $q->whereIn('store_store_id', $storeIds)->where('del_flag', OrderHasStore::STATUS_ACTIVE);
                            // or ->where('store_delivery', false) if that's your "normal" flag
                        });
                    })
                  // プロダクトメインカテゴリ
                    ->when(! empty($productMainCategoryIds), function ($q) use ($productMainCategoryIds) {
                        $q->whereIn('product_main_category_id', $productMainCategoryIds);
                    })
                  // ワークフロー名（カテゴリ毎ワークフロー）
                    ->when(! empty($workflowNames), function ($q) use ($workflowNames) {
                        $q->whereHas('mainCategory.workflow', function ($qq) use ($workflowNames) {
                            $qq->whereIn('name', $workflowNames);
                        });
                    })
                  // 最新ステータスが HQ 向け blank-status（=未処理）
                    ->whereHas('latestActiveStatus', function ($q) use ($hqManagerBlankStatusIds) {
                        $q->whereIn('status_status_id', $hqManagerBlankStatusIds);
                    })
                  // ② ただし「全商品 rejected=true」の注文は除外
                  //     = rejected=false が1つでも存在する注文だけを残す
                    ->whereHas('products', function ($qq) {
                        $qq->where('rejected', false);
                    });

                // ---- 3 Months Rolling Window ----
                $threeMonthsStart = $now->copy()->subMonths(2)->startOfMonth();

                // 今期 (直近3ヶ月)
                $thisMonthCount = (clone $hqBase)
                    ->where('updated_at', '>=', $threeMonthsStart)
                    ->count();

                // 前期 (さらに3ヶ月前)
                $prevThreeMonthsStart = $now->copy()->subMonths(5)->startOfMonth();
                $prevThreeMonthsEnd = $now->copy()->subMonths(3)->endOfMonth();

                $lastMonthCount = (clone $hqBase)
                    ->whereBetween('updated_at', [$prevThreeMonthsStart, $prevThreeMonthsEnd])
                    ->count();

                // 差分
                $diff = $thisMonthCount - $lastMonthCount;
                $diffLabel = ($diff >= 0 ? '+' : '').$diff.$unit;

                return [
                    'widget_key' => $widget_key,
                    'count' => $thisMonthCount,
                    'diff' => $diffLabel,
                    'unit' => $unit,
                ];

            case 'hansoku_headquarter_pending_monthly_order':
                $unit = '件';

                // ワークフロー名 (DynamicForm 用)
                $workflowNames = $this->resolveDynamicFormWorkflowNames(); // string[]

                // HQ manager 向け blank-status IDs (販促側も pending は blank を見たいはず)
                $hqManagerBlankStatusIds = $allWorkflowSteps
                    ->where('permission_type', 'hq_manager')
                    ->where('step_type', 'approval')
                    ->whereNotNull('order_status_blank_id')
                    ->pluck('order_status_blank_id')
                    ->unique()
                    ->values()
                    ->all();

                if (empty($hqManagerBlankStatusIds)) {
                    return [
                        'widget_key' => $widget_key,
                        'count' => 0,
                        'diff' => '+0'.$unit,
                        'unit' => $unit,
                    ];
                }

                // Base = $baseHansokuQuery + workflow名 + HQ blank-status
                $hansokuHqBase = (clone $baseHansokuQuery)
                  // DynamicForm 側の workflow 名フィルタ
                    ->when(! empty($workflowNames), function ($q) use ($workflowNames) {
                        $q->whereHas('form.mainCategory.workflow', function ($qq) use ($workflowNames) {
                            $qq->whereIn('name', $workflowNames);
                        });
                    })
                  // 最新ステータスが HQ blank-status
                    ->whereHas('latestStatusLink', function ($q) use ($hqManagerBlankStatusIds) {
                        $q->whereIn('status_status_id', $hqManagerBlankStatusIds);
                    });

                // ---- 3 Months Rolling Window ----
                $threeMonthsStart = $now->copy()->subMonths(2)->startOfMonth();

                // 今期 (直近3ヶ月)
                $thisMonthCount = (clone $hansokuHqBase)
                    ->where('updated_at', '>=', $threeMonthsStart)
                    ->count();

                // 前期 (さらに3ヶ月前)
                $prevThreeMonthsStart = $now->copy()->subMonths(5)->startOfMonth();
                $prevThreeMonthsEnd = $now->copy()->subMonths(3)->endOfMonth();

                $lastMonthCount = (clone $hansokuHqBase)
                    ->whereBetween('updated_at', [$prevThreeMonthsStart, $prevThreeMonthsEnd])
                    ->count();

                // 差分
                $diff = $thisMonthCount - $lastMonthCount;
                $diffLabel = ($diff >= 0 ? '+' : '').$diff.$unit;

                return [
                    'widget_key' => $widget_key,
                    'count' => $thisMonthCount,
                    'diff' => $diffLabel,
                    'unit' => $unit,
                ];

            case 'supplier_pending_monthly_order':
                $unit = '件';

                // ログインユーザーの納品先
                $supplierId = current_user()?->supplier_supplier_id;
                if (empty($supplierId)) {
                    return [
                        'widget_key' => $widget_key,
                        'count' => 0,
                        'diff' => '+0'.$unit,
                        'unit' => $unit,
                    ];
                }

                $ids = array_values(array_filter(array_map('intval', (array) $supplierId), fn ($v) => $v > 0));
                if ($ids === []) {
                    return [
                        'widget_key' => $widget_key,
                        'count' => 0,
                        'diff' => '+0'.$unit,
                        'unit' => $unit,
                    ];
                }

                log_message('[WidgetRepository] supplier_pending_monthly_order: whereIn order_has_product.supplier_supplier_id', [
                    'widget_key' => $widget_key,
                    'supplier_supplier_ids' => $ids,
                ]);

                // ---- Base: すでに定義済みの $baseQuery に supplier pending 条件だけ追加 ----
                // 業者は order_has_product.supplier_supplier_id（発注行）で絞る（商品マスタの supplier とズレるケースに対応）
                $supplierBase = (clone $baseQuery)
                  // ① supplier pending の注文だけ
                    ->whereHas('products', function ($qq) use ($ids) {
                        $qq
                            ->where('hq_confirmed', true)
                            ->where('supplier_confirmed', false)
                            ->whereIn('supplier_supplier_id', $ids);
                    })

                  // ② ただし「全商品 rejected=true」の注文は除外
                  //     = rejected=false が1つでも存在する注文だけを残す
                    ->whereHas('products', function ($qq) {
                        $qq->where('rejected', false);
                    });

                // dd($supplierBase->get());

                // ---- 3 Months Rolling Window ----
                $threeMonthsStart = $now->copy()->subMonths(2)->startOfMonth();

                // 今期 (直近3ヶ月)
                $thisMonthCount = (clone $supplierBase)
                    ->where('updated_at', '>=', $threeMonthsStart)
                    ->count();

                // 前期 (さらに3ヶ月前)
                $prevThreeMonthsStart = $now->copy()->subMonths(5)->startOfMonth();
                $prevThreeMonthsEnd = $now->copy()->subMonths(3)->endOfMonth();

                $lastMonthCount = (clone $supplierBase)
                    ->whereBetween('updated_at', [$prevThreeMonthsStart, $prevThreeMonthsEnd])
                    ->count();

                // 差分
                $diff = $thisMonthCount - $lastMonthCount;
                $diffLabel = ($diff >= 0 ? '+' : '').$diff.$unit;

                return [
                    'widget_key' => $widget_key,
                    'count' => $thisMonthCount,
                    'diff' => $diffLabel,
                    'unit' => $unit,
                ];
            case 'hansoku_supplier_pending_monthly_order':
                $unit = '件';

                // ログインユーザーの納品先
                $supplierId = current_user()?->supplier_supplier_id;
                if (empty($supplierId)) {
                    return [
                        'widget_key' => $widget_key,
                        'count' => 0,
                        'diff' => '+0'.$unit,
                        'unit' => $unit,
                    ];
                }
                $ids = (array) $supplierId;

                // DynamicForm 側の workflow 名（ユーザーに紐づく販促WF）
                $workflowNames = $this->resolveDynamicFormWorkflowNames(); // string[]

                // Supplier 用の blank-status (pending) IDs
                $supplierBlankStatusIds = WorkflowStep::query()
                    ->where('permission_type', 'supplier')
                    ->where('step_type', 'approval')
                    ->whereNotNull('order_status_blank_id')
                    ->pluck('order_status_blank_id')
                    ->unique()
                    ->values()
                    ->all();

                if (empty($supplierBlankStatusIds)) {
                    return [
                        'widget_key' => $widget_key,
                        'count' => 0,
                        'diff' => '+0'.$unit,
                        'unit' => $unit,
                    ];
                }

                // ---- Base: 既存の $baseHansokuQuery をクローンして supplier pending 条件だけ足す ----
                $hansokuSupplierBase = (clone $baseHansokuQuery)
                  // workflow 名フィルタ（Hansoku 用）
                    ->when(! empty($workflowNames), function ($q) use ($workflowNames) {
                        $q->whereHas('form.mainCategory.workflow', function ($qq) use ($workflowNames) {
                            $qq->whereIn('name', $workflowNames);
                        });
                    })
                  // HQ 承認済み & Supplier 未承認
                    ->where('hq_confirmed', true)
                    ->where('supplier_confirmed', false)
                    ->whereIn('supplier_supplier_id', $ids)
                  // 最新ステータスが supplier 用 blank-status （＝未処理）
                    ->whereHas('latestStatusLink', function ($q) use ($supplierBlankStatusIds) {
                        $q->whereIn('status_status_id', $supplierBlankStatusIds);
                    });

                // ---- 3 Months Rolling Window ----
                $threeMonthsStart = $now->copy()->subMonths(2)->startOfMonth();

                // 今期 (直近3ヶ月)
                $thisMonthCount = (clone $hansokuSupplierBase)
                    ->where('updated_at', '>=', $threeMonthsStart)
                    ->count();

                // 前期 (さらに3ヶ月前)
                $prevThreeMonthsStart = $now->copy()->subMonths(5)->startOfMonth();
                $prevThreeMonthsEnd = $now->copy()->subMonths(3)->endOfMonth();

                $lastMonthCount = (clone $hansokuSupplierBase)
                    ->whereBetween('updated_at', [$prevThreeMonthsStart, $prevThreeMonthsEnd])
                    ->count();

                // 差分
                $diff = $thisMonthCount - $lastMonthCount;
                $diffLabel = ($diff >= 0 ? '+' : '').$diff.$unit;

                return [
                    'widget_key' => $widget_key,
                    'count' => $thisMonthCount,
                    'diff' => $diffLabel,
                    'unit' => $unit,
                ];

            case 'delivery_pending_monthly_order':
                $unit = '件';

                // 対象カテゴリ & workflow 名
                $productMainCategoryIds = $this->resolveProductCategoryID(); // int[]
                $workflowNames = $this->resolveProductCategoryNames(); // string[]

                // ログインユーザーが supplier の場合は自社のみ、それ以外は全体
                $supplierId = current_user()?->supplier_supplier_id;

                // 共通ベースから clone して、この widget 固有の条件だけ足す
                $deliveryBase = (clone $baseQuery)
                  // メインカテゴリ (HQ / Supplier 両方で使う想定)
                    ->when(! empty($productMainCategoryIds), function ($q) use ($productMainCategoryIds) {
                        $q->whereIn('product_main_category_id', $productMainCategoryIds);
                    })
                  // workflow 名
                    ->when(! empty($workflowNames), function ($q) use ($workflowNames) {
                        $q->whereHas('mainCategory.workflow', function ($qq) use ($workflowNames) {
                            $qq->whereIn('name', $workflowNames);
                        });
                    })
                  // 出荷待ち条件:
                  //  supplier_confirmed = true AND deliver_confirmed = false
                    ->when(
                        ! empty($supplierId),
                        function ($q) use ($supplierId) {
                            // Supplier ロール: 自社の product のみ
                            $ids = (array) $supplierId;

                            $q->whereHas('products', function ($qq) use ($ids) {
                                $qq
                                    ->where('deliver_confirmed', false)
                                    ->where('supplier_confirmed', true)
                                    ->whereHas('product', function ($q2) use ($ids) {
                                        $q2->whereIn('supplier_supplier_id', $ids);
                                    });
                            });
                            // ✅ 全部 rejected の注文を除外（自社商品の中で未rejectedが1件でも必要）
                            $q->whereHas('products', function ($qq) use ($ids) {
                                $qq->where('rejected', false)->whereHas('product', function ($q2) use ($ids) {
                                    $q2->whereIn('supplier_supplier_id', $ids);
                                });
                            });
                        },
                        function ($q) {
                            // Supplier ロール以外: 全 supplier の出荷待ち
                            $q->whereHas('products', function ($qq) {
                                $qq->where('deliver_confirmed', false)->where('supplier_confirmed', true);
                            });
                        },
                    );

                // ---- 3 Months Rolling Window ----
                $threeMonthsStart = $now->copy()->subMonths(2)->startOfMonth();

                // 今期 (直近3ヶ月)
                $thisMonthCount = (clone $deliveryBase)
                    ->where('updated_at', '>=', $threeMonthsStart)
                    ->count();

                // 前期 (さらに3ヶ月前)
                $prevThreeMonthsStart = $now->copy()->subMonths(5)->startOfMonth();
                $prevThreeMonthsEnd = $now->copy()->subMonths(3)->endOfMonth();

                $lastMonthCount = (clone $deliveryBase)
                    ->whereBetween('updated_at', [$prevThreeMonthsStart, $prevThreeMonthsEnd])
                    ->count();

                // 差分
                $diff = $thisMonthCount - $lastMonthCount;
                $diffLabel = ($diff >= 0 ? '+' : '').$diff.$unit;

                return [
                    'widget_key' => $widget_key,
                    'count' => $thisMonthCount,
                    'diff' => $diffLabel,
                    'unit' => $unit,
                ];
            case 'hansoku_delivery_pending_monthly_order':
                $unit = '件';

                // DynamicForm 側の workflow 名
                $workflowNames = $this->resolveDynamicFormWorkflowNames(); // string[]

                // delivery ステップの blank-status IDs （出荷 pending）
                $deliveryBlankStatusIds = WorkflowStep::query()
                    ->where('step_type', 'delivery')
                    ->whereNotNull('order_status_blank_id')
                    ->pluck('order_status_blank_id')
                    ->unique()
                    ->values()
                    ->all();

                if (empty($deliveryBlankStatusIds)) {
                    return [
                        'widget_key' => $widget_key,
                        'count' => 0,
                        'diff' => '+0'.$unit,
                        'unit' => $unit,
                    ];
                }

                // Supplier ロールなら自社のフォームに絞る
                $supplierId = current_user()?->supplier_supplier_id;
                $ids = $supplierId ? (array) $supplierId : [];

                // 共通の $baseHansokuQuery から clone して、この widget 固有の条件を追加
                $hansokuDeliveryBase = (clone $baseHansokuQuery)
                  // Workflow 名
                    ->when(! empty($workflowNames), function ($q) use ($workflowNames) {
                        $q->whereHas('form.mainCategory.workflow', function ($qq) use ($workflowNames) {
                            $qq->whereIn('name', $workflowNames);
                        });
                    })
                  // 最新ステータスが delivery blank-status
                    ->whereHas('latestStatusLink', function ($q) use ($deliveryBlankStatusIds) {
                        $q->whereIn('status_status_id', $deliveryBlankStatusIds);
                    })
                  // 出荷 pending 条件:
                  //  supplier_confirmed = true AND deliver_confirmed = false
                    ->when(
                        ! empty($ids),
                        function ($q) use ($ids) {
                            // supplier ユーザー → 自社のみ
                            $q->where('supplier_confirmed', true)
                                ->where('deliver_confirmed', false)
                                ->whereIn('supplier_supplier_id', $ids);
                        },
                        function ($q) {
                            // それ以外 → 全 supplier 分の出荷 pending
                            $q->where('supplier_confirmed', true)->where('deliver_confirmed', false);
                        },
                    );

                // ---- 3 Months Rolling Window ----
                $threeMonthsStart = $now->copy()->subMonths(2)->startOfMonth();

                // 今期 (直近3ヶ月)
                $thisMonthCount = (clone $hansokuDeliveryBase)
                    ->where('updated_at', '>=', $threeMonthsStart)
                    ->count();

                // 前期 (さらに3ヶ月前)
                $prevThreeMonthsStart = $now->copy()->subMonths(5)->startOfMonth();
                $prevThreeMonthsEnd = $now->copy()->subMonths(3)->endOfMonth();

                $lastMonthCount = (clone $hansokuDeliveryBase)
                    ->whereBetween('updated_at', [$prevThreeMonthsStart, $prevThreeMonthsEnd])
                    ->count();

                // 差分
                $diff = $thisMonthCount - $lastMonthCount;
                $diffLabel = ($diff >= 0 ? '+' : '').$diff.$unit;

                return [
                    'widget_key' => $widget_key,
                    'count' => $thisMonthCount,
                    'diff' => $diffLabel,
                    'unit' => $unit,
                ];
            case 'unconfirmed_rejected_orders':
                $unit = '件';

                $storeIds = $this->resolveAssignedStoreIds();
                $supplier_id = current_user()->supplier_supplier_id;
                $current_user_id = current_user()->id;

                if (has_permission([Permission::ADMIN, Permission::SUPPLIER])) {
                    $current_user_id = null;
                }

                // 全拒否ステータス ID 一覧
                $rejectedStatusIds = WorkflowStep::query()
                    ->whereNotNull('order_status_all_rejected_id')
                    ->pluck('order_status_all_rejected_id')
                    ->unique()
                    ->values()
                    ->all();

                if (empty($rejectedStatusIds)) {
                    return [
                        'widget_key' => $widget_key,
                        'count' => 0,
                        'diff' => '+0'.$unit,
                        'unit' => $unit,
                    ];
                }

                // 共通 baseQuery から clone して、この widget 固有条件だけ追加
                $unconfirmedRejectedBase = (clone $baseQuery)
                  // 担当店舗フィルタ
                    ->when($storeIds, function ($query) use ($storeIds) {
                        $query->whereHas('order_has_stores', function ($q) use ($storeIds) {
                            $q->whereIn('store_store_id', $storeIds)->where('del_flag', OrderHasStore::STATUS_ACTIVE);
                        });
                    })
                  // 最新ステータスが「全拒否」ステータス
                    ->whereHas('latestActiveStatus', function ($q) use ($rejectedStatusIds) {
                        $q->whereIn('status_status_id', $rejectedStatusIds);
                    })
                  // 納品先目線: BAD product が存在しない注文のみ
                    ->whereDoesntHave('products', function ($qq) use ($supplier_id) {
                        $qq
                          // BAD product = 拒否されていない OR 拒否確認済み
                            ->where(function ($bad) {
                                $bad->where('rejected', '!=', true)->orWhere('rejected_confirm', '!=', false);
                            })
                          // 任意: 特定 supplier の product のみ見る
                            ->when($supplier_id, function ($q) use ($supplier_id) {
                                $q->whereHas('product', function ($q2) use ($supplier_id) {
                                    $q2->whereIn('supplier_supplier_id', (array) $supplier_id);
                                });
                            });
                    })
                  // 一般ユーザーの場合は自分の注文だけ
                    ->when($current_user_id, function ($q) use ($current_user_id) {
                        $q->where('user_id', $current_user_id);
                    })
                  // product を一つも持たない注文は除外
                    ->whereHas('products');

                // 「未確定の拒否」は全期間分 → 月フィルタなしで count のみ
                $totalCount = (clone $unconfirmedRejectedBase)->count();
                $diffLabel = '+0'.$unit;

                return [
                    'widget_key' => $widget_key,
                    'count' => $totalCount,
                    'diff' => $diffLabel,
                    'unit' => $unit,
                ];

            case 'hansoku_unconfirmed_rejected_orders':
                $unit = '件';

                $supplierId = current_user()->supplier_supplier_id;
                $current_user_id = current_user()->id;

                if (has_permission([Permission::ADMIN, Permission::SUPPLIER])) {
                    $current_user_id = null;
                }

                // 全拒否ステータス ID 一覧
                $rejectedStatusIds = WorkflowStep::query()
                    ->whereNotNull('order_status_all_rejected_id')
                    ->pluck('order_status_all_rejected_id')
                    ->unique()
                    ->values()
                    ->all();

                if (empty($rejectedStatusIds)) {
                    return [
                        'widget_key' => $widget_key,
                        'count' => 0,
                        'diff' => '+0'.$unit,
                        'unit' => $unit,
                    ];
                }

                // 共通 $baseHansokuQuery から clone
                $hansokuUnconfirmedRejectedBase = (clone $baseHansokuQuery)
                  // 最新ステータスが「全拒否」
                    ->whereHas('latestStatusLink', function ($q) use ($rejectedStatusIds) {
                        $q->whereIn('status_status_id', $rejectedStatusIds);
                    })
                  // 依頼者がまだ「拒否確認」していない
                    ->where('rejected_confirm', false)
                  // supplier であれば自社の依頼だけ
                    ->when($supplierId, function ($q) use ($supplierId) {
                        $q->where('supplier_supplier_id', $supplierId);
                    })
                  // 一般ユーザーの場合は、自分が依頼者の分だけ
                    ->when($current_user_id, function ($q) use ($current_user_id) {
                        $q->where('user_id', $current_user_id);
                    });

                // こちらも「未確定拒否」の総数 → 月フィルタなし
                $totalCount = (clone $hansokuUnconfirmedRejectedBase)->count();
                $diffLabel = '+0'.$unit;

                return [
                    'widget_key' => $widget_key,
                    'count' => $totalCount,
                    'diff' => $diffLabel,
                    'unit' => $unit,
                ];

            case 'hansoku_monthly_requests_by_promotion_dept':
                $unit = '件';

                $supplierId = current_user()->supplier_supplier_id;
                $current_user_dept_ids = current_user()->depts()->pluck('dept_id')->toArray();

                if (has_permission([Permission::ADMIN, Permission::SUPPLIER])) {
                    $current_user_dept_ids = null;
                }

                // 共通 $baseHansokuQuery から clone して、納品先・部署条件だけ追加
                $hansokuDeptBase = (clone $baseHansokuQuery)
                    ->when($supplierId, function ($q) use ($supplierId) {
                        $q->where('supplier_supplier_id', $supplierId);
                    })
                    ->when($current_user_dept_ids, function ($q) use ($current_user_dept_ids) {
                        // dept_ids は配列なので whereIn の方が安全
                        $q->whereIn('dept_dept_id', (array) $current_user_dept_ids);
                    });

                // 今月
                $thisMonthCount = (clone $hansokuDeptBase)
                    ->whereYear('updated_at', $now->year)
                    ->whereMonth('updated_at', $now->month)
                    ->count();

                // 先月
                $lastMonth = $now->copy()->subMonth();

                $lastMonthCount = (clone $hansokuDeptBase)
                    ->whereYear('updated_at', $lastMonth->year)
                    ->whereMonth('updated_at', $lastMonth->month)
                    ->count();

                $diff = $thisMonthCount - $lastMonthCount;
                $diffLabel = ($diff >= 0 ? '+' : '').$diff.$unit;

                return [
                    'widget_key' => $widget_key,
                    'count' => $thisMonthCount,
                    'diff' => $diffLabel,
                    'unit' => $unit,
                ];

            default:
                return [];
        }
    }

    /**
     * Update a specific widget record.
     *
     * @param  string  $tenant_name
     * @param  string  $id
     * @return array|Exception
     */
    public function update(WidgetInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $labels = is_array($inputs->widget_name)
          ? $inputs->widget_name
          : ($inputs->widget_name
            ? [$inputs->widget_name]
            : []);
        $widget_type = $inputs->widget_type;

        // Build full label => key list
        $status_input = StatusInput::fromArray([
            'sort_order' => 'asc',
            'per_page' => 'all',
        ]);
        $status_data = $this->statusService->index($status_input);

        $labelToKey = self::$widgetLists;
        foreach ($status_data as $status) {
            $labelToKey[$status->status] = 'status_'.$status->status_id;
        }
        // monthly_usage_main_category_(code): build mapping from main category list
        // You need a source of main categories here. Example:
        // $mainCategories = $this->productMainCategoryService->indexAll();  (whatever you have)
        // Each item needs: name + code
        $productMainCategoryInput = ProductMainCategoryInput::fromArray([
            'per_page' => 'all',
            'sort_by' => 'sort_order',
            'sort_order' => 'asc',
        ]);

        $mainCategories = $this->productMainCategoryService->index($productMainCategoryInput);

        // normalize
        if (is_object($mainCategories) && method_exists($mainCategories, 'getCollection')) {
            $mainCategories = $mainCategories->getCollection();
        }

        foreach ($mainCategories as $mc) {
            $mcName = is_object($mc) ? $mc->name ?? null : $mc['name'] ?? null;
            $mcType = is_object($mc) ? $mc->type ?? null : $mc['type'] ?? null;
            $mcCode = is_object($mc) ? $mc->code ?? null : $mc['code'] ?? null;

            if (! $mcName || ! $mcCode) {
                continue;
            }

            $prefix = match ($mcType) {
                'product' => '【定番商品発注】',
                'dynamic_form' => '【販促物作成依頼】',
                default => null,
            };
            if (! $prefix) {
                continue;
            }

            $label = $prefix.'今月の発注金額('.$mcName.')';
            $labelToKey[$label] = 'monthly_usage_main_category_'.$mcCode;
        }

        // Convert incoming labels to internal keys
        // Convert incoming labels to widget keys (labels saved in widget.json)
        $widget_keys = [];
        foreach ($labels as $label) {
            if (! isset($labelToKey[$label])) {
                continue;
            }

            $mappedKey = $labelToKey[$label];

            // If monthly_usage_main_category_*, append suffix to LABEL
            if (str_starts_with($mappedKey, 'monthly_usage_main_category_')) {
                $widget_keys[] = $label;
            } else {
                // Normal widgets (status, monthly_order, etc.)
                $widget_keys[] = $label;
            }
        }
        // normalize
        $widget_keys = array_values(array_unique(array_filter($widget_keys)));
        $tenantSettingPath = TenantContext::get(TenantContextKey::TENANT_NAME->value).'/settings';
        $widgets = $this->getJson('widget.json', $tenantSettingPath, DISK::SETTING->value) ?? [];

        // Remove all widgets of the same type
        $widgets = array_filter($widgets, function ($widget) use ($widget_type) {
            return $widget['type'] !== $widget_type;
        });

        // Re-add the newly selected ones
        foreach ($widget_keys as $key) {
            $widgets[] = [
                'type' => $widget_type,
                'key' => $key,
            ];
        }

        $this->saveJson('widget.json', array_values($widgets), $tenantSettingPath, DISK::SETTING->value);
        $this->addRecentActivity('ウィジェットを更新しました');

        return [
            'message' => empty($widget_keys)
              ? "All widgets of type '{$widget_type}' deleted."
              : "Widgets of type '{$widget_type}' updated.",
            'widgets' => $widget_keys,
        ];
    }

    /**
     * Delete a specific widget record.
     *
     * @param  string  $tenant_name
     * @param  string  $id
     * @return array|Exception
     */
    public function destroy(WidgetInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $widget_keys = $inputs->widget_name; // can be null or array
        $widget_type = $inputs->widget_type;

        $tenantSettingPath = TenantContext::get(TenantContextKey::TENANT_NAME->value).'/settings';
        $widgets = $this->getJson('widget.json', $tenantSettingPath, DISK::SETTING->value) ?? [];

        // Filter widgets
        $widgets = array_filter($widgets, function ($widget) use ($widget_keys, $widget_type) {
            // Case 1: If widget_keys is given → delete only matching keys of that type
            if (! empty($widget_keys)) {
                $widget_keys_array = is_array($widget_keys) ? $widget_keys : [$widget_keys];

                return ! ($widget['type'] === $widget_type && in_array($widget['key'], $widget_keys_array));
            }

            // Case 2: If widget_keys is null → delete all widgets of that type
            return $widget['type'] !== $widget_type;
        });
        $this->addRecentActivity('ウィジェットを削除しました');
        // Save the updated widget list
        $this->saveJson('widget.json', array_values($widgets), $tenantSettingPath, DISK::SETTING->value);

        return ['message' => 'Widgets deleted successfully.'];
    }

    /**
     * Soft delete a specific widget record.
     *
     * @param  string  $tenant_name
     * @param  string  $id
     * @return array|Exception
     */
    public function get_selected(WidgetInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $widget_type = $inputs->widget_type;

        $tenantSettingPath = TenantContext::get(TenantContextKey::TENANT_NAME->value).'/settings';
        $widgets = $this->getJson('widget.json', $tenantSettingPath, DISK::SETTING->value) ?? [];

        // Step 1: Filter widgets by type
        $filtered = array_filter($widgets, function ($widget) use ($widget_type) {
            return isset($widget['type'], $widget['key']) && $widget['type'] === $widget_type;
        });

        // Step 2: Build label => key map (static + status + main categories)
        $labelToKey = self::$widgetLists;

        // statuses
        $status_input = StatusInput::fromArray([
            'sort_order' => 'asc',
            'per_page' => 'all',
        ]);
        $status_data = $this->statusService->index($status_input);

        if (is_iterable($status_data)) {
            foreach ($status_data as $status) {
                $statusValue = is_object($status) ? $status->status ?? null : $status['status'] ?? null;
                $statusId = is_object($status) ? $status->status_id ?? null : $status['status_id'] ?? null;

                if ($statusValue && $statusId) {
                    $labelToKey[$statusValue] = 'status_'.$statusId;
                }
            }
        }

        // main categories
        $productMainCategoryInput = ProductMainCategoryInput::fromArray([
            'per_page' => 'all',
            'sort_by' => 'sort_order',
            'sort_order' => 'asc',
        ]);

        $cats = $this->productMainCategoryService->index($productMainCategoryInput);

        // normalize
        if (is_object($cats) && method_exists($cats, 'getCollection')) {
            $cats = $cats->getCollection();
        }

        foreach ($cats as $cat) {
            $catName = is_object($cat) ? $cat->name ?? null : $cat['name'] ?? null;
            $catType = is_object($cat) ? $cat->type ?? null : $cat['type'] ?? null;
            $catCode = is_object($cat) ? $cat->code ?? null : $cat['code'] ?? null;

            if (! $catName || ! $catCode) {
                continue;
            }

            $prefix = match ($catType) {
                'product' => '【定番商品発注】',
                'dynamic_form' => '【販促物作成依頼】',
                default => null,
            };
            if (! $prefix) {
                continue;
            }

            $label = $prefix.'今月の発注金額('.$catName.')';
            $labelToKey[$label] = 'monthly_usage_main_category_'.$catCode;
        }

        // Step 3: Flip to get key => label
        $keyToLabel = array_flip($labelToKey);

        // Step 4: Convert keys to labels
        $selectedLabels = [];
        foreach ($filtered as $widget) {
            $key = $widget['key'];
            $label = $keyToLabel[$key] ?? $key; // fallback if no label found
            $selectedLabels[] = $label;
        }
        // Step 5: If empty, fallback to first 4 available
        if (empty($selectedLabels)) {
            $selectedLabels = array_slice(array_keys(self::$widgetLists), 0, 4);
        }

        return $selectedLabels;
    }

    public function activity_index(WidgetInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            // Pagination
            $perPage = $inputs->per_page ?? (TenantContext::get(TenantContextKey::SETTINGS->value)['per_page'] ?? 10);
            $activities = $this->getRecentActivities($perPage);

            return $activities;
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Return all Metrics capable to calculate
     */
    public function getMetricsList()
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->chart_metrics;
    }

    /**
     * Handle dashboard metric requests with optional duration.
     */
    public function getMetrics(WidgetInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $metrics = $inputs->metrics;
        $duration = $inputs->duration;
        // Parse duration to Carbon date
        $start = match ($duration) {
            'daily' => Carbon::now()->subDays(30),
            'weekly' => Carbon::now()->subWeeks(10),
            'monthly' => Carbon::now()->subMonths(10),
            default => Carbon::now()->subMonths(10),
        };
        $end = Carbon::now()->endOfDay();

        $results = collect();

        foreach ($metrics as $metric) {
            $results->put($metric, $this->calculateMetric($metric, $start, $end, $duration));
        }

        return $results;
    }

    /**
     * Lightweight API for cart modal:
     * - Reuses the existing monthly_usage_main_category_* widget logic
     * - Allows optional store_id filter (single store) via WidgetInput
     *
     * Returns:
     *  - this_month: 今月の発注金額（対象メインカテゴリ）
     *  - last_month: 先月の発注金額（対象メインカテゴリ）
     *  - budget:     予算（store_main_category_prices の合計）
     *  - remaining:  budget - this_month （0 未満なら 0）
     */
    public function mainCategoryUsage(WidgetInput $inputs): array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        $mainCategoryId = (int) ($inputs->main_category_id ?? 0);
        if ($mainCategoryId <= 0) {
            return [
                'widget_key' => null,
                'this_month' => 0,
                'last_month' => 0,
                'budget' => 0,
                'remaining' => 0,
            ];
        }

        // Optional single store filter for cart (can be null)
        $storeId = $inputs->store_id ?? null;

        // Resolve main category to get its code (used in widget_key)
        // Use the same index() path as other widget builders to avoid shape differences.
        $productMainCategoryInput = ProductMainCategoryInput::fromArray([
            'per_page' => 'all',
            'sort_by' => 'sort_order',
            'sort_order' => 'asc',
        ]);

        $cats = $this->productMainCategoryService->index($productMainCategoryInput);
        if (is_object($cats) && method_exists($cats, 'getCollection')) {
            $cats = $cats->getCollection();
        }

        $code = null;
        foreach ($cats as $cat) {
            $id = is_object($cat) ? ($cat->id ?? null) : ($cat['id'] ?? null);
            if ((int) $id !== $mainCategoryId) {
                continue;
            }
            $code = is_object($cat) ? ($cat->code ?? null) : ($cat['code'] ?? null);
            break;
        }

        if (empty($code)) {
            return [
                'widget_key' => null,
                'this_month' => 0,
                'last_month' => 0,
                'budget' => 0,
                'remaining' => 0,
            ];
        }

        $widget_key = 'monthly_usage_main_category_'.$code;

        // Build minimal widget_data to pass into calculateWidget
        $widget_data = [
            'filters' => [],
        ];
        if (! empty($storeId)) {
            // Use storeIds filter so calculateWidget scopes to this store only
            $widget_data['filters']['storeIds'] = [(string) $storeId];
        }

        // Status data is required by calculateWidget for status_* keys;
        // monthly_usage_main_category_* branch ignores it but we keep behaviour consistent.
        $status_input = StatusInput::fromArray([
            'sort_order' => 'asc',
            'per_page' => 'all',
        ]);
        $status_data = $this->statusService->index($status_input);

        $raw = $this->calculateWidget($widget_key, $widget_data, $status_data);
        if (! is_array($raw)) {
            return [
                'widget_key' => $widget_key,
                'this_month' => 0,
                'last_month' => 0,
                'budget' => 0,
                'remaining' => 0,
            ];
        }

        $thisMonth = (int) ($raw['this_month'] ?? 0);
        $lastMonth = (int) ($raw['last_month'] ?? 0);
        $budget = (int) ($raw['budget'] ?? 0);
        $remaining = $budget - $thisMonth;
        if ($remaining < 0) {
            $remaining = 0;
        }

        return [
            'widget_key' => $widget_key,
            'this_month' => $thisMonth,
            'last_month' => $lastMonth,
            'budget' => $budget,
            'remaining' => $remaining,
        ];
    }

    /**
     * Map metric keys to corresponding functions.
     */
    protected function calculateMetric(string $metric, Carbon $start, Carbon $end, $interval): mixed
    {
        return match ($metric) {
            'order_volume' => $this->getOrderVolumeOverTime($interval, $start, $end),
            'cost_breakdown' => $this->getCostBreakdownOverTime($interval, $start, $end),
            'estimate_vs_actual' => $this->getEstimateVsActualCostOverTime($interval, $start, $end),
            'orders_by_status' => $this->getOrdersByLatestStatus($start, $end),
            'log_timeline' => $this->getLogTimelineOverTime($interval, $start, $end),
            'activity_timeline' => $this->getActivityTimelineOverTime($interval, $start, $end),
            'active_vs_idle' => $this->getActiveVsIdleUsersOverTime($interval, $start, $end),
            'order_lifecycle' => $this->getOrderLifecycleTransitions($interval, $start, $end),
            'cost_efficiency' => $this->getCostEfficiencyPerStore($interval, $start, $end),
            'approval_delay' => $this->getApprovalDelays($interval, $start, $end),
            // Order + Workflow approval flow
            'order_workflow_step_distribution' => $this->getOrderWorkflowStepDistribution($interval, $start, $end),
            'order_approver_workload' => $this->getOrderApproverWorkload($interval, $start, $end),
            'order_approval_funnel' => $this->getOrderApprovalFunnel($interval, $start, $end),
            'order_cycle_time_bins' => $this->getOrderCycleTimeBins($interval, $start, $end),
            'order_rejection_rate_by_workflow_step' => $this->getOrderRejectionRateByWorkflowStep($interval, $start, $end),
            'order_time_in_step_avg' => $this->getOrderTimeInStepAvg($interval, $start, $end),
            'order_workflow_transition_counts' => $this->getOrderWorkflowTransitionCounts($interval, $start, $end),
            'order_store_manager_confirmed_rate_by_workflow_step' => $this->getOrderStoreManagerConfirmedRateByWorkflowStep($interval, $start, $end),
            'order_approval_audit_density' => $this->getOrderApprovalAuditDensity($interval, $start, $end),
            'order_workflow_notification_usage' => $this->getOrderWorkflowNotificationUsage($interval, $start, $end),
            // DynamicForm + Workflow approval flow
            'dynamic_form_latest_status_distribution' => $this->getDynamicFormLatestStatusDistribution($interval, $start, $end),
            'dynamic_form_workflow_step_distribution' => $this->getDynamicFormWorkflowStepDistribution($interval, $start, $end),
            'dynamic_form_cycle_time_bins' => $this->getDynamicFormCycleTimeBins($interval, $start, $end),
            'dynamic_form_rejection_rate_by_dept' => $this->getDynamicFormRejectionRateByDept($interval, $start, $end),
            'dynamic_form_confirmation_coverage' => $this->getDynamicFormConfirmationCoverage($interval, $start, $end),
            'dynamic_form_data_completeness_vs_rejection' => $this->getDynamicFormDataCompletenessVsRejection($interval, $start, $end),

            // Special ApexCharts types
            'order_approval_stuck_heatmap' => $this->getOrderApprovalStuckHeatmap($interval, $start, $end),
            'order_workflow_transition_sankey' => $this->getOrderWorkflowTransitionSankey($interval, $start, $end),
            'order_workflow_coverage_treemap' => $this->getOrderWorkflowCoverageTreemap($interval, $start, $end),
            'order_approval_outcomes_vs_budget_bubble' => $this->getOrderApprovalOutcomesVsBudgetBubble($interval, $start, $end),
            'tenant_login_heatmap' => $this->getTenantLoginHeatmap($interval, $start, $end),
            default => ['error' => 'Unsupported metric: '.$metric],
        };
    }

    /**
     * Get the number of orders grouped by a specified time interval
     * (daily, weekly, or monthly) for the past 10 months.
     *
     * This function is useful for generating order volume analytics over time.
     *
     * Supported intervals:
     * - 'daily'   => Grouped by each day (YYYY-MM-DD)
     * - 'weekly'  => Grouped by ISO week number (YYYY-WW)
     * - 'monthly' => Grouped by month (YYYY-MM)
     *
     * @param  string  $interval  The time interval to group by. Valid values: 'daily', 'weekly', 'monthly'.
     * @return Collection<string, int> A collection where the key is the time period and the value is the count of orders.
     *
     * @throws InvalidArgumentException If an unsupported interval is passed.
     *
     * @example
     * $monthlyOrders = $this->getOrderVolumeOverTime('monthly');
     * // Output: ['2025-01' => 34, '2025-02' => 40, ...]
     *
     * $weeklyOrders = $this->getOrderVolumeOverTime('weekly');
     * // Output: ['2025-31' => 10, '2025-32' => 12, ...]
     *
     * $dailyOrders = $this->getOrderVolumeOverTime('daily');
     * // Output: ['2025-07-29' => 3, '2025-07-30' => 5, ...]
     */
    public function getOrderVolumeOverTime(string $interval, ?Carbon $start = null, ?Carbon $end = null): Collection
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $end = $end ?? Carbon::now();

        $start =
          $start ??
          match ($interval) {
              'daily' => $end->copy()->subDays(6)->startOfDay(),
              'weekly' => $end->copy()->subWeeks(3)->startOfWeek(Carbon::MONDAY),
              'monthly' => $end->copy()->subMonths(9)->startOfMonth(),
              default => throw new InvalidArgumentException('Invalid interval.'),
          };

        // Map to valid PostgreSQL units
        $pgUnit = match ($interval) {
            'daily' => 'day',
            'weekly' => 'week',
            'monthly' => 'month',
            default => throw new InvalidArgumentException('Invalid interval.'),
        };

        // ---------------------------
        // 1) Normal Order volume
        // ---------------------------
        $orderRows = Order::active()
            ->selectRaw('DATE_TRUNC(?, order_date) AS period, COUNT(*) AS count', [$pgUnit])
            ->whereBetween('created_at', [$start, $end])
            ->groupBy('period')
            ->orderBy('period')
            ->get();

        // ---------------------------
        // 2) DynamicFormMain volume
        //    (here we aggregate by created_at)
        //    If you prefer deliver_date, swap it below.
        // ---------------------------
        $formRows = DynamicFormMain::selectRaw('DATE_TRUNC(?, created_at) AS period, COUNT(*) AS count', [$pgUnit])
            ->whereBetween('created_at', [$start, $end])
            ->groupBy('period')
            ->orderBy('period')
            ->get();

        // ---------------------------
        // 3) Merge and sum counts
        // ---------------------------
        $rows = $orderRows->concat($formRows);

        $data = $rows
            ->groupBy(function ($row) use ($interval) {
                $period = Carbon::parse($row->period);

                return match ($interval) {
                    'daily' => $period->format('Y-m-d'),
                    'weekly' => '第'.$period->isoWeek().'週',
                    'monthly' => $period->format('Y-m'),
                };
            })
            ->map(function ($group) {
                // sum count from Order + DynamicFormMain
                return $group->sum('count');
            });

        return $data;
    }

    /**
     * Retrieve aggregated order cost breakdown (posting, printing, delivery)
     * over a specified time interval (daily, weekly, or monthly) for the past 10 months.
     *
     * Each time unit will include a sum of:
     * - posting_cost
     * - printing_cost
     * - delivery_cost
     *
     * @param  string  $interval  The time interval to group by. Accepts 'daily', 'weekly', or 'monthly'.
     * @return Collection<int, array{
     *     period: string,
     *     posting_cost: int,
     *     printing_cost: int,
     *     delivery_cost: int,
     *     total_cost: int
     * }>
     *
     * @throws InvalidArgumentException If an unsupported interval is given.
     *
     * @example
     * $monthlyCosts = $this->getCostBreakdownOverTime('monthly');
     *  Output: [
     *    ['period' => '2025-01', 'posting_cost' => 120000, 'printing_cost' => 80000, 'delivery_cost' => 20000, 'total_cost' => 220000],
     *    ...
     *  ]
     */
    public function getCostBreakdownOverTime(string $interval, Carbon $start, Carbon $end): Collection
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $format = match ($interval) {
            'daily' => 'day',
            'weekly' => 'week',
            'monthly' => 'month',
            default => throw new InvalidArgumentException('Invalid interval.'),
        };
        $results = Order::active()
            ->leftJoin('product_main_categories', 'order.product_main_category_id', '=', 'product_main_categories.id')
            ->selectRaw(
                '
    DATE_TRUNC(?, "order".created_at) AS period,
    MAX(product_main_categories.name) AS category_name,
    COALESCE(SUM("order".total_cost), 0) AS total_cost
  ',
                [$format],
            )
            ->whereBetween('order.created_at', [$start, $end])
            ->groupBy('period', 'order.product_main_category_id')
            ->orderBy('period')
            ->get();

        $grouped = $results->groupBy('period');

        // Format keys for chart
        return $grouped->mapWithKeys(function ($items, $periodStr) use ($interval) {
            $period = Carbon::parse($periodStr);

            $label = match ($interval) {
                'daily' => $period->format('Y-m-d'),
                'weekly' => '第'.$period->isoWeek().'週',

                'monthly' => $period->format('Y-m'),
            };

            $data = ['期間' => $label];
            foreach ($items as $item) {
                $categoryName = $item->category_name ?: '未設定';
                $data[$categoryName] = (float) $item->total_cost;
            }

            return [
                $label => $data,
            ];
        });
    }

    /**
     * Aggregate estimate vs actual costs grouped by a specified time interval
     * over the past 10 months.
     *
     * Each result row includes:
     * - posting, printing, delivery cost totals (estimated and actual)
     * - total estimated cost and total actual cost
     *
     * @param  string  $interval  The time interval to group by. Accepts: 'daily', 'weekly', 'monthly'.
     * @return Collection<int, array{
     *     period: string,
     *     estimate_posting_cost: int,
     *     estimate_printing_cost: int,
     *     estimate_delivery_cost: int,
     *     total_estimate_cost: int,
     *     posting_cost: int,
     *     printing_cost: int,
     *     delivery_cost: int,
     *     total_cost: int
     * }>
     *
     * @throws InvalidArgumentException If an invalid interval is passed.
     *
     * @example
     * $monthly = $this->getEstimateVsActualCostOverTime('monthly');
     * $weekly  = $this->getEstimateVsActualCostOverTime('weekly');
     * $daily   = $this->getEstimateVsActualCostOverTime('daily');
     */
    public function getEstimateVsActualCostOverTime(string $interval, Carbon $start, Carbon $end): Collection
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        // Map Laravel interval to PostgreSQL truncation units
        $pgUnit = match ($interval) {
            'daily' => 'day',
            'weekly' => 'week',
            'monthly' => 'month',
            default => throw new InvalidArgumentException('Invalid interval.'),
        };

        $results = Order::active()
            ->selectRaw(
                '
        DATE_TRUNC(?, created_at) AS period,
        COALESCE(SUM(estimate_posting_cost), 0) AS estimate_posting_cost,
        COALESCE(SUM(estimate_printing_cost), 0) AS estimate_printing_cost,
        COALESCE(SUM(estimate_delivery_cost), 0) AS estimate_delivery_cost,
        COALESCE(SUM(total_estimate_cost), 0) AS total_estimate_cost,
        COALESCE(SUM(posting_cost), 0) AS posting_cost,
        COALESCE(SUM(printing_cost), 0) AS printing_cost,
        COALESCE(SUM(delivery_cost), 0) AS delivery_cost,
        COALESCE(SUM(total_cost), 0) AS total_cost
    ',
                [$pgUnit],
            )
            ->whereBetween('created_at', [$start, $end])
            ->groupBy('period')
            ->orderBy('period')
            ->get();

        return $results->mapWithKeys(function ($item) use ($interval) {
            $period = Carbon::parse($item->period);
            $label = match ($interval) {
                'daily' => $period->format('Y-m-d'),
                'weekly' => 'W'.$period->isoWeek().' '.$period->year, // e.g., W32 2025
                'monthly' => $period->format('Y-m'),
            };

            return [
                $label => [
                    '期間' => $label,
                    '見積_投函費用' => (float) $item->estimate_posting_cost,
                    '見積_印刷費用' => (float) $item->estimate_printing_cost,
                    '見積_配送料' => (float) $item->estimate_delivery_cost,
                    '合計見積費用' => (float) $item->total_estimate_cost,
                    '実績_投函費用' => (float) $item->posting_cost,
                    '実績_印刷費用' => (float) $item->printing_cost,
                    '実績_配送料' => (float) $item->delivery_cost,
                    '合計実績費用' => (float) $item->total_cost,
                ],
            ];
        });
    }

    /**
     * Retrieve the count of orders grouped by their **latest status**
     * from the `order_has_status` relationship for the past 10 months.
     *
     * @return Collection<string, int> A collection of status name => count.
     *
     * @example
     * $statusCounts = $this->getOrdersByLatestStatus();
     *  Output:
     *  [
     *    '確定' => 35,
     *    '承認' => 18,
     *    '下書き' => 7,
     *    ...
     *  ]
     */
    public function getOrdersByLatestStatus(Carbon $start, Carbon $end): Collection
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        // =========================
        // 1) Orders part (existing)
        // =========================
        $orders = Order::active()
            ->whereBetween('order_date', [$start, $end])
            ->whereHas('order_has_status', function ($q) use ($start, $end) {
                $q->where('del_flag', OrderHasStatus::STATUS_ACTIVE)->whereBetween('updated_at', [$start, $end]);
            })
            ->with([
                'order_has_status' => function ($q) use ($start, $end) {
                    $q->where('del_flag', OrderHasStatus::STATUS_ACTIVE)
                        ->whereBetween('updated_at', [$start, $end])
                        ->orderBy('updated_at'); // oldest → newest
                },
                'order_has_status.status',
            ])
            ->get();

        // 最新ステータスを取ってステータス名ごとにカウント
        $orderStatusCounts = $orders
            ->map(function ($o) {
                $latest = $o->order_has_status->last(); // because ordered by updated_at

                return $latest?->status?->status; // 例: '承認済', '却下', etc.
            })
            ->filter()
            ->countBy(); // Collection: ['承認済' => 10, '却下' => 3, ...]

        // =========================================
        // 2) DynamicFormMain part (newly added)
        // =========================================
        $forms = DynamicFormMain::whereBetween('created_at', [$start, $end])
            ->whereHas('status', function ($q) use ($start, $end) {
                $q->where('del_flag', DynamicFormMainStatus::STATUS_ACTIVE)->whereBetween('updated_at', [$start, $end]);
            })
            ->with([
                'status' => function ($q) use ($start, $end) {
                    $q->where('del_flag', DynamicFormMainStatus::STATUS_ACTIVE)
                        ->whereBetween('updated_at', [$start, $end])
                        ->orderBy('updated_at'); // oldest → newest
                },
                'status.status',
            ])
            ->get();

        $formStatusCounts = $forms
            ->map(function ($f) {
                $latest = $f->status->last();

                return $latest?->status?->status;
            })
            ->filter()
            ->countBy(); // Collection: ['承認済' => 5, '却下' => 1, ...]

        // =========================================
        // 3) Merge counts (Order + DynamicFormMain)
        // =========================================
        $merged = $orderStatusCounts
            ->mergeRecursive($formStatusCounts)
            ->map(function ($value) {
                // mergeRecursive の結果は、同じキーがあれば配列になるので合計する
                return is_array($value) ? array_sum($value) : $value;
            })
            ->sortDesc();

        return $merged; // 例: ['承認済' => 15, '却下' => 4, ...]
    }

    /**
     * Get log entry counts over time intervals (daily, weekly, monthly)
     * for the past 10 months from the order_log table.
     *
     * @param  string  $interval  The interval to group logs by. Valid values: 'daily', 'weekly', 'monthly'.
     * @return Collection<string, int> A collection of period => log count.
     *
     * @throws InvalidArgumentException If an invalid interval is passed.
     *
     * @example
     * $dailyLogs = $this->getLogTimelineOverTime('daily');
     * $weeklyLogs = $this->getLogTimelineOverTime('weekly');
     * $monthlyLogs = $this->getLogTimelineOverTime('monthly');
     */
    public function getLogTimelineOverTime(string $interval, Carbon $start, Carbon $end): Collection
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $pgUnit = match ($interval) {
            'daily' => 'day',
            'weekly' => 'week',
            'monthly' => 'month',
            default => throw new InvalidArgumentException('Invalid interval.'),
        };

        $results = OrderLog::selectRaw('DATE_TRUNC(?, created_at) AS period, COUNT(*) AS count', [$pgUnit])
            ->whereBetween('created_at', [$start, $end])
            ->groupBy('period')
            ->orderBy('period')
            ->get();

        return $results->mapWithKeys(function ($row) use ($interval) {
            $period = Carbon::parse($row->period);
            $label = match ($interval) {
                'daily' => $period->format('Y-m-d'),
                'weekly' => '第'.$period->isoWeek().'週',

                'monthly' => $period->format('Y-m'),
            };

            return [$label => $row->count];
        });
    }

    /**
     * Get system activity counts grouped by time interval from the `recent_activities` table
     * for the last 10 months.
     *
     * Intervals:
     * - 'daily'   => YYYY-MM-DD
     * - 'weekly'  => ISO YYYY-WW
     * - 'monthly' => YYYY-MM
     *
     * @param  string  $interval  One of 'daily', 'weekly', or 'monthly'.
     * @return Collection<string, int> A collection where the key is the time period and value is the count.
     *
     * @throws InvalidArgumentException For unsupported interval values.
     *
     * @example
     * $monthlyActivity = $this->getActivityTimelineOverTime('monthly');
     * $dailyActivity = $this->getActivityTimelineOverTime('daily');
     */
    public function getActivityTimelineOverTime(string $interval, Carbon $start, Carbon $end): Collection
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $pgUnit = match ($interval) {
            'daily' => 'day',
            'weekly' => 'week',
            'monthly' => 'month',
            default => throw new InvalidArgumentException('Invalid interval.'),
        };

        $recentActivityResults = RecentActivity::selectRaw('DATE_TRUNC(?, created_at) AS period, COUNT(*) AS count', [$pgUnit])
            ->whereBetween('created_at', [$start, $end])
            ->groupBy('period')
            ->get();

        $orderLogResults = OrderLog::selectRaw('DATE_TRUNC(?, created_at) AS period, COUNT(*) AS count', [$pgUnit])
            ->whereBetween('created_at', [$start, $end])
            ->groupBy('period')
            ->get();

        $loginHistoryResults = TenantLoginHistory::selectRaw('DATE_TRUNC(?, logged_in_at) AS period, COUNT(*) AS count', [$pgUnit])
            ->whereBetween('logged_in_at', [$start, $end])
            ->groupBy('period')
            ->get();

        $combined = collect();

        $formatPeriod = function ($periodRaw) use ($interval) {
            $period = Carbon::parse($periodRaw);

            return match ($interval) {
                'daily' => $period->format('Y-m-d'),
                'weekly' => '第'.$period->isoWeek().'週',
                'monthly' => $period->format('Y-m'),
            };
        };

        foreach ($recentActivityResults as $row) {
            $label = $formatPeriod($row->period);
            $combined->put((string) $label, (int) ($combined->get($label, 0) + $row->count));
        }

        foreach ($orderLogResults as $row) {
            $label = $formatPeriod($row->period);
            $combined->put((string) $label, (int) ($combined->get($label, 0) + $row->count));
        }

        foreach ($loginHistoryResults as $row) {
            $label = $formatPeriod($row->period);
            $combined->put((string) $label, (int) ($combined->get($label, 0) + $row->count));
        }

        return $combined->sortKeys();
    }

    /**
     * Get the count of active vs idle users based on the `recent_activities` table
     * over the last 10 months.
     *
     * Active users: Performed at least 1 activity.
     * Idle users: Have not performed any activity.
     *
     * @return Collection<string, int> A collection with keys 'active' and 'idle'.
     *
     * @example
     * $result = $this->getActiveVsIdleUsers();
     *  Output: ['active' => 42, 'idle' => 13]
     */
    public function getActiveVsIdleUsersOverTime(string $interval, Carbon $start, Carbon $end): Collection
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        $totalUsers = User::where('del_flag', User::STATUS_ACTIVE)->count();

        $activeOrderUsers = Order::active()
            ->whereBetween('created_at', [$start, $end])
            ->whereNotNull('user_id')
            ->distinct('user_id')
            ->pluck('user_id')
            ->toArray();

        $activeFormUsers = DynamicFormMain::where('del_flag', false)
            ->whereBetween('created_at', [$start, $end])
            ->whereNotNull('user_id')
            ->distinct('user_id')
            ->pluck('user_id')
            ->toArray();

        $activeOrderLogUsers = OrderLog::whereBetween('created_at', [$start, $end])
            ->whereNotNull('user_id')
            ->distinct('user_id')
            ->pluck('user_id')
            ->toArray();

        $activeRecentActivityUsers = RecentActivity::whereBetween('created_at', [$start, $end])
            ->whereNotNull('user_id')
            ->distinct('user_id')
            ->pluck('user_id')
            ->toArray();

        $activeLoginUsers = TenantLoginHistory::whereBetween('logged_in_at', [$start, $end])
            ->whereNotNull('user_id')
            ->distinct('user_id')
            ->pluck('user_id')
            ->toArray();

        $activeCount = count(array_unique(array_merge(
            $activeOrderUsers,
            $activeFormUsers,
            $activeOrderLogUsers,
            $activeRecentActivityUsers,
            $activeLoginUsers
        )));
        $idleCount = max(0, $totalUsers - $activeCount);

        $label = match ($interval) {
            'daily' => $start->format('Y-m-d').' ~ '.$end->format('Y-m-d'),
            'weekly' => '第'.$start->isoWeek().'週 ~ 第'.$end->isoWeek().'週',
            'monthly' => $start->format('Y-m').' ~ '.$end->format('Y-m'),
            default => '期間全体',
        };

        return collect([
            $label => [
                'アクティブユーザー数' => $activeCount,
                '非アクティブユーザー数' => $idleCount,
            ],
        ]);
    }

    /**
     * Get the flow of order lifecycle transitions based on status history.
     * Calculates how many times each transition (e.g., '下書き→承認') occurred
     * within the last 10 months.
     *
     * @return Collection<string, int> A collection of 'from→to' => count transitions.
     *
     * @example
     * $transitions = $this->getOrderLifecycleTransitions();
     *  Output: [
     *    '下書き→承認' => 45,
     *    '承認→確定' => 38,
     *    '確定→配達中' => 22,
     *  ]
     */
    public function getOrderLifecycleTransitions(string $interval, Carbon $start, Carbon $end): Collection
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $timeline = [];

        // ---------------------------------
        // 共通ロジックをクロージャに切り出し
        // ---------------------------------
        $accumulateTransitions = function ($models, string $relationName) use (&$timeline, $interval) {
            foreach ($models as $model) {
                $statuses = $model->{$relationName}->values();

                for ($i = 1; $i < $statuses->count(); $i++) {
                    $prev = $statuses[$i - 1];
                    $curr = $statuses[$i];

                    // 同じステータスへの連続更新は無視
                    if (($prev->status_status_id ?? null) === ($curr->status_status_id ?? null)) {
                        continue;
                    }

                    $transition = "{$prev->status->status}→{$curr->status->status}";

                    $period = $curr->updated_at instanceof Carbon ? $curr->updated_at : Carbon::parse($curr->updated_at);

                    $label = match ($interval) {
                        'daily' => $period->format('Y-m-d'),
                        'weekly' => '第'.$period->isoWeek().'週', // 週＋年にしたい場合: . ' ' . $period->isoWeekYear()
                        'monthly' => $period->format('Y-m'),
                        default => throw new InvalidArgumentException('Invalid interval.'),
                    };

                    if (! isset($timeline[$label])) {
                        $timeline[$label] = [];
                    }

                    $timeline[$label][$transition] = ($timeline[$label][$transition] ?? 0) + 1;
                }
            }
        };

        // =========================
        // 1) Order 側（既存ロジック）
        // =========================
        $orders = Order::active()
            ->whereHas('all_statuses', fn ($q) => $q->whereBetween('updated_at', [$start, $end]))
            ->with([
                'all_statuses' => fn ($q) => $q
                    ->whereBetween('updated_at', [$start, $end])
                    ->orderBy('updated_at')
                    ->orderBy('order_status_id'), // ← 正しい PK
                'all_statuses.status',
            ])
            ->get(['order_id']);

        $accumulateTransitions($orders, 'all_statuses');

        // ======================================
        // 2) DynamicFormMain 側を追加（新規）
        // ======================================
        $forms = DynamicFormMain::active()
            ->whereHas('status', fn ($q) => $q->whereBetween('updated_at', [$start, $end]))
            ->with([
                'status' => fn ($q) => $q->whereBetween('updated_at', [$start, $end])->orderBy('updated_at'),
                // フォーム側の PK カラム名があればここに追加:
                // ->orderBy('dynamic_form_status_id')
                'status.status',
            ])
            ->get(['dynamic_form_main_id']);

        $accumulateTransitions($forms, 'status');

        // ラベル順にソートして返す
        return collect($timeline)->sortKeys();
    }

    /**
     * Get cost efficiency per store by aggregating order cost metrics
     * and calculating average cost per order.
     *
     * Results include:
     * - store_id
     * - store_name
     * - total order
     * - total actual cost
     * - total estimated cost
     * - average actual cost per order
     * - average estimate per order
     *
     * @return Collection<int, array{
     *     store_id: int,
     *     store_name: string,
     *     total_orders: int,
     *     total_cost: float,
     *     total_estimate_cost: float,
     *     avg_cost_per_order: float,
     *     avg_estimate_per_order: float
     * }>
     *
     * @example
     * $efficiency = $this->getCostEfficiencyPerStore();
     *  Output:
     *  [
     *    [
     *      'store_id' => 1,
     *      'store_name' => 'Tokyo HQ',
     *      'total_orders' => 120,
     *      'total_cost' => 1250000,
     *      'total_estimate_cost' => 1150000,
     *      'avg_cost_per_order' => 10416.66,
     *      'avg_estimate_per_order' => 9583.33,
     *    ],
     *    ...
     *  ]
     */
    public function getCostEfficiencyPerStore(string $interval, Carbon $start, Carbon $end): Collection
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $orders = Order::active()
            ->whereBetween('created_at', [$start, $end])
            ->with(['order_has_stores.store:store_id,store_name,del_flag'])
            ->get(['order_id', 'created_at', 'total_cost', 'total_estimate_cost']);

        $timeline = [];

        foreach ($orders as $order) {
            $period = $order->created_at instanceof Carbon ? $order->created_at : Carbon::parse($order->created_at);
            $label = match ($interval) {
                'daily' => $period->format('Y-m-d'),
                'weekly' => '第'.$period->isoWeek().'週',
                'monthly' => $period->format('Y-m'),
                default => throw new InvalidArgumentException('Invalid interval.'),
            };

            foreach ($order->order_has_stores as $pivot) {
                $store = $pivot->store;
                if (! $store) {
                    continue;
                }

                $key = $store->store_name;
                if (! isset($timeline[$label][$key])) {
                    $timeline[$label][$key] = [
                        '店舗ID' => $store->store_id,
                        '店舗名' => $store->store_name,
                        '発注件数' => 0,
                        '合計コスト' => 0,
                        '合計見積コスト' => 0,
                        '1件あたりコスト' => 0,
                        '1件あたり見積' => 0,
                    ];
                }

                $timeline[$label][$key]['発注件数'] += 1;
                $timeline[$label][$key]['合計コスト'] += (int) ($order->total_cost ?? 0);
                $timeline[$label][$key]['合計見積コスト'] += (int) ($order->total_estimate_cost ?? 0);
            }
        }

        foreach ($timeline as $label => &$stores) {
            foreach ($stores as &$row) {
                $n = max(0, (int) $row['発注件数']);
                $row['1件あたりコスト'] = $n ? round($row['合計コスト'] / $n, 2) : 0;
                $row['1件あたり見積'] = $n ? round($row['合計見積コスト'] / $n, 2) : 0;
            }
            unset($row);
        }
        unset($stores);

        return collect($timeline)->sortKeys();
    }

    /**
     * Get approval delay statistics for all order that were approved
     * within the last 10 months.
     *
     * Delay is measured as: approved_at - order_date (in hours).
     *
     * @return Collection<string, float> A collection with:
     *                                   - avg_delay_hours
     *                                   - min_delay_hours
     *                                   - max_delay_hours
     *
     * @example
     * $delays = $this->getApprovalDelays();
     *  Output:
     *  [
     *    'avg_delay_hours' => 16.42,
     *    'min_delay_hours' => 0.5,
     *    'max_delay_hours' => 72.0,
     *  ]
     */
    public function getApprovalDelays(string $interval, Carbon $start, Carbon $end): Collection
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        $approvedStatusIds = WorkflowStep::query()
            ->get(['approve_next_status_id', 'order_status_any_approved_id', 'step_field_value_partial'])
            ->flatMap(fn ($s) => [
                $s->approve_next_status_id,
                $s->order_status_any_approved_id,
                is_numeric($s->step_field_value_partial) ? (int) $s->step_field_value_partial : null,
            ])
            ->filter()
            ->unique()
            ->toArray();

        // Fallback or explicit "Approved" status
        $defaultApprovedId = Status::where('status', '承認済')->value('status_id');
        if ($defaultApprovedId) {
            $approvedStatusIds[] = $defaultApprovedId;
        }
        $approvedStatusIds = array_unique($approvedStatusIds);

        if (empty($approvedStatusIds)) {
            $approvedStatusIds = [1]; // Global fallback
        }

        // =========================
        // 1) Orders side
        // =========================
        $approvedOrderSub = OrderHasStatus::active()
            ->select('order_order_id', DB::raw('MIN(updated_at) AS approved_at'))
            ->whereIn('status_status_id', $approvedStatusIds)
            ->whereBetween('updated_at', [$start, $end])
            ->groupBy('order_order_id');

        $orderRows = Order::active()
            ->joinSub($approvedOrderSub, 'appr', function ($join) {
                $join->on('appr.order_order_id', '=', 'order.order_id');
            })
            ->get([
                'order.order_id',
                'order.created_at as requested_at', // ★ use created_at as start
                'appr.approved_at',
            ]);

        // =========================
        // 2) DynamicFormMain side
        // =========================
        $approvedFormSub = DynamicFormMainStatus::active()
            ->select('dynamic_form_main_dynamic_form_main_id as dynamic_form_main_id', DB::raw('MIN(updated_at) AS approved_at'))
            ->whereIn('status_status_id', $approvedStatusIds)
            ->whereBetween('updated_at', [$start, $end])
            ->groupBy('dynamic_form_main_dynamic_form_main_id');

        $formRows = DynamicFormMain::active()
            ->joinSub($approvedFormSub, 'appr', function ($join) {
                $join->on('appr.dynamic_form_main_id', '=', 'dynamic_form_main.dynamic_form_main_id');
            })
            ->get([
                'dynamic_form_main.dynamic_form_main_id',
                'dynamic_form_main.created_at as requested_at', // ★ or deliver_date, etc.
                'appr.approved_at',
            ]);

        // Optionally tag source if you want to debug/split later
        $rows = $orderRows
            ->map(function ($row) {
                $row->source = 'order';

                return $row;
            })
            ->concat(
                $formRows->map(function ($row) {
                    $row->source = 'dynamic_form';

                    return $row;
                }),
            );

        // =========================
        // 3) Calculate delays
        // =========================
        $timeline = [];

        foreach ($rows as $row) {
            $requestedAt = $row->requested_at instanceof Carbon ? $row->requested_at : Carbon::parse($row->requested_at);

            $approvedAt = $row->approved_at instanceof Carbon ? $row->approved_at : Carbon::parse($row->approved_at);

            // (オプション) DB が UTC ならここでアプリタイムゾーンに揃える
            // $requestedAt = $requestedAt->clone()->setTimezone(config('app.timezone'));
            // $approvedAt  = $approvedAt->clone()->setTimezone(config('app.timezone'));

            // データ異常ガード: 承認日時 < 受付日時 はスキップ
            if ($approvedAt->lessThan($requestedAt)) {
                continue;
            }

            $hoursDiff = round($requestedAt->diffInSeconds($approvedAt) / 3600, 2);

            $label = match ($interval) {
                'daily' => $approvedAt->format('Y-m-d'),
                'weekly' => '第'.$approvedAt->isoWeek().'週',
                'monthly' => $approvedAt->format('Y-m'),
                default => throw new InvalidArgumentException('Invalid interval.'),
            };

            $timeline[$label]['delay_hours'][] = $hoursDiff;
        }

        // =========================
        // 4) Aggregate stats per period
        // =========================
        foreach ($timeline as $label => &$data) {
            $delays = $data['delay_hours'] ?? [];
            $count = count($delays);

            $data = [
                '平均承認遅延時間（時間）' => $count ? round(array_sum($delays) / $count, 2) : 0,
                '最小承認遅延時間（時間）' => $count ? round(min($delays), 2) : 0,
                '最大承認遅延時間（時間）' => $count ? round(max($delays), 2) : 0,
                '24時間超遅延件数' => $count ? count(array_filter($delays, fn ($h) => $h > 24)) : 0,
            ];
        }
        unset($data);

        return collect($timeline)->sortKeys();
    }

    // Inside WidgetRepository class
    private function getFlowStatusIdSets(): array
    {
        $get = fn ($k) => (int) (TenantContext::get($k->value) ?? 0);

        // 11 statuses (Mermaid)
        $byName = [
            // Supplier
        ];

        $all = array_values(array_unique(array_filter(array_values($byName))));

        return ['byName' => $byName, 'all' => $all];
    }

    private function orderFlowAggQuery(?string $supplierName = null)
    {
        $ohp = (new OrderHasProduct)->getTable();

        $base = DB::table("$ohp as ohp")
            ->selectRaw(
                '
            ohp.order_order_id,

            MIN(ohp.hq_confirmed)        as hq_min,
            MAX(ohp.hq_confirmed)        as hq_max,
            SUM(CASE WHEN ohp.hq_confirmed = 0 THEN 1 ELSE 0 END) as hq_c0,
            SUM(CASE WHEN ohp.hq_confirmed = 1 THEN 1 ELSE 0 END) as hq_c1,
            SUM(CASE WHEN ohp.hq_confirmed = 2 THEN 1 ELSE 0 END) as hq_c2,

            MIN(ohp.supplier_confirmed)  as sup_min,
            MAX(ohp.supplier_confirmed)  as sup_max,
            SUM(CASE WHEN ohp.supplier_confirmed = 0 THEN 1 ELSE 0 END) as sup_c0,
            SUM(CASE WHEN ohp.supplier_confirmed = 1 THEN 1 ELSE 0 END) as sup_c1,
            SUM(CASE WHEN ohp.supplier_confirmed = 2 THEN 1 ELSE 0 END) as sup_c2,
            SUM(CASE WHEN ohp.supplier_confirmed = 3 THEN 1 ELSE 0 END) as sup_c3,

            MIN(ohp.deliver_confirmed)   as del_min,
            MAX(ohp.deliver_confirmed)   as del_max,
            SUM(CASE WHEN ohp.deliver_confirmed  = 0 THEN 1 ELSE 0 END) as del_c0,
            SUM(CASE WHEN ohp.deliver_confirmed  = 1 THEN 1 ELSE 0 END) as del_c1
        ',
            )
            ->groupBy('ohp.order_order_id');

        // scope by supplier_name if we have one
        if (! empty($supplierName)) {
            $base->where('ohp.supplier_name', $supplierName);
        }

        return $base;
    }

    private function countOrdersForFlowStatus(int $statusId): int
    {
        $get = fn ($k) => (int) (TenantContext::get($k->value) ?? 0);
        $ctx = [];
        $currentSupplierId = current_user()->supplier_supplier_id ?? null;
        $currentSupplierName = null;
        if ($currentSupplierId) {
            $currentSupplierName = Supplier::where('supplier_id', $currentSupplierId)
                ->where('del_flag', Supplier::STATUS_ACTIVE) // if you have del_flag
                ->value('supplier_name');
        }
        // use the aggregation as a subquery so we can refer to aliases in WHERE
        $aggSub = DB::query()->fromSub($this->orderFlowAggQuery($currentSupplierName), 'agg');

        // === HQ side ===
        // if (isset($ctx['ongoing_first']) && $statusId === $ctx['ongoing_first']) {
        //   // 全て0 → 承認申請中
        //   return (clone $aggSub)->where('hq_min', 0)->where('hq_max', 0)->count();
        // } elseif ( isset($ctx['ongoing']) && $statusId === $ctx['ongoing']) {
        //   // 全て0＋一部1（かつ2は無し）
        //   return (clone $aggSub)
        //     ->where('hq_min', 0)
        //     ->where('hq_max', 1)
        //     ->where('hq_c1', '>', 0)
        //     ->where('hq_c2', 0)
        //     ->count();
        // } elseif (isset($ctx['ongoing_one_reject']) && $statusId === $ctx['ongoing_one_reject']) {
        //   // 全て0＋一部2（かつ1は無し）
        //   return (clone $aggSub)->where('hq_c0', '>', 0)->where('hq_c2', '>', 0)->where('hq_c1', 0)->count();
        // } elseif ($statusId === $ctx['hq_approved']) {
        //   // 全て1
        //   return (clone $aggSub)->where('hq_min', 1)->where('hq_max', 1)->count();
        // } elseif ( isset($ctx['hq_approved_one_re']) && $statusId === $ctx['hq_approved_one_re']) {
        //   // 全て1＋一部2（かつ0は無し）
        //   return (clone $aggSub)->where('hq_c1', '>', 0)->where('hq_c2', '>', 0)->where('hq_c0', 0)->count();
        // } elseif ($statusId === $ctx['hq_rejected']) {
        //   // 全て2
        //   return (clone $aggSub)->where('hq_min', 2)->where('hq_max', 2)->count();
        // }

        // === Supplier side ===
        // if ($statusId === $ctx['delivery_ongoing']) {
        //   // Supplier 全て1
        //   return (clone $aggSub)->where('sup_min', 1)->where('sup_max', 1)->count();
        // } elseif ($statusId === $ctx['delivery_one_re']) {
        //   // Supplier 全て1＋一部2（かつ0は無し）
        //   return (clone $aggSub)->where('sup_c1', '>', 0)->where('sup_c2', '>', 0)->where('sup_c0', 0)->count();
        // } elseif ($statusId === $ctx['sup_rejected']) {
        //   // Supplier 全て2
        //   return (clone $aggSub)->where('sup_min', 2)->where('sup_max', 2)->count();
        // } elseif ($statusId === $ctx['sup_delivered']) {
        //   // Delivery 全て1
        //   return (clone $aggSub)->where('del_min', 1)->where('del_max', 1)->count();
        // } elseif ($statusId === $ctx['sup_forced_rej']) {
        //   // 強制却下（与実績あり却下）→ 1つでも3
        //   return (clone $aggSub)->where('sup_c3', '>', 0)->count();
        // }

        // Not one of the 11 Mermaid statuses → tell caller to use default
        return -1;
    }

    protected function resolveAssignedStoreIds(): array
    {
        if ($this->_cachedStoreIds !== null) {
            return $this->_cachedStoreIds;
        }

        $storesHasUsers = current_user()->stores()->with('store')->get();

        $this->_cachedStoreIds = $storesHasUsers
            ->pluck('store.store_id') // Correct primary key
            ->filter()
            ->unique()
            ->values()
            ->all();

        return $this->_cachedStoreIds;
    }

    protected function resolveProductCategoryNames(): array
    {
        if ($this->_cachedMainCategoryIds !== null) {
            // NOTE: This actually returns NAMES, so I should probably have a separate cache if I wanted to be strict,
            // but the IDs cache is for the IDs themselves. Let's just cache the results of this method specifically.
        }

        $user = current_user();
        if (! $user) {
            return [];
        }

        // Load product main categories + their workflows
        $categories = $user->productMainCategories()->with('workflow')->get();

        // Collect workflow names (unique, non-null)
        return $categories->pluck('workflow.name')->filter()->unique()->values()->all();
    }

    /**
     * Get workflow names for DynamicFormMain categories assigned to current user.
     *
     * @return array<string>
     */
    protected function resolveDynamicFormWorkflowNames(): array
    {
        $user = current_user();
        if (! $user) {
            return [];
        }

        // User ↔ DynamicFormMainCategory (pivot) → workflow
        $categories = $user->dynamicFormMainCategories()->with('workflow')->get();

        return $categories->pluck('workflow.name')->filter()->unique()->values()->all();
    }

    protected function resolveProductCategoryID(): array
    {
        $user = current_user();
        if (! $user) {
            return [];
        }

        // Load product main categories assigned to the user
        $categories = $user->productMainCategories()->get(['product_main_category_id']);

        return $categories->pluck('product_main_category_id')->filter()->unique()->values()->all();
    }

    // ---------------------------------------------------------------------
    // Approval-flow chart metrics (Order + DynamicForm)
    // ---------------------------------------------------------------------

    /**
     * Resolve workflow step labels (for charts).
     *
     * @param  array<int|string>  $stepIds
     * @return array<string,string> [step_id => "pos. name"]
     */
    private function workflowStepLabels(array $stepIds): array
    {
        $stepIds = array_values(array_unique(array_filter(array_map(fn ($v) => (int) $v, $stepIds))));
        if (empty($stepIds)) {
            return [];
        }

        $steps = WorkflowStep::query()
            ->whereIn('id', $stepIds)
            ->get(['id', 'position', 'name']);

        $out = [];
        foreach ($steps as $s) {
            $id = (string) $s->id;
            $pos = $s->position ?? '';
            $name = $s->name ?? '';
            $out[$id] = trim($pos !== '' ? $pos.'. '.$name : $name);
        }

        return $out;
    }

    /**
     * Bucket cycle time (hours) into chart-friendly bins.
     */
    private function bucketizeCycleTimeHours(float $hours): string
    {
        if ($hours <= 6) {
            return '〜6時間';
        }
        if ($hours <= 24) {
            return '6〜24時間';
        }
        if ($hours <= 48) {
            return '24〜48時間';
        }

        return '48時間以上';
    }

    /**
     * Resolve workflow "approved" status ids based on WorkflowStep definition.
     *
     * @return array<int>
     */
    private function resolveApprovedStatusIds(): array
    {
        $approvedStatusIds = WorkflowStep::query()
            ->get(['approve_next_status_id', 'order_status_any_approved_id', 'step_field_value_partial'])
            ->flatMap(fn ($s) => [
                $s->approve_next_status_id,
                $s->order_status_any_approved_id,
                is_numeric($s->step_field_value_partial) ? (int) $s->step_field_value_partial : null,
            ])
            ->filter()
            ->unique()
            ->values()
            ->all();

        // Fallback or explicit "承認済" status
        $defaultApprovedId = Status::where('status', '承認済')->value('status_id');
        if ($defaultApprovedId) {
            $approvedStatusIds[] = (int) $defaultApprovedId;
        }

        return array_values(array_unique(array_map(fn ($v) => (int) $v, $approvedStatusIds)));
    }

    // ----------------------------
    // Orders (workflow approvals)
    // ----------------------------

    public function getOrderWorkflowStepDistribution(string $interval, Carbon $start, Carbon $end): Collection
    {
        $rows = OrderHasApprove::query()
            ->whereBetween('updated_at', [$start, $end])
            ->whereNotNull('workflow_steps_id')
            ->select('workflow_steps_id', DB::raw('COUNT(*) AS c'))
            ->groupBy('workflow_steps_id')
            ->get();

        $stepIds = $rows->pluck('workflow_steps_id')->filter()->unique()->values()->all();
        $labels = $this->workflowStepLabels($stepIds);

        $data = [];
        foreach ($rows as $r) {
            $id = (string) $r->workflow_steps_id;
            $label = $labels[$id] ?? ('Step#'.$id);
            $data[$label] = (int) ($r->c ?? 0);
        }

        arsort($data);

        return collect($data);
    }

    public function getOrderApproverWorkload(string $interval, Carbon $start, Carbon $end): Collection
    {
        $rows = OrderHasApprove::query()
            ->whereBetween('updated_at', [$start, $end])
            ->whereNotNull('user_id')
            ->select('user_id', DB::raw('COUNT(*) AS c'))
            ->groupBy('user_id')
            ->get();

        $userIds = $rows->pluck('user_id')->filter()->unique()->values()->all();
        $users = User::query()
            ->whereIn('id', $userIds)
            ->get(['id', 'user_name'])
            ->keyBy('id');

        $data = [];
        foreach ($rows as $r) {
            $id = (string) $r->user_id;
            $label = $users->has((int) $r->user_id) ? ($users[(int) $r->user_id]->user_name ?? '') : ('User#'.$id);
            $label = $label !== '' ? $label : ('User#'.$id);
            $data[$label] = (int) ($r->c ?? 0);
        }

        arsort($data);

        return collect($data);
    }

    public function getOrderApprovalFunnel(string $interval, Carbon $start, Carbon $end): Collection
    {
        $first = Order::active()
            ->whereNotNull('first_time_approval_date')
            ->whereBetween('first_time_approval_date', [$start, $end])
            ->count();

        $final = Order::active()
            ->whereNotNull('final_approval_date')
            ->whereBetween('final_approval_date', [$start, $end])
            ->count();

        return collect([
            '初回承認' => (int) $first,
            '最終承認' => (int) $final,
        ]);
    }

    public function getOrderCycleTimeBins(string $interval, Carbon $start, Carbon $end): Collection
    {
        $approvedStatusIds = $this->resolveApprovedStatusIds();

        $approvedOrderSub = OrderHasStatus::active()
            ->select('order_order_id', DB::raw('MIN(updated_at) AS approved_at'))
            ->whereIn('status_status_id', $approvedStatusIds)
            ->whereBetween('updated_at', [$start, $end])
            ->groupBy('order_order_id');

        $rows = Order::active()
            ->joinSub($approvedOrderSub, 'appr', function ($join) {
                $join->on('appr.order_order_id', '=', 'order.order_id');
            })
            ->get([
                'order.order_id',
                'order.created_at as requested_at',
                'appr.approved_at',
            ]);

        $data = [
            '〜6時間' => 0,
            '6〜24時間' => 0,
            '24〜48時間' => 0,
            '48時間以上' => 0,
        ];

        foreach ($rows as $row) {
            $requestedAt = $row->requested_at instanceof Carbon ? $row->requested_at : Carbon::parse($row->requested_at);
            $approvedAt = $row->approved_at instanceof Carbon ? $row->approved_at : Carbon::parse($row->approved_at);
            if ($approvedAt->lessThan($requestedAt)) {
                continue;
            }

            $hours = $requestedAt->diffInSeconds($approvedAt) / 3600.0;
            $bucket = $this->bucketizeCycleTimeHours($hours);
            $data[$bucket] = ($data[$bucket] ?? 0) + 1;
        }

        return collect($data);
    }

    public function getOrderRejectionRateByWorkflowStep(string $interval, Carbon $start, Carbon $end): Collection
    {
        // Rejection definition:
        // For each workflow step, compare the ORDER's *latest* status to:
        //   workflow_steps.order_status_all_rejected_id
        //
        // Denominator: order_has_approve rows in the time range for that workflow step.
        // Numerator: those rows where the linked order's latest status is the step's "all rejected" status.

        $latestMaxSub = OrderHasStatus::active()
            ->select('order_order_id', DB::raw('MAX(updated_at) AS max_updated_at'))
            ->groupBy('order_order_id');

        $latestStatusSub = DB::table('order_has_status as ohs')
            ->joinSub($latestMaxSub, 'mx', function ($join) {
                $join->on('ohs.order_order_id', '=', 'mx.order_order_id')
                    ->on('ohs.updated_at', '=', 'mx.max_updated_at');
            })
            ->select('ohs.order_order_id', 'ohs.status_status_id');

        $rows = DB::table('order_has_approve as oha')
            ->join('workflow_steps as ws', 'oha.workflow_steps_id', '=', 'ws.id')
            ->joinSub($latestStatusSub, 'ls', function ($join) {
                $join->on('ls.order_order_id', '=', 'oha.order_order_id');
            })
            ->whereBetween('oha.updated_at', [$start, $end])
            ->whereNotNull('oha.workflow_steps_id')
            ->whereNotNull('ws.order_status_all_rejected_id')
            ->selectRaw(
                'oha.workflow_steps_id, COUNT(*) AS total,
                 SUM(CASE WHEN ls.status_status_id = ws.order_status_all_rejected_id THEN 1 ELSE 0 END) AS rejected'
            )
            ->groupBy('oha.workflow_steps_id')
            ->get();

        $stepIds = $rows->pluck('workflow_steps_id')->filter()->unique()->values()->all();
        $labels = $this->workflowStepLabels($stepIds);

        $data = [];
        foreach ($rows as $r) {
            $id = (string) $r->workflow_steps_id;
            $label = $labels[$id] ?? ('Step#'.$id);
            $total = (int) ($r->total ?? 0);
            $rejected = (int) ($r->rejected ?? 0);
            $rate = $total > 0 ? ($rejected / $total) * 100.0 : 0.0;
            $data[$label] = round($rate, 2);
        }

        arsort($data);

        return collect($data);
    }

    public function getOrderTimeInStepAvg(string $interval, Carbon $start, Carbon $end): Collection
    {
        $rows = OrderHasApprove::query()
            ->whereBetween('updated_at', [$start, $end])
            ->whereNotNull('workflow_steps_id')
            ->select(
                'workflow_steps_id',
                DB::raw('AVG(EXTRACT(EPOCH FROM (updated_at - created_at))) / 3600.0 AS avg_hours')
            )
            ->groupBy('workflow_steps_id')
            ->get();

        $stepIds = $rows->pluck('workflow_steps_id')->filter()->unique()->values()->all();
        $labels = $this->workflowStepLabels($stepIds);

        $data = [];
        foreach ($rows as $r) {
            $id = (string) $r->workflow_steps_id;
            $label = $labels[$id] ?? ('Step#'.$id);
            $avg = (float) ($r->avg_hours ?? 0);
            $data[$label] = round($avg, 2);
        }

        arsort($data);

        return collect($data);
    }

    /**
     * Apex heatmap: average time-in-step per workflow step.
     *
     * Heatmap axes:
     * - X: workflow step label (ordered by workflow_steps.position)
     * - Y: a single category ("平均滞留時間(時間)")
     * - cell value: avg hours spent in that step
     */
    public function getOrderApprovalStuckHeatmap(string $interval, Carbon $start, Carbon $end): array
    {
        $rows = OrderHasApprove::query()
            ->whereBetween('updated_at', [$start, $end])
            ->whereNotNull('workflow_steps_id')
            ->select(
                'workflow_steps_id',
                DB::raw('AVG(EXTRACT(EPOCH FROM (updated_at - created_at))) / 3600.0 AS avg_hours')
            )
            ->groupBy('workflow_steps_id')
            ->get();

        $stepIds = $rows->pluck('workflow_steps_id')->filter()->unique()->values()->all();
        $labels = $this->workflowStepLabels($stepIds);

        // Preserve ordering by workflow step position.
        $orderedSteps = WorkflowStep::query()
            ->whereIn('id', $stepIds)
            ->orderBy('position')
            ->get(['id', 'position', 'name']);

        $out = [];
        $yLabel = '平均滞留時間(時間)';

        foreach ($orderedSteps as $ws) {
            $id = (string) $ws->id;
            $label = $labels[$id] ?? ('Step#'.$id);

            // find avg row for this step id
            $row = $rows->firstWhere('workflow_steps_id', $ws->id);
            $avg = (float) ($row?->avg_hours ?? 0);
            $out[$label] = [
                $yLabel => round($avg, 2),
            ];
        }

        return $out;
    }

    public function getOrderWorkflowTransitionCounts(string $interval, Carbon $start, Carbon $end): Collection
    {
        $rows = OrderHasApprove::query()
            ->whereBetween('updated_at', [$start, $end])
            ->whereNotNull('order_order_id')
            ->whereNotNull('workflow_steps_id')
            ->orderBy('order_order_id')
            ->orderBy('updated_at')
            ->get(['order_order_id', 'workflow_steps_id', 'updated_at']);

        $stepIds = $rows->pluck('workflow_steps_id')->filter()->unique()->values()->all();
        $labels = $this->workflowStepLabels($stepIds);

        $prevByOrder = [];
        $transitions = [];

        foreach ($rows as $r) {
            $orderId = (int) $r->order_order_id;
            $curr = (int) $r->workflow_steps_id;

            if (! array_key_exists($orderId, $prevByOrder)) {
                $prevByOrder[$orderId] = $curr;

                continue;
            }

            $from = (int) $prevByOrder[$orderId];
            if ($from !== $curr) {
                $fromLabel = $labels[(string) $from] ?? ('Step#'.$from);
                $toLabel = $labels[(string) $curr] ?? ('Step#'.$curr);
                $label = $fromLabel.' -> '.$toLabel;
                $transitions[$label] = ($transitions[$label] ?? 0) + 1;
            }

            $prevByOrder[$orderId] = $curr;
        }

        arsort($transitions);

        return collect($transitions);
    }

    /**
     * Apex sankey: approval step transitions (from -> to).
     *
     * Result shape (JS expects):
     * [
     *   { from: 'Step A', to: 'Step B', weight: 12 },
     *   ...
     * ]
     */
    public function getOrderWorkflowTransitionSankey(string $interval, Carbon $start, Carbon $end): array
    {
        $rows = OrderHasApprove::query()
            ->whereBetween('updated_at', [$start, $end])
            ->whereNotNull('order_order_id')
            ->whereNotNull('workflow_steps_id')
            ->orderBy('order_order_id')
            ->orderBy('updated_at')
            ->get(['order_order_id', 'workflow_steps_id', 'updated_at']);

        $stepIds = $rows->pluck('workflow_steps_id')->filter()->unique()->values()->all();
        $labels = $this->workflowStepLabels($stepIds);

        $prevByOrder = [];
        $links = [];

        foreach ($rows as $r) {
            $orderId = (int) $r->order_order_id;
            $curr = (int) $r->workflow_steps_id;

            if (! array_key_exists($orderId, $prevByOrder)) {
                $prevByOrder[$orderId] = $curr;

                continue;
            }

            $from = (int) $prevByOrder[$orderId];
            if ($from !== $curr) {
                $fromLabel = $labels[(string) $from] ?? ('Step#'.$from);
                $toLabel = $labels[(string) $curr] ?? ('Step#'.$curr);

                $k = $fromLabel.' -> '.$toLabel;
                $links[$k]['from'] = $fromLabel;
                $links[$k]['to'] = $toLabel;
                $links[$k]['weight'] = ($links[$k]['weight'] ?? 0) + 1;
            }

            $prevByOrder[$orderId] = $curr;
        }

        // Convert associative map to apex-ready array.
        $out = array_values(array_map(function ($v) {
            return [
                'from' => $v['from'],
                'to' => $v['to'],
                'weight' => (int) ($v['weight'] ?? 0),
            ];
        }, $links));

        // Sort biggest first for readability.
        usort($out, fn ($a, $b) => ($b['weight'] ?? 0) <=> ($a['weight'] ?? 0));

        return $out;
    }

    public function getOrderStoreManagerConfirmedRateByWorkflowStep(string $interval, Carbon $start, Carbon $end): Collection
    {
        $rows = OrderHasApprove::query()
            ->whereBetween('updated_at', [$start, $end])
            ->whereNotNull('workflow_steps_id')
            ->selectRaw(
                'workflow_steps_id, COUNT(*) AS total, SUM(CASE WHEN store_manager_confirmed = true THEN 1 ELSE 0 END) AS confirmed'
            )
            ->groupBy('workflow_steps_id')
            ->get();

        $stepIds = $rows->pluck('workflow_steps_id')->filter()->unique()->values()->all();
        $labels = $this->workflowStepLabels($stepIds);

        $data = [];
        foreach ($rows as $r) {
            $id = (string) $r->workflow_steps_id;
            $label = $labels[$id] ?? ('Step#'.$id);
            $total = (int) ($r->total ?? 0);
            $confirmed = (int) ($r->confirmed ?? 0);
            $rate = $total > 0 ? ($confirmed / $total) * 100.0 : 0.0;
            $data[$label] = round($rate, 2);
        }

        arsort($data);

        return collect($data);
    }

    /**
     * Apex treemap: workflow coverage by product main category.
     *
     * Returns:
     * [
     *   { x: 'MainCat', y: total, children: [{ x: 'WorkflowName', y: count }, ...] }
     * ]
     */
    public function getOrderWorkflowCoverageTreemap(string $interval, Carbon $start, Carbon $end): array
    {
        $rows = DB::table('order as o')
            ->join('product_main_categories as pmc', 'o.product_main_category_id', '=', 'pmc.id')
            ->leftJoin('workflows as w', 'pmc.workflow_id', '=', 'w.id')
            ->where('o.del_flag', false)
            ->whereBetween('o.created_at', [$start, $end])
            ->selectRaw(
                'pmc.name as main_category_name,
                 w.name as workflow_name,
                 COUNT(*)::int as cnt'
            )
            ->groupBy('pmc.name', 'w.name')
            ->get();

        $mainAgg = [];
        foreach ($rows as $r) {
            $main = (string) ($r->main_category_name ?? '');
            $wf = (string) ($r->workflow_name ?? '未設定');
            $cnt = (int) ($r->cnt ?? 0);

            if (! isset($mainAgg[$main])) {
                $mainAgg[$main] = [
                    'x' => $main,
                    'y' => 0,
                    'children' => [],
                ];
            }

            $mainAgg[$main]['y'] += $cnt;
            $mainAgg[$main]['children'][$wf] = ($mainAgg[$main]['children'][$wf] ?? 0) + $cnt;
        }

        $out = [];
        foreach ($mainAgg as $main) {
            $children = [];
            foreach ($main['children'] as $wfName => $cnt) {
                $children[] = ['x' => (string) $wfName, 'y' => (int) $cnt];
            }
            // Sort bigger workflows first
            usort($children, fn ($a, $b) => ($b['y'] ?? 0) <=> ($a['y'] ?? 0));
            $main['children'] = $children;
            $out[] = $main;
        }

        // Sort bigger main categories first
        usort($out, fn ($a, $b) => ($b['y'] ?? 0) <=> ($a['y'] ?? 0));

        return $out;
    }

    /**
     * Apex bubble/scatter: over_budget/limit_budget vs approval outcome.
     *
     * Result shape (JS expects for scatter/bubble):
     * {
     *   series: [
     *     { name: '承認済', data: [{x:0|1, y:0|1, z:n}, ...] },
     *     { name: '却下',   data: [{x:0|1, y:0|1, z:n}, ...] }
     *   ]
     * }
     */
    public function getOrderApprovalOutcomesVsBudgetBubble(string $interval, Carbon $start, Carbon $end): array
    {
        // Approved: final_approval_date not null
        $approved = DB::table('order as o')
            ->where('o.del_flag', false)
            ->whereBetween('o.created_at', [$start, $end])
            ->whereNotNull('o.final_approval_date')
            ->select('o.over_budget', 'o.limit_budget', DB::raw('COUNT(*)::int as cnt'))
            ->groupBy('o.over_budget', 'o.limit_budget')
            ->get();

        // Rejected: final_approval_date is null AND there exists a reject approval row
        $rejected = DB::table('order as o')
            ->join('order_has_approve as oha', 'oha.order_order_id', '=', 'o.order_id')
            ->where('o.del_flag', false)
            ->whereBetween('o.created_at', [$start, $end])
            ->whereNull('o.final_approval_date')
            ->where('oha.status_name', Order::STATUS_REJECTED)
            ->select('o.over_budget', 'o.limit_budget', DB::raw('COUNT(DISTINCT o.order_id)::int as cnt'))
            ->groupBy('o.over_budget', 'o.limit_budget')
            ->get();

        $toBool01 = function ($v): int {
            if (is_bool($v)) {
                return $v ? 1 : 0;
            }
            $n = (int) $v;

            return $n > 0 ? 1 : 0;
        };

        $buildPoints = function ($rows) use ($toBool01) {
            $points = [];
            foreach ($rows as $r) {
                $x = $toBool01($r->over_budget ?? 0);
                $y = $toBool01($r->limit_budget ?? 0);
                $cnt = (int) ($r->cnt ?? 0);
                if ($cnt <= 0) {
                    continue;
                }
                // Apex bubble uses `z` (size). Keep `r` too for backward compatibility.
                $points[] = ['x' => $x, 'y' => $y, 'z' => $cnt, 'r' => $cnt];
            }

            return $points;
        };

        return [
            'series' => [
                [
                    'name' => '承認済',
                    'data' => $buildPoints($approved),
                ],
                [
                    'name' => '却下',
                    'data' => $buildPoints($rejected),
                ],
            ],
        ];
    }

    /**
     * Apex heatmap: tenant login by hour/day.
     *
     * Returns (JS expects object-of-objects):
     * { "00": { "2026-03-01": 12 }, "01": { ... }, ... }
     */
    public function getTenantLoginHeatmap(string $interval, Carbon $start, Carbon $end): array
    {
        $rows = TenantLoginHistory::query()
            ->whereBetween('logged_in_at', [$start, $end])
            ->selectRaw(
                "EXTRACT(HOUR FROM logged_in_at)::int AS hour,
                 TO_CHAR(logged_in_at, 'YYYY-MM-DD') AS day,
                 COUNT(*)::int AS cnt"
            )
            ->groupBy('hour', 'day')
            ->get();

        // 1) Collect all unique days and sort them
        $allDays = $rows->pluck('day')->unique()->sort()->values()->all();

        // 2) Pre-populate values for all 24 hours
        $values = [];
        for ($h = 0; $h < 24; $h++) {
            $hourLabel = str_pad((string) $h, 2, '0', STR_PAD_LEFT);
            $values[$hourLabel] = [];
            foreach ($allDays as $day) {
                $values[$hourLabel][(string) $day] = 0;
            }
        }

        // 3) Fill with actual data
        foreach ($rows as $r) {
            $hour = (int) ($r->hour ?? 0);
            $hourLabel = str_pad((string) $hour, 2, '0', STR_PAD_LEFT);
            $day = (string) ($r->day ?? '');
            $cnt = (int) ($r->cnt ?? 0);

            if (isset($values[$hourLabel][$day])) {
                $values[$hourLabel][$day] = $cnt;
            }
        }

        return $values;
    }

    public function getOrderApprovalAuditDensity(string $interval, Carbon $start, Carbon $end): Collection
    {
        $counts = OrderApproveHistory::query()
            ->whereBetween('created_at', [$start, $end])
            ->select('order_order_id', DB::raw('COUNT(*) AS c'))
            ->groupBy('order_order_id')
            ->get();

        $data = [
            '1件' => 0,
            '2件' => 0,
            '3件' => 0,
            '4件' => 0,
            '5件以上' => 0,
        ];

        foreach ($counts as $row) {
            $c = (int) ($row->c ?? 0);
            if ($c <= 1) {
                $data['1件']++;
            } elseif ($c === 2) {
                $data['2件']++;
            } elseif ($c === 3) {
                $data['3件']++;
            } elseif ($c === 4) {
                $data['4件']++;
            } else {
                $data['5件以上']++;
            }
        }

        return collect($data);
    }

    public function getOrderWorkflowNotificationUsage(string $interval, Carbon $start, Carbon $end): Collection
    {
        $rows = DB::table('order_has_approve as oha')
            ->join('workflow_steps as ws', 'oha.workflow_steps_id', '=', 'ws.id')
            ->join('workflows as w', 'ws.workflow_id', '=', 'w.id')
            ->join('workflow_notification_pattern as wnp', 'w.id', '=', 'wnp.workflow_id')
            ->whereBetween('oha.updated_at', [$start, $end])
            ->selectRaw('w.name AS workflow_name, COUNT(DISTINCT oha.order_order_id) AS cnt')
            ->groupBy('w.name')
            ->get();

        $data = [];
        foreach ($rows as $r) {
            $name = (string) ($r->workflow_name ?? '');
            $name = $name !== '' ? $name : ('Workflow#'.(string) ($r->workflow_name ?? ''));
            $data[$name] = (int) ($r->cnt ?? 0);
        }

        arsort($data);

        return collect($data);
    }

    // ----------------------------
    // DynamicForm (workflow approvals)
    // ----------------------------

    public function getDynamicFormLatestStatusDistribution(string $interval, Carbon $start, Carbon $end): Collection
    {
        $rows = DynamicFormMainStatus::active()
            ->whereBetween('updated_at', [$start, $end])
            ->with(['status:id,status'])
            ->orderBy('dynamic_form_main_dynamic_form_main_id')
            ->orderBy('updated_at')
            ->get(['dynamic_form_main_dynamic_form_main_id', 'status_status_id', 'updated_at']);

        $latestByForm = [];
        foreach ($rows as $r) {
            $formId = (int) $r->dynamic_form_main_dynamic_form_main_id;
            $latestByForm[$formId] = $r;
        }

        $data = [];
        foreach ($latestByForm as $r) {
            $name = $r->status->status ?? '未設定';
            $data[$name] = ($data[$name] ?? 0) + 1;
        }

        arsort($data);

        return collect($data);
    }

    public function getDynamicFormWorkflowStepDistribution(string $interval, Carbon $start, Carbon $end): Collection
    {
        $rows = DynamicFormHasApprove::query()
            ->whereBetween('updated_at', [$start, $end])
            ->whereNotNull('workflow_steps_id')
            ->select('workflow_steps_id', DB::raw('COUNT(*) AS c'))
            ->groupBy('workflow_steps_id')
            ->get();

        $stepIds = $rows->pluck('workflow_steps_id')->filter()->unique()->values()->all();
        $labels = $this->workflowStepLabels($stepIds);

        $data = [];
        foreach ($rows as $r) {
            $id = (string) $r->workflow_steps_id;
            $label = $labels[$id] ?? ('Step#'.$id);
            $data[$label] = (int) ($r->c ?? 0);
        }

        arsort($data);

        return collect($data);
    }

    public function getDynamicFormCycleTimeBins(string $interval, Carbon $start, Carbon $end): Collection
    {
        $approvedStatusIds = $this->resolveApprovedStatusIds();

        $approvedFormSub = DynamicFormMainStatus::active()
            ->select(
                'dynamic_form_main_dynamic_form_main_id as dynamic_form_main_id',
                DB::raw('MIN(updated_at) AS approved_at')
            )
            ->whereIn('status_status_id', $approvedStatusIds)
            ->whereBetween('updated_at', [$start, $end])
            ->groupBy('dynamic_form_main_dynamic_form_main_id');

        $rows = DynamicFormMain::active()
            ->joinSub($approvedFormSub, 'appr', function ($join) {
                $join->on('appr.dynamic_form_main_id', '=', 'dynamic_form_main.dynamic_form_main_id');
            })
            ->get([
                'dynamic_form_main.dynamic_form_main_id',
                'dynamic_form_main.created_at as requested_at',
                'appr.approved_at',
            ]);

        $data = [
            '〜6時間' => 0,
            '6〜24時間' => 0,
            '24〜48時間' => 0,
            '48時間以上' => 0,
        ];

        foreach ($rows as $row) {
            $requestedAt = $row->requested_at instanceof Carbon ? $row->requested_at : Carbon::parse($row->requested_at);
            $approvedAt = $row->approved_at instanceof Carbon ? $row->approved_at : Carbon::parse($row->approved_at);
            if ($approvedAt->lessThan($requestedAt)) {
                continue;
            }

            $hours = $requestedAt->diffInSeconds($approvedAt) / 3600.0;
            $bucket = $this->bucketizeCycleTimeHours($hours);
            $data[$bucket] = ($data[$bucket] ?? 0) + 1;
        }

        return collect($data);
    }

    public function getDynamicFormRejectionRateByDept(string $interval, Carbon $start, Carbon $end): Collection
    {
        $rows = DynamicFormMain::active()
            ->whereBetween('created_at', [$start, $end])
            ->select(
                'dept_dept_id',
                DB::raw('COUNT(*) AS total'),
                DB::raw('SUM(CASE WHEN rejected = true THEN 1 ELSE 0 END) AS rejected')
            )
            ->groupBy('dept_dept_id')
            ->get();

        $deptIds = $rows->pluck('dept_dept_id')->filter()->unique()->values()->all();
        $deptMap = [];
        if (! empty($deptIds)) {
            $deptMap = Dept::query()
                ->whereIn('dept_id', $deptIds)
                ->get(['dept_id', 'dept_name'])
                ->keyBy('dept_id')
                ->map(fn ($d) => $d->dept_name)
                ->toArray();
        }

        $data = [];
        foreach ($rows as $r) {
            $deptId = $r->dept_dept_id;
            $label = $deptId ? ($deptMap[$deptId] ?? '未設定') : '未設定';
            $total = (int) ($r->total ?? 0);
            $rejected = (int) ($r->rejected ?? 0);
            $rate = $total > 0 ? ($rejected / $total) * 100.0 : 0.0;
            $data[$label] = round($rate, 2);
        }

        arsort($data);

        return collect($data);
    }

    public function getDynamicFormConfirmationCoverage(string $interval, Carbon $start, Carbon $end): Collection
    {
        $res = DynamicFormMain::active()
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw(
                'COUNT(*) AS total,
                 SUM(CASE WHEN store_manager_confirmed = true THEN 1 ELSE 0 END) AS store_manager_cnt,
                 SUM(CASE WHEN hq_confirmed = true THEN 1 ELSE 0 END) AS hq_cnt,
                 SUM(CASE WHEN deliver_confirmed = true THEN 1 ELSE 0 END) AS deliver_cnt,
                 SUM(CASE WHEN supplier_confirmed = true THEN 1 ELSE 0 END) AS supplier_cnt'
            )
            ->first();

        return collect([
            '店長確認' => (int) ($res->store_manager_cnt ?? 0),
            '本部確認' => (int) ($res->hq_cnt ?? 0),
            '納品確認' => (int) ($res->deliver_cnt ?? 0),
            '業者確認' => (int) ($res->supplier_cnt ?? 0),
        ]);
    }

    public function getDynamicFormDataCompletenessVsRejection(string $interval, Carbon $start, Carbon $end): Collection
    {
        $forms = DynamicFormMain::active()
            ->whereBetween('created_at', [$start, $end])
            ->select(['dynamic_form_main_id', 'rejected'])
            ->get();

        if ($forms->isEmpty()) {
            return collect([
                'データあり・却下' => 0,
                'データあり・承認相当' => 0,
                'データなし・却下' => 0,
                'データなし・承認相当' => 0,
            ]);
        }

        $formIds = $forms->pluck('dynamic_form_main_id')->filter()->unique()->values()->all();

        $dataAgg = DynamicFormData::active()
            ->whereIn('dynamic_form_main_dynamic_form_main_id', $formIds)
            ->select(
                'dynamic_form_main_dynamic_form_main_id',
                DB::raw('SUM(CASE WHEN data IS NOT NULL THEN 1 ELSE 0 END) AS data_not_null_cnt')
            )
            ->groupBy('dynamic_form_main_dynamic_form_main_id')
            ->get()
            ->keyBy('dynamic_form_main_dynamic_form_main_id');

        $out = [
            'データあり・却下' => 0,
            'データあり・承認相当' => 0,
            'データなし・却下' => 0,
            'データなし・承認相当' => 0,
        ];

        foreach ($forms as $f) {
            $mainId = (string) $f->dynamic_form_main_id;
            $cnt = (int) ($dataAgg->has($mainId) ? ($dataAgg[$mainId]->data_not_null_cnt ?? 0) : 0);
            $complete = $cnt > 0;
            $rejected = (bool) ($f->rejected ?? false);

            if ($complete && $rejected) {
                $out['データあり・却下']++;
            } elseif ($complete && ! $rejected) {
                $out['データあり・承認相当']++;
            } elseif (! $complete && $rejected) {
                $out['データなし・却下']++;
            } else {
                $out['データなし・承認相当']++;
            }
        }

        return collect($out);
    }

    public function monthRangeByCutoff(CarbonImmutable $today, int $endDay): array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $endDay = max(1, min(31, $endDay));

        // 「締め日ベース」の利用期間を返す
        // 例) 締め日 20 の場合
        //  - 3/13  → 2/21〜3/20
        //  - 3/21  → 3/21〜4/20
        if ((int) $today->day <= $endDay) {
            // 締め日前 → 前月(endDay+1)〜当月(endDay)
            $startMonth = $today->subMonthNoOverflow();
            $startDay = min($endDay + 1, $startMonth->endOfMonth()->day);

            $start = $startMonth->setDay($startDay)->startOfDay();
            $end = $today->setDay($endDay)->endOfDay();
        } else {
            // 締め日以降 → 当月(endDay+1)〜翌月(endDay)
            $startMonth = $today;
            $startDay = min($endDay + 1, $startMonth->endOfMonth()->day);

            $start = $startMonth->setDay($startDay)->startOfDay();

            $endMonth = $today->addMonthNoOverflow();
            $end = $endMonth->setDay($endDay)->endOfDay();
        }

        return [$start, $end];
    }
}
