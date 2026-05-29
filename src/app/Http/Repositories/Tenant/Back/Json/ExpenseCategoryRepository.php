<?php

namespace App\Http\Repositories\Tenant\Back\Json;

use App\Enums\FilenameMap;
use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\ExpenseCategoryInput;
use App\Http\Inputs\OrderInput;
use App\Http\Traits\CalculatesTaxTrait;
use App\Http\Traits\TracksActivityTrait;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\Category;
use App\Models\Tenant\Back\CategoryRelations;
use App\Models\Tenant\Back\ExpenseCategory;
use App\Models\Tenant\Back\ExpenseHasInvoice;
use App\Models\Tenant\Back\ExpenseHasProduct;
use App\Models\Tenant\Back\ExpenseHasStore;
use App\Models\Tenant\Back\ExpensesOrder;
use App\Models\Tenant\Back\ExpensesOrderCategory;
use App\Models\Tenant\Back\ExpensesOrderTenantDefine;
use App\Models\Tenant\Back\Order;
use App\Models\Tenant\Back\Product;
use App\Models\Tenant\Back\ProductCategory;
use App\Models\Tenant\Back\ProductMainCategory;
use App\Models\Tenant\Back\Store;
use App\Models\Tenant\Back\StoreArea;
use App\Models\Tenant\Back\Tax;
use App\Models\Tenant\Back\User;
use App\Support\CategoryCache;
use App\Support\ExpenseCategoryCache;
use App\Support\PerformanceProfiler;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\LazyCollection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseCategoryRepository
{
    use CalculatesTaxTrait;
    use TracksActivityTrait;
    use UtalityTraits;

    /**
     * Retrieve a paginated list of active expense categories with optional search and sorting.
     *
     * @return LengthAwarePaginator|Exception
     */
    public function index(ExpenseCategoryInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            // ===== Normalize inputs =====
            $keyword = trim((string) ($inputs->keyword ?? ''));
            $sortField = $inputs->sort_by ?? 'expense_category_id';
            $sortOrder = strtolower($inputs->sort_order ?? 'asc');
            $sortOrder = $sortOrder === 'desc' ? 'desc' : 'asc';

            $page = (int) ($inputs->page ?? 1);

            // per_page handling (same as Category)
            $defaultPerPage = TenantContext::get(TenantContextKey::SETTINGS->value)['per_page'] ?? 10;
            $perPageRaw = $inputs->per_page ?? $defaultPerPage;
            $perPage = filter_var($perPageRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;

            // ===== Cache key tail (tenant is handled by ExpenseCategoryCache prefix) =====
            $keyTail = sprintf(
                'expense_index:q:%s:sort:%s:%s:page:%d:pp:%d',
                $keyword !== '' ? md5($keyword) : 'none',
                $sortField,
                $sortOrder,
                $page,
                (int) ($perPage ?? 0),
            );

            // ===== Cached execution (like CategoryCache::remember) =====
            return ExpenseCategoryCache::remember($keyTail, function () use ($keyword, $sortField, $sortOrder, $perPage) {
                $query = ExpenseCategory::active()->select([
                    'expense_category_id',
                    'expenses_category_name',
                    // add other columns if needed
                    'created_at',
                    'updated_at',
                    // 'note', etc...
                ]);

                // ---- Search (keyword) ----
                if (! empty($keyword)) {
                    $query->where(function ($q) use ($keyword) {
                        $q->where('expenses_category_name', 'LIKE', "%{$keyword}%");
                        // If you later add code/API fields, you can OR them here as well
                    });
                }

                // ---- Sorting ----
                $allowedSortFields = ['expense_category_id', 'expenses_category_name', 'created_at', 'updated_at'];

                if (in_array($sortField, $allowedSortFields, true)) {
                    $query->orderBy($sortField, $sortOrder);
                }

                // ---- Pagination (same style as category) ----
                if ($perPage) {
                    // Uses Laravel's default page resolver for $page
                    $results = $query->paginate($perPage);
                } else {
                    // No pagination (e.g. for Excel export use-cases)
                    $results = $query->get();
                }

                return $results;
            });

        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Store a newly created expense category.
     *
     * @return array|Exception
     */
    public function store(ExpenseCategoryInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $category = new ExpenseCategory;
            $category->expenses_category_name = $inputs->category_name;
            $category->note = $inputs->note;
            $category->del_flag = ExpenseCategory::STATUS_ACTIVE;
            $category->save();
            // レスポンスデータの作成
            $data = [
                'expense_category_id' => $category->expense_category_id, // 作成したインボイスのIDも返す
            ];
            DB::commit();
            ExpenseCategoryCache::bump();
            $this->addRecentActivity('経費集計カテゴリーを作成しました', [], null, $category);

            return $data;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Display a single expense category by ID.
     *
     * @return ExpenseCategory|Exception
     */
    public function show(ExpenseCategoryInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $keyTail = sprintf('show:id:%s', $id);

            return ExpenseCategoryCache::remember($keyTail, function () use ($id) {
                // If you only want active ones:
                // return ExpenseCategory::active()->findOrFail($id);

                return ExpenseCategory::findOrFail($id);
            });
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Update the specified expense category.
     *
     * @return array|Exception
     */
    public function update(ExpenseCategoryInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $category = ExpenseCategory::findOrFail($id);

            // Update only the fields that are present in the request
            if (! empty($inputs->category_name)) {
                $category->expenses_category_name = $inputs->category_name;
            }
            if (! empty($inputs->note)) {
                $category->note = $inputs->note;
            }
            $category->del_flag = ExpenseCategory::STATUS_ACTIVE;
            $category->save();
            DB::commit();
            ExpenseCategoryCache::bump();
            $data = [
                'expense_category_id' => $id,
            ];
            $this->addRecentActivity('経費集計カテゴリーを更新しました', [], null, $category);

            return $data;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Soft-delete an expense category by setting the del_flag.
     *
     * @return array|Exception
     */
    public function destroy(ExpenseCategoryInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $category = ExpenseCategory::findOrFail($id);
            $category->del_flag = ExpenseCategory::STATUS_DELETED;
            $category->save();
            DB::commit();
            ExpenseCategoryCache::bump();
            $data = [
                'expense_category_id' => $id,
            ];
            $this->addRecentActivity('経費集計カテゴリーを削除しました', [], null, $category);

            return $data;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    public function bulk_import(array $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            $names = array_map(fn (ExpenseCategoryInput $i) => $i->expenses_category_name, $inputs);

            $existing = ExpenseCategory::whereIn('expenses_category_name', $names)->pluck('expenses_category_name')->all();

            $new = [];
            $skipped = [];

            foreach ($inputs as $input) {
                if (in_array($input->expenses_category_name, $existing, true)) {
                    $skipped[] = [
                        'expenses_category_name' => $input->expenses_category_name,
                        'reason' => '経費種別名既に存在しています。',
                    ];
                } else {
                    $new[] = [
                        'expenses_category_name' => $input->expenses_category_name,
                        'note' => $input->note,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }

            if (! empty($new)) {
                ExpenseCategory::insert($new);
                // ★ because insert() skips model events, bump manually
                ExpenseCategoryCache::bump();
            }

            DB::commit();
            $this->addRecentActivity('経費集計カテゴリーをインポートしました');

            return [
                'summary' => [
                    'total' => count($inputs),
                    'inserted' => count($new),
                    'skipped' => count($skipped),
                ],
                'skipped_details' => $skipped,
            ];
        } catch (Exception $ex) {
            DB::rollBack();
            throw $ex;
        }
    }

    /**
     * Export categories with parent/child names as CSV.
     */
    public function exportCsv(ExpenseCategoryInput $inputs): StreamedResponse
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $columnMapping = $this->getColumnMapping(ExpenseCategory::class);
        $csvHeaders = array_keys($columnMapping);

        $categories = ExpenseCategory::active()->get();

        $file_name = FilenameMap::ExpenseCategory->label();
        $headers = [
            // Tell the client this is Shift-JIS CSV
            'Content-Type' => 'text/csv; charset=Shift_JIS',
            // Keep RFC5987 (UTF-8) filename* for safe non-ASCII filenames
            'Content-Disposition' => 'attachment; filename*=UTF-8\'\''.rawurlencode($file_name),
            'Access-Control-Expose-Headers' => 'Content-Disposition',
            'Content-Transfer-Encoding' => 'binary',
        ];
        $this->addRecentActivity('経費集計カテゴリーを書き出しました');

        return Response::stream(
            function () use ($categories, $columnMapping, $csvHeaders) {
                $handle = fopen('php://output', 'w');
                // Convert UTF-8 -> SJIS-win on the fly for everything written to $handle
                stream_filter_append($handle, 'convert.iconv.UTF-8/SJIS-win', STREAM_FILTER_WRITE);
                // If you want CRLF (Excel-friendly), set newlines explicitly:
                $eol = "\r\n";
                // Write header row
                fputcsv($handle, $csvHeaders);
                // Ensure CRLF after fputcsv (it may use LF). Optional:
                // fwrite($handle, $eol);

                foreach ($categories as $category) {
                    $row = [];

                    // Use only the first relation (if multiple exist)

                    foreach ($csvHeaders as $header) {
                        $db_column = $columnMapping[$header] ?? '';

                        $value = match ($db_column) {
                            default => $category->{$db_column} ?? '',
                        };

                        $row[] = $value;
                    }

                    fputcsv($handle, $row);
                }

                fclose($handle);
            },
            200,
            $headers,
        );
    }

    /**
     * Build a stable cache-tail for MonthlyCostByCategory.
     *
     * - Includes from/to (YYYY-MM)
     * - depth (1..5)
     * - category filter (specific IDs or "all")
     * - tax multiplier (for consistency with other cache keys)
     */
    protected function buildMonthlyCostCacheTail(
        ExpenseCategoryInput $inputs,
        CarbonInterface $from,
        CarbonInterface $to,
        int $depth,
    ): string {
        $fromKey = $from->format('Y-m');
        $toKey = $to->format('Y-m');

        $rawCategoryIds = $inputs->category_ids ?? ($inputs->category_id ?? []);
        $rawCategoryIds = is_array($rawCategoryIds) ? $rawCategoryIds : [$rawCategoryIds];
        $rawCategoryIds = array_filter($rawCategoryIds, fn ($v) => filled($v));

        $catPart = 'all';
        if (! empty($rawCategoryIds)) {
            sort($rawCategoryIds);
            $catPart = implode(',', $rawCategoryIds);
        }

        $taxNorm = $this->normalizeTax($this->getTaxModel());

        // stable signature (don’t depend on multiplier)
        $taxKey = implode('|', [
            'id='.(string) ($taxNorm['tax_id'] ?? ''), // may be empty if not present
            'type='.($taxNorm['tax_type'] ?? 'exclusive'),
            'rate='.number_format((float) ($taxNorm['tax_percentage'] ?? 0), 4, '.', ''),
            'mode='.($taxNorm['rounding_mode'] ?? 'round'),
            'unit='.(string) ((int) ($taxNorm['rounding_unit'] ?? 1)),
            'scope='.($taxNorm['apply_scope'] ?? 'line'),
        ]);
        $taxKey = md5($taxKey);
        // ✅ accounting filter key parts
        $closingDay = (int) ($inputs->accounting_closing_day ?? 20);
        $closingDay = max(1, min(28, $closingDay));

        $rule = (string) ($inputs->accounting_rule ?? 'monthly'); // or whatever you use
        $targetMonth = (string) ($inputs->accounting_target_month ?? ''); // optional
        $accountingDate = (string) ($inputs->accounting_date ?? ''); // optional

        return sprintf(
            'monthly_cost_by_category_expenses:from=%s,to=%s,depth=%d,cats=%s,tax=%s,acc_close=%d,acc_rule=%s,acc_tm=%s,acc_date=%s',
            $fromKey,
            $toKey,
            $depth,
            $catPart,
            $taxKey,
            $closingDay,
            $rule !== '' ? md5($rule) : 'none',
            $targetMonth !== '' ? md5($targetMonth) : 'none',
            $accountingDate !== '' ? md5($accountingDate) : 'none',
        );
    }

    /**
     * Generate array of month keys between two dates (inclusive).
     *
     * @param  CarbonInterface  $from
     * @param  CarbonInterface  $to
     * @return string[] e.g. ['2025-01', '2025-02', ...]
     */
    /**
     * Generate months safely (bounded)
     *
     * @return string[] like ["2025-01", ...]
     */
    protected function generateMonthsRange(
        CarbonInterface $startMonth,
        CarbonInterface $endMonth,
        int $maxMonths = 36,
    ): array {
        $start = Carbon::parse($startMonth->format('Y-m-01'))->startOfMonth();
        $end = Carbon::parse($endMonth->format('Y-m-01'))->startOfMonth();

        // normalize
        if ($start->gt($end)) {
            [$start, $end] = [$end, $start];
        }

        $months = [];
        for ($i = 0; $i < $maxMonths; $i++) {
            $m = $start->copy()->addMonthsNoOverflow($i);
            if ($m->gt($end)) {
                break;
            }
            $months[] = $m->format('Y-m');
        }

        return $months;
    }

    public function getMonthlyCostByCategory(ExpenseCategoryInput $inputs): array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        log_message('START getMonthlyCostByCategory', $inputs->toArray());

        $requested = (string) ($inputs->mode ?? 'category');
        $modeForSummary = $requested === 'parent_category' ? 'parent_category' : 'category';

        // Use the same source query path as pie/table summary (summarizeWithCache),
        // only pivoted across months for trend graph.
        return $this->buildMonthlyTrendFromSummary($inputs, $modeForSummary);

        // --------------------------------------------------
        // Mode (category(combined) | expense_category | parent | child | parent_category)
        // --------------------------------------------------
        $mode = in_array($inputs->mode, ['category', 'expense_category', 'child', 'parent', 'parent_category'], true)
            ? $inputs->mode
            : 'parent';
        if ($mode === 'child') {
            $mode = 'child';
        }
        if (! in_array($mode, ['category', 'expense_category', 'child', 'parent', 'parent_category'], true)) {
            $mode = 'parent';
        }

        // --------------------------------------------------
        // Date range -> MONTH WINDOW (YYYY-MM keys)
        // --------------------------------------------------
        $MAX_MONTHS = 24;

        // Get cutoff day (default 20)
        $cutoffDay = (int) (TenantContext::get(TenantContextKey::DASHBOARD_CUT_OFF_DAY->value) ?? 20);
        $today = now();
        $referenceMonth = $today->day >= $cutoffDay ? $today->copy()->addMonth() : $today;

        $from = $inputs->from ? Carbon::parse($inputs->from)->startOfMonth() : $referenceMonth->copy()->subMonths(11)->startOfMonth();
        $to = $inputs->to ? Carbon::parse($inputs->to)->endOfMonth() : $referenceMonth->copy()->endOfMonth();

        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfMonth(), $from->copy()->endOfMonth()];
        }

        $months = $this->generateMonthsRange($from->copy()->startOfMonth(), $to->copy()->startOfMonth(), $MAX_MONTHS);

        // ✅ If accounting_target_month exists, ALWAYS include it in months
        // (keep your current behavior)
        $targetMonth = null;

        if (filled($targetMonth) && ! in_array($targetMonth, $months, true)) {
            $mStart = Carbon::parse($months[0].'-01')->startOfMonth();
            $mEnd = Carbon::parse($months[count($months) - 1].'-01')->startOfMonth();
            $t = Carbon::parse($targetMonth.'-01')->startOfMonth();

            $newStart = $mStart->copy();
            $newEnd = $mEnd->copy();
            if ($t->lt($newStart)) {
                $newStart = $t->copy();
            }
            if ($t->gt($newEnd)) {
                $newEnd = $t->copy();
            }

            $months = $this->generateMonthsRange($newStart, $newEnd, $MAX_MONTHS);

            if (! in_array($targetMonth, $months, true)) {
                $months[count($months) - 1] = $targetMonth;
                $months = array_values(array_unique($months));
                sort($months);
            }
        }

        if (empty($months)) {
            return [
                'months' => [],
                'series' => [],
                'groups' => [],
                'mode' => $mode,
                'items' => [],
            ];
        }

        $monthStart = $months[0];
        $monthEnd = $months[count($months) - 1];

        log_message('month_window', [
            'months_count' => count($months),
            'month_start' => $monthStart,
            'month_end' => $monthEnd,
            'targetMonth' => $targetMonth,
        ]);

        // --------------------------------------------------
        // Charts: sum header total_cost only (no display-tax pass on aggregates).
        // --------------------------------------------------
        $calcField = 'total_cost';
        $taxNorm = $this->getDefaultTaxNorm();
        $shouldApplyTax = false;

        $amountExpr = $this->resolveThirdAmountExpressionSafe($calcField, true);
        $monthKeyExpr = $this->effectiveAccountingMonthExpr();

        // --------------------------------------------------
        // ✅ Cache tail (same style as you requested)
        // --------------------------------------------------
        $tail = implode(':', [
            'monthly_cost_by_category',
            'mode='.$mode,
            'calc='.$calcField,
            'month_start='.$monthStart,
            'month_end='.$monthEnd,
            'target='.($targetMonth ?? 'null'),
            'taxNorm'.md5(json_encode($taxNorm, JSON_UNESCAPED_UNICODE)),
            'hash='.md5(json_encode($inputs->toArray(), JSON_UNESCAPED_UNICODE)),
        ]);

        return ExpenseCategoryCache::remember($tail, function () use (
            $inputs,
            $mode,
            $months,
            $shouldApplyTax,
            $amountExpr,
            $monthKeyExpr,
            $taxNorm,
        ) {
            // --------------------------------------------------
            // Base query (JOIN-based)
            // --------------------------------------------------
            $base = $this->buildThirdPartyBaseQuery($inputs);
            // Use the same strict invoice-month join/filter path as summary API.
            $base = $this->applyInvoiceAccountingMonthFilter($base, $inputs);

            // ==================================================
            // MODE: CATEGORY (combined) → product parent + expense category
            // ==================================================
            if ($mode === 'category') {
                $bucket = [];
                $items = [];

                // ------------------------------
                // A) Product categories (PARENT rollup)
                // ------------------------------
                $parents = Category::query()
                    ->where('del_flag', Category::STATUS_ACTIVE)
                    ->whereIn(
                        'category_id',
                        CategoryRelations::query()
                            ->select('parent_category_id')
                            ->where('parent_category_id', '>', 0)
                            ->where('del_flag', false)
                            ->distinct(),
                    )
                    ->orderBy('category_name')
                    ->get(['category_id', 'category_name']);

                $parentToEffectiveIds = [];
                foreach ($parents as $p) {
                    $pid = (int) $p->category_id;
                    $children = $this->expandCategoryTree([$pid]);
                    $parentToEffectiveIds[$pid] = array_values(array_unique(array_merge([$pid], $children)));
                }

                foreach ($parents as $p) {
                    $pid = (int) $p->category_id;
                    $effectiveIds = $parentToEffectiveIds[$pid] ?? [$pid];

                    $key = "product_parent_{$pid}";
                    $items[] = [
                        'id' => $pid,
                        'key' => $key,
                        'kind' => 'product_parent',
                        'name' => '商品: '.(string) $p->category_name,
                    ];

                    $rows = (clone $base)
                        ->where(function ($q) use ($effectiveIds) {
                            foreach (range(1, 5) as $i) {
                                $q->orWhereIn("ehp.category_{$i}", $effectiveIds);
                            }
                            $q->orWhereIn('toec.category_id', $effectiveIds);
                        })
                        ->selectRaw(
                            "
              {$monthKeyExpr} as month_key,
              SUM({$amountExpr}) as monthly_total_cost
            ",
                        )
                        ->groupBy(DB::raw($monthKeyExpr))
                        ->get();

                    foreach ($rows as $r) {
                        $mk = trim((string) $r->month_key);
                        if (! in_array($mk, $months, true)) {
                            continue;
                        }
                        $amt = (float) $r->monthly_total_cost;
                        $amt = $this->applyDisplayTaxToAggregatedAmount($amt, $taxNorm, $shouldApplyTax);
                        $bucket[$key][$mk] = ($bucket[$key][$mk] ?? 0) + $amt;
                    }
                }

                // ------------------------------
                // B) Expense categories (flat)
                // ------------------------------
                $names = ExpenseCategory::query()
                    ->active()
                    ->orderBy('expenses_category_name')
                    ->pluck('expenses_category_name', 'expense_category_id')
                    ->all();

                // Prefer linked expense_category_id (toec) because imports often populate the pivot,
                // while header expense_category_expense_category_id may remain NULL.
                $keyExpr = 'COALESCE(toec.expense_category_id, tpo.expense_category_expense_category_id, 0)';
                $rows = (clone $base)
                    ->selectRaw(
                        "
            {$monthKeyExpr} as month_key,
            ({$keyExpr})::int as k,
            SUM({$amountExpr}) as monthly_total_cost
          ",
                    )
                    ->groupBy(DB::raw($monthKeyExpr), DB::raw("({$keyExpr})::int"))
                    ->get();

                $seenExpenseIds = [];
                foreach ($rows as $r) {
                    $cid = (int) $r->k;
                    $mk = trim((string) $r->month_key);
                    if (! in_array($mk, $months, true)) {
                        continue;
                    }
                    $amt = (float) $r->monthly_total_cost;
                    $amt = $this->applyDisplayTaxToAggregatedAmount($amt, $taxNorm, $shouldApplyTax);

                    $key = "expense_category_{$cid}";
                    $bucket[$key][$mk] = ($bucket[$key][$mk] ?? 0) + $amt;
                    $seenExpenseIds[$cid] = true;
                }

                $expenseIds = array_keys($seenExpenseIds);
                sort($expenseIds);
                foreach ($expenseIds as $cid) {
                    $key = "expense_category_{$cid}";
                    $items[] = [
                        'id' => (int) $cid,
                        'key' => $key,
                        'kind' => 'expense_category',
                        'name' => '経費: '.($cid === 0 ? '未設定' : ($names[$cid] ?? "Unknown({$cid})")),
                    ];
                }

                // ------------------------------
                // Build series + groups
                // ------------------------------
                $series = [];
                $groups = [];
                foreach ($items as $it) {
                    $k = (string) $it['key'];
                    $label = (string) $it['name'];
                    $data = array_map(fn ($m) => (float) ($bucket[$k][$m] ?? 0), $months);
                    $total = array_sum($data);

                    $series[] = [
                        'name' => $label,
                        'kind' => $it['kind'],
                        'id' => (int) $it['id'],
                        'data' => $data,
                    ];
                    $groups[] = [
                        'id' => (int) $it['id'],
                        'key' => $k,
                        'kind' => $it['kind'],
                        'name' => $label,
                        'data' => $data,
                        'total' => (float) $total,
                    ];
                }

                usort($groups, fn ($a, $b) => $b['total'] <=> $a['total']);
                usort($series, fn ($a, $b) => array_sum($b['data']) <=> array_sum($a['data']));

                log_message('DONE getMonthlyCostByCategory', [
                    'mode' => $mode,
                    'months' => count($months),
                    'rows' => count($groups),
                ]);

                return [
                    'months' => $months,
                    'series' => $series,
                    'groups' => $groups,
                    'mode' => $mode,
                    'items' => $items,
                ];
            }

            // ==================================================
            // MODE: EXPENSE_CATEGORY → group by expense category master
            // ==================================================
            if ($mode === 'expense_category') {
                $bucket = [];
                $items = [];

                $names = ExpenseCategory::query()
                    ->active()
                    ->orderBy('expenses_category_name')
                    ->pluck('expenses_category_name', 'expense_category_id')
                    ->all();

                // include "unassigned" bucket when NULL exists
                // Prefer linked expense_category_id (toec) because imports often populate the pivot,
                // while header expense_category_expense_category_id may remain NULL.
                $keyExpr = 'COALESCE(toec.expense_category_id, tpo.expense_category_expense_category_id, 0)';

                $rows = (clone $base)
                    ->selectRaw(
                        "
              {$monthKeyExpr} as month_key,
              ({$keyExpr})::int as k,
              SUM({$amountExpr}) as monthly_total_cost
            ",
                    )
                    ->groupBy(DB::raw($monthKeyExpr), DB::raw("({$keyExpr})::int"))
                    ->get();

                foreach ($rows as $r) {
                    $cid = (int) $r->k;
                    $mk = trim((string) $r->month_key);
                    if (! in_array($mk, $months, true)) {
                        continue;
                    }

                    $amt = (float) $r->monthly_total_cost;
                    $amt = $this->applyDisplayTaxToAggregatedAmount($amt, $taxNorm, $shouldApplyTax);
                    $bucket[$cid][$mk] = ($bucket[$cid][$mk] ?? 0) + $amt;
                }

                $ids = array_keys($bucket);
                sort($ids);
                foreach ($ids as $cid) {
                    $items[] = [
                        'id' => (int) $cid,
                        'name' => $cid === 0 ? '未設定' : ($names[$cid] ?? "Unknown({$cid})"),
                    ];
                }

                $series = [];
                $groups = [];
                foreach ($items as $it) {
                    $id = (int) $it['id'];
                    $label = (string) $it['name'];
                    $data = array_map(fn ($m) => (float) ($bucket[$id][$m] ?? 0), $months);
                    $total = array_sum($data);

                    $series[] = ['name' => $label, 'expense_category_id' => $id, 'data' => $data];
                    $groups[] = ['id' => $id, 'name' => $label, 'data' => $data, 'total' => (float) $total];
                }

                usort($groups, fn ($a, $b) => $b['total'] <=> $a['total']);
                usort($series, fn ($a, $b) => array_sum($b['data']) <=> array_sum($a['data']));

                log_message('DONE getMonthlyCostByCategory', [
                    'mode' => $mode,
                    'months' => count($months),
                    'rows' => count($groups),
                ]);

                return [
                    'months' => $months,
                    'series' => $series,
                    'groups' => $groups,
                    'mode' => $mode,
                    'items' => $items,
                ];
            }

            // ==================================================
            // MODE: PARENT_CATEGORY → group by ExpenseHasProduct.parent_category_name
            // ==================================================
            if ($mode === 'parent_category') {
                $bucket = [];
                $items = [];

                // Query expense products grouped by parent_category_name
                $rows = (clone $base)
                    ->join('expense_has_product as ehp_pc', 'ehp_pc.expense_expense_id', '=', 'tpo.expense_id')
                    ->whereNotNull('ehp_pc.parent_category_name')
                    ->where('ehp_pc.parent_category_name', '!=', '')
                    ->selectRaw(
                        "
              {$monthKeyExpr} as month_key,
              ehp_pc.parent_category_name as parent_name,
              SUM({$amountExpr}) as monthly_total_cost
            ",
                    )
                    ->groupBy(DB::raw($monthKeyExpr), 'ehp_pc.parent_category_name')
                    ->get();

                // Collect unique parent category names
                $parentNames = [];
                foreach ($rows as $r) {
                    $pname = trim((string) ($r->parent_category_name ?? '未分類'));
                    if ($pname === '') {
                        $pname = '未分類';
                    }
                    $parentNames[$pname] = true;
                }

                // Aggregate by parent_category_name and month
                foreach ($rows as $r) {
                    $pname = trim((string) ($r->parent_category_name ?? '未分類'));
                    if ($pname === '') {
                        $pname = '未分類';
                    }
                    $mk = trim((string) $r->month_key);
                    if (! in_array($mk, $months, true)) {
                        continue;
                    }

                    $amt = (float) $r->monthly_total_cost;
                    $amt = $this->applyDisplayTaxToAggregatedAmount($amt, $taxNorm, $shouldApplyTax);
                    $bucket[$pname][$mk] = ($bucket[$pname][$mk] ?? 0) + $amt;
                }

                // Build items from parent category names
                foreach (array_keys($parentNames) as $pname) {
                    $items[] = [
                        'id' => md5($pname),
                        'name' => $pname,
                    ];
                }

                // Sort items alphabetically
                usort($items, fn ($a, $b) => strcmp($a['name'], $b['name']));

                $series = [];
                $groups = [];
                foreach ($items as $it) {
                    $pname = (string) $it['name'];
                    $label = (string) $it['name'];
                    $data = array_map(fn ($m) => (float) ($bucket[$pname][$m] ?? 0), $months);
                    $total = array_sum($data);

                    $series[] = ['name' => $label, 'parent_category_name' => $pname, 'data' => $data];
                    $groups[] = ['id' => md5($pname), 'name' => $label, 'data' => $data, 'total' => (float) $total];
                }

                usort($groups, fn ($a, $b) => $b['total'] <=> $a['total']);
                usort($series, fn ($a, $b) => array_sum($b['data']) <=> array_sum($a['data']));

                log_message('DONE getMonthlyCostByCategory', [
                    'mode' => $mode,
                    'months' => count($months),
                    'rows' => count($groups),
                ]);

                return [
                    'months' => $months,
                    'series' => $series,
                    'groups' => $groups,
                    'mode' => $mode,
                    'items' => $items,
                ];
            }

            // --------------------------------------------------
            // Resolve parents (top-level categories)
            // --------------------------------------------------
            $parents = Category::query()
                ->where('del_flag', Category::STATUS_ACTIVE)
                ->whereIn(
                    'category_id',
                    CategoryRelations::query()
                        ->select('parent_category_id')
                        ->where('parent_category_id', '>', 0)
                        ->where('del_flag', false)
                        ->distinct(),
                )
                ->orderBy('category_name')
                ->get(['category_id', 'category_name']);

            if ($parents->isEmpty()) {
                return [
                    'months' => $months,
                    'series' => [],
                    'groups' => [],
                    'mode' => $mode,
                    'items' => [],
                ];
            }

            // --------------------------------------------------
            // Expand descendants (include parent itself)
            // --------------------------------------------------
            $parentToEffectiveIds = [];
            foreach ($parents as $p) {
                $pid = (int) $p->category_id;
                $children = $this->expandCategoryTree([$pid]);
                $parentToEffectiveIds[$pid] = array_values(array_unique(array_merge([$pid], $children)));
            }

            // --------------------------------------------------
            // Buckets
            // bucket[id][YYYY-MM] = amount
            // --------------------------------------------------
            $bucket = [];
            $items = [];

            // ==================================================
            // MODE: PARENT → roll up all descendants
            // ==================================================
            if ($mode === 'parent') {
                foreach ($parents as $p) {
                    $pid = (int) $p->category_id;
                    $effectiveIds = $parentToEffectiveIds[$pid] ?? [$pid];

                    $items[] = [
                        'id' => $pid,
                        'name' => (string) $p->category_name,
                    ];

                    $rows = (clone $base)
                        ->where(function ($q) use ($effectiveIds) {
                            foreach (range(1, 5) as $i) {
                                $q->orWhereIn("ehp.category_{$i}", $effectiveIds);
                            }
                            $q->orWhereIn('toec.category_id', $effectiveIds);
                        })
                        ->selectRaw(
                            "
            {$monthKeyExpr} as month_key,
            {$pid}::int as k,
            SUM({$amountExpr}) as monthly_total_cost
          ",
                        )
                        ->groupBy(DB::raw($monthKeyExpr))
                        ->get();

                    foreach ($rows as $r) {
                        $mk = trim((string) $r->month_key);
                        if (! in_array($mk, $months, true)) {
                            continue;
                        }

                        $amt = (float) $r->monthly_total_cost;

                        // ✅ apply tax correctly for aggregated totals (no multiplier)
                        $amt = $this->applyDisplayTaxToAggregatedAmount($amt, $taxNorm, $shouldApplyTax);

                        $bucket[$pid][$mk] = ($bucket[$pid][$mk] ?? 0) + $amt;
                    }
                }
            }

            // ==================================================
            // MODE: CHILD → one row per effective category id
            // ==================================================
            if ($mode === 'child') {
                $allIds = collect($parentToEffectiveIds)
                    ->flatten()
                    ->filter(fn ($v) => is_numeric($v) && (int) $v > 0)
                    ->map(fn ($v) => (int) $v)
                    ->unique()
                    ->values()
                    ->all();

                if (! empty($allIds)) {
                    $names = Category::query()
                        ->where('del_flag', Category::STATUS_ACTIVE)
                        ->whereIn('category_id', $allIds)
                        ->pluck('category_name', 'category_id')
                        ->all();

                    $childKeyExpr =
                      'COALESCE(ehp.category_5, ehp.category_4, ehp.category_3, ehp.category_2, ehp.category_1, toec.category_id, '.$this->sqlCategoryIdFromEhpParentName().')';

                    $rows = (clone $base)
                        ->whereRaw("{$childKeyExpr} IS NOT NULL")
                        ->whereIn(DB::raw("({$childKeyExpr})::int"), $allIds)
                        ->selectRaw(
                            "
            {$monthKeyExpr} as month_key,
            ({$childKeyExpr})::int as k,
            SUM({$amountExpr}) as monthly_total_cost
          ",
                        )
                        ->groupBy(DB::raw($monthKeyExpr), DB::raw("({$childKeyExpr})::int"))
                        ->get();

                    foreach ($rows as $r) {
                        $cid = (int) $r->k;
                        $mk = trim((string) $r->month_key);
                        if (! in_array($mk, $months, true)) {
                            continue;
                        }

                        $amt = (float) $r->monthly_total_cost;
                        // ✅ apply tax correctly for aggregated totals (no multiplier)
                        $amt = $this->applyDisplayTaxToAggregatedAmount($amt, $taxNorm, $shouldApplyTax);

                        $bucket[$cid][$mk] = ($bucket[$cid][$mk] ?? 0) + $amt;
                    }

                    foreach ($allIds as $cid) {
                        $items[] = [
                            'id' => (int) $cid,
                            'name' => $names[$cid] ?? "Unknown({$cid})",
                        ];
                    }
                }
            }

            // --------------------------------------------------
            // Build series + groups (ALWAYS fill every month)
            // --------------------------------------------------
            $series = [];
            $groups = [];

            foreach ($items as $it) {
                $id = (int) $it['id'];
                $label = (string) $it['name'];

                $data = array_map(fn ($m) => (float) ($bucket[$id][$m] ?? 0), $months);
                $total = array_sum($data);

                $series[] = ['name' => $label, 'category_id' => $id, 'data' => $data];
                $groups[] = ['id' => $id, 'name' => $label, 'data' => $data, 'total' => (float) $total];
            }

            usort($groups, fn ($a, $b) => $b['total'] <=> $a['total']);
            usort($series, fn ($a, $b) => array_sum($b['data']) <=> array_sum($a['data']));

            log_message('DONE getMonthlyCostByCategory', [
                'mode' => $mode,
                'months' => count($months),
                'rows' => count($groups),
            ]);

            return [
                'months' => $months,
                'series' => $series,
                'groups' => $groups,
                'mode' => $mode,
                'items' => $items,
            ];
        });
    }

    public function getMonthlyCostByProductMainCategoryId(ExpenseCategoryInput $inputs): array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        log_message('START getMonthlyCostByProductMainCategoryId', $inputs->toArray());

        // Use the same source query path as pie/table summary (summarizeWithCache),
        // only pivoted across months for trend graph.
        return $this->buildMonthlyTrendFromSummary($inputs, 'main');

        // --------------------------------------------------
        // Date range -> months window (YYYY-MM)
        // --------------------------------------------------
        $MAX_MONTHS = 24;

        // Get cutoff day (default 20)
        $cutoffDay = (int) (TenantContext::get(TenantContextKey::DASHBOARD_CUT_OFF_DAY->value) ?? 20);
        $today = now();
        $referenceMonth = $today->day >= $cutoffDay ? $today->copy()->addMonth() : $today;

        $from = $inputs->from ? Carbon::parse($inputs->from)->startOfMonth() : $referenceMonth->copy()->subMonths(11)->startOfMonth();
        $to = $inputs->to ? Carbon::parse($inputs->to)->endOfMonth() : $referenceMonth->copy()->endOfMonth();

        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfMonth(), $from->copy()->endOfMonth()];
        }

        $months = $this->generateMonthsRange($from->copy()->startOfMonth(), $to->copy()->startOfMonth(), $MAX_MONTHS);

        // ✅ If accounting_target_month is provided, force include it
        // (keep your current behavior)
        $targetMonth = null;

        if (filled($targetMonth) && ! in_array($targetMonth, $months, true)) {
            $mStart = Carbon::parse($months[0].'-01')->startOfMonth();
            $mEnd = Carbon::parse($months[count($months) - 1].'-01')->startOfMonth();
            $t = Carbon::parse($targetMonth.'-01')->startOfMonth();

            $newStart = $mStart->copy();
            $newEnd = $mEnd->copy();
            if ($t->lt($newStart)) {
                $newStart = $t->copy();
            }
            if ($t->gt($newEnd)) {
                $newEnd = $t->copy();
            }

            $months = $this->generateMonthsRange($newStart, $newEnd, $MAX_MONTHS);

            if (! in_array($targetMonth, $months, true)) {
                $months[count($months) - 1] = $targetMonth;
                $months = array_values(array_unique($months));
                sort($months);
            }
        }

        if (empty($months)) {
            log_message('months_empty');

            return ['months' => [], 'series' => [], 'groups' => []];
        }

        $monthStart = $months[0];
        $monthEnd = $months[count($months) - 1];

        log_message('month_window', [
            'month_start' => $monthStart,
            'month_end' => $monthEnd,
            'targetMonth' => $targetMonth,
            'months_count' => count($months),
        ]);

        // --------------------------------------------------
        // Charts: sum header total_cost only (no display-tax pass on aggregates).
        // --------------------------------------------------
        $calcField = 'total_cost';
        $taxNorm = $this->getDefaultTaxNorm();
        $shouldApplyTax = false;

        // ✅ safe with ehp join (prevents double counting header total_cost)
        $amountExpr = $this->resolveThirdAmountExpressionSafe($calcField, true);

        // --------------------------------------------------
        // ✅ Cache tail (tenant+version handled by ExpenseCategoryCache)
        // --------------------------------------------------
        $tail = implode(':', [
            'monthly_cost_by_pmc',
            'calc='.$calcField,
            'month_start='.$monthStart,
            'month_end='.$monthEnd,
            'target='.($targetMonth ?? 'null'),
            'hash='.md5(json_encode($inputs->toArray(), JSON_UNESCAPED_UNICODE)),
        ]);

        return ExpenseCategoryCache::remember($tail, function () use (
            $inputs,
            $months,
            $taxNorm,
            $shouldApplyTax,
            $amountExpr,
        ) {
            // --------------------------------------------------
            // Base query
            // --------------------------------------------------
            $base = $this->buildThirdPartyBaseQuery($inputs);
            // Use the same strict invoice-month join/filter path as summary API.
            $base = $this->applyInvoiceAccountingMonthFilter($base, $inputs);

            $monthExpr = $this->effectiveAccountingMonthExpr();

            // -------------------------------
            // Resolve pmc_id when tpo.product_main_category_id is NULL
            // -------------------------------
            $leafCatExpr =
              'COALESCE(ehp.category_5, ehp.category_4, ehp.category_3, ehp.category_2, ehp.category_1, toec.category_id, '.$this->sqlCategoryIdFromEhpParentName().')';

            $catTable = (new Category)->getTable();
            $base->leftJoin($catTable.' as cat', function ($join) use ($leafCatExpr) {
                $join->on('cat.category_id', '=', DB::raw("({$leafCatExpr})::int"));
                $join->where('cat.del_flag', '=', false);
            });

            $pmcExpr = 'COALESCE(tpo.product_main_category_id, cat.product_main_category_id)';

            // --------------------------------------------------
            // Aggregate query
            // --------------------------------------------------
            $rows = (clone $base)
                ->selectRaw(
                    "
        {$monthExpr} AS month_key,
        ({$pmcExpr})::int AS pmc_id,
        SUM({$amountExpr}) AS total_amount
      ",
                )
                ->whereRaw("{$pmcExpr} IS NOT NULL")
                ->groupBy(DB::raw($monthExpr), DB::raw("({$pmcExpr})::int"))
                ->get();

            log_message('rows_count', $rows->count());

            // --------------------------------------------------
            // Resolve names (always safe)
            // --------------------------------------------------
            $ids = $rows->pluck('pmc_id')->unique()->values()->all();
            $names = ProductMainCategory::query()->whereIn('id', $ids)->pluck('name', 'id')->all();

            // --------------------------------------------------
            // Build buckets
            // --------------------------------------------------
            $bucket = [];

            foreach ($rows as $r) {
                $month = trim((string) $r->month_key);
                if (! in_array($month, $months, true)) {
                    continue;
                }

                if ($r->pmc_id === null) {
                    continue;
                }
                $id = (int) $r->pmc_id;
                $amount = (float) $r->total_amount;
                $amount = $this->applyDisplayTaxToAggregatedAmount($amount, $taxNorm, $shouldApplyTax);

                $bucket[$id]['product_main_category_id'] ??= $id;
                $bucket[$id]['product_main_category_name'] ??= $names[$id] ?? "Unknown({$id})";
                $bucket[$id]['data'][$month] = ($bucket[$id]['data'][$month] ?? 0) + $amount;
            }

            // --------------------------------------------------
            // Finalize output (ALWAYS fill every month)
            // --------------------------------------------------
            $series = [];
            $groups = [];

            foreach ($bucket as $id => $row) {
                $data = array_map(fn ($m) => (float) ($row['data'][$m] ?? 0), $months);
                $total = array_sum($data);

                $series[] = [
                    'name' => $row['product_main_category_name'],
                    'data' => $data,
                ];

                $groups[] = [
                    'product_main_category_id' => (int) $id,
                    'product_main_category_name' => $row['product_main_category_name'],
                    'data' => $data,
                    'total' => (float) $total,
                ];
            }

            usort($series, fn ($a, $b) => array_sum($b['data']) <=> array_sum($a['data']));
            usort($groups, fn ($a, $b) => $b['total'] <=> $a['total']);

            log_message('DONE getMonthlyCostByProductMainCategoryId', [
                'months' => count($months),
                'groups' => count($groups),
            ]);

            return [
                'months' => $months,
                'series' => $series,
                'groups' => $groups,
            ];
        });
    }

    /**
     * 経費サマリー共通ベースクエリ（Eloquent, Root = Order）。
     *
     * ベーステーブル: order as o
     *   - join order_has_product as ohp
     *   - join order_has_store as os
     *   - join product as p
     *   - leftJoin product_has_category as pc
     *
     * フィルタ:
     *   - 期間 (o.created_at)
     *   - 店舗 (store_ids)
     *   - カテゴリ (category_ids, 子孫含む, C_系)
     */
    public function buildBaseQuery(ExpenseCategoryInput $input): Builder
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        // --- base with aliases ---
        $q = Order::query()
            ->from('order as o')
            ->join('order_has_product as ohp', 'ohp.order_order_id', '=', 'o.order_id')
            ->join('order_has_store as os', 'os.order_order_id', '=', 'o.order_id')
            ->join('product as p', 'p.product_id', '=', 'ohp.product_product_id')
            ->leftJoin('product_has_category as pc', 'pc.product_product_id', '=', 'p.product_id')
            ->where('o.del_flag', Order::STATUS_ACTIVE)
            ->where('p.del_flag', Product::STATUS_ACTIVE);

        // --- 日付フィルタ (orders.created_at) ---
        if (! empty($input->from)) {
            $q->whereDate('o.created_at', '>=', $input->from);
        }
        if (! empty($input->to)) {
            $q->whereDate('o.created_at', '<=', $input->to);
        }

        // --- 店舗フィルタ ---
        if (! empty($input->store_ids)) {
            $storeIds = is_array($input->store_ids) ? $input->store_ids : [$input->store_ids];
            $q->whereIn('os.store_store_id', $storeIds);
        }

        // --- カテゴリフィルタ (C_123 → 123, 子孫含む) ---
        $categoryIds = $this->normalizeCategoryIds($input->category_ids ?? []);

        $includeDescendants = property_exists($input, 'include_descendants') ? (bool) $input->include_descendants : true;

        if (! empty($categoryIds) && $includeDescendants) {
            $categoryIds = Category::expandWithDescendantsPortable($categoryIds);
        }

        if (! empty($categoryIds)) {
            $q->where(function ($qq) use ($categoryIds) {
                for ($i = 1; $i <= ProductCategory::CATEGORY_COUNT; $i++) {
                    $col = "pc.category_id_{$i}";
                    $qq->orWhereIn($col, $categoryIds);
                }
            });
        }

        return $q;
    }

    /**
     * Third-party 経費サマリー共通ベースクエリ（Eloquent, Root = ExpensesOrder）。
     *
     * - Root: expenses_order as tpo
     * - Stores: expense_has_store as tos
     * - Lines (snapshot categories): expense_has_product as ehp
     * - Category links (fallback): expense_has_category as toec
     *
     * Expense scope: same as ExpenseRepository::third_index (applyExpenseFilters + applyThirdIndexProductScope).
     * Chart window: never use expense_date as a proxy for 計上月 — when from/to or accounting_target_month is set,
     * applyInvoiceAccountingMonthFilter uses expense_has_invoice.accounting_target_month only (no fallback).
     */
    protected function buildThirdPartyBaseQuery(ExpenseCategoryInput $input, ?int $depth = null): Builder
    {
        $baseTable = (new ExpensesOrder)->getTable(); // expense
        $tenantDefTable = (new ExpensesOrderTenantDefine)->getTable(); // expense_tenant_define (or your actual)
        $storePivotTable = (new ExpenseHasStore)->getTable(); // expense_has_store
        $taxTable = (new Tax)->getTable(); // tax
        $userTable = (new User)->getTable(); // users
        $expenseHasProductTable = (new ExpenseHasProduct)->getTable(); // expense_has_product
        $expenseHasCategoryTable = (new ExpensesOrderCategory)->getTable(); // expense_has_category

        // Do not narrow idsSub by expense_date when the chart uses a month window (invoice rows only).
        $useInvoiceMonth = filled($input->accounting_target_month)
            || filled($input->use_invoice_month)
            || filled($input->from)
            || filled($input->to);

        $q = ExpensesOrder::query()
            ->from($baseTable.' as tpo')

          // --------------------------------------------------
          // Tenant define (1:1)
          // --------------------------------------------------
            ->leftJoin($tenantDefTable.' as tod', 'tod.expense_expense_id', '=', 'tpo.expense_id')

          // --------------------------------------------------
          // Stores (pivot, 1:N) — keep del_flag in join to reduce row noise
          // --------------------------------------------------
            ->leftJoin($storePivotTable.' as tos', function ($join) {
                $join->on('tos.expense_expense_id', '=', 'tpo.expense_id')->where('tos.del_flag', '=', false);
            })

          // --------------------------------------------------
          // Expense lines (snapshot categories, 1:N)
          // --------------------------------------------------
            ->leftJoin($expenseHasProductTable.' as ehp', function ($join) {
                $join->on('ehp.expense_expense_id', '=', 'tpo.expense_id');
                // Importable-line scope (same business rule used by order->expense import):
                // supplier_confirmed = true/1, rejected = false/0, rejected_confirm = false/0,
                // and confirmed_delivery_date must exist.
                $join->whereRaw('COALESCE(ehp.supplier_confirmed::int, 0) = 1')
                    ->whereRaw('COALESCE(ehp.rejected::int, 0) = 0')
                    ->whereRaw('COALESCE(ehp.rejected_confirm::int, 0) = 0')
                    ->whereNotNull('ehp.confirmed_delivery_date')
                    ->whereRaw("TRIM(ehp.confirmed_delivery_date::text) <> ''");
            })

          // --------------------------------------------------
          // Fallback link table (category_id / expense_category_id, 1:N)
          // --------------------------------------------------
            ->leftJoin($expenseHasCategoryTable.' as toec', function ($join) use ($depth) {
                $join->on('toec.expense_expense_id', '=', 'tpo.expense_id')
                    ->where('toec.del_flag', '=', false);

                if ($depth !== null) {
                    $d = max(1, min(5, (int) $depth));
                    $join->whereNull("ehp.category_{$d}");
                }
            })

          // --------------------------------------------------
          // Tax / User
          // --------------------------------------------------
            ->leftJoin($taxTable.' as tax', function ($join) {
                $join->on('tax.tax_id', '=', 'tpo.tax_tax_id')->where('tax.del_flag', '=', false);
            })
            ->leftJoin($userTable.' as u', function ($join) {
                $join->on('u.id', '=', 'tpo.user_id');
                // If users has del_flag:
                // $join->where('u.del_flag', '=', false);
            })

          // --------------------------------------------------
          // Base guard
          // --------------------------------------------------
            ->where('tpo.del_flag', '=', ExpensesOrder::STATUS_ACTIVE);

        // Same expense set as ExpenseRepository::third_index + chart date window.
        /** @var ExpenseRepository $expenseRepo */
        $expenseRepo = app(ExpenseRepository::class);
        $orderInput = $this->mapExpenseCategoryInputToOrderInput($input);

        $idsSub = ExpensesOrder::query()->active()->select('expense_id');
        $expenseRepo->applyExpenseFilters($idsSub, $orderInput);
        $expenseRepo->applyThirdIndexProductScope($idsSub, $orderInput);

        if (! $useInvoiceMonth) {
            if (! empty($input->from)) {
                $idsSub->where('expense_date', '>=', $input->from);
            }
            if (! empty($input->to)) {
                $idsSub->where('expense_date', '<=', $input->to);
            }
        }

        $q->whereIn('tpo.expense_id', $idsSub);

        return $q;
    }

    /**
     * Map chart/summary input to OrderInput so ExpenseRepository list filters apply unchanged.
     */
    protected function mapExpenseCategoryInputToOrderInput(ExpenseCategoryInput $input): OrderInput
    {
        $o = new OrderInput;

        $cats = $input->category_ids ?? $input->category_id ?? null;
        if ($cats !== null && ! is_array($cats)) {
            $cats = [$cats];
        }
        $o->category_id = $cats;

        $filters = is_array($input->filters ?? null) ? $input->filters : [];
        $areaIds = $input->area_id ?? ($input->area_ids ?? []);
        if ($areaIds !== null && $areaIds !== [] && ! isset($filters['areaIds'])) {
            $filters['areaIds'] = is_array($areaIds) ? $areaIds : [$areaIds];
        }
        $o->filters = $filters;

        $storeIds = $input->store_ids ?? $input->store_id ?? null;
        if ($storeIds !== null && $storeIds !== []) {
            $o->store_id = $storeIds;
        }

        $o->store_group_id = filled($input->store_group_id) ? (int) preg_replace('/\D/', '', (string) $input->store_group_id) : null;

        if (! empty($input->supplier_ids)) {
            $o->supplier_ids = $input->supplier_ids;
        }

        $o->accounting_target_month = $input->accounting_target_month ?? null;

        return $o;
    }

    /**
     * カテゴリ別集計（Eloquent版, internal Order + Category）
     *
     * depth:
     *   1 => 第1階層 (category_id_1)
     *   2 => 第2階層 (category_id_2)
     *   ...
     *
     * 戻り値例:
     * [
     *   ['category_id' => 1, 'category_name' => 'チラシ', 'total_amount' => 12345],
     *   ...
     * ]
     */
    public function aggregateByCategory(
        Builder $base,
        int $depth = ProductCategory::CATEGORY_COUNT,
    ): Collection {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($depth < 1 || $depth > ProductCategory::CATEGORY_COUNT) {
            $depth = 1;
        }

        $colId = "pc.category_id_{$depth}";
        $q = clone $base;

        return $q
            ->join('category as c', $colId, '=', 'c.category_id')
            ->where('c.del_flag', Category::STATUS_ACTIVE)
            ->groupBy('c.category_id', 'c.category_name')
          // total_cost ベースなので、0 円のカテゴリだけ除外
            ->havingRaw('SUM(o.total_cost) > 0')
            ->orderByDesc('total_amount')
            ->get([
                DB::raw('c.category_id as category_id'),
                DB::raw('c.category_name as category_name'),
                DB::raw('SUM(o.total_cost) as total_amount'),
            ]);
    }

    /**
     * Parent label aligned with 経費一覧 export mapping (ExpenseRepository third_index lazy map):
     * master_categories else categories → only parent name when CategoryRelations has parent_category_id;
     * then distinct product parent_category_name; then ExpensesOrder::parent_category_names accessor fallback; first wins.
     */
    private function resolveParentCategoryDisplayLabelForSummary(
        ExpensesOrder $o,
        array $parentByChildCatId,
        array $categoryNameById,
    ): ?string {
        $allParentCategoryNames = [];

        $links = $o->masterCategories->isNotEmpty() ? $o->masterCategories : $o->categories;

        foreach ($links as $link) {
            $cid = (int) ($link->category_id ?? 0);
            if ($cid <= 0) {
                continue;
            }
            $pid = (int) ($parentByChildCatId[$cid] ?? 0);
            if ($pid > 0) {
                $n = trim((string) ($categoryNameById[$pid] ?? ''));
                if ($n !== '') {
                    $allParentCategoryNames[] = $n;
                }
            }
        }

        $seenProductParent = [];
        foreach ($o->products as $line) {
            $pn = isset($line->parent_category_name) ? trim((string) $line->parent_category_name) : '';
            if ($pn === '' || isset($seenProductParent[$pn])) {
                continue;
            }
            $seenProductParent[$pn] = true;
            $allParentCategoryNames[] = $pn;
        }

        $merged = array_values(array_unique($allParentCategoryNames));
        if ($merged !== []) {
            return $merged[0];
        }

        $fromOrder = collect($o->parent_category_names ?? [])
            ->map(function ($x) {
                if (is_array($x)) {
                    return $x['name'] ?? null;
                }

                return $x?->name ?? null;
            })
            ->map(fn ($v) => $v ? trim((string) $v) : null)
            ->filter()
            ->first();

        return $fromOrder ?: null;
    }

    /**
     * Sum line total (quantity * price) per parent label from expense_has_product.
     * This follows the same base logic as manual verification SQL used by operations.
     *
     * @return array<string, float>
     */
    protected function aggregateLineCostByParentCategoryLabel(Builder $base): array
    {
        $lineSub = (clone $base)
            ->whereNotNull('ehp.expense_expense_id')
            // Prevent join inflation by keeping one row per expense + line (product_expense_id).
            ->groupBy(
                'tpo.expense_id',
                DB::raw("COALESCE(NULLIF(TRIM(ehp.parent_category_name), ''), '未分類')"),
                DB::raw('COALESCE(ehp.product_expense_id, 0)'),
            )
            ->selectRaw("
                COALESCE(NULLIF(TRIM(ehp.parent_category_name), ''), '未分類') as parent_label,
                COALESCE(ehp.product_expense_id, 0) as product_expense_id,
                MAX(COALESCE(ehp.quantity, 0)::numeric * COALESCE(ehp.price, 0)::numeric) as line_amount
            ");

        $rows = DB::query()
            ->fromSub($lineSub, 'x')
            ->groupBy('x.parent_label')
            ->havingRaw('SUM(x.line_amount) > 0')
            ->orderByDesc(DB::raw('SUM(x.line_amount)'))
            ->get([
                DB::raw('x.parent_label as parent_label'),
                DB::raw('SUM(x.line_amount) as total_amount'),
            ]);

        $totals = [];
        foreach ($rows as $row) {
            $name = trim((string) ($row->parent_label ?? ''));
            if ($name === '') {
                $name = '未分類';
            }
            $totals[$name] = (float) ($row->total_amount ?? 0);
        }

        // Fallback for expenses without usable line rows: use header total_cost as 未分類.
        $headerFallback = (clone $base)
            ->whereNull('ehp.expense_expense_id')
            ->groupBy('tpo.expense_id')
            ->selectRaw('MAX(COALESCE(tpo.total_cost, 0)) as header_amount')
            ->get()
            ->sum(fn ($r) => (float) ($r->header_amount ?? 0));
        if ($headerFallback > 0) {
            $totals['未分類'] = ($totals['未分類'] ?? 0) + (float) $headerFallback;
        }

        return $totals;
    }

    /**
     * Correlated SQL: resolve category_id from expense_has_product.parent_category_name (import / dummy lines without category_1..5).
     * Outer query must alias expense_has_product as ehp. MIN picks one id when names collide.
     */
    protected function sqlCategoryIdFromEhpParentName(): string
    {
        $tbl = (new Category)->getTable();
        $active = json_encode(Category::STATUS_ACTIVE);

        return "(SELECT MIN(c.category_id) FROM {$tbl} AS c WHERE c.del_flag = {$active} AND NULLIF(TRIM(ehp.parent_category_name), '') IS NOT NULL AND TRIM(c.category_name) = TRIM(ehp.parent_category_name))";
    }

    /**
     * Third-party: aggregate by Category.
     *
     * Priority:
     *  1) ehp.category_{depth} (line snapshot)
     *  2) toec.category_id (expense_has_category fallback)
     *  3) category_id from ehp.parent_category_name → category.category_name (imports)
     *
     * Amounts match the grid: each expense contributes **header** `tpo.total_cost` once total, split across
     * categories by line (price×quantity) weights; link-only rows use equal weight 1 so the header is split
     * across those links (sum of all slices = sum of headers for the filtered set).
     */
    public function aggregateThirdByCategory(Builder $base, string $field, int $depth = 5): Collection
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($depth < 1 || $depth > 5) {
            $depth = 1;
        }

        // Hybrid amount:
        // - line totals when usable line rows exist
        // - header total_cost fallback when no usable line rows exist
        $catIdExpr = 'COALESCE(ehp.category_'.$depth.', toec.category_id, '.$this->sqlCategoryIdFromEhpParentName().')';
        $lineAmountExpr = '(COALESCE(ehp.quantity, 0)::numeric * COALESCE(ehp.price, 0)::numeric)';

        $lineSub = (clone $base)
            ->whereNotNull('ehp.expense_expense_id')
            ->whereRaw("({$catIdExpr}) IS NOT NULL")
            ->groupBy(
                'tpo.expense_id',
                DB::raw('COALESCE(ehp.product_expense_id, 0)'),
                DB::raw("({$catIdExpr})"),
            )
            ->selectRaw("
                tpo.expense_id,
                MAX({$catIdExpr}) as category_id,
                MAX({$lineAmountExpr}) as line_amount
            ");

        $fallbackDedup = (clone $base)
            ->whereNull('ehp.expense_expense_id')
            ->whereRaw("({$catIdExpr}) IS NOT NULL")
            ->groupBy(
                'tpo.expense_id',
                DB::raw('COALESCE(toec.expense_category_link_id, 0)'),
                DB::raw("({$catIdExpr})"),
            )
            ->selectRaw("
                tpo.expense_id,
                MAX({$catIdExpr}) as category_id,
                MAX(COALESCE(tpo.total_cost, 0)) as header_cost,
                1 as weight_amt
            ");
        $fallbackAlloc = DB::query()->fromSub($fallbackDedup, 'f0')
            ->selectRaw('
                f0.category_id,
                COALESCE(
                    f0.header_cost * f0.weight_amt / NULLIF(SUM(f0.weight_amt) OVER (PARTITION BY f0.expense_id), 0),
                    f0.header_cost / NULLIF(COUNT(*) OVER (PARTITION BY f0.expense_id), 0)
                ) as line_amount
            ');

        $rows = DB::query()
            ->fromSub(
                DB::query()->fromSub($lineSub, 'l')
                    ->selectRaw('l.category_id, l.line_amount')
                    ->unionAll(
                        DB::query()->fromSub($fallbackAlloc, 'fa')->selectRaw('fa.category_id, fa.line_amount')
                    ),
                'u'
            )
            ->join('category as c', 'u.category_id', '=', 'c.category_id')
            ->where('c.del_flag', Category::STATUS_ACTIVE)
            ->groupBy('c.category_id', 'c.category_name')
            ->havingRaw('SUM(u.line_amount) > 0')
            ->orderByDesc(DB::raw('SUM(u.line_amount)'))
            ->get([
                DB::raw('c.category_id as category_id'),
                DB::raw('c.category_name as category_name'),
                DB::raw('SUM(u.line_amount) as total_amount'),
            ]);

        log_message('CATEGORY CALCULATED', $rows);

        return $rows;
    }

    /**
     * Third-party: aggregate by ExpenseCategory (expense_category table).
     *
     * Uses:
     *  - toec.expense_category_id (expense_has_category)
     */
    public function aggregateThirdByExpenseCategory(Builder $base, string $field): Collection
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $q = clone $base;

        // NOTE:
        // buildThirdPartyBaseQuery() may join expense_has_category (alias: toec) with conditions
        // intended for master-category drilldowns. Those conditions can accidentally exclude
        // expense_category links. For summary-by-expense-category we join the link table again
        // with a dedicated alias so we can aggregate reliably.
        $linkTable = (new ExpensesOrderCategory)->getTable();

        $dedupSub = $q
            ->leftJoin($linkTable.' as toec_ec', function ($join) {
                $join
                    ->on('toec_ec.expense_expense_id', '=', 'tpo.expense_id')
                    ->where('toec_ec.del_flag', '=', false);
            })
            ->whereNotNull('toec_ec.expense_category_id')
            ->groupBy('tpo.expense_id', 'toec_ec.expense_category_link_id', 'toec_ec.expense_category_id')
            ->selectRaw('
                tpo.expense_id,
                toec_ec.expense_category_id as ec_id,
                MAX(COALESCE(tpo.total_cost, 0)) as header_cost,
                1 as weight_amt
            ');

        $allocSql = '
            d0.ec_id,
            COALESCE(
                d0.header_cost * d0.weight_amt / NULLIF(SUM(d0.weight_amt) OVER (PARTITION BY d0.expense_id), 0),
                d0.header_cost / NULLIF(COUNT(*) OVER (PARTITION BY d0.expense_id), 0)
            ) as amt
        ';
        $allocSub = DB::query()->fromSub($dedupSub, 'd0')->selectRaw($allocSql);

        $rows = DB::query()
            ->fromSub($allocSub, 'u')
            ->join('expense_category as ec', 'u.ec_id', '=', 'ec.expense_category_id')
            ->where(function ($qq) {
                $qq->where('ec.del_flag', ExpenseCategory::STATUS_ACTIVE)->orWhereNull('ec.del_flag');
            })
            ->groupBy('ec.expense_category_id', 'ec.expenses_category_name')
            ->havingRaw('SUM(u.amt) > 0')
            ->orderByDesc(DB::raw('SUM(u.amt)'))
            ->get([
                DB::raw('ec.expense_category_id as expense_category_id'),
                DB::raw('ec.expenses_category_name as expenses_category_name'),
                DB::raw('ec.expenses_category_name as label'),
                DB::raw('SUM(u.amt) as total_amount'),
            ]);

        return $rows;
    }

    // 既存: 店舗別 (internal Order)
    public function aggregateByStore(Builder $base): Collection
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $q = clone $base;
        $rows = $q
            ->join('store as s', 'os.store_store_id', '=', 's.store_id')
            ->where('s.del_flag', Store::STATUS_ACTIVE)
            ->groupBy('s.store_id', 's.store_name')
            ->orderByDesc('total_amount')
            ->havingRaw('SUM(o.total_cost) > 0')
            ->get([
                DB::raw('s.store_id as store_id'),
                DB::raw('s.store_name as store_name'),
                DB::raw('SUM(o.total_cost) as total_amount'),
            ]);

        return $rows;
    }

    /**
     * 第三者発注側: 店舗別集計.
     */
    public function aggregateThirdByStore(Builder $base, string $field): Collection
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $lineAmountExpr = '(COALESCE(ehp.quantity, 0)::numeric * COALESCE(ehp.price, 0)::numeric)';

        $sub = (clone $base)
            ->selectRaw(
                '
      DISTINCT ON (tpo.expense_id, tos.store_store_id, COALESCE(ehp.product_expense_id, 0))
      tpo.expense_id::int as expense_id,
      tos.store_store_id::int as store_id,
      COALESCE(ehp.product_expense_id, 0) as product_expense_id,
      CASE
        WHEN ehp.expense_expense_id IS NOT NULL THEN '.$lineAmountExpr.'
        ELSE COALESCE(tpo.total_cost, 0)
      END as subtotal_amount
    ',
            )
            ->whereNotNull('tos.store_store_id')
            ->orderBy('tpo.expense_id', 'asc')
            ->orderBy('tos.store_store_id', 'asc')
            ->orderBy(DB::raw('COALESCE(ehp.product_expense_id, 0)'), 'asc');

        // 2) Roll up to store totals
        $rows = DB::query()
            ->fromSub($sub, 'x')
            ->join('store as s', 'x.store_id', '=', 's.store_id')
            ->where('s.del_flag', Store::STATUS_ACTIVE)
            ->groupBy('s.store_id', 's.store_name')
            ->havingRaw('SUM(x.subtotal_amount) > 0')
            ->orderByDesc('total_amount')
            ->get([
                DB::raw('s.store_id as store_id'),
                DB::raw('s.store_name as store_name'),
                DB::raw('SUM(x.subtotal_amount) as total_amount'),
            ]);

        return collect($rows);
    }

    /**
     * 第三者発注側: 店舗エリア別集計.
     */
    public function aggregateThirdByStoreArea(Builder $base, string $field): Collection
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $lineAmountExpr = '(COALESCE(ehp.quantity, 0)::numeric * COALESCE(ehp.price, 0)::numeric)';

        $sub = (clone $base)
            ->selectRaw(
                '
      DISTINCT ON (tpo.expense_id, tos.store_store_id, COALESCE(ehp.product_expense_id, 0))
      tpo.expense_id::int as expense_id,
      tos.store_store_id::int as store_id,
      COALESCE(ehp.product_expense_id, 0) as product_expense_id,
      CASE
        WHEN ehp.expense_expense_id IS NOT NULL THEN '.$lineAmountExpr.'
        ELSE COALESCE(tpo.total_cost, 0)
      END as subtotal_amount
    ',
            )
            ->whereNotNull('tos.store_store_id')
            ->orderBy('tpo.expense_id', 'asc')
            ->orderBy('tos.store_store_id', 'asc')
            ->orderBy(DB::raw('COALESCE(ehp.product_expense_id, 0)'), 'asc');

        // 2) Roll up by store_area
        $rows = DB::query()
            ->fromSub($sub, 'x')
            ->join('store as s', 'x.store_id', '=', 's.store_id')
            ->leftJoin('store_area as sa', 's.store_area_store_area_id', '=', 'sa.store_area_id')
            ->where('s.del_flag', Store::STATUS_ACTIVE)
            ->where(function ($qq) {
                $qq->whereNull('sa.del_flag')->orWhere('sa.del_flag', StoreArea::STATUS_ACTIVE);
            })
            ->groupBy('sa.store_area_id', 'sa.store_area_name')
            ->havingRaw('SUM(x.subtotal_amount) > 0')
            ->orderByDesc('total_amount')
            ->get([
                DB::raw('COALESCE(sa.store_area_id, 0) as store_area_id'),
                DB::raw("COALESCE(sa.store_area_name, '未設定エリア') as store_area_name"),
                DB::raw('SUM(x.subtotal_amount) as total_amount'),
            ]);

        return collect($rows);
    }

    /**
     * UIから渡ってくる "C_123" 形式 or [ "C_1", "C_2", ... ] を
     * 素の category_id(int) 配列に正規化する (Category 用).
     */
    protected function normalizeCategoryIds(array|string|null $raw): array
    {
        if ($raw === null || $raw === '' || $raw === []) {
            return [];
        }

        $items = is_array($raw) ? $raw : [$raw];

        return collect($items)
            ->filter(fn ($v) => filled($v))
            ->map(function ($v) {
                // "C_123" → "123"
                if (is_string($v) && str_starts_with($v, 'C_')) {
                    $v = substr($v, 2);
                }

                return (int) $v;
            })
            ->filter(fn ($v) => $v > 0)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * UIから渡ってくる "EC_45" 形式 or [ "EC_1", "EC_2", ... ] を
     * 素の expense_category_id(int) 配列に正規化する (ExpenseCategory 用).
     */
    protected function normalizeExpenseCategoryIds(array|string|null $raw): array
    {
        if ($raw === null || $raw === '' || $raw === []) {
            return [];
        }

        $items = is_array($raw) ? $raw : [$raw];

        return collect($items)
            ->filter(fn ($v) => filled($v))
            ->map(function ($v) {
                // "EC_45" → "45"
                if (is_string($v) && str_starts_with($v, 'EC_')) {
                    $v = substr($v, 3);
                }

                return (int) $v;
            })
            ->filter(fn ($v) => $v > 0)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * 現在のデフォルト税率から「税込み係数」を返すヘルパー.
     *
     * 例) 10% → 1.10, 8% → 1.08, 未設定 → 1.00
     */
    /**
     * Get Tax model from default_tax setting
     *
     * @return Tax Tax model
     */
    protected function getTaxModel(): Tax
    {
        $defaultTax = TenantContext::get(TenantContextKey::DEFAULT_TAX->value);
        if (is_array($defaultTax)) {
            $taxId = (int) ($defaultTax['tax_id'] ?? 0);
            if ($taxId > 0) {
                $tax = Tax::active()->find($taxId);
                if ($tax) {
                    return $tax;
                }
            }
            // Convert array to Tax model
            $taxModel = new Tax;
            $taxModel->forceFill($defaultTax);
            $taxModel->exists = true;

            return $taxModel;
        }

        // Ultimate fallback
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
     * Return normalized default tax array from tenant setting (model or array).
     */
    protected function getDefaultTaxNorm(): array
    {
        $taxModel = $this->getTaxModel(); // already returns Tax model-like object

        return $this->normalizeTax($taxModel); // from trait
    }

    /**
     * Apply tax to an aggregated base amount (NOT line items).
     * This is used for grouped SQL results (monthly/category/store sums).
     *
     * If your calcField is pre-tax, we return "pay_total" (base + tax).
     * If calcField is already total_cost, return base as-is.
     */
    protected function applyDisplayTaxToAggregatedAmount(float $baseAmount, array $taxNorm, bool $shouldApplyTax): float
    {
        if (! $shouldApplyTax) {
            return $baseAmount;
        }

        // aggregated number has no lines -> fallback to calcFromBase (total-scope)
        $b = $this->calcFromBase($baseAmount, $taxNorm);

        return (float) ($b['total'] ?? $baseAmount + ($b['tax'] ?? 0));
    }

    /**
     * サマリー集計用のキャッシュキー末尾を生成.
     *
     * type  : category / store / store_area
     * depth : カテゴリ階層
     */
    protected function buildSummaryCacheTail(ExpenseCategoryInput $input, string $type, int $depth): string
    {
        $fromKey = $input->from ? Carbon::parse($input->from)->format('Y-m-d') : 'null';
        $toKey = $input->to ? Carbon::parse($input->to)->format('Y-m-d') : 'null';

        // store_ids（配列／単体どちらでも許容）
        $storeIds = $input->store_ids ?? [];
        $storeIds = is_array($storeIds) ? $storeIds : [$storeIds];
        $storeIds = array_filter($storeIds, fn ($v) => filled($v));
        sort($storeIds);
        $storePart = empty($storeIds) ? 'all' : implode(',', $storeIds);

        // category_ids（UI側は "C_123" や "EC_45" などでもOK。ここではそのまま文字列として扱う）
        $rawCatIds = $input->category_ids ?? [];
        $rawCatIds = is_array($rawCatIds) ? $rawCatIds : [$rawCatIds];
        $rawCatIds = array_filter($rawCatIds, fn ($v) => filled($v));
        sort($rawCatIds);
        $catPart = empty($rawCatIds) ? 'all' : implode(',', $rawCatIds);

        // 税ID
        $taxSetting = TenantContext::get(TenantContextKey::DEFAULT_TAX->value);
        $taxId = (int) ($taxSetting['tax_id'] ?? 0);

        return sprintf(
            'expense_summary_data:type=%s:from=%s:to=%s:stores=%s:cats=%s:depth=%d:tax=%d',
            $type,
            $fromKey,
            $toKey,
            $storePart,
            $catPart,
            $depth,
            $taxId,
        );
    }

    /**
     * 経費サマリー集計（カテゴリ／店舗／店舗エリア）
     * ExpensesOrder ONLY
     *
     * ✅ When $type === 'category':
     *    - roll up child categories into parent categories
     *    - return parent info + merged totals (+ children list)
     */

    /**
     * Split each expense header total_cost across leaf category_ids (product lines + ehc), same rules as summary root mode.
     * Amounts are pre-tax integers matching SQL SUM; caller applies {@see applyDisplayTaxToAggregatedAmount} per bucket.
     *
     * @param  array<int>  $expenseIds
     * @return array{linked: array<int, int>, unspecified_base: float}
     */
    protected function buildLeafLinkedCategoryTotalsPreTax(array $expenseIds): array
    {
        $linkedCategoryTotals = [];
        if ($expenseIds === []) {
            return ['linked' => [], 'unspecified_base' => 0.0];
        }

        $expenseIds = array_values(array_unique(array_map('intval', $expenseIds)));
        $linkTable = (new ExpensesOrderCategory)->getTable();
        $expenseTable = (new ExpensesOrder)->getTable();
        $ehpTable = (new ExpenseHasProduct)->getTable();

        $parentNameResolver = $this->sqlCategoryIdFromEhpParentName();
        $resolvedCat = 'COALESCE(ehp.category_1, ehp.category_2, ehp.category_3, ehp.category_4, ehp.category_5, '.$parentNameResolver.')';

        $allocSql = '
                    d0.category_id,
                    COALESCE(
                        d0.header_cost * d0.weight_amt / NULLIF(SUM(d0.weight_amt) OVER (PARTITION BY d0.expense_id), 0),
                        d0.header_cost / NULLIF(COUNT(*) OVER (PARTITION BY d0.expense_id), 0)
                    ) as amt
                ';

        $dedupLines = DB::table($ehpTable.' as ehp')
            ->join($expenseTable.' as e', 'ehp.expense_expense_id', '=', 'e.expense_id')
            ->whereIn('ehp.expense_expense_id', $expenseIds)
            ->where('e.del_flag', '=', ExpensesOrder::STATUS_ACTIVE)
            ->whereRaw("({$resolvedCat}) IS NOT NULL")
            ->groupBy('e.expense_id', 'ehp.product_expense_id')
            ->selectRaw(
                'e.expense_id as expense_id, '.
                "{$resolvedCat} as category_id, ".
                'MAX(COALESCE(e.total_cost, 0)) as header_cost, '.
                'MAX(COALESCE(ehp.price, 0) * COALESCE(ehp.quantity, 0)) as weight_amt',
            );

        $idsFromProduct = DB::query()
            ->fromSub($dedupLines, 'xp')
            ->distinct()
            ->pluck('xp.expense_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $allocLines = DB::query()->fromSub($dedupLines, 'd0')->selectRaw($allocSql);
        $catRowsProduct = DB::query()
            ->fromSub($allocLines, 'u')
            ->groupBy('u.category_id')
            ->selectRaw('u.category_id, SUM(u.amt) as total_amount')
            ->get();

        foreach ($catRowsProduct as $row) {
            $cid = (int) $row->category_id;
            $linkedCategoryTotals[$cid] = ($linkedCategoryTotals[$cid] ?? 0) + (int) $row->total_amount;
        }

        $idsNeedingEhc = array_values(array_diff($expenseIds, $idsFromProduct));
        $idsFromEhc = [];
        if ($idsNeedingEhc !== []) {
            $dedupEhc = DB::table($linkTable.' as ehc')
                ->join($expenseTable.' as e', 'ehc.expense_expense_id', '=', 'e.expense_id')
                ->whereIn('ehc.expense_expense_id', $idsNeedingEhc)
                ->whereNotNull('ehc.category_id')
                ->where('ehc.del_flag', '=', false)
                ->where('e.del_flag', '=', ExpensesOrder::STATUS_ACTIVE)
                ->groupBy('ehc.expense_expense_id', 'ehc.expense_category_link_id', 'ehc.category_id')
                ->selectRaw('
                            ehc.expense_expense_id as expense_id,
                            ehc.category_id,
                            MAX(e.total_cost) as header_cost,
                            1 as weight_amt
                        ');

            $allocEhc = DB::query()->fromSub($dedupEhc, 'd0')->selectRaw($allocSql);
            $catRowsEhc = DB::query()
                ->fromSub($allocEhc, 'u')
                ->groupBy('u.category_id')
                ->selectRaw('u.category_id, SUM(u.amt) as total_amount')
                ->get();

            $idsFromEhc = DB::query()
                ->fromSub($dedupEhc, 'xe')
                ->distinct()
                ->pluck('xe.expense_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            foreach ($catRowsEhc as $row) {
                $cid = (int) $row->category_id;
                $linkedCategoryTotals[$cid] = ($linkedCategoryTotals[$cid] ?? 0) + (int) $row->total_amount;
            }
        }

        $stillOrphanIds = array_values(array_diff($expenseIds, $idsFromProduct, $idsFromEhc));
        $unspecifiedBase = 0.0;
        if ($stillOrphanIds !== []) {
            $unspecifiedBase = (float) ExpensesOrder::query()
                ->active()
                ->whereIn('expense_id', $stillOrphanIds)
                ->sum('total_cost');
        }

        return [
            'linked' => $linkedCategoryTotals,
            'unspecified_base' => $unspecifiedBase,
        ];
    }

    public function summarizeWithCache(ExpenseCategoryInput $input, string $type = 'category'): array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        // -------------------------------------------------
        // Cache key tail (must be deterministic & stable; include user's main category scope)
        // -------------------------------------------------
        $allowedMainCatIds = expense_allowed_product_main_category_ids();
        $pmcScope = $allowedMainCatIds === null ? 'all' : implode(',', $allowedMainCatIds);
        $mode = $input->mode ?? 'root';
        $tail =
          'summary:v2_cutoff_month:'.
          'type='.
          $type.
          ':depth='.
          ($input->depth ?? 1).
          ':from='.
          ($input->from ?? 'null').
          ':to='.
          ($input->to ?? 'null').
          ':accounting='.
          ($input->accounting_target_month ?? 'null').
          ':category='.
          json_encode($input->category_ids ?? ($input->category_id ?? null)).
          ':pmc='.$pmcScope.
          ':mode='.$mode.
          ':hash='.
          md5(json_encode($input->toArray()));
        //    ExpenseCategoryCache::bump();

        return ExpenseCategoryCache::remember($tail, function () use ($input, $type, $mode) {
            $depth = (int) ($input->depth ?? 1);
            $depth = max(1, min(5, $depth));

            // Summary: allocate from header total_cost only (no display-tax pass on aggregates).
            $calcField = 'total_cost';
            $taxNorm = $this->getDefaultTaxNorm();
            $shouldApplyTax = false;

            $base = $this->buildThirdPartyBaseQuery($input, $depth);
            $base = $this->applyInvoiceAccountingMonthFilter($base, $input);
            // Hard guard: summary must never include soft-deleted expenses.
            $base->where('tpo.del_flag', '=', ExpensesOrder::STATUS_ACTIVE);

            // Always aggregate categories (needed for parent/leaf mode lookups)
            // Root mode will add additional categories from expense_has_category table

            log_message('[Aggregation Decision]', [
                'type' => $type,
                'mode' => $mode,
            ]);

            $collection = match ($type) {
                'store' => $this->aggregateThirdByStore($base, $calcField),
                'store_area' => $this->aggregateThirdByStoreArea($base, $calcField),
                default => $this->aggregateThirdByCategory($base, $calcField, $depth), // child totals (by category)
            };
            // ✅ For category summary, also include ExpenseCategory (EC_) totals
            $expenseCategoryCollection = null;
            if ($type === 'category') {
                $expenseCategoryCollection = $this->aggregateThirdByExpenseCategory($base, $calcField);
            }

            if ($collection instanceof LazyCollection) {
                $collection = $collection->collect();
            }

            // -----------------------------
            // Non-category types: unchanged
            // -----------------------------
            if ($type === 'store' || $type === 'store_area') {
                $rows = $collection
                    ->map(function ($row) use ($taxNorm, $shouldApplyTax) {
                        $arr = (array) $row; // ✅ FIX

                        $baseAmount = (float) ($arr['total_amount'] ?? 0);
                        $final = $this->applyDisplayTaxToAggregatedAmount($baseAmount, $taxNorm, $shouldApplyTax);
                        $arr['total_amount'] = (int) $final; // already rounded by applyDisplayTaxToAggregatedAmount (trait)

                        return $arr;
                    })
                    ->values()
                    ->all();

                return $type === 'store' ? ['storeSummary' => $rows] : ['storeAreaSummary' => $rows];
            }

            // -----------------------------
            // ✅ Parent Category: line-based total (quantity * price) using importable line filters
            // and invoice accounting month matching per (expense_id, product_id).
            // -----------------------------
            if ($type === 'parent_category') {
                $base = $this->buildThirdPartyBaseQuery($input, 1);
                $base = $this->applyInvoiceAccountingMonthFilter($base, $input);
                $parentCategoryTotals = $this->aggregateLineCostByParentCategoryLabel($base);

                $items = [];
                foreach ($parentCategoryTotals as $parentName => $amount) {
                    $baseAmount = (float) $amount;
                    $final = $this->applyDisplayTaxToAggregatedAmount($baseAmount, $taxNorm, $shouldApplyTax);

                    if ($final <= 0) {
                        continue;
                    }

                    $items[] = [
                        'id' => md5($parentName),
                        'name' => $parentName,
                        'label' => $parentName,
                        'parent_category_name' => $parentName,
                        'total_amount' => (int) $final, // already rounded by applyDisplayTaxToAggregatedAmount (trait)
                    ];
                }

                usort($items, fn ($a, $b) => $b['total_amount'] <=> $a['total_amount']);

                return [
                    'categorySummary' => $items,
                    'drilldown' => [
                        'mode' => 'root',
                        'token' => null,
                    ],
                ];
            }

            // -----------------------------
            // ✅ Category drilldown
            // -----------------------------
            // token from UI (take first)
            $raw = $input->category_ids ?? ($input->category_id ?? null);
            $token = is_array($raw) ? $raw[0] ?? null : $raw;
            $token = is_string($token) ? trim($token) : $token;
            $requestedMode = $input->mode ?? 'root';
            $mode = $requestedMode;
            $pmcId = null;
            $selectedCategoryId = null;
            $parentIdForLeaf = null;
            $tokenKind = null;

            if (filled($token) && is_string($token)) {
                if (str_starts_with($token, 'MAIN_P_')) {
                    $tokenKind = 'main';
                    $pmcId = (int) substr($token, 7);
                } elseif (str_starts_with($token, 'P_')) {
                    $tokenKind = 'parent';
                    $selectedCategoryId = (int) substr($token, 2);
                } elseif (ctype_digit($token)) {
                    $tokenKind = 'leaf';
                    $selectedCategoryId = (int) $token;

                    $pid = CategoryRelations::query()
                        ->where('category_id', $selectedCategoryId)
                        ->where('del_flag', '=', false)
                        ->value('parent_category_id');

                    $parentIdForLeaf = $pid ? (int) $pid : $selectedCategoryId;
                }
            }

            // Mode mapping rules requested by UI:
            // MAIN_P_*:
            //   mode=root   => show parent categories under this MAIN_P
            //   mode=parent => show all MAIN_P_* buckets
            // P_*:
            //   mode=root   => split into child categories under this P_*
            //   mode=parent => show parent of this P_*, fallback to connected MAIN_P
            if ($tokenKind === 'main') {
                if ($requestedMode === 'root') {
                    $mode = 'main';
                } elseif ($requestedMode === 'parent') {
                    $mode = 'root';
                    $token = null; // root list of all MAIN_P_* buckets
                    $pmcId = null;
                }
            } elseif ($tokenKind === 'parent') {
                if ($requestedMode === 'root') {
                    $mode = 'parent';
                } elseif ($requestedMode === 'parent') {
                    $mode = 'parent_up';
                }
            } elseif ($tokenKind === 'leaf') {
                // Numeric leaf token support:
                // - mode=root   => show leaf siblings under its parent
                // - mode=parent => show parent bucket (or fallback MAIN_P)
                if ($requestedMode === 'root') {
                    $mode = 'leaf';
                } elseif ($requestedMode === 'parent') {
                    $mode = 'parent_up';
                }
            }

            // Build expense-category items (always safe; may be empty)
            $expenseCategoryItems = ($expenseCategoryCollection instanceof Collection)
                ? $expenseCategoryCollection
                : collect($expenseCategoryCollection ?? []);

            $expenseCategoryItems = $expenseCategoryItems
                ->map(function ($row) use ($taxNorm, $shouldApplyTax) {
                    $arr = is_array($row)
                        ? $row
                        : (is_object($row) && method_exists($row, 'toArray') ? $row->toArray() : (array) $row);
                    $id = (int) ($arr['expense_category_id'] ?? 0);
                    $name = (string) ($arr['expenses_category_name'] ?? ($arr['label'] ?? ''));
                    $baseAmount = (float) ($arr['total_amount'] ?? 0);
                    $final = $this->applyDisplayTaxToAggregatedAmount($baseAmount, $taxNorm, $shouldApplyTax);

                    return [
                        'kind' => 'expense_category',
                        'id' => $id,
                        'name' => $name,
                        'token' => $id > 0 ? 'EC_'.$id : null,
                        'total_amount' => (int) $final, // already rounded by applyDisplayTaxToAggregatedAmount (trait)
                    ];
                })
                ->filter(fn ($r) => ($r['id'] ?? 0) > 0 && ($r['total_amount'] ?? 0) > 0)
                ->values();

            // Handle empty collection for non-root modes
            if ($collection->isEmpty()) {
                // If there are no Category totals but there ARE expense categories, return them (root only)
                if ($mode === 'root' && $expenseCategoryItems->isNotEmpty()) {
                    $items = $expenseCategoryItems->all();
                    usort($items, fn ($a, $b) => ($b['total_amount'] ?? 0) <=> ($a['total_amount'] ?? 0));

                    return [
                        'categorySummary' => $items,
                        'drilldown' => [
                            'mode' => $mode,
                            'token' => $token,
                        ],
                    ];
                }

                // even if empty, still return proper shape for drill UI
                return [
                    'categorySummary' => [],
                    'drilldown' => [
                        'mode' => $mode,
                        'token' => $token,
                    ],
                ];
            }

            // =========================================================
            // Normal category processing (non-root mode)
            // =========================================================
            $childRows = $collection
                ->map(function ($row) use ($taxNorm, $shouldApplyTax) {
                    $arr = is_array($row)
                        ? $row
                        : (is_object($row) && method_exists($row, 'toArray') ? $row->toArray() : json_decode(json_encode($row), true));

                    $cid = (int) ($arr['category_id'] ?? 0);
                    $cname = (string) ($arr['category_name'] ?? 'カテゴリ未指定');

                    $baseAmount = (float) ($arr['total_amount'] ?? 0);
                    $final = $this->applyDisplayTaxToAggregatedAmount($baseAmount, $taxNorm, $shouldApplyTax);

                    return [
                        'category_id' => $cid,
                        'category_name' => $cname,
                        'total_amount' => (int) $final, // already rounded by applyDisplayTaxToAggregatedAmount (trait)
                    ];
                })
                ->filter(fn ($r) => ($r['category_id'] ?? 0) > 0 && ($r['total_amount'] ?? 0) > 0)
                ->values();

            // Strict line-based simple grouping modes for category summary:
            // - root   => group by product main category
            // - parent => group by parent category
            if ($type === 'category' && in_array($mode, ['root', 'parent'], true) && ! filled($token)) {
                $totalsByCategoryId = [];
                foreach ($childRows as $r) {
                    $cid = (int) ($r['category_id'] ?? 0);
                    if ($cid <= 0) {
                        continue;
                    }
                    $totalsByCategoryId[$cid] = ($totalsByCategoryId[$cid] ?? 0) + (int) ($r['total_amount'] ?? 0);
                }

                if ($totalsByCategoryId !== []) {
                    $categoryMeta = Category::query()
                        ->whereIn('category_id', array_keys($totalsByCategoryId))
                        ->where('del_flag', Category::STATUS_ACTIVE)
                        ->get(['category_id', 'category_name', 'product_main_category_id'])
                        ->keyBy('category_id');

                    $items = [];
                    if ($mode === 'root') {
                        $pmcTotals = [];
                        foreach ($totalsByCategoryId as $cid => $amt) {
                            $pmcId = (int) ($categoryMeta[$cid]->product_main_category_id ?? 0);
                            if ($pmcId <= 0) {
                                continue;
                            }
                            $pmcTotals[$pmcId] = ($pmcTotals[$pmcId] ?? 0) + (int) $amt;
                        }
                        $pmcNames = ProductMainCategory::query()
                            ->whereIn('id', array_keys($pmcTotals))
                            ->pluck('name', 'id')
                            ->all();

                        foreach ($pmcTotals as $pmcId => $amt) {
                            if ($amt <= 0) {
                                continue;
                            }
                            $items[] = [
                                'id' => (int) $pmcId,
                                'name' => (string) ($pmcNames[$pmcId] ?? 'カテゴリ未指定'),
                                'label' => (string) ($pmcNames[$pmcId] ?? 'カテゴリ未指定'),
                                'token' => 'MAIN_P_'.(int) $pmcId,
                                'total_amount' => (int) $amt,
                            ];
                        }
                    } else {
                        $parentMap = CategoryRelations::query()
                            ->whereIn('category_id', array_keys($totalsByCategoryId))
                            ->where('del_flag', false)
                            ->pluck('parent_category_id', 'category_id')
                            ->all();
                        $parentTotals = [];
                        foreach ($totalsByCategoryId as $cid => $amt) {
                            $parentId = (int) ($parentMap[$cid] ?? 0);
                            $keyId = $parentId > 0 ? $parentId : $cid;
                            $parentTotals[$keyId] = ($parentTotals[$keyId] ?? 0) + (int) $amt;
                        }
                        $parentNames = Category::query()
                            ->whereIn('category_id', array_keys($parentTotals))
                            ->where('del_flag', Category::STATUS_ACTIVE)
                            ->pluck('category_name', 'category_id')
                            ->all();

                        foreach ($parentTotals as $pid => $amt) {
                            if ($amt <= 0) {
                                continue;
                            }
                            $items[] = [
                                'id' => (int) $pid,
                                'name' => (string) ($parentNames[$pid] ?? 'カテゴリ未指定'),
                                'label' => (string) ($parentNames[$pid] ?? 'カテゴリ未指定'),
                                'token' => 'P_'.(int) $pid,
                                'total_amount' => (int) $amt,
                            ];
                        }
                    }

                    usort($items, fn ($a, $b) => ($b['total_amount'] ?? 0) <=> ($a['total_amount'] ?? 0));

                    return [
                        'categorySummary' => $items,
                        'drilldown' => [
                            'mode' => $mode,
                            'token' => $token,
                        ],
                    ];
                }
            }

            if ($childRows->isEmpty()) {
                if ($mode === 'root' && $expenseCategoryItems->isNotEmpty()) {
                    $items = $expenseCategoryItems->all();
                    usort($items, fn ($a, $b) => ($b['total_amount'] ?? 0) <=> ($a['total_amount'] ?? 0));

                    return [
                        'categorySummary' => $items,
                        'drilldown' => [
                            'mode' => $mode,
                            'token' => $token,
                        ],
                    ];
                }

                return [
                    'categorySummary' => [],
                    'drilldown' => [
                        'mode' => $mode,
                        'token' => $token,
                    ],
                ];
            }

            // Header allocation (product + ehc + orphans) — used for root, parent (P_), leaf, and main drilldowns.
            // aggregateThirdByCategory alone drops expenses that only match via ehc after dummy ehp rows; totals must match parent_category summary.
            $allocationExpenseIds = (clone $base)
                ->distinct()
                ->selectRaw('tpo.expense_id')
                ->pluck('expense_id')
                ->map(fn ($v) => (int) $v)
                ->all();
            $leafAlloc = $this->buildLeafLinkedCategoryTotalsPreTax($allocationExpenseIds);
            $totalByCategoryIdAllocated = [];
            foreach ($leafAlloc['linked'] as $cid => $rawAmt) {
                $totalByCategoryIdAllocated[(int) $cid] = (int) $this->applyDisplayTaxToAggregatedAmount((float) $rawAmt, $taxNorm, $shouldApplyTax); // trait-rounded
            }
            $unspecifiedSummaryAmount = (int) $this->applyDisplayTaxToAggregatedAmount((float) $leafAlloc['unspecified_base'], $taxNorm, $shouldApplyTax); // trait-rounded

            // =========================================================
            // 2) Build drilldown list "items" based on mode (uses $totalByCategoryIdAllocated + カテゴリ未指定)
            // =========================================================
            $items = [];

            if ($mode === 'root') {
                log_message('[Category Summary] Entering ROOT mode');
                // ✅ root: Use ExpenseHasCategory table to build category hierarchy
                $expenseIds = $allocationExpenseIds;

                log_message('[Root Mode] Step 1: Expense IDs', ['count' => count($expenseIds), 'ids' => $expenseIds]);

                if (empty($expenseIds)) {
                    // No expenses in date range, return only expense categories
                    foreach ($expenseCategoryItems as $ec) {
                        $items[] = $ec;
                    }
                    usort($items, fn ($a, $b) => ($b['total_amount'] ?? 0) <=> ($a['total_amount'] ?? 0));

                    return [
                        'categorySummary' => $items,
                        'drilldown' => [
                            'mode' => $mode,
                            'token' => $token,
                        ],
                    ];
                }

                $linkedCategoryTotals = $leafAlloc['linked'];
                $unspecifiedFinal = $unspecifiedSummaryAmount;

                log_message('[Root Mode] Step 3: Merged Category Totals', [
                    'linkedCategoryTotals' => $linkedCategoryTotals,
                    'count' => count($linkedCategoryTotals),
                    'unspecified_amount' => $unspecifiedFinal,
                ]);

                if (empty($linkedCategoryTotals) && $unspecifiedFinal <= 0) {
                    // No master categories linked, return only expense categories
                    foreach ($expenseCategoryItems as $ec) {
                        $items[] = $ec;
                    }
                    usort($items, fn ($a, $b) => ($b['total_amount'] ?? 0) <=> ($a['total_amount'] ?? 0));

                    return [
                        'categorySummary' => $items,
                        'drilldown' => [
                            'mode' => $mode,
                            'token' => $token,
                        ],
                    ];
                }

                if (empty($linkedCategoryTotals) && $unspecifiedFinal > 0) {
                    $items[] = [
                        'kind' => 'category',
                        'id' => -1,
                        'name' => 'カテゴリ未指定',
                        'label' => 'カテゴリ未指定',
                        'token' => null,
                        'total_amount' => $unspecifiedFinal,
                    ];
                    foreach ($expenseCategoryItems as $ec) {
                        $items[] = $ec;
                    }
                    usort($items, fn ($a, $b) => ($b['total_amount'] ?? 0) <=> ($a['total_amount'] ?? 0));

                    return [
                        'categorySummary' => $items,
                        'drilldown' => [
                            'mode' => $mode,
                            'token' => $token,
                        ],
                    ];
                }

                // 2) Build parent => children[] mapping from CategoryRelations
                $relRows = CategoryRelations::query()
                    ->where('del_flag', '=', false)
                    ->get(['parent_category_id', 'category_id']);

                $parentToChildren = [];
                foreach ($relRows as $r) {
                    $pid = (int) $r->parent_category_id;
                    $cid = (int) $r->category_id;

                    if ($pid <= 0 || $cid <= 0) {
                        continue;
                    }

                    $parentToChildren[$pid] ??= [];
                    $parentToChildren[$pid][] = $cid;
                }

                // 3) For each linked category, determine if it's a parent or child
                $displayItems = []; // parent_id => totals

                foreach ($linkedCategoryTotals as $catId => $catTotal) {
                    // Check if this category has a parent (is a child)
                    $hasParent = false;
                    foreach ($parentToChildren as $pid => $children) {
                        if (in_array($catId, $children, true)) {
                            // This category is a child of $pid
                            $displayItems[$pid] ??= 0;
                            $displayItems[$pid] += (int) $catTotal;
                            $hasParent = true;
                            break;
                        }
                    }

                    // If no parent, display the category itself
                    if (! $hasParent) {
                        $displayItems[$catId] ??= 0;
                        $displayItems[$catId] += (int) $catTotal;
                    }
                }

                // 4) Resolve category names and build items
                $itemIds = array_keys($displayItems);
                $categoryNames = Category::query()
                    ->where('del_flag', Category::STATUS_ACTIVE)
                    ->whereIn('category_id', $itemIds)
                    ->pluck('category_name', 'category_id')
                    ->all();

                foreach ($displayItems as $id => $total) {
                    // Apply tax normalization
                    $baseAmount = (float) $total;
                    $final = $this->applyDisplayTaxToAggregatedAmount($baseAmount, $taxNorm, $shouldApplyTax);

                    if ($final <= 0) {
                        continue;
                    }

                    $items[] = [
                        'kind' => 'category',
                        'id' => (int) $id,
                        'name' => (string) ($categoryNames[$id] ?? "Unknown({$id})"),
                        'token' => 'C_'.(int) $id,
                        'total_amount' => (int) round($final),
                    ];
                }

                if ($unspecifiedFinal > 0) {
                    $items[] = [
                        'kind' => 'category',
                        'id' => -1,
                        'name' => 'カテゴリ未指定',
                        'label' => 'カテゴリ未指定',
                        'token' => null,
                        'total_amount' => $unspecifiedFinal,
                    ];
                }

                // append expense categories (EC_) and re-sort
                foreach ($expenseCategoryItems as $ec) {
                    $items[] = $ec;
                }
                usort($items, fn ($a, $b) => ($b['total_amount'] ?? 0) <=> ($a['total_amount'] ?? 0));

                log_message('[Category Root Mode] Final Result:', [
                    'displayItems' => $displayItems,
                    'itemsCount' => count($items),
                    'items' => $items,
                ]);

                return [
                    'categorySummary' => $items,
                    'drilldown' => [
                        'mode' => $mode,
                        'token' => $token,
                    ],
                ];
            }

            if ($mode === 'main') {
                $pmcId = (int) ($pmcId ?? 0);

                if ($pmcId <= 0) {
                    return [
                        'categorySummary' => [],
                        'drilldown' => [
                            'mode' => $mode,
                            'token' => $token,
                            'pmc_id' => null,
                        ],
                    ];
                }

                /**
                 * We want:
                 * - List P_{parent_category_id} (parents under this main category)
                 * - total_amount(parent) = SUM(allocated[child_id]) for all children under that parent
                 *
                 * NOTE:
                 * - Do NOT use $c->parent_category_name (usually not a column on Category)
                 * - Use CategoryRelations as the source of parent-child structure
                 */

                // 1) Load relations for this main category: parent_id -> child_id
                $relRows = CategoryRelations::query()
                    ->where('del_flag', '=', false)
                    ->get(['parent_category_id', 'category_id']);

                if ($relRows->isEmpty()) {
                    return [
                        'categorySummary' => [],
                        'drilldown' => [
                            'mode' => $mode,
                            'token' => $token,
                            'pmc_id' => $pmcId,
                        ],
                    ];
                }

                // 2) Build parent => children[] map
                $parentToChildren = [];
                foreach ($relRows as $r) {
                    $pid = (int) $r->parent_category_id;
                    $cid = (int) $r->category_id;

                    if ($pid <= 0 || $cid <= 0) {
                        continue;
                    }

                    $parentToChildren[$pid] ??= [];
                    $parentToChildren[$pid][] = $cid;
                }

                if (empty($parentToChildren)) {
                    return [
                        'categorySummary' => [],
                        'drilldown' => [
                            'mode' => $mode,
                            'token' => $token,
                            'pmc_id' => $pmcId,
                        ],
                    ];
                }

                // 3) Resolve parent names
                $parentIds = array_keys($parentToChildren);

                $parentNames = Category::query()
                    ->where('del_flag', Category::STATUS_ACTIVE)
                    ->where('product_main_category_id', '=', $pmcId)
                    ->whereIn('category_id', $parentIds)
                    ->pluck('category_name', 'category_id')
                    ->all();

                // 4) Compute totals for each parent by summing its children totals
                $items = [];

                foreach ($parentToChildren as $pid => $childIds) {
                    // avoid double-counting if relation has duplicates
                    $childIds = array_values(array_unique(array_map('intval', $childIds)));

                    $sum = 0;
                    foreach ($childIds as $childId) {
                        $sum += (int) ($totalByCategoryIdAllocated[$childId] ?? 0);
                    }
                    // Import / master link on parent category_id itself (not a leaf)
                    $sum += (int) ($totalByCategoryIdAllocated[$pid] ?? 0);

                    // skip 0-total parents
                    if ($sum <= 0) {
                        continue;
                    }

                    $items[] = [
                        'parent_category_id' => (int) $pid,
                        'parent_category_name' => (string) ($parentNames[$pid] ?? 'カテゴリ未指定'),
                        'token' => 'P_'.(int) $pid,
                        'total_amount' => (int) $sum,
                        'children' => [], // you can fill later if UI needs
                    ];
                }

                if ($unspecifiedSummaryAmount > 0) {
                    $items[] = [
                        'parent_category_id' => -1,
                        'parent_category_name' => 'カテゴリ未指定',
                        'token' => '',
                        'total_amount' => $unspecifiedSummaryAmount,
                        'children' => [],
                    ];
                }

                // 5) Sort by total desc
                usort($items, fn ($a, $b) => ((int) ($b['total_amount'] ?? 0)) <=> ((int) ($a['total_amount'] ?? 0)));

                return [
                    'categorySummary' => $items,
                    'drilldown' => [
                        'mode' => $mode,
                        'token' => $token,
                        'pmc_id' => $pmcId,
                    ],
                ];
            }

            if ($mode === 'parent_up') {
                $currentParentId = (int) ($selectedCategoryId ?? 0);
                if ($currentParentId <= 0) {
                    return [
                        'categorySummary' => [],
                        'drilldown' => [
                            'mode' => $requestedMode,
                            'token' => $token,
                        ],
                    ];
                }

                $upperParentId = (int) (CategoryRelations::query()
                    ->where('category_id', $currentParentId)
                    ->where('del_flag', '=', false)
                    ->value('parent_category_id') ?? 0);

                // When token is a leaf and UI asks parent-mode, show the full parent bucket total
                // under current non-category filters (month/store/area/group), not only the selected leaf.
                if ($tokenKind === 'leaf' && $upperParentId > 0) {
                    $parentScopeInput = clone $input;
                    $parentScopeInput->category_ids = null;
                    $parentScopeInput->category_id = null;

                    $parentScopeBase = $this->buildThirdPartyBaseQuery($parentScopeInput, $depth);
                    $parentScopeBase = $this->applyInvoiceAccountingMonthFilter($parentScopeBase, $parentScopeInput);
                    // Hard guard for leaf->parent rollup path as well.
                    $parentScopeBase->where('tpo.del_flag', '=', ExpensesOrder::STATUS_ACTIVE);
                    $parentScopeExpenseIds = (clone $parentScopeBase)
                        ->distinct()
                        ->selectRaw('tpo.expense_id')
                        ->pluck('expense_id')
                        ->map(fn ($v) => (int) $v)
                        ->all();
                    $parentScopeLeafAlloc = $this->buildLeafLinkedCategoryTotalsPreTax($parentScopeExpenseIds);
                    $parentScopeTotalsByCategoryId = [];
                    foreach ($parentScopeLeafAlloc['linked'] as $cid => $rawAmt) {
                        $parentScopeTotalsByCategoryId[(int) $cid] = (int) round($this->applyDisplayTaxToAggregatedAmount((float) $rawAmt, $taxNorm, $shouldApplyTax));
                    }

                    $childIds = CategoryRelations::query()
                        ->where('parent_category_id', $upperParentId)
                        ->where('del_flag', '=', false)
                        ->pluck('category_id')
                        ->map(fn ($v) => (int) $v)
                        ->all();

                    $sum = 0;
                    foreach (array_values(array_unique($childIds)) as $cid) {
                        $sum += (int) ($parentScopeTotalsByCategoryId[$cid] ?? 0);
                    }
                    $sum += (int) ($parentScopeTotalsByCategoryId[$upperParentId] ?? 0);

                    $name = (string) (Category::query()
                        ->where('category_id', $upperParentId)
                        ->where('del_flag', Category::STATUS_ACTIVE)
                        ->value('category_name') ?? 'カテゴリ未指定');

                    $items = $sum > 0 ? [[
                        'id' => (int) $upperParentId,
                        'name' => $name,
                        'label' => $name,
                        'token' => 'P_'.(int) $upperParentId,
                        'total_amount' => (int) $sum,
                    ]] : [];

                    return [
                        'categorySummary' => $items,
                        'drilldown' => [
                            'mode' => $requestedMode,
                            'token' => $token,
                        ],
                    ];
                }

                // 1) Parent-of-parent exists -> return that parent bucket
                // For P_* token in parent mode, UI expects MAIN_P bucket fallback total
                // (e.g. 売場備品 -> 建設備品 main total), so skip this branch for tokenKind=parent.
                if ($upperParentId > 0 && $tokenKind !== 'parent') {
                    $childIds = CategoryRelations::query()
                        ->where('parent_category_id', $upperParentId)
                        ->where('del_flag', '=', false)
                        ->pluck('category_id')
                        ->map(fn ($v) => (int) $v)
                        ->all();

                    $sum = 0;
                    foreach (array_values(array_unique($childIds)) as $cid) {
                        $sum += (int) ($totalByCategoryIdAllocated[$cid] ?? 0);
                    }
                    $sum += (int) ($totalByCategoryIdAllocated[$upperParentId] ?? 0);

                    $name = (string) (Category::query()
                        ->where('category_id', $upperParentId)
                        ->where('del_flag', Category::STATUS_ACTIVE)
                        ->value('category_name') ?? 'カテゴリ未指定');

                    $items = $sum > 0 ? [[
                        'id' => (int) $upperParentId,
                        'name' => $name,
                        'label' => $name,
                        'token' => 'P_'.(int) $upperParentId,
                        'total_amount' => (int) $sum,
                    ]] : [];

                    return [
                        'categorySummary' => $items,
                        'drilldown' => [
                            'mode' => $requestedMode,
                            'token' => $token,
                        ],
                    ];
                }

                // 2) No parent -> fallback to connected MAIN_P bucket
                $fallbackPmcId = (int) (Category::query()
                    ->where('category_id', $currentParentId)
                    ->value('product_main_category_id') ?? 0);

                if ($fallbackPmcId <= 0) {
                    return [
                        'categorySummary' => [],
                        'drilldown' => [
                            'mode' => $requestedMode,
                            'token' => $token,
                        ],
                    ];
                }

                $pmcCategoryIds = Category::query()
                    ->where('product_main_category_id', '=', $fallbackPmcId)
                    ->where('del_flag', Category::STATUS_ACTIVE)
                    ->pluck('category_id')
                    ->map(fn ($v) => (int) $v)
                    ->all();

                $pmcSum = 0;
                foreach (array_values(array_unique($pmcCategoryIds)) as $cid) {
                    $pmcSum += (int) ($totalByCategoryIdAllocated[$cid] ?? 0);
                }

                $pmcName = (string) (ProductMainCategory::query()->where('id', $fallbackPmcId)->value('name') ?? 'カテゴリ未指定');
                $items = $pmcSum > 0 ? [[
                    'id' => (int) $fallbackPmcId,
                    'name' => $pmcName,
                    'label' => $pmcName,
                    'token' => 'MAIN_P_'.(int) $fallbackPmcId,
                    'total_amount' => (int) $pmcSum,
                ]] : [];

                return [
                    'categorySummary' => $items,
                    'drilldown' => [
                        'mode' => $requestedMode,
                        'token' => $token,
                    ],
                ];
            }

            if ($mode === 'parent') {
                // ✅ P_: list its children (leaf tokens numeric)
                $childIds = CategoryRelations::query()
                    ->where('parent_category_id', (int) $selectedCategoryId)
                    ->where('del_flag', '=', false)
                    ->pluck('category_id')
                    ->map(fn ($v) => (int) $v)
                    ->all();

                if (! empty($childIds)) {
                    $names = Category::query()->whereIn('category_id', $childIds)->pluck('category_name', 'category_id')->all();

                    foreach ($childIds as $cid) {
                        $total = (int) ($totalByCategoryIdAllocated[$cid] ?? 0);
                        if ($total <= 0) {
                            continue;
                        }

                        $items[] = [
                            'category_id' => (int) $cid,
                            'category_name' => (string) ($names[$cid] ?? 'カテゴリ未指定'),
                            'token' => (string) $cid, // numeric leaf token
                            'total_amount' => $total,
                        ];
                    }
                }

                // Keep strict child-only semantics for P_* root drilldown:
                // do not fold parent-master allocation into this payload,
                // otherwise P_* child total diverges from parent-mode total.
                // (Unspecified/parent-master allocation should stay out of child split.)

                usort($items, fn ($a, $b) => ($b['total_amount'] ?? 0) <=> ($a['total_amount'] ?? 0));

                return [
                    'categorySummary' => $items,
                    'drilldown' => [
                        'mode' => $mode,
                        'token' => $token,
                        'parent_category_id' => (int) $selectedCategoryId,
                    ],
                ];
            }

            if ($mode === 'leaf') {
                // ✅ leaf: list siblings (parent children)
                $sibIds = CategoryRelations::query()
                    ->where('parent_category_id', (int) $parentIdForLeaf)
                    ->where('del_flag', '=', false)
                    ->pluck('category_id')
                    ->map(fn ($v) => (int) $v)
                    ->all();

                if (! empty($sibIds)) {
                    $names = Category::query()->whereIn('category_id', $sibIds)->pluck('category_name', 'category_id')->all();

                    foreach ($sibIds as $cid) {
                        $total = (int) ($totalByCategoryIdAllocated[$cid] ?? 0);
                        if ($total <= 0) {
                            continue;
                        }

                        $items[] = [
                            'category_id' => (int) $cid,
                            'category_name' => (string) ($names[$cid] ?? 'カテゴリ未指定'),
                            'token' => (string) $cid,
                            'total_amount' => $total,
                        ];
                    }
                }

                $allocatedOnParentMasterLeaf = (int) ($totalByCategoryIdAllocated[(int) $parentIdForLeaf] ?? 0);
                $unspecifiedCombinedLeaf = $unspecifiedSummaryAmount + $allocatedOnParentMasterLeaf;

                if ($unspecifiedCombinedLeaf > 0) {
                    $items[] = [
                        'category_id' => -1,
                        'category_name' => 'カテゴリ未指定',
                        'token' => '',
                        'total_amount' => $unspecifiedCombinedLeaf,
                    ];
                }

                usort($items, fn ($a, $b) => ($b['total_amount'] ?? 0) <=> ($a['total_amount'] ?? 0));

                return [
                    'categorySummary' => $items,
                    'drilldown' => [
                        'mode' => $mode,
                        'token' => $token,
                        'parent_category_id' => (int) $parentIdForLeaf,
                        'leaf_category_id' => (int) $selectedCategoryId,
                    ],
                ];
            }

            // fallback (shouldn't happen)
            return [
                'categorySummary' => [],
                'drilldown' => [
                    'mode' => $mode,
                    'token' => $token,
                ],
            ];
        });
    }

    /**
     * ExpensesOrder(=expense) 用の集計カラムを、設定の field 名から SQL 式に解決する.
     *
     * 例:
     *  - "total_cost"              → "tpo.total_cost"
     *  - "tenantDefine.item_1"     → "CASE ... tod.item_1::numeric ..."
     *  - "tenant_define.item_1"    → (同上: tenantDefine に正規化)
     *  - "tax.tax_percentage"      → "CASE ... tax.tax_percentage::numeric ..."
     */
    protected function resolveThirdAmountExpression(string $field): string
    {
        // -----------------------------
        // 0) default
        // -----------------------------
        if ($field === '' || $field === null) {
            return 'tpo.total_cost';
        }

        $field = trim($field);

        // -----------------------------
        // 1) Normalize field naming
        // -----------------------------
        $field = str_replace('tenant_define.', 'tenantDefine.', $field);
        $field = str_replace('tenant_define', 'tenantDefine', $field);

        // -----------------------------
        // 2) Resolve (table, column)
        // -----------------------------
        $resolved = ExpensesOrder::resolveTableAndColumnForField($field);

        if (! is_array($resolved) || count($resolved) !== 2) {
            return 'tpo.total_cost';
        }

        [$table, $column] = $resolved;

        if (! $table || ! $column) {
            return 'tpo.total_cost';
        }

        // -----------------------------
        // 3) Determine alias (must match your base query joins)
        // -----------------------------
        $baseOrderTable = (new ExpensesOrder)->getTable(); // expense
        $taxTable = (new Tax)->getTable(); // tax
        $tenantDefTable = (new ExpensesOrderTenantDefine)->getTable(); // expense_tenant_define
        $userTable = (new User)->getTable(); // users

        $alias = match ($table) {
            $baseOrderTable => 'tpo', // base expense table alias
            $taxTable => 'tax',
            $tenantDefTable => 'tod',
            $userTable => 'u',
            default => 'tpo',
        };

        $qualified = "{$alias}.{$column}";

        // -----------------------------
        // 4) Cast rules
        // -----------------------------
        // base numeric columns: safe directly
        if ($alias === 'tpo') {
            return $qualified;
        }

        // ✅ PostgreSQL-safe: trim/regex must operate on TEXT (btrim(integer) does not exist)
        $asText = "NULLIF(BTRIM(CAST({$qualified} AS TEXT)), '')";

        return "CASE
            WHEN {$asText} ~ '^[0-9]+(\\.[0-9]+)?$'
              THEN {$asText}::numeric
            ELSE 0
          END";
    }

    protected function toAccountingMonthKey(CarbonInterface $date, int $closingDay): string
    {
        $closingDay = max(1, min(28, $closingDay)); // 28-safe for all months

        // if date day <= closing => same month, else next month
        $bucket =
          $date->day <= $closingDay ? $date->copy()->startOfMonth() : $date->copy()->addMonthNoOverflow()->startOfMonth();

        return $bucket->format('Y-m');
    }

    protected function accountingMonthExpr(string $dateSql, int $closingDay): string
    {
        $closingDay = max(1, min(28, $closingDay));

        // month bucket:
        //   if day(date) <= closingDay -> same month
        //   else -> next month
        return "(
    date_trunc('month', {$dateSql})::date
    + CASE
        WHEN EXTRACT(DAY FROM {$dateSql}) <= {$closingDay} THEN interval '0 month'
        ELSE interval '1 month'
      END
  )::date";
    }

    /**
     * Third-party amount expression SAFE.
     *
     * - If joining expense_has_product (ehp), DO NOT use header totals because it double-counts.
     *   Use line totals (ehp.total_cost) or compute price*qty.
     *
     * - If NOT joining ehp, use header totals (tpo.total_cost) safely.
     */
    protected function resolveThirdAmountExpressionSafe(string $calcField, bool $joinedLines = true): string
    {
        $calcField = trim((string) $calcField);

        // Helper: numeric cast safe (text -> numeric else 0)
        $num = function (string $sql): string {
            $asText = "NULLIF(BTRIM(CAST({$sql} AS TEXT)), '')";

            return "CASE
              WHEN {$asText} ~ '^[0-9]+(\\.[0-9]+)?$' THEN {$asText}::numeric
              ELSE 0
            END";
        };

        // -----------------------------
        // 1) Decide HEADER expression (safe)
        // -----------------------------
        // If calcField is empty or "total_cost", header should be tpo.total_cost.
        // Otherwise resolve via your existing resolver (tod.item_*, tax.*, etc).
        $headerExpr = 'COALESCE(tpo.total_cost, 0)';
        if ($calcField !== '' && $calcField !== 'total_cost') {
            // resolveThirdAmountExpression already returns numeric-safe CASE for non-tpo tables
            $headerExpr = $this->resolveThirdAmountExpression($calcField);

            // If resolveThirdAmountExpression returns a bare tpo.column, wrap with COALESCE
            if (preg_match('/^tpo\.[a-zA-Z0-9_]+$/', $headerExpr)) {
                $headerExpr = "COALESCE({$headerExpr}, 0)";
            }
        }

        // If we are NOT joined with lines, just use header.
        if (! $joinedLines) {
            return $headerExpr;
        }

        // -----------------------------
        // 2) LINE expression (safe)
        // -----------------------------
        // You DO NOT have ehp.total_cost, so compute from existing columns.
        // Adjust these column names if your table uses different names.
        $lineExpr = "(
    {$num('ehp.price')} * {$num('ehp.quantity')}
  )";

        // -----------------------------
        // 3) Key fix: fallback to HEADER if no line row exists
        // -----------------------------
        // When left-joined, if there are no ehp rows, ehp.expense_expense_id is NULL,
        // and we use header once (NOT multiplied).
        return "CASE
            WHEN ehp.expense_expense_id IS NOT NULL THEN COALESCE({$lineExpr}, 0)
            ELSE {$headerExpr}
          END";
    }

    /**
     * For MonthlyCostByCategory chart:
     * Return only Category IDs (C_/P_/numeric) expanded with descendants.
     * Ignore EC_ and MAIN_P_ tokens (those belong to other filters/queries).
     */
    protected function normalizeAndExpandMPCategoryIds(ExpenseCategoryInput $inputs): array
    {
        [, $categoryIds] = $this->parseCategoryTokensV2($inputs);

        return $categoryIds;
    }

    protected function hasMainCategoryFilter(ExpenseCategoryInput $inputs): bool
    {
        $raw = $inputs->category_ids ?? [];
        $raw = is_array($raw) ? $raw : [$raw];

        foreach ($raw as $v) {
            if (is_string($v) && str_starts_with($v, 'MAIN_P_')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Parse mixed tokens.
     * - MAIN_123 => product_main_category_id
     * - P_123    => category_id (EXPAND descendants)
     * - 123      => category_id leaf (NO expand)
     * - C_123    => category_id (your choice; I'd treat like P_ and expand)
     */
    protected function parseCategoryTokensV2(ExpenseCategoryInput $inputs): array
    {
        $raw = $inputs->category_ids ?? ($inputs->category_id ?? []);
        $raw = is_array($raw) ? $raw : [$raw];

        $mainIds = [];
        $leafCatIds = [];
        $expandCatIds = [];

        foreach ($raw as $v) {
            if (! filled($v)) {
                continue;
            }

            $s = (string) $v;

            if (str_starts_with($s, 'MAIN_P_')) {
                $id = (int) substr($s, 7);
                if ($id > 0) {
                    $mainIds[] = $id;
                }

                continue;
            }

            if (str_starts_with($s, 'P_')) {
                $id = (int) substr($s, 2);
                if ($id > 0) {
                    $expandCatIds[] = $id;
                }

                continue;
            }

            if (str_starts_with($s, 'C_')) {
                $id = (int) substr($s, 2);
                if ($id > 0) {
                    $expandCatIds[] = $id;
                } // treat like parent selection

                continue;
            }

            // ✅ no prefix numeric = leaf
            if (ctype_digit($s)) {
                $id = (int) $s;
                if ($id > 0) {
                    $leafCatIds[] = $id;
                }
            }
        }

        $mainIds = array_values(array_unique($mainIds));
        $leafCatIds = array_values(array_unique($leafCatIds));
        $expandCatIds = array_values(array_unique($expandCatIds));

        // ✅ expand only parent-selected ids
        $expanded = [];
        if (! empty($expandCatIds)) {
            $expanded = Category::expandWithDescendantsPortable($expandCatIds);
        }

        // final category filter = expanded parents + leafs
        $categoryIds = array_values(array_unique(array_merge($expanded, $leafCatIds)));

        return [$mainIds, $categoryIds];
    }

    /**
     * Decide drill-down mode based on one selected token.
     *
     * Rules:
     * - empty => ROOT (show product_main_category list)
     * - MAIN_P_{id} => MAIN selected (show main's child categories)
     * - P_{id} => parent category selected (show its child categories)
     * - {id} numeric => leaf selected (show leaf's parent children = siblings)
     */
    protected function resolveDrilldownSelection(ExpenseCategoryInput $inputs): array
    {
        $raw = $inputs->category_ids ?? ($inputs->category_id ?? null);

        // take first token only (drilldown UI normally selects one)
        $token = null;
        if (is_array($raw)) {
            $token = $raw[0] ?? null;
        } else {
            $token = $raw;
        }

        $token = is_string($token) ? trim($token) : $token;

        if (! filled($token)) {
            return ['mode' => 'root', 'pmc_id' => null, 'category_id' => null, 'parent_id' => null];
        }

        if (is_string($token) && str_starts_with($token, 'MAIN_P_')) {
            $pmcId = (int) substr($token, 7);

            return ['mode' => 'main', 'pmc_id' => $pmcId > 0 ? $pmcId : null, 'category_id' => null, 'parent_id' => null];
        }

        if (is_string($token) && str_starts_with($token, 'P_')) {
            $catId = (int) substr($token, 2);

            return ['mode' => 'parent', 'pmc_id' => null, 'category_id' => $catId > 0 ? $catId : null, 'parent_id' => null];
        }

        if (is_string($token) && ctype_digit($token)) {
            $leafId = (int) $token;

            // leaf => resolve its parent id (if none, treat as parent itself)
            $parentId = CategoryRelations::query()
                ->where('category_id', $leafId)
                ->where('del_flag', false)
                ->value('parent_category_id');

            $parentId = $parentId ? (int) $parentId : $leafId;

            return ['mode' => 'leaf', 'pmc_id' => null, 'category_id' => $leafId, 'parent_id' => $parentId];
        }

        // fallback
        return ['mode' => 'root', 'pmc_id' => null, 'category_id' => null, 'parent_id' => null];
    }

    protected function getDrilldownItemsForMonthly(ExpenseCategoryInput $inputs, array $sel): array
    {
        $mode = $sel['mode'];

        if ($mode === 'root') {
            // ✅ first load => return MAIN list
            return ProductMainCategory::query()
                ->where('del_flag', false)
                ->orderBy('sort_no')
                ->get(['id', 'name'])
                ->map(
                    fn ($r) => [
                        'kind' => 'pmc',
                        'id' => (int) $r->id,
                        'name' => (string) $r->name,
                        'token' => 'MAIN_P_'.$r->id,
                    ],
                )
                ->all();
        }

        if ($mode === 'main') {
            $pmcId = (int) ($sel['pmc_id'] ?? 0);
            if ($pmcId <= 0) {
                return [];
            }

            /**
             * ✅ Replace this query to match YOUR schema:
             * Option A) category has product_main_category_id column
             * Option B) pivot table
             */
            return Category::query()
                ->where('del_flag', Category::STATUS_ACTIVE)
                ->where('product_main_category_id', $pmcId) // <-- adjust if needed
                ->orderBy('category_name')
                ->get(['category_id', 'category_name'])
                ->map(
                    fn ($c) => [
                        'kind' => 'category',
                        'id' => (int) $c->category_id,
                        'name' => (string) $c->category_name,
                        'token' => 'P_'.$c->category_id,
                    ],
                )
                ->all();
        }

        if ($mode === 'parent') {
            $parentId = (int) ($sel['category_id'] ?? 0);
            if ($parentId <= 0) {
                return [];
            }

            $childIds = CategoryRelations::query()
                ->where('parent_category_id', $parentId)
                ->where('del_flag', false)
                ->pluck('category_id')
                ->map(fn ($v) => (int) $v)
                ->all();

            if (empty($childIds)) {
                return [];
            }

            $names = Category::query()->whereIn('category_id', $childIds)->pluck('category_name', 'category_id')->all();

            return array_values(
                array_map(
                    fn ($cid) => [
                        'kind' => 'category',
                        'id' => (int) $cid,
                        'name' => (string) ($names[$cid] ?? "Unknown({$cid})"),
                        'token' => (string) $cid, // ✅ numeric leaf
                    ],
                    $childIds,
                ),
            );
        }

        if ($mode === 'leaf') {
            $parentId = (int) ($sel['parent_id'] ?? 0);
            if ($parentId <= 0) {
                return [];
            }

            $sibIds = CategoryRelations::query()
                ->where('parent_category_id', $parentId)
                ->where('del_flag', false)
                ->pluck('category_id')
                ->map(fn ($v) => (int) $v)
                ->all();

            if (empty($sibIds)) {
                return [];
            }

            $names = Category::query()->whereIn('category_id', $sibIds)->pluck('category_name', 'category_id')->all();

            return array_values(
                array_map(
                    fn ($cid) => [
                        'kind' => 'category',
                        'id' => (int) $cid,
                        'name' => (string) ($names[$cid] ?? "Unknown({$cid})"),
                        'token' => (string) $cid,
                    ],
                    $sibIds,
                ),
            );
        }

        return [];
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
     * Accounting month key (YYYY-MM) from the invoice link row only.
     * Expenses with no matching expense_has_invoice row get NULL and are excluded from month filters.
     */
    protected function effectiveAccountingMonthExpr(): string
    {
        return 'inv.accounting_target_month';
    }

    /**
     * Apply invoice accounting month filter to a third-party base query.
     *
     * Supports:
     * - exact: $input->accounting_target_month = 'YYYY-MM'
     * - range: $input->from / $input->to => convert to month keys and whereBetween
     *
     * Assumptions:
     * - ExpensesOrder has expense_id (aliased tpo.expense_id)
     * - invoice table has expense_expense_id and accounting_target_month
     * - Rows without an invoice link are excluded (no expense_date fallback).
     */
    protected function applyInvoiceAccountingMonthFilter(Builder $base, ExpenseCategoryInput $input): Builder
    {
        // Left join invoice rows; month filter uses inv.accounting_target_month only.
        $invoiceTable = (new ExpenseHasInvoice)->getTable();

        // join once
        $joins = $base->getQuery()->joins ?? [];
        $alreadyJoined = false;
        foreach ($joins as $j) {
            if (($j->table ?? '') === $invoiceTable.' as inv') {
                $alreadyJoined = true;
                break;
            }
        }

        if (! $alreadyJoined) {
            $base->join($invoiceTable.' as inv', function ($join) {
                $join->on('inv.expense_expense_id', '=', 'tpo.expense_id')
                    // Match invoice month per product line when line exists; allow header fallback when no line.
                    ->whereRaw('((ehp.product_product_id IS NOT NULL AND inv.product_product_id = ehp.product_product_id) OR ehp.product_product_id IS NULL)')
                    ->where('inv.del_flag', '=', false);
            });
        }

        // Resolve month range keys
        // Get cutoff day (default 20)
        $cutoffDay = (int) (TenantContext::get(TenantContextKey::DASHBOARD_CUT_OFF_DAY->value) ?? 20);
        $today = now();
        $referenceMonth = $today->day >= $cutoffDay ? $today->copy()->addMonth() : $today;

        $from = $input->from ? Carbon::parse($input->from)->startOfMonth() : $referenceMonth->copy()->subMonths(11)->startOfMonth();
        $to = $input->to ? Carbon::parse($input->to)->endOfMonth() : $referenceMonth->copy()->endOfMonth();

        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfMonth(), $from->copy()->endOfMonth()];
        }

        $fromKey = $from->format('Y-m');
        $toKey = $to->format('Y-m');

        $monthExpr = $this->effectiveAccountingMonthExpr();

        // exact month filter
        $targetMonth = filled($input->accounting_target_month) ? trim((string) $input->accounting_target_month) : null;
        if (filled($targetMonth) && preg_match('/^\d{4}-\d{2}$/', $targetMonth)) {
            return $base->whereNotNull('inv.accounting_target_month')
                ->whereRaw("{$monthExpr} = ?", [$targetMonth]);
        }

        // range filter
        return $base->whereNotNull('inv.accounting_target_month')
            ->whereRaw("{$monthExpr} BETWEEN ? AND ?", [$fromKey, $toKey]);
    }

    /**
     * Build monthly trend data from summarizeWithCache() so graph and pie/table
     * share identical aggregation/query logic.
     *
     * @param  string  $trendMode  main|parent_category|category
     */
    protected function buildMonthlyTrendFromSummary(ExpenseCategoryInput $inputs, string $trendMode): array
    {
        $trendMode = in_array($trendMode, ['main', 'parent_category', 'category'], true) ? $trendMode : 'category';

        $MAX_MONTHS = 24;
        $cutoffDay = (int) (TenantContext::get(TenantContextKey::DASHBOARD_CUT_OFF_DAY->value) ?? 20);
        $today = now();
        $referenceMonth = $today->day >= $cutoffDay ? $today->copy()->addMonth() : $today;

        $from = $inputs->from ? Carbon::parse($inputs->from)->startOfMonth() : $referenceMonth->copy()->subMonths(11)->startOfMonth();
        $to = $inputs->to ? Carbon::parse($inputs->to)->endOfMonth() : $referenceMonth->copy()->endOfMonth();
        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfMonth(), $from->copy()->endOfMonth()];
        }

        $months = $this->generateMonthsRange($from->copy()->startOfMonth(), $to->copy()->startOfMonth(), $MAX_MONTHS);
        $targetMonth = filled($inputs->accounting_target_month) ? trim((string) $inputs->accounting_target_month) : null;
        if (filled($targetMonth) && preg_match('/^\d{4}-\d{2}$/', $targetMonth) && ! in_array($targetMonth, $months, true)) {
            $months[] = $targetMonth;
            $months = array_values(array_unique($months));
            sort($months);
        }

        if (empty($months)) {
            return ['months' => [], 'series' => [], 'groups' => [], 'mode' => $trendMode, 'items' => []];
        }

        $tail = implode(':', [
            'monthly_trend_from_summary',
            'mode='.$trendMode,
            'months='.md5(json_encode($months, JSON_UNESCAPED_UNICODE)),
            'hash='.md5(json_encode($inputs->toArray(), JSON_UNESCAPED_UNICODE)),
        ]);

        return ExpenseCategoryCache::remember($tail, function () use ($inputs, $trendMode, $months) {
            $summaryType = 'category';
            $summaryMode = $trendMode === 'parent_category' ? 'parent' : 'root';

            $bucket = []; // key => ['name'=>..., 'id'=>..., 'token'=>..., 'data'=>['YYYY-MM'=>amt]]

            foreach ($months as $month) {
                $snap = clone $inputs;
                $snap->accounting_target_month = $month;
                $snap->mode = $summaryMode;

                $result = $this->summarizeWithCache($snap, $summaryType);
                $rows = is_array($result['categorySummary'] ?? null) ? $result['categorySummary'] : [];

                foreach ($rows as $r) {
                    $id = (int) ($r['id'] ?? $r['category_id'] ?? 0);
                    $token = (string) ($r['token'] ?? '');
                    $name = (string) ($r['label'] ?? $r['name'] ?? $r['category_name'] ?? $r['parent_category_name'] ?? 'カテゴリ未指定');
                    $amount = (float) ($r['total_amount'] ?? $r['amount'] ?? 0);

                    $key = $token !== '' ? $token : ($id > 0 ? 'id_'.$id : 'name_'.md5($name));
                    $bucket[$key]['name'] = $name;
                    $bucket[$key]['id'] = $id;
                    $bucket[$key]['token'] = $token !== '' ? $token : null;
                    $bucket[$key]['data'][$month] = ($bucket[$key]['data'][$month] ?? 0) + $amount;
                }
            }

            $series = [];
            $groups = [];
            $items = [];

            foreach ($bucket as $k => $b) {
                $data = array_map(fn ($m) => (float) ($b['data'][$m] ?? 0), $months);
                $total = array_sum($data);
                if ($total <= 0) {
                    continue;
                }

                $series[] = ['name' => $b['name'], 'data' => $data];
                $groups[] = [
                    'id' => (int) ($b['id'] ?? 0),
                    'key' => $k,
                    'name' => $b['name'],
                    'token' => $b['token'] ?? null,
                    'data' => $data,
                    'total' => $total,
                ];
                $items[] = [
                    'id' => (int) ($b['id'] ?? 0),
                    'name' => $b['name'],
                    'token' => $b['token'] ?? null,
                ];
            }

            usort($groups, fn ($a, $b) => $b['total'] <=> $a['total']);
            usort($series, fn ($a, $b) => array_sum($b['data']) <=> array_sum($a['data']));

            return [
                'months' => $months,
                'series' => $series,
                'groups' => $groups,
                'mode' => $trendMode,
                'items' => $items,
            ];
        });
    }
}
