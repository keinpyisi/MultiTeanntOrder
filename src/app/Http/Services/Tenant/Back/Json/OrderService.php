<?php

namespace App\Http\Services\Tenant\Back\Json;

use App\Http\Inputs\OrderInput;
use App\Http\Repositories\Tenant\Back\Json\OrderRepository;
use App\Http\Traits\PatternTraits;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\DownloadCart;
use App\Models\Tenant\Back\ExpensesOrder;
use App\Models\Tenant\Back\Store;
// If you still need the query builder somewhere else, keep it but alias:
use App\Support\PerformanceProfiler;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;

class OrderService
{
    use PatternTraits;
    use UtalityTraits;

    protected $repository;

    public function __construct(OrderRepository $repository)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->repository = $repository;
    }

    public function index(OrderInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->index($inputs);
    }

    public function store(OrderInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->store($inputs);
    }

    public function show(OrderInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->show($inputs, $tenant_name, $id);
    }

    public function update(OrderInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->update($inputs, $tenant_name, $id);
    }

    public function destroy(OrderInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->destroy($inputs, $tenant_name, $id);
    }

    public function order_list_supplier(OrderInput $inputs, string $tenant_name, string $supplier_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->order_list_supplier($inputs, $tenant_name, $supplier_id);
    }

    public function add_to_cart(OrderInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->add_to_cart($inputs);
    }

    public function update_cart(OrderInput $inputs, $cart_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->update_cart($inputs, $cart_id);
    }

    public function delete_cart(OrderInput $inputs, $cart_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->delete_cart($inputs, $cart_id);
    }

    public function bulk_delete_cart(OrderInput $inputs, array $cart_ids)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->bulk_delete_cart($inputs, $cart_ids);
    }

    public function exportCsvCart(OrderInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->exportCsvCart($inputs);
    }

    public function exportZipDownloadCart(OrderInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->exportZipDownloadCart($inputs);
    }

    public function get_cart(OrderInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->get_cart($inputs);
    }

    public function get_cart_id_by_product(OrderInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->get_cart_id_by_product($inputs);
    }

    public function cart_to_order(OrderInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->cart_to_order($inputs);
    }

    /**
     * Approve/reject an order. Called from OrderJson (direct approve API) and from cart_to_order flow.
     */
    public function approve_reject(OrderInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $order_id = $inputs->id;

        return $this->repository->approve_reject($inputs);
    }

    public function force_order_status_change(OrderInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->force_order_status_change($inputs);
    }

    public function export_order(OrderInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->export_order($inputs, current_tenant());
    }

    public function forceApproveStatusChange(OrderInput $input)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->forceApproveStatusChange($input);
    }

    /**
     * Add a product (or products) to the user's download cart.
     *
     * @param  OrderInput  $inputs  The validated request.
     * @return Collection|\Exception
     */
    public function add_to_download_cart(OrderInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->add_to_download_cart($inputs);
    }

    /**
     * Delete a single download cart item.
     *
     * @param  OrderInput  $inputs  The validated request.
     * @param  int  $download_cart_id  The download cart ID to delete.
     * @return DownloadCart|\Exception
     */
    public function delete_download_cart(OrderInput $inputs, int $download_cart_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->delete_download_cart($inputs, $download_cart_id);
    }

    /**
     * Bulk delete download cart items by product IDs.
     *
     * @param  OrderInput  $inputs  The validated request containing product IDs.
     * @return Collection|\Exception
     */
    public function delete_download_cart_by_products(OrderInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->delete_download_cart_by_products($inputs);
    }

    /**
     * Clear the entire download cart for the current user.
     *
     * @param  OrderInput  $inputs  The validated request.
     * @return Collection|\Exception
     */
    public function clear_download_cart(OrderInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->clear_download_cart($inputs);
    }

    /**
     * Retrieve all download cart items for the current user.
     *
     * @param  OrderInput  $inputs  The validated request.
     * @return LengthAwarePaginator|\Exception
     */
    public function get_download_cart(OrderInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->get_download_cart($inputs);
    }

    public function get_cart_count(OrderInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->get_cart_count($inputs);
    }

    /**
     * Write product chunk (existing)
     */
    private function writeChunkToSheet(Worksheet $sheet, array $rows, array $patternCols, int $startExcelRow): void
    {
        $r = 0;
        foreach ($rows as $expense) {
            $excelRow = $startExcelRow + $r;
            foreach ($patternCols as $colIndex => $colDef) {
                $colLetter = Coordinate::stringFromColumnIndex($colIndex + 1);
                $fieldName = $colDef['name'];
                $value = $this->getExpenseFieldValueByPatternName($expense, $fieldName);
                if (is_string($value) && preg_match('/^\d{11,}$/', $value)) {
                    $sheet->setCellValueExplicit($colLetter.$excelRow, $value, DataType::TYPE_STRING);
                } else {
                    $sheet->setCellValue($colLetter.$excelRow, $value);
                }
            }
            $r++;
        }
    }

    /**
     * 汎用的なフィールド値取得
     * - Product 用の既存パターン
     * - ExpensesOrder 用のパターン (category_name, store, tax_percentage, items[n] など)
     *
     * @param  mixed  $product  Product または ExpensesOrder など
     * @param  string  $fieldName  パターン名 (例: category_name[0], store[0], tax_percentage, items[0] ...)
     * @return string
     */
    protected function getExpenseFieldValueByPatternName($product, string $fieldName)
    {
        // ---- tiny inline access helpers (not new class methods) ----
        $get = static function ($v, string $key) {
            if (is_array($v)) {
                return $v[$key] ?? null;
            }
            if (is_object($v)) {
                // property or attribute
                return $v->$key ?? (method_exists($v, 'getAttribute') ? $v->getAttribute($key) : null);
            }

            return null;
        };

        $toArray = static function ($v) {
            if ($v instanceof Collection) {
                return $v->all();
            }

            return is_array($v) ? $v : (is_iterable($v) ? iterator_to_array($v, false) : []);
        };

        $getIdx = static function ($list, int $i) use ($toArray) {
            $arr = $toArray($list);

            return $arr[$i] ?? null;
        };

        $val = static function ($v) {
            return $v ?? '';
        };

        // -------------------------------------------------
        // 配列系フィールド: foo[0] / store[0] / category_name[0] / etc
        // -------------------------------------------------
        if (preg_match('/^(\w+)\[(\d+)\]$/', $fieldName, $m)) {
            $base = $m[1];
            $index = (int) $m[2];

            switch ($base) {
                case 'category_name':
                    // --- Product パターン: product_categories.{category1..5}.category_name ---
                    $cat = $get($product, 'product_categories');
                    if ($cat) {
                        $prop = 'category'.($index + 1);
                        $catX = $get($cat, $prop);
                        if ($catX) {
                            return $val($get($catX, 'category_name'));
                        }
                    }

                    // --- ExpensesOrder パターン: order_has_categories[index].category.{category_name/expenses_category_name} ---
                    $tpCats = $get($product, 'order_has_categories');
                    if ($tpCats) {
                        $rel = $getIdx($tpCats, $index); // ExpensesOrder
                        $catObj = $get($rel, 'category'); // ExpenseCategory
                        $catName = $get($catObj, 'category_name') ?? $get($catObj, 'expenses_category_name'); // 万一 category_name なら // あなたの定義だとこちらが本命

                        return $val($catName);
                    }

                    return '';

                case 'store_group':
                    // 既存 Product 用: product_categories.store_groups[index].store_group.group_name
                    $cat = $get($product, 'product_categories');
                    if (! $cat) {
                        return '';
                    }
                    $sgs = $get($cat, 'store_groups');
                    $sg = $getIdx($sgs, $index);
                    $sgObj = $get($sg, 'store_group');

                    return $val($get($sgObj, 'group_name'));

                case 'store':
                    // ExpensesOrder 用: order_has_stores[index].store.store_name
                    $stores = $get($product, 'order_has_stores');
                    if (! $stores) {
                        return '';
                    }
                    $rel = $getIdx($stores, $index); // ThirdOrderHasStore
                    $store = $get($rel, 'store'); // Store

                    return $val($get($store, 'store_name'));

                case 'paper_name':
                    $papers = $get($product, 'papers');
                    $p = $getIdx($papers, $index);
                    $paper = $get($p, 'paper');

                    return $val($get($paper, 'paper_name'));

                case 'dept':
                    $depts = $get($product, 'depts');
                    $d = $getIdx($depts, $index);
                    $dept = $get($d, 'dept');

                    return $val($get($dept, 'dept_name'));

                case 'image':
                    $images = $get($product, 'images');
                    if (! is_iterable($images)) {
                        return '';
                    }
                    $img = $getIdx($images, $index);
                    if (! $img) {
                        return '';
                    }
                    $imageObj = is_array($img) ? $img['image'] ?? null : $get($img, 'image');
                    if ($imageObj) {
                        $filename = $get($imageObj, 'image_filename');
                        if (! empty($filename)) {
                            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp', 'tiff', 'svg'];
                            if (in_array($ext, $allowed, true)) {
                                return $filename;
                            }
                        }
                    }

                    return '';

                case 'max_day':
                    $prices = $get($product, 'prices');
                    $price = $getIdx($prices, $index);

                    return $val($get($price, 'max_day'));

                case 'price':
                    $prices = $get($product, 'prices');
                    $price = $getIdx($prices, $index);

                    return $val($get($price, 'price'));

                case 'tenant_define':
                    // items[n] は下の専用ロジックで処理するのでここは空でOK
                    return '';
            }
        }

        // -------------------------------------------------
        // items[n] mapping (tenantDefine->item_{n+1})
        // ProductTenantDefine / ExpensesOrder どちらでもOK
        // -------------------------------------------------
        if (preg_match('/^items\[(\d+)\]$/', $fieldName, $mm)) {
            $n = (int) $mm[1];
            $key = 'item_'.($n + 1); // items[0] => item_1
            $td = $get($product, 'tenant_define');

            return $val($get($td, $key));
        }

        // -------------------------------------------------
        // 単一フィールド
        // -------------------------------------------------
        switch ($fieldName) {
            case 'import_key':
                // Product or ExpensesOrder の ID にフォールバック
                $id = $get($product, 'product_id') ?? ($get($product, 'third_party_order_order_id') ?? $get($product, 'id'));

                return $val($id);

            case 'import_size':
                return $val($get($product, 'size'));

            case 'supplier':
                $sup = $get($product, 'supplier');

                return $val($get($sup, 'supplier_name'));

            case 'tax_percentage':
                // ExpensesOrder: tax_relation.tax_percentage 優先
                $taxPct = null;
                $taxRel = $get($product, 'tax');
                if ($taxRel) {
                    $taxPct = $get($taxRel, 'tax_percentage');
                }

                return $taxPct;

            case 'order_no':
            case 'order_date':
            case 'title':
            case 'total_cost':
                // ExpensesOrder 用
                return $val($get($product, $fieldName));

            case 'product_cd':
            case 'product_name':
            case 'inventory':
            case 'price':
            case 'safety_inventory':
            case 'shipping_days':
            case 'lots':
            case 'material':
            case 'description':
            case 'chirashi_id':
            case 'chirashi_thumbnail':
                // Product 用
                return $val($get($product, $fieldName));

            case 'product_status':
                $st = $get($product, 'status');

                return $val($get($st, 'product_status'));

            case 'created_at':
            case 'updated_at':
                $dt = $get($product, $fieldName);
                if ($dt instanceof CarbonInterface) {
                    return $dt->format('Y-m-d H:i:s');
                }
                if (is_string($dt) && $dt !== '') {
                    return $dt;
                }

                return '';

            case 'dl_file':
                $images = $get($product, 'images');
                if (! is_iterable($images)) {
                    return '';
                }
                foreach ($images as $img) {
                    $imageObj = is_array($img) ? $img['image'] ?? null : $get($img, 'image');
                    if ($imageObj && ! empty($get($imageObj, 'dl_file'))) {
                        return $val($get($imageObj, 'image_filename'));
                    }
                }

                return '';

            default:
                // それ以外は素直にプロパティを返す
                return $val($get($product, $fieldName));
        }
    }

    private function getStoreTotalCount(): int
    {
        return (int) Store::where('del_flag', Store::STATUS_ACTIVE)->count();
    }

    /**
     * Keyset pagination for Store using hydrated models + appends.
     * Returns: ['rows' => array<assoc by JP headers>, 'last_id' => int|null, 'count' => int]
     */
    /**
     * Keyset pagination for Store using hydrated models + appends, with detailed logs.
     * Returns: ['rows' => array<assoc by JP headers>, 'last_id' => int|null, 'count' => int]
     */
    private function fetchStoreRowsChunkKeyset(?int $lastId, int $limit, array $storeMapping, array $columnsMeta): array
    {
        // $t0 = microtime(true);
        $pk = 'store_id';

        try {
            // Decide if we need tenantDefine based on mapping (only if any db_column is item_* or free_items*)
            $needsDefine = false;
            foreach ($columnsMeta as $col) {
                $db = $col['db'] ?? '';
                if ($db && (str_starts_with($db, 'item_') || $db === 'free_items')) {
                    $needsDefine = true;
                    break;
                }
            }

            // 1) Load using scope (keeps query lean, avoids global $with)
            $q = Store::query()
                ->forStoreModal($needsDefine) // <<<<<< use the scope here
                ->where('del_flag', Store::STATUS_ACTIVE)
                ->orderBy($pk);

            if (! is_null($lastId)) {
                $q->where($pk, '>', $lastId);
            }
            $q->limit($limit);

            $tQuery = microtime(true);
            $models = $q->get();
            $msQuery = (int) round((microtime(true) - $tQuery) * 1000);

            $newLastId = optional($models->last())->{$pk};
            /*log_message('[store][chunk][fetched]', [
              'count' => $models->count(),
              'newLastId' => $newLastId,
              'ms_query' => $msQuery,
            ]);
*/
            // 2) Build rows using mapping meta (unchanged)
            $rows = [];
            $tBuild = microtime(true);
            $i = 0;

            foreach ($models as $m) {
                $rowAssoc = [];
                foreach ($columnsMeta as $col) {
                    $jp = $col['jp'] ?? null;
                    $db = $col['db'] ?? null;
                    if (! $jp) {
                        continue;
                    }

                    // Accessors/appends now safe because relations are loaded by the scope
                    $val = $db ? data_get($m, $db) : null;
                    if (is_string($val) && preg_match('/^\d{11,}$/', $val)) {
                        $val = (string) $val;
                    }
                    $rowAssoc[$jp] = $val;
                }
                $rows[] = $rowAssoc;

                if (++$i % 1000 === 0) {
                    /*log_message('[store][chunk][progress]', [
                      'processed' => $i,
                      'ms_so_far' => (int) round((microtime(true) - $tBuild) * 1000),
                    ]);
*/
                }
            }

            return [
                'rows' => $rows,
                'last_id' => $newLastId,
                'count' => count($rows),
            ];
        } catch (Throwable $e) {
            /*log_message('[store][chunk][error] ' . $e->getMessage(), [
              'trace_top' => collect(explode("\n", $e->getTraceAsString()))
                ->take(5)
                ->all(),
            ]);
*/ return [
                'rows' => [],
                'last_id' => $lastId,
                'count' => 0,
            ];
        }
    }

    // Build extra-sheet sources once (from pattern) so we can use after writing main rows.
    private function collectExtraSheetSourcesFromPattern(Spreadsheet $spreadsheet, array $pattern): array
    {
        $extraSheetsByTitle = []; // title => [ ['modal' => object, 'mapping'=>[], 'headerRow'=>1, 'showHints'=>true], ... ]
        $modalCache = [];

        if (! isset($pattern['col']) || ! is_array($pattern['col'])) {
            return $extraSheetsByTitle;
        }

        foreach ($pattern['col'] as $colDef) {
            if (! empty($colDef['extra_sheet_from_modal']) && is_array($colDef['extra_sheet_from_modal'])) {
                $opt = $colDef['extra_sheet_from_modal'];
                $klass = $opt['class'] ?? null;
                $title = $opt['title'] ?? 'Extra';
                $headerRow = (int) ($opt['header_row'] ?? 1);
                $showHints = (bool) ($opt['show_db_hints'] ?? true);

                if ($klass && class_exists($klass)) {
                    if (! isset($modalCache[$klass])) {
                        $modalCache[$klass] = new $klass;
                    }
                    $modal = $modalCache[$klass];
                    $mapping = (array) ($modal->csvMapping ?? []);
                    if ($mapping) {
                        // we don’t dedupe yet—do it when building
                        $extraSheetsByTitle[$title][] = [
                            'modal' => $modal,
                            'mapping' => $mapping,
                            'headerRow' => $headerRow,
                            'showHints' => $showHints,
                        ];
                    }
                }
            }
        }

        return $extraSheetsByTitle;
    }

    private function sanitizeDefinedNamesAndPrintAreas(Spreadsheet $spreadsheet): void
    {
        try {
            $names = $spreadsheet->getDefinedNames();
            $seen = [];
            foreach ($names as $definedName) {
                $name = $definedName->getName();
                $refersTo = (string) $definedName->getValue();
                $ws = $definedName->getWorksheet();
                $scope = $ws ? $ws->getTitle() : '';
                $key = $scope.'|'.$name;

                $remove = false;
                if ($refersTo === '' || stripos($refersTo, '#REF!') !== false) {
                    $remove = true;
                }
                if (strpos($refersTo, '[') !== false && strpos($refersTo, ']') !== false) {
                    $remove = true;
                }

                if (! $remove && preg_match('/^=?(?:\'([^\']+)\'|([^\'!]+))!/u', $refersTo, $m)) {
                    $refSheet = isset($m[1]) && $m[1] !== '' ? $m[1] : $m[2];
                    if (! $spreadsheet->sheetNameExists($refSheet)) {
                        $remove = true;
                    } else {
                        $rangePart = preg_replace('/^=?(?:\'[^\']+\'|[^\'!]+)!/u', '', $refersTo);
                        try {
                            Coordinate::extractAllCellReferencesInRange($rangePart);
                        } catch (Throwable $e) {
                            $remove = true;
                        }
                    }
                }
                if (isset($seen[$key])) {
                    $remove = true;
                }

                if ($remove) {
                    $spreadsheet->removeDefinedName($name, $scope ?: null);
                } else {
                    $seen[$key] = true;
                }
            }

            foreach ($spreadsheet->getWorksheetIterator() as $ws2) {
                $pa = $ws2->getPageSetup()->getPrintArea();
                if ($pa) {
                    try {
                        Coordinate::extractAllCellReferencesInRange($pa);
                    } catch (Throwable $e) {
                        $ws2->getPageSetup()->setPrintArea(null);
                    }
                }
            }
        } catch (Throwable $e) {
            /* /*log_message('sanitize_defined_names_failed: ' . $e->getMessage()); */
        }
    }

    private function buildOneExtraSheet(Spreadsheet $spreadsheet, string $title, array $entries): void
    {
        if (empty($entries)) {
            return;
        }

        // merge mappings from all entries under the same title
        $merged = [];
        $headerRow = 1;
        $showHints = true;
        foreach ($entries as $e) {
            $merged = array_merge($merged, (array) ($e['mapping'] ?? []));
            $headerRow = (int) ($e['headerRow'] ?? $headerRow);
            $showHints = (bool) ($e['showHints'] ?? $showHints);
        }
        $merged = $this->dedupeCsvMapping($merged);

        $finalTitle = $this->ensureUniqueSheetTitle($spreadsheet, (string) $title);
        $meta = $this->buildSheetFromMappingWithMeta($spreadsheet, $finalTitle, $merged, $headerRow, $showHints);

        // gather rows from all modals and write
        $allRows = [];
        foreach ($entries as $e) {
            $modal = $e['modal'] ?? null;
            if ($modal) {
                $rows = $this->resolveModalRows($modal, $merged);
                if (is_array($rows) && $rows) {
                    foreach ($rows as $r) {
                        $allRows[] = (array) $r;
                    }
                }
            }
        }
        if (! empty($allRows)) {
            $this->writeRowsToSheet($meta['sheet'], $meta['columns'], $allRows, $meta['firstDataRow']);
        }
    }

    /** Write many rows to the sheet based on mapping meta. */
    private function writeRowsToSheet(Worksheet $sheet, array $columnsMeta, array $rows, int $startRow): int
    {
        $r = 0;
        foreach ($rows as $row) {
            $rowArr = (array) $row;
            $excelRow = $startRow + $r;

            foreach ($columnsMeta as $meta) {
                $val = $this->valueForMapping($rowArr, $meta);

                // Keep long numerics as text
                if (is_string($val) && preg_match('/^\d{11,}$/', $val)) {
                    $sheet->setCellValueExplicit($meta['letter'].$excelRow, $val, DataType::TYPE_STRING);
                } else {
                    $sheet->setCellValue($meta['letter'].$excelRow, $val);
                }
            }
            $r++;
        }

        return $r;
    }

    private function valueForMapping(array $row, array $colMeta): mixed
    {
        $db = $colMeta['db'] ?? null;
        $jp = $colMeta['jp'] ?? null;

        // Prefer db_column
        if ($db) {
            $v = data_get($row, $db);
            if (! is_null($v)) {
                return $v;
            }
        }
        // Try JP header exact
        if ($jp && array_key_exists($jp, $row)) {
            return $row[$jp];
        }

        // Try snake of JP header
        if ($jp) {
            $snake = strtolower(preg_replace('/[^\p{L}\p{N}]+/u', '_', $jp));
            if (array_key_exists($snake, $row)) {
                return $row[$snake];
            }
        }

        return null;
    }

    /** Resolve rows from modal (several conventions supported). */
    /**
     * Resolve rows from a modal using its Eloquent model/query and the provided mapping.
     *
     * - Will build a select() list from $csvMapping.
     * - db_column may be '' → in that case we skip it.
     * - Returns rows keyed by JP header, in mapping order.
     */
    private function resolveModalRows(object $modal, array $csvMapping): array
    {
        $makeAlias = static function (string $header): string {
            return 'c_'.substr(md5($header), 0, 16);
        };

        /** @var EloquentBuilder|null $builder */
        $builder = null;

        /*/*log_message([
          'phase' => 'resolveModalRows.start',
          'modal_type' => get_class($modal),
          'headers' => array_keys($csvMapping),
        ]);
*/
        // 🔽🔽🔽 use EloquentBuilder everywhere
        if ($modal instanceof EloquentBuilder) {
            $builder = $modal;
            /* /*log_message('resolveModalRows: using Builder instance directly'); */
        } elseif (method_exists($modal, 'getBaseQuery')) {
            $b = $modal->getBaseQuery();
            if ($b instanceof EloquentBuilder) {
                /* /*log_message('resolveModalRows: using getBaseQuery() from modal'); */
                $builder = $b;
            }
        } elseif (method_exists($modal, 'model')) {
            $cls = $modal->model();
            if (is_string($cls) && class_exists($cls)) {
                /* /*log_message('resolveModalRows: using modal::model() => ' . $cls); */
                $builder = (new $cls)->newQuery();
            }
        } elseif (property_exists($modal, 'model')) {
            $cls = $modal->model;
            if (is_string($cls) && class_exists($cls)) {
                /* /*log_message('resolveModalRows: using $modal->model property => ' . $cls); */
                $builder = (new $cls)->newQuery();
            }
        } elseif (method_exists($modal, 'newQuery')) {
            /* /*log_message('resolveModalRows: using modal->newQuery()'); */
            $builder = $modal->newQuery();
        }

        // 🔴 this is the check that currently fails for you
        if (! $builder instanceof EloquentBuilder) {
            /*log_message('resolveModalRows: could not resolve Builder from modal', [
              'modal_type' => get_class($modal),
              'builder_type' => is_object($builder) ? get_class($builder) : gettype($builder),
            ]);
*/ return [];
        }

        // Optionally filter by del_flag if the column exists
        try {
            $base = $builder->getModel()->getTable(); // e.g. expense_category
            (clone $builder)
                ->where("$base.del_flag", false)
                ->limit(1)
                ->get();

            $builder = $builder->where("$base.del_flag", false);
            /* /*log_message("resolveModalRows: applied del_flag filter on {$base}.del_flag"); */
        } catch (Throwable $e) {
            // ignore if no del_flag or other error, but log so you know
            log_message($e, [
                'phase' => 'resolveModalRows.del_flag_check',
                'table' => $builder->getModel()->getTable(),
            ]);
        }

        // --- 2) Build SELECT list from mapping (MUST use db_column) ---
        $selectMap = []; // alias => ['expr' => 'db_column', 'jp' => '経費種別名']
        $dbColumns = []; // for accessor detection

        foreach ($csvMapping as $jpHeader => $def) {
            $expr = $def['db_column'] ?? '';
            if ($expr === '') {
                continue; // skip blanks
            }

            $alias = $makeAlias($jpHeader); // ASCII alias from header
            $selectMap[$alias] = [
                'expr' => $expr, // EXACT db_column (e.g. "note")
                'jp' => $jpHeader, // e.g. "備考"
            ];
            $dbColumns[] = $expr;
        }

        if (empty($selectMap)) {
            /*log_message('resolveModalRows: empty selectMap – no db_column definitions in csvMapping', [
              'csvMapping' => $csvMapping,
            ]);
*/ return [];
        }

        /*log_message('resolveModalRows: selectMap built', [
          'selectMap' => $selectMap,
        ]);
*/
        // --- 2.5) Accessor-backed / appends (optional) ---
        $needsHydration = false;
        $accessorNames = ['parent_category_name']; // add more if needed

        foreach ($dbColumns as $col) {
            if (in_array($col, $accessorNames, true)) {
                $needsHydration = true;
                break;
            }
        }

        if ($needsHydration) {
            $model = $builder->getModel();
            /*log_message('resolveModalRows: using hydration path (accessor/appends)', [
              'model' => get_class($model),
              'dbColumns' => $dbColumns,
            ]);
*/
            if (method_exists($model, 'scopeWithParentName')) {
                $builder = $builder->withParentName()->addSelect($model->getTable().'.*');
                /* /*log_message('resolveModalRows: applied scopeWithParentName()'); */
            }

            $models = (clone $builder)->get();
            /*log_message('resolveModalRows: hydrated models count', [
              'count' => $models->count(),
            ]);
*/
            $out = [];
            foreach ($models as $m) {
                $projected = [];
                foreach ($csvMapping as $jpHeader => $def) {
                    $db = $def['db_column'] ?? '';
                    if ($db === '') {
                        $projected[$jpHeader] = null;

                        continue;
                    }

                    $val = data_get($m, $db);

                    if (is_string($val) && preg_match('/^\d{11,}$/', $val)) {
                        $val = (string) $val;
                    }

                    $projected[$jpHeader] = $val;
                }
                $out[] = $projected;
            }

            /*log_message('resolveModalRows: hydration path completed', [
              'rows' => count($out),
            ]);
*/
            return $out;
        }

        // --- 3) Execute with retry-on-undefined-column (42703) ---
        $rowsArray = [];
        while (true) {
            $selects = [];

            foreach ($selectMap as $alias => $meta) {
                $expr = $meta['expr']; // EXACT db_column value
                $selects[] = DB::raw($expr.' as '.$alias);
            }

            try {
                /*log_message('resolveModalRows: running select', [
                  'selects' => array_map(
                    fn($mAlias, $mMeta) => $mMeta['expr'] . ' as ' . $mAlias,
                    array_keys($selectMap),
                    $selectMap,
                  ),
                  'table' => $builder->getModel()->getTable(),
                ]);
*/
                $rowsArray = (clone $builder)->select($selects)->get()->toArray();

                /*log_message('resolveModalRows: query succeeded', [
                  'row_count' => count($rowsArray),
                ]);
*/ break;
            } catch (Throwable $e) {
                $msg = $e->getMessage();
                /*log_message($e, [
                  'phase' => 'resolveModalRows.query',
                  'message' => $msg,
                  'selects' => $selectMap,
                ]);
*/
                // Only handle undefined-column errors
                if (stripos($msg, 'SQLSTATE[42703]') !== false || str_contains($msg, 'Undefined column')) {
                    $missing = null;
                    if (preg_match('/column "([^"]+)"/i', $msg, $m)) {
                        $missing = $m[1];
                    } elseif (preg_match('/列"([^"]+)"は存在しません/u', $msg, $m)) {
                        $missing = $m[1];
                    }

                    if ($missing) {
                        $removedAny = false;
                        foreach ($selectMap as $alias => $meta) {
                            if (stripos($meta['expr'], $missing) !== false) {
                                unset($selectMap[$alias]);
                                $removedAny = true;
                            }
                        }

                        /*log_message('resolveModalRows: removed missing column from selectMap', [
                          'missing' => $missing,
                          'remaining' => $selectMap,
                        ]);
*/
                        if ($removedAny && ! empty($selectMap)) {
                            continue;
                        }
                    }

                    if (! empty($selectMap)) {
                        array_pop($selectMap);
                        /*log_message('resolveModalRows: popped last select from selectMap after error', [
                          'remaining' => $selectMap,
                        ]);
*/
                        if (! empty($selectMap)) {
                            continue;
                        }
                    }
                }

                // If it's another SQL error or we have nothing left, bail out.
                /*log_message('resolveModalRows: returning [] after SQL error', [
                  'final_message' => $msg,
                ]);
*/ return [];
            }
        }

        // --- 4) Project back to JP headers (same mapping order) ---
        $out = [];
        foreach ($rowsArray as $r) {
            $row = (array) $r;
            $projected = [];

            foreach ($csvMapping as $jpHeader => $def) {
                $expr = $def['db_column'] ?? '';
                if ($expr === '') {
                    $projected[$jpHeader] = null;

                    continue;
                }
                $alias = $makeAlias($jpHeader); // same alias used in SELECT
                $projected[$jpHeader] = $row[$alias] ?? null;
            }
            $out[] = $projected;
        }

        /*log_message('resolveModalRows: projection completed', [
          'rows' => count($out),
          'first_row' => $out[0] ?? null,
        ]);
*/
        return $out;
    }

    /**
     * Build a sheet from a mapping and return meta for writing rows.
     * Returns: ['sheet' => Worksheet, 'firstDataRow' => int, 'columns' => [ [ 'jp' => ..., 'db' => ..., 'letter' => 'A' ], ... ]]
     */
    private function buildSheetFromMappingWithMeta(
        Spreadsheet $spreadsheet,
        string $title,
        array $csvMapping,
        int $headerRow = 1,
        bool $showDbColumnHints = true,
        int $validationRows = 200,
    ): array {
        $t0 = microtime(true);
        $mapCount = is_array($csvMapping) ? count($csvMapping) : 0;

        // /*log_message('[exportExcel][map][start]', [
        //   'title' => $title,
        //   'mapping_count' => $mapCount,
        //   'header_row' => $headerRow,
        //   'show_hints' => $showDbColumnHints,
        // ]);

        try {
            // Create or reuse
            $sheet = $spreadsheet->getSheetByName($title);
            $created = false;
            if (! $sheet) {
                $sheet = new Worksheet($spreadsheet, $title);
                $spreadsheet->addSheet($sheet);
                $created = true;
            }
            $sheet->setSelectedCell('A1');

            // /*log_message('[exportExcel][map][sheet]', [
            //   'title' => $title,
            //   'created' => $created,
            //   'index' => $sheet->getParent()->getIndex($sheet),
            // ]);

            // -------- headers ----------
            $tHeaders = microtime(true);
            $colIndex = 1;
            $columnsMeta = [];
            foreach ($csvMapping as $jpHeader => $def) {
                $col = Coordinate::stringFromColumnIndex($colIndex);
                $sheet->setCellValue("{$col}{$headerRow}", $jpHeader);

                $sheet
                    ->getStyle("{$col}{$headerRow}")
                    ->getFont()
                    ->setBold(true);
                $sheet
                    ->getStyle("{$col}{$headerRow}")
                    ->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet
                    ->getStyle("{$col}{$headerRow}")
                    ->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setRGB('F2F2F2');

                $columnsMeta[] = [
                    'jp' => $jpHeader,
                    'db' => $def['db_column'] ?? null,
                    'letter' => $col,
                    'validation' => $def['validation'] ?? '',
                ];
                $colIndex++;
            }
            // /*log_message('[exportExcel][map][headers]', [
            //   'title' => $title,
            //   'cols' => count($columnsMeta),
            //   'ms' => (int) round((microtime(true) - $tHeaders) * 1000),
            // ]);

            // -------- hints ----------
            $firstDataRow = $headerRow + 1 + ($showDbColumnHints ? 1 : 0);
            if ($showDbColumnHints) {
                $tHints = microtime(true);
                foreach ($columnsMeta as $meta) {
                    $hint = $meta['db'] ?? '';
                    if ($hint !== '') {
                        $sheet->setCellValue($meta['letter'].($headerRow + 1), $hint);
                        $sheet
                            ->getStyle($meta['letter'].($headerRow + 1))
                            ->getFont()
                            ->setItalic(true)
                            ->getColor()
                            ->setRGB('888888');
                    }
                }
                // /*log_message('[exportExcel][map][hints]', [
                //   'title' => $title,
                //   'ms' => (int) round((microtime(true) - $tHints) * 1000),
                // ]);
            }

            // -------- validations + autosize ----------
            $tVal = microtime(true);
            $maxRows = max(1, (int) $validationRows);
            $rowEnd = $firstDataRow + $maxRows - 1;

            // warn if settings look heavy
            if ($mapCount * $maxRows > 100000) {
                /*log_message('[exportExcel][map][warn]', [
                  'title' => $title,
                  'reason' => 'large_validation_grid',
                  'cols' => $mapCount,
                  'max_rows' => $maxRows,
                  'cells' => $mapCount * $maxRows,
                ]);
*/
            }

            foreach ($columnsMeta as $meta) {
                $rule = is_array($meta['validation']) ? implode('|', $meta['validation']) : (string) $meta['validation'];

                [$type, $required] = $this->parseValidationRule($rule);
                // Fast-path: skip trivial validations
                $norm = strtolower(str_replace(' ', '', $rule));
                $skipValidation = $norm === '' || $norm === 'string' || $norm === 'sometimes|string';
                if (! $skipValidation) {
                    for ($r = $firstDataRow; $r <= $rowEnd; $r++) {
                        $dv = $sheet->getCell($meta['letter'].$r)->getDataValidation();
                        $dv
                            ->setType($type)
                            ->setAllowBlank(! $required)
                            ->setShowInputMessage(true)
                            ->setShowErrorMessage(true);

                        switch ($type) {
                            case DataValidation::TYPE_WHOLE:
                            case DataValidation::TYPE_DECIMAL:
                                $dv->setOperator(DataValidation::OPERATOR_GREATERTHANOREQUAL)->setFormula1('0');
                                break;
                            case DataValidation::TYPE_TEXTLENGTH:
                                $dv->setOperator(DataValidation::OPERATOR_GREATERTHANOREQUAL)->setFormula1('0');
                                break;
                        }
                    }
                }
                // autosize can be slow—log it separately if needed
                $tAuto = microtime(true);
                if ($mapCount <= 40) {
                    $sheet->getColumnDimension($meta['letter'])->setAutoSize(true);
                }

                $msAuto = (int) round((microtime(true) - $tAuto) * 1000);
                if ($msAuto > 50) {
                    /*log_message('[exportExcel][map][autosize]', [
                      'title' => $title,
                      'column' => $meta['letter'],
                      'ms' => $msAuto,
                    ]);
*/
                }
            }
            // /*log_message('[exportExcel][map][validation]', [
            //   'title' => $title,
            //   'cols' => $mapCount,
            //   'max_rows' => $maxRows,
            //   'firstRow' => $firstDataRow,
            //   'lastRow' => $rowEnd,
            //   'ms' => (int) round((microtime(true) - $tVal) * 1000),
            // ]);

            // -------- freeze + filter ----------
            $tFF = microtime(true);
            $sheet->freezePane('A'.$firstDataRow);
            $lastColLetter = Coordinate::stringFromColumnIndex(count($columnsMeta));
            $sheet->setAutoFilter("A{$headerRow}:{$lastColLetter}{$headerRow}");
            // /*log_message('[exportExcel][map][freeze_filter]', [
            //   'title' => $title,
            //   'ms' => (int) round((microtime(true) - $tFF) * 1000),
            // ]);

            // // -------- total ----------
            // /*log_message('[exportExcel][map][done]', [
            //   'title' => $title,
            //   'columns' => count($columnsMeta),
            //   'firstDataRow' => $firstDataRow,
            //   'ms_total' => (int) round((microtime(true) - $t0) * 1000),
            // ]);

            return ['sheet' => $sheet, 'firstDataRow' => $firstDataRow, 'columns' => $columnsMeta];
        } catch (Throwable $e) {
            /*log_message('[exportExcel][map][error] ' . $e->getMessage(), [
              'title' => $title,
              'mapping_count' => $mapCount,
              'trace' => $e->getTraceAsString(),
            ]);
*/ throw $e;
        }
    }

    /** Dedupe mapping by db_column (first wins), fallback JP header. */
    private function dedupeCsvMapping(array $mapping): array
    {
        $seen = [];
        $out = [];
        foreach ($mapping as $jp => $def) {
            $db = strtolower(trim((string) ($def['db_column'] ?? '')));
            $key = $db !== '' ? "db:$db" : 'jp:'.strtolower(trim((string) $jp));
            if (! isset($seen[$key])) {
                $seen[$key] = true;
                $out[$jp] = $def;
            }
        }

        return $out;
    }

    private function sanitizeSheetTitle(string $title): string
    {
        $t = preg_replace('/[:\\\\\\/\\?\\*\\[\\]]/', ' ', $title);
        $t = trim($t);
        if ($t === '') {
            $t = 'Sheet';
        }

        return mb_substr($t, 0, 31);
    }

    private function ensureUniqueSheetTitle(Spreadsheet $spreadsheet, string $baseTitle): string
    {
        $title = $this->sanitizeSheetTitle($baseTitle);
        if (! $spreadsheet->sheetNameExists($title)) {
            return $title;
        }
        for ($i = 2; $i <= 99; $i++) {
            $cand = $this->sanitizeSheetTitle($title." ({$i})");
            if (! $spreadsheet->sheetNameExists($cand)) {
                return $cand;
            }
        }

        return uniqid(mb_substr($title, 0, 25).' ');
    }

    /** Same as earlier helper. */
    private function parseValidationRule(string|array $rule): array
    {
        $rules = is_array($rule) ? $rule : explode('|', (string) $rule);
        $rules = array_map('trim', $rules);
        $required = in_array('required', $rules, true);
        $isInteger = in_array('integer', $rules, true);
        $isNumeric = $isInteger || in_array('numeric', $rules, true);
        if ($isInteger) {
            return [DataValidation::TYPE_WHOLE, $required];
        }
        if ($isNumeric) {
            return [DataValidation::TYPE_DECIMAL, $required];
        }

        return [DataValidation::TYPE_TEXTLENGTH, $required];
    }

    public function getUserPriorityRole()
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->getUserPriorityRole();
    }

    public function rejected_confirmed(OrderInput $inputs, string $tenant_name, string $order_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->rejected_confirmed($inputs, $tenant_name, $order_id);
    }

    public function importExpense($order_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        log_message('Migrating to Expense Table');

        return $this->repository->importExpense($order_id);
    }

    public function importExpenseSupplier($order_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        log_message('Migrating to Supplier Expense Table');

        return $this->repository->importExpenseSupplier($order_id);
    }
}
