<?php

/**
 * Class ProductCategoryStoreGroup
 *
 * Represents the association between a product's category and its store group.
 *
 *
 * @property int $pcs_id
 * @property int $product_category_pcs_id
 * @property int $store_group_store_group_id
 * @property bool $del_flag
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property-read ProductCategory|null $category
 * @property-read StoreGroup|null $store_group
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductCategoryStoreGroup extends BaseModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'product_has_category_store_group';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'pcs_id';

    protected $fillable = ['product_category_pcs_id', 'store_group_store_group_id', 'del_flag'];

    protected $casts = [
        'del_flag' => 'boolean',
    ];

    /**
     * Get the related product category mapping.
     *
     * @return BelongsTo
     */
    public function category()
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_pcs_id', 'product_category_id')->where(
            'del_flag',
            ProductCategory::STATUS_ACTIVE,
        );
    }

    /**
     * Get the related store group.
     *
     * @return BelongsTo
     */
    public function store_group()
    {
        return $this->belongsTo(StoreGroup::class, 'store_group_store_group_id', 'store_group_id')->where(
            'del_flag',
            StoreGroup::STATUS_ACTIVE,
        );
    }

    /**
     * Scope to return only active store group mappings.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeActive($query)
    {
        return $query->where('del_flag', self::STATUS_ACTIVE);
    }
}
