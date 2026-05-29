<?php

namespace App\Http\Converters\Tenant\Back\Json;

use App\Enums\NotiType;
use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\DynamicFormInput;
use App\Http\Interfaces\Tenant\Back\Json\DynamicFormInterface;
use App\Http\Jobs\TenantNotificationJob;
use App\Http\Jobs\TenantSendMailJob;
use App\Http\Jobs\TenantTeamsNotifyJob;
use App\Http\Jobs\TenantZoomNotifyJob;
use App\Http\Requests\Tenant\Back\Json\DynamicFormRequest;
use App\Http\Services\Tenant\Back\Json\DynamicFormService;
use App\Http\Traits\SecureToken;
use App\Http\Traits\TenantNotificationTrait;
use App\Http\Traits\UtalityTraits;
use App\Mail\InfoMail;
use App\Models\Tenant\Back\DynamicFormHasApprove;
use App\Models\Tenant\Back\DynamicFormMain;
use App\Models\Tenant\Back\DynamicFormMainStatus;
use App\Models\Tenant\Back\NotificationPattern;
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

/**
 * DynamicFormConverter
 *
 * Adapts service/repository results into standardized JSON API responses
 * for Dynamic Form endpoints, following the same conventions as CategoryConverter.
 */
class DynamicFormConverter implements DynamicFormInterface
{
    use SecureToken;
    use TenantNotificationTrait;
    use UtalityTraits;

    private DynamicFormRequest $requests;

    private DynamicFormService $dynamicFormService;

    private $permUsersAll = [];

