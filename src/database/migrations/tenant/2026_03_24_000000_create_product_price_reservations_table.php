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
        Schema::create('product_price_reservations', function (Blueprint $col) {
            $col->id('reservation_id');
            $col->unsignedBigInteger('product_id');
            $col->string('status')->default('pending'); // pending, applied, cancelled
            $col->date('target_date')->nullable();
            $col->string('target_month')->nullable(); // format: YYYY-MM
            $col->json('prices'); // [{price: 100, max_day: 1}, ...]
            $col->timestamps();

            $col->foreign('product_id')->references('product_id')->on('product')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_price_reservations');
    }
};
