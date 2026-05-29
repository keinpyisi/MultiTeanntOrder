<?php

namespace App\Http\Observers;

use App\Models\Tenant\Back\Product;
use App\Models\Tenant\Back\ProductStatus;
use App\Support\ProductCache;
use Illuminate\Support\Facades\DB;

class ProductStatusObserver
{
    /**
     * Handle the ProductStatus "updated" event.
     */
    public function updated(ProductStatus $productStatus): void
    {
        // 1. Invalidate list-based caches (global bump)
        DB::afterCommit(fn () => ProductCache::bump());

        // 2. Invalidate individual product detail caches
        // We need to find all products using this status and bump their versions.
        $productIds = Product::where('product_status_product_status_id', $productStatus->product_status_id)->pluck('product_id')->toArray();

        // Perform bumping after commit to ensure DB changes are visible if resolver runs
        DB::afterCommit(function () use ($productIds) {
            foreach ($productIds as $pid) {
                ProductCache::pbump($pid);
            }
        });
    }

    /**
     * Handle the ProductStatus "deleted" event.
     */
    public function deleted(ProductStatus $productStatus): void
    {
        DB::afterCommit(fn () => ProductCache::bump());

        $productIds = Product::where('product_status_product_status_id', $productStatus->product_status_id)->pluck('product_id')->toArray();
        DB::afterCommit(function () use ($productIds) {
            foreach ($productIds as $pid) {
                ProductCache::pbump($pid);
            }
        });
    }
}
