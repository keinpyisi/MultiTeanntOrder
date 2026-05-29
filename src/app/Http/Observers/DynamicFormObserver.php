<?php

namespace App\Http\Observers;

use App\Models\Tenant\Back\DynamicForm;
use App\Support\DynamicFormCache;
use Illuminate\Support\Facades\DB;

class DynamicFormObserver
{
    public function created(DynamicForm $dept): void
    {
        DB::afterCommit(fn () => DynamicFormCache::bump());
    }

    public function updated(DynamicForm $dept): void
    {
        DB::afterCommit(fn () => DynamicFormCache::bump());
    }

    public function deleted(DynamicForm $dept): void
    {
        DB::afterCommit(fn () => DynamicFormCache::bump());
    }

    public function restored(DynamicForm $dept): void
    {
        DB::afterCommit(fn () => DynamicFormCache::bump());
    }

    public function forceDeleted(DynamicForm $dept): void
    {
        DB::afterCommit(fn () => DynamicFormCache::bump());
    }
}
