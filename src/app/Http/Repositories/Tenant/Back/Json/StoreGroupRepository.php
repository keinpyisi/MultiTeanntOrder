<?php

namespace App\Http\Repositories\Tenant\Back\Json;

use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\StoreInput;
use App\Http\Traits\TracksActivityTrait;
use App\Models\Tenant\Back\StoreGroup;
use App\Support\PerformanceProfiler;
use App\Support\StoreCache;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class StoreGroupRepository
{
    use TracksActivityTrait;

    /**
     * List store groups.
     *
     * @return LengthAwarePaginator|Exception
     */
    public function index(StoreInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $keyword = trim((string) ($inputs->keyword ?? ''));
            $sortField = $inputs->sort_by ?? 'store_group_id';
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
                'tenant:%s:group:index:q:%s:sort:%s:%s:page:%d:pp:%s',
                current_tenant(),
                $keyword !== '' ? md5($keyword) : 'none',
                $sortField,
                $sortOrder,
                $page,
                $perPage === 'all' ? 'all' : (string) $perPage,
            );

            return StoreCache::remember($tail, function () use ($keyword, $sortField, $sortOrder, $perPage) {
                $q = StoreGroup::active()->with([
                    'stores' => function ($query) {
                        $query->select(['store_id', 'store_group_store_group_id']);
                    },
                ])->select([
                    'store_group_id',
                    'group_name',
                    'pricing_rules',
                    'note',
                    'del_flag',
                    'created_at',
                    'updated_at',
                ]);

                if ($keyword !== '') {
                    $q->where(function ($qq) use ($keyword) {
                        $qq->where('group_name', 'LIKE', "%{$keyword}%");
                    });
                }

                $allowed = ['store_group_id', 'group_name', 'created_at', 'updated_at'];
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
     * Display the specified store group with detailed relations.
     *
     * @return StoreGroup|Exception
     */
    public function show(StoreInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $tail = sprintf('tenant:%s:group:show:%s', current_tenant(), $id);

            return StoreCache::remember($tail, function () use ($id) {
                return StoreGroup::findOrFail($id);
            });
        } catch (Exception $ex) {
            return $ex;
        }
    }

    public function store(StoreInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $group = new StoreGroup;
            $group->group_name = $inputs->group_name;
            if (property_exists($inputs, 'pricing_rules') && is_array($inputs->pricing_rules)) {
                $group->pricing_rules = $inputs->pricing_rules;
            }
            $group->note = $inputs->note;
            $group->del_flag = StoreGroup::STATUS_ACTIVE;
            $group->save();
            DB::afterCommit(fn () => StoreCache::bump());
            DB::commit();

            $this->addRecentActivity('店舗グループを作成しました', [], null, $group);

            return ['store_group_id' => $group->store_group_id];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    public function update(StoreInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $group = StoreGroup::findOrFail($id);
            if (! empty($inputs->group_name)) {
                $group->group_name = $inputs->group_name;
            }
            if (property_exists($inputs, 'pricing_rules')) {
                $group->pricing_rules = is_array($inputs->pricing_rules) ? $inputs->pricing_rules : null;
            }
            if (property_exists($inputs, 'note')) {
                $group->note = $inputs->note;
            }
            $group->del_flag = StoreGroup::STATUS_ACTIVE;
            $group->save();
            DB::afterCommit(fn () => StoreCache::bump());
            DB::commit();

            $this->addRecentActivity('店舗グループを更新しました', [], null, $group);

            return ['store_group_id' => $id];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    public function destroy(StoreInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $group = StoreGroup::findOrFail($id);
            $group->del_flag = StoreGroup::STATUS_DELETED;
            $group->save();
            DB::afterCommit(fn () => StoreCache::bump());
            DB::commit();

            $this->addRecentActivity('店舗グループを削除しました', [], null, $group);

            return ['store_group_id' => $id];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Bulk import store groups.
     *
     * @param  array  $inputs  Array of StoreInput objects
     * @return array|Exception
     */
    public function bulk_import(array $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            $new = [];
            $updated = [];

            $all_names = array_map(fn ($i) => $i->group_name, $inputs);
            $existing = StoreGroup::whereIn('group_name', $all_names)->get()->keyBy('group_name');

            foreach ($inputs as $in) {
                $exist = $existing[$in->group_name] ?? null;
                if ($exist) {
                    $exist->note = $in->note;
                    $exist->updated_at = now();
                    $exist->del_flag = StoreGroup::STATUS_ACTIVE;
                    $exist->save();
                    $updated[] = $in->group_name;
                } else {
                    $new[] = [
                        'group_name' => $in->group_name,
                        'note' => $in->note,
                        'created_at' => now(),
                        'updated_at' => now(),
                        'del_flag' => StoreGroup::STATUS_ACTIVE,
                    ];
                }
            }

            if (! empty($new)) {
                StoreGroup::insert($new);
            }

            DB::afterCommit(fn () => StoreCache::bump());
            DB::commit();

            $this->addRecentActivity('店舗グループをインポートしました', [
                'updated' => count($updated),
                'new' => count($new),
            ]);

            return [
                'updated' => count($updated),
                'new' => count($new),
            ];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }
}
