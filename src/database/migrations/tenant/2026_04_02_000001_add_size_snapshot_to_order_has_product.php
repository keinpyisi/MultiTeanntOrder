<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Adds size snapshot field to order_has_product table
     * to capture the first/primary size of product at order creation time.
     */
    public function up(): void
    {
        // Skip if column already exists (idempotent)
        if (Schema::hasColumn('order_has_product', 'size')) {
            return;
        }

        Schema::table('order_has_product', function (Blueprint $table) {
            if (! Schema::hasColumn('order_has_product', 'size')) {
                $table->string('size')->nullable()->after('product_cd')->comment('サイズ（スナップショット）');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_has_product', function (Blueprint $table) {
            if (Schema::hasColumn('order_has_product', 'size')) {
                $table->dropColumn('size');
            }
        });
    }
};
