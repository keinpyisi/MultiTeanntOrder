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
        if (Schema::hasTable('product') && ! Schema::hasColumn('product', 'pricing_rules')) {
            Schema::table('product', function (Blueprint $table) {
                $table->json('pricing_rules')->nullable()->after('rental_lead_time');
            });
        }

        if (Schema::hasTable('product_has_prices')) {
            Schema::table('product_has_prices', function (Blueprint $table) {
                if (! Schema::hasColumn('product_has_prices', 'price_type')) {
                    $table->string('price_type', 20)->default('tier')->after('max_day');
                }

                if (! Schema::hasColumn('product_has_prices', 'sort_order')) {
                    $table->integer('sort_order')->default(0)->after('price_type');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('product_has_prices')) {
            Schema::table('product_has_prices', function (Blueprint $table) {
                if (Schema::hasColumn('product_has_prices', 'sort_order')) {
                    $table->dropColumn('sort_order');
                }

                if (Schema::hasColumn('product_has_prices', 'price_type')) {
                    $table->dropColumn('price_type');
                }
            });
        }

        if (Schema::hasTable('product') && Schema::hasColumn('product', 'pricing_rules')) {
            Schema::table('product', function (Blueprint $table) {
                $table->dropColumn('pricing_rules');
            });
        }
    }
};
