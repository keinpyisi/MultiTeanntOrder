<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Change dynamic_form_has_approve.remarks to text
        // Use Schema::getConnection() to ensure we run on the correct tenant connection
        Schema::getConnection()->statement('ALTER TABLE dynamic_form_has_approve ALTER COLUMN remarks TYPE TEXT');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert back to string (varchar 255 usually)
        Schema::getConnection()->statement('ALTER TABLE dynamic_form_has_approve ALTER COLUMN remarks TYPE VARCHAR(255)');
    }
};
