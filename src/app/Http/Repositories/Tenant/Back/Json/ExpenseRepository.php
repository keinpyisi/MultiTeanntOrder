<?php

namespace App\Http\Repositories\Tenant\Back\Json;

use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\OrderInput;
use App\Http\Inputs\ProductInput;
use App\Http\Services\Tenant\Back\Json\ProductMainCategoryService;
use App\Http\Services\Tenant\Back\Json\ProductService;
use App\Http\Services\Tenant\Back\Json\TaxService;
use App\Http\Traits\AccountingMonthHelper;
use App\Http\Traits\CalculatesTaxTrait;
use App\Http\Traits\DBTraits;
use App\Http\Traits\TracksActivityTrait;
use App\Models\Tenant\Back\Category;
use App\Models\Tenant\Back\CategoryRelations;
use App\Models\Tenant\Back\Delivery;
use App\Models\Tenant\Back\ExpenseCategory;
use App\Models\Tenant\Back\ExpenseHasProduct;
use App\Models\Tenant\Back\ExpensesOrder;
use App\Models\Tenant\Back\ExpenseSupplier;
use App\Models\Tenant\Back\Invoice;
use App\Models\Tenant\Back\OrderLog;
use App\Models\Tenant\Back\PostingArea;
use App\Models\Tenant\Back\Product;
use App\Models\Tenant\Back\Store;
use App\Models\Tenant\Back\Supplier;
use App\Models\Tenant\Back\Tax;
use App\Support\ExpenseCategoryCache;
use App\Support\PerformanceProfiler;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Throwable;

class ExpenseRepository
{
    use AccountingMonthHelper;
    use CalculatesTaxTrait;
    use DBTraits;
    use TracksActivityTrait;

    private $taxService;

    private ProductMainCategoryService $productMainCategoryService;

    private ProductService $productService;

