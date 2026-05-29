<?php

/**
 * Delivery Model
 *
 * Represents delivery service providers, their configurations, and relationships
 * with invoices and delivery times in the tenant's context.
 *
 *
 * @property int $delivery_id
 * @property string $service_name
 * @property string|null $description
 * @property string|null $api
 * @property string|null $request_key
 * @property array|null $param
 * @property bool $del_flag
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property-read Invoice|null $invoice
 * @property-read \Illuminate\Database\Eloquent\Collection|DeliveryTime[] $time
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Delivery extends BaseModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'delivery';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'delivery_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['service_name', 'description', 'api', 'request_key', 'param', 'method', 'del_flag'];

    protected $hidden = ['request_key', 'param'];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'param' => 'array',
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
        '備考' => [
            'db_column' => 'description',
            'validation' => 'sometimes|nullable|string|max:1000',
        ],
        '配送業者のAPI' => [
            'db_column' => 'api',
            'validation' => 'sometimes|nullable|string|url|max:255',
        ],
        '配送業者のAPIキー' => [
            'db_column' => 'request_key',
            'validation' => 'sometimes|string',
        ],
        '配送業者のAPIパラメータ' => [
            'db_column' => 'param',
            'validation' => 'sometimes|json',
            'cast' => 'array',
        ],
        '方法' => [
            'db_column' => 'method',
            'validation' => 'sometimes|string',
        ],
    ];

    /**
     * Get the invoice associated with the delivery.
     *
     * @return HasOne
     */
    public function invoice()
    {
        return $this->hasOne(Invoice::class, 'delivery_delivery_id', 'delivery_id')->where(
            'del_flag',
            Invoice::STATUS_ACTIVE,
        );
    }

    /**
     * Get the delivery times associated with this delivery.
     *
     * @return HasMany
     */
    public function Time()
    {
        return $this->hasMany(DeliveryTime::class, 'delivery_delivery_id', 'delivery_id')->where(
            'del_flag',
            DeliveryTime::STATUS_ACTIVE,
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
