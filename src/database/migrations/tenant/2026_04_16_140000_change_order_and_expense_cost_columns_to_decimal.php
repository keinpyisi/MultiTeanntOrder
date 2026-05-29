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
        Schema::table('order', function (Blueprint $table) {
            $table->decimal('estimate_posting_cost', 15, 2)->default(0)->change();
            $table->decimal('estimate_printing_cost', 15, 2)->default(0)->change();
            $table->decimal('estimate_delivery_cost', 15, 2)->default(0)->change();
            $table->decimal('total_estimate_cost', 15, 2)->default(0)->change();
            $table->decimal('posting_cost', 15, 2)->default(0)->change();
            $table->decimal('printing_cost', 15, 2)->default(0)->change();
            $table->decimal('delivery_cost', 15, 2)->default(0)->change();
            $table->decimal('total_cost', 15, 2)->default(0)->change();
            $table->decimal('estimate_product_cost', 15, 2)->default(0)->change();
            $table->decimal('total_product_cost', 15, 2)->default(0)->change();
            $table->decimal('total_tax', 15, 2)->default(0)->change();
        });

        if (Schema::hasTable('expense')) {
            Schema::table('expense', function (Blueprint $table) {
                $table->decimal('estimate_posting_cost', 15, 2)->nullable()->change();
                $table->decimal('estimate_printing_cost', 15, 2)->nullable()->change();
                $table->decimal('estimate_delivery_cost', 15, 2)->nullable()->change();
                $table->decimal('total_estimate_cost', 15, 2)->nullable()->change();
                $table->decimal('posting_cost', 15, 2)->nullable()->change();
                $table->decimal('printing_cost', 15, 2)->nullable()->change();
                $table->decimal('delivery_cost', 15, 2)->nullable()->change();
                $table->decimal('total_cost', 15, 2)->nullable()->change();
                $table->decimal('estimate_product_cost', 15, 2)->nullable()->change();
                $table->decimal('total_product_cost', 15, 2)->nullable()->change();
                $table->decimal('total_tax', 15, 2)->nullable()->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order', function (Blueprint $table) {
            $table->integer('estimate_posting_cost')->default(0)->change();
            $table->integer('estimate_printing_cost')->default(0)->change();
            $table->integer('estimate_delivery_cost')->default(0)->change();
            $table->integer('total_estimate_cost')->default(0)->change();
            $table->integer('posting_cost')->default(0)->change();
            $table->integer('printing_cost')->default(0)->change();
            $table->integer('delivery_cost')->default(0)->change();
            $table->integer('total_cost')->default(0)->change();
            $table->integer('estimate_product_cost')->default(0)->change();
            $table->integer('total_product_cost')->default(0)->change();
            $table->integer('total_tax')->default(0)->change();
        });

        if (Schema::hasTable('expense')) {
            Schema::table('expense', function (Blueprint $table) {
                $table->integer('estimate_posting_cost')->nullable()->change();
                $table->integer('estimate_printing_cost')->nullable()->change();
                $table->integer('estimate_delivery_cost')->nullable()->change();
                $table->integer('total_estimate_cost')->nullable()->change();
                $table->integer('posting_cost')->nullable()->change();
                $table->integer('printing_cost')->nullable()->change();
                $table->integer('delivery_cost')->nullable()->change();
                $table->integer('total_cost')->nullable()->change();
                $table->integer('estimate_product_cost')->nullable()->change();
                $table->integer('total_product_cost')->nullable()->change();
                $table->integer('total_tax')->nullable()->change();
            });
        }
    }
};
