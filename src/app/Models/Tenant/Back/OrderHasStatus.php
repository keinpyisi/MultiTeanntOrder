<?php

/**
 * Class OrderHasStatus
 *
 * Represents the relationship between orders and their statuses.
 *
 *
 * @property int $order_status_id
 * @property int $order_order_id
 * @property int $status_status_id
 * @property bool $del_flag
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderHasStatus extends BaseModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'order_has_status';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'order_status_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['order_order_id', 'status_status_id', 'del_flag'];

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
     * Get the order associated with this status entry.
     *
     * @function order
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
    public function status()
    {
        return $this->belongsTo(Status::class, 'status_status_id', 'status_id')->where('del_flag', Status::STATUS_ACTIVE);
    }

    /**
     * Scope a query to only include active orders.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeActive($query)
    {
        return $query->where('del_flag', self::STATUS_ACTIVE);
    }
}
