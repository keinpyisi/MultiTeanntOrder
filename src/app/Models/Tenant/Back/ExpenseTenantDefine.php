<?php

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class ExpenseTenantDefine
 *
 * Represents customizable expense-specific tenant-defined data
 * (item_1 .. item_100).
 *
 *
 * @property int $expense_tenant_define_id
 * @property int|null $expense_expense_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ExpenseTenantDefine extends BaseModel
{
    /** @var string */
    protected $table = 'expense_tenant_define';

    /** number of dynamic item_* columns */
    public const TOTAL_ITEMS = 100;

    public const total_items = 100;

    /** @var string */
    protected $primaryKey = 'expense_tenant_define_id';

    /** @var array */
    protected $fillable = ['expense_expense_id'];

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
     * Relationship: belongs to Expense.
     *
     * @return BelongsTo
     */
    public function expense()
    {
        return $this->belongsTo(Expense::class, 'expense_expense_id', 'expense_id')->where(
            'del_flag',
            Expense::STATUS_ACTIVE,
        );
    }

    /**
     * Get a custom item value by its number (item_1 .. item_100).
     */
    public function getItem(int $number): ?string
    {
        if ($number >= 1 && $number <= self::TOTAL_ITEMS) {
            return $this->{"item_{$number}"} ?? null;
        }

        return null;
    }

    /**
     * Set a custom item value by its number (item_1 .. item_100).
     */
    public function setItem(int $number, ?string $value): bool
    {
        if ($number >= 1 && $number <= self::TOTAL_ITEMS) {
            $this->{"item_{$number}"} = $value;

            return true;
        }

        return false;
    }

    /**
     * Extract only item_1..item_100 from input payload.
     * Normalizes empty string '' to null.
     */
    public static function extractItems(array $payload): array
    {
        $items = [];

        for ($i = 1; $i <= self::TOTAL_ITEMS; $i++) {
            $key = "item_{$i}";
            if (array_key_exists($key, $payload)) {
                $items[$key] = $payload[$key] === '' ? null : $payload[$key];
            }
        }

        return $items;
    }
}
