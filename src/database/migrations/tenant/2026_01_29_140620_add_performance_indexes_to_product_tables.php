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
        Schema::table('product', function (Blueprint $table) {
            // Index for sorting by updated_at filtered by status (common pattern)
            $table->index(['product_status_product_status_id', 'updated_at'], 'idx_p_status_upd');

            // Index for supplier filtering
            $table->index('supplier_supplier_id', 'idx_p_supplier');

            // Check for index existence using raw SQL for Postgres (since Doctrine is missing/failing)
            $exists = DB::table('pg_indexes')
                ->where('tablename', 'product')
                ->where(function ($q) {
                    $q->where('indexname', 'product_product_cd_index')
                        ->orWhere('indexname', 'product_product_cd_unique');
                })
                ->exists();

            if (! $exists) {
                $table->index('product_cd');
            }
        });

        Schema::table('category_relationships', function (Blueprint $table) {
            // Index for BFS traversal in category expansion
            $table->index(['parent_category_id', 'category_id'], 'idx_cat_rel_parent_child');
        });

        // Optional: Index for JSON type column on product_status if driver supports it
        // Note: Generic JSON indexing in Laravel/MySQL/Postgres varies.
        // We'll skip complex GIN indexes to avoid driver specific issues unless we are sure.
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product', function (Blueprint $table) {
            $table->dropIndex('idx_product_status_updated');
            $table->dropIndex('idx_product_supplier');
            // We don't drop product_cd index as we conditionally added it
        });

        Schema::table('category_relationships', function (Blueprint $table) {
            $table->dropIndex('idx_cat_rel_parent_child');
        });
    }
};
