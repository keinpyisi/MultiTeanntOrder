<?php

/**
 * Class ProductImage
 *
 * Represents the relationship between a product and its associated image(s).
 *
 *
 * @property int $product_image_id
 * @property int $product_product_id
 * @property int $image_image_id
 * @property int $display_order
 * @property bool $del_flag
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Product|null $product
 * @property-read Image|null $image
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductImage extends BaseModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'product_has_image';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'product_image_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['product_product_id', 'image_image_id', 'display_order', 'del_flag'];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'del_flag' => 'boolean',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * Scope a query to only include active product images.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeActive($query)
    {
        return $query->where('del_flag', self::STATUS_ACTIVE);
    }

    /**
     * Get the product associated with the image.
     *
     * @return BelongsTo
     */
    public function product()
    {
        return $this->belongsTo(Product::class)->where('del_flag', Product::STATUS_ACTIVE);
    }

    /**
     * Get the image associated with the product.
     *
     * @return BelongsTo
     */
    public function image()
    {
        return $this->belongsTo(Image::class)->where('del_flag', Image::STATUS_ACTIVE);
    }
}
