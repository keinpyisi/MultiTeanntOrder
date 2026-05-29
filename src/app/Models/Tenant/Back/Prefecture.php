<?php

/**
 * Class Prefecture
 *
 * Represents a Japanese prefecture, used for geographic organization and mapping in the system.
 *
 *
 * @property int $prefecture_id
 * @property string $prefecture_name
 * @property bool $del_flag
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property array $csvMapping
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Builder;

class Prefecture extends BaseModel
{
    const STATUS_ACTIVE = false;

    const STATUS_DELETED = true;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'prefecture';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'prefecture_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['prefecture_name', 'del_flag'];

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
    ];

    /**
     * Scope: Only return prefectures marked as active.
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
