<?php

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;

class OrderProductDefine extends BaseModel
{
    /** @var string */
    protected $table = 'order_has_product_defined';

    /** number of dynamic item_* columns */
    public const TOTAL_ITEMS = 100;

    public const total_items = 100;

    /** @var string */
    protected $primaryKey = 'order_has_product_define_id';

    /** @var array */
    protected $fillable = ['order_has_product_product_order_id'];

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
     * Belongs to a specific OrderHasProduct row.
     */
    public function order_has_product()
    {
        // FK on this table: order_has_product_product_order_id
        // Owner key on parent: product_order_id
        return $this->belongsTo(OrderHasProduct::class, 'order_has_product_product_order_id', 'product_order_id');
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

    // App\Models\Tenant\Back\OrderProductDefine.php

    public static function extractItems(array $cartDefine): array
    {
        // Collect only item_1..item_100; normalize '' to null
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
}
