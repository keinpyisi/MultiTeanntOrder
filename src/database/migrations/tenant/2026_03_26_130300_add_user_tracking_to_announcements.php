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
        Schema::table('announcements', function (Blueprint $table) {
            $table->unsignedBigInteger('created_user_id')->nullable()->after('updated_by')->comment('作成ユーザーID');
            $table->unsignedBigInteger('updated_user_id')->nullable()->after('created_user_id')->comment('更新ユーザーID');
            $table->json('created_user_product_main_categories_id')->nullable()->after('updated_user_id')->comment('作成ユーザーの商品メインカテゴリID');
            $table->json('updated_user_product_main_categories_id')->nullable()->after('created_user_product_main_categories_id')->comment('更新ユーザーの商品メインカテゴリID');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->dropColumn([
                'created_user_id',
                'updated_user_id',
                'created_user_product_main_categories_id',
                'updated_user_product_main_categories_id',
            ]);
        });
    }
};
