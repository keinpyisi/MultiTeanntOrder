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
        if (Schema::hasTable('store_group') && ! Schema::hasColumn('store_group', 'pricing_rules')) {
            Schema::table('store_group', function (Blueprint $table) {
                $table->json('pricing_rules')->nullable()->after('type');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('store_group') && Schema::hasColumn('store_group', 'pricing_rules')) {
            Schema::table('store_group', function (Blueprint $table) {
                $table->dropColumn('pricing_rules');
            });
        }
    }
};
