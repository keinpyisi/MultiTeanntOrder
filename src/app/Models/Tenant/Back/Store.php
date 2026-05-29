<?php

/**
 * Class Store
 *
 *
 * @property int $store_id
 * @property int $city_city_id
 * @property int $store_area_store_area_id
 * @property int $prefecture_prefecture_id
 * @property string $store_cd
 * @property string $store_name
 * @property string $store_official_name
 * @property string $store_hours
 * @property string $postal_code
 * @property string $address
 * @property float $latitude
 * @property float $longitude
 * @property string $phone_no
 * @property int $store_delivery_price
 * @property bool $del_flag
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property City $city
 * @property StoreArea $storeArea
 * @property Prefecture $prefecture
 * @property StoreTenantDefine $tenantDefine
 * @property StoreHasUser[] $store_has_users
 * @property StoreHasPostingArea[] $posting_areas
 * @property UserHasStoreApprovals[] $approved_users
 * @property StoreMainCategoryPrice[] $storeMainCategoryPrices
 *
 * @method static \Illuminate\Database\Eloquent\Builder|static active()
 * @method static \Illuminate\Database\Eloquent\Builder|static search(string $term)
 * @method static \Illuminate\Database\Eloquent\Builder|static activeStoreArea(int $storeAreaId)
 * @method static \Illuminate\Database\Eloquent\Builder|static activePrefecture(int $prefectureId)
 * @method static \Illuminate\Database\Eloquent\Builder|static activeCity(int $cityId)
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Store extends BaseModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'store';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'store_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'city_city_id',
        'store_area_store_area_id',
        'prefecture_prefecture_id',
        'store_group_store_group_id',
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
        'del_flag',
        'note',
        'this_month_used_amount',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'store_delivery_price' => 'integer',
        // rental_delivery_day is now a comma-separated string, no cast needed
        'del_flag' => 'boolean',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array
     */
    protected $appends = [
        'rental_delivery_day_label',
    ];

    // Still in Store.php
    protected array $pendingTenantDefineItems = [];

    /**
     * The CSV HEADER mapping for the model.
     *
     * @var array
     */
    public $csvMapping = [
        '店舗コード' => [
            'db_column' => 'store_cd',
            'validation' => 'required|string',
        ],
        '店舗名' => [
            'db_column' => 'store_name',
            'validation' => 'required|string',
        ],
        '店舗正式名' => [
            'db_column' => 'store_official_name',
            'validation' => 'required|string',
        ],
        '店舗エリア名' => [
            'db_column' => 'store_area_name',
            'validation' => 'required|string',
        ],
        '郵便番号' => [
            'db_column' => 'postal_code',
            'validation' => 'required|string',
        ],
        '県名' => ['db_column' => 'prefecture_name', 'validation' => 'required|string'],
        '市区町村名' => ['db_column' => 'city_name', 'validation' => 'required|string'],
        '番地以降' => [
            'db_column' => 'address',
            'validation' => 'required|string',
        ],
        '緯度' => [
            'db_column' => 'latitude',
            'validation' => 'sometimes|numeric|between:-90,90',
        ],
        '経度' => [
            'db_column' => 'longitude',
            'validation' => 'sometimes|numeric|between:-180,180',
        ],
        '電話番号' => [
            'db_column' => 'phone_no',
            'validation' => 'nullable|string',
        ],
        '営業時間' => [
            'db_column' => 'store_hours',
            'validation' => 'nullable|string',
        ],
        '基本送料' => [
            'db_column' => 'store_delivery_price',
            'validation' => 'required|integer',
        ],
        '納品曜日' => [
            'db_column' => 'rental_delivery_day',
            // Comma-separated weekday indices (0=Sun … 6=Sat), same as UI / VARCHAR DB column.
            'validation' => ['nullable', 'string', 'regex:/^(\s*[0-6]\s*(?:,\s*[0-6]\s*)*)?$/u'],
        ],
        '店舗グループ名' => [
            'db_column' => 'group_name',
            'validation' => 'nullable|string',
        ],
        '備考' => [
            'db_column' => 'note',
            'validation' => 'sometimes|string',
        ],
    ];

    public static function allTableList(): array
    {
        $list = [
            // =====================
            // 基本カラム (data 直下)
            // =====================
            ['label' => __('lang.table_store_id'), 'field' => 'store_id'],
            ['label' => __('lang.table_city_id_direct'), 'field' => 'city_city_id'],
            ['label' => __('lang.table_store_area_id_direct'), 'field' => 'store_area_store_area_id'],
            ['label' => __('lang.table_pref_id_direct'), 'field' => 'prefecture_prefecture_id'],

            ['label' => __('lang.table_store_cd'), 'field' => 'store_cd'],
            ['label' => __('lang.table_store_name'), 'field' => 'store_name'],
            ['label' => __('lang.table_store_official_name'), 'field' => 'store_official_name'],

            ['label' => __('lang.table_store_hours'), 'field' => 'store_hours'],

            ['label' => __('lang.table_postal_code'), 'field' => 'postal_code'],
            ['label' => __('lang.table_address_part'), 'field' => 'address'],

            ['label' => __('lang.table_latitude'), 'field' => 'latitude'],
            ['label' => __('lang.table_longitude'), 'field' => 'longitude'],

            ['label' => __('lang.table_phone_no'), 'field' => 'phone_no'],

            ['label' => __('lang.table_delivery_price'), 'field' => 'store_delivery_price', 'type' => 'currency'],
            ['label' => __('lang.table_rental_delivery_day'), 'field' => 'rental_delivery_day_label'],

            ['label' => __('lang.table_del_flag'), 'field' => 'del_flag', 'type' => 'bool'],

            ['label' => __('lang.table_created_at'), 'field' => 'created_at', 'type' => 'datetime'],
            ['label' => __('lang.table_updated_at'), 'field' => 'updated_at', 'type' => 'datetime'],

            ['label' => __('lang.table_store_group_id_direct'), 'field' => 'store_group_store_group_id'],

            ['label' => __('lang.table_this_month_used'), 'field' => 'this_month_used_amount', 'type' => 'currency'],

            ['label' => __('lang.table_note'), 'field' => 'note'],

            // =====================
            // リレーション: 都道府県
            // =====================
            ['label' => __('lang.table_pref_id'), 'field' => 'prefecture.prefecture_id'],
            ['label' => __('lang.table_pref_name'), 'field' => 'prefecture.prefecture_name'],

            // =====================
            // リレーション: 市区町村
            // =====================
            ['label' => __('lang.table_city_id'), 'field' => 'city.city_id'],
            ['label' => __('lang.table_city_name'), 'field' => 'city.city_name'],
            ['label' => __('lang.table_city_pref_id'), 'field' => 'city.prefecture_prefecture_id'],

            // city.prefecture も一応全部拾う
            ['label' => __('lang.table_city_rel_pref_id'), 'field' => 'city.prefecture.prefecture_id'],
            ['label' => __('lang.table_city_rel_pref_name'), 'field' => 'city.prefecture.prefecture_name'],

            // =====================
            // リレーション: 店舗エリア
            // =====================
            ['label' => __('lang.table_area_id'), 'field' => 'store_area.store_area_id'],
            ['label' => __('lang.table_area_name'), 'field' => 'store_area.store_area_name'],

            // =====================
            // リレーション: グループ
            // =====================
            ['label' => __('lang.table_group_id'), 'field' => 'group.store_group_id'],
            ['label' => __('lang.table_group_name'), 'field' => 'group.group_name'],

            // =====================
            // 複合: フル住所
            // =====================
            [
                'label' => __('lang.table_address'),
                'type' => 'compose',
                'key' => 'address_compose',
                'composeKeys' => ['prefecture.prefecture_name', 'city.city_name', 'address'],
                'separator' => '',
                'empty' => '-',
            ],

            // =====================
            // テナント定義 メタ情報
            // =====================
            ['label' => __('lang.table_tenant_define_id'), 'field' => 'tenant_define.store_client_define_id'],
            ['label' => __('lang.table_tenant_define_store_id'), 'field' => 'tenant_define.store_store_id'],

            // =====================
            // 配列系
            // =====================
            [
                'label' => __('lang.table_store_user_id_list'),
                'field' => 'store_has_users',
                'type' => 'list',
                'textKey' => 'user_id',
                'empty' => '-',
            ],

            [
                'label' => __('lang.table_store_user_name_list'),
                'field' => 'store_has_users',
                'type' => 'list',
                'textKey' => 'user.user_name',
                'empty' => '-',
            ],

            [
                'label' => __('lang.table_posting_area_list'),
                'field' => 'posting_areas',
                'type' => 'list-multi',
                'textKeys' => [
                    'posting_area.city.prefecture.prefecture_name',
                    'posting_area.city.city_name',
                    'posting_area.area_name',
                    'posting_area.household_count',
                ],
                'empty' => '-',
            ],

            [
                'label' => __('lang.table_approved_user_list'),
                'field' => 'approved_users',
                'type' => 'list',
                'textKey' => 'user.user_name',
                'empty' => '-',
            ],
        ];

        for ($i = 1; $i <= 100; $i++) {
            $list[] = [
                'label' => __('lang.table_store_tenant_define').$i,
                'field' => "tenant_define.item_{$i}",
                'empty' => '-',
            ];
        }

        return $list;
    }

    // 2) Fix constructor to merge csv headers AND call parent constructor
    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        $additionalItems = array_reduce(
            range(1, StoreTenantDefine::total_items),
            function ($carry, $i) {
                $carry["フリー項目{$i}"] = [
                    'db_column' => "item_{$i}",
                    'validation' => 'sometimes|string',
                ];

                return $carry;
            },
            [],
        );

        $this->csvMapping = array_merge($this->csvMapping, $additionalItems);
    }

    /** @return BelongsTo */
    public function city()
    {
        return $this->belongsTo(City::class, 'city_city_id', 'city_id')->where('del_flag', City::STATUS_ACTIVE);
    }

    /** @return BelongsTo */
    public function storeArea()
    {
        return $this->belongsTo(StoreArea::class, 'store_area_store_area_id', 'store_area_id')->where(
            'del_flag',
            StoreArea::STATUS_ACTIVE,
        );
    }

    /** @return BelongsTo */
    public function prefecture()
    {
        return $this->belongsTo(Prefecture::class, 'prefecture_prefecture_id', 'prefecture_id')->where(
            'del_flag',
            Prefecture::STATUS_ACTIVE,
        );
    }

    public function group()
    {
        return $this->belongsTo(StoreGroup::class, 'store_group_store_group_id', 'store_group_id')->where(
            'del_flag',
            StoreGroup::STATUS_ACTIVE,
        );
    }

    /** @return HasOne */
    public function tenantDefine()
    {
        return $this->hasOne(StoreTenantDefine::class, 'store_store_id', 'store_id');
    }

    /** @return HasMany */
    public function store_has_users()
    {
        return $this->hasMany(StoreHasUser::class, 'store_store_id', 'store_id');
    }

    /** @return HasMany */
    public function posting_areas()
    {
        return $this->hasMany(StoreHasPostingArea::class, 'store_store_id', 'store_id');
    }

    /** @return HasMany */
    public function approved_users()
    {
        return $this->hasMany(UserHasStoreApprovals::class, 'store_store_id', 'store_id')->where(
            'del_flag',
            UserHasStoreApprovals::STATUS_ACTIVE,
        );
    }

    /**
     * Store has many main categories, each with one price (one-to-one with price).
     *
     * @return HasMany<StoreMainCategoryPrice>
     */
    public function storeMainCategoryPrices()
    {
        return $this->hasMany(StoreMainCategoryPrice::class, 'store_store_id', 'store_id');
    }

    /**
     * Get all supplier store group assignments for this store (many-to-many).
     *
     * @return HasMany
     */
    public function supplierStoreGroups()
    {
        return $this->hasMany(
            SupplierStoreGroupHasStore::class,
            'store_id',
            'store_id'
        )->where('del_flag', SupplierStoreGroupHasStore::STATUS_ACTIVE);
    }

    /**
     * Checks if the target coordinates are within delivery range (Haversine formula).
     *
     * @param  float  $targetLat
     * @param  float  $targetLng
     * @param  int  $maxDistance
     * @return bool
     */
    public function isWithinDeliveryRange($targetLat, $targetLng, $maxDistance = 5)
    {
        // Haversine formula to calculate distance
        $distance = $this->calculateDistance($targetLat, $targetLng);

        return $distance <= $maxDistance;
    }

    /**
     * Calculates distance between this store and given coordinates (in km).
     *
     * @param  float  $targetLat
     * @param  float  $targetLng
     * @return float
     */
    private function calculateDistance($targetLat, $targetLng)
    {
        $earthRadius = 6371; // Earth's radius in kilometers

        $latDiff = deg2rad($targetLat - $this->latitude);
        $lngDiff = deg2rad($targetLng - $this->longitude);

        $a =
          sin($latDiff / 2) * sin($latDiff / 2) +
          cos(deg2rad($this->latitude)) * cos(deg2rad($targetLat)) * sin($lngDiff / 2) * sin($lngDiff / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }

    /** @return Builder */
    public function scopeActiveStoreArea($query, $storeAreaId)
    {
        return $query->whereHas('storeArea', function ($q) use ($storeAreaId) {
            $q->where('store_area_id', $storeAreaId)->where('del_flag', StoreArea::STATUS_ACTIVE);
        });
    }

    public function scopeActivePrefecture($query, $prefectureId)
    {
        return $query->whereHas('prefecture', function ($q) use ($prefectureId) {
            $q->where('prefecture_id', $prefectureId)->where('del_flag', Prefecture::STATUS_ACTIVE);
        });
    }

    public function scopeActiveCity($query, $cityId)
    {
        return $query->whereHas('city', function ($q) use ($cityId) {
            $q->where('city_id', $cityId)->where('del_flag', City::STATUS_ACTIVE);
        });
    }

    public function scopeSearch($query, $term)
    {
        return $query->where(function ($q) use ($term) {
            $q->where('store_cd', 'LIKE', "%{$term}%")
                ->orWhere('store_name', 'LIKE', "%{$term}%")
                ->orWhere('store_official_name', 'LIKE', "%{$term}%");
        });
    }

    public function scopeActive($query)
    {
        return $query->where('del_flag', self::STATUS_ACTIVE);
    }

    public function getPrefectureNameAttribute(): ?string
    {
        return optional($this->prefecture)->prefecture_name;
    }

    public function getCityNameAttribute(): ?string
    {
        return optional($this->city)->city_name;
    }

    public function getStoreAreaNameAttribute(): ?string
    {
        return optional($this->storeArea)->store_area_name;
    }

    public function getGroupNameAttribute(): ?string
    {
        return optional($this->group)->group_name;
    }

    public function getRentalDeliveryDayLabelAttribute(): ?string
    {
        if (! array_key_exists('rental_delivery_day', $this->attributes)) {
            return null;
        }

        if ($this->rental_delivery_day === null || $this->rental_delivery_day === '') {
            return null;
        }

        $days = [
            0 => __('create.sunday'),
            1 => __('create.monday'),
            2 => __('create.tuesday'),
            3 => __('create.wednesday'),
            4 => __('create.thursday'),
            5 => __('create.friday'),
            6 => __('create.saturday'),
        ];

        // Access raw database value (string) instead of going through the accessor (which returns array)
        $rawValue = $this->attributes['rental_delivery_day'] ?? null;

        if ($rawValue === null || $rawValue === '') {
            return null;
        }

        // Handle comma-separated values
        $dayNumbers = array_map('trim', explode(',', (string) $rawValue));
        $dayLabels = [];

        foreach ($dayNumbers as $dayNum) {
            if (is_numeric($dayNum) && isset($days[(int) $dayNum])) {
                $dayLabels[] = $days[(int) $dayNum];
            }
        }

        return ! empty($dayLabels) ? implode(', ', $dayLabels) : null;
    }

    /**
     * Get rental_delivery_day attribute - return as array for frontend consumption
     * This makes the API response return ["1","3","5"] instead of "1,3,5"
     */
    public function getRentalDeliveryDayAttribute($value): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }

        // Split comma-separated string into array
        $days = array_map('trim', explode(',', (string) $value));

        return array_filter($days, fn ($d) => $d !== '');
    }

    /**
     * Set rental_delivery_day attribute - normalize array input to comma-separated string
     */
    public function setRentalDeliveryDayAttribute($value): void
    {
        // If null or empty, set as null
        if ($value === null || $value === '') {
            $this->attributes['rental_delivery_day'] = null;

            return;
        }

        // If already a string, just trim and store
        if (is_string($value)) {
            $this->attributes['rental_delivery_day'] = trim($value);

            return;
        }

        // If array, convert to comma-separated string
        if (is_array($value)) {
            // Filter out non-numeric values and ensure integers
            $days = array_filter(array_map('intval', $value), fn ($d) => $d >= 0 && $d <= 6);
            $this->attributes['rental_delivery_day'] = ! empty($days) ? implode(',', $days) : null;

            return;
        }

        // Single numeric value
        if (is_numeric($value)) {
            $this->attributes['rental_delivery_day'] = (string) (int) $value;

            return;
        }

        // Default: set as null
        $this->attributes['rental_delivery_day'] = null;
    }

    // Store.php
    public function setFreeItemsAttribute($value): void
    {
        if (! is_array($value)) {
            return;
        }

        $def = $this->tenantDefine()->firstOrNew([
            'store_store_id' => $this->getKey(),
        ]);

        $total = StoreTenantDefine::total_items;
        for ($i = 1; $i <= $total; $i++) {
            $k = "item_{$i}";
            if (array_key_exists($k, $value)) {
                $def->{$k} = $value[$k];
            }
        }

        // If Store is already persisted, we can save immediately.
        // If not, defer via "saved" hook (like above) or let the service layer save.
        if ($this->exists) {
            $def->save();
            // keep relation fresh for the current instance
            $this->setRelation('tenantDefine', $def);
        } else {
            // Defer save until Store is persisted
            $this->pendingTenantDefineItems = $value;
        }
    }

    // Ensure deferred save still works (if created then assigned)
    protected static function booted()
    {
        static::saved(function (self $store) {
            if (! empty($store->pendingTenantDefineItems)) {
                $store->setFreeItemsAttribute($store->pendingTenantDefineItems);
                $store->pendingTenantDefineItems = [];
            }
        });
    }

    // 3) Accessor so $store->free_items (and $appends) work
    public function getFreeItemsAttribute(): array
    {
        // Prefer the already eager-loaded relation to avoid extra queries
        $def = $this->relationLoaded('tenantDefine') ? $this->getRelation('tenantDefine') : $this->tenantDefine()->first();

        if (! $def) {
            // return an array with keys for consistency or empty array—choose what you prefer
            // Here: consistent keys up to total_items with nulls
            $out = [];
            for ($i = 1; $i <= StoreTenantDefine::total_items; $i++) {
                $out["item_{$i}"] = null;
            }

            return $out;
        }

        $out = [];
        for ($i = 1; $i <= StoreTenantDefine::total_items; $i++) {
            $k = "item_{$i}";
            $out[$k] = $def->{$k} ?? null;
        }

        return $out;
    }
    // App\Models\Tenant\Back\Store

    /**
     * Scope: minimal columns + relations for Store modal/export.
     *
     * @param  Builder  $q
     * @param  bool  $withDefine  Load tenantDefine when you need free_items
     * @return Builder
     */
    public function scopeForStoreModal($q, bool $withDefine = true)
    {
        // Always include the base columns needed by your export + accessors
        $q->select([
            'store_id',
            'city_city_id',
            'store_area_store_area_id',
            'prefecture_prefecture_id',
            'store_group_store_group_id',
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
            'del_flag',
            'note',
            'this_month_used_amount',
        ]);

        // Relations required for appended accessors (prefecture_name, etc.)
        $rels = [
            'prefecture:prefecture_id,prefecture_name,del_flag',
            'city:city_id,city_name,del_flag',
            'storeArea:store_area_id,store_area_name,del_flag',
            'group:store_group_id,group_name,del_flag',
        ];
        if ($withDefine) {
            $rels[] = 'tenantDefine'; // for free_items accessor
        }

        return $q->with($rels);
    }
}
