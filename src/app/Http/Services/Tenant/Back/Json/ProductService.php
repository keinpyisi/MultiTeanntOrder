<?php

namespace App\Http\Services\Tenant\Back\Json;

use App\Enums\DISK;
use App\Enums\Tenant;
use App\Http\Inputs\ProductInput;
use App\Http\Repositories\Tenant\Back\Json\ProductRepository;
use App\Http\Requests\Tenant\Back\Json\ProductRequest;
use App\Http\Traits\PatternTraits;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\DownloadCart;
use App\Models\Tenant\Back\Product;
use App\Models\Tenant\Back\ProductPrice;
use App\Models\Tenant\Back\ProductPriceReservation;
use App\Models\Tenant\Back\Store;
use App\Support\PerformanceProfiler;
use Carbon\CarbonInterface;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as XlsDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ProductService
{
    use PatternTraits;
    use UtalityTraits;

    protected $repository;

    public function __construct(ProductRepository $repository)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->repository = $repository;
    }

    public function index(ProductInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->index($inputs);
    }

    public function store(ProductInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->store($inputs);
    }

    public function show(ProductInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->show($inputs, $tenant_name, $id);
    }

    public function update(ProductInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->update($inputs, $tenant_name, $id);
    }

    public function destroy(ProductInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->destroy($inputs, $tenant_name, $id);
    }

    public function status_index(ProductInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->status_index($inputs);
    }

    public function status_store(ProductInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->status_store($inputs);
    }

    public function status_show(ProductInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->status_show($inputs, $tenant_name, $id);
    }

    public function status_update(ProductInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->status_update($inputs, $tenant_name, $id);
    }

    public function status_destroy(ProductInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->status_destroy($inputs, $tenant_name, $id);
    }

    /**
     * Bulk import statuses with duplicate check.
     *
     * @param  ProductInput[]  $data
     * @return array|Exception
     */
    public function bulk_import_status(array $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->bulk_import_status($data);
    }

    /**
     * Export categories with parent/child names as CSV.
     */
    public function exportCsvStatus(ProductInput $inputs): StreamedResponse
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->exportCsvStatus($inputs);
    }

    public function changeImageOrder(ProductInput $inputs, string $tenant_name, string $product_image_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->changeImageOrder($inputs, $tenant_name, $product_image_id);
    }

    public function importProduct(array $data, string $unzipped_path, string $tenant_name, bool $update_images = true)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->importProduct($data, $unzipped_path, $tenant_name, $update_images);
    }

    protected function getProductFieldValueByPatternName($product, string $fieldName)
    {
        // ---- tiny inline access helpers (not new class methods) ----
        $get = static function ($v, string $key) {
            if (is_array($v)) {
                return $v[$key] ?? null;
            }
            if (is_object($v)) {
                return $v->$key ?? null;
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

        // pattern fields like foo[0]
        if (preg_match('/^(\w+)\[(\d+)\]$/', $fieldName, $m)) {
            $base = $m[1];
            $index = (int) $m[2];

            switch ($base) {
                case 'category_name':
                    // product_categories may be obj (with category1..5 props) or array
                    $cat = $get($product, 'product_categories');
                    if (! $cat) {
                        return '';
                    }
                    $prop = 'category'.($index + 1);
                    $catX = $get($cat, $prop);

                    return $val($get($catX, 'category_name'));

                case 'store_group':
                    $cat = $get($product, 'product_categories');
                    if (! $cat) {
                        return '';
                    }
                    $sgs = $get($cat, 'store_groups');
                    $sg = $getIdx($sgs, $index);
                    $sgObj = $get($sg, 'store_group');

                    return $val($get($sgObj, 'group_name'));

                case 'supplier_store_group':
                    $sgs = $get($product, 'supplier_store_groups');
                    $sg = $getIdx($sgs, $index);

                    return $val($get($sg, 'group_name'));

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
                    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp', 'tiff', 'svg'];
                    $validImages = [];
                    foreach ($images as $img) {
                        $imageObj = is_array($img) ? $img['image'] ?? null : $get($img, 'image');
                        if ($imageObj) {
                            $filename = $get($imageObj, 'image_filename');
                            if (! empty($filename)) {
                                $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                                if (in_array($ext, $allowed, true)) {
                                    $validImages[] = $filename;
                                }
                            }
                        }
                    }

                    return $validImages[$index] ?? '';

                case 'max_day':
                    $prices = $get($product, 'prices');
                    $price = $getIdx($prices, $index);

                    return $val($get($price, 'max_day'));

                case 'price':
                    $prices = $get($product, 'prices');
                    $price = $getIdx($prices, $index);

                    return $val($get($price, 'price'));

                case 'price_type':
                    $prices = $get($product, 'prices');
                    $price = $getIdx($prices, $index);
                    $code = $get($price, 'price_type');
                    if ($code === null || $code === '') {
                        return '';
                    }
                    $labels = ProductPrice::getTypeLabels();

                    return $val($labels[(string) $code] ?? (string) $code);
                case 'items':
                    $td = $get($product, 'tenant_define');
                    if (! is_array($td) && ! is_object($td)) {
                        return '';
                    }
                    $tdArray = is_array($td) ? $td : (array) $td;
                    $key = 'item_'.($index + 1); // items[0] -> item_1

                    return $val($tdArray[$key] ?? null);

                case 'item_1':
                    $td = $get($product, 'tenant_define');
                    if (! $td) {
                        return '';
                    }
                    $item1 = is_array($td) ? ($td['item_1'] ?? null) : ($td->item_1 ?? null);
                    if (current_tenant() === Tenant::FUJI->value && is_string($item1)) {
                        $arr = json_decode($item1, true);

                        return $val($arr[$index] ?? null);
                    }

                    return $val($item1);

                case 'import_size':
                    $sizes = $get($product, 'sizes');
                    $s = $getIdx($sizes, $index);

                    return $val($get($s, 'size'));

                case 'billing_closing_day':
                    return $val($get($product, 'billing_closing_day'));

                case 'billing_rule_month_offset':
                    $rule = $get($product, 'billing_rule');

                    return $val($get($rule, 'month_offset'));

                case 'billing_rule_day':
                    $rule = $get($product, 'billing_rule');

                    return $val($get($rule, 'day'));

                case 'rental_lead_time':
                    return $val($get($product, 'rental_lead_time'));
            }
        }

        // items[n] mapping (tenantDefine->item_{n+1})
        // Primary behavior remains 0-based:
        //   items[0] -> item_1, items[1] -> item_2, ...
        // Fallback supports legacy/1-based mappings where items[1] was intended as item_1.
        if (preg_match('/^items\[(\d+)\]$/', $fieldName, $mm)) {
            $n = (int) $mm[1];
            $key = 'item_'.($n + 1);
            $td = $get($product, 'tenant_define');
            if (! is_array($td) && ! is_object($td)) {
                return '';
            }
            $tdArray = is_array($td) ? $td : (array) $td;
            $primary = $tdArray[$key] ?? null;
            if (! is_null($primary) && $primary !== '') {
                return $val($primary);
            }

            // Backward-compatible fallback for 1-based custom patterns:
            // items[1] -> item_1, items[2] -> item_2, ...
            if ($n >= 1) {
                $legacyKey = 'item_'.$n;
                $legacy = $tdArray[$legacyKey] ?? null;
                if (! is_null($legacy) && $legacy !== '') {
                    return $val($legacy);
                }
            }

            return $val($primary);
        }

        // single fields
        switch ($fieldName) {
            case 'import_key':
                return $val($get($product, 'product_id'));

            case 'import_size':
                return $val($get($product, 'size'));

            case 'supplier':
                $sup = $get($product, 'supplier');

                return $val($get($sup, 'supplier_name'));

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
            case 'rental_lead_time':
            case 'billing_closing_day':
                return $val($get($product, $fieldName));

            case 'billing_rule_month_offset':
                $rule = $get($product, 'billing_rule');

                return $val($get($rule, 'month_offset'));

            case 'billing_rule_day':
                $rule = $get($product, 'billing_rule');

                return $val($get($rule, 'day'));

            case 'product_status':
                $st = $get($product, 'status');

                return $val($get($st, 'product_status'));

            case 'created_at':
            case 'updated_at':
                $dt = $get($product, $fieldName);
                if ($dt instanceof CarbonInterface) {
                    return $dt->format('Y-m-d H:i:s');
                }
                // if it’s a string/timestampish, best-effort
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
                return $val($get($product, $fieldName));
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

        return $this->repository->show_cds($inputs, $tenant_name, $product_cds);
    }

    public function saveExcelByCds(ProductInput $inputs, $tenant_name, array $product_cds)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $pattern_name = $this->getProductExportPatternName();
        // 0) パターン & 入力ログ
        $pattern = $this->getExcelMapping(Product::class, $pattern_name);
        $relativePath = $pattern['sample_file'] ?? '';
        if ($relativePath === '') {
            log_message('[saveExcelByCds] pattern has no sample_file');
            abort(404, '商品登録用のファイルが見つかりません。');
        }

        $diskPrivate = Storage::disk(DISK::PRIVATE->value);
        $diskSetting = Storage::disk(DISK::SETTING->value);
        if ($diskPrivate->exists($relativePath)) {
            $templateDisk = $diskPrivate;
        } elseif ($diskSetting->exists($relativePath)) {
            $templateDisk = $diskSetting;
        } else {
            log_message('[saveExcelByCds] template missing on private and setting: '.$relativePath);
            abort(404, '商品登録用のファイルが見つかりません。');
        }

        log_message('[saveExcelByCds] tenant='.$tenant_name);
        log_message(
            '[saveExcelByCds] product_cds count='.
              count($product_cds).
              ' sample='.
              json_encode(array_slice($product_cds, 0, 5), JSON_UNESCAPED_UNICODE),
        );
        log_message(
            '[saveExcelByCds] inputs='.
              json_encode(method_exists($inputs, 'toArray') ? $inputs->toArray() : $inputs, JSON_UNESCAPED_UNICODE),
        );

        $filePath = $templateDisk->path($relativePath);
        log_message('[saveExcelByCds] template path='.$filePath);

        // Output is always written to PRIVATE so the controller can add it to the zip
        $disk = $diskPrivate;

        // 1) Excel 読み込み
        $spreadsheet = IOFactory::load($filePath);

        $sheetName = $pattern['sheet'];
        $sheet = $spreadsheet->getSheetByName($sheetName) ?? $spreadsheet->getActiveSheet();
        log_message('[saveExcelByCds] using sheet='.($sheet->getTitle() ?? 'active'));

        // 2) ヘッダー抽出 & ログ
        $headerRows = $pattern['header_rows']; // e.g. [2,3]
        $maxColNumber = (int) $pattern['max_colnumber'];
        $headerData = [];
        for ($colIndex = 1; $colIndex <= $maxColNumber; $colIndex++) {
            $colLetter = Coordinate::stringFromColumnIndex($colIndex);
            $headerValue = '';
            foreach ($headerRows as $rowIndex) {
                $cellValue = trim((string) $sheet->getCell($colLetter.$rowIndex)->getValue());
                if ($cellValue !== '') {
                    $headerValue .= ($headerValue === '' ? '' : ' ').$cellValue;
                }
            }
            $headerData[$colIndex] = $headerValue;
        }
        log_message(
            '[saveExcelByCds] headers extracted (first 12): '.
              json_encode(array_slice($headerData, 0, 12, true), JSON_UNESCAPED_UNICODE),
        );
        $master_mapping = [];
        $master_title = [];
        // 3) ヘッダー照合 + モーダルマッピング収集
        $patternCols = is_array($pattern['col'] ?? null) ? $pattern['col'] : [];
        foreach ($patternCols as $index => $colDef) {
            $expectedHeader = $colDef['jp_name'] ?? '';
            $excelHeader = $headerData[$index + 1] ?? '';

            if ($excelHeader !== $expectedHeader) {
                log_message('Header mismatch col '.($index + 1)." expected='{$expectedHeader}' actual='{$excelHeader}'");
                $colLetter = Coordinate::stringFromColumnIndex($index + 1);
                // 2行目へ書き換え
                $sheet->setCellValue($colLetter.$headerRows[0], $expectedHeader);
                // 3行目が空なら補完
                $thirdRow = $headerRows[1] ?? null;
                if ($thirdRow) {
                    $thirdRowValue = $sheet->getCell($colLetter.$thirdRow)->getValue();
                    if (trim((string) $thirdRowValue) === '') {
                        $sheet->setCellValue($colLetter.$thirdRow, $expectedHeader);
                    }
                }
            }

            // extra modal mapping
            if (! empty($colDef['extra_sheet_from_modal'])) {
                $opt = $colDef['extra_sheet_from_modal'];
                $klass = $opt['class'] ?? null;
                $title = $opt['title'] ?? 'Extra';
                $headerRow = $opt['header_row'] ?? 1;
                $showHints = $opt['show_db_hints'] ?? true;

                if ($klass && class_exists($klass)) {
                    $master_title[] = $title;
                    $modal = new $klass;
                    $mapping = $modal->csvMapping ?? [];

                    if (is_array($mapping)) {
                        // merge and override duplicates by key
                        $master_mapping = array_merge($master_mapping, $mapping);
                    }
                }
            }
        }
        $master_mapping = array_reduce(
            array_keys($master_mapping),
            function ($carry, $key) use ($master_mapping) {
                if (! isset($carry[$key])) {
                    $carry[$key] = $master_mapping[$key];
                }

                return $carry;
            },
            [],
        );

        // 4) データ取得（CD 指定）
        $dataCollection = $this->show_cds($inputs, $tenant_name, $product_cds) ?? [];
        $count = is_countable($dataCollection) ? count($dataCollection) : 0;
        log_message('[saveExcelByCds] dataCollection count='.$count);
        if ($count > 0) {
            $first = is_array($dataCollection)
              ? (array) ($dataCollection[0] ?? [])
              : (array) (collect($dataCollection)->first() ?? []);
            log_message(
                '[saveExcelByCds] first row sample='.json_encode(array_slice($first, 0, 10), JSON_UNESCAPED_UNICODE),
            );
        }

        $startRow = (int) $pattern['start_row']; // e.g. 5

        // 5) 書き込み（型安全 & 進捗ログ）
        $rowsWritten = 0;
        DB::beginTransaction();
        try {
            foreach ($dataCollection as $i => $product) {
                $currentRow = $startRow + $i;

                foreach ($patternCols as $colIndex => $colDef) {
                    $colLetter = Coordinate::stringFromColumnIndex($colIndex + 1);
                    $fieldName = $colDef['name'];
                    $value = $this->getProductFieldValueByPatternName($product, $fieldName);

                    // 型判断：日付/長い数値/通常
                    if ($value instanceof \DateTimeInterface) {
                        $sheet->setCellValueExplicit($colLetter.$currentRow, XlsDate::PHPToExcel($value), DataType::TYPE_NUMERIC);
                    } elseif (is_string($value) && $this->looksLikeNumericString($value)) {
                        $sheet->setCellValueExplicit($colLetter.$currentRow, $value, DataType::TYPE_STRING);
                    } else {
                        $sheet->setCellValue($colLetter.$currentRow, $value);
                    }
                }

                // DownloadCart del_flag 更新
                $pid = data_get($product, 'product_id');
                $q = DownloadCart::where('user_id', current_user()->id);
                if (is_array($pid)) {
                    $q->whereIn('product_product_id', array_map('intval', $pid));
                } else {
                    $q->where('product_product_id', (int) $pid);
                }
                $affected = $q->update(['del_flag' => DownloadCart::STATUS_DELETED]);

                $rowsWritten++;
                if ($rowsWritten % 100 === 0) {
                    log_message("[saveExcelByCds] progress rows={$rowsWritten} (affected={$affected})");
                }
                // ---- 5.5) マッピングの重複削除＆シート作成（ここで一度だけ） ----
                if (! empty($master_mapping)) {
                    $master_mapping = $this->dedupeCsvMapping($master_mapping);

                    // pick first unique title, or fallback
                    $uniqueTitles = array_values(array_unique($master_title));
                    $finalTitle = $uniqueTitles[0] ?? 'マスターマッピング';

                    // sensible defaults; you can also read from one of the col-def options if needed
                    $headerRow = 1;
                    $showHints = true;

                    //  correct call signature: (Spreadsheet, title, mapping, headerRow, showHints)
                    $this->buildSheetFromMappingWithMeta($spreadsheet, $finalTitle, $master_mapping, $headerRow, $showHints);
                }
            }
            DB::commit();
        } catch (Throwable $e) {
            DB::rollBack();
            log_message('[saveExcelByCds] ERROR during write/update: '.$e->getMessage());
            // 明確にエラーを返す
            throw $e;
        }

        // 6) 保存
        $saveFilename = 'product_export_'.date('Ymd_His').'.xlsx';
        $savePath = 'exports/'.$saveFilename;

        // Storage で安全に作成
        $dir = dirname($savePath);
        if (! $disk->exists($dir)) {
            $disk->makeDirectory($dir);
            log_message('[saveExcelByCds] made directory: '.$dir);
        }

        $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
        if (method_exists($writer, 'setPreCalculateFormulas')) {
            $writer->setPreCalculateFormulas(false);
        }

        $fullSavePath = $disk->path($savePath);
        $writer->save($fullSavePath);
        log_message('[saveExcelByCds] saved: '.$fullSavePath.' rowsWritten='.$rowsWritten);

        // 7) メモリ解放
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        // 8) レスポンス用データ
        return [
            'products' => $dataCollection,
            'excel' => $savePath,
            'rows_written' => $rowsWritten,
        ];
    }

    public function productStatusChange(ProductInput $input)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->productStatusChange($input);
    }

    /**
     * 文字列が「数字っぽい」かを判定（先頭0保持や15桁超対策）
     */
    private function looksLikeNumericString(string $v): bool
    {
        if ($v === '') {
            return false;
        }
        // 純数字 or 先頭0付き数字 or 15桁超
        if (preg_match('/^\d+$/', $v)) {
            return strlen($v) > 15 || $v[0] === '0';
        }

        // ハイフン等の識別子はここで文字列固定にしたいなら拡張:
        // if (preg_match('/^\d[\d-]+$/', $v)) return true;
        return false;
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

        // log_message('[exportExcel][map][start]', [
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

            // log_message('[exportExcel][map][sheet]', [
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
            // log_message('[exportExcel][map][headers]', [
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
                // log_message('[exportExcel][map][hints]', [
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
                log_message('[exportExcel][map][warn]', [
                    'title' => $title,
                    'reason' => 'large_validation_grid',
                    'cols' => $mapCount,
                    'max_rows' => $maxRows,
                    'cells' => $mapCount * $maxRows,
                ]);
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
                    log_message('[exportExcel][map][autosize]', [
                        'title' => $title,
                        'column' => $meta['letter'],
                        'ms' => $msAuto,
                    ]);
                }
            }
            // log_message('[exportExcel][map][validation]', [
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
            // log_message('[exportExcel][map][freeze_filter]', [
            //   'title' => $title,
            //   'ms' => (int) round((microtime(true) - $tFF) * 1000),
            // ]);

            // // -------- total ----------
            // log_message('[exportExcel][map][done]', [
            //   'title' => $title,
            //   'columns' => count($columnsMeta),
            //   'firstDataRow' => $firstDataRow,
            //   'ms_total' => (int) round((microtime(true) - $t0) * 1000),
            // ]);

            return ['sheet' => $sheet, 'firstDataRow' => $firstDataRow, 'columns' => $columnsMeta];
        } catch (Throwable $e) {
            log_message('[exportExcel][map][error] '.$e->getMessage(), [
                'title' => $title,
                'mapping_count' => $mapCount,
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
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
        // --- 1) Get a base Builder from the modal/model ---
        $builder = null;

        if ($modal instanceof Builder) {
            $builder = $modal;
        } elseif (method_exists($modal, 'getBaseQuery')) {
            $b = $modal->getBaseQuery();
            if ($b instanceof Builder) {
                $builder = $b;
            }
        } elseif (method_exists($modal, 'model')) {
            $cls = $modal->model();
            if (is_string($cls) && class_exists($cls)) {
                $builder = (new $cls)->newQuery();
            }
        } elseif (property_exists($modal, 'model')) {
            $cls = $modal->model;
            if (is_string($cls) && class_exists($cls)) {
                $builder = (new $cls)->newQuery();
            }
        } elseif (method_exists($modal, 'newQuery')) {
            // If the modal itself is an Eloquent model
            $builder = $modal->newQuery();
        }

        if (! $builder instanceof Builder) {
            return [];
        }

        // Try to add del_flag filter if that column exists; if not, ignore.
        try {
            $base = $builder->getModel()->getTable(); // e.g. 'category'
            (clone $builder)
                ->where("$base.del_flag", false)
                ->limit(1)
                ->get();
            $builder = $builder->where("$base.del_flag", false);
        } catch (Throwable $e) {
            // ignore if column doesn't exist
        }

        // --- 2) Build SELECT list from mapping (alias = snake(JP header)) ---
        $selectMap = []; // alias => ['expr' => 'table.col', 'jp' => '市区町村名']
        $dbColumns = []; // NEW: track requested db_column strings
        foreach ($csvMapping as $jpHeader => $def) {
            $expr = $def['db_column'] ?? '';
            if ($expr === '') {
                continue;
            } // allow blanks -> skip

            $alias = strtolower(preg_replace('/[^\p{L}\p{N}]+/u', '_', $jpHeader));
            $selectMap[$alias] = ['expr' => $expr, 'jp' => $jpHeader];
            $dbColumns[] = $expr; // NEW
        }

        if (empty($selectMap)) {
            return [];
        }

        // NEW: 2.5) Detect accessor-backed columns (e.g., 'parent_category_name')
        // If present, switch to hydration path using Eloquent models + optional scope.
        $needsHydration = false;
        // Add any other accessor names you plan to expose via $appends here:
        $accessorNames = ['parent_category_name']; // extend as needed
        foreach ($dbColumns as $col) {
            if (in_array($col, $accessorNames, true)) {
                $needsHydration = true;
                break;
            }
        }

        if ($needsHydration) {
            // Optionally apply scopeWithParentName if model provides it
            $model = $builder->getModel();
            if (method_exists($model, 'scopeWithParentName')) {
                // Ensure base table columns are present so model hydrates fully
                $builder = $builder->withParentName()->addSelect($model->getTable().'.*');
            }

            // Hydrate models so accessors/$appends are available
            $models = (clone $builder)->get();

            // Project to JP headers in mapping order using data_get()
            $out = [];
            foreach ($models as $m) {
                $projected = [];
                foreach ($csvMapping as $jpHeader => $def) {
                    $db = $def['db_column'] ?? '';
                    if ($db === '') {
                        $projected[$jpHeader] = null;

                        continue;
                    }
                    $val = data_get($m, $db); // supports accessors/appends/relations
                    if (is_string($val) && preg_match('/^\d{11,}$/', $val)) {
                        $val = (string) $val;
                    } // keep long numerics as text
                    $projected[$jpHeader] = $val;
                }
                $out[] = $projected;
            }

            return $out;
        }

        // --- 3) Execute with retry-on-undefined-column (42703) --- (EXISTING FAST PATH)
        $rowsArray = [];
        while (true) {
            $selects = [];
            foreach ($selectMap as $alias => $meta) {
                $selects[] = DB::raw($meta['expr'].' as '.$alias);
            }

            try {
                $rowsArray = (clone $builder)->select($selects)->get()->toArray();
                break; // success
            } catch (Throwable $e) {
                $msg = $e->getMessage();

                // Only handle "undefined column" and try to remove the bad column, then retry.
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
                        if ($removedAny && ! empty($selectMap)) {
                            continue;
                        }
                    }

                    if (! empty($selectMap)) {
                        array_pop($selectMap);
                        if (! empty($selectMap)) {
                            continue;
                        }
                    }
                }

                // If it's another SQL error or we have nothing left, bail out.
                return [];
            }
        }

        // --- 4) Project results back to JP headers (mapping order) --- (EXISTING)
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
                $alias = strtolower(preg_replace('/[^\p{L}\p{N}]+/u', '_', $jpHeader));
                $projected[$jpHeader] = $row[$alias] ?? null;
            }
            $out[] = $projected;
        }

        return $out;
    }

    /** Map one row to one column value using db_column, JP header, or dotted key. */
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
                    if (is_array($val)) {
                        $val = implode(', ', array_filter($val, fn ($v) => ! is_null($v) && $v !== ''));
                    }
                    $sheet->setCellValue($meta['letter'].$excelRow, $val);
                }
            }
            $r++;
        }

        return $r;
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

    public function export_product(ProductRequest $request)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            // ---------- Params ----------
            $upload_key = $request->input('upload_key') ?: Str::uuid()->toString();
            $step = (int) $request->input('step', 1);
            // Common env tuning for Order + Product: EXPORT_TUNING="chunk:throttle_ms"
            $defaultChunkSize = (int) env('EXPORT_CHUNK_SIZE', env('PRODUCT_EXPORT_CHUNK_SIZE', 1000));
            $writeThrottleMs = max(0, min((int) env('EXPORT_WRITE_THROTTLE_MS', env('PRODUCT_EXPORT_WRITE_THROTTLE_MS', 0)), 3000));
            $tuning = trim((string) env('EXPORT_TUNING', env('XPORT_TUNING', env('PRODUCT_EXPORT_TUNING', ''))));
            if ($tuning !== '') {
                $parts = preg_split('/[:,]/', $tuning);
                $chunkFromTuning = isset($parts[0]) && is_numeric(trim((string) $parts[0])) ? (int) trim((string) $parts[0]) : null;
                $throttleFromTuning = isset($parts[1]) && is_numeric(trim((string) $parts[1])) ? (int) trim((string) $parts[1]) : null;
                if ($chunkFromTuning !== null) {
                    $defaultChunkSize = $chunkFromTuning;
                }
                if ($throttleFromTuning !== null) {
                    $writeThrottleMs = $throttleFromTuning;
                }
            }
            $chunkSize = (int) ($request->input('chunk_size') ?: $defaultChunkSize);
            $chunkSize = max(200, min($chunkSize, 5000));
            $writeThrottleMs = max(0, min($writeThrottleMs, 3000));
            $throttleWrite = static function () use ($writeThrottleMs): void {
                if ($writeThrottleMs > 0) {
                    usleep($writeThrottleMs * 1000);
                }
            };
            $download = $request->boolean('download', false);
            if (! $request->has('upload_key') && $step > 1) {
                return $this->error_send(400, new Exception('upload_key is required for step >= 2'));
            }

            $inputs = ProductInput::fromRequest($request);
            $cacheStore = (string) config('cache.export_store', config('cache.default'));
            $cache = Cache::store($cacheStore);

            // ---------- Cache keys ----------
            $DATA_KEY = "{$upload_key}:export:data";
            $COUNT_KEY = "{$upload_key}:export:count";
            $XLSX_KEY = "{$upload_key}:export:xlsx";
            $META_KEY = "{$upload_key}:export:meta";
            $FINAL_STAGE_KEY = "{$upload_key}:export:final_stage";
            $STORE_STATE_KEY = "{$upload_key}:export:store_state";
            $CHUNK_PREFIX = "{$upload_key}:export:chunk:";
            $pattern_name = $this->getProductExportPatternName();
            // ======================= STEP 1: initialize =======================
            if ($step === 1) {
                $pattern = $this->getExcelMapping(Product::class, $pattern_name);
                $private = Storage::disk(DISK::PRIVATE->value);
                $setting = Storage::disk(DISK::SETTING->value);
                $backend = Storage::disk(DISK::BACKEND->value);

                $disk = null;
                $relativePath = $pattern['sample_file'] ?? '';

                // Detect which disk contains the path
                if ($private->exists($relativePath)) {
                    $disk = $private;
                } elseif ($setting->exists($relativePath)) {
                    $disk = $setting;
                } elseif ($backend->exists($relativePath)) {
                    $disk = $backend;
                }

                // Now validate the sample_file path
                if (! $relativePath || ! $disk || ! $disk->exists($relativePath)) {
                    return $this->error_send(404, new Exception('商品登録用のファイルが見つかりません。'));
                }

                $templateFullPath = $disk->path($relativePath);
                $spreadsheet = IOFactory::load($templateFullPath);

                // Auto-select sheet if not specified
                $sheetName = (string) ($pattern['sheet'] ?? '');
                if (empty($sheetName)) {
                    $sheet = $spreadsheet->getActiveSheet();
                    $sheetName = $sheet->getTitle();
                } else {
                    $sheet = $spreadsheet->getSheetByName($sheetName);
                    if (! $sheet) {
                        log_message("Specified sheet '{$sheetName}' not found in template. Falling back to active sheet.");
                        $sheet = $spreadsheet->getActiveSheet();
                        $sheetName = $sheet->getTitle();
                    }
                }
                $spreadsheet->setActiveSheetIndexByName($sheetName);
                // Use streaming for memory efficiency with large product exports
                $inputs->per_page = 'stream';
                $dataCollection = $this->repository->index($inputs);
                $tmpJson = tempnam(sys_get_temp_dir(), 'export_products_');
                $totalRows = 0;
                $chunkOffsets = [];
                $chunkIndex = 0;
                $currentChunk = [];
                $fh = fopen($tmpJson, 'w');
                $flushChunk = function () use (&$currentChunk, &$chunkIndex, $cache, $CHUNK_PREFIX) {
                    if (empty($currentChunk)) {
                        return;
                    }
                    $cache->put($CHUNK_PREFIX.$chunkIndex, json_encode($currentChunk, JSON_UNESCAPED_UNICODE), now()->addHours(2));
                    $currentChunk = [];
                    $chunkIndex++;
                };
                if ($fh) {
                    // Accept Collection / Traversable / array without materializing:
                    if ($dataCollection instanceof Collection) {
                        foreach ($dataCollection as $r) {
                            if ($totalRows % $chunkSize === 0) {
                                $chunkOffsets[(int) ($totalRows / $chunkSize)] = ftell($fh);
                            }
                            fwrite($fh, json_encode($r, JSON_UNESCAPED_UNICODE)."\n");
                            $currentChunk[] = $r;
                            if (count($currentChunk) >= $chunkSize) {
                                $flushChunk();
                            }
                            $totalRows++;
                        }
                    } elseif ($dataCollection instanceof \Traversable) {
                        foreach ($dataCollection as $r) {
                            if ($totalRows % $chunkSize === 0) {
                                $chunkOffsets[(int) ($totalRows / $chunkSize)] = ftell($fh);
                            }
                            fwrite($fh, json_encode($r, JSON_UNESCAPED_UNICODE)."\n");
                            $currentChunk[] = $r;
                            if (count($currentChunk) >= $chunkSize) {
                                $flushChunk();
                            }
                            $totalRows++;
                        }
                    } elseif (is_array($dataCollection)) {
                        foreach ($dataCollection as $r) {
                            if ($totalRows % $chunkSize === 0) {
                                $chunkOffsets[(int) ($totalRows / $chunkSize)] = ftell($fh);
                            }
                            fwrite($fh, json_encode($r, JSON_UNESCAPED_UNICODE)."\n");
                            $currentChunk[] = $r;
                            if (count($currentChunk) >= $chunkSize) {
                                $flushChunk();
                            }
                            $totalRows++;
                        }
                    } elseif (! empty($dataCollection)) {
                        // single record fallback
                        if ($totalRows % $chunkSize === 0) {
                            $chunkOffsets[(int) ($totalRows / $chunkSize)] = ftell($fh);
                        }
                        fwrite($fh, json_encode($dataCollection, JSON_UNESCAPED_UNICODE)."\n");
                        $currentChunk[] = is_array($dataCollection) ? $dataCollection : (array) $dataCollection;
                        $flushChunk();
                        $totalRows++;
                    }
                    $flushChunk();
                    fclose($fh);
                }
                if ($totalRows === 0) {
                    return $this->send_api(200, [
                        'upload_key' => $upload_key,
                        'total_rows' => 0,
                        'processed_rows' => 0,
                        'done' => true,
                        'message' => '出力対象データがありません。',
                        'next_step' => null,
                    ]);
                }
                $cache->put($DATA_KEY, file_get_contents($tmpJson), now()->addHours(2));
                @unlink($tmpJson);

                $cache->put($COUNT_KEY, $totalRows, now()->addHours(2));

                // Make working copy
                $saveFilename = 'product_export_'.date('Ymd_His').'.xlsx';
                $fullSavePath = tempnam(sys_get_temp_dir(), 'product_export_');

                $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
                if (method_exists($writer, 'setPreCalculateFormulas')) {
                    $writer->setPreCalculateFormulas(false);
                }
                // ✅ enable disk caching (built-in Writer feature)
                if (method_exists($writer, 'setUseDiskCaching')) {
                    $writer->setUseDiskCaching(true, sys_get_temp_dir());
                }
                $writer->save($fullSavePath);
                $throttleWrite();
                $cache->put($XLSX_KEY, file_get_contents($fullSavePath), now()->addHours(2));
                // Persist
                $cache->put(
                    $META_KEY,
                    [
                        'sheet_name' => $sheetName,
                        'start_row' => (int) ($pattern['start_row'] ?? 2),
                        'chunk_size' => $chunkSize,
                        'chunk_offsets' => $chunkOffsets,
                        'chunk_count' => $chunkIndex,
                        'pattern_cols' => (array) ($pattern['col'] ?? []),
                        'save_relpath' => 'exports/'.$saveFilename,
                        'save_filename' => $saveFilename,
                        'extra_sheet_sources' => $this->collectExtraSheetSourcesFromPattern($spreadsheet, $pattern),
                        'store_sheet_mapping' => (new Store)->csvMapping ?? [],
                    ],
                    now()->addHours(2),
                );
                @unlink($fullSavePath);

                $cache->forget($FINAL_STAGE_KEY);
                $cache->forget($STORE_STATE_KEY);
                // ✅ free memory after each save
                $spreadsheet->disconnectWorksheets();
                unset($writer, $spreadsheet);
                gc_collect_cycles();

                return $this->send_api(201, [
                    'upload_key' => $upload_key,
                    'total_rows' => $totalRows,
                    'processed_rows' => 0,
                    'done' => false,
                    'next_step' => 2,
                ]);
            }

            // ======================= STEP >= 2 =======================
            $totalRows = (int) $cache->get($COUNT_KEY, 0);
            $meta = (array) $cache->get($META_KEY, []);
            $xlsxBlob = $cache->get($XLSX_KEY);
            $jsonBlob = $cache->get($DATA_KEY);

            if (! $jsonBlob || ! $xlsxBlob || empty($meta)) {
                $cache->forget($DATA_KEY);
                $cache->forget($COUNT_KEY);
                $cache->forget($XLSX_KEY);
                $cache->forget($META_KEY);
                $cache->forget($FINAL_STAGE_KEY);
                $cache->forget($STORE_STATE_KEY);

                return $this->error_send(404, new Exception('エクスポートデータが見つかりません。再度実行してください。'));
            }

            $startRow = (int) ($meta['start_row'] ?? 2);
            $metaChunkSize = (int) ($meta['chunk_size'] ?? $chunkSize);
            if ($metaChunkSize > 0) {
                $chunkSize = $metaChunkSize;
            }
            $chunkOffsets = (array) ($meta['chunk_offsets'] ?? []);
            $patternCols = (array) ($meta['pattern_cols'] ?? []);
            $sheetName = (string) ($meta['sheet_name'] ?? '');
            $saveRel = (string) ($meta['save_relpath'] ?? '');
            $saveFile = (string) ($meta['save_filename'] ?? '');
            // Disable additional sheet generation for Product export.
            $extras = (array) ($meta['extra_sheet_sources'] ?? []);
            $storeMap = (array) ($meta['store_sheet_mapping'] ?? []);
            $extras = [];
            $storeMap = [];
            $chunkStart = ($step - 2) * $chunkSize;

            $rowsChunk = [];
            $need = $chunkSize;
            $lineNo = 0;
            $chunkIndex = max(0, $step - 2);

            // Prefer direct per-chunk cache reads (best when cache store is Redis).
            $chunkPayload = $cache->get($CHUNK_PREFIX.$chunkIndex);
            if (is_string($chunkPayload) && $chunkPayload !== '') {
                $decodedChunk = json_decode($chunkPayload, true);
                if (is_array($decodedChunk)) {
                    $rowsChunk = $decodedChunk;
                }
            }

            // Fallback for old sessions where per-chunk keys do not exist.
            if (empty($rowsChunk) && ! empty($jsonBlob)) {
                // ---- READ FROM CACHED BLOB ----
                $tmpJson = tempnam(sys_get_temp_dir(), 'products_json_');
                file_put_contents($tmpJson, $jsonBlob);

                $fh = fopen($tmpJson, 'r');
                if ($fh) {
                    $chunkOffset = isset($chunkOffsets[$chunkIndex]) ? (int) $chunkOffsets[$chunkIndex] : null;
                    if ($chunkOffset !== null && $chunkOffset >= 0) {
                        fseek($fh, $chunkOffset);
                    }

                    while (! feof($fh) && $need > 0) {
                        $line = fgets($fh);
                        if ($line === false) {
                            break;
                        }
                        if ($chunkOffset === null && $lineNo++ < $chunkStart) {
                            continue;
                        }
                        $row = json_decode($line, true);
                        if ($row !== null) {
                            $rowsChunk[] = $row;
                        }
                        $need--;
                    }
                    fclose($fh);
                    @unlink($tmpJson);
                    unset($dataCollection); // free early
                    gc_collect_cycles();
                }
            }

            if (! empty($rowsChunk)) {
                $xlsxPath = tempnam(sys_get_temp_dir(), 'export_xlsx_');
                file_put_contents($xlsxPath, $xlsxBlob);

                $spreadsheet = IOFactory::load($xlsxPath);
                $sheet = $sheetName
                  ? $spreadsheet->getSheetByName($sheetName) ?? $spreadsheet->getActiveSheet()
                  : $spreadsheet->getActiveSheet();

                $alreadyWritten = $chunkStart;
                $this->writeChunkToSheet($sheet, $rowsChunk, $patternCols, $startRow + $alreadyWritten);

                $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
                if (method_exists($writer, 'setPreCalculateFormulas')) {
                    $writer->setPreCalculateFormulas(false);
                }
                // ✅ enable disk caching (built-in Writer feature)
                if (method_exists($writer, 'setUseDiskCaching')) {
                    $writer->setUseDiskCaching(true, sys_get_temp_dir());
                }

                $writer->save($xlsxPath);
                $throttleWrite();
                $cache->put($XLSX_KEY, file_get_contents($xlsxPath), now()->addHours(2));
                @unlink($xlsxPath);

                // ✅ free memory after each save
                $spreadsheet->disconnectWorksheets();
                unset($writer, $spreadsheet);
                gc_collect_cycles();

                $processedRows = min($chunkStart + count($rowsChunk), $totalRows);

                return $this->send_api(200, [
                    'upload_key' => $upload_key,
                    'total_rows' => $totalRows,
                    'processed_rows' => $processedRows,
                    'done' => false,
                    'next_step' => $step + 1,
                ]);
            }
            unset($rowsChunk);
            if (isset($sheet)) {
                $sheet->garbageCollect();
            }
            gc_collect_cycles();

            // ---------- INIT FINAL STAGE ----------
            $finalStage = (array) $cache->get($FINAL_STAGE_KEY);
            // log_message('[exportExcel][diag] step>=2 entry', [
            //   'upload_key' => $upload_key,
            //   'step' => $step,
            //   'final_stage' => $finalStage ?: null,
            //   'stage' => $finalStage['stage'] ?? null,
            //   'has_storeMap' => !empty($storeMap),
            //   'has_data' => !empty($serialized),
            //   'xlsx_exists' => (bool) $xlsxPath,
            // ]);

            if (empty($finalStage)) {
                $finalStage = [
                    'stage' => 'sanitize',
                    'extra_index' => 0,
                    'extra_total' => 0,
                    'has_store' => false,
                ];
                $cache->put($FINAL_STAGE_KEY, $finalStage, now()->addHours(2));

                return $this->send_api(200, [
                    'upload_key' => $upload_key,
                    'total_rows' => $totalRows,
                    'processed_rows' => $totalRows,
                    'done' => false,
                    'next_step' => $step + 1,
                    'phase' => 'sanitize',
                    'message' => '最終処理を準備しています…',
                ]);
            }

            $xlsxBlob = $cache->get($XLSX_KEY);
            $xlsxPath = tempnam(sys_get_temp_dir(), 'export_xlsx_');
            file_put_contents($xlsxPath, $xlsxBlob);

            $spreadsheet = IOFactory::load($xlsxPath);
            $stage = (string) ($finalStage['stage'] ?? 'sanitize');
            $extraTot = (int) ($finalStage['extra_total'] ?? 0);
            $extraIdx = (int) ($finalStage['extra_index'] ?? 0);
            $hasStore = (bool) ($finalStage['has_store'] ?? false);

            // ============ PHASE 1: SANITIZE ============
            if ($stage === 'sanitize') {
                $this->sanitizeDefinedNamesAndPrintAreas($spreadsheet);
                $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
                // ✅ enable disk caching (built-in Writer feature)
                if (method_exists($writer, 'setUseDiskCaching')) {
                    $writer->setUseDiskCaching(true, sys_get_temp_dir());
                }
                if (method_exists($writer, 'setPreCalculateFormulas')) {
                    $writer->setPreCalculateFormulas(false);
                }
                $writer->save($xlsxPath);
                $throttleWrite();
                $cache->put($XLSX_KEY, file_get_contents($xlsxPath), now()->addHours(2));
                @unlink($xlsxPath);

                // ✅ free memory after each save
                $spreadsheet->disconnectWorksheets();
                unset($writer, $spreadsheet);
                gc_collect_cycles();

                // Other sheets (store/extras) are intentionally disabled.
                // $storeCount = Store::where('del_flag', Store::STATUS_ACTIVE)->count();
                $storeCount = 0;
                $finalStage['stage'] = 'save';
                $cache->put($FINAL_STAGE_KEY, $finalStage, now()->addHours(2));

                // log_message('[exportExcel] Store phase queued: 店舗シートを準備しています…', [
                //   'upload_key' => $upload_key,
                //   'store_count' => $storeCount,
                // ]);

                return $this->send_api(200, [
                    'upload_key' => $upload_key,
                    'done' => false,
                    'next_step' => $step + 1,
                    'phase' => 'save',
                    'phase_total' => $storeCount,
                    'message' => '最終処理を準備しています…',
                ]);
            }

            // ============ PHASE 2: STORE ============
            // ============ PHASE 2: STORE ============
            if ($stage === 'store') {
                // log_message('[exportExcel][diag] entering STORE phase', [
                //   'upload_key' => $upload_key,
                //   'store_state_exists' => (bool) $cache->has($STORE_STATE_KEY),
                // ]);

                $storeState = (array) $cache->get($STORE_STATE_KEY);
                //  log_message('STORE_STATE init read', ['exists' => !empty($storeState)]);

                if (empty($storeState)) {
                    // ---------- INITIALIZE STORE SHEET ----------
                    // 1) Build mapping (dedupe just in case)
                    $storeMapping = $this->dedupeCsvMapping($storeMap);
                    if (empty($storeMapping)) {
                        // no mapping → skip to extras/save
                        $finalStage['stage'] = $extraTot > 0 ? 'extras' : 'save';
                        $cache->put($FINAL_STAGE_KEY, $finalStage, now()->addHours(2));

                        return $this->send_api(200, [
                            'upload_key' => $upload_key,
                            'phase' => 'store',
                            'phase_percent' => 100,
                            'message' => '（店舗シートのマッピングが無いためスキップしました）',
                            'next_step' => $step + 1,
                        ]);
                    }

                    // 2) Create/attach the sheet
                    $storeTitle = $this->ensureUniqueSheetTitle($spreadsheet, '店舗');
                    $expectedRows = max(1, min((int) ($this->getStoreTotalCount() ?? 0), 200));
                    $metaStore = $this->buildSheetFromMappingWithMeta(
                        $spreadsheet,
                        $storeTitle,
                        $storeMapping,
                        1, // header row
                        true, // show db column hints
                        $expectedRows,
                    );

                    // 3) Count total stores
                    $totalStores = (int) Store::where('del_flag', Store::STATUS_ACTIVE)->count();

                    // 4) Persist workbook BEFORE caching state
                    $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
                    // ✅ enable disk caching (built-in Writer feature)
                    if (method_exists($writer, 'setUseDiskCaching')) {
                        $writer->setUseDiskCaching(true, sys_get_temp_dir());
                    }
                    if (method_exists($writer, 'setPreCalculateFormulas')) {
                        $writer->setPreCalculateFormulas(false);
                    }

                    $writer->save($xlsxPath);
                    $cache->put($XLSX_KEY, file_get_contents($xlsxPath), now()->addHours(2));
                    @unlink($xlsxPath);

                    // ✅ free memory after each save
                    $spreadsheet->disconnectWorksheets();
                    unset($writer, $spreadsheet);
                    gc_collect_cycles();

                    // 5) Cache processing state for subsequent steps
                    $storeState = [
                        'title' => $storeTitle,
                        'columns' => $metaStore['columns'], // scalars only (jp, db, letter, validation)
                        'firstDataRow' => $metaStore['firstDataRow'],
                        'last_id' => 0,
                        'written' => 0,
                        'total' => $totalStores,
                        'chunk' => 5000, // adjust as needed
                    ];
                    $cache->put($STORE_STATE_KEY, $storeState, now()->addHours(2));

                    // 6) Hand control back to the client to call the next step
                    return $this->send_api(200, [
                        'upload_key' => $upload_key,
                        'phase' => 'store',
                        'phase_step' => 0,
                        'phase_total' => max(1, $totalStores),
                        'phase_percent' => 0,
                        'message' => '店舗シートを準備しています…',
                        'next_step' => $step + 1,
                    ]);
                } else {
                    // ---------- PROCESS ONE CHUNK ----------
                    $title = (string) ($storeState['title'] ?? '');
                    $columnsMeta = (array) ($storeState['columns'] ?? []);
                    $firstDataRow = (int) ($storeState['firstDataRow'] ?? 2);
                    $lastId = $storeState['last_id'] ?? null;
                    $written = (int) ($storeState['written'] ?? 0);
                    $total = (int) ($storeState['total'] ?? 0);
                    $chunk = (int) ($storeState['chunk'] ?? 5000);

                    // Already complete? advance stage
                    if ($written >= $total) {
                        $finalStage['stage'] = $extraTot > 0 ? 'extras' : 'save';
                        $cache->put($FINAL_STAGE_KEY, $finalStage, now()->addHours(2));

                        return $this->send_api(200, [
                            'upload_key' => $upload_key,
                            'phase' => 'store',
                            'phase_percent' => 100,
                            'message' => '店舗シートの書き込みが完了しました。',
                            'next_step' => $step + 1,
                        ]);
                    }

                    // Load workbook & sheet
                    $spreadsheet = IOFactory::load($xlsxPath);
                    $sheet = $title
                      ? $spreadsheet->getSheetByName($title) ?? $spreadsheet->getActiveSheet()
                      : $spreadsheet->getActiveSheet();

                    // Build mapping from META (dedup just in case)
                    $storeMapping = $this->dedupeCsvMapping($storeMap);

                    // Fetch one keyset chunk
                    $chunkRes = $this->fetchStoreRowsChunkKeyset(
                        is_null($lastId) ? null : (int) $lastId,
                        max(1, $chunk),
                        $storeMapping,
                        $columnsMeta,
                    );

                    $rows = (array) ($chunkRes['rows'] ?? []);
                    $newLast = $chunkRes['last_id'] ?? $lastId;
                    $count = (int) ($chunkRes['count'] ?? 0);

                    if ($count > 0) {
                        // Write rows
                        $startExcelRow = $firstDataRow + $written;
                        $this->writeRowsToSheet($sheet, $columnsMeta, $rows, $startExcelRow);

                        // Save workbook
                        $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
                        if (method_exists($writer, 'setPreCalculateFormulas')) {
                            $writer->setPreCalculateFormulas(false);
                        }
                        // ✅ enable disk caching (built-in Writer feature)
                        if (method_exists($writer, 'setUseDiskCaching')) {
                            $writer->setUseDiskCaching(true, sys_get_temp_dir());
                        }

                        $writer->save($xlsxPath);
                        $cache->put($XLSX_KEY, file_get_contents($xlsxPath), now()->addHours(2));
                        @unlink($xlsxPath);

                        // ✅ free memory after each save
                        $spreadsheet->disconnectWorksheets();
                        unset($writer, $spreadsheet);
                        gc_collect_cycles();

                        // Update state
                        $written += $count;
                        $storeState['last_id'] = $newLast;
                        $storeState['written'] = $written;
                        $cache->put($STORE_STATE_KEY, $storeState, now()->addHours(2));

                        $percent = (int) floor(($written / max(1, $total)) * 100);

                        return $this->send_api(200, [
                            'upload_key' => $upload_key,
                            'phase' => 'store',
                            'phase_step' => $written,
                            'phase_total' => max(1, $total),
                            'phase_percent' => $percent,
                            'message' => "店舗シート {$written}/{$total} 行を書き込み中…",
                            'next_step' => $step + 1,
                        ]);
                    }

                    // No more rows returned; advance stage
                    $finalStage['stage'] = $extraTot > 0 ? 'extras' : 'save';
                    $cache->put($FINAL_STAGE_KEY, $finalStage, now()->addHours(2));

                    return $this->send_api(200, [
                        'upload_key' => $upload_key,
                        'phase' => $finalStage['stage'],
                        'phase_percent' => 0,
                        'message' => tenant_trans('lang.label_278d6b8b'),
                        'next_step' => $step + 1,
                    ]);
                }
            }

            // ============ PHASE 3: EXTRAS ============
            if ($stage === 'extras') {
                $titles = array_keys($extras);
                if ($extraIdx < $extraTot) {
                    $title = $titles[$extraIdx];
                    $entries = $extras[$title] ?? [];
                    $this->buildOneExtraSheet($spreadsheet, $title, $entries);
                    $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
                    // ✅ enable disk caching (built-in Writer feature)
                    if (method_exists($writer, 'setUseDiskCaching')) {
                        $writer->setUseDiskCaching(true, sys_get_temp_dir());
                    }
                    if (method_exists($writer, 'setPreCalculateFormulas')) {
                        $writer->setPreCalculateFormulas(false);
                    }

                    $writer->save($xlsxPath);
                    $cache->put($XLSX_KEY, file_get_contents($xlsxPath), now()->addHours(2));
                    @unlink($xlsxPath);

                    // ✅ free memory after each save
                    $spreadsheet->disconnectWorksheets();
                    unset($writer, $spreadsheet);
                    gc_collect_cycles();
                    $finalStage['extra_index'] = $extraIdx + 1;
                    if ($finalStage['extra_index'] >= $extraTot) {
                        $finalStage['stage'] = 'save';
                    }
                    $cache->put($FINAL_STAGE_KEY, $finalStage, now()->addHours(2));

                    return $this->send_api(200, [
                        'upload_key' => $upload_key,
                        'phase' => $finalStage['stage'],
                        'phase_step' => $finalStage['extra_index'],
                        'phase_total' => $extraTot,
                        'message' => tenant_trans('lang.label_3f7274d0')." {$finalStage['extra_index']} / {$extraTot}",
                        'next_step' => $step + 1,
                    ]);
                }
                $finalStage['stage'] = 'save';
                $cache->put($FINAL_STAGE_KEY, $finalStage, now()->addHours(2));
            }

            // ============ PHASE 4: SAVE ============
            if ($finalStage['stage'] === 'save') {
                $blob = $cache->get($XLSX_KEY);

                // Ensure the target sheet is active in the final blob
                $xlsxPath = tempnam(sys_get_temp_dir(), 'activate_sheet_');
                file_put_contents($xlsxPath, $blob);
                $spreadsheet = IOFactory::load($xlsxPath);

                $sheetName = (string) ($meta['sheet_name'] ?? '');
                if (empty($sheetName)) {
                    $sheet = $spreadsheet->getActiveSheet();
                    $sheetName = $sheet->getTitle();
                } else {
                    $sheet = $spreadsheet->getSheetByName($sheetName);
                    if (! $sheet) {
                        log_message("Specified sheet '{$sheetName}' not found in template. Falling back to active sheet.");
                        $sheet = $spreadsheet->getActiveSheet();
                        $sheetName = $sheet->getTitle();
                    }
                }
                /**
                 * IMPORTANT: Make this sheet open first when Excel file is opened
                 */
                $spreadsheet->setActiveSheetIndexByName($sheetName);

                $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
                $writer->save($xlsxPath);
                $throttleWrite();
                $blob = file_get_contents($xlsxPath);
                @unlink($xlsxPath);

                if ($download) {
                    $cache->forget($DATA_KEY);
                    $cache->forget($COUNT_KEY);
                    $cache->forget($XLSX_KEY);
                    $cache->forget($META_KEY);
                    $cache->forget($FINAL_STAGE_KEY);
                    $cache->forget($STORE_STATE_KEY);

                    $xlsxPath = tempnam(sys_get_temp_dir(), 'export_final_');
                    file_put_contents($xlsxPath, $blob);

                    return Response::download($xlsxPath, $saveFile, [
                        'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'Content-Disposition' => "attachment; filename=\"{$saveFile}\"",
                    ])->deleteFileAfterSend(true);
                }

                $saveRel = $meta['save_relpath'] ?? 'exports/'.$saveFile;
                $disk = Storage::disk(DISK::PRIVATE->value);
                $fullPath = $disk->path($saveRel);
                @mkdir(dirname($fullPath), 0755, true);
                file_put_contents($fullPath, $blob);

                $cache->forget($DATA_KEY);
                $cache->forget($COUNT_KEY);
                $cache->forget($XLSX_KEY);
                $cache->forget($META_KEY);
                $cache->forget($FINAL_STAGE_KEY);
                $cache->forget($STORE_STATE_KEY);

                return $this->send_api(200, [
                    'upload_key' => $upload_key,
                    'done' => true,
                    'file' => $saveRel,
                    'filename' => $saveFile,
                    'message' => '最終ファイルを保存しました。',
                ]);
            }
        } catch (Throwable $e) {
            Log::error($e);
            log_message($e);
            $cache->forget($DATA_KEY);
            $cache->forget($COUNT_KEY);
            $cache->forget($XLSX_KEY);
            $cache->forget($META_KEY);
            $cache->forget($FINAL_STAGE_KEY);
            $cache->forget($STORE_STATE_KEY);

            return $this->error_send(500, $e);
        }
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
            log_message('[store][chunk][fetched]', [
                'count' => $models->count(),
                'newLastId' => $newLastId,
                'ms_query' => $msQuery,
            ]);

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
                    log_message('[store][chunk][progress]', [
                        'processed' => $i,
                        'ms_so_far' => (int) round((microtime(true) - $tBuild) * 1000),
                    ]);
                }
            }

            return [
                'rows' => $rows,
                'last_id' => $newLastId,
                'count' => count($rows),
            ];
        } catch (Throwable $e) {
            log_message('[store][chunk][error] '.$e->getMessage(), [
                'trace_top' => collect(explode("\n", $e->getTraceAsString()))
                    ->take(5)
                    ->all(),
            ]);

            return ['rows' => [], 'last_id' => $lastId, 'count' => 0];
        }
    }

    /**
     * Write product chunk (existing)
     */
    private function writeChunkToSheet(Worksheet $sheet, array $rows, array $patternCols, int $startExcelRow): void
    {
        $r = 0;
        foreach ($rows as $product) {
            $excelRow = $startExcelRow + $r;
            foreach ($patternCols as $colIndex => $colDef) {
                $colLetter = Coordinate::stringFromColumnIndex($colIndex + 1);
                $fieldName = $colDef['name'];
                $value = $this->getProductFieldValueByPatternName($product, $fieldName);
                if (is_string($value) && preg_match('/^\d{11,}$/', $value)) {
                    $sheet->setCellValueExplicit($colLetter.$excelRow, $value, DataType::TYPE_STRING);
                } else {
                    if (is_array($value)) {
                        $value = implode(', ', array_filter($value, fn ($v) => ! is_null($v) && $v !== ''));
                    }
                    $sheet->setCellValue($colLetter.$excelRow, $value);
                }
            }
            $r++;
        }
    }

    private function getStoreTotalCount(): int
    {
        return (int) Store::where('del_flag', Store::STATUS_ACTIVE)->count();
    }

    /**
     * Build exactly ONE extra sheet (title) per call (used by phased finalization).
     * $entries is the array collected in collectExtraSheetSourcesFromPattern()[title]
     */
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
                        $ws2->getPageSetup()->setPrintArea('');
                    }
                }
            }
        } catch (Throwable $e) {
            log_message('sanitize_defined_names_failed: '.$e->getMessage());
        }
    }

    public function getPriceHistory(int $productId)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->getPriceHistory($productId);
    }

    public function deleteReservation(int $reservationId)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->deleteReservation($reservationId);
    }

    public function getReservations(int $productId)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->getReservations($productId);
    }

    public function storeReservation(array $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->storeReservation($data);
    }

    /**
     * Apply pending reservations for a given date.
     * Logic extracted from the console command to maintain service layer integrity.
     */
    public function applyPendingReservations(string $today)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $reservations = ProductPriceReservation::where('target_date', $today)
            ->where('status', ProductPriceReservation::STATUS_PENDING)
            ->get();

        if ($reservations->isEmpty()) {
            return 0;
        }

        $appliedCount = 0;
        foreach ($reservations as $reservation) {
            try {
                $this->repository->applySingleReservation($reservation);
                $appliedCount++;
            } catch (Exception $e) {
                log_message("Error applying reservation ID {$reservation->reservation_id}: ".$e->getMessage());
                throw $e;
            }
        }

        return $appliedCount;
    }
}
