<?php

namespace App\Models\Tenant\Back;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductPriceReservation extends Model
{
    use HasFactory;

    const STATUS_PENDING = 'pending';

    const STATUS_APPLIED = 'applied';

    const STATUS_CANCELLED = 'cancelled';

    protected $table = 'product_price_reservations';

    protected $primaryKey = 'reservation_id';

    protected $fillable = [
        'product_id',
        'status',
        'target_date',
        'target_month',
        'prices',
    ];

    protected $casts = [
        'prices' => 'array',
        'target_date' => 'date',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id', 'product_id');
    }
}
