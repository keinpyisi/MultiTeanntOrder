<?php

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Class ProductHasSize
 *
 * @property int $product_has_size_id
 * @property int $product_product_id
 * @property string|null $size
 * @property bool $del_flag
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class ProductHasSize extends BaseModel
{
    use HasFactory;

    protected $table = 'product_has_size';

    protected $primaryKey = 'product_has_size_id';

    protected $fillable = [
        'product_product_id',
        'size',
        'del_flag',
    ];

    protected $casts = [
        'del_flag' => 'boolean',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_product_id', 'product_id');
    }
}
