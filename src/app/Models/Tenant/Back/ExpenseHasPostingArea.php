<?php

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class ExpenseHasPostingArea
 *
 * Represents the relationship between expenses and posting areas.
 *
 *
 * @property int $expense_posting_area_id
 * @property int|null $posting_area_posting_area_id
 * @property int|null $expense_expense_id
 * @property int|null $posting_count
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ExpenseHasPostingArea extends BaseModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'expense_has_posting_area';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'expense_posting_area_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['posting_area_posting_area_id', 'expense_expense_id', 'posting_count'];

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
     * Get the posting area linked to this expense entry.
     *
     * @return BelongsTo
     */
    public function posting_area()
    {
        return $this->belongsTo(PostingArea::class, 'posting_area_posting_area_id', 'posting_area_id')->where(
            'del_flag',
            PostingArea::STATUS_ACTIVE,
        );
    }

    /**
     * Get the expense that this posting area entry belongs to.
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
