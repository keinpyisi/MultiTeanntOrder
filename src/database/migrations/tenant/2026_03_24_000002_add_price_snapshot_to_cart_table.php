<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cart', function (Blueprint $table) {
            $table->decimal('unit_price_at_add', 15, 2)->nullable()->after('quantity');
            $table->decimal('tax_rate_at_add', 8, 4)->nullable()->after('unit_price_at_add');
        });
    }

    public function down(): void
    {
        Schema::table('cart', function (Blueprint $table) {
            $table->dropColumn(['unit_price_at_add', 'tax_rate_at_add']);
        });
    }
};
