<?php

namespace App\Console\Commands\Tenant;

use App\Console\Commands\System\AllTenant;
use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Models\Base\Tenant;
use App\Models\Tenant\Back\Store;
use App\Models\Tenant\Back\StoreHasUser;
use App\Models\Tenant\Back\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ImportStoreUsersFromCsv extends AllTenant
{
    protected $signature = 'app:import-store-users '
        .self::TENANT_OPTIONS
        .' {--file= : Path to the CSV file} '
        .'{--keep-existing : Do not delete existing store-user links before import} '
        .'{--debug : Print row-level actions}';

    protected $description = 'Delete all store-user links and import from CSV (store_cd -> store_id, login_id -> user_id)';

    protected function handleTenant(Tenant $tenant): void
    {
        $file = (string) ($this->option('file') ?? '');
        $keepExisting = (bool) $this->option('keep-existing');
        $debug = (bool) $this->option('debug');
        $isDryRun = (bool) $this->option('dry-run');

        if ($file === '') {
            $this->error('Please provide --file=/path/to.csv');

            return;
        }

        $filePath = str_starts_with($file, '/') ? $file : base_path($file);
        if (! file_exists($filePath)) {
            $this->error("File not found: {$filePath}");

            return;
        }

        // Ensure helpers like current_tenant() have context (used by cache keys).
        TenantContext::set(TenantContextKey::TENANT_NAME->value, $tenant->database);
        TenantContext::set(TenantContextKey::TENANT_ID->value, $tenant->id);

        if ($isDryRun) {
            $this->warn('[DRY-RUN / PREVIEW] No changes will be committed.');
        }

        $handle = fopen($filePath, 'r');
        if (! $handle) {
            $this->error("Failed to open file: {$filePath}");

            return;
        }

        // Header
        $headerRow = fgetcsv($handle);
        if (! $headerRow) {
            fclose($handle);
            $this->error('Empty or invalid CSV file.');

            return;
        }

        mb_convert_variables('UTF-8', ['SJIS-win', 'SJIS', 'CP932', 'EUC-JP'], $headerRow);
        if (isset($headerRow[0]) && is_string($headerRow[0]) && str_starts_with($headerRow[0], "\xEF\xBB\xBF")) {
            $headerRow[0] = substr($headerRow[0], 3);
        }

        $headerRow = array_map(fn ($h) => trim((string) $h), $headerRow);

        // Accept either snake_case or Japanese export headers.
        $storeCdIdx = $this->findHeaderIndex($headerRow, ['store_cd', '店舗コード']);
        $loginIdIdx = $this->findHeaderIndex($headerRow, ['login_id', 'ログインID']);

        if ($storeCdIdx === null || $loginIdIdx === null) {
            fclose($handle);
            $this->error('CSV headers must include store_cd (or 店舗コード) and login_id (or ログインID).');
            $this->line('Detected headers: '.implode(', ', $headerRow));

            return;
        }

        // Preload maps for fast lookups.
        $storeMap = Store::query()->where('del_flag', Store::STATUS_ACTIVE)->pluck('store_id', 'store_cd')->all();
        $userMap = User::query()->where('del_flag', User::STATUS_ACTIVE)->pluck('id', 'login_id')->all();

        $this->info('Loaded stores='.count($storeMap).', users='.count($userMap));

        if (! $keepExisting) {
            $existingCount = StoreHasUser::query()->count();
            $this->info("Existing store-user rows: {$existingCount}");

            if (! $isDryRun) {
                // Use query builder delete (fast). We clear caches afterwards.
                DB::table((new StoreHasUser)->getTable())->delete();
            }
        } else {
            $this->warn('Keeping existing store-user links (will upsert by unique pair if present).');
        }

        $toInsert = [];
        $inserted = 0;
        $skipped = 0;
        $errors = 0;
        $rowNum = 1; // header is row 1

        while (($row = fgetcsv($handle)) !== false) {
            $rowNum++;
            mb_convert_variables('UTF-8', ['SJIS-win', 'SJIS', 'CP932', 'EUC-JP'], $row);

            $storeCd = isset($row[$storeCdIdx]) ? trim((string) $row[$storeCdIdx]) : '';
            $loginId = isset($row[$loginIdIdx]) ? trim((string) $row[$loginIdIdx]) : '';

            if ($storeCd === '' || $loginId === '') {
                $skipped++;
                if ($debug) {
                    $this->line("[SKIP] Row {$rowNum}: missing store_cd/login_id");
                }

                continue;
            }

            $storeId = $storeMap[$storeCd] ?? null;
            if (! $storeId) {
                $errors++;
                $this->error("[ERROR] Row {$rowNum}: unknown store_cd={$storeCd}");

                continue;
            }

            $userId = $userMap[$loginId] ?? null;
            if (! $userId) {
                $errors++;
                $this->error("[ERROR] Row {$rowNum}: unknown login_id={$loginId}");

                continue;
            }

            $toInsert[] = [
                'user_id' => (int) $userId,
                'store_store_id' => (int) $storeId,
                'del_flag' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if ($debug) {
                $this->line("[OK] Row {$rowNum}: store_cd={$storeCd} -> {$storeId}, login_id={$loginId} -> {$userId}");
            }

            if (count($toInsert) >= 1000) {
                $inserted += $this->flushInserts($toInsert, $keepExisting, $isDryRun);
                $toInsert = [];
            }
        }

        fclose($handle);

        if (! empty($toInsert)) {
            $inserted += $this->flushInserts($toInsert, $keepExisting, $isDryRun);
        }

        // Clear store-user caches (per store + flattened + order approve caches).
        if (! $isDryRun) {
            $this->clearStoreUserCaches(array_values($storeMap), $tenant->database);
        }

        $this->info("Done for {$tenant->database}: inserted={$inserted}, skipped={$skipped}, errors={$errors}");
    }

    private function findHeaderIndex(array $headers, array $candidates): ?int
    {
        foreach ($candidates as $cand) {
            $idx = array_search($cand, $headers, true);
            if ($idx !== false) {
                return (int) $idx;
            }
        }

        // Try case-insensitive for ASCII keys.
        $lower = array_map(fn ($h) => mb_strtolower((string) $h), $headers);
        foreach ($candidates as $cand) {
            $idx = array_search(mb_strtolower((string) $cand), $lower, true);
            if ($idx !== false) {
                return (int) $idx;
            }
        }

        return null;
    }

    private function flushInserts(array $rows, bool $keepExisting, bool $isDryRun): int
    {
        if ($isDryRun) {
            return count($rows);
        }

        // If keep-existing, avoid duplicates by using upsert when possible.
        // We assume the table has a unique constraint on (user_id, store_store_id). If not, this still inserts duplicates.
        if ($keepExisting) {
            DB::table((new StoreHasUser)->getTable())->upsert(
                $rows,
                ['user_id', 'store_store_id'],
                ['del_flag', 'updated_at'],
            );

            return count($rows);
        }

        DB::table((new StoreHasUser)->getTable())->insert($rows);

        return count($rows);
    }

    private function clearStoreUserCaches(array $storeIds, string $tenantDb): void
    {
        // Per-store key used in OrderConverter::getStoreUserIds()
        foreach ($storeIds as $sid) {
            Cache::forget("{$tenantDb}_store_user_ids_{$sid}");
        }

        // Flattened / order-approve caches used in OrderConverter::getAllStoreUserIdsFlat()
        Cache::forget("{$tenantDb}_store_user_ids_flat");
        Cache::forget("order_approve:all_store_users_flat:{$tenantDb}");
    }
}
