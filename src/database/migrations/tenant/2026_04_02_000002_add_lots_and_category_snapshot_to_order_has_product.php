<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Adds lots and category snapshot fields to order_has_product table
     * to capture product lots and primary category at order creation time.
     */
    public function up(): void
    {
        // Skip if columns already exist (idempotent)
        if (Schema::hasColumn('order_has_product', 'lots') && Schema::hasColumn('order_has_product', 'category_name')) {
            return;
        }

        Schema::table('order_has_product', function (Blueprint $table) {
            if (! Schema::hasColumn('order_has_product', 'lots')) {
                $table->integer('lots')->nullable()->after('size')->comment('ロット数（スナップショット）');
            }
            if (! Schema::hasColumn('order_has_product', 'category_name')) {
                $table->string('category_name')->nullable()->after('lots')->comment('カテゴリー名（スナップショット）');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_has_product', function (Blueprint $table) {
            if (Schema::hasColumn('order_has_product', 'lots')) {
                $table->dropColumn('lots');
            }
            if (Schema::hasColumn('order_has_product', 'category_name')) {
                $table->dropColumn('category_name');
            }
        });
    }
};
