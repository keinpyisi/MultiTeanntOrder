<?php

/**
 * Class OrderLog
 *
 * Represents log entries associated with orders.
 *
 *
 * @property int $log_id
 * @property int $order_order_id
 * @property int $user_id
 * @property string $descriptions
 * @property bool $del_flag
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class OrderLog extends BaseModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'order_log';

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
    protected $fillable = ['order_order_id', 'user_id', 'descriptions', 'del_flag'];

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
     * Boot method for setting user_id automatically.
     *
     * @function boot
     *
     * @return void
     */
    protected static function boot()
    {
        parent::boot();

        // Auto-generate before creating
        static::creating(function ($log) {
            if (Auth::guard('sanctum')->check()) {
                $log->user_id = Auth::guard('sanctum')->id();
            }
        });
        static::updating(function ($log) {
            // Set the update_user_id to the currently authenticated user's ID
            if (Auth::guard('sanctum')->check()) {
                $log->user_id = Auth::guard('sanctum')->id();
            }
        });
    }

    /**
     * Get the order associated with this log.
     *
     * @function order
     *
     * @return BelongsTo
     */
    public function order()
    {
        return $this->belongsTo(Order::class, 'order_no', 'order_no')->where('del_flag', Order::STATUS_ACTIVE);
    }
}
