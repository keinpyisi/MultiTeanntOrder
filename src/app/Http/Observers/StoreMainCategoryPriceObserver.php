<?php

namespace App\Http\Observers;

use App\Models\Tenant\Back\StoreMainCategoryPrice;
use App\Models\Tenant\Back\StoreMainCategoryPriceUsedLog;
use Illuminate\Support\Facades\Auth;

class StoreMainCategoryPriceObserver
{
    /**
     * Log used_monthly_price changes for audit.
     */
    public function updated(StoreMainCategoryPrice $model): void
    {
        if (! $model->wasChanged('used_monthly_price')) {
            return;
        }

        StoreMainCategoryPriceUsedLog::create([
            'store_main_category_price_id' => $model->id,
            'old_used_monthly_price' => (int) ($model->getOriginal('used_monthly_price') ?? 0),
            'new_used_monthly_price' => (int) $model->used_monthly_price,
            'user_id' => Auth::id(),
        ]);
    }
}
