<?php

/**
 * Class OrderHasApprove
 *
 * This model represents the approval relationship between orders and approvers (users).
 * It includes links to the related user, store, and order entities.
 *
 *
 * @property int $order_approve_id
 * @property int $user_id
 * @property int $store_store_id
 * @property int $order_order_id
 * @property bool $del_flag
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderHasApprove extends BaseModel
{
    /**
     * All of the relationships to be touched.
     *
     * @var array
     */
    protected $touches = ['order'];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'order_has_approve';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'order_approve_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'order_approve_id',
        'user_id',
        'store_store_id',
        'order_order_id',
        'del_flag',
        'status_name',
        'supplier_supplier_id',
        'remarks',
        'workflow_steps_id',
        'store_manager_confirmed',
        'hq_confirmed',
        'delivery_confirm',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'del_flag' => 'boolean',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * Get the user who is assigned to approve the order.
     *
     * @return BelongsTo
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id')->where('del_flag', User::STATUS_ACTIVE);
    }

    /**
     * Get the store related to the order approval.
     *
     * @return BelongsTo
     */
    public function store()
    {
        return $this->belongsTo(Store::class, 'store_store_id', 'store_id')->where('del_flag', Store::STATUS_ACTIVE);
    }

    /**
     * Get the order that is being approved.
     *
     * @return BelongsTo
     */
    public function order()
    {
        return $this->belongsTo(Order::class, 'order_order_id', 'order_id')->where('del_flag', Order::STATUS_ACTIVE);
    }

    /**
     * Get the status record linked to this order.
     *
     * @function status
     *
     * @return BelongsTo
     */
    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_supplier_id', 'supplier_id')->where(
            'del_flag',
            Supplier::STATUS_ACTIVE,
        );
    }

    public function workflowStep()
    {
        return $this->belongsTo(WorkflowStep::class, 'workflow_steps_id', 'id');
    }
}
