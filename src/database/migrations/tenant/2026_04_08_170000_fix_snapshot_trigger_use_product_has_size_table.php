<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * snapshot_product_on_order_insert referenced product_has_sizes (typo); real table is product_has_size.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        if (! Schema::hasTable('order_has_product') || ! Schema::hasTable('product_has_size')) {
            return;
        }

        DB::statement('DROP TRIGGER IF EXISTS trigger_snapshot_product_on_order_insert ON order_has_product CASCADE');
        DB::statement('DROP FUNCTION IF EXISTS snapshot_product_on_order_insert() CASCADE');

        $hasSupplierSupplierId = Schema::hasColumn('order_has_product', 'supplier_supplier_id');

        $supplierSet = $hasSupplierSupplierId
            ? 'supplier_supplier_id = COALESCE(ohp.supplier_supplier_id, p.supplier_supplier_id),'
            : '';

        $triggerFunction = "
            CREATE OR REPLACE FUNCTION snapshot_product_on_order_insert()
            RETURNS TRIGGER AS \$\$
            DECLARE
                v_size TEXT;
                v_category_name TEXT;
            BEGIN
                IF NEW.size IS NULL THEN
                    SELECT size INTO v_size
                    FROM product_has_size
                    WHERE product_product_id = NEW.product_product_id
                    ORDER BY product_has_size_id ASC
                    LIMIT 1;
                    NEW.size := v_size;
                END IF;

                IF NEW.category_name IS NULL THEN
                    SELECT pc.category_name INTO v_category_name
                    FROM product_has_product_categories ppc
                    LEFT JOIN product_categories pc ON ppc.product_categories_product_categories_id = pc.product_categories_id
                    WHERE ppc.product_product_id = NEW.product_product_id
                    ORDER BY ppc.product_has_product_categories_id ASC
                    LIMIT 1;
                    NEW.category_name := v_category_name;
                END IF;

                UPDATE order_has_product ohp
                SET
                    product_name = COALESCE(ohp.product_name, p.product_name),
                    product_cd = COALESCE(ohp.product_cd, p.product_cd),
                    lots = COALESCE(ohp.lots, p.lots),
                    supplier_name = COALESCE(ohp.supplier_name, s.supplier_name),
                    {$supplierSet}
                    price = COALESCE(NULLIF(ohp.price, 0), ph.price)
                FROM product p
                LEFT JOIN supplier s ON p.supplier_supplier_id = s.supplier_id
                LEFT JOIN product_has_prices ph ON p.product_id = ph.product_product_id
                  AND ph.max_day = 1
                WHERE ohp.product_product_id = p.product_id
                  AND ohp.product_order_id = NEW.product_order_id;

                RETURN NEW;
            END;
            \$\$ LANGUAGE plpgsql;
        ";

        DB::statement($triggerFunction);

        DB::statement('
            CREATE TRIGGER trigger_snapshot_product_on_order_insert
            AFTER INSERT ON order_has_product
            FOR EACH ROW
            EXECUTE FUNCTION snapshot_product_on_order_insert();
        ');
    }

    public function down(): void
    {
        // Intentionally empty: previous trigger body was broken; redeploy from git if needed.
    }
};
