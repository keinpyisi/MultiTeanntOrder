<?php

namespace App\Http\Repositories\Tenant\Back\Json;

use App\Enums\FilenameMap;
use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\StoreAreaInput;
use App\Http\Traits\TracksActivityTrait;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\StoreArea;
use App\Support\PerformanceProfiler;
use App\Support\StoreCache;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Class StoreAreaRepository
 *
 * Provides CRUD and bulk import functionality for Store Area entities.
 */
class StoreAreaRepository
{
    use TracksActivityTrait;
    use UtalityTraits;

    /**
     * Display a paginated list of store areas with optional search and sorting.
     *
     * @return LengthAwarePaginator|Exception
     */
    public function index(StoreAreaInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $keyword = trim((string) ($inputs->keyword ?? ''));
            $sortField = $inputs->sort_by ?? 'store_area_id';
            $sortOrder = strtolower($inputs->sort_order ?? 'asc');
            $sortOrder = $sortOrder === 'desc' ? 'desc' : 'asc';

            $defaultPerPage = TenantContext::get(TenantContextKey::SETTINGS->value)['per_page'] ?? 10;
            $rawPerPage = $inputs->per_page ?? $defaultPerPage;
            $perPage =
              $rawPerPage === 'all'
                ? 'all'
                : (filter_var($rawPerPage, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?:
                $defaultPerPage);

            $page = (int) ($inputs->page ?? 1);

            $tail = sprintf(
                'tenant:%s:area:index:q:%s:sort:%s:%s:page:%d:pp:%s',
                current_tenant(),
                $keyword !== '' ? md5($keyword) : 'none',
                $sortField,
                $sortOrder,
                $page,
                $perPage === 'all' ? 'all' : (string) $perPage,
            );

            return StoreCache::remember($tail, function () use ($keyword, $sortField, $sortOrder, $perPage) {
                $q = StoreArea::active()->select([
                    'store_area_id',
                    'store_area_name',
                    'note',
                    'del_flag',
                    'created_at',
                    'updated_at',
                ]);

                if ($keyword !== '') {
                    $q->where(function ($qq) use ($keyword) {
                        $qq->where('store_area_name', 'LIKE', "%{$keyword}%");
                    });
                }

                $allowed = ['store_area_id', 'store_area_name', 'created_at', 'updated_at'];
                if (in_array($sortField, $allowed, true)) {
                    $q->orderBy($sortField, $sortOrder);
                }

                if ($perPage === 'all') {
                    return $q->get();
                }

                return $q->paginate((int) $perPage);
            });
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Store a newly created store area in the database.
     *
     * @return array|Exception
     */
    public function store(StoreAreaInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            $storeArea = new StoreArea;
            $storeArea->store_area_name = $inputs->store_area_name;
            $storeArea->del_flag = StoreArea::STATUS_ACTIVE;
            if (! empty($inputs->note)) {
                $storeArea->note = $inputs->note;
            }
            $storeArea->save();

            // bust caches AFTER commit
            $prefix = $this->areaCachePrefix();
            if (method_exists(DB::class, 'afterCommit')) {
                DB::afterCommit(fn () => StoreCache::forgetPrefix($prefix));
            }

            DB::commit();

            $this->addRecentActivity('店舗エリアを登録しました', [], null, $storeArea);

            return ['store_area_id' => $storeArea->store_area_id];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Display the specified store area resource.
     *
     * @return StoreArea|Exception
     */
    public function show(StoreAreaInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $key = sprintf('tenant:%s:area:show:%d', current_tenant(), (int) $id);

            return StoreCache::remember($key, function () use ($id) {
                return StoreArea::select([
                    'store_area_id',
                    'store_area_name',
                    'note',
                    'del_flag',
                    'created_at',
                    'updated_at',
                ])->findOrFail($id);
            });
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Update the specified store area in storage.
     *
     * @return array|Exception
     */
    public function update(StoreAreaInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            /** @var StoreArea $storeArea */
            $storeArea = StoreArea::findOrFail($id);

            if (! empty($inputs->store_area_name)) {
                $storeArea->store_area_name = $inputs->store_area_name;
            }
            if (! empty($inputs->note)) {
                $storeArea->note = $inputs->note;
            }

            $storeArea->del_flag = StoreArea::STATUS_ACTIVE;
            $storeArea->save();

            // bust caches AFTER commit
            $prefix = $this->areaCachePrefix();
            $showKey = sprintf('tenant:%s:area:show:%d', current_tenant(), (int) $storeArea->store_area_id);

            $bust = function () use ($prefix, $showKey) {
                StoreCache::forgetPrefix($prefix); // list/index variants
                StoreCache::forgetPrefix($showKey); // targeted show
            };

            if (method_exists(DB::class, 'afterCommit')) {
                DB::afterCommit($bust);
            } else {
                $bust();
            }

            DB::commit();

            $this->addRecentActivity('店舗エリアを更新しました', [], null, $storeArea);

            return ['store_area_id' => (int) $id];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Soft delete the specified store area.
     *
     * @return array|Exception
     */
    public function destroy(StoreAreaInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            /** @var StoreArea $storeArea */
            $storeArea = StoreArea::findOrFail($id);
            $storeArea->del_flag = StoreArea::STATUS_DELETED;
            $storeArea->save();

            $prefix = $this->areaCachePrefix();
            $showKey = sprintf('tenant:%s:area:show:%d', current_tenant(), (int) $storeArea->store_area_id);

            if (method_exists(DB::class, 'afterCommit')) {
                DB::afterCommit(function () use ($prefix, $showKey) {
                    StoreCache::forgetPrefix($prefix);
                    StoreCache::forgetPrefix($showKey);
                });
            } else {
                StoreCache::forgetPrefix($prefix);
                StoreCache::forgetPrefix($showKey);
            }

            DB::commit();

            $this->addRecentActivity('店舗エリアを削除しました', [], null, $storeArea);

            return ['store_area_id' => (int) $id];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Bulk import store areas.
     *
     * Adds new store areas and skips those already existing by name.
     *
     * @param  array  $data  Array of store area records to be imported
     * @return array|Exception Summary of import result including skipped entries
     */
    public function bulk_import(array $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            // Normalize to arrays/objects that respond like your original
            $names = array_map(
                fn ($row) => is_array($row) ? $row['store_area_name'] ?? '' : $row->store_area_name ?? '',
                $data,
            );
            $names = array_values(array_filter($names, fn ($v) => $v !== ''));

            $existing = StoreArea::whereIn('store_area_name', $names)->pluck('store_area_name')->all();

            $new = [];
            $skipped = [];

            foreach ($data as $row) {
                $name = is_array($row) ? $row['store_area_name'] ?? '' : $row->store_area_name ?? '';
                $note = is_array($row) ? $row['note'] ?? null : $row->note ?? null;

                if ($name === '' || in_array($name, $existing, true)) {
                    $skipped[] = ['store_area_name' => $name, 'reason' => '店舗エリアは存在しています。'];

                    continue;
                }

                $new[] = [
                    'store_area_name' => $name,
                    'note' => $note,
                    'del_flag' => StoreArea::STATUS_ACTIVE,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            if (! empty($new)) {
                StoreArea::insert($new);
            }

            $prefix = $this->areaCachePrefix();
            if (method_exists(DB::class, 'afterCommit')) {
                DB::afterCommit(fn () => StoreCache::forgetPrefix($prefix));
            } else {
                StoreCache::forgetPrefix($prefix);
            }

            DB::commit();

            $this->addRecentActivity('店舗エリアをインポートしました');

            return [
                'summary' => [
                    'total' => count($data),
                    'inserted' => count($new),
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
    public function exportCsv(StoreAreaInput $inputs): StreamedResponse
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $columnMapping = $this->getColumnMapping(StoreArea::class);
        $csvHeaders = array_keys($columnMapping);

        // cache the dataset used for CSV
        $areasKey = sprintf('tenant:%s:area:csv:all', current_tenant());
        $areas = StoreCache::remember($areasKey, function () {
            return StoreArea::active()
                ->select(['store_area_id', 'store_area_name', 'note', 'del_flag', 'created_at', 'updated_at'])
                ->get();
        });

        $file_name = FilenameMap::StoreArea->label();
        $headers = [
            'Content-Type' => 'text/csv; charset=Shift_JIS',
            'Content-Disposition' => 'attachment; filename*=UTF-8\'\''.rawurlencode($file_name),
            'Access-Control-Expose-Headers' => 'Content-Disposition',
            'Content-Transfer-Encoding' => 'binary',
        ];

        $this->addRecentActivity('店舗エリアを書き出しました');

        return Response::stream(
            function () use ($areas, $columnMapping, $csvHeaders) {
                $handle = fopen('php://output', 'w');
                stream_filter_append($handle, 'convert.iconv.UTF-8/SJIS-win', STREAM_FILTER_WRITE);

                fputcsv($handle, $csvHeaders);

                foreach ($areas as $area) {
                    $row = [];
                    foreach ($csvHeaders as $header) {
                        $db = $columnMapping[$header] ?? '';
                        $row[] = match ($db) {
                            default => $area->{$db} ?? '',
                        };
                    }
                    fputcsv($handle, $row);
                }

                fclose($handle);
            },
            200,
            $headers,
        );
    }

    /** Tenant-scoped cache prefix for StoreArea listing variants. */
    private function areaCachePrefix(): string
    {
        return sprintf('tenant:%s:area:', current_tenant());
    }
}
