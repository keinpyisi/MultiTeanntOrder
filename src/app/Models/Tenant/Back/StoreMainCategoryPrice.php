<?php

/**
 * Links Store and Product Main Category with one price (予算) and used_monthly_price per (store, main_category).
 * Store has many main categories; each pair has price = monthly budget and used_monthly_price = spent for that category.
 *
 * @property int $id
 * @property int $store_store_id
 * @property int $product_main_category_id
 * @property string $year_month
 * @property int $price
 * @property int $used_monthly_price
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property-read Store|null $store
 * @property-read ProductMainCategory|null $productMainCategory
 * @property-read StoreMainCategoryPriceUsedLog[] $usedLogs
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StoreMainCategoryPrice extends BaseModel
{
    protected $table = 'store_main_category_prices';

    protected $fillable = [
        'store_store_id',
        'product_main_category_id',
        'year_month',
        'price',
        'used_monthly_price',
    ];

    protected $casts = [
        'year_month' => 'string',
        'price' => 'integer',
        'used_monthly_price' => 'integer',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    /** @return BelongsTo */
    public function store()
    {
        return $this->belongsTo(Store::class, 'store_store_id', 'store_id')
            ->where('del_flag', Store::STATUS_ACTIVE);
    }

    /** @return BelongsTo */
    public function productMainCategory()
    {
        return $this->belongsTo(ProductMainCategory::class, 'product_main_category_id', 'id');
    }

    /** @return HasMany */
    public function usedLogs()
    {
        return $this->hasMany(StoreMainCategoryPriceUsedLog::class, 'store_main_category_price_id', 'id');
    }
}