    /**
     * Get Tax model from tax_id or default_tax from TenantContext
     *
     * @param  int|null  $taxId  Tax ID (0 or null means use default)
     * @return Tax|array Tax model or tax array from default_tax setting
     */
    private function getTaxModel(?int $taxId = null)
    {
        // If tax_id is provided and not 0, try to get from database
        if (! empty($taxId) && (int) $taxId !== 0) {
            $taxModel = Tax::active()->find((int) $taxId);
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
     * Build a tax array for calculations from TAX-EXCLUDED amounts (税抜).
     * - Keeps DB/settings unchanged
     * - Forces tax_type to 'exclusive' only for calculation
     */
    private function getCalcTaxFromBase(?int $taxId = null): array
    {
        $taxModel = $this->getTaxModel($taxId);

        // normalize using trait (returns array with defaults)
        $t = $this->normalizeTax($taxModel);

        // ✅ IMPORTANT: your prices are 税抜, so calculation must be exclusive
        $t['tax_type'] = 'exclusive';

        return $t;
    }

    /**
     * Constructor
     */
    public function __construct(
        TaxService $taxService,
        ProductMainCategoryService $productMainCategoryService,
        ProductService $productService,
    ) {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->taxService = $taxService;
        $this->productMainCategoryService = $productMainCategoryService;
        $this->productService = $productService;
    }

    /**
     * Internal method to log order-related actions.
     *
     * @param ExpensesOrder \$order The order instance.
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
     * Build a stable cache tail for expense_index (Expense list).
     */
    protected function buildThirdIndexCacheKey(OrderInput $inputs): string
    {
        $page = (int) request()->query('page', 1);

        $settings = TenantContext::get(TenantContextKey::SETTINGS->value) ?? [];
        $perPage = (int) ($inputs->per_page ?? ($settings['per_page'] ?? 10));

        $payload = [];

        // -------------------------
        // Basic filters
        // -------------------------
        $payload['keyword'] = (string) ($inputs->keyword ?? '');

        // Invoice-based accounting month (YYYY-MM)
        $payload['accounting_target_month'] = $inputs->accounting_target_month ?? null;

        // Date range (still supported if used elsewhere)
        $payload['from'] = $inputs->from ?? ($inputs->date_from ?? null);
        $payload['to'] = $inputs->to ?? ($inputs->date_to ?? null);

        // -------------------------
        // Store filters
        // -------------------------
        $normalizeIds = function ($raw): array {
            if (! is_array($raw)) {
                $raw = [$raw];
            }

            return collect($raw)
                ->map(function ($v): ?int {
                    if (is_int($v)) {
                        return $v;
                    }

                    if (is_string($v) && ctype_digit($v)) {
                        return (int) $v;
                    }

                    return null;
                })
                ->filter()
                ->unique()
                ->sort()
                ->values()
                ->all();
        };

        $payload['store_ids'] = $normalizeIds($inputs->store_ids ?? ($inputs->store_id ?? []));
        $payload['store_group_ids'] = $normalizeIds($inputs->store_group_id ?? []);

        // -------------------------
        // Category tokens (DO NOT expand)
        // -------------------------
        $rawCategoryIds = $inputs->category_ids ?? ($inputs->category_id ?? []);
        if (! is_array($rawCategoryIds)) {
            $rawCategoryIds = [$rawCategoryIds];
        }

        $categoryTokens = collect($rawCategoryIds)
            ->map(function ($v) {
                if (! $v) {
                    return null;
                }
                $v = (string) $v;

                if (preg_match('/^(MAIN|P)_\d+$/', $v)) {
                    return $v; // semantic token
                }

                if (ctype_digit($v)) {
                    return (string) ((int) $v);
                }

                return null;
            })
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        $payload['category_tokens'] = $categoryTokens;

        // -------------------------
        // Other filters
        // -------------------------
        $payload['tax_id'] = (int) ($inputs->tax_id ?? 0);
        $payload['user_id'] = (int) ($inputs->user_id ?? 0);

        // Sorting (must match query defaults)
        $payload['sort_by'] = $inputs->sort_by ?? 'created_at';
        $payload['sort_order'] = $inputs->sort_order ?? 'asc';

        // Pagination
        $payload['page'] = $page;
        $payload['per_page'] = $perPage;

        // -------------------------
        // Final key
        // -------------------------
        $hash = md5(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return "expense:third_index:list:{$hash}";
    }

    /**
     * List expenses with optional search and pagination.
     * (Order::index() style)
     */
    public function third_index(OrderInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            // -----------------------------
            // Base query + eager loads
            // -----------------------------
            $query = ExpensesOrder::active()->with(self::showWithAllRelations());
            $inputs->sort_by = 'expense_id';
            // -----------------------------
            // Expense-level filters
            // -----------------------------
            $query = $this->applyExpenseFilters($query, $inputs);

            $query = $this->applyThirdIndexProductScope($query, $inputs);

            // -----------------------------
            // Pagination
            // -----------------------------
            $settings = TenantContext::get(TenantContextKey::SETTINGS->value) ?? [];
            $perPage = (int) ($inputs->per_page ?? ($settings['per_page'] ?? 10));

            return $query->latest()->paginate($perPage);
        } catch (Exception $e) {
            return $e;
        }
    }

    /**
     * Product lines match category ids from snapshot columns OR import-style parent_category_name → category.category_name.
     *
     * @param  Builder<ExpenseHasProduct>  $productLineQuery
     * @param  array<int>  $categoryIds
     */
    private function whereExpenseHasProductMatchesCategoryIds(Builder $productLineQuery, array $categoryIds): void
    {
        if ($categoryIds === []) {
            return;
        }

        $ehpTable = (new ExpenseHasProduct)->getTable();
        $catTable = (new Category)->getTable();

        $productLineQuery->where(function ($w) use ($categoryIds, $ehpTable, $catTable) {
            foreach (range(1, 5) as $i) {
                $w->orWhereIn("{$ehpTable}.category_{$i}", $categoryIds);
            }

            $w->orWhereExists(function ($sub) use ($categoryIds, $ehpTable, $catTable) {
                $sub->select(DB::raw(1))
                    ->from("{$catTable} as c")
                    ->whereIn('c.category_id', $categoryIds)
                    ->where('c.del_flag', Category::STATUS_ACTIVE)
                    ->whereRaw("NULLIF(TRIM({$ehpTable}.parent_category_name), '') IS NOT NULL")
                    ->whereRaw("TRIM(c.category_name) = TRIM({$ehpTable}.parent_category_name)");
            });
        });
    }

    /**
     * third_index: supplier + expense_has_product snapshot rules (lines without products still pass when filter allows).
     */
    public function applyThirdIndexProductScope(Builder $query, OrderInput $inputs): Builder
    {
        $supplierIds = collect((array) ($inputs->supplier_ids ?? []))
            ->map(fn ($v) => is_int($v) ? $v : (is_string($v) && ctype_digit($v) ? (int) $v : null))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $categoryTokensForProducts = null;
        if (! empty($inputs->category_id)) {
            $raw = is_array($inputs->category_id) ? $inputs->category_id : [$inputs->category_id];
            $categoryTokensForProducts = $this->normalizeExpenseCategoryTokens($raw);
        }

        $hasProductCategoryFilter = $categoryTokensForProducts
            && (! empty($categoryTokensForProducts['leaf'])
                || ! empty($categoryTokensForProducts['parent'])
                || ! empty($categoryTokensForProducts['main']));

        $needProductFilter = ! empty($supplierIds) || $hasProductCategoryFilter;

        if (! $needProductFilter) {
            return $query;
        }

        $query->where(function ($w) use ($inputs, $supplierIds) {
            $w->whereDoesntHave('products')->orWhereHas('products', function ($q) use ($inputs, $supplierIds) {
                if (! empty($supplierIds)) {
                    $q->whereHas('product', fn ($qq) => $qq->whereIn('supplier_supplier_id', $supplierIds));
                }

                if (! empty($inputs->category_id)) {
                    $tokens = $this->normalizeExpenseCategoryTokens((array) $inputs->category_id);

                    if (! empty($tokens['leaf']) || ! empty($tokens['parent']) || ! empty($tokens['main'])) {
                        $mainChildIds = [];
                        if (! empty($tokens['main'])) {
                            $mainChildIds = Category::whereIn('product_main_category_id', $tokens['main'])
                                ->pluck('category_id')
                                ->all();
                        }

                        $categoryIds = array_merge(
                            $tokens['leaf'],
                            $this->expandCategoryTree($tokens['parent'] ?? []),
                            $mainChildIds
                        );

                        if (! empty($categoryIds)) {
                            $this->whereExpenseHasProductMatchesCategoryIds($q, $categoryIds);
                        }
                    }
                }
            });
        });

        return $query;
    }

    public static function showWithAllRelations(): array
    {
        return [
            'deliveryTime',
            'tax',
            'user',
            'expense_category',
            'tenantDefine',
            'mainCategory',
            'expense_has_status.status',
            'expense_has_stores.store.group',
            'expense_has_stores_delivery.store.group',
            'categories.category',
            'masterCategories.category',
            'expenseCategories.expenseCategory',
            'products.product.supplier',
            'products.product.images',
            'products.product.papers.paper',
            'products.product.depts',
            'products.product.product_categories.store_groups',
            'products.product.tenantDefine',
            'products.defined',
            'products.tenantProductDefine',
            'posting_areas',
        ];
    }

    public function expense_show(OrderInput $inputs, $tenant_name, $expenseId)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $expenseId = (int) $expenseId;
        try {
            // -----------------------------
            // Normalize supplier ids
            // -----------------------------
            $supplierIds = collect((array) ($inputs->supplier_ids ?? []))
                ->map(fn ($v) => is_int($v) ? $v : (is_string($v) && ctype_digit($v) ? (int) $v : null))
                ->filter()
                ->unique()
                ->values()
                ->all();

            // -----------------------------
            // Base query
            // -----------------------------
            $query = ExpensesOrder::active()->where('expense_id', $expenseId)->with(self::showWithAllRelations());

            // Restrict to user's product main categories when not ADMIN and user has main categories set
            $allowedMainCatIds = expense_allowed_product_main_category_ids();
            if ($allowedMainCatIds !== null) {
                $query->whereIn('product_main_category_id', $allowedMainCatIds);
            }

            // -----------------------------
            // 🔑 Guarantee: expense has matching products
            // -----------------------------
            $query->whereHas('products', function ($q) use ($inputs, $supplierIds) {
                // supplier filter
                if ($supplierIds) {
                    $q->whereHas('product', fn ($qq) => $qq->whereIn('supplier_supplier_id', $supplierIds));
                }

                // category filter (numeric / P_)
                if (! empty($inputs->category_id)) {
                    $tokens = $this->normalizeExpenseCategoryTokens((array) $inputs->category_id);

                    if (! empty($tokens['leaf']) || ! empty($tokens['parent'])) {
                        $categoryIds = array_merge($tokens['leaf'], $this->expandCategoryTree($tokens['parent'] ?? []));

                        if ($categoryIds) {
                            $this->whereExpenseHasProductMatchesCategoryIds($q, $categoryIds);
                        }
                    }
                }
            });

            // -----------------------------
            // Fetch
            // -----------------------------
            $expense = $query->first();

            if (! $expense) {
                abort(404, 'Expense not found');
            }

            return $expense;
        } catch (Throwable $e) {
            throw $e;
        }
    }

    protected function buildThirdShowCacheKey(string $id): string
    {
        return sprintf('expense_show:id=%s', $id);
    }

    /**
     * Delete an expenses order.
     *
     * @return ExpensesOrder|Exception
     */
    public function third_destroy(OrderInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            $order = ExpensesOrder::findOrFail($id);

            // Restrict to user's product main categories when not ADMIN and user has main categories set
            $allowedMainCatIds = expense_allowed_product_main_category_ids();
            if ($allowedMainCatIds !== null && $order->product_main_category_id !== null && ! in_array((int) $order->product_main_category_id, $allowedMainCatIds, true)) {
                DB::rollBack();
                abort(404, 'Expense not found or access denied.');
            }
            $order->del_flag = ExpensesOrder::STATUS_DELETED;
            $order->save();

            DB::commit();
            ExpenseCategoryCache::clearAllExpenseCaches();
            $this->addRecentActivity('経理集計発注情報を削除しました');

            return $order;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Bulk import expense orders.
     *
     * @param  OrderInput[]  $inputs
     * @return array|Exception
     */
    /**
     * Bulk import expense orders (third).
     *
     * @param  OrderInput[]  $inputs
     * @return array|Exception
     */
    public function third_bulk_import(array $inputs, string $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            if (empty($inputs)) {
                return [
                    'summary' => ['total' => 0, 'inserted' => 0, 'skipped' => 0],
                    'skipped_details' => [],
                ];
            }

            // ------------------------------
            // 1) Collect unique order_no list
            // ------------------------------
            $orderNos = collect($inputs)
                ->filter(fn ($v) => $v instanceof OrderInput)
                ->map(fn (OrderInput $i) => trim((string) ($i->order_no ?? '')))
                ->filter()
                ->unique()
                ->values()
                ->all();
            // 削除フラグが立っているレコードと発注番号が重複した場合、上書きではなくレコード追加する。
            // existing dedupe map: [order_no => expense_id]
            $existingByOrderNo = [];
            if (! empty($orderNos)) {
                $existingByOrderNo = ExpensesOrder::whereIn('expense_no', $orderNos)
                    ->where('del_flag', ExpensesOrder::STATUS_ACTIVE)
                    ->pluck('expense_id', 'expense_no')
                    ->toArray();
            }

            $inserted = 0;
            $skipped = 0;
            $skippedDetails = [];

            foreach ($inputs as $input) {
                if (! $input instanceof OrderInput) {
                    $skipped++;
                    $skippedDetails[] = [
                        'order_no' => null,
                        'reason' => '不正な入力型のためスキップしました。',
                    ];

                    continue;
                }

                $rawOrderNo = trim((string) ($input->order_no ?? ''));

                // skip if already exists (DB or already inserted earlier in this chunk)
                if ($rawOrderNo !== '' && isset($existingByOrderNo[$rawOrderNo])) {
                    $skipped++;
                    $skippedDetails[] = [
                        'order_no' => $rawOrderNo,
                        'reason' => '同じ注文番号の経理集計発注が既に存在します。',
                    ];

                    continue;
                }

                // attributes normalize (bracket fields)
                $normalized = $this->normalizeBracketAttributes($input->attributes ?? []);

                // ---- date normalize ----
                $normalizedDate = $this->normalizeOrderDate($input->order_date ?? null);
                if ($normalizedDate === null) {
                    $skipped++;
                    $skippedDetails[] = [
                        'order_no' => $rawOrderNo ?: null,
                        'reason' => '注文日の形式が不正なためスキップしました。',
                    ];

                    continue;
                }

                // ------------------------------
                // Tax resolve
                // ------------------------------
                $tax_percentage = $normalized['tax_percentage'] ?? null;
                $tax_id = 0;
                $taxModel = null;

                if (empty($tax_percentage)) {
                    // Use default_tax from TenantContext
                    $taxModel = $this->getTaxModel(null);
                    $tax_id = $taxModel->tax_id ?? 0;
                } else {
                    $tax = Tax::where('tax_percentage', $tax_percentage)->first();
                    if ($tax) {
                        $tax_id = (int) $tax->tax_id;
                        $taxModel = $tax;
                    } else {
                        // Fallback to default if tax not found
                        $taxModel = $this->getTaxModel(null);
                        $tax_id = $taxModel->tax_id ?? 0;
                    }
                }

                // ------------------------------
                // 3) Create Expense (ExpensesOrder)
                // ------------------------------
                $order = new ExpensesOrder;
                $order->expense_date = $normalizedDate;
                $order->title = $input->title;
                $order->import_file_name = $input->original_file_name ?? null;
                // order_no may be required by your pattern; fallback generator
                $order->expense_no = $rawOrderNo !== '' ? $rawOrderNo : $order->generateExpenseNo();

                // -------------------------------------------------
                // ✅ Auto-assign other importable fields (allTableList-compatible)
                // -------------------------------------------------
                // If a custom import pattern includes additional fields that are direct columns
                // on the expense table (fillable), persist them automatically.
                $reserved = [
                    // handled explicitly above / below
                    'expense_no',
                    'expense_date',
                    'title',
                    'total_cost',
                    'tax_tax_id',
                    'user_id',
                    'del_flag',
                    'import_file_name',
                    'product_main_category_id',
                ];

                $normalizeBool = static function ($v): ?bool {
                    if ($v === null || $v === '') {
                        return null;
                    }
                    if (is_bool($v)) {
                        return $v;
                    }
                    $s = is_string($v) ? strtolower(trim($v)) : $v;
                    if ($s === 1 || $s === '1' || $s === 'true' || $s === 'yes' || $s === 'on') {
                        return true;
                    }
                    if ($s === 0 || $s === '0' || $s === 'false' || $s === 'no' || $s === 'off') {
                        return false;
                    }

                    return null;
                };

                $dateFields = [
                    'chirashi_sale_start_date',
                    'chirashi_sale_end_date',
                    'posting_delivery_start_date',
                    'posting_delivery_end_date',
                    'store_delivery_date',
                    'data_register_end_date',
                    'first_time_approval_date',
                    'final_approval_date',
                ];
                $boolFields = ['will_do_posting', 'over_budget', 'limit_budget'];

                $fillable = $order->getFillable();
                foreach ($fillable as $field) {
                    if (in_array($field, $reserved, true)) {
                        continue;
                    }
                    if (! property_exists($input, $field)) {
                        continue;
                    }
                    $val = $input->{$field};
                    if ($val === null || $val === '') {
                        continue;
                    }

                    if (in_array($field, $boolFields, true)) {
                        $b = $normalizeBool($val);
                        if ($b === null) {
                            continue;
                        }
                        $order->{$field} = $b;

                        continue;
                    }

                    if (in_array($field, $dateFields, true)) {
                        $d = $this->normalizeOrderDate($val);
                        if ($d === null) {
                            continue;
                        }
                        $order->{$field} = $d;

                        continue;
                    }

                    $order->{$field} = $val;
                }

                // Calculate total_cost with tax if input total_cost is pre-tax (exclusive)
                // If input total_cost is already post-tax (inclusive), we'll use it as-is
                // For now, assuming input total_cost is pre-tax (exclusive) if tax calculation is needed
                $inputTotalCost = $input->total_cost ?? 0;

                // If we have a tax model and input is pre-tax, calculate tax
                if ($taxModel && $inputTotalCost > 0) {
                    // tax calculation from 税抜 base
                    $calcTax = $this->getCalcTaxFromBase($tax_id ?: null);

                    // calcFromBase expects normalized tax array
                    $taxBreakdown = $this->calcFromBase((float) $inputTotalCost, $calcTax);

                    $order->total_cost = (float) ($taxBreakdown['total'] ?? $inputTotalCost);
                } else {
                    $order->total_cost = (float) $inputTotalCost;
                }

                if (! empty($tax_id)) {
                    $order->tax_tax_id = $tax_id;
                }

                $order->user_id = ! empty($input->user_id) ? (int) $input->user_id : (int) current_user()->id;
                $order->del_flag = ExpensesOrder::STATUS_ACTIVE;
                $order->save();

                // IMPORTANT: mark as used so duplicates inside same import run are blocked
                if ($order->expense_no) {
                    $existingByOrderNo[$order->expense_no] = $order->expense_id;
                }

                // normalized arrays (from your common pattern)
                $categories = $normalized['category_name'] ?? []; // category_name[0..]
                $parentCategories = $normalized['parent_category_name'] ?? $normalized['parent_category'] ?? []; // parent_category_name[0..] or parent_category[0..]
                $stores = $normalized['store_cd'] ?? $normalized['store'] ?? $normalized['store_name'] ?? []; // store[0..] or store_name[0..] or store_cd[0..]
                $postingAreas = $normalized['posting_area'] ?? []; // posting_area[0..]
                $invoiceNos = $normalized['invoice_no'] ?? []; // invoice_no[0..]

                $items = $normalized['items'] ?? []; // items[0..9]

                // product lines
                $productCds = $normalized['product_cd'] ?? []; // product_cd[0..]
                $productNames = $normalized['product_name'] ?? []; // product_name[0..]
                $qtys = $normalized['quantity'] ?? []; // quantity[0..]
                $prices = $normalized['price'] ?? []; // price[0..]
                $delDates = $normalized['delivery_date'] ?? []; // delivery_date[0..]
                // ──────────────────────────
                // 4) Categories (expense_has_category)
                // ──────────────────────────
                if (! empty($categories)) {
                    $allCatNames = collect($categories)
                        ->flatten()
                        ->filter()
                        ->map(fn ($v) => trim((string) $v))
                        ->filter()
                        ->unique()
                        ->values();

                    if ($allCatNames->isNotEmpty()) {
                        // A) ExpenseCategory master (経理カテゴリー)
                        $expenseCatRecords = ExpenseCategory::query()
                            ->active()
                            ->select(['expense_category_id', 'expenses_category_name'])
                            ->whereIn('expenses_category_name', $allCatNames->all())
                            ->get()
                            ->keyBy('expenses_category_name');

                        // B) Product/Category master (カテゴリーマスタ)
                        $catRecords = Category::whereIn('category_name', $allCatNames->all())
                            ->select('category_id', 'category_name', 'product_main_category_id')
                            ->where('del_flag', false)
                            ->get()
                            ->keyBy('category_name');

                        // Set main category from the first resolved category if not already set
                        if (! $order->product_main_category_id && $catRecords->isNotEmpty()) {
                            $firstCat = $catRecords->first();
                            if ($firstCat && $firstCat->product_main_category_id) {
                                $order->product_main_category_id = (int) $firstCat->product_main_category_id;
                                $order->save();
                            }
                        }

                        $catToCreate = [];
                        foreach ($allCatNames as $catName) {
                            // Prefer ExpenseCategory match first
                            $ex = $expenseCatRecords[$catName] ?? null;
                            if ($ex) {
                                $catToCreate[] = [
                                    'expense_category_id' => $ex->expense_category_id,
                                    'del_flag' => false,
                                ];

                                continue;
                            }

                            $cat = $catRecords[$catName] ?? null;
                            if ($cat) {
                                $catToCreate[] = [
                                    'category_id' => $cat->category_id,
                                    'del_flag' => false,
                                ];
                            }
                        }

                        if (! empty($catToCreate)) {
                            // ✅ correct relation name on ExpensesOrder
                            $order->categories()->createMany($catToCreate);
                        }

                        // 4.5) No-op here.
                        // Fallback expense_has_product row is now created in Step 8 with:
                        // product_product_id=0, quantity=1, price=total_price/total_cost,
                        // parent_category_name='カテゴリ未指定', and category resolution.

                        // ──────────────────────────
                        // 4.6) Parent Categories - Auto-determined from categories on display
                        // ──────────────────────────
                        // Parent categories are now auto-determined in ExpensesOrder::getParentCategoryNamesAttribute()
                        // They are derived from the imported categories via CategoryRelations,
                        // so no need to store them separately during import
                    }
                }

                // ──────────────────────────
                // 4.6) Also handle explicitly provided parent categories if any
                // ──────────────────────────
                if (! empty($parentCategories)) {
                    $allParentCatNames = collect($parentCategories)
                        ->flatten()
                        ->filter()
                        ->map(fn ($v) => trim((string) $v))
                        ->filter()
                        ->unique()
                        ->values();

                    if ($allParentCatNames->isNotEmpty()) {
                        $parentCatRecords = Category::whereIn('category_name', $allParentCatNames->all())
                            ->select('category_id', 'category_name')
                            ->where('del_flag', false)
                            ->get()
                            ->keyBy('category_name');

                        $explicitParentToCreate = [];
                        foreach ($allParentCatNames as $parentCatName) {
                            $parentCat = $parentCatRecords[$parentCatName] ?? null;
                            if ($parentCat) {
                                $explicitParentToCreate[] = [
                                    'category_id' => $parentCat->category_id,
                                    'del_flag' => false,
                                ];
                            }
                        }

                        if (! empty($explicitParentToCreate)) {
                            // Merge with auto-determined parents and dedupe
                            // Using existing masterCategories relation
                            if (method_exists($order, 'masterCategories')) {
                                // Get existing parent categories to avoid duplicates
                                $existing = $order->masterCategories()->pluck('category_id')->all();
                                foreach ($explicitParentToCreate as $parent) {
                                    if (! in_array($parent['category_id'], $existing, true)) {
                                        $order->masterCategories()->create($parent);
                                    }
                                }
                            }
                        }
                    }
                }

                // ──────────────────────────
                // 5) Stores (expense_has_store)
                // ──────────────────────────
                if (! empty($stores)) {
                    $allStoreCodes = collect($stores)
                        ->flatten()
                        ->filter()
                        ->map(fn ($v) => trim((string) $v))
                        ->filter()
                        ->unique()
                        ->values();

                    if ($allStoreCodes->isNotEmpty()) {
                        // Look up stores by store_cd (店舗コード) instead of store_name
                        $storeRecords = Store::whereIn('store_cd', $allStoreCodes->all())
                            ->select('store_id', 'store_cd', 'store_name', 'address')
                            ->where('del_flag', false)
                            ->get()
                            ->keyBy('store_cd');

                        $storesToCreate = [];
                        foreach ($stores as $storeCodeRaw) {
                            $storeCode = trim((string) $storeCodeRaw);
                            if ($storeCode === '') {
                                continue;
                            }

                            $store = $storeRecords[$storeCode] ?? null;
                            if (! $store) {
                                continue;
                            }

                            $storesToCreate[] = [
                                'store_store_id' => $store->store_id,
                                'address' => $store->address,
                                'del_flag' => false,
                            ];
                        }

                        if (! empty($storesToCreate)) {
                            // ✅ correct relation name on ExpensesOrder
                            $order->expense_has_stores()->createMany($storesToCreate);
                        }
                    }
                }

                // ──────────────────────────
                // 6) Posting Areas (expense_has_posting_area)
                // ──────────────────────────
                if (! empty($postingAreas) && method_exists($order, 'posting_areas')) {
                    $names = collect($postingAreas)->flatten()->map(fn ($v) => trim((string) $v))->filter()->unique()->values();
                    if ($names->isNotEmpty()) {
                        $areaRecords = PostingArea::whereIn('area_name', $names->all())
                            ->select('posting_area_id', 'area_name')
                            ->where('del_flag', false)
                            ->get()
                            ->keyBy('area_name');

                        $rows = [];
                        foreach ($names as $n) {
                            $area = $areaRecords[$n] ?? null;
                            if (! $area) {
                                continue;
                            }
                            $rows[] = [
                                'posting_area_id' => $area->posting_area_id,
                                'del_flag' => false,
                            ];
                        }

                        if ($rows) {
                            $order->posting_areas()->createMany($rows);
                        }
                    }
                }

                // ──────────────────────────
                // 7) Invoices (expense_has_invoice)
                // ──────────────────────────
                if (method_exists($order, 'invoices')) {
                    // Compute accounting/billing fields from order_date using dashboard cut-off rule
                    $tenantDb = current_tenant() ?? 'default';
                    $cutOffDay = $this->getDashboardCutOffDay($tenantDb);
                    $accMonth = $this->resolveAccountingMonth($normalizedDate, $cutOffDay); // YYYY-MM

                    $baseInvoiceRow = [
                        // accounting
                        'accounting_date' => $normalizedDate,
                        'accounting_target_month' => $accMonth,
                        'accounting_closing_day' => $cutOffDay,
                        'accounting_rule' => [
                            'type' => 'dashboard_cutoff',
                            'cut_off_day' => $cutOffDay,
                        ],
                        // billing (same rule for now)
                        'billing_date' => $normalizedDate,
                        'billing_target_month' => $accMonth,
                        'billing_closing_day' => $cutOffDay,
                        'billing_rule' => [
                            'type' => 'dashboard_cutoff',
                            'cut_off_day' => $cutOffDay,
                        ],
                        // expense_has_invoice.product_product_id is NOT NULL (legacy schema),
                        // but expense imports may not have product lines. Use 0 as a sentinel.
                        'product_product_id' => 0,
                        'del_flag' => false,
                    ];

                    $rows = [];
                    $nos = collect($invoiceNos ?? [])->flatten()->map(fn ($v) => trim((string) $v))->filter()->unique()->values();

                    // Resolve a delivery_id to satisfy invoice.delivery_delivery_id NOT NULL
                    $defaultDeliveryId = (int) (Delivery::active()->value('delivery_id') ?? 0);

                    if ($defaultDeliveryId <= 0) {
                        // Cannot create invoices without a delivery. Skip invoice creation safely.
                        // (Those expenses will not match accounting_target_month list/chart filters until linked.)
                    } elseif ($nos->isNotEmpty()) {
                        // ⚠️ Adjust table/columns to your real invoice master schema.
                        $invoiceRecords = Invoice::whereIn('invoice_cd', $nos->all())
                            ->select('invoice_id', 'invoice_cd')
                            ->where('del_flag', false)
                            ->get()
                            ->keyBy('invoice_cd');

                        foreach ($nos as $no) {
                            $inv = $invoiceRecords[$no] ?? null;
                            if (! $inv) {
                                // Auto-create missing invoice master so expense_has_invoice can reference it
                                $inv = Invoice::create([
                                    'delivery_delivery_id' => $defaultDeliveryId,
                                    'invoice_cd' => (string) $no,
                                    'del_flag' => false,
                                ]);
                            }
                            $rows[] = array_merge($baseInvoiceRow, [
                                'invoice_invoice_id' => $inv->invoice_id,
                            ]);
                        }
                    } elseif ($defaultDeliveryId > 0) {
                        // No invoice_cd provided in import -> create one synthetic invoice for this expense
                        $inv = Invoice::create([
                            'delivery_delivery_id' => $defaultDeliveryId,
                            'invoice_cd' => Invoice::generateInvoiceCode(),
                            'del_flag' => false,
                        ]);
                        $rows[] = array_merge($baseInvoiceRow, [
                            'invoice_invoice_id' => $inv->invoice_id,
                        ]);
                    }

                    // If none resolved, still create one row so accounting month filtering works
                    // NOTE: expense_has_invoice.invoice_invoice_id is NOT NULL (PostgreSQL),
                    // so we must not create a row without invoice_invoice_id.
                    if (! empty($rows)) {
                        $order->invoices()->createMany($rows);
                    }
                }

                // ──────────────────────────
                // 8) Products (expense_has_product)
                // ──────────────────────────
                if (method_exists($order, 'products')) {
                    // Resolve parent_category_name from the first category on this expense
                    $parentCategoryName = '未分類';
                    if ($order->categories && $order->categories->isNotEmpty()) {
                        $firstCat = $order->categories->first();
                        if ($firstCat && $firstCat->category) {
                            $parentCategoryName = $firstCat->category->parent_category_name ?? '未分類';
                        }
                    }
                    log_message('[third_bulk_import] parent_category_name resolved', [
                        'expense_no' => $order->expense_no,
                        'parent_category_name' => $parentCategoryName,
                    ]);

                    // build up to max lines found in arrays
                    $maxLines = max(count($productCds), count($productNames), count($qtys), count($prices), count($delDates));

                    $productRows = [];
                    for ($i = 0; $i < $maxLines; $i++) {
                        $cd = trim((string) ($productCds[$i] ?? ''));
                        $name = trim((string) ($productNames[$i] ?? ''));

                        // if the whole line is empty -> skip
                        if ($cd === '' && $name === '') {
                            continue;
                        }

                        $qty = $qtys[$i] ?? null;
                        $price = $prices[$i] ?? null;
                        $ddate = $delDates[$i] ?? null;

                        // resolve product by cd first, else by name (adjust to your system)
                        $product = null;
                        if ($cd !== '') {
                            $product = Product::where('product_cd', $cd)->where('del_flag', false)->first();
                        }
                        if (! $product && $name !== '') {
                            $product = Product::where('product_name', $name)->where('del_flag', false)->first();
                        }

                        if (! $product) {
                            $skipped++;
                            $skippedDetails[] = [
                                'expense_no' => $order->expense_no,
                                'reason' => "商品が見つからないためスキップ: cd={$cd}, name={$name}",
                            ];

                            continue;
                        }

                        $productRows[] = [
                            'product_product_id' => $product->product_id, // adjust fk column name in pivot
                            'quantity' => is_numeric($qty) ? (int) $qty : null,
                            'price' => is_numeric($price) ? (int) $price : null,
                            'delivery_date' => $ddate ? $this->normalizeOrderDate($ddate) : null,
                            'parent_category_name' => $parentCategoryName,
                            // 'del_flag' => false,
                        ];
                    }

                    if ($productRows) {
                        $order->products()->createMany($productRows);
                        log_message('[third_bulk_import] products created', [
                            'expense_no' => $order->expense_no,
                            'product_count' => count($productRows),
                            'sample_parent_category_name' => $productRows[0]['parent_category_name'] ?? null,
                        ]);
                    } else {
                        // Fallback import line:
                        // If import has total_price/total_cost, create one sentinel product line.
                        $importTotal = null;
                        if (isset($input->total_price) && is_numeric($input->total_price)) {
                            $importTotal = (float) $input->total_price;
                        } elseif (isset($input->total_cost) && is_numeric($input->total_cost)) {
                            $importTotal = (float) $input->total_cost;
                        } elseif (is_numeric($order->total_cost ?? null)) {
                            $importTotal = (float) $order->total_cost;
                        }

                        if ($importTotal !== null && $importTotal > 0) {
                            $rawCatNames = collect($categories ?? [])
                                ->flatten()
                                ->map(fn ($v) => trim((string) $v))
                                ->filter()
                                ->values();
                            $firstCatName = $rawCatNames->first();

                            // category_id resolution:
                            // 1) Category by category_name
                            // 2) ExpenseCategory by expenses_category_name (for traceability)
                            // 3) if no Category found => 0
                            $resolvedCategoryId = 0;
                            $matchedExpenseCategoryId = 0;

                            if ($firstCatName) {
                                $cat = Category::query()
                                    ->active()
                                    ->where('category_name', $firstCatName)
                                    ->select('category_id')
                                    ->first();
                                if ($cat) {
                                    $resolvedCategoryId = (int) $cat->category_id;
                                } else {
                                    $expenseCat = ExpenseCategory::query()
                                        ->active()
                                        ->where('expenses_category_name', $firstCatName)
                                        ->select('expense_category_id', 'expenses_category_name')
                                        ->first();
                                    if ($expenseCat) {
                                        $matchedExpenseCategoryId = (int) $expenseCat->expense_category_id;
                                        // Optional bridge by same name into Category master
                                        $catFromExpenseName = Category::query()
                                            ->active()
                                            ->where('category_name', (string) $expenseCat->expenses_category_name)
                                            ->select('category_id')
                                            ->first();
                                        if ($catFromExpenseName) {
                                            $resolvedCategoryId = (int) $catFromExpenseName->category_id;
                                        }
                                    }
                                }
                            }

                            // FK-safe sentinel: product_product_id cannot be 0 unless product(0) exists.
                            // Use NULL to represent "import total only" line.
                            $sentinelProductId = null;
                            $order->products()->create([
                                'product_product_id' => $sentinelProductId,
                                'category_1' => $resolvedCategoryId > 0 ? $resolvedCategoryId : 0,
                                'quantity' => 1,
                                'price' => $importTotal,
                                'parent_category_name' => 'カテゴリ未指定',
                                'product_name' => '[IMPORT_TOTAL]',
                                'product_cd' => '0',
                                'supplier_name' => null,
                            ]);

                            // Ensure summary API can aggregate ExpenseCategory-only imports.
                            // When we matched an ExpenseCategory, persist explicit link row.
                            if ($matchedExpenseCategoryId > 0) {
                                $existsExpenseCategoryLink = $order->categories()
                                    ->where('expense_category_id', $matchedExpenseCategoryId)
                                    ->exists();
                                if (! $existsExpenseCategoryLink) {
                                    $order->categories()->create([
                                        'expense_category_id' => $matchedExpenseCategoryId,
                                        'del_flag' => false,
                                    ]);
                                }
                            }

                            log_message('[third_bulk_import] fallback expense_has_product created', [
                                'expense_no' => $order->expense_no,
                                'product_product_id' => $sentinelProductId,
                                'category_name_input' => $firstCatName,
                                'resolved_category_id' => $resolvedCategoryId,
                                'matched_expense_category_id' => $matchedExpenseCategoryId,
                                'quantity' => 1,
                                'price' => $importTotal,
                                'parent_category_name' => 'カテゴリ未指定',
                            ]);
                        }
                    }
                }

                // ──────────────────────────
                // 9) TenantDefine items (items[0..9] -> item_1..item_10)
                // ──────────────────────────
                $itemsData = [];
                foreach ($items as $idx => $val) {
                    if (! filled($val)) {
                        continue;
                    }
                    if ($idx < 0 || $idx > 9) {
                        continue;
                    } // ✅ exactly 10 cols
                    $itemsData['item_'.($idx + 1)] = $val;
                }

                if (! empty($itemsData)) {
                    $order->tenantDefine()->updateOrCreate(['expense_expense_id' => $order->expense_id], $itemsData);
                }

                $inserted++;
            }

            DB::commit();
            ExpenseCategoryCache::clearAllExpenseCaches();
            $this->addRecentActivity('経理集計発注情報をインポートしました');

            return [
                'summary' => [
                    'total' => count($inputs),
                    'inserted' => $inserted,
                    'skipped' => $skipped,
                ],
                'skipped_details' => $skippedDetails,
            ];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    public function exportThirdExcel(OrderInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $query = ExpensesOrder::query()->active()->with($this->showWithAllRelations());

            // ✅ Reuse the exact same filters as the listing
            $query = $this->applyExpenseFilters($query, $inputs);

            // ✅ If export supports keyword but listing doesn't, keep this block here (optional)
            if (! empty($inputs->keyword)) {
                $terms = preg_split('/\s+/u', trim((string) $inputs->keyword), -1, PREG_SPLIT_NO_EMPTY);
                $likeOp = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
                $query->where(function ($mainQ) use ($terms, $likeOp) {
                    foreach ($terms as $term) {
                        $mainQ->where(function ($q) use ($term, $likeOp) {
                            $q->where('expense_no', $likeOp, "%{$term}%")->orWhere('title', $likeOp, "%{$term}%");
                        });
                    }
                });
            }

            if (! empty($inputs->tax_id) && (int) $inputs->tax_id > 0) {
                $query->where('tax_tax_id', (int) $inputs->tax_id);
            }

            // if (!empty($inputs->user_id) && (int) $inputs->user_id > 0) {
            //   $query->where('user_id', (int) $inputs->user_id);
            // }

            $query->orderBy('expense_id', 'asc');

            $i = 0;

            return $query->lazy(1000)->map(function (ExpensesOrder $o) use (&$i) {
                $i++;

                // --- order_date ---
                $orderDate = null;
                if (! empty($o->expense_date)) {
                    try {
                        $orderDate = Carbon::parse($o->expense_date)->toDateString();
                    } catch (Throwable $e) {
                    }
                }

                // --- categories: consolidate from both ExpenseHasCategory and ExpenseHasProduct ---
                // 1) From ExpenseHasCategory (master_categories or categories)
                $parentCatsFromCategory = collect($o->master_categories ?? [])
                    ->whenEmpty(fn () => collect($o->categories ?? []))
                    ->map(function ($link) {
                        // Try to get parent via CategoryRelations
                        if (isset($link->category_id)) {
                            $parent = CategoryRelations::where('category_id', $link->category_id)
                                ->first();
                            if ($parent) {
                                $parentCat = Category::find($parent->parent_category_id);
                                if ($parentCat) {
                                    return trim((string) $parentCat->category_name);
                                }
                            }
                        }

                        return null;
                    })
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                // 2) From ExpenseHasProduct (parent_category_name field)
                $parentCatsFromProduct = collect($o->products ?? [])
                    ->map(fn ($p) => isset($p->parent_category_name) ? trim((string) $p->parent_category_name) : null)
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                // 3) Merge both sources and take the first one (or combine all unique)
                $parentCatNames = array_unique(array_merge($parentCatsFromCategory, $parentCatsFromProduct));
                $parentCatNames = array_values($parentCatNames); // reindex

                // Fallback: parent_category_names from order itself
                if (empty($parentCatNames)) {
                    $parentCatNames = collect($o->parent_category_names ?? [])
                        ->map(function ($x) {
                            if (is_array($x)) {
                                return $x['name'] ?? null;
                            }

                            return $x?->name ?? null;
                        })
                        ->map(fn ($v) => $v ? trim((string) $v) : null)
                        ->filter()
                        ->unique()
                        ->values()
                        ->all();
                }

                // Normalize empty/zero-ish category presentation for index API.
                $parentCatNames = collect($parentCatNames)
                    ->map(fn ($v) => trim((string) $v))
                    ->filter(fn ($v) => $v !== '' && $v !== '0')
                    ->values()
                    ->all();
                if (empty($parentCatNames)) {
                    $parentCatNames = ['カテゴリ未指定'];
                }

                // --- stores ---
                $stores = collect($o->expense_has_stores ?? [])
                    ->map(fn ($link) => $link?->store)
                    ->filter()
                    ->values();

                $storeCds = $stores
                    ->map(fn ($s) => isset($s->store_cd) ? trim((string) $s->store_cd) : null)
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                $storeNames = $stores
                    ->map(fn ($s) => isset($s->store_name) ? trim((string) $s->store_name) : null)
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                // --- posting areas (your sample uses posting_areas: []) ---
                $postingAreaNames = collect($o->posting_areas ?? [])
                    ->map(function ($x) {
                        // support either object or array shape
                        return is_array($x) ? $x['area_name'] ?? ($x['name'] ?? null) : $x->area_name ?? ($x->name ?? null);
                    })
                    ->map(fn ($v) => $v ? trim((string) $v) : null)
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                // --- invoices (if relation exists, keep, else empty) ---
                $invoiceNos = collect($o->expense_has_invoice ?? [])
                    ->map(fn ($link) => $link?->invoice?->invoice_cd ?? ($link?->invoice?->invoice_no ?? null))
                    ->map(fn ($v) => $v ? trim((string) $v) : null)
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                // --- products (3-step lookup: Expense → Order → Product Master) ---
                $products = collect($o->products ?? [])
                    ->map(function ($p) {
                        if (! $p) {
                            return null;
                        }

                        $row = [];

                        // ✅ Helper: 3-step lookup for any field
                        $resolveField = function ($fieldName) use ($p) {
                            // Step 1: Check expense_has_product snapshot
                            if (isset($p->$fieldName) && $p->$fieldName !== null && $p->$fieldName !== '') {
                                return $p->$fieldName;
                            }

                            // Step 2: Check Order table relation (row.product)
                            if (isset($p->product->$fieldName) && $p->product->$fieldName !== null && $p->product->$fieldName !== '') {
                                return $p->product->$fieldName;
                            }

                            // Step 3: Product Master (already included in $p->product)
                            return $p->$fieldName ?? null;
                        };

                        // ✅ Get all expense_has_product columns (basic fields)
                        $basicFields = ['product_cd', 'product_name', 'quantity', 'price', 'delivery_date'];
                        foreach ($basicFields as $field) {
                            $row[$field] = $resolveField($field);
                        }

                        // ✅ Get ALL columns from expense_has_product table (dynamic snapshot fields)
                        // Include any extra fields that might be in the snapshot
                        $expenseProductAttributes = $p->getAttributes() ?? [];
                        foreach (array_keys($expenseProductAttributes) as $attr) {
                            if (! in_array($attr, $basicFields) && ! str_contains($attr, '_id') && ! in_array($attr, ['product_product_id', 'expense_expense_id', 'created_at', 'updated_at', 'del_flag'])) {
                                $row[$attr] = $resolveField($attr);
                            }
                        }

                        // ✅ Include expense_has_product_defined fields (3-step lookup)
                        if (isset($p->defined)) {
                            $defined = $p->defined;
                            foreach (range(1, 100) as $i) {
                                $field = "product_defined_{$i}";
                                // Step 1: Check expense_has_product_defined snapshot
                                if (isset($defined->$field) && $defined->$field !== null && $defined->$field !== '') {
                                    $row[$field] = $defined->$field;
                                } elseif (isset($p->product->$field)) {
                                    // Step 2-3: Fallback to Product Master if available
                                    $row[$field] = $p->product->$field;
                                }
                            }

                            // Include other defined fields
                            $definedAttributes = $defined->getAttributes() ?? [];
                            foreach (array_keys($definedAttributes) as $attr) {
                                if (! str_contains($attr, '_id') && ! in_array($attr, ['expense_has_product_id', 'created_at', 'updated_at', 'del_flag'])) {
                                    if (! isset($row[$attr])) {
                                        $row[$attr] = $resolveField($attr);
                                    }
                                }
                            }
                        }

                        // ✅ Include expense_has_product_customized_defined fields (3-step lookup)
                        if (isset($p->tenantProductDefine)) {
                            $customized = $p->tenantProductDefine;
                            foreach (range(1, 100) as $i) {
                                $field = "product_customized_defined_{$i}";
                                // Step 1: Check expense_has_product_customized_defined snapshot
                                if (isset($customized->$field) && $customized->$field !== null && $customized->$field !== '') {
                                    $row[$field] = $customized->$field;
                                } elseif (isset($p->product->$field)) {
                                    // Step 2-3: Fallback to Product Master if available
                                    $row[$field] = $p->product->$field;
                                }
                            }

                            // Include other customized fields
                            $customAttributes = $customized->getAttributes() ?? [];
                            foreach (array_keys($customAttributes) as $attr) {
                                if (! str_contains($attr, '_id') && ! in_array($attr, ['expense_has_product_id', 'created_at', 'updated_at', 'del_flag'])) {
                                    if (! isset($row[$attr])) {
                                        $row[$attr] = $resolveField($attr);
                                    }
                                }
                            }
                        }

                        return $row;
                    })
                    ->filter()
                    ->values()
                    ->all();

                $row = [
                    // common_1
                    'import_key' => $i,
                    'order_no' => (string) ($o->expense_no ?? ''),
                    'order_date' => $orderDate,
                    'title' => ! empty($o->title) ? (string) $o->title : null,
                    'total_cost' => is_null($o->total_cost) ? null : (int) $o->total_cost,
                    'tax_percentage' => (int) ($o->tax?->tax_percentage ?? 0),

                    // fuji_export + others
                    'expense_id' => $o->expense_id ?? null,
                    'expense_no' => (string) ($o->expense_no ?? ''),
                    'total_tax' => is_null($o->total_tax) ? null : (int) $o->total_tax,
                    'remarks' => isset($o->remarks) ? (string) $o->remarks : null,
                    'updated_at' => ! empty($o->updated_at) ? (string) $o->updated_at : null,
                ];

                // categories: consolidated parent_category (single value, like index.js)
                $row['parent_category'] = $parentCatNames ? $parentCatNames[0] : null;

                // Also include all for backward compatibility if needed
                $row['category_name'] = $parentCatNames;
                foreach ($parentCatNames as $idx => $name) {
                    $row["category_name[{$idx}]"] = $name;
                }

                // stores: base + bracket keys for BOTH common_1 (store[0]) and fuji_export (store_name[0])
                $row['store_cd'] = $storeCds;
                foreach ($storeCds as $idx => $cd) {
                    $row["store_cd[{$idx}]"] = $cd;
                }

                $row['store'] = $storeNames;
                $row['store_name'] = $storeNames;
                foreach ($storeNames as $idx => $name) {
                    $row["store[{$idx}]"] = $name; // common_1
                    $row["store_name[{$idx}]"] = $name; // fuji_export
                }

                // posting areas
                $row['posting_area'] = $postingAreaNames;
                foreach ($postingAreaNames as $idx => $v) {
                    $row["posting_area[{$idx}]"] = $v;
                }

                // invoices
                $row['invoice_no'] = $invoiceNos;
                foreach ($invoiceNos as $idx => $v) {
                    $row["invoice_no[{$idx}]"] = $v;
                }

                // products: base arrays + bracket keys (ALL related columns)
                // Step 1: Collect all unique keys from products
                $allProductKeys = [];
                foreach ($products as $p) {
                    $allProductKeys = array_merge($allProductKeys, array_keys($p));
                }
                $allProductKeys = array_unique($allProductKeys);

                // Step 2: Output each key as base array + bracket keys
                foreach ($allProductKeys as $key) {
                    $row[$key] = array_map(fn ($x) => $x[$key] ?? null, $products);

                    // Also output bracket notation for each product
                    foreach ($products as $idx => $p) {
                        $row["{$key}[{$idx}]"] = $p[$key] ?? null;
                    }
                }

                // --- tenantDefine items ---
                if (! empty($o->tenantDefine)) {
                    for ($n = 1; $n <= 100; $n++) {
                        $tdKey = 'item_'.$n;
                        if (isset($o->tenantDefine->$tdKey) && $o->tenantDefine->$tdKey !== null && $o->tenantDefine->$tdKey !== '') {
                            // The import stores item_X in db, but export pattern expects items[N-1] if dynamic
                            $row['items['.($n - 1).']'] = $o->tenantDefine->$tdKey;
                        }
                    }
                }

                return $row;
            });
        } catch (Throwable $ex) {
            Log::error($ex);
            log_message($ex);

            return $ex;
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
     * Apply filters for ExpensesOrder list.
     * Mirrors applyOrderFilters() style.
     */
    public function applyExpenseFilters($query, OrderInput $inputs)
    {
        // Restrict to user's product main categories when not ADMIN and user has main categories set
        // (only for PRODUCT-category filtering; expense-category filtering should not be constrained here)
        $allowedMainCatIds = expense_allowed_product_main_category_ids();
        if ($allowedMainCatIds !== null && ! empty($inputs->category_id)) {
            $rawForMain = is_array($inputs->category_id) ? $inputs->category_id : [$inputs->category_id];
            $tokForMain = $this->normalizeExpenseCategoryTokens($rawForMain);
            if (! empty($tokForMain['leaf']) || ! empty($tokForMain['parent']) || ! empty($tokForMain['main'])) {
                $query->whereIn('product_main_category_id', $allowedMainCatIds);
            }
        }

        if (! empty($inputs->accounting_target_month)) {
            $target = (string) $inputs->accounting_target_month;

            $query->whereHas('invoices', function ($q) use ($target) {
                $q->where('del_flag', false)->where('accounting_target_month', $target);
            });
        }
        // -------------------------------------------------
        // Store / Group / Area Filter
        // -------------------------------------------------
        $user = current_user();
        $filters = (array) ($inputs->filters ?? []);

        // 1) User assigned stores (restriction scope)
        $userStoreIds = collect();
        if ($user && $user->stores()->exists()) {
            $userStoreIds = $user
                ->stores()
                ->with('store')
                ->get()
                ->map(fn ($s) => $s->store->store_id ?? ($s->store_id ?? null))
                ->filter(fn ($v) => filled($v))
                ->unique()
                ->values();
        }

        // 2) Area filter
        $areaIds = collect($filters['areaIds'] ?? ($inputs->area_id ?? ($inputs->area_ids ?? [])))
            ->filter(fn ($v) => filled($v))
            ->unique()
            ->values();

        if ($areaIds->isNotEmpty()) {
            $query->whereHas('expense_has_stores.store', function ($q) use ($areaIds) {
                $q->whereIn('store_area_store_area_id', $areaIds);
            });
        }

        // 3) Store filter
        $storeIds = collect((array) ($inputs->store_id ?? ($filters['storeIds'] ?? [])))
            ->map(fn ($v) => (int) preg_replace('/\D/', '', $v))
            ->filter()
            ->unique()
            ->values();

        // 4) Store group filter
        $groupIds = collect((array) ($inputs->store_group_id ?? ($filters['groupIds'] ?? [])))
            ->map(fn ($v) => (int) preg_replace('/\D/', '', $v))
            ->filter()
            ->unique()
            ->values();

        // 5) Apply Defaults & Final Filter
        // If no explicit filter provided, fallback to user's assigned stores
        if ($storeIds->isEmpty() && $groupIds->isEmpty() && $areaIds->isEmpty() && $userStoreIds->isNotEmpty()) {
            $storeIds = $userStoreIds;
        }

        if ($storeIds->isNotEmpty()) {
            $query->whereHas('expense_has_stores', function ($q) use ($storeIds) {
                $q->whereIn('store_store_id', $storeIds);
            });
        }

        if ($groupIds->isNotEmpty()) {
            $query->whereHas('expense_has_stores.store', function ($q) use ($groupIds) {
                $q->whereIn('store_group_store_group_id', $groupIds);
            });
        }
        // -------------------------------------------------
        // Category filter (Eloquent-safe)
        // -------------------------------------------------
        if (! empty($inputs->category_id)) {
            $raw = is_array($inputs->category_id) ? $inputs->category_id : [$inputs->category_id];

            $tokens = $this->normalizeExpenseCategoryTokens($raw);

            $query->where(function ($q) use ($tokens) {
                // EC_ → expense.expense_category_expense_category_id (header-level)
                if (! empty($tokens['expense_category'])) {
                    $q->whereIn('expense_category_expense_category_id', $tokens['expense_category']);
                }

                // MAIN_P_ → expense.product_main_category_id (Header Check - OPTIONAL: keep or remove. If unreliable, rely on product check below)
                // if (! empty($tokens['main'])) {
                //    $q->whereIn('product_main_category_id', $tokens['main']);
                // }

                // P_ / numeric / MAIN_P_ → must exist in expense_has_product snapshot
                if (! empty($tokens['parent']) || ! empty($tokens['leaf']) || ! empty($tokens['main'])) {
                    $mainChildIds = [];
                    if (! empty($tokens['main'])) {
                        $mainChildIds = Category::whereIn('product_main_category_id', $tokens['main'])
                            ->pluck('category_id')
                            ->all();
                    }

                    $categoryIds = array_merge(
                        $tokens['leaf'],
                        $this->expandCategoryTree($tokens['parent'] ?? []),
                        $mainChildIds
                    );

                    if (! empty($categoryIds)) {
                        $q->where(function ($w) use ($categoryIds) {
                            $w->whereHas('categories', fn ($qq) => $qq->whereIn('category_id', $categoryIds))->orWhereHas(
                                'products',
                                function ($qq) use ($categoryIds) {
                                    $this->whereExpenseHasProductMatchesCategoryIds($qq, $categoryIds);
                                },
                            );
                        });
                    }
                }
            });
        }

        // sorting
        $sortField = $inputs->sort_by ?? 'created_at';
        $sortOrder = $inputs->sort_order ?? 'desc';
        $allowedSortFields = ['created_at', 'updated_at', 'expense_id'];

        if (in_array($sortField, $allowedSortFields, true)) {
            $query->orderBy($sortField, $sortOrder);
        }

        return $query;
    }

    private function normalizeExpenseCategoryTokens(array $raw): array
    {
        $main = [];
        $parent = [];
        $leaf = [];
        $expenseCategory = [];

        foreach ($raw as $v) {
            if (! $v) {
                continue;
            }

            if (preg_match('/^MAIN_P_(\d+)$/', $v, $m)) {
                $main[] = (int) $m[1];
            } elseif (preg_match('/^P_(\d+)$/', $v, $m)) {
                $parent[] = (int) $m[1];
            } elseif (preg_match('/^C_(\d+)$/', (string) $v, $m)) {
                $parent[] = (int) $m[1];
            } elseif (preg_match('/^EC_(\d+)$/', (string) $v, $m)) {
                $expenseCategory[] = (int) $m[1];
            } elseif (ctype_digit((string) $v)) {
                $leaf[] = (int) $v;
            }
        }

        return [
            'main' => array_unique($main),
            'parent' => array_unique($parent),
            'leaf' => array_unique($leaf),
            'expense_category' => array_unique($expenseCategory),
        ];
    }

    private function expandCategoryTree(array $rootIds): array
    {
        if (! $rootIds) {
            return [];
        }

        $all = [];
        $queue = $rootIds;

        while ($queue) {
            $ids = array_unique($queue);
            $queue = [];

            foreach ($ids as $id) {
                $all[$id] = true;
            }

            $children = CategoryRelations::query()
                ->whereIn('parent_category_id', $ids)
                ->where('del_flag', 0)
                ->pluck('category_id')
                ->all();

            foreach ($children as $cid) {
                if (! isset($all[$cid])) {
                    $queue[] = $cid;
                }
            }
        }

        return array_keys($all);
    }

    /**
     * Normalize cached product index payload (array from ProductRepository::index toArray()) to a Collection.
     * Shape is either paginator metadata with a `data` list or a plain list of product rows.
     */
    private function normalizeProductIndexRowsToCollection(mixed $raw): Collection
    {
        if ($raw instanceof Collection) {
            return $raw->values();
        }

        if (! is_array($raw)) {
            return collect();
        }

        if (isset($raw['data']) && is_array($raw['data'])) {
            return collect($raw['data'])->values();
        }

        return collect($raw)->values();
    }

    public function calculate_product_expenses_by_invoice_months(OrderInput $inputs): array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $phpMax = (int) ini_get('max_execution_time');
        if ($phpMax > 0 && $phpMax < 120) {
            set_time_limit(120);
        }

        // =========================
        // 0) Resolve date range (day supported)
        // =========================
        $fromDate = $inputs->from ? Carbon::parse($inputs->from) : now()->startOfMonth();
        $toDate = $inputs->to ? Carbon::parse($inputs->to) : now()->endOfMonth();

        if ($fromDate->gt($toDate)) {
            [$fromDate, $toDate] = [$toDate->copy(), $fromDate->copy()];
        }

        $fromKey = $fromDate->format('Y-m-d');
        $toKey = $toDate->format('Y-m-d');

        // =========================
        // 1) Resolve supplier_keys from permissions
        // =========================
        $permissions = current_user()->getAllPermissions();

        $supplierKeys = $permissions
            ->pluck('name')
            ->filter(fn ($name) => is_string($name) && str_starts_with($name, Supplier::$prefix))
            ->map(fn ($v) => trim(Str::squish((string) $v)))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $tenant = current_tenant() ?? 'default';
        $userId = (int) (current_user()->user_id ?? (current_user()->id ?? 0));

        // ✅ NEW: supplier_id filter from request (single)
        $supplierId = current_user()->supplier_supplier_id;
        // if (isset($inputs->supplier_id) && $inputs->supplier_id !== '' && is_numeric($inputs->supplier_id)) {
        //   $supplierId = (int) $inputs->supplier_id;
        //   if ($supplierId <= 0)
        //     $supplierId = null;
        // }

        // =========================
        // 2) Pagination + sort normalize
        // =========================
        $page = (int) ($inputs->page ?? 1);
        if ($page < 1) {
            $page = 1;
        }

        // per_page: 'all' | 0 | int
        $perPageRaw = $inputs->per_page ?? ($inputs->perPage ?? 50);
        $perPage = 50;

        if ($perPageRaw === 'all') {
            $perPage = 0;
        } elseif (is_numeric($perPageRaw)) {
            $perPage = (int) $perPageRaw;
            if ($perPage < 0) {
                $perPage = 50;
            }
        }

        $sortOrder = strtolower((string) ($inputs->sort_order ?? 'desc'));
        $sortOrder = in_array($sortOrder, ['asc', 'desc'], true) ? $sortOrder : 'desc';

        // =========================
        // 2.5) Category token normalize (from frontend)
        // =========================
        $categoryToken = null;

        if (isset($inputs->category) && $inputs->category !== '') {
            $categoryToken = trim((string) $inputs->category);
        } elseif (isset($inputs->category_id) && $inputs->category_id !== '') {
            $categoryToken = trim((string) $inputs->category_id);
        }

        $tokens = $this->normalizeExpenseCategoryTokens([$categoryToken]);

        // =========================
        // 2.8) Top N (Rank) mode
        // =========================
        $topN = (int) ($inputs->top_n ?? 0);
        if ($topN < 0) {
            $topN = 0;
        }

        $metricKey = (string) ($inputs->metric ?? 'total_with_tax');
        $allowedMetricKeys = ['total_with_tax', 'accounted_total_price', 'quantity', 'lots', 'tax_amount'];
        if (! in_array($metricKey, $allowedMetricKeys, true)) {
            $metricKey = 'total_with_tax';
        }

        $metricOrder = strtolower((string) ($inputs->metric_order ?? 'desc'));
        $metricOrder = in_array($metricOrder, ['asc', 'desc'], true) ? $metricOrder : 'desc';

        // =========================
        // 3) Cache key
        // =========================
        $keyPayload = [
            'tenant' => $tenant,
            'user' => $userId,
            'from' => $fromKey,
            'to' => $toKey,
            'supplier_keys' => $supplierKeys->all(),
            'supplier_id' => $supplierId, // ✅ add
            'sort_order' => $sortOrder,
            'category_token' => $categoryToken,
            'category_tokens' => $tokens,
        ];

        $cacheKey = "{$tenant}:expense:invoice_months:product_expenses:v5:".sha1(json_encode($keyPayload));

        // =========================
        // 4) Build FULL rows + ALL totals (cached)
        // =========================
        $cached = ExpenseCategoryCache::remember($cacheKey, function () use (
            $supplierKeys,
            $supplierId,
            $fromDate,
            $toDate,
            $sortOrder,
            $tokens,
        ) {
            // ---- Load products user can see (permission supplier_keys)
            $pInput = new ProductInput;
            $pInput->lite_catalog_query = true;
            if ($supplierKeys->isNotEmpty()) {
                $pInput->supplier_keys = $supplierKeys->toArray();
            }
            $pInput->per_page = 'all';

            $rawProducts = $this->productService->index($pInput);

            if ($rawProducts instanceof Throwable) {
                return [
                    'rows' => [],
                    'totals_all' => [
                        'quantity' => 0,
                        'lots' => 0,
                        'accounted_total_price' => 0,
                        'tax_amount' => 0,
                        'total_with_tax' => 0,
                    ],
                ];
            }

            // ProductRepository::index returns toArray() (plain array): paginator shape ['data' => ...] or list of product rows.
            $products = $this->normalizeProductIndexRowsToCollection($rawProducts);

            // ✅ Apply supplier_id filter using "all products filtered by supplier_id"
            if ($supplierId) {
                $products = $products
                    ->filter(function ($p) use ($supplierId) {
                        $sid = data_get($p, 'supplier_supplier_id') ?? data_get($p, 'supplier_id');

                        return is_numeric($sid) && (int) $sid === $supplierId;
                    })
                    ->values();
            }

            $productIds = $products
                ->pluck('product_id')
                ->map(fn ($v) => is_numeric($v) ? (int) $v : null)
                ->filter()
                ->unique()
                ->values()
                ->all();

            if (empty($productIds)) {
                return [
                    'rows' => [],
                    'totals_all' => [
                        'quantity' => 0,
                        'lots' => 0,
                        'accounted_total_price' => 0,
                        'tax_amount' => 0,
                        'total_with_tax' => 0,
                    ],
                ];
            }

            // product_id => product_name
            $productNameMap = $products
                ->pluck('product_name', 'product_id')
                ->mapWithKeys(function ($name, $id) {
                    $id = is_numeric($id) ? (int) $id : 0;
                    if ($id <= 0) {
                        return [];
                    }

                    return [$id => $name ?? null];
                })
                ->all();

            // ---- Base filter for ExpenseSupplier (same filters used everywhere)
            $baseExpense = ExpenseSupplier::query()
                ->whereBetween('accounting_date', [$fromDate, $toDate])
                ->whereIn('product_product_id', $productIds);

            // MAIN_ => product main category
            if (! empty($tokens['main'])) {
                // If ExpenseSupplier does NOT have snapshot product_main_category_id:
                $baseExpense->whereHas('category1', fn ($qq) => $qq->whereIn('product_main_category_id', $tokens['main']));
            }

            // P_ or numeric => category tree filter
            if (! empty($tokens['parent']) || ! empty($tokens['leaf'])) {
                $categoryIds = array_merge($tokens['leaf'], $this->expandCategoryTree($tokens['parent'] ?? []));
                $categoryIds = array_values(array_unique(array_filter($categoryIds)));

                if (! empty($categoryIds)) {
                    $baseExpense->where(function ($w) use ($categoryIds) {
                        // snapshot column
                        $w->whereIn('category_id_1', $categoryIds);

                        // If you have category_id_1..category_id_5, use ORs instead:
                        // foreach (range(1,5) as $i) $w->orWhereIn("category_id_{$i}", $categoryIds);
                    });
                }
            }

            // ✅ 4-A) ALL totals via ONE SUM query (THIS is what you asked for)
            $t = (clone $baseExpense)
                ->selectRaw('COALESCE(SUM(quantity), 0)              AS total_quantity')
                ->selectRaw('COALESCE(SUM(lots), 0)                  AS total_lots')
                ->selectRaw('COALESCE(SUM(accounted_total_price), 0) AS total_accounted_total_price')
                ->selectRaw('COALESCE(SUM(tax_amount), 0)            AS total_tax_amount')
                ->first();

            $allAccounted = (int) ($t->total_accounted_total_price ?? 0);
            $allTax = (int) ($t->total_tax_amount ?? 0);

            $totalsAll = [
                'quantity' => (int) ($t->total_quantity ?? 0),
                'lots' => (int) ($t->total_lots ?? 0),
                'accounted_total_price' => $allAccounted,
                'tax_amount' => $allTax,
                'total_with_tax' => (int) ($allAccounted + $allTax),
            ];

            // ✅ 4-B) Per-product aggregation (groupBy)
            $expenseAgg = (clone $baseExpense)
                ->selectRaw(
                    '
        product_product_id,

        MAX(size)                  AS size,
        MAX(material)              AS material,

        MAX(category_id_1)         AS category_id_1,
        MAX(category_name_1)       AS category_name_1,

        MAX(supplier_supplier_id)  AS supplier_supplier_id,
        MAX(supplier_name)         AS supplier_name,

        COALESCE(SUM(quantity), 0)               AS total_quantity,
        COALESCE(SUM(lots), 0)                   AS total_lots,
        COALESCE(SUM(accounted_total_price), 0)  AS total_accounted_total_price,
        COALESCE(SUM(tax_amount), 0)             AS total_tax_amount
      ',
                )
                ->groupBy('product_product_id')
                ->orderBy('product_product_id', $sortOrder)
                ->get()
                ->keyBy('product_product_id');

            // Sort ids like DB
            $ids = collect($productIds);
            $ids = $sortOrder === 'desc' ? $ids->sortDesc() : $ids->sort();

            // Zero-fill rows
            $rows = $ids
                ->values()
                ->map(function (int $pid) use ($expenseAgg, $productNameMap) {
                    $r = $expenseAgg->get($pid);

                    $accounted = (int) ($r->total_accounted_total_price ?? 0);
                    $tax = (int) ($r->total_tax_amount ?? 0);

                    return [
                        'product_product_id' => $pid,
                        'product_name' => $productNameMap[$pid] ?? null,

                        'size' => $r->size ?? null,
                        'material' => $r->material ?? null,

                        'category_id_1' => $r->category_id_1 ?? null,
                        'category_name_1' => $r->category_name_1 ?? null,

                        'supplier_supplier_id' => $r->supplier_supplier_id ?? null,
                        'supplier_name' => $r->supplier_name ?? null,

                        'quantity' => (int) ($r->total_quantity ?? 0),
                        'lots' => (int) ($r->total_lots ?? 0),
                        'accounted_total_price' => $accounted,
                        'tax_amount' => $tax,
                        'total_with_tax' => (int) ($accounted + $tax),
                    ];
                })
                ->all();

            return [
                'rows' => $rows,
                'totals_all' => $totalsAll,
            ];
        });

        $allRows = $cached['rows'] ?? [];
        $totalsAll = $cached['totals_all'] ?? [
            'quantity' => 0,
            'lots' => 0,
            'accounted_total_price' => 0,
            'tax_amount' => 0,
            'total_with_tax' => 0,
        ];

        // =========================
        // 4.5) Rank rows (Top N)
        // =========================
        $rankRows = null;
        if ($topN > 0) {
            $sorted = $allRows;

            usort($sorted, function ($a, $b) use ($metricKey, $metricOrder) {
                $av = (int) ($a[$metricKey] ?? 0);
                $bv = (int) ($b[$metricKey] ?? 0);

                if ($av === $bv) {
                    return (int) ($a['product_product_id'] ?? 0) <=> (int) ($b['product_product_id'] ?? 0);
                }

                return $metricOrder === 'asc' ? $av <=> $bv : $bv <=> $av;
            });

            $rankRows = array_slice($sorted, 0, $topN);

            foreach ($rankRows as $i => $r) {
                $rankRows[$i]['rank'] = $i + 1;
            }
        }

        // =========================
        // 6) Decide output rows
        // =========================
        $totalAll = count($allRows);

        if ($topN > 0) {
            $pageRows = $rankRows ?? [];
            $total = count($pageRows);
            $page = 1;
            $lastPage = 1;
            $perPage = $topN;
        } else {
            $total = $totalAll;

            if ($perPage === 0) {
                $pageRows = $allRows;
                $lastPage = 1;
                $page = 1;
            } else {
                $lastPage = (int) ceil(max($total, 1) / $perPage);
                if ($page > $lastPage) {
                    $page = $lastPage;
                }

                $offset = ($page - 1) * $perPage;
                $pageRows = array_slice($allRows, $offset, $perPage);
            }
        }

        // =========================
        // 7) Metrics (PAGE) - quick sum in PHP (page is small)
        // =========================
        $metricsPage = [
            'quantity' => 0,
            'lots' => 0,
            'accounted_total_price' => 0,
            'tax_amount' => 0,
            'total_with_tax' => 0,
        ];

        foreach ($pageRows as $r) {
            $metricsPage['quantity'] += (int) ($r['quantity'] ?? 0);
            $metricsPage['lots'] += (int) ($r['lots'] ?? 0);
            $metricsPage['accounted_total_price'] += (int) ($r['accounted_total_price'] ?? 0);
            $metricsPage['tax_amount'] += (int) ($r['tax_amount'] ?? 0);
            $metricsPage['total_with_tax'] += (int) ($r['total_with_tax'] ?? 0);
        }

        // =========================
        // 8) Return API-friendly shape
        // =========================
        return [
            'rows' => $pageRows,
            'meta' => [
                'page' => $page,
                'per_page' => $perPage === 0 ? 'all' : $perPage,
                'total' => $total,
                'last_page' => $perPage === 0 ? 1 : $lastPage,
                'from' => $fromKey,
                'to' => $toKey,
                'sort_order' => $sortOrder,

                // ✅ supplier filter for UI/debug
                'supplier_id' => $supplierId,

                // rank mode params
                'top_n' => $topN > 0 ? $topN : null,
                'metric' => $topN > 0 ? $metricKey : null,
                'metric_order' => $topN > 0 ? $metricOrder : null,
            ],
            'metrics' => [
                // ✅ ALL totals come from DB SUM (what you asked)
                'all' => $totalsAll,

                // Page totals
                'page' => $metricsPage,

                // Optional: explicitly expose top totals when topN mode
                'top' => $topN > 0 ? $metricsPage : null,
            ],
        ];
    }

    public function calculate_product_expenses_monthly_trend_products_by_invoice_months(OrderInput $inputs): array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        // =========================
        // 0) Safety cap (prevents Carbon memory blowups)
        // =========================
        $MAX_MONTHS = 24;

        // =========================
        // 1) Resolve date range (month-based)
        // =========================
        $fromDate = $inputs->from ? Carbon::parse($inputs->from)->startOfMonth() : now()->subMonths(11)->startOfMonth();
        $toDate = $inputs->to ? Carbon::parse($inputs->to)->endOfMonth() : now()->endOfMonth();

        if ($fromDate->gt($toDate)) {
            [$fromDate, $toDate] = [$toDate->copy()->startOfMonth(), $fromDate->copy()->endOfMonth()];
        }

        // ✅ Cap range to MAX_MONTHS to avoid huge loops / memory
        $diffMonths = $fromDate->diffInMonths($toDate);
        if ($diffMonths + 1 > $MAX_MONTHS) {
            // keep "to" and shift "from" forward
            $fromDate = $toDate
                ->copy()
                ->startOfMonth()
                ->subMonths($MAX_MONTHS - 1);
            $diffMonths = $fromDate->diffInMonths($toDate);
        }

        $fromKey = $fromDate->format('Y-m-d');
        $toKey = $toDate->format('Y-m-d');

        // months array for zero-fill (bounded)
        $months = [];
        $monthCount = $diffMonths + 1; // <= MAX_MONTHS
        $startMonth = $fromDate->copy()->startOfMonth();
        for ($i = 0; $i < $monthCount; $i++) {
            $months[] = $startMonth->copy()->addMonths($i)->format('Y-m');
        }

        // =========================
        // 2) Supplier permission filter
        // =========================
        $permissions = current_user()->getAllPermissions();
        $supplierKeys = $permissions
            ->pluck('name')
            ->filter(fn ($name) => is_string($name) && str_starts_with($name, Supplier::$prefix))
            ->map(fn ($v) => trim(Str::squish((string) $v)))
            ->filter()
            ->unique()
            ->values();

        $supplierId = current_user()->supplier_supplier_id ?? null;

        // =========================
        // 3) Category token normalize
        // =========================
        $categoryToken = null;
        if (isset($inputs->category) && $inputs->category !== '') {
            $categoryToken = trim((string) $inputs->category);
        } elseif (isset($inputs->category_id) && $inputs->category_id !== '') {
            $categoryToken = trim((string) $inputs->category_id);
        }
        $tokens = $this->normalizeExpenseCategoryTokens([$categoryToken]);

        // =========================
        // 4) Metric select
        // =========================
        $metricKey = (string) ($inputs->metric ?? 'total_with_tax');
        $allowedMetricKeys = ['total_with_tax', 'accounted_total_price', 'quantity', 'lots', 'tax_amount'];
        if (! in_array($metricKey, $allowedMetricKeys, true)) {
            $metricKey = 'total_with_tax';
        }

        // =========================
        // 5) Product selection mode
        // =========================
        $productIds = collect((array) ($inputs->product_ids ?? []))
            ->map(fn ($v) => is_numeric($v) ? (int) $v : null)
            ->filter()
            ->unique()
            ->values();

        $topN = (int) ($inputs->top_n ?? 10);
        if ($topN < 1) {
            $topN = 10;
        }

        // =========================
        // 6) Cache key
        // =========================
        $tenant = current_tenant() ?? 'default';
        $userId = (int) (current_user()->user_id ?? (current_user()->id ?? 0));

        $cacheKey =
          "{$tenant}:expense:invoice_months:monthly_trend_products:v3:".
          sha1(
              json_encode([
                  'tenant' => $tenant,
                  'user' => $userId,
                  'from' => $fromKey,
                  'to' => $toKey,
                  'supplier_keys' => $supplierKeys->all(),
                  'supplier_id' => $supplierId,
                  'category_token' => $categoryToken,
                  'tokens' => $tokens,
                  'metric' => $metricKey,
                  'product_ids' => $productIds->all(),
                  'top_n' => $topN,
                  'max_months' => $MAX_MONTHS,
              ]),
          );

        return ExpenseCategoryCache::remember($cacheKey, function () use (
            $fromDate,
            $toDate,
            $months,
            $supplierId,
            $tokens,
            $metricKey,
            $productIds,
            $topN,
        ) {
            // =====================================================================
            // A) Visible product IDs (minimal query)
            // =====================================================================
            $visibleProductsQ = Product::query()->select(['product_id']);

            // If your permission keys map to supplier visibility, apply it here (schema-specific).
            // Example:
            // if ($supplierKeys->isNotEmpty()) {
            //   $visibleProductsQ->whereIn('supplier_key', $supplierKeys->all());
            // }

            if ($supplierId) {
                $visibleProductsQ->where(function ($q) use ($supplierId) {
                    $q->where('supplier_supplier_id', (int) $supplierId);
                });
            }

            if ($productIds->isNotEmpty()) {
                $visibleProductsQ->whereIn('product_id', $productIds->all());
            }

            $visibleProductIds = $visibleProductsQ
                ->pluck('product_id')
                ->map(fn ($v) => is_numeric($v) ? (int) $v : null)
                ->filter()
                ->unique()
                ->values();

            if ($visibleProductIds->isEmpty()) {
                return ['months' => $months, 'series' => [], 'meta' => ['metric' => $metricKey]];
            }

            // =====================================================================
            // B) Base ExpenseSupplier query
            // =====================================================================
            $base = ExpenseSupplier::query()
                ->whereBetween('accounting_date', [$fromDate, $toDate])
                ->whereIn('product_product_id', $visibleProductIds->all());

            if (! empty($tokens['main'])) {
                if (Schema::hasColumn((new ExpenseSupplier)->getTable(), 'product_main_category_id')) {
                    $base->whereIn('product_main_category_id', $tokens['main']);
                } else {
                    $base->whereHas('category1', fn ($qq) => $qq->whereIn('product_main_category_id', $tokens['main']));
                }
            }

            if (! empty($tokens['parent']) || ! empty($tokens['leaf'])) {
                $categoryIds = array_merge($tokens['leaf'], $this->expandCategoryTree($tokens['parent'] ?? []));
                $categoryIds = array_values(array_unique(array_filter($categoryIds)));
                if (! empty($categoryIds)) {
                    $base->whereIn('category_id_1', $categoryIds);
                }
            }

            // =====================================================================
            // C) Choose selected product IDs (TopN in SQL)
            // =====================================================================
            if ($productIds->isNotEmpty()) {
                $selectedIds = $visibleProductIds->all();
            } else {
                $metricExpr = match ($metricKey) {
                    'quantity' => 'COALESCE(SUM(quantity),0)',
                    'lots' => 'COALESCE(SUM(lots),0)',
                    'accounted_total_price' => 'COALESCE(SUM(accounted_total_price),0)',
                    'tax_amount' => 'COALESCE(SUM(tax_amount),0)',
                    default => '(COALESCE(SUM(accounted_total_price),0) + COALESCE(SUM(tax_amount),0))',
                };

                $selectedIds = (clone $base)
                    ->selectRaw('product_product_id AS product_id')
                    ->groupBy('product_id')
                    ->orderByRaw($metricExpr.' DESC')
                    ->limit($topN)
                    ->pluck('product_id')
                    ->map(fn ($v) => is_numeric($v) ? (int) $v : null)
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                if (empty($selectedIds)) {
                    return ['months' => $months, 'series' => [], 'meta' => ['metric' => $metricKey, 'top_n' => $topN]];
                }
            }

            // =====================================================================
            // D) Product name map ONLY for selected IDs
            // =====================================================================
            $productNameMap = Product::query()
                ->whereIn('product_id', $selectedIds)
                ->pluck('product_name', 'product_id')
                ->mapWithKeys(function ($name, $id) {
                    $id = is_numeric($id) ? (int) $id : 0;

                    return $id > 0 ? [$id => $name ?? null] : [];
                })
                ->all();

            // =====================================================================
            // E) Month + product aggregation
            // =====================================================================
            $rows = (clone $base)
                ->whereIn('product_product_id', $selectedIds)
                ->selectRaw("to_char(date_trunc('month', accounting_date), 'YYYY-MM') AS ym")
                ->selectRaw('product_product_id AS product_id')
                ->selectRaw('COALESCE(SUM(quantity), 0)               AS sum_quantity')
                ->selectRaw('COALESCE(SUM(lots), 0)                   AS sum_lots')
                ->selectRaw('COALESCE(SUM(accounted_total_price), 0)  AS sum_accounted')
                ->selectRaw('COALESCE(SUM(tax_amount), 0)             AS sum_tax')
                ->groupBy('ym', 'product_id')
                ->orderBy('ym', 'asc')
                ->get();

            $byProduct = [];
            foreach ($rows as $r) {
                $pid = (int) ($r->product_id ?? 0);
                if ($pid <= 0) {
                    continue;
                }

                $ym = (string) ($r->ym ?? '');
                $accounted = (int) ($r->sum_accounted ?? 0);
                $tax = (int) ($r->sum_tax ?? 0);

                $value = match ($metricKey) {
                    'quantity' => (int) ($r->sum_quantity ?? 0),
                    'lots' => (int) ($r->sum_lots ?? 0),
                    'accounted_total_price' => $accounted,
                    'tax_amount' => $tax,
                    default => $accounted + $tax,
                };

                $byProduct[$pid] ??= [];
                $byProduct[$pid][$ym] = $value;
            }

            // Zero-fill series
            $series = [];
            foreach ($selectedIds as $pid) {
                $map = $byProduct[(int) $pid] ?? [];
                $data = [];
                foreach ($months as $ym) {
                    $data[] = (int) ($map[$ym] ?? 0);
                }
                $series[] = [
                    'product_id' => (int) $pid,
                    'product_name' => $productNameMap[(int) $pid] ?? null,
                    'data' => $data,
                ];
            }

            usort($series, function ($a, $b) {
                return array_sum($b['data'] ?? []) <=> array_sum($a['data'] ?? []);
            });

            return [
                'months' => $months,
                'series' => $series,
                'meta' => [
                    'metric' => $metricKey,
                    'top_n' => $productIds->isEmpty() ? $topN : null,
                    'product_ids' => $productIds->isNotEmpty() ? $productIds->all() : null,
                ],
            ];
        });
    }
}
