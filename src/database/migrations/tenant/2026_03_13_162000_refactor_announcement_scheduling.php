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
        Schema::table('announcements', function (Blueprint $table) {
            $table->dateTime('start_date')->nullable()->comment('公開開始日時');
            $table->dateTime('end_date')->nullable()->comment('公開終了日時');
            $table->string('importance')->default('normal')->comment('重要度(normal, high)');
        });

        // Migrate existing published_at to start_date
        DB::statement('UPDATE announcements SET start_date = published_at');

        Schema::table('announcements', function (Blueprint $table) {
            $table->dropColumn('published_at');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->dateTime('published_at')->nullable()->comment('公開日時');
        });

        // Move start_date back to published_at
        DB::statement('UPDATE announcements SET published_at = start_date');

        Schema::table('announcements', function (Blueprint $table) {
            $table->dropColumn(['start_date', 'end_date', 'importance']);
        });
    }
};
