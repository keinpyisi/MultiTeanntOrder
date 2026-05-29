<?php

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class RecentActivity
 *
 * Represents a single recent activity entry in the system.
 * This model stores actions performed by users or the system,
 * optionally including metadata for context.
 *
 *
 * @property int $id
 * @property string $message Human-readable message for the activity
 * @property array|null $meta Optional structured metadata (JSON)
 * @property int|null $user_id User who performed the activity
 * @property string|null $type Optional type identifier (e.g., 'order_deleted')
 * @property Carbon $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \Illuminate\Database\Eloquent\Builder|RecentActivity whereUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RecentActivity whereType($value)
 */
class RecentActivity extends BaseModel
{
    use HasFactory;

    /**
     * テーブル名
     *
     * @var string
     */
    protected $table = 'recent_activities';

    /**
     * プライマリキー
     *
     * @var string
     */
    protected $primaryKey = 'id';

    /**
     * 複数代入可能な属性
     *
     * @var array
     */
    protected $fillable = ['message', 'meta', 'user_id', 'type', 'ip_address', 'target_id', 'target_type'];

    /**
     * キャスト対象の属性
     *
     * @var array
     */
    protected $casts = [
        'meta' => 'array',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * Get the target model of the activity.
     */
    public function target()
    {
        return $this->morphTo();
    }

    /**
     * The user who performed the activity.
     * Only `id` and `user_name` are loaded to minimise column exposure.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id')
            ->select(['id', 'user_name']);
    }
}
