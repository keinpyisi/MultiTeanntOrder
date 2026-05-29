<?php

namespace App\Http\Traits;

use App\Enums\NotiType;
use App\Enums\Permission;
use App\Models\Base\Tenant;
use App\Models\Tenant\Back\TenantNotification;
use App\Models\Tenant\Back\TenantNotificationRead;
use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

trait TenantNotificationTrait
{
    use DBTraits; // provides changeDB()
    use UtalityTraits;

    /**
     * Build a stable per-tenant cache key for notification "version" bumps.
     */
    protected function tnCacheKey(?string $tenantDb = null): string
    {
        $tenantDb = $tenantDb ?: DB::connection()->getDatabaseName();

        return "notif:ver:{$tenantDb}";
    }

    /**
     * Create a notification in the target tenant by slug.
     * - $options = ['title'=>?, 'type'=>?, 'user_id'=>?, 'meta'=>?]
     */
    /**
     * Create a notification in the target tenant by slug.
     * - $options = ['title'=>?, 'type'=>?(enum|string), 'user_id'=>?(int|null), 'meta'=>?]
     * - When user_id is null → tenant-wide (everyone sees it)
     */
    protected function tnCreateForTenantSlug(
        string $tenantSlug,
        string $message,
        NotiType $noti,
        int|array|null $user_id = null,
        array $options = [],
        ?string $order_no = null,
    ) {
        try {
            // ------------------------------------------------------------
            // A) Resolve tenant first (before transaction) + switch DB
            // ------------------------------------------------------------
            $tenant = Tenant::where('domain', $tenantSlug)->first(['id', 'database', 'domain']);
            if (! $tenant) {
                throw new Exception("Invalid tenant slug: {$tenantSlug}");
            }

            $this->changeDB($tenant->database);

            // IMPORTANT: start transaction AFTER DB switch
            DB::beginTransaction();

            // ------------------------------------------------------------
            // B) Merge options
            // ------------------------------------------------------------
            $opts = array_replace(
                [
                    'title' => null,
                    'type' => $noti,
                    'user_id' => $user_id,
                    'meta' => null,

                    // behavior (optional)
                    'refresh_created_at' => true, // if duplicate, move it to top
                    'reset_reads_on_update' => false, // if duplicate, make unread again
                ],
                $options,
            );

            // ------------------------------------------------------------
            // C) Normalize type
            // ------------------------------------------------------------
            $typeEnum = $opts['type'] instanceof NotiType ? $opts['type'] : NotiType::coerce($opts['type'], $noti);

            $toastrType = method_exists($typeEnum, 'toToastrType') ? $typeEnum->toToastrType() : $typeEnum->value;

            $title =
              $opts['title'] ??
              (method_exists($typeEnum, 'defaultTitle') ? $typeEnum->defaultTitle() : ucfirst((string) $toastrType));

            // ------------------------------------------------------------
            // D) Normalize user IDs
            // ------------------------------------------------------------
            $userIds = $opts['user_id'];
            if ($userIds === null) {
                $userIds = [null];
            } elseif (! is_array($userIds)) {
                $userIds = [(int) $userIds];
            }

            // ------------------------------------------------------------
            // E) Final message with order prefix
            // ------------------------------------------------------------
            $orderPrefix = $order_no !== null && trim($order_no) !== '' ? "【{$order_no}】" : '';
            $finalMessage = $orderPrefix.$message;

            // normalize meta for key builder
            $meta = is_array($opts['meta']) ? $opts['meta'] : [];

            // ------------------------------------------------------------
            // F) Hard dedupe (write-time)
            // ------------------------------------------------------------
            $created = [];

            foreach ($userIds as $uid) {
                $uid = $uid === null ? null : (int) $uid;

                // ✅ scope-safe dedupe key: include user scope in hash
                $dedupeKey = self::makeDedupeKey($toastrType, $title, $finalMessage, $meta, $uid);

                // ✅ IMPORTANT: also include user_id in the match condition
                // This prevents accidental collision between tenant-wide (null) and a user row.
                $match = [
                    'dedupe_key' => $dedupeKey,
                    'user_id' => $uid, // scope guard
                ];

                $payload = [
                    'type' => $toastrType,
                    'title' => $title,
                    'message' => $finalMessage,
                    'meta' => $opts['meta'], // keep null/array as passed
                ];

                // on update, optionally bump created_at
                if (! empty($opts['refresh_created_at'])) {
                    $payload['created_at'] = now();
                }

                $row = TenantNotification::updateOrCreate($match, $payload);

                // optional: reset read state if updated
                if (! empty($opts['reset_reads_on_update']) && ! $row->wasRecentlyCreated) {
                    TenantNotificationRead::where('notification_id', $row->id)->delete();
                }

                $created[] = $row;
            }

            // ------------------------------------------------------------
            // G) bump cache + commit
            // ------------------------------------------------------------
            Cache::increment($this->tnCacheKey($tenant->database));

            DB::commit();
            Log::info('created', $created);

            return count($created) === 1 ? $created[0] : $created;
        } catch (Exception $e) {
            Log::error($e);
            DB::rollBack();

            return $e;
        }
    }

