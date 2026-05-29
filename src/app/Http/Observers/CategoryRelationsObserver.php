<?php

namespace App\Http\Observers;

use App\Http\Traits\TouchesExpenseTrendCache;
use App\Models\Tenant\Back\CategoryRelations;
use App\Support\CategoryCache;

class CategoryRelationsObserver
{
    use TouchesExpenseTrendCache;

    public function created(CategoryRelations $rel): void
    {
        CategoryCache::bump();
        $this->touchExpenseTrendCache('category_relations.created', $rel->cat_relation_id);
    }

    public function updated(CategoryRelations $rel): void
    {
        CategoryCache::bump();
        if ($rel->wasChanged(['category_id', 'parent_category_id', 'child_category_id', 'del_flag'])) {
            $this->touchExpenseTrendCache('category_relations.updated', $rel->cat_relation_id);
        }
    }

    public function deleted(CategoryRelations $rel): void
    {
        CategoryCache::bump();
        $this->touchExpenseTrendCache('category_relations.deleted', $rel->cat_relation_id);
    }

    public function restored(CategoryRelations $rel): void
    {
        CategoryCache::bump();
        $this->touchExpenseTrendCache('category_relations.restored', $rel->cat_relation_id);
    }

    public function forceDeleted(CategoryRelations $rel): void
    {
        CategoryCache::bump();
        $this->touchExpenseTrendCache('category_relations.forceDeleted', $rel->cat_relation_id);
    }
}
