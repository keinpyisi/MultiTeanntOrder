<?php

use App\Models\Tenant\Back\StoreGroup;
use App\Models\Tenant\Back\User;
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
        Schema::create('user_has_store_groups', function (Blueprint $table) {
            $table->id('user_store_group_id')->comment('ID');
            $table->foreignIdFor(User::class)->comment('ユーザーID');
            $table->foreignIdFor(StoreGroup::class)->comment('店舗グループID');
            $table->timestamps();
        });
        DB::statement("COMMENT ON TABLE user_has_store_groups IS '店舗グループとユーザーの管理'");

        // Migrate existing user to store group relationships
        $storeUserRelations = DB::table('store_has_user')
            ->join('store', 'store.store_id', '=', 'store_has_user.store_store_id')
            ->whereNotNull('store.store_group_store_group_id')
            ->select('store_has_user.user_id', 'store.store_group_store_group_id')
            ->distinct()
            ->get();

        $inserts = [];
        $now = now();
        foreach ($storeUserRelations as $relation) {
            $inserts[] = [
                'user_id' => $relation->user_id,
                'store_group_store_group_id' => $relation->store_group_store_group_id,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        // Insert in chunks to avoid memory issues or query length limits
        foreach (array_chunk($inserts, 500) as $chunk) {
            DB::table('user_has_store_groups')->insertOrIgnore($chunk);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_has_store_groups');
    }
};
