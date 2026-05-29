<?php

/**
 * Class StoreHasPostingArea
 *
 * Represents the relationship between a store and its associated posting area.
 *
 *
 * @property int $store_posting_area_id
 * @property int $store_store_id
 * @property int $posting_area_posting_area_id
 * @property bool $del_flag
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Store|null $store
 * @property-read PostingArea|null $posting_area
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoreHasPostingArea extends BaseModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'store_has_posting_area';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'store_posting_area_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['posting_area_posting_area_id', 'store_store_id', 'del_flag'];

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
     * Get the associated posting area.
     *
     * @return BelongsTo
     */
    public function posting_area()
    {
        return $this->belongsTo(PostingArea::class)->where('del_flag', PostingArea::STATUS_ACTIVE);
    }

    /**
     * Get the associated store.
     *
     * @return BelongsTo
     */
    public function store()
    {
        return $this->belongsTo(Store::class)->where('del_flag', Store::STATUS_ACTIVE);
    }
}
