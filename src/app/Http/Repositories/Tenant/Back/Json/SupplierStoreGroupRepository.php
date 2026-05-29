<?php

namespace App\Http\Repositories\Tenant\Back\Json;

use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\SupplierStoreGroupInput;
use App\Http\Traits\TracksActivityTrait;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\Store;
use App\Models\Tenant\Back\Supplier;
use App\Models\Tenant\Back\SupplierStoreGroup;
use App\Models\Tenant\Back\SupplierStoreGroupHasStore;
use App\Support\PerformanceProfiler;
use App\Support\SupplierStoreGroupCache;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SupplierStoreGroupRepository
{
    use TracksActivityTrait;
    use UtalityTraits;

    /**
     * Retrieve a paginated listing of supplier store groups with optional search and sort.
     *
     * @return LengthAwarePaginator|Exception
     */
    public function index(SupplierStoreGroupInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        try {
            $keyword = trim((string) ($inputs->keyword ?? ''));
            $sortField = $inputs->sort_by ?? 'supplier_store_group_id';
            $sortOrder = strtolower($inputs->sort_order ?? 'asc');
            $sortOrder = $sortOrder === 'desc' ? 'desc' : 'asc';
            $page = (int) ($inputs->page ?? 1);
            $supplierId = $inputs->supplier_id ?? null;

            $settings = TenantContext::get(TenantContextKey::SETTINGS->value);
            $defaultPerPage = (is_array($settings) && isset($settings['per_page'])) ? (int) $settings['per_page'] : 15;
            $perPageRaw = $inputs->per_page ?? $defaultPerPage;

            if (is_string($perPageRaw) && strtolower($perPageRaw) === 'all') {
                $perPage = null;
            } elseif (is_numeric($perPageRaw) && (int) $perPageRaw > 0) {
                $perPage = (int) $perPageRaw;
            } else {
                $perPage = $defaultPerPage;
            }

            $tenant = current_tenant() ?? 'default';

            $keyTail = sprintf(
                'tenant:%s:index:q:%s:sort:%s:%s:page:%d:pp:%d:supplier:%d',
                $tenant,
                $keyword !== '' ? md5($keyword) : 'none',
                $sortField,
                $sortOrder,
                $page,
                (int) $perPage,
                (int) ($supplierId ?? 0)
            );

            return SupplierStoreGroupCache::remember($keyTail, function () use (
                $keyword,
                $sortField,
                $sortOrder,
                $perPage,
                $supplierId
            ) {
                $query = SupplierStoreGroup::active()
                    ->with([
                        'supplier' => fn ($q) => $q->select(['supplier_id', 'supplier_name']),
                    ])
                    ->select([
                        'supplier_store_group_id',
                        'supplier_supplier_id',
                        'group_name',
                        'note',
                        'created_at',
                        'updated_at',
                    ])
                    ->withCount(['storeAssignments as stores_count' => function ($q) {
                        $q->where('del_flag', SupplierStoreGroupHasStore::STATUS_ACTIVE);
                    }]);

                // Search
                if ($keyword !== '') {
                    $query->where(function ($q) use ($keyword) {
                        $q->where('group_name', 'LIKE', "%{$keyword}%")
                            ->orWhereHas('supplier', function ($sq) use ($keyword) {
                                $sq->where('supplier_name', 'LIKE', "%{$keyword}%");
                            });
                    });
                }

                // Filter by supplier
                if ($supplierId) {
                    $query->where('supplier_supplier_id', $supplierId);
                }

                // Sorting
                $allowedSortFields = ['supplier_store_group_id', 'group_name', 'created_at', 'updated_at'];
                if (in_array($sortField, $allowedSortFields, true)) {
                    $query->orderBy($sortField, $sortOrder);
                }

                // Pagination
                if ($perPage) {
                    return $query->paginate($perPage);
                } else {
                    return $query->get();
                }
            });
        } catch (Exception $e) {
            return $e;
        }
    }

    /**
     * Create a new supplier store group with optional store assignments.
     *
     * @return array|Exception
     */
    public function store(SupplierStoreGroupInput $inputs)
    {
        // throw new Exception('この機能は現在利用できません。'); // Temporarily disable store functionality
        $profiler = PerformanceProfiler::trace(__METHOD__);

        try {
            DB::beginTransaction();

            // Check if group_name already exists (including deleted)
            $existingGroup = SupplierStoreGroup::where('group_name', $inputs->group_name)->first();

            if ($existingGroup && ! $existingGroup->del_flag) {
                $message = tenant_trans('lang.supplier_store_group_already_exists', ['group_name' => $existingGroup->group_name]);
                throw new Exception($message);
            }

            // Restore/Update or Create new
            $group = $existingGroup ?? new SupplierStoreGroup;
            $group->supplier_supplier_id = $inputs->supplier_id;
            $group->group_name = $inputs->group_name;
            $group->note = $inputs->note;
            $group->del_flag = false; // Restore if it was deleted
            $group->save();

            // Assign stores if provided
            if (! empty($inputs->store_ids_array) && is_array($inputs->store_ids_array)) {
                foreach ($inputs->store_ids_array as $storeId) {
                    SupplierStoreGroupHasStore::updateOrCreate(
                        [
                            'supplier_store_group_id' => $group->supplier_store_group_id,
                            'store_store_id' => $storeId,
                        ],
                        [
                            'del_flag' => false,
                        ]
                    );
                }
            }

            DB::commit();
            SupplierStoreGroupCache::bump();

            $this->addRecentActivity('納品先店舗グループを作成しました', [], null, $group);

            return ['supplier_store_group_id' => $group->supplier_store_group_id];
        } catch (Exception $e) {
            DB::rollBack();

            return $e;
        }
    }

    /**
     * Retrieve a specific supplier store group by ID.
     *
     * @return SupplierStoreGroup|Exception
     */
    public function show(SupplierStoreGroupInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        try {
            $group = SupplierStoreGroup::with([
                'supplier',
                'storeAssignments' => fn ($q) => $q->where('del_flag', SupplierStoreGroupHasStore::STATUS_ACTIVE)
                    ->with(['store' => fn ($sq) => $sq->select(['store_id', 'store_cd', 'store_name'])]),
            ])->findOrFail($id);

            return $group;
        } catch (Exception $e) {
            return $e;
        }
    }

    /**
     * Update an existing supplier store group by ID.
     *
     * @return array|Exception
     */
    public function update(SupplierStoreGroupInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        try {
            DB::beginTransaction();

            $group = SupplierStoreGroup::findOrFail($id);

            // Update basic fields
            if (isset($inputs->group_name)) {
                $group->group_name = $inputs->group_name;
            }
            if (isset($inputs->note)) {
                $group->note = $inputs->note;
            }
            if (isset($inputs->supplier_id)) {
                $group->supplier_supplier_id = $inputs->supplier_id;
            }

            $group->save();

            // Update store assignments if provided
            if (isset($inputs->store_ids_array)) {
                // Delete existing assignments
                SupplierStoreGroupHasStore::where('supplier_store_group_id', $group->supplier_store_group_id)
                    ->delete();

                // Create new assignments
                if (! empty($inputs->store_ids_array) && is_array($inputs->store_ids_array)) {
                    foreach ($inputs->store_ids_array as $storeId) {
                        SupplierStoreGroupHasStore::create([
                            'supplier_store_group_id' => $group->supplier_store_group_id,
                            'store_store_id' => $storeId,
                            'del_flag' => false,
                        ]);
                    }
                }
            }

            DB::commit();
            SupplierStoreGroupCache::bump();

            $this->addRecentActivity('納品先店舗グループを更新しました', [], null, $group);

            return ['supplier_store_group_id' => (int) $group->supplier_store_group_id];
        } catch (Exception $e) {
            DB::rollBack();

            return $e;
        }
    }

    /**
     * Soft delete a supplier store group by setting its delete flag.
     *
     * @return array|Exception
     */
    public function destroy(SupplierStoreGroupInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        try {
            DB::beginTransaction();

            $group = SupplierStoreGroup::findOrFail($id);
            $group->del_flag = SupplierStoreGroup::STATUS_DELETED;
            $group->save();

            // Also soft delete all store assignments
            SupplierStoreGroupHasStore::where('supplier_store_group_id', $group->supplier_store_group_id)
                ->update(['del_flag' => SupplierStoreGroupHasStore::STATUS_DELETED]);

            DB::commit();
            SupplierStoreGroupCache::bump();

            $this->addRecentActivity('納品先店舗グループを削除しました', [], null, $group);

            return ['supplier_store_group_id' => (int) $group->supplier_store_group_id];
        } catch (Exception $e) {
            DB::rollBack();

            return $e;
        }
    }

    /**
     * Bulk import supplier store groups with duplicate check.
     *
     * @return array|Exception
     */
    public function bulk_import(array $data, bool $preview = false)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        try {
            $inserted = 0;
            $updated = 0;
            $skipped = [];

            // Helper to get array value safely
            $get = fn ($row, $key) => $row[$key] ?? null;

            // Prefetch suppliers and stores
            $suppliersByName = Supplier::active()
                ->pluck('supplier_id', 'supplier_name')
                ->toArray();

            $storesByName = Store::active()
                ->pluck('store_id', 'store_name')
                ->toArray();

            // Prefetch existing groups (including deleted to prevent unique violations)
            $existingGroups = SupplierStoreGroup::all()
                ->keyBy('group_name');

            if (! $preview) {
                DB::beginTransaction();
            }

            // Phase 1: Upsert groups
            foreach ($data as $index => $row) {
                $supplierName = trim((string) $get($row, 'supplier_name'));
                $groupName = trim((string) $get($row, 'group_name'));
                $storeNames = trim((string) $get($row, 'store_names'));
                $note = $get($row, 'note');

                // Validation
                if ($supplierName === '' || $groupName === '') {
                    $skipped[] = [
                        'row' => $index + 1,
                        'reason' => 'Required field empty (supplier_name or group_name)',
                    ];

                    continue;
                }

                $supplierId = $suppliersByName[$supplierName] ?? null;
                if (! $supplierId) {
                    $skipped[] = [
                        'row' => $index + 1,
                        'reason' => "Supplier not found: {$supplierName}",
                    ];

                    continue;
                }

                // Check if group exists by Name
                $group = $existingGroups->get($groupName);

                if ($group) {
                    // Update/Restore existing
                    if (! $preview) {
                        $group->group_name = $groupName;
                        $group->supplier_supplier_id = $supplierId;
                        $group->note = $note;
                        $group->del_flag = false; // Restore if deleted
                        $group->save();
                    }
                    $updated++;
                } else {
                    // Create new
                    if (! $preview) {
                        $group = SupplierStoreGroup::create([
                            'supplier_supplier_id' => $supplierId,
                            'group_name' => $groupName,
                            'note' => $note,
                            'del_flag' => false,
                        ]);
                        $existingGroups->put($groupName, $group);
                    }
                    $inserted++;
                }

                // Phase 2: Store assignments
                if ($storeNames !== '' && ! $preview && $group) {
                    // Delete existing assignments for this group
                    SupplierStoreGroupHasStore::where('supplier_store_group_id', $group->supplier_store_group_id)
                        ->delete();

                    // Parse comma-separated store names
                    $storeNameList = array_map('trim', explode(',', $storeNames));

                    foreach ($storeNameList as $storeName) {
                        if ($storeName === '') {
                            continue;
                        }

                        $storeId = $storesByName[$storeName] ?? null;
                        if (! $storeId) {
                            $skipped[] = [
                                'row' => $index + 1,
                                'reason' => "Store not found: {$storeName}",
                            ];

                            continue;
                        }

                        SupplierStoreGroupHasStore::create([
                            'supplier_store_group_id' => $group->supplier_store_group_id,
                            'store_store_id' => $storeId,
                            'del_flag' => false,
                        ]);
                    }
                }

            }

            if (! $preview) {
                DB::commit();
                SupplierStoreGroupCache::bump();
            }

            return [
                'preview' => $preview,
                'requires_confirm' => $updated > 0,
                'summary' => [
                    'total' => count($data),
                    'inserted' => $inserted,
                    'updated' => $updated,
                    'skipped' => count($skipped),
                ],
                'skipped_details' => $skipped,
            ];
        } catch (Exception $e) {
            if (! $preview) {
                DB::rollBack();
            }

            return $e;
        }
    }

    /**
     * Export filtered supplier store groups as a CSV file.
     *
     *
     * @throws \Throwable If the export fails
     */
    public function exportCsv(SupplierStoreGroupInput $inputs): StreamedResponse
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        $columnMapping = $this->getColumnMapping(SupplierStoreGroup::class);
        $csvHeaders = array_keys($columnMapping);

        $keyword = trim((string) ($inputs->keyword ?? ''));
        $supplierId = $inputs->supplier_id ?? null;

        $keyTail = sprintf(
            'export:q:%s:supplier:%d',
            $keyword !== '' ? md5($keyword) : 'none',
            (int) ($supplierId ?? 0)
        );

        $rows = SupplierStoreGroupCache::remember($keyTail, function () use ($keyword, $supplierId) {
            $query = SupplierStoreGroup::active()
                ->with([
                    'supplier',
                    'storeAssignments' => fn ($q) => $q->where('del_flag', SupplierStoreGroupHasStore::STATUS_ACTIVE)
                        ->with('store'),
                ]);

            if ($keyword !== '') {
                $query->where(function ($q) use ($keyword) {
                    $q->where('group_name', 'LIKE', "%{$keyword}%")
                        ->orWhereHas('supplier', function ($sq) use ($keyword) {
                            $sq->where('supplier_name', 'LIKE', "%{$keyword}%");
                        });
                });
            }

            if ($supplierId) {
                $query->where('supplier_supplier_id', $supplierId);
            }

            return $query->get()->map(function ($group) {
                $storeNames = $group->storeAssignments
                    ->pluck('store.store_name')
                    ->filter()
                    ->implode(',');

                return [
                    'supplier_name' => (string) ($group->supplier?->supplier_name ?? ''),
                    'group_name' => (string) $group->group_name,
                    'store_names' => $storeNames,
                    'note' => (string) ($group->note ?? ''),
                ];
            })->all();
        });

        $filename = 'supplier_store_groups_'.date('YmdHis').'.csv';
        $headers = [
            'Content-Type' => 'text/csv; charset=Shift_JIS',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return Response::stream(
            function () use ($rows, $columnMapping, $csvHeaders) {
                $out = fopen('php://output', 'w');
                stream_filter_append($out, 'convert.iconv.UTF-8/SJIS-win', STREAM_FILTER_WRITE);

                $eol = "\r\n";

                $writeCsvLine = function ($handle, array $fields) use ($eol) {
                    $tmp = fopen('php://temp', 'r+');
                    fputcsv($tmp, $fields);
                    rewind($tmp);
                    $line = stream_get_contents($tmp);
                    fclose($tmp);
                    fwrite($handle, rtrim($line, "\r\n").$eol);
                };

                // Write header
                $writeCsvLine($out, $csvHeaders);

                // Write data rows
                foreach ($rows as $data) {
                    $row = [];
                    foreach ($csvHeaders as $jpHeader) {
                        $key = $columnMapping[$jpHeader] ?? '';
                        $value = (string) ($data[$key] ?? '');
                        $row[] = $value;
                    }
                    $writeCsvLine($out, $row);
                }

                fclose($out);
            },
            200,
            $headers
        );
    }
}
