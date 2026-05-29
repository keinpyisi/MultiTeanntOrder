<?php

namespace App\Http\Repositories\Tenant\Back\Json;

use App\Enums\FilenameMap;
use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\GuardInput;
use App\Http\Inputs\StatusInput;
use App\Http\Services\Tenant\Back\Json\GuardsService;
use App\Http\Traits\TracksActivityTrait;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\Status;
use App\Support\PerformanceProfiler;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Class StatusRepository
 *
 * Handles the CRUD operations for status resources in a tenant context.
 */
class StatusRepository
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
     * Display a paginated listing of the status resource with optional filtering and sorting.
     */
    public function index(StatusInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $query = Status::active();

            // ── Filter: status_id array (accepts array | scalar | "1,2 3")
            $rawIds = $inputs->status_id ?? ($inputs->status_ids ?? null);
            if (! is_null($rawIds)) {
                // normalize to array of unique ints
                if (is_string($rawIds)) {
                    // split by comma and/or whitespace
                    $rawIds = preg_split('/[,\s]+/', $rawIds, -1, PREG_SPLIT_NO_EMPTY);
                } elseif (! is_array($rawIds)) {
                    $rawIds = [$rawIds];
                }

                $ids = array_values(array_unique(array_map(fn ($v) => is_numeric($v) ? (int) $v : null, $rawIds)));
                // drop nulls / non-numeric
                $ids = array_values(array_filter($ids, fn ($v) => $v !== null));

                if (! empty($ids)) {
                    $query->whereIn('status_id', $ids);
                }
            }

            // ── Search
            if (! empty($inputs->keyword)) {
                $searchTerm = $inputs->keyword;
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('status', 'LIKE', "%{$searchTerm}%")->orWhere('status_type', 'LIKE', "%{$searchTerm}%");
                });
            }
            if ($inputs->status_type) {
                $query->where('status_type', $inputs->status_type);
            }

            // ── Sorting
            $sortField = $inputs->sort_by ?? 'status_id';
            $sortOrder = $inputs->sort_order ?? 'asc';
            $allowedSortFields = ['status_id', 'created_at', 'updated_at'];
            if (in_array($sortField, $allowedSortFields, true)) {
                $query->orderBy($sortField, $sortOrder);
            }

            // ── Pagination
            $perPage = $inputs->per_page ?? (TenantContext::get(TenantContextKey::SETTINGS->value)['per_page'] ?? 10);

            if (($inputs->per_page ?? null) === 'all') {
                return $query->get();
            }

            return $query->paginate($perPage);
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Store a newly created status in the database.
     *
     * @return array|Exception
     */
    public function store(StatusInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            // Normalize
            $name = trim((string) $inputs->status);
            $type = trim((string) $inputs->status_type);
            if ($name === '' || $type === '') {
                throw new \InvalidArgumentException('status と status_type は必須です。');
            }

            // Dedupe (active only)
            $existing = Status::where('status', $name)
                ->where('status_type', $type)
                ->where('del_flag', Status::STATUS_ACTIVE)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                // Backfill legacy key if missing
                if (empty($existing->status_key)) {
                    $existing->status_key = Status::generateStatusKey();
                    $existing->save();
                }

                // Ensure per-status role exists (idempotent)
                $guardInput = GuardInput::fromArray(['name' => $existing->status_key]);
                $permissions = $this->guardsService->permission_store($guardInput);
                $permissionIds = collect($permissions)->pluck('id')->all();

                $roleInput = GuardInput::fromArray([
                    'name' => $existing->status_key, // role name == status_key
                    'permission_ids' => $permissionIds,
                ]);
                $role = $this->guardsService->store($roleInput);

                DB::commit();
                $this->addRecentActivity('既存ステータスを返却しました（ロール/権限確認済み）', [], null, $existing);

                return [
                    'status_id' => $existing->status_id,
                    'status_key' => $existing->status_key,
                    'role' => $role,
                    'existed' => true,
                ];
            }

            // Create new
            $status = new Status;
            $status->status = $name;
            $status->status_type = $type;
            $status->del_flag = Status::STATUS_ACTIVE;

            // If your model boot() auto-fills status_key, this is optional:
            if (empty($status->status_key)) {
                $status->status_key = Status::generateStatusKey();
            }
            $status->save();

            // Per-status permissions
            $guardInput = GuardInput::fromArray(['name' => $status->status_key]);
            $permissions = $this->guardsService->permission_store($guardInput);
            $permissionIds = collect($permissions)->pluck('id')->all();

            // Per-status role (named by key) with those permissions
            $roleInput = GuardInput::fromArray([
                'name' => $status->status_key,
                'permission_ids' => $permissionIds,
            ]);
            $role = $this->guardsService->store($roleInput);

            DB::commit();
            $this->addRecentActivity('ステータスを作成しました（ロール/権限作成）', [], null, $status);

            return [
                'status_id' => $status->status_id,
                'status_key' => $status->status_key,
                'role' => $role,
                'existed' => false,
            ];
        } catch (\Throwable $ex) {
            DB::rollBack();
            throw $ex;
        }
    }

    /**
     * Display the specified status resource.
     *
     * @return Status|Exception
     */
    public function show(StatusInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $status = Status::findOrFail($id);

            return $status;
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Update the specified status resource in storage.
     *
     * @return array|Exception
     */
    public function update(StatusInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $status = Status::findOrFail($id);

            // Update only the fields that are present in the request
            if (! empty($inputs->status)) {
                $status->status = $inputs->status;
            }
            if (! empty($inputs->status_type)) {
                $status->status_type = $inputs->status_type;
            }

            $status->del_flag = Status::STATUS_ACTIVE;
            $status->save();
            DB::commit();
            $data = [
                'status_id' => $id,
            ];
            $this->addRecentActivity('ステータスを更新しました', [], null, $status);

            return $data;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Soft delete the specified status resource from storage.
     *
     * @return array|Exception
     */
    public function destroy(StatusInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            $status = Status::findOrFail($id);

            // If status_key is missing, still perform the soft-delete, but we cannot clean guards
            $statusKey = $status->status_key ?? null;

            if ($statusKey) {
                // 1) Collect all permissions created for this status_key
                //    If your GuardsService::permission_store() creates a family of permissions
                //    like "{$statusKey}.view", "{$statusKey}.create", etc., this LIKE is safest.
                $permissions = Permission::query()
                    ->where(function ($q) use ($statusKey) {
                        $q->where('name', $statusKey) // exact
                            ->orWhere('name', 'like', $statusKey.'.%'); // namespaced family
                    })
                    ->get();

                // 1-a) Remove those permissions from every role and model, then delete them
                foreach ($permissions as $permission) {
                    // role_has_permissions
                    DB::table('role_has_permissions')->where('permission_id', $permission->id)->delete();

                    // model_has_permissions
                    DB::table('model_has_permissions')->where('permission_id', $permission->id)->delete();

                    // delete the permission itself
                    DB::table('permissions')->where('id', $permission->id)->delete();
                }

                // 2) Remove the per-status role (named exactly status_key), including its pivots
                if ($role = Role::where('name', $statusKey)->first()) {
                    // role_has_permissions (any lingering rows)
                    DB::table('role_has_permissions')->where('role_id', $role->id)->delete();

                    // model_has_roles (detach from all users/models)
                    DB::table('model_has_roles')->where('role_id', $role->id)->delete();

                    // delete the role
                    DB::table('roles')->where('id', $role->id)->delete();
                }
            }

            // 3) Soft delete the status itself
            $status->del_flag = Status::STATUS_DELETED;
            $status->save();

            DB::commit();
            $this->addRecentActivity('ステータスを削除しました（関連ロール・権限をクリーンアップ）', [], null, $status);

            return [
                'status_id' => $id,
            ];
        } catch (\Throwable $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Bulk import statuses with duplicate check.
     *
     * @param  StatusInput[]  $data
     * @return array|Exception
     */
    public function bulk_import(array $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $now = now();

            //
            // 1) Gather unique incoming status names
            //
            $allNames = collect($data)
                ->pluck('status')
                ->filter() // drop null/empty
                ->unique()
                ->values()
                ->all();

            //
            // 2) Load any existing Status rows keyed by the 'status' column
            //
            $existing = Status::whereIn('status', $allNames)->get()->keyBy('status');

            $inserted = 0;
            $updated = 0;
            $relations = 0;
            $skipped = [];

            //
            // 3) Create missing statuses
            //
            foreach ($allNames as $name) {
                if (! isset($existing[$name])) {
                    $new = Status::create([
                        'status' => $name, // use the actual name as code
                        'status_type' => $now, // or derive as needed
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                    $existing[$name] = $new;
                    $inserted++;
                }
            }

            //
            // 4) Process each input row
            //
            foreach ($data as $item) {
                $name = $item->status;

                if (! isset($existing[$name])) {
                    // shouldn't really happen, but guard anyway
                    $skipped[] = [
                        'status' => $name,
                        'reason' => '対象のステータスが作成されていないためスキップ。',
                    ];

                    continue;
                }

                $status = $existing[$name];

                // Example: if you want to update the 'status_type' from input:
                if ($item->status_type !== null && $status->status_type !== $item->status_type) {
                    $status->update(['status_type' => $item->status_type]);
                    $updated++;
                }

                // Example: create a pivot or relation
                // YourPivot::firstOrCreate([
                //     'status_id' => $status->id,
                //     // ...other keys from $item...
                // ]);
                // $relations++;
            }

            DB::commit();
            $this->addRecentActivity('ステータスをインポートしました');

            return [
                'summary' => [
                    'total' => count($data),
                    'inserted' => $inserted,
                    'updated' => $updated,
                    'relations_created' => $relations,
                    'skipped' => count($skipped),
                ],
                'skipped_details' => $skipped,
            ];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Export categories with parent/child names as CSV.
     */
    public function exportCsv(StatusInput $inputs): StreamedResponse
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $columnMapping = $this->getColumnMapping(Status::class);
        $csvHeaders = array_keys($columnMapping);

        $statuses = Status::active()->get();

        $file_name = FilenameMap::Status->label();
        $headers = [
            // Tell the client this is Shift-JIS CSV
            'Content-Type' => 'text/csv; charset=Shift_JIS',
            // Keep RFC5987 (UTF-8) filename* for safe non-ASCII filenames
            'Content-Disposition' => 'attachment; filename*=UTF-8\'\''.rawurlencode($file_name),
            'Access-Control-Expose-Headers' => 'Content-Disposition',
            'Content-Transfer-Encoding' => 'binary',
        ];
        $this->addRecentActivity('ステータスを書き出しました');

        return Response::stream(
            function () use ($statuses, $columnMapping, $csvHeaders) {
                $handle = fopen('php://output', 'w');
                // Convert UTF-8 -> SJIS-win on the fly for everything written to $handle
                stream_filter_append($handle, 'convert.iconv.UTF-8/SJIS-win', STREAM_FILTER_WRITE);

                // If you want CRLF (Excel-friendly), set newlines explicitly:
                $eol = "\r\n";
                // Write header row
                fputcsv($handle, $csvHeaders);
                // Ensure CRLF after fputcsv (it may use LF). Optional:
                // fwrite($handle, $eol);
                foreach ($statuses as $status) {
                    $row = [];

                    foreach ($csvHeaders as $header) {
                        // lookup the DB column name from the mapping
                        $col = $columnMapping[$header];
                        // pull that attribute off the model (or default to empty string)
                        $row[] = $status->{$col} ?? '';
                    }

                    fputcsv($handle, $row);
                }

                fclose($handle);
            },
            200,
            $headers,
        );
    }

    public function form_list(StatusInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $type = $inputs->status_type ?? 'product';

        return Status::active()
            ->where('status_type', $type)
            ->orderBy('status_id', 'asc')
            ->get(['status_id', 'status', 'status_key']);
    }
}
