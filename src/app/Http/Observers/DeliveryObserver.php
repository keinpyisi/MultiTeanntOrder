<?php

namespace App\Http\Observers;

use App\Support\DeliveryCache;
use Illuminate\Support\Facades\DB;

class DeliveryObserver
{
    public function created($dept): void
    {
        DB::afterCommit(fn () => DeliveryCache::bump());
    }

    public function updated($dept): void
    {
        DB::afterCommit(fn () => DeliveryCache::bump());
    }

    public function deleted($dept): void
    {
        DB::afterCommit(fn () => DeliveryCache::bump());
    }

    public function restored($dept): void
    {
        DB::afterCommit(fn () => DeliveryCache::bump());
    }

    public function forceDeleted($dept): void
    {
        DB::afterCommit(fn () => DeliveryCache::bump());
    }
}
