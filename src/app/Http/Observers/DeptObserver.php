<?php

namespace App\Http\Observers;

use App\Models\Tenant\Back\Dept;
use App\Support\DeptCache;
use Illuminate\Support\Facades\DB;

class DeptObserver
{
    public function created(Dept $dept): void
    {
        DB::afterCommit(fn () => DeptCache::bump());
    }

    public function updated(Dept $dept): void
    {
        DB::afterCommit(fn () => DeptCache::bump());
    }

    public function deleted(Dept $dept): void
    {
        DB::afterCommit(fn () => DeptCache::bump());
    }

    public function restored(Dept $dept): void
    {
        DB::afterCommit(fn () => DeptCache::bump());
    }

    public function forceDeleted(Dept $dept): void
    {
        DB::afterCommit(fn () => DeptCache::bump());
    }
}
