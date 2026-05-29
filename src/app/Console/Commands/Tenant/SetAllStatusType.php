<?php

namespace App\Console\Commands\Tenant;

use App\Console\Commands\System\AllTenant;
use App\Models\Base\Tenant;
use App\Models\Tenant\Back\Status;
use Illuminate\Support\Facades\DB;
use Throwable;

class SetAllStatusType extends AllTenant
{
    protected $signature =
        'tenants:status:set-type '.
        self::TENANT_OPTIONS.
        ' {--dry : Dry-run (show what will change)}'.
        ' {--preview : Show a preview before/after}';

    protected $description = '全テナントの status.status_type を「定番商品」に強制更新する';

    protected function handleTenant(Tenant $tenant): void
    {
        $conn = DB::getDefaultConnection();

        $isDry = (bool) $this->option('dry');
        $preview = (bool) $this->option('preview');

        $this->info("[{$tenant->database}] Updating status_type → 定番商品...");

        try {
            // BEFORE snapshot
            $before = Status::on($conn)->select('status_id', 'status', 'status_type')->get();
            $count = $before->count();

            if ($count === 0) {
                $this->line("{$tenant->database}: No status found.");

                return;
            }

            if ($preview) {
                $rows = $before
                    ->take(20)
                    ->map(function ($s) {
                        return [$s->status_id, $s->status, $s->status_type];
                    })
                    ->toArray();

                $this->table(['ID', 'Status', 'Before Type'], $rows);
            }

            if ($isDry) {
                $this->comment("[DRY RUN] Would update {$count} rows.");

                return;
            }

            // Perform update
            DB::connection($conn)
                ->table('status')
                ->update([
                    'status_type' => '定番商品',
                    'updated_at' => now(),
                ]);

            $this->info("[{$tenant->database}] Updated rows = {$count}");

            if ($preview) {
                // AFTER snapshot
                $after = Status::on($conn)
                    ->select('status_id', 'status', 'status_type')
                    ->take(20)
                    ->get()
                    ->map(fn ($s) => [$s->status_id, $s->status, $s->status_type])
                    ->toArray();

                $this->table(['ID', 'Status', 'After Type'], $after);
            }
        } catch (Throwable $e) {
            $this->error("[{$tenant->database}] ERROR: ".$e->getMessage());
        }
    }
}
