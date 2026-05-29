<?php

/**
 * Class Expense
 *
 * Represents an expense-order placed by a user in the system.
 *
 * @property int $expense_id
 * @property string|null $expense_no
 * @property \Illuminate\Support\Carbon|null $expense_date
 * @property string|null $title
 * @property string|null $chirashi_sale_start_date
 * @property string|null $chirashi_sale_end_date
 * @property bool|null $will_do_posting
 * @property string|null $posting_delivery_start_date
 * @property string|null $posting_delivery_end_date
 * @property int|null $store_total_unit
 * @property string|null $store_delivery_date
 * @property int|null $delivery_time_id
 * @property string|null $estimate_posting_cost
 * @property string|null $estimate_printing_cost
 * @property string|null $estimate_delivery_cost
 * @property string|null $total_estimate_cost
 * @property string|null $posting_cost
 * @property string|null $printing_cost
 * @property string|null $delivery_cost
 * @property string|null $total_cost
 * @property string|null $estimate_product_cost
 * @property string|null $total_product_cost
 * @property string|null $total_tax
 * @property int|null $tax_tax_id
 * @property string|null $data_register_end_date
 * @property string|null $first_time_approval_date
 * @property string|null $final_approval_date
 * @property int|null $user_id
 * @property bool|null $del_flag
 * @property int|null $expense_category_expense_category_id
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */

namespace App\Models\Tenant\Back;

