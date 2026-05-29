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
        Schema::table('recent_activities', function (Blueprint $table) {
            $table->string('ip_address')->nullable()->after('user_id')->comment('IPアドレス');
            $table->unsignedBigInteger('target_id')->nullable()->after('ip_address')->comment('対象ID');
            $table->string('target_type')->nullable()->after('target_id')->comment('対象モデル');
            $table->index(['target_type', 'target_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('recent_activities', function (Blueprint $table) {
            $table->dropIndex(['target_type', 'target_id']);
            $table->dropColumn(['ip_address', 'target_id', 'target_type']);
        });
    }
};
