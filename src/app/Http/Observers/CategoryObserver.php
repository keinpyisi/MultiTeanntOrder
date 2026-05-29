<?php

namespace App\Http\Observers;

use App\Http\Traits\TouchesExpenseTrendCache;
use App\Models\Tenant\Back\Category;
use App\Support\CategoryCache;

class CategoryObserver
{
    use TouchesExpenseTrendCache;

    public function created(Category $category): void
    {
        CategoryCache::bump();
        $this->touchExpenseTrendCache('category.created', $category->category_id);
    }

    public function updated(Category $category): void
    {
        CategoryCache::bump();
        if ($category->wasChanged(['category_name', 'del_flag'])) {
            $this->touchExpenseTrendCache('category.updated', $category->category_id);
        }
    }

    public function deleted(Category $category): void
    {
        CategoryCache::bump();
        $this->touchExpenseTrendCache('category.deleted', $category->category_id);
    }

    public function restored(Category $category): void
    {
        CategoryCache::bump();
        $this->touchExpenseTrendCache('category.restored', $category->category_id);
    }

    public function forceDeleted(Category $category): void
    {
        CategoryCache::bump();
        $this->touchExpenseTrendCache('category.forceDeleted', $category->category_id);
    }
}
