<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('supplier', function (Blueprint $table) {
            if (! Schema::hasColumn('supplier', 'category_types')) {
                $after = Schema::hasColumn('supplier', 'billing_rule') ? 'billing_rule' : 'note';
                $table->json('category_types')->nullable()->after($after)->comment('区分: honbu=本部, eigyoubu=営業部');
            }
            if (! Schema::hasColumn('supplier', 'linked_honbu_supplier_ids')) {
                $table->json('linked_honbu_supplier_ids')->nullable()->after('category_types')->comment('営業部時に紐づく本部 supplier_id 配列');
            }
        });

        DB::table('supplier')->whereNull('category_types')->update([
            'category_types' => json_encode(['honbu']),
        ]);
    }

    public function down(): void
    {
        Schema::table('supplier', function (Blueprint $table) {
            if (Schema::hasColumn('supplier', 'linked_honbu_supplier_ids')) {
                $table->dropColumn('linked_honbu_supplier_ids');
            }
            if (Schema::hasColumn('supplier', 'category_types')) {
                $table->dropColumn('category_types');
            }
        });
    }
};
