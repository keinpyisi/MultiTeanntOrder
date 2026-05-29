<?php

namespace App\Console\Commands\Tenant;

use App\Console\Commands\System\AllTenant;
use App\Http\Inputs\GuardInput;
use App\Http\Services\Tenant\Back\Json\GuardsService;
use App\Models\Base\Tenant;
use App\Models\Tenant\Back\ProductMainCategory;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Throwable;

class BackfillMainCategoryStatCardPermissions extends AllTenant
{
    /**
     * Options:
     *  --dry      : Do not update; just show counts
     *  --preview  : Print samples
     *  --only-missing : Only create when the role does not exist yet (default behavior is already "safe")
     */
    protected $signature =
        'tenants:backfill-main-category-statcard-permissions '.
        self::TENANT_OPTIONS.
        ' {--dry} {--preview} {--only-missing}';

    protected $description = '既存の product_main_categories から「(統計カード){name} 今月の発注金額」権限/ロールを作成（idempotent）。';

    protected function handleTenant(Tenant $tenant): void
    {
        $conn = DB::getDefaultConnection(); // set by AllTenant bootstrap
        $isDry = (bool) $this->option('dry');
        $preview = (bool) $this->option('preview');
        $onlyMissing = (bool) $this->option('only-missing');

        try {
            /** @var GuardsService $guardsService */
            $guardsService = app(GuardsService::class);

            $total = ProductMainCategory::on($conn)->count();

            // Compute how many are "missing roles" by name rule
            $missingCount = ProductMainCategory::on($conn)
                ->get(['id', 'name'])
                ->filter(function ($c) use ($conn) {
                    $name = trim((string) ($c->name ?? ''));
                    if ($name === '') {
                        return false;
                    }
                    $roleName = '(統計カード)'.$name.' 今月の発注金額';

                    return ! Role::on($conn)->where('name', $roleName)->exists();
                })
                ->count();

            $this->info("[{$tenant->database}] total_categories={$total}, missing_roles={$missingCount}");

            if ($total === 0) {
                if ($preview) {
                    $this->line('No categories.');
                }

                return;
            }

            if ($preview) {
                // show sample of first 10 categories with computed role names
                $samples = ProductMainCategory::on($conn)
                    ->orderBy('id')
                    ->limit(10)
                    ->get(['id', 'name', 'code', 'type']);

                $this->table(
                    ['ID', 'Name', 'Code', 'Type', 'RoleName'],
                    $samples
                        ->map(function ($c) {
                            $n = trim((string) ($c->name ?? ''));

                            return [
                                $c->id,
                                $c->name,
                                $c->code,
                                $c->type,
                                $n !== '' ? '(統計カード)'.$n.' 今月の発注金額' : '(name empty)',
                            ];
                        })
                        ->toArray(),
                );
            }

            if ($isDry) {
                $this->comment('[DRY RUN] Skipping creation.');

                return;
            }

            DB::connection($conn)->transaction(function () use ($conn, $guardsService, $onlyMissing, $preview) {
                // Lock categories to keep this run consistent under concurrency
                $cats = ProductMainCategory::on($conn)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get(['id', 'name']);

                $created = 0;
                $skippedEmpty = 0;
                $skippedExisting = 0;

                foreach ($cats as $cat) {
                    $catName = trim((string) ($cat->name ?? ''));
                    if ($catName === '') {
                        $skippedEmpty++;

                        continue;
                    }

                    // IMPORTANT: do not change naming rule
                    $roleName = '(統計カード)'.$catName.' 今月の発注金額';

                    $roleExists = Role::on($conn)->where('name', $roleName)->exists();

                    if ($onlyMissing && $roleExists) {
                        $skippedExisting++;

                        continue;
                    }

                    // Lock the role row (if exists) to reduce race conditions
                    Role::on($conn)->where('name', $roleName)->lockForUpdate()->first();

                    // 1) Ensure permissions exist (idempotent)
                    $guardInput = GuardInput::fromArray(['name' => $roleName]);
                    $permissions = $guardsService->permission_store($guardInput);
                    $permissionIds = collect($permissions)->pluck('id')->all();

                    // 2) Ensure role exists + has those permissions (idempotent)
                    $roleInput = GuardInput::fromArray([
                        'name' => $roleName,
                        'permission_ids' => $permissionIds,
                    ]);
                    $guardsService->store($roleInput);

                    if (! $roleExists) {
                        $created++;
                    }
                }

                if ($preview) {
                    $this->line("Created new roles: {$created}");
                    $this->line("Skipped (empty name): {$skippedEmpty}");
                    if ($onlyMissing) {
                        $this->line("Skipped (already existed): {$skippedExisting}");
                    }
                }
            });

            $this->info("[{$tenant->database}] Backfill complete.");
        } catch (Throwable $e) {
            $this->error("Failed for tenant {$tenant->database}: {$e->getMessage()}");
            // keep going to next tenant
        }
    }
}
