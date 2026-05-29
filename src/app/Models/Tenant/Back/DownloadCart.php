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

class DownloadCart extends BaseModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'download_cart';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'download_cart_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['user_id', 'product_product_id', 'del_flag'];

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
     * Get the product associated with the cart.
     *
     * @return BelongsTo
     */
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_product_id', 'product_id')->where(
            'del_flag',
            Product::STATUS_ACTIVE,
        );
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
}
