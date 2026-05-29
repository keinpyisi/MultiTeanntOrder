<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('expense_has_product') || ! Schema::hasColumn('expense_has_product', 'price')) {
            return;
        }

        $driver = DB::getDriverName();
        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE expense_has_product ALTER COLUMN price TYPE numeric(15,2) USING price::numeric');

            return;
        }

        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE expense_has_product MODIFY price DECIMAL(15,2) NULL');
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('expense_has_product') || ! Schema::hasColumn('expense_has_product', 'price')) {
            return;
        }

        $driver = DB::getDriverName();
        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE expense_has_product ALTER COLUMN price TYPE integer USING ROUND(price)::integer');

            return;
        }

        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE expense_has_product MODIFY price INT NULL');
        }
    }
};
