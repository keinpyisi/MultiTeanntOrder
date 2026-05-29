<?php

/**
 * Class ProductPrice
 *
 * Represents the prices associated with a product.
 *
 *
 *
 * @property-read Product|null $product
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductPrice extends BaseModel
{
    /**
     * Price type constants.
     */
    const TYPE_FLAT = 'flat';

    const TYPE_MONTHLY = 'monthly';

    const TYPE_DAILY = 'daily';

    const TYPE_TIER = 'tier';

    const TYPE_SALE = 'sale';

    /**
     * Soft-delete flag constants.
     */
    const STATUS_ACTIVE = false;

    const STATUS_DELETED = true;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'product_has_prices';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'product_price_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['price', 'max_day', 'price_type', 'sort_order', 'product_product_id', 'del_flag'];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'price' => 'decimal:2',
        'max_day' => 'integer',
        'sort_order' => 'integer',
        'del_flag' => 'boolean',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 料金種別の日本語名.
     */
    public static function getTypeLabels(): array
    {
        return [
            self::TYPE_FLAT => '一律料金',
            self::TYPE_MONTHLY => '月額料金',
            self::TYPE_DAILY => '日額料金',
            self::TYPE_TIER => '日額月額併用',
            self::TYPE_SALE => '販売商品',
        ];
    }

    /**
     * 料金種別の日本語名を取得.
     */
    public function getTypeLabel(): string
    {
        return self::getTypeLabels()[$this->price_type] ?? (string) $this->price_type;
    }

    /**
     * Relationship: Gets the product that owns this status.
     *
     * @return BelongsTo
     */
    public function product()
    {
        return $this->belongsTo(Product::class)->where('del_flag', Product::STATUS_ACTIVE);
    }

    /**
     * Scope: Filters only active product statuses.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeActive($query)
    {
        return $query->where('del_flag', self::STATUS_ACTIVE);
    }
}
