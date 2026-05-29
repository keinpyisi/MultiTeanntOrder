<?php

namespace App\Http\Converters\Tenant\Back\Json;

use App\Enums\NotiType;
use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\OrderInput;
use App\Http\Inputs\StatusInput;
use App\Http\Interfaces\Tenant\Back\Json\OrderInterface;
use App\Http\Jobs\OrderToExpenseJob;
use App\Http\Jobs\TenantNotificationJob;
use App\Http\Jobs\TenantSendMailJob;
use App\Http\Jobs\TenantTeamsNotifyJob;
use App\Http\Jobs\TenantZoomNotifyJob;
use App\Http\Requests\Tenant\Back\Json\OrderRequest;
use App\Http\Services\Tenant\Back\Json\OrderService;
use App\Http\Services\Tenant\Back\Json\StatusService;
use App\Http\Services\Tenant\Back\StoreMainCategoryPriceService;
use App\Http\Traits\SecureToken;
use App\Http\Traits\TenantNotificationTrait;
use App\Http\Traits\UtalityTraits;
use App\Http\Traits\ZoomNotifier;
use App\Mail\InfoMail;
use App\Models\Tenant\Back\NotificationPattern;
use App\Models\Tenant\Back\Order;
use App\Models\Tenant\Back\OrderHasApprove;
use App\Models\Tenant\Back\OrderHasProduct;
use App\Models\Tenant\Back\OrderHasStatus;
use App\Models\Tenant\Back\ProductMainCategory;
use App\Models\Tenant\Back\Store;
use App\Models\Tenant\Back\StoreHasUser;
use App\Models\Tenant\Back\Supplier;
use App\Models\Tenant\Back\TenantNotification;
use App\Models\Tenant\Back\User;
use App\Support\PerformanceProfiler;
use Exception;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Symfony\Component\HttpFoundation\Response;

class OrderConverter implements OrderInterface
{
    use SecureToken;
    use TenantNotificationTrait;
    use UtalityTraits;
    use ZoomNotifier;

    private OrderRequest $requests;

    private $notificationApiData;

    private $notificationPatternData;

    private OrderService $orderService;

    private StatusService $statusService;

    /**
     * Constructor for the OrderConverter.
     *
     * @param  OrderRequest  $requests  The request instance for order operations.
     */
    public function __construct(OrderRequest $requests, OrderService $orderService, StatusService $statusService)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->requests = $requests;
        $this->orderService = $orderService;
        $this->statusService = $statusService;

        $user = current_user()->load([
            'notificationApi', // hasOne
        ]);

        // --- API (hasOne model) ---
        $api = $user->notificationApi; // App\Models\Tenant\Back\UserNotificationApi|null

        $this->notificationApiData = $api
          ? [
              'id' => $api->user_notification_api_id,
              'user_id' => $api->user_id,
              'teams_guid' => $this->decryptPayload($api->teams_guid ?? ''),
              'teams_channel_id' => $this->decryptPayload($api->teams_channel_id ?? ''),
              'zooms_webhook_url' => $api->zooms_webhook_url ?? '',
              'zooms_token_code' => $api->zooms_token_code ?? '',
              'updated_at' => optional($api->updated_at)?->format('Y-m-d H:i:s'),
          ]
          : [
              // default structure
              'id' => null,
              'user_id' => $user->id ?? null,
              'teams_guid' => '',
              'teams_channel_id' => '',
              'zooms_webhook_url' => '',
              'zooms_token_code' => '',
              'updated_at' => null,
          ];

        // --- Pattern (via link -> actual) ---

