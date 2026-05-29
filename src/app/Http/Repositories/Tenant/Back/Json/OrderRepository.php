<?php

namespace App\Http\Repositories\Tenant\Back\Json;

use App\Enums\DISK;
use App\Enums\Permission;
use App\Enums\Tenant;
use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\OrderInput;
use App\Http\Services\Tenant\Back\Json\DeptService;
use App\Http\Services\Tenant\Back\Json\ProductMainCategoryService;
use App\Http\Services\Tenant\Back\Json\TaxService;
use App\Http\Traits\CalculatesTaxTrait;
use App\Http\Traits\DBTraits;
use App\Http\Traits\DeliveryCalculationTrait;
use App\Http\Traits\PatternTraits;
use App\Http\Traits\TracksActivityTrait;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\Cart;
use App\Models\Tenant\Back\CartTenantDefine;
use App\Models\Tenant\Back\Category;
use App\Models\Tenant\Back\DeliveryTime;
use App\Models\Tenant\Back\DownloadCart;
use App\Models\Tenant\Back\ExpenseHasInvoice;
use App\Models\Tenant\Back\ExpenseHasPostingArea;
use App\Models\Tenant\Back\ExpenseHasProduct;
use App\Models\Tenant\Back\ExpenseHasProductCustomizedDefine;
use App\Models\Tenant\Back\ExpenseHasProductDefined;
use App\Models\Tenant\Back\ExpenseHasProductHasDept;
use App\Models\Tenant\Back\ExpenseHasStatus;
use App\Models\Tenant\Back\ExpenseHasStore;
use App\Models\Tenant\Back\ExpensesOrder;
use App\Models\Tenant\Back\ExpensesOrderCategory;
use App\Models\Tenant\Back\ExpensesOrderTenantDefine;
use App\Models\Tenant\Back\ExpenseSupplier;
use App\Models\Tenant\Back\Invoice;
use App\Models\Tenant\Back\Order;
use App\Models\Tenant\Back\OrderApproveHistory;
use App\Models\Tenant\Back\OrderHasApprove;
use App\Models\Tenant\Back\OrderHasInvoice;
use App\Models\Tenant\Back\OrderHasProduct;
use App\Models\Tenant\Back\OrderHasStatus;
use App\Models\Tenant\Back\OrderLog;
use App\Models\Tenant\Back\OrderProductCustomizedDefine;
use App\Models\Tenant\Back\OrderProductDefine;
use App\Models\Tenant\Back\OrderTenantDefine;
use App\Models\Tenant\Back\Product;
use App\Models\Tenant\Back\ProductCategory;
use App\Models\Tenant\Back\ProductTenantDefine;
use App\Models\Tenant\Back\Status;
use App\Models\Tenant\Back\Store;
use App\Models\Tenant\Back\StoreHasUser;
use App\Models\Tenant\Back\StoreTenantDefine;
use App\Models\Tenant\Back\Supplier;
use App\Models\Tenant\Back\SupplierStoreGroupHasProduct;
use App\Models\Tenant\Back\SupplierStoreGroupHasStore;
use App\Models\Tenant\Back\Tax;
use App\Models\Tenant\Back\User;
use App\Models\Tenant\Back\UserHasStoreApprovals;
use App\Models\Tenant\Back\Workflow;
use App\Models\Tenant\Back\WorkflowStep;
use App\Support\CartCache;
use App\Support\ExpenseCategoryCache;
use App\Support\PerformanceProfiler;
use App\Support\ProductDeliveryDestinationStoreGroupGate;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class OrderRepository
{
    use CalculatesTaxTrait;
    use DBTraits;
    use DeliveryCalculationTrait;
    use PatternTraits;
    use TracksActivityTrait;
    use UtalityTraits;

    private $taxService;

    private ProductMainCategoryService $productMainCategoryService;

    private DeptService $deptService;

    /**
     * Get Tax model from tax_id or default_tax from TenantContext
     *
     * @param  int|null  $taxId  Tax ID (0 or null means use default)
     * @return Tax|array Tax model or tax array from default_tax setting
     */
    private function getTaxModel(?int $taxId = null)
    {
        // If tax_id is provided and not 0, try to get from database (cached for approve_reject / repeated use)
        if (! empty($taxId) && (int) $taxId !== 0) {
            $cacheKey = 'order_tax_model:'.current_tenant().':'.(int) $taxId;
            $taxModel = Cache::remember($cacheKey, now()->addMinutes(5), function () use ($taxId) {
                return Tax::active()->find((int) $taxId);
            });
            if ($taxModel) {
                return $taxModel;
            }
        }

        // Fallback to default_tax from TenantContext
        $defaultTax = TenantContext::get(TenantContextKey::DEFAULT_TAX->value);
        if (is_array($defaultTax)) {
            // Convert array to Tax model for consistency
            $taxModel = new Tax;
            $taxModel->forceFill($defaultTax);
            $taxModel->exists = true;

            return $taxModel;
        }

        // Ultimate fallback: create default tax
        $taxModel = new Tax;
        $taxModel->tax_id = 0;
        $taxModel->tax_name = 'default';
        $taxModel->tax_percentage = 10;
        $taxModel->tax_type = 'exclusive';
        $taxModel->rounding_mode = 'round';
        $taxModel->rounding_unit = 1;
        $taxModel->apply_scope = 'total';

        return $taxModel;
    }

    /**
     * Constructor
     */
    public function __construct(
        TaxService $taxService,
        ProductMainCategoryService $productMainCategoryService,
        DeptService $deptService
    ) {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->taxService = $taxService;
        $this->productMainCategoryService = $productMainCategoryService;
        $this->deptService = $deptService;
    }

    /**
     * Display a listing of the orders with optional search and pagination.
     *
     * @param OrderInput \$inputs The validated request instance.
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator|Exception
     *
     * @throws Exception
     */
    public function index(OrderInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $supplierIds = (array) $inputs->supplier_ids;
            // Includes only those products from those suppliers inside each order
            // Works even if supplier_ids is empty (returns all orders/products)
            $product_relations = $this->productWithClosure($supplierIds);

            $query = Order::active()->with([
                // 'deliveryTime' => function ($query) {
                //   $query->select(['delivery_time_id', 'delivery_delivery_id', 'delivery_time', 'delivery_time_cost'])->with([
                //     'delivery' => function ($query) {
                //       $query->select(['delivery_id', 'service_name', 'description', 'api', 'param']);
                //     },
                //   ]);
                // },
                'tax' => function ($query) {
                    $query->select(['tax_id', 'tax_name', 'tax_percentage', 'del_flag']);
                },
                // 'expense_category' => function ($query) {
                //   $query->select(['expense_category_id', 'expenses_category_name', 'note']);
                // },
                'order_has_status' => function ($query) {
                    $query
                        ->select(['order_status_id', 'order_order_id', 'del_flag', 'status_status_id', 'created_at', 'updated_at'])
                        ->with([
                            'status' => function ($query) {
                                $query->select(['status_id', 'status', 'status_type']);
                            },
                        ]);
                },
                'order_has_stores' => function ($query) {
                    $query
                        ->select(['order_store_id', 'order_order_id', 'store_store_id', 'address', 'del_flag', 'store_delivery'])
                      // ->where('store_delivery', '=', false)
                        ->with([
                            'store' => function ($query) {
                                $query
                                    ->select([
                                        'store_id',
                                        'city_city_id',
                                        'store_area_store_area_id',
                                        'prefecture_prefecture_id',
                                        'store_cd',
                                        'store_name',
                                        'store_official_name',
                                        'store_hours',
                                        'postal_code',
                                        'address',
                                        'latitude',
                                        'longitude',
                                        'phone_no',
                                        'store_delivery_price',
                                        'store_group_store_group_id',
                                    ])
                                    ->with([
                                        'prefecture' => function ($query) {
                                            $query->select(['prefecture_id', 'prefecture_name']);
                                        },
                                        'city' => function ($query) {
                                            $query->select(['city_id', 'city_name', 'prefecture_prefecture_id'])->with([
                                                'prefecture' => function ($query) {
                                                    $query->select(['prefecture_id', 'prefecture_name']);
                                                },
                                            ]);
                                        },
                                        'storeArea' => function ($query) {
                                            $query->select(['store_area_id', 'store_area_name']);
                                        },
                                        'tenantDefine' => function ($query) {
                                            $query->select([
                                                'store_client_define_id',
                                                'store_store_id',
                                                ...array_map(fn ($i) => "item_$i", range(1, StoreTenantDefine::total_items)),
                                            ]);
                                        },

                                        'posting_areas' => function ($query) {
                                            $query
                                                ->select(['store_store_id', 'store_posting_area_id', 'posting_area_posting_area_id'])
                                                ->with([
                                                    'posting_area' => function ($query) {
                                                        $query
                                                            ->select([
                                                                'posting_area_id',
                                                                'city_city_id',
                                                                'area_name',
                                                                'household_count',
                                                                'latitude',
                                                                'longitude',
                                                                'posting_unit_price',
                                                            ])
                                                            ->with([
                                                                'city' => function ($query) {
                                                                    $query->select(['city_id', 'city_name', 'prefecture_prefecture_id'])->with([
                                                                        'prefecture' => function ($query) {
                                                                            $query->select(['prefecture_id', 'prefecture_name']);
                                                                        },
                                                                    ]);
                                                                },
                                                            ]);
                                                    },
                                                ]);
                                        },
                                    ]);
                            },
                        ]);
                },
                'invoices' => function ($query) {
                    $query
                        ->select([
                            // keys (must keep)
                            'invoice_order_id',
                            'order_order_id',
                            'invoice_invoice_id',

                            // IMPORTANT for per-product matching
                            'product_product_id',

                            // existing
                            'delivery_slip_id',

                            // computed billing columns (whatever you actually added)
                            'billing_date',
                            'billing_target_month',
                            'billing_closing_day',
                            'billing_rule',

                            'accounting_date',
                            'accounting_target_month',
                            'accounting_closing_day',
                            'accounting_rule',

                            // optional if you have them
                            // 'created_at',
                            // 'updated_at',
                            // 'del_flag',
                        ])
                      // optional: only active
                      // ->where('del_flag', \App\Models\Tenant\Back\Order::STATUS_ACTIVE)
                        ->with([
                            'invoice' => function ($query) {
                                $query
                                    ->select([
                                        // must include PK for relation to work
                                        'invoice_id',

                                        'delivery_delivery_id',
                                        'invoice_cd',
                                        'supplier_supplier_id',
                                    ])
                                    ->with([
                                        'delivery' => function ($query) {
                                            $query->select(['delivery_id', 'service_name', 'description', 'api', 'request_key']);
                                        },
                                        'supplier' => function ($query) {
                                            $query->select(['supplier_id', 'supplier_name', 'note']);
                                        },
                                    ]);
                            },
                        ]);
                },
                // 'order_has_stores_delivery' => function ($query) {
                //   $query
                //     ->select(['order_store_id', 'order_order_id', 'store_store_id', 'address', 'del_flag', 'store_delivery'])
                //     ->where('store_delivery', '=', true)
                //     ->with([
                //       'store' => function ($query) {
                //         $query
                //           ->select([
                //             'store_id',
                //             'city_city_id',
                //             'store_area_store_area_id',
                //             'prefecture_prefecture_id',
                //             'store_cd',
                //             'store_name',
                //             'store_official_name',
                //             'store_hours',
                //             'monthly_price',
                //             'postal_code',
                //             'address',
                //             'latitude',
                //             'longitude',
                //             'phone_no',
                //             'store_delivery_price',
                //             'store_group_store_group_id',
                //           ])
                //           ->with([
                //             'prefecture' => function ($query) {
                //               $query->select(['prefecture_id', 'prefecture_name']);
                //             },
                //             'city' => function ($query) {
                //               $query->select(['city_id', 'city_name', 'prefecture_prefecture_id'])->with([
                //                 'prefecture' => function ($query) {
                //                   $query->select(['prefecture_id', 'prefecture_name']);
                //                 },
                //               ]);
                //             },
                //             'storeArea' => function ($query) {
                //               $query->select(['store_area_id', 'store_area_name']);
                //             },
                //             'tenantDefine' => function ($query) {
                //               $query->select([
                //                 'store_client_define_id',
                //                 'store_store_id',
                //                 ...array_map(fn($i) => "item_$i", range(1, StoreTenantDefine::total_items)),
                //               ]);
                //             },

                //             'posting_areas' => function ($query) {
                //               $query
                //                 ->select(['store_store_id', 'store_posting_area_id', 'posting_area_posting_area_id'])
                //                 ->with([
                //                   'posting_area' => function ($query) {
                //                     $query
                //                       ->select([
                //                         'posting_area_id',
                //                         'city_city_id',
                //                         'area_name',
                //                         'household_count',
                //                         'latitude',
                //                         'longitude',
                //                         'posting_unit_price',
                //                       ])
                //                       ->with([
                //                         'city' => function ($query) {
                //                           $query->select(['city_id', 'city_name', 'prefecture_prefecture_id'])->with([
                //                             'prefecture' => function ($query) {
                //                               $query->select(['prefecture_id', 'prefecture_name']);
                //                             },
                //                           ]);
                //                         },
                //                       ]);
                //                   },
                //                 ]);
                //             },
                //           ]);
                //       },
                //     ]);
                // },

                // 'invoices' => function ($query) {
                //   $query->select(['invoice_order_id', 'order_order_id', 'invoice_invoice_id', 'delivery_slip_id'])->with([
                //     'invoice' => function ($query) {
                //       $query->select(['invoice_id', 'delivery_delivery_id', 'invoice_cd'])->with([
                //         'delivery' => function ($query) {
                //           $query->select(['delivery_id', 'service_name', 'description', 'api', 'request_key']);
                //         },
                //       ]);
                //     },
                //   ]);
                // },

                'products' => $product_relations,
                // 'posting_areas' => function ($query) {
                //   $query
                //     ->select(['order_posting_area_id', 'posting_area_posting_area_id', 'order_order_id', 'posting_count'])
                //     ->with([
                //       'posting_area' => function ($query) {
                //         $query->select([
                //           'posting_area_id',
                //           'city_city_id',
                //           'area_name',
                //           'household_count',
                //           'latitude',
                //           'longitude',
                //           'posting_unit_price',
                //         ]);
                //       },
                //     ]);
                // },
                'approval_users' => function ($query) {
                    $query
                        ->select([
                            'order_approve_id',
                            'order_order_id',
                            'store_store_id',
                            'user_id',
                            'status_name',
                            'supplier_supplier_id', // supplier_confirmed
                            'updated_at',
                            'remarks',
                            'workflow_steps_id',
                            'hq_confirmed',
                            'store_manager_confirmed',
                            'delivery_confirm',
                        ])
                        ->with([
                            'workflowStep',
                            'store' => function ($query) {
                                $query->select([
                                    'store_id',
                                    'city_city_id',
                                    'store_area_store_area_id',
                                    'prefecture_prefecture_id',
                                    'store_cd',
                                    'store_name',
                                    'store_official_name',
                                    'store_hours',
                                    'postal_code',
                                    'address',
                                    'latitude',
                                    'longitude',
                                    'phone_no',
                                    'store_delivery_price',
                                    'store_group_store_group_id',
                                ]);
                            },
                            'user' => function ($query) {
                                $query->select(['id', 'login_id', 'tenant_id', 'supplier_supplier_id', 'del_flag']);
                            },
                        ]);
                },
                // 'tenantDefine' => function ($query) {
                //   $query->select([
                //     'order_tenant_define_id',
                //     'order_order_id',
                //     ...array_map(fn($i) => "item_$i", range(1, OrderTenantDefine::total_items)),
                //   ]);
                // },
                'user' => function ($query) {
                    $query->select(['id', 'login_id', 'tenant_id', 'supplier_supplier_id', 'del_flag', 'user_name']);
                },
                'mainCategory.workflow.steps',
                'mainCategory.workflow.productMainCategories',
            ]);
            $query = $this->applyOrderFilters($query, $inputs);
            // Pagination
            $perPage = $inputs->per_page ?? (TenantContext::get(TenantContextKey::SETTINGS->value)['per_page'] ?? 10);
            $suppliers = $query->latest()->paginate($perPage);
            $suppliers->getCollection()->each(function ($order) {
                $order->total_workflow_steps = $order->mainCategory?->workflow?->steps?->count() ?? 0;
            });

            return $suppliers;
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Store a newly created order in storage along with all related models.
     *
     * @param OrderInput \$inputs The validated order request.
     * @return array|Exception Returns the new order ID or an exception on failure.
     *
     * @throws Exception
     */
    public function store(OrderInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        DB::beginTransaction();

        try {
            $cacheKey = current_tenant().'-'.($inputs->submission_token ?? '');

            // ----------------------------
            // Helpers (local, no global fn)
            // ----------------------------
            $num = static fn ($v): float => (float) ($v ?? 0);

            // ----------------------------
            // Order base fields
            // ----------------------------
            $order = new Order;
            $order->order_date = $inputs->order_date;
            $order->title = $inputs->title;
            $order->chirashi_sale_start_date = $inputs->chirashi_sale_start_date ?? null;
            $order->chirashi_sale_end_date = $inputs->chirashi_sale_end_date ?? null;
            $order->remarks = $inputs->remarks ?? '';
            $order->will_do_posting = (bool) ($inputs->will_do_posting ?? false);
            $order->product_main_category_id = $inputs->parent_main_category_id ?? null;

            if ($order->will_do_posting) {
                $order->posting_delivery_start_date = $inputs->posting_delivery_start_date ?? null;
                $order->posting_delivery_end_date = $inputs->posting_delivery_end_date ?? null;
            }

            $order->store_total_unit = $inputs->store_total_unit ?? 0;
            $order->store_delivery_date = $inputs->store_delivery_date ?? null;
            $order->delivery_time_id = $inputs->delivery_time_id ?? null;

            // ----------------------------
            // Tax selection (server truth)
            // ----------------------------
            $order->tax_tax_id = (int) ($inputs->tax_id ?? 0);
            $taxModel = $this->getTaxModel($order->tax_tax_id);

            // Force "exclusive" for order-level totals (prevents inclusive confusion)
            $taxForOrder = $taxModel; // inclusive stays inclusive

            // ----------------------------
            // 1) Build products subtotal on server
            // ----------------------------
            $productsData = is_array($inputs->products_data ?? null) ? $inputs->products_data : [];
            $productIds = [];
            foreach ($productsData as $row) {
                $pid = (int) ($row['product_product_id'] ?? 0);
                if ($pid > 0) {
                    $productIds[] = $pid;
                }
            }
            $productIds = array_values(array_unique($productIds));

            $productsMap = Product::with([
                'supplier',
                'sizes',
                'product_categories.category1',
                'product_categories.category2',
                'product_categories.category3',
                'product_categories.category4',
                'product_categories.category5',
                'supplierStoreGroups.storeAssignments', // Eager load for supplier resolution
            ])
                ->whereIn('product_id', $productIds)
                ->lockForUpdate() // inventory updates happen below
                ->get()
                ->keyBy('product_id');

            $taxNorm = $this->normalizeTax($taxForOrder);

            $invoiceBySupplier = [];
            $invoiceOrdersToCreate = [];
            /** @var array<int, int> product_id => resolved invoice supplier id */
            $resolvedSupplierIdByProductId = [];

            $userHasAssignedStores = false;
            $supplierIdsFromUserDeliveryGroups = [];
            $user = current_user();
            if ($user) {
                $userStoreIds = $user->stores()
                    ->where('del_flag', StoreHasUser::STATUS_ACTIVE)
                    ->pluck('store_store_id')
                    ->map(fn ($id) => (int) $id)
                    ->filter(fn ($id) => $id > 0)
                    ->unique()
                    ->values()
                    ->all();
                $userHasAssignedStores = $userStoreIds !== [];
                if ($userHasAssignedStores) {
                    $supplierIdsFromUserDeliveryGroups = SupplierStoreGroupHasStore::query()
                        ->with('supplierStoreGroup')
                        ->whereIn('store_store_id', $userStoreIds)
                        ->where('del_flag', SupplierStoreGroupHasStore::STATUS_ACTIVE)
                        ->get()
                        ->pluck('supplierStoreGroup.supplier_supplier_id')
                        ->filter(fn ($id) => (int) $id > 0)
                        ->map(fn ($id) => (int) $id)
                        ->unique()
                        ->values()
                        ->all();
                }
            }

            // Build TAX-EXCLUDED base lines
            $lines = [];
            $grandTotal = (float) collect($productsData)->sum(fn ($r) => (float) ($r['subtotal'] ?? 0));
            if ($grandTotal <= 0) {
                $summarySubtotal = is_array($inputs->summary ?? null)
                    ? (float) ($inputs->summary['totalSubtotalSum'] ?? 0)
                    : 0.0;
                $grandTotal = max(
                    $summarySubtotal,
                    (float) ($inputs->total_product_cost ?? 0),
                    (float) ($inputs->estimate_product_cost ?? 0),
                );
            }
            foreach ($productsData as $row) {
                $pid = (int) ($row['product_product_id'] ?? 0);
                if ($pid <= 0) {
                    continue;
                }

                $prod = $productsMap->get($pid);
                if (! $prod) {
                    throw new Exception("Product not found: {$pid}");
                }

                $qty = (int) ($row['quantity'] ?? 1);
                if ($qty <= 0) {
                    $qty = 1;
                }

                $unit = (float) ($prod->default_price ?? 0); // ✅ this is 税抜
                $baseAmount = $unit * $qty;

                $lines[] = [
                    'base' => $baseAmount, // ✅ store as base
                    'category_id' => $row['category_id'] ?? null,
                ];
                $supplierId = $this->resolveInvoiceSupplierIdForOrderStore(
                    $prod,
                    $userHasAssignedStores,
                    $supplierIdsFromUserDeliveryGroups,
                    $userStoreIds ?? [],
                );
                if ($supplierId <= 0) {
                    // choose your rule: throw or skip
                    throw new Exception("Supplier not found for product_id: {$pid}");
                }

                $resolvedSupplierIdByProductId[$pid] = $supplierId;

                // create (or reuse) one Invoice per supplier
                if (! isset($invoiceBySupplier[$supplierId])) {
                    $invoice = new Invoice;
                    $invoice->supplier_supplier_id = $supplierId;

                    // you said you don't need delivery slip yet; delivery can also be null for now
                    // if your DB column is NOT nullable, set a default delivery id instead.
                    $invoice->delivery_delivery_id = $inputs->delivery_id ?? null;

                    $invoice->invoice_cd = Invoice::generateInvoiceCode();
                    $invoice->del_flag = Invoice::STATUS_ACTIVE;
                    $invoice->save();

                    $invoiceBySupplier[$supplierId] = $invoice;
                }

                $invoice = $invoiceBySupplier[$supplierId];

                // attach invoice to order by product
                $invoiceOrdersToCreate[] = [
                    // order_order_id is filled by relation
                    'invoice_invoice_id' => $invoice->invoice_id,
                    'product_product_id' => $pid,

                    // not needed yet
                    'delivery_slip_id' => null,

                    // if your invoice_order table has these columns, keep them null for now
                    'billing_date' => null,
                    'billing_target_month' => null,
                    'billing_closing_day' => null,
                    'billing_rule' => null,
                    'accounting_date' => null,
                    'accounting_target_month' => null,
                    'accounting_closing_day' => null,
                    'accounting_rule' => null,

                    'del_flag' => Order::STATUS_ACTIVE,
                ];
            }
            // Now you have what you expect:
            // ✅ apply_scope=line required by your config
            // $product = $this->calcDisplayTaxFromLines($lines, fn ($it) => (float) ($it['base'] ?? 0), $taxNorm);

            $productTax = (float) collect($productsData)->sum(fn ($r) => (float) ($r['tax'] ?? 0));
            if ($productTax <= 0) {
                $summaryTax = is_array($inputs->summary ?? null)
                    ? (float) ($inputs->summary['totalTaxSum'] ?? 0)
                    : 0.0;
                $productTax = max($summaryTax, (float) ($inputs->total_tax ?? 0));
            }
            // ----------------------------
            // 2) Other actual costs (posting/printing/delivery)
            // ----------------------------
            $order->posting_cost = $num($inputs->posting_cost);
            $order->printing_cost = $num($inputs->printing_cost);
            $order->delivery_cost = $num($inputs->delivery_cost);

            $order->total_product_cost = $grandTotal;
            $order->estimate_product_cost = $grandTotal;
            $order->total_tax = $productTax;

            // total = product subtotal + other costs + product tax
            $order->total_cost =
              $grandTotal + $order->posting_cost + $order->printing_cost + $order->delivery_cost + $productTax;
            $order->total_estimate_cost =
              $grandTotal + $order->posting_cost + $order->printing_cost + $order->delivery_cost + $productTax;
            // Flags
            $order->limit_budget = (bool) ($inputs->limit_budget ?? false);
            $order->over_budget = (bool) ($inputs->over_budget ?? false);

            // Dates / relations
            $order->data_register_end_date = $inputs->data_register_end_date ?? null;
            $order->first_time_approval_date = $inputs->first_time_approval_date ?? null;
            $order->final_approval_date = $inputs->final_approval_date ?? null;
            $order->expense_category_expense_category_id = $inputs->expense_category_id ?? null;

            $order->del_flag = Order::STATUS_ACTIVE;
            $order->save();
            if (! empty($invoiceOrdersToCreate)) {
                // If you ever retry store with same submission_token, you may want to clear old ones
                // but normally store() is fresh, so just createMany is fine.
                $order->invoices()->createMany($invoiceOrdersToCreate);
            }

            // ----------------------------
            // Stores (budget update)  ※IMPORTANT FIX
            // ----------------------------
            $storesToCreate = [];

            // If multiple ordering stores, split cost equally (or adjust to your rule)
            $orderStoreIds = [];
            if (! empty($inputs->store_id)) {
                $orderStoreIds = is_array($inputs->store_id) ? $inputs->store_id : [$inputs->store_id];
                $orderStoreIds = array_values(array_filter($orderStoreIds, fn ($v) => $v !== null && $v !== '' && (int) $v > 0));
            }

            $addresses = $inputs->addresses ?? [];
            $costPerStore = count($orderStoreIds) > 0 ? $order->total_cost / count($orderStoreIds) : 0;

            if (! empty($orderStoreIds)) {
                $stores = Store::whereIn('store_id', $orderStoreIds)->lockForUpdate()->get()->keyBy('store_id');
                $mainCategoryId = (int) ($order->product_main_category_id ?? $inputs->parent_main_category_id ?? 0);

                foreach ($orderStoreIds as $key => $storeId) {
                    $storeId = (int) $storeId;
                    $storeModel = $stores->get($storeId);
                    if (! $storeModel) {
                        throw new Exception("Store with ID {$storeId} not found.");
                    }

                    // used_monthly_price will be recalculated by periodic job instead of real-time update

                    $storeModel->this_month_used_amount = (float) $storeModel->this_month_used_amount + (float) $costPerStore;
                    $storeModel->save();

                    $address =
                      is_array($addresses) && isset($addresses[$key]) && ! empty($addresses[$key])
                        ? $addresses[$key]
                        : (! is_array($addresses) && ! empty($addresses)
                          ? $addresses
                          : $storeModel->address);

                    $item = [
                        'store_store_id' => $storeId,
                        'del_flag' => false,
                        'store_delivery' => false,
                    ];
                    if (! empty($address)) {
                        $item['address'] = $address;
                    }

                    $storesToCreate[] = $item;
                }
            }

            // Deliver stores (no budget change)
            $deliverStoreIds = [];
            if (! empty($inputs->deliver_store_id)) {
                $deliverStoreIds = is_array($inputs->deliver_store_id)
                  ? $inputs->deliver_store_id
                  : [$inputs->deliver_store_id];
                $deliverStoreIds = array_values(
                    array_filter($deliverStoreIds, fn ($v) => $v !== null && $v !== '' && (int) $v > 0),
                );
            }

            if (! empty($deliverStoreIds)) {
                $stores = Store::whereIn('store_id', $deliverStoreIds)->lockForUpdate()->get()->keyBy('store_id');

                foreach ($deliverStoreIds as $key => $storeId) {
                    $storeId = (int) $storeId;
                    $storeModel = $stores->get($storeId);
                    if (! $storeModel) {
                        throw new Exception("Store with ID {$storeId} not found.");
                    }

                    $address =
                      is_array($addresses) && isset($addresses[$key]) && ! empty($addresses[$key])
                        ? $addresses[$key]
                        : (! is_array($addresses) && ! empty($addresses)
                          ? $addresses
                          : $storeModel->address);

                    $item = [
                        'store_store_id' => $storeId,
                        'del_flag' => false,
                        'store_delivery' => true,
                    ];
                    if (! empty($address)) {
                        $item['address'] = $address;
                    }

                    $storesToCreate[] = $item;
                }
            }

            if (! empty($storesToCreate)) {
                $order->order_has_stores()->createMany($storesToCreate);
            }

            // ----------------------------
            // TenantDefine
            // ----------------------------
            $itemsData = [];
            for ($i = 1; $i <= OrderTenantDefine::total_items; $i++) {
                $itemKey = "item_{$i}";
                if (isset($inputs->$itemKey)) {
                    $itemsData[$itemKey] = $inputs->$itemKey;
                } elseif (isset($inputs->attributes) && isset($inputs->attributes[$itemKey])) {
                    $itemsData[$itemKey] = $inputs->attributes[$itemKey];
                }
            }
            $order->tenantDefine()->updateOrCreate(['order_order_id' => $order->order_id], $itemsData);

            // ----------------------------
            // Products lines + inventory update
            // ----------------------------
            $productsToCreate = [];
            $lineDefines = [];

            $extractDefineItems = static function (array $src, int $max = 100): array {
                $out = [];
                for ($i = 1; $i <= $max; $i++) {
                    $k = "item_{$i}";
                    if (array_key_exists($k, $src)) {
                        $v = $src[$k];
                        $out[$k] = $v === '' ? null : $v;
                    }
                }

                return $out;
            };

            $resolvedSupplierIdsUnique = array_values(
                array_unique(array_filter($resolvedSupplierIdByProductId, fn ($id) => (int) $id > 0)),
            );
            $supplierNamesForResolvedIds = $resolvedSupplierIdsUnique === []
                ? []
                : Supplier::query()
                    ->whereIn('supplier_id', $resolvedSupplierIdsUnique)
                    ->pluck('supplier_name', 'supplier_id')
                    ->all();

            foreach ($productsData as $row) {
                $pid = (int) ($row['product_product_id'] ?? 0);
                if ($pid <= 0) {
                    continue;
                }

                /** @var Product|null $prod */
                $prod = $productsMap->get($pid);
                if (! $prod) {
                    continue;
                }

                $quantity = (int) ($row['quantity'] ?? 1);
                if ($quantity <= 0) {
                    $quantity = 1;
                }

                // inventory update
                if (TenantContext::get(TenantContextKey::USE_INVENTORY_MANAGEMENT->value) && is_numeric($prod->inventory) && is_numeric($prod->safety_inventory)) {
                    $remaining = (float) $prod->inventory - (float) $quantity;
                    if ($remaining < 0) {
                        $remaining = 0;
                    }
                    $prod->inventory = $remaining;
                    $prod->save();
                }
                $productSubtotal = (float) ($row['subtotal'] ?? 0);
                // Order model uses price as 発注単価 (unit price); 小計 = quantity × price. Store unit price, not line subtotal.
                $unitPrice = $quantity > 0 ? ($productSubtotal / $quantity) : 0;
                // Get size: use user-selected size if available, otherwise first size from product
                $selectedSize = $row['size'] ?? null;
                if (! $selectedSize && $prod->sizes && $prod->sizes->isNotEmpty()) {
                    $selectedSize = $prod->sizes->first()?->size;
                }

                // Get category: first category from product
                // product_categories is a ProductCategory model with relationships to Category models
                $categoryName = null;
                $parentCategoryName = null;
                if ($prod->product_categories) {
                    // Try to get the first available category from the hierarchy
                    $firstCategory = $prod->product_categories->category1
                        ?? $prod->product_categories->category2
                        ?? $prod->product_categories->category3
                        ?? $prod->product_categories->category4
                        ?? $prod->product_categories->category5;

                    if ($firstCategory) {
                        $categoryName = $firstCategory->category_name;
                        $parentCategoryName = $firstCategory->parent_category_name;
                    }
                }

                $lineSupplierId = (int) ($resolvedSupplierIdByProductId[$pid] ?? 0);
                if ($lineSupplierId <= 0) {
                    $lineSupplierId = $this->resolveInvoiceSupplierIdForOrderStore(
                        $prod,
                        $userHasAssignedStores,
                        $supplierIdsFromUserDeliveryGroups,
                        $userStoreIds ?? [],
                    );
                }
                if ($lineSupplierId > 0 && ! array_key_exists($lineSupplierId, $supplierNamesForResolvedIds)) {
                    $supplierNamesForResolvedIds[$lineSupplierId] = Supplier::query()
                        ->where('supplier_id', $lineSupplierId)
                        ->value('supplier_name') ?? '';
                }
                $lineSupplierName = $lineSupplierId > 0
                    ? (string) ($supplierNamesForResolvedIds[$lineSupplierId] ?? ($prod->supplier?->supplier_name ?? ''))
                    : (string) ($prod->supplier?->supplier_name ?? '');

                $productsToCreate[] = [
                    'product_product_id' => $prod->product_id,
                    'quantity' => $quantity,
                    // ✅ ADD: All product snapshot fields
                    'product_name' => $prod->product_name,
                    'product_cd' => $prod->product_cd,
                    'size' => $selectedSize,
                    'lots' => $prod->lots,
                    'category_name' => $categoryName,
                    'parent_category_name' => $parentCategoryName,
                    'supplier_supplier_id' => $lineSupplierId > 0 ? $lineSupplierId : null,
                    'supplier_name' => $lineSupplierName,
                    'price' => (float) $unitPrice,
                    'delivery_date' => $this->normalizeStrictLineDate(
                        $row['delivery_date'] ?? null,
                        (int) $prod->product_id,
                        '納品希望日',
                    ),
                    'confirmed_delivery_date' => $this->normalizeStrictLineDate(
                        $row['confirmed_delivery_date'] ?? null,
                        (int) $prod->product_id,
                        '確定納品日',
                    ),
                    // ✅ ADD: Status and confirmation fields (initialize to defaults)
                    'supplier_confirmed' => false,
                    'store_manager_confirmed' => false,
                    'hq_confirmed' => false,
                    'deliver_confirmed' => false,
                    'rejected' => false,
                    'rejected_confirm' => false,
                    'status_name' => $row['status_name'] ?? '',
                    'total_cost_reduced' => false,
                    'is_confirming' => false,
                ];

                $cartDefineRaw = $row['cart_tenant_define'] ?? [];
                // Merge root-level item_* fields from the request row (e.g. item_8) with the nested cart_tenant_define
                $mergedSource = array_merge(is_array($cartDefineRaw) ? $cartDefineRaw : [], $row);
                $lineDefines[] = $extractDefineItems($mergedSource, 100);
            }
            if (! empty($productsToCreate)) {
                OrderProductCustomizedDefine::bulkCreateForOrder($order->order_id, $productsData);

                $createdLines = $order->products()->createMany($productsToCreate);
                foreach ($createdLines as $idx => $line) {
                    $payload = $lineDefines[$idx] ?? [];
                    // Ensure we only pass item_* fields to the defined model
                    $itemData = OrderProductDefine::extractItems($payload);
                    $line
                        ->defined()
                        ->create(['order_has_product_product_order_id' => $line->product_order_id] + $itemData);
                }

            }

            // ----------------------------
            // Posting areas
            // ----------------------------
            $postingToCreate = [];
            if (! empty($inputs->posting_area_id)) {
                if (is_array($inputs->posting_area_id)) {
                    $postingCounts = ! empty($inputs->posting_count) ? $inputs->posting_count : [];
                    foreach ($inputs->posting_area_id as $key => $postingId) {
                        $item = ['posting_area_posting_area_id' => $postingId];
                        if (is_array($postingCounts) && isset($postingCounts[$key])) {
                            $item['posting_count'] = $postingCounts[$key];
                        } elseif (! is_array($postingCounts) && $key === 0) {
                            $item['posting_count'] = $postingCounts;
                        }
                        $postingToCreate[] = $item;
                    }
                } else {
                    $item = ['posting_area_posting_area_id' => $inputs->posting_area_id];
                    if (! empty($inputs->posting_count)) {
                        $item['posting_count'] = $inputs->posting_count;
                    }
                    $postingToCreate[] = $item;
                }
            }
            if (! empty($postingToCreate)) {
                $order->posting_areas()->createMany($postingToCreate);
            }

            // ----------------------------
            // Workflow check (FIXED TYPO)
            // ----------------------------
            $main_cat = $this->productMainCategoryService->show($inputs->parent_main_category_id);
            if (empty($main_cat)) {
                throw new Exception('承認ワークフローが設定されていないため　中断します。');
            }

            // ----------------------------
            // Status
            // ----------------------------
            $statusIds = $main_cat['workflow']['initial_status_id'] ?? 1;
            if (! is_array($statusIds)) {
                $statusIds = [$statusIds];
            }

            $statusToCreate = [];
            foreach ($statusIds as $statusId) {
                $statusToCreate[] = [
                    'status_status_id' => $statusId,
                    'del_flag' => false,
                ];
            }
            if (! empty($statusToCreate)) {
                $order->order_has_status()->createMany($statusToCreate);
            }

            DB::commit();

            $this->addRecentActivity('新規発注を登録しました', $order);
            ExpenseCategoryCache::bump();

            $log['descriptions'] = '発注情報を登録しました。';
            $this->addLog($order, $log);

            return $this->show($inputs, current_tenant(), $order->order_id);
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    private function normalizeClosingDay(?int $day): ?int
    {
        if ($day === null) {
            return null;
        }
        if ($day < 1) {
            return null;
        }

        return (int) $day;
    }

    private function monthEndDay(Carbon $d): int
    {
        return $d->copy()->endOfMonth()->day;
    }

    private function makeDateSafe(Carbon $month, int $day): Carbon
    {
        // If day is 31 but month has 30, clamp to month end.
        $last = $month->copy()->endOfMonth()->day;
        $day = min(max($day, 1), $last);

        return $month->copy()->day($day)->startOfDay();
    }

    /**
     * @return array{accounting_date:?Carbon,billing_target_month:?string,closing_day:?int,rule:array|null}
     */
    private function calcBillingFromRule(Carbon $orderDate, ?int $closingDay, ?int $monthOffset, ?int $ruleDay): array
    {
        $closingDay = $this->normalizeClosingDay($closingDay);
        if ($closingDay === null) {
            $closingDay = $orderDate->day;
            $monthOffset = 0;
            $ruleDay = 99;
        }

        $monthOffset = $monthOffset ?? 0; // default
        $ruleDay = $ruleDay ?? 99; // default: month end

        $orderMonth = $orderDate->copy()->startOfMonth();

        // Resolve this month's closing date
        $thisMonthClosing = $orderMonth
            ->copy()
            ->day($closingDay === 99 ? $this->monthEndDay($orderMonth) : min($closingDay, $this->monthEndDay($orderMonth)))
            ->startOfDay();

        // If order is after closing date => closing moves to next month
        $closingBaseMonth = $orderDate->copy()->startOfMonth();
        if ($orderDate->copy()->startOfDay()->gt($thisMonthClosing)) {
            $closingBaseMonth = $closingBaseMonth->addMonthNoOverflow();
        }

        // Billing month = closing month + offset
        $billingMonth = $closingBaseMonth->copy()->addMonthsNoOverflow((int) $monthOffset)->startOfMonth();

        $billingDay = $ruleDay === 99 ? $this->monthEndDay($billingMonth) : (int) $ruleDay;

        $billingDate = $this->makeDateSafe($billingMonth, $billingDay);

        return [
            'accounting_date' => $billingDate,
            'accounting_target_month' => $billingMonth->format('Y-m'),
            'closing_day' => $closingDay,
            'rule' => [
                'month_offset' => (int) $monthOffset,
                'day' => (int) $ruleDay,
            ],
        ];
    }

    /**
     * Display a specific order with all its relationships.
     *
     * @param OrderInput \$inputs The validated request.
     * @param string \$tenant_name The tenant identifier.
     * @param string \$id The order ID.
     * @return Order|Exception
     *
     * @throws Exception
     */
    public function show(OrderInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $order_no = $inputs->order_no;
            // Ensure supplier_ids is always an array
            $supplierIds = (array) ($inputs->supplier_ids ?? []);

            // Get current user’s supplier ID (may be null or 0)
            $currentSupplierId = current_user()->supplier_supplier_id ?? null;

            // Merge only if it exists and not zero
            if (! empty($currentSupplierId)) {
                $supplierIds[] = $currentSupplierId;
            }

            // Remove duplicates and reindex
            $supplierIds = array_values(array_unique(array_filter($supplierIds)));

            $product_relations = $this->productWithClosure($supplierIds);
            $order = Order::with([
                // 'paper' => function ($query) {
                //   $query->select([
                //     'paper_id',
                //     'paper_name',
                //     'paper_type',
                //     'paper_size',
                //     'printing_color_front',
                //     'printing_color_back',
                //     'printing_machine',
                //     'printing_unit_price',
                //   ]);
                // },
                'deliveryTime' => function ($query) {
                    $query->select(['delivery_time_id', 'delivery_delivery_id', 'delivery_time', 'delivery_time_cost'])->with([
                        'delivery' => function ($query) {
                            $query->select(['delivery_id', 'service_name', 'description', 'api', 'param']);
                        },
                    ]);
                },
                'tax',
                'expense_category' => function ($query) {
                    $query->select(['expense_category_id', 'expenses_category_name', 'note']);
                },
                'order_has_status' => function ($query) {
                    $query
                        ->select(['order_status_id', 'order_order_id', 'del_flag', 'status_status_id', 'created_at', 'updated_at'])
                        ->with([
                            'status' => function ($query) {
                                $query->select(['status_id', 'status', 'status_type']);
                            },
                        ]);
                },
                'order_has_stores' => function ($query) {
                    $query
                        ->select(['order_store_id', 'order_order_id', 'store_store_id', 'address', 'del_flag', 'store_delivery'])
                        ->where('store_delivery', '=', false)
                        ->with([
                            'store' => function ($query) {
                                $query
                                    ->select([
                                        'store_id',
                                        'city_city_id',
                                        'store_area_store_area_id',
                                        'prefecture_prefecture_id',
                                        'store_cd',
                                        'store_name',
                                        'store_official_name',
                                        'store_hours',
                                        'postal_code',
                                        'address',
                                        'latitude',
                                        'longitude',
                                        'phone_no',
                                        'store_delivery_price',
                                        'store_group_store_group_id',
                                    ])
                                    ->with([
                                        'prefecture' => function ($query) {
                                            $query->select(['prefecture_id', 'prefecture_name']);
                                        },
                                        'city' => function ($query) {
                                            $query->select(['city_id', 'city_name', 'prefecture_prefecture_id'])->with([
                                                'prefecture' => function ($query) {
                                                    $query->select(['prefecture_id', 'prefecture_name']);
                                                },
                                            ]);
                                        },
                                        'storeArea' => function ($query) {
                                            $query->select(['store_area_id', 'store_area_name']);
                                        },
                                        'store_has_users' => function ($query) {
                                            $query->select(['user_store_id', 'user_id', 'store_store_id']);
                                        },
                                        'tenantDefine' => function ($query) {
                                            $query->select([
                                                'store_client_define_id',
                                                'store_store_id',
                                                ...array_map(fn ($i) => "item_$i", range(1, StoreTenantDefine::total_items)),
                                            ]);
                                        },

                                        'posting_areas' => function ($query) {
                                            $query
                                                ->select(['store_store_id', 'store_posting_area_id', 'posting_area_posting_area_id'])
                                                ->with([
                                                    'posting_area' => function ($query) {
                                                        $query
                                                            ->select([
                                                                'posting_area_id',
                                                                'city_city_id',
                                                                'area_name',
                                                                'household_count',
                                                                'latitude',
                                                                'longitude',
                                                                'posting_unit_price',
                                                            ])
                                                            ->with([
                                                                'city' => function ($query) {
                                                                    $query->select(['city_id', 'city_name', 'prefecture_prefecture_id'])->with([
                                                                        'prefecture' => function ($query) {
                                                                            $query->select(['prefecture_id', 'prefecture_name']);
                                                                        },
                                                                    ]);
                                                                },
                                                            ]);
                                                    },
                                                ]);
                                        },
                                    ]);
                            },
                        ]);
                },
                'order_has_stores_delivery' => function ($query) {
                    $query
                        ->select(['order_store_id', 'order_order_id', 'store_store_id', 'address', 'del_flag', 'store_delivery'])
                        ->where('store_delivery', '=', true)
                        ->with([
                            'store' => function ($query) {
                                $query
                                    ->select([
                                        'store_id',
                                        'city_city_id',
                                        'store_area_store_area_id',
                                        'prefecture_prefecture_id',
                                        'store_cd',
                                        'store_name',
                                        'store_official_name',
                                        'store_hours',
                                        'postal_code',
                                        'address',
                                        'latitude',
                                        'longitude',
                                        'phone_no',
                                        'store_delivery_price',
                                        'store_group_store_group_id',
                                    ])
                                    ->with([
                                        'prefecture' => function ($query) {
                                            $query->select(['prefecture_id', 'prefecture_name']);
                                        },
                                        'city' => function ($query) {
                                            $query->select(['city_id', 'city_name', 'prefecture_prefecture_id'])->with([
                                                'prefecture' => function ($query) {
                                                    $query->select(['prefecture_id', 'prefecture_name']);
                                                },
                                            ]);
                                        },
                                        'storeArea' => function ($query) {
                                            $query->select(['store_area_id', 'store_area_name']);
                                        },
                                        'store_has_users' => function ($query) {
                                            $query->select(['user_store_id', 'user_id', 'store_store_id']);
                                        },
                                        'tenantDefine' => function ($query) {
                                            $query->select([
                                                'store_client_define_id',
                                                'store_store_id',
                                                ...array_map(fn ($i) => "item_$i", range(1, StoreTenantDefine::total_items)),
                                            ]);
                                        },

                                        'posting_areas' => function ($query) {
                                            $query
                                                ->select(['store_store_id', 'store_posting_area_id', 'posting_area_posting_area_id'])
                                                ->with([
                                                    'posting_area' => function ($query) {
                                                        $query
                                                            ->select([
                                                                'posting_area_id',
                                                                'city_city_id',
                                                                'area_name',
                                                                'household_count',
                                                                'latitude',
                                                                'longitude',
                                                                'posting_unit_price',
                                                            ])
                                                            ->with([
                                                                'city' => function ($query) {
                                                                    $query->select(['city_id', 'city_name', 'prefecture_prefecture_id'])->with([
                                                                        'prefecture' => function ($query) {
                                                                            $query->select(['prefecture_id', 'prefecture_name']);
                                                                        },
                                                                    ]);
                                                                },
                                                            ]);
                                                    },
                                                ]);
                                        },
                                    ]);
                            },
                        ]);
                },

                'invoices' => function ($query) {
                    $query
                        ->select([
                            // keys (must keep)
                            'invoice_order_id',
                            'order_order_id',
                            'invoice_invoice_id',

                            // IMPORTANT for per-product matching
                            'product_product_id',

                            // existing
                            'delivery_slip_id',

                            // computed billing columns (whatever you actually added)
                            'billing_date',
                            'billing_target_month',
                            'billing_closing_day',
                            'billing_rule',

                            'accounting_date',
                            'accounting_target_month',
                            'accounting_closing_day',
                            'accounting_rule',
                            'tracking_status',
                            'is_delivered',
                            'service_name',
                            'tracking_history',
                            'tracking_error',
                            // optional if you have them
                            // 'created_at',
                            // 'updated_at',
                            // 'del_flag',
                        ])
                      // optional: only active
                      // ->where('del_flag', \App\Models\Tenant\Back\Order::STATUS_ACTIVE)
                        ->with([
                            'invoice' => function ($query) {
                                $query
                                    ->select([
                                        // must include PK for relation to work
                                        'invoice_id',

                                        'delivery_delivery_id',
                                        'invoice_cd',
                                        'supplier_supplier_id',
                                    ])
                                    ->with([
                                        'delivery' => function ($query) {
                                            $query->select(['delivery_id', 'service_name', 'description', 'api', 'request_key']);
                                        },
                                        'supplier' => function ($query) {
                                            $query->select(['supplier_id', 'supplier_name', 'supplier_key', 'note']);
                                        },
                                    ]);
                            },
                        ]);
                },

                'mainCategory.workflow.notification_pattern',
                'mainCategory.workflow.steps',
                'mainCategory.workflow.productMainCategories',
                'products' => $product_relations,
                'posting_areas' => function ($query) {
                    $query
                        ->select(['order_posting_area_id', 'posting_area_posting_area_id', 'order_order_id', 'posting_count'])
                        ->with([
                            'posting_area' => function ($query) {
                                $query->select([
                                    'posting_area_id',
                                    'city_city_id',
                                    'area_name',
                                    'household_count',
                                    'latitude',
                                    'longitude',
                                    'posting_unit_price',
                                ]);
                            },
                        ]);
                },
                'approval_users' => function ($query) {
                    $query
                        ->select([
                            'order_approve_id',
                            'order_order_id',
                            'store_store_id',
                            'user_id',
                            'status_name',
                            'supplier_supplier_id',
                            'created_at',
                            'updated_at',
                            'remarks',
                            'workflow_steps_id',
                            'hq_confirmed',
                            'store_manager_confirmed',
                        ])
                        ->with([
                            'workflowStep',
                            'store' => function ($query) {
                                $query->select([
                                    'store_id',
                                    'city_city_id',
                                    'store_area_store_area_id',
                                    'prefecture_prefecture_id',
                                    'store_cd',
                                    'store_name',
                                    'store_official_name',
                                    'store_hours',
                                    'postal_code',
                                    'address',
                                    'latitude',
                                    'longitude',
                                    'phone_no',
                                    'store_delivery_price',
                                    'store_group_store_group_id',
                                ]);
                            },
                            'user' => function ($query) {
                                $query->select(['id', 'login_id', 'tenant_id', 'supplier_supplier_id', 'del_flag', 'user_name']);
                            },
                        ]);
                },
                'approveHistories' => function ($query) {
                    $query
                        ->select([
                            'order_approve_history_id',
                            'order_order_id',
                            'store_store_id',
                            'user_id',
                            'status_name',
                            'remarks',
                            'created_at',
                        ])
                        ->with([
                            'user' => function ($q) {
                                $q->select(['id', 'login_id', 'tenant_id', 'user_name', 'del_flag']);
                            },
                        ])
                        ->orderBy('created_at', 'asc');
                },
                'tenantDefine' => function ($query) {
                    $query->select([
                        'order_tenant_define_id',
                        'order_order_id',
                        ...array_map(fn ($i) => "item_$i", range(1, OrderTenantDefine::total_items)),
                    ]);
                },
                'tenantProductDefine' => function ($query) {
                    $query->select([
                        'order_has_product_customized_defined_id',
                        'order_order_id',
                        'product_product_id',
                        ...array_map(fn ($i) => "item_$i", range(1, OrderProductCustomizedDefine::total_items)),
                    ]);
                },
                'user' => function ($query) {
                    $query->select(['id', 'login_id', 'tenant_id', 'supplier_supplier_id', 'del_flag', 'user_name']);
                },
            ]);
            if ($order_no) {
                $order = $order->where('order_no', '=', $order_no)->firstOrFail();
            } else {
                $order = $order->findOrFail($id);
            }
            // ensure workflowStep is loaded (it is, but loadMissing is safe)
            $order->loadMissing('approval_users.workflowStep');

            $approvalUsers = $order->approval_users
              // sort newest first (you selected updated_at in query, created_at might not exist)
                ->sortByDesc(fn ($r) => $r->updated_at ?? $r->created_at)
              // group by composite key: user_id + step_type (approval/delivery)
                ->groupBy(function ($r) {
                    $uid = (int) ($r->user_id ?? 0);
                    $stepType = (string) ($r->workflowStep->step_type ?? ''); // approval | delivery

                    return $uid.'|'.$stepType;
                })
              // take latest in each group
                ->map(fn ($g) => $g->first())
                ->values();

            $order->setRelation('approval_users', $approvalUsers);
            $order->total_workflow_steps = $order->mainCategory?->workflow?->steps?->count() ?? 0;

            return $order;
        } catch (Exception $ex) {
            return $ex;
        }
    }

    public function update(OrderInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            // Find the order
            $order = Order::findOrFail($id);

            // Assign fields from OrderInput
            $order->order_no = $inputs->order_no ?? $order->order_no;
            $order->order_date = $inputs->order_date ?? $order->order_date;
            $order->title = $inputs->title ?? $order->title;
            $order->chirashi_sale_start_date = $inputs->chirashi_sale_start_date ?? $order->chirashi_sale_start_date;
            $order->chirashi_sale_end_date = $inputs->chirashi_sale_end_date ?? $order->chirashi_sale_end_date;
            $order->will_do_posting = $inputs->will_do_posting ?? $order->will_do_posting;
            $order->total_tax = $inputs->total_tax ?? $order->total_tax;

            if (! $order->will_do_posting) {
                $order->posting_delivery_start_date = null;
                $order->posting_delivery_end_date = null;
            } else {
                $order->posting_delivery_start_date =
                  $inputs->posting_delivery_start_date ?? $order->posting_delivery_start_date;
                $order->posting_delivery_end_date = $inputs->posting_delivery_end_date ?? $order->posting_delivery_end_date;
            }

            $order->store_total_unit = $inputs->store_total_unit ?? $order->store_total_unit;
            $order->store_delivery_date = $inputs->store_delivery_date ?? $order->store_delivery_date;
            $order->delivery_time_id = $inputs->delivery_time_id ?? $order->delivery_time_id;

            $order->estimate_posting_cost = $inputs->estimate_posting_cost ?? $order->estimate_posting_cost;
            $order->estimate_printing_cost = $inputs->estimate_printing_cost ?? $order->estimate_printing_cost;
            $order->estimate_delivery_cost = $inputs->estimate_delivery_cost ?? $order->estimate_delivery_cost;
            $order->estimate_product_cost = $inputs->estimate_product_cost ?? $order->estimate_product_cost;

            $estimateSubtotal =
              ($order->estimate_posting_cost ?? 0) +
              ($order->estimate_printing_cost ?? 0) +
              ($order->estimate_delivery_cost ?? 0) +
              ($order->estimate_product_cost ?? 0);

            // Get Tax model for calculations
            $taxModel = $this->getTaxModel($inputs->tax_id ?? ($order->tax_tax_id ?? 0));
            $estimateTaxBreakdown = $this->calc($estimateSubtotal, $taxModel);
            $order->total_estimate_cost = $estimateTaxBreakdown['total'];

            $order->posting_cost = $inputs->posting_cost ?? $order->posting_cost;
            $order->printing_cost = $inputs->printing_cost ?? $order->printing_cost;
            $order->delivery_cost = $inputs->delivery_cost ?? $order->delivery_cost;
            $order->total_product_cost = $inputs->total_product_cost ?? $order->total_product_cost;

            $actualTotal =
              ($order->posting_cost ?? 0) +
              ($order->printing_cost ?? 0) +
              ($order->delivery_cost ?? 0) +
              ($order->total_product_cost ?? 0);

            // Calculate tax using CalculatesTaxTrait
            $actualTaxBreakdown = $this->calc($actualTotal, $taxModel);
            $order->total_cost = $actualTaxBreakdown['total'];

            $order->tax_tax_id = $inputs->tax_id ?? $order->tax_tax_id;
            $order->data_register_end_date = $inputs->data_register_end_date ?? $order->data_register_end_date;
            $order->first_time_approval_date = $inputs->first_time_approval_date ?? $order->first_time_approval_date;
            $order->final_approval_date = $inputs->final_approval_date ?? $order->final_approval_date;
            $order->expense_category_expense_category_id =
              $inputs->expense_category_id ?? $order->expense_category_expense_category_id;

            $order->save();

            // === Related Stores ===
            $storesToCreate = [];
            if ($inputs->store_id) {
                $addresses = $inputs->addresses ?? [];
                $store_ids = is_array($inputs->store_id) ? $inputs->store_id : [$inputs->store_id];

                foreach ($store_ids as $i => $storeId) {
                    $item = ['store_store_id' => $storeId, 'del_flag' => false];
                    $item['address'] = is_array($addresses) ? $addresses[$i] ?? null : $addresses;
                    $storesToCreate[] = $item;
                }

                $can_approve_user_ids = UserHasStoreApprovals::whereIn('store_store_id', $store_ids)
                    ->where('del_flag', UserHasStoreApprovals::STATUS_ACTIVE)
                    ->pluck('user_id')
                    ->unique()
                    ->toArray();

                $approvalsToCreate = [];
                foreach ($can_approve_user_ids as $userId) {
                    foreach ($store_ids as $storeId) {
                        $approvalsToCreate[] = [
                            'user_id' => $userId,
                            'store_store_id' => $storeId,
                            'order_order_id' => $order->order_id,
                            'del_flag' => false,
                        ];
                    }
                }

                $order->order_has_stores()->update(['del_flag' => Order::STATUS_DELETED]);
                $order->order_has_stores()->createMany($storesToCreate);

                $order->approval_users()->update(['del_flag' => Order::STATUS_DELETED]);
                $order->approval_users()->createMany($approvalsToCreate);
            }

            // === Order Items ===
            $itemsData = [];
            for ($i = 1; $i <= OrderTenantDefine::total_items; $i++) {
                $key = "item_{$i}";
                if (isset($inputs->$key)) {
                    $itemsData[$key] = $inputs->$key;
                }
            }
            $order->tenantDefine()->updateOrCreate(['order_order_id' => $order->order_id], $itemsData);

            // === Invoices & Products ===
            $deliverySlipsToCreate = [];
            $productsToCreate = [];
            $delivery_slips = (array) $inputs->delivery_slip_id;
            $delivery_ids = (array) $inputs->delivery_id;
            $product_ids = (array) $inputs->product_id;
            $count = max(count($delivery_slips), count($delivery_ids), count($product_ids));

            for ($i = 0; $i < $count; $i++) {
                $invoice = null;
                if (! empty($delivery_ids[$i]) && ! empty($delivery_slips[$i])) {
                    $invoice = new Invoice;
                    $invoice->delivery_delivery_id = $delivery_ids[$i];
                    $invoice->invoice_cd = Invoice::generateInvoiceCode();
                    $invoice->del_flag = Invoice::STATUS_ACTIVE;
                    $invoice->save();

                    $deliverySlipsToCreate[] = [
                        'delivery_slip_id' => $delivery_slips[$i],
                        'invoice_invoice_id' => $invoice->invoice_id,
                        'product_product_id' => $product_ids[$i] ?? null,
                        'del_flag' => Order::STATUS_ACTIVE,
                    ];
                }

                if (! empty($product_ids[$i])) {
                    $line = $product_ids[$i];
                    $productId = is_array($line)
                        ? (int) ($line['product_id'] ?? $line['product_product_id'] ?? 0)
                        : (int) $line;

                    if ($productId <= 0) {
                        continue;
                    }

                    $prod = Product::query()
                        ->select(['product_id', 'product_name', 'product_cd', 'size', 'lots', 'supplier_supplier_id'])
                        ->with([
                            'supplier:supplier_id,supplier_name',
                            'sizes:product_product_id,size_id,size',
                            'product_categories' => function ($q) {
                                $q->select(['product_product_id', 'category_id_1', 'category_id_2', 'category_id_3', 'category_id_4', 'category_id_5'])
                                    ->with([
                                        'category1:category_id,category_name,parent_category_name',
                                        'category2:category_id,category_name,parent_category_name',
                                        'category3:category_id,category_name,parent_category_name',
                                        'category4:category_id,category_name,parent_category_name',
                                        'category5:category_id,category_name,parent_category_name',
                                    ]);
                            },
                        ])
                        ->find($productId);

                    $selectedSize = is_array($line) ? ($line['size'] ?? null) : null;
                    if (! $selectedSize && $prod && $prod->sizes && $prod->sizes->isNotEmpty()) {
                        $selectedSize = $prod->sizes->first()?->size;
                    }
                    if (! $selectedSize && $prod) {
                        $selectedSize = $prod->size;
                    }

                    $categoryName = null;
                    $parentCategoryName = null;
                    if ($prod && $prod->product_categories) {
                        $firstCategory = $prod->product_categories->category1
                            ?? $prod->product_categories->category2
                            ?? $prod->product_categories->category3
                            ?? $prod->product_categories->category4
                            ?? $prod->product_categories->category5;

                        if ($firstCategory) {
                            $categoryName = $firstCategory->category_name;
                            $parentCategoryName = $firstCategory->parent_category_name;
                        }
                    }

                    $productsToCreate[] = [
                        'product_product_id' => $productId,
                        'delivery_date' => $this->normalizeStrictLineDate(
                            is_array($line) ? ($line['delivery_date'] ?? null) : null,
                            (int) $productId,
                            '納品希望日',
                        ),
                        'quantity' => is_array($line) ? ((int) ($line['quantity'] ?? 1)) : 1,
                        'status_name' => is_array($line) ? ($line['status_name'] ?? '') : '',
                        'product_name' => $prod?->product_name,
                        'product_cd' => $prod?->product_cd,
                        'size' => $selectedSize,
                        'lots' => is_array($line) && isset($line['lots']) ? (int) $line['lots'] : (int) ($prod?->lots ?? 0),
                        'category_name' => $categoryName,
                        'parent_category_name' => $parentCategoryName,
                        'supplier_supplier_id' => $prod?->supplier_supplier_id,
                        'supplier_name' => $prod?->supplier?->supplier_name,
                    ];
                }
            }

            if (! empty($deliverySlipsToCreate)) {
                $order->invoices()->delete();
                $order->invoices()->createMany($deliverySlipsToCreate);
            }

            if (! empty($productsToCreate)) {
                $order->products()->delete();
                $order->products()->createMany($productsToCreate);
            }

            // === Posting Areas ===
            $postingToCreate = [];
            $posting_ids = (array) $inputs->posting_area_id;
            $posting_counts = (array) $inputs->posting_count;
            foreach ($posting_ids as $i => $pid) {
                $postingToCreate[] = [
                    'posting_area_posting_area_id' => $pid,
                    'posting_count' => $posting_counts[$i] ?? null,
                ];
            }

            if (! empty($postingToCreate)) {
                $order->posting_areas()->delete();
                $order->posting_areas()->createMany($postingToCreate);
            }

            // === Statuses ===
            $statusToCreate = [];
            $status_ids = (array) $inputs->status_id;
            foreach ($status_ids as $sid) {
                $statusToCreate[] = [
                    'status_status_id' => $sid,
                    'del_flag' => false,
                ];
            }

            if (! empty($statusToCreate)) {
                $order->order_has_status()->update(['del_flag' => Order::STATUS_DELETED]);
                $order->order_has_status()->createMany($statusToCreate);
            }

            DB::commit();
            $this->addRecentActivity('発注を更新しました', clone $order);
            $this->addLog($order, ['descriptions' => '発注情報を更新しました。']);

            return ['order_id' => $order->order_id];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Soft delete an order.
     *
     * @param OrderInput \$inputs The validated request.
     * @param string \$tenant_name The tenant identifier.
     * @param string \$id The order ID.
     * @return array|Exception
     *
     * @throws Exception
     */
    public function destroy(OrderInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $order = Order::findOrFail($id);
            $order->del_flag = Order::STATUS_DELETED;
            $order->save();
            $log['descriptions'] = '発注情報を削除しました。';
            $flag = $this->addLog($order, $log);
            DB::commit();
            $data = [
                'order_id' => $id,
            ];
            $this->addRecentActivity('発注を削除しました', clone $order);

            return $data;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Internal method to log order-related actions.
     *
     * @param Order|ExpensesOrder \$order The order instance.
     * @param array \$data Log data including description.
     * @return bool True on success, false otherwise.
     */
    private function addLog($order, $data)
    {
        try {
            DB::beginTransaction();
            $log = new OrderLog;
            $log->order_no = $order->order_no;
            $log->descriptions = $data['descriptions'];
            $log->save();
            DB::commit();

            // Integrate with general dashboard activity tracking
            $this->addRecentActivity($data['descriptions'], [], null, $order);

            return true;
        } catch (Exception $ex) {
            DB::rollBack();

            return false;
        }
    }

    /**
     * List orders by supplier.
     *
     * @param OrderInput \$inputs The validated request.
     * @param string \$tenant_name The tenant identifier.
     * @param string \$supplier_id The supplier ID.
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator|Exception
     *
     * @throws Exception
     */
    public function order_list_supplier(OrderInput $inputs, string $tenant_name, string $supplier_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $perPage = $inputs->per_page ?? (TenantContext::get(TenantContextKey::SETTINGS->value)['per_page'] ?? 10);
            $orders = Order::whereHas('products.product', function ($query) use ($supplier_id) {
                $query->where('supplier_id', $supplier_id)->where('del_flag', Product::STATUS_ACTIVE);
            })
                ->with(['products.product'])
                ->orderByDesc('created_at')
                ->paginate($perPage);

            return $orders;
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Add a product to the user's cart.
     *
     * @param OrderInput \$requests The validated request.
     * @return Collection|Exception
     *
     * @throws Exception
     */
    public function add_to_cart(OrderInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $login_user = current_user();
            $current_tenant = current_tenant();

            if (! $login_user) {
                throw new Exception('ユーザーが見つかりません。');
            }

            // --- product_id 正規化（単体 / 配列 / カンマ区切り すべて対応）---
            $rawP = $inputs->product_id;
            $productIds = [];

            if (is_array($rawP)) {
                foreach ($rawP as $v) {
                    if (is_string($v) && str_contains($v, ',')) {
                        foreach (explode(',', $v) as $p) {
                            $p = trim($p);
                            if ($p !== '' && is_numeric($p)) {
                                $productIds[] = (int) $p;
                            }
                        }
                    } else {
                        if ($v !== '' && $v !== null && is_numeric($v)) {
                            $productIds[] = (int) $v;
                        }
                    }
                }
            } elseif ($rawP !== null) {
                if (is_string($rawP) && str_contains($rawP, ',')) {
                    foreach (explode(',', $rawP) as $p) {
                        $p = trim($p);
                        if ($p !== '' && is_numeric($p)) {
                            $productIds[] = (int) $p;
                        }
                    }
                } else {
                    if ($rawP !== '' && is_numeric($rawP)) {
                        $productIds[] = (int) $rawP;
                    }
                }
            }

            // > 0 のものだけ残す
            $tmp = [];
            foreach ($productIds as $pid) {
                if ($pid > 0) {
                    $tmp[] = $pid;
                }
            }
            $productIds = $tmp;

            if (empty($productIds)) {
                throw new Exception('商品が選択されていません。');
            }

            // --- quantity 正規化（単体 / 配列 / カンマ区切り すべて対応）---
            $rawQ = $inputs->quantity;
            $quantities = [];

            if (is_array($rawQ)) {
                foreach ($rawQ as $v) {
                    if (is_string($v) && str_contains($v, ',')) {
                        foreach (explode(',', $v) as $q) {
                            $q = trim($q);
                            if ($q !== '' && is_numeric($q)) {
                                $quantities[] = (int) $q;
                            }
                        }
                    } else {
                        if ($v !== '' && $v !== null && is_numeric($v)) {
                            $quantities[] = (int) $v;
                        }
                    }
                }
            } elseif ($rawQ !== null) {
                if (is_string($rawQ) && str_contains($rawQ, ',')) {
                    foreach (explode(',', $rawQ) as $q) {
                        $q = trim($q);
                        if ($q !== '' && is_numeric($q)) {
                            $quantities[] = (int) $q;
                        }
                    }
                } else {
                    if ($rawQ !== '' && is_numeric($rawQ)) {
                        $quantities[] = (int) $rawQ;
                    }
                }
            }

            // 数量は最低1に補正。未指定ならデフォルト1
            if (empty($quantities)) {
                $quantities = [1];
            }
            foreach ($quantities as $i => $q) {
                $quantities[$i] = max(1, (int) $q);
            }

            // --- product_id => 合計数量 に集計（重複IDは合算）---
            $pidToQty = [];
            $countP = count($productIds);
            $countQ = count($quantities);

            for ($i = 0; $i < $countP; $i++) {
                $pid = $productIds[$i];
                $qty = $countQ === 1 ? $quantities[0] : $quantities[$i] ?? $quantities[$countQ - 1]; // 1個だけなら全てに適用、足りなければ最後を使う
                $qty = max(1, (int) $qty);

                // Lot validation
                $productForLot = Product::find($pid);
                if ($productForLot && $productForLot->lots > 0 && $qty % $productForLot->lots !== 0) {
                    throw new Exception("商品（{$productForLot->product_name}）の発注数はロット数（{$productForLot->lots}）の倍数でお願いいたします。");
                }

                $pidToQty[$pid] = ($pidToQty[$pid] ?? 0) + $qty;
            }

            // --- 属性（テナント定義）を一度構築（全商品に同じ属性を適用）---
            $itemsData = [];
            for ($i = 1; $i <= CartTenantDefine::total_items; $i++) {
                $key = "item_{$i}";
                if ($inputs->hasAttribute($key)) {
                    $itemsData[$key] = $inputs->$key;
                }
            }
            $hasAttr = false;
            foreach ($itemsData as $v) {
                if ($v !== null && $v !== '') {
                    $hasAttr = true;
                    break;
                }
            }

            DB::beginTransaction();

            $touchedIds = [];

            foreach ($pidToQty as $pid => $qty) {
                // 既存行をロックして取得
                $query = Cart::where('user_id', $login_user->id)
                    ->where('product_product_id', $pid)
                    ->where('size', $inputs->size)
                    ->where('del_flag', Cart::STATUS_ACTIVE);

                // For Fuji tenant, also check item_1, item_2, and item_7 to ensure separate line items
                if (current_tenant() === Tenant::FUJI->value) {
                    $item1 = $itemsData['item_1'] ?? null;
                    $item2 = $itemsData['item_2'] ?? null;
                    $item7 = $itemsData['item_7'] ?? null;

                    // Strict isolation: only merge if item_1, item_2, and item_7 match.
                    $query->whereHas('tenantDefine', function ($q) use ($item1, $item2, $item7) {
                        $q->where('item_1', (string) $item1)
                            ->where('item_2', (string) $item2)
                            ->where('item_7', (string) $item7);
                    });
                }

                $cart = $query->lockForUpdate()->first();

                if ($cart) {
                    // Quantity update only — keep original price snapshot intact
                    $cart->quantity = (int) $cart->quantity + $qty;
                    $cart->save();
                } else {
                    // Fetch product to snapshot all fields at time of adding to cart
                    $productForPrice = Product::with([
                        'product_categories.category1',
                        'product_categories.category2',
                        'product_categories.category3',
                        'product_categories.category4',
                        'product_categories.category5',
                    ])->find($pid);
                    $taxModel = $this->getTaxModel();

                    $categoryName = null;
                    if ($productForPrice && $productForPrice->product_categories) {
                        // Get first non-null category name from hierarchy
                        foreach (['category1', 'category2', 'category3', 'category4', 'category5'] as $level) {
                            if ($productForPrice->product_categories->$level) {
                                $categoryName = $productForPrice->product_categories->$level->category_name;
                                break;
                            }
                        }
                    }

                    $cart = new Cart;
                    $cart->user_id = $login_user->id;
                    $cart->product_product_id = $pid;
                    $cart->quantity = $qty;
                    $cart->unit_price_at_add = $productForPrice ? (float) $productForPrice->default_price : null;
                    $cart->tax_rate_at_add = $taxModel ? (float) $taxModel->tax_percentage : null;
                    $cart->product_name_snapshot = $productForPrice ? $productForPrice->product_name : null;
                    $cart->product_cd_snapshot = $productForPrice ? $productForPrice->product_cd : null;

                    // Capture selected size or default to first available size
                    $selectedSize = $inputs->size;
                    if (empty($selectedSize) && $productForPrice && $productForPrice->size) {
                        $selectedSize = explode(',', $productForPrice->size)[0];
                    }
                    $cart->size = $selectedSize;
                    $cart->size_snapshot = $selectedSize;

                    $cart->lots_snapshot = $productForPrice ? $productForPrice->lots : null;
                    $cart->category_name_snapshot = $categoryName;

                    // Calculate max_day snapshot for rental items based on item_1 (start) and item_2 (end)
                    // Only for FUJI tenant - use trait's calculateRentalFee to get the tier
                    $maxDaySnapshot = $productForPrice ? $productForPrice->default_price_max_day : null;
                    if (current_tenant() === Tenant::FUJI->value && $hasAttr && isset($itemsData['item_1']) && isset($itemsData['item_2']) && $itemsData['item_1'] && $itemsData['item_2']) {
                        try {
                            $rentalFee = $this->calculateRentalFee(
                                $itemsData['item_1'],
                                $itemsData['item_2'],
                                $pid,
                                $qty,
                                null
                            );
                            if ($rentalFee && isset($rentalFee['tier']['max_day'])) {
                                $maxDaySnapshot = $rentalFee['tier']['max_day'];
                            }
                        } catch (Exception $e) {
                            // If calculation fails, use default max_day
                        }
                    }

                    $cart->max_day_snapshot = $maxDaySnapshot;
                    $cart->del_flag = Cart::STATUS_ACTIVE;
                    $cart->save();
                }

                if ($hasAttr || current_tenant() === Tenant::FUJI->value) {
                    $cart->tenantDefine()->updateOrCreate(['cart_cart_id' => $cart->cart_id], $itemsData);
                }

                $touchedIds[] = $pid;
            }

            if (config('app.debug')) {
                log_message('AddToCart user_id', $login_user->id);
                log_message('AddToCart', $pidToQty);
                if ($hasAttr) {
                    log_message('Items Data', $itemsData);
                }
            }

            DB::commit();

            // キャッシュを削除
            CartCache::bump($login_user->id);
            $cart = Cart::with([
                'product.images.image',
                'user',
                'tenantDefine' => function ($query) {
                    $query->select([
                        'cart_tenant_define_id',
                        'cart_cart_id',
                        ...array_map(fn ($i) => "item_$i", range(1, CartTenantDefine::total_items)),
                    ]);
                },
            ])
                ->where('user_id', $login_user->id)
                ->whereIn('product_product_id', $touchedIds)
                ->get();

            // 触った商品行をまとめて返す
            return $cart;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Update a cart item.
     *
     * @param OrderInput \$inputs The validated request.
     * @param int \$cart_id The cart ID.
     * @return Cart|Exception
     *
     * @throws Exception
     */
    public function update_cart(OrderInput $inputs, $cart_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $login_user = current_user();
            if (! isset($login_user) || empty($login_user)) {
                throw new Exception(__('lang.not_found', ['type' => __('lang.user')]));
            }

            DB::beginTransaction();
            // Find cart and verify ownership
            $cart = Cart::with('tenantDefine')->where('cart_id', $cart_id)->where('user_id', $login_user->id)->first();

            if (! $cart) {
                throw new Exception(__('lang.not_found', ['type' => 'Cart']));
            }
            if (! empty($inputs->product_id)) {
                $cart->product_product_id = $inputs->product_id;
            }

            if (! empty($inputs->quantity)) {
                $qty = (int) $inputs->quantity;
                $product = Product::where('product_id', $cart->product_product_id)->first();

                if ($product && $product->lots > 0) {
                    // Ensure the total quantity (if cumulative) or the updated quantity is a multiple of lots
                    // In update_cart, we usually overwrite the quantity.
                    if ($qty % $product->lots !== 0) {
                        throw new Exception("発注数はロット数（{$product->lots}）の倍数でお願いいたします。");
                    }
                }

                $cart->quantity = $qty;
            }

            // Tenant items - only collect fields actually present in the request to avoid overwriting existing metadata with null
            $itemsData = [];
            for ($i = 1; $i <= CartTenantDefine::total_items; $i++) {
                $key = "item_{$i}";
                if ($inputs->hasAttribute($key)) {
                    $itemsData[$key] = $inputs->$key;
                }
            }

            // For Fuji tenant, if item_1, item_2, or item_7 is updated, check if it now conflicts with another existing item
            if (current_tenant() === Tenant::FUJI->value && (isset($itemsData['item_1']) || isset($itemsData['item_2']) || isset($itemsData['item_7']))) {
                $item1 = $itemsData['item_1'] ?? ($cart->tenantDefine->item_1 ?? null);
                $item2 = $itemsData['item_2'] ?? ($cart->tenantDefine->item_2 ?? null);
                $item7 = $itemsData['item_7'] ?? ($cart->tenantDefine->item_7 ?? null);

                $existing = Cart::where('user_id', $login_user->id)
                    ->where('product_product_id', $cart->product_product_id)
                    ->where('cart_id', '!=', $cart->cart_id)
                    ->where('del_flag', Cart::STATUS_ACTIVE)
                    ->whereHas('tenantDefine', function ($q) use ($item1, $item2, $item7) {
                        $q->where('item_1', (string) $item1)
                            ->where('item_2', (string) $item2)
                            ->where('item_7', (string) $item7);
                    })
                    ->first();

                if ($existing) {
                    // Merge quantities into the existing item
                    $existing->quantity = (int) $existing->quantity + (int) $cart->quantity;
                    $existing->save();
                    $existing->tenantDefine()->update($itemsData);

                    // Soft-delete the current item as it's now merged
                    $cart->del_flag = Cart::STATUS_DELETED;
                    $cart->save();

                    // Switch to the merged item for the response
                    $cart = $existing;
                } else {
                    // No conflict, just update the current item's metadata
                    $cart->tenantDefine()->updateOrCreate(['cart_cart_id' => $cart->cart_id], $itemsData);
                    $cart->save();
                }
            } else {
                if (! empty($itemsData)) {
                    $cart->tenantDefine()->updateOrCreate(['cart_cart_id' => $cart->cart_id], $itemsData);
                }
                $cart->save();
            }

            DB::commit();
            CartCache::bump($login_user->id);

            return $cart;
        } catch (Exception $ex) {
            CartCache::bump($login_user->id);
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Delete a cart item.
     *
     * @param OrderInput \$inputs The validated request.
     * @param int \$cart_id The cart ID.
     * @return Cart|Exception
     *
     * @throws Exception
     */
    public function delete_cart(OrderInput $inputs, $cart_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $login_user = current_user();
            if (! isset($login_user) || empty($login_user)) {
                throw new Exception(__('lang.not_found', ['type' => __('lang.user')]));
            }

            DB::beginTransaction();
            // Find cart and verify ownership
            $cart = Cart::where('cart_id', $cart_id)->where('user_id', $login_user->id)->first();

            if (! $cart) {
                throw new Exception(__('lang.not_found', ['type' => 'Cart']));
            }
            $cart->del_flag = Cart::STATUS_DELETED;
            $cart->save();

            DB::commit();
            CartCache::bump($login_user->id);

            return Cart::with(['product.images.image', 'user'])
                ->where('cart_id', $cart_id)
                ->first();
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Bulk delete cart items.
     *
     * @param  OrderInput  $inputs  The validated request.
     * @param  array  $cart_ids  The cart IDs to delete.
     * @return bool|Exception
     *
     * @throws Exception
     */
    public function bulk_delete_cart(OrderInput $inputs, array $cart_ids)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $login_user = current_user();
            if (! isset($login_user) || empty($login_user)) {
                throw new Exception(__('lang.not_found', ['type' => __('lang.user')]));
            }

            if (empty($cart_ids)) {
                return true;
            }

            DB::beginTransaction();
            // Verify ownership and soft delete
            Cart::whereIn('cart_id', $cart_ids)
                ->where('user_id', $login_user->id)
                ->update(['del_flag' => Cart::STATUS_DELETED]);

            DB::commit();
            CartCache::bump($login_user->id);

            return true;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Export download cart items as ZIP containing files and CSV index.
     */
    public function exportZipDownloadCart(OrderInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        $login_user = current_user();
        if (! isset($login_user) || empty($login_user)) {
            throw new Exception(__('lang.not_found', ['type' => __('lang.user')]));
        }

        $userId = $login_user->id;

        $carts = DownloadCart::with(['product.images.image', 'product.product_categories.category1.mainCategory'])
            ->where('user_id', $userId)
            ->where('del_flag', DownloadCart::STATUS_ACTIVE)
            ->when($inputs->parent_main_category_id, function ($q) use ($inputs) {
                $q->whereHas('product.product_categories.category1', function ($q2) use ($inputs) {
                    $q2->where('product_main_category_id', $inputs->parent_main_category_id);
                });
            })
            ->get();

        if ($carts->isEmpty()) {
            throw new Exception(__('lang.cart_is_empty') ?? 'カートが空です');
        }

        $tempPath = storage_path('app/temp_dl_cart_'.uniqid().'.zip');
        $zip = new \ZipArchive;
        if ($zip->open($tempPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new Exception('ZIPファイルの作成に失敗しました');
        }

        $csvTmp = fopen('php://temp', 'r+');
        $headers = ['商品コード', '商品名', 'ファイル名', '画像名'];
        fputcsv($csvTmp, $headers);

        $disk = DISK::BACKEND->value;
        $addedFiles = [];

        foreach ($carts as $cart) {
            $product = $cart->product;
            if (! $product) {
                continue;
            }

            $productCd = $product->product_cd ?? '';
            $productName = $product->product_name ?? '';

            $hasDownloadedFile = false;

            if ($product->images) {
                foreach ($product->images as $prodImg) {
                    $image = $prodImg->image;
                    if ($image && ! empty($image->dl_file)) {
                        $filePath = $image->dl_file;
                        $fileContent = null;
                        $filename = basename($filePath);

                        // 1. Check for S3 stored files
                        if (str_starts_with($filePath, 's3::')) {
                            $s3Path = substr($filePath, 4);
                            if (Storage::disk('s3')->exists($s3Path)) {
                                $fileContent = Storage::disk('s3')->get($s3Path);
                                $filename = basename($s3Path);
                            }
                        }
                        // 2. Check for DB stored files
                        elseif (str_starts_with($filePath, 'db:')) {
                            $parts = explode('/', substr($filePath, 3), 2);
                            $id = $parts[0] ?? null;
                            $filename = $parts[1] ?? 'file_'.$id;

                            if ($id) {
                                try {
                                    $file = DB::connection('tenant_images')
                                        ->table('tenant_files')
                                        ->where('id', $id)
                                        ->first();

                                    if ($file && ! empty($file->data)) {
                                        $isPlaceholder = false;
                                        $info = @getimagesizefromstring($file->data);
                                        if ($info && $info[0] <= 1 && $info[1] <= 1) {
                                            $isPlaceholder = true;
                                        }

                                        if (! $isPlaceholder) {
                                            $fileContent = $file->data;
                                        }
                                    }
                                } catch (Throwable $e) {
                                    // Ignore DB errors
                                }
                            }
                        }
                        // 3. Check for Standard Storage files
                        else {
                            if (Storage::disk($disk)->exists($filePath)) {
                                $fileContent = Storage::disk($disk)->get($filePath);
                            }
                        }

                        if ($fileContent !== null) {
                            $zipPath = $productCd.'/'.$filename;

                            if (! array_key_exists($zipPath, $addedFiles)) {
                                $zip->addFromString($zipPath, $fileContent);
                                $addedFiles[$zipPath] = true;
                            }

                            $imageName = $image->image_filename ?? '';
                            fputcsv($csvTmp, [$productCd, $productName, $zipPath, $imageName]);
                            $hasDownloadedFile = true;
                        }
                    }
                }
            }

            if (! $hasDownloadedFile) {
                // If the product has no valid downloadable files, just list the product itself
                fputcsv($csvTmp, [$productCd, $productName, '', '']);
            }
        }

        rewind($csvTmp);
        $csvContent = stream_get_contents($csvTmp);
        fclose($csvTmp);

        $csvContentSjis = mb_convert_encoding($csvContent, 'SJIS-win', 'UTF-8');
        $zip->addFromString('cart_items_list.csv', $csvContentSjis);

        $zip->close();

        return response()->download($tempPath, 'download_cart_'.date('YmdHis').'.zip')->deleteFileAfterSend(true);
    }

    /**
     * Export cart items as CSV.
     */
    public function exportCsvCart(OrderInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        $login_user = current_user();
        if (! isset($login_user) || empty($login_user)) {
            throw new Exception(__('lang.not_found', ['type' => __('lang.user')]));
        }

        $userId = $login_user->id;
        $cartModel = new Cart;
        $csvMapping = $cartModel->csvMapping ?? [];
        $headers = array_keys($csvMapping); // JP headers
        // Fetch data BEFORE streaming to avoid DB connection loss in closure
        // Cart data is generally small enough to load into memory
        $carts = Cart::with(['product.product_categories.category1.mainCategory'])
            ->where('user_id', $userId)
            ->where('del_flag', Cart::STATUS_ACTIVE)
            ->when($inputs->parent_main_category_id, function ($q) use ($inputs) {
                // Filter by main category ID (which is on Category model, not Product directly in this case)
                // path: cart -> product -> product_categories -> category1 -> product_main_category_id
                $q->whereHas('product.product_categories.category1', function ($q2) use ($inputs) {
                    $q2->where('product_main_category_id', $inputs->parent_main_category_id);
                });
            })
            ->get();

        // Use a streamed response
        return new StreamedResponse(function () use ($carts, $csvMapping, $headers) {
            $handle = fopen('php://output', 'w');

            // Add encoding filter for SJIS
            stream_filter_append($handle, 'convert.iconv.UTF-8/SJIS-win', STREAM_FILTER_WRITE);

            $eol = "\r\n";
            $writeCsvLine = function ($handle, array $fields) use ($eol) {
                $tmp = fopen('php://temp', 'r+');
                fputcsv($tmp, $fields);
                rewind($tmp);
                $line = stream_get_contents($tmp);
                fclose($tmp);
                $line = rtrim($line, "\r\n").$eol;
                fwrite($handle, $line);
            };

            // Write Header
            if (! empty($headers)) {
                $writeCsvLine($handle, $headers);
            } else {
                // Fallback
                $writeCsvLine($handle, [
                    'cart_id', 'user_id', 'product_id', 'product_name', 'product_cd', 'quantity', 'created_at', 'updated_at',
                ]);
            }

            foreach ($carts as $cart) {
                $row = [];

                if (! empty($csvMapping)) {
                    foreach ($csvMapping as $header => $config) {
                        $col = $config['db_column'] ?? null;
                        $value = '';

                        // Special handling for virtual/relation columns
                        if ($col === 'product_name') {
                            $value = $cart->product->product_name ?? '';
                        } elseif ($col === 'product_cd') {
                            $value = $cart->product->product_cd ?? '';
                        } elseif ($col === 'product_main_category') {
                            $value = $cart->product->product_categories->category1->mainCategory->name ?? '';
                        } else {
                            // Default property access
                            $value = $cart->$col ?? '';
                        }

                        $row[] = (string) $value;
                    }
                } else {
                    // Fallback
                    $row = [
                        $cart->cart_id,
                        $cart->user_id,
                        $cart->product_product_id,
                        $cart->product->product_name ?? '',
                        $cart->product->product_cd ?? '',
                        $cart->quantity,
                        $cart->created_at,
                        $cart->updated_at,
                    ];
                }

                $writeCsvLine($handle, $row);
            }

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv; charset=Shift_JIS',
            'Content-Disposition' => 'attachment; filename*=UTF-8\'\''.rawurlencode('cart_export_'.date('Ymd_His').'.csv'),
            'Access-Control-Expose-Headers' => 'Content-Disposition',
            'Content-Transfer-Encoding' => 'binary',
        ]);
    }

    /**
     * Retrieve all cart items for the current user.
     *
     * @param OrderInput \$inputs The validated request.
     * @return LengthAwarePaginator|Exception
     *
     * @throws Exception
     */
    public function get_cart(OrderInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $mainId = $inputs->parent_main_category_id;
            // Handle "undefined" or "null" strings that might come from frontend JS interpolation
            if ($mainId === 'undefined' || $mainId === 'null' || $mainId === '') {
                $mainId = null;
            }
            $login_user = current_user();
            if (! isset($login_user) || empty($login_user)) {
                throw new Exception(__('lang.not_found', ['type' => __('lang.user')]));
            }

            $userId = $login_user->id;
            $page = request()->input('page', 1);
            $delFlag = $inputs->del_flag ?? Cart::STATUS_ACTIVE;

            $cachedCartData = CartCache::remember(
                $userId,
                "json:main:{$mainId}:del:{$delFlag}:page:{$page}",
                function () use ($inputs, $login_user, $mainId) {
                    $cart = Cart::with([
                        'product.images.image',
                        'product.product_categories' => function ($query) use ($mainId) {
                            $query
                                ->select([
                                    'pcs_id',
                                    'product_product_id',
                                    'category_id_1',
                                    'category_id_2',
                                    'category_id_3',
                                    'category_id_4',
                                    'category_id_5',
                                ])
                                ->with([
                                    'category1' => function ($query) use ($mainId) {
                                        $query
                                            ->select(['category_id', 'category_cd', 'category_name', 'category_type', 'product_main_category_id'])
                                            ->with([])
                                            ->where('product_main_category_id', '=', $mainId);
                                    },
                                    'category2' => function ($query) use ($mainId) {
                                        $query
                                            ->select(['category_id', 'category_cd', 'category_name', 'category_type', 'product_main_category_id'])
                                            ->with([])
                                            ->where('product_main_category_id', '=', $mainId);
                                    },
                                    'category3' => function ($query) use ($mainId) {
                                        $query
                                            ->select(['category_id', 'category_cd', 'category_name', 'category_type', 'product_main_category_id'])
                                            ->with([])
                                            ->where('product_main_category_id', '=', $mainId);
                                    },
                                    'category4' => function ($query) use ($mainId) {
                                        $query
                                            ->select(['category_id', 'category_cd', 'category_name', 'category_type', 'product_main_category_id'])
                                            ->with([])
                                            ->where('product_main_category_id', '=', $mainId);
                                    },
                                    'category5' => function ($query) use ($mainId) {
                                        $query
                                            ->select(['category_id', 'category_cd', 'category_name', 'category_type', 'product_main_category_id'])
                                            ->with([])
                                            ->where('product_main_category_id', '=', $mainId);
                                    },
                                    'store_groups' => function ($query) {
                                        $query->select(['pcs_id', 'product_category_pcs_id', 'store_group_store_group_id'])->with([
                                            'store_group:store_group_id,group_name,note',
                                            'store_group.stores' => function ($q) {
                                                $q->select(['store_id', 'store_group_store_group_id', 'store_name', 'del_flag'])->where(
                                                    'del_flag',
                                                    Store::STATUS_ACTIVE,
                                                ); // active stores only
                                            },
                                        ]);
                                    },
                                ]);
                        },
                        'product.cart' => function ($q) use ($login_user) {
                            $q->where('user_id', $login_user->id)->where('del_flag', Cart::STATUS_ACTIVE);
                        },
                        'product.supplier',
                        'product',
                        'product.status:product_status_id,product_status_id,product_status,type',
                        'product.depts' => function ($query) {
                            $query->select(['dept_products_id', 'product_id', 'dept_id'])->with(['dept:dept_id,dept_cd,dept_name']);
                        },
                        'product.tenantDefine' => function ($query) {
                            $query->select([
                                'product_tenant_define_id',
                                'product_product_id',
                                ...array_map(fn ($i) => "item_$i", range(1, ProductTenantDefine::total_items)),
                            ]);
                        },
                        'user',
                        'tenantDefine' => function ($query) {
                            $query->select([
                                'cart_tenant_define_id',
                                'cart_cart_id',
                                ...array_map(fn ($i) => "item_$i", range(1, CartTenantDefine::total_items)),
                            ]);
                        },
                    ])
                        ->where('user_id', $login_user->id)
                        // -------------------------------
                        // ★ Cart 自体も、このメインカテゴリの商品だけに絞る
                        // -------------------------------
                        ->whereHas('product.product_categories', function ($pcQ) use ($mainId) {
                            $pcQ->where(function ($qq) use ($mainId) {
                                foreach (range(1, 5) as $i) {
                                    $relation = "category{$i}";
                                    $qq->orWhereHas($relation, function ($relQ) use ($mainId) {
                                        $relQ->where('product_main_category_id', $mainId);
                                    });
                                }
                            });
                        });
                    // Apply conditions from OrderInput
                    if ($inputs->del_flag) {
                        $cart = $cart->where('del_flag', $inputs->del_flag);
                    } else {
                        $cart = $cart->where('del_flag', Cart::STATUS_ACTIVE);
                    }
                    $cart = $cart->orderBy('cart_id', 'ASC')->paginate(100);

                    return $cart->toArray();
                }
            );

            // Dynamically inject live price and status overriding the cached version
            if (isset($cachedCartData['data']) && ! empty($cachedCartData['data'])) {
                $productIds = [];
                foreach ($cachedCartData['data'] as $item) {
                    if (isset($item['product']['product_id'])) {
                        $productIds[] = $item['product']['product_id'];
                    }
                }

                if (! empty($productIds)) {
                    $liveProducts = Product::whereIn('product_id', array_unique($productIds))
                        ->get()
                        ->keyBy('product_id');

                    foreach ($cachedCartData['data'] as &$item) {
                        $pid = $item['product']['product_id'] ?? null;
                        if ($pid && isset($liveProducts[$pid])) {
                            $item['product']['default_price'] = $liveProducts[$pid]->default_price;
                        }
                    }
                }
            }

            return $cachedCartData;
        } catch (Exception $ex) {
            Log::error('OrderRepository get_cart Exception: '.$ex->getMessage());

            return $ex;
        }
    }

    /**
     * Retrieve all cart items for the current user.
     *
     * @param OrderInput \$inputs The validated request.
     *
     * @throws Exception
     */
    public function get_cart_count(OrderInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            // 1) Resolve main category from code
            $main_cat_code = $inputs->main_category_code;
            $main_category = $this->productMainCategoryService->show_cd($main_cat_code);

            // show_cd() might return array or model; handle both
            $main_category_id = null;
            if ($main_category) {
                if (is_array($main_category)) {
                    $main_category_id = $main_category['id'] ?? null;
                } else {
                    $main_category_id = $main_category->id ?? null;
                }
            }

            if (empty($main_category_id)) {
                // main category not found → カート 0 件
                return ['count' => 0];
            }

            // 2) Login user check
            $login_user = current_user();
            if (! $login_user) {
                throw new Exception(__('lang.not_found', ['type' => __('lang.user')]));
            }

            // 3) Base cart query
            $cart = Cart::with([
                'product.images.image',
                'product.product_categories' => function ($query) {
                    $query
                        ->select([
                            'pcs_id',
                            'product_product_id',
                            'category_id_1',
                            'category_id_2',
                            'category_id_3',
                            'category_id_4',
                            'category_id_5',
                        ])
                        ->with([
                            'category1:category_id,category_cd,category_name,category_type',
                            'category2:category_id,category_cd,category_name,category_type',
                            'category3:category_id,category_cd,category_name,category_type',
                            'category4:category_id,category_cd,category_name,category_type',
                            'category5:category_id,category_cd,category_name,category_type',
                            'store_groups' => function ($query) {
                                $query->select(['pcs_id', 'product_category_pcs_id', 'store_group_store_group_id'])->with([
                                    'store_group:store_group_id,group_name,note',
                                    'store_group.stores' => function ($q) {
                                        $q->select(['store_id', 'store_group_store_group_id', 'store_name', 'del_flag'])->where(
                                            'del_flag',
                                            Store::STATUS_ACTIVE,
                                        );
                                    },
                                ]);
                            },
                        ]);
                },
                'product.cart' => function ($q) use ($login_user) {
                    $q->where('user_id', $login_user->id)->where('del_flag', Cart::STATUS_ACTIVE);
                },
                'product.supplier',
                'product.status:product_status_id,product_status_id,product_status',
                'product.depts' => function ($query) {
                    $query->select(['dept_products_id', 'product_id', 'dept_id'])->with(['dept:dept_id,dept_cd,dept_name']);
                },
                'product.tenantDefine' => function ($query) {
                    $query->select([
                        'product_tenant_define_id',
                        'product_product_id',
                        ...array_map(fn ($i) => "item_$i", range(1, ProductTenantDefine::total_items)),
                    ]);
                },
                'user',
                'tenantDefine' => function ($query) {
                    $query->select([
                        'cart_tenant_define_id',
                        'cart_cart_id',
                        ...array_map(fn ($i) => "item_$i", range(1, CartTenantDefine::total_items)),
                    ]);
                },
            ])
                ->where('user_id', $login_user->id)

              // 4) Filter by product_main_category_id (← ここが本題)
                ->whereHas('product.product_categories', function ($q) use ($main_category_id) {
                    $q->where(function ($qq) use ($main_category_id) {
                        $qq
                            ->whereHas('category1', fn ($c) => $c->where('product_main_category_id', $main_category_id))
                            ->orWhereHas('category2', fn ($c) => $c->where('product_main_category_id', $main_category_id))
                            ->orWhereHas('category3', fn ($c) => $c->where('product_main_category_id', $main_category_id))
                            ->orWhereHas('category4', fn ($c) => $c->where('product_main_category_id', $main_category_id))
                            ->orWhereHas('category5', fn ($c) => $c->where('product_main_category_id', $main_category_id));
                    });
                });

            // 5) Apply del_flag condition from OrderInput
            if ($inputs->del_flag) {
                $cart->where('del_flag', $inputs->del_flag);
            } else {
                $cart->where('del_flag', Cart::STATUS_ACTIVE);
            }

            // 6) Count only
            $count = $cart->orderBy('cart_id', 'ASC')->count();

            return ['count' => $count];
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Retrieve all cart items for the current user.
     *
     * @param OrderInput \$inputs The validated request.
     *
     * @throws Exception
     */
    public function get_cart_id_by_product(OrderInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $login_user = current_user();
            if (! isset($login_user) || empty($login_user)) {
                throw new Exception(__('lang.not_found', ['type' => __('lang.user')]));
            }
            $cart = Cart::with([
                'product.images.image',
                'product.product_categories' => function ($query) {
                    $query
                        ->select([
                            'pcs_id',
                            'product_product_id',
                            'category_id_1',
                            'category_id_2',
                            'category_id_3',
                            'category_id_4',
                            'category_id_5',
                        ])
                        ->with([
                            'category1:category_id,category_cd,category_name,category_type',
                            'category2:category_id,category_cd,category_name,category_type',
                            'category3:category_id,category_cd,category_name,category_type',
                            'category4:category_id,category_cd,category_name,category_type',
                            'category5:category_id,category_cd,category_name,category_type',
                            'store_groups' => function ($query) {
                                $query->select(['pcs_id', 'product_category_pcs_id', 'store_group_store_group_id'])->with([
                                    'store_group:store_group_id,group_name,note',
                                    'store_group.stores' => function ($q) {
                                        $q->select(['store_id', 'store_group_store_group_id', 'store_name', 'del_flag'])->where(
                                            'del_flag',
                                            Store::STATUS_ACTIVE,
                                        ); // active stores only
                                    },
                                ]);
                            },
                        ]);
                },
                'product.cart' => function ($q) use ($login_user) {
                    $q->where('user_id', $login_user->id)->where('del_flag', Cart::STATUS_ACTIVE);
                },
                'product.supplier',
                'product.status:product_status_id,product_status_id,product_status',
                'product.depts' => function ($query) {
                    $query->select(['dept_products_id', 'product_id', 'dept_id'])->with(['dept:dept_id,dept_cd,dept_name']);
                },
                'product.tenantDefine' => function ($query) {
                    $query->select([
                        'product_tenant_define_id',
                        'product_product_id',
                        ...array_map(fn ($i) => "item_$i", range(1, ProductTenantDefine::total_items)),
                    ]);
                },
                'user',
                'tenantDefine' => function ($query) {
                    $query->select([
                        'cart_tenant_define_id',
                        'cart_cart_id',
                        ...array_map(fn ($i) => "item_$i", range(1, CartTenantDefine::total_items)),
                    ]);
                },
            ])->where('user_id', $login_user->id);
            // Apply conditions from OrderInput
            if ($inputs->del_flag) {
                $cart = $cart->where('del_flag', $inputs->del_flag);
            } else {
                $cart = $cart->where('del_flag', Cart::STATUS_ACTIVE);
            }
            if ($inputs->product_id) {
                $cart = $cart->where('product_product_id', '=', $inputs->product_id);
            }
            $cart = $cart->orderBy('cart_id', 'ASC')->get();

            return $cart;
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Convert the current user's cart to an order.
     *
     * @param  OrderInput  $input  The validated request.
     * @return array|Exception Returns the created order data or exception on failure.
     *
     * @throws Exception
     */
    public function cart_to_order(OrderInput $input)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (empty($input->submission_token)) {
            throw new Exception('Cart submission_token missing.');
        }

        $cacheKey = current_tenant().'-'.$input->submission_token;

        // Acquire idempotency lock; only block in production
        $lockAcquired = Cache::add($cacheKey, true, Carbon::now()->addMinutes(5));
        if (App::environment('production') && ! $lockAcquired) {
            // Only here we claim "already processed"
            throw new Exception('このカートは処理済みです。');
        }

        // Shared-account lock (prevents multiple users confirming at once)
        $confirmLockKey = null;
        $confirmLockAcquired = false;

        try {
            $login_user = current_user();
            if (! $login_user) {
                throw new Exception(__('lang.not_found', ['type' => __('lang.user')]));
            }

            // Lock scope: tenant + store + main category
            // TTL protects against dead locks if the process crashes.
            $storeId = $input->store_id ?? null;
            $mainCategoryId = $input->parent_main_category_id ?? null;
            if (! empty($storeId)) {
                $confirmLockKey = implode(':', [
                    'order_confirm_lock',
                    current_tenant(),
                    (string) $storeId,
                    (string) ($mainCategoryId ?? '0'),
                ]);
                $confirmLockAcquired = Cache::add(
                    $confirmLockKey,
                    (string) ($login_user->id ?? ''),
                    Carbon::now()->addMinutes(2),
                );
                if (! $confirmLockAcquired) {
                    throw new Exception('他のユーザーが発注確定処理中です。しばらくしてから再度お試しください。', 409);
                }
            }

            // Build a fresh OrderInput for store()
            $storeInput = new OrderInput;
            $storeInput->submission_token = $input->submission_token;
            $storeInput->order_date = Carbon::now();
            $storeInput->title = $input->title ?? 'カートからの発注';
            $storeInput->total_tax = $input->total_tax;

            $storeInput->over_budget = $input->over_budget;

            $storeInput->limit_budget = $input->limit_budget;

            // Resolve DEFAULT_TAX from TenantContext → hydrate model → set tax_id
            $taxArray = TenantContext::get(TenantContextKey::DEFAULT_TAX->value);
            if (is_array($taxArray)) {
                $firstTax = new Tax;
                $firstTax->forceFill($taxArray);
                $firstTax->exists = true;
                $storeInput->tax_id = $firstTax->tax_id ?? null;
            }

            $storeInput->delivery_slip_id = $input->delivery_slip_id ?? '-';

            // BUGFIX: use $input, not $inputs
            $status_id = $input->status_id ?? 1;
            $storeInput->status_id = $status_id;

            $storeInput->will_do_posting = false;
            $storeInput->remarks = $input->remarks ?? '';
            $storeInput->free_items = $input->free_items ?? [];

            // copy free_items to top-level keys if needed
            foreach ($input->free_items ?? [] as $key => $val) {
                $storeInput->$key = $val;
            }

            // Summary → costs/units
            $storeInput->estimate_product_cost = $input->summary['totalSubtotalSum'] ?? 0;
            $storeInput->total_product_cost = $input->summary['totalSubtotalSum'] ?? 0;
            $storeInput->store_total_unit = $input->summary['totalItemCount'] ?? 0;

            // Deadlines
            $storeInput->data_register_end_date = Carbon::now()
                ->addDays(TenantContext::get(TenantContextKey::ORDER_DATA_REGISTER_END_DATE->value))
                ->toDateString();
            $storeInput->final_approval_date = Carbon::now()
                ->addDays(TenantContext::get(TenantContextKey::ORDER_FINAL_APPROVAL_DATE->value))
                ->toDateString();

            // Stores
            if (! empty($input->store_id)) {
                $storeInput->store_id = $input->store_id;
            }
            if (! empty($input->deliver_store_id)) {
                $storeInput->deliver_store_id = $input->deliver_store_id;
            }

            // --- Build products_data from live Cart rows ---

            // Step 1: collect cartIds
            $cartIds = [];
            foreach ($input->carts ?? [] as $cart) {
                foreach ($cart['products'] ?? [] as $product) {
                    if (! empty($product['cartId'])) {
                        $cartIds[] = $product['cartId'];
                    }
                }
            }
            $cartIds = array_values(array_unique($cartIds));

            if (empty($cartIds)) {
                // Nothing to process
                throw new Exception('カートに商品がありません。');
            }

            // Step 2: fetch rows (no lockForUpdate here since no surrounding transaction)
            $cartRows = Cart::with(['product', 'tenantDefine'])->whereIn('cart_id', $cartIds)->get();

            if ($cartRows->count() !== count($cartIds)) {
                // Likely already deleted/processed
                throw new Exception('発注済みです。');
            }
            // Prefer supplier from supplier_store_group_has_product mapping when available.
            // Fallback to product.supplier_supplier_id for backward compatibility.
            $productIdsForSupplierResolution = $cartRows
                ->pluck('product_product_id')
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();
            $supplierByProductFromGroupMap = [];
            if (! empty($productIdsForSupplierResolution)) {
                $currentUserStoreIds = StoreHasUser::query()
                    ->where('user_id', (int) ($login_user->id ?? 0))
                    ->where('del_flag', StoreHasUser::STATUS_ACTIVE)
                    ->pluck('store_store_id')
                    ->map(fn ($id) => (int) $id)
                    ->filter(fn ($id) => $id > 0)
                    ->unique()
                    ->values()
                    ->all();

                $supplierRows = SupplierStoreGroupHasProduct::query()
                    ->select(['ssghp_id', 'product_id', 'supplier_store_group_id'])
                    ->with([
                        'supplierStoreGroup' => function ($q) {
                            $q->select(['supplier_store_group_id', 'supplier_supplier_id', 'del_flag'])
                                ->with([
                                    'storeAssignments' => function ($sq) {
                                        $sq->select(['supplier_store_group_store_id', 'supplier_store_group_id', 'store_store_id', 'del_flag'])
                                            ->where('del_flag', SupplierStoreGroupHasStore::STATUS_ACTIVE);
                                    },
                                ]);
                        },
                    ])
                    ->whereIn('product_id', $productIdsForSupplierResolution)
                    ->where('del_flag', Supplier::STATUS_ACTIVE)
                    ->whereHas('supplierStoreGroup', function (Builder $q) {
                        $q->where('del_flag', Supplier::STATUS_ACTIVE);
                    })
                    ->orderBy('ssghp_id', 'asc')
                    ->get();

                if ($supplierRows->isEmpty()) {
                    foreach ($cartRows as $cartRow) {
                        if (! $cartRow->product) {
                            continue;
                        }
                        $pid = (int) ($cartRow->product_product_id ?? 0);
                        $sid = (int) ($cartRow->product->supplier_supplier_id ?? 0);
                        if ($pid <= 0 || $sid <= 0) {
                            continue;
                        }
                        $supplierByProductFromGroupMap[$pid] = $sid;
                    }
                } else {
                    $rowsByProductId = $supplierRows->groupBy(fn ($row) => (int) ($row->product_id ?? 0));

                    foreach ($productIdsForSupplierResolution as $pid) {
                        $pid = (int) $pid;
                        if ($pid <= 0 || isset($supplierByProductFromGroupMap[$pid])) {
                            continue;
                        }

                        $candidates = $rowsByProductId->get($pid, collect());
                        if ($candidates->isEmpty()) {
                            continue;
                        }

                        $resolved = false;

                        // ADMIN users can order any product regardless of store group assignment
                        if (has_permission([Permission::ADMIN])) {
                            $sid = (int) ($candidates->first()?->supplierStoreGroup?->supplier_supplier_id ?? 0);
                            if ($sid > 0) {
                                $supplierByProductFromGroupMap[$pid] = $sid;
                                $resolved = true;
                            }
                        }

                        if (! $resolved) {
                            foreach ($candidates as $row) {
                                $sid = (int) ($row->supplierStoreGroup?->supplier_supplier_id ?? 0);
                                if ($sid <= 0) {
                                    continue;
                                }

                                $groupStoreIds = collect($row->supplierStoreGroup?->storeAssignments ?? [])
                                    ->map(fn ($a) => (int) ($a->store_store_id ?? 0))
                                    ->filter(fn ($id) => $id > 0)
                                    ->unique()
                                    ->values()
                                    ->all();

                                $isAllowed = ! empty(array_intersect($groupStoreIds, $currentUserStoreIds));
                                if (! $isAllowed) {
                                    continue;
                                }

                                $supplierByProductFromGroupMap[$pid] = $sid;
                                $resolved = true;
                                break;
                            }
                        }

                        if (! $resolved) {
                            throw new Exception('この商品は現在のユーザーに許可されていません。');
                        }
                    }
                }
            }
            $cartProductsMap = [];
            foreach ($cartRows as $cartRow) {
                if ($cartRow->product) {
                    $productId = (int) ($cartRow->product_product_id ?? 0);
                    $resolvedSupplierId = (int) ($supplierByProductFromGroupMap[$productId] ?? ($cartRow->product->supplier_supplier_id ?? 0));
                    $cartProductsMap[$cartRow->cart_id] = [
                        'product_product_id' => $cartRow->product_product_id,
                        'supplier_supplier_id' => $resolvedSupplierId,
                        'default_price' => (float) ($cartRow->product->default_price ?? 0),
                        // ✅ ADD: Product snapshot fields to capture at order time
                        'product_name' => $cartRow->product->product_name,
                        'product_cd' => $cartRow->product->product_cd ?? '',
                        'supplier_name' => $cartRow->product->supplier?->supplier_name ?? '',
                        'size' => $cartRow->size,
                        'cart_tenant_define' => $cartRow->tenantDefine ? $cartRow->tenantDefine->toArray() : [],
                    ];
                }
            }

            // Step 3: assemble products_data
            $productsData = [];
            // Collect all product IDs in one go
            $productIds = [];

            foreach ($input->carts ?? [] as $cart) {
                foreach ($cart['products'] ?? [] as $product) {
                    $cid = $product['cartId'] ?? null;
                    if (! $cid || ! isset($cartProductsMap[$cid])) {
                        continue;
                    }

                    $info = $cartProductsMap[$cid];
                    $productIds[] = $info['product_product_id'];
                }
            }

            // Remove duplicates to minimize query load
            $productIds = array_unique($productIds);

            // Bulk check for deleted products
            // Find NOT_ORDERABLE products in one query.
            // Example for Postgres JSONB with keys like {"ORDERABLE": false}
            // Retrieve all products that are NOT orderable via related status JSON
            $blocked = Product::query()
                ->whereIn('product_id', $productIds)
                ->where(function ($q) {
                    // 1) Product itself is logically deleted
                    $q->where('del_flag', true)

                      // 2) Or status says NOT orderable (ORDERABLE false or missing)
                        ->orWhereHas('status', function ($qq) {
                            // JSONB: COALESCE to treat missing ORDERABLE as false
                            $qq->whereRaw("COALESCE((type ->> 'ORDERABLE')::boolean, false) = false");
                        });
                })
              // keep payload tight; still available for messaging
                ->with(['status:product_status_id,product_status,type'])
                ->get(['product_id', 'product_name', 'product_status_product_status_id', 'del_flag']);

            if ($blocked->isNotEmpty()) {
                // Optional: include reason per item
                $list = $blocked
                    ->map(function ($p) {
                        $reason = $p->del_flag ? '削除フラグ' : '発注不可（ORDERABLE=false）';

                        return "{$p->product_name} (ID:{$p->product_id}, {$reason})";
                    })
                    ->implode(', ');

                throw new Exception('カート内に発注できない商品が含まれています。');
            }

            $deliverStoreId = (int) ($input->deliver_store_id ?? 0);
            if ($deliverStoreId > 0 && $productIds !== []) {
                $allowedForDeliverStore = ProductDeliveryDestinationStoreGroupGate::allowedSupplierStoreGroupIdsForStores(
                    [$deliverStoreId],
                );
                $blockedByDestination = ProductDeliveryDestinationStoreGroupGate::queryProductsBlockedForDestinationGroups(
                    array_values($productIds),
                    $allowedForDeliverStore,
                )
                    ->get(['product_id', 'product_name']);
                if ($blockedByDestination->isNotEmpty()) {
                    throw new Exception(
                        '納品先店舗の納品先店舗グループに含まれない商品がカートに含まれています。商品マスタの納品先設定を確認してください。',
                    );
                }
            }

            if ($blocked->isNotEmpty()) {
                $list = $blocked->map(fn ($p) => "{$p->product_name} (ID:{$p->product_id})")->implode(', ');
                throw ValidationException::withMessages([
                    'products' => ['カート内に発注できない商品が含まれています。', "対象: {$list}"],
                ]);
            }

            // ✅ Continue building productsData after validation passes.
            // Use payload subtotal when present; otherwise compute from product default_price so 発注単価/小計 are not 0.
            $productsData = [];
            foreach ($input->carts ?? [] as $cart) {
                foreach ($cart['products'] ?? [] as $product) {
                    $cid = $product['cartId'] ?? null;
                    if (! $cid || ! isset($cartProductsMap[$cid])) {
                        continue;
                    }

                    $info = $cartProductsMap[$cid];
                    $qty = (int) ($product['quantity'] ?? 1);
                    if ($qty <= 0) {
                        $qty = 1;
                    }
                    $payloadSubtotal = (float) ($product['subtotal'] ?? 0);
                    $unitPrice = (float) ($info['default_price'] ?? 0);
                    $subtotal = $payloadSubtotal > 0
                        ? $payloadSubtotal
                        : ($unitPrice * $qty);
                    $productsData[] = [
                        'product_product_id' => $info['product_product_id'],
                        'supplier_supplier_id' => $info['supplier_supplier_id'],
                        'delivery_date' => $this->normalizeStrictLineDate(
                            $product['deliveryDate'] ?? null,
                            (int) ($info['product_product_id'] ?? 0),
                            '納品希望日',
                        ),
                        'quantity' => $qty,
                        'price' => $unitPrice,  // ✅ ADD: Capture price at order time
                        'delivery_slip_id' => $product['delivery_slip_id'] ?? ($input->delivery_slip_id ?? '-'),
                        'cart_tenant_define' => array_merge(
                            $info['cart_tenant_define'], // DB snapshot
                            $product,                    // root-level request params (e.g. item_8)
                            is_array($product['cart_tenant_define'] ?? null) ? $product['cart_tenant_define'] : [] // nested request params
                        ),
                        'status_name' => '',
                        // ✅ ADD: Product snapshot fields to capture at order time
                        'product_name' => $info['product_name'],
                        'product_cd' => $info['product_cd'],
                        'supplier_name' => $info['supplier_name'],
                        'size' => $info['size'],
                        'subtotal' => $subtotal,
                        'total' => $product['total'] ?? $subtotal,
                        'tax' => $product['tax'] ?? 0,
                    ];
                }
            }

            if (empty($productsData)) {
                throw new Exception('カート内の商品情報を取得できませんでした。');
            }

            $storeInput->products_data = $productsData;
            $storeInput->parent_main_category_id = $input->parent_main_category_id;
            // --- Create order (store() manages its own transaction) ---
            $result = $this->store($storeInput);
            if ($result instanceof Exception) {
                // Normalize to throw for unified error handling
                throw $result;
            }

            // --- Post-success cleanup: mark carts deleted ---
            // (Keep this separate from store()’s transaction)
            DB::table((new Cart)->getTable())
                ->whereIn('cart_id', $cartIds)
                ->update(['del_flag' => Cart::STATUS_DELETED]);

            CartCache::bump($login_user->id);

            // Success path: keep the token until TTL, or clear it if you prefer immediate re-posts:
            // Cache::forget($cacheKey);

            return $result;
        } catch (Exception $ex) {
            // IMPORTANT: if it wasn't a duplicate-lock failure, allow retry
            Cache::forget($cacheKey);
            // Rollback only if you explicitly began a transaction here (we did not)
            // DB::rollBack(); // not needed since we didn't begin here

            // Re-throw the original error (don’t mask as “processed”)
            throw $ex;
        } finally {
            if ($confirmLockAcquired && $confirmLockKey) {
                try {
                    Cache::forget($confirmLockKey);
                } catch (Throwable $e) {
                    // ignore
                }
            }
        }
    }

    /**
     * 発注のクローンを作成します（入口メソッド）。
     *
     * 優先順位は以下の通りで新しいステータスIDを決定します:
     *  1) $input->status_id（nullでなければ）
     *  2) TenantContext::get(ORDER_STATUS)（nullでなければ）
     *  3) 既定値 1
     *
     * 取得した注文IDを元に {@see self::cloneOrderBasic()} を呼び出し、
     * クローンした新規注文のIDを返します。
     *
     * @param  OrderInput  $input  クローン元の注文情報を含む入力DTO（最低限 order_id が必要）
     * @return array{order_id:int}|Exception 成功時: ['order_id' => 新規注文ID] / 失敗時: 捕捉した例外インスタンス
     */
    public function cloneOrder(OrderInput $input)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $order_id = $input->order_id;
        $statusIds = $inputs->status_id ?? 1;
        $cloned = $this->cloneOrderBasic($order_id, $statusIds);

        return $cloned;
    }

    /**
     * 発注のコア・クローン処理。
     *
     * トランザクション内で以下のエンティティ/関連をクローンします:
     *  - Orders: タイトルにサフィックスを付与（任意）、first/final 了承日をリセット、作成者(user_id)を現在ユーザーに設定
     *  - order_has_stores: 「配達あり/なし」双方（order_has_stores + order_has_stores_delivery）を統合し、
     *                      必要カラムのみを createMany() で作成（重複はstore_id+store_delivery+addressで排除）
     *  - tenantDefine: 既存定義を order_order_id を差し替えて upsert
     *  - products: ピボット（product_product_id, delivery_date, quantity, status_status_id）のみ複製
     *  - posting_areas: ピボット（posting_area_posting_area_id, posting_count）のみ複製
     *  - invoices: 新規 Invoice を生成し、マッピング行（delivery_slip_id, invoice_invoice_id, del_flag,
     *             ※存在する場合 product_product_id）を createMany()
     *  - order_has_status: 引数 $customStatusId が指定されていれば 1 行追加
     *
     * 扱わないもの（クリーンコピーのため）:
     *  - approval_users（承認履歴）はコピーしません
     *
     * @param  int  $sourceOrderId  クローン元の注文ID
     * @param  int|null  $customStatusId  クローン後に付与するステータスID（任意）
     * @param  string|null  $titleSuffix  タイトル末尾へ付与するサフィックス（既定: " (コピー)"）
     * @return array{order_id:int}|Exception 成功時: ['order_id' => 新規注文ID] / 失敗時: 捕捉した例外インスタンス
     *
     * @see Order
     * @see Invoice
     * @see TenantContext
     *
     * @uses \Illuminate\Support\Arr
     * @uses \Illuminate\Support\Facades\DB
     */
    public function cloneOrderBasic(int $sourceOrderId, ?int $customStatusId = null, ?string $titleSuffix = ' (コピー)')
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $input = new OrderInput;
            $input->order_id = $sourceOrderId;
            $order = $this->show($input, current_tenant(), $sourceOrderId);
            $order_dst = $order->replicate();
            if ($titleSuffix) {
                $order_dst->title = rtrim(($order->order_no ?? '発注').$titleSuffix);
            }
            $order_dst->data_register_end_date = Carbon::now()->addDays(7)->toDateString();
            $order_dst->final_approval_date = Carbon::now()->addDays(14)->toDateString();

            $order_dst->user_id = current_user()->id ?? 1;
            $order_dst->save();
            // ---- order_has_stores (includes deliver + non-deliver) ----
            $storesPayload = collect($order->order_has_stores ?? collect())
                ->merge($order->order_has_stores_delivery ?? collect())
                ->map(fn ($m) => Arr::only($m->getAttributes(), ['store_store_id', 'del_flag', 'store_delivery', 'address']))
                ->unique(
                    fn ($row) => ($row['store_store_id'] ?? '-').
                      '|'.
                      (int) ($row['store_delivery'] ?? 0).
                      '|'.
                      ($row['address'] ?? ''),
                )
                ->values()
                ->all();

            if ($storesPayload) {
                $order_dst->order_has_stores()->createMany($storesPayload);
            }

            if ($order->tenantDefine) {
                $define = Arr::except($order->tenantDefine->getAttributes(), [
                    'order_order_id',
                    'created_at',
                    'updated_at',
                    'id',
                    'order_tenant_define_id',
                ]);
                $order_dst->tenantDefine()->updateOrCreate(['order_order_id' => $order_dst->order_id], $define);
            }
            // ---- products (copy pivot rows only; NO inventory changes) ----
            if ($order->products && $order->products->isNotEmpty()) {
                $productsPayload = $order->products
                    ->map(function ($m) {
                        // keep the fields you originally insert in store()
                        return Arr::only($m->getAttributes(), [
                            'product_product_id',
                            'delivery_date',
                            'quantity',
                            'supplier_supplier_id',
                            'supplier_name',
                            'product_name',
                            'product_cd',
                            'size',
                            'lots',
                            'category_name',
                            'parent_category_name',
                            'price',
                            // 'status_status_id',
                        ]);
                    })
                    ->values()
                    ->all();

                if (! empty($productsPayload)) {
                    $order_dst->products()->createMany($productsPayload);
                }
            }

            // ---- posting_areas ----
            if ($order->posting_areas && $order->posting_areas->isNotEmpty()) {
                $postingPayload = $order->posting_areas
                    ->map(function ($m) {
                        return Arr::only($m->getAttributes(), ['posting_area_posting_area_id', 'posting_count']);
                    })
                    ->values()
                    ->all();

                if (! empty($postingPayload)) {
                    $order_dst->posting_areas()->createMany($postingPayload);
                }
            }

            // ---- invoices (optional fresh clones) ----
            if ($order->invoices && $order->invoices->isNotEmpty()) {
                $invoiceLinksPayload = [];

                foreach ($order->invoices as $link) {
                    // Create a brand-new invoice record (do NOT reuse old invoice_id)
                    $newInvoice = new Invoice;
                    $newInvoice->delivery_delivery_id = optional($link->invoice)->delivery_delivery_id ?? 0;
                    $newInvoice->invoice_cd = Invoice::generateInvoiceCode();
                    $newInvoice->del_flag = Invoice::STATUS_ACTIVE;
                    $newInvoice->save();

                    // Copy the mapping row fields; include product_product_id if it exists
                    $row = [
                        'delivery_slip_id' => $link->delivery_slip_id ?? '-',
                        'invoice_invoice_id' => $newInvoice->invoice_id,
                        'del_flag' => Order::STATUS_ACTIVE,
                    ];
                    if (array_key_exists('product_product_id', $link->getAttributes())) {
                        $row['product_product_id'] = $link->product_product_id;
                    }
                    $invoiceLinksPayload[] = $row;
                }

                if ($invoiceLinksPayload) {
                    $order_dst->invoices()->createMany($invoiceLinksPayload);
                }
            }
            // Optional logging hooks (match your project’s pattern)
            if (method_exists($this, 'addRecentActivity')) {
                $this->addRecentActivity("発注 #{$sourceOrderId} を複製しました");
            }
            if (method_exists($this, 'addLog')) {
                $this->addLog($order_dst, ['descriptions' => "発注 #{$sourceOrderId} を複製しました。"]);
            }
            // ---- statuses: only if you explicitly pass a custom status id ----
            if (! is_null($customStatusId)) {
                $order_dst->order_has_status()->create([
                    'status_status_id' => (int) $customStatusId,
                    'del_flag' => false,
                ]);
            }
            DB::commit();
            $inputs = new OrderInput;
            $order_data = $this->show($inputs, current_tenant(), $order_dst->order_id);

            return $order_data;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Persist approve/reject for an order. Called from OrderJson (direct approve API) and from cart_to_order.
     * Returns { order_data, order } so the converter can skip re-loading the order.
     */
    public function approve_reject(OrderInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            $items = is_array($inputs->items) ? $inputs->items : [];
            $order_id = $inputs->id;
            $remarks = $inputs->remarks;
            $user = current_user();
            $process_type = $inputs->process_type;

            // Resolve user type by priority (your existing helper)
            $userType = $this->getUserPriorityRole();

            // Flags
            $delivery_confirm = false;
            if ($process_type === 'delivery') {
                $delivery_confirm = true;
            }
            // if ($process_type === 'approval') {
            //   $process_type = null;
            // }

            // Default (fallback) status id
            $statusId = 1;

            $results = [];
            $admin_permission = has_any_permission([Permission::SUPPLIER, Permission::ADMIN]);

            // Load order + workflow
            $order = Order::with(['order_has_stores', 'order_has_status', 'mainCategory.workflow.steps'])->findOrFail(
                $order_id,
            );

            $orderStoreIds = $order->order_has_stores->pluck('store_store_id')->toArray();

            // Workflow step info for this user role
            $work_flow_step = $this->getApproveFieldValueByProcessType(
                $order->mainCategory->workflow->toArray(),
                $userType,
                $process_type,
            );

            // Only for DELIVERY: determine partial shipment from the CURRENT items payload only
            $payloadRejected = false;
            if ($process_type === 'delivery') {
                $rejectLabel = (string) ($work_flow_step['step_field_value_reject'] ?? '');
                foreach ($items as $it) {
                    $lineStatusName = (string) ($it['status_name'] ?? '');
                    if ($rejectLabel !== '' && $lineStatusName === $rejectLabel) {
                        $payloadRejected = true;
                        break;
                    }
                }
            }

            // Batch load products used in items
            $productIds = array_values(array_filter(array_map(fn ($r) => $r['product_id'] ?? null, $items)));
            $products = Product::whereIn('product_id', $productIds)->get()->keyBy('product_id');

            // Batch load existing OrderHasProduct for this order (avoids N+1 in reduced-cost check)
            $existingOrderHasProducts = OrderHasProduct::where('order_order_id', $order_id)
                ->get()
                ->keyBy('product_product_id');

            // Supplier info (for invoice rules)
            $suppliers = Supplier::where('supplier_id', $user->supplier_supplier_id ?? 0)->first();

            // ===== Counters to compute ORDER-level status =====
            $totalCount = 0;
            $approvedCount = 0;
            $rejectedCount = 0;

            // For reduced total calculation
            $reducedProductIds = [];
            $totalReducedCost = 0;

            // Status per order (computed after loop)
            $orderOverallStatusName = '承認'; // default
            $approval_user_type = '';
            $invoiceBySupplier = []; // supplier_id => Invoice

            // ===== Update each OrderHasProduct + OrderHasInvoice =====
            foreach ($items as $item) {
                $pid = $item['product_id'] ?? null;
                if (! $pid) {
                    continue;
                }

                $product = $products->get($pid);
                if (! $product) {
                    continue;
                }

                $totalCount++;

                // Determine per-line rejected based on workflow reject label
                $lineStatusName = (string) ($item['status_name'] ?? '');
                $isRejectedLine = false;

                if (
                    isset($work_flow_step['step_field_value_reject']) &&
                    $work_flow_step['step_field_value_reject'] === $lineStatusName
                ) {
                    $isRejectedLine = true;
                }

                if ($isRejectedLine) {
                    $rejectedCount++;
                } else {
                    $approvedCount++;
                }

                $confirmedDeliveryDate = $this->normalizeStrictLineDate(
                    $item['confirmed_delivery_date'] ?? null,
                    (int) $pid,
                    '確定納品日',
                );

                // Per-line update payload
                $data = [
                    'quantity' => $item['qty'] ?? 0,
                    'confirmed_delivery_date' => $confirmedDeliveryDate,
                    'status_name' => $lineStatusName,
                    'rejected' => $isRejectedLine,
                    'deliver_confirmed' => false,
                ];

                // ===== role flags (per line) =====
                if ($userType === 'hq_manager') {
                    $data['hq_confirmed'] = true;
                    $approval_user_type = 'hq';
                }
                if ($userType === 'supplier') {
                    $data['supplier_confirmed'] = true;
                    $approval_user_type = 'supplier';
                }
                if ($userType === 'store_manager') {
                    $data['store_manager_confirmed'] = true;
                    $approval_user_type = 'store_manager';
                }

                // Delivery flow: mark delivered per line
                if ($process_type === 'delivery') {
                    $data['deliver_confirmed'] = true;
                    $approval_user_type = 'delivery';
                }

                // ===== invoice payload =====
                $inv_data = [];

                if ($suppliers) {
                    $delivery_date = ! empty($confirmedDeliveryDate) ? Carbon::parse($confirmedDeliveryDate) : null;

                    // FIX: was $prod; should be $product
                    $closingDay = $product?->effective_billing_closing_day ?? ($suppliers?->billing_closing_day ?? null);
                    $rule = $product?->effective_billing_rule ?? ($suppliers?->billing_rule ?? null);

                    $monthOffset = is_array($rule) ? $rule['month_offset'] ?? null : null;
                    $ruleDay = is_array($rule) ? $rule['day'] ?? null : null;

                    if ($delivery_date) {
                        $calc = $this->calcBillingFromRule($delivery_date, $closingDay, $monthOffset, $ruleDay);
                        $inv_data['billing_date'] = isset($calc['accounting_date'])
                          ? $calc['accounting_date']->format('Y-m-d')
                          : null;
                        $inv_data['billing_target_month'] = $calc['accounting_target_month'] ?? null;
                        $inv_data['billing_closing_day'] = $calc['closing_day'] ?? null;
                        $inv_data['billing_rule'] = $calc['rule'] ?? null;

                        $inv_data['accounting_date'] = isset($calc['accounting_date'])
                          ? $calc['accounting_date']->format('Y-m-d')
                          : null;
                        $inv_data['accounting_target_month'] = $calc['accounting_target_month'] ?? null;
                        $inv_data['accounting_closing_day'] = $calc['closing_day'] ?? null;
                        $inv_data['accounting_rule'] = $calc['rule'] ?? null;
                    }
                }

                // Delivery meta
                $rawSlip = $item['delivery_slip_id'] ?? null;

                // Postgres int columns cannot store '-'.
                // Treat '-', '', 0 as "not provided" => null (or 0 if you prefer).
                $inv_data['delivery_slip_id'] =
                    ($rawSlip === '-' || $rawSlip === '' || $rawSlip === null)
                        ? null
                        : (int) $rawSlip;

                $inv_data['delivery_delivery_id'] = $item['delivery_id'] ?? 0;
                $inv_data['delivery_time_delivery_time_id'] = $item['delivery_time_id'] ?? 0;

                // ===== Reduced total logic (only when rejected) =====
                if ($isRejectedLine) {
                    $data['total_cost_reduced'] = true;
                    $reducedProductIds[] = $pid;

                    // Use pre-loaded existing line (avoids N+1)
                    $existingLine = $existingOrderHasProducts->get($pid);

                    if ($existingLine && ! $existingLine->total_cost_reduced) {
                        // Reduce FULL line amount: quantity × unit price
                        $lineQty = (int) ($existingLine->quantity ?? 0);
                        $unitPrice = (float) ($existingLine->price ?? 0);
                        $lineTotal = $lineQty > 0 ? $lineQty * $unitPrice : $unitPrice;

                        $totalReducedCost += $lineTotal;
                    }
                }
                // ===== FIX #2: create / attach invoice =====
                $supplierId =
                    (int) ($user->supplier_supplier_id ?? 0) > 0
                        ? (int) $user->supplier_supplier_id
                        : (int) ($product->supplier_supplier_id ?? 0);

                if ($supplierId > 0) {

                    if (! isset($invoiceBySupplier[$supplierId])) {
                        $invoice = new Invoice;
                        $invoice->supplier_supplier_id = $supplierId;
                        $invoice->delivery_delivery_id = (int) ($item['delivery_id'] ?? 0) ?: null;
                        $invoice->invoice_cd = Invoice::generateInvoiceCode();
                        $invoice->del_flag = Invoice::STATUS_ACTIVE;
                        $invoice->save();

                        $invoiceBySupplier[$supplierId] = $invoice;
                    }

                    $inv_data['invoice_invoice_id'] = $invoiceBySupplier[$supplierId]->invoice_id;
                } else {
                    $inv_data['invoice_invoice_id'] = null;
                }

                // Save line
                OrderHasProduct::updateOrCreate(
                    [
                        'order_order_id' => $order->order_id,
                        'product_product_id' => $pid,
                    ],
                    $data,
                );

                // Save invoice line
                OrderHasInvoice::updateOrCreate(
                    [
                        'order_order_id' => $order->order_id,
                        'product_product_id' => $pid,
                    ],
                    $inv_data,
                );
            }

            // ===== Apply Order Cost Reductions AFTER updating lines (single block, tax loaded once) =====
            if ($totalReducedCost > 0) {
                $newProductCost = max(0, (float) ($order->total_product_cost ?? 0) - (float) $totalReducedCost);
                $newEstimateProductCost = max(0, (float) ($order->estimate_product_cost ?? 0) - (float) $totalReducedCost);

                $taxModel = $this->getTaxModel($order->tax_tax_id ?? 0);

                $actualSubtotal = $newProductCost +
                    (float) ($order->posting_cost ?? 0) +
                    (float) ($order->printing_cost ?? 0) +
                    (float) ($order->delivery_cost ?? 0);
                $actualTaxBreakdown = $this->calc($actualSubtotal, $taxModel);

                $estimateSubtotal = $newEstimateProductCost +
                    (float) ($order->estimate_posting_cost ?? 0) +
                    (float) ($order->estimate_printing_cost ?? 0) +
                    (float) ($order->estimate_delivery_cost ?? 0);
                $estimateTaxBreakdown = $this->calc($estimateSubtotal, $taxModel);

                Order::where('order_id', $order->order_id)->update([
                    'total_product_cost' => $newProductCost,
                    'estimate_product_cost' => $newEstimateProductCost,
                    'total_cost' => $actualTaxBreakdown['total'],
                    'total_tax' => $actualTaxBreakdown['tax'],
                    'total_estimate_cost' => $estimateTaxBreakdown['total'],
                ]);

                // used_monthly_price will be recalculated by periodic job
            }

            // ===== Decide ORDER-level status_name ONCE (fix) =====
            // Partial status: step_field_value_partial stores status ID (string) or legacy label; resolve ID → name when numeric
            $stepType = (string) ($work_flow_step['step_type'] ?? '');
            $partialRaw = $work_flow_step['step_field_value_partial'] ?? '';
            $partialRaw = (string) $partialRaw;
            if ($partialRaw !== '' && is_numeric($partialRaw) && (int) $partialRaw > 0) {
                $partialLabel = Status::where('status_id', (int) $partialRaw)->value('status') ?? ($stepType === 'delivery' ? '出荷一部承認' : '一部承認');
            } elseif ($partialRaw !== '') {
                $partialLabel = $partialRaw;
            } else {
                $partialLabel = $stepType === 'delivery' ? '出荷一部承認' : '一部承認';
            }

            // All flows: use this step's approve/reject/partial (each step has its own)
            if ($totalCount > 0 && $rejectedCount === $totalCount) {
                $orderOverallStatusName = $work_flow_step['step_field_value_reject'] ?? $orderOverallStatusName;
            } elseif ($rejectedCount > 0) {
                $orderOverallStatusName = $partialLabel;
            } else {
                $orderOverallStatusName = $work_flow_step['step_field_value_approve'] ?? $orderOverallStatusName;
            }

            // ===== Create / update OrderHasApprove per store =====
            foreach ($orderStoreIds as $storeId) {
                if (! $admin_permission && ! in_array($storeId, $orderStoreIds, true)) {
                    continue;
                }

                $hq_flag = $userType === 'hq_manager';
                $store_manager_flag = $userType === 'store_manager';

                $existingApproval = OrderHasApprove::where('order_order_id', $order_id)
                    ->where('user_id', $user->id)
                    ->where('store_store_id', $storeId)
                    ->first();

                if (! $existingApproval) {
                    $order->update([
                        'first_time_approval_date' => Carbon::now(),
                        'final_approval_date' => Carbon::now()->addWeeks(2),
                    ]);
                }
                if ($process_type == 'delivery') {
                    $approve = OrderHasApprove::create([
                        'order_order_id' => $order_id,
                        'user_id' => $user->id,
                        'store_store_id' => $storeId,

                        // FIX: use computed ORDER overall status, not last item status
                        'status_name' => $orderOverallStatusName,
                        // 'status_status_id' => $statusId,
                        'supplier_supplier_id' => $user->supplier_supplier_id ?? 0,
                        'del_flag' => OrderHasApprove::STATUS_ACTIVE,
                        'remarks' => $remarks,
                        'workflow_steps_id' => $work_flow_step['id'] ?? 0,
                        'hq_confirmed' => $hq_flag,
                        'store_manager_confirmed' => $store_manager_flag,
                        'delivery_confirm' => $delivery_confirm,
                    ]);
                    OrderHasApprove::where('order_order_id', '=', $order_id)->update(['delivery_confirm' => $delivery_confirm]);
                } else {
                    $approve = OrderHasApprove::updateOrCreate(
                        [
                            'order_order_id' => $order_id,
                            'user_id' => $user->id,
                            'store_store_id' => $storeId,
                        ],
                        [
                            // FIX: use computed ORDER overall status, not last item status
                            'status_name' => $orderOverallStatusName,
                            // 'status_status_id' => $statusId,
                            'supplier_supplier_id' => $user->supplier_supplier_id ?? 0,
                            'del_flag' => OrderHasApprove::STATUS_ACTIVE,
                            'remarks' => $remarks,
                            'workflow_steps_id' => $work_flow_step['id'] ?? 0,
                            'hq_confirmed' => $hq_flag,
                            'store_manager_confirmed' => $store_manager_flag,
                            'delivery_confirm' => $delivery_confirm,
                        ],
                    );
                }

                $results[] = $approve;
            }

            // Append ONE immutable history record per approve/reject action (outside the per-store loop).
            if (! empty($results)) {
                OrderApproveHistory::create([
                    'order_order_id' => $order_id,
                    'user_id' => $user->id,
                    'store_store_id' => null,
                    'status_name' => $orderOverallStatusName,
                    'remarks' => $remarks,
                    'del_flag' => OrderApproveHistory::STATUS_ACTIVE,
                ]);
            }

            if (empty($results) && ! $admin_permission) {
                DB::rollBack();
                throw new Exception('この注文に対して操作できる店舗がありません。');
            }

            DB::commit();

            $log['descriptions'] = current_user()->id.'承認しました。';
            $this->addLog($order, $log);

            $order_data = $this->show($inputs, current_tenant(), $order_id);

            // Pass order so converter can skip re-loading (faster with Redis/cache)
            $result = (object) [
                'order_data' => $order_data,
                'order' => $order,
            ];

            return $result;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Get next workflow step based on userType only (no currentStepId).
     *
     * Rules:
     * - If $userType is empty/null -> return the first step (lowest id)
     * - Else:
     *    1) find the first step where permission_type === $userType (lowest id)
     *    2) return the next step after that (by id order)
     *    3) if there is no next step, return [] (or last step if you prefer)
     */
    public function getApproveFieldValueByProcessType(?array $workflowJson, ?string $userType, $process_type): array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (
            ! $workflowJson ||
            ! isset($workflowJson['steps']) ||
            ! is_array($workflowJson['steps']) ||
            empty($workflowJson['steps'])
        ) {
            return [];
        }

        $steps = $workflowJson['steps'];

        // ✅ Sort by workflow order (position), not by id
        usort($steps, fn ($a, $b) => (int) ($a['position'] ?? 0) <=> (int) ($b['position'] ?? 0));

        // ✅ Normalize process_type → expected step_type
        // Your code uses: 'approval' or 'delivery'
        $wantedStepType = null;
        if ($process_type === 'delivery') {
            $wantedStepType = 'delivery';
        } else {
            // treat null / 'approval' as approval flow
            $wantedStepType = 'approval';
        }

        // ✅ If userType missing → return first step that matches step_type (fallback to first)
        if (empty($userType)) {
            foreach ($steps as $s) {
                if (($s['step_type'] ?? null) === $wantedStepType) {
                    return array_merge(['id' => $s['id'] ?? null], $s);
                }
            }
            $first = $steps[0] ?? null;

            return $first ? array_merge(['id' => $first['id'] ?? null], $first) : [];
        }

        // ✅ Find the step matching BOTH role and process_type(step_type)
        foreach ($steps as $s) {
            if (($s['permission_type'] ?? null) === $userType && ($s['step_type'] ?? null) === $wantedStepType) {
                return array_merge(['id' => $s['id'] ?? null], $s);
            }
        }

        // ✅ Fallbacks:
        // 1) role match (any step_type)
        foreach ($steps as $s) {
            if (($s['permission_type'] ?? null) === $userType) {
                return array_merge(['id' => $s['id'] ?? null], $s);
            }
        }

        // 2) first step
        $first = $steps[0] ?? null;

        return $first ? array_merge(['id' => $first['id'] ?? null], $first) : [];
    }

    /**
     * How the forced status maps to a workflow step outcome (blank / approved / rejected).
     */
    protected function classifyForcedStatusAgainstStep(WorkflowStep $step, int $forcedStatusId): ?string
    {
        $kinds = [];
        if ((int) ($step->order_status_any_approved_id ?? 0) === $forcedStatusId) {
            $kinds[] = 'approved';
        }
        if ((int) ($step->order_status_blank_id ?? 0) === $forcedStatusId) {
            $kinds[] = 'blank';
        }
        if ((int) ($step->order_status_all_rejected_id ?? 0) === $forcedStatusId) {
            $kinds[] = 'rejected';
        }
        if ($kinds === []) {
            return null;
        }
        if (in_array('approved', $kinds, true)) {
            return 'approved';
        }
        if (in_array('blank', $kinds, true)) {
            return 'blank';
        }

        return 'rejected';
    }

    /**
     * Pick the workflow step (and outcome kind) that best matches a forced order status.
     * Prefers the furthest step by position when multiple steps reference the same status id.
     *
     * @return array{0: ?WorkflowStep, 1: ?string} [step, kind] kind = approved|blank|rejected
     */
    protected function resolveWorkflowStepAndKindForForcedOrderStatus(Order $order, int $forcedStatusId): array
    {
        $workflow = $order->mainCategory?->workflow;
        if (! $workflow || $workflow->steps->isEmpty()) {
            return [null, null];
        }

        $candidates = [];
        foreach ($workflow->steps as $step) {
            $kind = $this->classifyForcedStatusAgainstStep($step, $forcedStatusId);
            if ($kind !== null) {
                $candidates[] = ['step' => $step, 'kind' => $kind];
            }
        }

        if ($candidates === []) {
            return [null, null];
        }

        $kindRank = ['approved' => 0, 'blank' => 1, 'rejected' => 2];
        usort($candidates, function (array $a, array $b) use ($kindRank): int {
            $pa = (int) ($a['step']->position ?? 0);
            $pb = (int) ($b['step']->position ?? 0);
            if ($pa !== $pb) {
                return $pb <=> $pa;
            }
            $ia = (int) ($a['step']->id ?? 0);
            $ib = (int) ($b['step']->id ?? 0);
            if ($ia !== $ib) {
                return $ib <=> $ia;
            }

            return ($kindRank[$a['kind']] ?? 99) <=> ($kindRank[$b['kind']] ?? 99);
        });

        $best = $candidates[0];

        return [$best['step'], $best['kind']];
    }

    /**
     * workflow_steps_id on order_has_approve must reference an approval step for list rules (latestId lane).
     * When the forced milestone is a delivery step, use the last approval step at or before that position.
     */
    protected function resolveOrderHasApproveWorkflowStepId(
        Workflow $workflow,
        WorkflowStep $resolvedStep,
        string $kind,
    ): ?int {
        if ($kind !== 'approved') {
            return null;
        }
        if ($resolvedStep->step_type !== 'delivery') {
            return (int) $resolvedStep->id;
        }
        $maxPos = (int) ($resolvedStep->position ?? 0);
        $lastApprovalId = null;
        $ordered = $workflow->steps->sortBy(fn ($s) => [(int) ($s->position ?? 0), (int) ($s->id ?? 0)])->values();
        foreach ($ordered as $step) {
            if ((int) ($step->position ?? 0) > $maxPos) {
                break;
            }
            if ($step->step_type === 'approval') {
                $lastApprovalId = (int) $step->id;
            }
        }

        return $lastApprovalId;
    }

    protected function buildOrderHasApproveForcedWorkflowAttributes(
        ?WorkflowStep $resolvedStep,
        ?string $kind,
        ?Workflow $workflow,
    ): array {
        $reset = [
            'workflow_steps_id' => null,
            'hq_confirmed' => false,
            'store_manager_confirmed' => false,
            'delivery_confirm' => false,
        ];
        if ($resolvedStep === null || $kind === null) {
            return [];
        }
        if ($kind === 'blank' || $kind === 'rejected') {
            return $reset;
        }
        if ($kind !== 'approved' || ! $workflow) {
            return [];
        }

        $workflowStepId = $this->resolveOrderHasApproveWorkflowStepId($workflow, $resolvedStep, $kind);
        $attrs = $reset;
        $attrs['workflow_steps_id'] = $workflowStepId;

        if ($resolvedStep->step_type === 'delivery') {
            $attrs['delivery_confirm'] = true;

            return $attrs;
        }
        if ($resolvedStep->step_type === 'approval') {
            match ($resolvedStep->permission_type) {
                'hq_manager' => $attrs['hq_confirmed'] = true,
                'store_manager' => $attrs['store_manager_confirmed'] = true,
                default => null,
            };
        }

        return $attrs;
    }

    /**
     * Which per-line confirmation columns should be true after all workflow steps up to and including
     * $resolvedStep (same semantics as cumulatively passing those steps in approve_reject).
     *
     * @return array{supplier: bool, store_manager: bool, hq: bool, deliver: bool}
     */
    protected function workflowLineConfirmationFlagsThroughStep(Workflow $workflow, WorkflowStep $resolvedStep): array
    {
        $maxPos = (int) ($resolvedStep->position ?? 0);
        $flags = [
            'supplier' => false,
            'store_manager' => false,
            'hq' => false,
            'deliver' => false,
        ];
        $ordered = $workflow->steps->sortBy(fn ($s) => [(int) ($s->position ?? 0), (int) ($s->id ?? 0)])->values();
        foreach ($ordered as $step) {
            if ((int) ($step->position ?? 0) > $maxPos) {
                break;
            }
            if ($step->step_type === 'approval') {
                match ($step->permission_type) {
                    'supplier' => $flags['supplier'] = true,
                    'store_manager' => $flags['store_manager'] = true,
                    'hq_manager' => $flags['hq'] = true,
                    default => null,
                };
            } elseif ($step->step_type === 'delivery') {
                $flags['deliver'] = true;
            }
        }

        return $flags;
    }

    /**
     * Align order lines with the workflow the same way approve_reject + OrderConverter expect:
     * - Explicit true/false confirmation columns (not only setting some to true)
     * - status_name from step_field_value_approve / step_field_value_reject for counting rules
     * - Full reject: all lines rejected (see OrderConverter::computeNextStatusId)
     */
    protected function applyWorkflowLineConfirmationsForForcedStatus(
        Order $order,
        ?WorkflowStep $resolvedStep,
        ?string $kind,
    ): void {
        if ($resolvedStep === null || $kind === null) {
            return;
        }

        $workflow = $order->mainCategory?->workflow;
        if (! $workflow || $workflow->steps->isEmpty()) {
            return;
        }

        $orderId = (int) $order->order_id;

        if ($kind === 'blank') {
            // Reset pending lines: clear labels so countApproveRejectFromProducts treats them as undecided
            OrderHasProduct::where('order_order_id', $orderId)
                ->where(function ($q) {
                    $q->where('rejected', false)->orWhereNull('rejected');
                })
                ->update([
                    'supplier_confirmed' => false,
                    'store_manager_confirmed' => false,
                    'hq_confirmed' => false,
                    'deliver_confirmed' => false,
                    'is_confirming' => false,
                    'status_name' => '',
                    'updated_at' => now(),
                ]);

            return;
        }

        if ($kind === 'rejected') {
            $rejectLabel = (string) ($resolvedStep->step_field_value_reject ?? '');
            $payload = [
                'rejected' => true,
                'supplier_confirmed' => false,
                'store_manager_confirmed' => false,
                'hq_confirmed' => false,
                'deliver_confirmed' => false,
                'is_confirming' => false,
                'updated_at' => now(),
            ];
            if ($rejectLabel !== '') {
                $payload['status_name'] = $rejectLabel;
            }
            OrderHasProduct::where('order_order_id', $orderId)->update($payload);

            return;
        }

        if ($kind !== 'approved') {
            return;
        }

        $flags = $this->workflowLineConfirmationFlagsThroughStep($workflow, $resolvedStep);
        $approveLabel = (string) ($resolvedStep->step_field_value_approve ?? '');

        $payload = [
            'supplier_confirmed' => $flags['supplier'],
            'store_manager_confirmed' => $flags['store_manager'],
            'hq_confirmed' => $flags['hq'],
            'deliver_confirmed' => $flags['deliver'],
            'is_confirming' => false,
            'updated_at' => now(),
        ];
        if ($approveLabel !== '') {
            $payload['status_name'] = $approveLabel;
        }

        OrderHasProduct::where('order_order_id', $orderId)
            ->where(function ($q) {
                $q->where('rejected', false)->orWhereNull('rejected');
            })
            ->update($payload);
    }

    public function force_order_status_change(OrderInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            $orderId = (int) ($inputs->id ?? 0);
            $forcedStatusId = (int) ($inputs->status_id ?? 0);
            $user = current_user();
            $isAdminOrSupplier = has_any_permission([Permission::SUPPLIER, Permission::ADMIN]);

            if ($forcedStatusId <= 0) {
                DB::rollBack();
                throw new Exception('ステータスIDが不正です。');
            }

            if (! Status::query()
                ->where('status_id', $forcedStatusId)
                ->where('del_flag', Status::STATUS_ACTIVE)
                ->exists()) {
                DB::rollBack();
                throw new Exception('指定されたステータスが存在しません。');
            }
            $forcedStatusName = (string) (
                Status::query()
                    ->where('status_id', $forcedStatusId)
                    ->where('del_flag', Status::STATUS_ACTIVE)
                    ->value('status') ?? ''
            );
            if ($forcedStatusName === '') {
                DB::rollBack();
                throw new Exception('指定されたステータス名を解決できません。');
            }

            /** @var Order $order */
            $order = Order::with([
                'order_has_stores:order_order_id,store_store_id',
                'order_has_status',
                'mainCategory.workflow.steps',
            ])->findOrFail(
                $orderId,
            );

            $orderStoreIds = $order->order_has_stores->pluck('store_store_id')->map(fn ($v) => (int) $v)->all();
            $userStoreIds = $user?->stores?->pluck('store_store_id')->map(fn ($v) => (int) $v)->all() ?? [];

            [$resolvedStep, $resolvedKind] = $this->resolveWorkflowStepAndKindForForcedOrderStatus(
                $order,
                $forcedStatusId,
            );
            $workflow = $order->mainCategory?->workflow;
            $workflowApproveAttrs = $this->buildOrderHasApproveForcedWorkflowAttributes(
                $resolvedStep,
                $resolvedKind,
                $workflow,
            );

            // ---------- Approve履歴（強制変更の足跡を残す） ----------
            $approveRows = [];
            foreach ($orderStoreIds as $storeId) {
                if (! $isAdminOrSupplier && ! in_array($storeId, $userStoreIds, true)) {
                    continue;
                }
                $approvePayload = array_merge(
                    [
                        'status_name' => $forcedStatusName,
                        'supplier_supplier_id' => $user->supplier_supplier_id ?? 0,
                        'del_flag' => OrderHasApprove::STATUS_ACTIVE,
                        'updated_at' => now(),
                    ],
                    $workflowApproveAttrs,
                );
                $approveRows[] = OrderHasApprove::updateOrCreate(
                    [
                        'order_order_id' => $orderId,
                        'user_id' => $user->id,
                        'store_store_id' => $storeId,
                    ],
                    $approvePayload,
                );
            }
            if (empty($approveRows) && ! $isAdminOrSupplier) {
                DB::rollBack();
                throw new Exception('この注文に対して操作できる店舗がありません。');
            }

            $this->applyWorkflowLineConfirmationsForForcedStatus($order, $resolvedStep, $resolvedKind);

            // ---------- 注文ステータスを差し替え（OrderConverter::writeOrderStatus と同じパターン） ----------
            OrderHasStatus::where('order_order_id', $orderId)
                ->where('del_flag', OrderHasStatus::STATUS_ACTIVE)
                ->update(['del_flag' => OrderHasStatus::STATUS_DELETED, 'updated_at' => now()]);

            OrderHasStatus::create([
                'order_order_id' => $orderId,
                'status_status_id' => $forcedStatusId,
                'del_flag' => OrderHasStatus::STATUS_ACTIVE,
            ]);

            DB::commit();

            // $log['descriptions'] = sprintf(
            //   '%d が発注ステータスを強制変更しました（集計により %d を適用）。',
            //   $user->id,
            //   $finalStatusId,
            // );
            // $this->addLog($order, $log);

            return $this->show($inputs, current_tenant(), $orderId);
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    // --- HELPERS: columns ------------------------------------------------------
    /**
     * Filter out unwanted columns from order export definitions.
     * - Drops by exact field
     * - Drops by field+textKey combos
     * - For 店舗名 (order_has_stores + store.store_official_name): keep only the FIRST occurrence,
     *   so #2~#10 are removed even if labels aren't expanded yet.
     * - Also includes robust label matching for safety (handles full/half-width chars),
     *   but never depends on it (first-occurrence rule is primary).
     */
    public function filterOrderColumns(array $columns): array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        // Fields to remove directly
        $removeFields = ['tax_tax_id', 'del_flag', 'tax.del_flag', 'store_total_unit'];

        // Field + textKey to remove
        $removeCombos = [
            ['field' => 'invoices', 'textKey' => 'invoice.invoice_cd'], // 請求書コード
            ['field' => 'invoices', 'textKey' => 'delivery_slip_id'], // 伝票ID
            ['field' => 'products', 'textKey' => 'product.supplier.supplier_name'], // サプライヤー名前
            ['field' => 'order_has_stores', 'textKey' => 'store.address'], // 店舗住所
            ['field' => 'order_has_stores_delivery', 'textKey' => 'store.store_official_name'], // 配達店舗名
            ['field' => 'order_has_stores_delivery', 'textKey' => 'store.address'], // 配達店舗住所
        ];

        $out = [];
        $seenShopName = false; // keep only the first 店舗名

        foreach ($columns as $col) {
            $field = $col['field'] ?? '';
            $textKey = $col['textKey'] ?? '';
            $label = trim((string) ($col['label'] ?? ''));

            // A) Drop by field
            if (in_array($field, $removeFields, true)) {
                continue;
            }

            // B) Drop by field+textKey
            $dropByCombo = false;
            foreach ($removeCombos as $c) {
                if ($field === $c['field'] && $textKey === $c['textKey']) {
                    $dropByCombo = true;
                    break;
                }
            }
            if ($dropByCombo) {
                continue;
            }

            // C) 店舗名: keep only the FIRST one & force split_list_into = 1
            if ($field === 'order_has_stores' && $textKey === 'store.store_official_name') {
                // If we've already kept one, skip any further 店舗名 (covers #2~#10)
                if ($seenShopName) {
                    continue;
                }

                // If the label is like "店舗名 #2", drop it (only allow #1 or unnumbered)
                if (preg_match('/^店舗名\s*#\s*(\d+)$/u', $label, $m) && (int) $m[1] > 1) {
                    continue;
                }

                // Normalize to a single column:
                $col['split_list_into'] = 1; // <- force 1
                unset($col['split_header_fmt']); // <- remove header format to avoid "#1"
                $col['label'] = '店舗名'; // <- clean label

                $seenShopName = true;
                $out[] = $col;

                continue;
            }

            // D) Label fallback: drop explicit numbered splits we don't want (safety)
            if (preg_match('/^(店舗名|請求書コード|店舗住所|配達店舗名|配達店舗住所)\s*#\d+$/u', $label)) {
                continue;
            }

            // Keep everything else
            $out[] = $col;
        }

        return array_values($out);
    }

    /**
     * Filter product columns by FIELD and ensure 「発注番号」 has data via order.order_no.
     *
     * Removes by field:
     * - product.del_flag                         (削除フラグ)
     * - product.images, product.chirashi_thumbnail  (all image-related by field)
     * - product.orders (when type in [count, list, latest-by])  (紐付き発注系/直近の発注系)
     * - product.depts                            (部門一覧)
     * - product.product_categories.store_groups   (対象店舗グループ)
     *
     * Also removes image-* by type for safety.
     * Ensures there is a 「発注番号」 column pointing to field 'order.order_no'.
     */
    public function filterProductColumns(array $columns): array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $out = [];
        $out[] = [
            'label' => '発注番号',
            'field' => 'order.order_no',
        ];

        foreach ($columns as $col) {
            $field = (string) ($col['field'] ?? '');
            $type = (string) ($col['type'] ?? '');
            $textKey = (string) ($col['textKey'] ?? '');

            if ($field === 'order.order_no') {
                continue;
            }

            // --- 1) 削除フラグ ---
            if ($field === 'product.del_flag') {
                continue;
            }

            // --- 2) All image-related (by field & by type) ---
            if ($field === 'product.images' || $field === 'product.chirashi_thumbnail') {
                continue;
            }
            if ($type === 'image-list' || $type === 'image-latest' || $type === 'image-at') {
                continue;
            }

            // --- 3) 紐付き発注系・直近の発注系 (product.orders) ---
            if ($field === 'product.orders' && in_array($type, ['count', 'list', 'latest-by'], true)) {
                continue;
            }

            // --- 4) 部門一覧 ---
            if ($field === 'product.depts') {
                continue;
            }

            // --- 5) 対象店舗グループ ---
            if ($field === 'product.product_categories.store_groups') {
                continue;
            }

            // --- Keep; but normalize 発注番号 to use order.order_no ---
            // If an existing "発注番号" uses field 'order_no', convert it to 'order.order_no'
            if (($col['label'] ?? '') === '発注番号') {
                if ($field !== 'order.order_no') {
                    $col['field'] = 'order.order_no';
                }
                $hasOrderNo = true;
            }

            // If a column already correctly targets order.order_no, mark present

            $out[] = $col;
        }

        return array_values($out);
    }

    /**
     * Tenant {@see mergeColumnsByLabel} overlays must not clobber pivot export metadata:
     * `field`, `type`, `matchKey`, `valueKey`, etc. for `order.products` / first-match-by-id columns.
     * Otherwise 発注単価・発注数・小計などが空欄や誤った列になる。
     */
    protected function restoreProductSheetPivotColumnMetadata(array $before, array $after): array
    {
        $isPivot = ($before['field'] ?? '') === 'order.products'
            || str_starts_with((string) ($before['type'] ?? ''), 'first-match-by-id');
        if (! $isPivot) {
            return $after;
        }
        $preserve = [
            'field', 'type', 'matchKey', 'valueKey', 'qtyKey', 'priceKey', 'taxRate',
            'round', 'precision', 'format', 'empty', 'textKey', 'sortKey',
            'split_list_into', 'split_header_fmt', 'dedupe', 'srcKey', 'index',
            'filter', 'textKeys',
        ];
        foreach ($preserve as $k) {
            if (array_key_exists($k, $before)) {
                $after[$k] = $before[$k];
            }
        }

        return $after;
    }

    /**
     * Merge: start from base, overlay by label with tenant-provided columns.
     */
    protected function mergeColumnsByLabel(array $base, array $override): array
    {
        if (empty($override)) {
            return array_values($base);
        }

        $baseByKey = [];
        $baseByLabel = [];

        foreach ($base as $i => $c) {
            $label = $c['label'] ?? null;
            if ($label) {
                // If there are duplicate labels in base, overwriting is fine
                $baseByLabel[$label] = $i;
            }

            // Build a stable composite key for fallback matching
            $kTarget = $c['valueKey'] ?? $c['field'] ?? null;
            $kText = $c['textKey'] ?? '';
            if ($kTarget) {
                $key = $kTarget.'|'.$kText;
                $baseByKey[$key] = $i;
            }
        }

        $usedOverride = [];

        foreach ($override as $idx => $c) {
            if (! isset($c['label'])) {
                continue;
            }
            $label = $c['label'];

            // Tenant order_product_table_list often stores field "size" / "category_name" without pivot metadata.
            // Label matching can hit the wrong base row (e.g. duplicate サイズ). Prefer order.products + first-match-by-id.
            $tenantField = $c['field'] ?? null;
            $tenantType = $c['type'] ?? null;
            $hasValueKey = array_key_exists('valueKey', $c) && ($c['valueKey'] ?? '') !== '';
            if (
                in_array($tenantField, ['size', 'category_name'], true)
                && ($tenantType === null || $tenantType === '')
                && ! $hasValueKey
            ) {
                $pivotMatched = false;
                foreach ($base as $i => $bc) {
                    if (
                        ($bc['field'] ?? '') === 'order.products'
                        && ($bc['type'] ?? '') === 'first-match-by-id'
                        && (($bc['valueKey'] ?? '') === $tenantField)
                    ) {
                        $before = $base[$i];
                        $base[$i] = $this->restoreProductSheetPivotColumnMetadata($before, array_merge($before, $c));
                        $usedOverride[$idx] = true;
                        $pivotMatched = true;

                        break;
                    }
                }
                if ($pivotMatched) {
                    continue;
                }
            }

            // Match exact label
            if (isset($baseByLabel[$label])) {
                $i = $baseByLabel[$label];
                $before = $base[$i];
                $base[$i] = $this->restoreProductSheetPivotColumnMetadata($before, array_merge($before, $c));
                $usedOverride[$idx] = true;

                continue;
            }

            // Fallback match to underlying field data source if label changed
            // This prevents duplication when translations update or users customize standard labels
            $kTarget = $c['valueKey'] ?? $c['field'] ?? null;
            $kText = $c['textKey'] ?? '';
            if ($kTarget) {
                $key = $kTarget.'|'.$kText;
                if (isset($baseByKey[$key])) {
                    $i = $baseByKey[$key];

                    $oldLabel = $c['label'];
                    $newLabel = $base[$i]['label'];

                    // If the old label from JSON is just a stale generic system format,
                    // enforce the new translation from base.
                    if (preg_match('/item_\d+|table_order_define|table_billing_/', $oldLabel)) {
                        $c['label'] = $newLabel;
                    }

                    $before = $base[$i];
                    $base[$i] = $this->restoreProductSheetPivotColumnMetadata($before, array_merge($before, $c));
                    $usedOverride[$idx] = true;

                    continue;
                }
            }
        }

        // Keep completely new un-matched customized columns (appended at the end)
        foreach ($override as $idx => $c) {
            if (! isset($usedOverride[$idx])) {
                $base[] = $c;
            }
        }

        // Ensure we only return valid structured entries
        $out = [];
        foreach ($base as $c) {
            if (isset($c['label'])) {
                $out[] = $c;
            }
        }

        return $out;
    }

    /**
     * Whether a row from {@see order_product_table_list_defined} matches a merged export column.
     * Uses label first, then field / valueKey (pivot rows share field order.products).
     */
    protected function tenantProductColMatchesMerged(array $t, array $c): bool
    {
        $tl = (string) ($t['label'] ?? '');
        $cl = (string) ($c['label'] ?? '');
        if ($tl !== '' && $tl === $cl) {
            return true;
        }

        $tf = (string) ($t['field'] ?? '');
        $cf = (string) ($c['field'] ?? '');
        $tvk = (string) ($t['valueKey'] ?? '');
        $cvk = (string) ($c['valueKey'] ?? '');
        $tt = (string) ($t['type'] ?? '');
        $ct = (string) ($c['type'] ?? '');

        if ($cf === 'order.products' && $cvk !== '') {
            if ($cvk === $tvk) {
                return $tt === '' || (str_starts_with($tt, 'first-match') && str_starts_with($ct, 'first-match'));
            }
            if ($tvk === '' && in_array($tf, ['size', 'category_name', 'lots', 'quantity', 'price'], true)) {
                return $cvk === $tf;
            }
        }

        if ($tf === 'price' && $cf === 'order.products' && $cvk === 'price') {
            return true;
        }
        if ($tf === 'quantity' && $cf === 'order.products' && $cvk === 'quantity') {
            return true;
        }

        if ($tf !== '' && $tf === $cf) {
            if ($tf === 'order.products') {
                return $tvk !== '' && $tvk === $cvk;
            }

            return true;
        }

        return false;
    }

    /**
     * Export only columns the tenant selected in order_product_table_list_defined, in the same order
     * as stored in that array. The {@code id} on each row is the index into {@see Order::getAllProductTable()}
     * at save time (master list); export ordering follows the saved list order, not sorting by {@code id}.
     */
    protected function orderProductSheetColumnsForTenantSelection(array $mergedColumns, array $tenantProductCols): array
    {
        $sig = static function (array $col): string {
            return implode("\0", [
                (string) ($col['field'] ?? ''),
                (string) ($col['type'] ?? ''),
                (string) ($col['valueKey'] ?? ''),
                (string) ($col['textKey'] ?? ''),
            ]);
        };

        $ordered = [];
        $used = [];

        foreach ($mergedColumns as $col) {
            if (($col['field'] ?? '') === 'order.order_no') {
                $ordered[] = $col;
                $used[$sig($col)] = true;

                break;
            }
        }

        foreach ($tenantProductCols as $t) {
            if (! is_array($t)) {
                continue;
            }
            if (in_array((string) ($t['field'] ?? ''), ['order.order_no', 'order_no'], true)) {
                continue;
            }
            foreach ($mergedColumns as $col) {
                if (isset($used[$sig($col)])) {
                    continue;
                }
                if ($this->tenantProductColMatchesMerged($t, $col)) {
                    $ordered[] = $col;
                    $used[$sig($col)] = true;

                    break;
                }
            }
        }

        return array_values($ordered);
    }

    /**
     * Ensure “定義 item_1..item_N” exist (no duplicates). Inserts missing labels at the end.
     */
    protected function ensureTenantDefineCols(array $cols, string $labelFmt, string $fieldFmt, int $total): array
    {
        $present = [];
        foreach ($cols as $c) {
            if (isset($c['field'])) {
                $present[$c['field']] = true;
            } elseif (isset($c['label'])) {
                // fallback for columns without fields just in case
                $present[$c['label']] = true;
            }
        }

        for ($i = 1; $i <= $total; $i++) {
            $field = sprintf($fieldFmt, $i);
            if (isset($present[$field])) {
                continue;
            }

            $label = sprintf($labelFmt, $i);

            // If the label coincidentally exists too, skip it to avoid bugs
            if (isset($present[$label])) {
                continue;
            }

            $cols[] = [
                'label' => $label,
                'field' => $field,
                'empty' => '未設定',
            ];
        }

        return $cols;
    }

    /**
     * 商品リスト用のフィールド正規化（OrderHasProduct 行に合わせる）
     */
    // OrderRepository.php

    private function normalizeProductSheetColumnsForOp(array $cols): array
    {
        // Columns whose data live under product.* when rendering the 商品リスト sheet
        $needsProductPrefix = [
            // product base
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
            'safety_inventory',
            'description',
            'del_flag',
            'created_at',
            'updated_at',
            'product_status_product_status_id',
            'supplier_supplier_id',
            // relations (collections / singles)
            'status',
            'supplier',
            'images',
            'papers',
            'product_categories',
            'orders',
            'depts',
            // special cases
            'inventories.0.size',
            'latestInventory.size',
            // tenant define
            'tenant_define.item_1',
            'tenant_define.item_2',
            'tenant_define.item_3',
            'tenant_define.item_4',
            'tenant_define.item_5',
            'tenant_define.item_6',
            'tenant_define.item_7',
            'tenant_define.item_8',
            'tenant_define.item_9',
            'tenant_define.item_10',
            'tenant_define.item_11',
            'tenant_define.item_12',
            'tenant_define.item_13',
            'tenant_define.item_14',
            'tenant_define.item_15',
            'tenant_define.item_16',
            'tenant_define.item_17',
            'tenant_define.item_18',
            'tenant_define.item_19',
            'tenant_define.item_20',
            'tenant_define.item_21',
            'tenant_define.item_22',
            'tenant_define.item_23',
            'tenant_define.item_24',
            'tenant_define.item_25',
            'tenant_define.item_26',
            'tenant_define.item_27',
            'tenant_define.item_28',
            'tenant_define.item_29',
            'tenant_define.item_30',
            'tenant_define.item_31',
            'tenant_define.item_32',
            'tenant_define.item_33',
            'tenant_define.item_34',
            'tenant_define.item_35',
            'tenant_define.item_36',
            'tenant_define.item_37',
            'tenant_define.item_38',
            'tenant_define.item_39',
            'tenant_define.item_40',
            'tenant_define.item_41',
            'tenant_define.item_42',
            'tenant_define.item_43',
            'tenant_define.item_44',
            'tenant_define.item_45',
            'tenant_define.item_46',
            'tenant_define.item_47',
            'tenant_define.item_48',
            'tenant_define.item_49',
            'tenant_define.item_50',
            'tenant_define.item_51',
            'tenant_define.item_52',
            'tenant_define.item_53',
            'tenant_define.item_54',
            'tenant_define.item_55',
            'tenant_define.item_56',
            'tenant_define.item_57',
            'tenant_define.item_58',
            'tenant_define.item_59',
            'tenant_define.item_60',
            'tenant_define.item_61',
            'tenant_define.item_62',
            'tenant_define.item_63',
            'tenant_define.item_64',
            'tenant_define.item_65',
            'tenant_define.item_66',
            'tenant_define.item_67',
            'tenant_define.item_68',
            'tenant_define.item_69',
            'tenant_define.item_70',
            'tenant_define.item_71',
            'tenant_define.item_72',
            'tenant_define.item_73',
            'tenant_define.item_74',
            'tenant_define.item_75',
            'tenant_define.item_76',
            'tenant_define.item_77',
            'tenant_define.item_78',
            'tenant_define.item_79',
            'tenant_define.item_80',
            'tenant_define.item_81',
            'tenant_define.item_82',
            'tenant_define.item_83',
            'tenant_define.item_84',
            'tenant_define.item_85',
            'tenant_define.item_86',
            'tenant_define.item_87',
            'tenant_define.item_88',
            'tenant_define.item_89',
            'tenant_define.item_90',
            'tenant_define.item_91',
            'tenant_define.item_92',
            'tenant_define.item_93',
            'tenant_define.item_94',
            'tenant_define.item_95',
            'tenant_define.item_96',
            'tenant_define.item_97',
            'tenant_define.item_98',
            'tenant_define.item_99',
            'tenant_define.item_100',
        ];

        $collectionRoots = ['images', 'papers', 'product_categories', 'orders', 'depts'];

        foreach ($cols as &$c) {
            $field = $c['field'] ?? null;
            if (! $field) {
                continue;
            }

            // keep order-context columns and anything already rooted
            if (
                str_starts_with($field, 'order.') ||
                str_starts_with($field, 'products.') ||
                str_starts_with($field, 'product.')
            ) {
                continue;
            }

            // collections → product.<collection>
            foreach ($collectionRoots as $root) {
                if ($field === $root) {
                    $c['field'] = "product.$field";

                    continue 2;
                }
            }

            // inventories special
            if ($field === 'inventories.0.size' || $field === 'latestInventory.size') {
                $c['field'] = "product.$field";

                continue;
            }

            // anything in the allowlist gets product. prefix
            if (in_array($field, $needsProductPrefix, true) || str_starts_with($field, 'tenant_define.')) {
                $c['field'] = "product.$field";
            }
        }
        unset($c);

        return $cols;
    }

    protected function applyOrderFilters(Builder $query, OrderInput $inputs): Builder
    {
        $user = current_user();
        $isAdmin = has_any_permission([Permission::ADMIN]);
        log_message('OrderRepository::applyOrderFilters Debug: user_id='.($user?->id ?? 'null').' isAdmin='.($isAdmin ? 'true' : 'false'));
        $main_cat_ids = $isAdmin
            ? []
            : ($user
                ?->productMainCategories()
                ?->pluck('product_main_category_id')
                ?->filter()
                ?->toArray() ?? []);

        $deptIds = $isAdmin
            ? []
            : ($user?->depts()?->pluck('dept_id')
                ?->filter(fn ($v) => $v !== null)
                ?->map(fn ($v) => (int) $v)
                ?->unique()
                ?->values()
                ?->all() ?? []);

        // ----- Unified filters -----
        $filters = (array) ($inputs->filters ?? []);

        // Gather single + multi from both spellings (front/back)
        $single = $filters['statusId'] ?? ($inputs->status_id ?? null);
        if ($single === 0 || $single === '0') {
            $single = null;
        }

        $multi = $filters['statusIds'] ?? ($inputs->status_ids ?? []);
        $multi = array_filter((array) $multi, function ($v) {
            return $v !== 0 && $v !== '0';
        });

        // Normalize to int[]
        $statusIds = array_values(array_unique(array_filter(array_map('intval', (array) $multi))));
        if (! is_null($single) && $single !== '') {
            $statusIds[] = (int) $single;
            $statusIds = array_values(array_unique($statusIds));
        }
        // Remove zero and duplicates
        $statusIds = collect($statusIds)
            ->filter(fn ($id) => $id !== 0) // <-- take out 0
            ->unique()
            ->values()
            ->all();

        // ----- Apply only when we actually have ids -----
        if (! empty($statusIds)) {
            $query->where(function ($q) use ($statusIds) {
                $q->whereHas('latestActiveStatus', function ($q2) use ($statusIds) {
                    $q2->whereIn('status_status_id', $statusIds);
                });
            });
        }

        // Keyword (w/ backward-compat)
        $searchTerm = $filters['keyword'] ?? ($inputs->keyword ?? null);
        if (! empty($searchTerm)) {
            $query->where(function ($q) use ($searchTerm) {
                $q->where('title', 'LIKE', "%{$searchTerm}%")
                    ->orWhere('order_no', 'LIKE', "%{$searchTerm}%");

                // Handle missing leading zeros in order number search (e.g. ORD-2026-468 -> ORD-2026-00468)
                if (preg_match('/^ORD-(\d{4})-(\d+)$/', $searchTerm, $matches)) {
                    $normalized = 'ORD-'.$matches[1].'-'.str_pad($matches[2], 5, '0', STR_PAD_LEFT);
                    $q->orWhere('order_no', 'LIKE', "%{$normalized}%");
                }

                $q->orWhereHas('products.product', function ($q2) use ($searchTerm) {
                    $q2->where('product_name', 'LIKE', "%{$searchTerm}%")
                        ->orWhere('product_cd', 'LIKE', "%{$searchTerm}%")
                        // Partial match on Product ID (cast to string for LIKE)
                        ->orWhere(DB::raw('CAST(product_id AS TEXT)'), 'LIKE', "%{$searchTerm}%")
                        // Search via Supplier Name
                        ->orWhereHas('supplier', function ($q3) use ($searchTerm) {
                            $q3->where('supplier_name', 'LIKE', "%{$searchTerm}%");
                        });
                });
            });
        }

        // Supplier filter (define $supplierIds safely)
        if (! empty($inputs->supplier_ids)) {
            $supplierIds = array_values(array_filter(array_map('intval', (array) $inputs->supplier_ids), fn ($v) => $v > 0));
            if (! empty($supplierIds)) {
                $query->whereHas('products', function ($q) use ($supplierIds) {
                    $q->whereIn('supplier_supplier_id', $supplierIds);
                });
            }
        }
        if (! empty($main_cat_ids)) {
            $query->whereIn('product_main_category_id', $main_cat_ids);
        }
        // ----- Dept filter (by user's assigned depts, via product → product_has_dept) -----
        if (! empty($deptIds)) {
            $query->whereHas('products.product.depts', function (Builder $q) use ($deptIds) {
                $q->whereIn('dept_id', $deptIds);
            });
        }

        // Created user filter:
        // - keep existing permission behavior
        // - additionally allow self-scoped visibility when controller injects current user id
        if (! empty($inputs->created_user_id)) {
            $currentUserId = (int) (current_user()->id ?? 0);
            $requestedUserId = (int) $inputs->created_user_id;
            if (has_any_permission([Permission::VIEW_CREATED_USER_DATA_ONLY]) || ($currentUserId > 0 && $requestedUserId === $currentUserId)) {
                $query->where('user_id', $requestedUserId);
            }
        }

        // Date range
        if (! empty($filters['dateFrom']) || ! empty($filters['dateTo'])) {
            $from = ! empty($filters['dateFrom']) ? Carbon::parse($filters['dateFrom'])->startOfDay() : null;
            $to = ! empty($filters['dateTo']) ? Carbon::parse($filters['dateTo'])->endOfDay() : null;

            $uiField = $filters['dateField'] ?? 'created_at';

            $applyRange = function (Builder $q, string $col) use ($from, $to) {
                $q->when($from && $to, fn ($qq) => $qq->whereBetween($col, [$from, $to]))
                    ->when($from && ! $to, fn ($qq) => $qq->where($col, '>=', $from))
                    ->when(! $from && $to, fn ($qq) => $qq->where($col, '<=', $to));
            };

            switch ($uiField) {
                case 'order_date':
                    $applyRange($query, 'order_date');
                    break;
                case 'login_user_approved_at':
                    $isAdmin = has_any_permission([Permission::ADMIN]);
                    $query->where(function ($q) use ($from, $to, $isAdmin) {
                        $q->whereHas('approval_users', function ($qq) use ($from, $to, $isAdmin) {
                            $qq->when(! $isAdmin, fn ($qqq) => $qqq->where('user_id', current_user()->id))
                                ->when($from && $to, fn ($qqq) => $qqq->whereBetween('updated_at', [$from, $to]))
                                ->when($from && ! $to, fn ($qqq) => $qqq->where('updated_at', '>=', $from))
                                ->when(! $from && $to, fn ($qqq) => $qqq->where('updated_at', '<=', $to));
                        })->orWhereHas('approveHistories', function ($qq) use ($from, $to, $isAdmin) {
                            $qq->when(! $isAdmin, fn ($qqq) => $qqq->where('user_id', current_user()->id))
                                ->when($from && $to, fn ($qqq) => $qqq->whereBetween('created_at', [$from, $to]))
                                ->when($from && ! $to, fn ($qqq) => $qqq->where('created_at', '>=', $from))
                                ->when(! $from && $to, fn ($qqq) => $qqq->where('created_at', '<=', $to));
                        });
                    });
                    break;
                case 'delivery_date':
                    $applyRange($query, 'store_delivery_date');
                    break;
                case 'invoice_date':
                    $query->whereHas('invoices', function ($qq) use ($from, $to) {
                        $qq
                            ->when($from && $to, fn ($qqq) => $qqq->whereBetween('billing_date', [$from, $to]))
                            ->when($from && ! $to, fn ($qqq) => $qqq->where('billing_date', '>=', $from))
                            ->when(! $from && $to, fn ($qqq) => $qqq->where('billing_date', '<=', $to));
                    });
                    break;
                    // fallbacks
                case 'created_at':
                case 'updated_at':
                case 'posting_delivery_start_date':
                case 'posting_delivery_end_date':
                    $applyRange($query, $uiField);
                    break;
                default:
                    $applyRange($query, 'created_at');
                    break;
            }
        }

        // Area filter (StoreArea or order-level posting_areas)
        $areaIds = array_values(array_filter((array) ($filters['areaIds'] ?? []), fn ($v) => $v !== null && $v !== ''));
        if (! empty($areaIds)) {
            $query->where(function ($q) use ($areaIds) {
                $q->whereHas('order_has_stores', function ($qq) use ($areaIds) {
                    $qq->where('store_delivery', true)
                        ->whereHas('store', function ($qqq) use ($areaIds) {
                            $qqq->whereIn('store_area_store_area_id', $areaIds);
                        });
                })->orWhereHas('posting_areas', fn ($qq) => $qq->whereIn('posting_area_posting_area_id', $areaIds));
            });
        }

        // Store group filter
        $groupIds = array_values(array_filter((array) ($filters['groupIds'] ?? []), fn ($v) => $v !== null && $v !== ''));
        if (! empty($groupIds)) {
            $query->whereHas('order_has_stores', function ($q) use ($groupIds) {
                $q->where('store_delivery', true)
                    ->whereHas('store', function ($qq) use ($groupIds) {
                        $qq->whereIn('store_group_store_group_id', $groupIds);
                    });
            });
        }

        $storeIdsFromUser = collect();
        if ($user && $user->stores()->exists()) {
            // Works for both patterns:
            // - Pivot model with ->store relation (pluck from $s->store->store_id)
            // - Direct Store models (fallback to $s->store_id)
            $storeIdsFromUser = $user
                ->stores()
                ->with('store') // harmless if relation is direct Store; it's ignored
                ->get()
                ->map(fn ($s) => $s->store->store_id ?? ($s->store_id ?? null))
                ->filter(fn ($v) => filled($v))
                ->unique()
                ->values();
        }

        // 2) Fallback candidate IDs from request filters (second priority)
        $storeIdsFromFilters = collect($filters['storeIds'] ?? [])
            ->filter(fn ($v) => filled($v))
            ->map(fn ($v) => (string) $v) // normalize type if needed
            ->unique()
            ->values();

        // 3) Final precedence: target intersection of user and request filters
        if ($storeIdsFromUser->isNotEmpty()) {
            if ($storeIdsFromFilters->isNotEmpty()) {
                // Ensure type match before intersect
                $finalStoreIds = $storeIdsFromFilters
                    ->map(fn ($v) => (int) $v)
                    ->intersect($storeIdsFromUser->map(fn ($v) => (int) $v))
                    ->values();

                // If intersection is empty, user is requesting forbidden stores.
                // We add an invalid ID (-1) to guarantee empty results.
                if ($finalStoreIds->isEmpty()) {
                    $finalStoreIds = collect([-1]);
                }
            } else {
                $finalStoreIds = $storeIdsFromUser;
            }
        } else {
            $finalStoreIds = $storeIdsFromFilters;
        }

        // 4) Apply conditionally (no filter when none) //Both Deliver and Ordered Store Searched
        if ($finalStoreIds->isNotEmpty()) {
            $query->whereHas('order_has_stores', function ($q) use ($finalStoreIds) {
                $q->whereIn('store_store_id', $finalStoreIds)
                    ->where('store_delivery', true);
            });
        }
        // ----- Product main category filter (by user's assigned main categories) -----
        $productMainCategoryIds = $this->resolveProductCategoryID(); // returns int[]
        if ($isAdmin) {
            $productMainCategoryIds = [];
        }
        if (! empty($productMainCategoryIds)) {
            $query->whereIn('product_main_category_id', $productMainCategoryIds);
        }

        // Category filter (many-to-many and/or single FK)
        $categoryIds = array_values(
            array_filter((array) ($filters['categoryIds'] ?? []), fn ($v) => $v !== null && $v !== ''),
        );
        if (! empty($categoryIds)) {
            $expandedCategoryIds = Category::expandWithDescendantsPortable($categoryIds);

            $query->where(function ($q) use ($expandedCategoryIds) {
                $q->whereHas('products.product.product_categories', function ($qq) use ($expandedCategoryIds) {
                    $qq->where(function ($qqq) use ($expandedCategoryIds) {
                        for ($i = 1; $i <= ProductCategory::CATEGORY_COUNT; $i++) {
                            $qqq->orWhereIn("category_id_{$i}", $expandedCategoryIds);
                        }
                    });
                });
            });
        }

        // Sorting (limit to safe fields)
        $sortField = $inputs->sort_by ?? 'order_id';
        $sortOrder = $inputs->sort_order ?? 'asc';
        $allowedSortFields = ['created_at', 'updated_at'];
        if (in_array($sortField, $allowedSortFields, true)) {
            $query->orderBy($sortField, $sortOrder);
        }
        $sql = $query->toSql();
        $bindings = $query->getBindings();
        // log_message("ORDER INDEX INPUT", $inputs);
        if (config('app.debug')) {
            log_message('SQL', [
                'sql' => $sql,
                'bindings' => $bindings,
                'full' => vsprintf(
                    str_replace('?', '%s', $sql),
                    collect($bindings)->map(fn ($b) => is_numeric($b) ? $b : "'{$b}'")->toArray(),
                ),
            ]);
        }

        return $query;
    }

    public function export_order(OrderInput $inputs, string $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        // 1) Orders sheet columns (start from full model default, overlay tenant)
        $baseOrderCols = Order::allTableList() ?: [];

        $tenantSettingPath = current_tenant().'/settings/order';
        $order_patterns = Order::$common_pattern;
        // Use a distinct JSON file for Expert patterns
        $orderData = $this->getJson('order_import_patterns.json', $tenantSettingPath, DISK::SETTING->value);

        $pattern_name = $this->getOrderExportPatternName();
        $merged = array_replace($orderData ?? [], $order_patterns ?? []);
        $orderData = $merged[$pattern_name] ?? [];
        $tenantOrderCols = $orderData ?: [];
        $defined_cols = $orderData['col'] ?? [];

        $columns = $this->mergeColumnsByLabel($baseOrderCols, $tenantOrderCols);

        // Ensure defines (注文 / 店舗 / 商品) exist on Orders sheet
        $columns = $this->ensureTenantDefineCols($columns, '注文定義（item_%d）', 'tenant_define.item_%d', 100);
        // Filtered The Unwanted Columns By Code
        $columns = $this->filterOrderColumns($columns);

        // Apply fuji lang labels for order tenantDefine.item_N columns
        foreach ($columns as &$col) {
            $field = $col['field'] ?? null;
            if ($field !== null && preg_match('/^tenantDefine\.item_(\d+)$/', $field, $m)) {
                $col['label'] = tenant_trans("lang.order.item_{$m[1]}");
            }
        }
        unset($col);

        // Build allow list from defined_cols.name (order_id, order_no, created_at, ...)
        $allow = array_flip(array_values(array_filter(array_map(
            fn ($c) => $c['name'] ?? null,
            $defined_cols
        ))));

        // Filter $columns by field
        $columns = array_values(array_filter($columns, function ($c) use ($allow) {
            $field = $c['field'] ?? null;

            return $field !== null && isset($allow[$field]);
        }));

        Log::info('DEBUG_EXPORT_COLUMNS: '.json_encode($columns, JSON_UNESCAPED_UNICODE));
        Log::info('DEBUG_EXPORT_ALLOW_LIST: '.json_encode($allow, JSON_UNESCAPED_UNICODE));

        // Optional: reorder $columns to match $defined_cols order
        $orderIndex = [];
        foreach ($defined_cols as $i => $c) {
            if (! empty($c['name'])) {
                $orderIndex[$c['name']] = $i;
            }
        }
        usort($columns, function ($a, $b) use ($orderIndex) {
            return ($orderIndex[$a['field']] ?? 999999) <=> ($orderIndex[$b['field']] ?? 999999);
        });
        // 2) Product sheet columns (ALWAYS start from full)
        $baseProductCols = Order::getAllProductTable(true);
        $tenantProductCols = TenantContext::get(TenantContextKey::ORDER_PRODUCT_TABLE_LIST->value, []) ?: [];
        $products_columns = $this->mergeColumnsByLabel($baseProductCols, $tenantProductCols);

        // Normalize to OrderHasProduct row shape, then ensure product tenant defines 1..100
        $products_columns = $this->normalizeProductSheetColumnsForOp($products_columns);
        $products_columns = $this->ensureTenantDefineCols(
            $products_columns,
            '商品定義（item_%d）',
            'product.tenant_define.item_%d',
            100,
        );
        // Ensure order product defined and customized defined columns exist
        $products_columns = $this->ensureTenantDefineCols(
            $products_columns,
            '注文商品定義（item_%d）',
            'defined.item_%d',
            100,
        );
        $products_columns = $this->ensureTenantDefineCols(
            $products_columns,
            '注文商品カスタマイズ定義（item_%d）',
            'customizedDefined.item_%d',
            100,
        );
        $products_columns = $this->filterProductColumns($products_columns);

        // Apply fuji lang labels for product define columns
        foreach ($products_columns as &$col) {
            $field = $col['field'] ?? null;
            if ($field === null) {
                continue;
            }
            if (preg_match('/^product\.tenant_define\.item_(\d+)$/', $field, $m)) {
                $col['label'] = tenant_trans("lang.product.item_{$m[1]}");
            } elseif (preg_match('/^defined\.item_(\d+)$/', $field, $m)) {
                $col['label'] = tenant_trans("lang.order_product.item_{$m[1]}");
            } elseif (preg_match('/^customizedDefined\.item_(\d+)$/', $field, $m)) {
                $col['label'] = tenant_trans("lang.order_product_customized.item_{$m[1]}");
            }
        }
        unset($col);

        // Invoice Columns
        $invoiceColumns = [
            ['label' => '発注ID', 'field' => 'order_id'],
            ['label' => '発注番号', 'field' => 'order_no'],
            ['label' => '請求書ID', 'field' => 'invoice.invoice_id'],
            ['label' => '請求書コード', 'field' => 'invoice.invoice_cd'],
            ['label' => '納品書ID', 'field' => 'delivery_slip_id'],
            ['label' => '配送ID', 'field' => 'invoice.delivery_delivery_id', 'empty' => '-'],
            ['label' => 'サプライヤーID', 'field' => 'invoice.supplier_supplier_id'],
            ['label' => 'サプライヤー名', 'field' => 'invoice.supplier.supplier_name'],
        ];
        // $supplierColumns = [
        //     ['label' => '業者ID', 'field' => 'supplier_id'],
        //     ['label' => '業者名', 'field' => 'supplier_name'],
        //     ['label' => '備考', 'field' => 'note', 'empty' => ''],
        //     ['label' => '業者キー', 'field' => 'supplier_key'],
        //     ['label' => '作成日時', 'field' => 'created_at'],
        //     ['label' => '更新日時', 'field' => 'updated_at'],
        // ];
        $delivery_time_columns = [
            ['label' => '配達時間ID', 'field' => 'delivery_time_id'],
            ['label' => '配達時間', 'field' => 'delivery_time'],
            ['label' => '配送ID', 'field' => 'delivery.delivery_id'],
            ['label' => '配送サービス', 'field' => 'delivery.service_name'],
            ['label' => '作成日時', 'field' => 'created_at'],
            ['label' => '更新日時', 'field' => 'updated_at'],
        ];

        // 3) with() graph
        $with = $this->resolveRelationsToWith([$columns, $products_columns], $inputs->supplier_ids ?? []);

        // 4) Filenames / sheet names
        $tenantSchema = TenantContext::get('database') ?? $tenant_name;
        $connName = 'tenant_'.$tenantSchema;
        $ts = now()->format('Ymd_His');
        $tenantSafe = $this->sanitizeFileName($tenant_name);
        $filename = "orders_{$tenantSafe}_{$ts}.xlsm";
        $cacheStore = (string) config('cache.export_store', config('cache.default'));
        $exportCache = Cache::store($cacheStore);
        $loginUserId = (int) (optional(current_user())->id ?? 0);
        $rawInput = method_exists($inputs, 'toArray') ? $inputs->toArray() : get_object_vars($inputs);
        ksort($rawInput);
        $exportCacheKey = 'order_export:xlsm:'.$tenantSchema.':'.$loginUserId.':'.sha1(json_encode($rawInput, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $cachedXlsm = $exportCache->get($exportCacheKey);
        if (is_string($cachedXlsm) && $cachedXlsm !== '') {
            $response = new StreamedResponse(function () use ($cachedXlsm) {
                while (ob_get_level() > 0) {
                    @ob_end_clean();
                }
                echo $cachedXlsm;
            });
            $response->headers->set('Content-Type', 'application/vnd.ms-excel.sheet.macroEnabled.12');
            $response->headers->set('Content-Disposition', "attachment; filename=\"{$filename}\"");
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            $response->headers->set('X-Export-Cache', 'HIT');

            return $response;
        }

        if ($pattern_name == 'common_1') {
            $disk = Storage::disk(DISK::PRIVATE->value);
            $relativePath = '/order/order_export.xlsm';
        } else {
            $disk = Storage::disk(DISK::SETTING->value);
            $relativePath = $tenantOrderCols['sample_file'];
        }
        if (! $disk->exists($relativePath)) {
            // log_message('Template file not found: ' . $relativePath);
            abort(404, '商品登録用のファイルが見つかりません。');
        }

        $filePath = $disk->path($relativePath);
        $ordersSheetName = $this->sanitizeSheetTitle((string) ($inputs->orders_sheet ?? '発注一覧'));
        $summarySheetName = $this->sanitizeSheetTitle((string) ($inputs->summary_sheet ?? '概要'));
        $productSheetName = $this->sanitizeSheetTitle((string) ($inputs->productSheetName ?? '商品リスト'));
        if ($summarySheetName === $ordersSheetName) {
            $summarySheetName = $this->sanitizeSheetTitle($summarySheetName.' 2');
        }
        $invoiceSheetName = $this->sanitizeSheetTitle((string) ($inputs->invoiceSheetName ?? '請求マスタ'));
        // $supplierSheetName = $this->sanitizeSheetTitle((string) ($inputs->supplierSheetName ?? 'サプライヤーマスタ'));
        $storeSheetName = $this->sanitizeSheetTitle((string) ($inputs->storeSheetName ?? '店舗マスタ'));
        $deliveryTimeSheetName = $this->sanitizeSheetTitle((string) ($inputs->storeSheetName ?? '配達時間マスタ'));
        // 5) Temp dir for XLSX writer
        $tmpDir = storage_path('app/tmp-excel');
        if (! is_dir($tmpDir)) {
            @mkdir($tmpDir, 0775, true);
        }
        putenv("TMPDIR={$tmpDir}");
        putenv("TEMP={$tmpDir}");
        putenv("TMP={$tmpDir}");
        @ini_set('sys_temp_dir', $tmpDir);

        $customNeeds = [];

        $response = new StreamedResponse(function () use (
            $columns,
            $products_columns,
            $delivery_time_columns,
            $with,
            $customNeeds,
            $ordersSheetName,
            $summarySheetName,
            $productSheetName,
            $invoiceSheetName,
            $deliveryTimeSheetName,
            $tenantSchema,
            $connName,
            $tmpDir,
            $filePath,
            $invoiceColumns,
            $storeSheetName,
            $inputs,
            $exportCache,
            $exportCacheKey,
        ) {
            $t0 = microtime(true);

            // Rebind DB inside the stream
            $this->changeDB($tenantSchema);
            DB::purge($connName);
            DB::reconnect($connName);
            DB::setDefaultConnection($connName);

            $schema = optional(DB::connection($connName)->selectOne('select current_schema() s'))->s;
            $baseOrders = Order::on($connName)->where('del_flag', Order::STATUS_ACTIVE)->count();
            log_message('[OrderExport] connected', [
                'schema' => $schema,
                'baseOrders' => $baseOrders,
                'user' => optional(current_user())->login_id,
            ]);

            // Clean output buffers to avoid corrupt XLSX
            while (ob_get_level() > 0) {
                @ob_end_clean();
            }
            // $ordersPreview = $this->previewOrdersForLog($connName, $with, 3, 3);
            // $productsPreview = $this->previewProductsForLog($connName, $with, 5);
            // log_message('[OrderExport] data-preview', [
            //   'products_sample' => $productsPreview,
            // ]);
            // ==== Load the macro-enabled template (.xlsm) ====
            $reader = new XlsxReader;
            $reader->setReadDataOnly(false);
            $reader->setIncludeCharts(true); // if your template includes charts
            $book = $reader->load($filePath); // <<< macros + ribbon are loaded

            // (Optional) sanity log
            if (method_exists($book, 'hasMacros') && $book->hasMacros()) {
                log_message('[OrderExport] template contains macros (will be preserved).');
            }

            $book->getDefaultStyle()->getNumberFormat()->setFormatCode('@'); // keep IDs as text

            // 1) Orders
            $ordersSheet = new Worksheet($book, $ordersSheetName);
            $book->addSheet($ordersSheet);
            $writtenOrders = $this->writeOrdersSheetPinned($ordersSheet, $columns, $with, $customNeeds, $connName, $inputs);
            log_message('[OrderExport] orders written', ['rows' => $writtenOrders]);

            // 2) Products
            $productSheet = new Worksheet($book, $productSheetName);
            $book->addSheet($productSheet);
            $writtenProducts = $this->writeOrderProductsSheetPinned(
                $productSheet,
                $products_columns,
                $with,
                $customNeeds,
                $connName,
                $inputs,
            );
            log_message('[OrderExport] order_products written', ['rows' => $writtenProducts]);

            // Invoice
            $invoiceSheet = new Worksheet($book, $invoiceSheetName);
            $book->addSheet($invoiceSheet);
            $writtenInvoices = $this->writeInvoicesSheetPinned($invoiceSheet, $invoiceColumns, $with, $connName, $inputs);
            log_message('[OrderExport] order_invoice written', ['rows' => $writtenInvoices]);

            // Supplier
            // $supplierSheet = new Worksheet($book, $supplierSheetName);
            // $book->addSheet($supplierSheet);
            // $writtenSuppliers = $this->writeSuppliersSheetPinned($supplierSheet, $supplierColumns, [], $connName, $inputs);
            // log_message('[OrderExport] supplier written', ['rows' => $writtenSuppliers]);

            // Store
            $storeSheet = new Worksheet($book, $storeSheetName);
            $book->addSheet($storeSheet);
            $writtenStores = $this->writeStoreMasterSheetPinned($storeSheet, $connName);
            log_message('[OrderExport] stores written', ['rows' => $writtenStores]);

            // DeliveryTime
            $deliverySheet = new Worksheet($book, $deliveryTimeSheetName);
            $book->addSheet($deliverySheet);
            $writtenDelivery = $this->writeDeliveryTimeSheetPinned($deliverySheet, $delivery_time_columns, $connName);
            log_message('[OrderExport] Delivery Times written', ['rows' => $writtenDelivery]);

            // Summary
            $summarySheet = new Worksheet($book, $summarySheetName);
            $book->addSheet($summarySheet);
            $this->writeSummarySheet($summarySheet);

            // Ensure Excel opens on the order pattern sheet.
            $targetSheet = $book->getSheetByName($ordersSheetName) ?? $book->getActiveSheet();
            $book->setActiveSheetIndex($book->getIndex($targetSheet));
            $targetSheet->setSelectedCell('A1');

            $writer = new Xlsx($book);
            $writer->setPreCalculateFormulas(false);
            if (method_exists($writer, 'setUseDiskCaching')) {
                $writer->setUseDiskCaching(true, $tmpDir);
            }

            $tmpOut = tempnam($tmpDir, 'order_export_');
            if (! is_string($tmpOut) || $tmpOut === '') {
                throw new RuntimeException('Failed to create temporary export file.');
            }

            try {
                $writer->save($tmpOut);
                $blob = @file_get_contents($tmpOut);
                if (is_string($blob) && $blob !== '') {
                    $ttlMinutes = max(1, (int) env('EXPORT_CACHE_MINUTES', env('ORDER_EXPORT_CACHE_MINUTES', 15)));
                    $exportCache->put($exportCacheKey, $blob, now()->addMinutes($ttlMinutes));
                }

                $stream = @fopen($tmpOut, 'rb');
                if ($stream !== false) {
                    fpassthru($stream);
                    fclose($stream);
                }
            } finally {
                @unlink($tmpOut);
                $book->disconnectWorksheets();
                unset($book);
            }

            $sec = round(microtime(true) - $t0, 3);
            log_message('[OrderExport] done', [
                'ordersRows' => $writtenOrders,
                'productRows' => $writtenProducts,
                'seconds' => $sec,
                'memory_mb' => round(memory_get_peak_usage(true) / 1048576, 1),
            ]);
        });
        // log_message('[OrderExport] plan', [
        //   'tenant' => $tenantSchema ?? $tenant_name,
        //   'user' => optional(current_user())->login_id,
        //   'excel_filename' => $filename,
        //   'sheets' => [
        //     'orders' => $ordersSheetName,
        //     'summary' => $summarySheetName,
        //     'products' => $productSheetName,
        //   ],
        //   'orders_headers' => $this->debugHeaders($columns),
        //   'products_headers' => $this->debugHeaders($products_columns),
        //   'with_keys' => $this->debugWithKeys($with),
        // ]);
        $response->headers->set('Content-Type', 'application/vnd.ms-excel.sheet.macroEnabled.12');
        $response->headers->set('Content-Disposition', "attachment; filename=\"{$filename}\"");
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');

        $this->changeDB($tenantSchema);
        log_message(sprintf('%s が %s の注文をエクスポート要求', optional(current_user())->login_id, $tenantSchema));

        return $response;
    }

    protected function writeDeliveryTimeSheetPinned(Worksheet $sheet, array $columns, string $connName): int
    {
        // 1) Header
        $headers = array_map(fn ($c) => $c['label'] ?? '', $columns);
        $sheet->fromArray([$headers], null, 'A1', true);

        // 2) Query (active only) + eager load minimal relation
        $q = DeliveryTime::on($connName)
            ->with(['delivery' => fn ($q) => $q->select(['delivery_id', 'service_name'])])
            ->where('del_flag', DeliveryTime::STATUS_ACTIVE) // <-- filter
            ->orderBy('delivery_time_id');

        // 3) Stream and write rows lazily
        $r = 2;
        $w = 0;
        $q->lazyById($this->exportChunkSize(), 'delivery_time_id')->each(function (DeliveryTime $dt) use (&$r, &$w, $sheet, $columns) {
            $ctx = $dt->toArray(); // array so data_get works with dot paths
            $row = $this->renderArrayRowByFields($ctx, $columns);
            $sheet->fromArray([$row], null, 'A'.$r, true);
            $r++;
            $w++;
            if ($w % 1000 === 0) {
                log_message('[DeliveryTimeExport] progress', ['rows' => $w]);
            }
        });

        // 4) Autosize + wrap
        $colCount = count($headers);
        $highestRow = $sheet->getHighestRow();

        if ($colCount <= 40) {
            foreach (range(1, $colCount) as $i) {
                $sheet->getColumnDimensionByColumn($i)->setAutoSize(true);
            }
        }
        foreach (range(1, $colCount) as $i) {
            $col = Coordinate::stringFromColumnIndex($i);
            $sheet
                ->getStyle($col.'1:'.$col.$highestRow)
                ->getAlignment()
                ->setWrapText(true);
        }

        return $w; // total rows written
    }

    /**
     * Write a single "Store Master" sheet with all data, including *all* tenantDefine.* items.
     * - Detects every tenantDefine key that matches /^item_\d+$/ and adds it as a column.
     * - One row per store. HasMany lists are newline-joined.
     */
    protected function writeStoreMasterSheetPinned(Worksheet $sheet, string $connName): int
    {
        // 0) Eager loads (same as before, but tenantDefine selects everything so we can detect all item_* keys)
        $with = [
            'prefecture' => fn ($q) => $q->select(['prefecture_id', 'prefecture_name']),
            'city' => fn ($q) => $q
                ->select(['city_id', 'city_name', 'prefecture_prefecture_id'])
                ->with(['prefecture' => fn ($qq) => $qq->select(['prefecture_id', 'prefecture_name'])]),
            'storeArea' => fn ($q) => $q->select(['store_area_id', 'store_area_name']),
            'group' => fn ($q) => $q->select(['store_group_id', 'group_name']),
            // Select all columns of tenantDefine so we can auto-detect item_* keys
            'tenantDefine',
            'store_has_users' => fn ($q) => $q->select(['user_id', 'store_store_id']),
            'posting_areas' => fn ($q) => $q
                ->select(['store_store_id', 'store_posting_area_id', 'posting_area_posting_area_id'])
                ->with([
                    'posting_area' => fn ($qq) => $qq
                        ->select([
                            'posting_area_id',
                            'city_city_id',
                            'area_name',
                            'household_count',
                            'latitude',
                            'longitude',
                            'posting_unit_price',
                        ])
                        ->with([
                            'city' => fn ($qqq) => $qqq
                                ->select(['city_id', 'city_name', 'prefecture_prefecture_id'])
                                ->with(['prefecture' => fn ($p) => $p->select(['prefecture_id', 'prefecture_name'])]),
                        ]),
                ]),
            'approved_users' => fn ($q) => $q
                ->select(['approval_user_id', 'user_id', 'store_store_id'])
                ->with(['user' => fn ($qq) => $qq->select(['id', 'login_id', 'email', 'user_name', 'note', 'del_flag'])]),
            'storeMainCategoryPrices' => fn ($q) => $q->select(['store_store_id', 'price', 'used_monthly_price']),
        ];

        // 1) Pre-scan to discover ALL tenant item_* keys across active stores
        $itemKeys = [];
        Store::on($connName)
            ->with(['tenantDefine'])
            ->where('del_flag', Store::STATUS_ACTIVE)
            ->select(['store_id']) // lightweight
            ->lazyById($this->exportChunkSize(), 'store_id')
            ->each(function (Store $s) use (&$itemKeys) {
                $t = $s->tenantDefine?->toArray() ?? [];
                foreach ($t as $k => $v) {
                    if (preg_match('/^item_\d+$/', $k)) {
                        $itemKeys[$k] = true; // set-like
                    }
                }
            });
        ksort($itemKeys, SORT_NATURAL); // item_1, item_2, ... natural order
        $itemKeys = array_keys($itemKeys); // finalize as ordered list

        // 2) Build headers
        $headers = [
            '店舗ID',
            '店舗コード',
            '店舗名',
            '店舗正式名',
            '郵便番号',
            '住所',
            '県名',
            '市区町村名',
            '店舗エリア名',
            '店舗グループ名',
            '電話番号',
            '営業時間',
            '月間予算',
            '基本送料',
            '緯度',
            '経度',
            '作成日時',
            '更新日時',
        ];
        // add all tenantDefine item_* as columns
        foreach ($itemKeys as $k) {
            // 表示名は「フリー項目N」に変換（item_12 → フリー項目12）。好みに応じて変えてOK
            $n = (int) substr($k, 5); // after 'item_'
            $headers[] = "フリー項目{$n}";
        }
        // HasMany summary columns
        $headers = array_merge($headers, [
            '配布エリア一覧（名称 / 市区町村 / 県 / 世帯数 / 単価）',
            '配布エリア数',
            '承認ユーザー一覧（login_id / email / user_name）',
            '承認ユーザー数',
            '店舗ユーザーID一覧（store_has_users）',
            '店舗ユーザー数',
        ]);

        $sheet->fromArray([$headers], null, 'A1', true);

        // 3) Main query for writing rows (full with)
        $r = 2;
        $w = 0;
        $q = Store::on($connName)->with($with)->where('del_flag', Store::STATUS_ACTIVE)->orderBy('store_id');

        $countBefore = (clone $q)->count();
        log_message('[StoreMasterExport] base query count', ['count' => $countBefore]);

        $q->lazyById($this->exportChunkSize(), 'store_id')->each(function (Store $store) use (&$r, &$w, $sheet, $itemKeys) {
            // BelongsTo/HasOne
            $prefName = $store->prefecture?->prefecture_name ?? '';
            $cityName = $store->city?->city_name ?? '';
            $areaName = $store->storeArea?->store_area_name ?? '';
            $groupName = $store->group?->group_name ?? '';

            // All tenant item_* values in the discovered order
            $tenant = $store->tenantDefine?->toArray() ?? [];
            $tenantVals = [];
            foreach ($itemKeys as $k) {
                $tenantVals[] = $tenant[$k] ?? '';
            }

            // posting_areas → newline list
            $paList = $store->posting_areas ?? collect();
            $paLines = [];
            foreach ($paList as $rel) {
                $pa = $rel->posting_area;
                if (! $pa) {
                    continue;
                }
                $pCity = $pa->city;
                $pPref = $pCity?->prefecture;
                $paLines[] = sprintf(
                    '%s / %s / %s / 世帯数:%s / 単価:%s',
                    (string) ($pa->area_name ?? ''),
                    (string) ($pCity->city_name ?? ''),
                    (string) ($pPref->prefecture_name ?? ''),
                    (string) ($pa->household_count ?? ''),
                    (string) ($pa->posting_unit_price ?? ''),
                );
            }
            $paCell = implode("\n", $paLines);
            $paCount = count($paLines);

            // approved_users → newline list
            $auList = $store->approved_users ?? collect();
            $auLines = [];
            foreach ($auList as $au) {
                $u = $au->user;
                $auLines[] = sprintf(
                    '%s / %s / %s',
                    (string) ($u->login_id ?? ''),
                    (string) ($u->email ?? ''),
                    (string) ($u->user_name ?? ''),
                );
            }
            $auCell = implode("\n", $auLines);
            $auCount = count($auLines);

            // store_has_users → IDs newline
            $shuList = $store->store_has_users ?? collect();
            $shuIds = [];
            foreach ($shuList as $s) {
                $id = (string) ($s->user_id ?? '');
                if ($id !== '') {
                    $shuIds[] = $id;
                }
            }
            $shuCell = implode("\n", $shuIds);
            $shuCount = count($shuIds);

            // Build final row
            $row = [
                $store->store_id,
                $store->store_cd,
                $store->store_name,
                $store->store_official_name,

                $store->postal_code ?? '',
                $store->address ?? '',
                $prefName,
                $cityName,
                $areaName,
                $groupName,

                $store->phone_no ?? '',
                $store->store_hours ?? '',

                $store->storeMainCategoryPrices?->sum('price') ?? '',
                $store->store_delivery_price,

                $store->latitude,
                $store->longitude,

                $store->created_at,
                $store->updated_at,
            ];

            // add all discovered tenant items
            $row = array_merge($row, $tenantVals);

            // add lists & counts
            $row = array_merge($row, [$paCell, $paCount, $auCell, $auCount, $shuCell, $shuCount]);

            $sheet->fromArray([$row], null, 'A'.$r, true);
            $r++;
            $w++;
            if ($w % 1000 === 0) {
                log_message('[StoreMasterExport] progress', ['rows' => $w]);
            }
        });

        // 4) Autosize + wrap list columns
        $colCount = count($headers); // safer than toArray(); you already know header count
        if ($colCount <= 160) {
            foreach (range(1, $colCount) as $i) {
                $sheet->getColumnDimensionByColumn($i)->setAutoSize(true);
            }
        }

        $highestRow = $sheet->getHighestRow();
        // last 6 columns are the list+count pairs (3 pairs)
        $firstListCol = $colCount - 6 + 1;

        for ($i = $firstListCol; $i <= $colCount; $i++) {
            $colLetter = Coordinate::stringFromColumnIndex($i);
            $sheet
                ->getStyle($colLetter.'1:'.$colLetter.$highestRow)
                ->getAlignment()
                ->setWrapText(true);

            // optional: give list columns a fixed width (autosize + wrap can be messy)
            $sheet->getColumnDimensionByColumn($i)->setWidth(60);
        }

        return $w;
    }

    /**
     * Create/replace a sheet and export invoices (one row per invoice) with parent order info.
     *
     * @return int number of written rows
     */
    protected function writeInvoicesSheetPinned(
        Worksheet $sheet,
        array $invoiceColumns, // columns for invoice sheet (use 'field' => '...')
        array $with, // can include strings or keyed closures
        string $connName,
        OrderInput $inputs,
    ): int {
        // 0) Header
        $headers = $this->buildSplitHeaders($invoiceColumns);
        $sheet->fromArray([$headers], null, 'A1', true);

        $r = 2; // next row
        $w = 0; // written rows

        // 1) Base query — extend $with safely (no array_unique on arrays with Closures!)
        // Keep original $with as-is; append ONLY the string we need if not present.
        $withPlus = $with;

        // Build a fast lookup of existing string relations (ignore closures)
        $stringWiths = [];
        foreach ($withPlus as $k => $v) {
            if (is_int($k) && is_string($v)) {
                $stringWiths[$v] = true;
            } elseif (is_string($k) && $v instanceof \Closure) {
                // keyed closure like ['invoices' => function($q){...}]
                $stringWiths[$k] = true;
            }
        }

        // Ensure nested invoice relations are eager-loaded
        if (! isset($stringWiths['invoices.invoice.supplier'])) {
            $withPlus[] = 'invoices.invoice.supplier';
        }

        $q = Order::on($connName)->with($withPlus)->where('del_flag', Order::STATUS_ACTIVE);
        $q = $this->applyOrderFilters($q, $inputs);
        $q->limit($this->orderExportMaxOrders());

        $countBefore = (clone $q)->count();
        log_message('[OrderExport] invoices base query count', ['count' => $countBefore]);

        // 2) Stream orders; write one row per invoice
        $q->lazyById($this->exportChunkSize(), 'order_id')->each(function (Order $order) use (&$r, &$w, $sheet, $invoiceColumns) {
            // invoices may be a Collection (preferred). Normalize to iterable.
            $invList = $order->invoices ?? [];
            if ($invList instanceof Collection) {
                $invList = $invList->all();
            }

            foreach ($invList as $inv) {
                // Compose a flattened context:
                // - Order fields at root (order_id, order_no, ...)
                // - The pivot/row (delivery_slip_id, invoice_order_id, ...) at root
                // - Nested invoice.* (invoice.invoice_cd, invoice.supplier.supplier_name, ...)
                // NOTE:
                // Use raw attributes instead of toArray() to avoid accessor/appended
                // attribute evaluation during export (e.g. filtered_amount -> total_cost).
                $orderBase = $order instanceof Model ? $order->getAttributes() : (array) $order;
                $pivotBase = $inv instanceof Model ? $inv->getAttributes() : (array) $inv;
                $invoiceModel = $inv->invoice ?? null;
                $invoiceBase = $invoiceModel instanceof Model ? $invoiceModel->getAttributes() : (array) $invoiceModel;
                $supplierModel = $invoiceModel?->supplier ?? null;
                if ($supplierModel instanceof Model) {
                    $invoiceBase['supplier'] = $supplierModel->getAttributes();
                }

                $context = array_merge($orderBase, $pivotBase, [
                    'invoice' => $invoiceBase ?: null,
                ]);

                $row = $this->renderArrayRowByFields($context, $invoiceColumns);
                $sheet->fromArray([$row], null, 'A'.$r, true);

                $r++;
                $w++;
                if ($w % 1000 === 0) {
                    log_message('[OrderExport] invoices progress', ['rows' => $w]);
                }
            }
        });

        // 3) Auto-size if reasonable number of columns
        if (count($headers) <= 80) {
            foreach (range(1, count($headers)) as $i) {
                $sheet->getColumnDimensionByColumn($i)->setAutoSize(true);
            }
        }

        return $w;
    }

    protected function writeOrdersSheetPinned(
        Worksheet $sheet,
        array $columns,
        array $with,
        array $customNeeds,
        string $connName,
        OrderInput $inputs,
    ): int {
        // Header
        $headers = $this->buildSplitHeaders($columns);
        $sheet->fromArray([$headers], null, 'A1', true);

        $r = 2;
        $w = 0;

        $q = Order::on($connName)->with($with)->where('del_flag', Order::STATUS_ACTIVE);
        $q = $this->applyOrderFilters($q, $inputs);
        $q->limit($this->orderExportMaxOrders());

        $countBefore = (clone $q)->count();
        log_message('[OrderExport] orders base query count', ['count' => $countBefore]);

        $q->lazyById($this->exportChunkSize(), 'order_id')->each(function (Order $order) use (&$r, &$w, $sheet, $columns) {
            log_message('[OrderExport] row start', [
                'row' => $r,
                'order_id' => $order->order_id ?? null,
                'order_no' => $order->order_no ?? null,
            ]);

            $row = $this->renderColumnsRow($order, $columns);
            $sheet->fromArray([$row], null, 'A'.$r, true);

            $r++;
            $w++;
            if ($w % 1000 === 0) {
                log_message('[OrderExport] orders progress', ['rows' => $w]);
            }
        });

        if (count($headers) <= 80) {
            foreach (range(1, count($headers)) as $i) {
                $sheet->getColumnDimensionByColumn($i)->setAutoSize(true);
            }
        }

        return $w;
    }

    protected function writeOrderProductsSheetPinned(
        Worksheet $sheet,
        array $columns,
        array $with,
        array $customNeeds,
        string $connName,
        OrderInput $inputs,
    ): int {
        $headers = $this->buildSplitHeaders($columns);
        $sheet->fromArray([$headers], null, 'A1', true);

        $r = 2;
        $w = 0;

        $q = Order::on($connName)
            ->with($with) // products.product, products.status, products.order, etc.
            ->where('del_flag', Order::STATUS_ACTIVE);
        $q = $this->applyOrderFilters($q, $inputs);
        $q->limit($this->orderExportMaxOrders());

        $countBefore = (clone $q)->count();
        log_message('[OrderExport] orders (for products) base query count', ['count' => $countBefore]);
        // log_message('[OrderExport] orders (for products) columns', $columns);

        $q->lazyById($this->exportChunkSize(), 'order_id')->each(function (Order $order) use (&$r, &$w, $sheet, $columns) {
            log_message('[OrderExport Product Sheet] row start', [
                'row' => $r,
                'order_id' => $order->order_id ?? null,
                'order_no' => $order->order_no ?? null,
            ]);
            foreach ($order->products as $op) {
                // Parent order carries eager `invoices`, `tax`, etc.; avoid N+1 and ensure invoice columns resolve.
                $op->setRelation('order', $order);
                $row = $this->renderColumnsRow($op, $columns);
                $sheet->fromArray([$row], null, 'A'.$r, true);
                $r++;
                $w++;
                if ($w % 1000 === 0) {
                    log_message('[OrderExport] order_products progress', ['rows' => $w]);
                }
            }
        });

        if (count($headers) <= 80) {
            foreach (range(1, count($headers)) as $i) {
                $sheet->getColumnDimensionByColumn($i)->setAutoSize(true);
            }
        }

        return $w;
    }

    protected function writeSuppliersSheetPinned(Worksheet $sheet, array $columns, array $with, string $connName, OrderInput $inputs): int
    {
        $supplierIds = (array) ($inputs->supplier_ids ?? []);
        $scope = null;

        if (! empty($supplierIds)) {
            $scope = function ($q) use ($supplierIds) {
                // Restricted to these suppliers only
                return $q->whereIn('supplier_id', $supplierIds);
            };
        }

        return $this->writeModelSheetPinned(
            $sheet,
            $columns,
            $with,
            $connName,
            Supplier::class,
            'supplier_id',
            $scope,
        );
    }

    /**
     * Generic sheet writer (pinned) for any Eloquent Model.
     *
     * - Mirrors writeOrdersSheetPinned behavior:
     *   * builds split headers
     *   * streams results lazily
     *   * uses your existing renderColumnsRow($record, $columns)
     *   * auto-sizes columns when reasonable
     *
     * @param  array  $columns  Column definitions (same shape you pass today)
     * @param  array  $with  Eager-load relations (strings and/or keyed closures OK)
     * @param  string  $connName  Connection name
     * @param  string  $modelClass  Fully-qualified model class (e.g., App\Models\Tenant\Back\Supplier::class)
     * @param  string  $primaryKey  Column to order by (e.g., 'supplier_id')
     * @param  callable|null  $scope  Optional: fn(Builder $q): Builder to apply extra filters (e.g., ->active())
     * @return int Number of rows written
     */
    protected function writeModelSheetPinned(
        Worksheet $sheet,
        array $columns,
        array $with,
        string $connName,
        string $modelClass,
        string $primaryKey,
        ?callable $scope = null,
    ): int {
        // 0) Header
        $headers = $this->buildSplitHeaders($columns);
        $sheet->fromArray([$headers], null, 'A1', true);

        $r = 2; // next row to write
        $w = 0; // written rows

        // 1) Base query
        /** @var Model|Builder $q */
        $q = $modelClass::on($connName)->with($with)->where('del_flag', $modelClass::STATUS_ACTIVE)->orderBy($primaryKey);

        // Optional extra scope (e.g., ->active(), tenant filters, search, etc.)
        if ($scope) {
            $q = $scope($q);
        }

        $countBefore = (clone $q)->count();
        log_message(sprintf('[Export %s] base query count', class_basename($modelClass)), ['count' => $countBefore]);

        // 2) Stream & write
        $q->lazyById($this->exportChunkSize(), $primaryKey)->each(function ($record) use (&$r, &$w, $sheet, $columns, $modelClass, $primaryKey) {
            // Light logging (adjust fields to your model)
            log_message(sprintf('[Export %s] row start', class_basename($modelClass)), [
                'row' => $r,
                $primaryKey => data_get($record, $primaryKey),
            ]);

            $row = $this->renderColumnsRow($record, $columns);
            $sheet->fromArray([$row], null, 'A'.$r, true);

            $r++;
            $w++;
            if ($w % 1000 === 0) {
                log_message(sprintf('[Export %s] progress', class_basename($modelClass)), ['rows' => $w]);
            }
        });

        // 3) Auto-size if reasonable
        if (count($headers) <= 80) {
            foreach (range(1, count($headers)) as $i) {
                $sheet->getColumnDimensionByColumn($i)->setAutoSize(true);
            }
        }

        return $w;
    }

    /**
     * Render a row using dot-paths in $columns[*]['field'] against an array/object $context.
     * Supports types similar to your order renderer (basic version shown; extend if needed).
     */
    protected function renderArrayRowByFields(array|Model $context, array $columns): array
    {
        $row = [];
        foreach ($columns as $c) {
            $path = $c['field'] ?? '';
            $val = $path !== '' ? data_get($context, $path) : null;

            // simple type hooks (extend if you need 'currency', 'list', etc.)
            $type = $c['type'] ?? null;
            if ($val === null || $val === '') {
                $val = $c['empty'] ?? '';
            } elseif ($type === 'currency') {
                $val = is_numeric($val) ? (float) $val : $val;
            } elseif ($type === 'value' && isset($c['valueKey'])) {
                $val = data_get($context, $c['valueKey'], $c['empty'] ?? '');
            } elseif ($type === 'latest' && isset($c['textKey'])) {
                $val = data_get($context, $c['textKey'], $c['empty'] ?? '');
            }

            $row[] = $val;
        }

        return $row;
    }

    // alias support
    /**
     * Map column-spec paths to real data paths without changing extractFromOp().
     * Handles exact keys and the tenantDefine → tenant_define namespace (incl. items).
     */
    protected function resolveAliasPath(string $path): string
    {
        // exact aliases first
        if ($path === 'product_status') {
            return 'product.status.product_status';
        }

        // namespace rename: product.tenantDefine... → product.tenant_define...
        // (covers product.tenantDefine, product.tenantDefine.item_*, etc.)
        if (strpos($path, 'product.tenantDefine') === 0) {
            return 'product.tenant_define'.substr($path, strlen('product.tenantDefine'));
        }

        return $path;
    }

    /**
     * Render one row from a $rowRoot (Order or OrderProduct) using $columns.
     * This is your foreach lifted into a single place.
     */
    protected function renderColumnsRow($rowRoot, array $columns): array
    {
        // --- helpers you already had ---
        $toArray = function ($v): array {
            if ($v instanceof Collection) {
                return $v->all();
            }
            if (is_iterable($v)) {
                return is_array($v) ? $v : iterator_to_array($v);
            }

            return [];
        };
        $get = function ($obj, string $path) {
            return $this->extractFromOp($obj, $this->resolveAliasPath($path));
        };

        $fmtJoin = function (array $parts): string {
            $buf = [];
            foreach ($parts as $p) {
                if ($p === null) {
                    continue;
                }
                $s = is_scalar($p) ? (string) $p : '';
                if ($s !== '') {
                    $buf[] = $s;
                }
            }

            return implode(' | ', $buf);
        };
        $filterApprovals = function (array $items, string $mode) use ($get): array {
            $out = [];
            foreach ($items as $it) {
                $supplierId = $get($it, 'supplier_supplier_id');
                $userSupplierId = $get($it, 'user.supplier_supplier_id');
                // supplier_supplier_id is stored as 0 (not null) for non-supplier users
                $isSupplier = ($supplierId !== null && $supplierId > 0) || ($userSupplierId !== null && $userSupplierId > 0);
                if ($mode === 'supplier' && $isSupplier) {
                    $out[] = $it;
                }
                if ($mode === 'normal' && ! $isSupplier) {
                    $out[] = $it;
                }
                // hq_confirmed=true → 本部承認
                if ($mode === 'hq' && (bool) $get($it, 'hq_confirmed') === true) {
                    $out[] = $it;
                }
                // store_manager_confirmed=true → 店長承認
                if ($mode === 'store_manager' && (bool) $get($it, 'store_manager_confirmed') === true) {
                    $out[] = $it;
                }
            }

            return $out;
        };
        $pickLatest = function (array $items, string $sortKey) use ($get) {
            $latest = null;
            $latestTs = null;
            foreach ($items as $it) {
                $raw = $get($it, $sortKey);
                if ($raw === null && $sortKey !== 'created_at') {
                    $raw = $get($it, 'created_at');
                }
                $ts = null;
                if ($raw instanceof \DateTimeInterface) {
                    $ts = $raw->getTimestamp();
                } elseif (is_numeric($raw)) {
                    $ts = (int) $raw;
                } elseif (is_string($raw) && trim($raw) !== '') {
                    $t = strtotime($raw);
                    if ($t !== false) {
                        $ts = $t;
                    }
                }
                if ($ts !== null && ($latestTs === null || $ts > $latestTs)) {
                    $latest = $it;
                    $latestTs = $ts;
                }
            }

            return $latest;
        };
        $projectListKey = function (array $items, ?string $key) use ($get): array {
            if (! $key) {
                return [];
            }
            $out = [];
            foreach ($items as $it) {
                $v = $get($it, $key);
                if ($v !== null && $v !== '') {
                    $out[] = $v;
                }
            }

            return $out;
        };

        $pickAt = function (array $items, int $index, ?string $key = null) use ($get) {
            if (! isset($items[$index])) {
                return null;
            }

            return $key ? $get($items[$index], $key) : $items[$index];
        };

        $pickLatestBy = function (array $items, ?string $sortKey, ?string $textKey = null) use ($get) {
            if (! $items) {
                return null;
            }
            if (! $sortKey) {
                // no sort key → fallback to last item
                $last = end($items);
                if ($last === false) {
                    return null;
                }

                return $textKey ? $get($last, $textKey) : $last;
            }
            $latest = null;
            $latestTs = null;
            foreach ($items as $it) {
                $raw = $get($it, $sortKey);
                if ($raw === null && $sortKey !== 'created_at') {
                    $raw = $get($it, 'created_at');
                }
                $ts = null;
                if ($raw instanceof \DateTimeInterface) {
                    $ts = $raw->getTimestamp();
                } elseif (is_numeric($raw)) {
                    $ts = (int) $raw;
                } elseif (is_string($raw) && trim($raw) !== '') {
                    $t = strtotime($raw);
                    if ($t !== false) {
                        $ts = $t;
                    }
                }
                if ($ts !== null && ($latestTs === null || $ts > $latestTs)) {
                    $latest = $it;
                    $latestTs = $ts;
                }
            }
            if (! $latest) {
                return null;
            }

            return $textKey ? $get($latest, $textKey) : $latest;
        };

        // --- your foreach, unchanged behavior ---
        $row = [];
        foreach ($columns as $col) {
            // 1) latest / latest-by
            if (in_array($col['type'] ?? null, ['latest', 'latest-by'], true)) {
                $items = $toArray($get($rowRoot, $col['field'] ?? ''));
                $sortKey = $col['sortKey'] ?? null; // allow null → fallback to last item
                $val = $pickLatestBy($items, $sortKey, $col['textKey'] ?? null);
                if (is_array($val) || is_object($val)) {
                    $val = '';
                }
                $row[] = $this->safeCell($val ?? ($col['empty'] ?? ''));

                continue;
            }

            // 2) list + split_list_into
            if (
                (($col['type'] ?? null) === 'list' || ($col['type'] ?? null) === 'list-multi') &&
                isset($col['split_list_into']) &&
                is_int($col['split_list_into'])
            ) {
                $vals = $this->extractListTexts($rowRoot, $col);
                $max = $col['split_list_into'];
                for ($i = 0; $i < $max; $i++) {
                    $row[] = $this->safeCell($vals[$i] ?? ($col['empty'] ?? ''));
                }

                continue;
            }

            // 3) count
            if (($col['type'] ?? null) === 'count') {
                $items = $toArray($get($rowRoot, $col['field'] ?? ''));
                $row[] = $this->safeCell((string) count($items));

                continue;
            }

            // 4) list-filtered
            if (($col['type'] ?? null) === 'list-filtered') {
                $items = $toArray($get($rowRoot, $col['field'] ?? ''));
                $mode = $col['filter'] ?? 'normal';
                $items = $filterApprovals($items, $mode);

                $textKeys = $col['textKeys'] ?? [];
                $texts = [];
                foreach ($items as $it) {
                    if (! $textKeys) {
                        $texts[] = '';

                        continue;
                    }
                    $parts = [];
                    foreach ($textKeys as $k) {
                        $parts[] = $get($it, $k);
                    }
                    $texts[] = $fmtJoin($parts);
                }

                if (isset($col['split_list_into']) && is_int($col['split_list_into'])) {
                    $max = $col['split_list_into'];
                    for ($i = 0; $i < $max; $i++) {
                        $row[] = $this->safeCell($texts[$i] ?? ($col['empty'] ?? ''));
                    }
                } else {
                    $row[] = $this->safeCell($texts ? implode(', ', $texts) : $col['empty'] ?? '');
                }

                continue;
            }
            // image-list
            if (($col['type'] ?? null) === 'image-list') {
                $arr = $toArray($get($rowRoot, $col['field'] ?? ''));
                $vals = $projectListKey($arr, $col['srcKey'] ?? null);
                $row[] = $this->safeCell($vals ? implode(', ', $vals) : $col['empty'] ?? '');

                continue;
            }

            // image-latest
            if (($col['type'] ?? null) === 'image-latest') {
                $arr = $toArray($get($rowRoot, $col['field'] ?? ''));
                $sortKey = $col['sortKey'] ?? 'display_order'; // reasonable default for images
                $val = $pickLatestBy($arr, $sortKey, $col['srcKey'] ?? null);
                $row[] = $this->safeCell($val ?? ($col['empty'] ?? ''));

                continue;
            }

            // image-at
            if (($col['type'] ?? null) === 'image-at') {
                $arr = $toArray($get($rowRoot, $col['field'] ?? ''));
                $idx = (int) ($col['index'] ?? 0);
                $val = $pickAt($arr, $idx, $col['srcKey'] ?? null);
                $row[] = $this->safeCell($val ?? ($col['empty'] ?? ''));

                continue;
            }

            // 5) list (no split)
            if (($col['type'] ?? null) === 'list' || ($col['type'] ?? null) === 'list-multi') {
                $vals = $this->extractListTexts($rowRoot, $col);
                $row[] = $this->safeCell($vals ? implode(', ', $vals) : $col['empty'] ?? '');

                continue;
            }

            // currency
            if (($col['type'] ?? null) === 'currency') {
                $v = $get($rowRoot, $col['field'] ?? '');
                $n = is_numeric($v) ? (float) $v : 0;
                $row[] = $this->safeCell(number_format($n));

                continue;
            }

            // boolean-ja
            if (($col['type'] ?? null) === 'boolean-ja') {
                $v = $get($rowRoot, $col['field'] ?? '');
                $row[] = $this->safeCell($v === true || $v === 1 || $v === '1' ? 'はい' : 'いいえ');

                continue;
            }

            // Pivot line subtotals (export sheet: one row = OrderHasProduct)
            $colType = $col['type'] ?? null;
            if (in_array($colType, ['first-match-by-id:calc-subtotal', 'first-match-by-id:calc-subtotal-with-tax'], true)) {
                if (! $rowRoot instanceof OrderHasProduct) {
                    $row[] = $this->safeCell($col['empty'] ?? '¥0');

                    continue;
                }
                $qtyKey = $col['qtyKey'] ?? 'quantity';
                $priceKey = $col['priceKey'] ?? 'price';
                $q = (float) ($get($rowRoot, $qtyKey) ?? 0);
                $p = (float) ($get($rowRoot, $priceKey) ?? 0);
                $net = $q * $p;
                if ($colType === 'first-match-by-id:calc-subtotal-with-tax') {
                    $defaultTaxModel = $this->getTaxModel();
                    $rate = (float) ($col['taxRate'] ?? (float) ($defaultTaxModel->tax_percentage ?? 10));
                    $roundMode = (string) ($col['round'] ?? ($defaultTaxModel->rounding_mode ?? 'floor'));
                    $roundUnit = (int) ($col['roundUnit'] ?? ((int) ($defaultTaxModel->rounding_unit ?? 1)));
                    $rawTax = $net * $rate / 100;
                    // Use trait rounding so all tax math respects the Fuji tax table configuration
                    $taxAmt = $roundMode === 'none'
                        ? $rawTax
                        : $this->roundToUnit($rawTax, $roundUnit, $roundMode);
                    $amount = $net + $taxAmt;
                } else {
                    $amount = $net;
                }
                $fmt = $col['format'] ?? 'currency';
                if ($fmt === 'currency') {
                    $row[] = $this->safeCell('¥'.number_format((float) $amount, 0, '.', ','));
                } else {
                    $row[] = $this->safeCell((string) $amount);
                }

                continue;
            }

            if (($col['type'] ?? null) === 'first-match-by-id') {
                $valueKey = $col['valueKey'] ?? ($col['textKey'] ?? '');
                $formatFirstMatch = function ($val) use ($col) {
                    if ($val === null || $val === '') {
                        return $col['empty'] ?? '';
                    }
                    $fmt = $col['format'] ?? null;
                    if ($fmt === 'currency' && is_numeric($val)) {
                        return number_format((float) $val);
                    }
                    if ($fmt === 'date') {
                        if ($val instanceof \DateTimeInterface) {
                            return $val->format('Y-m-d');
                        }
                        if (is_string($val) && trim($val) !== '') {
                            return $val;
                        }
                    }
                    if ($fmt === 'bool' || $fmt === 'boolean-ja') {
                        return ($val === true || $val === 1 || $val === '1') ? 'はい' : 'いいえ';
                    }
                    if ($fmt === 'number' && is_numeric($val)) {
                        return (string) (0 + $val);
                    }

                    return $val;
                };

                // 商品シート: 1行 = OrderHasProduct かつ field が order.products のときだけピボット直下を読む。
                // order.invoices / order.tenant_product_define 等は親 Order 上のコレクションを product_product_id で突合する。
                if ($rowRoot instanceof OrderHasProduct && (($col['field'] ?? '') === 'order.products')) {
                    $val = $get($rowRoot, $valueKey);
                    $row[] = $this->safeCell($formatFirstMatch($val));

                    continue;
                }

                $field = (string) ($col['field'] ?? 'order.products');

                $listRowRoot = $rowRoot;
                if ($rowRoot instanceof OrderHasProduct) {
                    $orderForList = $get($rowRoot, 'order');
                    if ($orderForList === null) {
                        $row[] = $this->safeCell($formatFirstMatch(null));

                        continue;
                    }
                    $listRowRoot = $orderForList;
                    if (str_starts_with($field, 'order.')) {
                        $field = substr($field, strlen('order.'));
                    }
                } elseif ($rowRoot instanceof Order && str_starts_with($field, 'order.')) {
                    // 発注シート: rowRoot が Order のとき field の order. は冗長（order.order は無い）
                    $field = substr($field, strlen('order.'));
                }

                $arr = $toArray($get($listRowRoot, $field));
                $matchKey = $col['matchKey'] ?? 'product.product_id';
                $myProdId = $get($rowRoot, 'product.product_id');
                if ($myProdId === null || $myProdId === '') {
                    $myProdId = $get($rowRoot, 'product_product_id');
                }
                $found = null;
                foreach ($arr as $it) {
                    $lineId = $get($it, $matchKey);
                    if ($lineId === null || $lineId === '') {
                        $lineId = $get($it, 'product_product_id');
                    }
                    if ($lineId == $myProdId) {
                        $found = $it;
                        break;
                    }
                }
                $val = $found ? $get($found, $valueKey) : null;
                $row[] = $this->safeCell($formatFirstMatch($val));

                continue;
            }

            // 6) fallback
            $val = $get($rowRoot, $col['field'] ?? '');
            if (($col['type'] ?? null) === 'value' && isset($col['valueKey'])) {
                $val = $get($val === null ? $rowRoot : $val, $col['valueKey']);
            }
            if (is_array($val) || is_object($val) || $val === null || $val === '') {
                $val = $col['empty'] ?? '';
            }
            $row[] = $this->safeCell($val);
        }

        return $row;
    }

    protected function buildSplitHeaders(array $columns): array
    {
        $headers = [];
        foreach ($columns as $c) {
            $label = $c['label'] ?? ($c['field'] ?? '');
            if (($c['type'] ?? null) === 'list' && isset($c['split_list_into']) && is_int($c['split_list_into'])) {
                $fmt = $c['split_header_fmt'] ?? '{label} #{n}';
                for ($i = 1; $i <= $c['split_list_into']; $i++) {
                    $headers[] = str_replace(['{label}', '{n}'], [$label, (string) $i], $fmt);
                }
            } else {
                $headers[] = $label;
            }
        }

        return $headers;
    }

    /**
     * Extract list of strings from a list/list-multi column.
     * - $root: the row root ($order or $op)
     * - $col:  the column config (expects 'field' and 'textKey')
     */
    protected function extractListTexts($root, array $col): array
    {
        // 1) Resolve collection node
        $node = $this->extractFromOp($root, $col['field'] ?? '');
        if (! is_iterable($node)) {
            return [];
        }

        // 2) Map each item by textKey (supports nested keys "a.b.c")
        $textKey = $col['textKey'] ?? null;
        $vals = [];
        foreach ($node as $item) {
            if ($textKey) {
                $v = $this->extractFromOp($item, $textKey);
            } else {
                // Fallback: stringify the item if no textKey given
                $v = is_scalar($item) ? $item : null;
            }
            if (is_scalar($v) || (is_object($v) && method_exists($v, '__toString'))) {
                $vals[] = (string) $v;
            }
        }

        return $vals;
    }

    /**
     * Extract a value from OrderHasProduct using a dot path like:
     * - "product.product_name"
     * - "status.status"
     * - "quantity" (scalar on $op)
     *
     * Implements 2-step lookup for product-related fields:
     * Step 1: Check OrderHasProduct snapshot field first (e.g., product_name, product_cd, supplier_name)
     * Step 2: If empty, fall back to product relation (e.g., product.product_name)
     */
    protected function extractFromOp($node, string $path)
    {
        if ($path === '' || $node === null) {
            return null;
        }

        $snapshotValue = function ($target, string $field) {
            if (is_array($target)) {
                return $target[$field] ?? null;
            }
            if (is_object($target)) {
                return $target->{$field} ?? null;
            }

            return null;
        };
        $hasUsableSnapshot = function (string $field, $value): bool {
            if ($value === null || $value === '') {
                return false;
            }

            // For lots, treat non-positive values as missing so we can fallback to product.lots.
            if ($field === 'lots' && is_numeric($value) && (float) $value <= 0) {
                return false;
            }

            return true;
        };
        $resolveProductFallback = function ($target, string $field) {
            return match ($field) {
                'size' => data_get($target, 'product.size')
                    ?? data_get($target, 'product.sizes.0.size'),
                'lots' => data_get($target, 'product.lots'),
                'category_name' => data_get($target, 'product.category_name')
                    ?? data_get($target, 'product.product_categories.category1.category_name')
                    ?? data_get($target, 'product.product_categories.category2.category_name')
                    ?? data_get($target, 'product.product_categories.category3.category_name')
                    ?? data_get($target, 'product.product_categories.category4.category_name')
                    ?? data_get($target, 'product.product_categories.category5.category_name'),
                'parent_category_name' => data_get($target, 'product.parent_category_name')
                    ?? data_get($target, 'product.product_categories.category1.parent_category_name')
                    ?? data_get($target, 'product.product_categories.category2.parent_category_name')
                    ?? data_get($target, 'product.product_categories.category3.parent_category_name')
                    ?? data_get($target, 'product.product_categories.category4.parent_category_name')
                    ?? data_get($target, 'product.product_categories.category5.parent_category_name'),
                default => null,
            };
        };

        // For plain snapshot-like paths, prefer snapshot then fallback to product relation.
        if (in_array($path, ['size', 'lots', 'category_name', 'parent_category_name'], true)) {
            $direct = $snapshotValue($node, $path);
            if ($hasUsableSnapshot($path, $direct)) {
                return $direct;
            }
            $fallback = $resolveProductFallback($node, $path);
            if ($fallback !== null && $fallback !== '') {
                return $fallback;
            }
        }

        // Prefer line snapshot name when resolving supplier.supplier_name (relation may be unloaded)
        if ($path === 'supplier.supplier_name') {
            $snapshot = null;
            if (is_array($node)) {
                $snapshot = $node['supplier_name'] ?? null;
            } elseif (is_object($node)) {
                $snapshot = $node->supplier_name ?? null;
            }
            if ($snapshot !== null && $snapshot !== '') {
                return $snapshot;
            }
        }

        // 商品マスタ列「サプライヤー名前」= product.supplier.supplier_name: prefer発注行スナップショット
        if ($path === 'product.supplier.supplier_name') {
            $snapshot = $snapshotValue($node, 'supplier_name');
            if ($snapshot !== null && $snapshot !== '') {
                return $snapshot;
            }
        }

        // Step 1: For "product.*" paths, try the snapshot field first
        // e.g., path="product.product_name" → try "product_name" snapshot field
        if ($path !== '' && str_starts_with($path, 'product.')) {
            $fieldParts = explode('.', $path);
            if (count($fieldParts) >= 2) {
                $snapshotField = $fieldParts[1]; // e.g., "product_name"
                $snapshot = null;

                // Check if node is OrderHasProduct instance or array
                if (is_array($node)) {
                    $snapshot = $node[$snapshotField] ?? null;
                } elseif (is_object($node)) {
                    $snapshot = $node->{$snapshotField} ?? null;
                }

                // If found and not empty, return it (Step 1 success)
                if ($hasUsableSnapshot($snapshotField, $snapshot)) {
                    return $snapshot;
                }

                // If snapshot is empty, some fields can still come from product relation.
                if (in_array($snapshotField, ['size', 'lots', 'category_name', 'parent_category_name'], true)) {
                    $fallback = $resolveProductFallback($node, $snapshotField);
                    if ($fallback !== null && $fallback !== '') {
                        return $fallback;
                    }
                }
                // Otherwise fall through to Step 2: use normal extraction via product relation
            }
        }

        foreach (explode('.', $path) as $seg) {
            if ($node === null) {
                return null;
            }

            $segAlt = $seg === 'tenant_define' ? 'tenantDefine' : $seg;

            // numeric index for arrays/collections
            if (ctype_digit($seg)) {
                $i = (int) $seg;
                if ($node instanceof Collection) {
                    $node = $node->values()->get($i);
                } elseif (is_array($node)) {
                    $node = $node[$i] ?? null;
                } else {
                    return null;
                }

                continue;
            }

            if (is_array($node)) {
                $node = $node[$seg] ?? ($node[$segAlt] ?? null);
            } elseif ($node instanceof Collection) {
                $arr = $node->toArray();
                $node = $arr[$seg] ?? ($arr[$segAlt] ?? null);
            } else {
                $node = $node->{$seg} ?? ($node->{$segAlt} ?? null);
            }
        }

        return $node;
    }

    protected function safeCell($v)
    {
        if ($v === null) {
            return '';
        }
        $s = (string) $v;

        return preg_match('/^[=\+\-@]/', $s) ? "'".$s : $s;
    }

    /** Example: second sheet (replace with real content) */
    protected function writeSummarySheet(Worksheet $sheet): void
    {
        $sheet->fromArray(
            [['項目', '値'], ['Exported At', now()->format('Y-m-d H:i:s')], ['Exported User', current_user()->login_id]],
            null,
            'A1',
            true,
        );
        $sheet->getColumnDimension('A')->setAutoSize(true);
        $sheet->getColumnDimension('B')->setAutoSize(true);
    }

    // -------------------
    // Helpers (same as before)
    // -------------------
    protected function resolveRelationsToWith(array $columns, array $supplierIds = []): array
    {
        // Includes only those products from those suppliers inside each order
        // Works even if supplier_ids is empty (returns all orders/products)
        // IN resolveRelationsToWith(array $columns)
        $product_relations = function ($query) use ($supplierIds) {
            $query
                ->select([
                    'product_order_id',
                    'order_order_id',
                    'product_product_id',
                    'delivery_date',
                    'quantity',
                    'supplier_confirmed',

                    'confirmed_delivery_date',
                    'price',
                    'product_name',
                    'product_cd',
                    'size',
                    'lots',
                    'category_name',
                    'parent_category_name',
                    'supplier_name',
                    'supplier_supplier_id',
                    'hq_confirmed',
                    'deliver_confirmed',
                    'status_name',
                    'store_manager_confirmed',
                    'rejected',
                    'total_cost_reduced',
                    'rejected_confirm',

                ])
                ->whereHas('product', function ($q) use ($supplierIds) {

                    if (empty($supplierIds)) {
                        return;
                    }

                    // Normalize to array
                    $ids = is_array($supplierIds) ? $supplierIds : [$supplierIds];

                    // Clean: keep only valid integers
                    $ids = array_values(array_filter(array_map('intval', $ids)));

                    if (! empty($ids)) {
                        $q->whereIn('supplier_supplier_id', $ids);
                    }
                })

                ->with([
                    'supplier' => function ($q) {
                        $q->select(['supplier_id', 'supplier_name', 'supplier_key', 'note']);
                    },
                    'product' => function ($query) use ($supplierIds) {
                        $query
                            ->select([
                                'product_id',
                                'product_name',
                                'product_cd',
                                'material', // 材質
                                'lots', // ロット数
                                'shipping_days', // 発送日数
                                'chirashi_id', // チラシID
                                'chirashi_thumbnail', // チラシサムネイル
                                'supplier_supplier_id', // サプライヤーID
                                'product_status_product_status_id', // ステータスID
                                'description', // 商品説明
                                // ▼ add the missing base fields used by your table list
                                'inventory',
                                'safety_inventory',
                                'del_flag',
                                'created_at',
                                'updated_at',
                                'billing_closing_day',
                                'billing_rule',
                            ])
                            ->when(! empty($supplierIds), function ($q2) use ($supplierIds) {
                                $ids = is_array($supplierIds) ? $supplierIds : [$supplierIds];
                                $ids = array_values(array_filter(array_map('intval', $ids)));

                                if (! empty($ids)) {
                                    $q2->whereIn('supplier_supplier_id', $ids);
                                }
                            })

                            ->with([
                                'sizes', // サイズ関係
                                // 画像（代表/一覧）
                                'images' => function ($q) {
                                    $q->select(['product_image_id', 'image_image_id', 'product_product_id', 'display_order'])->with([
                                        'image' => fn ($i) => $i->select(['image_id', 'image_filename', 'thumbnail_path', 'main_img']),
                                    ]);
                                },
                                // カテゴリと店舗グループ
                                'product_categories' => function ($q) {
                                    $q->select([
                                        'pcs_id',
                                        'product_product_id',
                                        'category_id_1',
                                        'category_id_2',
                                        'category_id_3',
                                        'category_id_4',
                                        'category_id_5',
                                    ])->with([
                                        'category1:category_id,category_name,category_type',
                                        'category2:category_id,category_name,category_type',
                                        'category3:category_id,category_name,category_type',
                                        'category4:category_id,category_name,category_type',
                                        'category5:category_id,category_name,category_type',
                                        'store_groups' => function ($q2) {
                                            $q2
                                                ->select(['pcs_id', 'product_category_pcs_id', 'store_group_store_group_id'])
                                                ->with(['store_group:store_group_id,group_name']);
                                        },
                                    ]);
                                },
                                'papers' => function ($q) {
                                    // IMPORTANT: include the FK used by belongsTo(Paper)
                                    // and the PK of ProductPaper (adjust if your PK is different)
                                    $q->select([
                                        'product_paper_id', // PK of ProductPaper (adjust if your model uses a different PK)
                                        'product_product_id', // FK to Product
                                        'paper_paper_id', // FK to Paper  ← THIS WAS MISSING
                                    ])->with([
                                        'paper' => function ($pq) {
                                            $pq->select(['paper_id', 'paper_name']); // columns on papers table
                                        },
                                    ]);
                                },
                                'depts' => function ($q) {
                                    // pivot + target columns; adjust names if different
                                    $q->select(['dept_products_id', 'product_id', 'dept_id'])->with([
                                        'dept' => fn ($d) => $d->select(['dept_id', 'dept_name', 'dept_cd']),
                                    ]);
                                },

                                'status' => fn ($q) => $q->select(['product_status_id', 'product_status']),
                                'supplier' => fn ($q) => $q->select(['supplier_id', 'supplier_name', 'supplier_key', 'billing_closing_day',
                                    'billing_rule', ]),

                                // テナント定義（既にOKならそのまま）
                                'tenantDefine' => fn ($q) => $q->select([
                                    'product_tenant_define_id',
                                    'product_product_id',
                                    ...array_map(fn ($i) => "item_$i", range(1, ProductTenantDefine::total_items)),
                                ]),
                                'orders' => function ($q) {
                                    $q->select([
                                        'product_order_id',
                                        'order_order_id',
                                        'product_product_id',
                                        'updated_at',
                                        'delivery_date',
                                        'quantity',
                                        'supplier_confirmed',
                                        // 'status_status_id',
                                        'confirmed_delivery_date',
                                        'price',
                                        'product_name',
                                        'product_cd',
                                        'supplier_name',
                                    ])->with([
                                        'order' => function ($oq) {
                                            $oq->select(['order_id', 'order_no', 'order_date', 'store_delivery_date', 'created_at']);
                                        },
                                    ]);
                                },
                            ]);
                    },
                    // 'status' => fn ($q) => $q->select(['status_id', 'status', 'status_type']),
                    'order' => function ($query) {
                        $query
                            ->select([
                                'order_id',
                                'order_no',
                                'order_date',
                                'title',
                                'total_cost',
                                'expense_category_expense_category_id',
                                'created_at',
                            ])
                            ->with([
                                'expense_category' => function ($query) {
                                    $query->select(['expense_category_id', 'expenses_category_name', 'note']);
                                },
                            ]);
                    },
                ]);
        };

        $with = [
            'deliveryTime' => function ($query) {
                $query->select(['delivery_time_id', 'delivery_delivery_id', 'delivery_time', 'delivery_time_cost'])->with([
                    'delivery' => function ($query) {
                        $query->select(['delivery_id', 'service_name', 'description', 'api', 'param']);
                    },
                ]);
            },
            'tax' => function ($query) {
                $query->select(['tax_id', 'tax_name', 'tax_percentage', 'del_flag']);
            },
            'expense_category' => function ($query) {
                $query->select(['expense_category_id', 'expenses_category_name', 'note']);
            },
            'order_has_status' => function ($query) {
                $query
                    ->select(['order_status_id', 'order_order_id', 'del_flag', 'status_status_id', 'created_at', 'updated_at'])
                    ->with([
                        'status' => function ($query) {
                            $query->select(['status_id', 'status', 'status_type']);
                        },
                    ]);
            },
            'order_has_stores' => function ($query) {
                $query
                    ->select(['order_store_id', 'order_order_id', 'store_store_id', 'address', 'del_flag', 'store_delivery'])
                    ->where('store_delivery', '=', false)
                    ->with([
                        'store' => function ($query) {
                            $query
                                ->select([
                                    'store_id',
                                    'city_city_id',
                                    'store_area_store_area_id',
                                    'prefecture_prefecture_id',
                                    'store_cd',
                                    'store_name',
                                    'store_official_name',
                                    'store_hours',
                                    'postal_code',
                                    'address',
                                    'latitude',
                                    'longitude',
                                    'phone_no',
                                    'store_delivery_price',
                                    'store_group_store_group_id',
                                ])
                                ->with([
                                    'prefecture' => function ($query) {
                                        $query->select(['prefecture_id', 'prefecture_name']);
                                    },
                                    'city' => function ($query) {
                                        $query->select(['city_id', 'city_name', 'prefecture_prefecture_id'])->with([
                                            'prefecture' => function ($query) {
                                                $query->select(['prefecture_id', 'prefecture_name']);
                                            },
                                        ]);
                                    },
                                    'storeArea' => function ($query) {
                                        $query->select(['store_area_id', 'store_area_name']);
                                    },
                                    'tenantDefine' => function ($query) {
                                        $query->select([
                                            'store_client_define_id',
                                            'store_store_id',
                                            ...array_map(fn ($i) => "item_$i", range(1, StoreTenantDefine::total_items)),
                                        ]);
                                    },

                                    'posting_areas' => function ($query) {
                                        $query->select(['store_store_id', 'store_posting_area_id', 'posting_area_posting_area_id'])->with([
                                            'posting_area' => function ($query) {
                                                $query
                                                    ->select([
                                                        'posting_area_id',
                                                        'city_city_id',
                                                        'area_name',
                                                        'household_count',
                                                        'latitude',
                                                        'longitude',
                                                        'posting_unit_price',
                                                    ])
                                                    ->with([
                                                        'city' => function ($query) {
                                                            $query->select(['city_id', 'city_name', 'prefecture_prefecture_id'])->with([
                                                                'prefecture' => function ($query) {
                                                                    $query->select(['prefecture_id', 'prefecture_name']);
                                                                },
                                                            ]);
                                                        },
                                                    ]);
                                            },
                                        ]);
                                    },
                                    'storeMainCategoryPrices' => fn ($q) => $q->select(['store_store_id', 'price', 'used_monthly_price']),
                                ]);
                        },
                    ]);
            },
            'order_has_stores_delivery' => function ($query) {
                $query
                    ->select(['order_store_id', 'order_order_id', 'store_store_id', 'address', 'del_flag', 'store_delivery'])
                    ->where('store_delivery', '=', true)
                    ->with([
                        'store' => function ($query) {
                            $query
                                ->select([
                                    'store_id',
                                    'city_city_id',
                                    'store_area_store_area_id',
                                    'prefecture_prefecture_id',
                                    'store_cd',
                                    'store_name',
                                    'store_official_name',
                                    'store_hours',
                                    'postal_code',
                                    'address',
                                    'latitude',
                                    'longitude',
                                    'phone_no',
                                    'store_delivery_price',
                                    'store_group_store_group_id',
                                ])
                                ->with([
                                    'prefecture' => function ($query) {
                                        $query->select(['prefecture_id', 'prefecture_name']);
                                    },
                                    'city' => function ($query) {
                                        $query->select(['city_id', 'city_name', 'prefecture_prefecture_id'])->with([
                                            'prefecture' => function ($query) {
                                                $query->select(['prefecture_id', 'prefecture_name']);
                                            },
                                        ]);
                                    },
                                    'storeArea' => function ($query) {
                                        $query->select(['store_area_id', 'store_area_name']);
                                    },
                                    'tenantDefine' => function ($query) {
                                        $query->select([
                                            'store_client_define_id',
                                            'store_store_id',
                                            ...array_map(fn ($i) => "item_$i", range(1, StoreTenantDefine::total_items)),
                                        ]);
                                    },

                                    'posting_areas' => function ($query) {
                                        $query->select(['store_store_id', 'store_posting_area_id', 'posting_area_posting_area_id'])->with([
                                            'posting_area' => function ($query) {
                                                $query
                                                    ->select([
                                                        'posting_area_id',
                                                        'city_city_id',
                                                        'area_name',
                                                        'household_count',
                                                        'latitude',
                                                        'longitude',
                                                        'posting_unit_price',
                                                    ])
                                                    ->with([
                                                        'city' => function ($query) {
                                                            $query->select(['city_id', 'city_name', 'prefecture_prefecture_id'])->with([
                                                                'prefecture' => function ($query) {
                                                                    $query->select(['prefecture_id', 'prefecture_name']);
                                                                },
                                                            ]);
                                                        },
                                                    ]);
                                            },
                                        ]);
                                    },
                                    'storeMainCategoryPrices' => fn ($q) => $q->select(['store_store_id', 'price', 'used_monthly_price']),
                                ]);
                        },
                    ]);
            },

            'invoices' => function ($query) use ($supplierIds) {
                $query
                    ->select([
                        // keys (must keep)
                        'invoice_order_id',
                        'order_order_id',
                        'invoice_invoice_id',

                        // IMPORTANT for per-product matching
                        'product_product_id',

                        // existing
                        'delivery_slip_id',

                        // computed billing columns (whatever you actually added)
                        'billing_date',
                        'billing_target_month',
                        'billing_closing_day',
                        'billing_rule',

                        'accounting_date',
                        'accounting_target_month',
                        'accounting_closing_day',
                        'accounting_rule',

                        // optional if you have them
                        // 'created_at',
                        // 'updated_at',
                        // 'del_flag',
                    ])
                  // optional: only active
                  // ->where('del_flag', \App\Models\Tenant\Back\Order::STATUS_ACTIVE)
                    ->with([
                        'invoice' => function ($query) use ($supplierIds) {
                            $query
                                ->select([
                                    // must include PK for relation to work
                                    'invoice_id',

                                    'delivery_delivery_id',
                                    'invoice_cd',
                                    'supplier_supplier_id',
                                ])
                                ->when(! empty($supplierIds), function ($q) use ($supplierIds) {
                                    $q->whereIn('supplier_supplier_id', $supplierIds);
                                })
                                ->with([
                                    'delivery' => function ($query) {
                                        $query->select(['delivery_id', 'service_name', 'description', 'api', 'request_key']);
                                    },
                                    'supplier' => function ($query) {
                                        $query->select(['supplier_id', 'supplier_name', 'supplier_key', 'note']);
                                    },
                                ]);
                        }, ]);
            },

            'products' => $product_relations,
            'posting_areas' => function ($query) {
                $query
                    ->select(['order_posting_area_id', 'posting_area_posting_area_id', 'order_order_id', 'posting_count'])
                    ->with([
                        'posting_area' => function ($query) {
                            $query->select([
                                'posting_area_id',
                                'city_city_id',
                                'area_name',
                                'household_count',
                                'latitude',
                                'longitude',
                                'posting_unit_price',
                            ]);
                        },
                    ]);
            },
            'approval_users' => function ($query) {
                $query
                    ->select([
                        'order_approve_id',
                        'order_order_id',
                        'store_store_id',
                        'user_id',
                        'status_name',
                        'supplier_supplier_id',
                        'hq_confirmed',
                        'store_manager_confirmed',
                        'created_at',
                        'updated_at',
                        'remarks',
                    ])
                    ->with([
                        'store' => function ($query) {
                            $query->select([
                                'store_id',
                                'city_city_id',
                                'store_area_store_area_id',
                                'prefecture_prefecture_id',
                                'store_cd',
                                'store_name',
                                'store_official_name',
                                'store_hours',
                                'postal_code',
                                'address',
                                'latitude',
                                'longitude',
                                'phone_no',
                                'store_delivery_price',
                                'store_group_store_group_id',
                            ]);
                        },
                        'user' => function ($query) {
                            $query->select(['id', 'login_id', 'tenant_id', 'supplier_supplier_id', 'del_flag']);
                        },
                        // 'status' => function ($query) {
                        //     $query->select(['status_id', 'status', 'status_type']);
                        // },
                    ]);
            },
            'tenantDefine' => function ($query) {
                $query->select([
                    'order_tenant_define_id',
                    'order_order_id',
                    ...array_map(fn ($i) => "item_$i", range(1, OrderTenantDefine::total_items)),
                ]);
            },
            'user' => function ($query) {
                $query->select(['id', 'login_id', 'tenant_id', 'supplier_supplier_id', 'del_flag']);
            },
        ];

        return $with;
    }

    protected function firstSegment(string $dotted): string
    {
        return explode('.', $dotted, 2)[0];
    }

    private function extractColumnValue($row, array $col, array $customNeeds = [])
    {
        $type = $col['type'] ?? '';

        // Split list cell: return the N-th item
        if ($type === 'list' && array_key_exists('_split_index', $col)) {
            return $this->extractListForSplit($row, $col);
        }

        // Regular list (non-split): join with comma (or keep your current behavior)
        if ($type === 'list') {
            $list = $this->extractFromOp($row, $col['field'] ?? '');
            if ($list instanceof Collection) {
                $list = $list->all();
            }
            if (! is_array($list)) {
                return $col['empty'] ?? '';
            }

            $textKey = $col['textKey'] ?? null;
            $vals = [];
            foreach ($list as $item) {
                $vals[] = $textKey ? $this->extractFromOp($item, $textKey) : $item;
            }

            return implode(',', array_map(fn ($v) => (string) ($v ?? ''), $vals));
        }

        // latest-by
        if ($type === 'latest-by') {
            $list = $this->extractFromOp($row, $col['field'] ?? '');
            if ($list instanceof Collection) {
                $list = $list->all();
            }
            if (! is_array($list) || empty($list)) {
                return $col['empty'] ?? '';
            }

            $sortKey = $col['sortKey'] ?? null;
            if ($sortKey) {
                usort($list, function ($a, $b) use ($sortKey) {
                    $va = $this->extractFromOp($a, $sortKey);
                    $vb = $this->extractFromOp($b, $sortKey);

                    // desc
                    return strcmp((string) $vb, (string) $va);
                });
            }
            $textKey = $col['textKey'] ?? null;

            return $textKey ? $this->extractFromOp($list[0], $textKey) : $list[0] ?? ($col['empty'] ?? '');
        }

        // value
        if ($type === 'value') {
            $base = $col['field'] === '.' ? $row : $this->extractFromOp($row, $col['field'] ?? '');
            if ($base === null) {
                return $col['empty'] ?? '';
            }
            $key = $col['valueKey'] ?? null;
            $val = $key ? $this->extractFromOp($base, $key) : $base;

            return $val ?? ($col['empty'] ?? '');
        }

        // default: direct path
        $val = $this->extractFromOp($row, $col['field'] ?? '');

        return $val ?? ($col['empty'] ?? '');
    }

    protected function dotGet($target, string $path)
    {
        if ($path === '') {
            return null;
        }
        $segments = explode('.', $path);
        $val = $target;
        foreach ($segments as $seg) {
            if ($val === null) {
                return null;
            }

            if (is_array($val)) {
                $val = $val[$seg] ?? null;

                continue;
            }
            if ($val instanceof Collection) {
                return null;
            }
            if (is_object($val)) {
                if (isset($val->{$seg})) {
                    $val = $val->{$seg};
                } elseif ($val instanceof \ArrayAccess && isset($val[$seg])) {
                    $val = $val[$seg];
                } else {
                    $val = data_get($val, $seg);
                }

                continue;
            }

            return null;
        }

        return $val;
    }

    protected function truthy($v): bool
    {
        return $v === true || $v === 1 || $v === '1';
    }

    protected function sanitizeFileName(string $name): string
    {
        $name = preg_replace('/[^\w\-.]+/u', '_', $name); // keep word chars, dash, dot, underscore

        return trim($name, '_');
    }

    protected function sanitizeSheetTitle(string $title): string
    {
        $title = preg_replace('/[\[\]\:\*\?\/\\\\]/', ' ', $title); // remove invalid
        $title = trim($title);
        if ($title === '') {
            $title = 'Sheet';
        }

        return mb_substr($title, 0, 31);
    }

    public function forceApproveStatusChange(OrderInput $input)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $order_approve_id = $input->order_approve_id;
        $status_id = (int) ($input->status_id ?? 0);
        $order_id = null;
        try {
            DB::beginTransaction();
            $approval = OrderHasApprove::query()->lockForUpdate()->findOrFail($order_approve_id);
            if ($status_id <= 0) {
                DB::rollBack();
                throw new Exception('ステータスIDが不正です。');
            }
            $statusName = (string) (
                Status::query()
                    ->where('status_id', $status_id)
                    ->where('del_flag', Status::STATUS_ACTIVE)
                    ->value('status') ?? ''
            );
            if ($statusName === '') {
                DB::rollBack();
                throw new Exception('指定されたステータスが存在しません。');
            }

            $approval->status_name = $statusName;
            $approval->save();
            $order_id = $approval->order_order_id;
            DB::commit();
            $order_data = $this->show($input, current_tenant(), $order_id);

            // Return with related label for the UI (optional)
            return $order_data;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }
    // ------------------------
    // Helper builders
    // ------------------------

    /**
     * Build a Closure to eager-load the DownloadCart->product relation with deep graph.
     * Use as: ->with(['product' => $this->productOnlyWithClosure($supplierIds)])
     *
     * @param  array<int>  $supplierIds  When $filterProductMasterBySupplier is true, restricts Product by master supplier_supplier_id.
     * @param  bool  $filterProductMasterBySupplier  False when parent is order_has_product already scoped by line supplier (order index/show).
     */
    private function productOnlyWithClosure(array $supplierIds = [], bool $filterProductMasterBySupplier = false): \Closure
    {
        $selector = ['pcs_id', 'product_product_id'];
        for ($key = 1; $key <= ProductCategory::CATEGORY_COUNT; $key++) {
            $selector[] = 'category_id_'.$key;
        }

        return function ($q) use ($supplierIds, $selector, $filterProductMasterBySupplier) {
            $q->select(['*'])
                ->when(
                    $filterProductMasterBySupplier && ! empty($supplierIds),
                    function ($qq) use ($supplierIds) {
                        $ids = array_values(array_filter(array_map('intval', $supplierIds), fn ($v) => $v > 0));
                        if (! empty($ids)) {
                            $qq->whereIn('supplier_supplier_id', $ids);
                        }
                    },
                )
                ->with([
                    'images' => function ($q) {
                        $q->select(['product_image_id', 'product_product_id', 'image_image_id', 'display_order'])
                            ->with([
                                'image' => function ($q2) {
                                    $q2->select([
                                        'image_id',
                                        'image_filename',
                                        'image_filesize',
                                        'image_fileext',
                                        'image_size',
                                        'dl_file',
                                        'thumbnail_path',
                                        'main_img',
                                    ]); // or other fields from images table
                                },
                            ])
                            ->orderBy('display_order')
                            ->orderBy('created_at');
                    },
                    'product_categories' => function ($query) use ($selector) {
                        $query->select($selector)->with([
                            'category1' => function ($query) {
                                $query->select(['category_id', 'category_cd', 'category_name', 'category_type']);
                            },
                            'category2' => function ($query) {
                                $query->select(['category_id', 'category_cd', 'category_name', 'category_type']);
                            },
                            'category3' => function ($query) {
                                $query->select(['category_id', 'category_cd', 'category_name', 'category_type']);
                            },
                            'category4' => function ($query) {
                                $query->select(['category_id', 'category_cd', 'category_name', 'category_type']);
                            },
                            'category5' => function ($query) {
                                $query->select(['category_id', 'category_cd', 'category_name', 'category_type']);
                            },
                            'store_groups' => function ($query) {
                                $query->select(['pcs_id', 'product_category_pcs_id', 'store_group_store_group_id'])->with([
                                    'store_group' => function ($query) {
                                        $query->select(['store_group_id', 'group_name', 'note']);
                                    },
                                ]);
                            },
                        ]);
                    },
                    'supplier',
                    'status' => function ($q) {
                        $q->select(['product_status_id', 'product_status', 'type']); // or whatever your status model uses
                    },
                    'depts' => function ($query) {
                        $query->select(['dept_products_id', 'product_id', 'dept_id'])->with([
                            'dept' => function ($query) {
                                $query->select(['dept_id', 'dept_cd', 'dept_name']);
                            },
                        ]);
                    },
                    'tenantDefine' => function ($query) {
                        $query->select([
                            'product_tenant_define_id',
                            'product_product_id',
                            ...array_map(fn ($i) => "item_$i", range(1, ProductTenantDefine::total_items)),
                        ]);
                    },
                    'orders' => function ($query) {
                        $query->select(['product_order_id', 'order_order_id', 'product_product_id'])->with([
                            'order' => function ($query) {
                                $query->select(['*'])->with([
                                    'expense_category' => function ($query) {
                                        $query->select(['expense_category_id', 'expenses_category_name', 'note']);
                                    },
                                ]);
                            },
                        ]);
                    },
                ]);
        };
    }

    /**
     * Eager-load Order->products (order_has_product) for index/show.
     * With non-empty $supplierIds, filters by order line supplier (order_has_product.supplier_supplier_id).
     * Do not use product master supplier here: e.g. order 171 lines are supplier 35 while product rows are supplier 3 (fuji).
     * Nested Product load skips master-supplier filter when lines are already scoped (second arg to productOnlyWithClosure).
     *
     * @param  array<int>  $supplierIds
     */
    private function productWithClosure(array $supplierIds): \Closure
    {
        return function ($query) use ($supplierIds) {
            $query
                ->select([
                    'product_order_id',
                    'order_order_id',
                    'product_product_id',
                    'delivery_date',
                    'quantity',
                    'supplier_confirmed',
                    'status_name',
                    'confirmed_delivery_date',
                    'price',
                    'product_name',
                    'product_cd',
                    'supplier_name',
                    'supplier_supplier_id',
                    'size',
                    'lots',
                    'category_name',
                    'parent_category_name',
                    'hq_confirmed',
                    'deliver_confirmed',
                    'store_manager_confirmed',
                    'rejected',
                    'rejected_confirm',
                    'is_confirming',
                ])
                ->when(! empty($supplierIds), function ($q) use ($supplierIds) {
                    $ids = array_values(array_filter(array_map('intval', $supplierIds), fn ($v) => $v > 0));
                    if (! empty($ids)) {
                        $q->whereIn('supplier_supplier_id', $ids);
                    }
                })
                ->with([
                    // Note: product relation here gets the deep graph
                    'product' => $this->productOnlyWithClosure($supplierIds, false),
                    'supplier' => function ($q) {
                        $q->select(['supplier_id', 'supplier_name', 'supplier_key', 'note']);
                    },
                    'defined',
                ]);
        };
    }

    /**
     * Convenience wrapper returning the keyed array for with().
     * Usage: ->with($this->withProduct($supplierIds))
     */
    private function withProduct(array $supplierIds = []): array
    {
        return ['product' => $this->productOnlyWithClosure($supplierIds)];
    }

    // ------------------------
    // Small utilities
    // ------------------------

    /** Normalize product IDs from scalar/array/comma-string into a unique int[] */
    private function normalizeIds(int|string|array|null $raw): array
    {
        if ($raw === null || $raw === '') {
            return [];
        }
        $arr = is_array($raw) ? $raw : [$raw];
        $ids = [];
        foreach ($arr as $v) {
            if (is_string($v) && str_contains($v, ',')) {
                foreach (explode(',', $v) as $p) {
                    $p = trim($p);
                    if ($p !== '' && is_numeric($p)) {
                        $ids[] = (int) $p;
                    }
                }
            } elseif ($v !== null && $v !== '' && is_numeric($v)) {
                $ids[] = (int) $v;
            }
        }

        return array_values(array_unique(array_filter($ids, fn ($n) => $n > 0)));
    }

    /**
     * Chunk size tuned for export stability on small CPU containers.
     */
    private function exportChunkSize(): int
    {
        $size = (int) env('EXPORT_CHUNK_SIZE', env('ORDER_EXPORT_CHUNK_SIZE', 1500));

        return max(500, min($size, 5000));
    }

    /**
     * Maximum number of orders included in Excel export.
     */
    private function orderExportMaxOrders(): int
    {
        $max = (int) env('EXPORT_MAX', env('ORDER_EXPORT_MAX_ORDERS', 1000));

        return max(1, min($max, 5000));
    }

    /** Download cart cache key (get list + invalidate on add/delete/clear) */
    private function downloadCartCacheKey(string $tenant, int $userId): string
    {
        return "download_cart:user:{$tenant}:{$userId}";
    }

    // ------------------------
    // Service methods
    // ------------------------

    /**
     * Add one or more products to the user's download cart (reactivate if exists).
     *
     * @return Collection|Exception
     */
    public function add_to_download_cart(OrderInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $login_user = current_user();
            if (! isset($login_user) || empty($login_user)) {
                throw new Exception(__('lang.not_found', ['type' => __('lang.user')]));
            }

            $supplierIds = (array) ($inputs->supplier_ids ?? []);
            // The frontend array is named product_ids, not product_id
            $product_ids = (array) ($inputs->product_ids ?? $inputs->product_id ?? []);

            if (empty($product_ids)) {
                throw new Exception('REQUIRED PRODUCT');
            }

            DB::beginTransaction();

            $touched = [];
            foreach ($product_ids as $pid) {
                // If it's passed as full objects sometimes instead of integers (just in case)
                $actual_pid = is_array($pid) ? ($pid['product_product_id'] ?? null) : $pid;
                if (! $actual_pid) {
                    continue;
                }

                // Check if already in cart
                $row = DownloadCart::where('user_id', $login_user->id)
                    ->where('product_product_id', $actual_pid)
                    ->first();

                if (! $row) {
                    $row = DownloadCart::create([
                        'user_id' => $login_user->id,
                        'product_product_id' => $actual_pid,
                        'del_flag' => DownloadCart::STATUS_ACTIVE,
                    ]);
                } else {
                    // if it was logically deleted, revive it
                    $row->update(['del_flag' => DownloadCart::STATUS_ACTIVE]);
                }
                $touched[] = $row->download_cart_id;
            }

            DB::commit();

            Cache::forget($this->downloadCartCacheKey(current_tenant(), (int) $login_user->id));

            // Correct: with() must be key => closure
            $builder = DownloadCart::with(
                array_merge(
                    $this->withProduct($supplierIds), // ['product' => closure]
                    ['user'], // simple relation string
                ),
            )->whereIn('download_cart_id', $touched);

            if (! empty($supplierIds)) {
                $builder->whereHas('product', fn ($q) => $q->whereIn('supplier_supplier_id', $supplierIds));
            }

            return $builder->get();
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Soft delete a single download cart item.
     *
     * @return DownloadCart|Exception
     */
    public function delete_download_cart(OrderInput $inputs, int $download_cart_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $login_user = current_user();
            if (! $login_user) {
                throw new Exception(__('lang.not_found', ['type' => __('lang.user')]));
            }

            $supplierIds = (array) ($inputs->supplier_ids ?? []);

            DB::beginTransaction();

            $row = DownloadCart::where('download_cart_id', $download_cart_id)->where('user_id', $login_user->id)->first();

            if (! $row) {
                throw new Exception(__('lang.not_found', ['type' => 'CART']));
            }

            $row->del_flag = DownloadCart::STATUS_DELETED;
            $row->save();

            DB::commit();

            Cache::forget($this->downloadCartCacheKey(current_tenant(), (int) $login_user->id));

            $builder = DownloadCart::with(array_merge($this->withProduct($supplierIds), ['user']))->where(
                'download_cart_id',
                $download_cart_id,
            );

            if (! empty($supplierIds)) {
                $builder->whereHas('product', fn ($q) => $q->whereIn('supplier_supplier_id', $supplierIds));
            }

            return $builder->first();
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Bulk delete download cart items by product IDs (soft delete).
     *
     * @return Collection|Exception
     */
    public function delete_download_cart_by_products(OrderInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $login_user = current_user();
            if (! $login_user) {
                throw new Exception(__('lang.not_found', ['type' => __('lang.user')]));
            }

            $supplierIds = (array) ($inputs->supplier_ids ?? []);
            $productIds = $this->normalizeIds($inputs->product_id);
            if (empty($productIds)) {
                throw new Exception('REQUIRED PRODUCT');
            }

            DB::beginTransaction();

            $affected = DownloadCart::where('user_id', $login_user->id)->whereIn('product_product_id', $productIds)->get();

            foreach ($affected as $row) {
                $row->del_flag = DownloadCart::STATUS_DELETED;
                $row->save();
            }

            DB::commit();

            Cache::forget($this->downloadCartCacheKey(current_tenant(), (int) $login_user->id));

            $builder = DownloadCart::with(array_merge($this->withProduct($supplierIds), ['user']))
                ->where('user_id', $login_user->id)
                ->whereIn('product_product_id', $productIds);

            if (! empty($supplierIds)) {
                $builder->whereHas('product', fn ($q) => $q->whereIn('supplier_supplier_id', $supplierIds));
            }

            return $builder->get();
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Clear the entire download cart for the current user (soft delete).
     *
     * @return Collection|Exception
     */
    public function clear_download_cart(OrderInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $login_user = current_user();
            if (! $login_user) {
                throw new Exception(__('lang.not_found', ['type' => __('lang.user')]));
            }

            $supplierIds = (array) ($inputs->supplier_ids ?? []);

            DB::beginTransaction();

            $rows = DownloadCart::where('user_id', $login_user->id)->where('del_flag', DownloadCart::STATUS_ACTIVE)->get();

            foreach ($rows as $row) {
                $row->del_flag = DownloadCart::STATUS_DELETED;
                $row->save();
            }

            DB::commit();

            Cache::forget($this->downloadCartCacheKey(current_tenant(), (int) $login_user->id));

            $builder = DownloadCart::with(array_merge($this->withProduct($supplierIds), ['user']))
                ->where('user_id', $login_user->id)
                ->whereIn('download_cart_id', $rows->pluck('download_cart_id'));

            if (! empty($supplierIds)) {
                $builder->whereHas('product', fn ($q) => $q->whereIn('supplier_supplier_id', $supplierIds));
            }

            return $builder->get();
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Retrieve all download cart items for the current user (paginated).
     *
     * @return LengthAwarePaginator|Exception
     */
    public function get_download_cart(OrderInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $login_user = current_user();
            if (! $login_user) {
                throw new Exception(__('lang.not_found', ['type' => __('lang.user')]));
            }

            $supplierIds = (array) ($inputs->supplier_ids ?? []);
            $parentMainCatId = $inputs->parent_main_category_id ?? null;
            $delFlagStrict = $inputs->del_flag !== null && $inputs->del_flag !== '';

            $isCacheable = empty($supplierIds)
                && ($parentMainCatId === null || $parentMainCatId === '')
                && ! $delFlagStrict;

            $tenant = current_tenant();
            $cacheKey = $this->downloadCartCacheKey($tenant, (int) $login_user->id);

            if ($isCacheable) {
                return Cache::remember($cacheKey, now()->addMinutes(5), function () use ($inputs, $login_user, $supplierIds) {
                    return $this->get_download_cart_query($inputs, $login_user, $supplierIds)->orderBy('download_cart_id', 'ASC')->paginate(100);
                });
            }

            return $this->get_download_cart_query($inputs, $login_user, $supplierIds)->orderBy('download_cart_id', 'ASC')->paginate(100);
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Build download cart query for current user (used by get_download_cart and cache closure).
     *
     * @param  User  $login_user
     */
    private function get_download_cart_query(OrderInput $inputs, $login_user, array $supplierIds): Builder
    {
        $q = DownloadCart::with(array_merge($this->withProduct($supplierIds), ['user']))
            ->where('user_id', $login_user->id);

        if ($inputs->del_flag !== null && $inputs->del_flag !== '') {
            $q->where('del_flag', $inputs->del_flag);
        } else {
            $q->where('del_flag', DownloadCart::STATUS_ACTIVE);
        }

        if (! empty($supplierIds)) {
            $q->whereHas('product', fn ($qq) => $qq->whereIn('supplier_supplier_id', $supplierIds));
        }

        $parentMainCatId = $inputs->parent_main_category_id ?? null;
        if ($parentMainCatId !== null && $parentMainCatId !== '') {
            $mainCatId = is_numeric($parentMainCatId) ? (int) $parentMainCatId : null;
            if ($mainCatId > 0) {
                $q->whereHas('product', function ($qq) use ($mainCatId) {
                    $qq->whereHas('product_categories', function ($q2) use ($mainCatId) {
                        $q2->whereHas('category1', fn ($q3) => $q3->where('product_main_category_id', $mainCatId));
                    });
                });
            }
        }

        return $q;
    }

    // ─────────────────────────────────────────────────────────────
    // Simple header debugger: "ラベル => フィールド (type)"
    private function debugHeaders(array $cols): array
    {
        return array_map(function ($c) {
            $label = $c['label'] ?? '';
            $field = $c['field'] ?? '';
            $type = $c['type'] ?? '';

            return trim($label.' => '.$field.($type ? " ($type)" : ''));
        }, $cols);
    }

    // Show eager-load tree keys only (compact)
    private function debugWithKeys(array $with): array
    {
        // $with can contain closures or nested arrays
        return array_map(function ($k) {
            return is_int($k) ? '[closure]' : (string) $k;
        }, array_keys($with));
    }

    // Preview a few orders with a few products (kept small to avoid log spam)
    private function previewOrdersForLog($connName, array $with, int $ordersN = 3, int $productsN = 3): array
    {
        $orders = Order::on($connName)
            ->where('del_flag', Order::STATUS_ACTIVE)
            ->with($with)
            ->orderByDesc('order_id')
            ->limit($ordersN)
            ->get();

        return $orders
            ->map(function ($o) use ($productsN) {
                return [
                    'order_id' => $o->order_id,
                    'order_no' => $o->order_no,
                    'order_date' => $o->order_date,
                    'title' => $o->title,
                    'total_cost' => $o->total_cost,
                    'status' => optional($o->order_has_status->last())->status->status ?? null,
                    'products' => $o->products
                        ->take($productsN)
                        ->map(function ($po) {
                            return [
                                'product_order_id' => $po->product_order_id,
                                'product_id' => $po->product_product_id,
                                'qty' => $po->quantity,
                                'delivery_date' => $po->delivery_date,
                                'confirmed_delivery_date' => $po->confirmed_delivery_date,
                                'supplier_confirmed' => $po->supplier_confirmed,
                                'status' => optional($po->status)->status ?? null,
                                'product' => $po->relationLoaded('product') && $po->product
                                    ? [
                                        'cd' => $po->product->product_cd,
                                        'name' => $po->product->product_name,
                                        'size' => $po->product->size,
                                        'lots' => $po->product->lots,
                                        'supplier' => optional($po->product->supplier)->supplier_name,
                                    ]
                                    : null,
                            ];
                        })
                        ->values(),
                ];
            })
            ->values()
            ->toArray();
    }

    // Preview product rows (as they will appear on 商品リスト) derived from the same order sample
    private function previewProductsForLog($connName, array $with, int $rowsN = 5): array
    {
        // Grab some product_order rows and expand product
        //  Correct: key the closure by the relation name on OrderHasProduct
        $poRows = OrderHasProduct::on($connName)
            ->with(['order', 'product', 'status'])
            ->orderByDesc('product_order_id')
            ->limit($rowsN)
            ->get();

        return $poRows
            ->map(function ($po) {
                $p = $po->product;

                return [
                    'product_order_id' => $po->product_order_id,
                    'order_id' => $po->order_order_id,
                    'product_id' => $po->product_product_id,
                    'qty' => $po->quantity,
                    'delivery_date' => $po->delivery_date,
                    'status' => optional($po->status)->status ?? null,
                    'product' => $p
                      ? [
                          'cd' => $p->product_cd,
                          'name' => $p->product_name,
                          'size' => $p->size,
                          'material' => $p->material,
                          'lots' => $p->lots,
                          'ship_days' => $p->shipping_days,
                          'supplier' => optional($p->supplier)->supplier_name,
                          'status' => optional($p->status)->product_status,
                          'inv_latest' => $p->inventory,
                          'paper_names' => $p->relationLoaded('papers') && $p->papers ? $p->papers->pluck('paper_name')->take(3)->values() : [],
                          'depts' => $p->relationLoaded('depts') && $p->depts
                              ? $p->depts->pluck('dept.name')->filter()->take(3)->values()
                              : [],
                      ]
                      : null,
                ];
            })
            ->values()
            ->toArray();
    }

    protected function extractListForSplit($rootRow, array $col)
    {
        // Resolve the list node (e.g. product.orders)
        $list = $this->extractFromOp($rootRow, $col['field'] ?? '');
        if (! $list) {
            return null;
        }

        // Normalize to array
        if ($list instanceof Collection) {
            $list = $list->all();
        } elseif (! is_array($list)) {
            return null;
        }

        // Map each item to text via textKey
        $textKey = $col['textKey'] ?? null;
        $vals = [];
        foreach ($list as $item) {
            $vals[] = $textKey ? $this->extractFromOp($item, $textKey) : $item;
        }

        $idx = (int) ($col['_split_index'] ?? 0);

        return array_key_exists($idx, $vals) ? $vals[$idx] : $col['empty'] ?? '';
    }

    public function getUserPriorityRole(): string
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $user = current_user();
        $supplierId = $user->supplier_supplier_id ?? 0;
        if (has_permission([Permission::ADMIN])) {
            return 'unknown'; // force admin as highest role
        }
        // Priority: HQ > Store Manager > Supplier
        if (has_permission([Permission::HEADQUARTER_APPROVAL])) {
            // 既存コードでは 'hq_manager' を使用しているので合わせる
            return 'hq_manager';
        }

        if (has_permission([Permission::STORE_MANAGER_APPROVAL])) {
            return 'store_manager';
        }

        if (! empty($supplierId) && (int) $supplierId !== 0) {
            return 'supplier';
        }

        return 'unknown';
    }

    protected function resolveProductCategoryID(): array
    {
        $user = current_user();
        if (! $user) {
            return [];
        }

        // Load product main categories assigned to the user
        $categories = $user->productMainCategories()->get(['product_main_category_id']);

        return $categories->pluck('product_main_category_id')->filter()->unique()->values()->all();
    }

    /**
     * Soft delete an order.
     *
     * @param OrderInput \$inputs The validated request.
     * @param string \$tenant_name The tenant identifier.
     * @param string \$id The order ID.
     * @return array|Exception
     *
     * @throws Exception
     */
    public function rejected_confirmed(OrderInput $inputs, string $tenant_name, string $order_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        DB::beginTransaction();

        try {
            // 1) 対象オーダーを取得（ログ用）
            $order = Order::where('order_id', $order_id)->where('del_flag', Order::STATUS_ACTIVE)->first();

            if (! $order) {
                // オーダーがなければロールバック & 例外
                DB::rollBack();
                // 好きな例外投げでも send_api でもOK
                throw new RuntimeException('対象の発注が見つかりません。');
            }

            // 2) このオーダーに紐づく全商品を「却下確認済み」にする
            OrderHasProduct::where('order_order_id', $order_id)->update(['rejected_confirm' => true]);

            // 3) ログ追加
            $log = [
                'descriptions' => '発注情報の却下を確認しました。',
            ];
            $this->addLog($order, $log);

            // 4) アクティビティ
            $this->addRecentActivity('発注情報の却下を確認しました');

            DB::commit();

            return [
                'order_id' => $order_id,
            ];
        } catch (Throwable $ex) {
            DB::rollBack();
            // プロジェクトの標準エラーハンドリングに合わせて
            // return $this->send_api_error(...) でもOK
            throw $ex;
        }
    }

    protected function normalizeBracketAttributes(array $attrs): array
    {
        $result = [];

        foreach ($attrs as $key => $value) {
            // Match "store[0]", "items[1]", "category_name[2]" etc.
            if (preg_match('/^([^\[]+)\[(\d+)\]$/', $key, $m)) {
                $base = $m[1]; // e.g. "store"
                $idx = (int) $m[2]; // e.g. 0

                if (! array_key_exists($base, $result)) {
                    $result[$base] = [];
                }

                $result[$base][$idx] = $value;
            } else {
                // Normal key (no [index]) stays as-is
                $result[$key] = $value;
            }
        }

        // Reindex numeric arrays to [0,1,2,...]
        foreach ($result as $k => $v) {
            if (is_array($v)) {
                ksort($v);
                // if it's an array with numeric keys → make it a clean list
                if (array_keys($v) === range(0, count($v) - 1)) {
                    $result[$k] = $v;
                } else {
                    // if you want to always force to list:
                    $result[$k] = array_values($v);
                }
            }
        }

        return $result;
    }

    protected function normalizeOrderDate(mixed $value): ?string
    {
        // empty / null → treat as no date
        if ($value === null || $value === '' || $value === false) {
            return null;
        }

        // 1) Excel serial (e.g. 46002)
        if (is_numeric($value)) {
            try {
                // Convert using PhpSpreadsheet helper
                $dt = ExcelDate::excelToDateTimeObject($value); // returns \DateTime

                return $dt->format('Y-m-d'); // or 'Y-m-d H:i:s' if your column is timestamp
            } catch (Throwable $e) {
                // fall through to string parse or return null
            }
        }

        // 2) Normal date string (e.g. "2025/11/26", "2025-11-26")
        if (is_string($value)) {
            try {
                return Carbon::parse($value)->format('Y-m-d');
            } catch (Throwable $e) {
                return null;
            }
        }

        // Fallback
        return null;
    }

    /**
     * Line-level dates must include a year (e.g. 2026-04-17).
     * Rejects partial values like "4/17" to avoid DB date cast errors.
     */
    protected function normalizeStrictLineDate(mixed $value, int $productId, string $fieldLabel): ?string
    {
        if ($value === null || $value === '' || $value === false) {
            return null;
        }

        if (! is_string($value)) {
            throw new Exception("商品ID {$productId}: {$fieldLabel}は YYYY-MM-DD 形式で入力してください。");
        }

        $raw = trim($value);
        if ($raw === '') {
            return null;
        }

        if (! preg_match('/^\d{4}[-\/]\d{1,2}[-\/]\d{1,2}$/', $raw)) {
            throw new Exception("商品ID {$productId}: {$fieldLabel}は YYYY-MM-DD 形式で入力してください（例: 2026-04-17）。");
        }

        try {
            return Carbon::parse(str_replace('/', '-', $raw))->format('Y-m-d');
        } catch (Throwable $e) {
            throw new Exception("商品ID {$productId}: {$fieldLabel}の値が不正です。");
        }
    }

    public function importExpense($order_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $inputs = new OrderInput;
        $tenant_name = current_tenant();
        ExpenseCategoryCache::bump();
        // Your existing "show" result (object/array mixed)
        $order = $this->show($inputs, $tenant_name, $order_id);
        log_message('TO Import Order: ', $order->toArray());

        return DB::transaction(function () use ($order, $order_id) {
            // -----------------------------
            // 0) Basic guard + helpers
            // -----------------------------
            if (empty($order) || empty($order->order_id ?? ($order['order_id'] ?? null))) {
                throw new Exception("Order not found or invalid payload for order_id={$order_id}");
            }

            // Normalize getter (array OR object)
            $get = function ($src, $key, $default = null) {
                if (is_array($src)) {
                    return $src[$key] ?? $default;
                }
                if (is_object($src)) {
                    return $src->{$key} ?? $default;
                }

                return $default;
            };

            $asArray = function ($v): array {
                if (is_array($v)) {
                    return $v;
                }
                if ($v instanceof Collection) {
                    return $v->all();
                }
                if (is_iterable($v)) {
                    return iterator_to_array($v);
                }

                return [];
            };

            $orderId = (int) $get($order, 'order_id');
            $now = now();
            $ctxBase = [
                'order_id' => $orderId,
                'order_no' => $get($order, 'order_no'),
                'tenant' => current_tenant(),
            ];

            $lg = function (string $msg, array $ctx = []) use ($ctxBase) {
                // If you want Laravel Log instead:
                // \Illuminate\Support\Facadeslog_message($msg, $ctxBase + $ctx);

                // Your helper
                log_message($msg, $ctxBase + $ctx);
            };

            // -----------------------------
            // 1) Prepare invoice map ONCE
            // -----------------------------
            $invoices = $asArray($get($order, 'invoices', []));
            $invoiceByProduct = []; // product_id => [invoiceRows...]
            foreach ($invoices as $inv) {
                $pid = (int) $get($inv, 'product_product_id', 0);
                if ($pid > 0) {
                    $invoiceByProduct[$pid][] = $inv;
                }
            }

            // -----------------------------
            // 2) Helpers: accounting_target_month + main category per line
            // -----------------------------
            $isLineExcludedFromExpenseImport = function ($line) use ($get): bool {
                if ($get($line, 'rejected', false)) {
                    return true;
                }

                if ($get($line, 'rejected_confirm', false)) {
                    return true;
                }

                if (! $get($line, 'supplier_confirmed', false)) {
                    return true;
                }

                return false;
            };

            // Split key: snapshot category on order_has_product (same source as command filters)
            $getOrderLineExpenseCategoryName = function ($line) use ($get): string {
                $name = trim((string) $get($line, 'category_name', ''));
                if ($name !== '') {
                    return $name;
                }

                $parent = trim((string) $get($line, 'parent_category_name', ''));
                if ($parent !== '') {
                    return $parent;
                }

                return '未分類';
            };

            $getAccountingTargetMonthForProduct = function (int $productId) use ($invoiceByProduct, $get, $order) {
                // Prefer invoice's accounting_target_month (first non-empty)
                $invRows = $invoiceByProduct[$productId] ?? [];
                foreach ($invRows as $inv) {
                    $m = $get($inv, 'accounting_target_month', null);
                    if (! empty($m)) {
                        return (string) $m;
                    }

                    $d = $get($inv, 'accounting_date', null);
                    if (! empty($d)) {
                        return Carbon::parse($d)->format('Y-m');
                    }
                }

                // Fallback to order-level
                $m = $get($order, 'accounting_target_month', null);
                if (! empty($m)) {
                    return (string) $m;
                }

                $d = $get($order, 'accounting_date', null);
                if (! empty($d)) {
                    return Carbon::parse($d)->format('Y-m');
                }

                // ✅ FIX: Use order's final approval date instead of current date
                // This prevents wrong accounting months when processing old orders
                $finalApprovalDate = $get($order, 'final_approval_date', null);
                if (! empty($finalApprovalDate)) {
                    return Carbon::parse($finalApprovalDate)->format('Y-m');
                }

                // Fallback to order creation date
                $createdAt = $get($order, 'created_at', null);
                if (! empty($createdAt)) {
                    return Carbon::parse($createdAt)->format('Y-m');
                }

                // Last resort: current month (should rarely happen)
                return now()->format('Y-m');
            };

            // Order-level main category only (do not split expenses by per-line product main category)
            $orderProductMainCategoryId = (int) ($get($order, 'product_main_category_id', 0) ?? 0);

            // -----------------------------
            // 3) Group products by order line category + accounting month only (many products / lines per group)
            // -----------------------------
            $products = $asArray($get($order, 'products', []));
            if (empty($products)) {
                $products = [];
            }

            // $groups[categoryName][YYYY-mm] = ['parent_category_name'=>..., 'accounting_target_month'=>..., 'lines'=>[]]
            $groups = [];

            foreach ($products as $line) {
                if ($isLineExcludedFromExpenseImport($line)) {
                    continue;
                }

                $confirmedDeliveryDate = $get($line, 'confirmed_delivery_date', null);
                if (empty($confirmedDeliveryDate)) {
                    continue;
                }
                $productId = (int) $get($line, 'product_product_id', 0);
                $accMonth = $getAccountingTargetMonthForProduct($productId); // then month

                $categoryName = $getOrderLineExpenseCategoryName($line);

                $groups[$categoryName] ??= [];
                $groups[$categoryName][$accMonth] ??= [
                    'parent_category_name' => $categoryName,
                    'accounting_target_month' => $accMonth,
                    'lines' => [],
                ];

                $groups[$categoryName][$accMonth]['lines'][] = $line;
            }

            // Flatten into $groupsFlat with deterministic ordering
            $groupsFlat = []; // "category|YYYY-mm" => group
            ksort($groups);

            foreach ($groups as $categoryName => $months) {
                ksort($months);

                foreach ($months as $accMonth => $g) {
                    $key = "{$categoryName}|{$accMonth}";
                    $groupsFlat[$key] = $g;
                }
            }

            if (empty($groupsFlat)) {
                $anyLineWithDate = false;
                $anyEligibleWithDate = false;
                foreach ($products as $line) {
                    if (empty($get($line, 'confirmed_delivery_date', null))) {
                        continue;
                    }
                    $anyLineWithDate = true;
                    if (! $isLineExcludedFromExpenseImport($line)) {
                        $anyEligibleWithDate = true;
                        break;
                    }
                }
                if ($anyLineWithDate && ! $anyEligibleWithDate) {
                    throw new Exception(
                        "Order {$order_id}: no expense import — every line with a confirmed delivery date is rejected, flagged for rejection, or not supplier-confirmed."
                    );
                }

                // If no products / no dated lines, create one empty group (keeps original behavior)
                $fallbackMonth = $getAccountingTargetMonthForProduct(0);
                $fallbackParent = '未分類';

                $key = "{$fallbackParent}|{$fallbackMonth}";
                $groupsFlat[$key] = [
                    'parent_category_name' => $fallbackParent,
                    'accounting_target_month' => $fallbackMonth,
                    'lines' => [],
                ];
            }

            // -----------------------------
            // 4) Compute totals for ratio split (by product cost)
            // -----------------------------
            $lineAmount = function ($line) use ($get) {
                $qty = (float) ($get($line, 'quantity', 0) ?? 0);
                $price = (float) ($get($line, 'price', 0) ?? 0);

                return $qty * $price;
            };

            $orderProductTotal = 0.0;
            foreach ($products as $line) {
                if (empty($get($line, 'confirmed_delivery_date', null))) {
                    continue;
                }
                if ($isLineExcludedFromExpenseImport($line)) {
                    continue;
                }
                $orderProductTotal += $lineAmount($line);
            }

            // Original order-level costs (used to distribute)
            $orig = [
                'estimate_posting_cost' => (float) ($get($order, 'estimate_posting_cost', 0) ?? 0),
                'estimate_printing_cost' => (float) ($get($order, 'estimate_printing_cost', 0) ?? 0),
                'estimate_delivery_cost' => (float) ($get($order, 'estimate_delivery_cost', 0) ?? 0),
                'estimate_product_cost' => (float) ($get($order, 'estimate_product_cost', 0) ?? 0),

                'posting_cost' => (float) ($get($order, 'posting_cost', 0) ?? 0),
                'printing_cost' => (float) ($get($order, 'printing_cost', 0) ?? 0),
                'delivery_cost' => (float) ($get($order, 'delivery_cost', 0) ?? 0),
                'total_product_cost' => (float) ($get($order, 'total_product_cost', 0) ?? 0),
                'total_tax' => (float) ($get($order, 'total_tax', 0) ?? 0),
            ];

            // Split ratio: always use Σ(qty×price) of imported lines as denominator so
            // posting/printing/delivery/tax/total_product_cost shares sum to order headers (split count invariant).

            // -----------------------------
            // 5) Copy shared relations once
            // -----------------------------
            $orderStatuses = $asArray($get($order, 'order_has_status', []));
            $orderStores = $asArray($get($order, 'order_has_stores', []));
            $orderStoresDelivery = $asArray($get($order, 'order_has_stores_delivery', []));
            $orderTenantDefine = $get($order, 'tenant_define');
            $postingAreas = $asArray($get($order, 'posting_areas', []));
            $orderCats = $get($order, 'order_has_category', null);
            $tenantProductDefines = $asArray($get($order, 'tenant_product_define', []));

            // -----------------------------
            // 5b) Remove prior expense rows from this order so re-import and per-category splits work
            // expense_no is UNIQUE: each category split gets order_no##SPLIT##{hash}, legacy rows use order_no alone
            // -----------------------------
            $orderNoForExpense = (string) $get($order, 'order_no', '');
            if ($orderNoForExpense !== '') {
                $priorExpenseIds = ExpensesOrder::query()
                    ->where('expense_no', $orderNoForExpense)
                    ->orWhere('expense_no', 'like', $orderNoForExpense.'##SPLIT##%')
                    ->pluck('expense_id');

                if ($priorExpenseIds->isNotEmpty()) {
                    $ids = $priorExpenseIds->all();
                    ExpenseHasInvoice::whereIn('expense_expense_id', $ids)->delete();
                    ExpensesOrderCategory::whereIn('expense_expense_id', $ids)->delete();
                    ExpensesOrder::whereIn('expense_id', $ids)->delete();
                    $lg('importExpense: removed prior expenses for order_no', [
                        'removed_count' => count($ids),
                    ]);
                }
            }

            // -----------------------------
            // 6) Create one ExpensesOrder per group (order line category + accounting month; not split by product main category)
            // -----------------------------
            $createdExpenseIds = [];

            $alloc = [
                'posting_cost' => 0.0,
                'printing_cost' => 0.0,
                'delivery_cost' => 0.0,
                'estimate_posting_cost' => 0.0,
                'estimate_printing_cost' => 0.0,
                'estimate_delivery_cost' => 0.0,
                'estimate_product_cost' => 0.0,
                'total_tax' => 0.0,
                'total_product_cost' => 0.0,
            ];

            ksort($groupsFlat);
            $groupKeys = array_keys($groupsFlat);
            $lastKey = end($groupKeys);
            $groupCount = max(1, count($groupsFlat));

            foreach ($groupsFlat as $groupKey => $g) {
                // ✅ FIX: correct key name
                $accountingTargetMonth = (string) ($g['accounting_target_month'] ?? now()->format('Y-m'));
                $parentCategoryName = (string) ($g['parent_category_name'] ?? '未分類');
                $lines = $g['lines'] ?? [];
                $lg('importExpense: start group', [
                    'group_key' => $groupKey,
                    'accounting_target_month' => $accountingTargetMonth,
                    'product_main_category_id' => $orderProductMainCategoryId,
                    'line_count' => count($lines),
                    'product_ids' => collect($lines)->map(fn ($l) => (int) $get($l, 'product_product_id'))->values()->all(),
                ]);
                // group product cost
                $groupProductCost = 0.0;
                foreach ($lines as $line) {
                    $groupProductCost += $lineAmount($line);
                }

                $ratio = $orderProductTotal > 0
                    ? ($groupProductCost / $orderProductTotal)
                    : (1.0 / $groupCount);

                $share = function ($key) use ($ratio, $orig) {
                    return (float) ($orig[$key] ?? 0) * (float) $ratio;
                };

                $postingCostShare = $share('posting_cost');
                $printingCostShare = $share('printing_cost');
                $deliveryCostShare = $share('delivery_cost');

                $estPostingShare = $share('estimate_posting_cost');
                $estPrintingShare = $share('estimate_printing_cost');
                $estDeliveryShare = $share('estimate_delivery_cost');
                $estProductShare = $share('estimate_product_cost');

                $taxShare = $share('total_tax');
                $totalProductCostShare = $share('total_product_cost');

                // residue correction last group
                if ($groupKey === $lastKey) {
                    $postingCostShare = (float) $orig['posting_cost'] - $alloc['posting_cost'];
                    $printingCostShare = (float) $orig['printing_cost'] - $alloc['printing_cost'];
                    $deliveryCostShare = (float) $orig['delivery_cost'] - $alloc['delivery_cost'];

                    $estPostingShare = (float) $orig['estimate_posting_cost'] - $alloc['estimate_posting_cost'];
                    $estPrintingShare = (float) $orig['estimate_printing_cost'] - $alloc['estimate_printing_cost'];
                    $estDeliveryShare = (float) $orig['estimate_delivery_cost'] - $alloc['estimate_delivery_cost'];
                    $estProductShare = (float) $orig['estimate_product_cost'] - $alloc['estimate_product_cost'];

                    $taxShare = (float) $orig['total_tax'] - $alloc['total_tax'];
                    $totalProductCostShare = (float) $orig['total_product_cost'] - $alloc['total_product_cost'];
                }

                $alloc['posting_cost'] += $postingCostShare;
                $alloc['printing_cost'] += $printingCostShare;
                $alloc['delivery_cost'] += $deliveryCostShare;
                $alloc['estimate_posting_cost'] += $estPostingShare;
                $alloc['estimate_printing_cost'] += $estPrintingShare;
                $alloc['estimate_delivery_cost'] += $estDeliveryShare;
                $alloc['estimate_product_cost'] += $estProductShare;
                $alloc['total_tax'] += $taxShare;
                $alloc['total_product_cost'] += $totalProductCostShare;

                $totalProductCost = $totalProductCostShare;
                $totalCost = $postingCostShare + $printingCostShare + $deliveryCostShare + $totalProductCost + $taxShare;
                $totalEstimateCost = $estPostingShare + $estPrintingShare + $estDeliveryShare + $estProductShare;
                $lg('importExpense: group allocation', [
                    'group_key' => $groupKey,
                    'ratio' => $ratio,
                    'group_product_cost' => $groupProductCost,
                    'alloc' => [
                        'posting_cost' => $postingCostShare,
                        'printing_cost' => $printingCostShare,
                        'delivery_cost' => $deliveryCostShare,
                        'tax' => $taxShare,
                        'total_cost' => $totalCost,
                        'total_estimate_cost' => $totalEstimateCost,
                    ],
                ]);

                // Unique expense_no per split (DB unique index); deterministic from group key for idempotent re-import after delete above
                $splitExpenseNo = $orderNoForExpense !== ''
                    ? mb_substr($orderNoForExpense.'##SPLIT##'.substr(hash('sha256', $groupKey), 0, 16), 0, 255)
                    : mb_substr('EXP-SPLIT-'.substr(hash('sha256', $groupKey), 0, 20), 0, 255);

                $baseTitle = trim((string) $get($order, 'title', ''));
                $splitTitle = $baseTitle !== ''
                    ? mb_substr($baseTitle.' / '.$parentCategoryName, 0, 255)
                    : mb_substr($parentCategoryName, 0, 255);

                // create expense
                $expense = new ExpensesOrder;
                $expense->fill([
                    'expense_date' => $get($order, 'order_date'),
                    'title' => $splitTitle,
                    'expense_no' => $splitExpenseNo,

                    'chirashi_sale_start_date' => $get($order, 'chirashi_sale_start_date'),
                    'chirashi_sale_end_date' => $get($order, 'chirashi_sale_end_date'),

                    'will_do_posting' => (bool) $get($order, 'will_do_posting', false),
                    'posting_delivery_start_date' => $get($order, 'posting_delivery_start_date'),
                    'posting_delivery_end_date' => $get($order, 'posting_delivery_end_date'),

                    'store_total_unit' => $get($order, 'store_total_unit'),
                    'store_delivery_date' => $get($order, 'store_delivery_date'),
                    'delivery_time_id' => $get($order, 'delivery_time_id'),

                    'estimate_posting_cost' => $estPostingShare,
                    'estimate_printing_cost' => $estPrintingShare,
                    'estimate_delivery_cost' => $estDeliveryShare,
                    'estimate_product_cost' => $estProductShare,
                    'total_estimate_cost' => $totalEstimateCost,

                    'posting_cost' => $postingCostShare,
                    'printing_cost' => $printingCostShare,
                    'delivery_cost' => $deliveryCostShare,
                    'total_product_cost' => $totalProductCost,
                    'total_tax' => $taxShare,
                    'total_cost' => $totalCost,

                    'tax_tax_id' => $get($order, 'tax_tax_id'),
                    'data_register_end_date' => $get($order, 'data_register_end_date'),
                    'first_time_approval_date' => $get($order, 'first_time_approval_date'),
                    'final_approval_date' => $get($order, 'final_approval_date'),

                    'user_id' => $get($order, 'user_id'),
                    'del_flag' => (bool) $get($order, 'del_flag', false),

                    'expense_category_expense_category_id' => $get($order, 'expense_category_expense_category_id'),
                    'remarks' => $get($order, 'remarks'),

                    'over_budget' => (bool) $get($order, 'over_budget', false),
                    'limit_budget' => (bool) $get($order, 'limit_budget', false),

                    // Order header main category (same for all splits from this order)
                    'product_main_category_id' => $orderProductMainCategoryId,

                    // Optional if you have a column to store accounting month on ExpensesOrder
                    // 'accounting_target_month' => $accountingTargetMonth,
                ]);
                $expense->save();

                $expenseId = (int) $expense->expense_id;
                $createdExpenseIds[] = $expenseId;
                $lg('importExpense: created ExpensesOrder', [
                    'expense_id' => $expenseId,
                    'group_key' => $groupKey,
                    'accounting_target_month' => $accountingTargetMonth,
                    'product_main_category_id' => $orderProductMainCategoryId,
                    'total_cost' => $totalCost,
                    'total_product_cost' => $totalProductCost,
                ]);
                // 8) expense_has_status
                if (! empty($orderStatuses)) {
                    $rows = [];
                    foreach ($orderStatuses as $st) {
                        $rows[] = [
                            'expense_expense_id' => $expenseId,
                            'status_status_id' => $get($st, 'status_status_id'),
                            'del_flag' => (bool) $get($st, 'del_flag', false),
                            'created_at' => $get($st, 'created_at', $now),
                            'updated_at' => $get($st, 'updated_at', $now),
                        ];
                    }
                    if ($rows) {
                        ExpenseHasStatus::insert($rows);
                    }
                }

                // 9) expense_has_store
                if (! empty($orderStores)) {
                    $rows = [];
                    foreach ($orderStores as $os) {
                        $rows[] = [
                            'expense_expense_id' => $expenseId,
                            'store_store_id' => $get($os, 'store_store_id'),
                            'address' => $get($os, 'address'),
                            'del_flag' => (bool) $get($os, 'del_flag', false),
                            'store_delivery' => (bool) $get($os, 'store_delivery', false),
                            'created_at' => $get($os, 'created_at', $now),
                            'updated_at' => $get($os, 'updated_at', $now),
                        ];
                    }
                    if ($rows) {
                        ExpenseHasStore::insert($rows);
                    }
                }

                if (! empty($orderStoresDelivery)) {
                    $rows = [];
                    foreach ($orderStoresDelivery as $os) {
                        $rows[] = [
                            'expense_expense_id' => $expenseId,
                            'store_store_id' => $get($os, 'store_store_id'),
                            'address' => $get($os, 'address'),
                            'del_flag' => (bool) $get($os, 'del_flag', false),
                            'store_delivery' => (bool) $get($os, 'store_delivery', true),
                            'created_at' => $get($os, 'created_at', $now),
                            'updated_at' => $get($os, 'updated_at', $now),
                        ];
                    }
                    if ($rows) {
                        ExpenseHasStore::insert($rows);
                    }
                }

                // 10) expense_tenant_define
                if (! empty($orderTenantDefine)) {
                    $td = new ExpensesOrderTenantDefine;
                    $td->expense_expense_id = $expenseId;

                    for ($i = 1; $i <= (ExpensesOrderTenantDefine::TOTAL_ITEMS ?? 100); $i++) {
                        $k = "item_{$i}";
                        if ($get($orderTenantDefine, $k, '__nope__') !== '__nope__') {
                            $td->{$k} = $get($orderTenantDefine, $k);
                        }
                    }
                    $td->save();
                }

                // 11) expense_has_posting_area
                if (! empty($postingAreas)) {
                    $rows = [];
                    foreach ($postingAreas as $pa) {
                        $rows[] = [
                            'expense_expense_id' => $expenseId,
                            'posting_area_posting_area_id' => $get($pa, 'posting_area_posting_area_id'),
                            'posting_count' => $get($pa, 'posting_count'),
                            'created_at' => $get($pa, 'created_at', $now),
                            'updated_at' => $get($pa, 'updated_at', $now),
                        ];
                    }
                    if ($rows) {
                        ExpenseHasPostingArea::insert($rows);
                    }
                }

                // 12) expense_has_category
                if (! empty($orderCats) && is_iterable($orderCats)) {
                    $rows = [];
                    foreach ($orderCats as $c) {
                        $rows[] = [
                            'expense_expense_id' => $expenseId,
                            'category_id' => $get($c, 'category_id'),
                            'expense_category_id' => $get($c, 'expense_category_id'),
                            'del_flag' => (bool) $get($c, 'del_flag', false),
                            'created_at' => $get($c, 'created_at', $now),
                            'updated_at' => $get($c, 'updated_at', $now),
                        ];
                    }
                    if ($rows) {
                        ExpensesOrderCategory::insert($rows);
                    }
                }

                // 13) products + defined + dept
                $createdLines = [];
                foreach ($lines as $line) {
                    if (empty($get($line, 'confirmed_delivery_date', null))) {
                        continue;
                    }
                    $productId = (int) $get($line, 'product_product_id');
                    $product = $get($line, 'product');
                    $pc = $get($product, 'product_categories');
                    $price = (int) round((float) ($get($line, 'price', 0) ?? 0));

                    $expLine = ExpenseHasProduct::create([
                        'expense_expense_id' => $expenseId,
                        'product_product_id' => $productId,

                        'category_1' => $get($pc, 'category_id_1'),
                        'category_2' => $get($pc, 'category_id_2'),
                        'category_3' => $get($pc, 'category_id_3'),
                        'category_4' => $get($pc, 'category_id_4'),
                        'category_5' => $get($pc, 'category_id_5'),

                        'delivery_date' => $get($line, 'delivery_date'),
                        'quantity' => $get($line, 'quantity'),

                        'supplier_confirmed' => $get($line, 'supplier_confirmed') ? 1 : 0,
                        'status_name' => $get($line, 'status_name'),
                        'confirmed_delivery_date' => $get($line, 'confirmed_delivery_date'),
                        'price' => $price,

                        'product_name' => $get($line, 'product_name') ?? $get($product, 'product_name'),
                        'product_cd' => $get($line, 'product_cd') ?? $get($product, 'product_cd'),
                        'supplier_name' => $get($line, 'supplier_name') ?? $get($get($product, 'supplier'), 'supplier_name'),
                        'parent_category_name' => $parentCategoryName,

                        'hq_confirmed' => $get($line, 'hq_confirmed') ? 1 : 0,
                        'deliver_confirmed' => $get($line, 'deliver_confirmed') ? 1 : 0,
                        'store_manager_confirmed' => (bool) $get($line, 'store_manager_confirmed', false),
                        'rejected' => (bool) $get($line, 'rejected', false),
                        'total_cost_reduced' => (bool) $get($line, 'total_cost_reduced', false),
                        'rejected_confirm' => (bool) $get($line, 'rejected_confirm', false),
                    ]);
                    $lg('importExpense: added ExpenseHasProduct', [
                        'expense_id' => $expenseId,
                        'product_id' => $productId,
                        'qty' => $get($line, 'quantity'),
                        'price' => $price,
                        'amount' => (float) ($get($line, 'quantity', 0) ?? 0) * (float) $price,
                        'categories' => [
                            'c1' => $get($pc, 'category_id_1'),
                            'c2' => $get($pc, 'category_id_2'),
                            'c3' => $get($pc, 'category_id_3'),
                            'c4' => $get($pc, 'category_id_4'),
                            'c5' => $get($pc, 'category_id_5'),
                        ],
                    ]);

                    $createdLines[$productId] = $expLine;

                    // defined
                    $defined = $get($line, 'defined');
                    if (! empty($defined)) {
                        $defRow = new ExpenseHasProductDefined;
                        $defRow->expense_has_product_product_expense_id = (int) $expLine->product_expense_id;

                        for ($i = 1; $i <= (ExpenseHasProductDefined::TOTAL_ITEMS ?? 100); $i++) {
                            $k = "item_{$i}";
                            if ($get($defined, $k, '__nope__') !== '__nope__') {
                                $defRow->{$k} = $get($defined, $k);
                            }
                        }
                        $defRow->save();
                    }

                    // dept
                    $depts = $asArray($get($product, 'depts', []));
                    if (! empty($depts)) {
                        $rows = [];
                        foreach ($depts as $dp) {
                            $deptId = $get($dp, 'dept_id') ?? $get($get($dp, 'dept'), 'dept_id');
                            if (! $deptId) {
                                continue;
                            }

                            $rows[] = [
                                'expense_has_product_product_expense_id' => (int) $expLine->product_expense_id,
                                'dept_dept_id' => (int) $deptId,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ];
                        }
                        if ($rows) {
                            ExpenseHasProductHasDept::insert($rows);
                        }
                    }
                }

                // 13-c) invoices — persist expense_has_invoice months from order_has_invoice (same line);
                // recalc may refine accounting_date only; do not skip links when recalc month ≠ group month.
                foreach ($lines as $line) {
                    if (empty($get($line, 'confirmed_delivery_date', null))) {
                        continue;
                    }
                    $productId = (int) $get($line, 'product_product_id');
                    $invRows = $invoiceByProduct[$productId] ?? [];

                    foreach ($invRows as $inv) {
                        $product = $get($line, 'product');
                        $accountingDate = $get($inv, 'accounting_date', null) ?? $get($order, 'accounting_date', null);

                        // Source of truth for 計上月 on expense: order_has_invoice (then inv accounting_date).
                        $persistAccountingMonth = $get($inv, 'accounting_target_month', null);
                        if (empty($persistAccountingMonth) && ! empty($accountingDate)) {
                            $persistAccountingMonth = Carbon::parse($accountingDate)->format('Y-m');
                        }

                        $billingDate = $get($inv, 'billing_date', null) ?? $get($order, 'billing_date', null);
                        $persistBillingMonth = $get($inv, 'billing_target_month', null);
                        if (empty($persistBillingMonth) && ! empty($billingDate)) {
                            $persistBillingMonth = Carbon::parse($billingDate)->format('Y-m');
                        }

                        $calcAccMonth = null;
                        $confirmedDeliveryDate = $get($line, 'confirmed_delivery_date');
                        if (! empty($confirmedDeliveryDate)) {
                            $deliveryDate = Carbon::parse($confirmedDeliveryDate);
                            $rule =
                                $get($inv, 'accounting_rule', null)
                                ?? $get($inv, 'billing_rule', null)
                                ?? $get($product, 'effective_billing_rule', null)
                                ?? $get($get($product, 'supplier'), 'billing_rule', null);
                            if (is_string($rule)) {
                                $decoded = json_decode($rule, true);
                                $rule = is_array($decoded) ? $decoded : null;
                            }
                            if (! is_array($rule)) {
                                $rule = null;
                            }

                            $closingDayRaw =
                                $get($inv, 'accounting_closing_day', null)
                                ?? $get($inv, 'billing_closing_day', null)
                                ?? $get($product, 'effective_billing_closing_day', null)
                                ?? $get($get($product, 'supplier'), 'billing_closing_day', null);
                            $closingDay = is_numeric($closingDayRaw) ? (int) $closingDayRaw : null;
                            $monthOffset = is_array($rule) ? ($rule['month_offset'] ?? null) : null;
                            $ruleDay = is_array($rule) ? ($rule['day'] ?? null) : null;

                            $calc = $this->calcBillingFromRule($deliveryDate, $closingDay, $monthOffset, $ruleDay);
                            if (isset($calc['accounting_date'])) {
                                $accountingDate = $calc['accounting_date']?->format('Y-m-d');
                            }
                            $calcAccMonth = $calc['accounting_target_month'] ?? null;
                        }

                        if (empty($persistAccountingMonth)) {
                            $persistAccountingMonth = $calcAccMonth;
                        }
                        if (empty($persistBillingMonth)) {
                            $persistBillingMonth = $persistAccountingMonth ?? $calcAccMonth;
                        }

                        if (! empty($confirmedDeliveryDate ?? null)) {
                            $billingDate = $accountingDate;
                            if (empty($get($inv, 'billing_target_month', null)) && empty($get($inv, 'billing_date', null))) {
                                $persistBillingMonth = $persistBillingMonth ?? $persistAccountingMonth ?? $calcAccMonth;
                            }
                        }

                        ExpenseHasInvoice::firstOrCreate(
                            [
                                'expense_expense_id' => $expenseId,
                                'invoice_invoice_id' => (int) $get($inv, 'invoice_invoice_id'),
                                'product_product_id' => $productId,
                            ],
                            [
                                'delivery_slip_id' => $get($inv, 'delivery_slip_id', null),
                                'delivery_delivery_id' => $get($inv, 'delivery_delivery_id', null) ?? $get($get($inv, 'invoice'), 'delivery_delivery_id', null),

                                'delivery_time_delivery_time_id' => $get($inv, 'delivery_time_delivery_time_id', null) ??
                                  $get($order, 'delivery_time_delivery_time_id', null),

                                'billing_date' => $billingDate,
                                'billing_target_month' => $persistBillingMonth,
                                'billing_closing_day' => $get($inv, 'billing_closing_day', null),
                                'billing_rule' => $get($inv, 'billing_rule', null),

                                'accounting_date' => $accountingDate,
                                'accounting_target_month' => $persistAccountingMonth,
                                'accounting_closing_day' => $get($inv, 'accounting_closing_day', null),
                                'accounting_rule' => $get($inv, 'accounting_rule', null),

                                'del_flag' => false,
                            ],
                        );
                        $lg('importExpense: upsert invoice link', [
                            'expense_id' => $expenseId,
                            'product_id' => $productId,
                            'invoice_id' => (int) $get($inv, 'invoice_invoice_id'),
                            'accounting_month' => $persistAccountingMonth,
                            'billing_month' => $persistBillingMonth,
                            'group_accounting_month' => $accountingTargetMonth,
                        ]);
                    }
                }

                // 14) customized defined (only products in this split)
                if (! empty($tenantProductDefines)) {
                    foreach ($tenantProductDefines as $tpd) {
                        $pid = (int) $get($tpd, 'product_product_id');
                        if (! $pid) {
                            continue;
                        }

                        // ✅ FAST + correct: only for products in this split
                        if (! isset($createdLines[$pid])) {
                            continue;
                        }

                        $cust = ExpenseHasProductCustomizedDefine::firstOrNew([
                            'expense_expense_id' => $expenseId,
                            'product_product_id' => $pid,
                        ]);

                        for ($i = 1; $i <= (ExpenseHasProductCustomizedDefine::total_items ?? 100); $i++) {
                            $k = "item_{$i}";
                            if ($get($tpd, $k, '__nope__') !== '__nope__') {
                                $cust->{$k} = $get($tpd, $k);
                            }
                        }
                        $cust->save();
                    }
                }
            }
            $lg('importExpense: completed', [
                'created_expense_ids' => $createdExpenseIds,
                'created_count' => count($createdExpenseIds),
            ]);
            ExpenseCategoryCache::bump();

            // -----------------------------
            // 15) Return created expenses (list)
            // -----------------------------
            return ExpensesOrder::with([
                'tenantDefine',
                'expense_has_status.status',
                'expense_has_stores.store',
                'posting_areas',
                'products.defined',
            ])
                ->whereIn('expense_id', $createdExpenseIds)
                ->get();
        });
    }

    public function importExpenseSupplier($order_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $inputs = new OrderInput;
        $tenant_name = current_tenant();

        $order = $this->show($inputs, $tenant_name, $order_id);
        log_message('TO Import ExpenseSupplier Order: ', $order->toArray());
        ExpenseCategoryCache::bump();

        return DB::transaction(function () use ($order, $order_id) {
            // -----------------------------
            // 0) Basic guard + helpers
            // -----------------------------
            if (empty($order) || empty($order->order_id ?? ($order['order_id'] ?? null))) {
                throw new Exception("Order not found or invalid payload for order_id={$order_id}");
            }

            $get = function ($src, $key, $default = null) {
                if (is_array($src)) {
                    return $src[$key] ?? $default;
                }
                if (is_object($src)) {
                    return $src->{$key} ?? $default;
                }

                return $default;
            };

            $asArray = function ($v): array {
                if (is_array($v)) {
                    return $v;
                }
                if ($v instanceof Collection) {
                    return $v->all();
                }
                if (is_iterable($v)) {
                    return iterator_to_array($v);
                }

                return [];
            };

            $orderId = (int) $get($order, 'order_id');
            $now = now();

            $ctxBase = [
                'order_id' => $orderId,
                'order_no' => $get($order, 'order_no'),
                'tenant' => current_tenant(),
            ];

            $lg = function (string $msg, array $ctx = []) use ($ctxBase) {
                log_message($msg, $ctxBase + $ctx);
            };

            // -----------------------------
            // 1) Prepare invoice map (product_id => accounting_target_month)
            //    "All invoices resolve to accounting_target_month"
            // -----------------------------
            $invoices = $asArray($get($order, 'invoices', []));
            $accMonthByProduct = [];

            foreach ($invoices as $inv) {
                $pid = (int) $get($inv, 'product_product_id', 0);
                if ($pid <= 0) {
                    continue;
                }

                $m = $get($inv, 'accounting_target_month', null);
                if (! empty($m)) {
                    $accMonthByProduct[$pid] = (string) $m;

                    continue;
                }

                $d = $get($inv, 'accounting_date', null);
                if (! empty($d)) {
                    $accMonthByProduct[$pid] = Carbon::parse($d)->format('Y-m');
                }
            }

            $fallbackMonth = (function () use ($get, $order) {
                $m = $get($order, 'accounting_target_month', null);
                if (! empty($m)) {
                    return (string) $m;
                }

                $d = $get($order, 'accounting_date', null);
                if (! empty($d)) {
                    return Carbon::parse($d)->format('Y-m');
                }

                // ✅ FIX: Use order's final approval date instead of current date
                $finalApprovalDate = $get($order, 'final_approval_date', null);
                if (! empty($finalApprovalDate)) {
                    return Carbon::parse($finalApprovalDate)->format('Y-m');
                }

                // Fallback to order creation date
                $createdAt = $get($order, 'created_at', null);
                if (! empty($createdAt)) {
                    return Carbon::parse($createdAt)->format('Y-m');
                }

                // Last resort: current month
                return now()->format('Y-m');
            })();

            $resolveMonth = function (int $productId) use ($accMonthByProduct, $fallbackMonth) {
                return $accMonthByProduct[$productId] ?? $fallbackMonth;
            };

            // -----------------------------
            // 2) Helpers for supplier/category/product fields
            // -----------------------------
            $resolveSupplierId = function ($line) use ($get) {
                // "All products resolve to supplier_id"
                $product = $get($line, 'product');

                return (int) ($get($line, 'supplier_supplier_id', null) ??
                  ($get($product, 'supplier_supplier_id', null) ?? $get($get($product, 'supplier'), 'supplier_id', 0)));
            };

            $resolveSupplierName = function ($line) use ($get) {
                $product = $get($line, 'product');

                return $get($line, 'supplier_name') ?? ($get($get($product, 'supplier'), 'supplier_name') ?? null);
            };

            $resolveCategory1 = function ($line) use ($get) {
                $product = $get($line, 'product');
                $pc = $get($product, 'product_categories');
                $cat1 = $get($pc, 'category1');

                $id = (int) ($get($pc, 'category_id_1', 0) ?? 0);
                $name =
                  $get($cat1, 'parent_category_name', null) ??
                  ($get($cat1, 'category_name', null) ?? ($get($line, 'category_name_1', null) ?? '未分類'));

                return ['id' => $id ?: null, 'name' => (string) $name];
            };

            $lineAmount = function ($line) use ($get) {
                $qty = (float) ($get($line, 'quantity', 0) ?? 0);
                $price = (float) ($get($line, 'price', 0) ?? 0);

                return $qty * $price;
            };

            // lots: line.lots first, then Product::lots (if exists), else 0
            $resolveLots = function ($line) use ($get) {
                $v = $get($line, 'lots', null);
                if ($v !== null) {
                    return (int) $v;
                }

                $product = $get($line, 'product');
                $pv = $get($product, 'lots', null); // if Product model has lots

                return $pv !== null ? (int) $pv : 0;
            };

            // -----------------------------
            // 3) Group by (accounting_target_month + supplier_id)
            // -----------------------------
            $products = $asArray($get($order, 'products', []));
            if (empty($products)) {
                $lg('importExpenseSupplier: no products - skip', []);

                return collect();
            }

            $groups = []; // key = "Y-m|supplier_id"
            foreach ($products as $line) {
                if (empty($get($line, 'confirmed_delivery_date', null))) {
                    $lg('importExpenseSupplier: skip product (confirmed_delivery_date is null)', [
                        'product_id' => (int) $get($line, 'product_product_id', 0),
                    ]);

                    continue;
                }
                $productId = (int) $get($line, 'product_product_id', 0);
                if ($productId <= 0) {
                    continue;
                }

                // Check if product's main category has import_to_expense enabled
                $product = $get($line, 'product');
                $productCategories = $get($product, 'product_categories');
                $mainCategory = $get($productCategories, 'main_category');

                // Skip if main category explicitly has import_to_expense = false
                $importToExpense = $get($mainCategory, 'import_to_expense', true);
                if ($importToExpense === false) {
                    $lg('importExpenseSupplier: skip product (import_to_expense=false)', [
                        'product_id' => $productId,
                        'main_category_id' => $get($mainCategory, 'product_main_category_id'),
                        'main_category_name' => $get($mainCategory, 'name'),
                    ]);

                    continue;
                }

                $accMonth = $resolveMonth($productId);
                $supplierId = $resolveSupplierId($line); // ✅ must be supplier_id
                $key = "{$accMonth}|{$supplierId}";

                $cat1 = $resolveCategory1($line);

                $groups[$key] ??= [
                    'accounting_target_month' => $accMonth,
                    'supplier_supplier_id' => $supplierId ?: null,
                    'supplier_name' => $resolveSupplierName($line),

                    // we only have category_1 fields in table
                    'category_id_1' => $cat1['id'],
                    'category_name_1' => $cat1['name'],

                    // representative product fields (table is summary, not per-item)
                    'product_product_id' => $productId,
                    'product_code' => $get($line, 'product_cd') ?? ($get($get($line, 'product'), 'product_cd') ?? $get($line, 'product_code')),
                    'product_name' => (string) ($get($line, 'product_name') ?? ($get($get($line, 'product'), 'product_name') ?? '未分類')),
                    'size' => $get($line, 'size') ?? $get($get($line, 'product'), 'size'),
                    'material' => $get($line, 'material') ?? $get($get($line, 'product'), 'material'),

                    // totals
                    'accounted_total_price' => 0,
                    'quantity' => 0,
                    'lots' => 0,
                    'tax_amount' => 0,
                ];

                // ✅ SUMS
                $groups[$key]['accounted_total_price'] += (int) round($lineAmount($line)); // total cost = accounted_total_price
                $groups[$key]['quantity'] += (int) ($get($line, 'quantity', 0) ?? 0); // sum qty
                $groups[$key]['lots'] += (int) $resolveLots($line); // sum lots

                // optional: if line has tax_amount
                $groups[$key]['tax_amount'] += (int) ($get($line, 'tax_amount', 0) ?? 0);
            }

            if (empty($groups)) {
                $lg('importExpenseSupplier: no valid lines after grouping - skip', []);

                return collect();
            }

            // -----------------------------
            // 4) Upsert into expense_supplier
            //    accounting_date = first day of month
            //    accounting_day  = 1 (or change to your closing day rule)
            // -----------------------------
            $ids = [];

            foreach ($groups as $key => $g) {
                $month = $g['accounting_target_month']; // Y-m
                $accDate = Carbon::createFromFormat('Y-m', $month)->startOfMonth()->toDateString();
                $accDay = 1;

                // Upsert identity:
                // per month + supplier_id + category1 + product_code
                // (change if you want unique per month+supplier only)
                $where = [
                    'accounting_date' => $accDate,
                    'accounting_day' => $accDay,
                    'supplier_supplier_id' => $g['supplier_supplier_id'],
                    'category_id_1' => $g['category_id_1'],
                    'product_code' => $g['product_code'],
                ];

                $payload = [
                    'accounted_total_price' => (int) $g['accounted_total_price'],
                    'quantity' => (int) $g['quantity'],
                    'lots' => (int) $g['lots'],

                    'product_product_id' => $g['product_product_id'],
                    'product_name' => $g['product_name'], // NOT NULL
                    'size' => $g['size'],
                    'material' => $g['material'],

                    'category_name_1' => $g['category_name_1'],
                    'supplier_name' => $g['supplier_name'],

                    'tax_amount' => (int) $g['tax_amount'],

                    'updated_at' => $now,
                ];

                $row = ExpenseSupplier::withTrashed()->firstOrNew($where);

                if ($row->trashed()) {
                    $row->deleted_at = null;
                }

                if (! $row->exists) {
                    $payload['created_at'] = $now;
                }

                $row->fill($payload);
                $row->save();

                $ids[] = (int) $row->expense_supplier_id;

                $lg('importExpenseSupplier: upserted', [
                    'group_key' => $key,
                    'expense_supplier_id' => (int) $row->expense_supplier_id,
                    'accounting_month' => $month,
                    'supplier_id' => $g['supplier_supplier_id'],
                    'total' => (int) $g['accounted_total_price'],
                    'qty_sum' => (int) $g['quantity'],
                    'lots_sum' => (int) $g['lots'],
                ]);
            }
            ExpenseCategoryCache::bump();

            return ExpenseSupplier::query()->whereIn('expense_supplier_id', $ids)->get();
        });
    }

    /**
     * Resolve the invoice supplier for a product based on store group assignments.
     * Priority: First matching SupplierStoreGroup linked to the product that contains one of the user's stores.
     * Fallback: Product's default supplier.
     *
     * @param  list<int>  $supplierIdsFromUserDeliveryGroups
     * @param  list<int>  $userStoreIds
     */
    private function resolveInvoiceSupplierIdForOrderStore(
        Product $product,
        bool $userHasAssignedStores,
        array $supplierIdsFromUserDeliveryGroups,
        array $userStoreIds = [],
    ): int {
        $productSupplierId = (int) ($product->supplier_supplier_id ?? 0);

        if (! $userHasAssignedStores || empty($userStoreIds)) {
            return $productSupplierId;
        }

        // 1) Search within product-linked groups (First Hit logic)
        if ($product->relationLoaded('supplierStoreGroups')) {
            foreach ($product->supplierStoreGroups as $group) {
                // Check if any of the user's assigned stores belong to this group
                $isMatch = $group->storeAssignments->contains(function ($assignment) use ($userStoreIds) {
                    return in_array((int) $assignment->store_store_id, $userStoreIds, true);
                });

                if ($isMatch) {
                    return (int) ($group->supplier_supplier_id ?? 0);
                }
            }
        }

        // 2) Fallback to Product default supplier
        return $productSupplierId;
    }
}
