<?php

/**
 * Class UserNotificationApi
 *
 * ユーザーごとの外部通知API設定を保持するモデル（User と 1対1）
 *
 *
 * @property int $user_notification_api_id 主キー
 * @property int $user_id 対象ユーザーID
 * @property string $teams_guid Microsoft TeamsユーザーUUID（Object ID）
 * @property string $teams_channel_id Microsoft TeamsチャンネルID
 * @property string $zooms_webhook_url Zoom通知用Webhook URL
 * @property string $zooms_token_code Zoom APIトークンコード
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property \App\Models\Tenant\Back\User $user 紐づくユーザー
 */

namespace App\Models\Tenant\Back;

use App\Http\Traits\SecureToken;
use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class UserNotificationApi extends BaseModel
{
    use SecureToken;

    /**
     * テーブル名
     *
     * @var string
     */
    protected $table = 'user_notification_api';

    /**
     * 主キー
     *
     * @var string
     */
    protected $primaryKey = 'user_notification_api_id';

    /**
     * 一括代入許可
     *
     * @var array<int, string>
     */
    protected $fillable = ['user_id', 'teams_guid', 'teams_channel_id', 'zooms_webhook_url', 'zooms_token_code'];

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
     * モデルイベント: 保存前に機密情報を暗号化
     */
    protected static function booted(): void
    {
        static::saving(function (self $model) {
            // Helper closure to encrypt only if not null/empty
            $safeEncrypt = function ($value) use ($model) {
                if (is_null($value) || $value === '') {
                    return ''; // keep nulls as null
                }

                return $model->encryptPayload($value);
            };

            $model->teams_guid = $safeEncrypt($model->teams_guid);
            $model->teams_channel_id = $safeEncrypt($model->teams_channel_id);
            // $model->zooms_webhook_url = $safeEncrypt($model->zooms_webhook_url);
            $model->zooms_token_code = $safeEncrypt($model->zooms_token_code);
        });
        foreach (['created', 'updated', 'deleted'] as $event) {
            static::$event(function (self $model) {
                DB::afterCommit(function () use ($model) {
                    self::forgetCacheFor($model->user_id);
                });
            });
        }
    }

    /**
     * リレーション: この通知設定の所有ユーザー（逆参照 / 1対1の片側）
     */
    public function user(): BelongsTo
    {
        // 外部キー: user_id, 参照: usersテーブルの主キー（通常はid）
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /** キャッシュキー（tenant + user） */
    public static function cacheKeyFor(int $userId): string
    {
        // current_tenant() が文字列テナントキーを返す前提
        return sprintf('%s_user_notification_api_%d', (string) current_tenant(), $userId);
    }

    /** 単一 / 複数ユーザーのキャッシュ削除 */
    public static function forgetCacheFor(int|array $userIds): void
    {
        foreach ((array) $userIds as $uid) {
            Cache::forget(static::cacheKeyFor((int) $uid));
        }
    }
}
