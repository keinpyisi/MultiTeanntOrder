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
        Schema::create('supplier_store_group_has_product', function (Blueprint $table) {
            $table->id('ssghp_id');
            $table->unsignedBigInteger('supplier_store_group_id')->comment('納品先店舗グループID');
            $table->unsignedBigInteger('product_id')->comment('商品ID');
            $table->boolean('del_flag')->default(0)->comment('削除フラグ');
            $table->timestamps();

            $table->foreign('supplier_store_group_id', 'fk_ssghp_ssg_id')
                ->references('supplier_store_group_id')
                ->on('supplier_store_group')
                ->onDelete('cascade');

            $table->foreign('product_id', 'fk_ssghp_product_id')
                ->references('product_id')
                ->on('product')
                ->onDelete('cascade');

            $table->index(['supplier_store_group_id', 'product_id'], 'idx_ssghp_ssg_product');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('supplier_store_group_has_product');
    }
};
