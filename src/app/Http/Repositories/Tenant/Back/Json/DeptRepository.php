<?php

namespace App\Http\Repositories\Tenant\Back\Json;

use App\Enums\FilenameMap;
use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\DeptInput;
use App\Http\Traits\TracksActivityTrait;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\Dept;
use App\Support\DeptCache;
use App\Support\PerformanceProfiler;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DeptRepository
{
    use TracksActivityTrait;
    use UtalityTraits;

    /**
     * Retrieve a paginated listing of categories with optional search and sort.
     *
     * @return LengthAwarePaginator|Exception
     */
    public function index(DeptInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            // --- Filters / paging inputs ---
            $keyword = trim((string) ($inputs->keyword ?? ''));
            $onlyAlone = (bool) ($inputs->only_standalone ?? false);
            $sortField = $inputs->sort_by ?? 'dept_id';
            $sortOrder = strtolower($inputs->sort_order ?? 'asc');
            $sortOrder = $sortOrder === 'desc' ? 'desc' : 'asc';
            $page = (int) ($inputs->page ?? 1);

            $defaultPerPage = TenantContext::get(TenantContextKey::SETTINGS->value)['per_page'] ?? 10;
            $perPageRaw = $inputs->per_page ?? $defaultPerPage;
            $perPage = filter_var($perPageRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;

            // --- Cache key ---
            $tenant = current_tenant() ?? 'default';

            $keyTail = sprintf(
                'tenant:%s:index:q:%s:alone:%d:sort:%s:%s:page:%d:pp:%d',
                $tenant,
                $keyword !== '' ? md5($keyword) : 'none',
                $onlyAlone ? 1 : 0,
                $sortField,
                $sortOrder,
                $page,
                $perPage,
            );

            return DeptCache::remember($keyTail, function () use ($keyword, $sortField, $sortOrder, $perPage) {
                // --- Base query + relations (same idea as Category) ---
                $query = Dept::active()->select(['dept_id', 'dept_name', 'dept_cd', 'created_at', 'updated_at', 'note']);

                // --- Keyword search (name / code) ---
                if ($keyword !== '') {
                    $query->where(function ($q) use ($keyword) {
                        $q->where('dept_name', 'LIKE', "%{$keyword}%")->orWhere('dept_cd', 'LIKE', "%{$keyword}%");
                    });
                }

                // --- Sorting (with numeric-aware dept_cd) ---
                $allowedSortFields = ['dept_id', 'dept_cd', 'created_at', 'updated_at'];

                if (in_array($sortField, $allowedSortFields, true)) {
                    if ($sortField === 'dept_cd') {
                        // Numeric-aware sort (same pattern as category_cd)
                        $query->orderByRaw("
              CASE WHEN dept_cd ~ '^[0-9]+$' THEN 0 ELSE 1 END ASC,
              CASE WHEN dept_cd ~ '^[0-9]+$' THEN (dept_cd)::int END {$sortOrder},
              CASE WHEN dept_cd ~ '^[0-9]+$' THEN NULL ELSE dept_cd END {$sortOrder}
            ");
                    } else {
                        $query->orderBy($sortField, $sortOrder);
                    }
                }

                // --- Pagination / collection transform ---
                if ($perPage) {
                    $results = $query->paginate($perPage);

                    // Cast dept_cd to int when purely numeric (like category_cd)
                    $results->getCollection()->transform(function ($item) {
                        if (is_numeric($item->dept_cd)) {
                            $item->dept_cd = (int) $item->dept_cd;
                        }

                        return $item;
                    });
                } else {
                    $results = $query->get()->map(function ($item) {
                        if (is_numeric($item->dept_cd)) {
                            $item->dept_cd = (int) $item->dept_cd;
                        }

                        return $item;
                    });
                }

                return $results;
            });
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Create a new category with optional relationship.
     *
     * @return array|Exception
     */
    public function store(DeptInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $dept = new Dept;
            $dept->dept_cd = $inputs->dept_cd;
            $dept->dept_name = $inputs->dept_name;
            $dept->note = $inputs->note;
            $dept->save();

            // レスポンスデータの作成
            $data = [
                'dept_id' => $dept->dept_id, // 作成したインボイスのIDも返す
            ];
            DB::commit();
            $this->addRecentActivity('部門を作成しました', [], null, $dept);

            return $data;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Retrieve a specific category by ID.
     *
     * @return Dept|Exception
     */
    public function show(DeptInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $tenant = current_tenant() ?? 'default';
            $tail = sprintf('tenant:%s:show:%s', $tenant, $id);

            return DeptCache::remember($tail, function () use ($id) {
                return Dept::select(['dept_id', 'dept_name', 'dept_cd', 'created_at', 'updated_at', 'note'])->findOrFail($id);
            });
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Update an existing category by ID.
     *
     * @return array|Exception
     */
    public function update(DeptInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $dept = Dept::findOrFail($id);

            // Update only the fields that are present in the request
            if (! empty($inputs->dept_name)) {
                $dept->dept_name = $inputs->dept_name;
            }
            if (! empty($inputs->dept_cd)) {
                $dept->dept_cd = $inputs->dept_cd;
            }
            if (! empty($inputs->note)) {
                $dept->note = $inputs->note;
            }
            $dept->del_flag = Dept::STATUS_ACTIVE;
            $dept->save();

            DB::commit();
            $data = [
                'dept_id' => $id,
            ];
            $this->addRecentActivity('部門を更新しました', [], null, $dept);

            return $data;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Soft delete a category by setting its delete flag.
     *
     * @return array|Exception
     */
    public function destroy(DeptInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $dept = Dept::findOrFail($id);
            $dept->del_flag = Dept::STATUS_DELETED;
            $dept->save();
            DB::commit();
            $data = [
                'dept_id' => $id,
            ];
            $this->addRecentActivity('部門を削除しました', [], null, $dept);

            return $data;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Bulk import categories with duplicate check.
     *
     * @param  DeptInput[]  $data
     * @return array|Exception
     */
    public function bulk_import(array $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $now = now();

            // Collect all unique dept_cd values
            $all_codes = [];
            foreach ($data as $item) {
                if (! empty($item->dept_cd)) {
                    $all_codes[] = $item->dept_cd;
                }
            }
            $all_codes = array_unique($all_codes);

            // Fetch existing departments by dept_cd
            $existing_dept = Dept::whereIn('dept_cd', $all_codes)->get()->keyBy('dept_cd');

            $inserted = 0;
            $updated = 0;
            $relations_created = 0;
            $skipped_categories = [];

            // Insert missing departments
            foreach ($data as $item) {
                if (! isset($existing_dept[$item->dept_cd])) {
                    $new = Dept::create([
                        'dept_cd' => $item->dept_cd,
                        'dept_name' => $item->dept_name ?? '未定義',
                        'note' => $item->note ?? '',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                    $existing_dept[$item->dept_cd] = $new;
                    $inserted++;
                } else {
                    // Optional: update name if needed
                    $existing = $existing_dept[$item->dept_cd];
                    $existing->dept_name = $item->dept_name ?? $existing->dept_name;
                    $existing->note = $item->note ?? $existing->note;
                    $existing->save();
                    $updated++;
                }
            }

            // Check relations
            //   foreach ($data as $item) {
            //     if (!isset($existing_dept[$item->dept_cd])) {
            //       $skipped_categories[] = [
            //         'dept_cd' => $item->dept_cd,
            //         'reason' => '指定された部門コードが存在せず、関連付けできません。',
            //       ];
            //     } else {
            //       $relations_created++; // if actual relation creation happens here
            //     }
            //   }

            DB::commit();
            $this->addRecentActivity('部門をインポートしました');

            return [
                'summary' => [
                    'total' => count($data),
                    'inserted' => $inserted,
                    'updated' => $updated,
                    'relations_created' => $relations_created,
                    'skipped' => count($skipped_categories),
                ],
                'skipped_details' => $skipped_categories,
            ];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Export categories with parent/child names as CSV.
     */
    public function exportCsv(DeptInput $inputs): StreamedResponse
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $columnMapping = $this->getColumnMapping(Dept::class);
        $csvHeaders = array_keys($columnMapping);

        $tenant = current_tenant() ?? 'default';
        $tail = sprintf('tenant:%s:export:list:active', $tenant);

        // cache only the list; stream is generated fresh
        $depts = DeptCache::remember($tail, function () {
            return Dept::active()->get(['dept_id', 'dept_name', 'dept_cd', 'created_at', 'updated_at', 'note']);
        });

        $file_name = FilenameMap::Dept->label();
        $headers = [
            'Content-Type' => 'text/csv; charset=Shift_JIS',
            'Content-Disposition' => 'attachment; filename*=UTF-8\'\''.rawurlencode($file_name),
            'Access-Control-Expose-Headers' => 'Content-Disposition',
            'Content-Transfer-Encoding' => 'binary',
        ];

        $this->addRecentActivity('部門を書き出しました');

        return Response::stream(
            function () use ($depts, $columnMapping, $csvHeaders) {
                $handle = fopen('php://output', 'w');
                stream_filter_append($handle, 'convert.iconv.UTF-8/SJIS-win', STREAM_FILTER_WRITE);

                // header
                fputcsv($handle, $csvHeaders);

                foreach ($depts as $dept) {
                    $row = [];
                    foreach ($csvHeaders as $header) {
                        $db = $columnMapping[$header] ?? '';
                        $row[] = (string) ($dept->{$db} ?? '');
                    }
                    fputcsv($handle, $row);
                }
                fclose($handle);
            },
            200,
            $headers,
        );
    }
}
