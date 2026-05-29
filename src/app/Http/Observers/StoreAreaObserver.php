<?php

namespace App\Http\Observers;

use App\Http\Traits\TouchesExpenseTrendCache;
use App\Models\Tenant\Back\StoreArea;
use App\Support\StoreCache;
use Illuminate\Support\Facades\DB;

class StoreAreaObserver
{
    use TouchesExpenseTrendCache;

    public function created(StoreArea $m)
    {
        DB::afterCommit(fn () => StoreCache::bump());
    }

    public function updated(StoreArea $area)
    {
        if ($area->wasChanged(['store_area_name', 'del_flag'])) {
            $this->touchExpenseTrendCache('StoreArea.updated', $area->store_area_id);
        }
        DB::afterCommit(fn () => StoreCache::bump());
    }

    public function deleted(StoreArea $area)
    {
        $this->touchExpenseTrendCache('StoreArea.deleted', $area->store_area_id);
        DB::afterCommit(fn () => StoreCache::bump());
    }

    public function restored(StoreArea $area)
    {
        $this->touchExpenseTrendCache('StoreArea.restored', $area->store_area_id);
        DB::afterCommit(fn () => StoreCache::bump());
    }

    public function forceDeleted(StoreArea $m)
    {
        DB::afterCommit(fn () => StoreCache::bump());
    }
}
