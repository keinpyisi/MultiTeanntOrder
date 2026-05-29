<?php

/**
 * Log entry for used_monthly_price changes on store_main_category_prices.
 *
 * @property int $id
 * @property int $store_main_category_price_id
 * @property int $old_used_monthly_price
 * @property int $new_used_monthly_price
 * @property int|null $user_id
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property-read StoreMainCategoryPrice|null $storeMainCategoryPrice
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoreMainCategoryPriceUsedLog extends BaseModel
{
    protected $table = 'store_main_category_price_used_log';

    protected $fillable = [
        'store_main_category_price_id',
        'old_used_monthly_price',
        'new_used_monthly_price',
        'user_id',
    ];

    protected $casts = [
        'old_used_monthly_price' => 'integer',
        'new_used_monthly_price' => 'integer',
        'user_id' => 'integer',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    /** @return BelongsTo */
    public function storeMainCategoryPrice()
    {
        return $this->belongsTo(StoreMainCategoryPrice::class, 'store_main_category_price_id', 'id');
    }
}
