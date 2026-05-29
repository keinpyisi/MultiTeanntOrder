<?php

/**
 * Class User
 *
 * Tenant-specific user model with authentication, role management,
 * supplier relationships, and multi-store association.
 *
 * @property int $id
 * @property string $login_id
 * @property string $user_name
 * @property string $password
 * @property string|null $note
 * @property int|null $supplier_id
 * @property int $tenant_id
 * @property bool $del_flag
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Supplier|null $supplier
 * @property-read \Illuminate\Database\Eloquent\Collection|StoreHasUser[] $stores
 * @property-read \Illuminate\Database\Eloquent\Collection|UserHasStoreApprovals[] $approved_stores
 *
 * @method static \Illuminate\Database\Eloquent\Builder|User active()
 * @method static \Illuminate\Database\Eloquent\Builder|User newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|User newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|User query()
 */

namespace App\Models\Tenant\Back;

use App\Http\Traits\SecureToken;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable;
    use SecureToken;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'users';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'id';

    /**
     * The guard used for authentication.
     *
     * @var string
     */
    protected $guard = 'tenants';

    /**
     * Boot method to auto-set update_user_id.
     * {@inheritDoc}
     */
    public static function boot()
    {
        parent::boot();
        static::creating(function (self $user) {
            // Only set sso_token_hash if the column exists (for SQLite test compatibility)
            if (empty($user->sso_token_hash)) {
                $token = bin2hex(random_bytes(32)); // 64 hex chars
                $user->sso_token_hash = hash('sha256', $token);
                // Set default TTL (15 min). Adjust as you like.
                $user->sso_token_used_at = null;
            }
        });
        static::updating(function ($user) {
            // Set the update_user_id to the currently authenticated user's ID
            if (isset(auth('tenants')->user()->id)) {
                $user->update_user_id = auth('tenants')->user()->id;
            }
        });
    }

    /**
     * Logical delete flag constants.
     */
    const STATUS_ACTIVE = false;

    const STATUS_DELETED = true;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'login_id',
        'password',
        'user_name',
        'tenant_id',
        'note',
        'del_flag',
        'supplier_id',
        'last_login_at',
        'failed_logins',
        'locked_until',
        'sso_token_hash',
        'email',
        'name',
    ];

    /**
     * The attributes that should be hidden in arrays.
     *
     * @var array
     */
    protected $hidden = ['password', 'remember_token'];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'del_flag' => 'boolean',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
        'last_activity_at' => 'datetime',
        'last_login_at' => 'datetime',
    ];

    /**
     * CSV import/export column mapping.
     *
     * @var array
     */
    public $csvMapping = [
        'ログインID' => [
            'db_column' => 'login_id',
            'validation' => 'required|integer',
        ],
        'パスワード' => [
            'db_column' => '',
            'validation' => 'required|string',
        ],
        'ユーザー名' => [
            'db_column' => 'user_name',
            'validation' => 'required|string',
        ],
        '備考' => [
            'db_column' => 'note',
            'validation' => 'sometimes|string',
        ],
        '業者名' => [
            'db_column' => 'supplier_name',
            'validation' => 'sometimes|string',
        ],
        // '部門名' => [
        //   'db_column' => 'dept_name',
        //   'validation' => 'sometimes|string',
        // ],
    ];

    /**
     * Accessor for created_at with JST timezone.
     *
     * @param  string  $value
     * @return string
     */
    public function getCreatedAtAttribute($value)
    {
        return Carbon::parse($value)->setTimezone(config('app.timezone', 'Asia/Tokyo'))->format('Y-m-d H:i:s');
    }

    /**
     * Get the remember token column if it exists.
     *
     * @return string|null
     */
    public function getRememberTokenName()
    {
        return Schema::hasColumn($this->getTable(), 'remember_token') ? 'remember_token' : null;
    }

    /**
     * Mutator to hash the password before storing.
     *
     * @param  string  $value
     */
    public function setPasswordAttribute($value)
    {
        $this->attributes['password'] = Hash::make($value);
    }

    /**
     * Accessor for updated_at with JST timezone.
     *
     * @param  string  $value
     * @return string
     */
    public function getUpdatedAtAttribute($value)
    {
        return Carbon::parse($value)->setTimezone(config('app.timezone', 'Asia/Tokyo'))->format('Y-m-d H:i:s');
    }

    // public function tenant(): HasOne
    // {
    //   return $this->hasOne(Tenant::class, 'id', 'tenant_id')->where('del_flag', Tenant::STATUS_ACTIVE);
    // }
    /**
     * Supplier relationship.
     */
    public function supplier(): HasOne
    {
        return $this->hasOne(Supplier::class, 'supplier_id', 'supplier_supplier_id')->where(
            'del_flag',
            Supplier::STATUS_ACTIVE,
        );
    }

    /**
     * Store relationships via pivot.
     *
     * @return HasMany
     */
    public function stores()
    {
        return $this->hasMany(StoreHasUser::class);
    }

    /**
     * Dept relationships via pivot.
     *
     * @return HasMany
     */
    public function depts()
    {
        return $this->hasMany(UserHasDept::class);
    }

    /**
     * Approved stores relationships.
     *
     * @return HasMany
     */
    public function approved_stores()
    {
        return $this->hasMany(UserHasStoreApprovals::class);
    }

    public function productMainCategories()
    {
        return $this->belongsToMany(
            ProductMainCategory::class,
            'user_has_product_main_categories',
            'user_id',
            'product_main_category_id',
        )->withTimestamps();
    }

    /**
     * Store group relationships via pivot.
     *
     * @return BelongsToMany
     */
    public function storeGroups()
    {
        return $this->belongsToMany(StoreGroup::class, 'user_has_store_groups', 'user_id', 'store_group_store_group_id')->withTimestamps();
    }

    /**
     * Dynamic-form main categories (now stored in product_main_categories with type = 'dynamic_form')
     */
    public function dynamicFormMainCategories()
    {
        return $this->productMainCategories()->where('type', 'dynamic_form');
    }

    /**
     * Query scope for active users.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeActive($query)
    {
        return $query->where('del_flag', self::STATUS_ACTIVE);
    }

    public function setEmailAttribute(?string $value): void
    {
        $this->attributes['email'] = $value ? $this->encryptPayload($value) : null;
    }

    public function notificationApi(): HasOne
    {
        return $this->hasOne(UserNotificationApi::class, 'user_id', 'id');
    }

    public function getZoomsWebhookUrlAttribute(?string $value): ?string
    {
        return $this->decryptPayload($value ?? '');
    }

    // public function getEmailAttribute(?string $value): ?string
    // {
    //   try {
    //     return $value ? $this->decryptPayload($value) : null;
    //   } catch (\Exception $e) {
    //     // fallback if value was stored as plain text
    //     return $value;
    //   }
    // }
}
