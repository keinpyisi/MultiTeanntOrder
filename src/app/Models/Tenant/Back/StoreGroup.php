<?php

/**
 * Class StoreGroup
 *
 * Represents a logical group of stores, potentially used for categorization, permissions, or reporting.
 *
 *
 * @property int $store_group_id
 * @property string $group_name
 * @property string|null $note
 * @property bool $del_flag
 * @property Carbon $created_at
 * @property Carbon $updated_at
 *
 * @method static \Illuminate\Database\Eloquent\Builder|static active()
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StoreGroup extends BaseModel
{
    const STATUS_ACTIVE = false;

    const STATUS_DELETED = true;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'store_group';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'store_group_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['group_name', 'note', 'del_flag', 'pricing_rules', 'note'];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'del_flag' => 'boolean',
        'pricing_rules' => 'array',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * CSV mapping configuration used for import/export with localized headers.
     *
     * @var array
     */
    public $csvMapping = [
        '店舗グループ名' => [
            'db_column' => 'group_name',
            'validation' => 'required|string',
        ],
        '備考' => [
            'db_column' => 'note',
            'validation' => 'sometimes|string',
        ],
    ];

    /**
     * Get all stores belonging to this store group.
     *
     * @return HasMany
     */
    public function stores()
    {
        return $this->hasMany(Store::class, 'store_group_store_group_id', 'store_group_id')->where(
            'del_flag',
            Store::STATUS_ACTIVE,
        );
    }

    /**
     * Scope a query to only include active store groups.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeActive($query)
    {
        return $query->where('del_flag', self::STATUS_ACTIVE);
    }

    /**
     * User relationships via pivot.
     *
     * @return BelongsToMany
     */
    public function users()
    {
        return $this->belongsToMany(User::class, 'user_has_store_groups', 'store_group_store_group_id', 'user_id')->withTimestamps();
    }
}