        $defaults = NotificationPattern::defaultKinds();
        $this->notificationPatternData = $defaults;
    }

    /**
     * {@inheritdoc}
     */
    public function index(OrderRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->send_api(Response::HTTP_OK, $data);
        //
    }

    /**
     * {@inheritdoc}
     */
    public function store(OrderRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_CREATED, $data);
        //
    }

    /**
     * {@inheritdoc}
     */
    public function show(OrderRequest $requests, string $id, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
        //
    }

    /**
     * {@inheritdoc}
     */
    public function update(OrderRequest $requests, string $id, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_CREATED, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function destroy(OrderRequest $requests, string $id, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_CREATED, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function order_list_supplier(OrderRequest $requests, $supplier_id, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function add_to_cart(OrderRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_CREATED, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function update_cart(OrderRequest $requests, $cart_id, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_CREATED, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function delete_cart(OrderRequest $requests, $cart_id, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_CREATED, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function bulk_delete_cart(OrderRequest $requests, $tenant_name, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        // Return 200 OK since we return a boolean or null, not a created resource
        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function get_cart(OrderRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function get_cart_id_by_product(OrderRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * Get the message boolean for a specific kind.
     *
     * @return string|null
     */
    public function isKindEnabled(array $patternKinds, string $key): bool
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return (bool) ($patternKinds[$key]['enabled'] ?? false);
    }

    /**
     * Get the message text for a specific kind.
     */
    public function getKindMessage(array $patternKinds, string $key): ?string
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $patternKinds[$key]['message'] ?? null;
    }

    /**
     * Retrieve decrypted notification API settings for one or more users, with 10-minute cache.
     *
     * This method queries the `user_notification_api` table for the given user IDs
     * and returns their Teams, Zoom integration settings, and user email (decrypted).
     * Results are cached per user ID for 10 minutes to reduce repeated database access.
     *
     * @param  array<int>  $user_ids  List of user IDs to fetch data for.
     * @return array<int, array{
     *     id: int|null,
     *     user_id: int|null,
     *     email: string,
     *     teams_guid: string,
     *     teams_channel_id: string,
     *     zooms_webhook_url: string,
     *     zooms_token_code: string,
     *     updated_at: string|null
     * }>  Returns an array of user API data, each with decrypted fields.
     *
     * @throws Exception If decryption fails or invalid data is encountered.
     */
    public function getUserAPI(array $user_ids): array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (empty($user_ids)) {
            return [];
        }

        // 正規化（int化・重複排除）
        $user_ids = array_values(array_unique(array_map('intval', $user_ids)));

        $results = [];

        foreach ($user_ids as $uid) {
            $user = User::with([
                'notificationApi:user_notification_api_id,user_id,teams_guid,teams_channel_id,zooms_webhook_url,zooms_token_code,updated_at',
            ])
                ->select(['id', 'email'])
                ->find($uid);

            if (! $user) {
                $results[] = [
                    'id' => null,
                    'user_id' => (int) $uid,
                    'email' => null,
                    'teams_guid' => null,
                    'teams_channel_id' => null,
                    'zooms_webhook_url' => null,
                    'zooms_token_code' => null,
                    'updated_at' => null,
                ];

                continue;
            }

            // ── email 復号（アクセサ未定義でも安全に復号できるようにする）────
            $email = '';
            $raw = null;
            try {
                $email = (string) ($user->email ?? '');
                $raw = $user->getRawOriginal('email');

                if (is_string($raw) && $raw === $email) {
                    try {
                        $email = (string) $this->decryptPayload($raw);
                    } catch (\Throwable $e) {
                        if (! App::isProduction()) {
                            $email = (string) $raw;
                        }
                    }
                }
            } catch (\Throwable $e) {
                $email = '';
                if (! App::isProduction() && $raw) {
                    $email = (string) $raw;
                }
            }

            // ── 通知設定（hasOne）────
            $api = $user->notificationApi; // null の可能性あり
            $dec = fn ($v) => $v === null || $v === '' ? '' : (string) $this->decryptPayload($v);

            $results[] = [
                'id' => $api?->user_notification_api_id,
                'user_id' => $user->id,
                'email' => $email ?? null,
                'teams_guid' => $api?->teams_guid ? $dec($api->teams_guid) : null,
                'teams_channel_id' => $api?->teams_channel_id ? $dec($api->teams_channel_id) : null,
                'zooms_webhook_url' => $api?->zooms_webhook_url ?? null,
                'zooms_token_code' => $api?->zooms_token_code ? $api->zooms_token_code : null,
                'updated_at' => optional($api?->updated_at)?->format('Y-m-d H:i:s'),
            ];
        }

        return $results;
    }

    /**
     * Make a consistent empty/default payload when user has no linked pattern.
     *
     * @param  int  $userId
     * @return array<string, mixed>
     */
    /**
     * Workflow notification pattern by main category (cached for approve_reject / cart_to_order).
     */
    private function getWorkflowNotipatternCached(int $mainCategoryId): array
    {
        $tenant = current_tenant();
        $cacheKey = 'order_approve:workflow_notipattern:'.$tenant.':'.$mainCategoryId;

        return Cache::remember($cacheKey, now()->addYear(), function () use ($mainCategoryId) {
            $mainCat = ProductMainCategory::with(['workflow.notification_pattern.notificationPattern'])
                ->find($mainCategoryId);
            $data = $mainCat?->workflow?->notification_pattern?->notificationPattern;
            if ($data) {
                return [
                    'name' => $data->name,
                    'store_scope' => $data->store_scope,
                    'supplier_scope' => $data->supplier_scope,
                    'hq_scope' => $data->hq_scope,
                    'kinds' => $data->kinds,
                    'updated_at' => $data->updated_at,
                ];
            }

            return [
                'name' => '',
                'store_scope' => 'none',
                'supplier_scope' => 'none',
                'hq_scope' => 'none',
                'kinds' => NotificationPattern::defaultKinds(),
                'updated_at' => null,
            ];
        });
    }

    private function makeEmptyPatternPayload($order_data): array
    {
        $data = $order_data?->mainCategory?->workflow?->notification_pattern?->notificationPattern;
        if ($data) {
            return [
                'name' => $data->name,
                'store_scope' => $data->store_scope,
                'supplier_scope' => $data->supplier_scope,
                'hq_scope' => $data->hq_scope,
                'kinds' => $data->kinds,
                'updated_at' => $data->updated_at,
            ];
        }

        return [
            'name' => '',
            'store_scope' => 'none',
            'supplier_scope' => 'none',
            'hq_scope' => 'none',
            'kinds' => NotificationPattern::defaultKinds(),
            'updated_at' => null,
        ];
    }

    /**
     * Ensure the kinds array contains all expected keys with the correct shape.
     *
     * @param  mixed  $rawKinds
     * @return array<string, array{enabled: bool, message: string}>
     */
    private function normalizeKinds($rawKinds): array
    {
        $defaults = NotificationPattern::defaultKinds();
        $raw = is_array($rawKinds) ? $rawKinds : [];

        // Merge + coerce each entry to the {enabled, message} shape
        $final = [];
        foreach ($defaults as $key => $dflt) {
            $row = Arr::get($raw, $key, []);
            $final[$key] = [
                'enabled' => (bool) Arr::get($row, 'enabled', $dflt['enabled']),
                'message' => (string) Arr::get($row, 'message', $dflt['message']),
            ];
        }

        return $final;
    }

    /**
     * Retrieve supplier keys for one or more supplier IDs, with 10-minute cache.
     *
     * This method queries the `supplier` table and returns each supplier’s
     * `supplier_key`. Results are cached per supplier ID for 10 minutes.
     *
     * @param  array<int>  $supplier_ids  List of supplier IDs to fetch.
     * @return array<int, array{
     *     supplier_id: int|null,
     *     supplier_key: string,
     *     supplier_name: string|null
     * }>  Returns an array of supplier data with key and name.
     */
    public function getSupplierKeys(array $supplier_ids): array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (empty($supplier_ids)) {
            return [];
        }

        $results = [];

        foreach ($supplier_ids as $id) {
            $cacheKey = current_tenant()."_supplier_key_{$id}";

            $results[] = Cache::remember($cacheKey, now()->addMinutes(10), function () use ($id) {
                $supplier = Supplier::select('supplier_id', 'supplier_key', 'supplier_name')
                    ->where('supplier_id', $id)
                    ->where('del_flag', false)
                    ->first();

                if (! $supplier) {
                    // Return default fallback
                    return [
                        'supplier_id' => $id,
                        'supplier_key' => '',
                        'supplier_name' => null,
                    ];
                }

                return [
                    'supplier_id' => $supplier->supplier_id,
                    'supplier_key' => $supplier->supplier_key,
                    'supplier_name' => $supplier->supplier_name,
                ];
            });
        }
        if (config('app.debug')) {
            log_message('SUPPLIER_KEYS:', $results);
        }

        return $results;
    }

    /**
     * Retrieve all active suppliers, with 10-minute per-supplier cache.
     *
     * This method queries the `supplier` table and returns each supplier’s
     * `supplier_key`, `supplier_id`, and `supplier_name`. Each supplier is cached
     * individually (same style as getSupplierKeys).
     *
     * @return array<int, array{
     *     supplier_id: int|null,
     *     supplier_key: string,
     *     supplier_name: string|null
     * }>
     */
    public function getAllSuppliers(): array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $suppliers = Supplier::select('supplier_id')->where('del_flag', false)->pluck('supplier_id')->all();

        if (empty($suppliers)) {
            return [];
        }

        $results = [];

        foreach ($suppliers as $id) {
            $cacheKey = current_tenant()."_supplier_key_{$id}";

            $results[] = Cache::remember($cacheKey, now()->addMinutes(10), function () use ($id) {
                $supplier = Supplier::select('supplier_id', 'supplier_key', 'supplier_name')
                    ->where('supplier_id', $id)
                    ->where('del_flag', false)
                    ->first();

                if (! $supplier) {
                    return [
                        'supplier_id' => $id,
                        'supplier_key' => '',
                        'supplier_name' => null,
                    ];
                }

                return [
                    'supplier_id' => $supplier->supplier_id,
                    'supplier_key' => $supplier->supplier_key,
                    'supplier_name' => $supplier->supplier_name,
                ];
            });
        }
        if (config('app.debug')) {
            log_message('ALL_SUPPLIERS:', $results);
        }

        return $results;
    }

    /**
     * Get user IDs for the given store IDs.
     * - Per-store Cache (10 min), tenant-scoped.
     * - Filters out deleted flags if present.
     *
     * @param  array<int>  $storeIds
     * @return array<int, array{store_id:int, user_ids:array<int>}>
     */
    public function getStoreUserIds(array $storeIds): array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (empty($storeIds)) {
            return [];
        }

        $results = [];

        foreach ($storeIds as $storeId) {
            $cacheKey = current_tenant()."_store_user_ids_{$storeId}";

            $userIds = Cache::remember($cacheKey, now()->addMinutes(10), function () use ($storeId) {
                // If your pivot has a del_flag, keep it; otherwise remove that where
                return StoreHasUser::query()
                    ->select('user_id')
                    ->where('store_store_id', $storeId)
                    ->pluck('user_id')
                    ->filter()
                    ->unique()
                    ->map(fn ($v) => (int) $v)
                    ->values()
                    ->all();
            });

            $results[] = [
                'store_id' => (int) $storeId,
                'user_ids' => $userIds,
            ];
        }
        if (config('app.debug')) {
            log_message('STORE_USER_IDS_BY_STORE:', $results);
        }

        return $results;
    }

    /**
     * Get user IDs for ALL active stores (per-store cached) and return a map,
     * same style as getStoreUserIds() but discovers stores automatically.
     *
     * @return array<int, array{store_id:int, user_ids:array<int>}>
     */
    public function getAllStoreUserIdsByStore(): array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $allStoreIds = Store::query()->select('store_id')->where('del_flag', false)->pluck('store_id')->all();

        return $this->getStoreUserIds($allStoreIds);
    }

    /**
     * Convenience: Flatten ALL store user IDs (unique).
     *
     * @return array<int> Unique user IDs across all active stores.
     */
    public function getAllStoreUserIdsFlat(): array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $byStore = $this->getAllStoreUserIdsByStore();

        $flat = collect($byStore)
            ->pluck('user_ids')
            ->flatten()
            ->filter()
            ->unique()
            ->map(fn ($v) => (int) $v)
            ->values()
            ->all();
        if (config('app.debug')) {
            log_message('STORE_USER_IDS_FLAT:', $flat);
        }

        return $flat;
    }

    /**
     * Identify supplier IDs that are "affected" by the current action.
     * Robust identification: examines product status against current workflow step labels.
     */
    protected function getAffectedSupplierIds($order, array $currentStep, bool $firstTime): array
    {
        $products = $order->products ?? [];
        if (empty($products)) {
            return [];
        }

        if ($firstTime) {
            // For new orders, all suppliers involved are affected.
            return collect($products)
                ->map(fn ($p) => $this->resolveOrderLineSupplierId($p))
                ->filter(fn ($id) => $id > 0)
                ->unique()
                ->values()
                ->all();
        }

        // For updates, identify products whose status matches the current step's labels.
        $approveLabel = $currentStep['step_field_value_approve'] ?? null;
        $rejectLabel = $currentStep['step_field_value_reject'] ?? null;

        return collect($products)
            ->filter(function ($p) use ($approveLabel, $rejectLabel) {
                $status = $p->status_name ?? '';

                return ($approveLabel && $status === $approveLabel) || ($rejectLabel && $status === $rejectLabel);
            })
            ->map(fn ($p) => $this->resolveOrderLineSupplierId($p))
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Prefer supplier on the order line (order_has_product.supplier_supplier_id);
     * fallback to product master when the line has no supplier.
     */
    private function resolveOrderLineSupplierId(OrderHasProduct $line): int
    {
        $fromLine = (int) ($line->supplier_supplier_id ?? 0);
        if ($fromLine > 0) {
            return $fromLine;
        }

        return (int) ($line->product?->supplier_supplier_id ?? 0);
    }

    /**
     * Retrieve all user IDs who have permissions matching supplier keys.
     *
     * This method fetches all users that have permissions (directly or via roles)
     * whose names are found in `$supplierKeys` (e.g., "S_0000001", "S_0000002", ...).
     *
     * @param  array<int, string>  $permission_name  List of supplier keys to match permission names.
     * @param  string  $guard  The guard name (default: sanctum).
     * @return Collection<int> Unique list of user IDs.
     */
    public function getAllUserIdsByPermission(array $permission_name, string $guard = 'sanctum')
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (empty($permission_name)) {
            return collect();
        }

        //  Find all permissions that match the supplier keys
        $permissions = Permission::whereIn('name', $permission_name)->where('guard_name', $guard)->pluck('id');

        if ($permissions->isEmpty()) {
            return collect();
        }

        //  Get users who have these permissions directly
        $direct = DB::table('model_has_permissions')
            ->whereIn('permission_id', $permissions)
            ->where('model_type', User::class)
            ->pluck('model_id');

        //  Get users who have roles containing these permissions
        $viaRoles = DB::table('model_has_roles as mhr')
            ->join('role_has_permissions as rhp', 'mhr.role_id', '=', 'rhp.role_id')
            ->whereIn('rhp.permission_id', $permissions)
            ->where('mhr.model_type', User::class)
            ->pluck('mhr.model_id');

        //  Combine and return unique IDs
        return $direct->merge($viaRoles)->unique()->values();
    }

    /**
     * Match workflow step by user_type → fallback process_type.
     * Keep same return shape:  return [ $step ]
     *
     * @param  string|null  $processType  (optional)
     * @return array [ stepArray ] or []
     */
    public function getApproveFieldValueByProcessType(
        ?array $workflowJson,
        ?string $userType,
        ?string $processType = null,
    ): array {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! $workflowJson || ! isset($workflowJson['steps']) || ! is_array($workflowJson['steps'])) {
            return [];
        }

        $steps = $workflowJson['steps'];

        // -------------------------------------------------------
        // 1) MATCH BY userType (permission_type)
        // -------------------------------------------------------
        $matchedByUser = array_filter($steps, function ($s) use ($userType) {
            return $s && ($s['permission_type'] ?? null) === $userType;
        });

        if (! empty($matchedByUser)) {
            // choose lowest ID
            usort($matchedByUser, fn ($a, $b) => ($a['id'] ?? 0) <=> ($b['id'] ?? 0));

            return [$matchedByUser[0]]; // ← same as your original return
        }

        // -------------------------------------------------------
        // 2) FALLBACK: match by processType → step_type
        // -------------------------------------------------------
        if ($processType) {
            $matchedByProcess = array_filter($steps, function ($s) use ($processType) {
                return $s && ($s['step_type'] ?? null) === $processType;
            });

            if (! empty($matchedByProcess)) {
                usort($matchedByProcess, fn ($a, $b) => ($a['id'] ?? 0) <=> ($b['id'] ?? 0));

                return [$matchedByProcess[0]]; // ← same return type
            }
        }

        // -------------------------------------------------------
        // 3) NOTHING FOUND
        // -------------------------------------------------------
        return $steps[0];
    }

    /**
     * Get step (including approve/reject labels) by process type.
     * If multiple steps match, the one with the lowest "id" is used.
     */
    private function getApproveFieldValueByProcessType_cart(?array $workflowJson, ?string $userType): array
    {
        if (! $workflowJson || ! isset($workflowJson['steps']) || ! is_array($workflowJson['steps'])) {
            return [];
        }

        $steps = $workflowJson['steps'];

        // Helper: pick the step with the smallest "id"
        $pickLowestId = function (array $subset): array {
            if (empty($subset)) {
                return [];
            }

            usort($subset, function ($a, $b) {
                return ($a['id'] ?? PHP_INT_MAX) <=> ($b['id'] ?? PHP_INT_MAX);
            });

            $s = $subset[0];

            return array_merge(['step_id' => $s['id'] ?? null], $s);
        };

        // CASE 1: userType is null → choose delivery step with lowest id
        if ($userType === null) {
            $deliverySteps = array_filter($steps, function ($s) {
                return ($s['step_type'] ?? null) === 'delivery';
            });

            return $pickLowestId($deliverySteps);
        }

        // CASE 2: userType has value → choose approval step(s) for this permission_type
        $matched = array_filter($steps, function ($s) use ($userType) {
            return ($s['permission_type'] ?? null) === $userType;
        });

        return $pickLowestId($matched);
    }

    public function buildOrderInputFromOrderArray(array $order): OrderInput
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $input = new OrderInput;

        // Basic fields used by approve_reject()
        $input->id = $order['order_id'] ?? null;
        $input->remarks = $order['remarks'] ?? null;

        // Shared delivery info
        $deliveryTimeId = $order['delivery_time_id'] ?? 0;

        $invoice = $order['invoices'][0] ?? null;
        $deliverySlipId = $invoice['delivery_slip_id'] ?? '-';
        $deliveryId = $invoice['invoice']['delivery_delivery_id'] ?? 0;

        // --- NEW: get approve status name from workflow for current user type ---
        $userType = $this->orderService->getUserPriorityRole(); // 'hq_manager', 'store_manager', 'supplier', etc.

        // In your JSON, it's "main_category", not "mainCategory"
        $workflowArray = $order['main_category']['workflow'] ?? null;

        $stepInfo = $this->getApproveFieldValueByProcessType_cart($workflowArray, $userType);
        // This is what you want in status_name, e.g. "本部承認" or "サプライヤー承認"
        $approveStatusName = $stepInfo['step_field_value_approve'] ?? '';

        // --- Build items array and inject approve status name ---
        $input->items = collect($order['products'] ?? [])
            ->map(function ($p) use ($deliveryTimeId, $deliverySlipId, $deliveryId, $approveStatusName) {
                return [
                    'product_id' => $p['product_product_id'],
                    'qty' => $p['quantity'],
                    'confirmed_delivery_date' => $p['confirmed_delivery_date'] ?? null,
                    // use workflow approve name, fallback to existing status_name if needed
                    'status_name' => $approveStatusName !== '' ? $approveStatusName : $p['status_name'] ?? '',
                    'delivery_slip_id' => $deliverySlipId,
                    'delivery_id' => $deliveryId,
                    'delivery_time_id' => $deliveryTimeId,
                ];
            })
            ->toArray();

        return $input;
    }

    /**
     * {@inheritdoc}
     */
    public function cart_to_order(OrderRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            $code = (int) $data->getCode();
            $status = ($code >= 400 && $code <= 599) ? $code : Response::HTTP_INTERNAL_SERVER_ERROR;

            return $this->error_send($status, $data);
        }

        $approveInputs = $this->buildOrderInputFromOrderArray($data->toArray());
        $approve_reject = $this->orderService->approve_reject($approveInputs);
        $userType = $this->orderService->getUserPriorityRole();
        $requests->user_type = $userType;
        $converter = $this->approve_reject($requests, $approve_reject);

        return $this->send_api(Response::HTTP_OK, $converter);
    }

    /**
     * {@inheritdoc}
     */
    public function cloneOrder(OrderRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }
        $result = $this->getAllUserIdFromData($data);
        $noti = $result['workflow_notipattern'] ?? [];
        $user_ids = $result['user_ids'] ?? [];
        $destination_store_name = $result['destination_store_name'] ?? [];
        $destination_store_cd = $result['destination_store_cd'] ?? [];
        $user_notification_patterns = $result['patterns'] ?? [];
        $zoomUrl = '';
        $zoomToken = '';
        $teams_channel_id = '';
        $teams_guid = '';

        if (TenantContext::get(TenantContextKey::NOTI_AUTH_TOGGLE->value)) {
            foreach ($user_ids as $user_id) {
                TenantNotificationJob::dispatch(
                    tenant: current_tenant(),
                    orderNo: $data->order_no,
                    userId: $user_id,
                    message: $data->order_no.' が発注されました',
                    type: NotiType::SUCCESS,
                    extra: [],
                );
            }
        }
        if (($zoomUrl !== '' || $zoomToken !== '') && TenantContext::get(TenantContextKey::ZOOM_AUTH_TOGGLE->value)) {
            TenantZoomNotifyJob::dispatch(
                tenant: current_tenant(),
                format: 'fields',
                title: $data->order_no.' が発注されました',
                message: '',
                fields: [
                    'タイトル' => $data->order_no.' が発注されました',
                    '店舗' => current_tenant(),
                ],
                emoji: '',
                tenantName: current_tenant(),
            );
        }
        if (
            ($teams_channel_id !== '' || $teams_guid !== '') &&
            TenantContext::get(TenantContextKey::TEAMS_AUTH_TOGGLE->value)
        ) {
            $url = route('tenant.order.index', ['tenant' => current_tenant()]);
            TenantTeamsNotifyJob::dispatch(
                tenant: current_tenant(),
                title: $data->order_no,
                lines: [$data->order_no.' が発注されました'],
                email: '',
                uuid: 'USER-UUID-FOR-TEAMS',

                actions: [['type' => 'Action.OpenUrl', 'title' => env('APP_NAME', 'Laravel').'へログイン', 'url' => $url]],
            );
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     *
     * Used by:
     * - OrderJson::approve_reject (direct API POST orders/{order_id}/approve)
     * - OrderConverter::cart_to_order (after cart is converted to order, to apply initial approval state)
     * Keep behavior and performance optimizations compatible with both callers.
     */
    public function approve_reject(OrderRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        // Default notification vars to avoid "undefined variable" in edge paths
        $noti_key = '';
        $finalUserIds = [];

        try {
            // Normalize: repository may pass { order_data, order } to avoid re-loading order
            $order_data = isset($data->order_data) ? $data->order_data : $data;
            $order = $data->order ?? null;
            $order_id = $order ? (int) $order->order_id : (int) ($order_data->order_id ?? 0);
            $main_cat_id = $order ? $order->product_main_category_id : ($order_data->product_main_category_id ?? null);

            if (! $order) {
                $order = Order::with(['order_has_stores', 'order_has_status', 'mainCategory.workflow.steps'])->findOrFail($order_id);
            }

            // ------------------------------------------------------------
            // A) Normalize request context
            // ------------------------------------------------------------
            [$process_type, $user_type] = $this->normalizeProcessUserType($requests->process_type, $requests->user_type);

            $order_main_category = $order->product_main_category_id;
            // Why HQ is both han and ken??
            // dd([$target_user_ids,$hq_user_ids]);

            // ------------------------------------------------------------
            // C) Resolve user pools + notification pattern
            // ------------------------------------------------------------
            $userPools = $this->getAllUserIdFromData($order);

            $workflowArray = $order->mainCategory?->workflow?->toArray() ?? [];
            $steps = $this->sortedSteps($workflowArray);

            // keep your existing call (even if not used later)
            $workflow_step = $this->getApproveFieldValueByProcessType($workflowArray, $user_type, $process_type);

            // ------------------------------------------------------------
            // B) Resolve workflow pointers (previous/current/next)
            // ------------------------------------------------------------
            $currentId = $this->getLatestApprovedWorkflowStepId($order_id, $steps);

            [$previousStep, $currentStep, $nextStep] = $this->resolveStepPointersById($steps, $currentId);
            $first_time = OrderHasApprove::where('order_order_id', $order_id)->count() === 1;
            $isLastStep = empty($nextStep);

            if ($first_time) {
                $creatorId = (int) ($order->user_id ?? 0);
                $currPerm = $currentStep['permission_type'] ?? null;

                $canApproveCurrent = false;
                if ($currPerm === 'hq_manager' && in_array($creatorId, $userPools['hq_user_ids'] ?? [])) {
                    $canApproveCurrent = true;
                } elseif ($currPerm === 'store_manager' && in_array($creatorId, $userPools['store_manager_ids'] ?? [])) {
                    $canApproveCurrent = true;
                } elseif ($currPerm === 'supplier' && in_array($creatorId, $userPools['supplier_user_ids'] ?? [])) {
                    $canApproveCurrent = true;
                }

                if (! $canApproveCurrent) {
                    // Creator cannot approve current step -> they stay on it as requester
                    $nextStep = $currentStep;
                }
                // If they CAN approve (e.g. Manager), it naturally points to Step 2 (HQ)
            }

            // NOTE: your code uses NEXT step labels/status fields
            $approveLabel = $nextStep['step_field_value_approve'] ?? null;
            $rejectLabel = $nextStep['step_field_value_reject'] ?? null;

            // status ids from NEXT step (your behavior)
            $no_product_approve_yet = (int) ($nextStep['order_status_blank_id'] ?? 0);
            $any_product_approve = (int) ($nextStep['order_status_any_approved_id'] ?? 0);
            $all_reject = (int) ($nextStep['order_status_all_rejected_id'] ?? 0);

            $noti = $userPools['workflow_notipattern'] ?? [];
            $hq_user_ids = $userPools['hq_user_ids'] ?? [];
            $store_manager_ids = $userPools['store_manager_ids'] ?? [];
            $store_staff_ids = $userPools['store_staff_ids'] ?? [];
            $supplier_user_ids = $userPools['supplier_user_ids'] ?? [];

            if ($first_time) {
                OrderHasApprove::where('order_order_id', $order_id)->update([
                    'status_name' => '発注',
                ]);
            }
            // ------------------------------------------------------------
            // D) Decide which "confirmed" column to count (based on previousStep)
            // ------------------------------------------------------------
            $col_name = $this->confirmedColumnByStep($currentStep ?? null);

            // labels/status ids used for counting + rejection logic
            $previous_step_approveLabel = $previousStep['step_field_value_approve'] ?? null;
            $previous_step_rejectLabel = $previousStep['step_field_value_reject'] ?? null;
            $previous_step_reject_status_id = (int) ($previousStep['order_status_all_rejected_id'] ?? null);

            $current_step_approveLabel = $currentStep['step_field_value_approve'] ?? null;
            $current_step_rejectLabel = $currentStep['step_field_value_reject'] ?? null;
            $current_step_reject_status_id = (int) ($currentStep['order_status_all_rejected_id'] ?? 0);

            $previous_no_product_approve_yet = (int) ($currentStep['order_status_blank_id'] ?? 0);
            $previous_any_product_approve = (int) ($currentStep['order_status_any_approved_id'] ?? 0);
            $previous_all_reject = (int) ($currentStep['order_status_all_rejected_id'] ?? 0);

            // ------------------------------------------------------------
            // E) Transaction: count -> compute nextStatusId -> write status
            // ------------------------------------------------------------
            DB::beginTransaction();

            $products = OrderHasProduct::query()
                ->with(['product:product_id,supplier_supplier_id'])
                ->where('order_order_id', $order_id)
                ->get();

            $counts = $this->countApproveRejectFromProducts(
                products: $products,
                confirmedColumn: $col_name,
                previousStep: $previousStep,
                currentStep: $currentStep,
                previousApproveLabel: $previous_step_approveLabel,
                previousRejectLabel: $previous_step_rejectLabel,
                currentApproveLabel: $current_step_approveLabel,
                currentRejectLabel: $current_step_rejectLabel,
            );

            // Correctly pass the affected supplier IDs identified during the counting phase.
            $affectedSupplierIds = $counts['affectedSupplierIds'] ?? [];

            // Use already-fetched $products to avoid 2 extra DB round-trips
            $delivery_confrimed = $products->contains('deliver_confirmed', true);
            $total = $products->count();
            $allConfirmed = false;
            if ($total > 0) {
                $confirmedCount = $products->where($col_name, true)->count();
                $allConfirmed = $confirmedCount === $total;
            }

            [$nextStatusId, $all_rejected, $noti_type, $rejected_user_id, $noti_key_for_reject] = $this->computeNextStatusId(
                total: $total,
                approveCount: $counts['approveCount'],
                rejectCount: $counts['rejectCount'],
                dataInserted: $counts['data_inserted'],
                delivery_confirmed: $delivery_confrimed, // any delivered
                first_time: $first_time,
                previous_no_product_approve_yet: $previous_no_product_approve_yet,
                previous_any_product_approve: $previous_any_product_approve,
                previous_step_reject_status_id: $previous_step_reject_status_id,
                current_step_reject_status_id: $current_step_reject_status_id,
                previousStep: $previousStep,
                currentStep: $currentStep,
                nextStep: $nextStep, // ✅ required for delivery step ids (出荷)
                actorUserId: (int) $order->user_id,
                order_id: (int) $order_id,
                process_type: (string) $process_type,
                allConfirmed: $allConfirmed, // ✅ critical
            );

            log_message('Approval: ', [
                'total' => $products->count(),
                'rejectCount' => $counts['rejectCount'],
                'approveCount' => $counts['approveCount'],
                'nextStatusId' => ! empty($nextStatusId) ? $nextStatusId : null,
                'previousStep' => $previousStep,
                'currentStep' => $currentStep,
                'nextStep' => $nextStep,
                'currentId' => $currentId,
                'delivery_confrimed' => $delivery_confrimed,
                'first_time' => $first_time,
                'process_type' => $process_type,
            ]);

            if (empty($nextStatusId)) {
                log_message('次のステップに続くことが出来ません。管理者にお問い合わせください。');
                log_message('Current_Step', $currentStep);
                log_message('Next_Step', $nextStep);
                // $nextStatusId = $previous_step_reject_status_id;
                // throw new Exception('次のステップに続くことが出来ません。管理者にお問い合わせください。');
            }

            $this->writeOrderStatus($order_id, $nextStatusId);

            DB::commit();

            // Expense: any line with 業者承認 + 確定納期 (not rejected) — same as importExpense / ProcessOrderToExpenseCommand
            if ($order->mainCategory && $order->mainCategory->import_to_expense && $this->orderHasImportableExpenseLines((int) $order_id)) {
                app(StoreMainCategoryPriceService::class)
                    ->updateForOrder((int) $order_id, current_tenant());
                OrderToExpenseJob::dispatchSync(current_tenant(), $order_id, current_user()->id ?? 1);
            }

            if ($allConfirmed && $isLastStep) {
                log_message('All OK to Deliver: ', [
                    'allConfirmed' => $allConfirmed,
                    'mainCategory' => $order->mainCategory,
                    'isLastStep' => $isLastStep,
                ]);

                // Notify the person who placed the order that it is fully approved
                $store_staff_ids = ! empty($order->user_id) ? [(int) $order->user_id] : [];
                $noti_key = match ($currentStep['permission_type'] ?? null) {
                    'hq_manager' => 'hq_approved',
                    'store_manager' => 'store_manager_approved',
                    default => 'supplier_approved',
                };
                $finalUserIds = $store_staff_ids;
            }
            [$noti_key, $finalUserIds] = $this->buildNotiKeyAndRecipients(
                first_time: $first_time,
                currentStep: $currentStep,
                previousStep: $previousStep,
                nextStep: $nextStep,
                approveCount: $counts['approveCount'],
                rejectCount: $counts['rejectCount'],
                actorUserId: (int) current_user()?->id,
                pools: $userPools,
                total: $total,
                all_rejected: $all_rejected,
                affectedSupplierIds: $affectedSupplierIds,
                dataInserted: $counts['data_inserted'],
                order: $order,
            );

            $finalUserIds = array_values(array_unique($finalUserIds));

            if (config('app.debug')) {
                log_message('Approve Reject Notification', [
                    'currentStep' => $currentStep,
                    'notiKey' => $noti_key,
                    'Message' => $this->getKindMessage($noti['kinds'] ?? [], $noti_key),
                    'NextStep' => $nextStep,
                    'users' => $finalUserIds,
                ]);
            }

            // ------------------------------------------------------------
            // G) Dispatch notifications (same as your code)
            // ------------------------------------------------------------
            $destination_store_name = $userPools['destination_store_name'] ?? [];
            $destination_store_cd = $userPools['destination_store_cd'] ?? [];

            if ($this->isKindEnabled($noti['kinds'] ?? [], $noti_key)) {
                if (TenantContext::get(TenantContextKey::NOTI_AUTH_TOGGLE->value)) {
                    foreach ($finalUserIds as $user_id) {
                        TenantNotificationJob::dispatch(
                            current_tenant(),
                            $order->order_no,
                            $user_id,
                            $this->getKindMessage($noti['kinds'] ?? [], $noti_key),
                            $noti_type,
                            [
                                'meta' => [
                                    'key' => 'teiban_shouhin',
                                    'link' => route('tenant.order.index', ['tenant' => current_tenant()]),
                                    'type' => 'clickable',
                                    'who_sent_this_noti' => current_user()->user_name,
                                    'noti_kinds' => $noti['kinds'] ?? [],
                                    'noti_key' => $noti_key,
                                    'order_no' => $order->order_no,
                                    'order_id' => $order->order_id,
                                ],
                            ]
                        );
                    }
                }
            }
            // ------------------------------------------------------------
            // H) Email / Zoom / Teams (UNCHANGED — only variables updated)
            // ------------------------------------------------------------
            $apis = $this->getUserAPI($finalUserIds); // returns list of arrays (one per user)

            foreach ($apis as $api) {
                $uid = (int) (is_array($api) ? $api['user_id'] ?? 0 : $api->user_id ?? 0);
                if ($uid <= 0) {
                    continue;
                }

                if (! $this->isKindEnabled($noti['kinds'], $noti_key)) {
                    continue;
                }

                // -------------------------
                // EMAIL
                // -------------------------
                $toEmail = trim((string) ($api['email'] ?? ''));
                if ($toEmail !== '' && TenantContext::get(TenantContextKey::EMAIL_AUTH_TOGGLE->value)) {
                    $info = [
                        'system_name' => env('APP_NAME', 'お店みーるfor発注'),
                        'message' => $this->getKindMessage($noti['kinds'], $noti_key),
                        'datetime' => now()->format('Y-m-d H:i:s'),
                        'order_id' => (string) $order->order_no,
                        'order_store' => implode(', ', $destination_store_name),
                        'order_store_no' => implode(', ', $destination_store_cd),
                        'hq_deadline' => (string) $order->final_approval_date,
                        'supplier_deadline' => (string) $order->data_register_end_date,
                        'login_url' => route('tenant.users.login', ['tenant' => current_tenant()]),
                    ];

                    $subject = "{$order->order_no} ".$this->getKindMessage($noti['kinds'], $noti_key);
                    $content = '以下の内容をご確認ください。';

                    $mailable = new InfoMail(
                        tenant: current_tenant(),
                        subject: $subject,
                        content: $content,
                        sender: null,
                        meta_data: ['info' => $info],
                        attachment: [],
                        buttons: [],
                    );

                    TenantSendMailJob::dispatch(
                        current_tenant(),
                        $toEmail,
                        $mailable,
                        [],
                        [],
                        null,
                        'ja',
                        null
                    );
                }

                // -------------------------
                // ZOOM
                // -------------------------
                $zoomUrl = trim((string) ($api['zooms_webhook_url'] ?? ''));
                $zoomToken = trim((string) ($api['zooms_token_code'] ?? ''));

                if (($zoomUrl !== '' || $zoomToken !== '') && TenantContext::get(TenantContextKey::ZOOM_AUTH_TOGGLE->value)) {
                    TenantZoomNotifyJob::dispatch(
                        zoomToken: $zoomToken ?: null,
                        zoomUrl: $zoomUrl ?: null,
                    );
                }

                // -------------------------
                // TEAMS
                // -------------------------
                $teams_channel_id = trim((string) ($api['teams_channel_id'] ?? ''));
                $teams_guid = trim((string) ($api['teams_guid'] ?? ''));

                if (
                    ($teams_channel_id !== '' || $teams_guid !== '') &&
                    TenantContext::get(TenantContextKey::TEAMS_AUTH_TOGGLE->value)
                ) {
                    $url = route('tenant.order.index', ['tenant' => current_tenant()]);

                    TenantTeamsNotifyJob::dispatch(
                        tenant: current_tenant(),
                        title: $order->order_no,
                        lines: [$order->order_no.' に業者が承認しました。'],
                        email: '',
                        uuid: 'USER-UUID-FOR-TEAMS',
                        actions: [
                            [
                                'type' => 'Action.OpenUrl',
                                'title' => env('APP_NAME', 'Laravel').'へログイン',
                                'url' => $url,
                            ],
                        ],
                    );
                }
            }

            // --- MARK PREVIOUS NOTIFICATIONS AS READ ---
            try {
                if (current_user() && current_user()->id) {
                    $uid = current_user()->id;
                    // Find notifications by order_id that the current user has access to
                    $notificationIds = TenantNotification::where(function ($q) use ($uid) {
                        $q->where('user_id', $uid)->orWhereNull('user_id');
                    })
                        ->where(function ($q) use ($order_id) {
                            $q->where('meta->order_no', (string) $order_id)
                                ->orWhere('meta->order_id', (string) $order_id);
                        })
                        ->pluck('id')
                        ->toArray();

                    if (! empty($notificationIds)) {
                        $this->tnMarkRead($notificationIds, $uid);
                    }
                }
            } catch (Exception $e) {
                // Not crucial enough to break the transaction
                if (config('app.debug')) {
                    log_message('Failed to mark notifications as read', [$e->getMessage()]);
                }
            }

            return $this->send_api(Response::HTTP_OK, $order_data);
        } catch (Exception $ex) {
            DB::rollBack();

            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $ex);
        }
    }

    /* ============================================================
     * Helper methods (refactor only, same behavior)
     * ============================================================
     */

    private function normalizeProcessUserType($process_type, $user_type): array
    {
        if ($process_type === 'delivery') {
            $user_type = null;
        }
        if ($process_type === 'approval') {
            $process_type = null;
        }

        return [$process_type, $user_type];
    }

    private function sortedSteps(array $workflowArray): array
    {
        $steps = $workflowArray['steps'] ?? [];
        usort($steps, fn ($a, $b) => (int) ($a['position'] ?? 0) <=> (int) ($b['position'] ?? 0));

        return $steps;
    }

    /**
     * Furthest workflow step that has an active approval row for this order.
     * Must use step position (workflow order), not workflow_steps.id — DB ids are not ordered by flow.
     */
    private function getLatestApprovedWorkflowStepId(int $order_id, array $sortedSteps): ?int
    {
        $ids = OrderHasApprove::where('order_order_id', $order_id)
            ->where('del_flag', OrderHasApprove::STATUS_ACTIVE)
            ->where('workflow_steps_id', '>', 0)
            ->pluck('workflow_steps_id')
            ->unique()
            ->values()
            ->all();

        if ($ids === []) {
            return null;
        }

        $positionById = [];
        foreach ($sortedSteps as $s) {
            $wid = (int) ($s['id'] ?? 0);
            if ($wid > 0) {
                $positionById[$wid] = (int) ($s['position'] ?? 0);
            }
        }

        $bestId = null;
        $bestPos = -1;
        foreach ($ids as $wid) {
            $wid = (int) $wid;
            $pos = $positionById[$wid] ?? -1;
            if ($pos > $bestPos) {
                $bestPos = $pos;
                $bestId = $wid;
            }
        }

        return $bestId;
    }

    /**
     * Resolve previous/current/next by comparing step['id'] with $currentId
     */
    private function resolveStepPointersById(array $steps, ?int $currentId): array
    {
        // Sort by workflow order (position)
        usort($steps, function ($a, $b) {
            $pa = (int) ($a['position'] ?? PHP_INT_MAX);
            $pb = (int) ($b['position'] ?? PHP_INT_MAX);

            if ($pa !== $pb) {
                return $pa <=> $pb;
            }

            // fallback by id
            return (int) ($a['id'] ?? 0) <=> (int) ($b['id'] ?? 0);
        });

        // 🔑 important: reindex array after sort
        $steps = array_values($steps);

        $previousStep = null;
        $currentStep = null;
        $nextStep = null;

        $count = count($steps);

        // If no currentId -> first step is current
        if ($currentId === null) {
            $currentStep = $steps[0] ?? null;
            $previousStep = $currentStep;
            $nextStep = $steps[1] ?? null;

            return [$previousStep, $currentStep, $nextStep];
        }

        // Find index of current step
        $idx = null;

        foreach ($steps as $i => $s) {
            if ((int) ($s['id'] ?? 0) === (int) $currentId) {
                $idx = $i;
                break;
            }
        }

        // If currentId not found -> fallback to first
        if ($idx === null) {
            $currentStep = $steps[0] ?? null;
            $previousStep = $currentStep;
            $nextStep = $steps[1] ?? null;

            return [$previousStep, $currentStep, $nextStep];
        }

        $currentStep = $steps[$idx];

        // Previous step logic
        if ($idx === 0) {
            $previousStep = $currentStep;
        } else {
            $previousStep = $steps[$idx - 1];
        }

        // Next step logic
        if ($idx < $count - 1) {
            $nextStep = $steps[$idx + 1];
        } else {
            $nextStep = null;
        }

        return [$previousStep, $currentStep, $nextStep];
    }

    private function confirmedColumnByStep(?array $step): string
    {
        $type = $step['step_type'] ?? null;
        $perm = $step['permission_type'] ?? null;

        // ✅ Delivery must use delivery column (NOT supplier_confirmed)
        if ($type === 'delivery') {
            return 'deliver_confirmed'; // <-- change to your real DB column
        }

        // Approval uses permission-based confirmed columns
        return match ($perm) {
            'hq_manager' => 'hq_confirmed',
            'store_manager' => 'store_manager_confirmed',
            'supplier' => 'supplier_confirmed',
            default => '',
        };
    }

    /**
     * Lines 業者承認済み・未拒否・確定納期あり — matches OrderRepository::importExpense grouping gates.
     */
    private function orderHasImportableExpenseLines(int $orderId): bool
    {
        return OrderHasProduct::query()
            ->where('order_order_id', $orderId)
            ->where('rejected', false)
            ->where('rejected_confirm', false)
            ->where('supplier_confirmed', true)
            ->whereNotNull('confirmed_delivery_date')
            ->exists();
    }

    /**
     * Counts approve/reject using YOUR existing rules
     */
    private function countApproveRejectFromProducts(
        $products,
        string $confirmedColumn,
        ?array $previousStep,
        ?array $currentStep,
        ?string $previousApproveLabel,
        ?string $previousRejectLabel,
        ?string $currentApproveLabel,
        ?string $currentRejectLabel,
    ): array {
        $approveCount = 0;
        $rejectCount = 0;
        $data_inserted = 0;
        $affectedSupplierIds = [];

        // used only for "data_inserted" (optional), NOT for approve/reject counting
        $canCountInserted = $confirmedColumn !== '';

        $prevType = $previousStep['step_type'] ?? null;
        $currType = $currentStep['step_type'] ?? null;
        // ✅ DELIVERY: count by confirmedColumn boolean, NOT by status_name labels
        if (($currentStep['step_type'] ?? null) === 'delivery') {
            foreach ($products instanceof Collection ? $products->all() : (array) $products as $p) {
                // read the boolean column safely
                $v = null;
                if ($confirmedColumn !== '') {
                    $v = $p->{$confirmedColumn} ?? null;
                }

                $isTouched = false;
                if ($v === true) {
                    $approveCount++;
                    $isTouched = true;
                }
                if ($v === false) {
                    $rejectCount++;
                    $isTouched = true;
                }

                if ($isTouched) {
                    $sid = $this->resolveOrderLineSupplierId($p);
                    if ($sid > 0) {
                        $affectedSupplierIds[] = $sid;
                    }
                }

                if ($confirmedColumn !== '' && ($v === true || $v === false)) {
                    $data_inserted++;
                }
            }

            $affectedSupplierIds = array_values(array_unique($affectedSupplierIds));

            return compact('approveCount', 'rejectCount', 'data_inserted', 'affectedSupplierIds');
        }

        // Decide which labels should be treated as approve/reject for this counting pass
        $approveLabels = [];
        $rejectLabels = [];

        // Special bridging approval -> delivery: accept BOTH previous and current labels
        if ($prevType === 'approval' && $currType === 'delivery') {
            if (! empty($previousApproveLabel)) {
                $approveLabels[] = $previousApproveLabel;
            }
            if (! empty($previousRejectLabel)) {
                $rejectLabels[] = $previousRejectLabel;
            }
            if (! empty($currentApproveLabel)) {
                $approveLabels[] = $currentApproveLabel;
            }
            if (! empty($currentRejectLabel)) {
                $rejectLabels[] = $currentRejectLabel;
            }
        } else {
            // Normal case: use CURRENT step labels first; fallback to previous if current missing
            $approve = $currentApproveLabel ?: $previousApproveLabel;
            $reject = $currentRejectLabel ?: $previousRejectLabel;

            if (! empty($approve)) {
                $approveLabels[] = $approve;
            }
            if (! empty($reject)) {
                $rejectLabels[] = $reject;
            }
        }

        // de-dupe
        $approveLabels = array_values(array_unique($approveLabels));
        $rejectLabels = array_values(array_unique($rejectLabels));

        foreach ($products as $p) {
            $order_status_name = (string) ($p->status_name ?? '');
            $isTouched = false;

            // Count approve/reject purely by status_name
            if ($order_status_name !== '') {
                if (! empty($approveLabels) && in_array($order_status_name, $approveLabels, true)) {
                    $approveCount++;
                    $isTouched = true;
                }
                if (! empty($rejectLabels) && in_array($order_status_name, $rejectLabels, true)) {
                    $rejectCount++;
                    $isTouched = true;
                }
            }

            if ($isTouched) {
                $sid = $this->resolveOrderLineSupplierId($p);
                if ($sid > 0) {
                    $affectedSupplierIds[] = $sid;
                }
            }

            // data_inserted: count "decided" rows (approve OR reject) based on status_name.
            // (DB confirmed columns are integers (0/1/2/3), so strict boolean checks are unreliable.)
            if ($isTouched) {
                $data_inserted++;
            }
        }

        $affectedSupplierIds = array_values(array_unique($affectedSupplierIds));

        return compact('approveCount', 'rejectCount', 'data_inserted', 'affectedSupplierIds');
    }

    /**
     * Computes nextStatusId using your rules (approve -> blank, reject all -> reject status, etc.)
     * Returns: [nextStatusId, all_rejected, noti_type, rejected_user_id, noti_key_for_reject]
     */
    private function computeNextStatusId(
        int $total,
        int $approveCount,
        int $rejectCount,
        int $dataInserted,
        bool $delivery_confirmed, // "any delivered" (kept for compatibility)
        bool $first_time,
        int $previous_no_product_approve_yet,
        int $previous_any_product_approve,
        int $previous_step_reject_status_id,
        int $current_step_reject_status_id,
        ?array $previousStep,
        ?array $currentStep,
        ?array $nextStep, // ✅ add this so we can use delivery step status ids
        int $actorUserId,
        int $order_id,
        string $process_type, // 'approval' or 'delivery'
        bool $allConfirmed = false, // ✅ pass true when ALL items confirmed for this process
    ): array {
        $nextStatusId = 0;
        $all_rejected = false;
        $noti_type = NotiType::SUCCESS;
        $rejected_user_id = [];
        $noti_key_for_reject = '';

        // ---------------------------------------------
        // Normalize process type
        // ---------------------------------------------
        $process_type = $process_type ?: 'approval'; // "" -> approval
        $isDelivery = $process_type === 'delivery';
        $isApproval = ! $isDelivery;

        // ---------------------------------------------
        // Resolve TARGET step status IDs by process type
        //  - approval: target = currentStep (approval step)
        //  - delivery: target = nextStep (delivery step)
        // ---------------------------------------------
        $targetStep = $isDelivery ? $nextStep ?? [] : $currentStep ?? [];

        $target_blank_id = (int) ($targetStep['order_status_blank_id'] ?? 0);
        $target_any_approved_id = (int) ($targetStep['order_status_any_approved_id'] ?? 0);
        $target_all_rejected_id = (int) ($targetStep['order_status_all_rejected_id'] ?? 0);
        // D. step_field_value_partial stores status ID (string) when from dropdown; use for mixed approve/reject
        $partialRaw = $targetStep['step_field_value_partial'] ?? '';
        $target_partial_id = (is_numeric($partialRaw) && (int) $partialRaw > 0) ? (int) $partialRaw : 0;
        // ---------------------------------------------
        // 0) HARD RULE: if DB says all order lines are rejected,
        //    force "all rejected" status for the target step.
        // ---------------------------------------------
        if ($total > 0) {
            $rejectedTrueCount = OrderHasProduct::where('order_order_id', $order_id)->where('rejected', true)->count();

            if ($rejectedTrueCount >= $total) {
                $all_rejected = true;
                $noti_type = NotiType::WARNING;
                $rejected_user_id = [$actorUserId];

                // choose reject noti key from current permission
                $currPerm = $currentStep['permission_type'] ?? null;
                if ($currPerm === 'supplier') {
                    $noti_key_for_reject = 'supplier_rejected';
                } elseif ($currPerm === 'store_manager') {
                    $noti_key_for_reject = 'store_manager_rejected';
                } elseif ($currPerm === 'hq_manager') {
                    $noti_key_for_reject = 'hq_rejected';
                }

                // ✅ force status id
                if ($target_all_rejected_id > 0) {
                    $nextStatusId = $target_all_rejected_id;
                } else {
                    // fallback if target missing
                    $nextStatusId = (int) ($current_step_reject_status_id ?: $previous_step_reject_status_id);
                }

                return [$nextStatusId, $all_rejected, $noti_type, $rejected_user_id, $noti_key_for_reject];
            }
        }

        // ---------------------------------------------
        // 0) Partial decision fallback (still pending)
        //    ex: total=2, reject=1, approve=0 -> pending
        //    Your rule: use previousStep blank id
        // ---------------------------------------------
        $notFinished = $total > 0 && $approveCount + $rejectCount < $total;

        if ($notFinished) {
            $total = OrderHasProduct::where('order_order_id', $order_id)->count();
            $nextStatusId = (int) ($currentStep['order_status_blank_id'] ?? 0);

            // safety fallback if previousStep missing
            if ($nextStatusId <= 0) {
                $nextStatusId = $target_blank_id;
            }

            return [$nextStatusId, $all_rejected, $noti_type, $rejected_user_id, $noti_key_for_reject];
        }

        // ---------------------------------------------
        // 1) Default: if any approve exists, move forward
        // ---------------------------------------------
        if ($approveCount > 0) {
            $confirmedCount = OrderHasProduct::where('order_order_id', $order_id)->where('deliver_confirmed', false)->count();

            $isNoneConfirmed = $confirmedCount === 0;
            $isAllConfirmed = $total > 0 && $confirmedCount === $total;
            $isPartialConfirmed = ! $isNoneConfirmed && ! $isAllConfirmed;

            if ($isDelivery) {
                // -----------------------------
                // DELIVERY STEP ONLY
                // -----------------------------

                // if ANY product has deliver_confirmed = NULL / false
                // → stay at 出荷 (blank)
                $hasNotDelivered = OrderHasProduct::where('order_order_id', $order_id)
                    ->where(function ($q) {
                        $q->whereNull('deliver_confirmed')->orWhere('deliver_confirmed', false);
                    })
                    ->exists();

                if ($hasNotDelivered) {
                    log_message('HAS NOT DELIVERED YET');
                    // still delivering → 確認待ち
                    $input = new StatusInput;
                    $input->status = '業者確認中';
                    $input->status_type = '承認';
                    $confrim_status = $this->statusService->store($input);
                    $nextStatusId = $confrim_status['status_id'];
                    DB::beginTransaction();
                    OrderHasProduct::withoutTimestamps(function () use ($order_id) {
                        OrderHasProduct::where('order_order_id', $order_id)->update(['is_confirming' => true]);
                    });
                    DB::commit();

                    return [$nextStatusId, $all_rejected, $noti_type, $rejected_user_id, $noti_key_for_reject];
                } else {
                    // all delivered → 出荷完了
                    $nextStatusId = $target_any_approved_id ?: $target_blank_id;
                }
            } elseif ($isPartialConfirmed) {
                log_message('HAS PARTIAL YET');
                $nextStatusId = $currentStep['order_status_blank_id'];

                return [$nextStatusId, $all_rejected, $noti_type, $rejected_user_id, $noti_key_for_reject];
            } else {
                // -----------------------------
                // APPROVAL STEP: only when MIXED (some approved AND some rejected) → use D (target_partial_id).
                // When all approve (rejectCount === 0) we use B (previous_any_product_approve); target_partial_id is ignored.
                // -----------------------------
                if ($rejectCount > 0 && $approveCount > 0 && $target_partial_id > 0) {
                    $nextStatusId = $target_partial_id;
                } else {
                    $nextStatusId = $previous_any_product_approve;
                }
            }
        }

        // ---------------------------------------------
        // 2) All rejected (rejectCount == total)
        // ---------------------------------------------

        if ($total > 0 && $rejectCount >= $total) {
            $currPerm = $currentStep['permission_type'] ?? null;

            // reject noti key based on currentStep.permission_type
            if ($currPerm === 'supplier') {
                $noti_key_for_reject = 'supplier_rejected';
            } elseif ($currPerm === 'store_manager') {
                $noti_key_for_reject = 'store_manager_rejected';
            } elseif ($currPerm === 'hq_manager') {
                $noti_key_for_reject = 'hq_rejected';
            }

            $rejected_user_id = [$actorUserId];
            $noti_type = NotiType::WARNING;
            $all_rejected = true;

            // ✅ FIX: approvalでもdeliveryでも「targetStepの全却下ID」を最優先
            if ($target_all_rejected_id > 0) {
                $nextStatusId = $target_all_rejected_id;
            } else {
                // 既存の互換ロジック（万一 target が無い時だけ）
                $isPrevSupplierApproval =
                  ($previousStep['step_type'] ?? null) === 'approval' &&
                  ($previousStep['permission_type'] ?? null) === 'supplier';

                $isCurrSupplierDelivery =
                  ($currentStep['step_type'] ?? null) === 'delivery' &&
                  ($currentStep['permission_type'] ?? null) === 'supplier';

                if ($isPrevSupplierApproval && $isCurrSupplierDelivery) {
                    $nextStatusId = $delivery_confirmed
                      ? (int) $current_step_reject_status_id
                      : (int) $previous_step_reject_status_id;
                } else {
                    if (
                        ($previousStep['step_type'] ?? null) === 'approval' &&
                        ($currentStep['step_type'] ?? null) === 'delivery'
                    ) {
                        $nextStatusId = (int) $current_step_reject_status_id;
                    } else {
                        $nextStatusId = (int) $previous_step_reject_status_id;
                    }
                }
            }

            // mark all order lines rejected
            OrderHasProduct::where('order_order_id', $order_id)->update(['rejected' => true]);
        }

        // ---------------------------------------------
        // 3) Delivery completion promotion
        // ---------------------------------------------
        if (! $all_rejected && $isDelivery) {
            // For delivery:
            // - if all delivered -> 出荷完了 (5)
            // - else -> 出荷 (4)
            if ($allConfirmed && $target_any_approved_id > 0) {
                $nextStatusId = $target_any_approved_id;
            } elseif ($target_blank_id > 0) {
                $nextStatusId = $target_blank_id;
            }
        }

        // ---------------------------------------------
        // 4) Legacy: "delivery_confirmed" should NOT force completion.
        //    Keep only if you still need it elsewhere; DO NOT set 出荷完了 from "any delivered".
        // ---------------------------------------------
        // If you truly need a rule: if any delivered but not all, keep blank
        if (! $all_rejected && $isDelivery && $delivery_confirmed && ! $allConfirmed) {
            if ($target_blank_id > 0) {
                $nextStatusId = $target_blank_id;
            }
        }

        // ---------------------------------------------
        // 5) First time rule
        // ---------------------------------------------
        if (! $all_rejected && $first_time) {
            // IMPORTANT: do not pull delivery flow back to approval blank id.
            if ($isDelivery) {
                if ($target_blank_id > 0) {
                    $nextStatusId = $target_blank_id;
                }
            } else {
                if (
                    has_any_permission([
                        \App\Enums\Permission::STORE_MANAGER_APPROVAL,
                        \App\Enums\Permission::HEADQUARTER_APPROVAL,
                        \App\Enums\Permission::SUPPLIER_APPROVAL,
                    ])
                ) {
                    $nextStatusId = $previous_any_product_approve;
                } else {
                    $nextStatusId = $previous_no_product_approve_yet;
                }
            }
        }

        return [$nextStatusId, $all_rejected, $noti_type, $rejected_user_id, $noti_key_for_reject];
    }

    private function writeOrderStatus(int $order_id, int $nextStatusId): void
    {
        OrderHasStatus::where('order_order_id', $order_id)->update([
            'del_flag' => true,
            'updated_at' => now(),
        ]);

        OrderHasStatus::create([
            'order_order_id' => $order_id,
            'status_status_id' => $nextStatusId,
            'del_flag' => false,
        ]);
    }

    protected function buildNotiKeyAndRecipients(
        bool $first_time,
        array $currentStep,
        ?array $previousStep,
        ?array $nextStep,
        int $approveCount,
        int $rejectCount,
        int $actorUserId,
        array $pools,
        int $total,
        bool $all_rejected = false,
        array $affectedSupplierIds = [],
        int $dataInserted = 0,
        $order = null,
    ): array {
        $noti_key = '';
        $user_ids = [];
        $store_manager_ids = $pools['store_manager_ids'] ?? [];
        $store_staff_ids = $pools['store_staff_ids'] ?? [];
        $hq_user_ids = $pools['hq_user_ids'] ?? [];
        $supplier_user_ids = $pools['supplier_user_ids'] ?? [];
        $created_user_id = (int) ($pools['created_user_id'] ?? 0);

        $currPerm = $currentStep['permission_type'] ?? null;
        $currType = $currentStep['step_type'] ?? null;

        $isCompleted = ($total > 0 && $approveCount >= $total);
        // Partial states:
        // - PartialNull: some items still blank (not processed yet)
        // - PartialReject: some rejected but not all (mixed or pending)
        $isPartialNull = ($total > 0 && $dataInserted > 0 && $dataInserted < $total);
        $isPartialReject = ($total > 0 && $rejectCount > 0 && $rejectCount < $total);
        $allProcessed = ($total > 0 && $dataInserted >= $total);
        log_message('DEBbuildNotiKeyAndRecipients Result: ', [
            'first_time' => $first_time,
            'all_rejected' => $all_rejected,
            'allProcessed' => $allProcessed,
            'isPartialReject' => $isPartialReject,
            'isPartialNull' => $isPartialNull,
        ]);
        // Suppress notifications if the user is clicking item-by-item and hasn't finished all items.
        // We still allow notifications for first-time orders and orders that are fully rejected.
        if (! $first_time && ! $all_rejected && ! $allProcessed) {
            return ['', []];
        }

        // Also suppress notifications for "partial reject" (mixed approve + reject),
        // even when all items are processed. Caller will keep the UI updated by status,
        // but no push/mail/etc should be dispatched for this intermediate mixed outcome.
        if (! $first_time && ! $all_rejected && ! $allProcessed && $isPartialReject) {
            return ['', []];
        }
        if (! $first_time && ! $all_rejected && ! $allProcessed && $isPartialNull) {
            return ['', []];
        }

        if ($all_rejected) {
            // Handle all_rejected case FIRST
            if ($currType === 'delivery') {
                $noti_key = 'shipped_rejected';
            } else {
                $noti_key = match ($currPerm) {
                    'supplier' => 'supplier_rejected',
                    'hq_manager' => 'hq_rejected',
                    'store_manager' => 'store_manager_rejected',
                    default => 'rejected',
                };
            }
            // Recipients: always include the requester (order creator) for rejections
            // NEW RULE: Do not notify current role. Notify ONLY the creator.
            $user_ids = [$created_user_id];
        } elseif (! $first_time) {
            // -------------------------
            // APPROVAL / DELIVERY STEPS (Non-first time)
            // -------------------------
            if ($currPerm === 'hq_manager' || $currPerm === 'store_manager' || $currPerm === 'supplier') {
                $noti_key = match (true) {
                    $currType === 'delivery' && $isCompleted => 'shipped',
                    $isPartialReject => match ($currPerm) {
                        'hq_manager' => 'hq_partial_reject',
                        'store_manager' => 'store_manager_partial_reject',
                        'supplier' => 'supplier_partial_reject',
                        default => 'partial_reject',
                    },
                    default => match ($currPerm) {
                        'hq_manager' => 'hq_approved',
                        'store_manager' => 'store_manager_approved',
                        'supplier' => 'supplier_approved',
                        default => 'approved',
                    },
                };

                if ($isPartialReject || (! $nextStep && $isCompleted)) {
                    // Partial Reject OR Final stage full approval: notify ONLY the creator (requester)
                    $user_ids = [$created_user_id];
                } else {
                    // NEW RULE: Full Approval (Intermediate) -> Notify Next Role ONLY (do not notify Current Role)
                    if ($isCompleted && $nextStep) {
                        $user_ids = $this->getRecipientsForStep($nextStep, $pools);
                    } else {
                        // For other regular actions that aren't complete (though suppressed mostly above)
                        $user_ids = $this->getRecipientsForStep($currentStep, $pools, $affectedSupplierIds);
                    }

                    // If any rejection occurred, ensure creator is notified
                    // (This code remains in case there's another pathway)
                    if ($rejectCount > 0) {
                        $user_ids[] = $created_user_id;
                    }
                }

                // Always add users who have both ADMIN and SUPPLIER permissions
                $unconditional_ids = $pools['unconditional_user_ids'] ?? [];
                if (! empty($unconditional_ids)) {
                    $user_ids = array_merge($user_ids, $unconditional_ids);
                }
            }
        } else {
            // -------------------------
            // FIRST TIME (ORDER PLACED)
            // -------------------------
            $noti_key = 'order_placed';
            // Notify the role in the NEXT step (the first step requiring action)
            $targetStep = $nextStep ?: $currentStep;
            $user_ids = $this->getRecipientsForStep($targetStep, $pools);
        }

        // Cleanup: remove actor, unique, and positive IDs only
        $user_ids = array_values(array_unique(array_filter($user_ids, fn ($id) => (int) $id > 0 && (int) $id !== $actorUserId)));

        log_message('buildNotiKeyAndRecipients Result: ', [
            'noti_key' => $noti_key,
            'final_user_ids' => $user_ids,
            'first_time' => $first_time,
            'all_rejected' => $all_rejected,
            'isCompleted' => $isCompleted ?? false,
        ]);

        return [$noti_key, $user_ids];
    }

    protected function getRecipientsForStep(array $step, array $pools, array $affectedSupplierIds = []): array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $permType = $step['permission_type'] ?? null;

        return match ($permType) {
            // IMPORTANT:
            // - store_manager step should notify ONLY store managers (STORE_MANAGER_APPROVAL)
            // - store_staff step should notify ONLY store staff (no approval permission)
            'store_manager' => $pools['store_manager_ids'] ?? [],
            'store_staff' => $pools['store_staff_ids'] ?? [],
            'hq_manager' => $pools['hq_user_ids'] ?? [],
            'supplier' => $this->filterRecipientsBySuppliers($pools, $affectedSupplierIds),
            default => [],
        };
    }

    /**
     * Filter supplier recipients by affected supplier IDs.
     */
    protected function filterRecipientsBySuppliers(array $pools, array $affectedSupplierIds): array
    {
        $allSupplierUsers = $pools['supplier_user_ids'] ?? [];
        $supplierMap = $pools['supplier_user_map'] ?? [];

        // If no specifically affected suppliers or map is missing, broadcast to all assigned suppliers
        if (empty($affectedSupplierIds) || empty($supplierMap)) {
            return $allSupplierUsers;
        }

        $filtered = [];
        foreach ($affectedSupplierIds as $sid) {
            if (isset($supplierMap[$sid])) {
                $filtered = array_merge($filtered, $supplierMap[$sid]);
            }
        }

        $filtered = array_values(array_unique($filtered));

        // 行 supplier に紐づく権限ユーザーがゼロでも、プールにはマスタ側などが入っていることがある
        if ($filtered === [] && ! empty($affectedSupplierIds) && ! empty($allSupplierUsers)) {
            return $allSupplierUsers;
        }

        return $filtered;
    }

    /**
     * {@inheritdoc}
     */
    public function force_order_status_change(OrderRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }
        $result = $this->getAllUserIdFromData($data);
        $noti = $result['workflow_notipattern'] ?? [];
        $user_ids = $result['user_ids'] ?? [];
        $destination_store_name = $result['destination_store_name'] ?? [];
        $destination_store_cd = $result['destination_store_cd'] ?? [];
        $user_notification_patterns = $result['patterns'] ?? [];
        $zoomUrl = '';
        $zoomToken = '';
        $teams_channel_id = '';
        $teams_guid = '';

        if (TenantContext::get(TenantContextKey::NOTI_AUTH_TOGGLE->value)) {
            foreach ($user_ids as $user_id) {
                TenantNotificationJob::dispatch(
                    tenant: current_tenant(),
                    message: $data->order_no.' をステータス変更しました。',
                    orderNo: $data->order_no,
                    type: NotiType::SUCCESS,
                    userId: $user_id,
                    extra: [],
                );
            }
        }
        if (($zoomUrl !== '' || $zoomToken !== '') && TenantContext::get(TenantContextKey::ZOOM_AUTH_TOGGLE->value)) {
            TenantZoomNotifyJob::dispatch(
                tenant: current_tenant(),
                format: 'fields',
                title: $data->order_no.' をステータス変更しました。',
                message: '',
                fields: [
                    'タイトル' => $data->order_no.' をステータス変更しました。',
                    '店舗' => current_tenant(),
                ],
                emoji: '',
                tenantName: current_tenant(),
            );
        }
        if (
            ($teams_channel_id !== '' || $teams_guid !== '') &&
            TenantContext::get(TenantContextKey::TEAMS_AUTH_TOGGLE->value)
        ) {
            $url = route('tenant.order.index', ['tenant' => current_tenant()]);
            TenantTeamsNotifyJob::dispatch(
                tenant: current_tenant(),
                title: $data->order_no,
                lines: [$data->order_no.' をステータス変更しました。'],
                email: '',
                uuid: 'USER-UUID-FOR-TEAMS',

                actions: [['type' => 'Action.OpenUrl', 'title' => env('APP_NAME', 'Laravel').'へログイン', 'url' => $url]],
            );
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function forceApproveStatusChange(OrderRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        // ───────────────────────────────────────────────
        // 3) Merge + normalize exactly once
        // ───────────────────────────────────────────────
        $result = $this->getAllUserIdFromData($data);
        $noti = $result['workflow_notipattern'] ?? [];
        $user_ids = $result['user_ids'] ?? [];
        $destination_store_name = $result['destination_store_name'] ?? [];
        $destination_store_cd = $result['destination_store_cd'] ?? [];
        $user_notification_patterns = $result['patterns'] ?? [];
        $zoomUrl = '';
        $zoomToken = '';
        $teams_channel_id = '';
        $teams_guid = '';
        if (TenantContext::get(TenantContextKey::NOTI_AUTH_TOGGLE->value)) {
            foreach ($user_ids as $user_id) {
                TenantNotificationJob::dispatch(
                    tenant: current_tenant(),
                    message: $data->order_no.' の承認ステータスを変更しました。',
                    orderNo: $data->order_no,
                    type: NotiType::SUCCESS,
                    userId: $user_id,
                    extra: [],
                );
            }
        }
        if (($zoomUrl !== '' || $zoomToken !== '') && TenantContext::get(TenantContextKey::ZOOM_AUTH_TOGGLE->value)) {
            TenantZoomNotifyJob::dispatch(
                tenant: current_tenant(),
                format: 'fields',
                title: $data->order_no.' の承認ステータスを変更しました。',
                message: '',
                fields: [
                    'タイトル' => $data->order_no.' の承認ステータスを変更しました。',
                    '店舗' => current_tenant(),
                ],
                emoji: '',
                tenantName: current_tenant(),
            );
        }
        if (
            ($teams_channel_id !== '' || $teams_guid !== '') &&
            TenantContext::get(TenantContextKey::TEAMS_AUTH_TOGGLE->value)
        ) {
            $url = route('tenant.order.index', ['tenant' => current_tenant()]);
            TenantTeamsNotifyJob::dispatch(
                tenant: current_tenant(),
                title: $data->order_no,
                lines: [$data->order_no.' の承認ステータスを変更しました。'],
                email: '',
                uuid: 'USER-UUID-FOR-TEAMS',

                actions: [['type' => 'Action.OpenUrl', 'title' => env('APP_NAME', 'Laravel').'へログイン', 'url' => $url]],
            );
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    public function getAllUserIdFromData($data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        // ログインユーザー除外のため
        $login_user_id = current_user()?->id ?? 0;

        // 店舗表示用（従来どおり）
        $destination_store_name = [];
        $destination_store_cd = [];

        // Order line supplier (order_has_product.supplier_supplier_id) drives notifications;
        // load product only for fallback when line supplier is unset.
        $data->loadMissing(['products.product:product_id,supplier_supplier_id']);
        // ───────────────────────────────────────────────
        // 店舗ユーザー（assigned）: 今回の注文に紐づく店舗のユーザー
        // ───────────────────────────────────────────────
        $storeUsersAssigned = [];

        if (! empty($data?->order_has_stores)) {
            foreach ($data->order_has_stores as $sh) {
                $destination_store_name[] = $sh->store->store_name ?? null;
                $destination_store_cd[] = $sh->store->store_cd ?? null;

                foreach ($sh->store->store_has_users ?? [] as $su) {
                    $storeUsersAssigned[] = (int) ($su->user_id ?? 0);
                }
            }
        }

        if (! empty($data?->order_has_stores_delivery)) {
            foreach ($data->order_has_stores_delivery as $sh) {
                $destination_store_name[] = $sh->store->store_name ?? null;
                $destination_store_cd[] = $sh->store->store_cd ?? null;

                foreach ($sh->store->store_has_users ?? [] as $su) {
                    $storeUsersAssigned[] = (int) ($su->user_id ?? 0);
                }
            }
        }

        $storeUsersAssigned = collect($storeUsersAssigned)->filter()->unique()->values()->all();

        // 全店舗ユーザー（all）: マスタから全て（Redis キャッシュで approve 高速化）
        $tenant = current_tenant();
        $allStoreUsersCacheKey = 'order_approve:all_store_users_flat:'.$tenant;
        $allStoreUsers = Cache::remember($allStoreUsersCacheKey, now()->addYear(), function () {
            return $this->getAllStoreUserIdsFlat();
        });

        // ───────────────────────────────────────────────
        // サプライヤ権限ユーザー
        // ───────────────────────────────────────────────
        // assigned: 発注行の supplier + 商品マスタの supplier の両方（ユニオン）
        // 行だけ 35 / マスタ 3 のようにズレると、片方だけだと supplier_scope=assigned で権限ユーザーが空になり通知が飛ばない。
        $assignedSupplierIds = $data->products
            ->flatMap(function ($line) {
                $ids = [];
                $lineSid = (int) ($line->supplier_supplier_id ?? 0);
                if ($lineSid > 0) {
                    $ids[] = $lineSid;
                }
                $masterSid = (int) ($line->product?->supplier_supplier_id ?? 0);
                if ($masterSid > 0) {
                    $ids[] = $masterSid;
                }

                return $ids;
            })
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        $assignedSupplierKeys = collect($this->getSupplierKeys($assignedSupplierIds))
            ->pluck('supplier_key')
            ->filter()
            ->values()
            ->all();

        // この注文に関係するサプライヤー権限ユーザー
        $permUsersAssigned = $this->getAllUserIdsByPermission($assignedSupplierKeys)->values()->all();

        // all: 全サプライヤからキーを取得 + 全サプライヤー権限ユーザー（Redis キャッシュ・テナント共通）
        $permUsersAllCacheKey = 'order_approve:perm_users_all:'.$tenant;
        $permUsersAll = Cache::remember($permUsersAllCacheKey, now()->addYear(), function () {
            $allSupplierKeys = collect($this->getAllSuppliers())->pluck('supplier_key')->filter()->values()->all();

            return $this->getAllUserIdsByPermission($allSupplierKeys)->values()->all();
        });

        // ───────────────────────────────────────────────
        // HQ 承認権限ユーザー（Redis キャッシュで N 回 permission チェックを回避）
        // ───────────────────────────────────────────────
        $hqUserIdsCacheKey = 'order_approve:hq_user_ids:'.$tenant;
        $HQuserIds = Cache::remember($hqUserIdsCacheKey, now()->addYear(), function () {
            return User::permission([\App\Enums\Permission::HEADQUARTER_APPROVAL->value])->pluck('id')->toArray();
        });

        // ───────────────────────────────────────────────
        // 店舗ユーザー: 「店長承認あり」と「店長承認なし」（Redis キャッシュで N 回 permission チェックを回避）
        // ───────────────────────────────────────────────
        $storeManagersCacheKey = 'order_approve:store_manager_ids:'.$tenant;
        $storeManagersAll = Cache::remember($storeManagersCacheKey, now()->addYear(), function () {
            return User::permission([\App\Enums\Permission::STORE_MANAGER_APPROVAL->value])->pluck('id')->toArray();
        });

        // 店長承認権限 *が無い* 店舗スタッフ
        $storeStaffAll = array_values(array_diff($allStoreUsers, $storeManagersAll));

        // ───────────────────────────────────────────────
        // ADMIN かつ SUPPLIER 両方の権限を持つユーザー（常に通知対象）
        // ───────────────────────────────────────────────
        $unconditionalCacheKey = 'order_approve:admin_supplier_ids:'.$tenant;
        $unconditionalUserIds = Cache::remember($unconditionalCacheKey, now()->addYear(), function () {
            return User::permission([\App\Enums\Permission::ADMIN->value])
                ->permission([\App\Enums\Permission::SUPPLIER->value])
                ->pluck('id')
                ->toArray();
        });

        // ───────────────────────────────────────────────
        // カテゴリーによるユーザー絞り込み
        // ───────────────────────────────────────────────
        $mainCatId = $data->product_main_category_id ?? null;
        if ($mainCatId > 0) {
            $categoryAllowedUserIds = DB::table('user_has_product_main_categories')
                ->where('product_main_category_id', $mainCatId)
                ->pluck('user_id')
                ->toArray();

            $storeUsersAssigned = array_values(array_intersect($storeUsersAssigned, $categoryAllowedUserIds));
            $allStoreUsers = array_values(array_intersect($allStoreUsers, $categoryAllowedUserIds));
            $permUsersAssigned = array_values(array_intersect($permUsersAssigned, $categoryAllowedUserIds));
            $permUsersAll = array_values(array_intersect($permUsersAll, $categoryAllowedUserIds));
            // HQ: same category matrix is often not maintained for headquarter accounts → intersect can wipe all HQ recipients.
            // Keep narrowed list when non-empty; otherwise fall back to all HEADQUARTER_APPROVAL users (permission is already the gate).
            $hqUserIdsBeforeCategory = $HQuserIds;
            $HQuserIds = array_values(array_intersect($HQuserIds, $categoryAllowedUserIds));
            if ($HQuserIds === [] && $hqUserIdsBeforeCategory !== []) {
                $HQuserIds = $hqUserIdsBeforeCategory;
            }
            $storeManagersAll = array_values(array_intersect($storeManagersAll, $categoryAllowedUserIds));
            $storeStaffAll = array_values(array_intersect($storeStaffAll, $categoryAllowedUserIds));
        }

        // Build supplier -> user_ids map for selective notifications
        $supplierUserMap = [];
        foreach ($assignedSupplierIds as $sid) {
            $keys = collect($this->getSupplierKeys([$sid]))->pluck('supplier_key')->filter()->all();
            if (! empty($keys)) {
                $uids = $this->getAllUserIdsByPermission($keys)->values()->all();
                if (isset($categoryAllowedUserIds)) {
                    $uids = array_values(array_intersect($uids, $categoryAllowedUserIds));
                }
                // Also exclude login user here
                $uids = array_values(array_diff($uids, [$login_user_id]));
                $supplierUserMap[$sid] = $uids;
            }
        }

        // 今回の注文に紐づく店舗ユーザーの中で店長 / スタッフを分割
        $storeManagersAssigned = array_values(array_intersect($storeUsersAssigned, $storeManagersAll));

        $storeStaffAssigned = array_values(array_intersect($storeUsersAssigned, $storeStaffAll));

        // ───────────────────────────────────────────────
        // スコープ判定（store / supplier / hq）
        // workflow notipattern は main_category 単位で Redis キャッシュ
        // ───────────────────────────────────────────────
        $mainCatId = $data->product_main_category_id ?? null;
        $workflow_notipattern = $mainCatId
            ? $this->getWorkflowNotipatternCached((int) $mainCatId)
            : $this->makeEmptyPatternPayload($data);

        $storeScope = strtolower((string) ($workflow_notipattern['store_scope'] ?? 'none'));
        $supplierScope = strtolower((string) ($workflow_notipattern['supplier_scope'] ?? 'none'));
        $hqScope = strtolower((string) ($workflow_notipattern['hq_scope'] ?? 'none'));

        // store: storeScope は storeUsersAssigned / allStoreUsers を見る
        $store_user_ids = match ($storeScope) {
            'assigned' => $storeUsersAssigned,
            'all' => $allStoreUsers,
            default => [],
        };

        // supplier: supplierScope は $permUsersAssigned / $permUsersAll を見る
        $supplier_user_ids = match ($supplierScope) {
            'assigned' => $permUsersAssigned,
            'all' => $permUsersAll,
            default => [],
        };

        // HQ: hqScope は $HQuserIds だけを見る（assigned / all の区別はしないなら両方同じ）
        $hq_user_ids = match ($hqScope) {
            'assigned', 'all' => $HQuserIds,
            default => [],
        };

        // 自分は全てのスコープから除外
        $store_user_ids = array_values(array_diff($store_user_ids, [$login_user_id]));
        $supplier_user_ids = array_values(array_diff($supplier_user_ids, [$login_user_id]));
        $hq_user_ids = array_values(array_diff($hq_user_ids, [$login_user_id]));

        return [
            'workflow_notipattern' => $workflow_notipattern,

            // 各スコープごとのユーザー（マージしない）
            'store_user_ids' => $store_user_ids, // storeScope による対象
            'supplier_user_ids' => $supplier_user_ids, // supplierScope による対象
            'hq_user_ids' => $hq_user_ids, // hqScope による対象

            // Backward compatibility for methods expecting a merged list
            'user_ids' => array_values(array_unique(array_merge($store_user_ids, $supplier_user_ids, $hq_user_ids))),

            // Add supplier_user_map for fine-grained filtering
            'supplier_user_map' => $supplierUserMap ?? [],

            // 追加: 注文作成者（通知用）
            'created_user_id' => (int) ($data->user_id ?? current_user()?->id ?? 0),

            // 参考情報: 店長 / スタッフの区別（今回の注文に紐づく分）
            'store_staff_ids' => $storeStaffAssigned, // この注文の店舗スタッフ（店長承認なし）
            'store_manager_ids' => $storeManagersAssigned, // この注文の店舗店長（STORE_MANAGER_APPROVALあり）

            // 常に通知するユーザー（権限による）
            'unconditional_user_ids' => $unconditionalUserIds,

            // 表示用情報
            'destination_store_name' => collect($destination_store_name)->filter()->unique()->values()->all(),
            'destination_store_cd' => collect($destination_store_cd)->filter()->unique()->values()->all(),
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function add_to_download_cart(OrderRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_CREATED, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function delete_download_cart(OrderRequest $requests, $download_cart_id, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function delete_download_cart_by_products(OrderRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function clear_download_cart(OrderRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function get_download_cart(OrderRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    public function rejected_confirmed(OrderRequest $requests, string $order_id, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }
        // --- MARK PREVIOUS NOTIFICATIONS AS READ ---
        try {
            if (current_user() && current_user()->id) {
                $uid = current_user()->id;
                // Find notifications by form/order ID that the current user has access to
                $notificationIds = TenantNotification::where(function ($q) use ($uid) {
                    $q->where('user_id', $uid)->orWhereNull('user_id');
                })
                    ->where(function ($q) use ($order_id) {
                        $q->where('meta->order_no', (string) $order_id)
                            ->orWhere('meta->order_id', (string) $order_id);
                    })
                    ->pluck('id')
                    ->toArray();

                if (! empty($notificationIds)) {
                    $this->tnMarkRead($notificationIds, $uid);
                }
            }
        } catch (Exception $e) {
            // Not crucial enough to break the transaction
            if (config('app.debug')) {
                log_message('Failed to mark notifications as read', [$e->getMessage()]);
            }
        }

        return $this->send_api(Response::HTTP_CREATED, $data);
    }
}
