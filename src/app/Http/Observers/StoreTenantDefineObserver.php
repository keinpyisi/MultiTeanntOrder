<?php

namespace App\Http\Observers;

use App\Models\Tenant\Back\StoreTenantDefine;
use App\Support\StoreCache;
use Illuminate\Support\Facades\DB;

class StoreTenantDefineObserver
{
    public function created(StoreTenantDefine $m)
    {
        DB::afterCommit(fn () => StoreCache::bump());
    }

    public function updated(StoreTenantDefine $m)
    {
        DB::afterCommit(fn () => StoreCache::bump());
    }

    public function deleted(StoreTenantDefine $m)
    {
        DB::afterCommit(fn () => StoreCache::bump());
    }

    public function restored(StoreTenantDefine $m)
    {
        DB::afterCommit(fn () => StoreCache::bump());
    }

    public function forceDeleted(StoreTenantDefine $m)
    {
        DB::afterCommit(fn () => StoreCache::bump());
    }
}
