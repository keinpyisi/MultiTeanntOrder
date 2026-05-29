<?php

/**
 * Class Status
 *
 * Represents the status definition used for orders, products, or other entities.
 *
 *
 * @property int $status_id
 * @property string $status
 * @property string|null $status_type
 * @property bool $del_flag
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \Illuminate\Database\Eloquent\Builder|static active()
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\DB;

class Status extends BaseModel
{
    use HasFactory;

    /**
     * テーブル名
     *
     * @var string
     */
    protected $table = 'status';

    /**
     * プライマリキー
     *
     * @var string
     */
    protected $primaryKey = 'status_id';

    /**
     * 複数代入可能な属性
     *
     * @var array
     */
    protected $fillable = ['status', 'status_type', 'del_flag', 'status_key'];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'del_flag' => 'boolean',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * The CSV HEADER mapping for the model.
     *
     * @var array
     */
    public $csvMapping = [
        'ステータス' => [
            'db_column' => 'status',
            'validation' => 'required|string',
        ],
        '種類' => [
            'db_column' => 'status_type',
            'validation' => 'required|string',
        ],
    ];

    /**
     * Automatically assign a status_key before creating.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->status_key)) {
                $model->status_key = self::generateStatusKey();
            }
        });
    }

    /**
     * Scope a query to only include active (non-deleted) records.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeActive($query)
    {
        return $query->where('del_flag', self::STATUS_ACTIVE);
    }
    // ───────────────────────────────────────────────
    //  Status Key Generator
    // ───────────────────────────────────────────────

    /** Prefix for generated status keys */
    public static string $prefix = 'ST-';

    /**
     * Generate a unique sequential status_key value.
     *
     * @example ST-0000001
     */
    public static function generateStatusKey(): string
    {
        // You must have a sequence created in DB:
        // CREATE SEQUENCE status_key_seq START 1 INCREMENT 1;
        $nextVal = DB::select("SELECT nextval('status_key_seq') AS seq")[0]->seq;

        return self::$prefix.str_pad($nextVal, 7, '0', STR_PAD_LEFT);
    }
}
