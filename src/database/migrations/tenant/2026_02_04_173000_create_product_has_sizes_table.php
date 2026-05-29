<?php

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
        // 1. Create product_has_size table
        Schema::create('product_has_size', function (Blueprint $table) {
            $table->increments('product_has_size_id');
            $table->integer('product_product_id'); // Matches product.product_id
            $table->string('size')->nullable();
            $table->boolean('del_flag')->default(0);
            $table->timestamps();

            // Foreign key constraint (optional but recommended if product table uses InnoDB)
            // $table->foreign('product_product_id')->references('product_id')->on('product')->onDelete('cascade');
        });

        // 2. Migrate Data: Copy 'size' from 'product' to 'product_has_size'
        $products = DB::table('product')->whereNotNull('size')->where('size', '!=', '')->get();

        $inserts = [];
        $now = now();

        foreach ($products as $product) {
            $inserts[] = [
                'product_product_id' => $product->product_id,
                'size' => $product->size,
                'del_flag' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            // Chunk insert to avoid memory issues
            if (count($inserts) >= 500) {
                DB::table('product_has_size')->insert($inserts);
                $inserts = [];
            }
        }

        if (! empty($inserts)) {
            DB::table('product_has_size')->insert($inserts);
        }

        // 3. Drop 'size' column from 'product' table
        Schema::table('product', function (Blueprint $table) {
            $table->dropColumn('size');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // 1. Add 'size' column back to 'product' table
        Schema::table('product', function (Blueprint $table) {
            $table->string('size')->nullable()->after('category_id'); // Adjust 'after' as needed
        });

        // 2. Restore Data: Copy first 'size' from 'product_has_size' back to 'product'
        $sizes = DB::table('product_has_size')->where('del_flag', 0)->get();

        foreach ($sizes as $sizeRecord) {
            // Update product (will only keep one size if multiple exist, which is expected on rollback)
            DB::table('product')
                ->where('product_id', $sizeRecord->product_product_id)
                ->update(['size' => $sizeRecord->size]);
        }

        // 3. Drop 'product_has_size' table
        Schema::dropIfExists('product_has_size');
    }
};
