<?php

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class OrderHasPostingArea
 *
 * Represents the relationship between orders and posting areas.
 *
 *
 * @property int $order_posting_area_id
 * @property int $posting_area_posting_area_id
 * @property int $order_order_id
 * @property int $posting_count
 * @property bool $del_flag
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class OrderHasPostingArea extends BaseModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'order_has_posting_area';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'order_posting_area_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['posting_area_posting_area_id', 'order_order_id', 'posting_count', 'del_flag'];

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
     * Get the posting area that is linked to this order posting area entry.
     *
     * @function posting_area
     *
     * @return BelongsTo
     */
    public function posting_area()
    {
        return $this->belongsTo(PostingArea::class, 'posting_area_posting_area_id', 'posting_area_id')->where(
            'del_flag',
            PostingArea::STATUS_ACTIVE,
        );
    }

    /**
     * Get the order that this posting area entry belongs to.
     *
     * @function order
     *
     * @return BelongsTo
     */
    public function order()
    {
        return $this->belongsTo(Order::class, 'order_order_id', 'order_id')->where('del_flag', Order::STATUS_ACTIVE);
    }
}
