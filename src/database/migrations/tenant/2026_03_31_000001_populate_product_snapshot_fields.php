<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Populates snapshot fields in order_has_product from:
     * 1. Existing data if available
     * 2. Product master as fallback
     * 3. Order data for confirmation flags
     *
     * Idempotent: skips if columns don't exist or data already populated
     */
    public function up(): void
    {
        // Map of column -> (fallback_source, default_value)
        // Note: some columns may not exist in all schemas, so we check dynamically
        $mappings = [
            'product_name' => ['p.product_name', null],
            'product_cd' => ['p.product_cd', null],
            'supplier_supplier_id' => ['p.supplier_supplier_id', null],  // might not exist
            'supplier_name' => ['s.supplier_name', null],
            'quantity' => [null, 1],
            'price' => [null, 0],
            'status_name' => [null, '未設定'],
        ];

        // Dynamically find which columns exist
        $existingColumns = [];
        foreach ($mappings as $col => $config) {
            if (Schema::hasColumn('order_has_product', $col)) {
                $existingColumns[$col] = $config;
            }
        }

        // Skip if no columns to update
        if (empty($existingColumns)) {
            return;
        }

        // Check if data is already populated (dynamically check first existing column)
        $firstCol = array_key_first($existingColumns);
        $count = DB::table('order_has_product')
            ->whereNotNull($firstCol)
            ->count();

        if ($count > 0) {
            // Data already populated
            return;
        }

        // Build UPDATE SET clause dynamically based on existing columns
        $setClauses = [];
        foreach ($existingColumns as $col => $config) {
            [$source, $default] = $config;

            if ($source) {
                // Has a product source - format based on source
                if ($source === 's.supplier_name') {
                    // For supplier_name, handle null from LEFT JOIN
                    $setClauses[] = "{$col} = COALESCE(ohp.{$col}, {$source})";
                } else {
                    // For product sources
                    $setClauses[] = "{$col} = COALESCE(ohp.{$col}, {$source})";
                }
            } else {
                // Just use default - format as SQL literal
                if (is_string($default) && $default !== 'null') {
                    $default = "'{$default}'";
                } elseif ($default === null) {
                    $default = 'NULL';
                }
                $setClauses[] = "{$col} = COALESCE(ohp.{$col}, {$default})";
            }
        }

        if (empty($setClauses)) {
            // No columns to update
            return;
        }

        // Build and execute the UPDATE statement
        $setClause = implode(",\n                ", $setClauses);

        $sql = "
            UPDATE order_has_product ohp
            SET
                {$setClause}
            FROM product p
            LEFT JOIN supplier s ON p.supplier_supplier_id = s.supplier_id
            WHERE ohp.product_product_id = p.product_id
        ";

        DB::statement($sql);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Skip if columns don't exist
        if (! Schema::hasColumn('order_has_product', 'product_name')) {
            return;
        }

        // Optional: clear populated fields
        DB::statement('
            UPDATE order_has_product
            SET
                product_name = NULL,
                product_cd = NULL,
                supplier_supplier_id = NULL,
                supplier_name = NULL,
                quantity = NULL,
                price = NULL,
                status_name = NULL
            WHERE product_name IS NOT NULL
               OR product_cd IS NOT NULL
               OR supplier_name IS NOT NULL
        ');
    }
};
