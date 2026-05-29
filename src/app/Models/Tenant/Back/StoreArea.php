<?php

/**
 * Class StoreArea
 *
 * Represents a store area region used to categorize stores geographically.
 *
 *
 * @property int $store_area_id
 * @property string $store_area_name
 * @property bool $del_flag
 * @property Carbon $created_at
 * @property Carbon $updated_at
 *
 * @method static \Illuminate\Database\Eloquent\Builder|static active()
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Builder;

class StoreArea extends BaseModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'store_area';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'store_area_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['store_area_name', 'del_flag', 'note'];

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
     * CSV header-to-database column mapping for import/export functionality.
     *
     * @var array
     */
    public $csvMapping = [
        '店舗エリア名' => [
            'db_column' => 'store_area_name',
            'validation' => 'required|string',
        ],
        '備考' => [
            'db_column' => 'note',
            'validation' => 'sometimes|string',
        ],
    ];

    /**
     * Scope a query to only include active store areas (not soft-deleted).
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeActive($query)
    {
        return $query->where('del_flag', self::STATUS_ACTIVE);
    }
}
