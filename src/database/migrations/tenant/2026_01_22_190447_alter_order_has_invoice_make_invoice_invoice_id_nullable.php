<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_has_invoice', function (Blueprint $table) {
            // If a foreign key exists, drop it first.
            // NOTE: default FK name is usually "{table}_{column}_foreign"
            // If yours is different, adjust the name.
            // if (Schema::hasColumn('order_has_invoice', 'invoice_invoice_id')) {
            //     try {
            //         $table->dropForeign('order_has_invoice_invoice_invoice_id_foreign');
            //     } catch (\Throwable $e) {
            //         // FK might not exist or name differs; ignore safely.
            //     }
            // }

            // Make column nullable
            $table->unsignedBigInteger('invoice_invoice_id')->nullable()->change();

            // Re-add FK (optional but recommended)
            // $table->foreign('invoice_invoice_id')
            //     ->references('invoice_id')
            //     ->on('invoice')
            //     ->nullOnDelete(); // if invoice deleted, set this to null
        });
    }

    public function down(): void
    {
        Schema::table('order_has_invoice', function (Blueprint $table) {
            // Drop FK first
            try {
                $table->dropForeign('order_has_invoice_invoice_invoice_id_foreign');
            } catch (Throwable $e) {
                // ignore
            }

            // Make NOT NULL again
            $table->unsignedBigInteger('invoice_invoice_id')->nullable(false)->change();

            // Re-add FK (restore original behavior)
            $table->foreign('invoice_invoice_id')
                ->references('invoice_id')
                ->on('invoice')
                ->cascadeOnDelete(); // adjust if your original rule differs
        });
    }
};
