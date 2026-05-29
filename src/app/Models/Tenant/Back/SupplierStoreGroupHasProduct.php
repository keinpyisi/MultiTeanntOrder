<?php

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierStoreGroupHasProduct extends BaseModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'supplier_store_group_has_product';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'ssghp_id';

    protected $fillable = [
        'supplier_store_group_id',
        'product_id',
        'del_flag',
    ];

    protected $casts = [
        'del_flag' => 'boolean',
    ];

    /**
     * Get the related supplier store group.
     *
     * @return BelongsTo
     */
    public function supplierStoreGroup()
    {
        return $this->belongsTo(SupplierStoreGroup::class, 'supplier_store_group_id', 'supplier_store_group_id')->active();
    }

    /**
     * Get the related product.
     *
     * @return BelongsTo
     */
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id', 'product_id')->active();
    }

    /**
     * Scope to return only active mappings.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeActive($query)
    {
        return $query->where('del_flag', self::STATUS_ACTIVE);
    }
}
