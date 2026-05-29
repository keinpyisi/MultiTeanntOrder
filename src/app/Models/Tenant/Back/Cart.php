<?php

/**
 * Cart Model
 *
 * Represents a user's shopping cart item in the tenant system.
 *
 *
 * @property int $cart_id
 * @property int $user_id
 * @property int $product_product_id
 * @property int $quantity
 * @property float|null $unit_price_at_add
 * @property float|null $tax_rate_at_add
 * @property string|null $product_name_snapshot
 * @property string|null $product_cd_snapshot
 * @property string|null $size_snapshot
 * @property int|null $lots_snapshot
 * @property string|null $category_name_snapshot
 * @property int|null $max_day_snapshot
 * @property bool $del_flag
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property-read \App\Models\Tenant\Back\Product|null $product
 * @property-read \App\Models\Tenant\Back\User|null $user
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Cart extends BaseModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'cart';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'cart_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'user_id',
        'product_product_id',
        'quantity',
        'unit_price_at_add',
        'tax_rate_at_add',
        'product_name_snapshot',
        'product_cd_snapshot',
        'size_snapshot',
        'lots_snapshot',
        'category_name_snapshot',
        'max_day_snapshot',
        'size',
        'del_flag',

    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'del_flag' => 'boolean',
        'unit_price_at_add' => 'decimal:2',
        'tax_rate_at_add' => 'decimal:4',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * The CSV HEADER mapping for the model.
     *
     * @var array
     */
    public $csvMapping = [
        'ID' => [
            'db_column' => 'cart_id',
            'validation' => 'required|integer',
        ],
        'ユーザーID' => [
            'db_column' => 'user_id',
            'validation' => 'required|integer',
        ],
        '商品ID' => [
            'db_column' => 'product_product_id',
            'validation' => 'required|integer',
        ],
        '商品名' => [
            'db_column' => 'product_name',
            'validation' => 'nullable|string',
        ],
        '商品コート' => [
            'db_column' => 'product_cd',
            'validation' => 'nullable|string',
        ],
        '商品メインカテゴリ' => [
            'db_column' => 'product_main_category',
            'validation' => 'nullable|string',
        ],
        '数量' => [
            'db_column' => 'quantity',
            'validation' => 'required|integer',
        ],
        '作成日時' => [
            'db_column' => 'created_at',
            'validation' => 'required|date',
        ],
        '更新日時' => [
            'db_column' => 'updated_at',
            'validation' => 'required|date',
        ],
    ];

    /**
     * Get the product associated with the cart.
     *
     * @return BelongsTo
     */
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_product_id', 'product_id');
    }

    /**
     * Get the user who owns the cart.
     *
     * @return BelongsTo
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id')->where('del_flag', User::STATUS_ACTIVE);
    }

    /**
     * Scope a query to only include active (non-deleted) cart entries.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeActive($query)
    {
        return $query->where('del_flag', self::STATUS_ACTIVE);
    }

    /**
     * Get tenant-specific define data related to the order.
     *
     * @return HasOne
     */
    public function tenantDefine()
    {
        return $this->hasOne(CartTenantDefine::class, 'cart_cart_id', 'cart_id');
    }
}
