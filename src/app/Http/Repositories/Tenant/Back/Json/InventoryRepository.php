<?php

namespace App\Http\Repositories\Tenant\Back\Json;

use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\InventoryInput;
use App\Http\Traits\TracksActivityTrait;
use App\Models\Tenant\Back\Inventory;
use App\Models\Tenant\Back\Product;
use App\Support\PerformanceProfiler;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Service class for managing Inventory operations within a tenant's backend context.
 */
class InventoryRepository
{
    use TracksActivityTrait;

    /**
     * Retrieve a paginated list of inventory records with optional search and sorting.
     *
     * @return LengthAwarePaginator|Exception
     */
    public function index(InventoryInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $query = Inventory::with([
                'creator' => function ($query) {
                    $query->select(['id', 'login_id', 'tenant_id', 'user_name', 'supplier_supplier_id']);
                },
                'products' => function ($query) {
                    $query->select([
                        'product_id',
                        'product_name',
                        'chirashi_id',
                        'chirashi_thumbnail',
                        'category_category_id',
                        'size',
                        'supplier_supplier_id',
                        'inventory_inventory_id',
                        'product_cd',
                        'shipping_days',
                        'lots',
                        'material',
                    ]);
                },
            ])->active();

            // Search functionality
            if (! empty($inputs->keyword)) {
                $searchTerm = $inputs->keyword;
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('product_cd', 'LIKE', "%{$searchTerm}%");
                });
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
            $taxes = $query->paginate($perPage);

            return $taxes;
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Store a new inventory record.
     *
     * @return array|Exception
     */
    public function store(InventoryInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $product = Product::where('product_id', '=', $inputs->product_id)->first();
            $inventory = new Inventory;
            $inventory->product_product_id = $product->product_id;
            $inventory->product_cd = $product->product_cd;
            $inventory->size = $inputs->size;

            $inventory->del_flag = Inventory::STATUS_ACTIVE;
            $inventory->save();
            DB::commit();
            $inventoryId = $inventory->inventory_id;

            $data = [
                'inventory_id' => $inventoryId,
            ];
            $this->addRecentActivity('在庫を登録しました', [], null, $inventory);

            return $data;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Show a specific inventory record with related creator and product info.
     *
     * @return Inventory|Exception
     */
    public function show(InventoryInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $inventory = Inventory::with([
                'creator' => function ($query) {
                    $query->select(['id', 'login_id', 'tenant_id', 'user_name', 'supplier_supplier_id']);
                },
                'products' => function ($query) {
                    $query->select([
                        'product_id',
                        'product_name',
                        'chirashi_id',
                        'chirashi_thumbnail',
                        'category_category_id',
                        'size',
                        'supplier_supplier_id',
                        'inventory_inventory_id',
                        'product_cd',
                        'shipping_days',
                        'lots',
                        'material',
                    ]);
                },
            ])->findOrFail($id);

            return $inventory;
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Update the specified inventory record.
     *
     * @return array|Exception
     */
    public function update(InventoryInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $inventory = Inventory::findOrFail($id);
            // Update only the fields that are present in the request
            if (! empty($inputs->product_id)) {
                $inventory->product_product_id = $inputs->product_id;
                $product = Product::where('product_id', '=', $inputs->product_id)->first();
                $inventory->product_cd = $product->product_cd;
            }
            if (! empty($inputs->size)) {
                $inventory->size = $inputs->size;
            }
            $inventory->del_flag = Inventory::STATUS_ACTIVE;
            $inventory->save();
            DB::commit();
            $data = [
                'inventory_id' => $id,
            ];
            $this->addRecentActivity('在庫を更新しました', [], null, $inventory);

            return $data;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Soft-delete an inventory record.
     *
     * @return array|Exception
     */
    public function destroy(InventoryInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $inventory = Inventory::findOrFail($id);
            $inventory->del_flag = Inventory::STATUS_DELETED;
            $inventory->save();
            DB::commit();
            $data = [
                'inventory_id' => $id,
            ];
            $this->addRecentActivity('在庫を削除しました', [], null, $inventory);

            return $data;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }
}
