<?php

/**
 * Class SupplierStoreGroupHasStore
 *
 * Pivot model for many-to-many relationship between SupplierStoreGroup and Store.
 * A store can belong to multiple supplier store groups, and a group can have multiple stores.
 *
 * @property int $supplier_store_group_store_id
 * @property int $supplier_store_group_id
 * @property int $store_id
 * @property bool $del_flag
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read SupplierStoreGroup $supplierStoreGroup
 * @property-read Store $store
 *
 * @method static \Illuminate\Database\Eloquent\Builder|static active()
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use App\Support\SupplierStoreGroupCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class SupplierStoreGroupHasStore extends BaseModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'supplier_store_group_has_store';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'supplier_store_group_store_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'supplier_store_group_id',
        'store_store_id',
        'del_flag',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'supplier_store_group_id' => 'integer',
        'store_store_id' => 'integer',
        'del_flag' => 'boolean',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * Get the supplier store group that owns this assignment.
     *
     * @return BelongsTo
     */
    public function supplierStoreGroup()
    {
        return $this->belongsTo(
            SupplierStoreGroup::class,
            'supplier_store_group_id',
            'supplier_store_group_id'
        )->where('del_flag', SupplierStoreGroup::STATUS_ACTIVE);
    }

    /**
     * Get the store associated with this assignment.
     *
     * @return BelongsTo
     */
    public function store()
    {
        return $this->belongsTo(Store::class, 'store_store_id', 'store_id')
            ->where('del_flag', Store::STATUS_ACTIVE);
    }

    /**
     * Scope a query to only include active assignments.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeActive($query)
    {
        return $query->where('del_flag', self::STATUS_ACTIVE);
    }

    /**
     * Boot method to handle cache invalidation on model events.
     */
    protected static function booted(): void
    {
        // Created
        static::created(function (self $model) {
            self::invalidateCacheSafely();
        });

        // Updated (covers del_flag changes, assignment changes, etc.)
        static::updated(function (self $model) {
            self::invalidateCacheSafely();
        });

        // Deleted
        static::deleted(function (self $model) {
            self::invalidateCacheSafely();
        });
    }

    /**
     * Invalidate all supplier store group caches after DB commit (safe in transactions).
     */
    protected static function invalidateCacheSafely(): void
    {
        $invalidate = function () {
            SupplierStoreGroupCache::bump();

            if (function_exists('log_message')) {
                log_message('CACHE_BUMP:SUPPLIER_STORE_GROUP', [
                    'message' => 'Supplier store group cache invalidated',
                ]);
            }
        };

        // Delay until transaction commit if applicable
        if (method_exists(DB::class, 'afterCommit')) {
            DB::afterCommit($invalidate);
        } else {
            $invalidate();
        }
    }
}
