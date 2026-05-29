<?php

/**
 * Class ProductPaper
 *
 * Represents the many-to-many relationship between products and paper types.
 *
 *
 * @property int $product_paper_id
 * @property int $product_product_id
 * @property int $paper_paper_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Product|null $product
 * @property-read Paper|null $paper
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductPaper extends BaseModel
{
    //
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'product_paper';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'product_paper_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['product_product_id', 'paper_paper_id'];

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
     * Initialize the model with dynamic fillable attributes.
     */
    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
    }

    /**
     * Get the product associated with this relation.
     *
     * @return BelongsTo
     */
    public function product()
    {
        return $this->belongsTo(Product::class)->where('del_flag', Product::STATUS_ACTIVE);
    }

    /**
     * Get the paper associated with this relation.
     *
     * @return BelongsTo
     */
    public function paper()
    {
        return $this->belongsTo(Paper::class)->where('del_flag', Paper::STATUS_ACTIVE);
    }
}
