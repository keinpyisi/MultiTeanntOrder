<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('store_main_category_prices', function (Blueprint $table) {
            $table->char('year_month', 7)->after('product_main_category_id')->nullable()->comment('計上月 (YYYY-MM)');

            // Drop old unique constraint
            // The name was store_main_category_prices_store_main_unique
            $table->dropUnique('store_main_category_prices_store_main_unique');

            // Add new unique constraint
            $table->unique(['store_store_id', 'product_main_category_id', 'year_month'], 'store_main_cat_year_month_unique');
        });

        // Update existing rows to current year-month
        $now = now()->format('Y-m');
        DB::table('store_main_category_prices')->whereNull('year_month')->update(['year_month' => $now]);

        Schema::table('store_main_category_prices', function (Blueprint $table) {
            $table->char('year_month', 7)->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('store_main_category_prices', function (Blueprint $table) {
            $table->dropUnique('store_main_cat_year_month_unique');
            $table->dropColumn('year_month');
            $table->unique(['store_store_id', 'product_main_category_id'], 'store_main_category_prices_store_main_unique');
        });
    }
};
