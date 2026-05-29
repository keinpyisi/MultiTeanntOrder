<?php

namespace App\Http\Observers;

use App\Http\Traits\TouchesExpenseTrendCache;
use App\Models\Tenant\Back\StoreGroup;
use App\Support\StoreCache;
use Illuminate\Support\Facades\DB;

class StoreGroupObserver
{
    use TouchesExpenseTrendCache;

    public function created(StoreGroup $group)
    {
        $this->touchExpenseTrendCache('StoreGroup.created', $group->store_group_id);
        DB::afterCommit(fn () => StoreCache::bump());
    }

    public function updated(StoreGroup $group)
    {
        if ($group->wasChanged(['group_name', 'note', 'del_flag'])) {
            $this->touchExpenseTrendCache('StoreGroup.updated', $group->store_group_id);
        }
        DB::afterCommit(fn () => StoreCache::bump());
    }

    public function deleted(StoreGroup $group)
    {
        $this->touchExpenseTrendCache('StoreGroup.deleted', $group->store_group_id);
        DB::afterCommit(fn () => StoreCache::bump());
    }

    public function restored(StoreGroup $group)
    {
        $this->touchExpenseTrendCache('StoreGroup.restored', $group->store_group_id);
        DB::afterCommit(fn () => StoreCache::bump());
    }

    public function forceDeleted(StoreGroup $group)
    {
        $this->touchExpenseTrendCache('StoreGroup.forceDeleted', $group->store_group_id);
        DB::afterCommit(fn () => StoreCache::bump());
    }
}
