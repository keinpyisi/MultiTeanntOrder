<?php

namespace App\Http\Repositories\Tenant\Back\Json;

use App\Enums\FilenameMap;
use App\Enums\Role as E_ROLE;
use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\GuardInput;
use App\Http\Inputs\SupplierInput;
use App\Http\Services\Tenant\Back\Json\GuardsService;
use App\Http\Traits\TracksActivityTrait;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\OrderHasProduct;
use App\Models\Tenant\Back\Supplier;
use App\Models\Tenant\Back\User;
use App\Support\PerformanceProfiler;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Class SupplierRepository
 *
 * Manages supplier CRUD operations, role/permission assignments,
 * and integrates with GuardsRepository for dynamic Spatie role control.
 */
class SupplierRepository
{
    protected $guardsService;

    use TracksActivityTrait;
    use UtalityTraits;

    public function __construct(GuardsService $guardsService)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->guardsService = $guardsService;
    }

    /**
     * Display a paginated list of suppliers with optional search and sorting.
     */
    public function index(SupplierInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $query = Supplier::active();

            // ── Filter: supplier_key(s)
            $rawKeys = $inputs->supplier_key ?? ($inputs->supplier_keys ?? null);

            if (! is_null($rawKeys)) {
                if (is_string($rawKeys)) {
                    $rawKeys = preg_split('/[,\s]+/', $rawKeys, -1, PREG_SPLIT_NO_EMPTY);
                } elseif (! is_array($rawKeys)) {
                    $rawKeys = [$rawKeys];
                }

                $keys = array_values(
                    array_unique(
                        array_filter(array_map(static fn ($v) => trim((string) $v), $rawKeys), static fn ($v) => $v !== ''),
                    ),
                );

                if (! empty($keys)) {
                    $query->whereIn('supplier_key', $keys);
                }
            }

            // ── Search
            $keyword = $inputs->keyword ?? null;
            if (! empty($keyword)) {
                $query->where(function ($q) use ($keyword) {
                    $q->where('supplier_name', 'LIKE', "%{$keyword}%");
                });
            }

            // ── Sorting (validate order)
            $sortField = $inputs->sort_by ?? 'supplier_id';
            $sortOrder = strtolower((string) ($inputs->sort_order ?? 'asc'));
            $sortOrder = in_array($sortOrder, ['asc', 'desc'], true) ? $sortOrder : 'asc';

            $allowedSortFields = ['supplier_id', 'created_at', 'updated_at'];
            if (in_array($sortField, $allowedSortFields, true)) {
                $query->orderBy($sortField, $sortOrder);
            }

            // ── Pagination
            $perPageInput = $inputs->per_page ?? null;
            if ($perPageInput === 'all') {
                return $this->enrichSupplierCollection($query->get());
            }

            $perPage = (int) ($perPageInput ?? (TenantContext::get(TenantContextKey::SETTINGS->value)['per_page'] ?? 10));
            $perPage = $perPage > 0 ? $perPage : 10;

            $paginator = $query->paginate($perPage);
            $paginator->setCollection($this->enrichSupplierCollection($paginator->getCollection()));

            return $paginator;
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * 一覧用: 紐付け本部の表示名を付与（linked_honbu_display）。
     *
     * @param  Collection<int, Supplier>  $suppliers
     * @return Collection<int, Supplier>
     */
    private function enrichSupplierCollection(Collection $suppliers): Collection
    {
        $allLinkedIds = [];
        foreach ($suppliers as $s) {
            foreach ($s->linked_honbu_supplier_ids ?? [] as $id) {
                $allLinkedIds[(int) $id] = true;
            }
        }
        $ids = array_keys($allLinkedIds);
        $nameById = [];
        if ($ids !== []) {
            $nameById = Supplier::query()
                ->whereIn('supplier_id', $ids)
                ->pluck('supplier_name', 'supplier_id')
                ->all();
        }

        return $suppliers->map(function (Supplier $s) use ($nameById) {
            $labels = [];
            foreach ($s->linked_honbu_supplier_ids ?? [] as $id) {
                $id = (int) $id;
                if (isset($nameById[$id])) {
                    $labels[] = $nameById[$id];
                }
            }
            $s->setAttribute('linked_honbu_display', $labels === [] ? null : implode('、', $labels));

            return $s;
        });
    }

    /**
     * Store a new supplier and assign roles/permissions accordingly.
     *
     * @return array|Exception
     */
    public function store(SupplierInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            // Check if supplier already exists
            $existingsupplier = Supplier::where('supplier_name', $inputs->supplier_name)->first();
            if ($existingsupplier) {
                // If supplier exists, get the associated role
                $role = Role::where('name', $existingsupplier->supplier_key)->first();

                // Return just supplier_id and role
                return [
                    'supplier_id' => $existingsupplier->supplier_id,
                    'role' => $role,
                ];
            }
            DB::beginTransaction();
            $supplier = new Supplier;
            $supplier->supplier_name = $inputs->supplier_name;
            $supplier->note = $inputs->note;
            $supplier->del_flag = Supplier::STATUS_ACTIVE;
            // ✅ NEW billing columns
            $supplier->billing_closing_day = $inputs->billing_closing_day; // int|null
            $supplier->billing_rule = is_array($inputs->billing_rule) ? $inputs->billing_rule : null;
            $this->assignCategoryFields($supplier, $inputs, true);
            $supplier->save();
            // 業者ロール与える
            $guardInput = GuardInput::fromArray([
                'name' => $supplier->supplier_key,
            ]);

            $permissions = $this->guardsService->permission_store($guardInput);
            $permission_ids = [];
            foreach ($permissions as $permission) {
                $permission_ids[] = $permission->id;
            }
            // 業者専用のロールを作成
            $input = GuardInput::fromArray(['name' => $supplier->supplier_key, 'permission_ids' => $permission_ids]);
            $role = $this->guardsService->store($input);
            // 業者ロールに全ての業者権限を与える
            $existingPermission = Permission::where('name', 'LIKE', 'S_%')
                ->whereNot('name', $supplier->supplier_key)
                ->pluck('id')
                ->toArray();

            // 既存の配列に新しい権限IDを追加
            $permission_ids = array_merge($permission_ids, $existingPermission);
            $input = GuardInput::fromArray(['name' => E_ROLE::SUPPLIER->toString(), 'permission_ids' => $permission_ids]);
            $role = $this->guardsService->store($input);
            // 業者ロールを持つユーザーを取得
            $usersWithsupplierRole = User::role(E_ROLE::SUPPLIER->toString())->get();

            foreach ($usersWithsupplierRole as $user) {
                // 現在の権限を記録
                $currentPermissions = $user->getAllPermissions()->pluck('id')->toArray();
                $permission_ids = array_merge($currentPermissions, $permission_ids);

                // ユーザーの全ての権限を削除
                $user->permissions()->detach();

                // 削除後の権限を確認（デバッグ用）
                //  $afterDetachPermissions = $user->getAllPermissions()->pluck('id')->toArray();

                // 新しい権限が実際にデータベースに存在することを確認
                $validPermissions = Permission::whereIn('id', $permission_ids)->whereNot('guard_name', 'tenant')->get();

                if ($validPermissions->isNotEmpty()) {
                    // 新しい権限を追加
                    foreach ($validPermissions as $permission) {
                        // log_message("PERMISSION GIVEN",$permission);
                        $user->givePermissionTo($permission);
                    }

                    // 最終的な権限を確認
                    // $finalPermissions = $user->getAllPermissions();
                } else {
                    log_message('No valid permissions found to add');
                }
            }
            $this->addRecentActivity('サプライヤーを登録しました', [], null, $supplier);
            $data = [
                'supplier_id' => $supplier->supplier_id,
                'role' => $role,
            ];
            DB::commit();

            return $data;
        } catch (Exception $ex) {
            log_message($ex);
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Display a specific supplier.
     *
     * @return Supplier|Exception
     */
    public function show(SupplierInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $supplier = Supplier::findOrFail($id);

            return $supplier;
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Update a specific supplier's name or note.
     *
     * @return array|Exception
     */
    public function update(SupplierInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            /** @var Supplier $supplier */
            $supplier = Supplier::findOrFail($id);

            // Keep originals before change
            $oldName = $supplier->supplier_name;

            // Update only provided fields
            if (! empty($inputs->supplier_name)) {
                $supplier->supplier_name = $inputs->supplier_name;
            }
            if (! empty($inputs->note)) {
                $supplier->note = $inputs->note;
            }
            // ✅ NEW billing columns (allow explicit null/empty to clear)
            if (property_exists($inputs, 'billing_closing_day')) {
                $val = $inputs->billing_closing_day;
                if ($val === '' || $val === '未設定' || $val === null) {
                    $supplier->billing_closing_day = null;
                } else {
                    $supplier->billing_closing_day = (int) $val;
                }
            }
            if (property_exists($inputs, 'billing_rule')) {
                $val = $inputs->billing_rule;
                if ($val === '' || $val === '未設定' || $val === null || (is_array($val) && empty($val))) {
                    $supplier->billing_rule = null;
                } else {
                    $supplier->billing_rule = is_array($val) ? $val : null;
                }
            }
            $this->assignCategoryFields($supplier, $inputs, false);
            $supplier->del_flag = Supplier::STATUS_ACTIVE;
            $supplier->save();

            // ---- sync OrderHasProduct.supplier_name ----
            // Use model to get the real table name (handles schema/tenancy prefixes)
            $ohpTable = (new OrderHasProduct)->getTable();
            $newName = $supplier->supplier_name;

            // If nothing changed, skip
            if ($oldName !== $newName) {
                // Prefer supplier_supplier_id when available; also cover legacy rows matching the old name
                DB::table($ohpTable)
                    ->where(function ($q) use ($oldName) {
                        $q->Where('supplier_name', $oldName);
                    })
                    ->update([
                        'supplier_name' => $newName,
                        // include updated_at if the table has timestamps
                        'updated_at' => now(),
                    ]);
            }

            DB::commit();

            $this->addRecentActivity('サプライヤーを更新しました', [], null, $supplier);

            return [
                'supplier_id' => (int) $supplier->supplier_id,
                'supplier_name' => $supplier->supplier_name,
            ];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Soft delete a supplier and remove associated roles/permissions.
     *
     * @return array|Exception
     */
    public function destroy(SupplierInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $supplier = Supplier::findOrFail($id);
            // 業者ロールを取得
            $supplierRole = Role::where('name', E_ROLE::SUPPLIER->toString())->first();
            if ($supplierRole) {
                $permissionsToRemove = Permission::where('name', $supplier->supplier_key)->get();
                $supplierRole->revokePermissionTo($permissionsToRemove);
                foreach ($permissionsToRemove as $permission) {
                    DB::table('permissions')->where('id', $permission->id)->delete();
                }
            }
            $supplierSpecificRole = Role::where('name', $supplier->supplier_key)->first();
            DB::table('roles')->where('id', $supplierSpecificRole->id)->delete();
            $supplier->del_flag = Supplier::STATUS_DELETED;
            $supplier->save();
            DB::commit();
            $this->addRecentActivity('サプライヤーを削除しました', [], null, $supplier);
            $data = [
                'supplier_id' => $id,
            ];

            return $data;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Export categories with parent/child names as CSV.
     */
    public function exportCsv(SupplierInput $data): StreamedResponse
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $columnMapping = $this->getColumnMapping(Supplier::class);
        $csvHeaders = array_keys($columnMapping);

        $groups = Supplier::active()->get();

        $file_name = FilenameMap::Supplier->label();
        $headers = [
            // Tell the client this is Shift-JIS CSV
            'Content-Type' => 'text/csv; charset=Shift_JIS',
            // Keep RFC5987 (UTF-8) filename* for safe non-ASCII filenames
            'Content-Disposition' => 'attachment; filename*=UTF-8\'\''.rawurlencode($file_name),
            'Access-Control-Expose-Headers' => 'Content-Disposition',
            'Content-Transfer-Encoding' => 'binary',
        ];
        $this->addRecentActivity('サプライヤーを書き出しました');

        return Response::stream(
            function () use ($groups, $columnMapping, $csvHeaders) {
                $handle = fopen('php://output', 'w');
                // Convert UTF-8 -> SJIS-win on the fly for everything written to $handle
                stream_filter_append($handle, 'convert.iconv.UTF-8/SJIS-win', STREAM_FILTER_WRITE);

                // If you want CRLF (Excel-friendly), set newlines explicitly:
                $eol = "\r\n";

                // Write header row
                fputcsv($handle, $csvHeaders);
                // Ensure CRLF after fputcsv (it may use LF). Optional:
                // fwrite($handle, $eol);

                foreach ($groups as $group) {
                    $row = [];

                    foreach ($csvHeaders as $header) {
                        $db_column = $columnMapping[$header] ?? '';

                        $value = match ($db_column) {
                            default => $group->{$db_column} ?? '',
                        };

                        $row[] = $value;
                    }

                    fputcsv($handle, $row);
                }

                fclose($handle);
            },
            200,
            $headers,
        );
    }

    /**
     * Get suppliers by an array of supplier keys.
     *
     * @return Collection
     */
    public function getBySupplierKeys(SupplierInput $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return Supplier::whereIn('supplier_key', $data->supplier_keys)->get();
    }

    // Get All Supplier Permissions
    public function getAllSupplierPermissions()
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $existingPermission = Permission::where('name', 'LIKE', 'S_%')->distinct('name')->pluck('name')->toArray();

        return $existingPermission;
    }

    /**
     * 営業部の紐付け先として選べる「本部のみ」のサプライヤー一覧（マルチセレクト用）。
     *
     * @return array<int, array{supplier_id: int, supplier_name: string}>
     */
    public function honbuParentOptions(?int $excludeSupplierId = null): array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $q = Supplier::active()
            ->honbuParentSuppliers()
            ->orderBy('supplier_name');

        if ($excludeSupplierId) {
            $q->where('supplier_id', '!=', $excludeSupplierId);
        }

        return $q->get(['supplier_id', 'supplier_name'])
            ->map(static fn (Supplier $s) => [
                'supplier_id' => (int) $s->supplier_id,
                'supplier_name' => (string) $s->supplier_name,
            ])
            ->all();
    }

    private function assignCategoryFields(Supplier $supplier, SupplierInput $inputs, bool $isCreate): void
    {
        if (! $isCreate && $inputs->category_types === null && $inputs->linked_honbu_supplier_ids === null) {
            return;
        }

        $types = $inputs->category_types;
        if (! is_array($types) || $types === []) {
            $types = [Supplier::CATEGORY_HONBU];
        }

        $allowed = [Supplier::CATEGORY_HONBU, Supplier::CATEGORY_EIGYOUBU];
        $types = array_values(array_unique(array_filter(
            $types,
            static fn ($t) => is_string($t) && in_array($t, $allowed, true),
        )));
        if ($types === []) {
            $types = [Supplier::CATEGORY_HONBU];
        }

        $supplier->category_types = $types;

        if (in_array(Supplier::CATEGORY_EIGYOUBU, $types, true)) {
            $linked = $inputs->linked_honbu_supplier_ids ?? [];
            $supplier->linked_honbu_supplier_ids = array_values(array_unique(array_filter(
                array_map(static fn ($v) => (int) $v, is_array($linked) ? $linked : []),
                static fn ($v) => $v > 0,
            )));
        } else {
            $supplier->linked_honbu_supplier_ids = null;
        }
    }
}
