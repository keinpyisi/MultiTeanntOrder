<?php

/**
 * Class Order
 *
 * Represents an order placed by a user in the system.
 *
 * @property int $order_id
 * @property string $order_no
 * @property \Illuminate\Support\Carbon $order_date
 * @property string|null $title
 * @property string|null $chirashi_sale_start_date
 * @property string|null $chirashi_sale_end_date
 * @property bool $will_do_posting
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
 * @property int $user_id
 * @property bool $del_flag
 * @property int|null $expense_category_expense_category_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */

namespace App\Models\Tenant\Back;

use App\Enums\DISK;
use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Models\System\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class Order extends BaseModel
{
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
    protected $table = 'order';

    /**
     * {@inheritDoc}
     */
    protected $primaryKey = 'order_id';

    /**
     * {@inheritDoc}
     */
    protected $fillable = [
        'order_no',
        'order_date',
        'title',
        'chirashi_sale_start_date',
        'chirashi_sale_end_date',
        // 'paper_paper_id',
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
        'remark',
        'estimate_product_cost',
        'total_product_cost',
        'total_tax',
        'over_budget',
        'limit_budget',
        'product_main_category_id',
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
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array
     */
    protected $appends = [
        'filtered_amount',
    ];

    /**
     * Boot the model.
     */
    protected static function booted(): void
    {
        static::initImportPatterns();
    }

    /**
     * 共通取込パターン
     *
     * @var array
     */
    public static $common_pattern = [
        'common_1' => [
            'pattern_id' => 'common_1',
            'name' => 'デフォルト',
            'sheet' => '発注取込',
            'sample_file' => '/order/order_export.xlsm',
            'sample_file_name' => '発注登録フォーマット.xlsm',
            'start_row' => 5,
            'max_colnumber' => null, // Will be set from allTableList()
            'header_rows' => [2, 3],
            'col' => [], // Will be populated from allTableList()
        ],
        'common_2' => [
            'pattern_id' => 'common_2',
            'name' => '注文定義（item 1-100）',
            'sheet' => '発注書出し',
            'sample_file' => '',
            'sample_file_name' => '',
            'start_row' => 2,
            'max_colnumber' => null,
            'header_rows' => [1],
            'col' => [], // Will be populated dynamically
        ],
    ];

    /**
     * Initialize import patterns from tenant-specific JSON.
     */
    protected static function initImportPatterns(): void
    {
        // base defaults from PHP
        $instance = new static;
        $defaults = static::$common_pattern;

        // Populate col array from allTableList() for common_1
        if (isset($defaults['common_1']) && empty($defaults['common_1']['col'])) {
            $colArray = [];
            $index = 0;

            foreach (static::allTableList() as $tableItem) {
                $label = $tableItem['label'] ?? '';
                $field = $tableItem['field'] ?? '';
                // Convert label to field name (snake_case)
                $name = strtolower(str_replace(['（', '）', '(', ')'], '', $label));
                $name = preg_replace('/[^a-z0-9_]/', '_', $name);
                $name = preg_replace('/_+/', '_', $name);
                $name = trim($name, '_');

                // Use field if it's a simple scalar, or if it explicitly belongs to tenant defines.
                if ($field && (! str_contains($field, '.') || str_starts_with($field, 'tenantDefine.'))) {
                    $name = $field;
                }

                $colArray[$index] = [
                    'name' => $name ?: 'col_'.$index,
                    'validation' => 'nullable|string',
                    'jp_name' => $label,
                ];

                $index++;
            }

            $defaults['common_1']['col'] = $colArray;
            $defaults['common_1']['max_colnumber'] = count($colArray);
        }

        // tenant-specific JSON
        $tenantSettingPath = current_tenant().'/settings/order';

        $jsonPatterns = $instance->getJson('order_import_patterns.json', $tenantSettingPath, DISK::SETTING->value) ?? [];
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

    /**
     * Normalize pattern data from JSON format.
     */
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

    // Be Sure to Add a New Items Downwards
    // Don't Rearrange the Index.
    public static function allTableList(): array
    {
        $list = [
            ['label' => tenant_trans('lang.table_order_id'), 'field' => 'order_id'],
            ['id' => 1, 'label' => tenant_trans('lang.table_order_no'), 'field' => 'order_no'],
            ['id' => 2, 'label' => tenant_trans('lang.table_created_at'), 'field' => 'created_at'],
            ['label' => tenant_trans('lang.table_title'), 'field' => 'title'],
            ['label' => tenant_trans('lang.table_chirashi_start_date'), 'field' => 'chirashi_sale_start_date'],
            ['label' => tenant_trans('lang.table_chirashi_end_date'), 'field' => 'chirashi_sale_end_date'],
            ['label' => tenant_trans('lang.table_posting_plan'), 'field' => 'will_do_posting'],
            ['label' => tenant_trans('lang.table_posting_start_date'), 'field' => 'posting_delivery_start_date'],
            ['label' => tenant_trans('lang.table_posting_end_date'), 'field' => 'posting_delivery_end_date'],
            ['label' => tenant_trans('lang.table_store_total_unit'), 'field' => 'store_total_unit'],
            ['label' => tenant_trans('lang.table_store_delivery_date'), 'field' => 'store_delivery_date'],
            ['label' => tenant_trans('lang.table_delivery_time_id'), 'field' => 'delivery_time_id'],
            ['label' => tenant_trans('lang.table_est_posting_cost'), 'field' => 'estimate_posting_cost', 'type' => 'currency'],
            ['label' => tenant_trans('lang.table_est_printing_cost'), 'field' => 'estimate_printing_cost', 'type' => 'currency'],
            ['label' => tenant_trans('lang.table_est_delivery_cost'), 'field' => 'estimate_delivery_cost', 'type' => 'currency'],
            ['label' => tenant_trans('lang.table_est_product_total_cost'), 'field' => 'estimate_product_cost', 'type' => 'currency'],
            ['label' => tenant_trans('lang.table_est_total_cost'), 'field' => 'total_estimate_cost', 'type' => 'currency'],
            ['label' => tenant_trans('lang.table_act_posting_cost'), 'field' => 'posting_cost', 'type' => 'currency'],
            ['label' => tenant_trans('lang.table_act_printing_cost'), 'field' => 'printing_cost', 'type' => 'currency'],
            ['label' => tenant_trans('lang.table_act_delivery_cost'), 'field' => 'delivery_cost', 'type' => 'currency'],
            ['label' => tenant_trans('lang.table_act_product_total_cost'), 'field' => 'total_product_cost', 'type' => 'currency'],
            ['label' => tenant_trans('lang.table_tax'), 'field' => 'total_tax', 'type' => 'currency'],
            ['id' => 22, 'label' => tenant_trans('lang.table_total_cost'), 'field' => 'filtered_amount', 'type' => 'currency'],
            ['label' => tenant_trans('lang.table_tax_id'), 'field' => 'tax_tax_id', 'empty' => '0'],
            ['label' => tenant_trans('lang.table_closing_date'), 'field' => 'data_register_end_date'],
            ['label' => tenant_trans('lang.table_first_approval_date'), 'field' => 'first_time_approval_date'],
            ['label' => tenant_trans('lang.table_final_approval_date'), 'field' => 'final_approval_date'],
            ['label' => tenant_trans('lang.table_registered_user_id'), 'field' => 'user_id'],
            ['label' => tenant_trans('lang.table_del_flag'), 'field' => 'del_flag'],
            ['label' => tenant_trans('lang.table_updated_at'), 'field' => 'updated_at'],
            ['label' => tenant_trans('lang.table_expense_category_id'), 'field' => 'expense_category_expense_category_id'],
            ['label' => tenant_trans('lang.table_remarks'), 'field' => 'remarks'],
            ['label' => tenant_trans('lang.table_delivery_time'), 'field' => 'deliveryTime.delivery_time'],
            ['label' => tenant_trans('lang.table_tax_rate'), 'field' => 'tax.tax_percentage', 'empty' => '10'],
            ['label' => tenant_trans('lang.table_tax_name'), 'field' => 'tax.tax_name', 'empty' => 'デフォールト'],
            ['label' => tenant_trans('lang.table_tax_del_flag'), 'field' => 'tax.del_flag'],
            ['label' => tenant_trans('lang.table_expense_category'), 'field' => 'expense_category.expense_category_name'],
            [
                'id' => 37,
                'label' => tenant_trans('lang.table_order_status'),
                'field' => 'order_has_status',
                'type' => 'latest',
                'textKey' => 'status.status',
                'empty' => '未設定',
            ],
            [
                'label' => tenant_trans('lang.table_all_store_name'),
                'field' => 'order_has_stores',
                'type' => 'list',
                'textKey' => 'store.store_official_name',
                'split_list_into' => 10,
                'split_header_fmt' => '{label} #{n}',
                'empty' => '未設定',
            ],
            [
                'label' => tenant_trans('lang.table_all_store_address'),
                'field' => 'order_has_stores',
                'type' => 'list',
                'textKey' => 'store.address',
                'split_list_into' => 10,
                'split_header_fmt' => '{label} #{n}',
                'empty' => '未設定',
            ],
            ['label' => tenant_trans('lang.table_product_count'), 'field' => 'products', 'type' => 'count', 'empty' => '0'],
            [
                'label' => tenant_trans('lang.table_hq_approval'),
                'field' => 'approval_users',
                'type' => 'list-filtered',
                'textKeys' => ['status_name', 'user.login_id', 'updated_at'],
                'empty' => '未設定',
                'filter' => 'hq',
            ],
            [
                'label' => tenant_trans('lang.table_store_manager_approval'),
                'field' => 'approval_users',
                'type' => 'list-filtered',
                'textKeys' => ['status_name', 'user.login_id', 'updated_at'],
                'empty' => '未設定',
                'filter' => 'store_manager',
            ],
            [
                'label' => tenant_trans('lang.table_supplier_approval'),
                'field' => 'approval_users',
                'type' => 'list-filtered',
                'textKeys' => ['status_name', 'user.login_id', 'updated_at'],
                'empty' => '未設定',
                'filter' => 'supplier',
            ],
            [
                'label' => tenant_trans('lang.table_invoice_cd'),
                'field' => 'invoices',
                'type' => 'list',
                'textKey' => 'invoice.invoice_cd',
                'split_list_into' => 10,
                'empty' => '未設定',
            ],
            [
                'label' => tenant_trans('lang.table_slip_id_product'),
                'field' => 'invoices',
                'type' => 'list',
                'textKey' => 'delivery_slip_id',
                'empty' => '未設定',
            ],
            [
                'label' => tenant_trans('lang.table_supplier_name'),
                'field' => 'products',
                'type' => 'list',
                'textKey' => 'product.supplier.supplier_name',
                'empty' => '未設定',
            ],
            ['id' => 47, 'label' => tenant_trans('lang.table_registered_user'), 'field' => 'user.user_name'],
            [
                'label' => tenant_trans('lang.table_delivery_store_name'),
                'field' => 'order_has_stores_delivery',
                'type' => 'list',
                'textKey' => 'store.store_official_name',
                'split_list_into' => 10,
                'empty' => '未設定',
            ],
            [
                'label' => tenant_trans('lang.table_delivery_store_address'),
                'field' => 'order_has_stores_delivery',
                'type' => 'list',
                'textKey' => 'store.address',
                'split_list_into' => 10,
                'empty' => '未設定',
            ],
            ['label' => tenant_trans('lang.table_over_budget'), 'field' => 'over_budget', 'type' => 'bool'],
            ['label' => tenant_trans('lang.table_limit_budget'), 'field' => 'limit_budget', 'type' => 'bool'],
            [
                'label' => tenant_trans('lang.table_billing_date_auto'),
                'field' => 'invoices',
                'type' => 'list',
                'textKey' => 'billing_date',
                'format' => 'date',
                'empty' => '未設定',
            ],
            [
                'label' => tenant_trans('lang.table_billing_month_auto'),
                'field' => 'invoices',
                'type' => 'list',
                'textKey' => 'billing_target_month',
                'empty' => '未設定',
            ],
            [
                'label' => tenant_trans('lang.table_billing_closing_day_auto'),
                'field' => 'invoices',
                'type' => 'list',
                'textKey' => 'billing_closing_day',
                'empty' => '未設定',
            ],
            [
                'label' => tenant_trans('lang.table_billing_rule_auto'),
                'field' => 'invoices',
                'type' => 'list',
                'textKey' => 'billing_rule_label',
                'empty' => '未設定',
            ],
            [
                'label' => tenant_trans('lang.table_accounting_date_auto'),
                'field' => 'invoices',
                'type' => 'list',
                'textKey' => 'accounting_date',
                'format' => 'date',
                'empty' => '未設定',
            ],
            [
                'label' => tenant_trans('lang.table_accounting_month_auto'),
                'field' => 'invoices',
                'type' => 'list',
                'textKey' => 'accounting_target_month',
                'empty' => '未設定',
            ],
            [
                'label' => tenant_trans('lang.table_accounting_closing_day_auto'),
                'field' => 'invoices',
                'type' => 'list',
                'textKey' => 'accounting_closing_day',
                'empty' => '未設定',
            ],
            [
                'label' => tenant_trans('lang.table_accounting_rule_auto'),
                'field' => 'invoices',
                'type' => 'list',
                'textKey' => 'accounting_rule_label',
                'empty' => '未設定',
            ],
            [
                'id' => 60,
                'label' => tenant_trans('lang.table_order_store_name'),
                'field' => 'order_has_stores',
                'type' => 'list',
                'textKey' => 'store.store_official_name',
                'split_list_into' => 10,
                'split_header_fmt' => '',
                'empty' => '未設定',
                'filterKey' => 'store_delivery',
                'filterValue' => false,
            ],
            [
                'label' => tenant_trans('lang.table_order_store_address'),
                'field' => 'order_has_stores',
                'type' => 'list',
                'textKey' => 'store.address',
                'split_list_into' => 10,
                'split_header_fmt' => '',
                'empty' => '未設定',
                'filterKey' => 'store_delivery',
                'filterValue' => false,
            ],
            [
                'label' => tenant_trans('lang.table_deliv_store_name'),
                'field' => 'order_has_stores',
                'type' => 'list',
                'textKey' => 'store.store_official_name',
                'split_list_into' => 10,
                'split_header_fmt' => '',
                'empty' => '未設定',
                'filterKey' => 'store_delivery',
                'filterValue' => true,
            ],
            [
                'label' => tenant_trans('lang.table_deliv_store_address'),
                'field' => 'order_has_stores',
                'type' => 'list',
                'textKey' => 'store.address',
                'split_list_into' => 10,
                'split_header_fmt' => '',
                'empty' => '未設定',
                'filterKey' => 'store_delivery',
                'filterValue' => true,
            ],
            [
                'label' => tenant_trans('lang.table_product_main_category_id') === 'lang.table_product_main_category_id' ? '商品大カテゴリーID' : tenant_trans('lang.table_product_main_category_id'),
                'field' => 'product_main_category_id',
                'empty' => '未設定',
            ],
        ];

        for ($i = 1; $i <= 100; $i++) {
            // First check if the tenant has a custom translation matching "order.item_X" or "order_item_X"
            $custom_key = "lang.order.item_{$i}";
            $label = tenant_trans($custom_key);

            if ($label === $custom_key || $label === "注文項目_{$i}" || $label === "フリー項目_{$i}") {
                $custom_key = "lang.order_item_{$i}";
                $label = tenant_trans($custom_key);
            }

            // If tenant_trans gives back the raw key, the tenant json didn't have it.
            // We should use the legacy 'table_order_item_X' from lang.php
            if ($label === $custom_key || $label === "注文項目_{$i}" || $label === "フリー項目_{$i}") {
                if ($i === 1 || $i === 2) {
                    $label = trans("lang.table_order_item_{$i}");
                } else {
                    $label = trans('lang.table_order_tenant_define')."（item_{$i}）";
                }
            }

            // Remove the legacy prefix from lang.php as requested
            $label = str_replace('発注テーブルのフリー項目・', '', $label);

            $list[] = [
                'label' => $label,
                'field' => "tenantDefine.item_{$i}",
                'empty' => '未設定',
            ];
        }

        return $list;
    }

    public static function getAllProductTable(bool $includeOrderContextCols = true)
    {
        $product_table = Product::allTableList();

        // Scalar fields that live directly on Product and should be prefixed with "product."
        // NOTE: product_name, product_cd, size, lots, category_name are snapshots from OrderHasProduct
        // and should NOT get the "product." prefix - they're excluded in normalizeProductSheetColumnsForOp()
        $productScalars = [
            'product_id',
            // 'product_name' - EXCLUDED: use snapshot from order_has_product instead
            // 'product_cd' - EXCLUDED: use snapshot from order_has_product instead
            // 'size' - EXCLUDED: use snapshot from order_has_product instead
            // 'lots' - EXCLUDED: use snapshot from order_has_product instead
            // 'category_name' - EXCLUDED: use snapshot from order_has_product instead
            'material',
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
            $type = $col['type'] ?? '';

            // --- 0) 商品定義（item_n）→ product.tenantDefine.item_n
            if (preg_match('/^'.tenant_trans('lang.table_product_tenant_define').'（item_(\d{1,3})）$/u', $label)) {
                unset($product_table[$i]);

                continue; // (optional) go next
            }

            // --- 1) Base product scalars → product.*
            if (in_array($field, $productScalars, true)) {
                $col['field'] = "product.{$field}";

                continue;
            }

            // --- 2) Special mappings by label
            // if ($label === '在庫数') {
            //   $col['field'] = 'product.inventory';
            //   $col['empty'] = $col['empty'] ?? '未設定';
            //   continue;
            // }
            if ($label === tenant_trans('lang.table_supplier_name')) {
                $col['field'] = 'product.supplier.supplier_name';
                $col['empty'] = $col['empty'] ?? '未設定';

                continue;
            }
            if ($label === tenant_trans('lang.table_status')) {
                $col['field'] = 'product.status.product_status';
                $col['empty'] = $col['empty'] ?? '未設定';

                continue;
            }
            // // --- 3) Categories（単一）
            if ($label === tenant_trans('lang.table_category_1')) {
                $col['field'] = 'product.product_categories.category1.category_name';
                unset($col['type'], $col['textKey']);
                $col['empty'] = $col['empty'] ?? '未分類';

                continue;
            }
            if ($label === tenant_trans('lang.table_price_type_1')) {
                $col['field'] = 'product.product_categories.category1.category_type';
                unset($col['type'], $col['textKey']);
                $col['empty'] = $col['empty'] ?? '未分類';

                continue;
            }
            if ($label === tenant_trans('lang.table_category_2')) {
                $col['field'] = 'product.product_categories.category2.category_name';
                unset($col['type'], $col['textKey']);
                $col['empty'] = $col['empty'] ?? '未分類';

                continue;
            }
            if ($label === tenant_trans('lang.table_price_type_2')) {
                $col['field'] = 'product.product_categories.category2.category_type';
                unset($col['type'], $col['textKey']);
                $col['empty'] = $col['empty'] ?? '未分類';

                continue;
            }
            if ($label === tenant_trans('lang.table_category_3')) {
                $col['field'] = 'product.product_categories.category3.category_name';
                unset($col['type'], $col['textKey']);
                $col['empty'] = $col['empty'] ?? '未分類';

                continue;
            }
            if ($label === tenant_trans('lang.table_price_type_3')) {
                $col['field'] = 'product.product_categories.category3.category_type';
                unset($col['type'], $col['textKey']);
                $col['empty'] = $col['empty'] ?? '未分類';

                continue;
            }
            if ($label === tenant_trans('lang.table_category_4')) {
                $col['field'] = 'product.product_categories.category4.category_name';
                unset($col['type'], $col['textKey']);
                $col['empty'] = $col['empty'] ?? '未分類';

                continue;
            }
            if ($label === tenant_trans('lang.table_price_type_4')) {
                $col['field'] = 'product.product_categories.category4.category_type';
                unset($col['type'], $col['textKey']);
                $col['empty'] = $col['empty'] ?? '未分類';

                continue;
            }
            if ($label === tenant_trans('lang.table_category_5')) {
                $col['field'] = 'product.product_categories.category5.category_name';
                unset($col['type'], $col['textKey']);
                $col['empty'] = $col['empty'] ?? '未分類';

                continue;
            }
            if ($label === tenant_trans('lang.table_price_type_5')) {
                $col['field'] = 'product.product_categories.category5.category_type';
                unset($col['type'], $col['textKey']);
                $col['empty'] = $col['empty'] ?? '未分類';

                continue;
            }

            // // --- 4) 対象店舗グループ（has_many）: list 化
            if ($label === tenant_trans('lang.table_target_store_group')) {
                $col['field'] = 'product.product_categories.store_groups';
                $col['type'] = 'list';
                $col['textKey'] = 'store_group.group_name'; // products.product.product_categories.store_groups[].store_group.group_name
                $col['empty'] = $col['empty'] ?? '未設定';
                unset($col['textKeys']);

                continue;
            }

            if ($label === tenant_trans('lang.table_file_list_filename')) {
                $col['field'] = 'product.images';
                unset($col['textKeys']);

                continue;
            }

            // // --- 5) 画像（has_many）
            if (
                in_array($label, [tenant_trans('lang.table_main_image_filename'), tenant_trans('lang.table_image_list_filename'), tenant_trans('lang.table_image_list'), tenant_trans('lang.table_main_image'), tenant_trans('lang.table_third_image')], true)
            ) {
                $col['field'] = 'product.images';

                // textKey/srcKey/index/type は既存定義を尊重
                continue;
            }

            // // --- 6) 用紙（has_many）
            if ($label === tenant_trans('lang.table_paper_list_name')) {
                $col['field'] = 'product.papers';
                $col['type'] = 'list';
                $col['textKey'] = 'paper.paper_name';
                $col['empty'] = $col['empty'] ?? 'なし';

                continue;
            }

            // // --- 7) 部門一覧（has_many）
            if ($label === tenant_trans('lang.table_dept_list')) {
                $col['field'] = 'product.depts';

                continue;
            }
            if ($label === tenant_trans('lang.table_linked_order_count')) {
                $col['field'] = 'product.orders';

                continue;
            }
            if ($label === tenant_trans('lang.table_linked_order_no')) {
                $col['field'] = 'product.orders';

                continue;
            }
            if ($label === tenant_trans('lang.table_linked_order_date')) {
                $col['field'] = 'product.orders';

                continue;
            }

            // --- 8) Reverse order cols defined on Product side
            // if (in_array($field, ['orders'], true) && isset($col['type'])) {
            //   $col['field'] = 'product.orders';
            //   continue;
            // }

            // // --- 9) Fallback: prefix product.* if it obviously targets Product
            // if ($field && !str_starts_with($field, 'product.') && !str_starts_with($field, 'order') && $field !== '.') {
            //   $firstSeg = explode('.', $field, 2)[0];
            //   if (
            //     in_array($firstSeg, ['supplier', 'status', 'images', 'papers', 'product_categories', 'depts'], true) ||
            //     in_array($firstSeg, $productScalars, true) ||
            //     $firstSeg === 'tenant_define'
            //   ) {
            //     $col['field'] = "product.{$field}";
            //   }
            // }
        }
        // === Reverse（製品→発注）列 ===
        $reverseOrderCols = [
            ['label' => tenant_trans('lang.table_order_status'), 'field' => 'status_name'],

            // 件数
            ['label' => tenant_trans('lang.table_linked_order_count'), 'field' => 'product.orders', 'type' => 'count', 'empty' => '0'],

            // 発注番号一覧（最大10列に分割）
            [
                'label' => tenant_trans('lang.table_linked_order_no_list'),
                'field' => 'product.orders',
                'type' => 'list',
                'textKey' => 'order.order_no',
                'empty' => 'なし',
                'split_list_into' => 1,
                'split_header_fmt' => '{label} #{n}',
            ],

            // 発注日時一覧（最大10列に分割）
            [
                'label' => tenant_trans('lang.table_linked_order_date_list'),
                'field' => 'product.orders',
                'type' => 'list',
                'textKey' => 'order.created_at',
                'empty' => 'なし',
                'split_list_into' => 1,
                'split_header_fmt' => '{label} #{n}',
                'dedupe' => false,
            ],

            // 直近系（latest-by）
            [
                'label' => tenant_trans('lang.table_latest_order_no'),
                'field' => 'product.orders',
                'type' => 'latest-by',
                'sortKey' => 'order.created_at',
                'textKey' => 'order.order_no',
                'empty' => 'なし',
            ],
            [
                'label' => tenant_trans('lang.table_latest_order_date'),
                'field' => 'product.orders',
                'type' => 'latest-by',
                'sortKey' => 'order.created_at',
                'textKey' => 'order.created_at',
                'empty' => 'なし',
            ],
        ];

        $taxArray = TenantContext::get(TenantContextKey::DEFAULT_TAX->value);
        if (is_array($taxArray)) {
            $firstTax = new Tax;
            $firstTax->forceFill($taxArray);
            $firstTax->exists = true;
        }
        // === 注文文脈（pivot: OrderHasProduct）列 ===
        $orderContextCols = [
            ['label' => tenant_trans('lang.table_order_no'), 'field' => 'order.order_no'],
            // // pivot(OrderHasProduct) value
            // ['label' => '数量', 'field' => 'qty', 'empty' => '0'],

            // 商品マスタ参照ロット数 = product.lots
            ['label' => tenant_trans('lang.table_unit_price_lots'), 'field' => 'product.lots', 'type' => 'value', 'empty' => '0'],

            // 確定納期 = pivot.confirmed_delivery_date  ← lives on OrderHasProduct, not under products.*
            // 発注単価 = order.products[*].price (matched by product_id)
            [
                'id' => 352,
                'label' => tenant_trans('lang.table_order_unit_price'),
                'field' => 'order.products', // just informative here
                'type' => 'first-match-by-id',
                'matchKey' => 'product.product_id', // how we match a line
                'valueKey' => 'price', // what we read from that line
                'format' => 'currency', // optional (currency/date/datetime/bool/number)
                'empty' => '-',
            ],

            // 発注数
            [
                'id' => 353,
                'label' => tenant_trans('lang.table_order_quantity'),
                'field' => 'order.products',
                'type' => 'first-match-by-id',
                'matchKey' => 'product.product_id',
                'valueKey' => 'quantity',
                'format' => 'number', // optional
                'empty' => '-',
            ],

            // 小計 = quantity × price
            [
                'id' => 354,
                'label' => tenant_trans('lang.table_subtotal_ex_tax'),
                'field' => 'order.products',
                'type' => 'first-match-by-id:calc-subtotal',
                'matchKey' => 'product.product_id',
                'qtyKey' => 'quantity',
                'priceKey' => 'price',
                'format' => 'currency',
                'empty' => '¥0',
            ],
            [
                'label' => tenant_trans('lang.table_subtotal_inc_tax'),
                'field' => 'order.products',
                'type' => 'first-match-by-id:calc-subtotal-with-tax',
                'matchKey' => 'product.product_id',
                'qtyKey' => 'quantity',
                'priceKey' => 'price',
                'taxRate' => $firstTax->tax_percentage ?? 10, // ← 10% (you can also pass 10)
                'round' => 'floor', // floor | ceil | round | none (default floor)
                'precision' => 0, // default 0 (JPY)
                'format' => 'currency', // currency/date/datetime/bool/number
                'empty' => '¥0',
            ],

            // 日付・日時・bool の例
            [
                'id' => 356,
                'label' => tenant_trans('lang.table_desired_delivery'),
                'field' => 'order.products',
                'type' => 'first-match-by-id',
                'matchKey' => 'product.product_id',
                'valueKey' => 'delivery_date',
                'format' => 'date',
                'empty' => '未設定',
            ],
            [
                'label' => tenant_trans('lang.table_confirmed_delivery'),
                'field' => 'order.products',
                'type' => 'first-match-by-id',
                'matchKey' => 'product.product_id',
                'valueKey' => 'confirmed_delivery_date',
                'format' => 'date',
                'empty' => '未設定',
            ],
            [
                'label' => tenant_trans('lang.table_hq_approval'),
                'field' => 'order.products',
                'type' => 'first-match-by-id',
                'matchKey' => 'product.product_id',
                'valueKey' => 'hq_confirmed',
                'format' => 'bool',
                'empty' => '未設定',
            ],
            [
                'id' => 6,
                'label' => tenant_trans('lang.table_store_manager_approval'),
                'field' => 'order.products',
                'type' => 'first-match-by-id',
                'matchKey' => 'product.product_id',
                'valueKey' => 'store_manager_confirmed',
                'format' => 'bool',
                'empty' => '未設定',
            ],
            [
                'id' => 8,
                'label' => tenant_trans('lang.table_supplier_approval'),
                'field' => 'order.products',
                'type' => 'first-match-by-id',
                'matchKey' => 'product.product_id',
                'valueKey' => 'supplier_confirmed',
                'format' => 'bool',
                'empty' => '未設定',
            ],
            [
                'label' => tenant_trans('lang.table_deliver_confirmed'),
                'field' => 'order.products',
                'type' => 'first-match-by-id',
                'matchKey' => 'product.product_id',
                'valueKey' => 'deliver_confirmed',
                'format' => 'bool',
                'empty' => '未設定',
            ],

            [
                'id' => 1,
                'label' => tenant_trans('lang.table_order_product_name'),
                'field' => 'order.products', // just informative here
                'type' => 'first-match-by-id',
                'matchKey' => 'product.product_id', // how we match a line
                'valueKey' => 'product_name', // what we read from that line
                'empty' => '-',
            ],
            [
                'id' => 2,
                'label' => tenant_trans('lang.table_order_product_code'),
                'field' => 'order.products', // just informative here
                'type' => 'first-match-by-id',
                'matchKey' => 'product.product_id', // how we match a line
                'valueKey' => 'product_cd', // what we read from that line
                'empty' => '-',
            ],
            [
                'id' => 358,
                'label' => tenant_trans('lang.table_order_supplier_name'),
                'field' => 'order.products', // just informative here
                'type' => 'first-match-by-id',
                'matchKey' => 'product.product_id', // how we match a line
                'valueKey' => 'supplier.supplier_name', // OrderHasProduct → supplier
                'empty' => '-',
            ],
            [
                'id' => 3,
                'label' => tenant_trans('lang.table_order_product_size'),
                'field' => 'order.products', // order context snapshot
                'type' => 'first-match-by-id',
                'matchKey' => 'product.product_id',
                'valueKey' => 'size', // snapshot size from OrderHasProduct
                'empty' => '-',
            ],
            [
                'id' => 5,
                'label' => tenant_trans('lang.table_order_product_category'),
                'field' => 'order.products', // order context snapshot
                'type' => 'first-match-by-id',
                'matchKey' => 'product.product_id',
                'valueKey' => 'category_name', // snapshot category from OrderHasProduct
                'empty' => '-',
            ],
            // 発注時スナップショットのロット数 = order_has_product.lots
            [
                'id' => 4,
                'label' => tenant_trans('lang.table_order_lots'),
                'field' => 'order.products', // order context snapshot
                'type' => 'first-match-by-id',
                'matchKey' => 'product.product_id',
                'valueKey' => 'lots', // snapshot lots from OrderHasProduct
                'empty' => '0',
            ],

        ];
        // ---- INSERT PRODUCT MASTER DEFINED DATA HERE ----
        for ($i = 1; $i <= 100; $i++) {
            $key = "lang.product.item_{$i}";
            $label = tenant_trans($key);
            if ($label === $key || $label === "フリー項目_{$i}") {
                $label = sprintf(tenant_trans('lang.table_product_define').'（item_%d）', $i);
            }
            $product_table[] = [
                'id' => ($i === 7) ? 51 : (2000 + $i),
                'label' => $label,
                'field' => 'order.products',
                'type' => 'first-match-by-id',
                'matchKey' => 'product.product_id',
                'valueKey' => "product.tenant_define.item_{$i}",
                'empty' => '未設定',
            ];
        }

        // ---- INSERT ORDER DEFINED PRODUCT DATA HERE ----
        for ($i = 1; $i <= 100; $i++) {
            $key = "lang.order_product.item_{$i}";
            $label = tenant_trans($key);
            if ($label === $key) {
                $label = sprintf(tenant_trans('lang.table_order_has_product_defined').'（item_%d）', $i);
            }
            $product_table[] = [
                'id' => ($i === 7) ? 10 : (1000 + $i),
                'label' => $label,
                'field' => 'order.products',
                'type' => 'first-match-by-id',
                'matchKey' => 'product.product_id',
                'valueKey' => "defined.item_{$i}",
                'empty' => '未設定',
            ];
        }

        // ---- INSERT ORDER CUSTOMIZED PRODUCT DATA HERE ----
        for ($i = 1; $i <= 100; $i++) {
            $key = "lang.order_product_customized.item_{$i}";
            $label = tenant_trans($key);
            if ($label === $key) {
                $label = sprintf(tenant_trans('lang.table_order_has_product_customized_defined').'（item_%d）', $i);
            }
            $product_table[] = [
                'id' => 3000 + $i,
                'label' => $label,
                'field' => 'order.tenant_product_define',
                'type' => 'first-match-by-id',
                'matchKey' => 'product_product_id',
                'valueKey' => "item_{$i}",
                'empty' => '未設定',
            ];
        }

        // =========================
        // Invoice / Billing (computed)
        // =========================
        $orderContextCols[] = [
            'label' => tenant_trans('lang.table_billing_date_auto'),
            'field' => 'order.invoices',
            'type' => 'first-match-by-id',
            'matchKey' => 'product_product_id', // ✅ FIX
            'valueKey' => 'billing_date',
            'format' => 'date',
            'empty' => '未設定',
        ];

        $orderContextCols[] = [
            'label' => tenant_trans('lang.table_billing_month_auto'),
            'field' => 'order.invoices',
            'type' => 'first-match-by-id',
            'matchKey' => 'product_product_id', // ✅ FIX
            'valueKey' => 'billing_target_month',
            'empty' => '未設定',
        ];

        $orderContextCols[] = [
            'label' => tenant_trans('lang.table_billing_closing_day_auto'),
            'field' => 'order.invoices',
            'type' => 'first-match-by-id',
            'matchKey' => 'product_product_id', // ✅ FIX
            'valueKey' => 'billing_closing_day',
            'empty' => '未設定',
        ];

        $orderContextCols[] = [
            'label' => tenant_trans('lang.table_billing_rule_auto'),
            'field' => 'order.invoices',
            'type' => 'first-match-by-id',
            'matchKey' => 'product_product_id', // ✅ FIX
            // better to show label if you already have it:
            'valueKey' => 'billing_rule_label', // ✅ recommended
            'empty' => '未設定',
        ];

        //
        $orderContextCols[] = [
            'label' => tenant_trans('lang.table_accounting_date_auto'),
            'field' => 'order.invoices',
            'type' => 'first-match-by-id',
            'matchKey' => 'product_product_id', // ✅ FIX
            'valueKey' => 'accounting_date',
            'format' => 'date',
            'empty' => '未設定',
        ];

        $orderContextCols[] = [
            'label' => tenant_trans('lang.table_accounting_month_auto'),
            'field' => 'order.invoices',
            'type' => 'first-match-by-id',
            'matchKey' => 'product_product_id', // ✅ FIX
            'valueKey' => 'accounting_target_month',
            'empty' => '未設定',
        ];

        $orderContextCols[] = [
            'label' => tenant_trans('lang.table_accounting_closing_day_auto'),
            'field' => 'order.invoices',
            'type' => 'first-match-by-id',
            'matchKey' => 'product_product_id', // ✅ FIX
            'valueKey' => 'accounting_closing_day',
            'empty' => '未設定',
        ];

        $orderContextCols[] = [
            'label' => tenant_trans('lang.table_accounting_rule_auto'),
            'field' => 'order.invoices',
            'type' => 'first-match-by-id',
            'matchKey' => 'product_product_id', // ✅ FIX
            // better to show label if you already have it:
            'valueKey' => 'accounting_rule_label', // ✅ recommended
            'empty' => '未設定',
        ];

        // invoice code per product
        $orderContextCols[] = [
            'label' => tenant_trans('lang.table_invoice_cd_product'),
            'field' => 'order.invoices',
            'type' => 'first-match-by-id',
            'matchKey' => 'product_product_id', // ✅ FIX
            'valueKey' => 'invoice.invoice_cd',
            'empty' => '未設定',
        ];

        // delivery slip per product
        $orderContextCols[] = [
            'label' => tenant_trans('lang.table_slip_id_product'),
            'field' => 'order.invoices',
            'type' => 'first-match-by-id',
            'matchKey' => 'product_product_id', // ✅ FIX
            'valueKey' => 'delivery_slip_id',
            'empty' => '未設定',
        ];

        // === マージ ===
        $merged = [...$product_table, ...$reverseOrderCols, ...$includeOrderContextCols ? $orderContextCols : []];

        // --- SORT SNAPSHOTS AFTER MERGE ---
        $snapshotValueOrder = [
            'product_name',
            'product_cd',
            'size',
            'lots',
            'category_name',
            'store_manager_confirmed',
            'hq_confirmed',
            'supplier_confirmed',
            'deliver_confirmed',
            'defined.item_7',
        ];
        $snapshotCols = [];
        foreach ($snapshotValueOrder as $vk) {
            foreach ($merged as $i => $col) {
                if (
                    (in_array($col['field'] ?? '', ['order.products', 'order.tenant_product_define']))
                    && (str_starts_with($col['type'] ?? '', 'first-match-by-id'))
                    && (($col['valueKey'] ?? '') === $vk)
                ) {
                    $snapshotCols[] = $col;
                    unset($merged[$i]);
                    break;
                }
            }
        }
        $merged = array_values($merged);
        $insertAt = null;
        foreach ($merged as $i => $col) {
            $f = (string) ($col['field'] ?? '');
            if ($f === 'product.product_id' || $f === 'product_id') {
                $insertAt = $i + 1;
                break;
            }
        }
        if ($insertAt === null) {
            $insertAt = 0;
        }
        array_splice($merged, $insertAt, 0, $snapshotCols);

        return array_values($merged);
    }

    /**
     * {@inheritDoc}
     */
    protected static function boot()
    {
        parent::boot();

        // Auto-generate before creating
        static::creating(function ($order) {
            $order->order_no = $order->generateOrderNo();
            if (Auth::guard('sanctum')->check() && ! $order->isDirty('user_id')) {
                $order->user_id = Auth::guard('sanctum')->id();
            }
        });
        // static::updating(function ($order) {
        //   // Set the update_user_id to the currently authenticated user's ID
        //   if (Auth::guard('sanctum')->check() && !$order->isDirty('user_id')) {
        //     $order->user_id = Auth::guard('sanctum')->id();
        //   }
        // });
    }

    /**
     * Generate a unique order number.
     */
    public static function generateOrderNo(): string
    {
        $prefix = 'ORD';
        $year = date('Y'); // Current year
        $nextVal = DB::select("SELECT nextval('order_no_seq') as seq")[0]->seq;

        // Format: ORD-2024-001
        return sprintf('%s-%s-%05d', $prefix, $year, $nextVal);
    }

    /**
     * Alternative order number generation method using count.
     */
    public function generateOrderNoAlt(): string
    {
        $prefix = 'ORD';
        $year = date('Y'); // Current year
        $count = self::count() + 1; // Incrementing count

        return sprintf('%s-%s-%03d', $prefix, $year, $count);
    }

    // Relationships
    // public function paper()
    // {
    //   return $this->belongsTo(Paper::class, 'paper_paper_id', 'paper_id')->where('del_flag', Paper::STATUS_ACTIVE);
    // }
    /**
     * Get the delivery time associated with the order.
     *
     * @return BelongsTo
     */
    public function deliveryTime()
    {
        return $this->belongsTo(DeliveryTime::class, 'delivery_time_id', 'delivery_time_id')->where(
            'del_flag',
            DeliveryTime::STATUS_ACTIVE,
        );
    }

    /**
     * Get the tax record linked to this order.
     *
     * @return BelongsTo
     */
    public function tax()
    {
        return $this->belongsTo(Tax::class, 'tax_tax_id', 'tax_id')->where('del_flag', Tax::STATUS_ACTIVE);
    }

    /**
     * Get the user who created or is responsible for the order.
     *
     * @return BelongsTo
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id')->where('del_flag', User::STATUS_ACTIVE);
    }

    /**
     * Get the expense category associated with the order.
     *
     * @return BelongsTo
     */
    public function expense_category()
    {
        return $this->belongsTo(
            ExpenseCategory::class,
            'expense_category_expense_category_id',
            'expense_category_id',
        )->where('del_flag', ExpenseCategory::STATUS_ACTIVE);
    }

    /**
     * Get tenant-specific define data related to the order.
     *
     * @return HasOne
     */
    public function tenantDefine()
    {
        return $this->hasOne(OrderTenantDefine::class, 'order_order_id', 'order_id');
    }

    /**
     * Get tenant-specific define data related to the order.
     *
     * @return HasMany
     */
    public function tenantProductDefine()
    {
        return $this->hasMany(OrderProductCustomizedDefine::class, 'order_order_id', 'order_id');
    }

    /**
     * Get all statuses associated with the order.
     *
     * @return HasMany
     */
    public function order_has_status()
    {
        return $this->hasMany(OrderHasStatus::class, 'order_order_id', 'order_id')->where('del_flag', self::STATUS_ACTIVE);
    }

    /**
     * Get all store entries associated with the order.
     *
     * @return HasMany
     */
    public function order_has_stores()
    {
        return $this->hasMany(OrderHasStore::class, 'order_order_id', 'order_id')->where('del_flag', self::STATUS_ACTIVE);
    }

    /**
     * Get all store entries associated with the order.
     *
     * @return HasMany
     */
    public function order_has_stores_delivery()
    {
        return $this->order_has_stores()->where('store_delivery', true);
    }

    /**
     * Get all approval users linked to the order.
     *
     * @return HasMany
     */
    public function approval_users()
    {
        return $this->hasMany(OrderHasApprove::class, 'order_order_id', 'order_id')->where('del_flag', self::STATUS_ACTIVE);
    }

    /**
     * Get all approval/rejection history records for this order.
     *
     * @return HasMany
     */
    public function approveHistories()
    {
        return $this->hasMany(OrderApproveHistory::class, 'order_order_id', 'order_id')->where('del_flag', self::STATUS_ACTIVE);
    }

    /**
     * Get all invoices associated with this order.
     *
     * @return HasMany
     */
    public function invoices()
    {
        return $this->hasMany(OrderHasInvoice::class, 'order_order_id', 'order_id');
    }

    /**
     * Get all product entries associated with this order.
     *
     * @return HasMany
     */
    public function products()
    {
        return $this->hasMany(OrderHasProduct::class, 'order_order_id', 'order_id');
    }

    /**
     * Get all posting area entries linked to this order.
     *
     * @return HasMany
     */
    public function posting_areas()
    {
        return $this->hasMany(OrderHasPostingArea::class, 'order_order_id', 'order_id');
    }

    /**
     * Get order-related logs using order number.
     *
     * @return HasMany
     */
    public function logs()
    {
        return $this->hasMany(OrderLog::class, 'order_no', 'order_no');
    }

    /**
     * Get third-party orders linked by order number.
     *
     * @return HasMany
     */
    public function third()
    {
        return $this->hasMany(ExpensesOrder::class, 'order_no', 'order_no')->where(
            'del_flag',
            ExpensesOrder::STATUS_ACTIVE,
        );
    }

    public function all_statuses()
    {
        return $this->hasMany(OrderHasStatus::class, 'order_order_id', 'order_id');
    }

    // Order.php
    public function latestActiveStatus()
    {
        return $this->hasOne(OrderHasStatus::class, 'order_order_id', 'order_id')->ofMany(
            ['updated_at' => 'max'],
            function ($q) {
                $q->where('del_flag', OrderHasStatus::STATUS_ACTIVE);
            },
        );
    }

    /**
     * Scope a query to only include active orders.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeActive($query)
    {
        return $query->where('del_flag', self::STATUS_ACTIVE);
    }

    /**
     * このカテゴリーが属する上位メインカテゴリ
     */
    public function mainCategory()
    {
        return $this->belongsTo(ProductMainCategory::class, 'product_main_category_id')->where('type', '=', 'product');
    }

    /**
     * Get the filtered total amount based on the loaded products.
     * When products are filtered by supplier, this returns the total (including proportional tax) for that supplier only.
     *
     * @return float
     */
    public function getFilteredAmountAttribute()
    {
        // If the user isn't a Supplier, they see the whole order and the total cost applies
        $currentUser = current_user();
        if (! $currentUser || empty($currentUser->supplier_supplier_id)) {
            return round((float) ($this->total_cost ?? 0), 2);
        }

        if (! $this->relationLoaded('products')) {
            return round((float) ($this->total_cost ?? 0), 2);
        }

        // Calculate the subtotal of the filtered products, excluding the rejected ones
        $subtotal = $this->products->reject(function ($product) {
            return $product->rejected;
        })->sum(function ($product) {
            return (float) $product->price * (int) $product->quantity;
        });

        // Determine proportional tax if the order has a tax relation loaded
        $taxAmount = 0;
        if ($this->relationLoaded('tax') && $this->tax) {
            $taxPercentage = $this->tax->tax_percentage ?? 0;
            // Common tax calculation approach: floor(subtotal * tax_percentage / 100)
            $taxAmount = floor($subtotal * ($taxPercentage / 100));
        }

        return round($subtotal + $taxAmount, 2);
    }
}
