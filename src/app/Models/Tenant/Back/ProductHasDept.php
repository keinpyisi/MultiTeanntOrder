<?php

/**
 * Class UserHasDept
 *
 * Represents an dept record connecting a user.
 *
 * @property int $user_id
 * @property int $dept_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read User|null $user
 * @property-read Dept|null $dept
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductHasDept extends BaseModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'products_has_dept';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'dept_products_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['dept_products_id', 'product_id', 'dept_id'];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * Get the user who owns the approval.
     *
     * @return BelongsTo
     */
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id', 'id')->where('del_flag', Product::STATUS_ACTIVE);
    }

    /**
     * Get the store that is approved.
     *
     * @return BelongsTo
     */
    public function dept()
    {
        return $this->belongsTo(Dept::class, 'dept_id', 'dept_id')->where('del_flag', Dept::STATUS_ACTIVE);
    }
}
