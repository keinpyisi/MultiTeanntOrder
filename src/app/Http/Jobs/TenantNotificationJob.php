<?php

namespace App\Http\Jobs;

use App\Enums\NotiType;
use App\Http\Jobs\System\TenantBaseJob;
//  Adjust this trait name/namespace to wherever tnCreateForTenantSlug() lives
// e.g. contains tnCreateForTenantSlug()
use App\Http\Traits\TenantNotificationTrait;
//  Adjust the enum namespace if yours is different
use Illuminate\Support\Facades\Log;

/**
 * Dispatchable queued job to create a tenant notification.
 *
 * Usage:
 *   TenantCreateNotificationJob::dispatch(
 *     tenant: 'fuji',
 *     orderNo: $data->order_no, // Can be null for announcements
 *     userId: $user_id,
 *     // optional overrides:
 *     message: null,
 *     type: NotiType::SUCCESS,
 *     extra: [],
 *   )->onQueue('default');
 */
class TenantNotificationJob extends TenantBaseJob
{
    use TenantNotificationTrait;

    protected ?string $orderNo;

    protected array|int|null $userId;

    protected NotiType|string $type;

    protected array $extra;

    protected ?string $message;

    /**
     * @param  string  $tenant  Tenant slug (e.g. 'fuji')
     * @param  string|null  $orderNo  e.g. $data->order_no (null for announcements)
     * @param  array|int|null  $userId  target user id (null for all users)
     * @param  string|null  $message  custom message; if null, uses "<orderNo> の承認ステータスを変更しました。"

     * @param  NotiType|string  $type  default NotiType::SUCCESS
     * @param  array  $extra  additional payload (default [])
     * @param  int|null  $tenantId  optional tenant id (if you pass it elsewhere)
     * @param  string|null  $schema  optional schema (pgsql)
     */
    public function __construct(
        string $tenant,
        ?string $orderNo,
        array|int|null $userId,
        ?string $message = null,
        NotiType $type = NotiType::SUCCESS,
        array $extra = [],
        ?int $tenantId = null,
        ?string $schema = null,
    ) {
        parent::__construct($tenant, $tenantId, $schema);

        $this->orderNo = $orderNo;
        $this->userId = $userId;
        $this->message = $message;
        $this->type = $type;
        $this->extra = $extra;
    }

    /**
     * Execute after tenant bootstrap.
     */
    protected function run(): void
    {
        // Build default message if not provided
        $message = $this->message;
        if ($message === null) {
            $message = $this->orderNo ? $this->orderNo.' の承認ステータスを変更しました。' : '新しい通知があります';
        }

        // Prefer the slug already on the job; fall back to current_tenant() if you like
        $tenantSlug = $this->tenant;

        // Create notification
        $this->tnCreateForTenantSlug(
            $tenantSlug, // or current_tenant()
            $message,
            $this->type,
            $this->userId,
            $this->extra,
            $this->orderNo,
        );

        Log::info(' Tenant notification created', [
            'tenant' => $tenantSlug,
            'orderNo' => $this->orderNo,
            'userId' => $this->userId,
        ]);
    }
}
