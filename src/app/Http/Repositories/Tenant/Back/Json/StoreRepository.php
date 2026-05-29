<?php

namespace App\Http\Repositories\Tenant\Back\Json;

use App\Enums\DISK;
use App\Enums\FilenameMap;
use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\StoreInput;
use App\Http\Requests\Tenant\Back\Json\StoreRequests;
use App\Http\Traits\AccountingMonthHelper;
use App\Http\Traits\TracksActivityTrait;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\City;
use App\Models\Tenant\Back\Prefecture;
use App\Models\Tenant\Back\ProductMainCategory;
use App\Models\Tenant\Back\Store;
use App\Models\Tenant\Back\StoreArea;
use App\Models\Tenant\Back\StoreGroup;
use App\Models\Tenant\Back\StoreHasPostingArea;
use App\Models\Tenant\Back\StoreHasUser;
use App\Models\Tenant\Back\StoreMainCategoryPrice;
use App\Models\Tenant\Back\StoreTenantDefine;
use App\Models\Tenant\Back\UserHasStoreApprovals;
use App\Support\PerformanceProfiler;
use App\Support\StoreCache;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Class StoreRepository
 *
 * Provides CRUD, user relations, posting area, and group management for store entities.
 * Also includes bulk import operations and tenant-specific store item definitions.
 */
class StoreRepository
{
    use AccountingMonthHelper;
    use TracksActivityTrait;
    use UtalityTraits;

