<?php

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class ExpenseHasProduct
 *
 * Represents the pivot relationship between expenses and products.
 *
 *
 * @property int $product_expense_id
 * @property int|null $expense_expense_id
 * @property int|null $product_product_id
 * @property int|null $category_1
 * @property int|null $category_2
 * @property int|null $category_3
 * @property int|null $category_4
 * @property int|null $category_5
 * @property string|null $delivery_date
 * @property int|null $quantity
 * @property int|null $supplier_confirmed
 * @property string|null $confirmed_delivery_date
 * @property int|null $price
 * @property string|null $product_name
 * @property string|null $product_cd
 * @property string|null $supplier_name
 * @property int|null $hq_confirmed
 * @property int|null $deliver_confirmed
 * @property string|null $status_name
 * @property bool|null $store_manager_confirmed
 * @property bool|null $rejected
 * @property bool|null $total_cost_reduced
 * @property bool|null $rejected_confirm
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ExpenseHasProduct extends BaseModel
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'expense_has_product';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'product_expense_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'expense_expense_id',
        'product_product_id',

        // categories (copied snapshot)
        'category_1',
        'category_2',
        'category_3',
        'category_4',
        'category_5',

        // order-line fields
        'delivery_date',
        'quantity',
        'supplier_confirmed',
        'confirmed_delivery_date',
        'status_name',
        'price',

        // snapshot strings
        'product_name',
        'product_cd',
        'supplier_name',
        'parent_category_name',

        // approvals
        'hq_confirmed',
        'deliver_confirmed',
        'store_manager_confirmed',
        'rejected',
        'total_cost_reduced',
        'rejected_confirm',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        // NOTE: in your migration supplier_confirmed/hq_confirmed/deliver_confirmed are integer-ish flags.
        // Keep them as integer unless you REALLY want boolean conversion.
        'store_manager_confirmed' => 'boolean',
        'rejected' => 'boolean',
        'total_cost_reduced' => 'boolean',
        'rejected_confirm' => 'boolean',

        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * Get the expense that this product is linked to.
     *
     * @return BelongsTo
     */
    public function expense()
    {
        return $this->belongsTo(ExpensesOrder::class, 'expense_expense_id', 'expense_id')->where(
            'del_flag',
            ExpensesOrder::STATUS_ACTIVE,
        );
    }

    /**
     * Get the product that is linked to this expense.
     *
     * @return BelongsTo
     */
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_product_id', 'product_id');
    }

    /**
     * One-to-one: tenant-defined fields for this expense line.
     */
    public function defined()
    {
        // child FK: expense_has_product_product_expense_id
        // parent PK: product_expense_id
        return $this->hasOne(
            ExpenseHasProductDefined::class,
            'expense_has_product_product_expense_id',
            'product_expense_id',
        );
    }

    /**
     * Expense product customized define (items_1..100)
     * Stored per (expense_expense_id, product_product_id).
     *
     * NOTE: This is not linked by product_expense_id (line id).
     */
    public function tenantProductDefine()
    {
        return $this->hasOne(
            ExpenseHasProductCustomizedDefine::class,
            'product_product_id', // child FK
            'product_product_id', // parent local key
        );
    }

    /**
     * Convenience relations for category_1..5 -> category table (optional but useful).
     * Keeps naming explicit to avoid confusion.
     */
    public function category1()
    {
        return $this->belongsTo(Category::class, 'category_1', 'category_id')->where('del_flag', Category::STATUS_ACTIVE);
    }

    public function category2()
    {
        return $this->belongsTo(Category::class, 'category_2', 'category_id')->where('del_flag', Category::STATUS_ACTIVE);
    }

    public function category3()
    {
        return $this->belongsTo(Category::class, 'category_3', 'category_id')->where('del_flag', Category::STATUS_ACTIVE);
    }

    public function category4()
    {
        return $this->belongsTo(Category::class, 'category_4', 'category_id')->where('del_flag', Category::STATUS_ACTIVE);
    }

    public function category5()
    {
        return $this->belongsTo(Category::class, 'category_5', 'category_id')->where('del_flag', Category::STATUS_ACTIVE);
    }
}
