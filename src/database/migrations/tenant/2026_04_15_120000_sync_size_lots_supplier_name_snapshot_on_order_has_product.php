<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Backfills order_has_product snapshot columns from product master:
     * - size: first product_has_size by product_has_size_id (same as snapshot trigger)
     * - lots: product.lots
     * - supplier_name: supplier.supplier_name
     * - category_name: first non-null category_id_1..5 on product_has_category (OrderRepository),
     *   else first product_has_product_categories → product_categories (trigger-style legacy)
     * - parent_category_name: parent category name via category_relationships (Category accessor),
     *   else product_main_categories.name from category.product_main_category_id
     *
     * Uses COALESCE(ohp.*, source). Safe to re-run.
     */
    public function up(): void
    {
        if (! Schema::hasTable('order_has_product') || ! Schema::hasTable('product')) {
            return;
        }

        $syncSize = Schema::hasColumn('order_has_product', 'size')
            && Schema::hasTable('product_has_size');
        $syncLots = Schema::hasColumn('order_has_product', 'lots')
            && Schema::hasColumn('product', 'lots');
        $syncSupplierName = Schema::hasColumn('order_has_product', 'supplier_name');

        $hasProductHasCategory = Schema::hasTable('product_has_category');
        $hasCategoryTable = Schema::hasTable('category');
        $hasCategoryRels = Schema::hasTable('category_relationships');
        $hasPmc = Schema::hasTable('product_main_categories')
            && $hasCategoryTable
            && Schema::hasColumn('category', 'product_main_category_id');
        $hasLegacyPpc = Schema::hasTable('product_has_product_categories')
            && Schema::hasTable('product_categories');

        $syncCategoryName = Schema::hasColumn('order_has_product', 'category_name')
            && ($hasProductHasCategory && $hasCategoryTable || $hasLegacyPpc);

        $syncParentCategoryName = Schema::hasColumn('order_has_product', 'parent_category_name')
            && $hasCategoryTable
            && ($hasCategoryRels || $hasPmc);

        if (! $syncSize && ! $syncLots && ! $syncSupplierName && ! $syncCategoryName && ! $syncParentCategoryName) {
            return;
        }

        $phcPath = $hasProductHasCategory && $hasCategoryTable;

        $categoryNameExpr = 'NULL';
        if ($syncCategoryName) {
            if ($phcPath && $hasLegacyPpc) {
                $categoryNameExpr = 'COALESCE(c.category_name, leg_cat.category_name)';
            } elseif ($phcPath) {
                $categoryNameExpr = 'c.category_name';
            } elseif ($hasLegacyPpc) {
                $categoryNameExpr = 'leg_cat.category_name';
            }
        }

        $parentCategoryExpr = 'NULL';
        if ($syncParentCategoryName) {
            $parentCategoryExpr = $hasPmc
                ? 'COALESCE(parent_c.category_name, pmc.name)'
                : 'parent_c.category_name';
        }

        $setParts = [];
        if ($syncSize) {
            $setParts[] = 'size = COALESCE(ohp.size, psz.size)';
        }
        if ($syncLots) {
            $setParts[] = 'lots = COALESCE(ohp.lots, p.lots)';
        }
        if ($syncSupplierName) {
            $setParts[] = 'supplier_name = COALESCE(ohp.supplier_name, s.supplier_name)';
        }
        if ($syncCategoryName) {
            $setParts[] = "category_name = COALESCE(ohp.category_name, {$categoryNameExpr})";
        }
        if ($syncParentCategoryName) {
            $setParts[] = "parent_category_name = COALESCE(ohp.parent_category_name, {$parentCategoryExpr})";
        }

        $setSql = implode(",\n                ", $setParts);

        $whereNeedle = [];
        if ($syncSize) {
            $whereNeedle[] = 'ohp.size IS NULL';
        }
        if ($syncLots) {
            $whereNeedle[] = 'ohp.lots IS NULL';
        }
        if ($syncSupplierName) {
            $whereNeedle[] = 'ohp.supplier_name IS NULL';
        }
        if ($syncCategoryName) {
            $whereNeedle[] = 'ohp.category_name IS NULL';
        }
        if ($syncParentCategoryName) {
            $whereNeedle[] = 'ohp.parent_category_name IS NULL';
        }
        $whereGap = implode("\n              OR ", $whereNeedle);

        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            $this->runPgsql(
                $setSql,
                $whereGap,
                $syncSize,
                $syncCategoryName,
                $syncParentCategoryName,
                $phcPath,
                $hasCategoryTable,
                $hasCategoryRels,
                $hasPmc,
                $hasLegacyPpc,
            );

            return;
        }

        $this->runMysql(
            $whereGap,
            $syncSize,
            $syncLots,
            $syncSupplierName,
            $syncCategoryName,
            $syncParentCategoryName,
            $phcPath,
            $hasCategoryTable,
            $hasCategoryRels,
            $hasPmc,
            $hasLegacyPpc,
            $categoryNameExpr,
            $parentCategoryExpr,
        );
    }

    private function runPgsql(
        string $setSql,
        string $whereGap,
        bool $syncSize,
        bool $syncCategoryName,
        bool $syncParentCategoryName,
        bool $phcPath,
        bool $hasCategoryTable,
        bool $hasCategoryRels,
        bool $hasPmc,
        bool $hasLegacyPpc,
    ): void {
        $fromExtra = '';

        if ($syncSize) {
            $fromExtra .= '
            LEFT JOIN LATERAL (
                SELECT phs.size
                FROM product_has_size phs
                WHERE phs.product_product_id = p.product_id
                ORDER BY phs.product_has_size_id ASC
                LIMIT 1
            ) psz ON true';
        }

        if ($syncCategoryName || $syncParentCategoryName) {
            if ($phcPath) {
                $fromExtra .= '
            LEFT JOIN LATERAL (
                SELECT COALESCE(
                    NULLIF(phc.category_id_1, 0),
                    NULLIF(phc.category_id_2, 0),
                    NULLIF(phc.category_id_3, 0),
                    NULLIF(phc.category_id_4, 0),
                    NULLIF(phc.category_id_5, 0)
                ) AS picked_category_id
                FROM product_has_category phc
                WHERE phc.product_product_id = p.product_id
                  AND (phc.del_flag = false OR phc.del_flag IS NULL)
                ORDER BY phc.pcs_id ASC
                LIMIT 1
            ) phc_pick ON true
            LEFT JOIN category c ON c.category_id = phc_pick.picked_category_id
              AND (c.del_flag = false OR c.del_flag IS NULL)';
            } elseif ($hasCategoryTable && $syncParentCategoryName) {
                $fromExtra .= '
            LEFT JOIN category c ON false';
            }

            if ($syncParentCategoryName && $hasCategoryRels && $hasCategoryTable) {
                $fromExtra .= '
            LEFT JOIN LATERAL (
                SELECT cr.parent_category_id
                FROM category_relationships cr
                WHERE cr.category_id = c.category_id
                  AND (cr.del_flag = false OR cr.del_flag IS NULL)
                ORDER BY cr.cat_relation_id ASC
                LIMIT 1
            ) cr_pick ON true
            LEFT JOIN category parent_c ON parent_c.category_id = cr_pick.parent_category_id
              AND (parent_c.del_flag = false OR parent_c.del_flag IS NULL)';
            }

            if ($syncParentCategoryName && $hasPmc) {
                $fromExtra .= '
            LEFT JOIN product_main_categories pmc ON pmc.id = c.product_main_category_id';
            }

            if ($syncCategoryName && $hasLegacyPpc) {
                $fromExtra .= '
            LEFT JOIN LATERAL (
                SELECT pc.category_name
                FROM product_has_product_categories ppc
                LEFT JOIN product_categories pc ON ppc.product_categories_product_categories_id = pc.product_categories_id
                WHERE ppc.product_product_id = p.product_id
                ORDER BY ppc.product_has_product_categories_id ASC
                LIMIT 1
            ) leg_cat ON true';
            }
        }

        $sql = "
            UPDATE order_has_product ohp
            SET
                {$setSql}
            FROM product p
            LEFT JOIN supplier s ON p.supplier_supplier_id = s.supplier_id
            {$fromExtra}
            WHERE ohp.product_product_id = p.product_id
              AND (
              {$whereGap}
              )
        ";

        DB::statement($sql);
    }

    private function runMysql(
        string $whereGap,
        bool $syncSize,
        bool $syncLots,
        bool $syncSupplierName,
        bool $syncCategoryName,
        bool $syncParentCategoryName,
        bool $phcPath,
        bool $hasCategoryTable,
        bool $hasCategoryRels,
        bool $hasPmc,
        bool $hasLegacyPpc,
        string $categoryNameExpr,
        string $parentCategoryExpr,
    ): void {
        $joins = '';

        if ($syncCategoryName || $syncParentCategoryName) {
            if ($phcPath) {
                $joins .= '
            LEFT JOIN (
                SELECT product_product_id, picked_category_id FROM (
                    SELECT phc.product_product_id,
                        COALESCE(
                            NULLIF(phc.category_id_1, 0),
                            NULLIF(phc.category_id_2, 0),
                            NULLIF(phc.category_id_3, 0),
                            NULLIF(phc.category_id_4, 0),
                            NULLIF(phc.category_id_5, 0)
                        ) AS picked_category_id,
                        ROW_NUMBER() OVER (PARTITION BY phc.product_product_id ORDER BY phc.pcs_id ASC) AS rn
                    FROM product_has_category phc
                    WHERE phc.del_flag = 0 OR phc.del_flag IS NULL
                ) x WHERE rn = 1 AND picked_category_id IS NOT NULL
            ) phc_pick ON phc_pick.product_product_id = p.product_id
            LEFT JOIN category c ON c.category_id = phc_pick.picked_category_id
              AND (c.del_flag = 0 OR c.del_flag IS NULL)';
            } elseif ($hasCategoryTable && $syncParentCategoryName) {
                $joins .= '
            LEFT JOIN category c ON 1 = 0';
            }

            if ($syncParentCategoryName && $hasCategoryRels && $hasCategoryTable) {
                $joins .= '
            LEFT JOIN (
                SELECT category_id, parent_category_id FROM (
                    SELECT cr.category_id, cr.parent_category_id,
                        ROW_NUMBER() OVER (PARTITION BY cr.category_id ORDER BY cr.cat_relation_id ASC) AS rn
                    FROM category_relationships cr
                    WHERE cr.del_flag = 0 OR cr.del_flag IS NULL
                ) y WHERE rn = 1
            ) cr_pick ON cr_pick.category_id = c.category_id
            LEFT JOIN category parent_c ON parent_c.category_id = cr_pick.parent_category_id
              AND (parent_c.del_flag = 0 OR parent_c.del_flag IS NULL)';
            }

            if ($syncParentCategoryName && $hasPmc) {
                $joins .= '
            LEFT JOIN product_main_categories pmc ON pmc.id = c.product_main_category_id';
            }

            if ($syncCategoryName && $hasLegacyPpc) {
                $joins .= '
            LEFT JOIN (
                SELECT product_product_id, category_name FROM (
                    SELECT ppc.product_product_id, pc.category_name,
                        ROW_NUMBER() OVER (PARTITION BY ppc.product_product_id ORDER BY ppc.product_has_product_categories_id ASC) AS rn
                    FROM product_has_product_categories ppc
                    LEFT JOIN product_categories pc ON ppc.product_categories_product_categories_id = pc.product_categories_id
                ) z WHERE rn = 1
            ) leg_cat ON leg_cat.product_product_id = p.product_id';
            }
        }

        $sizeExpr = 'ohp.size';
        if ($syncSize) {
            $sizeExpr = 'COALESCE(ohp.size, (
                SELECT phs.size FROM product_has_size phs
                WHERE phs.product_product_id = p.product_id
                ORDER BY phs.product_has_size_id ASC
                LIMIT 1
            ))';
        }

        $lotsExpr = 'ohp.lots';
        if ($syncLots) {
            $lotsExpr = 'COALESCE(ohp.lots, p.lots)';
        }

        $supplierExpr = 'ohp.supplier_name';
        if ($syncSupplierName) {
            $supplierExpr = 'COALESCE(ohp.supplier_name, s.supplier_name)';
        }

        $setPartsMysql = [];
        if ($syncSize) {
            $setPartsMysql[] = "ohp.size = {$sizeExpr}";
        }
        if ($syncLots) {
            $setPartsMysql[] = "ohp.lots = {$lotsExpr}";
        }
        if ($syncSupplierName) {
            $setPartsMysql[] = "ohp.supplier_name = {$supplierExpr}";
        }
        if ($syncCategoryName) {
            $setPartsMysql[] = "ohp.category_name = COALESCE(ohp.category_name, {$categoryNameExpr})";
        }
        if ($syncParentCategoryName) {
            $setPartsMysql[] = "ohp.parent_category_name = COALESCE(ohp.parent_category_name, {$parentCategoryExpr})";
        }
        $setMysql = implode(",\n                ", $setPartsMysql);

        DB::statement("
            UPDATE order_has_product ohp
            INNER JOIN product p ON p.product_id = ohp.product_product_id
            LEFT JOIN supplier s ON p.supplier_supplier_id = s.supplier_id
            {$joins}
            SET
                {$setMysql}
            WHERE
              {$whereGap}
        ");
    }

    public function down(): void
    {
        //
    }
};
