<?php

/**
 * Class OrderApproveHistory
 *
 * This model represents the history of approval relationship between orders and approvers (users).
 * It tracks what statuses and remarks were provided by the user across multiple iterations.
 *
 * @property int $order_approve_history_id
 * @property int $user_id
 * @property int|null $store_store_id
 * @property int $order_order_id
 * @property string|null $status_name
 * @property string|null $remarks
 * @property bool $del_flag
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderApproveHistory extends BaseModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'order_approve_histories';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'order_approve_history_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'order_approve_history_id',
        'user_id',
        'store_store_id',
        'order_order_id',
        'status_name',
        'remarks',
        'del_flag',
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
     * Get the user who executed the action.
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
}
