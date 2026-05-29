<?php

namespace App\Http\Observers;

use App\Http\Traits\TouchesExpenseTrendCache;
use App\Models\Tenant\Back\OrderHasProduct;

class OrderHasProductObserver
{
    use TouchesExpenseTrendCache;

    public function created(OrderHasProduct $line): void
    {
        $this->touchExpenseTrendCache('order_has_product.created', $line->product_order_id);
    }

    public function updated(OrderHasProduct $line): void
    {
        // If quantity/price/dates/del_flag changed → affect cost
        if ($line->wasChanged(['quantity', 'price', 'delivery_date', 'confirmed_delivery_date', 'del_flag'])) {
            $this->touchExpenseTrendCache('order_has_product.updated', $line->product_order_id);
        }
    }

    public function deleted(OrderHasProduct $line): void
    {
        $this->touchExpenseTrendCache('order_has_product.deleted', $line->product_order_id);
    }

    public function restored(OrderHasProduct $line): void
    {
        $this->touchExpenseTrendCache('order_has_product.restored', $line->product_order_id);
    }

    public function forceDeleted(OrderHasProduct $line): void
    {
        $this->touchExpenseTrendCache('order_has_product.forceDeleted', $line->product_order_id);
    }
}
