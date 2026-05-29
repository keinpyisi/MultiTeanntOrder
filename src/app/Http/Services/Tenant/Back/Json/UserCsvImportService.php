<?php

namespace App\Http\Services\Tenant\Back\Json;

use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\UserInput;
use App\Models\Tenant\Back\Dept;
use App\Models\Tenant\Back\ProductMainCategory;
use App\Models\Tenant\Back\Store;
use App\Models\Tenant\Back\Supplier;
use App\Models\Tenant\Back\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Throwable;

/**
 * User CSV import using the same format as ImportUserData command and export CSV.
 * Use for both CLI (app:import-user-data) and API (user/import with dry_run).
 */
class UserCsvImportService
{
    public function __construct(
        private UserService $userService,
    ) {}

    /**
     * Run import from CSV file. Same format as export (ログインID, パスワード, 氏名, ...).
     *
     * @param  string  $filePath  Absolute path to CSV
     * @param  bool  $dryRun  If true, validate and return preview only (no writes)
     * @return array{preview: bool, summary: array, errors: array, warnings: array, rows?: array}
     */
    public function run(string $filePath, bool $dryRun = false): array
    {
        $tenantName = TenantContext::get(TenantContextKey::TENANT_NAME->value);
        $tenantId = TenantContext::get(TenantContextKey::TENANT_ID->value);
        if (! $tenantName || ! $tenantId) {
            throw ValidationException::withMessages(['tenant' => ['Tenant context is not set.']]);
        }

        $parsed = $this->readAndParseCsv($filePath);
        $headerMap = $parsed['headerMap'];
        $rows = $parsed['rows'];

        if (empty($rows)) {
            return [
                'preview' => $dryRun,
                'summary' => ['total' => 0, 'to_create' => 0, 'to_update' => 0, 'skipped' => 0, 'errors' => 0],
                'errors' => [],
                'warnings' => [],
            ];
        }

        // CLI or single-request execution still uses the inner chunking for transaction safety
        $toCreate = 0;
        $toUpdate = 0;
        $skipped = 0;
        $errors = [];
        $warnings = [];
        $previewRows = [];

        $chunkSize = 200;
        foreach (array_chunk($rows, $chunkSize) as $chunk) {
            $res = $this->processChunk($chunk, $headerMap, $tenantName, $tenantId, $dryRun);

            $toCreate += $res['summary']['to_create'];
            $toUpdate += $res['summary']['to_update'];
            $skipped += $res['summary']['skipped'];
            $errors = array_merge($errors, $res['errors']);
            $warnings = array_merge($warnings, $res['warnings']);
            if (isset($res['rows'])) {
                $previewRows = array_merge($previewRows, $res['rows']);
            }
        }

        $summary = [
            'total' => count($rows),
            'to_create' => $toCreate,
            'to_update' => $toUpdate,
            'inserted' => $toCreate,
            'updated' => $toUpdate,
            'skipped' => $skipped,
            'errors' => count($errors),
        ];

        $result = [
            'preview' => $dryRun,
            'summary' => $summary,
            'errors' => $errors,
            'warnings' => $warnings,
        ];
        if ($dryRun && ! empty($previewRows)) {
            $result['rows'] = $previewRows;
        }

        return $result;
    }

