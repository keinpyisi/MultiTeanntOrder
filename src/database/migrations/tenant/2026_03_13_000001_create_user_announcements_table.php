<?php

use App\Models\Tenant\Back\Announcement;
use App\Models\Tenant\Back\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('user_announcements', function (Blueprint $table) {
            $table->id('user_announcement_id')->comment('ID');
            $table->foreignIdFor(Announcement::class)->comment('お知らせID');
            $table->foreignIdFor(User::class)->comment('ユーザーID');
            $table->boolean('is_read')->default(false)->comment('既読フラグ');
            $table->dateTime('read_at')->nullable()->comment('既読日時');
            $table->timestamps();

            $table->unique(['announcement_announcement_id', 'user_id']);
        });

        Schema::table('announcements', function (Blueprint $table) {
            $table->string('target_type')->default('everyone')->after('content')->comment('送信先種別(everyone, store_group, user)');
        });

        DB::statement("COMMENT ON TABLE user_announcements IS 'お知らせ別既読管理'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->dropColumn('target_type');
        });
        Schema::dropIfExists('user_announcements');
    }
};
