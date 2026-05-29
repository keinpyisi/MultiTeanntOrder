<?php

namespace App\Http\Controllers\Tenant\Back\Json;

use App\Enums\DISK;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Inputs\OrderInput;
use App\Http\Interfaces\Tenant\Back\Json\ExpenseInterface;
use App\Http\Requests\Tenant\Back\Json\ExpenseRequest;
use App\Http\Services\Tenant\Back\Json\ExpenseService;
use App\Http\Traits\PatternTraits;
use App\Http\Traits\UtalityTraits;
use App\Models\System\BaseModel;
use App\Models\Tenant\Back\ExpensesOrder;
use Carbon\Carbon;
use Exception;
use Illuminate\Contracts\Validation\Rule;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Symfony\Component\HttpFoundation\Response;

class ExpenseJson extends Controller
{
    use PatternTraits;
    use UtalityTraits;

    private ExpenseService $expenseService;

    private ExpenseInterface $expenseInterface;

    /**
     * Constructor to inject service and interface dependencies.
     */
    public function __construct(ExpenseService $expenseService, ExpenseInterface $expenseInterface)
    {
        $this->expenseService = $expenseService;
        $this->expenseInterface = $expenseInterface;
    }

    /**
     * Display a listing of third-party orders.
     *
     * @return JsonResponse
     */
    public function third_index(ExpenseRequest $requests)
    {
        $permissions = array_merge(Permission::defaultViewPermissions(), [Permission::VIEW_EXPENSE_SUMMARY]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        // HOTFIX: Temporarily return empty paginator while third-party expense source is under maintenance.
        // $emptyPage = new LengthAwarePaginator(
        //     [],
        //     0,
        //     20,
        //     1,
        //     [
        //         'path' => $requests->url(),
        //         'pageName' => 'page',
        //     ],
        // );

        // return $this->expenseInterface->third_index($requests, $emptyPage);

        $input = OrderInput::fromRequest($requests);

        $data = $this->expenseService->third_index($input);

        //
        return $this->expenseInterface->third_index($requests, $data);
    }

    /**
     * Display the specified third-party order.
     *
     * @return JsonResponse
     */
    public function third_show(ExpenseRequest $requests, string $tenant_name, string $id)
    {
        $permissions = array_merge(Permission::defaultViewPermissions(), [Permission::VIEW_EXPENSE_SUMMARY]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = OrderInput::fromRequest($requests);
        $data = $this->expenseService->third_show($input, $tenant_name, $id);

        //
        return $this->expenseInterface->third_show($requests, $data, $id);
    }

    public function third_destroy(ExpenseRequest $requests, string $tenant_name, string $id)
    {
        $permissions = array_merge(Permission::defaultViewPermissions(), [Permission::DELETE_IMPORTED_EXPENSE_DATA]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = OrderInput::fromRequest($requests);
        $data = $this->expenseService->third_destroy($input, $tenant_name, $id);

        //
        return $this->expenseInterface->third_destroy($requests, $id, $data);
    }

    /**
     * Step-based import for Third-party Orders.
     *
     * Step 1:
     *   - Upload + unzip ZIP/Excel
     *   - Parse rows with mapping pattern
     *   - Validate rows
     *   - Build OrderInput[] and cache them (serialized)
     *
     * Step >= 2:
     *   - Load OrderInput[] from cache
     *   - Slice per chunk
     *   - Call repository->third_bulk_import() for that chunk
     *   - Return progress info
     */
    public function import_third_orders(ExpenseRequest $req, string $tenant_name)
    {
        // ---------- Permission check ----------
        $permissions = array_merge(Permission::defaultViewPermissions(), [Permission::IMPORT_EXPENSE_DATA]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        // ---------- Debug logging (like product import) ----------
        $file = $req->file('import');
        $err = $file?->getError();
        $errMsg = $err ? $file?->getErrorMessage() : null;

        log_message('third import upload debug', [
            'has_import' => $req->hasFile('import'),
            'all_files_keys' => array_keys($req->allFiles()),
            'import_error' => $err,
            'import_error_msg' => $errMsg,
            'is_valid' => $file?->isValid(),
            'tmp_path' => $file?->getRealPath(),
            'client_name' => $file?->getClientOriginalName(),
            'php_limits' => [
                'upload_max_filesize' => ini_get('upload_max_filesize'),
                'post_max_size' => ini_get('post_max_size'),
            ],
            'content_type' => $req->header('Content-Type'),
            'content_length' => $req->header('Content-Length'),
        ]);

        $upload_key = $req->upload_key ?? Str::uuid()->toString();
        $step = (int) $req->input('step', 1);
        $chunkSize = 100; // rows per step (same idea as product import)

        // ============================================================
        // STEP 1: Upload + unzip + parse + validate + cache
        // ============================================================
        if ($step === 1) {
            if (! $file) {
                return $this->error_send(404, new Exception('ファイルが見つかりません。'));
            }

            // 1-1) Upload & unzip
            $uploaded_json = $this->upload($file, 'imports/third_orders', disk: DISK::BACKEND->value, bypassSqlite: true);
            $original_name = $uploaded_json['original_name'];
            $excelFile = $uploaded_json['path'];
            $allParsedRows = []; // OrderInput[]
            $pattern_name = $this->getExpensePatternName(); // ルールに合わせて実装していればそのまま利用
            // ここは ExpensesOrder 用のマッピングを使う想定
            $pattern = $this->getExcelMapping(ExpensesOrder::class, $pattern_name);
            $baseCustomMessages = $this->validationCustomMessage();
            $errors = [];

            // 同一ファイル内の order_no 重複チェック
            $seenOrderNos = [];

            // 1-2) Row callback for streaming parser
            $rowCallback = function (array $headerRowData, array $rowData, int $rowIndex, array $rules) use (
                &$allParsedRows,
                &$errors,
                $pattern,
                $baseCustomMessages,
                &$seenOrderNos,
                &$original_name,
            ) {
                $customMessages = $baseCustomMessages;
                if (isset($rowData['order_date']) && $rowData['order_date'] !== '') {
                    $value = $rowData['order_date'];

                    try {
                        // 1️⃣ Excel serial number (46023 etc.)
                        if (is_numeric($value)) {
                            $rowData['order_date'] = ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
                        }
                        // 2️⃣ Any string date (Y/m/d, Y-m-d, ISO, etc.)
                        else {
                            $rowData['order_date'] = Carbon::parse($value)->format('Y-m-d');
                        }
                    } catch (\Throwable $e) {
                        // invalid date → let validator fail
                        $rowData['order_date'] = $value;
                    }
                }
                // ---------- Build custom validation messages ----------
                foreach ($rules as $fieldName => $validationRules) {
                    if (! isset($pattern['col']) || ! is_array($pattern['col'])) {
                        continue;
                    }

                    $colIndex = null;
                    foreach ($pattern['col'] as $index => $column) {
                        if (is_array($column) && isset($column['name']) && $column['name'] === $fieldName) {
                            $colIndex = $index;
                            break;
                        }
                    }

                    if ($colIndex !== null && isset($headerRowData[$colIndex]) && ! empty($headerRowData[$colIndex])) {
                        $headerName = $headerRowData[$colIndex];

                        // 文字列or配列両方に対応
                        $rulesArray = is_array($validationRules)
                          ? $validationRules
                          : array_map('trim', explode('|', (string) $validationRules));

                        foreach ($rulesArray as $rule) {
                            if (is_string($rule)) {
                                $pos = strpos($rule, ':');
                                $ruleName = $pos === false ? $rule : substr($rule, 0, $pos);
                            } elseif ($rule instanceof Rule) {
                                $ruleName = class_basename($rule);
                            } else {
                                continue;
                            }

                            // row_distinct のとき jp_name 優先
                            if ($ruleName === 'row_distinct') {
                                $jp = $pattern['col'][$colIndex]['jp_name'] ?? ($headerRowData[$colIndex] ?? $fieldName);
                                $customMessages["{$fieldName}.row_distinct"] = "{$jp} は同一行内で重複できません。";

                                continue;
                            }

                            // 汎用メッセージ（未設定時のみ）
                            if (! isset($customMessages["{$fieldName}.{$ruleName}"])) {
                                $key = "validation.{$ruleName}";
                                if (Lang::has($key)) {
                                    $customMessages["{$fieldName}.{$ruleName}"] = trans($key, ['attribute' => $headerName]);
                                } else {
                                    $customMessages[
                                      "{$fieldName}.{$ruleName}"
                                    ] = "{$headerName} フィールドの値は、{$ruleName} バリデーションに対して無効です。";
                                }
                            }
                        }
                    }
                }

                // ---------- In-file duplicate check for order_no ----------
                $orderNoRaw = trim((string) ($rowData['order_no'] ?? ''));
                if ($orderNoRaw !== '') {
                    if (isset($seenOrderNos[$orderNoRaw])) {
                        $errors[$rowIndex] = [
                            'order_no' => [
                                "注文番号「{$orderNoRaw}」は同一ファイル内で重複しています（最初の出現行: {$seenOrderNos[$orderNoRaw]}）。",
                            ],
                        ];

                        return; // この行はスキップ
                    }
                    $seenOrderNos[$orderNoRaw] = $rowIndex;
                }
                // ---------- Validate ----------
                $validator = Validator::make($rowData, $rules, $customMessages);
                if ($validator->fails()) {
                    // ここでは最初のメッセージだけ積む（必要なら全て積んでもOK）
                    $errors[$rowIndex] = $validator->errors()->first();

                    return;
                }

                // ---------- Convert to OrderInput ----------
                $input = new OrderInput;
                $info = pathinfo($original_name);

                $baseName = $info['filename']; // expense_export_simple_100rows
                $extension = $info['extension']; // xlsx

                $timestamp = now()->format('YmdHi'); // yyyymmddhhmm

                $newFileName = "{$baseName}_{$timestamp}.{$extension}";
                $input->original_file_name = $newFileName;
                foreach ($rowData as $key => $val) {
                    // 必要に応じて型変換や正規化
                    // 例: total_cost を数値に
                    if ($key === 'total_cost' && $val !== null && $val !== '') {
                        $val = (float) $val;
                    }

                    $input->{$key} = $val;
                }

                $allParsedRows[] = $input;
            };
            // 1-3) Parse all rows via streaming + pattern
            $this->parseExcelWithStreamingWithPattern($excelFile, $pattern, $rowCallback);

            // 1つでもエラーがあれば即終了
            if (count($errors) > 0) {
                return $this->error_send(
                    Response::HTTP_UNPROCESSABLE_ENTITY,
                    new Exception('バリデーションエラーが発生しました。'),
                    $errors,
                    count($errors),
                );
            }

            if (empty($allParsedRows)) {
                return $this->error_send(404, new Exception('インポート可能なデータが見つかりませんでした。'));
            }

            // 1-4) Cache parsed OrderInput[] (serialize for cache)
            Cache::put($upload_key, serialize($allParsedRows), now()->addHours(2));
            Cache::put($upload_key.'_path', $excelFile, now()->addHours(2));

            // 1-5) Initial response
            return $this->send_api(Response::HTTP_ACCEPTED, [
                'upload_key' => $upload_key,
                'total_rows' => count($allParsedRows),
                'processed_rows' => 0,
                'done' => false,
                'next_step' => 2,
            ]);
        }

        // ============================================================
        // STEP >= 2: Process cached OrderInput[] by chunk
        // ============================================================
        $serializedRows = Cache::get($upload_key);
        if (! $serializedRows) {
            return $this->error_send(404, new Exception('インポートデータが見つかりません。再度アップロードしてください。'));
        }

        /** @var OrderInput[] $allParsedRows */
        $allParsedRows = unserialize($serializedRows);

        $totalRows = count($allParsedRows);
        $chunkStart = ($step - 2) * $chunkSize;
        $rowsChunk = array_slice($allParsedRows, $chunkStart, $chunkSize);

        if (empty($rowsChunk)) {
            // 全て処理済み → キャッシュ破棄
            Cache::forget($upload_key);
            Cache::forget($upload_key.'_path');

            return $this->send_api(Response::HTTP_OK, [
                'upload_key' => $upload_key,
                'total_rows' => $totalRows,
                'processed_rows' => $totalRows,
                'done' => true,
            ]);
        }

        try {
            // ここで repository の bulk import を呼ぶ
            $chunkResult = $this->expenseService->third_bulk_import($rowsChunk, $tenant_name);

            if ($chunkResult instanceof Exception) {
                // 何かあればキャッシュをクリアしてエラーを返す
                Cache::forget($upload_key);
                Cache::forget($upload_key.'_path');

                return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $chunkResult);
            }
        } catch (Exception $ex) {
            Cache::forget($upload_key);
            Cache::forget($upload_key.'_path');

            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $ex);
        }

        $processedRows = $chunkStart + count($rowsChunk);
        $done = $processedRows >= $totalRows;

        if ($done) {
            Cache::forget($upload_key);
            Cache::forget($upload_key.'_path');
        }

        // 返却値に chunkResult の summary も含めておくとフロントで表示しやすい
        return $this->send_api(Response::HTTP_OK, [
            'upload_key' => $upload_key,
            'total_rows' => $totalRows,
            'processed_rows' => $processedRows,
            'done' => $done,
            'next_step' => $done ? null : $step + 1,
            'chunk_summary' => $chunkResult['summary'] ?? null,
            'chunk_skipped_details' => $chunkResult['skipped_details'] ?? [],
        ]);
    }

    /**
     * Display a listing of the product resources.
     *
     * @return JsonResponse
     */
    public function expense_import_template(ExpenseRequest $requests)
    {
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $data['patterns'] = ExpensesOrder::getCommonPatterns();
        $tenantSettingPath = current_tenant().'/settings/expense';
        $productData = $this->getJson('expense_import.json', $tenantSettingPath, DISK::SETTING->value);
        $data['selected'] = $productData['pattern_name'] ?? 'common_1';

        // Provide UI with "importable" fields derived from ExpensesOrder::allTableList()
        // but restricted to direct fillable columns (no nested relations).
        try {
            $order = new ExpensesOrder;
            $fillable = $order->getFillable();
            $tableList = method_exists(ExpensesOrder::class, 'allTableList') ? ExpensesOrder::allTableList() : [];

            $importable = [];
            foreach ((array) $tableList as $row) {
                $field = $row['field'] ?? null;
                if (! is_string($field) || $field === '') {
                    continue;
                }
                // only direct columns (no dots) that are fillable
                if (str_contains($field, '.')) {
                    continue;
                }
                if (! in_array($field, $fillable, true)) {
                    continue;
                }
                $label = $row['label'] ?? $field;
                if (is_object($label) && method_exists($label, '__toString')) {
                    $label = (string) $label;
                }
                $importable[] = [
                    'name' => $field,
                    'label' => is_string($label) ? $label : $field,
                    'type' => $row['type'] ?? null,
                ];
            }

            // Stable sort by label for dropdown UX
            usort($importable, fn ($a, $b) => strcmp((string) ($a['label'] ?? ''), (string) ($b['label'] ?? '')));

            $data['importable_fields'] = $importable;
        } catch (\Throwable $e) {
            $data['importable_fields'] = [];
        }

        $namespace = 'App\\Models\\Tenant\\Back\\';
        $path = app_path('Models/Tenant/Back');

        $result = [];

        foreach (File::allFiles($path) as $file) {
            $filename = $file->getFilename();

            if (! Str::endsWith($filename, '.php')) {
                continue;
            }

            $className = pathinfo($filename, PATHINFO_FILENAME);
            $fqcn = $namespace.$className;

            // skip if class does not exist or is not a model
            if (! class_exists($fqcn) || ! is_subclass_of($fqcn, BaseModel::class)) {
                continue;
            }

            // instantiate model safely
            try {
                $model = new $fqcn;
            } catch (\Throwable $e) {
                continue;
            }

            // --------- IMPORTANT PART ---------
            // detect csvMapping support
            $hasCsvMapping =
              property_exists($model, 'csvMapping') ||
              method_exists($model, 'getCsvMappingAttribute') ||
              array_key_exists('csvMapping', $model->getAttributes()) ||
              in_array('csvMapping', $model->getAppends() ?? []);

            if ($hasCsvMapping) {
                $result[$className] = $fqcn;
            }
        }
        $data['class_options'] = $result;

        return $this->expenseInterface->third_index($requests, $data);
    }

    /**
     * Display a listing of the product resources.
     *
     * @return JsonResponse
     */
    public function expense_export_template(ExpenseRequest $requests)
    {
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $data['patterns'] = ExpensesOrder::getCommonPatterns();
        $tenantSettingPath = current_tenant().'/settings/expense';
        $productData = $this->getJson('expense_export.json', $tenantSettingPath, DISK::SETTING->value);
        $data['selected'] = $productData['pattern_name'] ?? 'common_1';

        $namespace = 'App\\Models\\Tenant\\Back\\';
        $path = app_path('Models/Tenant/Back');

        $result = [];

        foreach (File::allFiles($path) as $file) {
            $filename = $file->getFilename();

            if (! Str::endsWith($filename, '.php')) {
                continue;
            }

            $className = pathinfo($filename, PATHINFO_FILENAME);
            $fqcn = $namespace.$className;

            // skip if class does not exist or is not a model
            if (! class_exists($fqcn) || ! is_subclass_of($fqcn, BaseModel::class)) {
                continue;
            }

            // instantiate model safely
            try {
                $model = new $fqcn;
            } catch (\Throwable $e) {
                continue;
            }

            // --------- IMPORTANT PART ---------
            // detect csvMapping support
            $hasCsvMapping =
              property_exists($model, 'csvMapping') ||
              method_exists($model, 'getCsvMappingAttribute') ||
              array_key_exists('csvMapping', $model->getAttributes()) ||
              in_array('csvMapping', $model->getAppends() ?? []);

            if ($hasCsvMapping) {
                $result[$className] = $fqcn;
            }
        }
        $data['class_options'] = $result;

        return $this->expenseInterface->third_index($requests, $data);
    }

    /**
     * Display a listing of the expense resources.
     *
     * @return JsonResponse
     */
    public function set_expense_import_template(ExpenseRequest $requests)
    {
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $pattern_name = $requests->pattern_name;
        $tenantSettingPath = current_tenant().'/settings/expense';
        $productData = $this->getJson('expense_import.json', $tenantSettingPath, DISK::SETTING->value);
        $productData['pattern_name'] = $pattern_name;
        $this->saveJson('expense_import.json', $productData, $tenantSettingPath, DISK::SETTING->value);
        $productData = $this->getJson('expense_import.json', $tenantSettingPath, DISK::SETTING->value);

        return $this->expenseInterface->third_index($requests, $productData);
    }

    /**
     * Display a listing of the expense resources.
     *
     * @return JsonResponse
     */
    public function set_expense_export_template(ExpenseRequest $requests)
    {
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $pattern_name = $requests->pattern_name;
        $tenantSettingPath = current_tenant().'/settings/expense';
        $productData = $this->getJson('expense_export.json', $tenantSettingPath, DISK::SETTING->value);
        $productData['pattern_name'] = $pattern_name;
        $this->saveJson('expense_export.json', $productData, $tenantSettingPath, DISK::SETTING->value);
        $productData = $this->getJson('expense_export.json', $tenantSettingPath, DISK::SETTING->value);

        return $this->expenseInterface->third_index($requests, $productData);
    }

    public function third_exportExcel(ExpenseRequest $requests)
    {
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        return $this->expenseService->third_exportExcel($requests);
    }

    public function getImportedFileNames(ExpenseRequest $request)
    {
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $data = $this->expenseService->getImportedFileNames();

        return $this->expenseInterface->third_index($request, $data);
    }

    public function previewBulkDeleteByFile(ExpenseRequest $request)
    {
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $data = $this->expenseService->previewBulkDeleteByFile($request);

        return $this->expenseInterface->third_index($request, $data);
    }

    public function bulkDeleteByFile(ExpenseRequest $request)
    {
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $data = $this->expenseService->bulkDeleteByFile($request);

        return $this->expenseInterface->third_index($request, $data);
    }

    public function calculate_product_expenses_by_invoice_months(ExpenseRequest $request)
    {
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = OrderInput::fromRequest($request);
        $data = $this->expenseService->calculate_product_expenses_by_invoice_months($input);

        return $this->expenseInterface->calculate_product_expenses_by_invoice_months($request, $data);
    }

    public function calculate_product_expenses_monthly_trend_products_by_invoice_months(ExpenseRequest $request)
    {
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = OrderInput::fromRequest($request);
        $data = $this->expenseService->calculate_product_expenses_monthly_trend_products_by_invoice_months($input);

        return $this->expenseInterface->calculate_product_expenses_monthly_trend_products_by_invoice_months(
            $request,
            $data,
        );
    }

    public function downloadSampleFile(ExpenseRequest $req, $tenant_name, $pattern_id)
    {
        // ★ テナント設定JSONからパターン定義を取得

        // あなたの共通ヘルパーに合わせて呼び出し
        $patternData = ExpensesOrder::getCommonPatterns();

        if (! isset($patternData[$pattern_id])) {
            abort(404, 'Import pattern not found.');
        }

        $pattern = $patternData[$pattern_id];

        $path = $pattern['sample_file'] ?? null;
        $fileName = $pattern['sample_file_name'] ?? ($path ? basename($path) : null);

        if (! $path || ! $fileName) {
            abort(404, 'Sample file not registered for this pattern.');
        }

        $private = Storage::disk(DISK::PRIVATE->value);
        $setting = Storage::disk(DISK::SETTING->value);

        if ($private->exists($path)) {
            $disk = $private;
        } elseif ($setting->exists($path)) {
            $disk = $setting;
        } else {
            abort(404, 'Sample file not found.');
        }

        $fullPath = $disk->path($path);

        return response()->download($fullPath, $fileName);
    }
}
