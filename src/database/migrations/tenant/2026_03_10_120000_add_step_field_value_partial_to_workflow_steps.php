<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Add "partial" status name for order-level display when some (but not all) lines are approved.
     * Used in approve_reject instead of hardcoded '一部承認' / '出荷一部承認'.
     */
    public function up(): void
    {
        Schema::table('workflow_steps', function (Blueprint $table) {
            if (! Schema::hasColumn('workflow_steps', 'step_field_value_partial')) {
                $table->string('step_field_value_partial')->nullable()->after('step_field_value_reject');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('workflow_steps', function (Blueprint $table) {
            if (Schema::hasColumn('workflow_steps', 'step_field_value_partial')) {
                $table->dropColumn('step_field_value_partial');
            }
        });
    }
};