    /**
     * Process a chunk of rows. Used by run() and external chunking logic.
     *
     * @param  array  $rows  Chunk of items with keys [_row, row]
     */
    public function processChunk(array $rows, array $headerMap, string $tenantName, int $tenantId, bool $dryRun = false, ?int $currentUserId = null): array
    {
        $conn = DB::getDefaultConnection();
        $loginIdIndex = array_search('login_id', $headerMap);

        // ====== Collect specific requirements for this chunk ======
        $supplierNames = $this->collectValuesFromRows($rows, $headerMap, 'supplier_name');
        $suppliers = collect();
        if (! empty($supplierNames)) {
            $suppliers = Supplier::on($conn)->whereIn('supplier_name', $supplierNames)->get()->keyBy('supplier_name');
        }

        $deptNames = $this->collectValuesFromRows($rows, $headerMap, 'dept_name');
        $depts = collect();
        if (! empty($deptNames)) {
            $depts = Dept::on($conn)->whereIn('dept_name', $deptNames)->get()->keyBy('dept_name');
        }

        $loginIds = array_map(fn ($r) => isset($r['row'][$loginIdIndex]) ? trim($r['row'][$loginIdIndex]) : null, $rows);
        $loginIds = array_values(array_filter(array_unique(array_map('trim', $loginIds)), fn ($v) => ! empty($v)));
        $existingUsersByLogin = collect();
        if (! empty($loginIds)) {
            $existingUsersByLogin = User::on($conn)->whereIn('login_id', $loginIds)->get()->keyBy('login_id');
        }

        $roleCache = [];
        $toCreate = 0;
        $toUpdate = 0;
        $skipped = 0;
        $errors = [];
        $warnings = [];
        $previewRows = [];

        if ($dryRun) {
            foreach ($rows as $item) {
                $rowNum = $item['_row'];
                $row = $item['row'];
                $userData = $this->buildUserDataFromRow($row, $headerMap, $suppliers, $depts, $conn, $rowNum, $warnings);
                if ($userData === null) {
                    $skipped++;

                    continue;
                }
                $userData['tenant_id'] = $tenantId;
                $userData['tenant_name'] = $tenantName;

                $existingUser = $existingUsersByLogin->get($userData['user_login_id']);
                if ($existingUser && $currentUserId && (int) $existingUser->id === (int) $currentUserId) {
                    $skipped++;
                    $warnings[] = "Row {$rowNum}: Skipping current authenticated user ({$userData['user_login_id']}) to avoid session invalidation.";

                    continue;
                }
                if ($existingUser) {
                    $toUpdate++;
                    $previewRows[] = ['row' => $rowNum, 'action' => 'update', 'login_id' => $userData['user_login_id'], 'id' => $existingUser->id];
                } else {
                    $toCreate++;
                    $previewRows[] = ['row' => $rowNum, 'action' => 'create', 'login_id' => $userData['user_login_id']];
                }
            }
        } else {
            DB::beginTransaction();
            try {
                foreach ($rows as $item) {
                    $rowNum = $item['_row'];
                    $row = $item['row'];
                    $userData = $this->buildUserDataFromRow($row, $headerMap, $suppliers, $depts, $conn, $rowNum, $warnings);
                    if ($userData === null) {
                        $skipped++;

                        continue;
                    }
                    $userData['tenant_id'] = $tenantId;
                    $userData['tenant_name'] = $tenantName;

                    $existingUser = $existingUsersByLogin->get($userData['user_login_id']);
                    if ($existingUser && $currentUserId && (int) $existingUser->id === (int) $currentUserId) {
                        $skipped++;
                        Log::info("User import row {$rowNum} skipped: current authenticated user ({$userData['user_login_id']})");

                        continue;
                    }

                    $roleName = $userData['_role_name'] ?? null;
                    unset($userData['_role_name']);

                    $roleIdsForBothGuards = null;
                    if (! empty($roleName)) {
                        if (! isset($roleCache[$roleName])) {
                            $roleCache[$roleName] = $this->ensureRoleForBothGuards($roleName, $conn);
                        }
                        $roleIdsForBothGuards = $roleCache[$roleName];
                        $userData['role_id'] = $roleIdsForBothGuards['sanctum'];
                    }

                    $inputs = UserInput::fromArray($userData);
                    try {
                        if ($existingUser) {
                            $this->userService->update($inputs, $tenantName, (string) $existingUser->id);
                            $toUpdate++;
                            $user = $existingUser;
                        } else {
                            $this->userService->store($inputs);
                            $toCreate++;
                            $user = User::on($conn)->where('login_id', $userData['user_login_id'])->first();
                            if ($user) {
                                $existingUsersByLogin->put($userData['user_login_id'], $user);
                            }
                        }
                        if ($user && $roleIdsForBothGuards !== null) {
                            $this->syncRoleForBothGuards($user, $roleIdsForBothGuards, $conn);
                        }
                    } catch (Throwable $e) {
                        $errors[$rowNum] = $e->getMessage();
                        Log::error("User import row {$rowNum} failed", ['login_id' => $userData['user_login_id'], 'error' => $e->getMessage()]);
                    }
                }
                DB::commit();
            } catch (Throwable $e) {
                DB::rollBack();
                throw $e;
            }
        }

        return [
            'summary' => [
                'to_create' => $toCreate,
                'to_update' => $toUpdate,
                'skipped' => $skipped,
            ],
            'errors' => $errors,
            'warnings' => $warnings,
            'rows' => $previewRows,
        ];
    }

