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
        Schema::table('supplier_store_group', function (Blueprint $table) {
            // Remove unique constraint to allow multiple groups per supplier
            // Try both common column names used in the codebase
            if (Schema::hasColumn('supplier_store_group', 'supplier_supplier_id')) {
                $table->dropUnique(['supplier_supplier_id']);
            }
            if (Schema::hasColumn('supplier_store_group', 'supplier_id')) {
                $table->dropUnique(['supplier_id']);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('supplier_store_group', function (Blueprint $table) {
            if (Schema::hasColumn('supplier_store_group', 'supplier_supplier_id')) {
                $table->unique('supplier_supplier_id');
            } elseif (Schema::hasColumn('supplier_store_group', 'supplier_id')) {
                $table->unique('supplier_id');
            }
        });
    }
};