    /**
     * List notifications visible to a user (current tenant connection).
     * Includes tenant-wide (user_id NULL) + user-specific.
     */
    protected function tnListVisible(?int $userId, int $limit = 100)
    {
        try {
            $isAdmin = has_permission([Permission::ADMIN]);

            // ---------------------------------------
            // 1) Base visibility
            // ---------------------------------------
            $base = TenantNotification::query();

            if (! $isAdmin) {
                $base->where(function ($q) use ($userId) {
                    $q->whereNull('user_id');
                    if ($userId !== null) {
                        $q->orWhere('user_id', $userId);
                    }
                });
            }

            // ---------------------------------------
            // 2) Soft dedupe key:
            //    - use dedupe_key when present
            //    - else fallback key based on columns
            // ---------------------------------------
            // NOTE: adjust meta keys to your needs
            $groupExpr = "
      COALESCE(
        tenant_notifications.dedupe_key,
        md5(
          COALESCE(tenant_notifications.user_id::text,'tenant') || '|' ||
          COALESCE(tenant_notifications.type,'') || '|' ||
          COALESCE(tenant_notifications.title,'') || '|' ||
          COALESCE(tenant_notifications.message,'') || '|' ||
          COALESCE(tenant_notifications.meta->>'order_id','') || '|' ||
          COALESCE(tenant_notifications.meta->>'event','')
        )
      )
    ";

            // Latest ID per group
            $latestIds = (clone $base)->selectRaw('MAX(tenant_notifications.id) AS id')->groupByRaw($groupExpr);

            // ---------------------------------------
            // 3) Final query: only latest per group
            // ---------------------------------------
            $q = TenantNotification::query()->whereIn('tenant_notifications.id', $latestIds);

            // ---------------------------------------
            // 4) Read status columns
            // ---------------------------------------
            if ($userId !== null) {
                $q->addSelect([
                    'is_read' => TenantNotificationRead::query()
                        ->selectRaw('1')
                        ->whereColumn('tenant_notification_reads.notification_id', 'tenant_notifications.id')
                        ->where('tenant_notification_reads.user_id', $userId)
                        ->limit(1),

                    'read_at' => TenantNotificationRead::query()
                        ->select('read_at')
                        ->whereColumn('tenant_notification_reads.notification_id', 'tenant_notifications.id')
                        ->where('tenant_notification_reads.user_id', $userId)
                        ->limit(1),
                ]);
            } else {
                $q->addSelect([DB::raw('0 as is_read'), DB::raw('NULL as read_at')]);
            }

            return $q
                ->orderByDesc('tenant_notifications.id')
                ->limit($limit)
                ->get([
                    'tenant_notifications.id',
                    'tenant_notifications.user_id',
                    'tenant_notifications.type',
                    'tenant_notifications.title',
                    'tenant_notifications.message',
                    'tenant_notifications.meta',
                    'tenant_notifications.created_at',
                    'is_read',
                    'read_at',
                ]);
        } catch (Exception $ex) {
            return $ex;
        }
    }

    public static function makeDedupeKey(
        ?string $type,
        ?string $title,
        ?string $message,
        ?array $meta,
        ?int $userId,
    ): string {
        $meta = is_array($meta) ? $meta : [];

        $allow = ['order_id', 'order_no', 'event', 'status_id', 'product_main_category_id'];
        $stableMeta = [];
        foreach ($allow as $k) {
            if (array_key_exists($k, $meta)) {
                $stableMeta[$k] = $meta[$k];
            }
        }

        return hash(
            'sha256',
            json_encode(
                [
                    'scope' => $userId ? "user:{$userId}" : 'tenant',
                    'type' => (string) $type,
                    'title' => (string) $title,
                    'message' => (string) $message,
                    'meta' => $stableMeta,
                ],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
            ),
        );
    }

    /**
     * Read current tenant's version counter.
     */
    protected function tnVersion(?string $tenantDb = null): int
    {
        return (int) cache()->get($this->tnCacheKey($tenantDb), 0);
    }

    /**
     * Mark notifications as read for a user (current tenant connection).
     * Returns the IDs that were actually marked readable for the user.
     */
    protected function tnMarkRead(array $ids, int $userId)
    {
        try {
            DB::beginTransaction();
            if (! is_array($ids)) {
                $ids = $ids === null ? [] : [$ids];
            }

            $ids = array_values(array_unique(array_map('intval', $ids)));

            $validIds = TenantNotification::query()
                ->whereIn('id', $ids)
                ->where(function ($q) use ($userId) {
                    $q->whereNull('user_id')->orWhere('user_id', $userId);
                })
                ->pluck('id')
                ->all();

            if (empty($validIds)) {
                return [];
            }

            $now = now();
            $rows = array_map(
                fn ($id) => [
                    'notification_id' => $id,
                    'user_id' => $userId,
                    'read_at' => $now,
                ],
                $validIds,
            );

            // Idempotent upsert
            TenantNotificationRead::upsert($rows, ['notification_id', 'user_id'], ['read_at']);
            DB::commit();

            return $validIds;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }
}
