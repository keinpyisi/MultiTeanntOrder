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
        Schema::table('order_has_product', function (Blueprint $table) {
            $table->string('delivery_slip_id')->nullable()->after('is_confirming');
            $table->unsignedBigInteger('delivery_delivery_id')->nullable()->after('delivery_slip_id');
            // Tracking columns
            $table->string('tracking_status')->nullable()->after('delivery_delivery_id');
            $table->boolean('is_delivered')->default(false)->after('tracking_status');
            $table->string('service_name')->nullable()->after('is_delivered');
            $table->json('tracking_history')->nullable()->after('service_name');
            $table->string('tracking_error')->nullable()->after('tracking_history');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_has_product', function (Blueprint $table) {
            $table->dropColumn([
                'delivery_slip_id',
                'delivery_delivery_id',
                'tracking_status',
                'is_delivered',
                'service_name',
                'tracking_history',
                'tracking_error',
            ]);
        });
    }
};
