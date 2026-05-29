<?php

/**
 * City Model
 *
 * Represents a city within a prefecture in the tenant's back-end context.
 *
 *
 * @property int $city_id
 * @property string $city_name
 * @property int $prefecture_id
 * @property bool $del_flag
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property-read Prefecture $prefecture
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class City extends BaseModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'city';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'city_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['city_name', 'prefecture_prefecture_id', 'del_flag'];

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
        '県名' => [
            'db_column' => 'prefecture_name',
            'validation' => 'required|string',
        ],
        '市区町村名' => [
            'db_column' => 'city_name',
            'validation' => 'required|string',
        ],
    ];

    /**
     * Get the prefecture that this city belongs to.
     *
     * @return BelongsTo
     */
    public function prefecture()
    {
        return $this->belongsTo(Prefecture::class, 'prefecture_prefecture_id', 'prefecture_id');
    }

    /**
     * Scope a query to only include active cities.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeActive($query)
    {
        return $query->where('del_flag', self::STATUS_ACTIVE);
    }
}
