<?php

namespace App\Models\Tenant\Back;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductPriceHistory extends Model
{
    use HasFactory;

    protected $table = 'product_price_history';

    protected $primaryKey = 'history_id';

    protected $fillable = [
        'product_id',
        'old_prices',
        'new_prices',
        'applied_at',
    ];

    protected $casts = [
        'old_prices' => 'array',
        'new_prices' => 'array',
        'applied_at' => 'datetime',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id', 'product_id');
    }
}
