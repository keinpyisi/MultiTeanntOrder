<?php

namespace App\Http\Repositories\Tenant\Back\Json;

use App\Enums\DISK;
use App\Enums\FilenameMap;
use App\Enums\NotiType;
use App\Enums\ProductStatusType;
use App\Enums\Role as E_ROLE;
use App\Enums\Tenant;
use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\GuardInput;
use App\Http\Inputs\ProductInput;
use App\Http\Jobs\BroadcastNotification;
use App\Http\Services\Tenant\Back\Json\GuardsService;
use App\Http\Traits\TracksActivityTrait;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\Cart;
use App\Models\Tenant\Back\Category;
use App\Models\Tenant\Back\Dept;
use App\Models\Tenant\Back\Image;
use App\Models\Tenant\Back\Inventory;
use App\Models\Tenant\Back\Paper;
use App\Models\Tenant\Back\Product;
use App\Models\Tenant\Back\ProductCategory;
use App\Models\Tenant\Back\ProductCategoryStoreGroup;
use App\Models\Tenant\Back\ProductHasDept;
use App\Models\Tenant\Back\ProductHasSize;
use App\Models\Tenant\Back\ProductImage;
use App\Models\Tenant\Back\ProductPaper;
use App\Models\Tenant\Back\ProductPrice;
use App\Models\Tenant\Back\ProductPriceHistory;
use App\Models\Tenant\Back\ProductPriceReservation;
use App\Models\Tenant\Back\ProductStatus;
use App\Models\Tenant\Back\ProductTenantDefine;
use App\Models\Tenant\Back\StoreGroup;
use App\Models\Tenant\Back\Supplier;
use App\Models\Tenant\Back\SupplierStoreGroup;
use App\Models\Tenant\Back\User;
use App\Support\CategoryCache;
use App\Support\ExpenseCategoryCache;
use App\Support\PerformanceProfiler;
use App\Support\ProductCache;
use App\Support\ProductDeliveryDestinationStoreGroupGate;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Class ProductRepository
 *
 * Handles operations related to product management within a tenant context.
 */
class ProductRepository
{
    use TracksActivityTrait;
    use UtalityTraits;

    protected $guardsService;

