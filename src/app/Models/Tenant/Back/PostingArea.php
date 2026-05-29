<?php

/**
 * Class PostingArea
 *
 * Represents a designated geographic area for posting materials, linked to a city and includes geolocation and household metrics.
 *
 *
 * @property int $posting_area_id
 * @property string $area_name
 * @property int $city_id
 * @property int $household_count
 * @property string|null $latitude
 * @property string|null $longitude
 * @property int $posting_unit_price
 * @property bool $del_flag
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property array $csvMapping
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PostingArea extends BaseModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'posting_area';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'posting_area_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'area_name',
        'city_id',
        'household_count',
        'latitude',
        'longitude',
        'posting_unit_price',
        'del_flag',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'household_count' => 'integer',
        'posting_unit_price' => 'integer',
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
        '市区町村名' => [
            'db_column' => 'city_name',
            'validation' => 'required|string',
        ],
        'ポスティングエリア名' => [
            'db_column' => 'area_name',
            'validation' => 'required|string',
        ],
        '世帯数' => [
            'db_column' => 'household_count',
            'validation' => 'required|integer',
        ],
        '緯度' => [
            'db_column' => 'latitude',
            'validation' => 'sometimes|string',
        ],
        '経度' => [
            'db_column' => 'longitude',
            'validation' => 'sometimes|string',
        ],
        'ポスティング単価' => [
            'db_column' => 'posting_unit_price',
            'validation' => 'required|integer',
        ],
        '都道府県名' => [
            'db_column' => 'prefecture_name',
            'validation' => 'required|string',
        ],
    ];

    /**
     * Relationship: Get the city that this posting area belongs to.
     *
     * @function city
     *
     * @return BelongsTo
     */
    public function city()
    {
        return $this->belongsTo(City::class, 'city_city_id', 'city_id')->where('del_flag', City::STATUS_ACTIVE);
    }

    /**
     * Relationship: Get the stores linked to this posting area.
     *
     * @function stores
     *
     * @return HasMany
     */
    public function stores()
    {
        return $this->hasMany(StoreHasPostingArea::class);
    }

    /**
     * Relationship: Get the orders associated with this posting area.
     *
     * @function orders
     *
     * @return HasMany
     */
    public function orders()
    {
        return $this->hasMany(OrderHasPostingArea::class);
    }

    /**
     * Scope: Only return posting areas marked as active.
     *
     * @function scopeActive
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeActive($query)
    {
        return $query->where('del_flag', self::STATUS_ACTIVE);
    }
}
