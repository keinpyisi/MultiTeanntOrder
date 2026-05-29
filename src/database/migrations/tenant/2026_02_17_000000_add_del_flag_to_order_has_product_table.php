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
        if (! Schema::hasColumn('order_has_product', 'del_flag')) {
            Schema::table('order_has_product', function (Blueprint $table) {
                $table->boolean('del_flag')->default(false)->after('product_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('order_has_product', 'del_flag')) {
            Schema::table('order_has_product', function (Blueprint $table) {
                $table->dropColumn('del_flag');
            });
        }
    }
};
