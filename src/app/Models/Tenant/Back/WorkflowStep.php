<?php

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Class WorkflowStep
 *
 * @property int $id
 * @property int $workflow_id
 * @property int $position
 * @property string $name
 * @property string|null $step_type
 * @property string|null $permission_type
 * @property string|null $description
 *
 * // 承認・却下モード
 * @property string $approve_mode
 * @property int|null $approve_next_status_id
 * @property string $reject_mode
 * @property int|null $reject_next_status_id
 *
 * // ステップフィールド値
 * @property string|null $step_field_value_approve
 * @property string|null $step_field_value_reject
 * @property string|null $step_field_value_partial 一部承認 / 出荷一部承認（承認・出荷の一部のみ承認時）
 *
 * // A/B/C 用の最終ステータス
 * @property int|null $order_status_blank_id
 * @property int|null $order_status_any_approved_id
 * @property int|null $order_status_all_rejected_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Workflow $workflow
 * @property-read Collection|WorkflowStepProductRule[] $productRules
 * @property-read Collection|WorkflowStepProductRule[] $approveRules
 * @property-read Collection|WorkflowStepProductRule[] $rejectRules
 */
class WorkflowStep extends BaseModel
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'workflow_steps';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'id';

    /**
     * Casts.
     *
     * @var array<string,string>
     */
    protected $casts = [
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',

        'workflow_id' => 'integer',
        'position' => 'integer',
        'approve_next_status_id' => 'integer',
        'reject_next_status_id' => 'integer',
        'order_status_blank_id' => 'integer',
        'order_status_any_approved_id' => 'integer',
        'order_status_all_rejected_id' => 'integer',
    ];

    /**
     * Mass assignable attributes.
     *
     * @var array<int,string>
     */
    protected $fillable = [
        'workflow_id',
        'position',
        'name',
        'step_type', // 🔹 追加
        'permission_type',
        'description',

        // 承認・却下モード
        'approve_mode',
        'approve_next_status_id',
        'reject_mode',
        'reject_next_status_id',

        // ステップフィールド値
        'step_field_value_approve', // 🔹 追加
        'step_field_value_reject', // 🔹 追加
        'step_field_value_partial', // 一部承認 / 出荷一部承認

        // A/B/C 用の最終ステータス
        'order_status_blank_id', // 🔹 追加
        'order_status_any_approved_id', // 🔹 追加
        'order_status_all_rejected_id', // 🔹 追加
    ];

    /**
     * Belongs to a workflow.
     */
    public function workflow(): BelongsTo
    {
        return $this->belongsTo(Workflow::class);
    }

    /**
     * All product rules (approve & reject).
     */
    public function productRules(): HasMany
    {
        return $this->hasMany(WorkflowStepProductRule::class);
    }

    /**
     * Approve-side rules (for building approve.product_rules).
     */
    public function approveRules(): HasMany
    {
        return $this->productRules()->where('side', 'approve')->orderBy('position');
    }

    /**
     * Reject-side rules (for building reject.product_rules).
     */
    public function rejectRules(): HasMany
    {
        return $this->productRules()->where('side', 'reject')->orderBy('position');
    }
}
