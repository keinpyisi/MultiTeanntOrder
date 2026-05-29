<?php

use App\Models\Tenant\Back\Store;
use App\Models\Tenant\Back\Supplier;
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
        // Main table: supplier_store_group
        Schema::create('supplier_store_group', function (Blueprint $table) {
            $table->id('supplier_store_group_id')->comment('納品先店舗グループID');
            $table->foreignIdFor(Supplier::class)->unique()->comment('業者ID');
            $table->string('group_name')->comment('グループ名')->index();
            $table->text('note')->nullable()->comment('備考');
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();

            // Composite unique constraint on group_name + del_flag
            $table->unique(['group_name', 'del_flag'], 'unique_group_name_del_flag');
        });
        DB::statement("COMMENT ON TABLE supplier_store_group IS 'マスタ_納品先店舗グループ'");

        // Pivot table: supplier_store_group_has_store
        Schema::create('supplier_store_group_has_store', function (Blueprint $table) {
            $table->id('supplier_store_group_store_id')->comment('ID');
            $table->unsignedBigInteger('supplier_store_group_id')->comment('納品先店舗グループID');
            $table->foreignIdFor(Store::class)->comment('店舗ID');
            $table->boolean('del_flag')->default(false)->comment('削除フラグ');
            $table->timestamps();

            // Foreign key constraints
            $table->foreign('supplier_store_group_id', 'fk_ssg_has_store_group')
                ->references('supplier_store_group_id')
                ->on('supplier_store_group')
                ->onDelete('cascade');

            // Composite unique constraint
            $table->unique(['supplier_store_group_id', 'store_store_id', 'del_flag'], 'unique_group_store_del_flag');
        });
        DB::statement("COMMENT ON TABLE supplier_store_group_has_store IS '納品先店舗グループと店舗の管理'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('supplier_store_group_has_store');
        Schema::dropIfExists('supplier_store_group');
    }
};
