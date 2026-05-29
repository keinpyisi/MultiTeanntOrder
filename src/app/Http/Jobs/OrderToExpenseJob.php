<?php

namespace App\Http\Jobs;

use App\Enums\NotiType;
//  Adjust this trait name/namespace to wherever tnCreateForTenantSlug() lives
use App\Http\Jobs\System\TenantBaseJob;
// e.g. contains tnCreateForTenantSlug()
use App\Http\Services\Tenant\Back\Json\OrderService;
//  Adjust the enum namespace if yours is different
use Illuminate\Support\Facades\Log;

class OrderToExpenseJob extends TenantBaseJob
{
    protected string $order_id;

    protected array|int $userId;

    protected NotiType|string $type;

    protected array $extra;

    protected ?string $message;

    /**
     * @param  string  $tenant  Tenant slug (e.g. 'fuji')
     * @param  string  $orderNo  e.g. $data->order_no
     * @param  array|int  $userId  target user id
     * @param  string|null  $message  custom message; if null, uses "<orderNo> の承認ステータスを変更しました。"
     * @param  NotiType|string  $type  default NotiType::SUCCESS
     * @param  array  $extra  additional payload (default [])
     * @param  int|null  $tenantId  optional tenant id (if you pass it elsewhere)
     * @param  string|null  $schema  optional schema (pgsql)
     */
    public function __construct(
        string $tenant,
        string $order_id,
        array|int $userId,
        ?int $tenantId = null,
        ?string $schema = null,
    ) {
        parent::__construct($tenant, $tenantId, $schema);

        $this->order_id = $order_id;
        $this->userId = $userId;
    }

    /**
     * Execute after tenant bootstrap.
     */
    protected function run(): void
    {
        // Build default message if not provided
        $message = $this->message ?? $this->order_id.' を経理集計にコンバートしました。。';
        // Prefer the slug already on the job; fall back to current_tenant() if you like
        $tenantSlug = $this->tenant;
        $orderService = app(OrderService::class);
        $imported = $orderService->importExpense($this->order_id);

        Log::info('Order to Expense created', [
            'tenant' => $tenantSlug,
            'order_id' => $this->order_id,
            'userId' => $this->userId,
            'expense_count' => $imported->count(),
            'expense_ids' => $imported->pluck('expense_id')->all(),
            'expense_nos' => $imported->pluck('expense_no')->all(),
        ]);
    }
}
