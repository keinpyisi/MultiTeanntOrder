<?php

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductMainCategory extends BaseModel
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'product_main_categories';

    protected $fillable = ['name', 'code', 'description', 'sort_order', 'is_active', 'workflow_id', 'type', 'import_to_expense'];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'import_to_expense' => 'boolean',
    ];

    protected $attributes = [
        'import_to_expense' => true,
    ];

    /**
     * このメインカテゴリに紐づくカテゴリー一覧
     */
    public function categories()
    {
        return $this->hasMany(Category::class);
        // 別名なら: hasMany(\App\Models\ProductCategory::class, 'product_main_category_id')
    }

    /**
     * このメインカテゴリが紐づくワークフロー
     */
    public function workflow()
    {
        return $this->belongsTo(Workflow::class, 'workflow_id');
    }

    public function users()
    {
        return $this->belongsToMany(
            User::class,
            'user_has_product_main_categories',
            'product_main_category_id',
            'user_id',
        )->withTimestamps();
    }

    /**
     * Main category has many store prices (one price per store per main category).
     *
     * @return HasMany<StoreMainCategoryPrice>
     */
    public function storeMainCategoryPrices()
    {
        return $this->hasMany(StoreMainCategoryPrice::class, 'product_main_category_id', 'id');
    }
}
