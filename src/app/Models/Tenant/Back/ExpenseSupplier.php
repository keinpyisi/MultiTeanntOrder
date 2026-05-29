<?php

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class ExpenseSupplier
 *
 *
 * @property int $expense_supplier_id
 * @property Carbon $accounting_date
 * @property int $accounting_day
 * @property int $accounted_total_price
 * @property int $quantity
 * @property int $lots
 * @property int|null $product_product_id
 * @property string|null $product_code
 * @property string $product_name
 * @property string|null $size
 * @property string|null $material
 * @property int|null $category_id_1
 * @property string|null $category_name_1
 * @property int|null $supplier_supplier_id
 * @property string|null $supplier_name
 * @property int $tax_amount
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
class ExpenseSupplier extends BaseModel
{
    use SoftDeletes;

    /**
     * Table name
     *
     * @var string
     */
    protected $table = 'expense_supplier';

    /**
     * Primary key
     *
     * @var string
     */
    protected $primaryKey = 'expense_supplier_id';

    /**
     * Incrementing key
     *
     * @var bool
     */
    public $incrementing = true;

    /**
     * Key type
     *
     * @var string
     */
    protected $keyType = 'int';

    /**
     * Mass assignable attributes
     *
     * @var array
     */
    protected $fillable = [
        'accounting_date',
        'accounting_day',
        'accounted_total_price',
        'quantity',
        'lots',

        'product_product_id',
        'product_code',
        'product_name',
        'size',
        'material',

        'category_id_1',
        'category_name_1',

        'supplier_supplier_id',
        'supplier_name',

        'tax_amount',
    ];

    /**
     * Attribute casting
     *
     * @var array
     */
    protected $casts = [
        'accounting_date' => 'date',
        'accounting_day' => 'integer',
        'accounted_total_price' => 'integer',
        'quantity' => 'integer',
        'lots' => 'integer',
        'tax_amount' => 'integer',
    ];

    protected static function booted()
    {
        static::saving(function ($model) {
            $model->quantity = max(0, $model->quantity);
            $model->lots = max(0, $model->lots);
        });
    }

    // ==========================================================
    // Relationships
    // ==========================================================

    /**
     * Product relation
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_product_id', 'product_id');
    }

    /**
     * Category (level 1)
     */
    public function category1(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id_1', 'category_id');
    }

    /**
     * Supplier relation
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_supplier_id', 'supplier_id');
    }

    public function getTotalWithTaxAttribute(): int
    {
        return $this->accounted_total_price + $this->tax_amount;
    }

    public function scopeAccountingMonthBetween($query, string $fromYm, string $toYm)
    {
        return $query->whereRaw("to_char(accounting_date, 'YYYY-MM') BETWEEN ? AND ?", [$fromYm, $toYm]);
    }
}
