<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Adds snapshot columns from Product table to order_has_product table
     * to capture product state at order creation time.
     * This prevents displaying updated product master values for historical orders.
     */
    public function up(): void
    {
        // Skip if columns already exist (idempotent)
        if (Schema::hasColumn('order_has_product', 'product_name')) {
            return;
        }

        Schema::table('order_has_product', function (Blueprint $table) {
            // Product snapshot fields (only add if they don't exist)
            if (! Schema::hasColumn('order_has_product', 'product_name')) {
                $table->string('product_name')->nullable()->after('product_product_id')->comment('商品名（スナップショット）');
            }
            if (! Schema::hasColumn('order_has_product', 'product_cd')) {
                $table->string('product_cd')->nullable()->after('product_name')->comment('商品コード（スナップショット）');
            }
            if (! Schema::hasColumn('order_has_product', 'supplier_name')) {
                $table->string('supplier_name')->nullable()->after('product_cd')->comment('業者名（スナップショット）');
            }

            // Order-specific snapshot fields
            if (! Schema::hasColumn('order_has_product', 'quantity')) {
                $table->integer('quantity')->nullable()->after('supplier_name')->comment('注文数量');
            }
            if (! Schema::hasColumn('order_has_product', 'price')) {
                $table->integer('price')->nullable()->after('quantity')->comment('注文単価');
            }
            if (! Schema::hasColumn('order_has_product', 'delivery_date')) {
                $table->date('delivery_date')->nullable()->after('price')->comment('希望納期');
            }
            if (! Schema::hasColumn('order_has_product', 'confirmed_delivery_date')) {
                $table->date('confirmed_delivery_date')->nullable()->after('delivery_date')->comment('確定納期');
            }

            // Status and confirmation fields
            if (! Schema::hasColumn('order_has_product', 'supplier_confirmed')) {
                $table->boolean('supplier_confirmed')->default(false)->after('confirmed_delivery_date')->comment('業者承認');
            }
            if (! Schema::hasColumn('order_has_product', 'store_manager_confirmed')) {
                $table->boolean('store_manager_confirmed')->default(false)->after('supplier_confirmed')->comment('店長承認');
            }
            if (! Schema::hasColumn('order_has_product', 'hq_confirmed')) {
                $table->boolean('hq_confirmed')->default(false)->after('store_manager_confirmed')->comment('本部承認');
            }
            if (! Schema::hasColumn('order_has_product', 'deliver_confirmed')) {
                $table->boolean('deliver_confirmed')->default(false)->after('hq_confirmed')->comment('配送確認');
            }

            // Rejection and status fields
            if (! Schema::hasColumn('order_has_product', 'rejected')) {
                $table->boolean('rejected')->default(false)->after('deliver_confirmed')->comment('却下フラグ');
            }
            if (! Schema::hasColumn('order_has_product', 'rejected_confirm')) {
                $table->boolean('rejected_confirm')->default(false)->after('rejected')->comment('却下確認');
            }
            if (! Schema::hasColumn('order_has_product', 'status_name')) {
                $table->string('status_name')->nullable()->after('rejected_confirm')->comment('ステータス名');
            }

            // Cost reduction field
            if (! Schema::hasColumn('order_has_product', 'total_cost_reduced')) {
                $table->boolean('total_cost_reduced')->default(false)->after('status_name')->comment('合計コスト削減フラグ');
            }

            // Confirmation in progress
            if (! Schema::hasColumn('order_has_product', 'is_confirming')) {
                $table->boolean('is_confirming')->default(false)->after('total_cost_reduced')->comment('確認中フラグ');
            }

            // Add indexes for performance (if not exists)
            if (! Schema::hasIndexOnColumns('order_has_product', ['product_product_id', 'order_order_id'])) {
                $table->index(['product_product_id', 'order_order_id']);
            }
            if (! Schema::hasColumn('order_has_product', 'product_name') || ! Schema::hasIndexOnColumns('order_has_product', ['product_name'])) {
                $table->index('product_name');
            }
            if (! Schema::hasColumn('order_has_product', 'supplier_name') || ! Schema::hasIndexOnColumns('order_has_product', ['supplier_name'])) {
                $table->index('supplier_name');
            }
            if (! Schema::hasColumn('order_has_product', 'status_name') || ! Schema::hasIndexOnColumns('order_has_product', ['status_name'])) {
                $table->index('status_name');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_has_product', function (Blueprint $table) {
            $table->dropIndex(['product_product_id', 'order_order_id']);
            $table->dropIndex('product_name');
            $table->dropIndex('supplier_name');
            $table->dropIndex('status_name');

            $table->dropColumn([
                'product_name',
                'product_cd',
                'supplier_supplier_id',
                'supplier_name',
                'quantity',
                'price',
                'delivery_date',
                'confirmed_delivery_date',
                'supplier_confirmed',
                'store_manager_confirmed',
                'hq_confirmed',
                'deliver_confirmed',
                'rejected',
                'rejected_confirm',
                'status_name',
                'total_cost_reduced',
                'is_confirming',
            ]);
        });
    }
};
