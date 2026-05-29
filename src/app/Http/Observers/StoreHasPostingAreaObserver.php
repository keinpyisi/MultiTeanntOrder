<?php

namespace App\Http\Observers;

use App\Models\Tenant\Back\StoreHasPostingArea;
use App\Support\StoreCache;
use Illuminate\Support\Facades\DB;

class StoreHasPostingAreaObserver
{
    public function created(StoreHasPostingArea $m)
    {
        DB::afterCommit(fn () => StoreCache::bump());
    }

    public function updated(StoreHasPostingArea $m)
    {
        DB::afterCommit(fn () => StoreCache::bump());
    }

    public function deleted(StoreHasPostingArea $m)
    {
        DB::afterCommit(fn () => StoreCache::bump());
    }

    public function restored(StoreHasPostingArea $m)
    {
        DB::afterCommit(fn () => StoreCache::bump());
    }

    public function forceDeleted(StoreHasPostingArea $m)
    {
        DB::afterCommit(fn () => StoreCache::bump());
    }
}
