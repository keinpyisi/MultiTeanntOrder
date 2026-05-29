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
        Schema::table('product_main_categories', function (Blueprint $table) {
            $table->boolean('import_to_expense')->default(true)->after('type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_main_categories', function (Blueprint $table) {
            $table->dropColumn('import_to_expense');
        });
    }
};
