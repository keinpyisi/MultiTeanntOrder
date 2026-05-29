<?php

/**
 * Class ProductStatus
 *
 * Represents the status associated with a product.
 *
 *
 * @property int $product_status_id
 * @property string $product_status
 * @property bool $del_flag
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Product|null $product
 * @property-read Status|null $status
 */

namespace App\Models\Tenant\Back;

use App\Enums\ProductStatusType;
use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductStatus extends BaseModel
{
    use HasFactory;

    /**
     * Soft-delete flag constants.
     */
    const STATUS_ACTIVE = false;

    const STATUS_DELETED = true;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'product_status';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'product_status_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['product_status', 'del_flag', 'type'];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'del_flag' => 'boolean',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
        'type' => 'array',
    ];

    /**
     * The CSV HEADER mapping for the model.
     *
     * @var array
     */
    public $csvMapping = [
        'ステータス' => [
            'db_column' => 'product_status',
            'validation' => 'required|string',
        ],
        '種別' => [
            'db_column' => 'type',
            'validation' => 'nullable|string',
        ],
    ];

    /**
     * Relationship: Gets the product that owns this status.
     *
     * @return BelongsTo
     */
    public function product()
    {
        return $this->belongsTo(Product::class)->where('del_flag', Product::STATUS_ACTIVE);
    }

    /**
     * Relationship: Gets the external status linked to this record.
     *
     * @return BelongsTo
     */
    public function status()
    {
        return $this->belongsTo(Status::class)->where('del_flag', Status::STATUS_ACTIVE);
    }

    /**
     * Scope: Filters only active product statuses.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeActive($query)
    {
        return $query->where('del_flag', self::STATUS_ACTIVE);
    }

    // ---------------------------
    // Scopes (JSON 条件での絞り込み)
    // ---------------------------

    /** PUBLIC = true/false */
    public function scopeWherePublic($query, bool $flag = true)
    {
        // MySQL/PostgreSQL 互換: JSONオブジェクトの包含で判定
        return $query->whereJsonContains('type', [ProductStatusType::PUBLIC->name => $flag]);
    }

    /** ORDERABLE = true/false */
    public function scopeWhereOrderable($query, bool $flag = true)
    {
        return $query->whereJsonContains('type', [ProductStatusType::ORDERABLE->name => $flag]);
    }

    /** DOWNLOADABLE = true/false */
    public function scopeWhereDownloadable($query, bool $flag = true)
    {
        return $query->whereJsonContains('type', [ProductStatusType::DOWNLOADABLE->name => $flag]);
    }

    // ---------------------------
    // Helpers (ビュー/ロジックで使いやすく)
    // ---------------------------

    public function isPublic(): bool
    {
        return (bool) ($this->type[ProductStatusType::PUBLIC->name] ?? false);
    }

    public function isOrderable(): bool
    {
        return (bool) ($this->type[ProductStatusType::ORDERABLE->name] ?? false);
    }

    public function isDownloadable(): bool
    {
        return (bool) ($this->type[ProductStatusType::DOWNLOADABLE->name] ?? false);
    }

    /** まとめてセット（例: setFlags(public:true, orderable:false, downloadable:true)） */
    public function setFlags(?bool $public = null, ?bool $orderable = null, ?bool $downloadable = null): static
    {
        $t = $this->type; // accessor通過後の正規化済
        if (! is_null($public)) {
            $t[ProductStatusType::PUBLIC->name] = (bool) $public;
        }
        if (! is_null($orderable)) {
            $t[ProductStatusType::ORDERABLE->name] = (bool) $orderable;
        }
        if (! is_null($downloadable)) {
            $t[ProductStatusType::DOWNLOADABLE->name] = (bool) $downloadable;
        }
        $this->type = $t; // mutatorで正規化・保存形式に

        return $this;
    }
    // ---------------------------
    // Accessor / Mutator
    // ---------------------------

    protected function type(): Attribute
    {
        $defaults = [
            'PUBLIC' => false,
            'ORDERABLE' => false,
            'DOWNLOADABLE' => false,
        ];

        return Attribute::make(
            get: function ($value) use ($defaults) {
                $arr = is_array($value) ? $value : (is_string($value) ? json_decode($value, true) : []);
                if (! is_array($arr)) {
                    $arr = [];
                }
                foreach ($arr as $k => $v) {
                    $b = filter_var($v, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                    $arr[$k] = $b !== null ? $b : (bool) $v;
                }

                return array_replace($defaults, $arr);
            },
            // NO set mutator here — let the cast handle encoding
        );
    }
}