    /**
     * Read CSV and return rows + header mapping (same format as ImportUserData / export).
     */
    public function readAndParseCsv(string $filePath): array
    {
        if (! file_exists($filePath)) {
            throw ValidationException::withMessages(['file' => ['File not found.']]);
        }
        $handle = fopen($filePath, 'r');
        if (! $handle) {
            throw ValidationException::withMessages(['file' => ['Failed to open file.']]);
        }

        $headerRow = fgetcsv($handle);
        if (! $headerRow) {
            fclose($handle);
            throw ValidationException::withMessages(['file' => ['Empty or invalid CSV.']]);
        }

        $sample = implode(',', array_filter($headerRow, static fn ($v) => $v !== null && $v !== ''));
        $encoding = mb_detect_encoding($sample, ['UTF-8', 'SJIS-win', 'SJIS', 'CP932', 'EUC-JP'], true) ?: 'SJIS-win';
        if ($encoding !== 'UTF-8') {
            mb_convert_variables('UTF-8', $encoding, $headerRow);
        }
        if (isset($headerRow[0]) && str_starts_with($headerRow[0], "\xEF\xBB\xBF")) {
            $headerRow[0] = substr($headerRow[0], 3);
        }

        $mapping = $this->getCsvHeaderMapping();
        $headerMap = [];
        foreach ($headerRow as $index => $name) {
            $name = trim($name);
            if (isset($mapping[$name])) {
                $headerMap[$index] = $mapping[$name];
            }
        }
        if (empty($headerMap)) {
            fclose($handle);
            throw ValidationException::withMessages(['file' => ['No valid CSV headers found.']]);
        }

        $loginIdIndex = array_search('login_id', $headerMap);
        if ($loginIdIndex === false) {
            fclose($handle);
            throw ValidationException::withMessages(['file' => ['CSV must contain a column mapping to login_id (e.g. ログインID).']]);
        }

        $rows = [];
        $rowNum = 1;
        while (($row = fgetcsv($handle)) !== false) {
            $rowNum++;
            if ($encoding !== 'UTF-8') {
                mb_convert_variables('UTF-8', $encoding, $row);
            }
            $loginId = isset($row[$loginIdIndex]) ? trim($row[$loginIdIndex]) : '';
            if ($loginId === '') {
                continue;
            }
            $rows[] = ['_row' => $rowNum, 'row' => $row];
        }
        fclose($handle);

        $loginIds = array_map(fn ($r) => trim($r['row'][$loginIdIndex]), $rows);
        $dupes = array_diff_assoc($loginIds, array_unique($loginIds));
        if (! empty($dupes)) {
            throw ValidationException::withMessages([
                'login_id' => ['Duplicate login_id in CSV: '.implode(', ', array_unique($dupes))],
            ]);
        }

        return [
            'rows' => $rows,
            'headerMap' => $headerMap,
            'loginIdIndex' => $loginIdIndex,
            'encoding' => $encoding,
        ];
    }

    public function getCsvHeaderMapping(): array
    {
        $mapping = [
            'ログインID' => 'login_id',
            'パスワード' => 'password',
            '氏名' => 'user_name',
            'メールアドレス' => 'email',
            'ロール' => 'role',
            '備考' => 'note',
            '担当店舗コード' => 'store_cd',
            '担当店舗名' => 'store_name',
            'サプライヤー' => 'supplier_name',
        ];
        $dummy = new User;
        foreach ($dummy->csvMapping ?? [] as $label => $cfg) {
            $col = $cfg['db_column'] ?? '';
            if ($col !== '') {
                $mapping[$label] = $col;
            }
        }
        for ($i = 1; $i <= 10; $i++) {
            $mapping['メインカテゴリ―'.$i] = 'product_main_category';
            $mapping['メインカテゴリー'.$i] = 'product_main_category';
        }
        for ($i = 1; $i <= 30; $i++) {
            $mapping['担当部門'.$i] = 'dept_name';
        }

        return $mapping;
    }

    private function collectValuesFromRows(array $rows, array $headerMap, string $column): array
    {
        $values = [];
        foreach ($rows as $item) {
            $row = $item['row'];
            foreach ($headerMap as $idx => $col) {
                if ($col === $column && isset($row[$idx])) {
                    $v = trim($row[$idx]);
                    if ($v !== '') {
                        $values[] = $v;
                    }
                }
            }
        }

        return array_values(array_unique($values));
    }

