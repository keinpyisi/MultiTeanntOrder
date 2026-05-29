<?php

/**
 * Class ExpenseTenantDefine
 *
 * Represents customizable expense-specific tenant-defined data
 * (e.g., item_1 to item_100).
 *
 *
 * @property int $expense_tenant_define_id
 * @property int|null $expense_expense_id
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExpensesOrderTenantDefine extends BaseModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'expense_tenant_define';

    /**
     * Total dynamic items count.
     */
    public const total_items = 100;

    public const TOTAL_ITEMS = 100;

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'expense_tenant_define_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['expense_expense_id'];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * Initialize the model with dynamic fillable attributes.
     */
    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        // Dynamically add item_1 through item_100 to fillable
        for ($i = 1; $i <= self::TOTAL_ITEMS; $i++) {
            $this->fillable[] = "item_{$i}";
        }
    }

    /**
     * Relationship: Belongs to an expense.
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

    /**
     * Get a custom item value by its number (item_1 to item_100).
     */
    public function getItem(int $number): ?string
    {
        if ($number >= 1 && $number <= self::TOTAL_ITEMS) {
            return $this->{'item_'.$number};
        }

        return null;
    }

    /**
     * Set a custom item value by its number.
     */
    public function setItem(int $number, ?string $value): bool
    {
        if ($number >= 1 && $number <= self::TOTAL_ITEMS) {
            $this->{'item_'.$number} = $value;

            return true;
        }

        return false;
    }
}
