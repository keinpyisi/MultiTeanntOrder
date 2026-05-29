<?php

/**
 * Class SupplierStoreGroup
 *
 * Represents a store group owned by a supplier. Used to control which stores
 * can access products from a specific supplier.
 *
 * @property int $supplier_store_group_id
 * @property int $supplier_id
 * @property string $group_name
 * @property string|null $note
 * @property bool $del_flag
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Supplier $supplier
 * @property-read \Illuminate\Database\Eloquent\Collection $storeAssignments
 *
 * @method static \Illuminate\Database\Eloquent\Builder|static active()
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupplierStoreGroup extends BaseModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'supplier_store_group';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'supplier_store_group_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'supplier_supplier_id',
        'group_name',
        'note',
        'del_flag',
    ];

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
     * The CSV HEADER mapping for the model.
     *
     * @var array
     */
    public $csvMapping = [
        '業者名' => [
            'db_column' => 'supplier_name',
            'validation' => 'required|string',
        ],
        'グループ名' => [
            'db_column' => 'group_name',
            'validation' => 'required|string|max:255',
        ],
        '店舗一覧' => [
            'db_column' => 'store_names',
            'validation' => 'nullable|string',
        ],
        '備考' => [
            'db_column' => 'note',
            'validation' => 'nullable|string',
        ],
    ];

    /**
     * Get the supplier that owns this store group.
     *
     * @return BelongsTo
     */
    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_supplier_id', 'supplier_id')
            ->where('del_flag', Supplier::STATUS_ACTIVE);
    }

    /**
     * Get all store assignments for this group.
     *
     * @return HasMany
     */
    public function storeAssignments()
    {
        return $this->hasMany(
            SupplierStoreGroupHasStore::class,
            'supplier_store_group_id',
            'supplier_store_group_id'
        );
    }

    /**
     * Get products associated with this store group.
     *
     * @return BelongsToMany
     */
    public function products()
    {
        return $this->belongsToMany(
            Product::class,
            'supplier_store_group_has_product',
            'supplier_store_group_id',
            'product_id'
        )->wherePivot('del_flag', 0)->withTimestamps();
    }

    /**
     * Scope a query to only include active groups.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeActive($query)
    {
        return $query->where('del_flag', self::STATUS_ACTIVE);
    }

    /**
     * Get supplier name attribute.
     */
    public function getSupplierNameAttribute(): ?string
    {
        return $this->supplier?->supplier_name;
    }
}
