<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * New rows on product_has_prices default price_type to sale (販売商品).
     * Existing rows are unchanged.
     */
    public function up(): void
    {
        if (Schema::hasTable('product_has_prices') && Schema::hasColumn('product_has_prices', 'price_type')) {
            Schema::table('product_has_prices', function (Blueprint $table) {
                $table->string('price_type', 20)->default('sale')->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('product_has_prices') && Schema::hasColumn('product_has_prices', 'price_type')) {
            Schema::table('product_has_prices', function (Blueprint $table) {
                $table->string('price_type', 20)->default('tier')->change();
            });
        }
    }
};
