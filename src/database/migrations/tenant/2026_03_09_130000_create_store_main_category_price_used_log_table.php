<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Logs changes to used_monthly_price on store_main_category_prices for audit.
     */
    public function up(): void
    {
        Schema::create('store_main_category_price_used_log', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('store_main_category_price_id')->comment('店舗×メインカテゴリ価格ID');
            $table->integer('old_used_monthly_price')->default(0)->comment('変更前の使用額');
            $table->integer('new_used_monthly_price')->default(0)->comment('変更後の使用額');
            $table->unsignedBigInteger('user_id')->nullable()->comment('変更者ユーザーID');
            $table->timestamps();

            $table->foreign('store_main_category_price_id', 'smcp_used_log_price_id_foreign')
                ->references('id')
                ->on('store_main_category_prices')
                ->cascadeOnDelete();
        });

        DB::statement("COMMENT ON TABLE store_main_category_price_used_log IS '店舗×メインカテゴリ別使用額変更ログ'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('store_main_category_price_used_log');
    }
};
