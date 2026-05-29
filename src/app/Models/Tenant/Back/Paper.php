<?php

/**
 * Class Paper
 *
 * Represents a paper material used for printing, including size, type, and printing configuration.
 *
 *
 * @property int $paper_id
 * @property string $paper_name
 * @property string|null $paper_type
 * @property string|null $paper_size
 * @property string|null $printing_color_front
 * @property string|null $printing_color_back
 * @property string|null $printing_machine
 * @property int $printing_unit_price
 * @property bool $del_flag
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property array $csvMapping
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Builder;

class Paper extends BaseModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'paper';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'paper_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'paper_name',
        'paper_type',
        'paper_size',
        'printing_color_front',
        'printing_color_back',
        'printing_machine',
        'printing_unit_price',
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
        '用紙名称' => [
            'db_column' => 'paper_name',
            'validation' => 'required|string',
        ],
        '用紙種類' => [
            'db_column' => 'paper_type',
            'validation' => 'sometimes|string',
        ],
        '用紙サイズ' => [
            'db_column' => 'paper_size',
            'validation' => 'sometimes|string',
        ],
        '印刷カラー_おもて面' => [
            'db_column' => 'printing_color_front',
            'validation' => 'sometimes|string',
        ],
        '印刷カラー_うら面' => [
            'db_column' => 'printing_color_back',
            'validation' => 'sometimes|string',
        ],
        '印刷機' => [
            'db_column' => 'printing_machine',
            'validation' => 'sometimes|string',
        ],
        '印刷単価' => [
            'db_column' => 'printing_unit_price',
            'validation' => 'required|integer',
        ],
    ];

    /**
     * Scope: Only return papers marked as active (not deleted).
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