use App\Enums\DISK;
use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ExpensesOrder extends BaseModel
{
    // (You can reuse the same statuses as Order if needed)
    const STATUS_CONFIRMED = '確定';

    const STATUS_CANCELLED = 'キャンセル';

    const STATUS_DRAFT = '下書き';

    const STATUS_IN_PROGRESS = '製作中';

    const STATUS_SHIPPED = '出荷済み';

    const STATUS_DELIVERING = '発送';

    const STATUS_APPROVED = '承認';

    const STATUS_SUPPLIER_APPROVED = 'サップライヤー承認';

    const STATUS_REJECTED = '拒否';

    const STATUS_PENDING = '保留';

    const STATUS_PROCESSING = '処理中';

    const STATUS_RETURNED = '差し戻し';

    const STATUS_DELIVERED = '配達中';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'expense';

    /**
     * {@inheritDoc}
     */
    protected $primaryKey = 'expense_id';

    /**
     * {@inheritDoc}
     */
    protected $fillable = [
        'expense_no',
        'expense_date',
        'title',
        'chirashi_sale_start_date',
        'chirashi_sale_end_date',
        'will_do_posting',
        'posting_delivery_start_date',
        'posting_delivery_end_date',
        'store_total_unit',
        'store_delivery_date',
        'delivery_time_id',
        'estimate_posting_cost',
        'estimate_printing_cost',
        'estimate_delivery_cost',
        'total_estimate_cost',
        'posting_cost',
        'printing_cost',
        'delivery_cost',
        'total_cost',
        'tax_tax_id',
        'data_register_end_date',
        'first_time_approval_date',
        'final_approval_date',
        'user_id',
        'del_flag',
        'expense_category_expense_category_id',
        'remarks',
        'estimate_product_cost',
        'total_product_cost',
        'total_tax',
        'over_budget',
        'limit_budget',
        'product_main_category_id',
        'import_file_name',
    ];

    protected $appends = [
        'invoice_accounting_target_month',
        'primary_store_id',
        'primary_store_name',
        'primary_store_group_name',
        'category_names',
        'parent_category_names',
        'parent_category_name',
        'all_category_names',
        'file_names',
    ];

    /**
     * {@inheritDoc}
     */
    protected $casts = [
        'will_do_posting' => 'boolean',
        'del_flag' => 'boolean',
        'estimate_posting_cost' => 'decimal:2',
        'estimate_printing_cost' => 'decimal:2',
        'estimate_delivery_cost' => 'decimal:2',
        'total_estimate_cost' => 'decimal:2',
        'posting_cost' => 'decimal:2',
        'printing_cost' => 'decimal:2',
        'delivery_cost' => 'decimal:2',
        'total_cost' => 'decimal:2',
        'estimate_product_cost' => 'decimal:2',
        'total_product_cost' => 'decimal:2',
        'total_tax' => 'decimal:2',
        'over_budget' => 'boolean',
        'limit_budget' => 'boolean',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    // Be Sure to Add a New Items Downwards
    // Don't Rearrange the Index.
    public static function allTableList(): array
    {
        $list = [
            // ------------------------
            // Base fields
            // ------------------------
            ['label' => __('lang.table_expense_id'), 'field' => 'expense_id'],
            ['label' => __('lang.table_expense_no'), 'field' => 'expense_no'],
            ['label' => __('lang.table_expense_datetime'), 'field' => 'created_at'],
            ['label' => __('lang.table_title'), 'field' => 'title'],

            // ------------------------
            // Date / posting / delivery
            // ------------------------
            ['label' => __('lang.table_chirashi_start_date'), 'field' => 'chirashi_sale_start_date'],
            ['label' => __('lang.table_chirashi_end_date'), 'field' => 'chirashi_sale_end_date'],
            ['label' => __('lang.table_posting_scheduled'), 'field' => 'will_do_posting', 'type' => 'bool'],
            ['label' => __('lang.table_posting_start_date'), 'field' => 'posting_delivery_start_date'],
            ['label' => __('lang.table_posting_end_date'), 'field' => 'posting_delivery_end_date'],
            ['label' => __('lang.table_store_total_unit'), 'field' => 'store_total_unit', 'empty' => '0'],
            ['label' => __('lang.table_store_delivery_date'), 'field' => 'store_delivery_date'],
            ['label' => __('lang.table_delivery_time_id'), 'field' => 'delivery_time_id', 'empty' => '0'],

            // ------------------------
            // Estimate
            // ------------------------
            ['label' => __('lang.table_est_posting_cost'), 'field' => 'estimate_posting_cost', 'type' => 'currency'],
            ['label' => __('lang.table_est_printing_cost'), 'field' => 'estimate_printing_cost', 'type' => 'currency'],
            ['label' => __('lang.table_est_delivery_cost'), 'field' => 'estimate_delivery_cost', 'type' => 'currency'],
            ['label' => __('lang.table_est_product_total_cost'), 'field' => 'estimate_product_cost', 'type' => 'currency'],
            ['label' => __('lang.table_est_total_cost'), 'field' => 'total_estimate_cost', 'type' => 'currency'],

            // ------------------------
            // Actual
            // ------------------------
            ['label' => __('lang.table_act_posting_cost'), 'field' => 'posting_cost', 'type' => 'currency'],
            ['label' => __('lang.table_act_printing_cost'), 'field' => 'printing_cost', 'type' => 'currency'],
            ['label' => __('lang.table_act_delivery_cost'), 'field' => 'delivery_cost', 'type' => 'currency'],
            ['label' => __('lang.table_act_product_total_cost'), 'field' => 'total_product_cost', 'type' => 'currency'],
            ['label' => __('lang.table_tax_amount'), 'field' => 'total_tax', 'type' => 'currency'],
            ['label' => __('lang.table_total_cost_direct'), 'field' => 'total_cost', 'type' => 'currency'],

            // ------------------------
            // Tax / approval dates
            // ------------------------
            ['label' => __('lang.table_tax_id'), 'field' => 'tax_tax_id', 'empty' => '0'],
            ['label' => __('lang.table_closing_date'), 'field' => 'data_register_end_date'],
            ['label' => __('lang.table_first_approval_date'), 'field' => 'first_time_approval_date'],
            ['label' => __('lang.table_final_approval_date_direct'), 'field' => 'final_approval_date'],

            // ------------------------
            // User / flags / meta
            // ------------------------
            ['label' => __('lang.table_register_user_id'), 'field' => 'user_id'],
            ['label' => __('lang.table_del_flag'), 'field' => 'del_flag', 'type' => 'bool'],
            ['label' => __('lang.table_created_at'), 'field' => 'created_at'],
            ['label' => __('lang.table_updated_at'), 'field' => 'updated_at'],

            // ------------------------
            // Expense category FK + remarks
            // ------------------------
            ['label' => __('lang.table_expense_category_id'), 'field' => 'expense_category_expense_category_id', 'empty' => '0'],
            ['label' => __('lang.table_remarks'), 'field' => 'remarks'],
            ['label' => __('lang.table_import_filename'), 'field' => 'file_names.mask'],

            // ------------------------
            // Relation display
            // ------------------------
            ['label' => __('lang.table_delivery_time_direct'), 'field' => 'deliveryTime.delivery_time', 'empty' => '未設定'],
            ['label' => __('lang.table_tax_rate'), 'field' => 'tax.tax_percentage', 'empty' => '10'],
            ['label' => __('lang.table_tax_name'), 'field' => 'tax.tax_name', 'empty' => 'デフォールト'],
            ['label' => __('lang.table_tax_del_flag'), 'field' => 'tax.del_flag'],
            // ExpenseCategory model column is "expenses_category_name"
            ['label' => __('lang.table_expense_category_direct'), 'field' => 'expense_category.expenses_category_name', 'empty' => '未設定'],
            ['label' => __('lang.table_register_user'), 'field' => 'user.user_name', 'empty' => '未設定'],

            // ------------------------
            // Status (expense_has_status latest)
            // ------------------------
            [
                'label' => __('lang.table_expense_status'),
                'field' => 'expense_has_status',
                'type' => 'latest',
                'textKey' => 'status.status',
                'empty' => '未設定',
            ],

            // ------------------------
            // Stores (normal)
            // ------------------------
            [
                'label' => __('lang.table_all_store_name'),
                'field' => 'expense_has_stores',
                'type' => 'list',
                'textKey' => 'store.store_official_name',
                'split_list_into' => 10,
                'split_header_fmt' => '{label} #{n}',
                'empty' => '未設定',
            ],
            [
                'label' => __('lang.table_all_store_address'),
                'field' => 'expense_has_stores',
                'type' => 'list',
                'textKey' => 'store.address',
                'split_list_into' => 10,
                'split_header_fmt' => '{label} #{n}',
                'empty' => '未設定',
            ],

            // ------------------------
            // Stores (delivery)
            // ------------------------
            [
                'label' => __('lang.table_delivery_store_name'),
                'field' => 'expense_has_stores_delivery',
                'type' => 'list',
                'textKey' => 'store.store_official_name',
                'split_list_into' => 10,
                'split_header_fmt' => '{label} #{n}',
                'empty' => '未設定',
            ],
            [
                'label' => __('lang.table_delivery_store_address'),
                'field' => 'expense_has_stores_delivery',
                'type' => 'list',
                'textKey' => 'store.address',
                'split_list_into' => 10,
                'split_header_fmt' => '{label} #{n}',
                'empty' => '未設定',
            ],

            // ------------------------
            // Categories link table
            // ------------------------
            [
                'label' => __('lang.table_category_master'),
                'field' => 'masterCategories',
                'type' => 'list',
                'textKey' => 'category.category_name',
                'split_list_into' => 10,
                'empty' => '未設定',
            ],
            [
                'label' => __('lang.table_expense_category_link'),
                'field' => 'expenseCategories',
                'type' => 'list',
                // ExpenseCategory model column is "expenses_category_name"
                'textKey' => 'expenseCategory.expenses_category_name',
                'split_list_into' => 10,
                'empty' => '未設定',
            ],
            [
                // Combined: Category(category_name) + ExpenseCategory(expenses_category_name) into one list
                'label' => __('lang.table_category_master').' / '.__('lang.table_expense_category_link'),
                'field' => 'all_category_names',
                'type' => 'list',
                'textKey' => 'name',
                'split_list_into' => 10,
                'empty' => '未設定',
            ],

            // ------------------------
            // Products summary
            // ------------------------
            ['label' => __('lang.table_item_count'), 'field' => 'products', 'type' => 'count', 'empty' => '0'],
            [
                'label' => __('lang.table_supplier_name_direct'),
                'field' => 'products',
                'type' => 'list',
                'textKey' => 'product.supplier.supplier_name',
                'empty' => '未設定',
            ],
            [
                'label' => __('lang.table_product_name'),
                'field' => 'products',
                'type' => 'list',
                'textKey' => 'product_name',
                'empty' => '未設定',
            ],
            [
                'label' => __('lang.table_product_cd'),
                'field' => 'products',
                'type' => 'list',
                'textKey' => 'product_cd',
                'empty' => '未設定',
            ],
            [
                'label' => __('lang.table_parent_category'),
                'field' => 'parent_category_name',
                'empty' => '未設定',
            ],
            [
                'label' => __('lang.table_quantity'),
                'field' => 'products',
                'type' => 'list',
                'textKey' => 'quantity',
                'empty' => '0',
            ],
            [
                'label' => __('lang.table_unit_price'),
                'field' => 'products',
                'type' => 'list',
                'textKey' => 'price',
                'empty' => '0',
            ],
            [
                'label' => __('lang.table_desired_delivery_date'),
                'field' => 'products',
                'type' => 'list',
                'textKey' => 'delivery_date',
                'format' => 'date',
                'empty' => '未設定',
            ],
            [
                'label' => __('lang.table_confirmed_delivery_date'),
                'field' => 'products',
                'type' => 'list',
                'textKey' => 'confirmed_delivery_date',
                'format' => 'date',
                'empty' => '未設定',
            ],
            [
                'label' => __('lang.table_line_status_name'),
                'field' => 'products',
                'type' => 'list',
                'textKey' => 'status_name',
                'empty' => '未設定',
            ],
        ];

        for ($i = 1; $i <= 100; $i++) {
            $list[] = [
                'label' => __('lang.table_expense_tenant_define')."（item_{$i}）",
                'field' => "tenantDefine.item_{$i}",
                'empty' => '未設定',
            ];
        }

        for ($i = 1; $i <= 100; $i++) {
            $list[] = [
                'label' => __('lang.table_expense_product_custom_define_loop')."（item_{$i}）",
                'field' => 'tenant_product_define',
                'type' => 'list',
                'textKey' => "item_{$i}",
                'empty' => '未設定',
            ];
        }

        $extra = [
            ['label' => __('lang.table_over_budget'), 'field' => 'over_budget', 'type' => 'bool'],
            ['label' => __('lang.table_limit_budget'), 'field' => 'limit_budget', 'type' => 'bool'],
            ['label' => __('lang.table_accounting_month'), 'field' => 'invoice_accounting_target_month', 'empty' => '未設定'],
            ['label' => __('lang.table_order_store_no'), 'field' => 'primary_store_id', 'empty' => '未設定'],
            ['label' => __('lang.table_order_store_name'), 'field' => 'primary_store_name', 'empty' => '未設定'],
            ['label' => __('lang.table_order_store_group'), 'field' => 'primary_store_group_name', 'empty' => '未設定'],
            ['label' => __('lang.table_main_category'), 'field' => 'mainCategory.name', 'empty' => '未設定'],
            [
                'label' => __('lang.table_parent_category'),
                'field' => 'parent_category_name',
                'empty' => '未設定',
            ],
            [
                'label' => 'カテゴリ',
                'field' => 'category_names',
                'type' => 'list',
                'textKey' => 'name',
                'empty' => '未設定',
            ],
            [
                'label' => __('lang.table_order_store_name'),
                'field' => 'expense_has_stores',
                'type' => 'list',
                'textKey' => 'store.store_official_name',
                'split_list_into' => 10,
                'split_header_fmt' => '',
                'empty' => '未設定',
                'filterKey' => 'store_delivery',
                'filterValue' => false,
            ],
            [
                'label' => __('lang.table_order_store_address'),
                'field' => 'expense_has_stores',
                'type' => 'list',
                'textKey' => 'store.address',
                'split_list_into' => 10,
                'split_header_fmt' => '',
                'empty' => '未設定',
                'filterKey' => 'store_delivery',
                'filterValue' => false,
            ],
            [
                'label' => __('lang.table_delivery_store_name_filter'),
                'field' => 'expense_has_stores',
                'type' => 'list',
                'textKey' => 'store.store_official_name',
                'split_list_into' => 10,
                'split_header_fmt' => '',
                'empty' => '未設定',
                'filterKey' => 'store_delivery',
                'filterValue' => true,
            ],
            [
                'label' => __('lang.table_delivery_store_address_filter'),
                'field' => 'expense_has_stores',
                'type' => 'list',
                'textKey' => 'store.address',
                'split_list_into' => 10,
                'split_header_fmt' => '',
                'empty' => '未設定',
                'filterKey' => 'store_delivery',
                'filterValue' => true,
            ],
        ];

        return array_merge($list, $extra);
    }

    // ------------------------
    // Header tenant defines (item_1..100)
    // ------------------------
    public static function getAllExpenseProductTable(bool $includeExpenseContextCols = true): array
    {
        $product_table = Product::allTableList();

        // Scalar fields that live on the nested "product" object in expense line payload
        $productScalars = [
            'product_id',
            'product_name',
            'product_cd',
            'size',
            'material',
            'lots',
            'shipping_days',
            'chirashi_id',
            'chirashi_thumbnail',
            'inventory',
            'safety_inventory',
            'product_status_product_status_id',
            'supplier_supplier_id',
            'del_flag',
            'description',
            'created_at',
            'updated_at',
        ];

        foreach ($product_table as $i => &$col) {
            $label = $col['label'] ?? '';
            $field = $col['field'] ?? '';

            // --- 0) 商品定義（item_n）→ Expense側では "product.tenant_define" は出さない（別で定義するなら最後に追加）
            if (preg_match('/^商品定義（item_(\d{1,3})）$/u', (string) $label)) {
                unset($product_table[$i]);

                continue;
            }

            // --- 1) Base product scalars (Product master) are under nested "product"
            if (in_array($field, $productScalars, true)) {
                $col['field'] = "product.{$field}";

                continue;
            }

            // --- 2) Expense payload has categories as flat fields (category_1..5)
            if ($label === 'カテゴリ(第1階層)') {
                $col['field'] = 'category_1';
                $col['empty'] = $col['empty'] ?? '未分類';
                unset($col['type'], $col['textKey'], $col['textKeys']);

                continue;
            }
            if ($label === 'カテゴリ(第2階層)') {
                $col['field'] = 'category_2';
                $col['empty'] = $col['empty'] ?? '未分類';
                unset($col['type'], $col['textKey'], $col['textKeys']);

                continue;
            }
            if ($label === 'カテゴリ(第3階層)') {
                $col['field'] = 'category_3';
                $col['empty'] = $col['empty'] ?? '未分類';
                unset($col['type'], $col['textKey'], $col['textKeys']);

                continue;
            }
            if ($label === 'カテゴリ(第4階層)') {
                $col['field'] = 'category_4';
                $col['empty'] = $col['empty'] ?? '未分類';
                unset($col['type'], $col['textKey'], $col['textKeys']);

                continue;
            }
            if ($label === 'カテゴリ(第5階層)') {
                $col['field'] = 'category_5';
                $col['empty'] = $col['empty'] ?? '未分類';
                unset($col['type'], $col['textKey'], $col['textKeys']);

                continue;
            }

            // --- 3) Supplier name / status in payload are flat fields on the line
            if ($label === 'サプライヤー名前') {
                $col['field'] = 'supplier_name';
                $col['empty'] = $col['empty'] ?? '未設定';

                continue;
            }
            if ($label === 'ステータス') {
                $col['field'] = 'status_name';
                $col['empty'] = $col['empty'] ?? '未設定';

                continue;
            }

            // --- 4) Images/papers/depts/store_groups are on master product (nested)
            if ($label === 'ファイル一覧 (ファイル名)') {
                $col['field'] = 'product.images';
                unset($col['textKeys']);

                continue;
            }
            if (
                in_array($label, ['代表画像ファイル名', '画像一覧 (ファイル名)', '画像一覧', '代表画像', '3枚目の画像'], true)
            ) {
                $col['field'] = 'product.images';

                continue;
            }

            if ($label === '用紙一覧 (名称)') {
                $col['field'] = 'product.papers';
                $col['type'] = 'list';
                $col['textKey'] = 'paper.paper_name';
                $col['empty'] = $col['empty'] ?? 'なし';

                continue;
            }

            if ($label === '部門一覧') {
                $col['field'] = 'product.depts';

                continue;
            }

            if ($label === '対象店舗グループ') {
                $col['field'] = 'product.product_categories.store_groups';
                $col['type'] = 'list';
                $col['textKey'] = 'store_group.group_name';
                $col['empty'] = $col['empty'] ?? '未設定';
                unset($col['textKeys']);

                continue;
            }
        }

        unset($col);

        // ==========================================
        // Expense line context columns (direct fields)
        // ==========================================
        $expenseContextCols = [
            ['label' => '経費商品名', 'field' => 'product_name', 'empty' => '-'],
            ['label' => '経費商品CD', 'field' => 'product_cd', 'empty' => '-'],
            ['label' => '経費業者名', 'field' => 'supplier_name', 'empty' => '-'],
            ['label' => '親カテゴリ', 'field' => 'parent_category_name', 'empty' => '未設定'],

            ['label' => '経費単価', 'field' => 'price', 'format' => 'currency', 'type' => 'currency', 'empty' => '-'],
            ['label' => '経費数量', 'field' => 'quantity', 'format' => 'number', 'empty' => '-'],

            // You already have a JS calc type in some places; if you don't, keep subtotal out.
            // Or handle subtotal in JS: price * quantity.
            [
                'label' => '希望納期（経費）',
                'field' => 'delivery_date',
                'type' => 'date',
                'format' => 'date',
                'empty' => '未設定',
            ],
            [
                'label' => '確定納期（経費）',
                'field' => 'confirmed_delivery_date',
                'type' => 'date',
                'format' => 'date',
                'empty' => '未設定',
            ],
            [
                'label' => '業者確認（経費）',
                'field' => 'supplier_confirmed',
                'type' => 'bool',
                'format' => 'bool',
                'empty' => '未設定',
            ],
        ];

        // (B) expense line "defined" item_1..100 (payload has: defined.item_n)
        for ($i = 1; $i <= 100; $i++) {
            $expenseContextCols[] = [
                'label' => "経費商品定義（item_{$i}）",
                'field' => "defined.item_{$i}",
                'empty' => '-',
            ];
        }

        // (Optional) If you ALSO want master product tenant_define at the end:
        for ($i = 1; $i <= 100; $i++) {
            $product_table[] = [
                'label' => sprintf('商品定義（item_%d）', $i),
                'field' => sprintf('product.tenant_define.item_%d', $i),
                'empty' => '未設定',
            ];
        }
        // (C) expense product customized define item_1..100
        // relation on ExpenseHasProduct: tenantProductDefine()
        for ($i = 1; $i <= 100; $i++) {
            $expenseContextCols[] = [
                'label' => "経費商品カスタマイズ定義（item_{$i}）",
                'field' => "tenantProductDefine.item_{$i}", // ✅ line-level relation
                'empty' => '-',
            ];
        }

        // ✅ Correct merge (no precedence bug)
        $merged = array_merge(array_values($product_table), $includeExpenseContextCols ? $expenseContextCols : []);

        return array_values($merged);
    }

    public static $common_pattern = [
        'common_1' => [
            'pattern_id' => 'common_1',
            'name' => 'デフォルト（経理集計：共通）',
            'sheet' => '経理集計取込',
            'sample_file' => '/expense/expense_import.xlsx',
            'sample_file_name' => '経理集計フォーマット.xlsx',
            'start_row' => 2,
            'header_rows' => [1],

            // ✅ IMPORTANT: update this to match last column index + 1
            // (below ends at index 39 => max_colnumber = 40)
            'max_colnumber' => 48,

            'col' => [
                // -----------------------------
                // 基本（ExpensesOrder 本体）
                // -----------------------------
                0 => ['name' => 'import_key', 'validation' => 'required|numeric', 'jp_name' => 'No'],
                1 => ['name' => 'order_no', 'validation' => 'required|string', 'jp_name' => '発注番号'],
                2 => ['name' => 'order_date', 'validation' => 'required|string', 'jp_name' => '発注日'],
                3 => ['name' => 'title', 'validation' => 'nullable|string', 'jp_name' => 'タイトル'],
                4 => ['name' => 'total_cost', 'validation' => 'required|integer', 'jp_name' => '金額'],

                // 税率（Tax master）
                5 => [
                    'name' => 'tax_percentage',
                    'validation' => 'nullable|integer|exists:tax,tax_percentage,del_flag,0',
                    'jp_name' => '税率',
                ],

                // 経理カテゴリーマスタ（expense_category）
                6 => [
                    'name' => 'expense_category_name',
                    'validation' => 'nullable|string|exists:expense_category,expenses_category_name,del_flag,0',
                    'jp_name' => '経理カテゴリー',
                    'extra_sheet_from_modal' => [
                        'class' => ExpenseCategory::class,
                        'title' => '経理カテゴリーマスタ',
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],

                // -----------------------------
                // Relations: Categories (expense_has_category)
                // master: Category (category_name)
                // -----------------------------
                7 => [
                    'name' => 'category_name[0]',
                    'validation' => 'nullable|string|row_distinct:category_name|authorized_import_category:category',
                    'jp_name' => 'カテゴリ1',
                    'extra_sheet_from_modal' => [
                        'class' => Category::class,
                        'title' => 'カテゴリーマスタ',
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                8 => [
                    'name' => 'category_name[1]',
                    'validation' => 'nullable|string|row_distinct:category_name|authorized_import_category:category',
                    'jp_name' => 'カテゴリ2',
                ],
                9 => [
                    'name' => 'category_name[2]',
                    'validation' => 'nullable|string|row_distinct:category_name|authorized_import_category:category',
                    'jp_name' => 'カテゴリ3',
                ],
                10 => [
                    'name' => 'category_name[3]',
                    'validation' => 'nullable|string|row_distinct:category_name|authorized_import_category:category',
                    'jp_name' => 'カテゴリ4',
                ],
                11 => [
                    'name' => 'category_name[4]',
                    'validation' => 'nullable|string|row_distinct:category_name|authorized_import_category:category',
                    'jp_name' => 'カテゴリ5',
                ],

                // -----------------------------
                // Relations: Stores (expense_has_store)
                // master: Store (store_name)
                // -----------------------------
                12 => [
                    'name' => 'store[0]',
                    'validation' => 'nullable|string|row_distinct:store|exists:store,store_name,del_flag,0',
                    'jp_name' => '店舗名1',
                ],
                13 => [
                    'name' => 'store[1]',
                    'validation' => 'nullable|string|row_distinct:store|exists:store,store_name,del_flag,0',
                    'jp_name' => '店舗名2',
                ],
                14 => [
                    'name' => 'store[2]',
                    'validation' => 'nullable|string|row_distinct:store|exists:store,store_name,del_flag,0',
                    'jp_name' => '店舗名3',
                ],
                15 => [
                    'name' => 'store[3]',
                    'validation' => 'nullable|string|row_distinct:store|exists:store,store_name,del_flag,0',
                    'jp_name' => '店舗名4',
                ],
                16 => [
                    'name' => 'store[4]',
                    'validation' => 'nullable|string|row_distinct:store|exists:store,store_name,del_flag,0',
                    'jp_name' => '店舗名5',
                ],

                // -----------------------------
                // Relations: Posting Areas (expense_has_posting_area)
                // master: PostingArea (posting_area_name)
                // -----------------------------
                17 => [
                    'name' => 'posting_area[0]',
                    'validation' => 'nullable|string|row_distinct:posting_area|exists:posting_area,area_name,del_flag,0',
                    'jp_name' => 'ポスティングエリア1',
                ],
                18 => [
                    'name' => 'posting_area[1]',
                    'validation' => 'nullable|string|row_distinct:posting_area|exists:posting_area,area_name,del_flag,0',
                    'jp_name' => 'ポスティングエリア2',
                ],
                19 => [
                    'name' => 'posting_area[2]',
                    'validation' => 'nullable|string|row_distinct:posting_area|exists:posting_area,area_name,del_flag,0',
                    'jp_name' => 'ポスティングエリア3',
                ],

                // -----------------------------
                // Relations: Invoices (expense_has_invoice)
                // master: Invoice (invoice_no)  ※あなたの実DBに合わせて調整
                // -----------------------------
                20 => [
                    'name' => 'invoice_no[0]',
                    'validation' => 'nullable|string|row_distinct:invoice_no|exists:invoice,invoice_cd,del_flag,0',
                    'jp_name' => '請求書番号1',
                ],
                21 => [
                    'name' => 'invoice_no[1]',
                    'validation' => 'nullable|string|row_distinct:invoice_no|exists:invoice,invoice_cd,del_flag,0',
                    'jp_name' => '請求書番号2',
                ],
                22 => [
                    'name' => 'invoice_no[2]',
                    'validation' => 'nullable|string|row_distinct:invoice_no|exists:invoice,invoice_cd,del_flag,0',
                    'jp_name' => '請求書番号3',
                ],

                // -----------------------------
                // Relations: Products (expense_has_product) - sample 3 lines
                // resolve by product_cd or product_name (either is allowed)
                // -----------------------------
                // Line 1
                23 => [
                    'name' => 'product_cd[0]',
                    'validation' => 'nullable|string',
                    'jp_name' => '商品CD1',
                ],
                24 => [
                    'name' => 'product_name[0]',
                    'validation' => 'nullable|string',
                    'jp_name' => '商品名1',
                ],
                25 => [
                    'name' => 'quantity[0]',
                    'validation' => 'nullable|integer|min:1',
                    'jp_name' => '数量1',
                ],
                26 => [
                    'name' => 'price[0]',
                    'validation' => 'nullable|integer|min:0',
                    'jp_name' => '単価1',
                ],
                27 => [
                    'name' => 'delivery_date[0]',
                    'validation' => 'nullable|string',
                    'jp_name' => '納品希望日1',
                ],

                // Line 2
                28 => ['name' => 'product_cd[1]', 'validation' => 'nullable|string', 'jp_name' => '商品CD2'],
                29 => ['name' => 'product_name[1]', 'validation' => 'nullable|string', 'jp_name' => '商品名2'],
                30 => ['name' => 'quantity[1]', 'validation' => 'nullable|integer|min:1', 'jp_name' => '数量2'],
                31 => ['name' => 'price[1]', 'validation' => 'nullable|integer|min:0', 'jp_name' => '単価2'],
                32 => ['name' => 'delivery_date[1]', 'validation' => 'nullable|string', 'jp_name' => '納品希望日2'],

                // Line 3
                33 => ['name' => 'product_cd[2]', 'validation' => 'nullable|string', 'jp_name' => '商品CD3'],
                34 => ['name' => 'product_name[2]', 'validation' => 'nullable|string', 'jp_name' => '商品名3'],
                35 => ['name' => 'quantity[2]', 'validation' => 'nullable|integer|min:1', 'jp_name' => '数量3'],
                36 => ['name' => 'price[2]', 'validation' => 'nullable|integer|min:0', 'jp_name' => '単価3'],
                37 => ['name' => 'delivery_date[2]', 'validation' => 'nullable|string', 'jp_name' => '納品希望日3'],

                // -----------------------------
                // Tenant Define (ExpenseTenantDefine / ExpensesOrderTenantDefine)
                // unlimited → capped to 10 cols
                // -----------------------------
                38 => ['name' => 'items[0]', 'validation' => 'nullable|string', 'jp_name' => 'フリー1'],
                39 => ['name' => 'items[1]', 'validation' => 'nullable|string', 'jp_name' => 'フリー2'],
                40 => ['name' => 'items[2]', 'validation' => 'nullable|string', 'jp_name' => 'フリー3'],
                41 => ['name' => 'items[3]', 'validation' => 'nullable|string', 'jp_name' => 'フリー4'],
                42 => ['name' => 'items[4]', 'validation' => 'nullable|string', 'jp_name' => 'フリー5'],
                43 => ['name' => 'items[5]', 'validation' => 'nullable|string', 'jp_name' => 'フリー6'],
                44 => ['name' => 'items[6]', 'validation' => 'nullable|string', 'jp_name' => 'フリー7'],
                45 => ['name' => 'items[7]', 'validation' => 'nullable|string', 'jp_name' => 'フリー8'],
                46 => ['name' => 'items[8]', 'validation' => 'nullable|string', 'jp_name' => 'フリー9'],
                47 => ['name' => 'items[9]', 'validation' => 'nullable|string', 'jp_name' => 'フリー10'],
            ],
        ],
        'fuji_import' => [
            'pattern_id' => 'fuji_import',
            'name' => '経費データ（取込み）',
            'sheet' => '取込み',
            'sample_file' => '/expense/fuji_import.xlsx',
            'sample_file_name' => 'フジ用経理集計インポートフォーマット.xlsx',
            'start_row' => 2,
            'header_rows' => [1],
            'max_colnumber' => 8,

            'col' => [
                0 => [
                    'name' => 'order_date',
                    'jp_name' => '発注日',
                    'validation' => 'nullable|date',
                ],

                // 1: 店舗コード
                1 => [
                    'name' => 'store_cd[0]', // array OK
                    'jp_name' => '店舗コード',
                    'validation' => 'nullable|string|row_distinct:store|exists:store,store_cd,del_flag,0',
                    // export only → exists 不要
                ],

                // 2: 店舗名
                2 => [
                    'name' => 'store_name[0]', // array OK
                    'jp_name' => '店舗名',
                    'validation' => 'nullable|string|row_distinct:store|exists:store,store_name,del_flag,0',
                ],

                // 3: カテゴリ
                3 => [
                    'name' => 'category_name[0]', // array OK
                    'jp_name' => 'カテゴリ',
                    'validation' => 'nullable|string|row_distinct:category_name|authorized_import_category:category',
                ],

                // 4: タイトル
                4 => [
                    'name' => 'title',
                    'jp_name' => 'タイトル',
                    'validation' => 'nullable|string',
                ],

                // 5: 金額
                5 => [
                    'name' => 'total_cost',
                    'jp_name' => '金額',
                    'validation' => 'nullable|integer|min:0',
                ],

                // 6: 消費税
                6 => [
                    'name' => 'total_tax',
                    'jp_name' => '消費税',
                    'validation' => 'nullable|integer',
                ],

                // 7: メモ（remarks）
                7 => [
                    'name' => 'remarks',
                    'jp_name' => 'メモ',
                    'validation' => 'nullable|string',
                ],
            ],
        ],
        'fuji_export' => [
            'pattern_id' => 'fuji_export',
            'name' => '経費データ（書出し）',
            'sheet' => '書出し',
            'sample_file' => '/expense/fuji_export.xlsx',
            'sample_file_name' => 'フジ用経理集計書出しフォーマット.xlsx',
            'start_row' => 2,
            'header_rows' => [1],
            'max_colnumber' => 10,

            'col' => [
                // 0: 発注日
                0 => [
                    'name' => 'order_date',
                    'jp_name' => '発注日',
                    'validation' => 'nullable|date',
                ],

                // 1: 店舗コード
                1 => [
                    'name' => 'store_cd[0]', // array OK
                    'jp_name' => '店舗コード',
                    'validation' => 'nullable|string|row_distinct:store|exists:store,store_cd,del_flag,0',
                    // export only → exists 不要
                ],

                // 2: 店舗名
                2 => [
                    'name' => 'store_name[0]', // array OK
                    'jp_name' => '店舗名',
                    'validation' => 'nullable|string|row_distinct:store|exists:store,store_name,del_flag,0',
                ],

                // 3: カテゴリ
                3 => [
                    'name' => 'category_name[0]', // array OK
                    'jp_name' => 'カテゴリ',
                    'validation' => 'nullable|string|row_distinct:category_name|authorized_import_category:category',
                    'extra_sheet_from_modal' => [
                        'class' => Category::class,
                        'title' => 'カテゴリーマスタ',
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],

                // 4: タイトル
                4 => [
                    'name' => 'title',
                    'jp_name' => 'タイトル',
                    'validation' => 'nullable|string',
                ],

                // 5: 金額
                5 => [
                    'name' => 'total_cost',
                    'jp_name' => '金額',
                    'validation' => 'nullable|integer|min:0',
                ],

                // 6: 消費税
                6 => [
                    'name' => 'total_tax',
                    'jp_name' => '消費税',
                    'validation' => 'nullable|integer',
                ],

                // 7: メモ（remarks）
                7 => [
                    'name' => 'remarks',
                    'jp_name' => 'メモ',
                    'validation' => 'nullable|string',
                ],

                // 8: ID
                8 => [
                    'name' => 'expense_id',
                    'jp_name' => 'ID',
                    'validation' => 'nullable|integer|exists:expense,expense_id',
                ],

                // 9: 更新日時
                9 => [
                    'name' => 'updated_at',
                    'jp_name' => '更新日時',
                    'validation' => 'nullable|date',
                ],
            ],
        ],
    ];

    protected static function initImportPatterns(): void
    {
        // base defaults from PHP
        $instance = new static;
        $defaults = static::$common_pattern;
        // tenant-specific JSON
        $tenantSettingPath = current_tenant().'/settings/expense';

        $jsonPatterns = $instance->getJson('expense_import_patterns.json', $tenantSettingPath, DISK::SETTING->value) ?? [];
        foreach ($jsonPatterns as $patternId => $jsonPattern) {
            if (! is_array($jsonPattern)) {
                continue;
            }

            $normalized = static::normalizePatternFromJson($jsonPattern);

            // if same key/pattern_id exists → overwrite but protect sample_file fields
            if (isset($defaults[$patternId])) {
                $merged = $defaults[$patternId];

                // if JSON has pattern_id/name/sheet/start_row/header_rows/max_colnumber/col etc. → overwrite
                foreach ($normalized as $key => $value) {
                    // protect sample_file / sample_file_name
                    if (in_array($key, ['sample_file', 'sample_file_name'], true)) {
                        // only overwrite when JSON actually has non-empty value
                        if ($value !== null && $value !== '') {
                            $merged[$key] = $value;
                        }

                        // skip to next field
                        continue;
                    }

                    // normal overwrite for other keys
                    $merged[$key] = $value;
                }

                $defaults[$patternId] = $merged;
            } else {
                // new pattern key → just add
                $defaults[$patternId] = $normalized;
            }
        }
        static::$common_pattern = $defaults;
    }

    protected static function normalizePatternFromJson(array $pattern): array
    {
        // start_row / max_colnumber → int
        if (isset($pattern['start_row'])) {
            $pattern['start_row'] = (int) $pattern['start_row'];
        }

        if (isset($pattern['max_colnumber'])) {
            $pattern['max_colnumber'] = (int) $pattern['max_colnumber'];
        }

        // header_rows: string "2,3" → [2,3]
        if (isset($pattern['header_rows'])) {
            if (is_string($pattern['header_rows'])) {
                $rows = array_map('trim', explode(',', $pattern['header_rows']));
                $pattern['header_rows'] = array_map('intval', $rows);
            } elseif (is_array($pattern['header_rows'])) {
                $pattern['header_rows'] = array_map('intval', $pattern['header_rows']);
            }
        }

        // col: JSON already decodes into numeric array, so nothing special needed.
        return $pattern;
    }

    // -----------------------
    // Optional: numbering
    // -----------------------

    /**
     * Track if import patterns have been initialized
     */
    protected static bool $patternsInitialized = false;

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($expense) {
            // If you want auto-numbering like Order, enable this.
            // Otherwise remove it and set expense_no in your service/controller.
            if (! $expense->isDirty('expense_no')) {
                $expense->expense_no = $expense->generateExpenseNo();
            }

            if (Auth::guard('sanctum')->check() && ! $expense->isDirty('user_id')) {
                $expense->user_id = Auth::guard('sanctum')->id();
            }
        });
    }

    /**
     * Ensure import patterns are initialized (lazy loading)
     */
    protected static function ensurePatternsInitialized(): void
    {
        if (! static::$patternsInitialized) {
            static::initImportPatterns();
            static::$patternsInitialized = true;
        }
    }

    /**
     * Get common patterns (with lazy initialization)
     */
    public static function getCommonPatterns(): array
    {
        static::ensurePatternsInitialized();

        return static::$common_pattern;
    }

    public static function generateExpenseNo(): string
    {
        // You need a sequence in DB: expense_no_seq (create it if not exists)
        $prefix = 'EXP';
        $year = date('Y');

        $row = DB::selectOne("SELECT nextval('expense_expense_id_seq') as seq");
        $nextVal = (int) ($row->seq ?? 1);

        return sprintf('%s-%s-%05d', $prefix, $year, $nextVal);
    }

    // -----------------------
    // Relationships
    // -----------------------
    public function deliveryTime()
    {
        return $this->belongsTo(DeliveryTime::class, 'delivery_time_id', 'delivery_time_id')->where(
            'del_flag',
            DeliveryTime::STATUS_ACTIVE,
        );
    }

    public function tax()
    {
        return $this->belongsTo(Tax::class, 'tax_tax_id', 'tax_id')->where('del_flag', Tax::STATUS_ACTIVE);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id')->where('del_flag', User::STATUS_ACTIVE);
    }

    public function expense_category()
    {
        return $this->belongsTo(
            ExpenseCategory::class,
            'expense_category_expense_category_id',
            'expense_category_id',
        )->where('del_flag', ExpenseCategory::STATUS_ACTIVE);
    }

    // expense_tenant_define
    public function tenantDefine()
    {
        return $this->hasOne(ExpenseTenantDefine::class, 'expense_expense_id', 'expense_id');
    }

    // expense_has_status
    public function expense_has_status()
    {
        return $this->hasMany(ExpenseHasStatus::class, 'expense_expense_id', 'expense_id')->where(
            'del_flag',
            self::STATUS_ACTIVE,
        );
    }

    // expense_has_store
    public function expense_has_stores()
    {
        return $this->hasMany(ExpenseHasStore::class, 'expense_expense_id', 'expense_id')->where(
            'del_flag',
            self::STATUS_ACTIVE,
        );
    }

    public function expense_has_stores_delivery()
    {
        return $this->expense_has_stores()->where('store_delivery', true);
    }

    // expense_has_product
    public function products()
    {
        return $this->hasMany(ExpenseHasProduct::class, 'expense_expense_id', 'expense_id');
    }

    // expense_has_posting_area
    public function posting_areas()
    {
        return $this->hasMany(ExpenseHasPostingArea::class, 'expense_expense_id', 'expense_id');
    }

    // Soft “active” scope like Order
    public function scopeActive($query)
    {
        return $query->where('del_flag', self::STATUS_ACTIVE);
    }

    public function mainCategory()
    {
        return $this->belongsTo(ProductMainCategory::class, 'product_main_category_id')->where('type', '=', 'product');
    }

    public function categories()
    {
        return $this->hasMany(ExpensesOrderCategory::class, 'expense_expense_id', 'expense_id')->where(
            'del_flag',
            ExpensesOrderCategory::STATUS_ACTIVE,
        );
    }

    public function masterCategories()
    {
        return $this->hasMany(ExpensesOrderCategory::class, 'expense_expense_id', 'expense_id')->whereNotNull(
            'category_id',
        );
    }

    /**
     * Get all invoices associated with this Expense.
     *
     * @return HasMany
     */
    public function invoices()
    {
        return $this->hasMany(ExpenseHasInvoice::class, 'expense_expense_id', 'expense_id');
    }

    public function expenseCategories()
    {
        return $this->hasMany(ExpensesOrderCategory::class, 'expense_expense_id', 'expense_id')->whereNotNull(
            'expense_category_id',
        );
    }

    /**
     * Combined category labels for display/export:
     * - Category master: expense_has_category.category.category_name
     * - ExpenseCategory master: expense_has_category.expenseCategory.expenses_category_name
     *
     * Returns: [ ['name' => '...'], ... ]
     */
    /**
     * Get leaf (non-parent) categories only.
     * Shows only categories that have parents, excludes root categories and parent categories.
     */
    public function getCategoryNamesAttribute(): array
    {
        // Guard: aggregated / partial models
        if (! $this->getAttribute($this->getKeyName())) {
            return [];
        }

        // Get all leaf category IDs from imported categories
        $leafIds = $this->categories()
            ->whereNotNull('category_id')
            ->pluck('category_id')
            ->map(fn ($v) => (int) $v)
            ->filter()
            ->unique()
            ->all();

        if (empty($leafIds)) {
            return [];
        }

        // Get parent relationships: which categories have parents
        $parentMap = CategoryRelations::query()
            ->whereIn('category_id', $leafIds)
            ->where('del_flag', false)
            ->pluck('parent_category_id', 'category_id')
            ->all();

        // Keep only categories that have parents (children, not roots)
        $leafCategoryIds = [];
        foreach ($leafIds as $catId) {
            if (isset($parentMap[$catId]) && ! empty($parentMap[$catId])) {
                // This category has a parent, so it's a leaf
                $leafCategoryIds[] = $catId;
            }
        }

        if (empty($leafCategoryIds)) {
            return [];
        }

        // Fetch category names for leaf categories only
        $names = Category::query()
            ->whereIn('category_id', $leafCategoryIds)
            ->where('del_flag', Category::STATUS_ACTIVE)
            ->pluck('category_name')
            ->all();

        return array_map(fn ($v) => ['name' => (string) $v], $names);
    }

    public function getAllCategoryNamesAttribute(): array
    {
        $names = [];

        foreach (($this->masterCategories ?? []) as $link) {
            $n = $link?->category?->category_name ?? null;
            if (is_string($n)) {
                $n = trim($n);
                if ($n !== '') {
                    $names[] = $n;
                }
            }
        }

        foreach (($this->expenseCategories ?? []) as $link) {
            // model column is "expenses_category_name"
            $n = $link?->expenseCategory?->expenses_category_name ?? null;
            if (is_string($n)) {
                $n = trim($n);
                if ($n !== '') {
                    $names[] = $n;
                }
            }
        }

        $names = array_values(array_unique($names));

        return array_map(fn ($v) => ['name' => $v], $names);
    }

    /**
     * Resolve table & column for ExpensesOrder aggregate fields.
     *
     * @param  string  $field  e.g. "total_cost", "tenantDefine.item_1", "tax.tax_percentage"
     * @return array{string,string}|null
     */
    public static function resolveTableAndColumnForField(string $field): ?array
    {
        if ($field === '') {
            return null;
        }

        // -----------------------------
        // Base tables
        // -----------------------------
        $expenseTable = (new self)->getTable(); // expense
        $taxTable = (new Tax)->getTable(); // tax
        $tenantDefineTable = (new ExpenseTenantDefine)->getTable(); // expense_tenant_define
        $userTable = (new User)->getTable(); // users

        // -----------------------------
        // 1) Direct expense columns
        // -----------------------------
        $expenseNumericColumns = [
            'estimate_posting_cost',
            'estimate_printing_cost',
            'estimate_delivery_cost',
            'estimate_product_cost',
            'total_estimate_cost',
            'posting_cost',
            'printing_cost',
            'delivery_cost',
            'total_product_cost',
            'total_tax',
            'total_cost',
        ];

        if (in_array($field, $expenseNumericColumns, true)) {
            return [$expenseTable, $field];
        }

        // -----------------------------
        // 2) tenantDefine.item_1 .. item_100
        // -----------------------------
        if (preg_match('/^tenantDefine\.item_(\d{1,3})$/', $field, $m)) {
            $idx = (int) $m[1];
            if ($idx >= 1 && $idx <= (ExpenseTenantDefine::TOTAL_ITEMS ?? 100)) {
                return [$tenantDefineTable, "item_{$idx}"];
            }

            return null;
        }

        // -----------------------------
        // 3) tax.*
        // -----------------------------
        if (str_starts_with($field, 'tax.')) {
            $col = substr($field, 4);

            $allowedTaxColumns = ['tax_percentage'];

            if (in_array($col, $allowedTaxColumns, true)) {
                return [$taxTable, $col];
            }

            return null;
        }

        // -----------------------------
        // 4) user.*
        // -----------------------------
        if (str_starts_with($field, 'user.')) {
            $col = substr($field, 5);

            // only numeric-safe user fields
            $allowedUserColumns = ['id'];

            if (in_array($col, $allowedUserColumns, true)) {
                return [$userTable, $col];
            }

            return null;
        }

        // -----------------------------
        // Unsupported field
        // -----------------------------
        return null;
    }

    /**
     * Check via DB schema if a $field from allTableList() is numeric.
     *
     * Uses Schema::getColumnType() → 'integer','bigint','decimal','string',etc.
     */
    /**
     * Check from SAMPLE DATA (DB) if a field is numeric-like.
     * - Columns are varchar/text, so we inspect values.
     * - Returns true if "most" non-empty values are numeric.
     */
    public static function isNumericFieldByDb(string $field, int $sampleSize = 100): bool
    {
        [$table, $column] = static::resolveTableAndColumnForField($field);
        // Beta
        // return true;
        // 安全チェック
        if (! $table || ! $column) {
            return false;
        }

        // サンプル取得
        $values = DB::table($table)->select($column)->whereNotNull($column)->limit($sampleSize)->pluck($column);

        if ($values->isEmpty()) {
            // データがないなら「数値」とは言い切れないので false
            return false;
        }

        $allowedEmptyTokens = ['', '-', '未設定', 'null', 'NULL'];

        $checkedCount = 0;
        $numericCount = 0;

        foreach ($values as $raw) {
            $v = trim((string) $raw);

            if (in_array($v, $allowedEmptyTokens, true)) {
                // 空値扱い → スキップ
                continue;
            }

            $checkedCount++;

            // 正規化
            // 1) カンマ区切り削除（1,234 → 1234）
            $normalized = str_replace(',', '', $v);

            // 2) パーセント記号削除（10% → 10）
            if (Str::endsWith($normalized, '%')) {
                $normalized = rtrim($normalized, '%');
                $normalized = trim($normalized);
            }

            // 3) 全角数字にも対応したければここで変換してもOK

            if (is_numeric($normalized)) {
                $numericCount++;
            } else {
                // 「全部数値」のチェックをしたいならここで即 false にしてもOK
                // 今回は多少のゴミを許容するので continue
            }
        }

        if ($checkedCount === 0) {
            // 実質全部空 or 未設定
            return false;
        }

        // 8割以上数値なら数値フィールドとみなす（閾値は好みで変更）
        $ratio = $numericCount / $checkedCount;

        return $ratio >= 0.8;
    }

    public function getInvoiceAccountingTargetMonthAttribute(): ?string
    {
        $expenseId = $this->getAttribute('expense_id');
        if (! $expenseId) {
            return null; // or '未設定'
        }

        return ExpenseHasInvoice::query()
            ->where('expense_expense_id', $expenseId)
            ->orderByDesc('expense_invoice_id') // use your real PK column
            ->value('accounting_target_month');
    }

    public function getPrimaryStoreIdAttribute(): ?int
    {
        return $this->expense_has_stores()->orderBy('expense_store_id')->value('store_store_id'); // adjust column name
    }

    public function getPrimaryStoreNameAttribute(): ?string
    {
        $storeId = $this->primary_store_id;
        if (! $storeId) {
            return null;
        }

        return Store::query()->where('store_id', $storeId)->value('store_name');
    }

    public function getPrimaryStoreGroupNameAttribute(): ?string
    {
        $storeId = $this->primary_store_id;
        if (! $storeId) {
            return null;
        }

        $store = Store::query()
            ->select(['store_id', 'store_group_store_group_id']) // keep it light
            ->with(['group:store_group_id,group_name,del_flag']) // limit columns on relation
            ->where('store_id', $storeId) // no need for "store.store_id"
            ->first();

        return $store?->group?->group_name;
    }

    public function getParentCategoryNamesAttribute(): array
    {
        // Guard: aggregated / partial models
        if (! $this->getAttribute($this->getKeyName())) {
            return [];
        }

        // Get all leaf category IDs from the imported categories
        $leafIds = $this->categories()
            ->whereNotNull('category_id')
            ->pluck('category_id')
            ->map(fn ($v) => (int) $v)
            ->filter()
            ->unique()
            ->all();

        if (empty($leafIds)) {
            return [];
        }

        // For each imported category, determine what to show:
        // - If category HAS a parent_category_id → show the parent (not the category itself)
        // - If category has NO parent (root) → show the category itself
        $parentMap = CategoryRelations::query()
            ->whereIn('category_id', $leafIds)
            ->where('del_flag', false)
            ->pluck('parent_category_id', 'category_id')
            ->all();

        $parentCategoryIds = [];
        $categoriesWithParents = [];

        foreach ($leafIds as $catId) {
            if (isset($parentMap[$catId]) && ! empty($parentMap[$catId])) {
                // Has parent → show the parent
                $parentCategoryIds[] = (int) $parentMap[$catId];
                $categoriesWithParents[] = $catId;  // Track categories that have parents
            } else {
                // No parent (root) → show the category itself
                $parentCategoryIds[] = (int) $catId;
            }
        }

        // Remove categories that have parents from the list (don't show both parent and child)
        $parentCategoryIds = collect($parentCategoryIds)
            ->reject(fn ($id) => in_array($id, $categoriesWithParents, true))
            ->unique()
            ->all();

        if (empty($parentCategoryIds)) {
            return [];
        }

        // Fetch parent names -> return with key "name"
        return Category::query()
            ->whereIn('category_id', $parentCategoryIds)
            ->where('del_flag', Category::STATUS_ACTIVE)
            ->pluck('category_name')
            ->map(fn ($name) => ['name' => (string) $name])
            ->values()
            ->all();
    }

    /**
     * Get parent_category_name from expense's categories.
     * Collects parent category names from TWO sources:
     *
     * 1. From ExpensesOrderCategory → Category → CategoryRelations:
     *    - For each category_id in ExpensesOrderCategory
     *    - Check if it has parent_category_id in CategoryRelations
     *    - If yes, use parent's category_name
     *    - If no, use category's own category_name (it's a parent itself)
     *
     * 2. From ExpenseHasProduct:
     *    - Get parent_category_name field directly from products
     *
     * Returns the first unique parent category name found from either source, or null.
     */
    public function getParentCategoryNameAttribute(): ?string
    {
        // Guard: aggregated / partial models
        if (! $this->getAttribute($this->getKeyName())) {
            return null;
        }

        $allParentCategoryNames = [];

        // ===== SOURCE 1: From ExpensesOrderCategory =====
        $categoryIds = $this->categories()
            ->whereNotNull('category_id')
            ->pluck('category_id')
            ->map(fn ($v) => (int) $v)
            ->unique()
            ->all();

        if (! empty($categoryIds)) {
            // For each category, find its parent (if exists) or use itself
            $parentMap = CategoryRelations::query()
                ->whereIn('category_id', $categoryIds)
                ->where('del_flag', false)
                ->pluck('parent_category_id', 'category_id')
                ->all();

            $parentCategoryIds = [];
            foreach ($categoryIds as $catId) {
                if (isset($parentMap[$catId]) && ! empty($parentMap[$catId])) {
                    // Has parent - use parent category
                    $parentCategoryIds[] = (int) $parentMap[$catId];
                } else {
                    // No parent - use category itself (it's a parent)
                    $parentCategoryIds[] = (int) $catId;
                }
            }

            $parentCategoryIds = array_unique($parentCategoryIds);

            if (! empty($parentCategoryIds)) {
                // Get parent category names from Category table
                $categoryNames = Category::query()
                    ->whereIn('category_id', $parentCategoryIds)
                    ->where('del_flag', Category::STATUS_ACTIVE)
                    ->pluck('category_name')
                    ->all();

                $allParentCategoryNames = array_merge($allParentCategoryNames, $categoryNames);
            }
        }

        // ===== SOURCE 2: From ExpenseHasProduct =====
        $productParentNames = $this->products()
            ->whereNotNull('parent_category_name')
            ->distinct()
            ->pluck('parent_category_name')
            ->all();

        $allParentCategoryNames = array_merge($allParentCategoryNames, $productParentNames);

        // Get unique parent category names
        $allParentCategoryNames = array_unique($allParentCategoryNames);

        // Return the first one found
        return ! empty($allParentCategoryNames) ? reset($allParentCategoryNames) : null;
    }

    /**
     * Make masked display file name:
     * - keep first 15 chars of base (multibyte-safe)
     * - keep timestamp (YYYYMMDDHHMM) before extension
     * - replace middle with dots (fixed length for alignment)
     *
     * ex:
     * expense_export_simple_100rows_202601090935.xlsx
     * -> expense_export_.................202601090935.xlsx
     */
    public static function maskImportedFileName(string $original, int $keepHead = 15, int $dotCount = 20): string
    {
        $info = pathinfo($original);

        $ext = $info['extension'] ?? '';
        $base = $info['filename'] ?? '';

        if (! preg_match('/(\d{12})$/', $base, $m)) {
            $head = mb_substr($base, 0, $keepHead);

            return $ext ? "{$head}.{$ext}" : $head;
        }

        $ts = $m[1];
        $nameWithoutTs = preg_replace('/_?\d{12}$/', '', $base);
        $head = mb_substr($nameWithoutTs, 0, $keepHead);
        $dots = str_repeat('.', $dotCount);

        return $ext ? "{$head}_{$dots}{$ts}.{$ext}" : "{$head}_{$dots}{$ts}";
    }

    public function getFileNamesAttribute(): ?array
    {
        $full = (string) ($this->attributes['import_file_name'] ?? '');
        if ($full === '') {
            return null;
        }

        return [
            'full' => $full,
            'mask' => $this->maskImportedFileName($full, 15, 20),
        ];
    }
}
