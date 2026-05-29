<?php

namespace App\Support;

use App\Models\Tenant\Back\Product;
use App\Models\Tenant\Back\StoreHasUser;
use App\Models\Tenant\Back\SupplierStoreGroup;
use App\Models\Tenant\Back\SupplierStoreGroupHasStore;
use Illuminate\Database\Eloquent\Builder;

/**
 * Enforces visibility of products by supplier "delivery destination" store groups
 * (supplier_store_group / supplier_store_group_has_store / supplier_store_group_has_product).
 *
 * Products with no active group assignment are visible to all stores.
 */
class ProductDeliveryDestinationStoreGroupGate
{
    /**
     * Active store IDs linked to the current user (発注担当店舗).
     *
     * @return list<int>
     */
    public static function storeIdsForCurrentUser(): array
    {
        $user = current_user();
        if (! $user) {
            return [];
        }

        return StoreHasUser::query()
            ->where('user_id', $user->id)
            ->where('del_flag', StoreHasUser::STATUS_ACTIVE)
            ->pluck('store_store_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Union of supplier_store_group_id values for the given stores.
     *
     * @param  list<int>  $storeIds
     * @return list<int>
     */
    public static function allowedSupplierStoreGroupIdsForStores(array $storeIds): array
    {
        if ($storeIds === []) {
            return [];
        }

        return SupplierStoreGroupHasStore::query()
            ->whereIn('store_store_id', $storeIds)
            ->where('del_flag', SupplierStoreGroupHasStore::STATUS_ACTIVE)
            ->pluck('supplier_store_group_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Limit products to those deliverable under delivery-destination group rules.
     *
     * @param  list<int>  $allowedSupplierStoreGroupIds
     */
    public static function constrainProductQueryForCatalog(Builder $query, array $allowedSupplierStoreGroupIds): void
    {
        $sgTable = (new SupplierStoreGroup)->getTable();

        if ($allowedSupplierStoreGroupIds === []) {
            $query->whereDoesntHave('supplierStoreGroups', function ($sg) use ($sgTable) {
                $sg->where("{$sgTable}.del_flag", SupplierStoreGroup::STATUS_ACTIVE);
            });

            return;
        }

        $query->where(function ($w) use ($allowedSupplierStoreGroupIds, $sgTable) {
            $w->whereDoesntHave('supplierStoreGroups', function ($sg) use ($sgTable) {
                $sg->where("{$sgTable}.del_flag", SupplierStoreGroup::STATUS_ACTIVE);
            })->orWhereHas('supplierStoreGroups', function ($sg) use ($allowedSupplierStoreGroupIds, $sgTable) {
                $sg->whereIn("{$sgTable}.supplier_store_group_id", $allowedSupplierStoreGroupIds)
                    ->where("{$sgTable}.del_flag", SupplierStoreGroup::STATUS_ACTIVE);
            });
        });
    }

    /**
     * Products in $productIds that are assigned to at least one delivery group
     * but none of those groups appear in $allowedSupplierStoreGroupIds.
     *
     * @param  list<int>  $productIds
     * @param  list<int>  $allowedSupplierStoreGroupIds
     * @return Builder<Product>
     */
    public static function queryProductsBlockedForDestinationGroups(array $productIds, array $allowedSupplierStoreGroupIds): Builder
    {
        $sgTable = (new SupplierStoreGroup)->getTable();
        $q = Product::query()->whereIn('product_id', $productIds)
            ->whereHas('supplierStoreGroups', function ($sg) use ($sgTable) {
                $sg->where("{$sgTable}.del_flag", SupplierStoreGroup::STATUS_ACTIVE);
            });

        if ($allowedSupplierStoreGroupIds === []) {
            return $q;
        }

        return $q->whereDoesntHave('supplierStoreGroups', function ($sg) use ($allowedSupplierStoreGroupIds, $sgTable) {
            $sg->whereIn("{$sgTable}.supplier_store_group_id", $allowedSupplierStoreGroupIds)
                ->where("{$sgTable}.del_flag", SupplierStoreGroup::STATUS_ACTIVE);
        });
    }

    /**
     * @param  list<int>  $allowedSupplierStoreGroupIds
     */
    public static function productIdPassesCatalogScope(int $productId, array $allowedSupplierStoreGroupIds): bool
    {
        return Product::query()
            ->whereKey($productId)
            ->tap(fn (Builder $q) => self::constrainProductQueryForCatalog($q, $allowedSupplierStoreGroupIds))
            ->exists();
    }
}
