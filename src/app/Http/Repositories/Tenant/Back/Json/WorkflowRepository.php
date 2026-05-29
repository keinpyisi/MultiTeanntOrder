<?php

namespace App\Http\Repositories\Tenant\Back\Json;

use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\WorkflowInput;
use App\Http\Traits\TracksActivityTrait;
use App\Models\Tenant\Back\Workflow;
use App\Models\Tenant\Back\WorkflowNotificationPattern;
use App\Models\Tenant\Back\WorkflowStep;
use App\Models\Tenant\Back\WorkflowStepProductRule;
use App\Support\PerformanceProfiler;
use App\Support\ProductMainCategoryCache;
use App\Support\WorkflowCache;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Class TaxRepository
 *
 * Handles CRUD operations and bulk imports for tax settings.
 */
class WorkflowRepository
{
    use TracksActivityTrait;

    /**
     * List workflows with optional filters.
     *
     * @param  WorkflowInput  $filters
     */
    public function index(WorkflowInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        $cacheKey = 'index:'.md5(json_encode(get_object_vars($inputs)));

        return WorkflowCache::remember($cacheKey, function () use ($inputs) {
            try {
                // ---- Filters ----
                $keyword = trim((string) ($inputs->search ?? ($inputs->keyword ?? '')));
                $sortField = $inputs->sort_by ?? 'updated_at';
                $sortOrder = strtolower($inputs->sort_order ?? 'desc');
                $sortOrder = $sortOrder === 'asc' ? 'asc' : 'desc';
                $page = (int) ($inputs->page ?? 1);

                // per-page resolving (same logic as Category index)
                $defaultPerPage = TenantContext::get(TenantContextKey::SETTINGS->value)['per_page'] ?? 10;
                $perPageRaw = $inputs->per_page ?? $defaultPerPage;
                $perPage = filter_var($perPageRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;

                // ---- Base query ----
                $query = Workflow::query()
                    ->with(['steps.approveRules', 'steps.rejectRules', 'notification_pattern.notificationPattern'])
                    ->select(['id', 'name', 'description', 'initial_status_id', 'created_at', 'updated_at', 'workflows_type']);

                // ---- Search ----
                if ($keyword !== '') {
                    $query->where(function ($q) use ($keyword) {
                        $q->where('name', 'LIKE', "%{$keyword}%")->orWhere('description', 'LIKE', "%{$keyword}%");
                    });
                }

                // ---- workflows_type filter (ex: only 'teiban_shouhin') ----
                if (! empty($inputs->workflows_type)) {
                    $query->where('workflows_type', $inputs->workflows_type);
                }

                // ---- Sorting ----
                $allowedSortFields = ['name', 'initial_status_id', 'updated_at'];
                if (in_array($sortField, $allowedSortFields, true)) {
                    $query->orderBy($sortField, $sortOrder);
                } else {
                    // fallback
                    $query->orderBy('updated_at', 'desc');
                }

                // ---- Pagination ----
                if ($perPage && $perPage !== 'all') {
                    $results = $query->paginate((int) $perPage);

                    // Convert each Workflow model into an array payload
                    $results->getCollection()->transform(function (Workflow $wf) {
                        return $this->buildPayload($wf);
                    });

                    return $results;
                }

                // ---- No pagination → return collection ----
                $collection = $query->get();

                return $collection->map(function (Workflow $wf) {
                    return $this->buildPayload($wf);
                });
            } catch (Exception $ex) {
                return $ex;
            }
        });
    }

    /**
     * Create a new workflow with steps and rules.
     *
     * @return array Workflow payload (with nested steps)
     *
     * @throws Throwable
     */
    public function store(WorkflowInput $input): array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        DB::beginTransaction();

        try {
            $now = Carbon::now();

            // ★ 追加: 最初のステップの order_status_blank_id を initial_status_id として使う
            $initialStatusId = $this->resolveInitialStatusIdFromSteps($input->steps ?? []);

            $workflow = Workflow::create([
                'name' => $input->name,
                'description' => $input->description,
                'workflows_type' => $input->workflows_type,
                // ★ ここで input->initial_status_id ではなく、steps から解決した値を使う
                'initial_status_id' => $initialStatusId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            if (! empty($input->notification_pattern_id)) {
                WorkflowNotificationPattern::create([
                    'workflow_id' => $workflow->id,
                    'notification_pattern_id' => $input->notification_pattern_id,
                ]);
            }

            $this->syncSteps($workflow, $input->steps ?? []);

            DB::commit();
            $this->addRecentActivity('ワークフローを登録しました', [], null, $workflow);

            $workflow->load(['steps.approveRules', 'steps.rejectRules']);
            ProductMainCategoryCache::bump();
            WorkflowCache::bump();

            return $this->buildPayload($workflow);
        } catch (Throwable $e) {
            DB::rollBack();
            log_message('Workflow store failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    /**
     * Show a single workflow with steps+rules.
     */
    public function show(string $id): array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        /** @var Workflow $workflow */
        $workflow = Workflow::with([
            'steps.approveRules',
            'steps.rejectRules',
            'notification_pattern.notificationPattern',
        ])->findOrFail($id);

        return $this->buildPayload($workflow);
    }

    /**
     * Update an existing workflow (name/description/initial_status_id + all steps).
     *
     * Strategy:
     *  - Update workflow main fields
     *  - Delete existing steps+rules
     *  - Recreate from $input->steps
     *
     * @throws Throwable
     */
    public function update(WorkflowInput $input, string $id): array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        DB::beginTransaction();

        try {
            /** @var Workflow $workflow */
            $workflow = Workflow::with(['steps.productRules'])->findOrFail($id);

            // ★ 追加: steps から initial_status_id を解決
            $resolvedInitialStatusId = $this->resolveInitialStatusIdFromSteps($input->steps ?? []);

            $workflow->update([
                'name' => $input->name ?? $workflow->name,
                'description' => $input->description ?? $workflow->description,
                'workflows_type' => $input->workflows_type ?? $workflow->workflows_type,
                // ★ input->initial_status_id ではなく、steps から解決した値を優先
                //    もし steps 側に値が無ければ、既存の initial_status_id を維持
                'initial_status_id' => $resolvedInitialStatusId ?? $workflow->initial_status_id,
            ]);
            if (! empty($input->notification_pattern_id)) {
                WorkflowNotificationPattern::updateOrCreate(
                    // 条件: 「この workflow のレコード」
                    ['workflow_id' => $workflow->id],
                    // 値: 常に最新の notification_pattern_id をセット
                    ['notification_pattern_id' => $input->notification_pattern_id],
                );
            }

            // Replace steps+rules with new definitions from DTO
            $this->syncSteps($workflow, $input->steps ?? []);

            DB::commit();
            $this->addRecentActivity('ワークフローを更新しました', [], null, $workflow);

            $workflow->load(['steps.approveRules', 'steps.rejectRules']);
            ProductMainCategoryCache::bump();
            WorkflowCache::bump();
            Workflow::forgetApprovalNotipatternCacheForWorkflow((int) $workflow->id);

            return $this->buildPayload($workflow);
        } catch (Throwable $e) {
            DB::rollBack();
            log_message('Workflow update failed', [
                'id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    /**
     * Delete a workflow (and its steps + rules).
     *
     * @throws Throwable
     */
    public function destroy(string $id): bool
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        DB::beginTransaction();

        try {
            /** @var Workflow $workflow */
            $workflow = Workflow::with('steps.productRules')->findOrFail($id);

            // If you don't have ON DELETE CASCADE, delete children manually:
            foreach ($workflow->steps as $step) {
                $step->productRules()->delete();
            }
            $workflow->steps()->delete();

            $workflowId = (int) $workflow->id;
            $deleted = (bool) $workflow->delete();

            DB::commit();
            ProductMainCategoryCache::bump();
            WorkflowCache::bump();
            Workflow::forgetApprovalNotipatternCacheForWorkflow($workflowId);
            $this->addRecentActivity('ワークフローを削除しました', [], null, $workflow);

            return $deleted;
        } catch (Throwable $e) {
            DB::rollBack();
            log_message('Workflow delete failed', [
                'id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    /* -----------------------------------------------------------------
       |  Internal helpers
       * ----------------------------------------------------------------- */

    /**
     * Sync steps & product rules from DTO into DB (replace all).
     *
     * @param  array<int,array<string,mixed>>  $stepsData
     */
    protected function syncSteps(Workflow $workflow, array $stepsData): void
    {
        // Clean old data
        foreach ($workflow->steps as $step) {
            $step->productRules()->delete();
        }
        $workflow->steps()->delete();

        // Recreate
        foreach ($stepsData as $index => $stepData) {
            if (! is_array($stepData)) {
                continue;
            }

            $approve = $stepData['approve'] ?? [];
            $reject = $stepData['reject'] ?? [];

            /** @var WorkflowStep $step */
            $step = $workflow->steps()->create([
                'position' => $index + 1,
                'name' => $stepData['name'] ?? '',

                // ★ 追加: ステップタイプ
                'step_type' => $stepData['step_type'] ?? null,

                'permission_type' => $stepData['permission_type'] ?? '',
                'description' => $stepData['description'] ?? null,

                // ★ 追加: ステップフィールド値（承認/却下/一部承認）
                'step_field_value_approve' => $approve['field_value_approve'] ?? null,
                'step_field_value_reject' => $approve['field_value_reject'] ?? null,
                'step_field_value_partial' => $approve['field_value_partial'] ?? null,

                // ★ 追加: 発注全体ステータス (A/B/C) 用 status_id
                'order_status_blank_id' => $approve['order_status_blank'] ?? null,
                'order_status_any_approved_id' => $approve['order_status_any_approved'] ?? null,
                'order_status_all_rejected_id' => $approve['order_status_all_rejected'] ?? null,

                // approve側
                'approve_mode' => $approve['mode'] ?? 'status',
                'approve_next_status_id' => $approve['next_status_id'] ?? null,

                // reject側
                'reject_mode' => $reject['mode'] ?? 'status',
                'reject_next_status_id' => $reject['next_status_id'] ?? null,
            ]);

            // Approve rules
            $approveRules = $approve['product_rules'] ?? [];
            foreach ($approveRules as $ri => $rule) {
                if (! is_array($rule)) {
                    continue;
                }

                $step->productRules()->create([
                    'workflow_step_id' => $step->id,
                    'side' => 'approve',
                    'action' => $rule['action'] ?? 'approve',
                    'field_name' => $rule['field_name'] ?? '',
                    'aggregation' => $rule['aggregation'] ?? null,
                    'final_decision' => $rule['final_decision'] ?? null,
                    'final_status_id' => $rule['final_status_id'] ?? null,
                    'position' => $ri + 1,
                ]);
            }

            // Reject rules
            $rejectRules = $reject['product_rules'] ?? [];
            foreach ($rejectRules as $ri => $rule) {
                if (! is_array($rule)) {
                    continue;
                }

                $step->productRules()->create([
                    'workflow_step_id' => $step->id,
                    'side' => 'reject',
                    'action' => $rule['action'] ?? 'reject',
                    'field_name' => $rule['field_name'] ?? '',
                    'aggregation' => $rule['aggregation'] ?? null,
                    'final_decision' => $rule['final_decision'] ?? null,
                    'final_status_id' => $rule['final_status_id'] ?? null,
                    'position' => $ri + 1,
                ]);
            }
        }
    }

    /**
     * Build payload object that matches what work_flow.js expects (`wf.steps` etc.).
     *
     * @return array<string,mixed>
     */
    protected function buildPayload(Workflow $wf): array
    {
        return [
            'id' => $wf->id,
            'name' => $wf->name,
            'description' => $wf->description,
            'initial_status_id' => $wf->initial_status_id,
            'created_at' => $wf->created_at ? Carbon::parse($wf->created_at)->format('Y-m-d H:i:s') : null,
            'updated_at' => $wf->updated_at ? Carbon::parse($wf->updated_at)->format('Y-m-d H:i:s') : null,
            'notification_pattern_id' => $wf->notification_pattern?->notification_pattern_id,
            'notification_pattern' => $wf->notification_pattern?->notificationPattern,
            'workflows_type' => $wf->workflows_type,
            'steps' => $wf->steps
                ->sortBy('position')
                ->values()
                ->map(function (WorkflowStep $step) {
                    return [
                        'id' => $step->id,
                        'position' => $step->position,
                        'name' => $step->name,

                        // ★ 追加: ステップタイプ
                        'step_type' => $step->step_type,

                        'permission_type' => $step->permission_type,
                        'description' => $step->description,

                        'approve' => [
                            'mode' => $step->approve_mode,
                            'next_status_id' => $step->approve_next_status_id,

                            // ★ 追加: ステップフィールド値
                            'field_value_approve' => $step->step_field_value_approve,
                            'field_value_reject' => $step->step_field_value_reject,
                            'field_value_partial' => $step->step_field_value_partial,

                            // ★ 追加: 発注全体ステータス (A/B/C)
                            'order_status_blank' => $step->order_status_blank_id,
                            'order_status_any_approved' => $step->order_status_any_approved_id,
                            'order_status_all_rejected' => $step->order_status_all_rejected_id,

                            'product_rules' => $step->approveRules
                                ->sortBy('position')
                                ->values()
                                ->map(function (WorkflowStepProductRule $r) {
                                    return [
                                        'id' => $r->id,
                                        'action' => $r->action,
                                        'field_name' => $r->field_name,
                                        'aggregation' => $r->aggregation,
                                        'final_decision' => $r->final_decision,
                                        'final_status_id' => $r->final_status_id,
                                    ];
                                })
                                ->all(),
                        ],

                        'reject' => [
                            'mode' => $step->reject_mode,
                            'next_status_id' => $step->reject_next_status_id,
                            'product_rules' => $step->rejectRules
                                ->sortBy('position')
                                ->values()
                                ->map(function (WorkflowStepProductRule $r) {
                                    return [
                                        'id' => $r->id,
                                        'action' => $r->action,
                                        'field_name' => $r->field_name,
                                        'aggregation' => $r->aggregation,
                                        'final_decision' => $r->final_decision,
                                        'final_status_id' => $r->final_status_id,
                                    ];
                                })
                                ->all(),
                        ],
                    ];
                })
                ->all(),
        ];
    }

    /**
     * 最初のワークフローステップから initial_status_id を解決する.
     *
     * 仕様:
     * - steps[0]['approve']['order_status_blank'] をそのまま返す
     * - 見つからない場合は null を返す（DB 側が NOT NULL の場合は別途バリデーション推奨）
     *
     * @param  array<int,array<string,mixed>>  $steps
     */
    protected function resolveInitialStatusIdFromSteps(array $steps): ?int
    {
        if (empty($steps) || ! is_array($steps[0] ?? null)) {
            return null;
        }

        $first = $steps[0];

        $approve = $first['approve'] ?? [];
        $blankId = $approve['order_status_blank'] ?? null;

        return $blankId !== null ? (int) $blankId : null;
    }

    /**
     * Get all rejected status IDs from workflow steps.
     * Cached using WorkflowCache.
     */
    public function getRejectedStatusIds(): array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return WorkflowCache::remember('rejected_status_ids', function () {
            return WorkflowStep::whereNotNull('order_status_all_rejected_id')
                ->pluck('order_status_all_rejected_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->toArray();
        });
    }
}
