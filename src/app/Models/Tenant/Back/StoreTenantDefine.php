<?php

/**
 * Class StoreTenantDefine
 *
 * Represents extended tenant-specific data fields for each store, supporting up to 100 dynamic items.
 *
 *
 * @property int $store_client_define_id
 * @property int $store_store_id
 * @property \App\Models\Tenant\Back\Store|null $store
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 *
 * @method static \Illuminate\Database\Eloquent\Builder|StoreTenantDefine whereStoreStoreId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|StoreTenantDefine whereItem1($value)
 *                                                                                           ...
 * @method string|null getItem(int $number)
 * @method bool setItem(int $number, string|null $value)
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoreTenantDefine extends BaseModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'store_tenant_define';

    /**
     * Total dynamic items allowed.
     *
     * @var int
     */
    const total_items = 100;

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'store_client_define_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['store_store_id'];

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
     * Constructor to dynamically assign item_1 to item_100 as fillable.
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
     * Get the store associated with this tenant define.
     *
     * @return BelongsTo
     */
    public function store()
    {
        return $this->belongsTo(Store::class)->where('del_flag', Store::STATUS_ACTIVE);
    }

    /**
     * Retrieve a dynamic item field by number.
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
     * Set a dynamic item field by number.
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
