<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('category', function (Blueprint $table) {
            $table->integer('display_order')->default(0)->after('category_name')->comment('表示順');
        });

        // Backfill display_order based on created_at
        $categories = DB::table('category')->orderBy('created_at')->get();
        foreach ($categories as $index => $category) {
            DB::table('category')
                ->where('category_id', $category->category_id)
                ->update(['display_order' => $index + 1]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('category', function (Blueprint $table) {
            $table->dropColumn('display_order');
        });
    }
};
