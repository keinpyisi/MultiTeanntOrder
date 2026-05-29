<?php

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
        Schema::create('announcements', function (Blueprint $table) {
            $table->id('announcement_id')->comment('お知らせID');
            $table->string('title')->comment('タイトル');
            $table->text('content')->comment('内容(HTML)');
            $table->boolean('is_published')->default(false)->comment('公開フラグ');
            $table->dateTime('published_at')->nullable()->comment('公開日時');
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();
        });

        DB::statement("COMMENT ON TABLE announcements IS 'お知らせ管理テーブル'");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('announcements');
    }
};
