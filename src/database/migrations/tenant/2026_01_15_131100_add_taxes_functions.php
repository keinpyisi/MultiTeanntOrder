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
        //
        Schema::table('tax', function (Blueprint $table) {
            $table->string('tax_type', 20)->default('exclusive'); // exclusive|inclusive
            $table->string('rounding_mode', 20)->default('round'); // round|ceil|floor|bankers
            $table->unsignedInteger('rounding_unit')->default(1); // 1,10,100...
            $table->string('apply_scope', 20)->default('total'); // line|total
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
