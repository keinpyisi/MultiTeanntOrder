<?php

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * Inventory Model
 *
 * Manages product inventory records including creator/updater assignment,
 * soft deletion, and timestamp formatting. Integrates with authenticated users.
 *
 *
 * @property int $inventory_id
 * @property int $product_id
 * @property string|null $product_cd
 * @property string|null $size
 * @property int|null $created_user
 * @property int|null $updated_user
 * @property bool $del_flag
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class Inventory extends BaseModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'inventory';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'inventory_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['product_id', 'product_cd', 'size', 'created_user', 'updated_user', 'del_flag'];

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
     * Boot the model and attach event handlers to set user IDs on create/update.
     *
     * @return void
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            // API == sanctum
            $model->created_user = Auth::guard('sanctum')->id();
            $model->updated_user = Auth::guard('sanctum')->id();
        });

        static::updating(function ($model) {
            $model->updated_user = Auth::guard('sanctum')->id();
        });
    }

    /**
     * Scope to retrieve only active (non-deleted) inventory records.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeActive($query)
    {
        return $query->where('del_flag', self::STATUS_ACTIVE);
    }

    /**
     * Get the user who created this inventory record.
     *
     * @return BelongsTo
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_user', 'id')->where('del_flag', User::STATUS_ACTIVE);
    }

    /**
     * Get the product associated with this inventory.
     *
     * @return BelongsTo
     */
    public function products()
    {
        return $this->belongsTo(Product::class, 'product_product_id')->where('del_flag', Product::STATUS_ACTIVE);
    }

    /**
     * Set the created_user attribute (defaults to authenticated sanctum user).
     *
     * @param  int|null  $value
     * @return void
     */
    public function setCreatedUserAttribute($value)
    {
        $this->attributes['created_user'] = $value ?: Auth::guard('sanctum')->id();
    }

    /**
     * Set the updated_user attribute (defaults to authenticated sanctum user).
     *
     * @param  int|null  $value
     * @return void
     */
    public function setUpdatedUserAttribute($value)
    {
        $this->attributes['updated_user'] = $value ?: Auth::guard('sanctum')->id();
    }
}
