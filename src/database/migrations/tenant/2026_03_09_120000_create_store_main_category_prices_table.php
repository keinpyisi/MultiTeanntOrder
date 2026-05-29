<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Links Store and Product Main Category with a single price per (store, main_category).
     * One store can have many main categories; each pair has one price.
     */
    public function up(): void
    {
        Schema::create('store_main_category_prices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('store_store_id')->comment('店舗ID');
            $table->unsignedBigInteger('product_main_category_id')->comment('メインカテゴリID');
            $table->integer('price')->default(0)->comment('店舗×メインカテゴリ別予算（月額）');
            $table->integer('used_monthly_price')->default(0)->comment('当該カテゴリの月間使用額');
            $table->timestamps();

            $table->unique(['store_store_id', 'product_main_category_id'], 'store_main_category_prices_store_main_unique');

            $table->foreign('store_store_id', 'store_main_category_prices_store_foreign')
                ->references('store_id')
                ->on('store')
                ->cascadeOnDelete();

            $table->foreign('product_main_category_id', 'store_main_category_prices_main_category_foreign')
                ->references('id')
                ->on('product_main_categories')
                ->cascadeOnDelete();
        });

        DB::statement("COMMENT ON TABLE store_main_category_prices IS '店舗×メインカテゴリ別価格（1対1）'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('store_main_category_prices');
    }
};
