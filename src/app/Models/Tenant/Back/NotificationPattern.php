<?php

namespace App\Models\Tenant\Back;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Class NotificationPattern
 *
 * Represents a saved notification rule pattern that defines
 * store/supplier scopes and per-event message templates.
 *
 *
 * @property int $id
 * @property string $name パターン名称
 * @property string $store_scope 通知対象範囲（店舗）assigned|all
 * @property string $supplier_scope 通知対象範囲（業者）assigned|all
 * @property array $kinds 通知種別（order_placed, hq_approved, ...）
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class NotificationPattern extends Model
{
    use HasFactory;

    /**
     * Table name
     *
     * @var string
     */
    protected $table = 'notification_patterns';

    /**
     * Mass assignable attributes
     *
     * @var array<int, string>
     */
    protected $fillable = ['name', 'store_scope', 'supplier_scope', 'hq_scope', 'kinds'];

    /**
     * Attribute casting
     *
     * @var array<string, string>
     */
    protected $casts = [
        'kinds' => 'array',
    ];

    /**
     * Default attribute values
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'store_scope' => 'none',
        'supplier_scope' => 'none',
        'hq_scope' => 'none',
    ];

    /**
     * Returns a default structure for the `kinds` field.
     *
     * @return array<string, array{enabled: bool, message: string}>
     */
    public static function defaultKinds(): array
    {
        return [
            'order_placed' => ['enabled' => false, 'message' => '発注申請がありました。'],
            'hq_approved' => ['enabled' => false, 'message' => '本部が承認しました。'],
            'hq_rejected' => ['enabled' => false, 'message' => '本部が却下しました。'],
            'store_manager_approved' => ['enabled' => false, 'message' => '店長が承認しました。'],
            'store_manager_rejected' => ['enabled' => false, 'message' => '店長が却下しました。'],
            'supplier_approved' => ['enabled' => false, 'message' => '受付完了になった発注申請があります。'],
            'supplier_rejected' => ['enabled' => false, 'message' => '業者が却下しました。'],
            'force_rejected' => ['enabled' => false, 'message' => ''],
            'shipped' => ['enabled' => false, 'message' => '出荷済みです。'],
            'shipped_rejected' => ['enabled' => false, 'message' => '出荷却下されました。'],
            'hq_partial_reject' => ['enabled' => false, 'message' => '一部却下された商品があります。'],
            'store_manager_partial_reject' => ['enabled' => false, 'message' => '一部却下された商品があります。'],
            'supplier_partial_reject' => ['enabled' => false, 'message' => '一部却下された商品があります。'],
        ];
    }

    /**
     * Boot hook — ensures `kinds` has defaults on creation.
     * When pattern content is updated, invalidate order_approve notipattern cache for workflows using it.
     */
    protected static function booted(): void
    {
        // Always ensure defaults
        static::creating(function (self $model) {
            if (empty($model->kinds)) {
                $model->kinds = self::defaultKinds();
            }
        });

        static::updated(function (self $model) {
            DB::afterCommit(function () use ($model) {
                $workflowIds = WorkflowNotificationPattern::where('notification_pattern_id', $model->id)
                    ->pluck('workflow_id')
                    ->unique();
                foreach ($workflowIds as $workflowId) {
                    Workflow::forgetApprovalNotipatternCacheForWorkflow((int) $workflowId);
                }
            });
        });
    }
}
