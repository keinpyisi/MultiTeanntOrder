<?php

namespace App\Http\Repositories\Tenant\Back\Json;

use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\InvoiceInput;
use App\Http\Requests\Tenant\Back\Json\InvoiceRequest;
use App\Http\Traits\TracksActivityTrait;
use App\Models\Tenant\Back\Delivery;
use App\Models\Tenant\Back\Invoice;
use App\Support\PerformanceProfiler;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Service class responsible for managing Invoice operations for tenant backends.
 */
class InvoiceRepository
{
    use TracksActivityTrait;

    /**
     * Get a paginated list of invoices, optionally filtered and sorted.
     *
     * @return LengthAwarePaginator|Exception
     */
    public function index(InvoiceInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $query = Invoice::active();

            // Search functionality
            if (! empty($inputs->keyword)) {
                $searchTerm = $inputs->keyword;
                // $query->where(function ($q) use ($searchTerm) {
                //   $q->where('delivery_delivery_id', 'LIKE', "%{$searchTerm}%")
                //     ->orWhere('description', 'LIKE', "%{$searchTerm}%")
                //     ->orWhere('api', 'LIKE', "%{$searchTerm}%");
                // });
            }

            // Sorting
            $sortField = $inputs->sort_by ?? 'id';
            $sortOrder = $inputs->sort_order ?? 'asc';
            $allowedSortFields = ['created_at', 'updated_at'];

            if (in_array($sortField, $allowedSortFields)) {
                $query->orderBy($sortField, $sortOrder);
            }

            // Pagination
            $perPage = $inputs->per_page ?? (TenantContext::get(TenantContextKey::SETTINGS->value)['per_page'] ?? 10);
            $invoices = $query->paginate($perPage);

            return $invoices;
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Create a new invoice record associated with a delivery.
     *
     * @return array|Exception
     */
    public function store(InvoiceInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $invoice = new Invoice;
            $invoice->delivery_delivery_id = $inputs->delivery_id;
            $invoice->supplier_supplier_id = $inputs->supplier_id;

            $invoice->invoice_cd = Invoice::generateInvoiceCode();
            $invoice->save();
            // レスポンスデータの作成
            $data = [
                'delivery_id' => $invoice->delivery_id,
                'supplier_id' => $invoice->supplier_id,
                'invoice_id' => $invoice->invoice_id, // 作成したインボイスのIDも返す
                'status' => 'success',
            ];
            DB::commit();
            $this->addRecentActivity('請求書を登録しました', [], null, $invoice);

            return $data;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Display a specific invoice with its related delivery.
     *
     * @return Invoice|Exception
     */
    public function show(InvoiceInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            // Make visible before relationship load
            $invoice = Invoice::findOrFail($id)->load([
                'delivery' => function ($query) {
                    $query->select(['delivery_id', 'service_name', 'description']);
                },
                'supplier' => function ($query) {
                    $query->select([
                        'supplier_name',
                        'note',
                        'supplier_key',
                        'del_flag',
                        // any order columns you need
                    ]);
                },
            ]);

            return $invoice;
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Update an existing invoice record, reassigning the delivery if specified.
     *
     * @param  InvoiceRequest  $requests
     * @return array|Exception
     */
    public function update(InvoiceInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $invoice = Invoice::findOrFail($id);

            // Map: input -> column
            // Note: your columns are delivery_delivery_id, supplier_supplier_id, order_order_id
            // If any of these are omitted in $inputs, we leave them as-is.
            $dirty = [];

            if ($inputs->has('delivery_id')) {
                // supports null to clear FK
                $invoice->delivery_delivery_id = $inputs->delivery_id;
                $dirty['delivery_delivery_id'] = true;
            }

            if ($inputs->has('supplier_id')) {
                // supports null to clear FK
                $invoice->supplier_supplier_id = $inputs->supplier_id;
                $dirty['supplier_supplier_id'] = true;
            }
            // Optional: allow regenerating the invoice code via a boolean flag
            if ($inputs->has('regenerate_code') && $inputs->regenerate_code) {
                $invoice->invoice_cd = Invoice::generateInvoiceCode();
                $dirty['invoice_cd'] = true;
            }

            // Nothing to do?
            if (empty($dirty)) {
                DB::rollBack();

                return [
                    'status' => 'noop',
                    'message' => '更新対象の項目がありません。',
                    'invoice_id' => $invoice->invoice_id,
                ];
            }

            $invoice->save();

            DB::commit();

            // 統一レスポンス（実体カラム名で返すほうが混乱が少ない）
            // ※ store() で $invoice->delivery_id を返していましたが、
            //   実カラムは delivery_delivery_id なので、ここでは合わせています。
            $data = [
                'status' => 'success',
                'invoice_id' => $invoice->invoice_id,
                'delivery_id' => $invoice->delivery_delivery_id,
                'supplier_id' => $invoice->supplier_supplier_id,
                'order_id' => $invoice->order_order_id,
                'invoice_cd' => $invoice->invoice_cd,
            ];

            $this->addRecentActivity('請求書を更新しました', [], null, $invoice);

            return $data;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Soft-delete an invoice.
     *
     * @return array|Exception
     */
    public function destroy(InvoiceInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $invoice = Invoice::findOrFail($id);
            $invoice->del_flag = Invoice::STATUS_DELETED;
            $invoice->save();
            DB::commit();
            $data = [
                'invoice_id' => $id,
            ];
            $this->addRecentActivity('請求書を削除しました', [], null, $invoice);

            return $data;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }
}
