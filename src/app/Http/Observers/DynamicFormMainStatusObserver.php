<?php

namespace App\Http\Observers;

use App\Models\Tenant\Back\DynamicFormMainStatus;
use App\Support\DynamicFormCache;
use Illuminate\Support\Facades\DB;

class DynamicFormMainStatusObserver
{
    public function created(DynamicFormMainStatus $dept): void
    {
        DB::afterCommit(fn () => DynamicFormCache::bump());
    }

    public function updated(DynamicFormMainStatus $dept): void
    {
        DB::afterCommit(fn () => DynamicFormCache::bump());
    }

    public function deleted(DynamicFormMainStatus $dept): void
    {
        DB::afterCommit(fn () => DynamicFormCache::bump());
    }

    public function restored(DynamicFormMainStatus $dept): void
    {
        DB::afterCommit(fn () => DynamicFormCache::bump());
    }

    public function forceDeleted(DynamicFormMainStatus $dept): void
    {
        DB::afterCommit(fn () => DynamicFormCache::bump());
    }
}