    /**
     * Display a paginated listing of stores with filters and relations.
     */
    public function index(StoreInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $keyword = trim((string) ($inputs->keyword ?? ''));
            $areaId = $inputs->store_area_id ?? null;
            $prefId = $inputs->prefecture_id ?? null;
            $cityId = $inputs->city_id ?? null;

            $sortField = $inputs->sort_by ?? 'store_id';
            $sortOrder = strtolower($inputs->sort_order ?? 'asc');
            $sortOrder = $sortOrder === 'desc' ? 'desc' : 'asc';

            $defaultPerPage = TenantContext::get(TenantContextKey::SETTINGS->value)['per_page'] ?? 10;
            $perPageRaw = $inputs->per_page ?? $defaultPerPage;
            $perPage =
              $perPageRaw === 'all'
                ? 'all'
                : (filter_var($perPageRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?:
                $defaultPerPage);

            $page = (int) ($inputs->page ?? 1);

            $tail = sprintf(
                'tenant:%s:index:q:%s:area:%s:pref:%s:city:%s:sort:%s:%s:page:%d:pp:%s',
                current_tenant(),
                $keyword !== '' ? md5($keyword) : 'none',
                $areaId ?? 'none',
                $prefId ?? 'none',
                $cityId ?? 'none',
                $sortField,
                $sortOrder,
                $page,
                $perPage === 'all' ? 'all' : (string) $perPage,
            );

            $stores = StoreCache::remember($tail, function () use (
                $keyword,
                $areaId,
                $prefId,
                $cityId,
                $sortField,
                $sortOrder,
                $perPage,
            ) {
                $query = Store::active()->with([
                    'prefecture' => function ($query) {
                        $query->select(['prefecture_id', 'prefecture_name']);
                    },
                    'city' => function ($query) {
                        $query->select(['city_id', 'city_name', 'prefecture_prefecture_id'])->with([
                            'prefecture' => function ($query) {
                                $query->select(['prefecture_id', 'prefecture_name']);
                            },
                        ]);
                    },
                    'storeArea' => function ($query) {
                        $query->select(['store_area_id', 'store_area_name']);
                    },
                    'tenantDefine' => function ($query) {
                        $query->select([
                            'store_client_define_id',
                            'store_store_id',
                            ...array_map(fn ($i) => "item_$i", range(1, StoreTenantDefine::total_items)),
                        ]);
                    },
                    'store_has_users' => function ($query) {
                        $query->select(['user_id', 'store_store_id'])->with(['user']);
                    },
                    'posting_areas' => function ($query) {
                        $query->select(['store_store_id', 'store_posting_area_id', 'posting_area_posting_area_id'])->with([
                            'posting_area' => function ($query) {
                                $query
                                    ->select([
                                        'posting_area_id',
                                        'city_city_id',
                                        'area_name',
                                        'household_count',
                                        'latitude',
                                        'longitude',
                                        'posting_unit_price',
                                    ])
                                    ->with([
                                        'city' => function ($query) {
                                            $query->select(['city_id', 'city_name', 'prefecture_prefecture_id'])->with([
                                                'prefecture' => function ($query) {
                                                    $query->select(['prefecture_id', 'prefecture_name']);
                                                },
                                            ]);
                                        },
                                    ]);
                            },
                        ]);
                    },
                    'approved_users' => function ($query) {
                        $query->select(['approval_user_id', 'user_id', 'store_store_id'])->with([
                            'user' => function ($query) {
                                $query->select(['id', 'login_id', 'email', 'user_name', 'note', 'del_flag']);
                            },
                        ]);
                    },
                    'group' => function ($query) {
                        $query->select(['store_group_id', 'group_name']);
                    },
                    'storeMainCategoryPrices' => function ($query) {
                        $query->select(['id', 'store_store_id', 'product_main_category_id', 'year_month', 'price', 'used_monthly_price'])
                            ->with(['productMainCategory' => fn ($q) => $q->select(['id', 'name', 'code'])]);
                    },
                ]);

                if ($keyword !== '') {
                    $query->search($keyword);
                }
                if ($areaId) {
                    $query->where('store_area_store_area_id', $areaId);
                }
                if ($prefId) {
                    $query->where('prefecture_prefecture_id', $prefId);
                }
                if ($cityId) {
                    $query->where('city_city_id', $cityId);
                }

                $allowedSortFields = ['store_id', 'store_cd', 'store_name', 'created_at', 'updated_at'];
                if (in_array($sortField, $allowedSortFields, true)) {
                    $query->orderBy($sortField, $sortOrder);
                }

                if ($perPage === 'all') {
                    return $query->get();
                }

                return $query->paginate((int) $perPage);
            });

            return $stores;
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Store a newly created store with tenant-defined fields.
     *
     * @return array|Exception
     */
    public function store(StoreInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            $city_name = $inputs->city_name;
            $prefecture_name = $inputs->prefecture_name;

            $prefecture = Prefecture::firstOrCreate(['prefecture_name' => $prefecture_name]);
            $city = City::firstOrCreate([
                'city_name' => $city_name,
                'prefecture_prefecture_id' => $prefecture->prefecture_id,
            ]);

            $store = new Store;
            $store->store_cd = $inputs->store_cd;
            $store->store_name = $inputs->store_name;
            $store->store_official_name = $inputs->store_official_name;
            $store->store_area_store_area_id = $inputs->store_area_id;
            $store->postal_code = $inputs->postal_code;
            $store->prefecture_prefecture_id = $prefecture->prefecture_id;
            $store->city_city_id = $city->city_id;
            $store->address = $inputs->address;
            $store->latitude = $inputs->latitude;
            $store->longitude = $inputs->longitude;
            $store->phone_no = $inputs->phone_no;
            $store->store_hours = $inputs->store_hours;
            $store->store_delivery_price = $inputs->store_delivery_price;
            // Mutator will handle array → comma-separated string conversion
            $store->rental_delivery_day = $inputs->rental_delivery_day;
            $store->store_group_store_group_id = $inputs->store_group_id;
            $store->del_flag = Store::STATUS_ACTIVE;
            if (! empty($inputs->note)) {
                $store->note = $inputs->note;
            }
            $store->save();

            // tenant define
            $itemsData = [];
            for ($i = 1; $i <= StoreTenantDefine::total_items; $i++) {
                $k = "item_{$i}";
                if (isset($inputs->attributes[$k])) {
                    $itemsData[$k] = $inputs->attributes[$k];
                }
            }
            $store->tenantDefine()->updateOrCreate(['store_store_id' => $store->store_id], $itemsData);

            // approvals
            if (! empty($inputs->user_id_array)) {
                foreach ((array) $inputs->user_id_array as $userId) {
                    $store
                        ->approved_users()
                        ->updateOrCreate(['store_store_id' => $store->store_id, 'user_id' => $userId], ['user_id' => $userId]);
                }
            }
            // posting areas
            if (! empty($inputs->posting_area_array)) {
                foreach ((array) $inputs->posting_area_array as $postingAreaId) {
                    $store
                        ->posting_areas()
                        ->updateOrCreate(
                            ['store_store_id' => $store->store_id, 'posting_area_posting_area_id' => $postingAreaId],
                            ['posting_area_posting_area_id' => $postingAreaId],
                        );
                }
            }
            // store users
            if (! empty($inputs->store_user_array)) {
                foreach ((array) $inputs->store_user_array as $userId) {
                    $store
                        ->store_has_users()
                        ->updateOrCreate(['store_store_id' => $store->store_id, 'user_id' => $userId], ['user_id' => $userId]);
                }
            }

            // store_main_category_prices (予算 per main category)
            $this->syncStoreMainCategoryPrices($store, $inputs->store_main_category_prices ?? []);

            DB::commit();
            DB::afterCommit(fn () => StoreCache::bump());

            $this->addRecentActivity('店舗を作成しました', [], null, $store);

            return ['store_id' => $store->store_id];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Display the specified store with detailed relations.
     *
     * @return Store|Exception
     */
    public function show(StoreInput $input, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $tail = sprintf('tenant:%s:show:%s', current_tenant(), $id);

            return StoreCache::remember($tail, function () use ($id) {
                return Store::with([
                    'prefecture' => function ($query) {
                        $query->select(['prefecture_id', 'prefecture_name']);
                    },
                    'city' => function ($query) {
                        $query->select(['city_id', 'city_name', 'prefecture_prefecture_id'])->with([
                            'prefecture' => function ($query) {
                                $query->select(['prefecture_id', 'prefecture_name']);
                            },
                        ]);
                    },
                    'storeArea' => function ($query) {
                        $query->select(['store_area_id', 'store_area_name']);
                    },
                    'tenantDefine' => function ($query) {
                        $query->select([
                            'store_client_define_id',
                            'store_store_id',
                            ...array_map(fn ($i) => "item_$i", range(1, StoreTenantDefine::total_items)),
                        ]);
                    },
                    'store_has_users' => function ($query) {
                        $query->select(['user_id', 'store_store_id']);
                    },
                    'posting_areas' => function ($query) {
                        $query->select(['store_store_id', 'store_posting_area_id', 'posting_area_posting_area_id'])->with([
                            'posting_area' => function ($query) {
                                $query
                                    ->select([
                                        'posting_area_id',
                                        'city_city_id',
                                        'area_name',
                                        'household_count',
                                        'latitude',
                                        'longitude',
                                        'posting_unit_price',
                                    ])
                                    ->with([
                                        'city' => function ($query) {
                                            $query->select(['city_id', 'city_name', 'prefecture_prefecture_id'])->with([
                                                'prefecture' => function ($query) {
                                                    $query->select(['prefecture_id', 'prefecture_name']);
                                                },
                                            ]);
                                        },
                                    ]);
                            },
                        ]);
                    },
                    'approved_users' => function ($query) {
                        $query->select(['approval_user_id', 'user_id', 'store_store_id'])->with([
                            'user' => function ($query) {
                                $query->select(['id', 'login_id', 'email', 'user_name', 'note', 'del_flag']);
                            },
                        ]);
                    },
                    'group' => function ($query) {
                        $query->select(['store_group_id', 'group_name']);
                    },
                    'storeMainCategoryPrices' => function ($query) {
                        $query->select(['id', 'store_store_id', 'product_main_category_id', 'year_month', 'price', 'used_monthly_price'])->with([
                            'productMainCategory' => fn ($q) => $q->select(['id', 'name', 'code']),
                        ]);
                    },
                ])->findOrFail($id);
            });
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Update an existing store and its tenant-defined fields.
     *
     * @return array
     *
     * @throws Exception
     */
    public function update(StoreInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $store = Store::findOrFail($id);
            // store_area
            if (isset($inputs->store_area_id) && $inputs->store_area_id !== null) {
                $store->store_area_store_area_id = $inputs->store_area_id;
            } elseif (isset($inputs->store_area_store_area_id) && $inputs->store_area_store_area_id !== null) {
                $store->store_area_store_area_id = $inputs->store_area_store_area_id;
            }

            // prefecture
            if (isset($inputs->prefecture_name) && trim($inputs->prefecture_name) !== '') {
                $pref = Prefecture::firstOrCreate([
                    'prefecture_name' => $inputs->prefecture_name,
                ]);
                $store->prefecture_prefecture_id = $pref->prefecture_id;
            } elseif (isset($inputs->prefecture_prefecture_id) && $inputs->prefecture_prefecture_id !== null) {
                $store->prefecture_prefecture_id = $inputs->prefecture_prefecture_id;
            }

            // city
            if (isset($inputs->city_name) && trim($inputs->city_name) !== '') {
                $city = City::firstOrCreate([
                    'city_name' => $inputs->city_name,
                    'prefecture_prefecture_id' => $store->prefecture_prefecture_id,
                ]);
                $store->city_city_id = $city->city_id;
            } elseif (isset($inputs->city_city_id) && $inputs->city_city_id !== null) {
                $store->city_city_id = $inputs->city_city_id;
            }

            // その他フィールド（isset / !== null でチェック）
            if (isset($inputs->store_cd)) {
                $store->store_cd = $inputs->store_cd;
            }
            if (isset($inputs->store_name)) {
                $store->store_name = $inputs->store_name;
            }
            if (isset($inputs->store_official_name)) {
                $store->store_official_name = $inputs->store_official_name;
            }
            if (isset($inputs->postal_code)) {
                $store->postal_code = $inputs->postal_code;
            }
            if (isset($inputs->address)) {
                $store->address = $inputs->address;
            }
            if (isset($inputs->latitude)) {
                $store->latitude = $inputs->latitude;
            }
            if (isset($inputs->longitude)) {
                $store->longitude = $inputs->longitude;
            }
            if (isset($inputs->phone_no)) {
                $store->phone_no = $inputs->phone_no;
            }
            if (isset($inputs->store_hours)) {
                $store->store_hours = $inputs->store_hours;
            }
            if (isset($inputs->store_delivery_price)) {
                $store->store_delivery_price = $inputs->store_delivery_price;
            }
            if (isset($inputs->store_group_id)) {
                $store->store_group_store_group_id = $inputs->store_group_id;
            }
            // Mutator will handle array → comma-separated string conversion
            if (isset($inputs->rental_delivery_day)) {
                // dd($inputs->rental_delivery_day);
                $store->rental_delivery_day = $inputs->rental_delivery_day;
            }
            if (! empty($inputs->note)) {
                $store->note = $inputs->note;
            }

            $store->del_flag = Store::STATUS_ACTIVE;
            $store->save();

            // Update tenant-defined fields
            $itemsData = [];
            for ($i = 1; $i <= StoreTenantDefine::total_items; $i++) {
                $itemKey = "item_{$i}";
                if (isset($inputs->attributes[$itemKey])) {
                    $itemsData[$itemKey] = $inputs->attributes[$itemKey];
                }
            }
            $store->tenantDefine()->updateOrCreate(['store_store_id' => $store->store_id], $itemsData);
            if (! empty($inputs->user_id_array)) {
                $store->approved_users()->delete();
                foreach ((array) $inputs->user_id_array as $userId) {
                    $store->approved_users()->updateOrCreate(
                        [
                            'store_store_id' => $store->store_id,
                            'user_id' => $userId,
                        ],
                        [
                            'user_id' => $userId,
                        ],
                    );
                }
            } else {
                $store->approved_users()->delete();
            }
            if (! empty($inputs->posting_area_array)) {
                $store->posting_areas()->delete();
                foreach ((array) $inputs->posting_area_array as $postingAreaId) {
                    $store->posting_areas()->updateOrCreate(
                        [
                            'store_store_id' => $store->store_id,
                            'posting_area_posting_area_id' => $postingAreaId,
                        ],
                        [
                            'posting_area_posting_area_id' => $postingAreaId,
                        ],
                    );
                }
            } else {
                $store->posting_areas()->delete();
            }
            if (! empty($inputs->store_user_array)) {
                $store->store_has_users()->delete();
                foreach ((array) $inputs->store_user_array as $userId) {
                    $store->store_has_users()->updateOrCreate(
                        [
                            'store_store_id' => $store->store_id,
                            'user_id' => $userId,
                        ],
                        [
                            'user_id' => $userId,
                        ],
                    );
                }
            } else {
                $store->store_has_users()->delete();
            }
            if (isset($inputs->store_main_category_prices)) {
                $this->syncStoreMainCategoryPrices($store, is_array($inputs->store_main_category_prices) ? $inputs->store_main_category_prices : []);
            }
            DB::commit();
            StoreCache::bump();
            DB::afterCommit(fn () => StoreCache::bump());
            $this->addRecentActivity('店舗を更新しました', [], null, $store);

            return ['store_id' => $store->store_id];
        } catch (Exception $ex) {
            DB::rollBack();
            log_message('Store update error', ['exception' => $ex->getMessage()]);
            throw $ex;
        }
    }

    /**
     * Sync store_main_category_prices for a store: delete all existing rows for this store, then insert from payload.
     * Preserves used_monthly_price from existing records when re-adding the same category.
     * Each item: product_main_category_id, price (optional used_monthly_price).
     */
    protected function syncStoreMainCategoryPrices(Store $store, array $items): void
    {
        $storeId = $store->store_id;
        $cutOffDay = $this->getDashboardCutOffDay(current_tenant());
        $defaultYearMonth = $this->resolveAccountingMonth(now(), $cutOffDay);

        // Group items by year_month
        $itemsByMonth = [];
        $incomingKeysByMonth = [];
        foreach ($items as $item) {
            $ym = $item['year_month'] ?? $defaultYearMonth;
            $catId = (int) ($item['product_main_category_id'] ?? 0);
            if ($catId <= 0) {
                continue;
            }
            $itemsByMonth[$ym][$catId] = $item;
            $incomingKeysByMonth[$ym][] = $catId;
        }

        // Get all existing records for this store to find orphans later
        $allExisting = StoreMainCategoryPrice::where('store_store_id', $storeId)->get();

        // 1. Update or Create records from the request
        foreach ($itemsByMonth as $ym => $monthItems) {
            foreach ($monthItems as $catId => $item) {
                $price = isset($item['price']) ? (int) $item['price'] : 0;

                StoreMainCategoryPrice::updateOrCreate(
                    [
                        'store_store_id' => $storeId,
                        'product_main_category_id' => $catId,
                        'year_month' => $ym,
                    ],
                    [
                        'price' => $price,
                    ]
                );
            }
        }

        // 2. Handle orphans (records in DB but not in request)
        foreach ($allExisting as $existingRecord) {
            $ym = $existingRecord->year_month;
            $catId = $existingRecord->product_main_category_id;

            // If this record is NOT in the incoming items for this month
            if (! isset($itemsByMonth[$ym][$catId])) {
                if ($existingRecord->used_monthly_price > 0) {
                    // Safety: Keep the record but set budget (price) to 0
                    $existingRecord->update(['price' => 0]);
                } else {
                    // Safe to delete as there is no usage
                    $existingRecord->delete();
                }
            }
        }
    }

    /**
     * Soft delete a store.
     *
     * @return array|Exception
     */
    public function destroy(StoreInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $store = Store::findOrFail($id);
            $store->del_flag = Store::STATUS_DELETED;
            $store->save();
            DB::commit();
            DB::afterCommit(fn () => StoreCache::bump());
            $data = [
                'store_id' => $id,
            ];
            $this->addRecentActivity('店舗を削除しました', [], null, $store);

            return $data;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * List tenant-defined fields for a store.
     *
     * @return LengthAwarePaginator|Exception
     */
    public function tenent_defined_index(StoreInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $keyword = trim((string) ($inputs->keyword ?? ''));
            $sortField = $inputs->sort_by ?? 'id';
            $sortOrder = strtolower($inputs->sort_order ?? 'asc');
            $sortOrder = $sortOrder === 'desc' ? 'desc' : 'asc';

            $defaultPerPage = TenantContext::get(TenantContextKey::SETTINGS->value)['per_page'] ?? 10;
            $perPage =
              filter_var($inputs->per_page ?? $defaultPerPage, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?:
              $defaultPerPage;
            $page = (int) ($inputs->page ?? 1);

            $tail = sprintf(
                'tenant:%s:store_define:index:store:%s:q:%s:sort:%s:%s:page:%d:pp:%d',
                current_tenant(),
                $id,
                $keyword !== '' ? md5($keyword) : 'none',
                $sortField,
                $sortOrder,
                $page,
                $perPage,
            );

            return StoreCache::remember($tail, function () use ($keyword, $sortField, $sortOrder, $perPage) {
                $query = StoreTenantDefine::with([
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
                            'rental_delivery_day',
                        ]);
                    },
                ]);

                if ($keyword !== '') {
                    $query->where(function ($q) use ($keyword) {
                        for ($i = 1; $i <= StoreTenantDefine::total_items; $i++) {
                            $col = "item_{$i}";
                            $i === 1 ? $q->where($col, 'LIKE', "%{$keyword}%") : $q->orWhere($col, 'LIKE', "%{$keyword}%");
                        }
                    });
                }

                $allowed = ['store_id', 'created_at', 'updated_at'];
                if (in_array($sortField, $allowed, true)) {
                    $query->orderBy($sortField, $sortOrder);
                }

                return $query->paginate($perPage);
            });
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Store or update tenant-defined data for a store.
     *
     * @return array
     *
     * @throws Exception
     */
    public function tenent_defined_store(StoreInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            $store = Store::findOrFail($id);
            $itemData = [];
            for ($i = 1; $i <= StoreTenantDefine::total_items; $i++) {
                $k = "item_{$i}";
                if (! empty($inputs->$k)) {
                    $itemData[$k] = $inputs->$k;
                }
            }
            $store->tenantDefine()->updateOrCreate(['store_store_id' => $store->store_id], $itemData);

            DB::commit();
            DB::afterCommit(fn () => StoreCache::bump());
            $this->addRecentActivity('店舗定義情報を更新しました', [], null, $store);

            return ['store_id' => $id];
        } catch (Exception $ex) {
            DB::rollBack();
            log_message('Tenant-defined store update failed', ['error' => $ex->getMessage()]);
            throw $ex;
        }
    }

    /**
     * Delete tenant-defined data for a store.
     *
     * @return array|Exception
     */
    public function tenent_defined_destroy(StoreInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $def = StoreTenantDefine::findOrFail($id);
            $def->delete();
            DB::commit();
            DB::afterCommit(fn () => StoreCache::bump());
            $this->addRecentActivity('店舗定義情報を削除しました');

            return ['store_id' => $id];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Assign a user to a store.
     *
     * @return array|Exception
     */
    public function user_store(StoreInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $store = Store::findOrFail($id);
            $store
                ->store_has_users()
                ->updateOrCreate(
                    ['store_store_id' => $store->store_id, 'user_id' => $inputs->param_user_id],
                    ['user_id' => $inputs->param_user_id],
                );
            DB::commit();
            DB::afterCommit(fn () => StoreCache::bump());
            $this->addRecentActivity('店舗担当者が割り当てられました');

            return ['store_id' => $id];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Remove a user from a store.
     *
     * @return array|Exception
     */
    public function user_destroy(StoreInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $rel = StoreHasUser::findOrFail($id);
            $rel->delete();
            DB::commit();
            DB::afterCommit(fn () => StoreCache::bump());
            $this->addRecentActivity('店舗担当者の割り当てを解除しました');

            return ['user_store_id' => $id];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Approve a user for a store.
     *
     * @return array|Exception
     */
    public function approve_user_store(StoreInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $store = Store::findOrFail($id);
            $store
                ->approved_users()
                ->updateOrCreate(
                    ['store_store_id' => $store->store_id, 'user_id' => $inputs->user_id],
                    ['user_id' => $inputs->user_id],
                );
            DB::commit();
            DB::afterCommit(fn () => StoreCache::bump());
            $this->addRecentActivity('店舗承認者が割り当てられました');

            return ['store_id' => $id];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Remove approval of a user for a store.
     *
     * @return array|Exception
     */
    public function approve_user_destroy(StoreInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $rel = UserHasStoreApprovals::findOrFail($id);
            $rel->del_flag = UserHasStoreApprovals::STATUS_DELETED;
            $rel->save();
            DB::commit();
            DB::afterCommit(fn () => StoreCache::bump());
            $this->addRecentActivity('店舗承認者の割り当てを解除しました');

            return ['user_store_id' => $id];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Assign a posting area to a store.
     *
     * @param  StoreRequests  $requests
     * @return array|Exception
     */
    public function posting_store(StoreInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $store = Store::findOrFail($id);
            $store
                ->posting_areas()
                ->updateOrCreate(
                    ['store_store_id' => $store->store_id, 'posting_area_posting_area_id' => $inputs->posting_area_id],
                    ['posting_area_posting_area_id' => $inputs->posting_area_id],
                );
            DB::commit();
            DB::afterCommit(fn () => StoreCache::bump());
            $this->addRecentActivity('ポスティングエリアが割り当てられました');

            return ['store_id' => $id];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Remove a posting area from a store.
     *
     * @param  StoreRequests  $requests
     * @return array|Exception
     */
    public function posting_destroy(StoreInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $rel = StoreHasPostingArea::findOrFail($id);
            $rel->delete();
            DB::commit();
            DB::afterCommit(fn () => StoreCache::bump());
            $this->addRecentActivity('ポスティングエリアの割り当てを解除しました');

            return ['store_posting_area_id' => $id];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Bulk import stores with related city, area, and group.
     *
     * @param  array  $data
     * @return array|Exception
     */
    public function bulk_import_store(array $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $rows = array_map(fn ($i) => (array) $i, $inputs);
            if (empty($rows)) {
                throw new InvalidArgumentException('インポート対象が存在しません。');
            }

            // extract
            $storeCds = array_column($rows, 'store_cd');
            $prefectureNames = array_unique(array_filter(array_column($rows, 'prefecture_name')));
            $cityNames = array_unique(array_filter(array_column($rows, 'city_name')));
            $areaNames = array_unique(array_filter(array_column($rows, 'store_area_name')));
            $groupNames = array_unique(array_filter(array_column($rows, 'group_name')));

            // All stores with these codes (including del_flag), so import can upsert and reactivate
            $storesByCd = Store::query()
                ->whereIn('store_cd', $storeCds)
                ->get()
                ->keyBy(fn (Store $s) => (string) $s->store_cd);
            $existingPref = Prefecture::active()
                ->whereIn('prefecture_name', $prefectureNames)
                ->pluck('prefecture_name')
                ->toArray();
            $existingCity = City::active()->whereIn('city_name', $cityNames)->pluck('city_name')->toArray();
            $existingArea = StoreArea::active()->whereIn('store_area_name', $areaNames)->pluck('store_area_name')->toArray();
            $existingGroup = StoreGroup::active()->whereIn('group_name', $groupNames)->pluck('group_name')->toArray();

            $errors = [];
            $miss = fn ($want, $have) => array_values(array_diff($want, $have));
            if ($x = $miss($prefectureNames, $existingPref)) {
                $errors['prefecture_name'][] = '存在しない県名: '.implode(', ', $x);
            }
            if ($x = $miss($cityNames, $existingCity)) {
                $errors['city_name'][] = '存在しない市区町村名: '.implode(', ', $x);
            }
            if ($x = $miss($areaNames, $existingArea)) {
                $errors['store_area_name'][] = '存在しない店舗エリア名: '.implode(', ', $x);
            }
            if ($x = $miss($groupNames, $existingGroup)) {
                $errors['group_name'][] = '存在しない店舗グループ名: '.implode(', ', $x);
            }
            if (! empty($errors)) {
                throw ValidationException::withMessages($errors);
            }

            DB::beginTransaction();

            $insertedCount = 0;
            $updatedCount = 0;

            foreach ($rows as $item) {
                $storeCd = (string) ($item['store_cd'] ?? '');

                $prefecture = Prefecture::active()->where('prefecture_name', $item['prefecture_name'])->first();
                $city = City::active()->where('city_name', $item['city_name'])->first();
                $area = StoreArea::active()->where('store_area_name', $item['store_area_name'])->first();
                $group = ! empty($item['group_name'])
                  ? StoreGroup::active()->where('group_name', $item['group_name'])->first()
                  : null;

                $attributes = [
                    'store_name' => $item['store_name'] ?? '',
                    'store_official_name' => $item['store_official_name'] ?? '',
                    'store_area_store_area_id' => $area?->store_area_id,
                    'postal_code' => $item['postal_code'] ?? '',
                    'prefecture_prefecture_id' => $prefecture?->prefecture_id,
                    'city_city_id' => $city?->city_id,
                    'address' => $item['address'] ?? '',
                    'latitude' => $item['latitude'] ?? null,
                    'longitude' => $item['longitude'] ?? null,
                    'phone_no' => $item['phone_no'] ?? '',
                    'store_hours' => $item['store_hours'] ?? '',
                    'store_delivery_price' => $item['store_delivery_price'] ?? 0,
                    'rental_delivery_day' => $item['rental_delivery_day'] ?? null,
                    'store_group_store_group_id' => $group?->store_group_id,
                    'note' => $item['note'] ?? '',
                    'del_flag' => Store::STATUS_ACTIVE,
                ];

                if ($storesByCd->has($storeCd)) {
                    $store = $storesByCd[$storeCd];
                    $store->fill($attributes);
                    $store->save();
                    $updatedCount++;
                } else {
                    $store = Store::create(array_merge($attributes, [
                        'store_cd' => $storeCd,
                    ]));
                    $storesByCd->put($storeCd, $store);
                    $insertedCount++;
                }

                $this->syncStoreMainCategoryBudgetFromImport($store, (int) ($item['monthly_price'] ?? 0));

                $tenantData = [];
                for ($i = 1; $i <= StoreTenantDefine::total_items; $i++) {
                    $k = "item_{$i}";
                    if (array_key_exists($k, $item)) {
                        $tenantData[$k] = $item[$k];
                    }
                }
                if (! empty($tenantData)) {
                    $store->tenantDefine()->updateOrCreate(['store_store_id' => $store->store_id], $tenantData);
                }
            }

            DB::commit();
            DB::afterCommit(fn () => StoreCache::bump());

            $this->addRecentActivity('店舗をインポートしました');

            return [
                'summary' => [
                    'total' => count($rows),
                    'inserted' => $insertedCount,
                    'updated' => $updatedCount,
                    'skipped' => 0,
                ],
                'skipped_details' => [],
            ];
        } catch (\Throwable $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Import store_main_category_prices from the "各店予算" Excel format.
     *
     * Expected header row example:
     * - 店舗コード
     * - カテゴリ3月 ... カテゴリ2月
     * - ラベル3月 ... ラベル2月  (e.g. 2026年3月)
     * - 予算3月 ... 予算2月
     *
     * Behavior:
     * - For each row (store_cd) and each month column group, UPSERT by
     *   (store_store_id, product_main_category_id, year_month) and overwrite price.
     * - Does NOT delete any existing rows not present in the file.
     */
    public function importStoreMainCategoryBudgetExcel(string $filePath): array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        $disk = DISK::BACKEND->value;
        $fullPath = Storage::disk($disk)->path($filePath);

        $reader = IOFactory::createReaderForFile($fullPath);
        $reader->setReadDataOnly(true);
        if (method_exists($reader, 'setReadEmptyCells')) {
            $reader->setReadEmptyCells(false);
        }

        $spreadsheet = $reader->load($fullPath);
        $sheet = $spreadsheet->getSheet(0);

        try {
            $highestRow = (int) $sheet->getHighestRow();
            $highestCol = (int) Coordinate::columnIndexFromString($sheet->getHighestColumn());
            if ($highestRow < 2) {
                throw new InvalidArgumentException('Excelにデータ行がありません。');
            }

            // --- header map (row 1) ---
            $header = [];
            for ($c = 1; $c <= $highestCol; $c++) {
                $name = trim((string) $sheet->getCell(Coordinate::stringFromColumnIndex($c).'1')->getValue());
                if ($name !== '') {
                    $header[$c] = $name;
                }
            }

            $storeCdCol = array_search('店舗コード', $header, true);
            if ($storeCdCol === false) {
                throw new InvalidArgumentException('ヘッダー「店舗コード」が見つかりません。');
            }

            // Group columns by month suffix, ex: "3月"
            $groups = []; // suffix => ['category_col'=>int, 'label_col'=>int, 'budget_col'=>int]
            foreach ($header as $c => $h) {
                if (preg_match('/^(カテゴリ|ラベル|予算)(.+)$/u', $h, $m)) {
                    $kind = $m[1];
                    $suffix = trim($m[2]);
                    $groups[$suffix] ??= ['category_col' => null, 'label_col' => null, 'budget_col' => null];
                    if ($kind === 'カテゴリ') {
                        $groups[$suffix]['category_col'] = (int) $c;
                    } elseif ($kind === 'ラベル') {
                        $groups[$suffix]['label_col'] = (int) $c;
                    } elseif ($kind === '予算') {
                        $groups[$suffix]['budget_col'] = (int) $c;
                    }
                }
            }

            // keep only complete triplets
            $groups = array_filter($groups, fn ($g) => $g['category_col'] && $g['label_col'] && $g['budget_col']);
            if (empty($groups)) {
                throw new InvalidArgumentException('「カテゴリ* / ラベル* / 予算*」の列が見つかりません。');
            }

            // Prefetch stores + categories for faster validation
            $allStoreCds = [];
            $allCategoryCodes = [];
            for ($r = 2; $r <= $highestRow; $r++) {
                $storeCd = trim((string) $sheet->getCell(Coordinate::stringFromColumnIndex((int) $storeCdCol).$r)->getValue());
                if ($storeCd === '') {
                    continue;
                }
                $allStoreCds[] = $storeCd;
                foreach ($groups as $g) {
                    $code = trim((string) $sheet->getCell(Coordinate::stringFromColumnIndex($g['category_col']).$r)->getValue());
                    if ($code !== '') {
                        $allCategoryCodes[] = $code;
                    }
                }
            }
            $allStoreCds = array_values(array_unique($allStoreCds));
            $allCategoryCodes = array_values(array_unique($allCategoryCodes));

            $storeMap = Store::active()
                ->whereIn('store_cd', $allStoreCds)
                ->get(['store_id', 'store_cd'])
                ->keyBy('store_cd');

            $catMap = ProductMainCategory::query()
                ->whereIn('code', $allCategoryCodes)
                ->get(['id', 'code'])
                ->keyBy('code');

            $errors = [];
            $upserts = [];
            $now = now();

            for ($r = 2; $r <= $highestRow; $r++) {
                $storeCd = trim((string) $sheet->getCell(Coordinate::stringFromColumnIndex((int) $storeCdCol).$r)->getValue());
                if ($storeCd === '') {
                    continue;
                }
                $store = $storeMap[$storeCd] ?? null;
                if (! $store) {
                    $errors[$r]['店舗コード'][] = "存在しない店舗コード: {$storeCd}";

                    continue;
                }

                foreach ($groups as $suffix => $g) {
                    $catCode = trim((string) $sheet->getCell(Coordinate::stringFromColumnIndex($g['category_col']).$r)->getValue());
                    $label = trim((string) $sheet->getCell(Coordinate::stringFromColumnIndex($g['label_col']).$r)->getValue());
                    $budgetRaw = trim((string) $sheet->getCell(Coordinate::stringFromColumnIndex($g['budget_col']).$r)->getValue());

                    if ($catCode === '' && $label === '' && $budgetRaw === '') {
                        continue;
                    }
                    if ($catCode === '') {
                        $errors[$r]["カテゴリ{$suffix}"][] = 'カテゴリが空です。';

                        continue;
                    }
                    $cat = $catMap[$catCode] ?? null;
                    if (! $cat) {
                        $errors[$r]["カテゴリ{$suffix}"][] = "存在しないカテゴリコード: {$catCode}";

                        continue;
                    }

                    $yearMonth = $this->normalizeJapaneseYearMonth($label);
                    if ($yearMonth === null) {
                        $errors[$r]["ラベル{$suffix}"][] = "ラベルをYYYY-MMに変換できません: {$label}";

                        continue;
                    }

                    $price = is_numeric($budgetRaw) ? (int) $budgetRaw : (int) preg_replace('/[^\d\-]/', '', $budgetRaw);
                    if ($price < 0) {
                        $price = 0;
                    }

                    $upserts[] = [
                        'store_store_id' => (int) $store->store_id,
                        'product_main_category_id' => (int) $cat->id,
                        'year_month' => $yearMonth,
                        'price' => $price,
                        'updated_at' => $now,
                        'created_at' => $now,
                    ];
                }
            }

            if (! empty($errors)) {
                throw ValidationException::withMessages($errors);
            }
            if (empty($upserts)) {
                throw new InvalidArgumentException('インポート可能なデータが見つかりませんでした。');
            }

            DB::beginTransaction();
            try {
                $chunkSize = 2000;
                foreach (array_chunk($upserts, $chunkSize) as $chunk) {
                    DB::table('store_main_category_prices')->upsert(
                        $chunk,
                        ['store_store_id', 'product_main_category_id', 'year_month'],
                        ['price', 'updated_at']
                    );
                }
                DB::commit();
                DB::afterCommit(fn () => StoreCache::bump());
            } catch (\Throwable $e) {
                DB::rollBack();
                throw $e;
            }

            $this->addRecentActivity('店舗×カテゴリ予算（Excel）をインポートしました');

            return [
                'summary' => [
                    'total_rows_in_file' => max(0, $highestRow - 1),
                    'upserted_rows' => count($upserts),
                ],
            ];
        } finally {
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);
        }
    }

    private function normalizeJapaneseYearMonth(string $label): ?string
    {
        $label = trim($label);
        if ($label === '') {
            return null;
        }

        // e.g. "2026年3月" -> "2026-03"
        if (preg_match('/^(\\d{4})\\s*年\\s*(\\d{1,2})\\s*月/u', $label, $m)) {
            $y = (int) $m[1];
            $mo = (int) $m[2];
            if ($mo >= 1 && $mo <= 12) {
                return sprintf('%04d-%02d', $y, $mo);
            }
        }

        // fallback: already "YYYY-MM"
        if (preg_match('/^(\\d{4})-(\\d{2})$/', $label, $m)) {
            $mo = (int) $m[2];
            if ($mo >= 1 && $mo <= 12) {
                return $label;
            }
        }

        return null;
    }

    /**
     * Export categories with parent/child names as CSV.
     */
    public function exportCsv(StoreInput $data): StreamedResponse
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $columnMapping = $this->getColumnMapping(StoreGroup::class);
        $csvHeaders = array_keys($columnMapping);

        $groups = StoreGroup::active()->get();

        $file_name = FilenameMap::StoreGroup->label();
        $headers = [
            // Tell the client this is Shift-JIS CSV
            'Content-Type' => 'text/csv; charset=Shift_JIS',
            // Keep RFC5987 (UTF-8) filename* for safe non-ASCII filenames
            'Content-Disposition' => 'attachment; filename*=UTF-8\'\''.rawurlencode($file_name),
            'Access-Control-Expose-Headers' => 'Content-Disposition',
            'Content-Transfer-Encoding' => 'binary',
        ];
        $this->addRecentActivity('店舗グループを書き出しました');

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
     * Export categories with parent/child names as CSV.
     */
    public function exportCsvStore(StoreInput $data): StreamedResponse
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $columnMapping = $this->getColumnMapping(Store::class);
        $csvHeaders = array_keys($columnMapping);

        $stores = Store::active()
            ->with([
                'prefecture' => function ($query) {
                    $query->select(['prefecture_id', 'prefecture_name']);
                },
                'city' => function ($query) {
                    $query->select(['city_id', 'city_name', 'prefecture_prefecture_id'])->with([
                        'prefecture' => function ($query) {
                            $query->select(['prefecture_id', 'prefecture_name']);
                        },
                    ]);
                },
                'storeArea' => function ($query) {
                    $query->select(['store_area_id', 'store_area_name']);
                },
                'tenantDefine' => function ($query) {
                    $query->select([
                        'store_client_define_id',
                        'store_store_id',
                        ...array_map(fn ($i) => "item_$i", range(1, StoreTenantDefine::total_items)),
                    ]);
                },
                'store_has_users' => function ($query) {
                    $query->select(['user_id', 'store_store_id']);
                },
                'posting_areas' => function ($query) {
                    $query->select(['store_store_id', 'store_posting_area_id', 'posting_area_posting_area_id'])->with([
                        'posting_area' => function ($query) {
                            $query
                                ->select([
                                    'posting_area_id',
                                    'city_city_id',
                                    'area_name',
                                    'household_count',
                                    'latitude',
                                    'longitude',
                                    'posting_unit_price',
                                ])
                                ->with([
                                    'city' => function ($query) {
                                        $query->select(['city_id', 'city_name', 'prefecture_prefecture_id'])->with([
                                            'prefecture' => function ($query) {
                                                $query->select(['prefecture_id', 'prefecture_name']);
                                            },
                                        ]);
                                    },
                                ]);
                        },
                    ]);
                },
                'approved_users' => function ($query) {
                    $query->select(['approval_user_id', 'user_id', 'store_store_id'])->with([
                        'user' => function ($query) {
                            $query->select(['id', 'login_id', 'email', 'user_name', 'note', 'del_flag']);
                        },
                    ]);
                },
                'group' => function ($query) {
                    $query->select(['store_group_id', 'group_name']);
                },
                'storeMainCategoryPrices' => function ($query) {
                    $query->select(['store_store_id', 'price', 'used_monthly_price']);
                },
            ])
            ->get();

        $file_name = FilenameMap::Store->label();
        $headers = [
            // Tell the client this is Shift-JIS CSV
            'Content-Type' => 'text/csv; charset=Shift_JIS',
            // Keep RFC5987 (UTF-8) filename* for safe non-ASCII filenames
            'Content-Disposition' => 'attachment; filename*=UTF-8\'\''.rawurlencode($file_name),
            'Access-Control-Expose-Headers' => 'Content-Disposition',
            'Content-Transfer-Encoding' => 'binary',
        ];
        $this->addRecentActivity('店舗を書き出しました');

        return Response::stream(
            function () use ($stores, $columnMapping, $csvHeaders) {
                $handle = fopen('php://output', 'w');
                // ヘッダー行
                fputcsv($handle, array_map(fn ($v) => mb_convert_encoding($v, 'SJIS-win', 'UTF-8'), $csvHeaders));

                foreach ($stores as $store) {
                    $row = [];

                    foreach ($csvHeaders as $header) {
                        $dbColumn = $columnMapping[$header] ?? '';

                        // リレーションを含むカラムを個別に処理
                        if (isset($store->tenantDefine) && Str::startsWith($dbColumn, 'item_')) {
                            $value = $store->tenantDefine->{$dbColumn} ?? '';
                        } else {
                            $value = match ($dbColumn) {
                                // ストア自身の属性
                                'store_cd',
                                'store_name',
                                'store_official_name',
                                'postal_code',
                                'address',
                                'latitude',
                                'longitude',
                                'phone_no',
                                'store_hours',
                                'note',
                                'store_delivery_price' => $store->{$dbColumn} ?? '',
                                'monthly_price' => $store->storeMainCategoryPrices?->sum('price') ?? '',
                                'used_monthly_price' => $store->storeMainCategoryPrices?->sum('used_monthly_price') ?? '',
                                // Prefecture（都道府県）
                                'prefecture_name' => $store->prefecture->prefecture_name ?? '',
                                // City（市区町村）
                                'city_name' => $store->city->city_name ?? '',
                                // StoreArea（エリア）
                                'store_area_name' => $store->storeArea->store_area_name ?? '',
                                // Group（グループ名）
                                'group_name' => $store->group->group_name ?? '',
                                // Approved Users（承認ユーザーのログインIDをカンマ区切りで）
                                'approved_users' => $store->approved_users->pluck('user.login_id')->filter()->implode(','),
                                // 納品曜日（配列になっているためカンマ区切りに変換）
                                'rental_delivery_day' => is_array($store->rental_delivery_day)
                                    ? implode(',', $store->rental_delivery_day)
                                    : ($store->rental_delivery_day ?? ''),
                                // tenantDefine の複数アイテムをカンマ区切りで
                                default => $store->{$dbColumn} ?? '',
                            };
                        }

                        $row[] = $value;
                    }

                    fputcsv($handle, array_map(fn ($v) => mb_convert_encoding($v, 'SJIS-win', 'UTF-8'), $row));
                }

                fclose($handle);
            },
            200,
            $headers,
        );
    }

    /**
     * Apply CSV「各店予算」monthly_price to store_main_category_prices for the current 計上月 (YYYY-MM).
     * Preserves used_monthly_price on existing rows.
     */
    private function syncStoreMainCategoryBudgetFromImport(Store $store, int $budget): void
    {
        $yearMonth = now()->format('Y-m');
        $mainCategoryIds = ProductMainCategory::orderBy('id')->pluck('id');
        foreach ($mainCategoryIds as $mainCatId) {
            $row = StoreMainCategoryPrice::firstOrNew([
                'store_store_id' => $store->store_id,
                'product_main_category_id' => $mainCatId,
                'year_month' => $yearMonth,
            ]);
            $row->price = $budget;
            if (! $row->exists) {
                $row->used_monthly_price = 0;
            }
            $row->save();
        }
    }
}
