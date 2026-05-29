<?php

/**
 * Class OrderTenantDefine
 *
 * Represents customizable order-specific tenant-defined data (e.g., item_1 to item_100).
 *
 *
 * @property int $order_tenant_define_id
 * @property int $order_order_id
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderTenantDefine extends BaseModel
{
    //
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'order_tenant_define';

    const total_items = 100;

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'order_tenant_define_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['order_order_id'];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        // 'del_flag' => 'boolean',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * Initialize the model with dynamic fillable attributes.
     */
    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        // Dynamically add item_1 through item_100 to fillable
        for ($i = 1; $i <= $this->total_items; $i++) {
            $this->fillable[] = "item_{$i}";
        }
    }

    /**
     * Relationship: Belongs to an order.
     *
     * @function order
     *
     * @return BelongsTo
     */
    public function order()
    {
        return $this->belongsTo(Order::class)->where('del_flag', Order::STATUS_ACTIVE);
    }

    /**
     * Get a custom item value by its number (e.g., item_1 to item_100).
     *
     * @function getItem
     *
     * @param  int  $number
     * @return string|null
     */
    public function getItem($number)
    {
        // Get a specific item value
        // $item_1 = $storeTenantDefine->getItem(1);
        if ($number >= 1 && $number <= $this->total_items) {
            return $this->{'item_'.$number};
        }

        return null;
    }

    /**
     * Set a custom item value by its number.
     *
     * @function setItem
     *
     * @param  int  $number
     * @param  string|null  $value
     * @return bool
     */
    public function setItem($number, $value)
    {
        if ($number >= 1 && $number <= $this->total_items) {
            $this->{'item_'.$number} = $value;

            return true;
        }

        return false;
    }
}
