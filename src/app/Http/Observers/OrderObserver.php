<?php

namespace App\Http\Observers;

use App\Http\Traits\TouchesExpenseTrendCache;
use App\Models\Tenant\Back\Order;

class OrderObserver
{
    use TouchesExpenseTrendCache;

    public function created(Order $order): void
    {
        $this->touchExpenseTrendCache('order.created', $order->order_id);
    }

    public function updated(Order $order): void
    {
        // If flags or ordering date changed we re-aggregate
        if ($order->wasChanged(['del_flag', 'created_at'])) {
            $this->touchExpenseTrendCache('order.updated', $order->order_id);
        }
    }

    public function deleted(Order $order): void
    {
        $this->touchExpenseTrendCache('order.deleted', $order->order_id);
    }

    public function restored(Order $order): void
    {
        $this->touchExpenseTrendCache('order.restored', $order->order_id);
    }

    public function forceDeleted(Order $order): void
    {
        $this->touchExpenseTrendCache('order.forceDeleted', $order->order_id);
    }
}
