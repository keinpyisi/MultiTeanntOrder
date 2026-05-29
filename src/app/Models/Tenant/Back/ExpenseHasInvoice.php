<?php

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;

class ExpenseHasInvoice extends BaseModel
{
    protected $table = 'expense_has_invoice';

    protected $primaryKey = 'expense_invoice_id';

    protected $fillable = [
        'expense_expense_id',
        'invoice_invoice_id',
        'product_product_id',
        'delivery_slip_id',
        'delivery_delivery_id',
        'delivery_time_delivery_time_id',
        'billing_date',
        'billing_target_month',
        'billing_closing_day',
        'billing_rule',
        'del_flag',

        'accounting_date',
        'accounting_target_month',
        'accounting_closing_day',
        'accounting_rule',
    ];

    protected $casts = [
        'billing_date' => 'date',
        'billing_rule' => 'array',
        'del_flag' => 'boolean',
        'accounting_date' => 'date:Y-m-d',
        'accounting_rule' => 'array',
    ];

    public function expense()
    {
        return $this->belongsTo(ExpensesOrder::class, 'expense_expense_id', 'expense_id');
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class, 'invoice_invoice_id', 'invoice_id');
    }

    public function product()
    {
        return $this->belongsTo(ExpenseHasProduct::class, 'product_product_id', 'product_product_id');
    }
}
