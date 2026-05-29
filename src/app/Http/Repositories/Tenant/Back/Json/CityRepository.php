<?php

namespace App\Http\Repositories\Tenant\Back\Json;

use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\CityInput;
use App\Http\Traits\TracksActivityTrait;
use App\Models\Tenant\Back\City;
use App\Models\Tenant\Back\Prefecture;
use App\Support\PerformanceProfiler;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class CityRepository
{
    use TracksActivityTrait;

    /**
     * Retrieve a paginated list of cities with optional search and sorting.
     *
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator|Exception
     */
    public function index(CityInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $query = City::active()->with([
                'prefecture' => function ($query) {
                    $query->select(['prefecture_id', 'prefecture_name']);
                },
            ]);

            // Search functionality
            if (! empty($inputs->keyword)) {
                $searchTerm = $inputs->keyword;
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('city_name', 'LIKE', "%{$searchTerm}%");
                });
            }

            // Sorting
            $sortField = $inputs->sort_by ?? 'city_id';
            $sortOrder = $inputs->sort_order ?? 'asc';
            $allowedSortFields = ['city_id', 'created_at', 'updated_at'];

            if (in_array($sortField, $allowedSortFields)) {
                $query->orderBy($sortField, $sortOrder);
            }

            // Pagination (support per_page=all for single-request load)
            $perPage = $inputs->per_page ?? (TenantContext::get(TenantContextKey::SETTINGS->value)['per_page'] ?? 10);
            if ($perPage === 'all' || (is_string($perPage) && strtolower($perPage) === 'all')) {
                $items = $query->get();
                $total = $items->count();
                $cities = new LengthAwarePaginator($items, $total, max(1, $total), 1);
            } else {
                $perPage = (int) $perPage;
                $perPage = $perPage < 1 ? 10 : $perPage;
                $cities = $query->paginate($perPage);
            }

            return $cities;
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Store a newly created city.
     *
     * @return array|Exception
     */
    public function store(CityInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $city = new City;
            $city->city_name = $inputs->city_name;
            $city->prefecture_prefecture_id = $inputs->prefecture_id;
            $city->del_flag = City::STATUS_ACTIVE;
            $city->save();
            DB::commit();
            $cityId = $city->city_id;

            $data = [
                'city_id' => $cityId,
            ];
            $this->addRecentActivity('市を登録しました', [], null, $city);

            return $data;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Display the specified city along with its prefecture.
     *
     * @return City|Exception
     */
    public function show(CityInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $city = City::with([
                'prefecture' => function ($query) {
                    $query->select(['prefecture_id', 'prefecture_name']);
                },
            ])->findOrFail($id);

            return $city;
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Update the specified city.
     *
     * @return array|Exception
     */
    public function update(CityInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $city = City::findOrFail($id);

            // Update only the fields that are present in the request
            if (! empty($inputs->city_name)) {
                $city->city_name = $inputs->city_name;
            }
            if (! empty($inputs->prefecture_id)) {
                $city->prefecture_prefecture_id = $inputs->prefecture_id;
            }
            $city->del_flag = City::STATUS_ACTIVE;
            $city->save();
            DB::commit();
            $data = [
                'city_id' => $id,
            ];
            $this->addRecentActivity('市を更新しました', [], null, $city);

            return $data;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Soft delete the specified city.
     *
     * @return array|Exception
     */
    public function destroy(CityInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $city = City::findOrFail($id);
            $city->del_flag = City::STATUS_DELETED;
            $city->save();
            DB::commit();
            $data = [
                'city_id' => $id,
            ];
            $this->addRecentActivity('市を削除しました', [], null, $city);

            return $data;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Bulk import city records with automatic prefecture creation if missing.
     *
     * @return array|Exception
     */
    public function bulk_import(array $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $names = array_map(fn ($input) => $input->city_name, $data);
            $existing_categories = City::whereIn('city_name', $names)->pluck('city_name')->toArray();

            $new = [];
            $skipped = [];

            foreach ($data as $input) {
                if (in_array($input->city_name, $existing_categories)) {
                    $skipped[] = [
                        'city_name' => $input->city_name,
                        'reason' => '県名は存在しています。',
                    ];
                } else {
                    // Find or create prefecture and get its ID
                    $prefecture = Prefecture::firstOrCreate(
                        ['prefecture_name' => $input->prefecture_name],
                        [
                            'created_at' => now(),
                            'updated_at' => now(),
                        ],
                    );
                    $new[] = [
                        'city_name' => $input->city_name ?? '',
                        'prefecture_prefecture_id' => $prefecture->prefecture_id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }

            if (! empty($new)) {
                City::insert($new);
            }
            DB::commit();
            $this->addRecentActivity('市をインポートしました');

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