    private function buildUserDataFromRow(array $row, array $headerMap, $suppliers, $depts, string $conn, int $rowNum, array &$warnings): ?array
    {
        $userData = [
            'user_login_id' => null,
            'user_name' => null,
            'password' => null,
            'email' => null,
            'note' => null,
            'supplier_id' => null,
            'role_id' => null,
            'store_id' => null,
            'product_main_category_id' => null,
            'dept_id' => null,
            '_role_name' => null,
        ];
        $productMainCategoryNames = [];
        $deptNamesForRow = [];
        $storeCd = null;
        $storeName = null;

        foreach ($row as $index => $value) {
            if (! isset($headerMap[$index])) {
                continue;
            }
            $column = $headerMap[$index];
            $value = trim($value ?? '');

            if ($column === 'login_id') {
                $userData['user_login_id'] = $value;
            } elseif ($column === 'password') {
                $userData['password'] = $value;
            } elseif ($column === 'role') {
                $userData['_role_name'] = $value;
            } elseif ($column === 'store_cd') {
                $storeCd = $value;
            } elseif ($column === 'store_name') {
                $storeName = $value;
            } elseif ($column === 'supplier_name') {
                if ($value !== '' && $suppliers->has($value)) {
                    $userData['supplier_id'] = $suppliers[$value]->supplier_id;
                }
            } elseif ($column === 'product_main_category') {
                if ($value !== '') {
                    $productMainCategoryNames[] = $value;
                }
            } elseif ($column === 'dept_name') {
                if ($value !== '' && $depts->has($value)) {
                    $deptNamesForRow[] = $value;
                }
            } else {
                $userData[$column] = $value;
            }
        }

        if (empty($userData['user_login_id'])) {
            return null;
        }

        if (! empty($productMainCategoryNames)) {
            $pmcIds = ProductMainCategory::on($conn)->whereIn('name', array_unique($productMainCategoryNames))->pluck('id')->all();
            $userData['product_main_category_id'] = array_values($pmcIds);
        }
        if (! empty($deptNamesForRow)) {
            $userData['dept_id'] = collect($deptNamesForRow)->unique()->map(fn ($name) => $depts[$name]->dept_id)->values()->all();
        }

        $storeId = null;
        if ($storeCd !== null && $storeCd !== '') {
            $store = Store::on($conn)->where('store_cd', $storeCd)->first();
            if (! $store && ctype_digit((string) $storeCd)) {
                $padded = str_pad($storeCd, 5, '0', STR_PAD_LEFT);
                if ($padded !== $storeCd) {
                    $store = Store::on($conn)->where('store_cd', $padded)->first();
                }
            }
            if (! $store && ctype_digit((string) $storeCd)) {
                $trimmed = ltrim($storeCd, '0');
                if ($trimmed !== '' && $trimmed !== $storeCd) {
                    $store = Store::on($conn)->where('store_cd', $trimmed)->first();
                }
            }
            if (! $store) {
                $warnings[] = "Row {$rowNum}: Store not found (cd): {$storeCd} ({$storeName})";
            } else {
                $storeId = $store->store_id;
            }
        }
        $userData['store_id'] = $storeId ? [$storeId] : null;

        return $userData;
    }

    private function ensureRoleForBothGuards(string $roleName, string $conn): array
    {
        $roles = [];
        foreach (['tenants', 'sanctum'] as $guardName) {
            $role = Role::on($conn)->where('name', $roleName)->where('guard_name', $guardName)->first();
            if (! $role) {
                $id = DB::connection($conn)->table('roles')->insertGetId([
                    'name' => $roleName,
                    'guard_name' => $guardName,
                    'created_at' => now(),
                    'updated_at' => now(),
                ], 'id');
                $roles[$guardName] = $id;
            } else {
                $roles[$guardName] = $role->id;
            }
        }

        return $roles;
    }

    private function syncRoleForBothGuards(User $user, array $roleIdsForBothGuards, string $conn): void
    {
        $modelType = get_class($user);
        foreach ($roleIdsForBothGuards as $roleId) {
            DB::connection($conn)->table('model_has_roles')->updateOrInsert(
                [
                    'role_id' => $roleId,
                    'model_id' => $user->id,
                    'model_type' => $modelType,
                ],
                [
                    'role_id' => $roleId,
                    'model_id' => $user->id,
                    'model_type' => $modelType,
                ]
            );
        }
    }
}
