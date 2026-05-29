<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cart', function (Blueprint $table) {
            $table->string('product_name_snapshot')->nullable()->after('tax_rate_at_add');
            $table->string('product_cd_snapshot')->nullable()->after('product_name_snapshot');
            $table->string('size_snapshot')->nullable()->after('product_cd_snapshot');
            $table->integer('lots_snapshot')->nullable()->after('size_snapshot');
            $table->string('category_name_snapshot')->nullable()->after('lots_snapshot');
            $table->integer('max_day_snapshot')->nullable()->after('category_name_snapshot');
        });
    }

    public function down(): void
    {
        Schema::table('cart', function (Blueprint $table) {
            $table->dropColumn([
                'product_name_snapshot',
                'product_cd_snapshot',
                'size_snapshot',
                'lots_snapshot',
                'category_name_snapshot',
                'max_day_snapshot',
            ]);
        });
    }
};
