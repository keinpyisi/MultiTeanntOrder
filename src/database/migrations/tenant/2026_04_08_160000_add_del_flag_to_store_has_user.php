<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('store_has_user', 'del_flag')) {
            Schema::table('store_has_user', function (Blueprint $table) {
                $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('store_has_user', 'del_flag')) {
            Schema::table('store_has_user', function (Blueprint $table) {
                $table->dropColumn('del_flag');
            });
        }
    }
};
