<?php

namespace App\Http\Observers;

use App\Http\Traits\TouchesExpenseTrendCache;
use App\Models\Tenant\Back\ProductCategory;

class ProductCategoryObserver
{
    use TouchesExpenseTrendCache;

    public function created(ProductCategory $pc): void
    {
        $this->touchExpenseTrendCache('product_category.created', $pc->pcs_id);
    }

    public function updated(ProductCategory $pc): void
    {
        // If any category depth or del_flag changed
        if (
            $pc->wasChanged(['category_id_1', 'category_id_2', 'category_id_3', 'category_id_4', 'category_id_5', 'del_flag'])
        ) {
            $this->touchExpenseTrendCache('product_category.updated', $pc->pcs_id);
        }
    }

    public function deleted(ProductCategory $pc): void
    {
        $this->touchExpenseTrendCache('product_category.deleted', $pc->pcs_id);
    }

    public function restored(ProductCategory $pc): void
    {
        $this->touchExpenseTrendCache('product_category.restored', $pc->pcs_id);
    }

    public function forceDeleted(ProductCategory $pc): void
    {
        $this->touchExpenseTrendCache('product_category.forceDeleted', $pc->pcs_id);
    }
}
