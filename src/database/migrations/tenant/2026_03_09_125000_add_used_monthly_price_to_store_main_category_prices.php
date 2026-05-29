<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Add used_monthly_price to store_main_category_prices (for tenants that ran the create migration before this column existed).
     */
    public function up(): void
    {
        $table = 'store_main_category_prices';
        if (! Schema::hasColumn($table, 'used_monthly_price')) {
            Schema::table($table, function (Blueprint $t) {
                $t->integer('used_monthly_price')->default(0)->after('price')->comment('当該カテゴリの月間使用額');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('store_main_category_prices', 'used_monthly_price')) {
            Schema::table('store_main_category_prices', fn (Blueprint $t) => $t->dropColumn('used_monthly_price'));
        }
    }
};
