<?php

/**
 * Invoice Model
 *
 * Manages invoice data, delivery relationships, and sequential code generation.
 *
 *
 * @property int $invoice_id
 * @property int $delivery_delivery_id
 * @property string $invoice_cd
 * @property bool $del_flag
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class Invoice extends BaseModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'invoice';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'invoice_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['delivery_delivery_id', 'invoice_cd', 'del_flag', 'supplier_supplier_id', 'order_order_id'];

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
     * Get the delivery record associated with the invoice.
     *
     * @return BelongsTo
     */
    public function delivery()
    {
        return $this->belongsTo(Delivery::class, 'delivery_delivery_id', 'delivery_id')->where(
            'del_flag',
            Delivery::STATUS_ACTIVE,
        );
    }

    /**
     * Get the delivery record associated with the invoice.
     *
     * @return BelongsTo
     */
    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_supplier_id', 'supplier_id')->where(
            'del_flag',
            Supplier::STATUS_ACTIVE,
        );
    }

    /**
     * Generate a new sequential invoice code like INV_00001.
     */
    public static function generateInvoiceCode(): string
    {
        $prefix = 'INV_';
        $nextVal = DB::select("SELECT nextval('invoice_code_seq') as seq")[0]->seq;

        return $prefix.str_pad($nextVal, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Scope to retrieve only active (non-deleted) invoices.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeActive($query)
    {
        return $query->where('del_flag', self::STATUS_ACTIVE);
    }
}
