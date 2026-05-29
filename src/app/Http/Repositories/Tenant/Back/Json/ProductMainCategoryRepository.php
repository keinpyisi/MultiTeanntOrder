<?php

namespace App\Http\Repositories\Tenant\Back\Json;

use App\Enums\Permission;
use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\GuardInput;
use App\Http\Inputs\ProductMainCategoryInput;
use App\Http\Services\Tenant\Back\Json\GuardsService;
use App\Http\Traits\TracksActivityTrait;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\ProductMainCategory;
use App\Models\Tenant\Back\User;
use App\Support\PerformanceProfiler;
use App\Support\ProductMainCategoryCache;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Ramsey\Collection\Collection;
use Spatie\Permission\Models\Role;
use Throwable;

class ProductMainCategoryRepository
{
    use TracksActivityTrait;

    protected $guardsService;

    use TracksActivityTrait;
    use UtalityTraits;

    public function __construct(GuardsService $guardsService)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->guardsService = $guardsService;
    }

    /**
     * 一覧（検索・ソート・ページング）
     */
    public function index(ProductMainCategoryInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        // -----------------------------
        // 1️⃣ パラメータ整理（index と同じ）
        // -----------------------------
        $searchRaw = $inputs->search ?? ($inputs->keyword ?? '');
        $keyword = trim((string) $searchRaw);

        $sortField = $inputs->sort_by ?? 'sort_order';
        $sortOrder = strtolower($inputs->sort_order ?? 'asc');
        $sortOrder = $sortOrder === 'desc' ? 'desc' : 'asc';

        $page = (int) ($inputs->page ?? 1);

        $defaultPerPage = TenantContext::get(TenantContextKey::SETTINGS->value)['per_page'] ?? 10;
        $perPageRaw = $inputs->per_page ?? $defaultPerPage;
        $perPage = filter_var($perPageRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
        $type = $inputs->type ?? '';
        // -----------------------------
        // 2️⃣ ユーザー毎のカテゴリ制限を解決
        // -----------------------------
        $product_man_category_id_by_user = $this->resolveProductCategoryID(); // [1, 3, 5] など or []

        // キャッシュキーにユーザーのカテゴリ制限も含める（権限ごとに分離）
        $categoryTail = empty($product_man_category_id_by_user)
          ? 'all-cats'
          : 'cats-'.md5(implode(',', $product_man_category_id_by_user));

        // -----------------------------
        // 3️⃣ キャッシュキー生成
        // -----------------------------
        $tail = sprintf(
            'index:kw:%s:sort:%s:%s:pp:%s:p:%s:type:%s:%s',
            md5($keyword),
            $sortField,
            $sortOrder,
            $perPage ?? 'all',
            $page,
            $type ?: 'default',
            $categoryTail,
        );

        // -----------------------------
        // 4️⃣ Versioned Cache + クエリ
        // -----------------------------
        return ProductMainCategoryCache::remember($tail, function () use (
            $keyword,
            $sortField,
            $sortOrder,
            $perPage,
            $page,
            $product_man_category_id_by_user,
            $type,
        ) {
            // Removed workflow eager loading for performance - saves N+1 queries
            $query = ProductMainCategory::query();

            // 🔹 ユーザーに紐づくカテゴリIDが存在する場合のみフィルタ
            if (! empty($product_man_category_id_by_user)) {
                $query->whereIn('id', $product_man_category_id_by_user);
            }
            // 空の場合は今まで通り全カテゴリ対象

            // 検索
            if ($keyword !== '') {
                $like = '%'.$keyword.'%';
                $query->where(function ($q) use ($like) {
                    $q->where('name', 'LIKE', $like)->orWhere('description', 'LIKE', $like)->orWhere('code', 'LIKE', $like);
                });
            }
            if ($type !== '') {
                $query->where('type', '=', $type);
            }

            // ソート
            $allowed = ['id', 'name', 'code', 'sort_order', 'created_at', 'updated_at'];
            if (in_array($sortField, $allowed, true)) {
                $query->orderBy($sortField, $sortOrder);
            } else {
                $query->orderBy('sort_order', 'asc');
            }

            // ページング
            if ($perPage) {
                return $query->paginate($perPage, ['*'], 'page', $page);
            }

            return $query->get();
        });
    }

    /**
     * 作成 (トランザクションあり)
     */
    public function store(ProductMainCategoryInput $input): array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        DB::beginTransaction();

        try {
            // ----------------------------
            // Create main category
            // ----------------------------
            $category = ProductMainCategory::create([
                'name' => $input->name,
                'code' => $input->code,
                'description' => $input->description,
                'sort_order' => $input->sort_order ?? 0,
                'is_active' => $input->is_active ?? true,
                'workflow_id' => $input->workflow_id,
                'type' => $input->type,
                'import_to_expense' => $input->import_to_expense,
            ]);

            $this->attachDefaultUsersToCategory($category);

            // ----------------------------
            // Per-category "stat card" role/permission (idempotent)
            // IMPORTANT: don't change $name generation rule
            // ----------------------------
            $prefix = match ($input->type) {
                'product' => '【定番商品発注】',
                'dynamic_form' => '【販促物作成依頼】',
                default => '【不明】',
            };

            $name = '(統計カード)'.$prefix.'今月の発注金額('.$input->name.')';

            // Dedupe role (lock row to avoid race)
            $existingRole = Role::where('name', $name)->lockForUpdate()->first();

            // Ensure permissions exist (idempotent)
            $guardInput = GuardInput::fromArray(['name' => $name]);
            $permissions = $this->guardsService->permission_store($guardInput);
            $permissionIds = collect($permissions)->pluck('id')->all();

            // Ensure role exists + has permissions (idempotent)
            $roleInput = GuardInput::fromArray([
                'name' => $name,
                'permission_ids' => $permissionIds,
            ]);

            // If already exists, still call store() to guarantee it has the permissions
            // (same style as your Status snippet)
            $role = $this->guardsService->store($roleInput);

            DB::commit();

            ProductMainCategoryCache::bump();
            $this->addRecentActivity(
                $existingRole
                  ? 'メインカテゴリーを登録しました（統計カードロールは既存を利用）'
                  : 'メインカテゴリーを登録しました（統計カードロールも作成）',
                [],
                null,
                $category
            );

            // If you want to return role too, add it; otherwise keep original return shape
            return $category->toArray();
        } catch (Throwable $e) {
            DB::rollBack();

            log_message('ProductMainCategory store failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw $e;
        }
    }

    /**
     * 1件取得（ID指定・キャッシュあり）
     */
    public function show(string $id): array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return ProductMainCategoryCache::remember("show:id:{$id}", function () use ($id) {
            // 見つからないときは今まで通り ModelNotFound を投げる
            $cat = ProductMainCategory::with('workflow')->findOrFail($id);

            return $cat->toArray();
        });
    }

    /**
     * 1件取得（コード指定・キャッシュあり）
     */
    public function show_cd(string $code): array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return ProductMainCategoryCache::remember("show:code:{$code}", function () use ($code) {
            $cat = ProductMainCategory::with('workflow')->where('code', '=', $code)->first();

            // ここは元の実装通り「なければ []」
            return $cat ? $cat->toArray() : [];
        });
    }

    /**
     * 更新 (トランザクションあり)
     */
    public function update(ProductMainCategoryInput $input, string $id): array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        DB::beginTransaction();

        try {
            // 1) Load the category
            $category = ProductMainCategory::findOrFail($id);

            // Keep the old name to detect rename
            $oldName = (string) ($category->name ?? '');

            // 2) Update only provided fields
            $category->update([
                'name' => $input->name ?? $category->name,
                'code' => $input->code ?? $category->code,
                'description' => $input->description ?? $category->description,
                'sort_order' => $input->sort_order ?? $category->sort_order,
                'is_active' => $input->is_active ?? $category->is_active,
                'workflow_id' => $input->workflow_id ?? $category->workflow_id,
                'type' => $input->type ?? $category->type,
                'import_to_expense' => $input->import_to_expense ?? $category->import_to_expense,
            ]);

            // 3) Ensure default users are attached (your existing logic)
            $this->attachDefaultUsersToCategory($category);
            $prefix = match ($input->type) {
                'product' => '【定番商品発注】',
                'dynamic_form' => '【販促物作成依頼】',
                default => '【不明】',
            };
            $oldPrefix = match ($category->type) {
                'product' => '【定番商品発注】',
                'dynamic_form' => '【販促物作成依頼】',
                default => '【不明】',
            };
            $oldCategoryName = $category->name;
            // 4) Ensure stat-card role/permissions exist (idempotent)
            // IMPORTANT: do not change the naming rule
            $newName = '(統計カード)'.$prefix.'今月の発注金額('.$category->name.')';
            $oldRoleName = '(統計カード)'.$oldPrefix.'今月の発注金額('.$oldCategoryName.')';
            $newName = '(統計カード)'.$category->name.' 今月の発注金額';

            // Lock the role row to reduce race conditions
            $existingRole = Role::where('name', $newName)->lockForUpdate()->first();

            // Ensure permissions exist (idempotent)
            $guardInput = GuardInput::fromArray(['name' => $newName]);
            $permissions = $this->guardsService->permission_store($guardInput);
            $permissionIds = collect($permissions)->pluck('id')->all();

            // Ensure role exists + has those permissions (idempotent)
            $roleInput = GuardInput::fromArray([
                'name' => $newName,
                'permission_ids' => $permissionIds,
            ]);
            $role = $this->guardsService->store($roleInput);

            // If the category name changed, we intentionally DO NOT rename/delete the old role here.
            // We only lock it (optional) to avoid any concurrent rename logic elsewhere.
            if ($oldRoleName !== $newName) {
                Role::where('name', $oldRoleName)->lockForUpdate()->first();
            }

            // 5) Commit
            DB::commit();

            // 6) Cache + activity
            ProductMainCategoryCache::bump();

            $this->addRecentActivity('メインカテゴリーを更新しました', [], null, $category);

            return $category->toArray();
        } catch (Throwable $e) {
            DB::rollBack();

            log_message('ProductMainCategory update failed', [
                'id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw $e;
        }
    }

    private function attachDefaultUsersToCategory(ProductMainCategory $category): void
    {
        // ⚡ PERFORMANCE FIX: Query only users with required permissions instead of loading all users
        // Use role-based filtering to get users efficiently
        $user_ids = User::query()
            ->whereHas('roles', function ($query) {
                $query->whereHas('permissions', function ($q) {
                    $q->where('name', 'LIKE', '%'.Permission::ADMIN->value.'%')
                        ->orWhere('name', 'LIKE', '%'.Permission::SUPPLIER->value.'%');
                });
            })
            ->pluck('id')
            ->toArray();

        if (! empty($user_ids)) {
            // ⚡ Use single syncWithoutDetaching call instead of looping
            // This reduces N queries to just 1-2 queries
            $category->users()->syncWithoutDetaching($user_ids);
        }
    }

    /**
     * 削除 (トランザクションあり)
     */
    public function destroy(string $id): bool
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        DB::beginTransaction();
        try {
            $category = ProductMainCategory::findOrFail($id);
            $deleted = $category->delete();

            DB::commit();
            $this->addRecentActivity('メインカテゴリーを削除しました', [], null, $category);
            ProductMainCategoryCache::bump();

            return $deleted;
        } catch (Throwable $e) {
            DB::rollBack();
            log_message('ProductMainCategory delete failed', [
                'id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }
    // ...

    /**
     * アクティブなメインカテゴリ一覧（ドロップダウン等用・キャッシュあり）
     */
    public function cachedActiveList(): Collection
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return ProductMainCategoryCache::remember('list:active', function () {
            return ProductMainCategory::query()
                ->where('is_active', true)
                ->orderBy('sort_order', 'asc')
                ->orderBy('id', 'asc')
                ->get(['id', 'name', 'code', 'description', 'sort_order', 'is_active', 'workflow_id']);
        });
    }

    /**
     * ID => name のマップ（よく使うなら）
     */
    public function cachedMapById(): array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return ProductMainCategoryCache::remember('map:by_id', function () {
            return ProductMainCategory::query()
                ->where('is_active', true)
                ->orderBy('sort_order', 'asc')
                ->orderBy('id', 'asc')
                ->get(['id', 'name'])
                ->pluck('name', 'id')
                ->toArray();
        });
    }

    /**
     * code => id のマップ（もし必要なら）
     */
    public function cachedMapCodeToId(): array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return ProductMainCategoryCache::remember('map:code_to_id', function () {
            return ProductMainCategory::query()
                ->where('is_active', true)
                ->orderBy('sort_order', 'asc')
                ->get(['id', 'code'])
                ->pluck('id', 'code')
                ->toArray();
        });
    }

    public function form_list(ProductMainCategoryInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $type = $inputs->type ?? 'product'; // デフォルトは product

        $query = ProductMainCategory::query()
            ->where('is_active', true)
            ->where('type', $type);

        // ユーザー毎のカテゴリ制限があれば適用
        $product_man_category_id_by_user = $this->resolveProductCategoryID();
        if (! empty($product_man_category_id_by_user)) {
            $query->whereIn('id', $product_man_category_id_by_user);
        }

        return $query->orderBy('sort_order', 'asc')->get(['id', 'name', 'code']);
    }

    protected function resolveProductCategoryID(): array
    {
        $user = current_user();
        if (! $user || $user->hasAnyPermission([Permission::ADMIN->value])) {
            return [];
        }

        // Cache user's category access for performance (5 minutes)
        $cacheKey = "user:{$user->id}:pmc_access";

        return Cache::remember($cacheKey, 300, function () use ($user) {
            // Load product main categories assigned to the user
            $categories = $user->productMainCategories()->get(['product_main_category_id']);

            return $categories->pluck('product_main_category_id')->filter()->unique()->values()->all();
        });
    }
}
