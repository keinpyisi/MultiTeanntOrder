<?php

namespace App\Http\Traits;

use App\Support\ExpenseCategoryCache;
use Throwable;

trait TouchesExpenseTrendCache
{
    /**
     * Bump the monthly-cost-by-category cache version
     * whenever related models change.
     */
    protected function touchExpenseTrendCache(string $reason = '', ?int $id = null): void
    {
        try {
            ExpenseCategoryCache::bump();

            // Optional: debug log (you can remove if noisy)
            //   log_message('Expense monthly trend cache bumped.', [
            //     'reason' => $reason,
            //     'id' => $id,
            //   ]);
        } catch (Throwable $e) {
            // Never break the app because of cache bump failure
            log_message('Failed to bump expense monthly trend cache.', [
                'reason' => $reason,
                'id' => $id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
