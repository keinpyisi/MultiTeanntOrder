<?php

/**
 * Class OrderHasInvoice
 *
 * Represents the pivot table linking orders with invoices, typically used in many-to-many or one-to-many relations.
 *
 *
 * @property int $invoice_order_id
 * @property int $order_order_id
 * @property int $invoice_invoice_id
 * @property int|null $delivery_slip_id
 * @property bool $del_flag
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderHasInvoice extends BaseModel
{
    protected $appends = ['billing_rule_label', 'accounting_rule_label'];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'order_has_invoice';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'invoice_order_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'invoice_order_id',
        'order_order_id',
        'invoice_invoice_id',
        'delivery_slip_id',
        'delivery_delivery_id',
        'delivery_time_delivery_time_id',
        // NEW
        'billing_date',
        'billing_target_month',
        'billing_closing_day',
        'billing_rule',

        'accounting_date',
        'accounting_target_month',
        'accounting_closing_day',
        'accounting_rule',
        // NEW
        'tracking_status',
        'is_delivered',
        'service_name',
        'tracking_history',
        'tracking_error',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'del_flag' => 'boolean',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
        // NEW
        'billing_date' => 'date:Y-m-d',
        'billing_rule' => 'array',

        'accounting_date' => 'date:Y-m-d',
        'accounting_rule' => 'array',

        'is_delivered' => 'boolean',
        'tracking_history' => 'array',
    ];

    /**
     * Get the order that is linked to this invoice relation.
     *
     * @function order
     *
     * @return BelongsTo
     */
    public function order()
    {
        return $this->belongsTo(Order::class, 'order_order_id', 'order_id')->where('del_flag', Order::STATUS_ACTIVE);
    }

    /**
     * Get the invoice that is linked to this order relation.
     *
     * @function invoice
     *
     * @return BelongsTo
     */
    public function invoice()
    {
        return $this->belongsTo(Invoice::class, 'invoice_invoice_id', 'invoice_id')->where(
            'del_flag',
            Order::STATUS_ACTIVE,
        );
    }

    public function getBillingRuleLabelAttribute(): string
    {
        $rule = $this->billing_rule;

        if (is_string($rule)) {
            $rule = json_decode($rule, true);
        }
        if (! is_array($rule)) {
            return '未設定';
        }

        $month = $rule['month_offset'] ?? 0;
        $day = $rule['day'] ?? '';

        if ($day === 99) {
            return ($month ? '翌月' : '当月').'月末';
        }

        return ($month ? '翌月' : '当月')."{$day}日";
    }

    public function getAccountingRuleLabelAttribute(): string
    {
        $rule = $this->accounting_rule;

        if (is_string($rule)) {
            $rule = json_decode($rule, true);
        }

        if (! is_array($rule)) {
            return '未設定';
        }

        $month = (int) ($rule['month_offset'] ?? 0);
        $day = (int) ($rule['day'] ?? 0);

        $monthLabel = $month ? '翌月' : '当月';

        if ($day === 99) {
            return "{$monthLabel}月末計上";
        }

        return "{$monthLabel}{$day}日計上";
    }
}
