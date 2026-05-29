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
        Schema::table('store_group', function (Blueprint $table) {
            $table->string('type', 1)->default('B')->after('group_name')->comment('A:月割, B:日割');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('store_group', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};
