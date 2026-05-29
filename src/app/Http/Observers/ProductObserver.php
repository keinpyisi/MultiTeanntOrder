<?php

namespace App\Http\Observers;

use App\Http\Traits\TouchesExpenseTrendCache;
use App\Models\Tenant\Back\Product;
use App\Support\ProductCache;
use Illuminate\Support\Facades\DB;

class ProductObserver
{
    use TouchesExpenseTrendCache;

    public function created(Product $dept): void
    {
        DB::afterCommit(fn () => ProductCache::bump());
    }

    public function updated(Product $product): void
    {
        if ($product->wasChanged(['del_flag'])) {
            $this->touchExpenseTrendCache('Product.updated', $product->product_id);
        }
        DB::afterCommit(fn () => ProductCache::bump());
    }

    public function deleted(Product $dept): void
    {
        DB::afterCommit(fn () => ProductCache::bump());
    }

    public function restored(Product $dept): void
    {
        DB::afterCommit(fn () => ProductCache::bump());
    }

    public function forceDeleted(Product $dept): void
    {
        DB::afterCommit(fn () => ProductCache::bump());
    }
}
