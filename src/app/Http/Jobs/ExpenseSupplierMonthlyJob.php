<?php

namespace App\Http\Jobs;

use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Jobs\System\TenantBaseJob;
use App\Http\Services\Tenant\Back\Json\OrderService;
use App\Models\Tenant\Back\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ExpenseSupplierMonthlyJob extends TenantBaseJob
{
    protected array|int $userId;

    public function __construct(string $tenant, array|int $userId, ?int $tenantId = null, ?string $schema = null)
    {
        parent::__construct($tenant, $tenantId, $schema);
        $this->userId = $userId;
    }

    protected function run(): void
    {
        $tenantSlug = $this->tenant;
        TenantContext::set(TenantContextKey::TENANT_NAME->value, $tenantSlug);
        // last, current, next months in "Y-m"
        // previous-previous month start  →  next month end
        $start = now()
            ->copy()
            ->subMonthsNoOverflow(2) // ← previous-previous month
            ->startOfMonth();

        $end = now()
            ->copy()
            ->addMonthNoOverflow() // ← next month
            ->endOfMonth();

        // IMPORTANT: use tenant connection (after TenantBaseJob bootstraps)
        $conn = DB::getDefaultConnection();

        $orderIds = Order::on($conn)
            ->whereBetween('created_at', [$start, $end])
            ->pluck('order_id')
            ->unique()
            ->values()
            ->all();

        Log::info('ExpenseSupplierMonthlyJob: found orders', [
            'tenant' => $tenantSlug,
            'conn' => $conn,
            'start' => $start->toDateTimeString(),
            'end' => $end->toDateTimeString(),
            'count' => count($orderIds),
        ]);
        $orderService = app(OrderService::class);
        foreach ($orderIds as $oid) {
            // dispatch per order

            $orderService->importExpenseSupplier($oid);

            Log::info('Order to Supplier Expense created', [
                'tenant' => $tenantSlug,
                'orderNo' => $oid,
                'userId' => $this->userId,
            ]);
        }

        Log::info('ExpenseSupplierMonthlyDispatch: dispatched', [
            'tenant' => $tenantSlug,
            'count' => count($orderIds),
        ]);
    }
}
