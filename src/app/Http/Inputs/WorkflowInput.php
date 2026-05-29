<?php

namespace App\Http\Inputs;

use App\Http\Inputs\System\BaseInput;

/**
 * WorkflowInput
 *
 * DTO for workflow creation / update.
 * Matches WorkflowRequest validated payload and
 * work_flow.js payload structure.
 */
class WorkflowInput extends BaseInput
{
    public ?string $name = null;

    public ?string $description = null;

    public mixed $initial_status_id = null;

    public ?string $initial_status_name = null;

    public ?string $workflows_type = null;

    /**
     * @var array<int, array<string,mixed>>|null
     */
    public ?array $steps = null;

    // (optional) index filters if you want them in the same DTO:
    public ?string $search = null;

    public ?string $sort_by = null;

    public ?string $sort_order = null;

    public mixed $page = null;

    public mixed $per_page = null;

    public mixed $notification_pattern_id = null;

    /**
     * Create WorkflowInput from validated array.
     */
    public static function fromArray(array $data): static
    {
        /** @var static $input */
        $input = parent::fromArray($data);

        $input->name = $data['name'] ?? null;
        $input->description = $data['description'] ?? null;
        $input->initial_status_id =
          isset($data['initial_status_id']) && $data['initial_status_id'] !== '' ? (int) $data['initial_status_id'] : null;
        $input->initial_status_name = $data['initial_status_name'] ?? null;

        // filters (for index)
        $input->search = $data['search'] ?? null;
        $input->sort_by = $data['sort_by'] ?? null;
        $input->sort_order = $data['sort_order'] ?? null;
        $input->page = isset($data['page']) ? (int) $data['page'] : null;
        $input->per_page = isset($data['per_page']) ? (int) $data['per_page'] : null;
        $input->workflows_type = $data['workflows_type'] ?? null;
        $input->notification_pattern_id = $data['notification_pattern_id'] ?? null;
        // Normalize steps recursively
        $input->steps = static::normalizeSteps($data['steps'] ?? []);

        return $input;
    }

    /**
     * Normalize step structure
     *
     * @return array<int,array<string,mixed>>
     */
    protected static function normalizeSteps(array $rawSteps): array
    {
        $steps = [];

        foreach ($rawSteps as $step) {
            if (! is_array($step)) {
                continue;
            }

            $approveBlock = $step['approve'] ?? [];
            $rejectBlock = $step['reject'] ?? [];

            $steps[] = [
                'name' => $step['name'] ?? null,
                'step_type' => $step['step_type'] ?? null,
                'permission_type' => $step['permission_type'] ?? null,
                'description' => $step['description'] ?? null,

                // approve / reject blocks
                'approve' => static::normalizeApproveReject($approveBlock, true),
                'reject' => static::normalizeApproveReject($rejectBlock, false),
            ];
        }

        return $steps;
    }

    /**
     * Normalize approve / reject blocks
     *
     * @param  bool  $isApprove  true for approve, false for reject
     * @return array<string,mixed>
     */
    protected static function normalizeApproveReject(array $block, bool $isApprove): array
    {
        // 共通部（mode / next_status_id / product_rules）
        $normalized = [
            'mode' => $block['mode'] ?? 'status',
            'next_status_id' => isset($block['next_status_id']) && $block['next_status_id'] !== '' ? (int) $block['next_status_id'] : null,
            'product_rules' => static::normalizeProductRules($block['product_rules'] ?? []),
        ];

        if ($isApprove) {
            // ステップフィールド値（承認／却下／一部承認）
            $normalized['field_value_approve'] = $block['field_value_approve'] ?? null;
            $normalized['field_value_reject'] = $block['field_value_reject'] ?? null;
            $normalized['field_value_partial'] = $block['field_value_partial'] ?? null;

            // 発注全体ステータス（A/B/C）
            // JS 側が order_status_blank / _any_approved / _all_rejected で送ってくる想定。
            // もし Request 側で *_id にしている場合にも対応できるように両方を見る。
            $blankRaw = $block['order_status_blank_id'] ?? ($block['order_status_blank'] ?? null);
            $anyRaw = $block['order_status_any_approved_id'] ?? ($block['order_status_any_approved'] ?? null);
            $allRaw = $block['order_status_all_rejected_id'] ?? ($block['order_status_all_rejected'] ?? null);

            $normalized['order_status_blank'] = $blankRaw !== null && $blankRaw !== '' ? (int) $blankRaw : null;
            $normalized['order_status_any_approved'] = $anyRaw !== null && $anyRaw !== '' ? (int) $anyRaw : null;
            $normalized['order_status_all_rejected'] = $allRaw !== null && $allRaw !== '' ? (int) $allRaw : null;
        }

        return $normalized;
    }

    /**
     * Normalize product_rules
     *
     * @return array<int,array<string,mixed>>
     */
    protected static function normalizeProductRules(array $rawRules): array
    {
        $rules = [];

        foreach ($rawRules as $rule) {
            if (! is_array($rule)) {
                continue;
            }

            $rules[] = [
                'action' => $rule['action'] ?? null,
                'field_name' => $rule['field_name'] ?? null,
                'aggregation' => $rule['aggregation'] ?? null,
                'final_decision' => $rule['final_decision'] ?? null,
                'final_status_id' => isset($rule['final_status_id']) && $rule['final_status_id'] !== '' ? (int) $rule['final_status_id'] : null,
            ];
        }

        return $rules;
    }
}
