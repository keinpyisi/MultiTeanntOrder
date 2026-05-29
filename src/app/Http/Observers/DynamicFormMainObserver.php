<?php

namespace App\Http\Observers;

use App\Models\Tenant\Back\DynamicFormMain;
use App\Support\DynamicFormCache;
use Illuminate\Support\Facades\DB;

class DynamicFormMainObserver
{
    public function created(DynamicFormMain $dept): void
    {
        DB::afterCommit(fn () => DynamicFormCache::bump());
    }

    public function updated(DynamicFormMain $dept): void
    {
        DB::afterCommit(fn () => DynamicFormCache::bump());
    }

    public function deleted(DynamicFormMain $dept): void
    {
        DB::afterCommit(fn () => DynamicFormCache::bump());
    }

    public function restored(DynamicFormMain $dept): void
    {
        DB::afterCommit(fn () => DynamicFormCache::bump());
    }

    public function forceDeleted(DynamicFormMain $dept): void
    {
        DB::afterCommit(fn () => DynamicFormCache::bump());
    }
}
