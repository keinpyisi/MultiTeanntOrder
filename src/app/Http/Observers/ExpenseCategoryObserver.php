<?php

namespace App\Http\Observers;

use App\Models\Tenant\Back\ExpenseCategory;
use App\Support\ExpenseCategoryCache;

class ExpenseCategoryObserver
{
    public function created(ExpenseCategory $model): void
    {
        ExpenseCategoryCache::bump();
    }

    public function updated(ExpenseCategory $model): void
    {
        ExpenseCategoryCache::bump();
    }

    public function deleted(ExpenseCategory $model): void
    {
        ExpenseCategoryCache::bump();
    }

    public function restored(ExpenseCategory $model): void
    {
        ExpenseCategoryCache::bump();
    }

    public function forceDeleted(ExpenseCategory $model): void
    {
        ExpenseCategoryCache::bump();
    }
}
