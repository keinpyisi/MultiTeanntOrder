<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Performance optimization for product_main_categories table:
     * - Add index on code for faster lookups by code
     * - Add index on is_active for filtered queries
     * - Add index on type for type-specific queries
     * - Add composite index on (is_active, type, sort_order) for form_list queries
     * - Add index on updated_at for version checking
     */
    public function up(): void
    {
        Schema::table('product_main_categories', function (Blueprint $table) {
            // Single column indexes
            $table->index('code', 'idx_pmc_code');
            $table->index('is_active', 'idx_pmc_is_active');
            $table->index('type', 'idx_pmc_type');
            $table->index('updated_at', 'idx_pmc_updated_at');

            // Composite index for common query pattern (form_list)
            // WHERE is_active = true AND type = ? ORDER BY sort_order
            $table->index(['is_active', 'type', 'sort_order'], 'idx_pmc_active_type_sort');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_main_categories', function (Blueprint $table) {
            $table->dropIndex('idx_pmc_code');
            $table->dropIndex('idx_pmc_is_active');
            $table->dropIndex('idx_pmc_type');
            $table->dropIndex('idx_pmc_updated_at');
            $table->dropIndex('idx_pmc_active_type_sort');
        });
    }
};
