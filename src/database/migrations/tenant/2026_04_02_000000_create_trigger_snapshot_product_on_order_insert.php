<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Creates a PostgreSQL trigger that automatically snapshots product data
     * from the Product table to order_has_product when an order row is inserted.
     *
     * This ensures that all product information is captured at order creation time,
     * preventing Product Master updates from affecting historical orders.
     */
    public function up(): void
    {
        // Only run if trigger doesn't exist
        $triggerExists = DB::selectOne("
            SELECT 1 FROM information_schema.triggers
            WHERE trigger_name = 'trigger_snapshot_product_on_order_insert'
        ");

        if ($triggerExists) {
            return;
        }

        // Drop existing trigger if it exists (in case of partial migrations)
        try {
            DB::statement('DROP TRIGGER IF EXISTS trigger_snapshot_product_on_order_insert ON order_has_product CASCADE');
        } catch (Exception $e) {
            // Ignore if trigger doesn't exist
        }

        try {
            DB::statement('DROP FUNCTION IF EXISTS snapshot_product_on_order_insert() CASCADE');
        } catch (Exception $e) {
            // Ignore if function doesn't exist
        }

        // Create the trigger function that snapshots product data on insert
        // This function is called AFTER each INSERT to order_has_product
        // It snapshots the current product master data to the new order line
        $triggerFunction = "
            CREATE OR REPLACE FUNCTION snapshot_product_on_order_insert()
            RETURNS TRIGGER AS \$\$
            DECLARE
                v_size TEXT;
                v_category_name TEXT;
            BEGIN
                -- Get first size if not already set
                IF NEW.size IS NULL THEN
                    SELECT size INTO v_size
                    FROM product_has_size
                    WHERE product_product_id = NEW.product_product_id
                    ORDER BY product_has_size_id ASC
                    LIMIT 1;
                    NEW.size := v_size;
                END IF;

                -- Get first category if not already set
                IF NEW.category_name IS NULL THEN
                    SELECT pc.category_name INTO v_category_name
                    FROM product_has_product_categories ppc
                    LEFT JOIN product_categories pc ON ppc.product_categories_product_categories_id = pc.product_categories_id
                    WHERE ppc.product_product_id = NEW.product_product_id
                    ORDER BY ppc.product_has_product_categories_id ASC
                    LIMIT 1;
                    NEW.category_name := v_category_name;
                END IF;

                -- Snapshot product data from Product master to order_has_product
                -- Only update fields that are still NULL (don't overwrite explicitly set values)
                UPDATE order_has_product ohp
                SET
                    product_name = COALESCE(ohp.product_name, p.product_name),
                    product_cd = COALESCE(ohp.product_cd, p.product_cd),
                    lots = COALESCE(ohp.lots, p.lots),
                    supplier_name = COALESCE(ohp.supplier_name, s.supplier_name),
                    price = COALESCE(NULLIF(ohp.price, 0), ph.price)
                FROM product p
                LEFT JOIN supplier s ON p.supplier_supplier_id = s.supplier_id
                LEFT JOIN product_has_prices ph ON p.product_id = ph.product_product_id
                  AND ph.max_day = 1  -- Get default price (1 day max)
                WHERE ohp.product_product_id = p.product_id
                  AND ohp.product_order_id = NEW.product_order_id;

                RETURN NEW;
            END;
            \$\$ LANGUAGE plpgsql;
        ";

        DB::statement($triggerFunction);

        // Create the trigger that fires after each insert
        $trigger = '
            CREATE TRIGGER trigger_snapshot_product_on_order_insert
            AFTER INSERT ON order_has_product
            FOR EACH ROW
            EXECUTE FUNCTION snapshot_product_on_order_insert();
        ';

        DB::statement($trigger);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        try {
            DB::statement('DROP TRIGGER IF EXISTS trigger_snapshot_product_on_order_insert ON order_has_product CASCADE');
        } catch (Exception $e) {
            // Ignore
        }

        try {
            DB::statement('DROP FUNCTION IF EXISTS snapshot_product_on_order_insert() CASCADE');
        } catch (Exception $e) {
            // Ignore
        }
    }
};
