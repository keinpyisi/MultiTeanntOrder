<?php

/**
 * Class Supplier
 *
 * Represents a supplier entity in the tenant system.
 * Handles auto-generation of supplier keys and provides CSV mapping for import/export functionality.
 *
 *
 * @property int $supplier_id
 * @property string $supplier_name
 * @property string|null $note
 * @property string $supplier_key
 * @property bool $del_flag
 * @property array<int, string>|null $category_types
 * @property array<int, int>|null $linked_honbu_supplier_ids
 * @property Carbon $created_at
 * @property Carbon $updated_at
 *
 * @method static \Illuminate\Database\Eloquent\Builder|Supplier active()
 * @method static \Illuminate\Database\Eloquent\Builder|Supplier whereSupplierName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Supplier whereDelFlag($value)
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class Supplier extends BaseModel
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'supplier';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'supplier_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'supplier_name',
        'note',
        'supplier_key',
        'del_flag',
        'billing_closing_day',
        'billing_rule',
        'category_types',
        'linked_honbu_supplier_ids',
    ];

    /** 本部（マルチセレクト用コード） */
    public const CATEGORY_HONBU = 'honbu';

    /** 営業部（マルチセレクト用コード） */
    public const CATEGORY_EIGYOUBU = 'eigyoubu';

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'del_flag' => 'boolean',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
        'billing_closing_day' => 'integer',
        'billing_rule' => 'array', // json -> array
        'category_types' => 'array',
        'linked_honbu_supplier_ids' => 'array',
    ];

    /**
     * The CSV HEADER mapping for the model.
     *
     * @var array
     */
    public $csvMapping = [
        '業者名' => [
            'db_column' => 'supplier_name',
            'validation' => 'required|string',
        ],
        '備考' => [
            'db_column' => 'note',
            'validation' => 'sometimes',
        ],
        // NEW
        '締日' => [
            'db_column' => 'billing_closing_day',
            'validation' => 'nullable|integer|min:1|max:99',
        ],
        '請求設定' => [
            'db_column' => 'billing_rule',
            'validation' => 'nullable', // keep loose; it’s JSON/array
        ],
    ];

    // Supplier Key Prefix
    public static $prefix = 'S_';

    /**
     * {@inheritDoc}
     * Boot function from Laravel.
     */
    protected static function boot()
    {
        parent::boot();

        // Auto-generate before creating
        static::creating(function ($supplier) {
            $supplier->supplier_key = $supplier->generatesupplierKey();
        });
        static::updating(function ($supplier) {});
    }

    /**
     * Generate a unique supplier key like M_0000001
     */
    public static function generatesupplierKey(): string
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            // Fallback for testing with SQLite
            $nextVal = (int) self::max('supplier_id') + 1;
        } else {
            $nextVal = DB::select("SELECT nextval('supplier_key_seq') as seq")[0]->seq;
        }

        return self::$prefix.str_pad($nextVal, 7, '0', STR_PAD_LEFT);
    }

    /**
     * Get the next numeric supplier key (not string-based).
     * Useful for debugging or sequencing.
     *
     * @return int
     */
    public static function getNextsupplierNumber()
    {
        $latest = self::selectRaw('CAST(SUBSTRING(supplier_key FROM 3) AS INTEGER) AS num')->orderByDesc('num')->first();

        return $latest?->num + 1 ?? 1;
    }

    /**
     * Alternative supplier key generation using row count.
     * Less reliable for concurrency-heavy environments.
     *
     * @return string
     */
    public function generatesupplierNoAlt()
    {
        $count = self::count();

        return self::$prefix.str_pad($count + 1, 7, '0', STR_PAD_LEFT);
    }

    /**
     * Get the store group owned by this supplier (1:1 relationship).
     *
     * @return HasOne
     */
    public function storeGroup()
    {
        return $this->hasOne(SupplierStoreGroup::class, 'supplier_id', 'supplier_id')
            ->where('del_flag', SupplierStoreGroup::STATUS_ACTIVE);
    }

    /**
     * Scope for retrieving only active suppliers.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeActive($query)
    {
        return $query->where('del_flag', self::STATUS_ACTIVE);
    }

    /**
     * 紐付け用「本部」サプライヤー一覧: 区分に本部が含まれ、営業部が含まれない行のみ。
     */
    public function scopeHonbuParentSuppliers(Builder $query): Builder
    {
        return $query
            ->whereJsonContains('category_types', self::CATEGORY_HONBU)
            ->whereJsonDoesntContain('category_types', self::CATEGORY_EIGYOUBU);
    }
}
