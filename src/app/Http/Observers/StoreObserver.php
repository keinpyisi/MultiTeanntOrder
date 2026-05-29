<?php

namespace App\Http\Observers;

use App\Http\Traits\TouchesExpenseTrendCache;
use App\Models\Tenant\Back\Store;
use App\Support\StoreCache;
use Illuminate\Support\Facades\DB;

class StoreObserver
{
    use TouchesExpenseTrendCache;

    public function created(Store $m)
    {
        DB::afterCommit(fn () => StoreCache::bump());
    }

    public function updated(Store $store)
    {
        if ($store->wasChanged(['store_name', 'store_official_name', 'store_area_store_area_id', 'del_flag'])) {
            $this->touchExpenseTrendCache('Store.updated', $store->store_id);
        }
        DB::afterCommit(fn () => StoreCache::bump());
    }

    public function deleted(Store $m)
    {
        DB::afterCommit(fn () => StoreCache::bump());
    }

    public function restored(Store $m)
    {
        DB::afterCommit(fn () => StoreCache::bump());
    }

    public function forceDeleted(Store $m)
    {
        DB::afterCommit(fn () => StoreCache::bump());
    }
}
