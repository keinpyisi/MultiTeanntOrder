<?php

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class StoreHasUser extends BaseModel
{
    // If you actually use soft deletes, uncomment:
    // use SoftDeletes;

    protected $table = 'store_has_user';

    protected $primaryKey = 'user_store_id';

    // Normally exclude the PK from mass assignment
    protected $fillable = ['user_id', 'store_store_id', 'del_flag'];

    protected $casts = [
        'user_id' => 'integer',
        'store_store_id' => 'integer',
        'del_flag' => 'boolean',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
        // 'deleted_at'    => 'datetime:Y-m-d H:i:s', // if using SoftDeletes
    ];

    public function user()
    {
        // Be explicit with keys: belongsTo(Target::class, foreignKeyOnThisModel, ownerKeyOnTarget)
        return $this->belongsTo(User::class, 'user_id', 'id')->where('del_flag', User::STATUS_ACTIVE);
    }

    public function store()
    {
        return $this->belongsTo(Store::class, 'store_store_id', 'store_id')->where('del_flag', Store::STATUS_ACTIVE);
    }

    protected static function booted(): void
    {
        // Created
        static::created(function (self $m) {
            self::forgetStoreCacheSafely((int) $m->store_store_id);
        });

        // Updated (covers del_flag flips, store changes, etc.)
        static::updated(function (self $m) {
            $dirty = $m->getChanges();

            // If store changed, clear old + new
            if (array_key_exists('store_store_id', $dirty)) {
                $old = (int) $m->getOriginal('store_store_id');
                $new = (int) $m->store_store_id;
                self::forgetStoreCacheSafely($old);
                self::forgetStoreCacheSafely($new);

                return;
            }

            // Otherwise (e.g., del_flag change), clear current store
            self::forgetStoreCacheSafely((int) $m->store_store_id);
        });

        // Deleted
        static::deleted(function (self $m) {
            self::forgetStoreCacheSafely((int) $m->store_store_id);
        });

        // Restored — only if the model actually uses SoftDeletes
        if (in_array(SoftDeletes::class, class_uses_recursive(static::class), true)) {
            static::restored(function (self $m) {
                self::forgetStoreCacheSafely((int) $m->store_store_id);
            });
        }
    }

    /** Forget the per-store (and optional flat) user IDs cache after DB commit (safe in transactions). */
    protected static function forgetStoreCacheSafely(?int $storeId): void
    {
        if (! $storeId) {
            return;
        }

        $perStoreKey = self::storeUserIdsCacheKey($storeId);

        $forget = function () use ($perStoreKey, $storeId) {
            Cache::forget($perStoreKey);

            // If you also cache a flattened list, forget it too:
            // Cache::forget(self::allStoreUserIdsFlatKey());

            if (function_exists('log_message')) {
                log_message('CACHE_FORGET:STORE_USER_IDS', [
                    'store_id' => $storeId,
                    'key' => $perStoreKey,
                    // 'flat_key' => self::allStoreUserIdsFlatKey(),
                ]);
            }
        };

        // Delay until transaction commit if applicable
        if (method_exists(DB::class, 'afterCommit')) {
            DB::afterCommit($forget);
        } else {
            $forget();
        }
    }

    /** Tenant-scoped per-store cache key. */
    protected static function storeUserIdsCacheKey(int $storeId): string
    {
        return current_tenant()."_store_user_ids_{$storeId}";
    }

    /** Optional: tenant-scoped flattened key if you maintain one. */
    protected static function allStoreUserIdsFlatKey(): string
    {
        return current_tenant().'_store_user_ids_flat';
    }
}
