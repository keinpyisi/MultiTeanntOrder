<?php

/**
 * Class Tax
 *
 * Represents a tax configuration used by tenant stores, including name and percentage.
 *
 *
 * @property int $tax_id
 * @property string $tax_name
 * @property int $tax_percentage
 * @property bool $del_flag
 * @property string $created_at
 * @property string $updated_at
 *
 * @method static \Illuminate\Database\Eloquent\Builder|Tax active()
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Builder;

class Tax extends BaseModel
{
    //
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'tax';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'tax_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'tax_name',
        'tax_percentage',
        'del_flag',
        'tax_type',
        'rounding_mode',
        'rounding_unit',
        'apply_scope',
        'is_default',
    ];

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
    /**
     * The CSV HEADER mapping for the model.
     *
     * @var array
     */
    public $csvMapping = [
        // -------------------------
        // Required
        // -------------------------
        '設定名' => [
            'db_column' => 'tax_name',
            'validation' => 'required|string|max:255',
        ],

        // allow decimal like 8.5
        '税率' => [
            'db_column' => 'tax_percentage',
            'validation' => 'required|numeric|min:0|max:100',
        ],

        // -------------------------
        // Optional: tax rules
        // -------------------------
        // 外税/内税 (also allow exclusive/inclusive)
        '課税方式' => [
            'db_column' => 'tax_type',
            'validation' => 'nullable|string',
            'transform' => [
                // JP label -> code
                '外税' => 'exclusive',
                '内税' => 'inclusive',
                // already-code passthrough
                'exclusive' => 'exclusive',
                'inclusive' => 'inclusive',
            ],
            // if CSV is empty, set default
            'default' => 'exclusive',
        ],

        // 四捨五入 / 切上げ / 切捨て / 銀行丸め (also allow codes)
        '端数処理' => [
            'db_column' => 'rounding_mode',
            'validation' => 'nullable|string',
            'transform' => [
                '四捨五入' => 'round',
                '切り上げ' => 'ceil',
                '切上げ' => 'ceil',
                '切り捨て' => 'floor',
                '切捨て' => 'floor',
                '銀行丸め' => 'bankers',
                '偶数丸め' => 'bankers',
                'round' => 'round',
                'ceil' => 'ceil',
                'floor' => 'floor',
                'bankers' => 'bankers',
            ],
            'default' => 'round',
        ],

        // 1/10/100/1000 (円)
        '丸め単位' => [
            'db_column' => 'rounding_unit',
            'validation' => 'nullable|integer|in:1,10,100,1000',
            'default' => 1,
        ],

        // 明細/合計 (also allow line/total)
        '適用タイミング' => [
            'db_column' => 'apply_scope',
            'validation' => 'nullable|string',
            'transform' => [
                '明細' => 'line',
                '明細ごと' => 'line',
                '合計' => 'total',
                '合計で' => 'total',
                'line' => 'line',
                'total' => 'total',
            ],
            'default' => 'total',
        ],

        // optional: default flag in CSV (0/1, true/false, はい/いいえ)
        'デフォールト' => [
            'db_column' => 'is_default',
            'validation' => 'nullable',
            'transform' => [
                '1' => 1,
                '0' => 0,
                'true' => 1,
                'false' => 0,
                'はい' => 1,
                'いいえ' => 0,
                'yes' => 1,
                'no' => 0,
            ],
            'default' => 0,
        ],
    ];

    /**
     * Scope: only active tax entries.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeActive($query)
    {
        return $query->where('del_flag', self::STATUS_ACTIVE);
    }
}
