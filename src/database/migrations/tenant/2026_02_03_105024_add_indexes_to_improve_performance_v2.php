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
        // Helper to safely add index if not exists (Postgres compatible)
        $addIndexIfNotExists = function ($tableName, $indexName, $columns) {
            if (! Schema::hasTable($tableName)) {
                return;
            }

            // Verify columns exist
            $columnList = (array) $columns;
            foreach ($columnList as $col) {
                if (! Schema::hasColumn($tableName, $col)) {
                    return;
                }
            }

            // Check if index exists via raw SQL for Postgres
            // Filter by CURRENT schema to ensure we don't skip if another tenant has it.
            $exists = DB::table('pg_indexes')
                ->where('schemaname', DB::raw('current_schema()'))
                ->where('tablename', $tableName)
                ->where('indexname', $indexName)
                ->exists();

            if (! $exists) {
                Schema::table($tableName, function (Blueprint $table) use ($columns, $indexName) {
                    $table->index($columns, $indexName);
                });
            }
        };

        // ==========================================
        // 1. Core Order & Product Optimizations
        // ==========================================
        $addIndexIfNotExists('order', 'idx_order_date', 'order_date');
        $addIndexIfNotExists('order', 'idx_order_user_id', 'user_id');
        $addIndexIfNotExists('order', 'idx_order_store_delivery_date', 'store_delivery_date');
        $addIndexIfNotExists('order', 'idx_order_posting_schedule', ['will_do_posting', 'posting_delivery_start_date']);

        // Pivot: Order <-> Product
        $addIndexIfNotExists('order_has_product', 'idx_ohp_order_product', ['order_id', 'product_id']);
        $addIndexIfNotExists('order_has_product', 'idx_ohp_product_id', 'product_id');
        // Fallback for older naming
        $addIndexIfNotExists('order_has_product', 'idx_ohp_order_product_v2', ['order_order_id', 'product_product_id']);

        $addIndexIfNotExists('order_has_product', 'idx_ohp_supplier_confirmed', 'supplier_confirmed');
        $addIndexIfNotExists('order_has_product', 'idx_ohp_hq_confirmed', 'hq_confirmed');
        $addIndexIfNotExists('order_has_product', 'idx_ohp_deliver_confirmed', 'deliver_confirmed');
        $addIndexIfNotExists('order_has_product', 'idx_ohp_status_name', 'status_name');
        $addIndexIfNotExists('order_has_product', 'idx_ohp_store_manager_confirmed', 'store_manager_confirmed');

        // Product Tables
        $addIndexIfNotExists('product_has_category', 'idx_phc_product_id', 'product_id');
        $addIndexIfNotExists('product_has_category', 'idx_phc_cat_1', 'category_id_1');

        $addIndexIfNotExists('inventory', 'idx_inventory_product_id', 'product_id');
        $addIndexIfNotExists('inventory', 'idx_inventory_product_cd', 'product_cd');

        // Product Related
        $addIndexIfNotExists('product', 'idx_product_chirashi_id', 'chirashi_id');
        $addIndexIfNotExists('product', 'idx_product_created_at', 'created_at');

        $addIndexIfNotExists('product_has_prices', 'idx_php_product_id', 'product_id');
        $addIndexIfNotExists('product_tenant_define', 'idx_ptd_product_id', 'product_id');
        $addIndexIfNotExists('product_paper', 'idx_pp_product_id', 'product_id');
        $addIndexIfNotExists('product_has_image', 'idx_phi_product_id', 'product_id');

        // ==========================================
        // 2. User & Store Relationships
        // ==========================================
        $addIndexIfNotExists('user_has_store_approval', 'idx_uhsa_user_store', ['user_id', 'store_id']);
        $addIndexIfNotExists('user_has_store_approval', 'idx_uhsa_store_id', 'store_id');
        // Fallback
        $addIndexIfNotExists('user_has_store_approval', 'idx_uhsa_user_store_v2', ['user_id', 'store_store_id']);

        $addIndexIfNotExists('store_has_user', 'idx_shu_store_user', ['store_id', 'user_id']);
        $addIndexIfNotExists('store_has_user', 'idx_shu_user_id', 'user_id');
        // Fallback
        $addIndexIfNotExists('store_has_user', 'idx_shu_store_user_v2', ['store_store_id', 'user_id']);

        $addIndexIfNotExists('users_has_dept', 'idx_uhd_user_dept', ['user_id', 'dept_id']);
        $addIndexIfNotExists('products_has_dept', 'idx_phd_product_dept', ['product_id', 'dept_id']);

        // ==========================================
        // 3. Dynamic Forms Optimization
        // ==========================================
        $addIndexIfNotExists('dynamic_form_main', 'idx_dfm_order_date', 'order_date');
        $addIndexIfNotExists('dynamic_form_main', 'idx_dfm_deliver_date', 'deliver_date');

        $addIndexIfNotExists('dynamic_form_data', 'idx_dfd_main_id', 'dynamic_form_main_id');

        $addIndexIfNotExists('dynamic_form_main_status', 'idx_dfms_main_id', 'dynamic_form_main_id');
        $addIndexIfNotExists('dynamic_form_main_status', 'idx_dfms_status_id', 'status_id');

        $addIndexIfNotExists('dynamic_form_has_approve', 'idx_dfha_user_store', ['user_id', 'store_id']);
        $addIndexIfNotExists('dynamic_form_has_approve', 'idx_dfha_workflow_steps', 'workflow_steps_id');

        // ==========================================
        // 4. Workflows & Expenses
        // ==========================================
        $addIndexIfNotExists('order_has_approve', 'idx_oha_user_store', ['user_id', 'store_id']);
        $addIndexIfNotExists('order_has_approve', 'idx_oha_workflow_steps', 'workflow_steps_id');

        $addIndexIfNotExists('expenses_order', 'idx_expenses_order_date', 'order_date');
        $addIndexIfNotExists('expenses_order', 'idx_expenses_order_no', 'order_no');

        $addIndexIfNotExists('expense', 'idx_expense_date', 'expense_date');
        $addIndexIfNotExists('expense', 'idx_expense_user_id', 'user_id');

        // ==========================================
        // 5. Cart, Delivery, Category
        // ==========================================
        $addIndexIfNotExists('cart', 'idx_cart_user_product', ['user_id', 'product_id']);
        $addIndexIfNotExists('cart', 'idx_cart_user_only', 'user_id');

        $addIndexIfNotExists('category', 'idx_category_name', 'category_name');

        $addIndexIfNotExists('category_relationships', 'idx_cat_rel_parent_child', ['parent_category_id', 'category_id']);
        $addIndexIfNotExists('category_relationships', 'idx_cat_rel_child_parent', ['category_id', 'parent_category_id']);

        // ==========================================
        // 6. Status & Logs
        // ==========================================
        $addIndexIfNotExists('order_has_status', 'idx_ohs_order_id', 'order_id');
        $addIndexIfNotExists('order_has_status', 'idx_ohs_status_id', 'status_id');
        $addIndexIfNotExists('status', 'idx_status_type', 'status_type');

        $addIndexIfNotExists('order_log', 'idx_order_log_order_no', 'order_no');

        $addIndexIfNotExists('tenant_login_histories', 'idx_tlh_logged_in_at', 'logged_in_at');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $dropIndexIfExists = function ($tableName, $indexName) {
            if (Schema::hasTable($tableName)) {
                $exists = DB::table('pg_indexes')
                    ->where('schemaname', DB::raw('current_schema()'))
                    ->where('tablename', $tableName)
                    ->where('indexname', $indexName)
                    ->exists();

                if ($exists) {
                    Schema::table($tableName, function (Blueprint $table) use ($indexName) {
                        $table->dropIndex($indexName);
                    });
                }
            }
        };

        // 1. Order & Product
        $dropIndexIfExists('order', 'idx_order_date');
        $dropIndexIfExists('order', 'idx_order_user_id');
        $dropIndexIfExists('order', 'idx_order_store_delivery_date');
        $dropIndexIfExists('order', 'idx_order_posting_schedule');

        $dropIndexIfExists('order_has_product', 'idx_ohp_order_product');
        $dropIndexIfExists('order_has_product', 'idx_ohp_product_id');
        $dropIndexIfExists('order_has_product', 'idx_ohp_order_product_v2');
        $dropIndexIfExists('order_has_product', 'idx_ohp_supplier_confirmed');
        $dropIndexIfExists('order_has_product', 'idx_ohp_hq_confirmed');
        $dropIndexIfExists('order_has_product', 'idx_ohp_deliver_confirmed');
        $dropIndexIfExists('order_has_product', 'idx_ohp_status_name');
        $dropIndexIfExists('order_has_product', 'idx_ohp_store_manager_confirmed');

        $dropIndexIfExists('product_has_category', 'idx_phc_product_id');
        $dropIndexIfExists('product_has_category', 'idx_phc_cat_1');
        $dropIndexIfExists('inventory', 'idx_inventory_product_id');
        $dropIndexIfExists('inventory', 'idx_inventory_product_cd');

        $dropIndexIfExists('product', 'idx_product_chirashi_id');
        $dropIndexIfExists('product', 'idx_product_created_at');

        $dropIndexIfExists('product_has_prices', 'idx_php_product_id');
        $dropIndexIfExists('product_tenant_define', 'idx_ptd_product_id');
        $dropIndexIfExists('product_paper', 'idx_pp_product_id');
        $dropIndexIfExists('product_has_image', 'idx_phi_product_id');

        // 2. User & Store
        $dropIndexIfExists('user_has_store_approval', 'idx_uhsa_user_store');
        $dropIndexIfExists('user_has_store_approval', 'idx_uhsa_store_id');
        $dropIndexIfExists('user_has_store_approval', 'idx_uhsa_user_store_v2');

        $dropIndexIfExists('store_has_user', 'idx_shu_store_user');
        $dropIndexIfExists('store_has_user', 'idx_shu_user_id');
        $dropIndexIfExists('store_has_user', 'idx_shu_store_user_v2');

        $dropIndexIfExists('users_has_dept', 'idx_uhd_user_dept');
        $dropIndexIfExists('products_has_dept', 'idx_phd_product_dept');

        // 3. Dynamic Forms
        $dropIndexIfExists('dynamic_form_main', 'idx_dfm_order_date');
        $dropIndexIfExists('dynamic_form_main', 'idx_dfm_deliver_date');
        $dropIndexIfExists('dynamic_form_data', 'idx_dfd_main_id');
        $dropIndexIfExists('dynamic_form_main_status', 'idx_dfms_main_id');
        $dropIndexIfExists('dynamic_form_main_status', 'idx_dfms_status_id');
        $dropIndexIfExists('dynamic_form_has_approve', 'idx_dfha_user_store');
        $dropIndexIfExists('dynamic_form_has_approve', 'idx_dfha_workflow_steps');

        // 4. Workflows & Expenses
        $dropIndexIfExists('order_has_approve', 'idx_oha_user_store');
        $dropIndexIfExists('order_has_approve', 'idx_oha_workflow_steps');
        $dropIndexIfExists('expenses_order', 'idx_expenses_order_date');
        $dropIndexIfExists('expenses_order', 'idx_expenses_order_no');
        $dropIndexIfExists('expense', 'idx_expense_date');
        $dropIndexIfExists('expense', 'idx_expense_user_id');

        // 5. Cart, Delivery, Category
        $dropIndexIfExists('cart', 'idx_cart_user_product');
        $dropIndexIfExists('cart', 'idx_cart_user_only');
        $dropIndexIfExists('category', 'idx_category_name');
        $dropIndexIfExists('category_relationships', 'idx_cat_rel_parent_child');
        $dropIndexIfExists('category_relationships', 'idx_cat_rel_child_parent');

        // 6. Status & Logs
        $dropIndexIfExists('order_has_status', 'idx_ohs_order_id');
        $dropIndexIfExists('order_has_status', 'idx_ohs_status_id');
        $dropIndexIfExists('status', 'idx_status_type');
        $dropIndexIfExists('order_log', 'idx_order_log_order_no');
        $dropIndexIfExists('tenant_login_histories', 'idx_tlh_logged_in_at');
    }
};
