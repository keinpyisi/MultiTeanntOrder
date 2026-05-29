<?php

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class ExpenseHasProductCustomizedDefine
 *
 * Customized (tenant-defined) fields for an expense order product line.
 * Stores item_1 .. item_100 per (expense_expense_id, product_product_id).
 *
 *
 * @property int $expense_has_product_customized_defined_id
 * @property int|null $expense_expense_id
 * @property int|null $product_product_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ExpenseHasProductCustomizedDefine extends BaseModel
{
    /** @var string */
    protected $table = 'expense_has_product_customized_defined';

    /** number of dynamic item_* columns */
    public const total_items = 100;

    public const TOTAL_ITEMS = 100;

    /** @var string */
    protected $primaryKey = 'expense_has_product_customized_defined_id';

    /** @var array */
    protected $fillable = ['expense_expense_id', 'product_product_id'];

    /** @var array */
    protected $casts = [
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        // Dynamically add item_1..item_100 to fillable
        for ($i = 1; $i <= self::total_items; $i++) {
            $this->fillable[] = "item_{$i}";
        }
    }

    /**
     * Bulk create customized rows for one expense.
     *
     * @param  array  $productsData  // each element may have 'product_product_id'
     */
    public static function bulkCreateForExpense(int $expenseId, array $productsData): void
    {
        $rows = [];
        $now = now();

        foreach ($productsData as $product) {
            if (empty($product['product_product_id'])) {
                continue;
            }

            $rows[] = [
                'expense_expense_id' => $expenseId,
                'product_product_id' => $product['product_product_id'],
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if (! empty($rows)) {
            self::insert($rows);
        }
    }

    /** Get a custom item value (item_1..item_100). */
    public function getItem(int $number): ?string
    {
        if ($number >= 1 && $number <= self::TOTAL_ITEMS) {
            return $this->{"item_{$number}"} ?? null;
        }

        return null;
    }

    /** Set a custom item value (item_1..item_100). */
    public function setItem(int $number, ?string $value): bool
    {
        if ($number >= 1 && $number <= self::TOTAL_ITEMS) {
            $this->{"item_{$number}"} = $value;

            return true;
        }

        return false;
    }

    /**
     * Extract only item_1..item_100 from a payload; normalize '' to null.
     */
    public static function extractItems(array $cartDefine): array
    {
        $items = [];
        for ($i = 1; $i <= self::TOTAL_ITEMS; $i++) {
            $k = "item_{$i}";
            if (array_key_exists($k, $cartDefine)) {
                $v = $cartDefine[$k];
                $items[$k] = $v === '' ? null : $v;
            }
        }

        return $items;
    }

    /**
     * Get the product linked to this customized define row.
     *
     * @return BelongsTo
     */
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_product_id', 'product_id');
    }

    /**
     * Get the expense linked to this customized define row.
     *
     * @return BelongsTo
     */
    public function expense()
    {
        return $this->belongsTo(ExpensesOrder::class, 'expense_expense_id', 'expense_id')->where(
            'del_flag',
            ExpensesOrder::STATUS_ACTIVE,
        );
    }
}
