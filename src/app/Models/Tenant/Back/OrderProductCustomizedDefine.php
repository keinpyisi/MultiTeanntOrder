<?php

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderProductCustomizedDefine extends BaseModel
{
    // This Modal is For Order Product Which want customized Data to Show
    // Normal Order Product Define Data is Copy From Product Defined
    /** @var string */
    protected $table = 'order_has_product_customized_defined';

    /** number of dynamic item_* columns */
    public const TOTAL_ITEMS = 100;

    public const total_items = 100;

    /** @var string */
    protected $primaryKey = 'order_has_product_customized_defined_id';

    /** @var array */
    protected $fillable = ['product_product_id', 'order_order_id'];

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
     * Bulk create customized rows for one order.
     *
     * @param  array  $productsData  // same structure as $inputs->products_data
     *                               // each element may have 'product_product_id' and 'cart_tenant_define'
     */
    public static function bulkCreateForOrder(int $orderId, array $productsData): void
    {
        $rows = [];
        $now = now();

        foreach ($productsData as $product) {
            if (empty($product['product_product_id'])) {
                continue;
            }

            $base = [
                'order_order_id' => $orderId,
                'product_product_id' => $product['product_product_id'],
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $mergedSource = array_merge(
                is_array($product['cart_tenant_define'] ?? []) ? $product['cart_tenant_define'] : [],
                $product
            );
            $items = self::extractItems($mergedSource);
            $rows[] = array_merge($base, $items);
        }

        if (! empty($rows)) {
            // timestamps は手動で入れているので insert でOK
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

    /**
     * Get the product that is linked to this order.
     *
     * @function product
     *
     * @return BelongsTo
     */
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_product_id', 'product_id');
    }

    /**
     * Get the order that this product is linked to.
     *
     * @function order
     *
     * @return BelongsTo
     */
    public function order()
    {
        return $this->belongsTo(Order::class, 'order_order_id', 'order_id')->where('del_flag', Order::STATUS_ACTIVE);
    }
}
