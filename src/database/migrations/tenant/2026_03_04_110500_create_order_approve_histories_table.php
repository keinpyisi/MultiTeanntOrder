<?php

use App\Models\Tenant\Back\Order;
use App\Models\Tenant\Back\Store;
use App\Models\Tenant\Back\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('order_approve_histories', function (Blueprint $table) {
            $table->id('order_approve_history_id')->comment('履歴ID');
            $table->foreignIdFor(Order::class)->comment('注文ID');
            $table->foreignIdFor(Store::class)->nullable()->comment('店舗ID');
            $table->foreignIdFor(User::class)->comment('ユーザーID');
            $table->string('status_name')->nullable()->comment('アクション時のステータス名');
            $table->text('remarks')->nullable()->comment('コメント/理由');
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });

        DB::statement("COMMENT ON TABLE order_approve_histories IS '注文の承認・却下履歴管理履歴'");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('order_approve_histories');
    }
};
