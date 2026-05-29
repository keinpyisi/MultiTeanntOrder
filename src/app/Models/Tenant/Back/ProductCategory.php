<?php

/**
 * Class ProductCategory
 *
 * Represents the product-to-category mapping including hierarchical category references and store group bindings.
 *
 *
 * @property int $pcs_id
 * @property int $product_product_id
 * @property int|null $category_id_1
 * @property int|null $category_id_2
 * @property int|null $category_id_3
 * @property int|null $category_id_4
 * @property int|null $category_id_5
 * @property int|null $store_group_id
 * @property bool $del_flag
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property-read Product|null $product
 * @property-read Category|null $category1
 * @property-read Category|null $category2
 * @property-read Category|null $category3
 * @property-read Category|null $category4
 * @property-read Category|null $category5
 * @property-read \Illuminate\Database\Eloquent\Collection|ProductCategoryStoreGroup[] $store_groups
 */

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductCategory extends BaseModel
{
    /**
     * The number of category levels allowed.
     *
     * @var int
     */
    const CATEGORY_COUNT = 5;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'product_has_category';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'pcs_id';

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        $this->fillable = array_merge(['product_product_id', 'store_group_id', 'del_flag'], $this->generateCategoryIds());
    }

    protected function generateCategoryIds(): array
    {
        $fields = [];
        for ($i = 1; $i <= ProductCategory::CATEGORY_COUNT; $i++) {
            $fields[] = "category_id_{$i}";
        }

        return $fields;
    }

    protected $casts = [
        'del_flag' => 'boolean',
    ];

    /**
     * Relationship: The product that this category set belongs to.
     *
     * @return BelongsTo
     */
    public function product()
    {
        return $this->belongsTo(Product::class)->where('del_flag', Product::STATUS_ACTIVE);
    }

    /**
     * Relationship: First-level category.
     *
     * @return BelongsTo
     */
    public function category1()
    {
        return $this->belongsTo(Category::class, 'category_id_1')->where('del_flag', Category::STATUS_ACTIVE);
    }

    /**
     * Relationship: Second-level category.
     *
     * @return BelongsTo
     */
    public function category2()
    {
        return $this->belongsTo(Category::class, 'category_id_2')->where('del_flag', Category::STATUS_ACTIVE);
    }

    /**
     * Relationship: Third-level category.
     *
     * @return BelongsTo
     */
    public function category3()
    {
        return $this->belongsTo(Category::class, 'category_id_3')->where('del_flag', Category::STATUS_ACTIVE);
    }

    /**
     * Relationship: Fourth-level category.
     *
     * @return BelongsTo
     */
    public function category4()
    {
        return $this->belongsTo(Category::class, 'category_id_4')->where('del_flag', Category::STATUS_ACTIVE);
    }

    /**
     * Relationship: Fifth-level category.
     *
     * @return BelongsTo
     */
    public function category5()
    {
        return $this->belongsTo(Category::class, 'category_id_5')->where('del_flag', Category::STATUS_ACTIVE);
    }

    /**
     * Relationship: Store groups associated with this product-category mapping.
     *
     * @return HasMany
     */
    public function store_groups()
    {
        return $this->hasMany(ProductCategoryStoreGroup::class, 'product_category_pcs_id', 'pcs_id')->where(
            'del_flag',
            ProductCategoryStoreGroup::STATUS_ACTIVE,
        );
    }

    /**
     * Scope for active records.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeActive($query)
    {
        return $query->where('del_flag', self::STATUS_ACTIVE);
    }
}
