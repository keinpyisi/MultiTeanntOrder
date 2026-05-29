<?php

namespace App\Http\Observers;

use App\Http\Traits\TouchesExpenseTrendCache;
use App\Models\Tenant\Back\Tax;

class TaxObserver
{
    use TouchesExpenseTrendCache;

    /**
     * When a Tax row is created.
     * - Could become default tax
     * - Or used somewhere soon
     * → Invalidate expense trend cache.
     */
    public function created(Tax $tax): void
    {
        // No category_id on Tax → pass null
        $this->touchExpenseTrendCache('Tax.created', null);
    }

    /**
     * When a Tax row is updated.
     * - We only care if effective fields changed
     *   (name, percentage, or del_flag).
     */
    public function updated(Tax $tax): void
    {
        if ($tax->wasChanged(['tax_name', 'tax_percentage', 'del_flag'])) {
            $this->touchExpenseTrendCache('Tax.updated', null);
        }
    }

    /**
     * Soft delete (if you’re using soft deletes or del_flag).
     */
    public function deleted(Tax $tax): void
    {
        $this->touchExpenseTrendCache('Tax.deleted', null);
    }

    /**
     * Restore soft-deleted tax.
     */
    public function restored(Tax $tax): void
    {
        $this->touchExpenseTrendCache('Tax.restored', null);
    }

    /**
     * Hard delete.
     */
    public function forceDeleted(Tax $tax): void
    {
        $this->touchExpenseTrendCache('Tax.forceDeleted', null);
    }
}
