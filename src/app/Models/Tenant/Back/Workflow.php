<?php

namespace App\Models\Tenant\Back;

use App\Http\Traits\SecureToken;
use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Cache;

class Workflow extends BaseModel
{
    use SecureToken;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'workflows';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'id';

    protected $fillable = ['name', 'description', 'initial_status_id', 'workflows_type'];

    /**
     * Steps belonging to this workflow.
     */
    public function steps(): HasMany
    {
        return $this->hasMany(WorkflowStep::class)->orderBy('position');
    }

    public function productMainCategories()
    {
        return $this->hasMany(ProductMainCategory::class, 'workflow_id');
    }

    public function notification_pattern(): HasOne
    {
        // row in user_notification_pattern
        return $this->hasOne(WorkflowNotificationPattern::class, 'workflow_id', 'id');
    }

    /**
     * Invalidate order_approve workflow notipattern cache for all main categories using this workflow.
     * Call when workflow or its notification pattern is updated so approve_reject uses fresh scope/kinds.
     */
    public static function forgetApprovalNotipatternCacheForWorkflow(int $workflowId): void
    {
        $tenant = current_tenant();
        if ($tenant === null || $tenant === '') {
            return;
        }
        $mainCategoryIds = ProductMainCategory::where('workflow_id', $workflowId)->pluck('id');
        foreach ($mainCategoryIds as $id) {
            Cache::forget('order_approve:workflow_notipattern:'.$tenant.':'.$id);
        }
    }
}
