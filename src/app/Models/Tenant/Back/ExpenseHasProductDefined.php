<?php

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;

/**
 * Class ExpenseHasProductDefined
 *
 * Represents tenant-defined fields for a specific expense product line
 * (item_1 .. item_100).
 */
class ExpenseHasProductDefined extends BaseModel
{
    /** @var string */
    protected $table = 'expense_has_product_defined';

    /** number of dynamic item_* columns */
    public const TOTAL_ITEMS = 100;

    public const total_items = 100;

    /** @var string */
    protected $primaryKey = 'expense_has_product_define_id';

    /** @var array */
    protected $fillable = ['expense_has_product_product_expense_id'];

    /** @var array */
    protected $casts = [
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        // Dynamically add item_1..item_100 to fillable
        for ($i = 1; $i <= self::TOTAL_ITEMS; $i++) {
            $this->fillable[] = "item_{$i}";
        }
    }

    /**
     * Belongs to a specific ExpenseHasProduct row.
     */
    public function expense_has_product()
    {
        // FK on this table: expense_has_product_product_expense_id
        // Owner key on parent: product_expense_id
        return $this->belongsTo(ExpenseHasProduct::class, 'expense_has_product_product_expense_id', 'product_expense_id');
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
     * Extract item_1..item_100 from input (e.g. cart/expense payload).
     * Normalizes empty string '' to null.
     */
    public static function extractItems(array $define): array
    {
        $items = [];

        for ($i = 1; $i <= self::TOTAL_ITEMS; $i++) {
            $k = "item_{$i}";
            if (array_key_exists($k, $define)) {
                $v = $define[$k];
                $items[$k] = $v === '' ? null : $v;
            }
        }

        return $items;
    }
}
