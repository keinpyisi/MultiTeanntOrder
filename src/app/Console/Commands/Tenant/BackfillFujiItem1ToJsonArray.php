<?php

namespace App\Console\Commands\Tenant;

use App\Console\Commands\System\AllTenant;
use App\Enums\Tenant;
use App\Models\Base\Tenant as TenantModel;
use App\Models\Tenant\Back\ProductTenantDefine;
use Illuminate\Support\Facades\DB;

/**
 * BackfillFujiItem1ToJsonArray
 *
 * Converts legacy plain-string item_1 values on Fuji's product_tenant_define
 * records into single-element JSON arrays, e.g. "ASSAS" → '["ASSAS"]'.
 *
 * This is a one-time migration for records saved before the array-based
 * supplier management code (item_1) feature was introduced.
 *
 * Usage:
 *   php artisan tenants:backfill-fuji-item1-json --tenant=fuji
 *   php artisan tenants:backfill-fuji-item1-json --tenant=fuji --dry-run
 *   php artisan tenants:backfill-fuji-item1-json --tenant=fuji --preview
 */
class BackfillFujiItem1ToJsonArray extends AllTenant
{
    protected $signature = 'tenants:backfill-fuji-item1-json '
        .self::TENANT_OPTIONS
        .' {--preview : Print sample records before/after without updating}';

    protected $description = 'Fuji: item_1 を plain string から JSON array に変換します（例: "ASSAS" → [\"ASSAS\"]）';

    protected function handleTenant(TenantModel $tenant): void
    {
        // Only run for Fuji tenant
        if ($tenant->database !== Tenant::FUJI->value) {
            $this->line("[{$tenant->database}] Skipped (not Fuji).");

            return;
        }

        $conn = DB::getDefaultConnection();
        $isDry = (bool) $this->option('dry-run');
        $preview = (bool) $this->option('preview');

        // Find all product_tenant_define rows where item_1:
        //   - is not null / not empty
        //   - does NOT already start with '[' (i.e., not yet a JSON array)
        $rows = ProductTenantDefine::on($conn)
            ->whereNotNull('item_1')
            ->where('item_1', '!=', '')
            ->whereRaw("item_1 NOT LIKE '[%'")
            ->get(['product_tenant_define_id', 'product_product_id', 'item_1']);

        $total = $rows->count();
        $this->info("[{$tenant->database}] Found {$total} record(s) to migrate.");

        if ($total === 0) {
            return;
        }

        if ($preview) {
            $this->table(
                ['define_id', 'product_product_id', 'item_1 (current)', 'item_1 (after)'],
                $rows->take(20)->map(fn ($r) => [
                    $r->product_tenant_define_id,
                    $r->product_product_id,
                    $r->item_1,
                    json_encode([$r->item_1], JSON_UNESCAPED_UNICODE),
                ])->toArray()
            );

            if ($total > 20) {
                $this->line('  ... and '.($total - 20).' more.');
            }
        }

        if ($isDry) {
            $this->comment('[DRY-RUN] No updates made.');

            return;
        }

        $updated = 0;
        foreach ($rows as $row) {
            $jsonValue = json_encode([$row->item_1], JSON_UNESCAPED_UNICODE);

            ProductTenantDefine::on($conn)
                ->where('product_tenant_define_id', $row->product_tenant_define_id)
                ->update(['item_1' => $jsonValue]);

            $updated++;
        }

        $this->info("[{$tenant->database}] Migration complete: {$updated} record(s) updated.");
    }
}
