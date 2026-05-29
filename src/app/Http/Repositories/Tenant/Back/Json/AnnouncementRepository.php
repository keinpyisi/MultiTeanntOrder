<?php

namespace App\Http\Repositories\Tenant\Back\Json;

use App\Enums\DISK;
use App\Enums\NotiType;
use App\Enums\Permission;
use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\AnnouncementInput;
use App\Http\Jobs\TenantNotificationJob;
use App\Http\Traits\TenantNotificationTrait;
use App\Http\Traits\TracksActivityTrait;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\Announcement;
use App\Models\Tenant\Back\TenantNotification;
use App\Models\Tenant\Back\User;
use App\Models\Tenant\Back\UserAnnouncement;
use App\Support\AnnouncementCache;
use App\Support\PerformanceProfiler;
use App\Support\UserPermissionCache;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AnnouncementRepository
{
    use TenantNotificationTrait;
    use TracksActivityTrait;
    use UtalityTraits;

    public function index(AnnouncementInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        try {
            // Extract and normalize input parameters
            $keyword = trim((string) ($inputs->keyword ?? ''));
            $onlyAlone = (bool) ($inputs->only_standalone ?? false);
            $sortField = $inputs->sort_by ?? 'start_date'; // Use consistent default
            $sortOrder = strtolower($inputs->sort_order ?? 'desc'); // Use consistent default
            $sortOrder = in_array($sortOrder, ['desc', 'asc']) ? $sortOrder : 'desc';
            $page = (int) ($inputs->page ?? 1);
            $product_main_category_id = $inputs->product_main_category_id;
            $is_published = $inputs->is_published;
            $master = filter_var($inputs->master ?? false, FILTER_VALIDATE_BOOLEAN);

            // Handle per_page logic consistently
            $defaultPerPage = TenantContext::get(TenantContextKey::SETTINGS->value)['per_page'] ?? 5;
            $perPageRaw = $inputs->per_page ?? $defaultPerPage;

            if (is_string($perPageRaw) && strtolower($perPageRaw) === 'all') {
                $perPage = null;
            } else {
                $perPage = filter_var($perPageRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: $defaultPerPage;
            }

            // Build cache key
            $tenant = current_tenant() ?? 'default';
            $keyTail = sprintf(
                'tenant:%s:index:q:%s:alone:%d:sort:%s:%s:page:%d:pp:%s:pmci:%d:vis:%s:master:%d',
                $tenant,
                $keyword !== '' ? md5($keyword) : 'none',
                $onlyAlone ? 1 : 0,
                $sortField,
                $sortOrder,
                $page,
                $perPage ?? 'all',
                (int) ($product_main_category_id ?? 0),
                $is_published === null ? 'all' : ($is_published ? '1' : '0'),
                $master ? 1 : 0
            );

            return AnnouncementCache::remember($keyTail, function () use (
                $keyword,
                $onlyAlone,
                $sortField,
                $sortOrder,
                $perPage,
                $product_main_category_id,
                $is_published,
                $master
            ) {
                /** @var Builder $query */
                $query = Announcement::query()->where('del_flag', false);

                // Apply keyword search with proper grouping
                if ($keyword !== '') {
                    $escapedKeyword = addcslashes($keyword, '%_\\');
                    $query->where(function ($q) use ($escapedKeyword) {
                        $q->where('title', 'LIKE', "%{$escapedKeyword}%")
                            ->orWhere('content', 'LIKE', "%{$escapedKeyword}%");
                    });
                }

                // Apply product main category filter (logged-in user's PMC context) — not for full master list
                if (! $master && $product_main_category_id) {
                    $query->where(function ($q) use ($product_main_category_id) {
                        $q->whereJsonContains('created_user_product_main_categories_id', (int) $product_main_category_id)
                            ->orWhereJsonContains('updated_user_product_main_categories_id', (int) $product_main_category_id);
                    });
                }

                // Apply visibility filter if needed
                if ($is_published !== null) {
                    $query->where('is_published', $is_published);
                }

                // Apply only standalone filter if needed
                if ($onlyAlone) {
                    $query->where('is_standalone', true); // Adjust column name as needed
                }

                // Apply sorting
                $query->orderBy($sortField, $sortOrder);

                // Execute query and transform results
                if ($perPage) {
                    $results = $query->paginate($perPage);
                    $results->getCollection()->transform(function ($item) {
                        if (is_numeric($item->announcement_id)) {
                            $item->announcement_id = (int) $item->announcement_id;
                        }

                        return $item;
                    });
                } else {
                    $results = $query->get()->map(function ($item) {
                        if (is_numeric($item->announcement_id)) {
                            $item->announcement_id = (int) $item->announcement_id;
                        }

                        return $item;
                    });
                }

                return $results;
            });

        } catch (Exception $ex) {
            throw $ex;
        }
    }

    public function store(AnnouncementInput $inputs, string $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            $announcement = new Announcement;
            $announcement->title = $inputs->title;
            $announcement->content = $inputs->content ?? '';
            $announcement->start_date = $inputs->start_date ? Carbon::parse($inputs->start_date, 'Asia/Tokyo') : now('Asia/Tokyo');
            $announcement->end_date = $inputs->end_date ? Carbon::parse($inputs->end_date, 'Asia/Tokyo') : null;
            $announcement->importance = $inputs->importance ?? 'normal';
            $announcement->is_published = $inputs->is_published ?? true;
            $announcement->target_type = $inputs->target_type;
            $announcement->send_notification = $inputs->send_notification ?? false;
            $announcement->store_group_ids = $inputs->target_type === 'store_group' ? ($inputs->store_group_ids ?? []) : null;
            $announcement->user_ids = $inputs->target_type === 'user' ? ($inputs->user_ids ?? []) : null;
            $user = current_user();
            $announcement->created_by = $user->user_name ?? null;
            $announcement->updated_by = $user->user_name ?? null;
            $announcement->created_user_id = $user->id ?? null;
            $announcement->updated_user_id = $user->id ?? null;

            $pmcIds = null;
            if ($user && method_exists($user, 'productMainCategories')) {
                $pmcIds = $user->productMainCategories()->get()->pluck('id')->filter()->map(fn ($v) => (int) $v)->unique()->values()->all();
            }
            $announcement->created_user_product_main_categories_id = $pmcIds;
            $announcement->updated_user_product_main_categories_id = $pmcIds;

            $announcement->save();

            // Handle file attachments
            $this->handleAttachments($announcement);

            // Handle targeting logic
            if ($inputs->target_type === 'everyone') {
                $userIds = User::active()->pluck('id');
                $this->insertUserAnnouncements($announcement->announcement_id, $userIds);
            } elseif ($inputs->target_type === 'store_group' && ! empty($inputs->store_group_ids)) {
                $userIds = User::active()->whereHas('stores.store', function ($q) use ($inputs) {
                    $q->whereIn('store_group_store_group_id', $inputs->store_group_ids)
                        ->where('del_flag', false);
                })->pluck('id');

                $this->insertUserAnnouncements($announcement->announcement_id, $userIds);
            } elseif ($inputs->target_type === 'user' && ! empty($inputs->user_ids)) {
                $this->insertUserAnnouncements($announcement->announcement_id, collect($inputs->user_ids));
            }

            DB::commit();

            // Only dispatch notification if send_notification is explicitly true
            if ($announcement->send_notification) {
                $this->dispatchNotificationIfImmediate($announcement, $inputs, $tenant_name);
            }
            AnnouncementCache::bump();
            $this->addRecentActivity('お知らせを作成しました', [], null, $announcement);

            return $announcement;
        } catch (Exception $ex) {
            DB::rollBack();
            throw $ex;
        }
    }

    /**
     * Helper to insert user announcements.
     *
     * @param  int  $announcementId
     * @param  Collection  $userIds
     */
    private function insertUserAnnouncements($announcementId, $userIds)
    {
        $now = now();
        $data = $userIds->map(fn ($userId) => [
            'announcement_announcement_id' => $announcementId,
            'user_id' => $userId,
            'is_read' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ])->toArray();

        // Use insertOrIgnore or chunks if needed, but here simple insert for now
        foreach (array_chunk($data, 500) as $chunk) {
            DB::table('user_announcements')->insert($chunk);
        }
    }

    /**
     * Handle multipart file uploads for an announcement.
     * Stores new files and merges metadata with existing attachments.
     */
    private function handleAttachments(Announcement $announcement): void
    {
        $uploadedFiles = request()->file('attachments') ?? [];
        if (empty($uploadedFiles)) {
            return;
        }
        if (! is_array($uploadedFiles)) {
            $uploadedFiles = [$uploadedFiles];
        }

        $existing = $announcement->attachments ?? [];
        $newMeta = [];

        foreach ($uploadedFiles as $file) {
            if (! $file || ! $file->isValid()) {
                continue;
            }

            try {
                $dir = "announcements/{$announcement->announcement_id}";
                $uploadResult = $this->upload(
                    file: $file,
                    directory: $dir,
                    filename: $file->getClientOriginalName(),
                    disk: DISK::BACKEND->value,
                    bypassSqlite: true
                );

                if ($uploadResult['success'] ?? false) {
                    $newMeta[] = [
                        'name' => $uploadResult['original_name'],
                        'path' => $uploadResult['path'],
                        'mime' => $uploadResult['mime_type'],
                        'size' => $uploadResult['size'],
                    ];
                }
            } catch (Exception $e) {
                // Log and skip if a file fails (e.g., exceeds size limits)
                log_message('Announcement attachment upload failed: '.$e->getMessage());
            }
        }

        if (! empty($newMeta)) {
            $announcement->attachments = array_merge($existing, $newMeta);
            $announcement->save();
        }
    }

    public function show(AnnouncementInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            return Announcement::with('userAnnouncements.user.stores.store')->findOrFail($id);
        } catch (Exception $ex) {
            throw $ex;
        }
    }

    public function update(AnnouncementInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $announcement = Announcement::findOrFail($id);

            if (isset($inputs->title)) {
                $announcement->title = $inputs->title;
            }
            if (request()->exists('content')) {
                $announcement->content = $inputs->content ?? '';
            }
            if (isset($inputs->start_date)) {
                $announcement->start_date = Carbon::parse($inputs->start_date, 'Asia/Tokyo');
            }
            if (isset($inputs->end_date)) {
                $announcement->end_date = Carbon::parse($inputs->end_date, 'Asia/Tokyo');
            }
            if (isset($inputs->importance)) {
                $announcement->importance = $inputs->importance;
            }
            if (isset($inputs->is_published)) {
                $announcement->is_published = $inputs->is_published;
            }
            if (isset($inputs->target_type)) {
                $announcement->target_type = $inputs->target_type;
            }
            if (isset($inputs->store_group_ids)) {
                $announcement->store_group_ids = $inputs->store_group_ids;
            }
            if (isset($inputs->user_ids)) {
                $announcement->user_ids = $inputs->user_ids;
            }
            if (isset($inputs->send_notification)) {
                $announcement->send_notification = $inputs->send_notification;
            }
            $user = current_user();
            $announcement->updated_by = $user->user_name ?? null;
            $announcement->updated_user_id = $user->id ?? null;

            if ($user && method_exists($user, 'productMainCategories')) {
                $announcement->updated_user_product_main_categories_id = $user->productMainCategories()->get()->pluck('id')->filter()->map(fn ($v) => (int) $v)->unique()->values()->all();
            }

            // Clear irrelevant targeted IDs if target type is updated
            if ($announcement->target_type === 'everyone') {
                $announcement->store_group_ids = null;
                $announcement->user_ids = null;
            } elseif ($announcement->target_type === 'store_group') {
                $announcement->user_ids = null;
            } elseif ($announcement->target_type === 'user') {
                $announcement->store_group_ids = null;
            }

            $announcement->save();

            // Handle file deletions
            if (isset($inputs->deleted_attachment_paths) && is_array($inputs->deleted_attachment_paths)) {
                $existing = $announcement->attachments ?? [];
                $kept = [];
                foreach ($existing as $att) {
                    if (! in_array($att['path'] ?? '', $inputs->deleted_attachment_paths)) {
                        $kept[] = $att;
                    } else {
                        try {
                            Storage::disk(DISK::BACKEND->value)->delete($att['path']);
                        } catch (Exception $e) {
                        }
                    }
                }
                $announcement->attachments = empty($kept) ? null : $kept;
                $announcement->save();
            }

            // Handle file attachments (merge with existing)
            $this->handleAttachments($announcement);

            // If targeting changed or provided, refresh targets
            if (isset($inputs->target_type) || isset($inputs->store_group_ids) || isset($inputs->user_ids)) {
                DB::table('user_announcements')->where('announcement_announcement_id', $announcement->announcement_id)->delete();

                if ($announcement->target_type === 'everyone') {
                    $userIds = User::active()->pluck('id');
                    $this->insertUserAnnouncements($announcement->announcement_id, $userIds);
                } elseif ($announcement->target_type === 'store_group' && ! empty($inputs->store_group_ids)) {
                    $userIds = User::active()->whereHas('stores.store', function ($q) use ($inputs) {
                        $q->whereIn('store_group_store_group_id', $inputs->store_group_ids)
                            ->where('del_flag', false);
                    })->pluck('id');

                    $this->insertUserAnnouncements($announcement->announcement_id, $userIds);
                } elseif ($announcement->target_type === 'user' && ! empty($inputs->user_ids)) {
                    $this->insertUserAnnouncements($announcement->announcement_id, collect($inputs->user_ids));
                }
            }
            DB::commit();

            // Only dispatch notification if send_notification is explicitly true
            if ($announcement->send_notification) {
                $this->dispatchNotificationIfImmediate($announcement, $inputs, $tenant_name);
            }
            AnnouncementCache::bump();
            $this->addRecentActivity('お知らせを更新しました', [], null, $announcement);

            return $announcement;
        } catch (Exception $ex) {
            DB::rollBack();
            throw $ex;
        }
    }

    public function destroy(AnnouncementInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $announcement = Announcement::findOrFail($id);
            $announcement->delete();
            DB::commit();
            AnnouncementCache::bump();
            $this->addRecentActivity('お知らせを削除しました', [], null, $announcement);

            return ['announcement_id' => $id];
        } catch (Exception $ex) {
            DB::rollBack();
            throw $ex;
        }
    }

    /**
     * Fetch announcements targeted at the specified user.
     *
     * @return Announcement[]|LengthAwarePaginator|Exception
     */
    public function myAnnouncements(int $userId, int $perPage = 5)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $page = request('page', 1);

            return AnnouncementCache::uremember($userId, "my:p{$perPage}:pg{$page}", function () use ($userId, $perPage) {
                // Check if user is admin - they should see all announcements but their own read status
                $isAdmin = has_any_permission([Permission::ADMIN]);

                $query = Announcement::query()
                    ->from('announcements as a')
                    ->select('a.*')
                    // Check read status using a subquery instead of a direct join to avoid duplicate rows
                    ->addSelect([
                        'is_read' => DB::table('user_announcements as ua')
                            ->select('is_read')
                            ->whereColumn('ua.announcement_announcement_id', 'a.announcement_id')
                            ->where('ua.user_id', $userId)
                            ->limit(1),
                    ])
                    ->published();

                // Regular users see announcements targeted at 'everyone' OR where they specifically have a mapping record
                if (! $isAdmin) {
                    $query->where(function ($q) use ($userId) {
                        $q->where('a.target_type', 'everyone')
                            ->orWhereExists(function ($sub) use ($userId) {
                                $sub->select(DB::raw(1))
                                    ->from('user_announcements as ua')
                                    ->whereColumn('ua.announcement_announcement_id', 'a.announcement_id')
                                    ->where('ua.user_id', $userId);
                            });
                    });
                }

                // Subquery returns null if no row, so we order using COALESCE
                return $query->orderBy(DB::raw('COALESCE((
                    SELECT is_read 
                    FROM user_announcements 
                    WHERE announcement_announcement_id = a.announcement_id AND user_id = '.(int) $userId.' 
                    LIMIT 1
                ), false)'), 'asc')
                    ->orderByRaw("CASE 
                        WHEN importance = 'high' THEN 1 
                        WHEN importance = 'medium' THEN 2 
                        WHEN importance = 'low' THEN 3 
                        WHEN importance = 'info' THEN 4 
                        ELSE 5 
                    END ASC")
                    ->orderBy(DB::raw('COALESCE(a.start_date, a.created_at)'), 'desc')
                    ->paginate($perPage);
            });
        } catch (Exception $ex) {
            throw $ex;
        }
    }

    /**
     * Mark an announcement as read for the specified user.
     *
     * @return UserAnnouncement|Exception
     */
    public function markAsRead(int $announcementId, int $userId)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            $result = UserAnnouncement::updateOrCreate(
                ['announcement_announcement_id' => $announcementId, 'user_id' => $userId],
                ['is_read' => true, 'read_at' => now()]
            );
            AnnouncementCache::ubump($userId);

            // Mark the corresponding system notifications as read
            $notificationIds = TenantNotification::where('meta->announcement_id', $announcementId)
                ->pluck('id')
                ->toArray();

            if (! empty($notificationIds)) {
                $this->tnMarkRead($notificationIds, $userId);
            }

            DB::commit();

            return $result;
        } catch (Exception $ex) {
            DB::rollBack();
            throw $ex;
        }
    }

    /**
     * Dispatch notification if start_date is null or <= now.
     */
    protected function dispatchNotificationIfImmediate(Announcement $announcement, AnnouncementInput $inputs, string $tenant_name)
    {
        // Only if it's currently published
        if (! $announcement->is_published) {
            return;
        }

        // Only if it has started
        if ($announcement->start_date && $announcement->start_date->copy()->setTimezone('Asia/Tokyo')->isFuture()) {
            return;
        }

        // Determine targets based on the inputs to avoid relying heavily on relation fetching here
        $userIds = [];
        $permissionNode = Permission::DASHBOARD_SHOW_ANNOUNCEMENT->value;

        if ($announcement->target_type === 'store_group' && ! empty($inputs->store_group_ids)) {
            $rawIds = User::active()->whereHas('stores.store', function ($q) use ($inputs) {
                $q->whereIn('store_group_store_group_id', $inputs->store_group_ids)
                    ->where('del_flag', false);
            })->pluck('id')->toArray();
        } elseif ($announcement->target_type === 'user' && ! empty($inputs->user_ids)) {
            $rawIds = User::active()->whereIn('id', $inputs->user_ids)->pluck('id')->toArray();
        } else {
            // "everyone" returns null, which creates a global tenant notification
            $rawIds = User::active()->pluck('id')->toArray();
        }

        foreach ($rawIds as $uId) {
            $allowed = UserPermissionCache::remember(
                (int) $uId,
                "PERMISSION::{$permissionNode}",
                function () use ($uId, $permissionNode) {
                    return any_user_has_permission(User::class, (int) $uId, $permissionNode);
                },
            );

            if ($allowed) {
                $userIds[] = (int) $uId;
            }
        }

        if (empty($userIds)) {
            return;
        }

        // Map importance to NotiType
        // 即時配信のダッシュボード通知は、常に「お知らせ」として扱う
        $type = NotiType::INFO;

        // Dispatch
        log_message("Dispatching immediate announcement '{$announcement->title}' to ".count($userIds)." users in tenant: {$tenant_name}");
        TenantNotificationJob::dispatch(
            $tenant_name,
            null, // No orderNo
            $userIds,
            $announcement->title,
            $type,
            ['announcement_id' => $announcement->announcement_id] // Extra meta
        );
    }
}
