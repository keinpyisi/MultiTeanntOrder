<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Use ALTER TABLE with USING to convert smallint to varchar
        // This converts existing integer values to text during the type change
        DB::statement('
            ALTER TABLE store 
            ALTER COLUMN rental_delivery_day TYPE VARCHAR(20) 
            USING rental_delivery_day::text
        ');

        // Update comment separately if needed
        DB::statement("
            COMMENT ON COLUMN store.rental_delivery_day IS '納品曜日 (カンマ区切り: 0=日曜, 1=月曜, ..., 6=土曜)'
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Extract first value from comma-separated string and convert to integer
        DB::statement("
            ALTER TABLE store 
            ALTER COLUMN rental_delivery_day TYPE SMALLINT 
            USING CASE 
                WHEN rental_delivery_day IS NOT NULL AND rental_delivery_day != '' 
                THEN CAST(SPLIT_PART(rental_delivery_day, ',', 1) AS SMALLINT)
                ELSE NULL 
            END
        ");

        // Restore original comment
        DB::statement("
            COMMENT ON COLUMN store.rental_delivery_day IS '納品曜日 (0=日曜, 1=月曜, ..., 6=土曜)'
        ");
    }
};
