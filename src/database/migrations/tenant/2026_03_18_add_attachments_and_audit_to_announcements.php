<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            // 添付ファイル（JSON配列: [{name, path, mime, size}]）
            $table->json('attachments')->nullable()->comment('添付ファイルメタデータ(JSON)');
            // 作成・更新ユーザー名（非正規化、表示用）
            $table->string('created_by')->nullable()->comment('作成ユーザー名');
            $table->string('updated_by')->nullable()->comment('更新ユーザー名');
            // 通知する（デフォルトOFF）
            $table->boolean('send_notification')->default(false)->comment('通知の有無');
        });
    }

    public function down(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->dropColumn(['attachments', 'created_by', 'updated_by', 'send_notification']);
        });
    }
};
