<?php

namespace App\Http\Repositories\Tenant\Back\Json;

use App\Enums\FilenameMap;
use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\PostingAreaInput;
use App\Http\Traits\TracksActivityTrait;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\City;
use App\Models\Tenant\Back\PostingArea;
use App\Models\Tenant\Back\Prefecture;
use App\Support\PerformanceProfiler;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PostingAreaRepository
{
    use TracksActivityTrait;
    use UtalityTraits;

    /**
     * Display a listing of the posting areas with optional search, filter, sort, and pagination.
     *
     * @param PostingAreaInput \$requests The incoming validated request.
     * @return LengthAwarePaginator|Exception
     *
     * @throws Exception
     */
    public function index(PostingAreaInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $query = PostingArea::active()->with([
                'city' => function ($query) {
                    $query->select(['city_id', 'city_name', 'prefecture_prefecture_id'])->with([
                        'prefecture' => function ($query) {
                            $query->select(['prefecture_id', 'prefecture_name']);
                        },
                    ]);
                },
            ]);

            // Search functionality
            if (! empty($inputs->keyword)) {
                $searchTerm = $inputs->keyword;
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('area_name', 'LIKE', "%{$searchTerm}%");
                });
            }
            // Filter by city
            if (! empty($inputs->city_id)) {
                $query->where('city_city_id', $inputs->city_id);
            }

            // Sorting
            $sortField = $inputs->sort_by ?? 'posting_area_id';
            $sortOrder = $inputs->sort_order ?? 'asc';
            $allowedSortFields = [
                'posting_area_id',
                'area_name',
                'household_count',
                'posting_unit_price',
                'created_at',
                'updated_at',
            ];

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
     * Store a newly created posting area in storage.
     *
     * @param PostingAreaInput \$inputs The validated posting area data.
     * @return array|Exception The ID of the created posting area or an exception.
     *
     * @throws Exception
     */
    public function store(PostingAreaInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            $cityId = $this->resolveCityId(
                $inputs->city_id ?? null,
                $inputs->city_name ?? null,
                $inputs->prefecture_id ?? null,
                $inputs->prefecture_name ?? null,
            );

            $postingArea = new PostingArea;
            $postingArea->area_name = $inputs->area_name;
            $postingArea->household_count = $inputs->household_count;
            $postingArea->latitude = $inputs->latitude;
            $postingArea->longitude = $inputs->longitude;
            $postingArea->posting_unit_price = $inputs->posting_unit_price;
            $postingArea->city_city_id = $cityId;
            $postingArea->del_flag = PostingArea::STATUS_ACTIVE;
            $postingArea->save();

            DB::commit();
            $this->addRecentActivity('ポスティングエリアを登録しました', [], null, $postingArea);

            return ['posting_area_id' => $postingArea->posting_area_id];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    private function resolveCityId(?int $cityId, ?string $cityName, ?int $prefectureId, ?string $prefectureName): int
    {
        // city_id が指定されている場合
        if ($cityId) {
            $city = City::findOrFail($cityId);
            if ($prefectureId || $prefectureName) {
                $resolvedPrefId = $this->resolvePrefectureId($prefectureId, $prefectureName);
                if ((int) $city->prefecture_prefecture_id !== (int) $resolvedPrefId) {
                    throw new InvalidArgumentException(
                        '指定された '.tenant_trans('lang.prefecture').' は指定された都道府県に属していません。',
                    );
                }
            }

            return $city->city_id;
        }

        // city_id がなく city_name も未指定ならエラー
        if (! $cityName) {
            throw new InvalidArgumentException(tenant_trans('lang.prefecture').'は必須です。');
        }

        $resolvedPrefId = $this->resolvePrefectureId($prefectureId, $prefectureName);

        $city = City::firstOrCreate(
            [
                'prefecture_prefecture_id' => $resolvedPrefId,
                'city_name' => $cityName,
            ],
            [
                'del_flag' => City::STATUS_ACTIVE,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        );

        return $city->city_id;
    }

    private function resolvePrefectureId(?int $prefectureId, ?string $prefectureName): int
    {
        if ($prefectureId) {
            $pref = Prefecture::firstOrCreate(
                ['prefecture_id' => $prefectureId],
                ['prefecture_name' => $prefectureName, 'created_at' => now(), 'updated_at' => now()],
            );

            if ($prefectureName && $pref->prefecture_name !== $prefectureName) {
                $pref->prefecture_name = $prefectureName;
                $pref->save();
            }

            return $pref->prefecture_id;
        }

        if ($prefectureName) {
            $pref = Prefecture::firstOrCreate(
                ['prefecture_name' => $prefectureName],
                ['created_at' => now(), 'updated_at' => now()],
            );

            return $pref->prefecture_id;
        }

        throw new InvalidArgumentException(tenant_trans('lang.city').'を指定してください。');
    }

    /**
     * Display the specified posting area with its related city, stores, and orders.
     *
     * @param PostingAreaInput \$inputs The validated request.
     * @param string \$tenant_name The tenant identifier.
     * @param string \$id The posting area ID.
     * @return PostingArea|Exception
     *
     * @throws Exception
     */
    public function show(PostingAreaInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $postingArea = PostingArea::with([
                'city' => function ($query) {
                    $query->select(['city_id', 'city_name', 'prefecture_prefecture_id'])->with([
                        'prefecture' => function ($query) {
                            $query->select(['prefecture_id', 'prefecture_name']);
                        },
                    ]);
                },
                'stores' => function ($query) {
                    $query->select(['store_store_id', 'store_posting_area_id', 'posting_area_posting_area_id'])->with([
                        'store' => function ($query) {
                            $query->select([
                                'store_id',
                                'store_cd',
                                'store_name',
                                'store_official_name',
                                'store_hours',
                                'postal_code',
                                'address',
                                'latitude',
                                'longitude',
                                'phone_no',
                                'store_delivery_price',
                            ]);
                        },
                    ]);
                },
                'orders' => function ($query) {
                    $query
                        ->select(['order_posting_area_id', 'posting_area_posting_area_id', 'order_order_id', 'posting_count'])
                        ->with([
                            'order' => function ($query) {
                                $query
                                    ->select([
                                        'order_id',
                                        'order_no',
                                        'order_date',
                                        'title',
                                        'will_do_posting',
                                        'total_cost',
                                        'tax_tax_id',
                                        'user_id',
                                    ])
                                    ->with([
                                        'user' => function ($query) {
                                            $query->select(['id', 'login_id', 'user_name', 'tenant_id']);
                                        },
                                        'tax' => function ($query) {
                                            $query->select(['tax_id', 'tax_name', 'tax_percentage']);
                                        },
                                    ]);
                            },
                        ]);
                },
            ])->findOrFail($id);

            return $postingArea;
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Update the specified posting area in storage.
     *
     * @param PostingAreaInput \$inputs The validated request.
     * @param string \$tenant_name The tenant name.
     * @param string \$id The posting area ID.
     * @return array|Exception
     *
     * @throws Exception
     */
    public function update(PostingAreaInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            $postingArea = PostingArea::findOrFail($id);

            if (filled($inputs->area_name)) {
                $postingArea->area_name = $inputs->area_name;
            }
            if (filled($inputs->household_count)) {
                $postingArea->household_count = $inputs->household_count;
            }
            if (filled($inputs->latitude)) {
                $postingArea->latitude = $inputs->latitude;
            }
            if (filled($inputs->longitude)) {
                $postingArea->longitude = $inputs->longitude;
            }
            if (filled($inputs->posting_unit_price)) {
                $postingArea->posting_unit_price = $inputs->posting_unit_price;
            }

            // Only resolve city/prefecture if caller sent any relevant fields
            if (
                filled($inputs->city_id) ||
                filled($inputs->city_name) ||
                filled($inputs->prefecture_id) ||
                filled($inputs->prefecture_name)
            ) {
                $postingArea->city_city_id = $this->resolveCityId(
                    $inputs->city_id ?? null,
                    $inputs->city_name ?? null,
                    $inputs->prefecture_id ?? null,
                    $inputs->prefecture_name ?? null,
                );
            }

            $postingArea->del_flag = PostingArea::STATUS_ACTIVE;
            $postingArea->save();

            DB::commit();
            $this->addRecentActivity('ポスティングエリアを更新しました', [], null, $postingArea);

            return ['posting_area_id' => $postingArea->posting_area_id];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Soft delete the specified posting area.
     *
     * @param PostingAreaInput \$inputs The validated request.
     * @param string \$tenant_name The tenant name.
     * @param string \$id The posting area ID.
     * @return array|Exception
     *
     * @throws Exception
     */
    public function destroy(PostingAreaInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $postingArea = PostingArea::findOrFail($id);
            $postingArea->del_flag = PostingArea::STATUS_DELETED;
            $postingArea->save();
            DB::commit();
            $data = [
                'posting_area_id' => $id,
            ];
            $this->addRecentActivity('ポスティングエリアを削除しました', [], null, $postingArea);

            return $data;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    public function bulk_import(array $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            $names = array_map(fn ($item) => $item['area_name'] ?? '', $data);
            $existing_categories = PostingArea::whereIn('area_name', $names)->pluck('area_name')->toArray();

            $new = [];
            $skipped = [];

            foreach ($data as $item) {
                if (in_array($item['area_name'], $existing_categories)) {
                    $skipped[] = [
                        'area_name' => $item['area_name'],
                        'reason' => 'エリア名は存在しています。',
                    ];
                } else {
                    $prefecture = Prefecture::firstOrCreate(
                        ['prefecture_name' => $item['prefecture_name']],
                        [
                            'created_at' => now(),
                            'updated_at' => now(),
                        ],
                    );
                    $city = City::firstOrCreate(
                        ['city_name' => $item['city_name']],
                        [
                            'prefecture_prefecture_id' => $prefecture->prefecture_id,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ],
                    );

                    $new[] = [
                        'city_city_id' => $city->city_id,
                        'area_name' => $item['area_name'] ?? '',
                        'household_count' => $item['household_count'] ?? 0,
                        'latitude' => $item['latitude'] ?? 0,
                        'longitude' => $item['longitude'] ?? 0,
                        'posting_unit_price' => $item['posting_unit_price'] ?? 0,
                        'created_at' => now(),
                        'updated_at' => now(),
                        'del_flag' => PostingArea::STATUS_ACTIVE,
                    ];
                }
            }

            if (! empty($new)) {
                PostingArea::insert($new);
            }

            DB::commit();
            $this->addRecentActivity('ポスティングエリアをインポートしました');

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
     * Export PostingArea records (with Prefecture and City names) as CSV.
     */
    public function exportCsv(PostingAreaInput $inputs): StreamedResponse
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        // Fetch all posting areas with their city and prefecture relationships
        $areas = PostingArea::active()
            ->with([
                'city' => function ($query) {
                    $query->select(['city_id', 'city_name', 'prefecture_prefecture_id'])->with([
                        'prefecture' => function ($query) {
                            $query->select(['prefecture_id', 'prefecture_name']);
                        },
                    ]);
                },
            ])
            ->orderBy('posting_area_id')
            ->get();
        // Define CSV headers and the corresponding data keys
        $columnMapping = $this->getColumnMapping(PostingArea::class);
        $csvHeaders = array_keys($columnMapping);

        $file_name = FilenameMap::PostingArea->label();
        $headers = [
            // Tell the client this is Shift-JIS CSV
            'Content-Type' => 'text/csv; charset=Shift_JIS',
            // Keep RFC5987 (UTF-8) filename* for safe non-ASCII filenames
            'Content-Disposition' => 'attachment; filename*=UTF-8\'\''.rawurlencode($file_name),
            'Access-Control-Expose-Headers' => 'Content-Disposition',
            'Content-Transfer-Encoding' => 'binary',
        ];
        $this->addRecentActivity('ポスティングエリアを書き出しました');

        return Response::stream(
            function () use ($areas, $csvHeaders) {
                $handle = fopen('php://output', 'w');
                // Convert UTF-8 -> SJIS-win on the fly for everything written to $handle
                stream_filter_append($handle, 'convert.iconv.UTF-8/SJIS-win', STREAM_FILTER_WRITE);
                // If you want CRLF (Excel-friendly), set newlines explicitly:
                $eol = "\r\n";

                // Write the header row
                fputcsv($handle, $csvHeaders);
                // Ensure CRLF after fputcsv (it may use LF). Optional:
                // fwrite($handle, $eol);
                foreach ($areas as $area) {
                    fputcsv($handle, [
                        data_get($area, 'city.city_name', ''),
                        // All other PostingArea attributes
                        $area->area_name,
                        $area->household_count,
                        $area->latitude,
                        $area->longitude,
                        $area->posting_unit_price,
                        // Prefecture & City names (or empty string if missing)
                        data_get($area, 'city.prefecture.prefecture_name', ''),
                    ]);
                }

                fclose($handle);
            },
            200,
            $headers,
        );
    }
}
