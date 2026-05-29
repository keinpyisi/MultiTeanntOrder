<?php

namespace App\Http\Repositories\Tenant\Back\Json;

use App\Enums\FilenameMap;
use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\GuardInput;
use App\Http\Inputs\UserInput;
use App\Http\Services\Tenant\Back\Json\GuardsService;
use App\Http\Traits\TracksActivityTrait;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\Dept;
use App\Models\Tenant\Back\Supplier;
use App\Models\Tenant\Back\User;
use App\Support\PerformanceProfiler;
use App\Support\UserPermissionCache;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserRepository
{
    use TracksActivityTrait;
    use UtalityTraits;

    protected $guardsService;

    protected $request;

    protected $guardsRepository;

    public function __construct(Request $request, GuardsService $guardsService, GuardsRepository $guardsRepository)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->request = $request;
        $this->guardsService = $guardsService;
        $this->guardsRepository = $guardsRepository;
    }

    /**
     * Display a listing of the user resource.
     *
     * @return LengthAwarePaginator|Exception
     */
    public function index(UserInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $query = User::with([
                'approved_stores' => function ($query) {
                    $query->select(['approval_user_id', 'user_id', 'store_store_id'])->with([
                        'store' => function ($query) {
                            $query->select([
                                'store_id',
                                'city_city_id',
                                'store_area_store_area_id',
                                'prefecture_prefecture_id',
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
                                'del_flag',
                                'rental_delivery_day',
                            ]);
                        },
                    ]);
                },
                'stores' => function ($query) {
                    $query->select(['user_store_id', 'user_id', 'store_store_id'])->with([
                        'store' => function ($query) {
                            $query->select([
                                'store_id',
                                'city_city_id',
                                'store_area_store_area_id',
                                'prefecture_prefecture_id',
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
                                'del_flag',
                                'rental_delivery_day',
                                'store_group_store_group_id',
                            ]);
                        },
                    ]);
                },
                'supplier',
                'roles',
                'permissions',
                'depts' => function ($query) {
                    $query->select(['dept_user_id', 'user_id', 'dept_id'])->with([
                        'dept' => function ($query) {
                            $query->select(['dept_id', 'dept_cd', 'dept_name', 'note', 'del_flag']);
                        },
                    ]);
                },
                'notificationApi' => function ($query) {
                    $query->select(['user_notification_api_id', 'user_id', 'teams_channel_id', 'zooms_webhook_url']);
                },
                'storeGroups' => function ($query) {
                    $query->select(['store_group.store_group_id', 'group_name']);
                },
            ])->active();

            // Keyword search
            if (! empty($inputs->keyword)) {
                $searchTerm = $inputs->keyword;
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('user_name', 'LIKE', "%{$searchTerm}%")->orWhere('note', 'LIKE', "%{$searchTerm}%")->orWhere('login_id', 'LIKE', "%{$searchTerm}%");
                });
            }

            if (! empty($inputs->supplier_id) && $inputs->supplier_id !== 'all') {
                $query->where('supplier_supplier_id', $inputs->supplier_id);
            }

            if ($inputs->role && empty($inputs->role) == false && $inputs->role !== 'all') {
                $query->role($inputs->role);
            }

            if ($inputs->permission && empty($inputs->permission) == false && $inputs->permission !== 'all') {
                $query->permission($inputs->permission);
            }

            if ($inputs->store && empty($inputs->store) == false && $inputs->store !== 'all') {
                $query->whereHas('stores', function ($q) use ($inputs) {
                    $q->where('store_store_id', $inputs->store);
                });
            }

            if ($inputs->store_group_id && empty($inputs->store_group_id) == false && $inputs->store_group_id !== 'all') {
                $query->whereHas('storeGroups', function ($q) use ($inputs) {
                    $q->where('store_group.store_group_id', $inputs->store_group_id);
                });
            }

            if (! empty($inputs->parent_main_category_id)) {
                $mainCatId = (int) $inputs->parent_main_category_id;
                if ($mainCatId > 0) {
                    $query->whereHas('productMainCategories', function ($q) use ($mainCatId) {
                        $q->where('product_main_categories.id', $mainCatId)
                            ->where(function ($w) {
                                $w->where('product_main_categories.type', '!=', 'dynamic_form')
                                    ->orWhereNull('product_main_categories.type');
                            });
                    });
                }
            }

            if (! empty($inputs->main_form_id)) {
                $formId = (int) $inputs->main_form_id;
                if ($formId > 0) {
                    $query->whereHas('dynamicFormMainCategories', function ($q) use ($formId) {
                        $q->where('product_main_categories.id', $formId);
                    });
                }
            }

            // Sorting
            $sortField = $inputs->sort_by ?? 'id';
            $sortOrder = $inputs->sort_order ?? 'asc';
            $allowedSortFields = ['id', 'created_at', 'updated_at'];

            if (in_array($sortField, $allowedSortFields, true)) {
                $query->orderBy($sortField, $sortOrder);
            }

            // Pagination
            $perPage = $inputs->per_page ?? (TenantContext::get(TenantContextKey::SETTINGS->value)['per_page'] ?? 10);
            $currentUser = current_user();

            if ($perPage === 'all' || $perPage === 0) {
                $paginated = $query->get();
                $paginated->transform(function ($user) {
                    unset($user->sso_token_hash);
                    if ($user->relationLoaded('notificationApi') && $user->notificationApi) {
                        $user->notificationApi->makeHidden(['zooms_token_code']);
                    }

                    return $user;
                });
            } else {
                $paginated = $query->paginate((int) $perPage);
                $paginated->getCollection()->transform(function ($user) use ($currentUser) {
                    $allowed =
                      $currentUser->id === $user->id ||
                      has_any_permission([\App\Enums\Permission::ADMIN, \App\Enums\Permission::SUPPLIER]);

                    unset($user->sso_token_hash);

                    // 念のため: 一覧では token を絶対に出さない（そもそも選択していないが二重で防御）
                    if ($user->relationLoaded('notificationApi') && $user->notificationApi) {
                        $user->notificationApi->makeHidden(['zooms_token_code']);
                    }

                    return $user;
                });
            }

            return $paginated;
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Clear all notification-related caches for a user.
     */
    protected function clearUserNotificationCache(int|string $userId): void
    {
        Cache::forget(current_tenant()."_user_notification_api_{$userId}");
        Cache::forget(current_tenant()."_user_notification_pattern_{$userId}");
        UserPermissionCache::bump((int) $userId);
    }

    /**
     * Store a newly created user in storage.
     *
     * @return array|Exception
     */
    public function store(UserInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $user = new User;
            $user->login_id = $inputs->user_login_id;
            $user->user_name = $inputs->user_name;
            $user->password = $inputs->password;
            $user->tenant_id = $inputs->tenant_id;
            $user->email = $inputs->email;
            $user->note = $inputs->note;
            $user->del_flag = User::STATUS_ACTIVE;
            $user->supplier_supplier_id = $inputs->supplier_id;
            $user->save();

            $this->syncUserProductMainCategoryPivots($user, $inputs);

            // --- STORE GROUPS ---
            if (isset($inputs->store_group_id)) {
                $storeGroupIds = collect(is_array($inputs->store_group_id) ? $inputs->store_group_id : [$inputs->store_group_id])
                    ->filter(fn ($v) => $v !== null && $v !== '' && $v !== 'null')
                    ->map(fn ($v) => is_numeric($v) ? (int) $v : 0)
                    ->filter(fn ($v) => $v > 0)
                    ->unique()
                    ->values()
                    ->all();
                $user->storeGroups()->sync($storeGroupIds);
            }

            // Store link (only if provided)
            // --- STORES ---
            if (isset($inputs->store_id)) {
                // Inline normalize: accept scalar/array, drop null/blank/'null', cast to int, >0, unique
                $storeIds = collect(is_array($inputs->store_id) ? $inputs->store_id : [$inputs->store_id])
                    ->filter(fn ($v) => $v !== null && $v !== '' && $v !== 'null')
                    ->map(fn ($v) => is_numeric($v) ? (int) $v : 0)
                    ->filter(fn ($v) => $v > 0)
                    ->unique()
                    ->values();

                if ($storeIds->isEmpty()) {
                    // Field present but empty ⇒ remove all existing rows
                    $user->stores()->delete();
                } else {
                    // Delete any rows not in the new set
                    $user->stores()->whereNotIn('store_store_id', $storeIds)->delete();

                    // Upsert each requested row
                    foreach ($storeIds as $sid) {
                        $user
                            ->stores()
                            ->updateOrCreate(
                                ['user_id' => $user->id, 'store_store_id' => $sid],
                                ['user_id' => $user->id, 'store_store_id' => $sid],
                            );
                    }
                }
            }

            $hasAnyNotification =
              ($inputs->teams_guid ?? null) !== null ||
              ($inputs->teams_channel_id ?? null) !== null ||
              ($inputs->zooms_webhook_url ?? null) !== null ||
              ($inputs->zooms_token_code ?? null) !== null;

            if ($hasAnyNotification) {
                $user->notificationApi()->updateOrCreate(
                    [], // hasOne なので外部キーは自動設定
                    [
                        'teams_guid' => $inputs->teams_guid,
                        'teams_channel_id' => $inputs->teams_channel_id,
                        'zooms_webhook_url' => $inputs->zooms_webhook_url,
                        'zooms_token_code' => $inputs->zooms_token_code,
                    ],
                );
            }

            // --- DEPARTMENTS ---
            if (isset($inputs->dept_id)) {
                // Inline normalize: accept scalar/array, drop null/blank/'null', cast to int, >0, unique
                $deptIds = collect(is_array($inputs->dept_id) ? $inputs->dept_id : [$inputs->dept_id])
                    ->filter(fn ($v) => $v !== null && $v !== '' && $v !== 'null')
                    ->map(fn ($v) => is_numeric($v) ? (int) $v : 0)
                    ->filter(fn ($v) => $v > 0)
                    ->unique()
                    ->values();

                if ($deptIds->isEmpty()) {
                    // Field present but empty ⇒ remove all existing rows
                    $user->depts()->delete();
                } else {
                    // Delete any rows not in the new set
                    $user->depts()->whereNotIn('dept_id', $deptIds)->delete();

                    // Upsert each requested row
                    foreach ($deptIds as $did) {
                        $user
                            ->depts()
                            ->updateOrCreate(
                                ['user_id' => $user->id, 'dept_id' => $did],
                                ['user_id' => $user->id, 'dept_id' => $did],
                            );
                    }
                }
            }

            DB::commit();
            DB::afterCommit(function () use ($user) {
                $this->clearUserNotificationCache($user->id); // IMPORTANT: use numeric id, not login_id
            });
            // Assign role if available
            if (! empty($inputs->role_id)) {
                $guardInput = GuardInput::fromArray(['role_ids' => [$inputs->role_id]]);
                $this->guardsService->assignRole($guardInput, $inputs->tenant_name, $user->id);
            }
            $userId = $user->login_id;
            $this->addRecentActivity('ユーザーを登録しました', [], null, $user);
            $data = [
                'user_id' => $userId,
            ];

            return $data;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Display the specified user resource with associated stores and permissions.
     *
     * @return User|Exception
     */
    public function show(UserInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $currentUser = current_user();

            $user = User::with([
                'approved_stores' => function ($query) {
                    $query->select(['approval_user_id', 'user_id', 'store_store_id'])->with([
                        'store' => function ($query) {
                            $query->select([
                                'store_id',
                                'city_city_id',
                                'store_area_store_area_id',
                                'prefecture_prefecture_id',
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
                                'del_flag',
                                'rental_delivery_day',
                            ]);
                        },
                    ]);
                },
                'stores' => function ($query) {
                    $query->select(['user_store_id', 'user_id', 'store_store_id'])->with([
                        'store' => function ($query) {
                            $query->select([
                                'store_id',
                                'city_city_id',
                                'store_area_store_area_id',
                                'prefecture_prefecture_id',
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
                                'del_flag',
                                'rental_delivery_day',
                            ]);
                        },
                    ]);
                },
                'supplier',
                'roles',
                'permissions',
                'depts' => function ($query) {
                    $query->select(['dept_user_id', 'user_id', 'dept_id'])->with([
                        'dept' => function ($query) {
                            $query->select(['dept_id', 'dept_cd', 'dept_name', 'note', 'del_flag']);
                        },
                    ]);
                },
                'productMainCategories',
                'dynamicFormMainCategories',
                //  追加: 詳細表示では notificationApi をフルロード（ただし token は後で隠す）
                'notificationApi',
                'storeGroups' => function ($query) {
                    $query->select(['store_group.store_group_id', 'group_name']);
                },
            ])->findOrFail($id);

            // sso_token_hash の露出制御（既存ロジック）
            $allowed =
              $currentUser &&
              ($currentUser->id === $user->id ||
                has_any_permission([\App\Enums\Permission::ADMIN, \App\Enums\Permission::SUPPLIER]));

            if (! $allowed) {
                $user->makeHidden(['sso_token_hash']);
            }

            // どのユーザーでも token の平文は返さない（編集UIは空で表示し、送られたら上書き）
            if ($user->relationLoaded('notificationApi') && $user->notificationApi) {
                // Hide any sensitive fields
                $user->notificationApi->makeHidden(['zooms_token_code', 'teams_channel_id', 'teams_guid']);

                // Convenience flags for UI
                $user->notificationApi->setAttribute(
                    'has_zooms_token_code',
                    ! empty($user->notificationApi->getRawOriginal('zooms_token_code')),
                );

                $user->notificationApi->setAttribute(
                    'has_teams_guid',
                    ! empty($user->notificationApi->getRawOriginal('teams_guid')),
                );

                // $user->notificationApi->setAttribute(
                //     'has_teams_channel_id',
                //     !empty($user->notificationApi->getRawOriginal('teams_channel_id'))
                // );
            }

            return $user;
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Update the specified user resource in storage.
     *
     * @return array|Exception
     */
    public function update(UserInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $reset_roles = false;
            DB::beginTransaction();
            $user = User::findOrFail($id);

            if (! empty($inputs->user_login_id)) {
                $user->login_id = $inputs->user_login_id;
            }

            if (! empty($inputs->user_name)) {
                $user->user_name = $inputs->user_name;
            }

            if (! empty($inputs->password)) {
                $user->password = $inputs->password;
            }

            if (! empty($inputs->tenant_id)) {
                $user->tenant_id = $inputs->tenant_id;
            }

            if (! empty($inputs->email)) {
                $user->email = $inputs->email;
            }

            if (! empty($inputs->note)) {
                $user->note = $inputs->note;
            }

            $user->del_flag = User::STATUS_ACTIVE;

            if (! empty($inputs->supplier_id)) {
                if ($inputs->supplier_id != 0) {
                    $supplier = Supplier::where('supplier_id', $inputs->supplier_id)->first();
                    $role = Role::where('name', $supplier->supplier_key)->where('guard_name', '=', 'sanctum')->first();
                    // dd($roles);
                    $guardInput = GuardInput::fromArray(['role_ids' => [$role->id]]);
                    $s_perm = $user->permissions
                        ->filter(fn ($perm) => str_starts_with($perm->name, Supplier::$prefix))
                        ->pluck('name')
                        ->unique()
                        ->toArray();
                    $allMatchingPermissions = Permission::whereIn('name', $s_perm)->get();

                    foreach ($allMatchingPermissions as $permission) {
                        // Detach directly from pivot table regardless of guard
                        $user->permissions()->detach($permission->id);
                    }
                    $this->guardsService->assignRole($guardInput, $inputs->tenant_name, $user->id);

                    $user->supplier_supplier_id = $inputs->supplier_id;
                }
            } elseif ($inputs->supplier_id == 0) {
                $s_perm = $user->permissions
                    ->filter(fn ($perm) => str_starts_with($perm->name, Supplier::$prefix))
                    ->pluck('name')
                    ->unique()
                    ->toArray();
                $allMatchingPermissions = Permission::whereIn('name', $s_perm)->get();
                foreach ($allMatchingPermissions as $permission) {
                    // Detach directly from pivot table regardless of guard
                    $user->permissions()->detach($permission->id);
                }
                $user->supplier_supplier_id = null;
            }

            // Assign role if available
            elseif (! empty($inputs->role_id)) {
                if ($inputs->role_id != 0) {
                    $guardInput = GuardInput::fromArray(['role_ids' => [$inputs->role_id]]);
                    $this->guardsService->assignRole($guardInput, $inputs->tenant_name, $user->id);
                }
            }
            if ($inputs->role_id == 0) {
                foreach ($user->getPermissionsViaRoles() as $permission) {
                    $name = trim((string) $permission->name);

                    if (substr($name, 0, 2) !== Supplier::$prefix) {
                        $user->permissions()->detach($permission->id);
                    }
                }

                $user->roles()->detach();
            }

            $user->save();
            $this->syncUserProductMainCategoryPivots($user, $inputs);

            // --- STORE GROUPS ---
            if (isset($inputs->store_group_id)) {
                $storeGroupIds = collect(is_array($inputs->store_group_id) ? $inputs->store_group_id : [$inputs->store_group_id])
                    ->filter(fn ($v) => $v !== null && $v !== '' && $v !== 'null')
                    ->map(fn ($v) => is_numeric($v) ? (int) $v : 0)
                    ->filter(fn ($v) => $v > 0)
                    ->unique()
                    ->values()
                    ->all();
                $user->storeGroups()->sync($storeGroupIds);
            }

            // --- STORES ---
            if (isset($inputs->store_id)) {
                // Inline normalize: accept scalar/array, drop null/blank/'null', cast to int, >0, unique
                $storeIds = collect(is_array($inputs->store_id) ? $inputs->store_id : [$inputs->store_id])
                    ->filter(fn ($v) => $v !== null && $v !== '' && $v !== 'null')
                    ->map(fn ($v) => is_numeric($v) ? (int) $v : 0)
                    ->filter(fn ($v) => $v > 0)
                    ->unique()
                    ->values();

                if ($storeIds->isEmpty()) {
                    // Field present but empty ⇒ remove all existing rows
                    $user->stores()->delete();
                } else {
                    // Delete any rows not in the new set
                    $user->stores()->whereNotIn('store_store_id', $storeIds)->delete();

                    // Upsert each requested row
                    foreach ($storeIds as $sid) {
                        $user
                            ->stores()
                            ->updateOrCreate(
                                ['user_id' => $user->id, 'store_store_id' => $sid],
                                ['user_id' => $user->id, 'store_store_id' => $sid],
                            );
                    }
                }
            }

            // --- DEPARTMENTS ---
            if (isset($inputs->dept_id)) {
                // Inline normalize: accept scalar/array, drop null/blank/'null', cast to int, >0, unique
                $deptIds = collect(is_array($inputs->dept_id) ? $inputs->dept_id : [$inputs->dept_id])
                    ->filter(fn ($v) => $v !== null && $v !== '' && $v !== 'null')
                    ->map(fn ($v) => is_numeric($v) ? (int) $v : 0)
                    ->filter(fn ($v) => $v > 0)
                    ->unique()
                    ->values();

                if ($deptIds->isEmpty()) {
                    // Field present but empty ⇒ remove all existing rows
                    $user->depts()->delete();
                } else {
                    // Delete any rows not in the new set
                    $user->depts()->whereNotIn('dept_id', $deptIds)->delete();

                    // Upsert each requested row
                    foreach ($deptIds as $did) {
                        $user
                            ->depts()
                            ->updateOrCreate(
                                ['user_id' => $user->id, 'dept_id' => $did],
                                ['user_id' => $user->id, 'dept_id' => $did],
                            );
                    }
                }
            }
            // ── 通知設定（UserNotificationApi：hasOne）────────────────────────
            // 1) 何か一つでも入力が来たら payload を組み立てる（空文字は null にして上書き）
            $notifProvided =
              isset($inputs->teams_guid) ||
              isset($inputs->teams_channel_id) ||
              isset($inputs->zooms_webhook_url) ||
              isset($inputs->zooms_token_code);

            if ($notifProvided) {
                $payload = [
                    'teams_guid' => ($inputs->teams_guid ?? null) !== '' ? $inputs->teams_guid : null,
                    'teams_channel_id' => ($inputs->teams_channel_id ?? null) !== '' ? $inputs->teams_channel_id : null,
                    'zooms_webhook_url' => ($inputs->zooms_webhook_url ?? null) !== '' ? $inputs->zooms_webhook_url : null,
                    'zooms_token_code' => ($inputs->zooms_token_code ?? null) !== '' ? $inputs->zooms_token_code : null,
                ];

                // 全て null なら行を削除（「全消し」要求とみなす）
                $allNull = collect($payload)->every(fn ($v) => $v === null);

                if ($allNull) {
                    if ($user->notificationApi) {
                        $user->notificationApi()->delete();
                    }
                } else {
                    // 暗号化はモデルの saving フックに任せる
                    $user->notificationApi()->updateOrCreate([], $payload);
                }
            }
            // 強制ログアウト
            $user->tokens()->delete();
            if (! empty($inputs->role_id) && $inputs->role_id != 0) {
                $reset_roles = true;
                // ロールを全部リセット
                $user->roles()->detach();
            }
            DB::commit();
            DB::afterCommit(function () use ($user) {
                $this->clearUserNotificationCache($user->id);
            });
            // Commitの外の理由はGuardRepositoryにもCommitがあるため
            if ($reset_roles) {
                $role_ids[] = $inputs->role_id;
                $assignInput = GuardInput::fromArray([
                    'role_ids' => $role_ids,
                ]);
                $assign_roles = $this->guardsRepository->assignRole($assignInput, $inputs->tenant_name, $user->id);
            }
            $userId = $user->login_id;

            $data = [
                'user_id' => $userId,
            ];
            $this->addRecentActivity('ユーザーを更新しました', [], null, $user);

            return $data;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Remove the specified user resource from storage.
     *
     * @return array|Exception
     */
    public function destroy(UserInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $user = User::findOrFail($id);
            $userId = $user->login_id;
            $user->del_flag = User::STATUS_DELETED;
            $user->save();
            // 強制ログアウト
            $user->tokens()->delete();
            DB::commit();
            DB::afterCommit(function () use ($user) {
                $this->clearUserNotificationCache($user->id);
            });
            $data = [
                'user_id' => $userId,
            ];
            $this->addRecentActivity('ユーザーを削除しました', [], null, $user);

            return $data;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Bulk import user records with duplicate check by login_id.
     * Aborts the whole import if a non-existent value is specified.
     *
     * @param  array  $inputs  Array of stdClass|array items with keys:
     *                         login_id, password?, user_name?, tenant_id?, note?, supplier_name?
     * @return array|Exception
     */
    public function bulk_import(array $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            // -------- Preflight validation (NO transaction yet) --------
            // Normalize to arrays for convenience
            $rows = array_map(function ($it) {
                return is_array($it) ? $it : (array) $it;
            }, $inputs);

            // 0) Empty payload check
            if (empty($rows)) {
                throw new InvalidArgumentException('Import payload is empty.');
            }

            // 1) Required: login_id presence
            $missingLoginIdIdx = [];
            foreach ($rows as $i => $row) {
                if (! isset($row['login_id']) || $row['login_id'] === '') {
                    $missingLoginIdIdx[] = $i + 1; // 1-based row index for UX
                }
            }
            if ($missingLoginIdIdx) {
                throw ValidationException::withMessages([
                    'login_id' => ['Missing login_id at rows: '.implode(', ', $missingLoginIdIdx)],
                ]);
            }

            // 2) Duplicate login_id inside the batch (self-dup)
            $loginIds = array_column($rows, 'login_id');
            $dupsInBatch = collect($loginIds)->groupBy(fn ($v) => $v)->filter(fn ($g) => $g->count() > 1)->keys()->all();
            if (! empty($dupsInBatch)) {
                throw ValidationException::withMessages([
                    'login_id' => ['Duplicate login_id(s) in the import file: '.implode(', ', $dupsInBatch)],
                ]);
            }

            // 3) Supplier name existence
            $supplierNames = array_values(
                array_unique(array_filter(array_column($rows, 'supplier_name') ?? [], fn ($v) => $v !== null && $v !== '')),
            );
            $suppliers = collect();
            if (! empty($supplierNames)) {
                $suppliers = Supplier::active()->whereIn('supplier_name', $supplierNames)->get()->keyBy('supplier_name');
                $missingSuppliers = array_values(array_diff($supplierNames, $suppliers->keys()->all()));
                if (! empty($missingSuppliers)) {
                    // Abort BEFORE doing any writes
                    throw ValidationException::withMessages([
                        'supplier_name' => [
                            '存在しない業者が指定されています: '.implode(', ', $missingSuppliers),
                            'Non-existent supplier(s) specified: '.implode(', ', $missingSuppliers),
                        ],
                    ]);
                }
            }

            // Department check
            $depts = collect();
            $deptNames = array_values(
                array_unique(array_filter(array_column($rows, 'dept_name') ?? [], fn ($v) => $v !== null && $v !== '')),
            );
            if (! empty($deptNames)) {
                $depts = Dept::active()->whereIn('dept_name', $deptNames)->get()->keyBy('dept_name');
                $missingDepts = array_values(array_diff($deptNames, $depts->keys()->all()));
                if (! empty($missingDepts)) {
                    throw ValidationException::withMessages([
                        'dept_name' => [
                            '存在しない部門が指定されています: '.implode(', ', $missingDepts),
                            'Non-existent department(s) specified: '.implode(', ', $missingDepts),
                        ],
                    ]);
                }
            }

            // 4) (Optional) Tenant existence check if you want it strict — uncomment if needed
            /*
    $tenantIds = array_values(array_unique(array_filter(array_map(fn($r) => $r['tenant_id'] ?? null, $rows), fn($v) => $v !== null && $v !== '')));
    if (!empty($tenantIds)) {
            $tenants = Tenant::whereIn('tenant_id', $tenantIds)->pluck('tenant_id')->all();
            $missingTenants = array_values(array_diff($tenantIds, $tenants));
            if (!empty($missingTenants)) {
              throw ValidationException::withMessages([
                'tenant_id' => [
                  '存在しないテナントが指定されています: ' . implode(', ', $missingTenants),
                  'Non-existent tenant(s) specified: ' . implode(', ', $missingTenants),
                ],
              ]);
            }
    }
    */

            // -------- Main transaction --------
            DB::beginTransaction();

            // Existing users for update/skip decision
            $existingUsers = User::active()->whereIn('login_id', $loginIds)->get()->keyBy('login_id');

            $insert = [];
            $update = [];
            $skipped = []; // only used for "no change" cases

            foreach ($rows as $row) {
                $loginId = $row['login_id'];
                $tenantId = ($row['tenant_id'] ?? '') === '' ? null : $row['tenant_id'];

                // Because we pre-validated, supplier_name must exist when provided
                $supplierId = null;
                if (! empty($row['supplier_name'])) {
                    $supplierId = $suppliers[$row['supplier_name']]->supplier_id ?? null;

                    // Safety net inside the loop (should never trigger due to preflight)
                    if ($supplierId === null) {
                        throw ValidationException::withMessages([
                            'supplier_name' => ["Non-existent supplier specified for login_id {$loginId}: ".$row['supplier_name']],
                        ]);
                    }
                }

                $newUserData = [
                    'login_id' => $loginId,
                    'password' => $row['password'] ?? '',
                    'user_name' => $row['user_name'] ?? '',
                    'tenant_id' => $tenantId,
                    'note' => $row['note'] ?? '',
                    'supplier_supplier_id' => $supplierId,
                ];

                if (isset($existingUsers[$loginId])) {
                    $existing = $existingUsers[$loginId];

                    // Decide if anything changed (your original logic: password always counts as change)
                    $diff = false;
                    foreach ($newUserData as $key => $val) {
                        if ($key === 'password') {
                            // preserve original behavior
                            $diff = true;
                            break;
                        }
                        if ($val != $existing->$key) {
                            $diff = true;
                            break;
                        }
                    }

                    if ($diff) {
                        $update[] = [
                            'id' => $existing->id,
                            ...$newUserData,
                            'updated_at' => now(),
                        ];
                    } else {
                        $skipped[] = [
                            'login_id' => $loginId,
                            'reason' => 'No changes detected; skipped.',
                        ];
                    }
                } else {
                    $insert[] = $newUserData + [
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }

            if (! empty($insert)) {
                User::insert($insert);
            }

            foreach ($update as $userUpdate) {
                $id = $userUpdate['id'];
                unset($userUpdate['id']);
                User::where('id', $id)->update($userUpdate);
            }

            DB::commit();

            $this->addRecentActivity('ユーザーをインポートしました');

            return [
                'summary' => [
                    'total' => count($rows),
                    'inserted' => count($insert),
                    'updated' => count($update),
                    'skipped' => count($skipped), // "no change" cases
                ],
                'skipped_details' => $skipped,
            ];
        } catch (\Throwable $ex) {
            DB::rollBack();

            // You can rethrow, or return a consistent error payload for your API layer
            return $ex;
        }
    }

    /**
     * CSV header => field key mapping for export. Same format as ImportUserData::getCsvHeaderMapping()
     * so exported CSV can be re-imported with app:import-user-data.
     *
     * @return array<string, string> [ 'ログインID' => 'login_id', ... ]
     */
    private function getExportCsvHeaderMapping(): array
    {
        $mapping = [
            'ログインID' => 'login_id',
            'パスワード' => 'password',
            '氏名' => 'user_name',
            'メールアドレス' => 'email',
            'ロール' => 'role',
            '備考' => 'note',
            '担当店舗コード' => 'store_cd',
            '担当店舗名' => 'store_name',
            'サプライヤー' => 'supplier_name',
        ];
        for ($i = 1; $i <= 10; $i++) {
            $mapping['メインカテゴリ―'.$i] = 'product_main_category_'.$i;
        }
        for ($i = 1; $i <= 30; $i++) {
            $mapping['担当部門'.$i] = 'dept_name_'.$i;
        }

        return $mapping;
    }

    /**
     * Export user data as CSV in the same format as ImportUserData (app:import-user-data).
     * Columns: ログインID, パスワード, 氏名, メールアドレス, ロール, 備考, 担当店舗コード, 担当店舗名, サプライヤー,
     * メインカテゴリ―1..10, 担当部門1..30. Password is exported empty for security.
     *
     * @throws \Throwable If the export fails
     */
    public function exportCsv(UserInput $inputs): StreamedResponse
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $columnMapping = $this->getExportCsvHeaderMapping();
        $csvHeaders = array_keys($columnMapping);

        $users = User::with([
            'stores' => function ($query) {
                $query->select(['user_store_id', 'user_id', 'store_store_id'])->with([
                    'store' => function ($query) {
                        $query->select(['store_id', 'store_cd', 'store_name']);
                    },
                ]);
            },
            'roles',
            'supplier',
            'depts' => function ($query) {
                $query->select(['dept_user_id', 'user_id', 'dept_id'])->with([
                    'dept' => function ($query) {
                        $query->select(['dept_id', 'dept_name']);
                    },
                ]);
            },
            'productMainCategories' => function ($query) {
                $query->select(['product_main_categories.id', 'name']);
            },
        ])
            ->active()
            ->get();

        $file_name = FilenameMap::User->label();
        $headers = [
            'Content-Type' => 'text/csv; charset=Shift_JIS',
            'Content-Disposition' => 'attachment; filename*=UTF-8\'\''.rawurlencode($file_name),
            'Access-Control-Expose-Headers' => 'Content-Disposition',
            'Content-Transfer-Encoding' => 'binary',
        ];
        $this->addRecentActivity('ユーザーを書き出しました');

        return Response::stream(
            function () use ($users, $csvHeaders, $columnMapping) {
                $handle = fopen('php://output', 'w');
                stream_filter_append($handle, 'convert.iconv.UTF-8/SJIS-win', STREAM_FILTER_WRITE);

                fputcsv($handle, $csvHeaders);

                foreach ($users as $user) {
                    $row = [];
                    $mainCategoryNames = $user->productMainCategories->pluck('name')->values()->all();
                    $deptNames = $user->depts->pluck('dept.dept_name')->filter()->values()->all();
                    $firstStore = $user->stores->first();
                    $storeCd = $firstStore?->store?->store_cd ?? '';
                    $storeName = $firstStore?->store?->store_name ?? '';
                    $roleName = $user->roles->first()?->name ?? '';
                    $emailRaw = $user->getRawOriginal('email');
                    $email = ($emailRaw !== null && $emailRaw !== '') ? (string) $user->decryptPayload($emailRaw) : '';

                    foreach ($csvHeaders as $header) {
                        $field = $columnMapping[$header] ?? '';
                        $value = match (true) {
                            $field === 'login_id' => $user->login_id ?? '',
                            $field === 'password' => '', // never export password
                            $field === 'user_name' => $user->user_name ?? '',
                            $field === 'email' => $email,
                            $field === 'role' => $roleName,
                            $field === 'note' => $user->note ?? '',
                            $field === 'store_cd' => $storeCd,
                            $field === 'store_name' => $storeName,
                            $field === 'supplier_name' => optional($user->supplier)->supplier_name ?? '',
                            default => '',
                        };
                        if (str_starts_with($field, 'product_main_category_')) {
                            $idx = (int) substr($field, 22);
                            $value = $mainCategoryNames[$idx - 1] ?? '';
                        }
                        if (str_starts_with($field, 'dept_name_')) {
                            $idx = (int) substr($field, 9);
                            $value = $deptNames[$idx - 1] ?? '';
                        }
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
     * Sync user_has_product_main_categories. {@see User::dynamicFormMainCategories()} is a constrained
     * view of the same BelongsToMany as {@see User::productMainCategories()}; running its sync()
     * after the full sync removes pivot rows not in the dynamic subset (e.g. drops non-dynamic IDs).
     * Order: dynamic subset first, then full product main category list.
     */
    protected function syncUserProductMainCategoryPivots(User $user, UserInput $inputs): void
    {
        $normalize = static function (mixed $raw): array {
            if ($raw === null || $raw === '' || $raw === []) {
                return [];
            }
            $items = is_string($raw)
                ? collect(explode(',', $raw))
                : collect($raw);

            return $items
                ->filter(static fn ($v) => $v !== null && $v !== '' && $v !== 'null')
                ->map(static fn ($v) => trim((string) $v))
                ->filter(static fn ($v) => $v !== '' && ctype_digit($v))
                ->map(static fn ($v) => (int) $v)
                ->unique()
                ->values()
                ->all();
        };

        if ($inputs->dynamic_form_main_category_id) {
            $user->dynamicFormMainCategories()->sync($normalize($inputs->dynamic_form_main_category_id));
        }
        if ($inputs->product_main_category_id) {
            $user->productMainCategories()->sync($normalize($inputs->product_main_category_id));
        }
    }

    public function reset_passsword(UserInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $user = User::findOrFail($id);
            if (! Hash::check($inputs->current_password, $user->password)) {
                return new Exception('現在のパスワードが正しくありません。', 422);
            }
            if (! empty($inputs->password)) {
                $user->password = $inputs->password;
                $user->save();
            }
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Get a list of users with their online status.
     *
     * @return Collection
     */
    public function getOnlineUsers()
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        // Fetch all active users
        return User::select(['id', 'user_name', 'last_login_at', 'last_activity_at'])
            ->active()
            ->orderBy('last_activity_at', 'desc')
            ->get()
            ->map(function ($user) {
                $isOnline = $user->last_activity_at && $user->last_activity_at->diffInMinutes(now()) < 5;
                $user->is_online = $isOnline;
                $user->last_activity_at_human = $user->last_activity_at ? $user->last_activity_at->diffForHumans() : 'N/A';

                return $user;
            });
    }
}
