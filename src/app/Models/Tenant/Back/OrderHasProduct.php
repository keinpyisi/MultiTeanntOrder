<?php

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class OrderHasProduct
 *
 * Represents the pivot relationship between orders and products.
 *
 *
 * @property int $product_order_id
 * @property int $order_order_id
 * @property int $product_product_id
 * @property string|null $price
 * @property int|null $supplier_supplier_id
 * @property bool $del_flag
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class OrderHasProduct extends BaseModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'order_has_product';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'product_order_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'order_order_id',
        'product_product_id',
        'del_flag',
        'delivery_date',
        'quantity',
        'supplier_confirmed',
        'confirmed_delivery_date',
        'status_name',
        'price',
        'product_name',
        'product_cd',
        'size',
        'lots',
        'category_name',
        'parent_category_name',
        'supplier_name',
        'supplier_supplier_id',
        'hq_confirmed',
        'deliver_confirmed',
        'store_manager_confirmed',
        'rejected',
        'total_cost_reduced',
        'rejected_confirm',
        'is_confirming',
        // NEW
        'delivery_slip_id',
        'delivery_delivery_id',
        'tracking_status',
        'is_delivered',
        'service_name',
        'tracking_history',
        'tracking_error',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'price' => 'decimal:2',
        'del_flag' => 'boolean',
        'supplier_confirmed' => 'boolean',
        'hq_confirmed' => 'boolean',
        'deliver_confirmed' => 'boolean',
        'store_manager_confirmed' => 'boolean',
        'rejected' => 'boolean',
        'rejected_confirm' => 'boolean',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',

        'is_delivered' => 'boolean',
        'tracking_history' => 'array',
    ];

    /**
     * Get the order that this product is linked to.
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
     * Get the product that is linked to this order.
     *
     * @function product
     *
     * @return BelongsTo
     */
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_product_id', 'product_id');
    }

    /**
     * Supplier for this line (from snapshot supplier_supplier_id at order time).
     */
    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_supplier_id', 'supplier_id')->where(
            'del_flag',
            Supplier::STATUS_ACTIVE,
        );
    }

    public function defined()
    {
        // local key is this model's PK: product_order_id
        // foreign key on child table: order_has_product_product_order_id
        return $this->hasOne(OrderProductDefine::class, 'order_has_product_product_order_id', 'product_order_id');
    }

    /**
     * One-to-one: customized tenant-defined fields for this order line.
     */
    public function customizedDefined()
    {
        return $this->hasOne(OrderProductCustomizedDefine::class, 'order_order_id', 'order_order_id')
            ->where('product_product_id', $this->product_product_id);
    }
}
