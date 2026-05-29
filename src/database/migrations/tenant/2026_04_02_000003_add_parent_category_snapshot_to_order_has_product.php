<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Adds parent_category_name snapshot field to order_has_product table
     * to capture parent category name at order creation time for expense conversion.
     */
    public function up(): void
    {
        // Skip if column already exists (idempotent)
        if (Schema::hasColumn('order_has_product', 'parent_category_name')) {
            return;
        }

        Schema::table('order_has_product', function (Blueprint $table) {
            $table->string('parent_category_name')->nullable()->after('category_name')->comment('親カテゴリー名（スナップショット）');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_has_product', function (Blueprint $table) {
            if (Schema::hasColumn('order_has_product', 'parent_category_name')) {
                $table->dropColumn('parent_category_name');
            }
        });
    }
};
