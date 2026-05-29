<?php

/**
 * Class ExpenseHasStore
 *
 * Represents the store relationship associated with an expense.
 *
 *
 * @property int $expense_store_id
 * @property int|null $expense_expense_id
 * @property int|null $store_store_id
 * @property string|null $address
 * @property bool|null $del_flag
 * @property bool|null $store_delivery
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExpenseHasStore extends BaseModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'expense_has_store';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'expense_store_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['expense_expense_id', 'store_store_id', 'address', 'del_flag', 'store_delivery'];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'del_flag' => 'boolean',
        'store_delivery' => 'boolean',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * Get the expense that this store entry belongs to.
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
     * Get the store that is linked to this expense entry.
     *
     * @return BelongsTo
     */
    public function store()
    {
        return $this->belongsTo(Store::class, 'store_store_id', 'store_id')->where('del_flag', Store::STATUS_ACTIVE);
    }
}
