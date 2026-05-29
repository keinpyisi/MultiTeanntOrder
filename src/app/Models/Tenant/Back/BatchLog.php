<?php

/**
 * BatchLog Model
 *
 * Represents logs recorded during batch processing within a tenant's context.
 *
 *
 * @property int $log_id
 * @property int|null $data_id
 * @property string|null $log_type
 * @property string|null $message
 * @property string|null $target_table
 * @property int|null $user_id
 * @property bool $mark_flag
 * @property bool $del_flag
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BatchLog extends BaseModel
{
    /** @const bool STATUS_ACTIVE Flag for active records (false). */
    /** @const bool STATUS_DELETED Flag for deleted records (true). */
    /** @const bool STATUS_MARKED Flag for marked log entries (true). */
    /** @const bool STATUS_UNMARKED Flag for unmarked log entries (false). */

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'batch_log';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'log_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['data_id', 'log_type', 'message', 'target_table', 'user_id', 'mark_flag', 'del_flag'];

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
     * Scope to filter active (non-deleted) records.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeActive($query)
    {
        return $query->where('del_flag', self::STATUS_ACTIVE);
    }

    /**
     * Get the user who owns the approval.
     *
     * @return BelongsTo
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
