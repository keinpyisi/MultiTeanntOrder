<?php

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Class UserNotificationPattern
 *
 * ユーザーと通知パターンの紐付けを管理する中間テーブル。
 *
 *
 * @property int $user_notification_pattern_id 主キー
 * @property int $user_id 対象ユーザーID
 * @property int $notification_pattern_id 通知パターンID
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property User $user
 * @property NotificationPattern $notificationPattern
 */
class WorkflowNotificationPattern extends BaseModel
{
    /**
     * テーブル名
     *
     * @var string
     */
    protected $table = 'workflow_notification_pattern';

    /**
     * 主キー
     *
     * @var string
     */
    protected $primaryKey = 'workflow_notification_pattern_id';

    /**
     * 一括代入可能な属性
     *
     * @var array<int, string>
     */
    protected $fillable = ['workflow_id', 'notification_pattern_id'];

    /**
     * キャスト
     *
     * @var array<string, string>
     */
    protected $casts = [
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * Boot hooks to clear cache on changes.
     * When workflow's notification pattern is changed, invalidate order_approve notipattern cache.
     */
    protected static function booted(): void
    {
        foreach (['created', 'updated', 'deleted'] as $event) {
            static::$event(function (self $model) {
                DB::afterCommit(function () use ($model) {
                    Workflow::forgetApprovalNotipatternCacheForWorkflow((int) $model->workflow_id);
                });
            });
        }
    }

    /**
     * リレーション: ユーザー
     */
    public function workflow(): BelongsTo
    {
        return $this->belongsTo(Workflow::class, 'workflow_id', 'id');
    }

    /**
     * リレーション: 通知パターン
     */
    public function notificationPattern(): BelongsTo
    {
        return $this->belongsTo(NotificationPattern::class, 'notification_pattern_id', 'id');
    }
}
