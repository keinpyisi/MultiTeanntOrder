<?php

use App\Models\Tenant\Back\ProductMainCategory;
use App\Models\Tenant\Back\Store;
use App\Models\Tenant\Back\StoreMainCategoryPrice;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Migrate store.monthly_price and store.used_monthly_price into store_main_category_prices,
     * then drop monthly_price and used_monthly_price from store.
     * 予算 = monthly price (budget); used is now per category.
     */
    public function up(): void
    {
        $storeTable = (new Store)->getTable();
        $hasMonthlyPrice = Schema::hasColumn($storeTable, 'monthly_price');
        $hasUsedMonthlyPrice = Schema::hasColumn($storeTable, 'used_monthly_price');

        if ($hasMonthlyPrice || $hasUsedMonthlyPrice) {
            $mainCategoryIds = ProductMainCategory::orderBy('id')->pluck('id')->all();
            $stores = DB::table($storeTable)->get(['store_id', 'monthly_price', 'used_monthly_price']);

            foreach ($stores as $store) {
                $budget = $hasMonthlyPrice ? (int) ($store->monthly_price ?? 0) : 0;
                $used = $hasUsedMonthlyPrice ? (int) ($store->used_monthly_price ?? 0) : 0;
                if (count($mainCategoryIds) === 0) {
                    continue;
                }
                $first = true;
                foreach ($mainCategoryIds as $mainCatId) {
                    $usedForRow = $first ? $used : 0;
                    $first = false;
                    StoreMainCategoryPrice::updateOrCreate(
                        [
                            'store_store_id' => $store->store_id,
                            'product_main_category_id' => $mainCatId,
                        ],
                        [
                            'price' => $budget,
                            'used_monthly_price' => $usedForRow,
                        ]
                    );
                }
            }
        }

        Schema::table($storeTable, function (Blueprint $table) use ($hasMonthlyPrice, $hasUsedMonthlyPrice) {
            if ($hasMonthlyPrice) {
                $table->dropColumn('monthly_price');
            }
            if ($hasUsedMonthlyPrice) {
                $table->dropColumn('used_monthly_price');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $storeTable = (new Store)->getTable();

        Schema::table($storeTable, function (Blueprint $table) {
            if (! Schema::hasColumn($storeTable, 'monthly_price')) {
                $table->integer('monthly_price')->default(0)->after('store_hours')->comment('月間予算');
            }
            if (! Schema::hasColumn($storeTable, 'used_monthly_price')) {
                $table->integer('used_monthly_price')->default(0)->after('note')->comment('月間使用額');
            }
        });

        // Optionally backfill from store_main_category_prices (sum price per store, first row used)
        $rows = DB::table('store_main_category_prices')->get();
        $byStore = $rows->groupBy('store_store_id');
        foreach ($byStore as $storeId => $items) {
            $first = $items->first();
            $price = $first ? (int) $first->price : 0;
            $used = $items->sum('used_monthly_price');
            DB::table($storeTable)->where('store_id', $storeId)->update([
                'monthly_price' => $price,
                'used_monthly_price' => $used,
            ]);
        }
    }
};
