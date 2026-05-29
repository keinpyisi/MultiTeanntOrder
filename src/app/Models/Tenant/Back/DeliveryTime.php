<?php

/**
 * DeliveryTime Model
 *
 * Represents delivery time slots for a delivery service, including costs
 * and relationships to the parent delivery record.
 *
 *
 * @property int $delivery_time_id
 * @property int $delivery_id
 * @property string $delivery_time
 * @property int $delivery_time_cost
 * @property bool $del_flag
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property-read Delivery|null $delivery
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryTime extends BaseModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'delivery_time';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'delivery_time_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['delivery_id', 'delivery_time', 'delivery_time_cost', 'del_flag'];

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
        '配送業者名' => [
            'db_column' => 'service_name',
            'validation' => 'required|string|max:255',
        ],
        '配達時間' => [
            'db_column' => 'delivery_time',
            'validation' => 'required|string|max:255', // 「AM中」「14時～16時」・・・
        ],
        'コスト' => [
            'db_column' => 'delivery_time_cost',
            'validation' => 'required|integer|min:0',
        ],
    ];

    /**
     * Get the parent delivery associated with this delivery time.
     *
     * @return BelongsTo
     */
    public function delivery()
    {
        return $this->belongsTo(Delivery::class, 'delivery_delivery_id', 'delivery_id')->where(
            'del_flag',
            Delivery::STATUS_ACTIVE,
        );
    }

    /**
     * Scope a query to only include active deliveries.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeActive($query)
    {
        return $query->where('del_flag', self::STATUS_ACTIVE);
    }
}
