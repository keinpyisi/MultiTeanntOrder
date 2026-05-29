<?php

/**
 * Class Product
 *
 * Represents a product in the tenant system, including its inventory, categories, supplier, and related resources.
 *
 *
 * @property int $product_id
 * @property string $product_name
 * @property int|null $chirashi_id
 * @property string|null $chirashi_thumbnail
 * @property int|null $category_id
 * @property string|null $size
 * @property int|null $supplier_supplier_id
 * @property int|null $inventory_id
 * @property string|null $product_cd
 * @property int|null $shipping_days
 * @property int|null $lots
 * @property string|null $material
 * @property int|null $product_status_id
 * @property bool $del_flag
 * @property int|null $inventory
 * @property int|null $safety_inventory
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property-read ProductTenantDefine|null $tenantDefine
 * @property-read \Illuminate\Database\Eloquent\Collection|OrderHasProduct[] $orders
 * @property-read ProductCategory|null $product_categories
 * @property-read \Illuminate\Database\Eloquent\Collection|ProductImage[] $images
 * @property-read \Illuminate\Database\Eloquent\Collection|ProductPaper[] $papers
 * @property-read Supplier|null $supplier
 * @property-read \Illuminate\Database\Eloquent\Collection|Inventory[] $inventory
 * @property-read ProductStatus|null $status
 */

namespace App\Models\Tenant\Back;

use App\Enums\DISK;
use App\Enums\ProductStatusType;
use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Traits\UtalityTraits;
use App\Models\System\BaseModel;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Throwable;

class Product extends BaseModel
{
    use HasFactory, UtalityTraits;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'product';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'product_id';