    /**
     * Constructor for the DynamicFormConverter.
     *
     * @param  DynamicFormRequest  $requests  The request instance for dynamic form operations.
     */
    public function __construct(DynamicFormRequest $requests, DynamicFormService $dynamicFormService)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->dynamicFormService = $dynamicFormService;
        $this->requests = $requests;
        // all: 全サプライヤからキーを取得
        $allSupplierKeys = collect($this->getAllSuppliers())->pluck('supplier_key')->filter()->values()->all();
        $this->permUsersAll = $this->getAllUserIdsByPermission($allSupplierKeys)->values()->all();
    }

    /**
     * {@inheritdoc}
     */
    public function index(DynamicFormRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function store(DynamicFormRequest $requests, $data)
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
    public function show(DynamicFormRequest $requests, string $id, $data)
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
    public function update(DynamicFormRequest $requests, string $id, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        // Keeping parity with your CategoryConverter (201 on update)
        return $this->send_api(Response::HTTP_CREATED, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function destroy(DynamicFormRequest $requests, string $id, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        // If you prefer 204 No Content (matches your controller), uncomment:
        // return response()->noContent();

        // Parity with your sample (201 on destroy):
        return $this->send_api(Response::HTTP_CREATED, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function duplicate(DynamicFormRequest $requests, string $id, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        // New resource created
        return $this->send_api(Response::HTTP_CREATED, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function publish(DynamicFormRequest $requests, string $id, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        // State change acknowledged
        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function unpublish(DynamicFormRequest $requests, string $id, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        // State change acknowledged
        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function fragment(DynamicFormRequest $requests, $id, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return response($data, 200)->header('Content-Type', 'text/html; charset=UTF-8');
    }

    /**
     * {@inheritdoc}
     */
    public function form_store(DynamicFormRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        $userType = $this->dynamicFormService->getUserPriorityRole();
        $form_data = DynamicFormMain::with(['workflow.steps', 'workflow.productMainCategories'])
            ->where('dynamic_form_main_id', '=', $data->dynamic_form_main_id)
            ->first();

        if ($form_data && $form_data->workflow) {
            $workflow = $form_data->workflow->toArray();
            $steps = $this->sortedSteps($workflow);
            $firstStep = $steps[0] ?? null;

            if ($firstStep) {
                $input = new DynamicFormInput;
                $input->process_type = 'approval';
                $input->workflow_steps_id = $firstStep['id'];
                $input->status_name = $firstStep['step_field_value_approve'] ?? '';

                // If it's a store staff, they effectively "confirm" the first step by submitting
                if ($userType === 'store_manager') {
                    $input->store_manager_confirmed = true;
                }

                if ($userType == 'unknown') {
                    $input->status_name = '';
                }

                $serviceData = $this->dynamicFormService->approve_reject($input, $data->dynamic_form_main_id);
                $requests->user_type = $userType;
                $converter = $this->approve_reject($requests, $serviceData);

                if ($converter) {
                    return $this->send_api(Response::HTTP_CREATED, $converter);
                }
            }
        }

        return $this->send_api(Response::HTTP_CREATED, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function form_update(DynamicFormRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }
        $user_ids = $this->getAllStoreUserIdsByStore();
        if (TenantContext::get(TenantContextKey::NOTI_AUTH_TOGGLE->value)) {
            // Flatten all arrays → unique → reindex
            $currentUserId = current_user()->id;

            $uniqueUserIds = collect($user_ids)
                ->pluck('user_ids')
                ->flatten()
                ->merge($this->permUsersAll)
                ->unique()
                ->reject(fn ($id) => $id == $currentUserId) // ← REMOVE current user
                ->values()
                ->toArray();

            TenantNotificationJob::dispatch(
                tenant: current_tenant(),
                message: '販促物依頼書更新されました。',
                orderNo: $data->create_order_no,
                type: NotiType::SUCCESS,
                userId: $uniqueUserIds,
                extra: [],
            );
        }

        return $this->send_api(Response::HTTP_CREATED, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function form_index(DynamicFormRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function form_show(DynamicFormRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        // log_message($this->send_api(Response::HTTP_OK, $data));
        return $this->send_api(Response::HTTP_OK, $data);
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

        log_message('STORE_USER_IDS_BY_STORE:', $results);

        return $results;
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

        log_message('STORE_USER_IDS_FLAT:', $flat);

        return $flat;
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

        return $results;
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
     * {@inheritdoc}
     */
    public function approve_reject(DynamicFormRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        $product_main_category_id = $data['form']['product_main_category_id'] ?? 0;
        // Default notification vars to avoid "undefined variable" in edge paths
        $noti_key = '';
        $user_ids = [];
        log_message('Dynamic Approval Input:', $requests->all());
        try {
            $process_type = $requests->process_type; // null
            $user_type = $requests->user_type; // null

            if ($process_type == 'delivery') {
                $user_type = null;
            }
            if ($process_type == 'approval') {
                $process_type = null;
            }
            $dynamic_form_main_id = $data['dynamic_form_main_id'];
            $form_main = DynamicFormMain::with(['status', 'workflow.steps'])->findOrFail($dynamic_form_main_id);
            $workflow = $form_main->workflow->toArray();
            $steps = $this->sortedSteps($workflow);
            // ------------------------------------------------------------
            // B) Resolve workflow pointers (previous/current/next)
            // ------------------------------------------------------------
            $currentId = $this->getLatestApprovedWorkflowStepId($dynamic_form_main_id);
            // $data = DynamicFormHasApprove::where('dynamic_form_main_dynamic_form_main_id', $dynamic_form_main_id)->get();
            $first_time =
              DynamicFormHasApprove::where('dynamic_form_main_dynamic_form_main_id', $dynamic_form_main_id)->count() === 1;
            // dd($first_time);
            [$currentStep, $nextStep] = $this->resolveStepPointersById($steps, $currentId, $first_time);
            $tmp_next = $nextStep;
            log_message('Dynamic Approval Pointer: Next', $tmp_next);
            if ($first_time) {
                // $nextStep = $currentStep;
                DynamicFormHasApprove::where('dynamic_form_main_dynamic_form_main_id', $dynamic_form_main_id)->update([
                    'status_name' => '発注',
                ]);
            }
            // $nextStep = $currentStep; // Removed: Logic moved to notification target determination below

            $latestRecord = DynamicFormHasApprove::where('dynamic_form_main_dynamic_form_main_id', $dynamic_form_main_id)
                ->where('del_flag', DynamicFormHasApprove::STATUS_ACTIVE)
                ->orderByDesc('dynamic_form_approve_id')
                ->first();

            // 現在の操作で送られてきたステータス名
            $latest_status_name = filled($requests->status_name) ? $requests->status_name : $latestRecord->status_name ?? null;

            // マルチバイト対応：trim だけして、そのまま比較（日本語は大文字小文字を気にしないのでOK）
            $sameLabel = function (?string $a, ?string $b): bool {
                if ($a === null || $b === null) {
                    return false;
                }

                $normalize = function ($str) {
                    return mb_convert_kana(trim($str), 's');
                };

                return $normalize($a) === $normalize($b);
            };

            // -------------------------------
            // 今回操作しているステップは、常に現在のポインタ（$currentStep）を使う
            // -------------------------------
            $actingStep = $currentStep;
            // actingStep の「次のステップ」を探す
            $nextForActing = null;
            if (! $first_time) {
                foreach ($steps as $idx => $s) {
                    if ((int) ($s['id'] ?? 0) === (int) ($actingStep['id'] ?? 0)) {
                        $nextForActing = $steps[$idx + 1] ?? null;
                        break;
                    }
                }
            } else {
                $nextForActing = $steps[0];
            }
            $isLastStep = ($nextForActing === null);
            $noti_type = NotiType::SUCCESS;

            // 承認時: 次ステップの blank / any_approved を優先し、なければ actingStep の値を使う
            $no_product_approve_yet = $nextForActing['order_status_blank_id'] ?? $actingStep['order_status_blank_id'] ?? 0;
            // (Removed forced stay on current step status for first_time to allow transition)

            $any_product_approve = $nextForActing['order_status_any_approved_id'] ?? $actingStep['order_status_any_approved_id'] ?? 0;
            // 却下時: actingStep 自身の all_rejected を優先
            $all_reject = $actingStep['order_status_all_rejected_id'] ?? 0;

            $approveLabel = $actingStep['step_field_value_approve'] ?? null;
            $rejectLabel = $actingStep['step_field_value_reject'] ?? null;

            $isApprove = $sameLabel($latest_status_name, $approveLabel);
            if ($first_time) {
                $isApprove = true;
            }
            $isReject = $sameLabel($latest_status_name, $rejectLabel);
            // Notification target step determination:
            // - If approving and not the first time, target the step FOLLOWING the acting one.
            // - Otherwise (first time or rejection groundwork), target the acting step itself.
            $notiNextStep = $isApprove ? ($nextForActing ?? $actingStep) : $actingStep;
            DB::beginTransaction();
            // デフォルト
            $nextStatusId = null;
            $updateMain = [];
            if ($isApprove) {
                log_message('Dynamic Approval Action: Approve', $latestRecord);
                // 承認時:
                // - まだ次のステップがある場合: 次ステップの「blank」ステータスへ
                // - 最終ステップの場合: 自ステップの「any_approved」ステータスへ
                if ($nextForActing !== null) {
                    $nextStatusId = $no_product_approve_yet;
                } else {
                    $nextStatusId = $any_product_approve;
                }
                // delivery プロセスでは常に any_approved を優先
                if (! empty($process_type) && $process_type == 'delivery') {
                    $nextStatusId = $any_product_approve;
                    $updateMain['deliver_confirmed'] = true;
                }

                // Set confirmation flags based on the acting step's permission
                if (! $first_time) {
                    $perm = $actingStep['permission_type'] ?? null;
                    if ($perm === 'hq_manager') {
                        $updateMain['hq_confirmed'] = true;
                    }
                    if ($perm === 'supplier') {
                        $updateMain['supplier_confirmed'] = true;
                    }
                    if ($perm === 'store_manager') {
                        $updateMain['store_manager_confirmed'] = true;
                    }
                }

                if (! empty($updateMain)) {
                    $form_main->update($updateMain);
                }
                if (! $first_time) {
                    // Update the approval records with the NEXT step ID
                    DynamicFormHasApprove::where('dynamic_form_main_dynamic_form_main_id', $dynamic_form_main_id)
                        ->where('del_flag', DynamicFormHasApprove::STATUS_ACTIVE)
                        ->update(['workflow_steps_id' => $nextStep['id'] ?? null]);
                }

            } elseif ($isReject) {
                log_message('Dynamic Approval Action: Reject', $latestRecord);
                $form_main->update(['rejected' => true]);
                $noti_type = NotiType::WARNING;
                // use this acting step's "all rejected" status
                $nextStatusId = $all_reject;
                if ($latestRecord && $latestRecord->user_id == current_user()->id) {
                    $latestRecord->update([
                        'rejected' => true,
                        'workflow_steps_id' => $actingStep['id'] ?? null, // Stay on acting step for rejection
                    ]);
                } else {
                    DynamicFormHasApprove::where('dynamic_form_main_dynamic_form_main_id', $dynamic_form_main_id)
                        ->where('del_flag', DynamicFormHasApprove::STATUS_ACTIVE)
                        ->where('user_id', current_user()->id)
                        ->orderByDesc('dynamic_form_approve_id')
                        ->update([
                            'rejected' => true,
                            'workflow_steps_id' => $actingStep['id'] ?? null,
                        ]);
                }
            } else {
                $nextStatusId = $no_product_approve_yet;
            }
            log_message('Dynamic Approval Metadata: ', [
                'actingStep_id' => $actingStep['id'] ?? null,
                'actingStep_permission' => $actingStep['permission_type'] ?? null,
                'nextForActing_id' => $nextForActing['id'] ?? null,
                'isLastStep' => $isLastStep,
                'noti_key_initial' => $noti_key,
                'user_ids_initial' => $user_ids,
                'latest_status_name' => $latest_status_name,
                'isApprove' => $isApprove,
                'isReject' => $isReject,
            ]);

            log_message('Dynamic Approval Final State: ', [
                'nextStatusId' => ! empty($nextStatusId) ? $nextStatusId : null,
                // 'previousStep_id' => $previousStep['id'] ?? null,
                'currentStep_id' => $currentStep['id'] ?? null,
                'nextStep_id' => $nextStep['id'] ?? null,
                'currentId_ptr' => $currentId,
                'first_time' => $first_time,
                'process_type' => $process_type,
            ]);

            DynamicFormMainStatus::where('dynamic_form_main_dynamic_form_main_id', $dynamic_form_main_id)->update([
                'del_flag' => true,
                'updated_at' => now(), // keep timestamps accurate
            ]);
            DynamicFormMainStatus::create([
                'dynamic_form_main_dynamic_form_main_id' => $dynamic_form_main_id,
                'status_status_id' => $nextStatusId,
                'user_id' => current_user()->id,
                'del_flag' => false,
            ]);

            DB::commit();

            $noti = $this->makeEmptyPatternPayload($data);
            $first_time =
              DynamicFormHasApprove::where('dynamic_form_main_dynamic_form_main_id', $dynamic_form_main_id)->count() === 1;
            if ($first_time) {
                $noti_key = 'order_placed';
            }
            $allUsers = [];
            if ($product_main_category_id > 0) {
                $allUsers = DB::table('user_has_product_main_categories')
                    ->where('product_main_category_id', '=', $product_main_category_id)
                    ->pluck('user_id')
                    ->toArray();
            }

            $supplier = $data['supplier'] ?? null;
            $supplierIds = [];
            if (! empty($supplier)) {
                $supplier_id = $supplier->supplier_id;
                $user_ids = User::where('supplier_supplier_id', $supplier_id)->pluck('id')->toArray();

                $supplierIds = array_values(
                    array_filter(
                        $user_ids,
                        fn ($userId) => any_user_has_permission(
                            User::class,
                            $userId,
                            [\App\Enums\Permission::PROMO_SUPPLIER_APPROVAL->value],
                            false, // ANY
                        ),
                    ),
                );
            }

            $HQuserIds = array_values(
                array_filter(
                    $allUsers,
                    fn ($userId) => any_user_has_permission(
                        User::class,
                        $userId,
                        [\App\Enums\Permission::PROMO_HEADQUARTER_APPROVAL->value],
                        false, // ANY
                    ),
                ),
            );
            $storeManagerPermission = [\App\Enums\Permission::PROMO_STORE_MANAGER_APPROVAL->value];

            // 全店舗ユーザーの中で、STORE_MANAGER_APPROVAL を持つユーザー = 店長
            $storeManagersAll = array_values(
                array_filter($allUsers, function ($userId) use ($storeManagerPermission) {
                    return any_user_has_permission(User::class, $userId, $storeManagerPermission, false);
                }),
            );
            $user_ids = [];
            $currPerm = $currentStep['permission_type'] ?? null;
            $currType = $currentStep['step_type'] ?? null;
            $store_staff_ids = isset($data['user']['id']) ? [$data['user']['id']] : [];

            if (! $first_time) {
                if ($isApprove) {
                    switch ($currentStep['permission_type'] ?? null) {
                        case 'supplier':
                            $noti_key = 'supplier_approved';
                            switch ($notiNextStep['permission_type'] ?? null) {
                                case 'supplier':
                                    $user_ids = $supplierIds;
                                    break;
                                case 'hq_manager':
                                    $user_ids = $HQuserIds;
                                    break;
                                case 'store_manager':
                                    $user_ids = $storeManagersAll;
                                    break;
                            }
                            break;
                        case 'hq_manager':
                            $noti_key = 'hq_approved';
                            switch ($notiNextStep['permission_type'] ?? null) {
                                case 'supplier':
                                    $user_ids = $supplierIds;
                                    break;
                                case 'hq_manager':
                                    $user_ids = $HQuserIds;
                                    break;
                                case 'store_manager':
                                    $user_ids = $storeManagersAll;
                                    break;
                            }
                            break;
                        case 'store_manager':
                            $noti_key = 'store_manager_approved';
                            switch ($notiNextStep['permission_type'] ?? null) {
                                case 'supplier':
                                    $user_ids = $supplierIds;
                                    break;
                                case 'hq_manager':
                                    $user_ids = $HQuserIds;
                                    break;
                                case 'store_manager':
                                    $user_ids = $storeManagersAll;
                                    break;
                            }
                            break;
                    }
                }
                if ($isReject) {
                    switch ($currentStep['permission_type'] ?? null) {
                        case 'supplier':
                            $noti_key = 'supplier_rejected';
                            switch ($notiNextStep['permission_type'] ?? null) {
                                case 'supplier':
                                    $user_ids = $supplierIds;
                                    break;
                                case 'hq_manager':
                                    $user_ids = $HQuserIds;
                                    break;
                                case 'store_manager':
                                    $user_ids = $storeManagersAll;
                                    break;
                            }
                            break;
                        case 'hq_manager':
                            $noti_key = 'hq_rejected';
                            switch ($notiNextStep['permission_type'] ?? null) {
                                case 'supplier':
                                    $user_ids = $supplierIds;
                                    break;
                                case 'hq_manager':
                                    $user_ids = $HQuserIds;
                                    break;
                                case 'store_manager':
                                    $user_ids = $storeManagersAll;
                                    break;
                            }
                            break;
                        case 'store_manager':
                            $noti_key = 'store_manager_rejected';
                            switch ($notiNextStep['permission_type'] ?? null) {
                                case 'supplier':
                                    $user_ids = $supplierIds;
                                    break;
                                case 'hq_manager':
                                    $user_ids = $HQuserIds;
                                    break;
                                case 'store_manager':
                                    $user_ids = $storeManagersAll;
                                    break;
                            }
                            break;
                    }
                }
            } else {
                if (($notiNextStep['permission_type'] ?? null) == 'hq_manager') {
                    $user_ids = $HQuserIds;
                    $noti_key = 'order_placed';
                }
                if (($notiNextStep['permission_type'] ?? null) == 'store_manager') {
                    $user_ids = $storeManagersAll;
                    $noti_key = 'order_placed';
                }
                if (($notiNextStep['permission_type'] ?? null) == 'supplier') {
                    $user_ids = $supplierIds;
                    $noti_key = 'order_placed';
                }
                if (($notiNextStep['step_type'] ?? null) == 'delivery' && ($notiNextStep['permission_type'] ?? null) == 'supplier') {
                    $user_ids = $supplierIds;
                    $noti_key = 'order_placed';
                }
                if (($notiNextStep['step_type'] ?? null) == 'delivery' && ($notiNextStep['permission_type'] ?? null) == 'hq_manager') {
                    $user_ids = $HQuserIds;
                    $noti_key = 'order_placed';
                }
                if (($notiNextStep['step_type'] ?? null) == 'delivery' && ($notiNextStep['permission_type'] ?? null) == 'store_manager') {
                    $user_ids = $storeManagersAll;
                    $noti_key = 'order_placed';
                }
            }
            if ($isApprove && $isLastStep) {
                $user_ids = [$form_main->user_id];
            }
            $user_ids = $isReject && isset($data['user']['id']) ? [$data['user']['id']] : $user_ids;
            if (! empty($process_type) && $process_type == 'delivery') {
                $user_ids = isset($data['user']['id']) ? [$data['user']['id']] : $user_ids;
                if ($isApprove) {
                    $noti_key = 'shipped';
                }
                if ($isReject) {
                    $noti_key = 'shipped_rejected';
                }
            }
            log_message('Approve Reject Notification', [
                'kind_enabled' => $this->isKindEnabled($noti['kinds'], $noti_key),
                'message' => $this->getKindMessage($noti['kinds'], $noti_key),
                'noti_key' => $noti_key,
                'to_send' => $user_ids,
                'noti_pattern' => $noti,
                'noti_kinds' => $noti['kinds'],
                'nextStep' => $nextStep,
                // 'previousStep' => $previousStep,
                'data' => $data,
            ]);

            if ($this->isKindEnabled($noti['kinds'], $noti_key)) {
                if (TenantContext::get(TenantContextKey::NOTI_AUTH_TOGGLE->value)) {
                    foreach ($user_ids as $user_id) {
                        TenantNotificationJob::dispatch(
                            tenant: current_tenant(),
                            message: $this->getKindMessage($noti['kinds'], $noti_key),
                            orderNo: $data['create_order_no'],
                            type: $noti_type,
                            userId: $user_id,
                            extra: [
                                'meta' => [
                                    'key' => 'hansoku_butsu_irai',
                                    'link' => route('tenant.order_request.index', ['tenant' => current_tenant()]),
                                    'type' => 'clickable',
                                    'who_sent_this_noti' => current_user()->user_name,
                                    'noti_kinds' => $noti['kinds'],
                                    'noti_key' => $noti_key,
                                    'form_no' => $data['create_order_no'],
                                    'form_id' => $data['dynamic_form_main_id'],
                                ],
                            ],
                        );
                    }
                }
            }
            $apis = $this->getUserAPI($user_ids); // returns list of arrays (one per user)
            foreach ($apis as $api) {
                $uid = (int) (is_array($api) ? $api['user_id'] ?? 0 : $api->user_id ?? 0);
                if ($uid <= 0) {
                    continue;
                }
                if ($this->isKindEnabled($noti['kinds'], $noti_key)) {
                    $toEmail = trim((string) ($api['email'] ?? ''));
                    if ($toEmail !== '' && TenantContext::get(TenantContextKey::EMAIL_AUTH_TOGGLE->value)) {
                        $info = [
                            'system_name' => env('APP_NAME', 'お店みーるfor発注'),
                            'message' => $this->getKindMessage($noti['kinds'], $noti_key),
                            'datetime' => now()->format('Y-m-d H:i:s'),
                            'order_id' => (string) $data['create_order_no'],
                            'login_url' => route('tenant.users.login', ['tenant' => current_tenant()]),
                        ];
                        $subject = "{$data['create_order_no']} ".$this->getKindMessage($noti['kinds'], $noti_key);
                        $content = '以下の内容をご確認ください。';
                        // Build mailable (uses the compact info template)
                        $mailable = new InfoMail(
                            tenant: current_tenant(), // your Tenant/BaseTenant model helper
                            subject: $subject,
                            content: $content,
                            sender: null,
                            meta_data: ['info' => $info],
                            attachment: [],
                            buttons: [], // not needed; compact template uses login_url as button
                        );

                        // Queue the send just like your other jobs
                        TenantSendMailJob::dispatch(
                            tenant: current_tenant(), // slug/key
                            to: $toEmail, // a single email per user; or pass an array to batch
                            mailable: $mailable,
                            cc: [],
                            bcc: [],
                            replyTo: null,
                            locale: 'ja',
                            mailer: null,
                        );
                    }

                    $zoomUrl = trim((string) ($api['zooms_webhook_url'] ?? ''));
                    $zoomToken = trim((string) ($api['zooms_token_code'] ?? ''));
                    $teams_channel_id = trim((string) ($api['teams_channel_id'] ?? ''));
                    $teams_guid = trim((string) ($api['teams_guid'] ?? ''));

                    // Skip users with no Zoom config at all

                    if (($zoomUrl !== '' || $zoomToken !== '') && TenantContext::get(TenantContextKey::ZOOM_AUTH_TOGGLE->value)) {
                        TenantZoomNotifyJob::dispatch(
                            tenant: current_tenant(),
                            format: 'fields',
                            title: $data['create_order_no'].' '.($this->getKindMessage($noti['kinds'], $noti_key) ?? ''),
                            message: $this->getKindMessage($noti['kinds'], $noti_key),
                            fields: [
                                '注文ID' => $data['create_order_no'],
                                // '発注店舗' => implode(', ', $destination_store_name),
                                // '発注店番' => implode(', ', $destination_store_cd),
                                // '本部承認期限' => $data->final_approval_date,
                                // '業者承認期限' => $data->data_register_end_date,
                                'ログインページURL' => route('tenant.users.login', ['tenant' => current_tenant()]),
                            ],
                            emoji: '',
                            tenantName: current_tenant(),
                            zoomToken: $zoomToken ?? null,
                            zoomUrl: $zoomUrl ?? null,
                        );
                    }

                    if (
                        ($teams_channel_id !== '' || $teams_guid !== '') &&
                        TenantContext::get(TenantContextKey::TEAMS_AUTH_TOGGLE->value)
                    ) {
                        $url = route('tenant.order_request.index', ['tenant' => current_tenant()]);
                        TenantTeamsNotifyJob::dispatch(
                            tenant: current_tenant(),
                            title: $data['create_order_no'],
                            lines: [$data['create_order_no'].' '.($this->getKindMessage($noti['kinds'], $noti_key) ?? '')],
                            email: '',
                            uuid: 'USER-UUID-FOR-TEAMS',

                            actions: [
                                ['type' => 'Action.OpenUrl', 'title' => env('APP_NAME', 'Laravel').'へログイン', 'url' => $url],
                            ],
                        );
                    }
                }
            }

            // --- MARK PREVIOUS NOTIFICATIONS AS READ ---
            try {
                if (current_user() && current_user()->id) {
                    $uid = current_user()->id;
                    // Find notifications by form/order ID that the current user has access to
                    $notificationIds = TenantNotification::where(function ($q) use ($uid) {
                        $q->where('user_id', $uid)->orWhereNull('user_id');
                    })
                        ->where(function ($q) use ($dynamic_form_main_id) {
                            $q->where('meta->form_id', (string) $dynamic_form_main_id)
                                ->orWhere('meta->form_no', (string) $dynamic_form_main_id);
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

            return $this->send_api(Response::HTTP_OK, $data);
        } catch (Exception $ex) {
            DB::rollBack();

            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $ex);
        }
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
     * Get the message boolean for a specific kind.
     *
     * @return string|null
     */
    public function isKindEnabled(array $patternKinds, string $key): bool
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return (bool) ($patternKinds[$key]['enabled'] ?? false);
    }

    private function sortedSteps(array $workflowArray): array
    {
        $steps = $workflowArray['steps'] ?? [];
        usort($steps, fn ($a, $b) => (int) ($a['position'] ?? 0) <=> (int) ($b['position'] ?? 0));

        return $steps;
    }

    /**
     * Make a consistent empty/default payload when user has no linked pattern.
     *
     * @param  int  $userId
     * @return array<string, mixed>
     */
    private function makeEmptyPatternPayload($order_data): array
    {
        $data = $order_data['main_category']['workflow']->notification_pattern->notificationPattern;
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
            usort($matchedByUser, fn ($a, $b) => ($a['position'] ?? 0) <=> ($b['position'] ?? 0));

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
                usort($matchedByProcess, fn ($a, $b) => ($a['position'] ?? 0) <=> ($b['position'] ?? 0));

                return [$matchedByProcess[0]]; // ← same return type
            }
        }

        // -------------------------------------------------------
        // 3) NOTHING FOUND
        // -------------------------------------------------------
        return $steps[0];
    }

    /**
     * Get the message text for a specific kind.
     */
    public function getKindMessage(array $patternKinds, string $key): ?string
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $patternKinds[$key]['message'] ?? null;
    }

    public function rejected_confirmed(DynamicFormRequest $requests, string $order_id, $data)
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
                        $q->where('meta->form_id', (string) $order_id)
                            ->orWhere('meta->form_no', (string) $order_id);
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

    private function getLatestApprovedWorkflowStepId(int $main_form_id): ?int
    {
        $latestStep = DynamicFormHasApprove::where('dynamic_form_main_dynamic_form_main_id', $main_form_id)
            ->where('del_flag', DynamicFormHasApprove::STATUS_ACTIVE)
            ->orderByDesc('dynamic_form_approve_id')
            ->first();

        return $latestStep?->workflow_steps_id ? (int) $latestStep->workflow_steps_id : null;
    }

    /**
     * Resolve previous/current/next by comparing step['id'] with $currentId
     */
    private function resolveStepPointersById(array $steps, ?int $currentId, bool $isFirstTime = true): array
    {
        // Always sort by workflow order (position), not by raw array order / random id ordering
        usort($steps, function ($a, $b) {
            $pa = (int) ($a['position'] ?? PHP_INT_MAX);
            $pb = (int) ($b['position'] ?? PHP_INT_MAX);

            if ($pa !== $pb) {
                return $pa <=> $pb;
            }

            // fallback: id
            return (int) ($a['id'] ?? 0) <=> (int) ($b['id'] ?? 0);
        });

        $currentStep = null;
        $nextStep = null;
        if ($currentId == null and $isFirstTime) {
            $currentStep = $steps[0] ?? null;
            $nextStep = $steps[1] ?? null;

            return [$currentStep, $nextStep];
        }
        // If currentId missing -> treat first as current
        if ($currentId === null) {
            if (! $isFirstTime && count($steps) > 0) {
                $lastStep = $steps[count($steps) - 1];

                return [$lastStep, null];
            }
            $currentStep = $steps[0] ?? null;
            $nextStep = $steps[1] ?? null;

            return [$currentStep, $nextStep];
        }

        // Find current index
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
            $nextStep = $steps[1] ?? null;

            return [$currentStep, $nextStep];
        }

        $currentStep = $steps[$idx];
        $nextStep = $steps[$idx + 1] ?? null;

        return [$currentStep, $nextStep];
    }
}
