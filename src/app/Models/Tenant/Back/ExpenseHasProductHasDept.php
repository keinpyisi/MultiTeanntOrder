<?php

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class ExpenseHasProductHasDept
 *
 * Pivot table linking an expense product line (expense_has_product)
 * with departments (dept).
 *
 *
 * @property int $expense_product_dept_id
 * @property int|null $expense_has_product_product_expense_id
 * @property int|null $dept_dept_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ExpenseHasProductHasDept extends BaseModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'expense_has_product_has_dept';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'expense_product_dept_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['expense_has_product_product_expense_id', 'dept_dept_id'];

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
     * Get the expense product line this pivot belongs to.
     *
     * @return BelongsTo
     */
    public function expense_has_product()
    {
        return $this->belongsTo(ExpenseHasProduct::class, 'expense_has_product_product_expense_id', 'product_expense_id');
    }

    /**
     * Get the dept linked to this expense product line.
     *
     * @return BelongsTo
     */
    public function dept()
    {
        return $this->belongsTo(Dept::class, 'dept_dept_id', 'dept_id')->where('del_flag', Dept::STATUS_ACTIVE);
    }
}
