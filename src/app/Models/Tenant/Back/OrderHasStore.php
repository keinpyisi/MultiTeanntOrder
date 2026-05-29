<?php

/**
 * Class OrderHasStore
 *
 * Represents the store relationship associated with an order.
 *
 *
 * @property int $order_store_id
 * @property int $order_order_id
 * @property int $store_store_id
 * @property string $address
 * @property bool $del_flag
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderHasStore extends BaseModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'order_has_store';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'order_store_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['order_order_id', 'store_store_id', 'address', 'del_flag', 'store_delivery'];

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
     * Get the order that this store entry belongs to.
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
     * Get the store that is linked to this order entry.
     *
     * @function store
     *
     * @return BelongsTo
     */
    public function store()
    {
        return $this->belongsTo(Store::class, 'store_store_id', 'store_id')->where('del_flag', Store::STATUS_ACTIVE);
    }
}
