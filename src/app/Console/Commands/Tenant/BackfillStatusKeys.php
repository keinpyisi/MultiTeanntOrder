<?php

namespace App\Console\Commands\Tenant;

use App\Console\Commands\System\AllTenant;
use App\Http\Inputs\GuardInput;
use App\Http\Services\Tenant\Back\Json\GuardsService;
use App\Models\Base\Tenant;
use App\Models\Tenant\Back\Status;
use Illuminate\Support\Facades\DB;
use Throwable;

class BackfillStatusKeys extends AllTenant
{
    /**
     * Options:
     *  --dry      : Do not update; just show counts
     *  --preview  : Print BEFORE/AFTER samples
     */
    protected $signature = 'tenants:backfill-status-keys '.self::TENANT_OPTIONS.' {--dry} {--preview}';

    protected $description = '既存のstatusレコードに status_key を採番して埋めます（null/空のみ）。';

    protected function handleTenant(Tenant $tenant): void
    {
        $conn = DB::getDefaultConnection(); // set by AllTenant bootstrap
        $isDry = (bool) $this->option('dry');
        $preview = (bool) $this->option('preview');

        try {
            // BEFORE stats
            $missingCount = Status::on($conn)
                ->where(function ($q) {
                    $q->whereNull('status_key')->orWhere('status_key', '');
                })
                ->count();

            $total = Status::on($conn)->count();
            $this->info("[{$tenant->database}] total={$total}, missing={$missingCount}");

            if ($missingCount === 0) {
                if ($preview) {
                    $this->line('No rows to backfill.');
                }

                return;
            }

            if ($preview) {
                $samples = Status::on($conn)
                    ->where(function ($q) {
                        $q->whereNull('status_key')->orWhere('status_key', '');
                    })
                    ->limit(10)
                    ->get(['status_id', 'status', 'status_type', 'status_key']);
                $this->table(
                    ['ID', 'Status', 'Type', 'Key'],
                    $samples->map(fn ($s) => [$s->status_id, $s->status, $s->status_type, $s->status_key ?? '(null)'])->toArray(),
                );
            }

            if ($isDry) {
                $this->comment('[DRY RUN] Skipping updates.');

                return;
            }

            // Ensure the sequence exists (safe even if exists)
            DB::connection($conn)->statement('
        CREATE SEQUENCE IF NOT EXISTS status_key_seq
          START WITH 1 INCREMENT BY 1 MINVALUE 1 NO MAXVALUE CACHE 1
      ');

            // Optional: align sequence to be >= max existing numeric part
            DB::connection($conn)->statement("
        DO $$
        DECLARE maxnum bigint;
        BEGIN
          SELECT COALESCE(MAX((regexp_replace(status_key, '^ST-', ''))::bigint), 0)
          INTO maxnum
          FROM status
          WHERE status_key ~ '^ST-[0-9]+$';

          IF maxnum IS NOT NULL AND maxnum > 0 THEN
            PERFORM setval('status_key_seq', maxnum);
          END IF;
        END$$;
      ");

            // Backfill in a transaction
            DB::connection($conn)->transaction(function () use ($conn) {
                // ⬇ Resolve guards service once per-tenant (via container)
                /** @var GuardsService $guardsService */
                $guardsService = app(GuardsService::class);

                // Lock rows to avoid duplicates under concurrent runs
                $rows = Status::on($conn)
                    ->where(function ($q) {
                        $q->whereNull('status_key')->orWhere('status_key', '');
                    })
                    ->lockForUpdate()
                    ->get();

                foreach ($rows as $row) {
                    // 1) Generate and save key
                    $row->status_key = Status::generateStatusKey();
                    $row->save();

                    // 2) Create per-status permissions/role (idempotent)
                    //    - permissions for this key
                    $guardInput = GuardInput::fromArray([
                        'name' => $row->status_key, // e.g., ST-0000123
                    ]);
                    $permissions = $guardsService->permission_store($guardInput);
                    $permissionIds = collect($permissions)->pluck('id')->all();

                    //    - role with those permissions (role name == status_key)
                    $roleInput = GuardInput::fromArray([
                        'name' => $row->status_key,
                        'permission_ids' => $permissionIds,
                    ]);
                    $guardsService->store($roleInput);

                    // (No global role/user updates — per your requirement)
                }
            });

            $this->info("[{$tenant->database}] Backfill complete.");
            if ($preview) {
                $afterMissing = Status::on($conn)
                    ->where(function ($q) {
                        $q->whereNull('status_key')->orWhere('status_key', '');
                    })
                    ->count();
                $this->line("Missing after: {$afterMissing}");
            }
        } catch (Throwable $e) {
            $this->error("Failed for tenant {$tenant->database}: {$e->getMessage()}");
            // keep going to next tenant
        }
    }
}
