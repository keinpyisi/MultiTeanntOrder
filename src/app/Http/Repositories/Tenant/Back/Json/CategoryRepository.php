<?php

namespace App\Http\Repositories\Tenant\Back\Json;

use App\Enums\CategoryType;
use App\Enums\DISK;
use App\Enums\FilenameMap;
use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\CategoryInput;
use App\Http\Traits\TracksActivityTrait;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\Category;
use App\Models\Tenant\Back\CategoryRelations;
use App\Models\Tenant\Back\ProductMainCategory;
use App\Support\CategoryCache;
use App\Support\PerformanceProfiler;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CategoryRepository
{
    use TracksActivityTrait;
    use UtalityTraits;

    /**
     * Retrieve a paginated listing of categories with optional search and sort.
     *
     * @return LengthAwarePaginator|Exception
     */
    public function index(CategoryInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            // Build a stable cache key per filter set (keyword, sort, page, etc.)
            $keyword = trim((string) ($inputs->keyword ?? ''));
            $onlyAlone = (bool) ($inputs->only_standalone ?? false);
            $sortField = $inputs->sort_by ?? 'category_id';
            $sortOrder = strtolower($inputs->sort_order ?? 'asc');
            $sortOrder = $sortOrder === 'desc' ? 'desc' : 'asc';
            $page = (int) ($inputs->page ?? 1);
            $perPageRaw = $inputs->per_page ?? null;
            $product_main_category_id = $inputs->product_main_category_id;

            $defaultPerPage = TenantContext::get(TenantContextKey::SETTINGS->value)['per_page'] ?? 10;
            $perPageRaw = $inputs->per_page ?? $defaultPerPage;
            if (is_string($perPageRaw) && strtolower($perPageRaw) === 'all') {
                $perPage = null;
            } elseif (is_numeric($perPageRaw) && (int) $perPageRaw > 0) {
                $perPage = (int) $perPageRaw;
            } else {
                $perPage = null;
            }
            $perPage = filter_var($perPageRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
            // visibility_flag: default visible-only when not provided

            $visibilityFlag = $inputs->visibility_flag;
            // Compact & hash key tail (so long query strings don't exceed cache key length)
            $tenant = current_tenant() ?? 'default';

            $keyTail = sprintf(
                'tenant:%s:index:q:%s:alone:%d:sort:%s:%s:page:%d:pp:%d:pmci:%d:vis:%s',
                $tenant,
                $keyword !== '' ? md5($keyword) : 'none',
                $onlyAlone ? 1 : 0,
                $sortField,
                $sortOrder,
                $page,
                (int) $perPage,
                (int) ($product_main_category_id ?? 0),
                $visibilityFlag === null ? 'all' : ($visibilityFlag ? '1' : '0'),
            );

            // Use versioned tenant cache (auto-invalidates on any model write)
            return CategoryCache::remember($keyTail, function () use (
                $keyword,
                $onlyAlone,
                $sortField,
                $sortOrder,
                $perPage,
                $product_main_category_id,
                $visibilityFlag,
            ) {
                $query = Category::active()
                    ->with([
                        'relations.parent' => fn ($q) => $q->select(['category_id', 'category_name', 'category_cd', 'visibility']),
                        'relations.child' => fn ($q) => $q->select(['category_id', 'category_name', 'category_cd', 'visibility']),
                        'mainCategory',
                    ])
                    ->select([
                        'category_id',
                        'category_name',
                        'category_type',
                        'category_cd',
                        'created_at',
                        'updated_at',
                        'note',
                        'product_main_category_id',
                        'visibility',
                        'display_order',
                    ]);

                // ---- Search ----
                if ($keyword !== '') {
                    $query->where(function ($q) use ($keyword) {
                        $q->where('category_name', 'LIKE', "%{$keyword}%")->orWhere('category_cd', 'LIKE', "%{$keyword}%");
                    });
                }
                if ($product_main_category_id) {
                    $query->where('product_main_category_id', '=', $product_main_category_id);
                }

                // ---- Standalone (no parent/child) ----
                if ($onlyAlone) {
                    $query->whereDoesntHave('relations.parent')->whereDoesntHave('relations.child');
                }

                // ---- Sorting ----
                $allowedSortFields = ['category_id', 'category_cd', 'created_at', 'updated_at'];
                if (in_array($sortField, $allowedSortFields, true)) {
                    if ($sortField === 'category_cd') {
                        $query->orderByRaw("
            CASE WHEN category_cd ~ '^[0-9]+$' THEN 0 ELSE 1 END ASC,
            CASE WHEN category_cd ~ '^[0-9]+$' THEN (category_cd)::int END {$sortOrder},
            CASE WHEN category_cd ~ '^[0-9]+$' THEN NULL ELSE category_cd END {$sortOrder}
          ");
                    } else {
                        $query->orderBy($sortField, $sortOrder);
                    }
                }
                if (! empty($visibilityFlag)) {
                    if ($visibilityFlag == true) {
                        $query->where('visibility', '=', true);
                    } elseif ($visibilityFlag == false) {
                        $query->where('visibility', '=', false);
                    }
                }
                // ---- Pagination ----
                if ($perPage) {
                    $results = $query->paginate($perPage);

                    // Cast category_cd to int when purely numeric
                    $results->getCollection()->transform(function ($item) {
                        if (is_numeric($item->category_cd)) {
                            $item->category_cd = (int) $item->category_cd;
                        }

                        return $item;
                    });
                } else {
                    $results = $query->get()->map(function ($item) {
                        if (is_numeric($item->category_cd)) {
                            $item->category_cd = (int) $item->category_cd;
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
     * Merge cat_id => template_index assignments into category_layout.json.
     * - Keeps unrelated rows untouched.
     * - Overwrites only the same category_id.
     */
    private function mergeTemplateAssignments(string $tenant_name, array $catIdToTplIdx): array
    {
        $tenantSettingPath = $tenant_name.'/settings/order';

        // Load templates (numerically indexed) and current file
        $settingPath = $tenant_name.'/settings';
        $templates = $this->getJson('templates.json', $settingPath, DISK::SETTING->value) ?? [];
        $templates = array_values($templates);

        // Validate template indices up front
        foreach ($catIdToTplIdx as $tplIdx) {
            if (! array_key_exists((int) $tplIdx, $templates)) {
                throw new Exception('雛形を登録してください。 (template index: '.$tplIdx.')');
            }
        }

        $current = $this->getJson('category_layout.json', $tenantSettingPath, DISK::SETTING->value) ?? [];

        // index existing by category_id
        $existingById = [];
        foreach ($current as $row) {
            if (isset($row['category_id'])) {
                $existingById[(int) $row['category_id']] = $row;
            }
        }

        // fetch category_type for all ids once
        $catIds = array_map('intval', array_keys($catIdToTplIdx));
        $cats = empty($catIds)
          ? collect()
          : Category::query()
              ->whereIn('category_id', $catIds)
              ->get(['category_id', 'category_type'])
              ->keyBy('category_id');

        // build/overwrite rows
        foreach ($catIdToTplIdx as $cid => $tplIdx) {
            $tpl = $templates[(int) $tplIdx] ?? [];
            $catType = optional($cats->get((int) $cid))->category_type;

            $existingById[(int) $cid] = [
                'category_id' => (int) $cid,
                'list_layout' => ['layout' => $tpl['list_layout'] ?? null],
                'grid_layout' => ['layout' => $tpl['grid_layout'] ?? null],
                'detail_layout' => ['layout' => $tpl['detail_layout'] ?? null],
                'cart_detail_layout' => ['layout' => $tpl['cart_detail_layout'] ?? null],
                'category_type' => $catType,
                'cart_modal_layout' => ['layout' => $tpl['cart_modal_layout'] ?? null],
                // (Optional) keep template_index for easier reverse-lookup later:
                'template_index' => (int) $tplIdx,
            ];
        }

        ksort($existingById, SORT_NUMERIC);
        $final = array_values($existingById);

        $this->saveJson('category_layout.json', $final, $tenantSettingPath, DISK::SETTING->value);

        return $final;
    }

    /**
     * Try to detect which template index a layout row matches.
     * Returns int|null.
     */
    private function detectTemplateIndexForRow(array $row, array $templates): ?int
    {
        // fast path if template_index already stored
        if (isset($row['template_index']) && $row['template_index'] !== '') {
            return (int) $row['template_index'];
        }

        $want = [
            'list_layout' => $row['list_layout']['layout'] ?? null,
            'grid_layout' => $row['grid_layout']['layout'] ?? null,
            'detail_layout' => $row['detail_layout']['layout'] ?? null,
            'cart_detail_layout' => $row['cart_detail_layout']['layout'] ?? null,
            'cart_modal_layout' => $row['cart_modal_layout']['layout'] ?? null,
        ];

        foreach (array_values($templates) as $idx => $tpl) {
            if (
                ($tpl['list_layout'] ?? null) === $want['list_layout'] &&
                ($tpl['grid_layout'] ?? null) === $want['grid_layout'] &&
                ($tpl['detail_layout'] ?? null) === $want['detail_layout'] &&
                ($tpl['cart_detail_layout'] ?? null) === $want['cart_detail_layout'] &&
                ($tpl['cart_modal_layout'] ?? null) === $want['cart_modal_layout']
            ) {
                return (int) $idx;
            }
        }

        return null;
    }

    /**
     * Create a new category with optional relationship.
     *
     * @return array|Exception
     */
    public function store(CategoryInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $tenant_name = current_tenant();
        $inheritedVisibility = null;
        try {
            DB::beginTransaction();

            $parent_cat_id = $inputs->parent_cat_id; // int|null
            $child_cat_id = $inputs->child_cat_id; // int|null

            // ★ NEW: requested main category from input (when no parent)
            $requestedMainId = $inputs->product_main_category_id ?? null; // int|null

            // If parent provided, fetch and inherit its type & main category
            $inheritedType = null;
            $inheritedMainId = null; // ★ NEW

            if (! empty($parent_cat_id)) {
                /** @var Category|null $parent */
                $parent = Category::query()
                    ->where('category_id', $parent_cat_id)
                    ->where('del_flag', Category::STATUS_ACTIVE)
                    ->first();

                if (! $parent) {
                    throw new Exception('親カテゴリが見つかりません。');
                }

                $inheritedType = $parent->category_type;
                $inheritedMainId = $parent->product_main_category_id; // ★ 親から main category を継承
                $inheritedVisibility = $parent->visibility ?? true;
            }

            // Create category
            $category = new Category;
            $category->category_cd = $inputs->category_cd;
            $category->category_name = $inputs->category_name;
            $category->visibility = $inheritedVisibility ?? $this->normalizeVisibility($inputs->visibility_flag ?? null);

            // type: 親がいれば親優先、なければリクエストから
            $category->category_type = $inheritedType ?? $this->normalizeCategoryType($inputs->category_type ?? null);

            // ★ main category: 親がいれば親優先、なければリクエストから
            if ($inheritedMainId !== null) {
                $category->product_main_category_id = $inheritedMainId;
            } else {
                // 親がない場合のみ、リクエストの値を使う（nullable OK）
                $category->product_main_category_id = $requestedMainId;
            }

            if (! empty($inputs->note)) {
                $category->note = $inputs->note;
            }

            // display_order (default 0 if null)
            $category->display_order = $inputs->display_order ?? 0;

            $category->del_flag = Category::STATUS_ACTIVE;
            $category->save();

            // Sanity: no self link
            if ($parent_cat_id == $category->category_id || $child_cat_id == $category->category_id) {
                throw new Exception('親カテゴリや同じにできません。');
            }

            // Create relation if needed
            if ($parent_cat_id || $child_cat_id) {
                $relation = new CategoryRelations;
                $relation->category_id = $category->category_id;
                $relation->parent_category_id = $parent_cat_id; // nullable
                $relation->child_category_id = $child_cat_id; // nullable
                $relation->del_flag = false;
                $relation->save();
            }

            DB::commit();

            // ---------- Template inheritance on create ----------
            if (! empty($parent_cat_id)) {
                $tenantSettingPath = $tenant_name.'/settings/order';
                $settingPath = $tenant_name.'/settings';

                $current = $this->getJson('category_layout.json', $tenantSettingPath, DISK::SETTING->value) ?? [];
                $templates = $this->getJson('templates.json', $settingPath, DISK::SETTING->value) ?? [];
                $templates = array_values($templates);

                // index current by id
                $byId = [];
                foreach ($current as $row) {
                    if (isset($row['category_id'])) {
                        $byId[(int) $row['category_id']] = $row;
                    }
                }

                // inherit parent's template if parent has a row
                $parentRow = $byId[(int) $parent_cat_id] ?? null;
                if ($parentRow) {
                    $tplIdx = $this->detectTemplateIndexForRow($parentRow, $templates);
                    if ($tplIdx !== null) {
                        // merge only this new category’s assignment
                        $this->mergeTemplateAssignments($tenant_name, [
                            (int) $category->category_id => (int) $tplIdx,
                        ]);
                    }
                }
            }

            $this->addRecentActivity('カテゴリーを作成しました', [], null, $category);

            // Clear tenant cache
            // Artisan::call('tenants:clear-cache', ['--tenant' => $tenant_name]);
            return [
                'category_id' => (int) $category->category_id,
                'category_type' => $category->category_type,
            ];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Retrieve a specific category by ID.
     *
     * @return Category|Exception
     */
    public function show(CategoryInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            // Build a compact, tenant-aware cache tail
            $tenant = current_tenant() ?? 'default';
            $tail = sprintf('tenant:%s:show:%s', $tenant, $id);

            /** @var Category $category */
            $category = CategoryCache::remember($tail, function () use ($id) {
                return Category::with([
                    'relations.parent' => fn ($q) => $q->select(['category_id', 'category_name', 'category_cd', 'visibility']),
                    'relations.child' => fn ($q) => $q->select(['category_id', 'category_name', 'category_cd', 'visibility']),
                    'mainCategory',
                ])
                    ->select([
                        'category_id',
                        'category_type',
                        'category_name',
                        'category_cd',
                        'created_at',
                        'updated_at',
                        'note',
                        'product_main_category_id',
                        'visibility',
                        'display_order',
                    ])
                    ->findOrFail($id);
            });

            return $category;
        } catch (Exception $ex) {
            return $ex;
        }
    }

    public function update(CategoryInput $inputs, $tenant_name, $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $tenant_name = current_tenant();

        try {
            DB::beginTransaction();

            /** @var Category $category */
            $category = Category::findOrFail($id);

            // inputs
            $parent_cat_id = $inputs->parent_cat_id; // int|null
            $child_cat_id = $inputs->child_cat_id; // int|null
            $requestedType = $this->normalizeCategoryType($inputs->category_type ?? null);

            // ★ NEW: requested main category ID from request
            $requestedMainId = $inputs->product_main_category_id ?? null; // int|null
            // $oldVisibility = (string) ($category->visibility ?? true);
            // request explicitly has visibility?

            $requestedVisibility = $this->normalizeVisibility($inputs->visibility_flag ?? null);
            // disallow self refs
            if ($parent_cat_id == $category->category_id || $child_cat_id == $category->category_id) {
                throw new Exception('親カテゴリや同じにできません。');
            }

            // basic fields
            if (! is_null($inputs->category_name) && $inputs->category_name !== '') {
                $category->category_name = $inputs->category_name;
            }
            if (! is_null($inputs->category_cd) && $inputs->category_cd !== '') {
                $category->category_cd = $inputs->category_cd;
            }
            if (! is_null($inputs->note) && $inputs->note !== '') {
                $category->note = $inputs->note;
            }
            if (! is_null($inputs->display_order)) {
                $category->display_order = (int) $inputs->display_order;
            }

            // ---------------------------------------------------------------------
            // type & main-category resolution (parent wins if set)
            // ---------------------------------------------------------------------
            $effectiveMainId = $category->product_main_category_id; // default: current value
            $effectiveVisibility = $requestedVisibility;
            if (! empty($parent_cat_id)) {
                // 親カテゴリが指定されている場合：親の設定を継承
                $parent = Category::query()
                    ->where('category_id', $parent_cat_id)
                    ->where('del_flag', Category::STATUS_ACTIVE)
                    ->first();

                if (! $parent) {
                    throw new Exception('親カテゴリが見つかりません。');
                }

                // type は親優先
                $category->category_type = $parent->category_type;

                // ★ MAIN: product_main_category_id も親の値を継承
                $category->product_main_category_id = $parent->product_main_category_id;
                $effectiveMainId = $parent->product_main_category_id;
                $effectiveVisibility = (bool) ($parent->visibility ?? true);
            } else {
                // 親なし → 自分の type / main category をリクエストから反映
                $category->category_type = $requestedType;

                // ★ 親がいないときだけ、リクエストから main category を使う
                if (! is_null($requestedMainId) && $requestedMainId !== '') {
                    $category->product_main_category_id = $requestedMainId;
                    $effectiveMainId = $requestedMainId;
                }
            }
            $category->visibility = $effectiveVisibility;
            $category->del_flag = Category::STATUS_ACTIVE;
            $category->save();

            // ---------------------------------------------------------------------
            // upsert/delete relation
            // ---------------------------------------------------------------------
            if ($parent_cat_id || $child_cat_id) {
                $relation = CategoryRelations::firstOrNew(['category_id' => $category->category_id]);
                $relation->parent_category_id = $parent_cat_id;
                $relation->child_category_id = $child_cat_id;
                $relation->del_flag = false;
                $relation->save();
            } else {
                CategoryRelations::where('category_id', $category->category_id)->delete();
            }

            // ---------------------------------------------------------------------
            // cascade type (& main category) to descendants
            // ---------------------------------------------------------------------
            $effectiveType = $category->category_type;
            $descendantIds = $this->getDescendantIdsBFS((int) $category->category_id);

            if (! empty($descendantIds)) {
                // ★ type に加えて、main category も一括更新（親がいる場合など）
                $updatePayload = [
                    'category_type' => $effectiveType,
                ];

                // 「親を変えたので、配下も同じ main category に揃えたい」という前提の場合
                // effectiveMainId が null のままでよければ、条件付きで追加
                if ($effectiveMainId !== null) {
                    $updatePayload['product_main_category_id'] = $effectiveMainId;
                }
                // ✅ include visibility cascade in the SAME update to descendants
                // (avoids two update queries)
                $updatePayload['visibility'] = $effectiveVisibility;
                Category::whereIn('category_id', $descendantIds)->update($updatePayload);
            }

            DB::commit();

            // ---------- Template inheritance/cascade on update ----------
            $tenantSettingPath = $tenant_name.'/settings/order';
            $settingPath = $tenant_name.'/settings';

            $current = $this->getJson('category_layout.json', $tenantSettingPath, DISK::SETTING->value) ?? [];
            $templates = $this->getJson('templates.json', $settingPath, DISK::SETTING->value) ?? [];
            $templates = array_values($templates);

            // index existing by id
            $byId = [];
            foreach ($current as $row) {
                if (isset($row['category_id'])) {
                    $byId[(int) $row['category_id']] = $row;
                }
            }

            $assignments = []; // cat_id => template_index

            // 1) Ensure THIS category has a template (inherit from parent if missing)
            if (! array_key_exists((int) $category->category_id, $byId) && ! empty($parent_cat_id)) {
                $parentRow = $byId[(int) $parent_cat_id] ?? null;
                if ($parentRow) {
                    $tplIdx = $this->detectTemplateIndexForRow($parentRow, $templates);
                    if ($tplIdx !== null) {
                        $assignments[(int) $category->category_id] = (int) $tplIdx;

                        // patch local index so step 2 can cascade from this cat
                        $byId[(int) $category->category_id] = ['template_index' => $tplIdx] + $parentRow;
                    }
                }
            }

            // 2) Cascade THIS category’s template to descendants that have no explicit row
            $thisRow = $byId[(int) $category->category_id] ?? null;
            $thisTplIdx = $thisRow ? $this->detectTemplateIndexForRow($thisRow, $templates) : null;

            if ($thisTplIdx !== null && ! empty($descendantIds)) {
                foreach ($descendantIds as $did) {
                    $did = (int) $did;
                    if (! array_key_exists($did, $byId)) {
                        // descendant has no explicit template → inherit
                        $assignments[$did] = (int) $thisTplIdx;
                    }
                }
            }

            if (! empty($assignments)) {
                $this->mergeTemplateAssignments($tenant_name, $assignments);
            }

            $this->addRecentActivity('カテゴリーを更新しました', [], null, $category);

            // Clear tenant cache
            // Artisan::call('tenants:clear-cache', ['--tenant' => $tenant_name]);
            return [
                'category_id' => (int) $category->category_id,
                'category_type' => $category->category_type,
            ];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Collect all descendant category IDs (children, grandchildren, ...) for a root category.
     * Traverses adjacency: parent_category_id -> category_id (we ignore child_category_id).
     * - Excludes the root ID from the returned list.
     * - Cycle-safe via visited set.
     * - Tenant-aware + versioned cache key so observers can invalidate globally.
     */
    private function getDescendantIdsBFS(int $rootCategoryId): array
    {
        // Tenant-scoped tail; CategoryCache::remember will also prefix with its own version
        $tenant = current_tenant() ?? 'default';
        $tail = sprintf('tenant:%s:descendants:root:%d', $tenant, $rootCategoryId);

        return CategoryCache::remember($tail, function () use ($rootCategoryId) {
            // Use an associative array for O(1) membership checks
            $visited = []; // childId => true
            $queue = [$rootCategoryId];

            while (! empty($queue)) {
                $current = array_shift($queue);

                // All active children where $current is the parent
                $children = CategoryRelations::query()
                    ->active()
                    ->where('parent_category_id', $current)
                    ->pluck('category_id') // child node is "category_id"
                    ->map(static fn ($id) => (int) $id)
                    ->all();

                foreach ($children as $childId) {
                    if ($childId === $rootCategoryId) {
                        // avoid adding root in case of bad data linking back
                        continue;
                    }
                    if (! isset($visited[$childId])) {
                        $visited[$childId] = true;
                        $queue[] = $childId;
                    }
                }
            }

            // Exclude root; return stable int[] in insertion order
            return array_map('intval', array_keys($visited));
        });
    }

    /**
     * Soft delete a category by setting its delete flag.
     *
     * @return array|Exception
     */
    public function destroy(CategoryInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            /** @var Category $category */
            $category = Category::findOrFail($id);

            // Soft delete (keep row; mark inactive)
            $category->del_flag = Category::STATUS_DELETED;
            $category->save();

            DB::commit();

            // Recent activity (optional)
            $this->addRecentActivity('カテゴリーを削除しました', [], null, $category);

            // NOTE:
            //  - Model observers on Category / CategoryRelations should call CategoryCache::bump()
            //    so versioned cache keys invalidate automatically on next read.
            //  - If you want to also hard-delete relations, do it here before commit
            //    (see commented block below).
            // If you decide to clear relations on destroy (optional):
            // CategoryRelations::where('category_id', $category->category_id)->delete();

            return ['category_id' => (int) $category->category_id];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    public function bulk_import(array $data, bool $preview = false)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $now = now();
            $get = static fn ($r, $k) => is_array($r) ? $r[$k] ?? null : $r->$k ?? null;

            // ────────────────────────────────────────────────────────────────────────
            // 0) Collect unique codes / names / main category names once
            // ────────────────────────────────────────────────────────────────────────
            $allCodes = [];
            $allNames = [];
            $allMainNames = [];

            foreach ($data as $row) {
                $cd = trim((string) $get($row, 'category_cd'));
                $nm = trim((string) $get($row, 'category_name'));
                $p = trim((string) $get($row, 'parent_category_name'));
                $c = trim((string) $get($row, 'child_category_name'));
                $m = trim((string) $get($row, 'main_category_name'));

                if ($cd !== '') {
                    $allCodes[] = $cd;
                }
                if ($nm !== '') {
                    $allNames[] = $nm;
                }
                if ($p !== '') {
                    $allNames[] = $p;
                }
                if ($c !== '') {
                    $allNames[] = $c;
                }
                if ($m !== '') {
                    $allMainNames[] = $m;
                }
            }

            $allCodes = array_values(array_unique($allCodes));
            $allNames = array_values(array_unique($allNames));
            $allMainNames = array_values(array_unique($allMainNames));

            // NOTE: Direct DB reads (not cached) because we will mutate inside same request/tx
            /** @var Collection $byCd */
            $byCd = Category::when($allCodes, fn ($q) => $q->whereIn('category_cd', $allCodes))->get()->keyBy('category_cd');

            /** @var Collection $byName */
            $byName = Category::when($allNames, fn ($q) => $q->whereIn('category_name', $allNames))
                ->get()
                ->keyBy('category_name');

            /** @var Collection $mainByName */
            $mainByName = ProductMainCategory::when($allMainNames, fn ($q) => $q->whereIn('name', $allMainNames))
                ->get()
                ->keyBy('name');
            // Counters
            $inserted = 0;
            $overwrote = 0;
            $updated = 0; // kept for compatibility
            $relationsCreated = 0;
            $typesAssigned = 0;

            $skipped = [];
            $overwriteDetails = [];

            // Helper: track which codes already exist initially
            $existNow = array_fill_keys($byCd->keys()->all(), true);

            if (! $preview) {
                DB::beginTransaction();
            }

            // ────────────────────────────────────────────────────────────────────────
            // Phase A: Upsert categories by code (insert or overwrite)
            // ────────────────────────────────────────────────────────────────────────
            foreach ($data as $row) {
                $cd = trim((string) $get($row, 'category_cd'));
                $name = trim((string) $get($row, 'category_name'));
                $note = trim((string) $get($row, 'note'));

                // ✅ main category name from CSV
                $mainName = trim((string) $get($row, 'main_category_name'));

                if ($cd === '' || $name === '') {
                    $skipped[] = [
                        'category_cd' => $cd,
                        'category_name' => $name,
                        'reason' => 'カテゴリーコード/カテゴリー名が空のためスキップ',
                    ];

                    continue;
                }

                if ($mainName === '') {
                    $skipped[] = [
                        'category_cd' => $cd,
                        'category_name' => $name,
                        'reason' => 'メインカテゴリーが空のためスキップ',
                    ];

                    continue;
                }

                $main = $mainByName[$mainName] ?? null;
                if (! $main) {
                    $skipped[] = [
                        'category_cd' => $cd,
                        'category_name' => $name,
                        'reason' => "メインカテゴリーが存在しません: {$mainName}",
                    ];

                    continue;
                }

                $mainId = (int) $main->getKey();
                $incomingType = $this->normalizeCategoryType($get($row, 'category_type'));
                $existing = $byCd[$cd] ?? null;

                $canOverwrite = $existing && ! $existing->del_flag;
                if (isset($canOverwrite) && isset($byCd[$cd])) {
                    // ─── Overwrite existing active record ───
                    $overwrote++;
                    $overwriteDetails[] = ['category_cd' => $cd, 'category_name' => $name];

                    /** @var Category $cat */
                    $cat = $byCd[$cd];
                    $oldName = (string) $cat->category_name;

                    if (! $preview) {
                        $cat->category_name = $name;
                        $cat->product_main_category_id = $mainId; // ✅ set FK
                        if ($incomingType) {
                            $cat->category_type = $incomingType;
                        }
                        $cat->note = $note;
                        $cat->updated_at = $now;
                        $cat->save();
                    } else {
                        // Simulate changes in-memory for Phase B
                        $cat->category_name = $name;
                        $cat->product_main_category_id = $mainId; // ✅ set FK
                        if ($incomingType) {
                            $cat->category_type = $incomingType;
                        }
                        $cat->note = $note;
                    }

                    // ✅ keep byName coherent (remove old key if changed)
                    if ($oldName !== '' && $oldName !== $name && isset($byName[$oldName])) {
                        unset($byName[$oldName]);
                    }
                    $byName[$name] = $cat;
                } else {
                    // Insert new
                    $inserted++;
                    $existNow[$cd] = true;

                    if (! $preview) {
                        $cat = Category::create([
                            'category_cd' => $cd,
                            'category_name' => $name,
                            'product_main_category_id' => $mainId, // ✅ set FK
                            'created_at' => $now,
                            'updated_at' => $now,
                            'note' => $note,
                        ]);

                        if ($incomingType) {
                            $cat->category_type = $incomingType;
                            $cat->updated_at = $now;
                            $cat->save();
                            $typesAssigned++;
                        }
                    } else {
                        // Simulate a new model (negative id as a temp marker)
                        $cat = new Category;
                        $cat->category_id = -count($byCd) - 1;
                        $cat->category_cd = $cd;
                        $cat->category_name = $name;
                        $cat->product_main_category_id = $mainId; // ✅ set FK
                        $cat->created_at = $now;
                        $cat->updated_at = $now;
                        $cat->note = $note;
                        if ($incomingType) {
                            $cat->category_type = $incomingType;
                            $typesAssigned++;
                        }
                    }

                    $byCd[$cd] = $cat;
                    $byName[$name] = $cat;
                }
            }

            // ────────────────────────────────────────────────────────────────────────
            // Phase B: Relations + Type inheritance from parent
            // ────────────────────────────────────────────────────────────────────────
            foreach ($data as $row) {
                $name = trim((string) $get($row, 'category_name'));
                if ($name === '' || ! isset($byName[$name])) {
                    continue;
                }

                /** @var Category $cat */
                $cat = $byName[$name];

                // Resolve optional parent/child by name (self-safe)
                $parentName = trim((string) $get($row, 'parent_category_name'));
                $childName = trim((string) $get($row, 'child_category_name'));

                $parent = $parentName !== '' ? $byName[$parentName] ?? null : null;
                $child = $childName !== '' ? $byName[$childName] ?? null : null;

                $parentId = $parent && $parent->category_id !== $cat->category_id ? $parent->category_id : null;
                $childId = $child && $child->category_id !== $cat->category_id ? $child->category_id : null;

                if (! $preview) {
                    // Single row per category_id (your current design): reset then create
                    CategoryRelations::where('category_id', $cat->category_id)->delete();

                    if ($parentId || $childId) {
                        CategoryRelations::create([
                            'category_id' => $cat->category_id,
                            'parent_category_id' => $parentId,
                            'child_category_id' => $childId,
                            'del_flag' => false,
                        ]);
                        $relationsCreated++;
                    }
                } else {
                    if ($parentId || $childId) {
                        $relationsCreated++;
                    }
                }

                // Inherit type from parent if cat has no type yet
                if (! ($cat->category_type ?? null) && $parent) {
                    $pType = $this->normalizeCategoryType($parent->category_type ?? null);
                    if ($pType) {
                        if (! $preview) {
                            $cat->category_type = $pType;
                            $cat->updated_at = $now;
                            $cat->save();
                        } else {
                            $cat->category_type = $pType;
                        }
                        $typesAssigned++;
                    }
                }
            }

            if (! $preview) {
                DB::commit();
                $this->addRecentActivity('カテゴリーをインポートしました');
                // observers bump cache version after commit
            }
            CategoryCache::bump();
            $summary = [
                'total' => count($data),
                'inserted' => $inserted,
                'updated' => $updated,
                'overwrote' => $overwrote,
                'relations_created' => $relationsCreated,
                'types_assigned' => $typesAssigned,
                'skipped' => count($skipped),
            ];

            return $preview
              ? [
                  'preview' => true,
                  'requires_confirm' => $overwrote > 0,
                  'overwrite_details' => $overwriteDetails,
                  'summary' => $summary,
                  'skipped_details' => $skipped,
              ]
              : [
                  'preview' => false,
                  'data' => ['summary' => $summary, 'skipped_details' => $skipped],
              ];
        } catch (Exception $e) {
            if (! $preview) {
                DB::rollBack();
            }
            report($e);

            return ['status' => 500, 'message' => $e->getMessage()];
        }
    }

    /**
     * Build a summary of which categories will be overwritten vs newly inserted.
     *
     * Used during CSV import preview to help users confirm what changes will happen.
     *
     * @param  Collection  $data  Parsed rows from CSV or request
     * @param  Collection  $byCd  Existing categories keyed by category_cd
     * @param  Collection  $byName  Existing categories keyed by category_name
     * @return array{overwrites: array<int, array>, inserts: array<int, array>}
     */
    private function buildImportPlan(Collection $data, Collection $byCd, Collection $byName): array
    {
        $overwrites = [];
        $inserts = [];

        foreach ($data as $row) {
            $cd = trim((string) ($row->category_cd ?? ''));
            $name = trim((string) ($row->category_name ?? ''));
            $note = trim((string) ($row->note ?? ''));

            // Skip incomplete rows
            if ($cd === '' || $name === '') {
                continue;
            }

            $incomingType = $this->normalizeCategoryType($row->category_type ?? null);

            if (isset($byCd[$cd])) {
                /** @var Category $existing */
                $existing = $byCd[$cd];

                $willChangeName = $existing->category_name !== $name;
                $willChangeType = $incomingType && $incomingType !== (string) $existing->category_type;
                $willChangeNote = $note !== ($existing->note ?? '');

                $overwrites[] = [
                    'category_cd' => $cd,
                    'old_name' => (string) $existing->category_name,
                    'new_name' => $name,
                    'old_type' => (string) $existing->category_type,
                    'new_type' => (string) ($incomingType ?? $existing->category_type),
                    'old_note' => (string) ($existing->note ?? ''),
                    'new_note' => (string) $note,
                    'has_diff' => $willChangeName || $willChangeType || $willChangeNote,
                ];
            } else {
                $inserts[] = [
                    'category_cd' => $cd,
                    'category_name' => $name,
                    'category_type' => $incomingType,
                    'note' => $note,
                ];
            }
        }

        return compact('overwrites', 'inserts');
    }

    /**
     * Export categories with parent/child names as CSV.
     */
    public function exportCsv(CategoryInput $inputs): StreamedResponse
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        // 1) Build column header mapping (JP header -> key)
        $columnMapping = $this->getColumnMapping(Category::class);
        $csvHeaders = array_keys($columnMapping);

        // 2) Tenant-aware cache tail
        $tenant = current_tenant() ?? 'default';
        $tail = sprintf('tenant:%s:export:list:active_with_rel', $tenant);

        // 3) Cache as ARRAY ROWS (NOT ELOQUENT)
        $rows = CategoryCache::remember($tail, function () {
            $categories = Category::active()
                ->with(['mainCategory', 'relations' => fn ($q) => $q->with(['parent', 'child'])])
                ->get();

            return $categories
                ->map(function ($category) {
                    $relation = $category->relations->first();

                    return [
                        'category_cd' => (string) $category->category_cd,
                        'category_name' => (string) $category->category_name,
                        'main_category_name' => (string) ($category->mainCategory?->name ?? ''),
                        'parent_category_name' => (string) ($relation?->parent?->category_name ?? ''),
                        // if you actually export child too, include it
                        'child_category_name' => (string) ($relation?->child?->category_name ?? ''),
                        'category_type' => (string) ($category->category_type ?? ''),
                        'note' => (string) ($category->note ?? ''),
                    ];
                })
                ->all();
        });

        // 4) File meta
        $file_name = FilenameMap::Category->label();
        $headers = [
            'Content-Type' => 'text/csv; charset=Shift_JIS',
            'Content-Disposition' => 'attachment; filename*=UTF-8\'\''.rawurlencode($file_name),
            'Access-Control-Expose-Headers' => 'Content-Disposition',
            'Content-Transfer-Encoding' => 'binary',
        ];

        $this->addRecentActivity('カテゴリーを書き出しました');

        // 5) Stream CSV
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
                    $line = rtrim($line, "\r\n").$eol;
                    fwrite($handle, $line);
                };

                $nameToLabel = function (?string $v): string {
                    if ($v === null || $v === '') {
                        return '';
                    }
                    foreach (CategoryType::cases() as $case) {
                        if ($case->name === $v) {
                            return (string) $case->value;
                        }
                        if ((string) $case->value === (string) $v) {
                            return (string) $v;
                        }
                    }

                    return (string) $v;
                };

                // Header row
                $writeCsvLine($out, $csvHeaders);

                // Data rows (ARRAY)
                foreach ($rows as $data) {
                    $row = [];

                    foreach ($csvHeaders as $jpHeader) {
                        $key = $columnMapping[$jpHeader] ?? '';

                        $value = match ($key) {
                            'category_type' => $nameToLabel($data['category_type'] ?? ''),
                            default => (string) ($data[$key] ?? ''),
                        };

                        $row[] = $value;
                    }

                    $writeCsvLine($out, $row);
                }

                fclose($out);
            },
            200,
            $headers,
        );
    }

    /**
     * Retrieve categories by a column defined from CategoryInput.
     *
     * @return array|Exception
     */
    public function get_by_column(CategoryInput $inputs, string $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $column = $inputs->column ?? 'category_id';
            $values = $inputs->data ?? [];

            // ────────────────────────────────────────────────────────────────
            // Safety validation
            // ────────────────────────────────────────────────────────────────
            $allowedColumns = ['category_id', 'category_cd', 'category_name'];
            if (! in_array($column, $allowedColumns, true)) {
                throw new InvalidArgumentException("Invalid column: {$column}");
            }

            if (! is_array($values) || empty($values)) {
                throw new InvalidArgumentException('Data must be a non-empty array.');
            }

            // ────────────────────────────────────────────────────────────────
            // Tenant-scoped cache key
            // ────────────────────────────────────────────────────────────────
            $tenant = current_tenant() ?? 'default';
            $tail = sprintf('tenant:%s:getcol:%s:%s', $tenant, $column, md5(json_encode($values)));

            // ────────────────────────────────────────────────────────────────
            // Cached retrieval
            // ────────────────────────────────────────────────────────────────
            $categories = CategoryCache::remember($tail, function () use ($column, $values) {
                return Category::active()
                    ->with([
                        'relations.parent' => function ($query) {
                            $query->select(['category_id', 'category_name', 'category_cd']);
                        },
                        'relations.child' => function ($query) {
                            $query->select(['category_id', 'category_name', 'category_cd']);
                        },
                    ])
                    ->whereIn($column, $values)
                    ->select(['category_id', 'category_name', 'category_cd', 'category_type', 'created_at', 'updated_at', 'note'])
                    ->get()
                    ->toArray();
            });

            return $categories;
        } catch (Exception $ex) {
            return [
                'error' => true,
                'message' => $ex->getMessage(),
            ];
        }
    }

    /**
     * Normalize a raw category type (either enum name or label) into a valid enum NAME.
     *
     * @param  string|null  $raw  Input string (may be enum name, value/label, or null)
     * @return string|null Normalized enum NAME, or null if invalid/empty
     */
    private function normalizeCategoryType(?string $raw): ?string
    {
        $raw = $raw !== null ? trim((string) $raw) : null;

        // Empty or undefined → null
        if ($raw === null || $raw === '') {
            return null;
        }

        // Iterate through CategoryType enum cases
        foreach (CategoryType::cases() as $case) {
            // Direct NAME match (e.g., "RETAIL")
            if ($case->name === $raw) {
                return $case->name;
            }

            // Label/value match (e.g., "小売" → "RETAIL")
            if ((string) $case->value === (string) $raw) {
                return $case->name;
            }
        }

        // Unknown input → null (ignore silently)
        return null;
    }

    private function cascadeVisibilityToDescendants(int $rootCategoryId, string $visibility): void
    {
        $descendantIds = $this->getDescendantIdsBFS($rootCategoryId);

        if (empty($descendantIds)) {
            return;
        }

        Category::whereIn('category_id', $descendantIds)->update([
            'visibility' => $visibility,
            'updated_at' => now(),
        ]);
    }

    /**
     * Normalize raw visibility input into a valid visibility string.
     */
    private function normalizeVisibility(?string $raw): bool
    {
        // Allowed visibility values
        $allowed = ['all'];

        if ($raw === null) {
            return true;
        }

        $value = trim((string) $raw);

        if ($value === '') {
            return true;
        }

        // Strict whitelist
        if (in_array($value, $allowed)) {
            return true;
        }

        return $raw;
    }

    /**
     * Tree API:
     * - main category
     *   - parent categories (top-level)
     *     - child categories
     *
     * Notes:
     * - Parent = category that has no parent_category_id (or no relation row)
     * - Child = category that has parent_category_id = parent.category_id
     * - Works per product_main_category_id
     */
    public function tree(CategoryInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $tenant = current_tenant() ?? 'default';

            // optional filters
            $product_main_category_id = $inputs->product_main_category_id ?? null;
            $visibilityFlag = $inputs->visibility_flag; // null|true|false
            // When true, restrict tree to current user's product main categories (e.g. expense page)
            $allowedMainCatIds = ! empty($inputs->filter_by_user_main_categories)
                ? expense_allowed_product_main_category_ids()
                : null;

            $keyTail = sprintf(
                'tenant:%s:category_tree:pmci:%d:vis:%s',
                $tenant,
                (int) ($product_main_category_id ?? 0),
                $visibilityFlag === null ? 'all' : ($visibilityFlag ? '1' : '0'),
            );
            if ($allowedMainCatIds !== null && $allowedMainCatIds !== []) {
                $keyTail .= ':user_pmc:'.implode(',', $allowedMainCatIds);
            }

            return CategoryCache::remember($keyTail, function () use ($product_main_category_id, $visibilityFlag, $allowedMainCatIds) {
                // 1) Load all active categories with minimal columns
                $catsQ = Category::query()
                    ->active()
                    ->select(['category_id', 'category_name', 'category_cd', 'product_main_category_id', 'visibility', 'display_order'])
                    ->with([
                        'mainCategory:id,name,code,sort_order,type', // adjust columns to your actual schema
                    ]);

                if ($product_main_category_id) {
                    $catsQ->where('product_main_category_id', (int) $product_main_category_id);
                } elseif ($allowedMainCatIds !== null && $allowedMainCatIds !== []) {
                    $catsQ->whereIn('product_main_category_id', $allowedMainCatIds);
                }

                if ($visibilityFlag === true) {
                    $catsQ->where('visibility', true);
                } elseif ($visibilityFlag === false) {
                    $catsQ->where('visibility', false);
                }

                /** @var Collection<int,Category> $cats */
                $cats = $catsQ->get();

                // 2) Fetch adjacency in one shot (parent_category_id -> category_id)
                $relQ = CategoryRelations::query()
                    ->active()
                    ->select(['category_id', 'parent_category_id']);

                // If you're filtering by main category (single or user-scoped), reduce relations to only those cats
                if ($product_main_category_id || ($allowedMainCatIds !== null && $allowedMainCatIds !== [])) {
                    $ids = $cats->pluck('category_id')->map(fn ($v) => (int) $v)->all();
                    if (! empty($ids)) {
                        $relQ->whereIn('category_id', $ids);
                    }
                }

                $rels = $relQ->get();

                // parentOf[childId] = parentId
                $parentOf = [];
                foreach ($rels as $r) {
                    if (! empty($r->parent_category_id)) {
                        $parentOf[(int) $r->category_id] = (int) $r->parent_category_id;
                    }
                }

                // childrenByParent[parentId] = [childId...]
                $childrenByParent = [];
                foreach ($parentOf as $childId => $parentId) {
                    $childrenByParent[$parentId] ??= [];
                    $childrenByParent[$parentId][] = $childId;
                }

                // Index cats by id for O(1)
                $byId = $cats->keyBy('category_id');

                // 3) Group by main category
                $byMain = [];
                foreach ($cats as $cat) {
                    $mainId = (int) ($cat->product_main_category_id ?? 0);
                    if ($cat->mainCategory->type != 'dynamic_form') {
                        $byMain[$mainId] ??= [
                            'product_main_category_id' => 'P_'.$mainId,
                            'product_main_category_name' => (string) $cat->mainCategory->name,
                            'sort_order' => $cat->mainCategory->sort_order,
                            'parents' => [],
                        ];
                    }
                }

                // 4) Determine top-level parents per main category
                // parent = category that does NOT have a parent_category_id (no parentOf entry)
                foreach ($cats as $cat) {
                    $catId = (int) $cat->category_id;
                    $mainId = (int) ($cat->product_main_category_id ?? 0);

                    $isTop = ! isset($parentOf[$catId]);

                    if (! $isTop) {
                        continue;
                    }

                    // Build parent node
                    $parentNode = [
                        'category_id' => $catId,
                        'category_name' => (string) $cat->category_name,
                        'category_cd' => is_numeric($cat->category_cd) ? (int) $cat->category_cd : (string) $cat->category_cd,
                        'visibility' => (bool) $cat->visibility,
                        'display_order' => (int) ($cat->display_order ?? 0),
                        'children' => [],
                    ];

                    // Attach children (1-level)
                    $childIds = $childrenByParent[$catId] ?? [];
                    foreach ($childIds as $childId) {
                        $child = $byId->get($childId);
                        if (! $child) {
                            continue;
                        } // safety if relations point to deleted rows

                        $parentNode['children'][] = [
                            'category_id' => (int) $child->category_id,
                            'category_name' => (string) $child->category_name,
                            'category_cd' => is_numeric($child->category_cd)
                              ? (int) $child->category_cd
                              : (string) $child->category_cd,
                            'visibility' => (bool) $child->visibility,
                            'display_order' => (int) ($child->display_order ?? 0),
                        ];
                    }

                    $byMain[$mainId]['parents'][] = $parentNode;
                }

                // 5) Sort for stable UI (display_order ASC, then category_id ASC)
                foreach ($byMain as &$mainNode) {
                    usort($mainNode['parents'], function ($a, $b) {
                        if ($a['display_order'] !== $b['display_order']) {
                            return $a['display_order'] <=> $b['display_order'];
                        }

                        return $a['category_id'] <=> $b['category_id'];
                    });
                    foreach ($mainNode['parents'] as &$p) {
                        usort($p['children'], function ($a, $b) {
                            if ($a['display_order'] !== $b['display_order']) {
                                return $a['display_order'] <=> $b['display_order'];
                            }

                            return $a['category_id'] <=> $b['category_id'];
                        });
                    }
                }
                unset($mainNode, $p);

                // return as list
                ksort($byMain, SORT_NUMERIC);

                return array_values($byMain);
            });
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Get the first category by product_main_category_id.
     * Used to determine which template to use for request forms/invoices.
     */
    public function getFirstCategoryByMainCategoryId(int $productMainCategoryId): ?array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $tenant = current_tenant() ?? 'default';
            $cacheKey = "tenant:{$tenant}:first_category_by_main:{$productMainCategoryId}";

            return CategoryCache::remember($cacheKey, function () use ($productMainCategoryId) {
                $category = Category::active()
                    ->where('product_main_category_id', $productMainCategoryId)
                    ->select(['category_id', 'category_name', 'category_cd', 'product_main_category_id'])
                    ->orderBy('display_order')
                    ->orderBy('category_id')
                    ->first();

                return $category ? $category->toArray() : null;
            });
        } catch (Exception $ex) {
            return null;
        }
    }
}
