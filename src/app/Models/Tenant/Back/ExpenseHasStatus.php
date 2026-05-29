<?php

/**
 * Class ExpenseHasStatus
 *
 * Represents the relationship between expenses and their statuses.
 *
 *
 * @property int $expense_status_id
 * @property int|null $expense_expense_id
 * @property int|null $status_status_id
 * @property bool|null $del_flag
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExpenseHasStatus extends BaseModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'expense_has_status';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'expense_status_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['expense_expense_id', 'status_status_id', 'del_flag'];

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
     * Get the expense associated with this status entry.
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
     * Get the status record linked to this expense.
     *
     * @return BelongsTo
     */
    public function status()
    {
        return $this->belongsTo(Status::class, 'status_status_id', 'status_id')->where('del_flag', Status::STATUS_ACTIVE);
    }

    /**
     * Scope a query to only include active rows.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeActive($query)
    {
        return $query->where('del_flag', self::STATUS_ACTIVE);
    }
}