    protected $dateFormat = 'Y-m-d H:i:s.u';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'product_name',
        'chirashi_id',
        'chirashi_thumbnail',
        'chirashi_thumbnail',
        'category_id',
        // 'size', // REMOVED
        'supplier_supplier_id',
        'inventory',
        'product_cd',
        'shipping_days',
        'lots',
        'material',
        'product_status_id',
        'del_flag',
        'safety_inventory',
        'description',
        'note',
        // NEW
        'billing_closing_day',
        'billing_rule',
        'rental_lead_time',
        'pricing_rules',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'del_flag' => 'boolean',
        'created_at' => 'datetime:Y-m-d H:i:s.uP', // e.g. 2025-10-15 10:54:21.123000+09:00
        'updated_at' => 'datetime:Y-m-d H:i:s.uP',
        // NEW
        'billing_closing_day' => 'integer',
        'billing_rule' => 'array',
        'rental_lead_time' => 'string',
        'pricing_rules' => 'array',
    ];

    // No Matter where this Modal is loaded , this will load prices model
    protected $with = ['prices'];

    // Append default_price in model
    protected $appends = [
        'default_price',
        'default_price_max_day',
        'tax_percentage',
        'is_public',
        'can_order',
        'can_dl',
        'effective_billing_closing_day',
        'effective_billing_rule',
        'effective_billing_rule_label',
        'size',
        'rental_rule',
    ];

    protected static int $msCounter = 0;

    protected static ?Carbon $baseTs = null;

    protected static function booted(): void
    {
        static::creating(function ($model) {
            if (static::$baseTs === null) {
                static::$baseTs = Carbon::now()->setMicroseconds(intdiv(Carbon::now()->microsecond, 1000) * 1000);
            }

            $ts = (clone static::$baseTs)->addMilliseconds(static::$msCounter++);

            // only set if not already provided by importer
            if (! $model->isDirty('created_at')) {
                $model->setCreatedAt($ts);
            }
            if (! $model->isDirty('updated_at')) {
                $model->setUpdatedAt($ts);
            }
        });

        static::updating(function ($model) {
            // round to ms for consistency
            $now = Carbon::now()->setMicroseconds(intdiv(Carbon::now()->microsecond, 1000) * 1000);
            if (! $model->isDirty('updated_at')) {
                $model->setUpdatedAt($now);
            }
        });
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
            'sheet' => '商品取込',
            'sample_file' => '/product/product_import.xlsx',
            'sample_file_name' => '発注登録フォーマット.xlsx',
            'start_row' => 5,
            'max_colnumber' => 112,
            'header_rows' => [2, 3],
            'col' => [
                0 => ['name' => 'import_key', 'validation' => 'required|numeric', 'jp_name' => 'No'],
                1 => ['name' => 'product_name', 'validation' => 'required|string', 'jp_name' => '商品名'],
                2 => ['name' => 'import_size[0]', 'validation' => 'nullable|string|row_distinct:import_size', 'jp_name' => 'サイズ'],
                3 => ['name' => 'import_size[1]', 'validation' => 'nullable|string|row_distinct:import_size', 'jp_name' => 'サイズ2'],
                4 => ['name' => 'import_size[2]', 'validation' => 'nullable|string|row_distinct:import_size', 'jp_name' => 'サイズ3'],
                5 => ['name' => 'import_size[3]', 'validation' => 'nullable|string|row_distinct:import_size', 'jp_name' => 'サイズ4'],
                6 => ['name' => 'import_size[4]', 'validation' => 'nullable|string|row_distinct:import_size', 'jp_name' => 'サイズ5'],
                7 => ['name' => 'import_size[5]', 'validation' => 'nullable|string|row_distinct:import_size', 'jp_name' => 'サイズ6'],
                8 => ['name' => 'import_size[6]', 'validation' => 'nullable|string|row_distinct:import_size', 'jp_name' => 'サイズ7'],
                9 => ['name' => 'import_size[7]', 'validation' => 'nullable|string|row_distinct:import_size', 'jp_name' => 'サイズ8'],
                10 => ['name' => 'import_size[8]', 'validation' => 'nullable|string|row_distinct:import_size', 'jp_name' => 'サイズ9'],
                11 => ['name' => 'import_size[9]', 'validation' => 'nullable|string|row_distinct:import_size', 'jp_name' => 'サイズ10'],
                12 => ['name' => 'inventory', 'validation' => 'required|numeric', 'jp_name' => '在庫数'],
                13 => ['name' => 'safety_inventory', 'validation' => 'required|integer', 'jp_name' => '安全在庫数'],
                14 => ['name' => 'product_cd', 'validation' => 'required|string', 'jp_name' => '商品コード'],
                15 => ['name' => 'material', 'validation' => 'nullable|string', 'jp_name' => '材質'],
                16 => ['name' => 'lots', 'validation' => 'required|integer', 'jp_name' => 'ロット数'],
                17 => [
                    'name' => 'supplier',
                    'validation' => 'bail|required|string|exists:supplier,supplier_name,del_flag,0',
                    'jp_name' => 'サプライヤー サプライヤー名',
                    'extra_sheet_from_modal' => [
                        'class' => Supplier::class, // your modal class
                        'title' => 'サプライヤーマスタ', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                18 => ['name' => 'shipping_days', 'validation' => 'nullable|numeric', 'jp_name' => '発送日数'],
                19 => [
                    'name' => 'chirashi_id',
                    'validation' => 'nullable|numeric',
                    'jp_name' => 'チラシ チラシID',
                ],
                20 => ['name' => 'chirashi_thumbnail', 'validation' => 'nullable|string', 'jp_name' => 'チラシサムネイル'],
                21 => ['name' => 'description', 'validation' => 'nullable|string', 'jp_name' => '商品説明'],

                // category_name[*] — apply UniqueInRow pattern
                22 => [
                    'name' => 'category_name[0]',
                    'validation' => 'bail|required|string|row_distinct:category_name|exists:category,category_name,del_flag,0',
                    'jp_name' => 'カテゴリー',
                    'extra_sheet_from_modal' => [
                        'class' => Category::class, // your modal class
                        'title' => '商品カテゴリーマスタ', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],

                23 => [
                    'name' => 'store_group[0]',
                    'validation' => 'bail|required|string|row_distinct:store_group|exists:store_group,group_name,del_flag,0',
                    'jp_name' => '店舗グループ名1',
                    'extra_sheet_from_modal' => [
                        'class' => StoreGroup::class, // your modal class
                        'title' => '店舗グループマスタ', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                24 => [
                    'name' => 'store_group[1]',
                    'validation' => 'bail|nullable|string|row_distinct:store_group|exists:store_group,group_name,del_flag,0',
                    'jp_name' => '店舗グループ名2',
                    'extra_sheet_from_modal' => [
                        'class' => StoreGroup::class, // your modal class
                        'title' => '店舗グループマスタ', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                25 => [
                    'name' => 'store_group[2]',
                    'validation' => 'bail|nullable|string|row_distinct:store_group|exists:store_group,group_name,del_flag,0',
                    'jp_name' => '店舗グループ名3',
                    'extra_sheet_from_modal' => [
                        'class' => StoreGroup::class, // your modal class
                        'title' => '店舗グループマスタ', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                26 => [
                    'name' => 'store_group[3]',
                    'validation' => 'bail|nullable|string|row_distinct:store_group|exists:store_group,group_name,del_flag,0',
                    'jp_name' => '店舗グループ名4',
                    'extra_sheet_from_modal' => [
                        'class' => StoreGroup::class, // your modal class
                        'title' => '店舗グループマスタ', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                27 => [
                    'name' => 'store_group[4]',
                    'validation' => 'bail|nullable|string|row_distinct:store_group|exists:store_group,group_name,del_flag,0',
                    'jp_name' => '店舗グループ名5',
                    'extra_sheet_from_modal' => [
                        'class' => StoreGroup::class, // your modal class
                        'title' => '店舗グループマスタ', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                28 => [
                    'name' => 'store_group[5]',
                    'validation' => 'bail|nullable|string|row_distinct:store_group|exists:store_group,group_name,del_flag,0',
                    'jp_name' => '店舗グループ名6',
                    'extra_sheet_from_modal' => [
                        'class' => StoreGroup::class, // your modal class
                        'title' => '店舗グループマスタ', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                29 => [
                    'name' => 'store_group[6]',
                    'validation' => 'bail|nullable|string|row_distinct:store_group|exists:store_group,group_name,del_flag,0',
                    'jp_name' => '店舗グループ名7',
                    'extra_sheet_from_modal' => [
                        'class' => StoreGroup::class, // your modal class
                        'title' => '店舗グループマスタ', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                30 => [
                    'name' => 'store_group[7]',
                    'validation' => 'bail|nullable|string|row_distinct:store_group|exists:store_group,group_name,del_flag,0',
                    'jp_name' => '店舗グループ名8',
                    'extra_sheet_from_modal' => [
                        'class' => StoreGroup::class, // your modal class
                        'title' => '店舗グループマスタ', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                31 => [
                    'name' => 'store_group[8]',
                    'validation' => 'bail|nullable|string|row_distinct:store_group|exists:store_group,group_name,del_flag,0',
                    'jp_name' => '店舗グループ名9',
                    'extra_sheet_from_modal' => [
                        'class' => StoreGroup::class, // your modal class
                        'title' => '店舗グループマスタ', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                32 => [
                    'name' => 'store_group[9]',
                    'validation' => 'bail|nullable|string|row_distinct:store_group|exists:store_group,group_name,del_flag,0',
                    'jp_name' => '店舗グループ名10',
                    'extra_sheet_from_modal' => [
                        'class' => StoreGroup::class, // your modal class
                        'title' => '店舗グループマスタ', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],

                33 => [
                    'name' => 'paper_name[0]',
                    'validation' => 'bail|nullable|string|row_distinct:paper_name|exists:paper,paper_name,del_flag,0',
                    'jp_name' => '用紙1',
                    'extra_sheet_from_modal' => [
                        'class' => Paper::class, // your modal class
                        'title' => '用紙マスタ', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                34 => [
                    'name' => 'paper_name[1]',
                    'validation' => 'bail|nullable|string|row_distinct:paper_name|exists:paper,paper_name,del_flag,0',
                    'jp_name' => '用紙2',
                    'extra_sheet_from_modal' => [
                        'class' => Paper::class, // your modal class
                        'title' => '用紙マスタ', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                35 => [
                    'name' => 'paper_name[2]',
                    'validation' => 'bail|nullable|string|row_distinct:paper_name|exists:paper,paper_name,del_flag,0',
                    'jp_name' => '用紙3',
                    'extra_sheet_from_modal' => [
                        'class' => Paper::class, // your modal class
                        'title' => '用紙マスタ', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                36 => [
                    'name' => 'paper_name[3]',
                    'validation' => 'bail|nullable|string|row_distinct:paper_name|exists:paper,paper_name,del_flag,0',
                    'jp_name' => '用紙4',
                    'extra_sheet_from_modal' => [
                        'class' => Paper::class, // your modal class
                        'title' => '用紙マスタ', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                37 => [
                    'name' => 'paper_name[4]',
                    'validation' => 'bail|nullable|string|row_distinct:paper_name|exists:paper,paper_name,del_flag,0',
                    'jp_name' => '用紙5',
                    'extra_sheet_from_modal' => [
                        'class' => Paper::class, // your modal class
                        'title' => '用紙マスタ', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                38 => [
                    'name' => 'paper_name[5]',
                    'validation' => 'bail|nullable|string|row_distinct:paper_name|exists:paper,paper_name,del_flag,0',
                    'jp_name' => '用紙6',
                    'extra_sheet_from_modal' => [
                        'class' => Paper::class, // your modal class
                        'title' => '用紙マスタ', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                39 => [
                    'name' => 'paper_name[6]',
                    'validation' => 'bail|nullable|string|row_distinct:paper_name|exists:paper,paper_name,del_flag,0',
                    'jp_name' => '用紙7',
                    'extra_sheet_from_modal' => [
                        'class' => Paper::class, // your modal class
                        'title' => '用紙マスタ', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                40 => [
                    'name' => 'paper_name[7]',
                    'validation' => 'bail|nullable|string|row_distinct:paper_name|exists:paper,paper_name,del_flag,0',
                    'jp_name' => '用紙8',
                    'extra_sheet_from_modal' => [
                        'class' => Paper::class, // your modal class
                        'title' => '用紙マスタ', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                41 => [
                    'name' => 'paper_name[8]',
                    'validation' => 'bail|nullable|string|row_distinct:paper_name|exists:paper,paper_name,del_flag,0',
                    'jp_name' => '用紙9',
                    'extra_sheet_from_modal' => [
                        'class' => Paper::class, // your modal class
                        'title' => '用紙マスタ', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                42 => [
                    'name' => 'paper_name[9]',
                    'validation' => 'bail|nullable|string|row_distinct:paper_name|exists:paper,paper_name,del_flag,0',
                    'jp_name' => '用紙10',
                    'extra_sheet_from_modal' => [
                        'class' => Paper::class, // your modal class
                        'title' => '用紙マスタ', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],

                43 => [
                    'name' => 'product_status',
                    'validation' => 'bail|required|string|exists:product_status,product_status,del_flag,0',
                    'jp_name' => '注文受付状態',
                    'extra_sheet_from_modal' => [
                        'class' => ProductStatus::class,
                        'title' => '商品ステータスマスタ',
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],

                44 => [
                    'name' => 'dept[0]',
                    'validation' => 'bail|required|string|row_distinct:dept|exists:dept,dept_name,del_flag,0',
                    'jp_name' => '部門1',
                    'extra_sheet_from_modal' => [
                        'class' => Dept::class, // your modal class
                        'title' => '部門マスター', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                45 => [
                    'name' => 'dept[1]',
                    'validation' => 'bail|nullable|string|row_distinct:dept|exists:dept,dept_name,del_flag,0',
                    'jp_name' => '部門2',
                    'extra_sheet_from_modal' => [
                        'class' => Dept::class, // your modal class
                        'title' => '部門マスター', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                46 => [
                    'name' => 'dept[2]',
                    'validation' => 'bail|nullable|string|row_distinct:dept|exists:dept,dept_name,del_flag,0',
                    'jp_name' => '部門3',
                    'extra_sheet_from_modal' => [
                        'class' => Dept::class, // your modal class
                        'title' => '部門マスター', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                47 => [
                    'name' => 'dept[3]',
                    'validation' => 'bail|nullable|string|row_distinct:dept|exists:dept,dept_name,del_flag,0',
                    'jp_name' => '部門4',
                    'extra_sheet_from_modal' => [
                        'class' => Dept::class, // your modal class
                        'title' => '部門マスター', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                48 => [
                    'name' => 'dept[4]',
                    'validation' => 'bail|nullable|string|row_distinct:dept|exists:dept,dept_name,del_flag,0',
                    'jp_name' => '部門5',
                    'extra_sheet_from_modal' => [
                        'class' => Dept::class, // your modal class
                        'title' => '部門マスター', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                49 => [
                    'name' => 'dept[5]',
                    'validation' => 'bail|nullable|string|row_distinct:dept|exists:dept,dept_name,del_flag,0',
                    'jp_name' => '部門6',
                    'extra_sheet_from_modal' => [
                        'class' => Dept::class, // your modal class
                        'title' => '部門マスター', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                50 => [
                    'name' => 'dept[6]',
                    'validation' => 'bail|nullable|string|row_distinct:dept|exists:dept,dept_name,del_flag,0',
                    'jp_name' => '部門7',
                    'extra_sheet_from_modal' => [
                        'class' => Dept::class, // your modal class
                        'title' => '部門マスター', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                51 => [
                    'name' => 'dept[7]',
                    'validation' => 'bail|nullable|string|row_distinct:dept|exists:dept,dept_name,del_flag,0',
                    'jp_name' => '部門8',
                    'extra_sheet_from_modal' => [
                        'class' => Dept::class, // your modal class
                        'title' => '部門マスター', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                52 => [
                    'name' => 'dept[8]',
                    'validation' => 'bail|nullable|string|row_distinct:dept|exists:dept,dept_name,del_flag,0',
                    'jp_name' => '部門9',
                    'extra_sheet_from_modal' => [
                        'class' => Dept::class, // your modal class
                        'title' => '部門マスター', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                53 => [
                    'name' => 'dept[9]',
                    'validation' => 'bail|nullable|string|row_distinct:dept|exists:dept,dept_name,del_flag,0',
                    'jp_name' => '部門10',
                    'extra_sheet_from_modal' => [
                        'class' => Dept::class, // your modal class
                        'title' => '部門マスター', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],

                54 => [
                    'name' => 'image[0]',
                    'validation' => 'bail|nullable|string|ends_with:.jpg,.JPG,.jpeg,.JPEG,.png,.PNG',
                    'jp_name' => '画像1',
                ],
                55 => [
                    'name' => 'image[1]',
                    'validation' => 'bail|nullable|string|ends_with:.jpg,.JPG,.jpeg,.JPEG,.png,.PNG',
                    'jp_name' => '画像2',
                ],
                56 => [
                    'name' => 'image[2]',
                    'validation' => 'bail|nullable|string|ends_with:.jpg,.JPG,.jpeg,.JPEG,.png,.PNG',
                    'jp_name' => '画像3',
                ],
                57 => [
                    'name' => 'image[3]',
                    'validation' => 'bail|nullable|string|ends_with:.jpg,.JPG,.jpeg,.JPEG,.png,.PNG',
                    'jp_name' => '画像4',
                ],
                58 => [
                    'name' => 'image[4]',
                    'validation' => 'bail|nullable|string|ends_with:.jpg,.JPG,.jpeg,.JPEG,.png,.PNG',
                    'jp_name' => '画像5',
                ],
                59 => [
                    'name' => 'image[5]',
                    'validation' => 'bail|nullable|string|ends_with:.jpg,.JPG,.jpeg,.JPEG,.png,.PNG',
                    'jp_name' => '画像6',
                ],
                60 => [
                    'name' => 'image[6]',
                    'validation' => 'bail|nullable|string|ends_with:.jpg,.JPG,.jpeg,.JPEG,.png,.PNG',
                    'jp_name' => '画像7',
                ],
                61 => [
                    'name' => 'image[7]',
                    'validation' => 'bail|nullable|string|ends_with:.jpg,.JPG,.jpeg,.JPEG,.png,.PNG',
                    'jp_name' => '画像8',
                ],
                62 => [
                    'name' => 'image[8]',
                    'validation' => 'bail|nullable|string|ends_with:.jpg,.JPG,.jpeg,.JPEG,.png,.PNG',
                    'jp_name' => '画像9',
                ],
                63 => [
                    'name' => 'image[9]',
                    'validation' => 'bail|nullable|string|ends_with:.jpg,.JPG,.jpeg,.JPEG,.png,.PNG',
                    'jp_name' => '画像10',
                ],

                64 => [
                    'name' => 'dl_file',
                    'validation' => 'nullable|string|ends_with:'.
                      '.pdf,.PDF,.zip,.ZIP,.txt,.TXT,.csv,.CSV,.tsv,.TSV,'.
                      '.gif,.GIF,.jpg,.JPG,.jpeg,.JPEG,.png,.PNG,'.
                      '.xlsx,.XLSX,.xlsm,.XLSM,.xls,.XLS,'.
                      '.doc,.DOC,.docx,.DOCX,.ppt,.PPT,.pptx,.PPTX',
                    'jp_name' => 'ダウンロードファイル',
                ],

                65 => [
                    'name' => 'price_type[0]',
                    'validation' => 'nullable|string|max:20',
                    'jp_name' => '料金種別1',
                ],
                66 => ['name' => 'price[0]', 'validation' => 'required|numeric', 'jp_name' => '価格(税抜)1'],
                67 => [
                    'name' => 'max_day[0]',
                    'validation' => 'required|numeric',
                    'jp_name' => 'レンタル期間1',
                ],
                68 => [
                    'name' => 'price_type[1]',
                    'validation' => 'nullable|string|max:20',
                    'jp_name' => '料金種別2',
                ],
                69 => ['name' => 'price[1]', 'validation' => 'nullable|numeric', 'jp_name' => '価格(税抜)2'],
                70 => [
                    'name' => 'max_day[1]',
                    'validation' => 'nullable|numeric',
                    'jp_name' => 'レンタル期間2',
                ],
                71 => [
                    'name' => 'price_type[2]',
                    'validation' => 'nullable|string|max:20',
                    'jp_name' => '料金種別3',
                ],
                72 => ['name' => 'price[2]', 'validation' => 'nullable|numeric', 'jp_name' => '価格(税抜)3'],
                73 => [
                    'name' => 'max_day[2]',
                    'validation' => 'nullable|numeric',
                    'jp_name' => 'レンタル期間3',
                ],
                74 => [
                    'name' => 'price_type[3]',
                    'validation' => 'nullable|string|max:20',
                    'jp_name' => '料金種別4',
                ],
                75 => ['name' => 'price[3]', 'validation' => 'nullable|numeric', 'jp_name' => '価格(税抜)4'],
                76 => [
                    'name' => 'max_day[3]',
                    'validation' => 'nullable|numeric',
                    'jp_name' => 'レンタル期間4',
                ],
                77 => [
                    'name' => 'price_type[4]',
                    'validation' => 'nullable|string|max:20',
                    'jp_name' => '料金種別5',
                ],
                78 => ['name' => 'price[4]', 'validation' => 'nullable|numeric', 'jp_name' => '価格(税抜)5'],
                79 => [
                    'name' => 'max_day[4]',
                    'validation' => 'nullable|numeric',
                    'jp_name' => 'レンタル期間5',
                ],
                80 => [
                    'name' => 'price_type[5]',
                    'validation' => 'nullable|string|max:20',
                    'jp_name' => '料金種別6',
                ],
                81 => ['name' => 'price[5]', 'validation' => 'nullable|numeric', 'jp_name' => '価格(税抜)6'],
                82 => [
                    'name' => 'max_day[5]',
                    'validation' => 'nullable|numeric',
                    'jp_name' => 'レンタル期間6',
                ],
                83 => [
                    'name' => 'price_type[6]',
                    'validation' => 'nullable|string|max:20',
                    'jp_name' => '料金種別7',
                ],
                84 => ['name' => 'price[6]', 'validation' => 'nullable|numeric', 'jp_name' => '価格(税抜)7'],
                85 => [
                    'name' => 'max_day[6]',
                    'validation' => 'nullable|numeric',
                    'jp_name' => 'レンタル期間7',
                ],
                86 => [
                    'name' => 'price_type[7]',
                    'validation' => 'nullable|string|max:20',
                    'jp_name' => '料金種別8',
                ],
                87 => ['name' => 'price[7]', 'validation' => 'nullable|numeric', 'jp_name' => '価格(税抜)8'],
                88 => [
                    'name' => 'max_day[7]',
                    'validation' => 'nullable|numeric',
                    'jp_name' => 'レンタル期間8',
                ],
                89 => [
                    'name' => 'price_type[8]',
                    'validation' => 'nullable|string|max:20',
                    'jp_name' => '料金種別9',
                ],
                90 => ['name' => 'price[8]', 'validation' => 'nullable|numeric', 'jp_name' => '価格(税抜)9'],
                91 => [
                    'name' => 'max_day[8]',
                    'validation' => 'nullable|numeric',
                    'jp_name' => 'レンタル期間9',
                ],
                92 => [
                    'name' => 'price_type[9]',
                    'validation' => 'nullable|string|max:20',
                    'jp_name' => '料金種別10',
                ],
                93 => [
                    'name' => 'price[9]',
                    'validation' => 'nullable|numeric',
                    'jp_name' => '価格(税抜)10',
                ],
                94 => [
                    'name' => 'max_day[9]',
                    'validation' => 'nullable|numeric',
                    'jp_name' => 'レンタル期間10',
                ],
                95 => ['name' => 'note', 'validation' => 'nullable|string', 'jp_name' => '備考'],

                96 => ['name' => 'items[0]', 'validation' => 'nullable|string', 'jp_name' => 'フリー1'],
                97 => ['name' => 'items[1]', 'validation' => 'nullable|string', 'jp_name' => 'フリー2'],
                98 => [
                    'name' => 'billing_closing_day',
                    'validation' => 'nullable|integer|min:1|max:99',
                    'jp_name' => '締日',
                ],
                99 => [
                    'name' => 'billing_rule_month_offset',
                    'validation' => 'nullable|integer|in:0,1',
                    'jp_name' => '請求月(0=当月,1=翌月)',
                ],
                100 => [
                    'name' => 'billing_rule_day',
                    'validation' => 'nullable|integer|min:1|max:99',
                    'jp_name' => '請求日(1-31,99=月末)',
                ],
                101 => [
                    'name' => 'rental_lead_time',
                    'validation' => 'nullable|string|json_exists:lead_time_rules,name',
                    'jp_name' => 'レンタル商品のリードタイム',
                    'json_path' => 'settings/rental_settings',
                    'disk' => 'tenant',
                ],
                102 => [
                    'name' => 'supplier_store_group[0]',
                    'validation' => 'bail|nullable|string|row_distinct:supplier_store_group|exists:supplier_store_group,group_name,del_flag,0',
                    'jp_name' => '納品先店舗グループ1',
                    'extra_sheet_from_modal' => [
                        'class' => SupplierStoreGroup::class,
                        'title' => '納品先店舗グループマスタ',
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                103 => [
                    'name' => 'supplier_store_group[1]',
                    'validation' => 'bail|nullable|string|row_distinct:supplier_store_group|exists:supplier_store_group,group_name,del_flag,0',
                    'jp_name' => '納品先店舗グループ2',
                ],
                104 => [
                    'name' => 'supplier_store_group[2]',
                    'validation' => 'bail|nullable|string|row_distinct:supplier_store_group|exists:supplier_store_group,group_name,del_flag,0',
                    'jp_name' => '納品先店舗グループ3',
                ],
                105 => [
                    'name' => 'supplier_store_group[3]',
                    'validation' => 'bail|nullable|string|row_distinct:supplier_store_group|exists:supplier_store_group,group_name,del_flag,0',
                    'jp_name' => '納品先店舗グループ4',
                ],
                106 => [
                    'name' => 'supplier_store_group[4]',
                    'validation' => 'bail|nullable|string|row_distinct:supplier_store_group|exists:supplier_store_group,group_name,del_flag,0',
                    'jp_name' => '納品先店舗グループ5',
                ],
                107 => [
                    'name' => 'supplier_store_group[5]',
                    'validation' => 'bail|nullable|string|row_distinct:supplier_store_group|exists:supplier_store_group,group_name,del_flag,0',
                    'jp_name' => '納品先店舗グループ6',
                ],
                108 => [
                    'name' => 'supplier_store_group[6]',
                    'validation' => 'bail|nullable|string|row_distinct:supplier_store_group|exists:supplier_store_group,group_name,del_flag,0',
                    'jp_name' => '納品先店舗グループ7',
                ],
                109 => [
                    'name' => 'supplier_store_group[7]',
                    'validation' => 'bail|nullable|string|row_distinct:supplier_store_group|exists:supplier_store_group,group_name,del_flag,0',
                    'jp_name' => '納品先店舗グループ8',
                ],
                110 => [
                    'name' => 'supplier_store_group[8]',
                    'validation' => 'bail|nullable|string|row_distinct:supplier_store_group|exists:supplier_store_group,group_name,del_flag,0',
                    'jp_name' => '納品先店舗グループ9',
                ],
                111 => [
                    'name' => 'supplier_store_group[9]',
                    'validation' => 'bail|nullable|string|row_distinct:supplier_store_group|exists:supplier_store_group,group_name,del_flag,0',
                    'jp_name' => '納品先店舗グループ10',
                ],
            ],
        ],
        'fuji_common' => [
            'pattern_id' => 'fuji_common',
            'name' => 'フジ商品インポート',
            'sheet' => '商品取込',
            'sample_file' => '/product/fuji_product_import.xlsx',
            'sample_file_name' => 'フジ発注登録フォーマット.xlsx',
            'start_row' => 2,
            'max_colnumber' => 82,
            'header_rows' => [1],
            'col' => [
                0 => [
                    'name' => 'category_name[0]',
                    'validation' => 'bail|required|string|row_distinct:category_name|exists:category,category_name,del_flag,0',
                    'jp_name' => '商品カテゴリ',
                    'extra_sheet_from_modal' => [
                        'class' => Category::class, // your modal class
                        'title' => '商品カテゴリーマスタ', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                1 => ['name' => 'product_cd', 'validation' => 'required|string', 'jp_name' => '商品コード'],
                2 => [
                    'name' => 'supplier',
                    'validation' => 'bail|required|string|exists:supplier,supplier_name,del_flag,0',
                    'jp_name' => 'サプライヤー サプライヤー名',
                    'extra_sheet_from_modal' => [
                        'class' => Supplier::class, // your modal class
                        'title' => 'サプライヤーマスタ', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                3 => ['name' => 'product_name', 'validation' => 'required|string', 'jp_name' => '商品名'],

                // Interleaved Size and Item_1 (Supplier Management Code)
                4 => ['name' => 'import_size[0]', 'validation' => 'nullable|string|row_distinct:import_size', 'jp_name' => 'サイズ1'],
                5 => ['name' => 'item_1[0]', 'validation' => 'nullable|string', 'jp_name' => 'サプライヤー管理コード1'],
                6 => ['name' => 'import_size[1]', 'validation' => 'nullable|string|row_distinct:import_size', 'jp_name' => 'サイズ2'],
                7 => ['name' => 'item_1[1]', 'validation' => 'nullable|string', 'jp_name' => 'サプライヤー管理コード2'],
                8 => ['name' => 'import_size[2]', 'validation' => 'nullable|string|row_distinct:import_size', 'jp_name' => 'サイズ3'],
                9 => ['name' => 'item_1[2]', 'validation' => 'nullable|string', 'jp_name' => 'サプライヤー管理コード3'],
                10 => ['name' => 'import_size[3]', 'validation' => 'nullable|string|row_distinct:import_size', 'jp_name' => 'サイズ4'],
                11 => ['name' => 'item_1[3]', 'validation' => 'nullable|string', 'jp_name' => 'サプライヤー管理コード4'],
                12 => ['name' => 'import_size[4]', 'validation' => 'nullable|string|row_distinct:import_size', 'jp_name' => 'サイズ5'],
                13 => ['name' => 'item_1[4]', 'validation' => 'nullable|string', 'jp_name' => 'サプライヤー管理コード5'],
                14 => ['name' => 'import_size[5]', 'validation' => 'nullable|string|row_distinct:import_size', 'jp_name' => 'サイズ6'],
                15 => ['name' => 'item_1[5]', 'validation' => 'nullable|string', 'jp_name' => 'サプライヤー管理コード6'],
                16 => ['name' => 'import_size[6]', 'validation' => 'nullable|string|row_distinct:import_size', 'jp_name' => 'サイズ7'],
                17 => ['name' => 'item_1[6]', 'validation' => 'nullable|string', 'jp_name' => 'サプライヤー管理コード7'],
                18 => ['name' => 'import_size[7]', 'validation' => 'nullable|string|row_distinct:import_size', 'jp_name' => 'サイズ8'],
                19 => ['name' => 'item_1[7]', 'validation' => 'nullable|string', 'jp_name' => 'サプライヤー管理コード8'],
                20 => ['name' => 'import_size[8]', 'validation' => 'nullable|string|row_distinct:import_size', 'jp_name' => 'サイズ9'],
                21 => ['name' => 'item_1[8]', 'validation' => 'nullable|string', 'jp_name' => 'サプライヤー管理コード9'],
                22 => ['name' => 'import_size[9]', 'validation' => 'nullable|string|row_distinct:import_size', 'jp_name' => 'サイズ10'],
                23 => ['name' => 'item_1[9]', 'validation' => 'nullable|string', 'jp_name' => 'サプライヤー管理コード10'],

                24 => ['name' => 'material', 'validation' => 'nullable|string', 'jp_name' => '素材'],
                25 => ['name' => 'description', 'validation' => 'nullable|string', 'jp_name' => '商品説明'],
                26 => ['name' => 'shipping_days', 'validation' => 'nullable|numeric', 'jp_name' => '出荷日数'],
                27 => ['name' => 'lots', 'validation' => 'required|integer', 'jp_name' => 'ロット数'],
                28 => ['name' => 'inventory', 'validation' => 'nullable|numeric', 'jp_name' => '在庫数'],
                29 => ['name' => 'safety_inventory', 'validation' => 'nullable|integer', 'jp_name' => '安全在庫数'],
                30 => [
                    'name' => 'product_status',
                    'validation' => 'bail|required|string|exists:product_status,product_status,del_flag,0',
                    'jp_name' => '注文受付状態',
                    'extra_sheet_from_modal' => [
                        'class' => ProductStatus::class, // your modal class
                        'title' => '商品ステータスマスタ', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                31 => [
                    'name' => 'price_type[0]',
                    'validation' => 'nullable|string|max:20',
                    'jp_name' => '料金種別1',
                ],
                32 => ['name' => 'price[0]', 'validation' => 'required|numeric', 'jp_name' => '価格1'],
                33 => [
                    'name' => 'max_day[0]',
                    'validation' => 'required|numeric',
                    'jp_name' => 'レンタル期間1',
                ],
                34 => [
                    'name' => 'price_type[1]',
                    'validation' => 'nullable|string|max:20',
                    'jp_name' => '料金種別2',
                ],
                35 => ['name' => 'price[1]', 'validation' => 'nullable|numeric', 'jp_name' => '価格2'],
                36 => [
                    'name' => 'max_day[1]',
                    'validation' => 'nullable|numeric',
                    'jp_name' => 'レンタル期間2',
                ],
                37 => [
                    'name' => 'price_type[2]',
                    'validation' => 'nullable|string|max:20',
                    'jp_name' => '料金種別3',
                ],
                38 => ['name' => 'price[2]', 'validation' => 'nullable|numeric', 'jp_name' => '価格3'],
                39 => [
                    'name' => 'max_day[2]',
                    'validation' => 'nullable|numeric',
                    'jp_name' => 'レンタル期間3',
                ],
                40 => [
                    'name' => 'image[0]',
                    'validation' => 'bail|nullable|string|ends_with:.jpg,.JPG,.jpeg,.JPEG,.png,.PNG',
                    'jp_name' => '商品画像1',
                ],
                41 => [
                    'name' => 'image[1]',
                    'validation' => 'bail|nullable|string|ends_with:.jpg,.JPG,.jpeg,.JPEG,.png,.PNG',
                    'jp_name' => '商品画像2',
                ],
                42 => [
                    'name' => 'image[2]',
                    'validation' => 'bail|nullable|string|ends_with:.jpg,.JPG,.jpeg,.JPEG,.png,.PNG',
                    'jp_name' => '商品画像3',
                ],

                43 => [
                    'name' => 'store_group[0]',
                    'validation' => 'bail|required|string|row_distinct:store_group|exists:store_group,group_name,del_flag,0',
                    'jp_name' => '店舗グループ名1',
                    'extra_sheet_from_modal' => [
                        'class' => StoreGroup::class, // your modal class
                        'title' => '店舗グループマスタ', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                44 => [
                    'name' => 'store_group[1]',
                    'validation' => 'bail|nullable|string|row_distinct:store_group|exists:store_group,group_name,del_flag,0',
                    'jp_name' => '店舗グループ名2',
                    'extra_sheet_from_modal' => [
                        'class' => StoreGroup::class, // your modal class
                        'title' => '店舗グループマスタ', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                45 => [
                    'name' => 'store_group[2]',
                    'validation' => 'bail|nullable|string|row_distinct:store_group|exists:store_group,group_name,del_flag,0',
                    'jp_name' => '店舗グループ名3',
                    'extra_sheet_from_modal' => [
                        'class' => StoreGroup::class, // your modal class
                        'title' => '店舗グループマスタ', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],

                46 => [
                    'name' => 'dept[0]',
                    'validation' => 'bail|required|string|row_distinct:dept|exists:dept,dept_name,del_flag,0',
                    'jp_name' => '部門1',
                    'extra_sheet_from_modal' => [
                        'class' => Dept::class, // your modal class
                        'title' => '部門マスター', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                47 => [
                    'name' => 'dept[1]',
                    'validation' => 'bail|nullable|string|row_distinct:dept|exists:dept,dept_name,del_flag,0',
                    'jp_name' => '部門2',
                    'extra_sheet_from_modal' => [
                        'class' => Dept::class, // your modal class
                        'title' => '部門マスター', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                48 => [
                    'name' => 'dept[2]',
                    'validation' => 'bail|nullable|string|row_distinct:dept|exists:dept,dept_name,del_flag,0',
                    'jp_name' => '部門3',
                    'extra_sheet_from_modal' => [
                        'class' => Dept::class, // your modal class
                        'title' => '部門マスター', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                49 => [
                    'name' => 'dept[3]',
                    'validation' => 'bail|nullable|string|row_distinct:dept|exists:dept,dept_name,del_flag,0',
                    'jp_name' => '部門4',
                    'extra_sheet_from_modal' => [
                        'class' => Dept::class, // your modal class
                        'title' => '部門マスター', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                50 => [
                    'name' => 'dept[4]',
                    'validation' => 'bail|nullable|string|row_distinct:dept|exists:dept,dept_name,del_flag,0',
                    'jp_name' => '部門5',
                    'extra_sheet_from_modal' => [
                        'class' => Dept::class, // your modal class
                        'title' => '部門マスター', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                51 => [
                    'name' => 'dept[5]',
                    'validation' => 'bail|nullable|string|row_distinct:dept|exists:dept,dept_name,del_flag,0',
                    'jp_name' => '部門6',
                    'extra_sheet_from_modal' => [
                        'class' => Dept::class, // your modal class
                        'title' => '部門マスター', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                52 => [
                    'name' => 'dept[6]',
                    'validation' => 'bail|nullable|string|row_distinct:dept|exists:dept,dept_name,del_flag,0',
                    'jp_name' => '部門7',
                    'extra_sheet_from_modal' => [
                        'class' => Dept::class, // your modal class
                        'title' => '部門マスター', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                53 => [
                    'name' => 'dept[7]',
                    'validation' => 'bail|nullable|string|row_distinct:dept|exists:dept,dept_name,del_flag,0',
                    'jp_name' => '部門8',
                    'extra_sheet_from_modal' => [
                        'class' => Dept::class, // your modal class
                        'title' => '部門マスター', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                54 => [
                    'name' => 'dept[8]',
                    'validation' => 'bail|nullable|string|row_distinct:dept|exists:dept,dept_name,del_flag,0',
                    'jp_name' => '部門9',
                    'extra_sheet_from_modal' => [
                        'class' => Dept::class, // your modal class
                        'title' => '部門マスター', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                55 => [
                    'name' => 'dept[9]',
                    'validation' => 'bail|nullable|string|row_distinct:dept|exists:dept,dept_name,del_flag,0',
                    'jp_name' => '部門10',
                    'extra_sheet_from_modal' => [
                        'class' => Dept::class, // your modal class
                        'title' => '部門マスター', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                56 => [
                    'name' => 'dept[10]',
                    'validation' => 'bail|nullable|string|row_distinct:dept|exists:dept,dept_name,del_flag,0',
                    'jp_name' => '部門11',
                    'extra_sheet_from_modal' => [
                        'class' => Dept::class,
                        'title' => '部門マスター',
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                57 => [
                    'name' => 'dept[11]',
                    'validation' => 'bail|nullable|string|row_distinct:dept|exists:dept,dept_name,del_flag,0',
                    'jp_name' => '部門12',
                    'extra_sheet_from_modal' => [
                        'class' => Dept::class,
                        'title' => '部門マスター',
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                58 => [
                    'name' => 'dept[12]',
                    'validation' => 'bail|nullable|string|row_distinct:dept|exists:dept,dept_name,del_flag,0',
                    'jp_name' => '部門13',
                    'extra_sheet_from_modal' => [
                        'class' => Dept::class,
                        'title' => '部門マスター',
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                59 => [
                    'name' => 'dept[13]',
                    'validation' => 'bail|nullable|string|row_distinct:dept|exists:dept,dept_name,del_flag,0',
                    'jp_name' => '部門14',
                    'extra_sheet_from_modal' => [
                        'class' => Dept::class,
                        'title' => '部門マスター',
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                60 => [
                    'name' => 'dept[14]',
                    'validation' => 'bail|nullable|string|row_distinct:dept|exists:dept,dept_name,del_flag,0',
                    'jp_name' => '部門15',
                    'extra_sheet_from_modal' => [
                        'class' => Dept::class,
                        'title' => '部門マスター',
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                61 => [
                    'name' => 'dept[15]',
                    'validation' => 'bail|nullable|string|row_distinct:dept|exists:dept,dept_name,del_flag,0',
                    'jp_name' => '部門16',
                    'extra_sheet_from_modal' => [
                        'class' => Dept::class,
                        'title' => '部門マスター',
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                62 => [
                    'name' => 'dept[16]',
                    'validation' => 'bail|nullable|string|row_distinct:dept|exists:dept,dept_name,del_flag,0',
                    'jp_name' => '部門17',
                    'extra_sheet_from_modal' => [
                        'class' => Dept::class,
                        'title' => '部門マスター',
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                63 => [
                    'name' => 'dept[17]',
                    'validation' => 'bail|nullable|string|row_distinct:dept|exists:dept,dept_name,del_flag,0',
                    'jp_name' => '部門18',
                    'extra_sheet_from_modal' => [
                        'class' => Dept::class,
                        'title' => '部門マスター',
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                64 => [
                    'name' => 'dept[18]',
                    'validation' => 'bail|nullable|string|row_distinct:dept|exists:dept,dept_name,del_flag,0',
                    'jp_name' => '部門19',
                    'extra_sheet_from_modal' => [
                        'class' => Dept::class,
                        'title' => '部門マスター',
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                65 => [
                    'name' => 'dept[19]',
                    'validation' => 'bail|nullable|string|row_distinct:dept|exists:dept,dept_name,del_flag,0',
                    'jp_name' => '部門20',
                    'extra_sheet_from_modal' => [
                        'class' => Dept::class, // your modal class
                        'title' => '部門マスター', // new sheet name
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                66 => [
                    'name' => 'dl_file',
                    'validation' => 'nullable|string|ends_with:'.
                      '.pdf,.PDF,.zip,.ZIP,.txt,.TXT,.csv,.CSV,.tsv,.TSV,'.
                      '.gif,.GIF,.jpg,.JPG,.jpeg,.JPEG,.png,.PNG,'.
                      '.xlsx,.XLSX,.xlsm,.XLSM,.xls,.XLS,'.
                      '.doc,.DOC,.docx,.DOCX,.ppt,.PPT,.pptx,.PPTX',
                    'jp_name' => 'ダウンロードファイル',
                ],

                67 => ['name' => 'note', 'validation' => 'nullable|string', 'jp_name' => '備考'],
                68 => [
                    'name' => 'billing_closing_day',
                    'validation' => 'nullable|integer|min:1|max:99',
                    'jp_name' => '締日',
                ],
                69 => [
                    'name' => 'billing_rule_month_offset',
                    'validation' => 'nullable|integer|in:0,1',
                    'jp_name' => '請求月(0=当月,1=翌月)',
                ],
                70 => [
                    'name' => 'billing_rule_day',
                    'validation' => 'nullable|integer|min:1|max:99',
                    'jp_name' => '請求日(1-31,99=月末)',
                ],
                71 => [
                    'name' => 'rental_lead_time',
                    'validation' => 'nullable|string|json_exists:lead_time_rules,name',
                    'jp_name' => 'レンタル商品のリードタイム',
                    'json_path' => 'settings/rental_settings',
                    'disk' => 'tenant',
                ],
                72 => [
                    'name' => 'supplier_store_group[0]',
                    'validation' => 'bail|nullable|string|row_distinct:supplier_store_group|exists:supplier_store_group,group_name,del_flag,0',
                    'jp_name' => '納品先店舗グループ1',
                    'extra_sheet_from_modal' => [
                        'class' => SupplierStoreGroup::class,
                        'title' => '納品先店舗グループマスタ',
                        'header_row' => 1,
                        'show_db_hints' => true,
                    ],
                ],
                73 => [
                    'name' => 'supplier_store_group[1]',
                    'validation' => 'bail|nullable|string|row_distinct:supplier_store_group|exists:supplier_store_group,group_name,del_flag,0',
                    'jp_name' => '納品先店舗グループ2',
                ],
                74 => [
                    'name' => 'supplier_store_group[2]',
                    'validation' => 'bail|nullable|string|row_distinct:supplier_store_group|exists:supplier_store_group,group_name,del_flag,0',
                    'jp_name' => '納品先店舗グループ3',
                ],
                75 => [
                    'name' => 'supplier_store_group[3]',
                    'validation' => 'bail|nullable|string|row_distinct:supplier_store_group|exists:supplier_store_group,group_name,del_flag,0',
                    'jp_name' => '納品先店舗グループ4',
                ],
                76 => [
                    'name' => 'supplier_store_group[4]',
                    'validation' => 'bail|nullable|string|row_distinct:supplier_store_group|exists:supplier_store_group,group_name,del_flag,0',
                    'jp_name' => '納品先店舗グループ5',
                ],
                77 => [
                    'name' => 'supplier_store_group[5]',
                    'validation' => 'bail|nullable|string|row_distinct:supplier_store_group|exists:supplier_store_group,group_name,del_flag,0',
                    'jp_name' => '納品先店舗グループ6',
                ],
                78 => [
                    'name' => 'supplier_store_group[6]',
                    'validation' => 'bail|nullable|string|row_distinct:supplier_store_group|exists:supplier_store_group,group_name,del_flag,0',
                    'jp_name' => '納品先店舗グループ7',
                ],
                79 => [
                    'name' => 'supplier_store_group[7]',
                    'validation' => 'bail|nullable|string|row_distinct:supplier_store_group|exists:supplier_store_group,group_name,del_flag,0',
                    'jp_name' => '納品先店舗グループ8',
                ],
                80 => [
                    'name' => 'supplier_store_group[8]',
                    'validation' => 'bail|nullable|string|row_distinct:supplier_store_group|exists:supplier_store_group,group_name,del_flag,0',
                    'jp_name' => '納品先店舗グループ9',
                ],
                81 => [
                    'name' => 'supplier_store_group[9]',
                    'validation' => 'bail|nullable|string|row_distinct:supplier_store_group|exists:supplier_store_group,group_name,del_flag,0',
                    'jp_name' => '納品先店舗グループ10',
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
        $tenantSettingPath = current_tenant().'/settings/product';

        $jsonPatterns = $instance->getJson('product_import_patterns.json', $tenantSettingPath, DISK::SETTING->value) ?? [];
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

    // Be Sure to Add a New Items Downwards
    // Don't Rearrange the Index.
    public static function allTableList(): array
    {
        $list = [
            ['id' => 0, 'label' => __('lang.table_product_id'), 'field' => 'product_id'],
            ['label' => __('lang.table_product_name'), 'field' => 'product_name'],
            ['label' => __('lang.table_product_cd'), 'field' => 'product_cd'],
            [
                'label' => __('lang.table_unit_price'),
                'field' => 'default_price',
                'type' => 'currency',
            ],
            ['label' => __('lang.table_size'), 'field' => 'size'],
            ['label' => __('lang.table_material'), 'field' => 'material'],
            ['label' => __('lang.table_lots'), 'field' => 'lots'],
            ['label' => __('lang.table_shipping_days'), 'field' => 'shipping_days'],
            // ['label' => __('lang.table_chirashi_id'), 'field' => 'chirashi_id'],
            // ['label' => __('lang.table_chirashi_thumbnail'), 'field' => 'chirashi_thumbnail', 'type' => 'image', 'empty' => 'なし'],
            ['label' => __('lang.table_inventory'), 'field' => 'inventory', 'empty' => '未設定'],
            ['label' => __('lang.table_safety_inventory'), 'field' => 'safety_inventory'],
            ['label' => __('lang.table_status_id'), 'field' => 'product_status_product_status_id'],
            ['label' => __('lang.table_supplier_id'), 'field' => 'supplier_supplier_id'],
            ['label' => __('lang.table_supplier_name_direct'), 'field' => 'supplier.supplier_name', 'empty' => '未設定'],
            ['label' => __('lang.table_product_status'), 'field' => 'status.product_status', 'empty' => '未設定'],

            ['label' => __('lang.table_del_flag'), 'field' => 'del_flag', 'type' => 'bool'],
            ['label' => __('lang.table_product_description'), 'field' => 'description'],
            ['label' => __('lang.table_created_at'), 'field' => 'created_at', 'type' => 'datetime'],
            ['label' => __('lang.table_updated_at'), 'field' => 'updated_at', 'type' => 'datetime'],
            ['label' => __('lang.table_product_note'), 'field' => 'note', 'empty' => '未設定'],

            [
                'label' => __('lang.table_category_l1'),
                'field' => 'product_categories',
                'type' => 'list',
                'textKey' => 'category1.category_name',
                'empty' => '未分類',
            ],
            [
                'label' => __('lang.table_price_type_l1'),
                'field' => 'product_categories',
                'type' => 'list',
                'textKey' => 'category1.category_type',
                'enum' => 'categoryTypes',
                'empty' => '未分類',
            ],

            [
                'label' => __('lang.table_price'),
                'field' => 'prices',
                'type' => 'list',
                'textKey' => 'price',
                'split_list_into' => 1,
                'split_header_fmt' => '{label} #{n}',
                'empty' => '未分類',
            ],
            [
                'label' => __('lang.table_max_day'),
                'field' => 'prices',
                'type' => 'list',
                'textKey' => 'max_day',
                'split_list_into' => 1,
                'split_header_fmt' => '{label} #{n}',
                'empty' => '未分類',
            ],
            [
                'label' => __('lang.table_target_store_group'),
                'field' => 'product_categories.store_groups',
                'type' => 'list',
                'textKey' => 'store_group.group_name',
                'empty' => '未設定',
                'split_list_into' => 1,
                'split_header_fmt' => '{label} #{n}',
            ],
            // [
            //     'label' => __('lang.table_main_image_filename'),
            //     'field' => 'images',
            //     'type' => 'latest',
            //     'sortKey' => 'display_order',
            //     'textKey' => 'image.image_filename',
            //     'empty' => 'なし',
            // ],
            [
                'label' => __('lang.table_file_list_filename'),
                'field' => 'images',
                'type' => 'list',
                'textKey' => 'image.image_filename',
                'empty' => 'なし',
                'split_list_into' => 1,
                'split_header_fmt' => '{label} #{n}',
            ],
            [
                'label' => __('lang.table_image_list'),
                'field' => 'images',
                'type' => 'image-list',
                'srcKey' => 'image.thumbnail_path',
                'empty' => 'なし',
            ],
            [
                'label' => __('lang.table_supplier_store_group'),
                'field' => 'supplier_store_groups',
                'type' => 'list',
                'textKey' => 'group_name',
                'empty' => '未設定',
                'split_list_into' => 1,
                'split_header_fmt' => '{label} #{n}',
            ],
            // [
            //     'label' => __('lang.table_main_image'),
            //     'field' => 'images',
            //     'type' => 'image-latest',
            //     'srcKey' => 'image.thumbnail_path',
            //     'empty' => 'なし',
            // ],
            // [
            //     'label' => __('lang.table_3rd_image'),
            //     'field' => 'images',
            //     'type' => 'image-at',
            //     'srcKey' => 'image.thumbnail_path',
            //     'index' => 2,
            //     'empty' => 'なし',
            // ],
            [
                'label' => __('lang.table_paper_list_name'),
                'field' => 'papers',
                'type' => 'list',
                'textKey' => 'paper.paper_name',
                'empty' => 'なし',
                'split_list_into' => 10,
                'split_header_fmt' => '{label} #{n}',
            ],
            [
                'label' => __('lang.table_dept_list'),
                'field' => 'depts',
                'type' => 'list',
                'textKey' => 'dept.dept_name',
                'uniqueKey' => 'dept.dept_id',
                'empty' => '未設定',
                'split_list_into' => 1,
                'split_header_fmt' => '{label} #{n}',
            ],

            ['label' => __('lang.table_linked_order_count'), 'field' => 'orders', 'type' => 'count', 'empty' => '0'],
            [
                'label' => __('lang.table_linked_order_no'),
                'field' => 'orders',
                'type' => 'list',
                'textKey' => 'order.order_no',
                'empty' => 'なし',
                'split_list_into' => 1,
                'split_header_fmt' => '{label} #{n}',
            ],
            [
                'label' => __('lang.table_linked_order_datetime'),
                'field' => 'orders',
                'type' => 'list',
                'textKey' => 'order.created_at',
                'empty' => 'なし',
                'split_list_into' => 1,
                'split_header_fmt' => '{label} #{n}',
                'dedupe' => false,
            ],
            ['label' => __('lang.table_billing_closing_day_direct'), 'field' => 'billing_closing_day', 'empty' => '未設定'],
            [
                'label' => __('lang.table_billing_setting'),
                'field' => 'effective_billing_rule_label',
                'empty' => '未設定',
            ],
            [
                'label' => __('lang.table_rental_lead_time'),
                'field' => 'rental_lead_time',
                'empty' => '未設定',
            ],
        ];

        for ($i = 1; $i <= ProductTenantDefine::total_items; $i++) {
            $list[] = [
                'label' => __('lang.table_product_tenant_define')."（item_{$i}）",
                'field' => "tenant_define.item_{$i}",
                'empty' => '未設定',
            ];
        }

        return $list;
    }

    /**
     * Get the tenant-defined custom fields for the product.
     *
     * @return HasOne
     */
    public function tenantDefine()
    {
        return $this->hasOne(ProductTenantDefine::class, 'product_product_id', 'product_id');
    }

    /**
     * Get the orders associated with this product.
     *
     * @return HasMany
     */
    public function orders()
    {
        return $this->hasMany(
            OrderHasProduct::class,
            'product_product_id', // FK on order_has_product
            'product_id', // local key on product
        );
    }

    /**
     * Get the price reservations for this product.
     *
     * @return HasMany
     */
    public function reservations()
    {
        return $this->hasMany(ProductPriceReservation::class, 'product_id', 'product_id');
    }

    /**
     * Get the price history for this product.
     *
     * @return HasMany
     */
    public function priceHistories()
    {
        return $this->hasMany(ProductPriceHistory::class, 'product_id', 'product_id');
    }

    /**
     * Get the active product categories assigned to this product.
     *
     * @return BelongsTo
     */
    public function product_categories()
    {
        return $this->belongsTo(ProductCategory::class, 'product_id', 'product_product_id')->where(
            'del_flag',
            ProductCategory::STATUS_ACTIVE,
        );
    }

    /**
     * Get the price reservations for the product.
     *
     * @return HasMany
     */
    public function price_reservations()
    {
        return $this->hasMany(ProductPriceReservation::class, 'product_id', 'product_id');
    }

    /**
     * Get the price history for the product.
     *
     * @return HasMany
     */
    public function price_history()
    {
        return $this->hasMany(ProductPriceHistory::class, 'product_id', 'product_id');
    }

    /**
     * Get the active images associated with the product.
     */
    public function images()
    {
        return $this->hasMany(ProductImage::class, 'product_product_id', 'product_id')->where(
            'del_flag',
            ProductImage::STATUS_ACTIVE,
        )->orderBy('display_order', 'asc');
    }

    public function cart()
    {
        return $this->hasOne(Cart::class, 'product_product_id', 'product_id');
    }

    /**
     * Get the papers associated with this product.
     *
     * @return HasMany
     */
    public function papers()
    {
        return $this->hasMany(ProductPaper::class, 'product_product_id', 'product_id');
    }

    /**
     * Get the supplier that provides this product.
     *
     * @return BelongsTo
     */
    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_supplier_id', 'supplier_id');
    }

    /**
     * Get the inventory records linked to this product.
     *
     * @return HasMany
     */
    public function log_inventory()
    {
        return $this->hasMany(Inventory::class, 'product_product_id', 'product_id')->where(
            'del_flag',
            ProductImage::STATUS_ACTIVE,
        );
    }

    /**
     * Get the current product status.
     *
     * @return BelongsTo
     */
    public function status()
    {
        return $this->belongsTo(ProductStatus::class, 'product_status_product_status_id', 'product_status_id')->where(
            'del_flag',
            ProductStatus::STATUS_ACTIVE,
        );
    }

    /**
     * Get the supplier store groups associated with the product.
     *
     * @return BelongsToMany
     */
    public function supplierStoreGroups()
    {
        return $this->belongsToMany(
            SupplierStoreGroup::class,
            'supplier_store_group_has_product',
            'product_id',
            'supplier_store_group_id'
        )->wherePivot('del_flag', 0)->withTimestamps();
    }

    /**
     * Dept relationships via pivot.
     *
     * @return HasMany
     */
    public function depts()
    {
        return $this->hasMany(ProductHasDept::class, 'product_id', 'product_id');
    }

    /**
     * Size relationships via pivot.
     *
     * @return HasMany
     */
    public function sizes()
    {
        return $this->hasMany(ProductHasSize::class, 'product_product_id', 'product_id')
            ->where('del_flag', ProductHasSize::STATUS_ACTIVE);
    }

    public function prices()
    {
        return $this->hasMany(
            ProductPrice::class,
            'product_product_id', // foreign key on product_has_prices
            'product_id', // local key on products
        )
            ->where('del_flag', ProductPrice::STATUS_ACTIVE)
            ->orderBy('sort_order')
            ->orderBy('max_day')
            ->orderBy('product_price_id');
    }

    /**
     * 店舗グループで許可された料金種別を取得.
     * 未設定時は全タイプ許可（後方互換）。
     */
    public function getAllowedPriceTypes(?string $storeGroup): array
    {
        // Allowed types include tier(日額月額併用). This is used by StoreGroup/Product pricing_rules.
        $defaults = ['flat', 'monthly', 'daily', 'tier', 'sale'];
        $groupRules = $this->resolvePricingGroupRules($storeGroup, ['allowed_types' => $defaults]);

        $allowedTypes = $groupRules['allowed_types'] ?? $defaults;

        return array_values(array_filter(
            $allowedTypes,
            fn ($type) => in_array($type, $defaults, true)
        ));
    }

    /**
     * 店舗グループの料金種別優先順位を取得.
     */
    public function getPriceTypePriority(?string $storeGroup): array
    {
        // Priority (high -> low): monthly -> daily -> tier(日額月額併用) -> flat -> sale
        $defaults = ['monthly', 'daily', 'tier', 'flat', 'sale'];
        $groupRules = $this->resolvePricingGroupRules($storeGroup, ['priority' => $defaults]);

        $priority = $groupRules['priority'] ?? $defaults;

        return array_values(array_filter(
            $priority,
            fn ($type) => in_array($type, $defaults, true)
        ));
    }

    /**
     * 店舗グループで利用可能な料金を取得.
     */
    public function getAvailablePricesForStoreGroup(?string $storeGroup)
    {
        $allowedTypes = $this->getAllowedPriceTypes($storeGroup);

        return $this->prices()->whereIn('price_type', $allowedTypes)->get();
    }

    /**
     * Resolve pricing rule group with precedence:
     * StoreGroup(store_group_id) -> Product(pricing_rules) -> fallback.
     */
    private function resolvePricingGroupRules(?string $storeGroup, array $fallback): array
    {
        $groupKey = $storeGroup ?? 'default';

        $storeGroupRules = null;
        if ($groupKey !== 'default') {
            // Prefer exact StoreGroup by ID (new behavior). Also accept group_name as fallback.
            $q = StoreGroup::query()->where('del_flag', StoreGroup::STATUS_ACTIVE);
            if (ctype_digit((string) $groupKey)) {
                $q->where('store_group_id', (int) $groupKey);
            } else {
                $q->where('group_name', (string) $groupKey);
            }
            $storeGroupRules = $q->orderByDesc('store_group_id')->value('pricing_rules');
        }

        if (is_string($storeGroupRules)) {
            $decoded = json_decode($storeGroupRules, true);
            $storeGroupRules = is_array($decoded) ? $decoded : null;
        }

        if (is_array($storeGroupRules)) {
            return $storeGroupRules['store_groups'][$groupKey]
                ?? $storeGroupRules['store_groups']['default']
                ?? $fallback;
        }

        $productRules = $this->pricing_rules ?? [];

        return $productRules['store_groups'][$groupKey]
            ?? $productRules['store_groups']['default']
            ?? $fallback;
    }

    // Product.php
    // Product.php
    public function expense_orders()
    {
        return $this->hasMany(
            ExpenseHasProduct::class,
            'product_product_id', // FK on expense_has_product
            'product_id', // PK on product
        );
    }

    public function getDefaultPriceAttribute()
    {
        $row = $this->prices->firstWhere('price_type', ProductPrice::TYPE_SALE);

        return $row ? (float) $row->price : null;
    }

    public function getDefaultPriceMaxDayAttribute()
    {
        $row = $this->prices->firstWhere('price_type', ProductPrice::TYPE_SALE);
        if (! $row || $row->max_day === null || $row->max_day === '') {
            return null;
        }

        return (int) $row->max_day;
    }

    public function getSizeAttribute()
    {
        // Return all size string values from the sizes relationship as a comma separated string
        return $this->sizes->pluck('size')->implode(',');
    }

    // public function paper()
    // {
    //   return $this->belongsTo(Paper::class, 'paper_paper_id', 'paper_id')->where('del_flag', Paper::STATUS_ACTIVE);
    // }
    /**
     * Scope: Filter to active (non-deleted) products.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeActive($query)
    {
        return $query->where('del_flag', self::STATUS_ACTIVE);
    }

    /**
     * Scope: Filter products with low inventory.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeLowInventory($query)
    {
        return $query->whereColumn('inventory', '<', 'safety_inventory');
    }

    // Put this anywhere inside the Product class (e.g., under the accessors)
    protected function dynamicPriceFields(): array
    {
        $out = [];
        // $this->prices is eager-loaded: sort_order, then max_day (see prices()).
        foreach ($this->prices as $row) {
            if ($row->del_flag) {
                continue;
            } // just in case
            $key = $row->max_day.'_price';
            // last one wins if duplicates slipped through, but your validators prevent that
            $out[$key] = (float) $row->price;
        }

        return $out;
    }

    public function toArray()
    {
        // Base attributes + your existing $appends (default_price, default_price_max_day)
        $array = parent::toArray();

        // Inject {max_day}_price fields
        return array_merge($array, $this->dynamicPriceFields());
    }

    /**
     * Expose tenant default tax info on the product.
     * Always returns an array (empty if not set) so the frontend can rely on shape.
     */
    public function getTaxPercentageAttribute(): int
    {
        try {
            $tax = TenantContext::get(TenantContextKey::DEFAULT_TAX->value);
            $tax = $tax['tax_percentage'] ?? 10;
        } catch (Throwable $e) {
            $tax = null;
        }
        // Normalize a few common cases without being opinionated about your schema
        if (is_string($tax) || is_numeric($tax)) {
            return $tax;
        }

        return 10; // consistent, frontend-friendly
    }

    // 2) helpers & accessors (put anywhere inside the class)

    private function normalizeStatusKeys(): array
    {
        // status is optional; null-safe
        $type = $this->status?->type ?? null;

        // If it's an associative array of booleans: {PUBLIC: true, ...}
        if (is_array($type) && ! array_is_list($type)) {
            // return keys which are true
            return array_keys(array_filter($type, static fn ($v) => (bool) $v));
        }

        // If it's already a list of keys: ["PUBLIC", "ORDERABLE", ...]
        if (is_array($type) && array_is_list($type)) {
            return array_values(array_filter($type, static fn ($k) => is_string($k)));
        }

        // If it's a string like "PUBLIC"
        if (is_string($type) && $type !== '') {
            return [$type];
        }

        // Fallback: nothing active
        return [];
    }

    private function hasFlag(string $flag): bool
    {
        $keys = $this->normalizeStatusKeys();

        // For object-of-booleans case we already reduced to keys with true.
        // For list case, it's direct membership.
        return in_array($flag, $keys, true);
    }

    public function getIsPublicAttribute(): bool
    {
        return $this->hasFlag(ProductStatusType::PUBLIC->name);
    }

    public function getCanOrderAttribute(): bool
    {
        // ORDERABLE true and NOT explicitly blocked by a "NOT_ORDERABLE" style key
        // (keeps working if you ever add a negative)
        if ($this->hasFlag(ProductStatusType::NOT_ORDERABLE->name)) {
            return false;
        }

        return $this->hasFlag(ProductStatusType::ORDERABLE->name);
    }

    public function getCanDlAttribute(): bool
    {
        // DOWNLOADABLE true unless there's an explicit NOT_DOWNLOADABLE
        if ($this->hasFlag(ProductStatusType::NOT_DOWNLOADABLE->name)) {
            return false;
        }

        return $this->hasFlag(ProductStatusType::DOWNLOADABLE->name);
    }

    public function getEffectiveBillingClosingDayAttribute(): ?int
    {
        // product overrides supplier
        $v = $this->billing_closing_day;
        if (! empty($v)) {
            return (int) $v;
        }

        // supplier fallback (supplier relation may not be loaded)
        if ($this->supplier?->billing_closing_day) {
            return (int) $this->supplier->billing_closing_day;
        }

        // fallback to tenant context
        $defaultCutOff = TenantContext::get(TenantContextKey::DASHBOARD_CUT_OFF_DAY->value);

        return is_numeric($defaultCutOff) ? (int) $defaultCutOff : null;
    }

    public function getEffectiveBillingRuleAttribute(): ?array
    {
        // product overrides supplier
        if (! empty($this->billing_rule) && is_array($this->billing_rule)) {
            return $this->billing_rule;
        }
        if (! empty($this->supplier?->billing_rule) && is_array($this->supplier->billing_rule)) {
            return $this->supplier->billing_rule;
        }

        // fallback to system default
        return ['month_offset' => 0, 'day' => 1];
    }

    public function getEffectiveBillingRuleLabelAttribute(): ?string
    {
        $rule = $this->effective_billing_rule;
        if (! $rule) {
            return null;
        }

        $off = (int) ($rule['month_offset'] ?? 0);
        $day = $rule['day'] ?? null;

        $offLabel = $off === 1 ? __('lang.next_month') : __('lang.current_month');
        $dayLabel = ($day === null || $day === '' || $day === 0)
            ? __('lang.not_set')
            : ($day == 99 ? __('lang.month_end') : "{$day}日");

        return "{$offLabel} {$dayLabel} ".__('lang.acct_suffix');
    }

    protected static ?array $_rentalSettings = null;

    /**
     * Get cached rental settings for the current tenant.
     * Optimized with a static variable to only hit the cache manager once per request.
     */
    protected function getRentalSettings(): array
    {
        if (static::$_rentalSettings === null) {
            $tenant = current_tenant() ?? 'global';
            $directory = "{$tenant}/settings/order";
            static::$_rentalSettings = $this->getJsonCachedData('rental_settings.json', $directory, DISK::SETTING->value) ?? [];
        }

        return static::$_rentalSettings;
    }

    /**
     * Get the specific rental lead time rule object matching the product's rental_lead_time name.
     */
    public function getRentalRuleAttribute(): ?array
    {
        // Performance: skip search if no lead time name is set
        if (empty($this->rental_lead_time)) {
            return null;
        }

        $rules = $this->getRentalSettings()['lead_time_rules'] ?? [];
        foreach ($rules as $rule) {
            $name = is_array($rule) ? ($rule['name'] ?? null) : ($rule->name ?? null);
            if ($name === $this->rental_lead_time) {
                return (array) $rule;
            }
        }

        return null;
    }

    /**
     * Delegate item_1..item_100 to tenantDefine relation
     */
    public function getAttribute($key)
    {
        if (preg_match('/^item_([1-9][0-9]?|100)$/', $key)) {
            return $this->tenantDefine ? $this->tenantDefine->$key : null;
        }

        return parent::getAttribute($key);
    }

    /**
     * Delegate item_1..item_100 to tenantDefine relation
     */
    public function setAttribute($key, $value)
    {
        if (preg_match('/^item_([1-9][0-9]?|100)$/', $key)) {
            if (! $this->tenantDefine) {
                $this->setRelation('tenantDefine', $this->tenantDefine()->make());
            }
            $this->tenantDefine->$key = $value;

            return $this;
        }

        return parent::setAttribute($key, $value);
    }
}
