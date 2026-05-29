<?php

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;

class ExpensesOrderCategory extends BaseModel
{
    protected $table = 'expense_has_category';

    protected $primaryKey = 'expense_category_link_id';

    protected $fillable = ['expense_expense_id', 'category_id', 'expense_category_id', 'del_flag'];

    protected $casts = [
        'del_flag' => 'boolean',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    public function expense()
    {
        return $this->belongsTo(ExpensesOrder::class, 'expense_expense_id', 'expense_id')->where(
            'del_flag',
            ExpensesOrder::STATUS_ACTIVE,
        );
    }

    public function category()
    {
        // Category::active() may include NULL depending on DB history
        return $this->belongsTo(Category::class, 'category_id', 'category_id')->active();
    }

    public function expenseCategory()
    {
        // ExpenseCategory::active() handles del_flag = 0 / NULL safely (PostgreSQL boolean-friendly)
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id', 'expense_category_id')->active();
    }

    public function scopeActive($query)
    {
        return $query->where('del_flag', self::STATUS_ACTIVE);
    }
}
