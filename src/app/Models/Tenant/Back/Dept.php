<?php

/**
 * Category Model
 *
 * Represents product or entity categorization within the tenant system.
 *
 *
 * @property int $category_id
 * @property string $category_cd
 * @property string $category_name
 * @property bool $del_flag
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property-read \Illuminate\Support\Collection $csvMapping
 * @property-read \Illuminate\Database\Eloquent\Collection $parent
 * @property-read \Illuminate\Database\Eloquent\Collection $child
 * @property-read \Illuminate\Database\Eloquent\Collection $relations
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Builder;

class Dept extends BaseModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'dept';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'dept_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['dept_cd', 'dept_name', 'del_flag', 'note'];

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
        '部門コード' => [
            'db_column' => 'dept_cd',
            'validation' => 'required|string',
        ],
        '部門名' => [
            'db_column' => 'dept_name',
            'validation' => 'required|string',
        ],
        '備考' => [
            'db_column' => 'note',
            'validation' => 'sometimes|string',
        ],
    ];

    /**
     * Scope a query to only include active categories.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeActive($query)
    {
        return $query->where('del_flag', self::STATUS_ACTIVE);
    }
}
