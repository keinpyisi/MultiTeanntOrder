<?php

namespace App\Http\Repositories\Tenant\Back\Json;

use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\PrefectureInput;
use App\Http\Traits\TracksActivityTrait;
use App\Models\Tenant\Back\Prefecture;
use App\Support\PerformanceProfiler;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class PrefectureRepository
{
    use TracksActivityTrait;

    /**
     * Display a listing of the prefectures with optional search and pagination.
     *
     * @param PrefectureInput \$inputs The validated request.
     * @return LengthAwarePaginator|Exception
     *
     * @throws Exception
     */
    public function index(PrefectureInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $query = Prefecture::active();

            // Search functionality
            if (! empty($inputs->keyword)) {
                $searchTerm = $inputs->keyword;
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('prefecture_name', 'LIKE', "%{$searchTerm}%");
                });
            }

            // Sorting
            $sortField = $inputs->sort_by ?? 'prefecture_id';
            $sortOrder = $inputs->sort_order ?? 'asc';
            $allowedSortFields = ['prefecture_id', 'created_at', 'updated_at'];

            if (in_array($sortField, $allowedSortFields)) {
                $query->orderBy($sortField, $sortOrder);
            }

            // Pagination
            $perPage = $inputs->per_page ?? (TenantContext::get(TenantContextKey::SETTINGS->value)['per_page'] ?? 10);
            $stores = $query->paginate($perPage);

            return $stores;
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Store a newly created prefecture in storage.
     *
     * @param PrefectureInput \$inputs The validated prefecture data.
     * @return array|Exception The ID of the created prefecture or an exception.
     *
     * @throws Exception
     */
    public function store(PrefectureInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $prefecture = new Prefecture;
            $prefecture->prefecture_name = $inputs->prefecture_name;
            $prefecture->del_flag = Prefecture::STATUS_ACTIVE;
            $prefecture->save();
            DB::commit();
            $prefectureId = $prefecture->prefecture_id;

            $data = [
                'prefecture_id' => $prefectureId,
            ];
            $this->addRecentActivity('都道府県を登録しました', [], null, $prefecture);

            return $data;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Display the specified prefecture.
     *
     * @param PrefectureInput \$inputs The validated request.
     * @param string \$tenant_name The tenant identifier.
     * @param string \$id The prefecture ID.
     * @return Prefecture|Exception
     *
     * @throws Exception
     */
    public function show(PrefectureInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $prefecture = Prefecture::findOrFail($id);

            return $prefecture;
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Update the specified prefecture in storage.
     *
     * @param PrefectureInput \$inputs The validated request.
     * @param string \$tenant_name The tenant name.
     * @param string \$id The prefecture ID.
     * @return array|Exception
     *
     * @throws Exception
     */
    public function update(PrefectureInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $prefecture = Prefecture::findOrFail($id);

            // Update only the fields that are present in the request
            if (! empty($inputs->prefecture_name)) {
                $prefecture->prefecture_name = $inputs->prefecture_name;
            }
            $prefecture->del_flag = Prefecture::STATUS_ACTIVE;
            $prefecture->save();
            DB::commit();
            $this->addRecentActivity('都道府県を更新しました', [], null, $prefecture);
            $data = [
                'prefecture_id' => $id,
            ];

            return $data;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Soft delete the specified prefecture.
     *
     * @param PrefectureInput \$inputs The validated request.
     * @param string \$tenant_name The tenant name.
     * @param string \$id The prefecture ID.
     * @return array|Exception
     *
     * @throws Exception
     */
    public function destroy(PrefectureInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $prefecture = Prefecture::findOrFail($id);
            $prefecture->del_flag = Prefecture::STATUS_DELETED;
            $prefecture->save();
            DB::commit();
            $data = [
                'prefecture_id' => $id,
            ];
            $this->addRecentActivity('都道府県を削除しました', [], null, $prefecture);

            return $data;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Bulk import prefecture entries.
     *
     * @param array \$data The array of prefecture data.
     * @return array|Exception Summary of inserted/skipped prefectures or an exception.
     *
     * @throws Exception
     */
    public function bulk_import(array $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $names = array_column($data, 'prefecture_name');
            $existing_categories = Prefecture::whereIn('prefecture_name', $names)->pluck('prefecture_name')->toArray();

            $new = [];
            $skipped = [];

            foreach ($data as $item) {
                if (in_array($item->prefecture_name, $existing_categories)) {
                    $skipped[] = [
                        'prefecture_name' => $item->prefecture_name,
                        'reason' => '県名は存在しています。',
                    ];
                } else {
                    $new[] = [
                        'prefecture_name' => $item->prefecture_name ?? '',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }

            if (! empty($new)) {
                Prefecture::insert($new);
            }
            DB::commit();
            $this->addRecentActivity('都道府県をインポートしました');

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
}
