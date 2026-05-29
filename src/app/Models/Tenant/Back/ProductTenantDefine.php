<?php

/**
 * Class ProductTenantDefine
 *
 * Represents tenant-specific extended data for a product with up to 100 custom fields.
 *
 *
 * @property int $product_tenant_define_id
 * @property int $product_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Product|null $product
 *
 * @method string|null getItem(int $number)
 * @method bool setItem(int $number, string|null $value)
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductTenantDefine extends BaseModel
{
    //
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'product_tenant_define';

    /**
     * Number of dynamic item columns.
     */
    const total_items = 100;

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'product_tenant_define_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['product_id'];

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
     * Constructor to dynamically define item_1 to item_100 fillable attributes.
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
     * Relationship: Get the product this tenant-specific definition belongs to.
     *
     * @return BelongsTo
     */
    public function product()
    {
        return $this->belongsTo(Product::class)->where('del_flag', Product::STATUS_ACTIVE);
    }

    /**
     * Retrieve a dynamic item by its number (1–100).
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
     * Assign a value to a dynamic item field by its number (1–100).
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