    public function __construct(GuardsService $guardsService)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->guardsService = $guardsService;
    }

    /**
     * Display a paginated list of products with optional search and sorting.
     *
     * @return LengthAwarePaginator|Exception
     */
    /**
     * Build product query with all filters applied
     * Used by both index() and streaming export
     */
    private function buildProductQuery(ProductInput $inputs)
    {
        $liteCatalog = $inputs->lite_catalog_query === true;

        if ($liteCatalog) {
            // Expense aggregates and similar: only need identity columns + filters (no nested eager loads).
            $query = Product::active()->select([
                'product_id',
                'product_name',
                'supplier_supplier_id',
                'product_cd',
                'created_at',
                'updated_at',
                'inventory',
            ]);
        } else {
            $selector = ['pcs_id', 'product_product_id'];
            for ($key = 1; $key <= ProductCategory::CATEGORY_COUNT; $key++) {
                $selector[] = 'category_id_'.$key;
            }

            $query = Product::active()->with([
                'sizes',
                'reservations',
                'priceHistories',
                'status',
                'supplierStoreGroups' => fn ($q) => $q->where('supplier_store_group_has_product.del_flag', 0),
                'product_categories' => function ($query) use ($selector) {
                    $query->select($selector)->with([
                        'category1' => function ($query) {
                            $query->select([
                                'category_id',
                                'category_cd',
                                'category_name',
                                'category_type',
                                'product_main_category_id',
                            ]);
                        },
                        'category2' => function ($query) {
                            $query->select([
                                'category_id',
                                'category_cd',
                                'category_name',
                                'category_type',
                                'product_main_category_id',
                            ]);
                        },
                        'category3' => function ($query) {
                            $query->select([
                                'category_id',
                                'category_cd',
                                'category_name',
                                'category_type',
                                'product_main_category_id',
                            ]);
                        },
                        'category4' => function ($query) {
                            $query->select([
                                'category_id',
                                'category_cd',
                                'category_name',
                                'category_type',
                                'product_main_category_id',
                            ]);
                        },
                        'category5' => function ($query) {
                            $query->select([
                                'category_id',
                                'category_cd',
                                'category_name',
                                'category_type',
                                'product_main_category_id',
                            ]);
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
                'orders' => function ($query) {
                    $query->select(['product_order_id', 'order_order_id', 'product_product_id'])->with([
                        'order' => function ($query) {
                            $query
                                ->select([
                                    'order_id',
                                    'order_no',
                                    'order_date',
                                    'title',
                                    'total_cost',
                                    'expense_category_expense_category_id',
                                ])
                                ->with([
                                    'expense_category' => function ($query) {
                                        $query->select(['expense_category_id', 'expenses_category_name', 'note']);
                                    },
                                ]);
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
                'supplier' => function ($query) {
                    $query->select([
                        'supplier_id',
                        'supplier_name',
                        'billing_closing_day',
                        'billing_rule',
                    ]);
                },
                'log_inventory' => function ($query) {
                    $query->select(['inventory_id', 'product_product_id', 'product_cd', 'size']);
                },
                'images' => function ($query) {
                    $query
                        ->select(['product_image_id', 'image_image_id', 'product_product_id', 'display_order'])
                        ->with([
                            'image' => function ($query) {
                                $query->select([
                                    'image_id',
                                    'image_filename',
                                    'dl_file',
                                    'image_size',
                                    'thumbnail_path',
                                    'main_img',
                                    'updated_at',
                                ]);
                            },
                        ])
                        ->orderBy('display_order')
                        ->orderBy('created_at');
                },
                'papers' => function ($query) {
                    $query->select(['product_paper_id', 'paper_paper_id', 'product_product_id'])->with([
                        'paper' => function ($query) {
                            $query->select([
                                'paper_id',
                                'paper_name',
                                'paper_type',
                                'paper_size',
                                'printing_color_front',
                                'printing_color_back',
                                'printing_machine',
                                'printing_unit_price',
                            ]);
                        },
                    ]);
                },
                'depts' => function ($query) {
                    $query->select(['dept_products_id', 'product_id', 'dept_id'])->with([
                        'dept' => function ($query) {
                            $query->select(['dept_id', 'dept_cd', 'dept_name']);
                        },
                    ]);
                },
            ]);
        }

        if (! empty($inputs->keyword)) {
            $terms = preg_split('/\s+/u', trim((string) $inputs->keyword), -1, PREG_SPLIT_NO_EMPTY);
            $likeOp = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

            $query->where(function ($mainQ) use ($terms, $likeOp) {
                foreach ($terms as $term) {
                    $mainQ->where(function ($q) use ($term, $likeOp) {
                        $q->where('product_name', $likeOp, "%{$term}%")
                            ->orWhere('product_cd', $likeOp, "%{$term}%")
                            ->orWhereHas('supplier', function ($q2) use ($term, $likeOp) {
                                $q2->where('supplier_name', $likeOp, "%{$term}%")->orWhere('supplier_key', $likeOp, "%{$term}%");
                            });
                    });
                }
            });
        }

        if (! empty($inputs->product_name)) {
            $searchTerm = $inputs->product_name;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('product_name', 'LIKE', "%{$searchTerm}%");
            });
        }

        if (! empty($inputs->product_cd)) {
            $likeOp = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where('product_cd', $likeOp, "%{$inputs->product_cd}%");
        }

        if (! empty($inputs->category_id)) {
            $selected = is_array($inputs->category_id) ? $inputs->category_id : [$inputs->category_id];

            if (! in_array('all', $selected, true)) {
                $mainCategoryIds = [];
                $normalCategoryIds = [];

                foreach ($selected as $val) {
                    if (is_string($val) && str_starts_with($val, 'P_')) {
                        $mainCategoryIds[] = (int) substr($val, 2);
                    } else {
                        $normalCategoryIds[] = (int) $val;
                    }
                }

                $query->whereHas('product_categories', function ($q) use ($mainCategoryIds, $normalCategoryIds) {
                    $q->where(function ($qq) use ($mainCategoryIds, $normalCategoryIds) {
                        if (! empty($mainCategoryIds)) {
                            $qq->orWhereHas('category1', function ($q2) use ($mainCategoryIds) {
                                $q2->whereIn('product_main_category_id', $mainCategoryIds);
                            });
                            $qq->orWhereHas('category2', function ($q2) use ($mainCategoryIds) {
                                $q2->whereIn('product_main_category_id', $mainCategoryIds);
                            });
                            $qq->orWhereHas('category3', function ($q2) use ($mainCategoryIds) {
                                $q2->whereIn('product_main_category_id', $mainCategoryIds);
                            });
                            $qq->orWhereHas('category4', function ($q2) use ($mainCategoryIds) {
                                $q2->whereIn('product_main_category_id', $mainCategoryIds);
                            });
                            $qq->orWhereHas('category5', function ($q2) use ($mainCategoryIds) {
                                $q2->whereIn('product_main_category_id', $mainCategoryIds);
                            });
                        }

                        if (! empty($normalCategoryIds)) {
                            $expandedIds = Category::expandWithDescendantsPortable($normalCategoryIds);
                            $qq->orWhere(function ($q3) use ($expandedIds) {
                                $q3->whereIn('category_id_1', $expandedIds)
                                    ->orWhereIn('category_id_2', $expandedIds)
                                    ->orWhereIn('category_id_3', $expandedIds)
                                    ->orWhereIn('category_id_4', $expandedIds)
                                    ->orWhereIn('category_id_5', $expandedIds);
                            });
                        }
                    });
                });
            }
        }

        if (! empty($inputs->size)) {
            $searchTerm = $inputs->size;
            $query->whereHas('sizes', function ($q) use ($searchTerm) {
                $q->where('size', 'LIKE', "%{$searchTerm}%");
            });
        }

        if (! empty($inputs->supplier_supplier_id) && ! is_array($inputs->supplier_supplier_id)) {
            $query->whereIn('supplier_supplier_id', [$inputs->supplier_supplier_id]);
        }

        if (! empty($inputs->dept_id) && is_array($inputs->dept_id)) {
            $deptIds = array_values(
                array_map('intval', array_filter($inputs->dept_id, fn ($v) => $v !== null && $v !== '')),
            );

            if ($deptIds) {
                $query->whereHas('depts', function ($q) use ($deptIds) {
                    $q->whereIn('products_has_dept.dept_id', $deptIds);
                });
            }
        }

        if (! empty($inputs->store_group_id) && is_array($inputs->store_group_id)) {
            $storeGroupIds = array_values(
                array_map('intval', array_filter($inputs->store_group_id, fn ($v) => $v !== null && $v !== '')),
            );

            if ($storeGroupIds) {
                $query->whereHas('product_categories.store_groups', function ($q) use ($storeGroupIds) {
                    $table = $q->getModel()->getTable();
                    $q->whereIn("$table.store_group_store_group_id", $storeGroupIds);
                });
            }
        }

        if (empty($inputs->skip_delivery_destination_store_group_filter)) {
            $storeIds = ProductDeliveryDestinationStoreGroupGate::storeIdsForCurrentUser();
            if ($storeIds !== []) {
                $allowedSupplierGroupIds = ProductDeliveryDestinationStoreGroupGate::allowedSupplierStoreGroupIdsForStores(
                    $storeIds,
                );
                ProductDeliveryDestinationStoreGroupGate::constrainProductQueryForCatalog($query, $allowedSupplierGroupIds);
            }
        }

        $currentUser = current_user();
        if ($currentUser && ! $liteCatalog) {
            $query->with([
                'cart' => function ($q) use ($currentUser) {
                    $q->where('user_id', $currentUser->id)->where('del_flag', Cart::STATUS_ACTIVE);
                },
            ]);
        }

        if (! empty($inputs->supplier_keys) && is_array($inputs->supplier_keys)) {
            $supplierIds = Supplier::whereIn('supplier_key', $inputs->supplier_keys)->pluck('supplier_id')->toArray();
            if (! empty($supplierIds)) {
                $query->whereIn('supplier_supplier_id', $supplierIds);
            }
        }

        if (! empty($inputs->product_type)) {
            try {
                $raw = is_array($inputs->product_type) ? $inputs->product_type : [$inputs->product_type];

                $pairs = collect($raw)
                    ->map(fn ($t) => is_string($t) ? trim($t) : (string) $t)
                    ->map(function (string $s): ?array {
                        $matched = null;
                        foreach (ProductStatusType::cases() as $case) {
                            if (strcasecmp($case->name, $s) === 0 || $case->value === $s) {
                                $matched = $case;
                                break;
                            }
                        }
                        if (! $matched) {
                            return null;
                        }

                        return match ($matched) {
                            ProductStatusType::PUBLIC => ['PUBLIC', true],
                            ProductStatusType::PRIVATE => ['PUBLIC', false],
                            ProductStatusType::ORDERABLE => ['ORDERABLE', true],
                            ProductStatusType::NOT_ORDERABLE => ['ORDERABLE', false],
                            ProductStatusType::DOWNLOADABLE => ['DOWNLOADABLE', true],
                            ProductStatusType::NOT_DOWNLOADABLE => ['DOWNLOADABLE', false],
                        };
                    })
                    ->filter()
                    ->values();

                if ($pairs->isNotEmpty()) {
                    $flags = [];
                    foreach ($pairs as [$key, $bool]) {
                        $flags[$key] = (bool) $bool;
                    }

                    $query->whereHas('status', function ($q) use ($flags) {
                        foreach ($flags as $key => $bool) {
                            $q->whereJsonContains('type', [$key => $bool]);
                        }
                    });
                } else {
                    $query->whereHas('status', function ($q) {
                        $q->whereJsonContains('type', ['PUBLIC' => true]);
                    });
                }
            } catch (Throwable $e) {
                $query->whereHas('status', function ($q) {
                    $q->whereJsonContains('type', ['PUBLIC' => true]);
                });
            }
        }

        // Sorting
        $sortField = $inputs->sort_by ?? 'product_id';
        $sortOrder = $inputs->sort_order ?? 'asc';
        $allowedSortFields = ['product_id', 'created_at', 'updated_at', 'product_cd', 'inventory'];
        if (in_array($sortField, $allowedSortFields, true)) {
            $query->orderBy($sortField, $sortOrder)->orderBy('product_id', $sortOrder);
        }

        return $query;
    }

    /**
     * Stream products using cursor() with batch relation loading
     * cursor() streams product IDs memory-efficiently
     * Load relations in batches to handle millions of records
     */
    private function streamWithChunk(ProductInput $inputs)
    {
        $baseQuery = $this->buildProductQuery($inputs);
        $cursor = $baseQuery->cursor();
        $batch = [];
        $batchSize = 500;

        foreach ($cursor as $product) {
            $batch[] = $product->product_id;

            if (count($batch) >= $batchSize) {
                yield from $this->loadRelationsForBatch($batch);
                $batch = [];
            }
        }

        if (! empty($batch)) {
            yield from $this->loadRelationsForBatch($batch);
        }
    }

    /**
     * Load all relations for a batch of product IDs
     */
    private function loadRelationsForBatch(array $productIds)
    {
        $selector = ['pcs_id', 'product_product_id'];
        for ($key = 1; $key <= ProductCategory::CATEGORY_COUNT; $key++) {
            $selector[] = 'category_id_'.$key;
        }
        $products = Product::with([
            'sizes',
            'reservations',
            'priceHistories',
            'supplierStoreGroups' => fn ($q) => $q->where('supplier_store_group_has_product.del_flag', 0),
            'product_categories' => function ($query) use ($selector) {
                $query->select($selector)->with([
                    'category1' => function ($query) {
                        $query->select([
                            'category_id',
                            'category_cd',
                            'category_name',
                            'category_type',
                            'product_main_category_id',
                        ]);
                    },
                    'category2' => function ($query) {
                        $query->select([
                            'category_id',
                            'category_cd',
                            'category_name',
                            'category_type',
                            'product_main_category_id',
                        ]);
                    },
                    'category3' => function ($query) {
                        $query->select([
                            'category_id',
                            'category_cd',
                            'category_name',
                            'category_type',
                            'product_main_category_id',
                        ]);
                    },
                    'category4' => function ($query) {
                        $query->select([
                            'category_id',
                            'category_cd',
                            'category_name',
                            'category_type',
                            'product_main_category_id',
                        ]);
                    },
                    'category5' => function ($query) {
                        $query->select([
                            'category_id',
                            'category_cd',
                            'category_name',
                            'category_type',
                            'product_main_category_id',
                        ]);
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
            'orders' => function ($query) {
                $query->select(['product_order_id', 'order_order_id', 'product_product_id'])->with([
                    'order' => function ($query) {
                        $query
                            ->select([
                                'order_id',
                                'order_no',
                                'order_date',
                                'title',
                                'total_cost',
                                'expense_category_expense_category_id',
                            ])
                            ->with([
                                'expense_category' => function ($query) {
                                    $query->select(['expense_category_id', 'expenses_category_name', 'note']);
                                },
                            ]);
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
            'supplier' => function ($query) {
                $query->select([
                    'supplier_id',
                    'supplier_name',
                    'billing_closing_day',
                    // include whatever your accessor uses:
                    'billing_rule', // or billing_rule_month_offset, billing_rule_day, etc.
                ]);
            },

            'log_inventory' => function ($query) {
                $query->select(['inventory_id', 'product_product_id', 'product_cd', 'size']);
            },
            'status' => function ($query) {
                $query->select(['product_status_id', 'product_status']);
            },
            'images' => function ($query) {
                $query
                    ->select(['product_image_id', 'image_image_id', 'product_product_id', 'display_order'])
                    ->with([
                        'image' => function ($query) {
                            $query->select([
                                'image_id',
                                'image_filename',
                                'dl_file',
                                'image_size',
                                'thumbnail_path',
                                'main_img',
                                'updated_at',
                            ]);
                        },
                    ])
                    ->orderBy('display_order')
                    ->orderBy('created_at');
            },
            'papers' => function ($query) {
                $query->select(['product_paper_id', 'paper_paper_id', 'product_product_id'])->with([
                    'paper' => function ($query) {
                        $query->select([
                            'paper_id',
                            'paper_name',
                            'paper_type',
                            'paper_size',
                            'printing_color_front',
                            'printing_color_back',
                            'printing_machine',
                            'printing_unit_price',
                        ]);
                    },
                ]);
            },
            'depts' => function ($query) {
                $query->select(['dept_products_id', 'product_id', 'dept_id'])->with([
                    'dept' => function ($query) {
                        $query->select(['dept_id', 'dept_cd', 'dept_name']);
                    },
                ]);
            },
        ])->whereIn('product_id', $productIds)->get();

        foreach ($products as $product) {
            yield $product;
        }
    }

    public function index(ProductInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            // Check if streaming mode - skip caching for streams
            $perPage = $inputs->per_page ?? (TenantContext::get(TenantContextKey::SETTINGS->value)['per_page'] ?? 10);

            if ($perPage === 'stream') {
                // Use chunk() with generator wrapper to stream with eager-loaded relations
                // chunk() properly hydrates relations unlike cursor()
                return $this->streamWithChunk($inputs);
            }

            // ---- Build a stable cache key from inputs (no query logic changed) ----
            $normalize = static function ($value) use (&$normalize) {
                if (is_array($value)) {
                    // Recursively sort associative arrays for stability
                    if (array_keys($value) !== range(0, count($value) - 1)) {
                        ksort($value);
                    }

                    return array_map($normalize, $value);
                }
                if (is_object($value)) {
                    // Prefer toArray() if available, otherwise public props
                    if (method_exists($value, 'toArray')) {
                        $arr = $value->toArray();
                    } else {
                        $arr = get_object_vars($value);
                    }
                    ksort($arr);

                    return array_map($normalize, $arr);
                }

                return $value;
            };

            $rawInput = method_exists($inputs, 'toArray') ? $inputs->toArray() : get_object_vars($inputs);
            $normInput = $normalize($rawInput);
            $cacheTail = 'json:index:'.sha1(json_encode($normInput, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

            // ---- Cache the result of your current, unchanged code path ----
            return ProductCache::remember($cacheTail, function () use ($inputs) {
                $query = $this->buildProductQuery($inputs);

                // Pagination (stream mode already handled before cache)
                $perPage = $inputs->per_page ?? (TenantContext::get(TenantContextKey::SETTINGS->value)['per_page'] ?? 10);

                // Avoid Product::toArray() here: global $with + appends (e.g. size → sizes) are heavy and can
                // break or slow bulk loads used by expense aggregates.
                if ($inputs->lite_catalog_query === true) {
                    $toMinimal = static function (Product $p): array {
                        $id = $p->getKey();

                        return [
                            'product_id' => is_numeric($id) ? (int) $id : 0,
                            'product_name' => $p->product_name,
                            'supplier_supplier_id' => $p->supplier_supplier_id !== null
                              ? (int) $p->supplier_supplier_id
                              : null,
                            'price' => (float) ($p->default_price ?? 0),
                        ];
                    };

                    if ($perPage != 'all') {
                        $paginator = $query->paginate($perPage);
                        $mapped = $paginator->getCollection()->map($toMinimal)->values();
                        $paginator->setCollection($mapped);

                        return $paginator->toArray();
                    }

                    return $query->get()->map($toMinimal)->values()->all();
                }

                if ($perPage != 'all') {
                    $products = $query->paginate($perPage);
                } else {
                    $products = $query->get();
                }

                return $products->toArray();
            });
        } catch (Exception $ex) {
            return $ex;
        }
    }

    public function store(ProductInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            Cache::forget('low_inventory:'.TenantContext::get(TenantContextKey::TENANT_NAME->value));
            DB::beginTransaction();

            $product = new Product;
            $product->product_name = $inputs->product_name;
            $product->chirashi_id = $inputs->chirashi_id;
            // $product->size = $inputs->size ?? ''; // Removed: Refactored to product_has_size
            $product->supplier_supplier_id = $inputs->supplier_supplier_id ?? ($inputs->supplier_id ?? null);
            $product->product_cd = $inputs->product_cd;
            $product->shipping_days = $inputs->shipping_days;
            $product->lots = $inputs->lots ?? 0;
            $product->material = $inputs->material ?? ($inputs->materials ?? null);
            $product->inventory = $inputs->inventory ?? 1;
            $product->safety_inventory = $inputs->safety_inventory ?? 100;
            $product->del_flag = Product::STATUS_ACTIVE;
            $product->description = $inputs->description;
            if (! empty($inputs->note)) {
                $product->note = $inputs->note;
            }
            $closingDay = (is_null($inputs->billing_closing_day) || $inputs->billing_closing_day === '' || $inputs->billing_closing_day === '未設定') ? null : (int) $inputs->billing_closing_day;
            $billingRule = is_array($inputs->billing_rule) ? $inputs->billing_rule : null;

            if ($closingDay === null || empty($billingRule)) {
                $supplier = Supplier::find($product->supplier_supplier_id);
                if ($closingDay === null) {
                    if ($supplier && $supplier->billing_closing_day !== null) {
                        $closingDay = (int) $supplier->billing_closing_day;
                    } else {
                        $defaultCutOff = TenantContext::get(TenantContextKey::DASHBOARD_CUT_OFF_DAY->value);
                        $closingDay = is_numeric($defaultCutOff) ? (int) $defaultCutOff : null;
                    }
                }
                if (empty($billingRule)) {
                    if ($supplier && ! empty($supplier->billing_rule)) {
                        $billingRule = $supplier->billing_rule;
                    } else {
                        $billingRule = ['month_offset' => 0, 'day' => 1];
                    }
                }
            }
            $product->billing_closing_day = $closingDay;
            $product->billing_rule = $billingRule;
            $product->rental_lead_time = $inputs->rental_lead_time;
            if (property_exists($inputs, 'pricing_rules')) {
                $rawPricingRules = $inputs->pricing_rules;
                if (is_string($rawPricingRules)) {
                    $decodedPricingRules = json_decode($rawPricingRules, true);
                    $product->pricing_rules = is_array($decodedPricingRules) ? $decodedPricingRules : null;
                } elseif (is_array($rawPricingRules)) {
                    $product->pricing_rules = $rawPricingRules;
                } else {
                    $product->pricing_rules = null;
                }
            }

            // === chirashi_thumbnail ===
            if ($inputs->chirashi_thumbnail instanceof UploadedFile) {
                $uploaded_json = $this->upload($inputs->chirashi_thumbnail, 'files/chirashi/imgs');
                $product->chirashi_thumbnail = $uploaded_json['path'];
            } elseif (is_array($inputs->chirashi_thumbnail)) {
                $uploaded_json = $this->uploadMultiple($inputs->chirashi_thumbnail, 'files/chirashi/imgs');
                $paths = array_column($uploaded_json, 'path');
                $product->chirashi_thumbnail = json_encode($paths);
            } elseif (is_string($inputs->chirashi_thumbnail)) {
                $product->chirashi_thumbnail = $inputs->chirashi_thumbnail;
            }

            $product->product_status_product_status_id = $inputs->product_status_id;
            $product->save();

            // === Supplier Store Group (10 lists) ===
            if (! empty($inputs->supplier_store_group) && is_array($inputs->supplier_store_group)) {
                $product->supplierStoreGroups()->syncWithPivotValues($inputs->supplier_store_group, ['del_flag' => 0]);
            }

            $prices = [];
            if (! empty($inputs->prices_json)) {
                $decoded = json_decode($inputs->prices_json, true);
                if (! is_array($decoded)) {
                    throw new Exception('価格行の形式が不正です。');
                }
                // 追加サーバー検証
                $seenPriceTypeMaxDay = [];
                foreach ($decoded as $i => $row) {
                    $price = (float) ($row['price'] ?? -1);
                    $priceType = (string) ($row['price_type'] ?? ProductPrice::TYPE_TIER);
                    $maxDay = $priceType === ProductPrice::TYPE_SALE ? 0 : (int) ($row['max_day'] ?? 0);
                    $rowNumber = $i + 1;
                    if ($price < 0) {
                        throw new Exception("{$rowNumber}行目: 価格は0以上で入力してください。");
                    }
                    if (! in_array($priceType, [
                        ProductPrice::TYPE_FLAT,
                        ProductPrice::TYPE_MONTHLY,
                        ProductPrice::TYPE_DAILY,
                        ProductPrice::TYPE_TIER,
                        ProductPrice::TYPE_SALE,
                    ], true)) {
                        throw new Exception("{$rowNumber}行目: 料金種別が不正です。");
                    }
                    if ($priceType === ProductPrice::TYPE_SALE && $maxDay !== 0) {
                        throw new Exception("{$rowNumber}行目: 販売商品のレンタル期間は0のみです。");
                    }
                    if ($priceType !== ProductPrice::TYPE_SALE) {
                        if ($maxDay < 0) {
                            throw new Exception("{$rowNumber}行目: レンタル期間は1以上の整数で入力してください。");
                        }
                    }
                    $pairKey = $priceType."\0".$maxDay;
                    if (isset($seenPriceTypeMaxDay[$pairKey])) {
                        throw new Exception("{$rowNumber}行目: 同じ料金種別とレンタル期間の組み合わせは複数行に設定できません。");
                    }
                    $seenPriceTypeMaxDay[$pairKey] = true;
                    $prices[] = ['price' => $price, 'max_day' => $maxDay, 'price_type' => $priceType];
                }
            }
            if (! empty($prices)) {
                $rows = array_map(
                    fn ($p, $idx) => [
                        'product_product_id' => $product->product_id,
                        'price' => $p['price'],
                        'max_day' => $p['max_day'],
                        'price_type' => $p['price_type'] ?? ProductPrice::TYPE_TIER,
                        'sort_order' => $idx,
                        'del_flag' => ProductPrice::STATUS_ACTIVE,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    $prices,
                    array_keys($prices),
                );

                // either via relation:
                // $product->prices()->createMany($rows);

                // or bulk insert:
                ProductPrice::insert($rows);
            }

            // === ProductHasSize (sizes) ===
            if (! empty($inputs->sizes) && is_array($inputs->sizes)) {
                $sizes = array_filter(array_map('trim', $inputs->sizes));

                if (! empty($sizes)) {
                    $sizeRows = array_map(
                        fn ($size) => [
                            'product_product_id' => $product->product_id,
                            'size' => $size,
                            'del_flag' => 0,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ],
                        $sizes
                    );

                    ProductHasSize::insert($sizeRows);
                }
            }

            // === Inventory ===
            Inventory::create([
                'product_product_id' => $product->product_id,
                'product_cd' => $product->product_cd,
                'size' => $product->inventory,
            ]);

            // === Category ===
            if (! empty($inputs->category_id)) {
                $category_ids = is_array($inputs->category_id) ? $inputs->category_id : [$inputs->category_id];
                // Filter out P_ (Main Categories)
                $category_ids = array_values(array_filter($category_ids, fn ($id) => ! (is_string($id) && str_starts_with($id, 'P_'))));

                $productCategory = new ProductCategory;
                $productCategory->product_product_id = $product->product_id;

                foreach ($category_ids as $index => $categoryId) {
                    if ($index + 1 <= ProductCategory::CATEGORY_COUNT && Category::find($categoryId)) {
                        $field = 'category_id_'.($index + 1);
                        $productCategory->$field = $categoryId;
                    }
                }
                if (isset($field)) {
                    $productCategory->save();
                }
            }

            // === Paper ===
            if (! empty($inputs->paper_id)) {
                $paper_ids = is_array($inputs->paper_id) ? $inputs->paper_id : [$inputs->paper_id];
                foreach ($paper_ids as $paperId) {
                    ProductPaper::create([
                        'product_product_id' => $product->product_id,
                        'paper_paper_id' => $paperId,
                    ]);
                }
            }
            if (! empty($inputs->dept_id)) {
                $dept_ids = is_array($inputs->dept_id) ? $inputs->dept_id : [$inputs->dept_id];
                foreach ($dept_ids as $dept_id) {
                    ProductHasDept::create([
                        'product_id' => $product->product_id,
                        'dept_id' => $dept_id,
                    ]);
                }
            }

            // === Store Group with category and product filter. use this when product wants storegroup and category ===

            if (! empty($inputs->store_group_id) && isset($productCategory)) {
                $group_ids = is_array($inputs->store_group_id) ? $inputs->store_group_id : [$inputs->store_group_id];
                foreach ($group_ids as $groupId) {
                    ProductCategoryStoreGroup::create([
                        'product_category_pcs_id' => $productCategory->pcs_id,
                        'store_group_store_group_id' => $groupId,
                        'del_flag' => ProductCategoryStoreGroup::STATUS_ACTIVE,
                    ]);
                }
            }
            // //log_message("Product Input",$inputs);
            // === Tenant Items ===
            $itemsData = [];
            $attributes = is_array($inputs->attributes) ? (object) $inputs->attributes : $inputs->attributes ?? (object) [];
            $isFuji = current_tenant() === Tenant::FUJI->value;

            for ($i = 1; $i <= ProductTenantDefine::total_items; $i++) {
                $key = "item_{$i}";
                if (property_exists($attributes, $key) && $attributes->$key !== null) {
                    $value = $attributes->$key;
                    // For Fuji: item_1 is stored as JSON array linked to sizes
                    if ($isFuji && $key === 'item_1' && is_array($value)) {
                        $value = json_encode($value, JSON_UNESCAPED_UNICODE);
                    }
                    $itemsData[$key] = $value;
                }
            }
            $product->tenantDefine()->updateOrCreate(['product_product_id' => $product->product_id], $itemsData);

            // //log_message('DL Data', $inputs->dl_file);
            if ($inputs->dl_file instanceof UploadedFile) {
                // //log_message("DL FILE CAME");
                $this->handleDlFile($inputs->dl_file, $product, $inputs->tenant_name ?? 'default', $inputs->product_cd);
            }
            // === Product Images ===
            if ($inputs->product_images instanceof UploadedFile) {
                $this->processProductImage(
                    $inputs->product_images,
                    $product,
                    $inputs->tenant_name ?? 'default',
                    $inputs->product_cd,
                );
            } elseif (is_array($inputs->product_images)) {
                foreach ($inputs->product_images as $index => $imageFile) {
                    $this->processProductImage(
                        $imageFile,
                        $product,
                        $inputs->tenant_name ?? 'default',
                        $inputs->product_cd,
                        $index,
                    );
                }
            } elseif (is_string($inputs->product_images)) {
                $image = Image::create([
                    'image_filename' => $inputs->product_images,
                    'image_filesize' => 0,
                    'image_fileext' => '',
                    'image_size' => '0x0',
                    'dl_file' => '',
                    'main_img' => $inputs->product_images,
                    'del_flag' => Image::STATUS_ACTIVE,
                ]);
                $image->generateThumbnail();
                $product->images()->create([
                    'image_image_id' => $image->image_id,
                    'del_flag' => ProductImage::STATUS_ACTIVE,
                ]);
            }

            if (! empty($inputs->reservations_json)) {
                $this->processPriceReservations($product, $inputs->reservations_json);
            }

            DB::commit();
            ProductCache::pbump((int) $product->product_id); // detail cache for this product
            ProductCache::bump(); // any product lists/aggregates
            ExpenseCategoryCache::bump();

            $this->addRecentActivity('商品を登録しました', [], null, $product);

            return ['product_id' => $product->product_id];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    protected function handleDlFile(mixed $dlFiles, Product $product, string $tenantName, string $productCd)
    {
        // Normalize to array to handle single and multiple files uniformly
        $files = is_array($dlFiles) ? $dlFiles : [$dlFiles];
        // //log_message($files);
        foreach ($files as $key => $file) {
            if ($file instanceof UploadedFile) {
                // Upload file to specific folder
                // $uploaded = $this->upload($file, 'files/dl_files');
                $filename = $product->product_id.'_'.now()->format('YmdHis').'_'.Str::random(6);
                $uploaded = $this->upload($file, 'files/products/dl_files/'.$product->product_cd, $filename);
                // log_message($uploaded);
                // Create Image record for this dl_file
                $image = Image::create([
                    'image_filename' => basename($uploaded['path']),
                    'image_filesize' => $file->getSize(),
                    'image_fileext' => $file->getClientOriginalExtension(),
                    'image_size' => '0x0',
                    'dl_file' => $uploaded['path'], // mark this as a dl_file path
                    'main_img' => '', // blank or set if needed
                    'del_flag' => Image::STATUS_ACTIVE,
                ]);

                // Link this image record to the product
                $product->images()->create([
                    'display_order' => $key,
                    'image_image_id' => $image->image_id,
                    'del_flag' => ProductImage::STATUS_ACTIVE,
                ]);
            } elseif (is_string($file)) {
                // If string, treat as existing path: create Image record referencing existing file
                $image = Image::create([
                    'image_filename' => basename($file),
                    'image_filesize' => 0,
                    'image_fileext' => pathinfo($file, PATHINFO_EXTENSION),
                    'image_size' => '0x0',
                    'dl_file' => $file,
                    'main_img' => '',
                    'del_flag' => Image::STATUS_ACTIVE,
                ]);

                $product->images()->create([
                    'display_order' => $key,
                    'image_image_id' => $image->image_id,
                    'del_flag' => ProductImage::STATUS_ACTIVE,
                ]);
            }
        }
    }

    /**
     * Display the details of a specified product with all related data.
     *
     * @return Product|Exception
     */
    public function show(ProductInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $pid = (int) $id;
            // Log::info('[ProductRepository::show] Called', ['pid' => $pid]);

            $product = ProductCache::premember($pid, 'show', function () use ($pid, $inputs) {
                $selector = ['pcs_id', 'product_product_id'];
                for ($key = 1; $key <= ProductCategory::CATEGORY_COUNT; $key++) {
                    $selector[] = 'category_id_'.$key;
                }
                $query = Product::with([
                    'sizes',
                    'reservations',
                    'priceHistories',
                    'supplierStoreGroups' => fn ($q) => $q->where('supplier_store_group_has_product.del_flag', 0),
                    'product_categories' => function ($query) use ($selector) {
                        $query->select($selector)->with([
                            'category1' => function ($query) {
                                $query->select([
                                    'category_id',
                                    'category_cd',
                                    'category_name',
                                    'category_type',
                                    'product_main_category_id',
                                ]);
                            },
                            'category2' => function ($query) {
                                $query->select([
                                    'category_id',
                                    'category_cd',
                                    'category_name',
                                    'category_type',
                                    'product_main_category_id',
                                ]);
                            },
                            'category3' => function ($query) {
                                $query->select([
                                    'category_id',
                                    'category_cd',
                                    'category_name',
                                    'category_type',
                                    'product_main_category_id',
                                ]);
                            },
                            'category4' => function ($query) {
                                $query->select([
                                    'category_id',
                                    'category_cd',
                                    'category_name',
                                    'category_type',
                                    'product_main_category_id',
                                ]);
                            },
                            'category5' => function ($query) {
                                $query->select([
                                    'category_id',
                                    'category_cd',
                                    'category_name',
                                    'category_type',
                                    'product_main_category_id',
                                ]);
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
                    'orders' => function ($query) {
                        $query->select(['product_order_id', 'order_order_id', 'product_product_id'])->with([
                            'order' => function ($query) {
                                $query
                                    ->select([
                                        'order_id',
                                        'order_no',
                                        'order_date',
                                        'title',
                                        'total_cost',
                                        'expense_category_expense_category_id',
                                    ])
                                    ->with([
                                        'expense_category' => function ($query) {
                                            $query->select(['expense_category_id', 'expenses_category_name', 'note']);
                                        },
                                    ]);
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
                    'supplier' => function ($query) {
                        $query->select([
                            'supplier_id',
                            'supplier_name',
                            'billing_closing_day',
                            // include whatever your accessor uses:
                            'billing_rule', // or billing_rule_month_offset, billing_rule_day, etc.
                        ]);
                    },

                    'log_inventory' => function ($query) {
                        $query->select(['inventory_id', 'product_product_id', 'product_cd', 'size']);
                    },
                    'status' => function ($query) {
                        $query->select(['product_status_id', 'product_status']);
                    },
                    'images' => function ($query) {
                        $query
                            ->select(['product_image_id', 'image_image_id', 'product_product_id', 'display_order'])
                            ->with([
                                'image' => function ($query) {
                                    $query->select([
                                        'image_id',
                                        'image_filename',
                                        'dl_file',
                                        'image_size',
                                        'thumbnail_path',
                                        'main_img',
                                        'updated_at',
                                    ]);
                                },
                            ])
                            ->orderBy('display_order')
                            ->orderBy('created_at');
                    },
                    'papers' => function ($query) {
                        $query->select(['product_paper_id', 'paper_paper_id', 'product_product_id'])->with([
                            'paper' => function ($query) {
                                $query->select([
                                    'paper_id',
                                    'paper_name',
                                    'paper_type',
                                    'paper_size',
                                    'printing_color_front',
                                    'printing_color_back',
                                    'printing_machine',
                                    'printing_unit_price',
                                ]);
                            },
                        ]);
                    },
                    'depts' => function ($query) {
                        $query->select(['dept_products_id', 'product_id', 'dept_id'])->with([
                            'dept' => function ($query) {
                                $query->select(['dept_id', 'dept_cd', 'dept_name']);
                            },
                        ]);
                    },
                ]);

                if (! empty($inputs->supplier_keys) && is_array($inputs->supplier_keys)) {
                    $supplierIds = Supplier::whereIn('supplier_key', $inputs->supplier_keys)->pluck('supplier_id')->toArray();
                    if (! empty($supplierIds)) {
                        $query->whereIn('supplier_supplier_id', $supplierIds);
                    }
                }

                return $query->findOrFail($pid);
            });

            if ($product instanceof Product) {
                if (empty($inputs->skip_delivery_destination_store_group_filter)) {
                    $storeIds = ProductDeliveryDestinationStoreGroupGate::storeIdsForCurrentUser();
                    if ($storeIds !== []) {
                        $allowed = ProductDeliveryDestinationStoreGroupGate::allowedSupplierStoreGroupIdsForStores($storeIds);
                        if (! ProductDeliveryDestinationStoreGroupGate::productIdPassesCatalogScope($pid, $allowed)) {
                            throw (new ModelNotFoundException)->setModel(Product::class, [$pid]);
                        }
                    }
                }

                // For Fuji: decode item_1 JSON array linked to sizes
                if (current_tenant() === Tenant::FUJI->value && $product->tenantDefine) {
                    $raw = $product->tenantDefine->item_1;
                    if (is_string($raw) && str_starts_with(trim($raw), '[')) {
                        $decoded = json_decode($raw, true);
                        if (is_array($decoded)) {
                            $product->tenantDefine->item_1 = $decoded;
                        }
                    }
                }
            }

            return $product;
        } catch (ModelNotFoundException $ex) {
            return $ex;
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Update an existing product and its related entities.
     *
     * @return array|Exception
     */
    public function update(ProductInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            Cache::forget('low_inventory:'.TenantContext::get(TenantContextKey::TENANT_NAME->value));
            DB::beginTransaction();

            $query = Product::query();
            if (! empty($inputs->supplier_keys) && is_array($inputs->supplier_keys)) {
                $supplierIds = Supplier::whereIn('supplier_key', $inputs->supplier_keys)->pluck('supplier_id')->toArray();
                if (! empty($supplierIds)) {
                    $query->whereIn('supplier_supplier_id', $supplierIds);
                }
            }
            $product = $query->findOrFail($id);
            // -------------------------------------------------
            // Normalize billing_rule from flat inputs
            // -------------------------------------------------
            $billingRule = $product->billing_rule ?? [];
            if (! is_array($billingRule)) {
                $billingRule = [];
            }

            // Month OFFSET normalization (Expected: 0, 1, or empty to clear)
            if (property_exists($inputs, 'billing_rule_month_offset')) {
                $val = $inputs->billing_rule_month_offset;
                if ($val === '' || $val === '未設定' || $val === null) {
                    unset($billingRule['month_offset']);
                } else {
                    $billingRule['month_offset'] = (int) $val;
                }
            }

            // Day normalization (Expected: 1-31, 99, or empty to clear)
            if (property_exists($inputs, 'billing_rule_day')) {
                $val = $inputs->billing_rule_day;
                if ($val === '' || $val === '未設定' || $val === null) {
                    unset($billingRule['day']);
                } else {
                    $billingRule['day'] = (int) $val;
                }
            }

            // Apply update or clear if now empty
            if (empty($billingRule)) {
                $product->billing_rule = ['month_offset' => 0, 'day' => 1];
            } else {
                $product->billing_rule = $billingRule;
            }

            $fillable = [
                'product_name',
                'chirashi_id',
                'supplier_supplier_id',
                'inventory_inventory_id',
                'product_cd',
                'shipping_days',
                'lots',
                'inventory',
                'material',
                'product_status_product_status_id',
                'safety_inventory',
                'description',
                'note',
                'billing_closing_day',
                'rental_lead_time',
            ];

            foreach ($fillable as $field) {
                if (property_exists($inputs, $field)) {
                    $value = $inputs->$field;

                    // Allow clearing for selected string fields via empty string → NULL
                    if (in_array($field, ['description', 'material'], true) && $value === '') {
                        $value = null;
                    }

                    if ($field === 'billing_closing_day') {
                        if ($value === '' || $value === '未設定' || $value === null) {
                            $defaultCutOff = TenantContext::get(TenantContextKey::DASHBOARD_CUT_OFF_DAY->value);
                            $value = is_numeric($defaultCutOff) ? (int) $defaultCutOff : null;
                        } else {
                            $value = (int) $value;
                        }
                    }

                    $product->$field = $value;
                }
            }
            if (property_exists($inputs, 'pricing_rules')) {
                $rawPricingRules = $inputs->pricing_rules;
                if (is_string($rawPricingRules)) {
                    $decodedPricingRules = json_decode($rawPricingRules, true);
                    $product->pricing_rules = is_array($decodedPricingRules) ? $decodedPricingRules : null;
                } elseif (is_array($rawPricingRules)) {
                    $product->pricing_rules = $rawPricingRules;
                } else {
                    $product->pricing_rules = null;
                }
            }
            if (! empty($inputs->product_status_id)) {
                $product->product_status_product_status_id = $inputs->product_status_id;
            }
            // Apply supplier/tenant fallbacks if empty
            if ($product->billing_closing_day === null || empty($product->billing_rule)) {
                $supplier = Supplier::find($product->supplier_supplier_id);

                if ($product->billing_closing_day === null) {
                    if ($supplier && $supplier->billing_closing_day !== null) {
                        $product->billing_closing_day = (int) $supplier->billing_closing_day;
                    } else {
                        $defaultCutOff = TenantContext::get(TenantContextKey::DASHBOARD_CUT_OFF_DAY->value);
                        $product->billing_closing_day = is_numeric($defaultCutOff) ? (int) $defaultCutOff : null;
                    }
                }

                if (empty($product->billing_rule)) {
                    if ($supplier && ! empty($supplier->billing_rule)) {
                        $product->billing_rule = $supplier->billing_rule;
                    } else {
                        $product->billing_rule = ['month_offset' => 0, 'day' => 1];
                    }
                }
            }

            $prices = [];
            if (! empty($inputs->prices_json)) {
                $decoded = json_decode($inputs->prices_json, true);
                if (! is_array($decoded)) {
                    throw new Exception('価格行の形式が不正です。');
                }
                // 追加サーバー検証
                $seenPriceTypeMaxDay = [];
                foreach ($decoded as $i => $row) {
                    $price = (float) ($row['price'] ?? -1);
                    $priceType = (string) ($row['price_type'] ?? ProductPrice::TYPE_TIER);
                    $maxDay = $priceType === ProductPrice::TYPE_SALE ? 0 : (int) ($row['max_day'] ?? 0);
                    $rowNumber = $i + 1;
                    if ($price < 0) {
                        throw new Exception("{$rowNumber}行目: 価格は0以上で入力してください。");
                    }
                    if (! in_array($priceType, [
                        ProductPrice::TYPE_FLAT,
                        ProductPrice::TYPE_MONTHLY,
                        ProductPrice::TYPE_DAILY,
                        ProductPrice::TYPE_TIER,
                        ProductPrice::TYPE_SALE,
                    ], true)) {
                        throw new Exception("{$rowNumber}行目: 料金種別が不正です。");
                    }
                    if ($priceType === ProductPrice::TYPE_SALE && $maxDay !== 0) {
                        throw new Exception("{$rowNumber}行目: 販売商品のレンタル期間は0のみです。");
                    }
                    if ($priceType !== ProductPrice::TYPE_SALE) {
                        if ($maxDay < 0) {
                            throw new Exception("{$rowNumber}行目: レンタル期間は1以上の整数で入力してください。");
                        }
                    }
                    $pairKey = $priceType."\0".$maxDay;
                    if (isset($seenPriceTypeMaxDay[$pairKey])) {
                        throw new Exception("{$rowNumber}行目: 同じ料金種別とレンタル期間の組み合わせは複数行に設定できません。");
                    }
                    $seenPriceTypeMaxDay[$pairKey] = true;
                    $prices[] = ['price' => $price, 'max_day' => $maxDay, 'price_type' => $priceType];
                }
            }
            if (! empty($prices)) {
                $now = now();

                // Record price history if changed
                $this->processPriceHistory($product, $prices, $now);

                ProductPrice::where('product_product_id', $product->product_id)->update([
                    'del_flag' => ProductPrice::STATUS_DELETED,
                    'updated_at' => $now,
                ]);

                $rows = array_map(
                    fn ($p, $idx) => [
                        'product_product_id' => $product->product_id,
                        'price' => $p['price'],
                        'max_day' => $p['max_day'],
                        'price_type' => $p['price_type'] ?? ProductPrice::TYPE_TIER,
                        'sort_order' => $idx,
                        'del_flag' => ProductPrice::STATUS_ACTIVE,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                    $prices,
                    array_keys($prices),
                );

                // either via relation:
                // $product->prices()->createMany($rows);

                // or bulk insert:
                ProductPrice::insert($rows);
            }

            // Handle chirashi_thumbnail
            if ($inputs->chirashi_thumbnail instanceof UploadedFile) {
                if ($product->chirashi_thumbnail && $this->isValidJson($product->chirashi_thumbnail)) {
                    foreach (json_decode($product->chirashi_thumbnail) as $path) {
                        $this->uploadDelete($path);
                    }
                } elseif ($product->chirashi_thumbnail) {
                    $this->uploadDelete($product->chirashi_thumbnail);
                }
                $uploaded = $this->upload($inputs->chirashi_thumbnail, 'files/chirashi/imgs');
                $product->chirashi_thumbnail = $uploaded['path'];
            } elseif (is_array($inputs->chirashi_thumbnail)) {
                $uploaded = $this->uploadMultiple($inputs->chirashi_thumbnail, 'files/chirashi/imgs');
                $product->chirashi_thumbnail = json_encode(array_column($uploaded, 'path'));
            } elseif (is_string($inputs->chirashi_thumbnail)) {
                $product->chirashi_thumbnail = $inputs->chirashi_thumbnail;
            }

            $product->save();

            // === Supplier Store Group (10 lists) ===
            if (! empty($inputs->supplier_store_group) && is_array($inputs->supplier_store_group)) {
                $product->supplierStoreGroups()->syncWithPivotValues($inputs->supplier_store_group, ['del_flag' => 0]);
            }

            if (property_exists($inputs, 'reservations_json')) {
                $this->processPriceReservations($product, $inputs->reservations_json);
            }

            // === ProductHasSize (sizes) synchronization ===
            if (isset($inputs->sizes) && is_array($inputs->sizes)) {
                $newSizes = array_filter(array_map('trim', $inputs->sizes));

                // Mark all existing sizes as deleted
                ProductHasSize::where('product_product_id', $product->product_id)
                    ->update(['del_flag' => 1]);

                // Create new size records
                if (! empty($newSizes)) {
                    $sizeRows = array_map(
                        fn ($size) => [
                            'product_product_id' => $product->product_id,
                            'size' => $size,
                            'del_flag' => 0,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ],
                        $newSizes
                    );

                    ProductHasSize::insert($sizeRows);
                }
            } elseif (property_exists($inputs, 'size')) {
                // Backward‑compatible: single "size" field
                $singleSize = trim((string) $inputs->size);

                // Always soft‑delete existing size rows first
                ProductHasSize::where('product_product_id', $product->product_id)
                    ->update(['del_flag' => 1]);

                // If empty string/null was sent, this effectively clears all sizes
                if ($singleSize !== '') {
                    ProductHasSize::create([
                        'product_product_id' => $product->product_id,
                        'size' => $singleSize,
                        'del_flag' => 0,
                    ]);
                }
            }

            // Category
            if (! empty($inputs->category_id)) {
                $productCategory = ProductCategory::firstOrNew(['product_product_id' => $product->product_id]);
                for ($i = 1; $i <= ProductCategory::CATEGORY_COUNT; $i++) {
                    $productCategory->{'category_id_'.$i} = null;
                }

                $categories = is_array($inputs->category_id) ? $inputs->category_id : [$inputs->category_id];
                // Filter out P_ (Main Categories)
                $categories = array_values(array_filter($categories, fn ($id) => ! (is_string($id) && str_starts_with($id, 'P_'))));

                foreach ($categories as $index => $id) {
                    if ($index + 1 <= ProductCategory::CATEGORY_COUNT && Category::find($id)) {
                        $productCategory->{'category_id_'.($index + 1)} = $id;
                    }
                }

                $productCategory->save();

                // Store group
                if (! empty($inputs->store_group_id)) {
                    ProductCategoryStoreGroup::where('product_category_pcs_id', $productCategory->pcs_id)->update([
                        'del_flag' => ProductCategoryStoreGroup::STATUS_DELETED,
                    ]);

                    $groups = is_array($inputs->store_group_id) ? $inputs->store_group_id : [$inputs->store_group_id];
                    foreach ($groups as $groupId) {
                        ProductCategoryStoreGroup::create([
                            'product_category_pcs_id' => $productCategory->pcs_id,
                            'store_group_store_group_id' => $groupId,
                            'del_flag' => ProductCategoryStoreGroup::STATUS_ACTIVE,
                        ]);
                    }
                }
            }

            // Paper
            if (! empty($inputs->paper_id)) {
                ProductPaper::where('product_product_id', $product->product_id)->delete();
                $paperIds = is_array($inputs->paper_id) ? $inputs->paper_id : [$inputs->paper_id];
                foreach ($paperIds as $paperId) {
                    ProductPaper::create([
                        'product_product_id' => $product->product_id,
                        'paper_paper_id' => $paperId,
                    ]);
                }
            }
            if (! empty($inputs->dept_id)) {
                ProductHasDept::where('product_id', $product->product_id)->delete();
                $dept_ids = is_array($inputs->dept_id) ? $inputs->dept_id : [$inputs->dept_id];
                foreach ($dept_ids as $dept_id) {
                    ProductHasDept::create([
                        'product_id' => $product->product_id,
                        'dept_id' => $dept_id,
                    ]);
                }
            }
            // Handle dl_file separately, deleting old dl_file images and files first
            if (! empty($inputs->dl_file) && $inputs->dl_file instanceof UploadedFile) {
                // Delete old dl_file images & files associated to product
                $oldDlImages = $product->images()->whereHas('image', fn ($q) => $q->where('dl_file', '!=', ''))->get();
                // //log_message($oldDlImages);
                foreach ($oldDlImages as $oldImg) {
                    // if (Storage::disk(DISK::BACKEND->value)->exists($oldImg->dl_file)) {
                    //   Storage::disk(DISK::BACKEND->value)->delete($oldImg->dl_file);
                    // }
                    $oldImg->delete();
                }
                $this->handleDlFile($inputs->dl_file, $product, $tenant_name, $inputs->product_cd);
            }
            // //log_message("DATA", $inputs);
            // Product Images
            // Product Images
            if (! empty($inputs->product_images) && $inputs->product_images instanceof UploadedFile) {
                // $this->deleteExistingProductImages($product);
                $maxOrder = $product->images()->max('display_order') ?? 0;
                $this->processProductImage($inputs->product_images, $product, $tenant_name, $inputs->product_cd, $maxOrder + 1);
            } elseif (! empty($inputs->product_images) && is_array($inputs->product_images)) {
                // $this->deleteExistingProductImages($product);
                // Update existing image orders first
                if (! empty($inputs->existing_image_orders)) {
                    foreach ($inputs->existing_image_orders as $imgId => $order) {
                        ProductImage::where('product_product_id', $product->product_id)
                            ->where('image_image_id', $imgId)
                            ->update(['display_order' => $order]);
                    }
                }

                $maxOrder = $product->images()->max('display_order') ?? 0;
                foreach ($inputs->product_images as $key => $file) {
                    $order = $inputs->new_image_orders[$key] ?? ($maxOrder + $key + 1);
                    $this->processProductImage($file, $product, $tenant_name, $inputs->product_cd, $order);
                }
            } elseif (! empty($inputs->product_images) && is_string($inputs->product_images)) {
                // $this->deleteExistingProductImages($product);
                $maxOrder = $product->images()->max('display_order') ?? 0;
                $image = Image::create([
                    'image_filename' => basename($inputs->product_images),
                    'image_filesize' => 0,
                    'image_fileext' => pathinfo($inputs->product_images, PATHINFO_EXTENSION),
                    'image_size' => '0x0',
                    'main_img' => $inputs->product_images,
                    // 'dl_file' => $inputs->dl_file,
                    'del_flag' => Image::STATUS_ACTIVE,
                ]);
                $image->generateThumbnail();
                $product->images()->create([
                    'image_image_id' => $image->image_id,
                    'display_order' => $maxOrder + 1,
                    'del_flag' => ProductImage::STATUS_ACTIVE,
                ]);
            }

            // Delete images
            if (! empty($inputs->delete_image_ids)) {
                foreach ($inputs->delete_image_ids as $imageId) {
                    $productImage = ProductImage::where('product_product_id', $product->product_id)
                        ->where('image_image_id', $imageId)
                        ->first();
                    if ($productImage) {
                        $productImage->update(['del_flag' => ProductImage::STATUS_DELETED]);
                        $usageCount = ProductImage::where('image_image_id', $imageId)
                            ->where('del_flag', ProductImage::STATUS_ACTIVE)
                            ->count();
                        if ($usageCount === 0) {
                            $image = Image::find($imageId);
                            if ($image && $this->uploadExists($image->main_img)) {
                                $this->uploadDelete($image->main_img);
                            }
                            if ($image && $this->uploadExists($image->dl_file)) {
                                $this->uploadDelete($image->dl_file);
                            }
                            if ($image) {
                                $image->update(['del_flag' => Image::STATUS_DELETED]);
                            }
                        }
                    }
                }
            }
            // Tenant items
            $itemsData = [];
            $attributes = is_array($inputs->attributes) ? (object) $inputs->attributes : $inputs->attributes ?? (object) [];
            $isFuji = current_tenant() === Tenant::FUJI->value;

            for ($i = 1; $i <= ProductTenantDefine::total_items; $i++) {
                $key = "item_{$i}";
                if (property_exists($attributes, $key)) {
                    // Explicitly allow null/empty string from input to clear the value
                    $value = $attributes->$key;
                    // For Fuji: item_1 is stored as JSON array linked to sizes
                    if ($isFuji && $key === 'item_1' && is_array($value)) {
                        $value = json_encode($value, JSON_UNESCAPED_UNICODE);
                    } elseif ($value === '') {
                        $value = null;
                    }
                    $itemsData[$key] = $value;
                }
            }

            if (! empty($itemsData)) {
                $product->tenantDefine()->updateOrCreate(['product_product_id' => $product->product_id], $itemsData);
            }

            DB::commit();
            ProductCache::pbump((int) $product->product_id); // detail cache for this product
            ProductCache::bump(); // any product lists/aggregates
            ExpenseCategoryCache::bump();
            $this->addRecentActivity('商品を更新しました', [], null, $product);

            return [
                'product_id' => $product->product_id,
                'message' => 'Product updated successfully',
            ];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Soft delete a product and its associated media.
     *
     * @return array|Exception
     */
    public function destroy(ProductInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            // Find the product
            $query = Product::query();
            if (! empty($inputs->supplier_keys) && is_array($inputs->supplier_keys)) {
                $supplierIds = Supplier::whereIn('supplier_key', $inputs->supplier_keys)->pluck('supplier_id')->toArray();
                if (! empty($supplierIds)) {
                    $query->whereIn('supplier_supplier_id', $supplierIds);
                }
            }
            $product = $query->findOrFail($id);

            // Delete associated files
            if ($product->chirashi_thumbnail) {
                // Check if it's multiple files (JSON encoded)
                if ($this->isValidJson($product->chirashi_thumbnail)) {
                    $paths = json_decode($product->chirashi_thumbnail, true);
                    foreach ($paths as $path) {
                        if (Storage::disk(DISK::BACKEND->value)->exists($path)) {
                            Storage::disk(DISK::BACKEND->value)->delete($path);
                        }
                    }
                } else {
                    // Single file
                    if (Storage::disk(DISK::BACKEND->value)->exists($product->chirashi_thumbnail)) {
                        Storage::disk(DISK::BACKEND->value)->delete($product->chirashi_thumbnail);
                    }
                }
            }
            $product->del_flag = Product::STATUS_DELETED;
            $product->save();
            // Response data
            $data = [
                'product_id' => $product->product_id,
                'message' => 'Product deleted successfully',
            ];
            $this->addRecentActivity('商品を削除しました', [], null, $product);
            DB::commit();
            ProductCache::pbump((int) $product->product_id); // detail cache for this product
            ProductCache::bump(); // any product lists/aggregates
            ExpenseCategoryCache::bump();

            return $data;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Display a paginated list of product statuses.
     */
    public function status_index(ProductInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $query = ProductStatus::active();

            // ── Search
            if (! empty($inputs->keyword)) {
                $searchTerm = $inputs->keyword;
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('product_status', 'LIKE', "%{$searchTerm}%");
                });
            }

            // ── Sorting
            $sortField = $inputs->sort_by ?? 'product_status_id';
            $sortOrder = strtolower((string) ($inputs->sort_order ?? 'asc'));

            $allowedSortFields = ['product_status_id', 'created_at', 'updated_at'];
            $allowedSortOrders = ['asc', 'desc'];

            if (in_array($sortField, $allowedSortFields, true) && in_array($sortOrder, $allowedSortOrders, true)) {
                $query->orderBy($sortField, $sortOrder);
            } else {
                // fallback (optional, but safer)
                $query->orderBy('product_status_id', 'asc');
            }

            // ── Pagination (support per_page=all)
            $perPageInput = $inputs->per_page ?? null;

            // normalize string like " all " / "ALL"
            $perPageStr = is_string($perPageInput) ? strtolower(trim($perPageInput)) : null;

            if ($perPageStr === 'all') {
                return $query->get();
            }

            $perPage = $perPageInput ?? (TenantContext::get(TenantContextKey::SETTINGS->value)['per_page'] ?? 10);

            // if perPage comes as numeric string, make it int
            if (is_string($perPage) && ctype_digit($perPage)) {
                $perPage = (int) $perPage;
            }

            return $query->paginate($perPage);
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Retrieve a specific status by ID.
     *
     * @return ProductStatus|Exception
     */
    public function status_show(ProductInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            // Make visible before relationship load
            $status = ProductStatus::findOrFail($id);

            return $status;
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Create a product status.
     */
    public function status_store(ProductInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            $productStatus = new ProductStatus;
            $productStatus->product_status = $inputs->product_status;
            // Normalize incoming type → JSON flags
            $productStatus->type = $this->normalizeTypeFlags($inputs->type);
            $productStatus->del_flag = ProductStatus::STATUS_ACTIVE;
            $productStatus->save();

            DB::commit();
            $this->addRecentActivity('商品ステータスを作成しました', [], null, $productStatus);

            return [
                'product_status_id' => $productStatus->product_status_id,
                'message' => 'Product Status created successfully',
            ];
        } catch (Throwable $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Update an existing product status.
     */
    public function status_update(ProductInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            $productStatus = ProductStatus::findOrFail($id);

            if (! empty($inputs->product_status)) {
                $productStatus->product_status = $inputs->product_status;
            }

            // Only update type when provided; otherwise keep current JSON
            if (! is_null($inputs->type) && $inputs->type !== '') {
                $productStatus->type = $this->normalizeTypeFlags($inputs->type);
            }

            $productStatus->save();

            DB::commit();
            $this->addRecentActivity('商品ステータスを更新しました', [], null, $productStatus);

            return [
                'product_status_id' => $productStatus->product_status_id,
                'message' => 'Product Status updated successfully',
            ];
        } catch (Throwable $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Normalize $type into canonical flags:
     * [
     *   'PUBLIC' => bool,
     *   'ORDERABLE' => bool,
     *   'DOWNLOADABLE' => bool,
     * ]
     *
     * Accepts:
     * - JSON string: '{"PUBLIC":true,"ORDERABLE":false,"DOWNLOADABLE":true}'
     * - Assoc array: ['PUBLIC'=>1,'ORDERABLE'=>'false','DOWNLOADABLE'=>true]
     * - Flat tokens : ['PUBLIC','発注不可','DL可'] or 'PUBLIC'
     * - Wrapped     : ['type' => [...]] (recursively handled)
     */
    private function normalizeTypeFlags($type): array
    {
        // 1) defaults
        $flags = [
            ProductStatusType::PUBLIC->name => true,
            ProductStatusType::ORDERABLE->name => true,
            ProductStatusType::DOWNLOADABLE->name => true,
        ];

        // helper: strict-ish bool cast for typical inputs
        $toBool = static function ($v): bool {
            $b = filter_var($v, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

            return $b !== null ? $b : (bool) $v;
        };

        // helper: assoc?
        $isAssoc = static function (array $arr): bool {
            return array_keys($arr) !== range(0, count($arr) - 1);
        };

        // helper: apply pair ['KEY' => bool] into $flags safely
        $applyPair = static function (&$flags, string $key, $bool) use ($toBool): void {
            if (in_array($key, ['PUBLIC', 'ORDERABLE', 'DOWNLOADABLE'], true)) {
                $flags[$key] = $toBool($bool);
            }
        };

        // 2) null/empty => defaults
        if ($type === null || $type === '') {
            return $flags;
        }

        // 3) unwrap ['type' => ...]
        if (is_array($type) && array_key_exists('type', $type)) {
            $type = $type['type'];
        }

        // 4) JSON string -> array
        if (is_string($type)) {
            $trim = trim($type);
            if ($trim !== '' && $trim[0] === '{') {
                $decoded = json_decode($trim, true);
                if (is_array($decoded)) {
                    $type = $decoded;
                } else {
                    // treat as single token like 'PUBLIC'
                    $type = [$trim];
                }
            } else {
                // single token like '公開' or 'PUBLIC'
                $type = [$trim];
            }
        }

        // 5) If assoc with our keys -> direct flag mode
        if (is_array($type) && $isAssoc($type)) {
            // Accept either direct keys or nested again by mistake
            if (isset($type['type']) && is_array($type['type'])) {
                $type = $type['type'];
            }

            foreach (['PUBLIC', 'ORDERABLE', 'DOWNLOADABLE'] as $k) {
                if (array_key_exists($k, $type)) {
                    $applyPair($flags, $k, $type[$k]);
                }
            }

            return $flags;
        }

        // 6) Otherwise treat as token list (enum names or JP labels)
        if (is_array($type)) {
            foreach ($type as $raw) {
                $s = is_string($raw) ? trim($raw) : (string) $raw;
                if ($s === '') {
                    continue;
                }

                // match enum by NAME (case-insensitive) or VALUE (JP)
                $matched = null;
                foreach (ProductStatusType::cases() as $case) {
                    if (strcasecmp($case->name, $s) === 0 || $case->value === $s) {
                        $matched = $case;
                        break;
                    }
                }
                if (! $matched) {
                    continue;
                }

                // map enum to (key => bool)
                switch ($matched) {
                    case ProductStatusType::PUBLIC:
                        $applyPair($flags, 'PUBLIC', true);
                        break;
                    case ProductStatusType::PRIVATE:
                        $applyPair($flags, 'PUBLIC', false);
                        break;
                    case ProductStatusType::ORDERABLE:
                        $applyPair($flags, 'ORDERABLE', true);
                        break;
                    case ProductStatusType::NOT_ORDERABLE:
                        $applyPair($flags, 'ORDERABLE', false);
                        break;
                    case ProductStatusType::DOWNLOADABLE:
                        $applyPair($flags, 'DOWNLOADABLE', true);
                        break;
                    case ProductStatusType::NOT_DOWNLOADABLE:
                        $applyPair($flags, 'DOWNLOADABLE', false);
                        break;
                }
            }

            return $flags;
        }

        // 7) Fallback
        return $flags;
    }

    /**
     * Soft delete a product status.
     *
     * @return array|Exception
     */
    public function status_destroy(ProductInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $productStatus = ProductStatus::findOrFail($id);
            $productStatus->del_flag = ProductStatus::STATUS_DELETED;
            $productStatus->save();
            // Response data
            $data = [
                'product_status_id' => $productStatus->product_status_id,
                'message' => 'Product Status deleted successfully',
            ];
            DB::commit();
            $this->addRecentActivity('商品ステータスを削除しました', [], null, $productStatus);

            return $data;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    private function normalizeStatusName(?string $raw): string
    {
        $s = (string) ($raw ?? '');
        $s = str_replace("\xE3\x80\x80", ' ', $s); // 全角空白→半角
        $s = preg_replace('/\s+/u', ' ', trim($s)); // 余分空白圧縮

        return $s;
    }

    private function normKey(string $name): string
    {
        return mb_strtolower($name);
    }

    /** Optional: map getter so you can override per model */
    private function getStatusCsvMapping(): array
    {
        return $this->csvMapping ?? [
            'ステータス' => ['db_column' => 'product_status', 'validation' => 'required|string'],
            '種別' => ['db_column' => 'type', 'validation' => 'nullable|json'],
        ];
    }

    /** Expand flags if you need flattened columns elsewhere */
    private function expandTypeFlags($type): array
    {
        if (is_string($type)) {
            $tmp = json_decode($type, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $type = $tmp;
            }
        }

        return is_array($type) ? $type : [];
    }

    /**
     * Bulk import statuses with duplicate check.
     *
     * @param  ProductInput[]  $data
     * @return array|Exception
     */
    public function bulk_import_status(array $rows)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $now = now();
            $mapping = $this->getStatusCsvMapping(); // JP header => ['db_column'=>..,'validation'=>..]
            $headers = array_keys($mapping); // ['ステータス','種別']

            $skipped = [];
            $candidates = []; // ['row'=>n,'name'=>string,'norm'=>string,'typeRaw'=>mixed]
            $seen = []; // norm => firstRow
            $rowNum = 0;

            foreach ($rows as $row) {
                $rowNum++;

                // JPヘッダ/DBカラム両対応の値取得
                $valueByHeader = function (string $jpHeader) use ($row, $mapping) {
                    $col = $mapping[$jpHeader]['db_column'];
                    if (is_array($row)) {
                        return $row[$jpHeader] ?? ($row[$col] ?? null);
                    }

                    return data_get($row, $jpHeader, data_get($row, $col));
                };

                // 検証ペイロード & ルール
                $payload = [];
                $rules = [];
                foreach ($headers as $h) {
                    $col = $mapping[$h]['db_column'];
                    $val = $valueByHeader($h);
                    $payload[$col] = $val;

                    //  type だけは json ではなく string で受ける（独自書式を許容）
                    $rule = $mapping[$h]['validation'] ?? 'nullable';
                    if ($col === 'type') {
                        $rule = 'nullable|string';
                    }
                    $rules[$col] = $rule;
                }

                $validator = Validator::make($payload, $rules);
                if ($validator->fails()) {
                    $skipped[] = [
                        'row' => $rowNum,
                        'product_status' => $payload['product_status'] ?? null,
                        'reason' => 'validation_failed',
                        'message' => $validator->errors()->toJson(JSON_UNESCAPED_UNICODE),
                    ];

                    continue;
                }

                // ステータス名の正規化
                $name = $this->normalizeStatusName((string) ($payload['product_status'] ?? ''));
                if ($name === '') {
                    $skipped[] = [
                        'row' => $rowNum,
                        'product_status' => $payload['product_status'] ?? '',
                        'reason' => 'empty',
                        'message' => '空行または空白のみのためスキップ',
                    ];

                    continue;
                }
                if (mb_strlen($name) > 255) {
                    $skipped[] = [
                        'row' => $rowNum,
                        'product_status' => $name,
                        'reason' => 'too_long',
                        'message' => '255文字を超過のためスキップ',
                    ];

                    continue;
                }

                $norm = $this->normKey($name);
                if (array_key_exists($norm, $seen)) {
                    $skipped[] = [
                        'row' => $rowNum,
                        'product_status' => $name,
                        'reason' => 'duplicate_in_file',
                        'message' => "同一ファイル内で重複（最初に採用: 行 {$seen[$norm]}）",
                    ];

                    continue;
                }
                $seen[$norm] = $rowNum;

                //  ここで独自書式 → 配列化（→ normalizeTypeFlags で最終正規化）
                $typeRaw = $payload['type'] ?? null;
                $typeArr = $this->coerceTypeToArray($typeRaw);
                $flags = null;
                if (! is_null($typeArr)) {
                    $flags = $this->normalizeTypeFlags($typeArr); // ←既存実装に委譲
                }

                $candidates[] = [
                    'row' => $rowNum,
                    'name' => $name,
                    'norm' => $norm,
                    'flags' => $flags, // ← ここで既に正規化済みを持たせる
                ];
            }

            if (empty($candidates)) {
                throw new Exception('インポート可能なデータが見つかりませんでした。');
            }

            // 既存取得（active+deleted）
            $names = array_values(array_unique(array_map(fn ($c) => $c['name'], $candidates)));
            $existing = ProductStatus::query()->whereIn('product_status', $names)->get();

            $existingMap = [];
            foreach ($existing as $ps) {
                $existingMap[$this->normKey($ps->product_status)] = $ps;
            }

            $toInsert = [];
            $changed = 0;

            foreach ($candidates as $c) {
                $ps = $existingMap[$c['norm']] ?? null;
                $flags = $c['flags']; // may be null

                if ($ps) {
                    $touched = false;
                    if ((int) $ps->del_flag !== ProductStatus::STATUS_ACTIVE) {
                        $ps->del_flag = ProductStatus::STATUS_ACTIVE;
                        $touched = true;
                    }
                    if (! is_null($flags)) {
                        $ps->type = $flags;
                        $touched = true;
                    }
                    if ($touched) {
                        $ps->updated_at = $now;
                        $ps->save();
                        $changed++;
                    } else {
                        $skipped[] = [
                            'row' => $c['row'],
                            'product_status' => $c['name'],
                            'reason' => 'already_exists',
                            'message' => 'DBに既に存在するためスキップ',
                        ];
                    }

                    continue;
                }

                $row = [
                    'product_status' => $c['name'],
                    'del_flag' => ProductStatus::STATUS_ACTIVE,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                if (! is_null($flags)) {
                    $row['type'] = $flags;
                }
                $toInsert[] = $row;
            }

            $inserted = 0;
            if (! empty($toInsert)) {
                // insert() は casts を通らないので自前で JSON へ
                foreach ($toInsert as &$r) {
                    if (array_key_exists('type', $r) && is_array($r['type'])) {
                        $r['type'] = json_encode($r['type'], JSON_UNESCAPED_UNICODE);
                    }
                }
                unset($r); // 参照解除
            }
            if (! empty($toInsert)) {
                ProductStatus::insert($toInsert);
                $inserted = count($toInsert);
            }

            // 集計
            $reasonCounts = [];
            foreach ($skipped as $s) {
                $reasonCounts[$s['reason']] = ($reasonCounts[$s['reason']] ?? 0) + 1;
            }

            DB::commit();
            $this->addRecentActivity('商品ステータスをインポートしました');

            return [
                'summary' => [
                    'total' => count($rows),
                    'distinct_in_file' => count($candidates),
                    'inserted' => $inserted,
                    'reactivated_or_updated' => $changed,
                    'skipped' => count($skipped),
                    'skipped_by_reason' => $reasonCounts,
                ],
                'skipped_details' => $skipped,
            ];
        } catch (Throwable $ex) {
            DB::rollBack();
            throw $ex;
        }
    }

    /**
     * CSV「種別」セルを配列フラグへ強制変換するコーサー。
     * 入力: null|string|array  → 出力: array|null
     * 対応:
     * - 空/null → null
     * - JSON文字列 → decode
     * - { _KEY__true, _OTHER__false } の独自書式 → ['KEY'=>true,'OTHER'=>false]
     * - key=value;key2=value2 / key:value / CSV風 a:true,b:false
     * - 単一キーワード (ACTIVE/PAUSED/...) → マップ
     */
    private function coerceTypeToArray($raw)
    {
        // 1) 空/null/配列はそのまま扱い
        if ($raw === null) {
            return null;
        }
        if (is_array($raw)) {
            return $raw;
        }
        if (! is_string($raw)) {
            return null;
        }

        $s = trim($raw);
        if ($s === '') {
            return null;
        }

        // 2) まず JSON を試す
        $decoded = json_decode($s, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }

        // 3) 独自 "{_KEY__true,_OTHER__false}" 形式
        //   - 先頭末尾の波括弧は任意
        //   - 区切りはカンマ
        //   - key は "_KEY_" のように _ で囲まれている場合あり
        //   - 値は true/false/数値/文字列
        if (strpos($s, '__') !== false) {
            $trimmed = trim($s, "{} \t\n\r\0\x0B");
            $parts = array_map('trim', explode(',', $trimmed));
            $out = [];
            foreach ($parts as $p) {
                if ($p === '') {
                    continue;
                }
                // 例: "_PUBLIC__true" / "_ORDERABLE__false"
                if (preg_match('/^_?([A-Za-z0-9]+)_?\s*__\s*(.+)$/', $p, $m)) {
                    $k = $m[1]; // PUBLIC
                    $v = trim($m[2]); // true / false / 1 / "x"
                    // 真偽・数値のざっくり解釈
                    $lv = mb_strtolower($v);
                    if ($lv === 'true' || $lv === 'false') {
                        $v = $lv === 'true';
                    } elseif (is_numeric($v)) {
                        $v = $v + 0;
                    } else {
                        $v = trim($v, "\"' "); // 簡易クォート除去
                    }
                    $out[$k] = $v;
                }
            }
            if (! empty($out)) {
                return $out;
            }
        }

        // 4) key=value;key2=value2 / key:value / a:true,b:false の緩い書式
        if (preg_match('/[=|:]/', $s)) {
            $out = [];
            foreach (preg_split('/[;,]+/', $s) as $pair) {
                $pair = trim($pair);
                if ($pair === '') {
                    continue;
                }

                if (strpos($pair, '=') !== false) {
                    [$k, $v] = array_map('trim', explode('=', $pair, 2));
                } elseif (strpos($pair, ':') !== false) {
                    [$k, $v] = array_map('trim', explode(':', $pair, 2));
                } else {
                    continue;
                }

                $lv = mb_strtolower($v);
                if ($lv === 'true' || $lv === 'false') {
                    $v = $lv === 'true';
                } elseif (is_numeric($v)) {
                    $v = $v + 0;
                } else {
                    $v = trim($v, "\"' ");
                }

                if ($k !== '') {
                    $out[$k] = $v;
                }
            }
            if (! empty($out)) {
                return $out;
            }
        }

        // 5) 単一キーワードをマップ（必要に応じて拡張）
        $kw = mb_strtoupper($s);
        $keywordMap = [
            'ACTIVE' => ['PUBLIC' => true, 'ORDERABLE' => true],
            'OUT_OF_STOCK' => ['PUBLIC' => true, 'ORDERABLE' => false],
            'DISCONTINUED' => ['HIDDEN' => true, 'ORDERABLE' => false],
            'DRAFT' => ['MANAGEMENT_ONLY' => true],
            'PREORDER' => ['PUBLIC' => true, 'ORDERABLE' => true, 'FUTURE_DELIVERY' => true],
            'PAUSED' => ['PUBLIC' => true, 'ORDERABLE' => false, 'TEMPORARILY_UNORDERABLE' => true],
            'RESTRICTED' => ['RESTRICTED' => true, 'PUBLIC' => true],
        ];
        if (isset($keywordMap[$kw])) {
            return $keywordMap[$kw];
        }

        // 6) どれにも当てはまらない → null（未指定扱い）
        return null;
    }

    /**
     * Export categories with parent/child names as CSV.
     */
    public function exportCsvStatus(ProductInput $inputs): StreamedResponse
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $mapping = $this->getStatusCsvMapping(); // Japanese headers
        $csvHeaders = array_keys($mapping); // ['ステータス','種別']

        $query = ProductStatus::active();
        if (! $inputs->export_all) {
            $query->where('del_flag', ProductStatus::STATUS_ACTIVE);
        }
        $statuses = $query->orderBy('product_status_id')->get();

        $fileName = FilenameMap::ProductStatus->label();
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename*=UTF-8''".rawurlencode($fileName),
            'Access-Control-Expose-Headers' => 'Content-Disposition',
        ];

        $this->addRecentActivity('商品ステータスを書き出しました');

        return Response::stream(
            function () use ($statuses, $mapping, $csvHeaders) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF"); // Excel-friendly BOM
                fputcsv($out, $csvHeaders); // exact JP headers

                foreach ($statuses as $status) {
                    $row = [];
                    foreach ($csvHeaders as $jpHeader) {
                        $col = $mapping[$jpHeader]['db_column']; // 'product_status' | 'type'
                        $val = data_get($status, $col, '');

                        // Serialize 'type' JSON
                        if ($col === 'type') {
                            $val = is_array($val) ? json_encode($val, JSON_UNESCAPED_UNICODE) : (string) $val;
                        }
                        $row[] = $val ?? '';
                    }
                    fputcsv($out, $row);
                }
                fclose($out);
            },
            200,
            $headers,
        );
    }

    /**
     * Process and save a single product image
     *
     * @param  UploadedFile  $file
     * @param  Product  $product
     * @param  string  $tenantName
     * @return void
     */
    protected function processProductImage($file, $product, $tenantName, $product_code, $key = 1)
    {
        try {
            // Generate a unique filename with extension
            $originalName = $file->getClientOriginalName();
            $extension = $file->getClientOriginalExtension();
            $filename = $product->product_id.'_'.now()->format('YmdHis').'_'.Str::random(6);
            $paths = $this->upload($file, 'files/products/imgs/'.$product_code, $filename);

            // Check if upload was successful
            if (! ($paths['success'] ?? false)) {
                throw new Exception($paths['error'] ?? 'File upload failed');
            }

            // log_message($paths);
            // Store the file
            $path = $paths['path'];
            // $dl_file = $paths['dl_file'];
            // $thumb = $this->createThumbnail($path, 'files/products/imgs/thumbs/thumb.jpg');
            // Get file size
            $fileSize = $file->getSize();

            // Get image dimensions
            $imageDimensions = '0x0'; // Default value
            if (isset($paths['image_dimensions'])) {
                $imageDimensions = $paths['image_dimensions'];
            }
            $imageInfo = getimagesize($file->getPathname());
            if ($imageInfo) {
                $width = $imageInfo[0];
                $height = $imageInfo[1];
                $imageDimensions = $width.'x'.$height;
            }

            // Create image record
            $image = Image::create([
                'image_filename' => $originalName,
                'image_filesize' => $fileSize,
                'image_fileext' => $extension,
                'image_size' => $imageDimensions,
                'dl_file' => '',
                'main_img' => $path,

                'del_flag' => Image::STATUS_ACTIVE,
            ]);
            // サムネイル作成
            $image->generateThumbnail();

            // Link the image to the product
            ProductImage::create([
                'product_product_id' => $product->product_id,
                'image_image_id' => $image->image_id,
                'display_order' => $key,
                'del_flag' => ProductImage::STATUS_ACTIVE,
            ]);
        } catch (Exception $e) {
            throw $e;
        }
    }

    /**
     * Update the display order of a specific product image.
     *
     * This method updates the `display_order` value of a `ProductImage` based on
     * the provided request data. It performs the update within a database transaction
     * to ensure consistency. If the update fails, the transaction is rolled back.
     *
     * @throws Exception If an error occurs during the update operation.
     */
    public function changeImageOrder(ProductInput $inputs, string $tenant_name, string $product_image_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $display_order = $inputs->display_order_no;
            $image = ProductImage::findOrFail($product_image_id);
            $image->display_order = $display_order;
            $image->save();
            DB::commit();
            // Response data
            $data = [
                'product_status_id' => $image->product_image_id,
                'message' => 'Product Image Order Changed Successfully',
            ];

            return $data;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Delete all existing images associated with a product.
     *
     * @param  Product  $product
     * @return void
     */
    protected function deleteExistingProductImages($product)
    {
        try {
            // Get existing product image relationships
            $existingProductImages = ProductImage::where('product_product_id', $product->product_id)
                ->where('del_flag', ProductImage::STATUS_ACTIVE)
                ->get();

            if ($existingProductImages->isEmpty()) {
                return; // No images to delete
            }

            // Get image IDs to check if we need to delete actual images
            $imageIds = $existingProductImages->pluck('image_image_id')->toArray();

            // Soft delete all existing product image relationships
            ProductImage::where('product_product_id', $product->product_id)
              // ->delete();
              // Soft-Delete
                ->update(['del_flag' => ProductImage::STATUS_DELETED]);

            // Check if any images are no longer used by other products
            foreach ($imageIds as $imageId) {
                $usageCount = ProductImage::where('image_image_id', $imageId)
                    ->where('del_flag', ProductImage::STATUS_ACTIVE)
                    ->count();

                // If image is not used elsewhere, soft delete it and remove the file
                if ($usageCount === 0) {
                    $image = Image::find($imageId);
                    if ($image && $image->dl_file) {
                        // Delete the physical file (or DB record)
                        if ($this->uploadExists($image->dl_file)) {
                            $this->uploadDelete($image->dl_file);
                        }

                        // Soft delete the image record
                        $image->update(['del_flag' => Image::STATUS_DELETED]);
                    }
                    if ($image && $image->main_img) {
                        // Delete the physical file (or DB record)
                        if ($this->uploadExists($image->main_img)) {
                            $this->uploadDelete($image->main_img);
                        }

                        // Soft delete the image record
                        $image->update(['del_flag' => Image::STATUS_DELETED]);
                    }
                }
            }
        } catch (Exception $e) {
            throw $e; // Re-throw the exception to be handled by the caller
        }
    }

    /**
     * CSV/Excel 取込: 出荷日数（1以上）とレンタル商品のリードタイム（空でない）のいずれかが必須。
     *
     * @throws Exception
     */
    private function validateProductShippingOrRentalLeadTimeImport(array $import): void
    {
        $sdRaw = $import['shipping_days'] ?? null;
        if ($sdRaw === '' || $sdRaw === null) {
            $sd = null;
        } else {
            $sd = (int) $sdRaw;
        }
        $rental = $import['rental_lead_time'] ?? null;
        if (is_string($rental)) {
            $rental = trim($rental);
        } elseif ($rental !== null && $rental !== '') {
            $rental = trim((string) $rental);
        } else {
            $rental = '';
        }
        // Import files may use 0 as "no rental lead-time rule selected".
        if ($rental === '0') {
            $rental = '';
        }

        $hasShip = $sd !== null && $sd >= 1;
        $hasRental = $rental !== '';

        if (! $hasShip && ! $hasRental) {
            throw new Exception(
                ($import['product_name'] ?? '(no name)')
                .' は「出荷日数」と「レンタル商品のリードタイム」のいずれかが必須です。',
            );
        }

        if (! $hasRental) {
            return;
        }

        $settings = TenantContext::get(TenantContextKey::RENTAL_SETTINGS->value);
        $rules = is_array($settings) ? ($settings['lead_time_rules'] ?? []) : [];
        if (! is_array($rules) || $rules === []) {
            return;
        }
        $validNames = array_values(array_filter(
            array_column($rules, 'name'),
            static fn ($n) => $n !== null && $n !== '',
        ));
        if ($validNames === []) {
            return;
        }
        if (! in_array($rental, $validNames, true)) {
            throw new Exception(
                ($import['product_name'] ?? '(no name)')
                .' のレンタル商品のリードタイム「'.$rental.'」はテナント設定のルールに存在しません。',
            );
        }
    }

    /**
     * Import multiple products along with related data like categories, store groups, and images.
     *
     * @return int Number of successfully imported products
     *
     * @throws Exception
     */
    public function importProduct(array $data, string $unzipped_path, $tenant_name, bool $update_images = true)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (empty($data)) {
            // log_message(__('lang.not_found', ['type' => __('lang.product')]));
            // log_message($data);
            throw new Exception(__('lang.not_found', ['type' => __('lang.product')]));
        }

        ini_set('max_execution_time', 1600);
        ini_set('max_input_time', 1600);
        set_time_limit(0);
        ignore_user_abort(true);

        log_message('Unzipped: '.$unzipped_path);
        $found_image = $this->searchFoldersWithImages($unzipped_path);
        log_message('Found Image: ', $found_image);
        $founded_folders = $found_image['success'] ? $found_image['folders'] : [];

        $found_pdf = $this->searchFoldersWithImages($unzipped_path, ['pdf']);
        $founded_pdf_folders = $found_pdf['success'] ? $found_pdf['folders'] : [];
        // Preload records
        $existingDepts = Dept::pluck('dept_id', 'dept_name');
        $existingPapers = Paper::pluck('paper_id', 'paper_name');
        $existingCategories = Category::pluck('category_id', 'category_name');
        $existingGroups = StoreGroup::pluck('store_group_id', 'group_name');
        $existingSuppliers = Supplier::pluck('supplier_id', 'supplier_name');

        try {
            $import_count = 0;
            $user = current_user();
            $user_id = $user->id ?? null;
            $new_suppliers = [];
            collect($data)
                ->chunk(100)
                ->each(function ($chunk) use (
                    &$import_count,
                    $founded_folders,
                    $existingDepts,
                    $existingPapers,
                    $existingCategories,
                    $existingGroups,
                    &$existingSuppliers,
                    $user_id,
                    &$new_suppliers,
                    $tenant_name,
                    $founded_pdf_folders,
                    $update_images,
                ) {
                    // //log_message($chunk);
                    $this->processProductChunk(
                        $chunk,

                        $founded_folders,
                        $existingDepts,
                        $existingPapers,
                        $existingCategories,
                        $existingGroups,
                        $user_id,
                        $existingSuppliers,
                        $new_suppliers,
                        $import_count,
                        $tenant_name,
                        $founded_pdf_folders,
                        $update_images,
                    );
                    // dd($data);
                    // log_message($data);
                });

            // BroadcastNotification::dispatch(
            //   $tenant_name,
            //   1,
            //   [
            //     'type' => NotiType::SUCCESS->toString(),
            //     'title' => '商品登録',
            //     'content' => '成功しました。',
            //     'url' => '',
            //   ],
            //   false,
            // );
            return true;
        } catch (Exception $ex) {
            DB::rollBack();
            // log_message($ex->getMessage());
            throw $ex;
        }
    }

    // --- JP/Unicode helpers -------------------------------------------------------
    private function uNorm(?string $s, int $form = \Normalizer::FORM_C): string
    {
        if ($s === null) {
            return '';
        }
        if (class_exists(\Normalizer::class)) {
            $n = \Normalizer::normalize($s, $form);
            if ($n !== false) {
                return $n;
            }
        }

        return $s;
    }

    private function canon(string $s): string
    {
        // Ensure UTF-8-ish and scrub oddities
        // (lightweight: no re-encoding guesswork here; we only normalize)
        if (class_exists(\Normalizer::class)) {
            $n = \Normalizer::normalize($s, \Normalizer::FORM_KC); // NFKC (compat fold)
            if ($n !== false) {
                $s = $n;
            }
        }
        // half/width, voiced marks etc.
        // $s = mb_convert_kana($s, 'asKV', 'UTF-8');
        $s = mb_convert_kana($s, 'sKV', 'UTF-8');
        // remove zero-width & BOM
        $s = preg_replace('/[\x{200B}-\x{200D}\x{2060}\x{FEFF}]/u', '', $s);
        // weird spaces → normal space
        $s = preg_replace('/[\x{00A0}\x{1680}\x{180E}\x{2000}-\x{200A}\x{202F}\x{205F}\x{3000}]/u', ' ', $s);
        // collapse spaces
        $s = preg_replace('/\s+/u', ' ', $s);

        // unify separators
        $s = str_replace(['\\', '＼', '／', '⁄'], '/', $s);

        return mb_strtolower(trim($s), 'UTF-8');
    }

    private function canonBasename(string $path): string
    {
        return $this->canon(pathinfo($path, PATHINFO_BASENAME));
    }

    private function normalizePath(string $base, string $rel): string
    {
        $rel = $this->canon($rel); // normalize rel first
        $rel = str_replace(' ', '', $rel); // filenames rarely want spaces; drop if coming from zip metadata
        $rel = str_replace('//', '/', $rel);

        return rtrim($base, '/').'/'.ltrim($rel, '/');
    }

    // Instead of calling canon() here, keep bytes as-is
    private function normalizePathJoin(string $base, string $rel): string
    {
        $rel = str_replace(['\\', '／'], '/', $rel); // unify separators only
        $rel = preg_replace('#/+#', '/', $rel);

        return rtrim($base, '/').'/'.ltrim($rel, '/');
    }

    private function resolveImagePath(
        array $founded_folders,
        string $image_path,
        string $disk,
        array $extensions = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp', 'jfif', 'heic', 'heif'],
    ): ?string {
        $fs = Storage::disk($disk);

        // ---------- helpers ----------
        $exts = array_map(fn ($e) => mb_strtolower($e, 'UTF-8'), $extensions);
        $extOk = static function (string $path) use ($exts): bool {
            $ext = mb_strtolower(pathinfo($path, PATHINFO_EXTENSION) ?? '', 'UTF-8');

            return $ext !== '' && in_array($ext, $exts, true);
        };

        $ensureUtf8 = static function (string $s): string {
            if ($s === '') {
                return '';
            }
            $bad = ! mb_check_encoding($s, 'UTF-8') || preg_match('/\x{FFFD}/u', $s);
            if ($bad) {
                foreach (['SJIS-win', 'CP932', 'EUC-JP', 'ISO-2022-JP'] as $src) {
                    $try = @mb_convert_encoding($s, 'UTF-8', $src);
                    if ($try !== false && mb_check_encoding($try, 'UTF-8')) {
                        $s = $try;
                        break;
                    }
                }
                $s = @iconv('UTF-8', 'UTF-8//IGNORE', $s) ?: $s;
            }

            return $s;
        };

        $canonSoft = function (string $s): string {
            // NOTE: do *not* add/remove characters beyond slash normalization & spacing
            if (class_exists(\Normalizer::class)) {
                $n = \Normalizer::normalize($s, \Normalizer::FORM_KC);
                if ($n !== false) {
                    $s = $n;
                }
            }
            $s = mb_convert_kana($s, 'asKV', 'UTF-8');
            // strip zero-width & odd spaces; collapse spaces
            $s = preg_replace('/[\x{200B}-\x{200D}\x{2060}\x{FEFF}]/u', '', $s);
            $s = preg_replace('/[\x{00A0}\x{1680}\x{180E}\x{2000}-\x{200A}\x{202F}\x{205F}\x{3000}]/u', ' ', $s);
            $s = preg_replace('/\s+/u', ' ', $s);
            // unify slash variants only
            $s = str_replace(['\\', '＼', '／', '⁄'], '/', $s);

            return mb_strtolower(trim($s), 'UTF-8');
        };

        $slashless = static function (string $s): string {
            return str_replace('/', '', $s);
        };

        $mkVariants = function (string $name) use ($ensureUtf8, $canonSoft, $slashless): array {
            $vars = [];

            $raw = (string) $name;
            $vars[] = $raw;
            $vars[] = mb_strtolower($raw, 'UTF-8');

            // UTF-8 repaired
            $u8 = $ensureUtf8($raw);
            $vars[] = $u8;
            $vars[] = mb_strtolower($u8, 'UTF-8');

            // canonical (soft) + slashless + space-collapsed
            $can = $canonSoft($u8);
            $vars[] = $can;
            $vars[] = $slashless($can);

            // Also compare with *raw slashless* (handles "¼ → 1/4" case)
            $vars[] = $slashless($raw);
            $vars[] = $slashless(mb_strtolower($raw, 'UTF-8'));

            // Unique, non-empty
            $vars = array_values(array_unique(array_filter($vars, fn ($v) => $v !== '')));

            return $vars;
        };

        $targetBase = pathinfo($image_path, PATHINFO_BASENAME) ?: $image_path;
        $targetVars = $mkVariants($targetBase);
        $targetNoExt = pathinfo($targetBase, PATHINFO_FILENAME) ?: $targetBase;
        $targetNoExtVars = $mkVariants($targetNoExt);

        // folders to scan
        $folders = [];
        foreach ($founded_folders as $ff) {
            $p = is_array($ff) ? $ff['path'] ?? '' : (is_string($ff) ? $ff : '');
            if ($p !== '') {
                $folders[] = $p;
            }
        }
        if (! empty($folders)) {
            $parent = dirname($folders[0]);
            if ($parent && $parent !== '.' && $parent !== '/') {
                $folders[] = $parent;
            }
        }
        $folders = array_values(array_unique($folders));

        $bestNear = null; // ['path'=>..., 'dist'=>N]

        foreach ($folders as $dir) {
            foreach ($fs->allFiles($dir) as $p) {
                if (! $extOk($p)) {
                    continue;
                }

                $base = pathinfo($p, PATHINFO_BASENAME) ?? '';
                if ($base === '') {
                    continue;
                }

                $baseVars = $mkVariants($base);
                $baseNoExt = pathinfo($base, PATHINFO_FILENAME) ?: $base;
                $baseNoExtVars = $mkVariants($baseNoExt);

                // --- Pass 0: exact raw/variant equality on full basename ---
                $hit = false;
                foreach ($baseVars as $bv) {
                    if (in_array($bv, $targetVars, true)) {
                        $hit = true;
                        break;
                    }
                }
                if ($hit) {
                    return $p;
                }

                // --- Pass 1: basename-without-ext "starts-with" (to allow suffixes like "_b", spaces, etc.) ---
                $starts = false;
                foreach ($baseNoExtVars as $bv) {
                    foreach ($targetNoExtVars as $tv) {
                        if (Str::startsWith($bv, $tv)) {
                            $starts = true;
                            break 2;
                        }
                    }
                }
                if ($starts) {
                    return $p;
                }

                // --- Pass 2: near-match on slashless canons (ignore ext) ---
                $bCanon = $slashless($this->canon($base)); // reuse your class canon() here for distance only
                $tCanon = $slashless($this->canon($targetBase));
                // Clamp lengths to avoid huge dists; skip if ridiculously different
                if ($bCanon !== '' && $tCanon !== '' && abs(mb_strlen($bCanon) - mb_strlen($tCanon)) <= 5) {
                    $d = levenshtein($bCanon, $tCanon);
                    if ($d <= 2) {
                        return $p;
                    } // close enough, take it
                    if ($d <= 4) {
                        if ($bestNear === null || $d < $bestNear['dist']) {
                            $bestNear = ['path' => $p, 'dist' => $d];
                        }
                    }
                }
            }
        }

        if ($bestNear) {
            log_message(' Near match chosen (levenshtein): '.json_encode($bestNear));

            return $bestNear['path'];
        }

        return null;
    }

    private function debugPeekFiles(array $founded_folders, string $disk, string $targetBase): void
    {
        $fs = Storage::disk($disk);
        $seen = 0;

        $hex = static function (string $s): string {
            $h = bin2hex($s);

            return trim(chunk_split($h, 2, ' '));
        };

        $folders = [];
        foreach ($founded_folders as $ff) {
            $p = is_array($ff) ? $ff['path'] ?? '' : (is_string($ff) ? $ff : '');
            if ($p !== '') {
                $folders[] = $p;
            }
        }
        $folders = array_values(array_unique($folders));

        log_message(' resolve target (raw): '.$targetBase);
        log_message(' resolve target (canon): '.$this->canon($targetBase));
        log_message(' resolve target (hex): '.$hex($targetBase));

        foreach ($folders as $dir) {
            $files = $fs->allFiles($dir);
            $sample = array_slice($files, 0, 30);
            $dump = [];
            foreach ($sample as $p) {
                $b = pathinfo($p, PATHINFO_BASENAME);
                $dump[] = [
                    'path' => $p,
                    'base' => $b,
                    'canon' => $this->canon($b),
                    'hex' => $hex($b),
                ];
            }
            log_message(" Peek {$dir}: ".json_encode($dump, JSON_UNESCAPED_UNICODE));
            $seen += count($sample);
            if ($seen >= 60) {
                break;
            } // cap log size
        }
    }

    private function joinRealPath(string $base, string $rel): string
    {
        $rel = str_replace(['\\', '／'], '/', $rel);
        $rel = preg_replace('#/+#', '#/#', $rel);

        return rtrim($base, '/').'/'.ltrim($rel, '/');
    }

    private function materializeFolder(string $logical, string $disk): ?string
    {
        $fs = Storage::disk($disk);
        if ($fs->directoryExists($logical)) {
            return $logical;
        }

        $parent = dirname($logical);
        $want = $this->canon(basename($logical)); // compare-only canonicalizer

        foreach ($fs->directories($parent) as $child) {
            if ($this->canon(basename($child)) === $want) {
                return $child;
            }
        }

        return null;
    }

    private function processProductChunk(
        $chunk,
        $founded_folders,
        $existingDepts,
        $existingPapers,
        $existingCategories,
        $existingGroups,
        $user_id,
        &$existingSuppliers,
        &$new_suppliers,
        &$import_count,
        $tenant_name,
        $founded_folders_pdf,
        bool $update_images = true,
    ) {
        // track products touched in this chunk (for per-product cache bumps)
        $affectedProductIds = [];

        static $msCounter = 0;
        static $baseTs = null;
        if ($baseTs === null) {
            $now = Carbon::now();
            $baseTs = $now->copy()->setMicroseconds(intdiv($now->microsecond, 1000) * 1000);
        }
        $nextTs = function () use (&$msCounter, $baseTs) {
            return (clone $baseTs)->addMilliseconds($msCounter++);
        };
        // --- JP-safe helpers + robust map building (supports arrays *and* Collections) ---

        // 1) Force to valid UTF-8 (attempt JP encodings if needed)
        $ensureUtf8 = function (?string $s): string {
            $s = (string) ($s ?? '');
            if ($s === '') {
                return '';
            }
            $bad = ! mb_check_encoding($s, 'UTF-8') || preg_match('/\x{FFFD}/u', $s);
            if ($bad) {
                $encs = ['UTF-8', 'SJIS-win', 'CP932', 'EUC-JP', 'ISO-2022-JP'];
                $det = @mb_detect_encoding($s, $encs, true);
                if ($det && $det !== 'UTF-8') {
                    $s = @mb_convert_encoding($s, 'UTF-8', $det);
                } else {
                    foreach (['SJIS-win', 'CP932', 'EUC-JP', 'ISO-2022-JP'] as $src) {
                        $try = @mb_convert_encoding($s, 'UTF-8', $src);
                        if ($try !== false && mb_check_encoding($try, 'UTF-8')) {
                            $s = $try;
                            break;
                        }
                    }
                }
            }
            // drop any remaining invalid sequences
            $s = @iconv('UTF-8', 'UTF-8//IGNORE', $s) ?: $s;

            return $s;
        };

        // 2) Remove zero-widths, funky spaces, and control chars Flysystem rejects
        $scrubFunkyWhitespace = function (string $s): string {
            // zero-widths & BOM
            $s = preg_replace('/[\x{200B}-\x{200D}\x{2060}\x{FEFF}]/u', '', $s);
            // rare spaces → normal space
            $s = preg_replace('/[\x{00A0}\x{1680}\x{180E}\x{2000}-\x{200A}\x{202F}\x{205F}\x{3000}]/u', ' ', $s);
            // remove C0/C1 controls except \t \n \r
            $s = preg_replace('/[\x{0000}-\x{0008}\x{000B}\x{000C}\x{000E}-\x{001F}\x{007F}\x{0080}-\x{009F}]/u', '', $s);
            // collapse horizontal spaces
            $s = preg_replace('/[ \t]+/u', ' ', $s);

            return $s;
        };

        // 3) JP-safe trim
        $jaTrim = function (?string $s) use ($ensureUtf8): string {
            $s = $ensureUtf8($s ?? '');

            return preg_replace('/^[\h\p{Zs}　]+|[\h\p{Zs}　]+$/u', '', $s);
        };

        // 4) Main string normalizer (encoding repair → Unicode NFKC → kana fold → scrub → slash unify)
        $normalizeJP = function (?string $s) use ($ensureUtf8, $scrubFunkyWhitespace, $jaTrim): string {
            $s = $ensureUtf8($s ?? '');
            if (class_exists(\Normalizer::class)) {
                $n = \Normalizer::normalize($s, \Normalizer::FORM_KC);
                if ($n !== false) {
                    $s = $n;
                }
            }
            $s = mb_convert_kana($s, 'asKV', 'UTF-8');
            $s = $scrubFunkyWhitespace($s);
            // unify slash variants
            $s = str_replace(['\\/', '＼', '\\', '／', '⁄'], '/', $s);

            return $jaTrim($s);
        };

        $normalizeNameKey = function (?string $s, bool $stripSlashes = true) use ($normalizeJP): string {
            $s = $normalizeJP($s ?? '');
            // collapse whitespace
            $s = preg_replace('/[\h\p{Zs}]+/u', ' ', $s);
            if ($stripSlashes) {
                $s = str_replace('/', '', $s);
            }

            return $s;
        };

        $normalizePath = function (string $base, string $rel) use ($normalizeJP): string {
            $rel = $normalizeJP($rel);
            // collapse multiple slashes
            $rel = preg_replace('#/+#', '/', $rel);

            return rtrim($base, '/').'/'.ltrim($rel, '/');
        };

        /**
         * Coerce array|\Illuminate\Support\Collection into a key=>value map "name => id".
         * Handles: associative maps, arrays of arrays/objects, eloquent collections.
         */
        // --- smarter coercion: array|\Illuminate\Support\Collection -> name=>id ---
        $toKeyValMap = function ($src, array $nameKeys, array $idKeys): array {
            if ($src instanceof Collection) {
                $src = $src->all();
            }

            $isAssoc = static function (array $a): bool {
                foreach (array_keys($a) as $k) {
                    if (! is_int($k)) {
                        return true;
                    }
                }

                return false;
            };

            // Helper: does string look like an ID (numeric or UUID-like)?
            $looksLikeId = static function ($s): bool {
                if (is_int($s)) {
                    return true;
                }
                if (is_string($s)) {
                    if (ctype_digit($s)) {
                        return true;
                    }
                    // UUID-ish (8-4-4-4-12 hex)
                    if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $s)) {
                        return true;
                    }
                }

                return false;
            };

            // Case A: associative scalar map — decide orientation
            if (is_array($src) && $isAssoc($src)) {
                $sample = array_slice($src, 0, 10, true);
                $idKeyCount = 0;
                $textValCount = 0;
                foreach ($sample as $k => $v) {
                    if ($looksLikeId($k)) {
                        $idKeyCount++;
                    }
                    if (is_string($v)) {
                        // treat as "texty" if it has non-ascii or whitespace
                        if (preg_match('/[^\x20-\x7E]/u', $v) || preg_match('/\s/u', $v)) {
                            $textValCount++;
                        }
                    }
                }
                // If keys look like IDs and values like names => flip to name=>id
                if ($idKeyCount >= max(1, ceil(count($sample) / 3)) && $textValCount >= 1) {
                    $out = [];
                    foreach ($src as $k => $v) {
                        $out[(string) $v] = $k;
                    }

                    return $out;
                }

                // Otherwise assume it's already name=>id
                return $src;
            }

            // Case B: array of rows (arrays/objects/models)
            $out = [];
            foreach ((array) $src as $row) {
                $get = function ($obj, array $keys) {
                    foreach ($keys as $k) {
                        if (is_array($obj) && array_key_exists($k, $obj)) {
                            return $obj[$k];
                        }
                        if (is_object($obj) && isset($obj->{$k})) {
                            return $obj->{$k};
                        }
                    }

                    return null;
                };
                $name = $get($row, $nameKeys);
                $id = $get($row, $idKeys);
                if ($name !== null && $id !== null) {
                    $out[(string) $name] = $id;
                }
            }

            return $out;
        };

        /** Normalize map keys (JP-safe) after coercion to name=>id */
        $buildNormMap = function ($map, bool $stripSlashes = true) use ($normalizeNameKey): array {
            if ($map instanceof Collection) {
                $map = $map->all();
            }
            $out = [];
            foreach ((array) $map as $name => $id) {
                $out[$normalizeNameKey((string) $name, $stripSlashes)] = $id;
            }

            return $out;
        };

        /** Slim common JP/EN company suffixes for fallback matching */
        $slimCompany = function (string $s): string {
            $re = [
                '株式会社',
                '（株）',
                '(株)',
                '㈱',
                '有限会社',
                '合名会社',
                '合資会社',
                '合同会社',
                ' Co.,? ?Ltd\.?',
                ' Company Limited',
                ' Inc\.?',
                ' LLC',
                ' LLP',
            ];
            $s = preg_replace('/('.implode('|', $re).')/u', '', $s);
            // collapse spaces after removal
            $s = preg_replace('/[\h\p{Zs}]+/u', ' ', $s);

            return trim($s);
        };

        /** Normalize a list of strings (e.g., store_group, dept, category_name). */
        $normalizeList = function ($v, bool $stripSlashes = true) use ($normalizeNameKey) {
            if (! is_array($v)) {
                return [];
            }
            $out = [];
            foreach ($v as $x) {
                $x = is_string($x) ? $normalizeNameKey($x, $stripSlashes) : $x;
                if ($x !== '' && $x !== null) {
                    $out[] = $x;
                }
            }

            return $out;
        };

        $resolveFilePath = function (string $baseDir, string $relPath, string $disk, ?array $allowExt = null) use (
            $normalizePath,
        ) {
            $fs = Storage::disk($disk);
            $full = $normalizePath($baseDir, $relPath);
            if ($fs->exists($full) && ! $fs->directoryExists($full)) {
                return $full;
            }

            $basename = basename($relPath);
            if ($basename === '' || $basename === '.' || $basename === '..') {
                return null;
            }

            $norm = static function (string $s) {
                // ensure UTF-8 and normalize like above (local closure copy)
                $ensure = function (string $x): string {
                    if (! mb_check_encoding($x, 'UTF-8') || preg_match('/\x{FFFD}/u', $x)) {
                        foreach (['SJIS-win', 'CP932', 'EUC-JP', 'ISO-2022-JP'] as $src) {
                            $try = @mb_convert_encoding($x, 'UTF-8', $src);
                            if ($try !== false && mb_check_encoding($try, 'UTF-8')) {
                                $x = $try;
                                break;
                            }
                        }
                        $x = @iconv('UTF-8', 'UTF-8//IGNORE', $x) ?: $x;
                    }

                    return $x;
                };
                $s = $ensure($s);
                if (class_exists(\Normalizer::class)) {
                    $n = \Normalizer::normalize($s, \Normalizer::FORM_KC);
                    if ($n !== false) {
                        $s = $n;
                    }
                }
                $s = mb_convert_kana($s, 'asKV', 'UTF-8');
                // strip zero-width & funky spaces; remove controls
                $s = preg_replace('/[\x{200B}-\x{200D}\x{2060}\x{FEFF}]/u', '', $s);
                $s = preg_replace('/[\x{00A0}\x{1680}\x{180E}\x{2000}-\x{200A}\x{202F}\x{205F}\x{3000}]/u', ' ', $s);
                $s = preg_replace('/[\x{0000}-\x{0008}\x{000B}\x{000C}\x{000E}-\x{001F}\x{007F}\x{0080}-\x{009F}]/u', '', $s);
                // unify slashes and lowercase for matching
                $s = str_replace(['\\', '／', '⁄'], '/', $s);

                return mb_strtolower($s, 'UTF-8');
            };

            $targetName = $norm($basename);

            $extOk = function (string $path) use ($allowExt): bool {
                if (! $allowExt) {
                    return true;
                }
                $ext = mb_strtolower(pathinfo($path, PATHINFO_EXTENSION), 'UTF-8');

                return in_array($ext, $allowExt, true);
            };

            foreach ($fs->listContents($baseDir, true) as $it) {
                if (($it['type'] ?? null) !== 'file') {
                    continue;
                }
                $p = $it['path'] ?? '';
                if ($p === '' || ! $extOk($p)) {
                    continue;
                }
                if ($norm(basename($p)) === $targetName) {
                    return $p;
                }
            }

            return null;
        };

        $resolveWithinFounded = function (
            array $foundedFolders,
            string $relPath,
            string $disk,
            ?array $allowExt = null,
        ) use ($resolveFilePath) {
            foreach ($foundedFolders as $ff) {
                $dir = $ff['path'] ?? '';
                if (! $dir) {
                    continue;
                }
                $hit = $resolveFilePath($dir, $relPath, $disk, $allowExt);
                if ($hit) {
                    return $hit;
                }
            }
            if (! empty($foundedFolders[0]['path'])) {
                $root = dirname($foundedFolders[0]['path']);

                return $resolveFilePath($root, $relPath, $disk, $allowExt);
            }

            return null;
        };

        // Coerce THEN normalize (with sensible field candidates per master)
        $groupsRaw = $toKeyValMap(
            $existingGroups,
            ['store_group_name', 'group_name', 'name'],
            ['store_group_id', 'id', 'value'],
        );
        $deptsRaw = $toKeyValMap($existingDepts, ['dept_name', 'name', 'dept'], ['dept_id', 'id']);
        $papersRaw = $toKeyValMap($existingPapers, ['paper_name', 'name'], ['paper_id', 'id']);
        $catsRaw = $toKeyValMap($existingCategories, ['category_name', 'name', 'label'], ['category_id', 'id']);
        $suppliersRaw = $toKeyValMap($existingSuppliers, ['supplier_name', 'name', 'key'], ['supplier_id', 'id', 'value']);

        $groupsMapNorm = $buildNormMap($groupsRaw, true);
        $deptsMapNorm = $buildNormMap($deptsRaw, true);
        $papersMapNorm = $buildNormMap($papersRaw, true);
        $catsMapNorm = $buildNormMap($catsRaw, true);
        $suppliersMapNorm = $buildNormMap($suppliersRaw, true);
        $supplierStoreGroupsMapNorm = $buildNormMap(SupplierStoreGroup::active()->pluck('supplier_store_group_id', 'group_name'), true);
        // Optional: a secondary supplier map with company suffixes removed
        $suppliersSlimMapNorm = [];
        foreach ($suppliersMapNorm as $k => $v) {
            $suppliersSlimMapNorm[$slimCompany($k)] = $v;
        }

        DB::beginTransaction();
        try {
            foreach ($chunk as $item) {
                if (! $item instanceof ProductInput) {
                    continue;
                }
                $ts = $nextTs();

                $import = $this->convertToNestedArray($item->toArray());
                $attributes = $this->normalizeBracketedKeys($import['attributes'] ?? []);

                // Normalize essential scalar fields (names/CDs can have JP chars)
                $import['product_cd'] = $normalizeNameKey($import['product_cd'] ?? '', false); // keep slash? usually no; but CD might include separators in some orgs
                $import['product_name'] = $normalizeNameKey($import['product_name'] ?? '', true);
                $import['material'] = $normalizeNameKey($import['material'] ?? '', true);
                $import['description'] = $normalizeNameKey($import['description'] ?? '', false);
                $rawSize = $import['import_size'] ?? ($import['size'] ?? '');
                if (is_array($rawSize)) {
                    $rawSize = implode(',', array_filter($rawSize, fn ($v) => ! is_null($v) && $v !== ''));
                }
                $import['import_size'] = $normalizeNameKey($rawSize, false);
                $import['inventory'] = $import['inventory'] ?? 0;
                $import['lots'] = $import['lots'] ?? 0;

                $this->validateProductShippingOrRentalLeadTimeImport($import);

                $import['shipping_days'] = $import['shipping_days'] ?? 0;
                $import['chirashi_id'] = $import['chirashi_id'] ?? 0;
                $import['safety_inventory'] = $import['safety_inventory'] ?? 0;
                $import['product_status'] = $normalizeNameKey($import['product_status'] ?? '有効', true);
                $import['note'] = $normalizeNameKey($import['note'] ?? '', false);

                // Normalize attribute arrays
                $images = $normalizeList($attributes['image'] ?? [], false); // keep path slashes later
                $store_group = $normalizeList($attributes['store_group'] ?? [], true);
                $category_name = $normalizeList($attributes['category_name'] ?? [], true);
                $deptList = $normalizeList($attributes['dept'] ?? [], true);
                $paper_names = $normalizeList($attributes['paper_name'] ?? [], true);
                $import_size_list = $normalizeList($attributes['import_size'] ?? [], false);
                $supplier_store_group_names = $normalizeList($attributes['supplier_store_group'] ?? [], true);
                $items = $attributes['items'] ?? [];

                log_message('DEBUG: import data', [
                    'import_size_root' => $import['import_size'] ?? 'missing',
                    'import_size_attr' => $attributes['import_size'] ?? 'missing',
                    'import_size_list' => $import_size_list,
                ]);

                $priceAttr = is_array($attributes['price'] ?? null) ? $attributes['price'] : [];
                $maxDayAttr = is_array($attributes['max_day'] ?? null) ? $attributes['max_day'] : [];
                $priceTypeAttr = is_array($attributes['price_type'] ?? null) ? $attributes['price_type'] : [];
                ksort($priceAttr, SORT_NUMERIC);
                ksort($maxDayAttr, SORT_NUMERIC);
                ksort($priceTypeAttr, SORT_NUMERIC);
                $tierKeys = array_unique(array_merge(
                    array_keys($priceAttr),
                    array_keys($maxDayAttr),
                    array_keys($priceTypeAttr),
                ));
                $maxTierIdx = $tierKeys === [] ? -1 : (int) max($tierKeys);

                // Price / max_day / price_type (product_has_prices) per tier — align by bracket index [0],[1],...
                // Never array_filter max_day: 0 is valid for 販売商品; PHP's array_filter would drop 0 and shift columns.
                $price_data = [];
                $seenPriceTypeMaxDay = [];
                for ($i = 0; $i <= $maxTierIdx; $i++) {
                    if (! array_key_exists($i, $priceAttr) || $priceAttr[$i] === null || $priceAttr[$i] === '') {
                        continue;
                    }
                    $price = $priceAttr[$i];
                    $priceType = static::normalizeProductImportPriceType($priceTypeAttr[$i] ?? null);
                    $allowedTypes = [
                        ProductPrice::TYPE_FLAT,
                        ProductPrice::TYPE_MONTHLY,
                        ProductPrice::TYPE_DAILY,
                        ProductPrice::TYPE_TIER,
                        ProductPrice::TYPE_SALE,
                    ];
                    if (! in_array($priceType, $allowedTypes, true)) {
                        DB::rollBack();
                        throw new Exception(
                            ($import['product_name'] ?? '(no name)').' の料金種別'.($i + 1).'が不正です。',
                        );
                    }
                    $maxDayRaw = array_key_exists($i, $maxDayAttr) ? $maxDayAttr[$i] : 0;
                    $maxDay = $priceType === ProductPrice::TYPE_SALE ? 0 : (int) $maxDayRaw;
                    if ($priceType === ProductPrice::TYPE_SALE && (int) $maxDayRaw !== 0 && (string) $maxDayRaw !== '' && (string) $maxDayRaw !== '0') {
                        DB::rollBack();
                        throw new Exception(
                            ($import['product_name'] ?? '(no name)').': 販売商品のレンタル期間は0のみです。',
                        );
                    }
                    if ($priceType !== ProductPrice::TYPE_SALE) {
                        if ($maxDay < 0) {
                            DB::rollBack();
                            throw new Exception(
                                ($import['product_name'] ?? '(no name)').': レンタル期間は0以上の整数で入力してください。',
                            );
                        }
                    }
                    $pairKey = $priceType."\0".$maxDay;
                    if (isset($seenPriceTypeMaxDay[$pairKey])) {
                        DB::rollBack();
                        throw new Exception(
                            ($import['product_name'] ?? '(no name)').': 同じ料金種別とレンタル期間の組み合わせは複数行に設定できません。',
                        );
                    }
                    $seenPriceTypeMaxDay[$pairKey] = true;
                    $price_data[] = [
                        'price' => $price,
                        'max_day' => $maxDay,
                        'price_type' => $priceType,
                    ];
                }

                // --- product_cd required ---
                if (empty($import['product_cd'])) {
                    DB::rollBack();
                    throw new Exception(($import['product_name'] ?? '(no name)').' の product_cd が空です。キーに必須です。');
                }

                // Supplier must exist (if provided)
                $supplier_id = 0;
                if (! empty($attributes['supplier'])) {
                    $supplierNameKey = $normalizeNameKey($attributes['supplier'], true);
                    $supplierNameSlim = $slimCompany($supplierNameKey);
                    if (isset($suppliersMapNorm[$supplierNameKey])) {
                        $supplier_id = $suppliersMapNorm[$supplierNameKey];
                    } elseif (isset($suppliersSlimMapNorm[$supplierNameSlim])) {
                        $supplier_id = $suppliersSlimMapNorm[$supplierNameSlim];
                    } else {
                        DB::rollBack();
                        throw new Exception(
                            ($import['product_name'] ?? '(no name)').'でサプライヤーがマスタに登録されていない箇所があります。',
                        );
                    }
                }

                // Ensure ProductStatus exists
                $product_status = ProductStatus::firstOrCreate(
                    ['product_status' => $import['product_status'], 'del_flag' => ProductStatus::STATUS_ACTIVE],
                    ['created_at' => $now, 'updated_at' => $now],
                );

                // Find existing product
                $existing = Product::query()
                    ->where('del_flag', Product::STATUS_ACTIVE)
                    ->where('product_cd', $import['product_cd'])
                    ->first();

                // Determine if images (and files) should be updated
                $shouldUpdateImages = (! $existing || $update_images);

                $import_size = ! empty($import_size_list) ? $import_size_list : ($import['import_size'] ?? null);
                // Prepare payload (chirashi_thumbnail assigned later after file moves)
                $billingClosingDay = (isset($import['billing_closing_day']) && $import['billing_closing_day'] !== '' && $import['billing_closing_day'] !== '未設定') ? (int) $import['billing_closing_day'] : null;
                $billingRule = (
                    (isset($import['billing_rule_month_offset']) && $import['billing_rule_month_offset'] !== '' && $import['billing_rule_month_offset'] !== '未設定') ||
                    (isset($import['billing_rule_day']) && $import['billing_rule_day'] !== '' && $import['billing_rule_day'] !== '未設定')
                )
                    ? [
                        'month_offset' => (isset($import['billing_rule_month_offset']) && $import['billing_rule_month_offset'] !== '' && $import['billing_rule_month_offset'] !== '未設定') ? (int) $import['billing_rule_month_offset'] : 0,
                        'day' => (isset($import['billing_rule_day']) && $import['billing_rule_day'] !== '' && $import['billing_rule_day'] !== '未設定') ? (int) $import['billing_rule_day'] : null,
                    ]
                    : null;

                // --- Fallback to supplier, then system defaults ---
                if ($billingClosingDay === null || empty($billingRule)) {
                    $supplier = Supplier::find($supplier_id);
                    if ($billingClosingDay === null) {
                        if ($supplier && $supplier->billing_closing_day !== null) {
                            $billingClosingDay = (int) $supplier->billing_closing_day;
                        } else {
                            $defaultCutOff = TenantContext::get(TenantContextKey::DASHBOARD_CUT_OFF_DAY->value);
                            $billingClosingDay = is_numeric($defaultCutOff) ? (int) $defaultCutOff : null;
                        }
                    }
                    if (empty($billingRule)) {
                        if ($supplier && ! empty($supplier->billing_rule)) {
                            $billingRule = $supplier->billing_rule;
                        } else {
                            $billingRule = ['month_offset' => 0, 'day' => 1];
                        }
                    }
                }
                $product_payload = [
                    'product_cd' => $import['product_cd'],
                    'product_name' => $import['product_name'],
                    // 'size' => $import['import_size'], // REMOVED
                    'inventory' => $import['inventory'],
                    'material' => $import['material'],
                    'lots' => $import['lots'] !== '' ? $import['lots'] : 0,
                    'supplier_supplier_id' => $supplier_id,
                    'shipping_days' => $import['shipping_days'] !== '' ? $import['shipping_days'] : 0,
                    'chirashi_id' => $import['chirashi_id'] !== '' ? $import['chirashi_id'] : 0,
                    'chirashi_thumbnail' => $shouldUpdateImages ? null : ($existing->chirashi_thumbnail ?? null), // set after moves if updating
                    'product_status_product_status_id' => $product_status->product_status_id ?? 0,
                    'safety_inventory' => $import['safety_inventory'] !== '' ? $import['safety_inventory'] : 0,
                    'description' => $import['description'],
                    'rental_lead_time' => $import['rental_lead_time'] ?? null,
                    'billing_closing_day' => $billingClosingDay,
                    'billing_rule' => $billingRule,
                    'del_flag' => Product::STATUS_ACTIVE,
                    'updated_at' => $ts,
                    'note' => $import['note'],
                ];

                if ($existing) {
                    $existing->fill($product_payload)->save();
                    $product = $existing;

                    // wipe child relations (fresh rebuild)
                    ProductPrice::where('product_product_id', $product->product_id)->delete();
                    if ($shouldUpdateImages) {
                        ProductImage::where('product_product_id', $product->product_id)->delete();
                    }
                    $oldCategories = ProductCategory::where('product_product_id', $product->product_id)->get();
                    foreach ($oldCategories as $oldCat) {
                        ProductCategoryStoreGroup::where('product_category_pcs_id', $oldCat->pcs_id)->delete();
                        $oldCat->delete();
                    }
                    ProductHasDept::where('product_id', $product->product_id)->delete();
                    ProductPaper::where('product_product_id', $product->product_id)->delete();
                    Inventory::where('product_product_id', $product->product_id)->delete();
                    if (method_exists($product, 'tenantDefine')) {
                        optional($product->tenantDefine())->delete();
                    }
                } else {
                    $product = Product::create(array_merge($product_payload, ['created_at' => $ts]));
                }

                // === Supplier Store Group Linking (Import) ===
                if ($product && ! empty($supplier_store_group_names)) {
                    $ssgIds = [];
                    foreach ($supplier_store_group_names as $ssgNameNorm) {
                        if (isset($supplierStoreGroupsMapNorm[$ssgNameNorm])) {
                            $ssgIds[] = $supplierStoreGroupsMapNorm[$ssgNameNorm];
                        }
                    }
                    if (! empty($ssgIds)) {
                        $product->supplierStoreGroups()->syncWithPivotValues($ssgIds, ['del_flag' => 0]);
                    }
                }

                // Save size to product_has_size
                if ($product) {
                    // Assuming Product has many sizes
                    // First delete old sizes if this is a "replace" logic or just add?
                    // The import logic seems to be "update or create".
                    // If update, we might want to sync.
                    // For now, let's assuming we overwrite sizes if they exist
                    // Or maybe just add if it's new.

                    // Check if User wants multiple sizes?
                    // The input is `import_size` which might be a string (from CSV/Excel).
                    // If it's a single string, we handle it as one size.

                    // Actually, let's see how `import_size` looks like.
                    // It comes from `getProductFieldValueByPatternName` -> case `import_size`.

                    $sizesToSync = [];
                    if (! empty($import_size)) {
                        // If comma separated? Or just one?
                        // "size" column was string.
                        // Now we have product_has_size table.
                        // Model ProductHasSize?

                        // Let's assume we treat the string as ONE size for now,
                        // OR if the user provided multiple size columns (import_size[0], import_size[1]...)
                        // But the current code just keys 'import_size'.

                        // Wait, in previous conversation (Step 1 or 2 referenced in summary),
                        // user wanted "multiple sizes to array notation".

                        // But here `import['import_size']` seems to be a single value from the PatternTrait?
                        // PatternTrait `import_size` returns `$product->size` (getter) or from input.

                        // In `ProductJson.php` rowCallback:
                        // It iterates rules.

                        // The `import` array passed to processProductChunk comes from `ProductInput` or array?
                        // In `ProductJson.php`, `$allParsedRows[] = $input`. $input is ProductInput.
                        // `processProductChunk` receives `$chunk` which is collection of ProductInput.

                        // So `$import` in loop is ProductInput (object) or array?
                        // Code says: `$import = is_array($row) ? $row : $row->toArray();` (I need to verify this line exists in processProductChunk loop)

                        // Let's assume import_size is the value.

                        if (is_array($import_size)) {
                            foreach ($import_size as $s) {
                                $sizesToSync[] = $s;
                            }
                        } else {
                            $sizesToSync[] = $import_size;
                        }
                    }

                    // We need to use a relationship or DB insert
                    // Let's assume Product has `sizes()` relation or we use DB table `product_has_size`.
                    // I will use DB::table or model if I find it.

                    // IMPORTANT: I need to verify what ProductHasSize model is named.
                    // I will check Product.php content in next step more closely.
                    // For now I will comment out the 'size' removal in replacement chunk and do it in 2 steps if needed.
                    // BUT I MUST remove 'size' from payload to fix the error.

                    // I'll try to guess the Model name or use DB.
                    // ProductHasSize :: class?

                    // Wait, I'll remove 'size' from payload FIRST.
                    // And I will add the size insertion logic.

                    // I will look for ProductHasSize model in the file list or imports?
                    // The file list in `list_dir` might help.

                    // I'll just remove 'size' from payload for now to stop the crash.
                    // And insert the data using a raw query or relation if available.

                    // Wait, if I don't save the size, data is lost.

                    // I'll assume `ProductHasSize` exists or `Product` has `sizes` relation.
                    // The user said: "now size uses product has size model".

                    // I'll use:
                    // \App\Models\Tenant\Back\ProductHasSize::updateOrCreate(
                    //    ['product_id' => $product->product_id, 'size' => $s],
                    //    ['size' => $s]
                    // );

                    // Or delete all and insert.
                    ProductHasSize::where('product_product_id', $product->product_id)->delete();
                    if (! empty($import_size)) {
                        /*
                         * If import_size is array (from multiple columns), loop.
                         * If string, just one.
                         */
                        $s_list = is_array($import_size) ? $import_size : [$import_size];
                        foreach ($s_list as $sz) {
                            if (! $sz) {
                                continue;
                            }
                            ProductHasSize::create([
                                'product_product_id' => $product->product_id,
                                'size' => $sz,
                            ]);
                        }
                    }
                }

                if (! empty($product->product_id)) {
                    $affectedProductIds[] = (int) $product->product_id;
                }

                // ---------------- File moves (JP-safe paths) ----------------
                $moved_paths = [];
                $moved_products = [];
                log_message('founded_folders', $founded_folders);

                if ($shouldUpdateImages) {
                    foreach ($founded_folders as $found) {
                        $base_path = $found['path'] ?? '';
                        if (! $base_path) {
                            continue;
                        }

                        // chirashi thumbnail
                        if (! empty($import['chirashi_thumbnail'])) {
                            $src = $normalizePath($base_path, $import['chirashi_thumbnail']);
                            if (Storage::disk(DISK::BACKEND->value)->exists($src)) {
                                $ext = pathinfo($src, PATHINFO_EXTENSION) ?: 'jpg';
                                $moved = $this->transferFile(
                                    $src,
                                    'files/products/imgs/'.$product->product_id,
                                    Str::uuid().'_p_chirashi.'.$ext,
                                    true, // copy
                                    false, // do NOT overwrite
                                );
                                if (! empty($moved['target_path'])) {
                                    $moved_paths[] = $moved['target_path'];
                                }
                            }
                        }
                        // product images
                        foreach ($images as $image_path) {
                            if (empty($image_path)) {
                                $moved_products[] = null;

                                continue;
                            }

                            $realBase = $this->materializeFolder($base_path, DISK::BACKEND->value) ?? $base_path;
                            $fullPath = $this->joinRealPath($realBase, $image_path);
                            log_message('Full Path: '.$fullPath);

                            $ext = pathinfo($fullPath, PATHINFO_EXTENSION) ?: 'jpg';
                            log_message(" Transferring file: {$fullPath} -> {$image_path}");
                            $product_imported = $this->transferFile(
                                $fullPath,
                                current_tenant().'/files/products/imgs/'.$product->product_id,
                                $image_path,
                                true,
                                false,
                            );
                            log_message(" Transfer result for {$image_path}: ", $product_imported);
                            $moved_products[] = $product_imported ?? null;
                        }
                    }
                }

                $moved_path =
                  count($moved_paths) > 1 ? json_encode($moved_paths, JSON_UNESCAPED_UNICODE) : $moved_paths[0] ?? null;

                // PDFs (dl_file)
                $moved_pdfs = [];
                if (! empty($founded_folders_pdf)) {
                    $pdf_files = [];
                    if (! empty($import['dl_file'])) {
                        $pdf_files = is_array($import['dl_file'])
                          ? array_filter($import['dl_file'])
                          : (is_string($import['dl_file'])
                            ? [$import['dl_file']]
                            : []);
                    }
                    if ($shouldUpdateImages) {
                        foreach ($founded_folders_pdf as $foundPdf) {
                            $base_path_pdf = $foundPdf['path'] ?? '';
                            if (! $base_path_pdf) {
                                continue;
                            }

                            foreach ($pdf_files as $pdf_path) {
                                if (empty($pdf_path)) {
                                    $moved_pdfs[] = null;

                                    continue;
                                }

                                $fullPdfPath = $normalizePath($base_path_pdf, $pdf_path);
                                $exists =
                                  Storage::disk(DISK::BACKEND->value)->exists($fullPdfPath) &&
                                  ! Storage::disk(DISK::BACKEND->value)->directoryExists($fullPdfPath);

                                if (! $exists) {
                                    $resolvedPdf = $resolveWithinFounded($founded_folders, $pdf_path, DISK::BACKEND->value, ['pdf']);
                                    if ($resolvedPdf) {
                                        log_message(" Resolved PDF by basename: {$pdf_path} -> {$resolvedPdf}");
                                        $fullPdfPath = $resolvedPdf;
                                    } else {
                                        log_message(" Missing PDF after resolve: {$pdf_path}");
                                        $moved_pdfs[] = null;

                                        continue;
                                    }
                                }

                                $ext = pathinfo($fullPdfPath, PATHINFO_EXTENSION) ?: 'pdf';
                                $moved_pdf = $this->transferFile(
                                    $fullPdfPath,
                                    current_tenant().'files/products/dl_files/'.$product->product_id,
                                    Str::uuid().'_pdf.'.$ext,
                                    true,
                                    false,
                                );
                                $moved_pdfs[] = $moved_pdf ?? null;
                            }
                        }
                    }
                }

                $newImageFiles = array_values(array_filter($moved_products ?? []));
                $newPdfFiles = array_values(array_filter($moved_pdfs ?? []));
                log_message('newImageFiles', $newImageFiles);
                log_message('newPdfFiles', $newPdfFiles);
                // Now update chirashi_thumbnail with final path(s)
                if ($moved_path !== null) {
                    $product->chirashi_thumbnail = $moved_path;
                    $product->save();
                }

                // ---------------- Rebuild relations (fresh) ----------------
                // Prices
                if (! empty($price_data)) {
                    // Record price history if changed
                    $this->processPriceHistory($product, $price_data, $now);

                    ProductPrice::where('product_product_id', $product->product_id)->update([
                        'del_flag' => ProductPrice::STATUS_DELETED,
                        'updated_at' => $now,
                    ]);
                    $price_insert = array_map(
                        fn ($p, $idx) => [
                            'product_product_id' => $product->product_id,
                            'price' => $p['price'],
                            'max_day' => $p['max_day'],
                            'price_type' => $p['price_type'] ?? ProductPrice::TYPE_TIER,
                            'sort_order' => $idx,
                            'del_flag' => ProductPrice::STATUS_ACTIVE,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ],
                        $price_data,
                        array_keys($price_data),
                    );
                    ProductPrice::insert($price_insert);
                }

                // TenantDefine (1:1 overwrite)
                $items_data = [];

                // For standard items[N] -> item_{N+1}
                foreach ($items ?? [] as $key => $itemVal) {
                    if ($key < ProductTenantDefine::total_items) {
                        $items_data['item_'.($key + 1)] = is_string($itemVal) ? $normalizeNameKey($itemVal, false) : $itemVal;
                    }
                }

                // generalized item_n array (from interleaved pattern) stored as JSON
                for ($i = 1; $i <= ProductTenantDefine::total_items; $i++) {
                    $key = "item_{$i}";
                    if (isset($attributes[$key]) && is_array($attributes[$key])) {
                        $items_data[$key] = json_encode($attributes[$key], JSON_UNESCAPED_UNICODE);
                    }
                }

                $product->tenantDefine()->updateOrCreate(['product_product_id' => $product->product_id], $items_data);

                // Images for regular images
                if ($shouldUpdateImages) {
                    foreach ($newImageFiles as $order => $product_image) {
                        if (! ($product_image['success'] ?? false)) {
                            log_message(' Skipping image record creation because transfer failed: ', $product_image);

                            continue;
                        }
                        $order += 1;
                        $extension = $product_image['extension'] ?? pathinfo($product_image['filename'] ?? '', PATHINFO_EXTENSION);
                        $imageData = [
                            'image_filename' => $product_image['filename'] ?? '',
                            'image_filesize' => $product_image['size'] ?? 0,
                            'image_fileext' => $extension,
                            'dl_file' => $product_image['target_path_dl'] ?? '',
                            'main_img' => $product_image['target_path'] ?? '',
                            'del_flag' => Image::STATUS_ACTIVE,
                        ];
                        if (! empty($product_image['image_dimensions'])) {
                            $imageData['image_size'] = $product_image['image_dimensions'];
                        } elseif (! empty($product_image['image_width']) && ! empty($product_image['image_height'])) {
                            $imageData['image_size'] = $product_image['image_width'].'x'.$product_image['image_height'];
                        }
                        log_message(' Creating image record: ', $imageData);
                        $image = Image::create($imageData);
                        log_message(" Created image ID: {$image->image_id}");
                        if (method_exists($image, 'generateThumbnail')) {
                            $image->generateThumbnail();
                        }

                        $product->images()->create([
                            'image_image_id' => $image->image_id,
                            'display_order' => $order,
                            'del_flag' => ProductImage::STATUS_ACTIVE,
                        ]);
                    }
                }

                // Images for PDFs
                if ($shouldUpdateImages) {
                    foreach ($newPdfFiles as $order => $pdf_file) {
                        $order += 1;
                        $filename = $pdf_file['filename'] ?? '';
                        $size = $pdf_file['size'] ?? 0;
                        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                        if ($extension === 'pdf') {
                            $image = Image::create([
                                'image_filename' => $filename,
                                'image_filesize' => $size,
                                'image_fileext' => 'pdf',
                                'dl_file' => $pdf_file['target_path'] ?? '',
                                'main_img' => '',
                                'image_size' => '0x0',
                                'del_flag' => Image::STATUS_ACTIVE,
                            ]);
                            $product->images()->create([
                                'image_image_id' => $image->image_id,
                                'display_order' => $order,
                                'del_flag' => ProductImage::STATUS_ACTIVE,
                            ]);
                        }
                    }
                }

                // Inventory (overwrite)
                Inventory::create([
                    'product_product_id' => $product->product_id,
                    'product_cd' => $product->product_cd,
                    'size' => $import['inventory'],
                ]);

                // Depts (must exist)
                $dept_products = [];
                foreach ($deptList as $deptName) {
                    if (! $deptName) {
                        continue;
                    }
                    $key = $normalizeNameKey($deptName, true);
                    if (! isset($deptsMapNorm[$key])) {
                        DB::rollBack();
                        throw new Exception(
                            ($import['product_name'] ?? '(no name)').'で部門がマスタに登録されていない箇所があります。',
                        );
                    }
                    $dept_products[] = [
                        'product_id' => $product->product_id,
                        'dept_id' => $deptsMapNorm[$key],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                if (! empty($dept_products)) {
                    ProductHasDept::insert($dept_products);
                }

                // Papers (must exist)
                $paper_products = [];
                foreach ($paper_names as $paper_name) {
                    if (! $paper_name) {
                        continue;
                    }
                    $key = $normalizeNameKey($paper_name, true);
                    if (! isset($papersMapNorm[$key])) {
                        DB::rollBack();
                        throw new Exception(
                            ($import['product_name'] ?? '(no name)').'で用紙がマスタに登録されていない箇所があります。',
                        );
                    }
                    $paper_products[] = [
                        'product_product_id' => $product->product_id,
                        'paper_paper_id' => $papersMapNorm[$key],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                if (! empty($paper_products)) {
                    ProductPaper::insert($paper_products);
                }

                // Categories (must exist) + Store Group mapping (fresh)
                $created_cat = [];
                foreach ($category_name as $catName) {
                    if (! $catName) {
                        $created_cat[] = 0;

                        continue;
                    }
                    $key = $normalizeNameKey($catName, true);
                    if (! isset($catsMapNorm[$key])) {
                        DB::rollBack();
                        throw new Exception(
                            ($import['product_name'] ?? '(no name)').'でカテゴリーがマスタに登録されていない箇所があります。',
                        );
                    }
                    $created_cat[] = $catsMapNorm[$key];
                }

                $cat_values = ['product_product_id' => $product->product_id];
                $validCategoryKeys = [];
                for ($i = 0; $i < ProductCategory::CATEGORY_COUNT; $i++) {
                    $propertyName = 'category_id_'.($i + 1);
                    $cat_values[$propertyName] = $created_cat[$i] ?? null;
                    if (! empty($created_cat[$i])) {
                        $validCategoryKeys[] = $i;
                    }
                }
                $productCategory = ProductCategory::create($cat_values);

                // Store-group links
                $pcs_data = [];
                foreach ($store_group as $groupName) {
                    $key = $normalizeNameKey($groupName, true);
                    if (! isset($groupsMapNorm[$key])) {
                        log_message("SKIP store_group: {$groupName}");

                        continue;
                    }
                    $pcs_data[] = [
                        'store_group_store_group_id' => $groupsMapNorm[$key],
                        'product_category_pcs_id' => $productCategory->pcs_id,
                        'del_flag' => ProductCategoryStoreGroup::STATUS_ACTIVE,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                if (! empty($pcs_data)) {
                    ProductCategoryStoreGroup::insert($pcs_data);
                }

                $import_count++;
            } // foreach

            DB::commit();
            // ===== cache invalidation (post-commit; data is consistent now) =====
            try {
                // per-product detail caches
                $affectedProductIds = array_values(array_unique(array_filter($affectedProductIds)));
                foreach ($affectedProductIds as $pid) {
                    ProductCache::pbump((int) $pid);
                }

                // list/aggregate caches
                ProductCache::bump();
                ExpenseCategoryCache::bump();

                // category-related caches (store group/category links changed during import)
                if (class_exists(CategoryCache::class)) {
                    CategoryCache::bump();
                }

                // low-inventory summary cache (you already forget this on single create; do it here after bulk)
                Cache::forget('low_inventory:'.TenantContext::get(TenantContextKey::TENANT_NAME->value));
            } catch (Throwable $__) {
                // never break import flow due to cache issues; log if you want
                // log_message('cache_bump_failed', (string) $__);
            }

            // Role/permission sync for any created suppliers (unchanged behavior)
            if (! empty($new_suppliers)) {
                foreach ($new_suppliers as $supplierData) {
                    $guardInput = GuardInput::fromArray(['name' => $supplierData['supplier_key']]);
                    $permissions = $this->guardsService->permission_store($guardInput);
                    $permission_ids = [];
                    foreach ($permissions as $permission) {
                        $permission_ids[] = $permission->id;
                    }

                    $input = GuardInput::fromArray([
                        'name' => $supplierData['supplier_key'],
                        'permission_ids' => $permission_ids,
                    ]);
                    $role = $this->guardsService->store($input);

                    $existingPermission = Permission::where('name', 'LIKE', 'S_%')
                        ->whereNot('name', $supplierData['supplier_key'])
                        ->pluck('id')
                        ->toArray();

                    $permission_ids = array_merge($permission_ids, $existingPermission);
                    $input = GuardInput::fromArray([
                        'name' => E_ROLE::SUPPLIER->toString(),
                        'permission_ids' => $permission_ids,
                    ]);
                    $role = $this->guardsService->store($input);

                    $usersWithsupplierRole = User::role(E_ROLE::SUPPLIER->toString())->get();
                    foreach ($usersWithsupplierRole as $user) {
                        $currentPermissions = $user->getAllPermissions()->pluck('id')->toArray();
                        $merged = array_merge($currentPermissions, $permission_ids);
                        $user->permissions()->detach();

                        $validPermissions = Permission::whereIn('id', $merged)->whereNot('guard_name', 'tenant')->get();
                        if ($validPermissions->isNotEmpty()) {
                            foreach ($validPermissions as $permission) {
                                $user->givePermissionTo($permission);
                            }
                        }
                    }
                }
            }

            $this->addRecentActivity('商品をインポートしました');

            return $import_count;
        } catch (Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function exportExcel(ProductInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            // ---- Build stable cache key from inputs (no query logic changes) ----
            $normalize = static function ($value) use (&$normalize) {
                if (is_array($value)) {
                    if (array_keys($value) !== range(0, count($value) - 1)) {
                        ksort($value);
                    }

                    return array_map($normalize, $value);
                }
                if (is_object($value)) {
                    if (method_exists($value, 'toArray')) {
                        $arr = $value->toArray();
                    } else {
                        $arr = get_object_vars($value);
                    }
                    ksort($arr);

                    return array_map($normalize, $arr);
                }

                return $value;
            };
            $rawInput = method_exists($inputs, 'toArray') ? $inputs->toArray() : get_object_vars($inputs);
            $normInput = $normalize($rawInput);
            $query = Product::query();

            $selector = ['pcs_id', 'product_product_id'];
            for ($key = 1; $key <= ProductCategory::CATEGORY_COUNT; $key++) {
                $selector[] = 'category_id_'.$key;
            }

            $query->with([
                'product_categories' => function ($q) use ($selector) {
                    $q->select($selector)->with([
                        'category1' => fn ($q) => $q->select(['category_id', 'category_cd', 'category_name', 'category_type']),
                        'category2' => fn ($q) => $q->select(['category_id', 'category_cd', 'category_name', 'category_type']),
                        'category3' => fn ($q) => $q->select(['category_id', 'category_cd', 'category_name', 'category_type']),
                        'category4' => fn ($q) => $q->select(['category_id', 'category_cd', 'category_name', 'category_type']),
                        'category5' => fn ($q) => $q->select(['category_id', 'category_cd', 'category_name', 'category_type']),
                        'store_groups' => fn ($q) => $q
                            ->select(['pcs_id', 'product_category_pcs_id', 'store_group_store_group_id'])
                            ->with([
                                'store_group' => fn ($q) => $q->select(['store_group_id', 'group_name', 'note']),
                            ]),
                    ]);
                },
                'papers.paper' => fn ($q) => $q->select(['paper_id', 'paper_name']),
                'depts.dept' => fn ($q) => $q->select(['dept_id', 'dept_cd', 'dept_name']),
                'supplier' => fn ($q) => $q->select([
                    'supplier_id',
                    'supplier_name',
                    'supplier_key',
                    'billing_closing_day',
                    'billing_rule',
                ]),

                'status' => fn ($q) => $q->select(['product_status_id', 'product_status']),
                'supplierStoreGroups' => fn ($q) => $q->where('supplier_store_group_has_product.del_flag', 0),
                'images' => function ($query) {
                    $query
                        ->select(['product_image_id', 'image_image_id', 'product_product_id', 'display_order'])
                        ->with([
                            'image' => function ($query) {
                                $query->select(['image_id', 'image_filename', 'dl_file', 'image_size', 'thumbnail_path', 'main_img']);
                            },
                        ])
                        ->orderBy('display_order')
                        ->orderBy('created_at');
                },
                'tenantDefine' => function ($query) {
                    $query->select([
                        'product_tenant_define_id',
                        'product_product_id',
                        ...array_map(fn ($i) => "item_$i", range(1, ProductTenantDefine::total_items)),
                    ]);
                },
            ]);
            $query->where('del_flag', '=', Product::STATUS_ACTIVE);
            // --- Filters ---
            if (! empty($inputs->keyword)) {
                $terms = preg_split('/\s+/u', trim((string) $inputs->keyword), -1, PREG_SPLIT_NO_EMPTY);
                $likeOp = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

                $query->where(function ($mainQ) use ($terms, $likeOp) {
                    foreach ($terms as $term) {
                        $mainQ->where(function ($q) use ($term, $likeOp) {
                            $q->where('product_name', $likeOp, "%{$term}%")
                                ->orWhere('product_cd', $likeOp, "%{$term}%")
                                ->orWhereHas('supplier', function ($q2) use ($term, $likeOp) {
                                    $q2->where('supplier_name', $likeOp, "%{$term}%")->orWhere('supplier_key', $likeOp, "%{$term}%");
                                });
                        });
                    }
                });
            }

            // Search functionality
            if (! empty($inputs->product_name)) {
                $searchTerm = $inputs->product_name;
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('product_name', 'LIKE', "%{$searchTerm}%");
                });
            }
            if (! empty($inputs->product_cd)) {
                $likeOp = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
                $query->where('product_cd', $likeOp, "%{$inputs->product_cd}%");
            }
            if (! empty($inputs->size)) {
                $searchTerm = $inputs->size;
                $query->whereHas('sizes', function ($q) use ($searchTerm) {
                    $q->where('size', 'LIKE', "%{$searchTerm}%");
                });
            }

            // Category (any of category_id_1..5)
            if (! empty($inputs->category_id)) {
                $selected = is_array($inputs->category_id) ? $inputs->category_id : [$inputs->category_id];

                if (! in_array('all', $selected, true)) {
                    $mainCategoryIds = [];
                    $normalCategoryIds = [];

                    foreach ($selected as $val) {
                        if (is_string($val) && str_starts_with($val, 'P_')) {
                            $mainCategoryIds[] = (int) substr($val, 2);
                        } else {
                            $normalCategoryIds[] = (int) $val;
                        }
                    }

                    $query->whereHas('product_categories', function ($q) use ($mainCategoryIds, $normalCategoryIds) {
                        $q->where(function ($qq) use ($mainCategoryIds, $normalCategoryIds) {
                            if (! empty($mainCategoryIds)) {
                                $qq->orWhereHas('category1', function ($q2) use ($mainCategoryIds) {
                                    $q2->whereIn('product_main_category_id', $mainCategoryIds);
                                });
                                $qq->orWhereHas('category2', function ($q2) use ($mainCategoryIds) {
                                    $q2->whereIn('product_main_category_id', $mainCategoryIds);
                                });
                                $qq->orWhereHas('category3', function ($q2) use ($mainCategoryIds) {
                                    $q2->whereIn('product_main_category_id', $mainCategoryIds);
                                });
                                $qq->orWhereHas('category4', function ($q2) use ($mainCategoryIds) {
                                    $q2->whereIn('product_main_category_id', $mainCategoryIds);
                                });
                                $qq->orWhereHas('category5', function ($q2) use ($mainCategoryIds) {
                                    $q2->whereIn('product_main_category_id', $mainCategoryIds);
                                });
                            }

                            if (! empty($normalCategoryIds)) {
                                $expandedIds = Category::expandWithDescendantsPortable($normalCategoryIds);
                                $qq->orWhere(function ($q3) use ($expandedIds) {
                                    $q3->whereIn('category_id_1', $expandedIds)
                                        ->orWhereIn('category_id_2', $expandedIds)
                                        ->orWhereIn('category_id_3', $expandedIds)
                                        ->orWhereIn('category_id_4', $expandedIds)
                                        ->orWhereIn('category_id_5', $expandedIds);
                                });
                            }
                        });
                    });
                }
            }

            // Paper
            $paperIds = $this->normalizeIds($inputs->paper_id ?? []);
            if (! empty($paperIds)) {
                $query->whereHas('papers', function ($q) use ($paperIds) {
                    $q->whereIn('paper_paper_id', $paperIds);
                });
            }

            // Store group
            $storeGroupIds = $this->normalizeIds($inputs->store_group_id ?? []);
            if (! empty($storeGroupIds)) {
                $query->whereHas('product_categories.store_groups', function ($q) use ($storeGroupIds) {
                    $q->whereIn('store_group_store_group_id', $storeGroupIds);
                });
            }

            // Dept
            $deptIds = $this->normalizeIds($inputs->dept_id ?? []);
            if (! empty($deptIds)) {
                $query->whereHas('depts', function ($q) use ($deptIds) {
                    $q->whereIn('dept_id', $deptIds);
                });
            }

            // Singular IDs (skip 0)
            if (! empty($inputs->product_status_id) && (int) $inputs->product_status_id > 0) {
                $query->where('product_status_product_status_id', (int) $inputs->product_status_id);
            }
            if (! empty($inputs->supplier_id) && (int) $inputs->supplier_id > 0) {
                $query->where('supplier_supplier_id', (int) $inputs->supplier_id);
            }

            if (! empty($inputs->supplier_keys) && is_array($inputs->supplier_keys)) {
                $supplierIds = Supplier::whereIn('supplier_key', $inputs->supplier_keys)->pluck('supplier_id')->toArray();
                if (! empty($supplierIds)) {
                    $query->whereIn('supplier_supplier_id', $supplierIds);
                }
            }

            if (! empty($inputs->date_from)) {
                $query->whereDate('created_at', '>=', $inputs->date_from);
            }
            if (! empty($inputs->date_to)) {
                $query->whereDate('created_at', '<=', $inputs->date_to);
            }

            if (! empty($inputs->product_cd_from)) {
                $query->where('product_cd', '>=', $inputs->product_cd_from);
            }
            if (! empty($inputs->product_cd_to)) {
                $query->where('product_cd', '<=', $inputs->product_cd_to);
            }

            // If no filter is specified, limit to latest 500 records (for performance)
            $hasFilter = collect([
                $inputs->keyword,
                $inputs->category_id,
                $inputs->paper_id,
                $inputs->store_group_id,
                $inputs->dept_id,
                $inputs->product_status_id,
                $inputs->supplier_supplier_id,
                $inputs->date_from,
                $inputs->date_to,
                $inputs->product_cd_from,
                $inputs->product_cd_to,
                $inputs->product_name,
                $inputs->product_cd,
                $inputs->size,
            ])
                ->filter()
                ->isNotEmpty();

            if (! $hasFilter) {
                $query->orderBy('product_id', 'asc');
            } else {
                $query->orderBy('product_id', 'asc');
            }
            // Common export knobs: EXPORT_CHUNK_SIZE / EXPORT_MAX
            $exportChunkSize = max(50, min((int) env('EXPORT_CHUNK_SIZE', 200), 5000));
            $exportMax = max(1, min((int) env('EXPORT_MAX', 1000), 50000));
            // Use ID-based lazy iteration to avoid OFFSET scans on large exports.
            $data = $query->lazyById($exportChunkSize, 'product_id')->take($exportMax)->map(function (Product $p) {
                // 1) Start from FULL payload (all columns + loaded relations)
                //    NOTE: toArray() respects $hidden. If you need hidden fields, see note below.
                $row = $p->toArray();

                // 2) billing_rule can be casted array, json string, or null depending on your model casts
                $rule = $p->billing_rule ?? null;

                if (is_string($rule)) {
                    $decoded = json_decode($rule, true);
                    $rule = is_array($decoded) ? $decoded : null;
                } elseif (! is_array($rule)) {
                    $rule = null;
                }

                // 3) Add the new export columns (do NOT remove anything)
                $row['billing_closing_day'] = $p->billing_closing_day ?? null;
                $row['billing_rule_month_offset'] = array_key_exists('month_offset', (array) $rule)
                  ? (is_null($rule['month_offset'])
                    ? null
                    : (int) $rule['month_offset'])
                  : null;
                $row['billing_rule_day'] = array_key_exists('day', (array) $rule)
                  ? (is_null($rule['day'])
                    ? null
                    : (int) $rule['day'])
                  : null;

                return $row;
            });

            $this->addRecentActivity('商品を書き出しました');

            return $data;
        } catch (Exception $ex) {
            Log::error($ex);
            log_message($ex);

            return $ex;
        }
    }

    /**
     * Display the details of specified products with all related data.
     *
     * @param  array  $product_cds  Array of product CDs
     * @return \Illuminate\Database\Eloquent\Collection|Exception
     */
    public function show_cds(ProductInput $inputs, string $tenant_name, array $product_cds)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        // ---- Build cache key (stable, tenant-scoped, input-sensitive) ----
        $key =
          'show_cds:'.
          $tenant_name.
          ':'.
          sha1(
              json_encode(
                  [
                      'cds' => $product_cds,
                      'input' => $inputs->toArray(),
                  ],
                  JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
              ),
          );

        return ProductCache::remember($key, function () use ($inputs, $product_cds) {
            $selector = ['pcs_id', 'product_product_id'];
            for ($key = 1; $key <= ProductCategory::CATEGORY_COUNT; $key++) {
                $selector[] = 'category_id_'.$key;
            }

            $query = Product::with([
                'product_categories' => function ($query) use ($selector) {
                    $query->select($selector)->with([
                        'category1' => fn ($q) => $q->select(['category_id', 'category_cd', 'category_name', 'category_type']),
                        'category2' => fn ($q) => $q->select(['category_id', 'category_cd', 'category_name', 'category_type']),
                        'category3' => fn ($q) => $q->select(['category_id', 'category_cd', 'category_name', 'category_type']),
                        'category4' => fn ($q) => $q->select(['category_id', 'category_cd', 'category_name', 'category_type']),
                        'category5' => fn ($q) => $q->select(['category_id', 'category_cd', 'category_name', 'category_type']),
                        'store_groups' => fn ($q) => $q
                            ->select(['pcs_id', 'product_category_pcs_id', 'store_group_store_group_id'])
                            ->with([
                                'store_group' => fn ($q) => $q->select(['store_group_id', 'group_name', 'note']),
                            ]),
                    ]);
                },
                'orders' => function ($q) {
                    $q->select(['product_order_id', 'order_order_id', 'product_product_id'])->with([
                        'order' => fn ($q) => $q
                            ->select([
                                'order_id',
                                'order_no',
                                'order_date',
                                'title',
                                'total_cost',
                                'expense_category_expense_category_id',
                            ])
                            ->with([
                                'expense_category' => fn ($q) => $q->select(['expense_category_id', 'expenses_category_name', 'note']),
                            ]),
                    ]);
                },
                'tenantDefine' => fn ($q) => $q->select([
                    'product_tenant_define_id',
                    'product_product_id',
                    ...array_map(fn ($i) => "item_$i", range(1, ProductTenantDefine::total_items)),
                ]),
                'sizes',
                'supplier' => fn ($q) => $q->select(['supplier_id', 'supplier_name']),
                'log_inventory' => fn ($q) => $q->select(['inventory_id', 'product_product_id', 'product_cd', 'size']),
                'status' => fn ($q) => $q->select(['product_status_id', 'product_status']),
                'images' => function ($q) {
                    $q->select(['product_image_id', 'image_image_id', 'product_product_id', 'display_order'])
                        ->with([
                            'image' => fn ($q) => $q->select([
                                'image_id',
                                'image_filename',
                                'dl_file',
                                'image_size',
                                'thumbnail_path',
                                'main_img',
                            ]),
                        ])
                        ->orderBy('display_order')
                        ->orderBy('created_at');
                },
                'papers' => function ($q) {
                    $q->select(['product_paper_id', 'paper_paper_id', 'product_product_id'])->with([
                        'paper' => fn ($q) => $q->select([
                            'paper_id',
                            'paper_name',
                            'paper_type',
                            'paper_size',
                            'printing_color_front',
                            'printing_color_back',
                            'printing_machine',
                            'printing_unit_price',
                        ]),
                    ]);
                },
                'depts' => function ($q) {
                    $q->select(['dept_products_id', 'product_id', 'dept_id'])->with([
                        'dept' => fn ($q) => $q->select(['dept_id', 'dept_cd', 'dept_name']),
                    ]);
                },
                'supplierStoreGroups' => fn ($q) => $q->select(['supplier_store_group_id', 'group_name']),
            ]);

            if (! empty($inputs->supplier_keys) && is_array($inputs->supplier_keys)) {
                $supplierIds = Supplier::whereIn('supplier_key', $inputs->supplier_keys)->pluck('supplier_id')->toArray();
                if (! empty($supplierIds)) {
                    $query->whereIn('supplier_supplier_id', $supplierIds);
                }
            }

            $products = $query->whereIn('product_cd', $product_cds)
                ->get();

            return $products;
        });
    }

    public function productStatusChange(ProductInput $input)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $product_status_id = $input->product_status_id;
        $product_id = $input->product_id;

        try {
            DB::beginTransaction();

            $product = Product::find($product_id);
            if (! $product) {
                throw new Exception('Product not found: '.$product_id);
            }

            $product->product_status_product_status_id = $product_status_id;
            $product->save();

            DB::commit();
            $this->addRecentActivity('商品ステータスを変更しました', $product);

            // ===== cache invalidation (after successful commit) =====
            try {
                ProductCache::pbump((int) $product_id); // detail caches for this product
                ProductCache::bump(); // list/aggregate caches
                ExpenseCategoryCache::bump();
            } catch (Throwable $__) {
                // swallow cache errors to avoid breaking the request
                // log_message('product_status_change_cache_bump_failed', (string) $__);
            }

            // Return fresh product (your show() can be cached; pbump/bump ensures freshness)
            return $this->show($input, current_tenant(), (string) $product_id);
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    private function normalizeIds($value): array
    {
        // Accept scalar/array; keep only positive integers
        $arr = is_array($value) ? $value : ($value === null ? [] : [$value]);

        return collect($arr)
            ->map(fn ($v) => is_numeric($v) ? (int) $v : null)
            ->filter(fn ($v) => $v !== null && $v > 0) // drop 0, null, negatives
            ->values()
            ->all();
    }

    /**
     * Map Excel cell for 料金種別 to product_has_prices.price_type.
     * Accepts: stored values (flat, …), Japanese labels, or ProductPrice constant names (TYPE_FLAT, ProductPrice::TYPE_FLAT, …).
     */
    protected static function normalizeProductImportPriceType(mixed $cell): string
    {
        if ($cell === null) {
            return ProductPrice::TYPE_TIER;
        }

        $raw = trim(preg_replace('/\s+/u', ' ', (string) $cell));
        if (class_exists(\Normalizer::class)) {
            $n = \Normalizer::normalize($raw, \Normalizer::FORM_C);
            if (is_string($n)) {
                $raw = $n;
            }
        }

        if ($raw === '') {
            return ProductPrice::TYPE_TIER;
        }

        if (preg_match('/(?:\\\\?App\\\\Models\\\\Tenant\\\\Back\\\\)?ProductPrice::(TYPE_\w+)/i', $raw, $m)) {
            $raw = $m[1];
        }

        static $typeConstNameToValue = null;
        if ($typeConstNameToValue === null) {
            $typeConstNameToValue = [];
            foreach ((new \ReflectionClass(ProductPrice::class))->getConstants() as $name => $value) {
                if (is_string($name) && str_starts_with($name, 'TYPE_') && is_string($value)) {
                    $typeConstNameToValue[$name] = $value;
                }
            }
        }

        foreach ($typeConstNameToValue as $constName => $value) {
            if (strcasecmp($raw, $constName) === 0) {
                return $value;
            }
        }

        $labels = ProductPrice::getTypeLabels();
        foreach ($labels as $code => $label) {
            if ($raw === $label) {
                return $code;
            }
        }

        static $jpAliases = [
            '販売商品' => ProductPrice::TYPE_SALE,
            '販売' => ProductPrice::TYPE_SALE,
            '日額料金' => ProductPrice::TYPE_DAILY,
            '日額' => ProductPrice::TYPE_DAILY,
            '月額料金' => ProductPrice::TYPE_MONTHLY,
            '月額' => ProductPrice::TYPE_MONTHLY,
            '一律料金' => ProductPrice::TYPE_FLAT,
            '一律' => ProductPrice::TYPE_FLAT,
            '日額月額併用' => ProductPrice::TYPE_TIER,
        ];
        if (isset($jpAliases[$raw])) {
            return $jpAliases[$raw];
        }

        $byLen = $labels;
        uasort($byLen, fn ($a, $b) => strlen((string) $b) <=> strlen((string) $a));
        foreach ($byLen as $code => $label) {
            if ($label !== '' && str_contains($raw, $label)) {
                return $code;
            }
        }

        $lower = strtolower($raw);
        foreach ([
            ProductPrice::TYPE_FLAT,
            ProductPrice::TYPE_MONTHLY,
            ProductPrice::TYPE_DAILY,
            ProductPrice::TYPE_TIER,
            ProductPrice::TYPE_SALE,
        ] as $code) {
            if ($lower === $code) {
                return $code;
            }
        }

        return $raw;
    }

    /**
     * Record price history if new prices differ from current active prices.
     */
    protected function processPriceHistory(Product $product, array $newPrices, $now): void
    {
        $currentPrices = ProductPrice::where('product_product_id', $product->product_id)
            ->where('del_flag', ProductPrice::STATUS_ACTIVE)
            ->orderBy('max_day', 'asc')
            ->get(['price', 'max_day'])
            ->toArray();

        $normalizeTierRow = static fn (array $p): array => [
            'price' => round((float) ($p['price'] ?? 0), 2),
            'max_day' => (int) ($p['max_day'] ?? 0),
        ];

        $normalizedCurrent = array_map($normalizeTierRow, $currentPrices);
        $normalizedNew = array_map($normalizeTierRow, $newPrices);

        usort($normalizedNew, fn ($a, $b) => $a['max_day'] <=> $b['max_day']);
        usort($normalizedCurrent, fn ($a, $b) => $a['max_day'] <=> $b['max_day']);

        if (json_encode($normalizedCurrent) !== json_encode($normalizedNew)) {
            ProductPriceHistory::create([
                'product_id' => $product->product_id,
                'old_prices' => $normalizedCurrent,
                'new_prices' => $normalizedNew,
                'applied_at' => $now,
            ]);
        }
    }

    /**
     * Get reservations for a product.
     */
    public function getReservations(int $productId)
    {
        return ProductPriceReservation::where('product_id', $productId)
            ->orderBy('target_date', 'asc')
            ->get();
    }

    /**
     * Store a new price reservation.
     */
    public function storeReservation(array $data)
    {
        return ProductPriceReservation::create([
            'product_id' => $data['product_id'],
            'target_date' => $data['apply_start_date'],
            'target_month' => Carbon::parse($data['apply_start_date'])->format('Y-m'),
            'prices' => $data['tiers'],
            'status' => ProductPriceReservation::STATUS_PENDING,
        ]);
    }

    /**
     * Delete a price reservation.
     */
    public function deleteReservation(int $reservationId)
    {
        return ProductPriceReservation::where('reservation_id', $reservationId)->delete();
    }

    /**
     * Get price history for a product.
     */
    public function getPriceHistory(int $productId)
    {
        return ProductPriceHistory::where('product_id', $productId)
            ->orderBy('applied_at', 'desc')
            ->get();
    }

    /**
     * Process price reservations from JSON.
     */
    protected function processPriceReservations(Product $product, ?string $reservationsJson)
    {
        if (empty($reservationsJson)) {
            // If empty, delete any pending reservations
            ProductPriceReservation::where('product_id', $product->product_id)
                ->where('status', 'pending')
                ->delete();

            return;
        }

        $reservations = json_decode($reservationsJson, true);
        if (! is_array($reservations)) {
            return;
        }

        // Use a transaction if not already in one (though store/update are)
        // Clear existing pending reservations for this product to avoid duplicates
        ProductPriceReservation::where('product_id', $product->product_id)
            ->where('status', 'pending')
            ->delete();

        foreach ($reservations as $res) {
            $targetDate = $res['apply_start_date'] ?? null;
            $prices = $res['tiers'] ?? null; // In UI, it might be tiers

            if (! $targetDate || empty($prices)) {
                continue;
            }

            ProductPriceReservation::create([
                'product_id' => $product->product_id,
                'status' => 'pending',
                'target_date' => $targetDate,
                'target_month' => Carbon::parse($targetDate)->format('Y-m'),
                'prices' => $prices,
            ]);
        }
    }

    /**
     * Apply a single reservation.
     * Record history, deactivate old prices, and insert new prices.
     */
    public function applySingleReservation(ProductPriceReservation $reservation)
    {
        try {
            DB::beginTransaction();
            $now = now();
            $productId = $reservation->product_id;

            // 1. Get current prices for history
            $currentPrices = ProductPrice::where('product_product_id', $productId)
                ->where('del_flag', ProductPrice::STATUS_ACTIVE)
                ->orderBy('max_day', 'asc')
                ->get(['price', 'max_day'])
                ->toArray();

            // 2. Record History
            ProductPriceHistory::create([
                'product_id' => $productId,
                'old_prices' => $currentPrices,
                'new_prices' => $reservation->prices,
                'applied_at' => $now,
            ]);

            // 3. Deactivate old prices (Soft delete)
            ProductPrice::where('product_product_id', $productId)
                ->where('del_flag', ProductPrice::STATUS_ACTIVE)
                ->update([
                    'del_flag' => ProductPrice::STATUS_DELETED,
                    'updated_at' => $now,
                ]);

            // 4. Insert new prices
            $newPriceRows = array_map(fn ($p) => [
                'product_product_id' => $productId,
                'price' => $p['price'],
                'max_day' => $p['max_day'],
                'del_flag' => ProductPrice::STATUS_ACTIVE,
                'created_at' => $now,
                'updated_at' => $now,
            ], $reservation->prices);

            ProductPrice::insert($newPriceRows);

            // 5. Update reservation status
            $reservation->update(['status' => ProductPriceReservation::STATUS_APPLIED]);

            DB::commit();

            ProductCache::pbump((int) $productId);
            ProductCache::bump();
        } catch (Exception $ex) {
            DB::rollBack();
            throw $ex;
        }
    }
}
