<?php

namespace App\Http\Observers;

use App\Models\Tenant\Back\DynamicFormField;
use App\Support\DynamicFormCache;
use Illuminate\Support\Facades\DB;

class DynamicFormFieldsObserver
{
    public function created(DynamicFormField $dept): void
    {
        DB::afterCommit(fn () => DynamicFormCache::bump());
    }

    public function updated(DynamicFormField $dept): void
    {
        DB::afterCommit(fn () => DynamicFormCache::bump());
    }

    public function deleted(DynamicFormField $dept): void
    {
        DB::afterCommit(fn () => DynamicFormCache::bump());
    }

    public function restored(DynamicFormField $dept): void
    {
        DB::afterCommit(fn () => DynamicFormCache::bump());
    }

    public function forceDeleted(DynamicFormField $dept): void
    {
        DB::afterCommit(fn () => DynamicFormCache::bump());
    }
}
