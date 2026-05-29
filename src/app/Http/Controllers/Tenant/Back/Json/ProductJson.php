<?php

namespace App\Http\Controllers\Tenant\Back\Json;

use App\Enums\DISK;
use App\Enums\Permission;
use App\Enums\Tenant;
use App\Enums\TenantContextKey;
use App\Http\Controllers\Controller;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\ProductInput;
use App\Http\Inputs\SupplierInput;
use App\Http\Interfaces\Tenant\Back\Json\ProductInterface;
use App\Http\Requests\Tenant\Back\Json\ProductRequest;
use App\Http\Services\Tenant\Back\Json\ProductService;
use App\Http\Services\Tenant\Back\Json\SupplierService;
use App\Http\Traits\PatternTraits;
use App\Http\Traits\UtalityTraits;
use App\Models\System\BaseModel;
use App\Models\Tenant\Back\Product;
use App\Models\Tenant\Back\ProductStatus;
use App\Models\Tenant\Back\Supplier;
use App\Support\PerformanceProfiler;
use Exception;
use Illuminate\Contracts\Validation\Rule;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Response as faRes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductJson extends Controller
{
    use PatternTraits;
    use UtalityTraits;

    private ProductService $productService;

    private ProductInterface $productInterface;

    private SupplierService $supplierService;

    public function __construct(ProductService $productService, ProductInterface $productInterface, SupplierService $supplierService)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->productService = $productService;
        $this->productInterface = $productInterface;
        $this->supplierService = $supplierService;
    }

    /**
     * Display a listing of the product resources.
     *
     * @return JsonResponse
     */
    public function index(ProductRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = ProductInput::fromRequest($requests);
        $this->applyProductMasterCatalogMode($input);
        $this->applyUserSupplierRestrictions($input);
        $data = $this->productService->index($input);

        //
        return $this->productInterface->index($requests, $data);
    }

    /**
     * Store a newly created product resource in storage.
     *
     * @return JsonResponse
     */
    public function store(ProductRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        // log_message($requests);
        if (! has_any_permission([Permission::EDIT_PRODUCT_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        // log_message("Product Inbput",$requests);
        $input = ProductInput::fromRequest($requests);
        // log_message("Product Inbput",$input);
        $data = $this->productService->store($input);

        //
        return $this->productInterface->store($requests, $data);
    }

    /**
     * Display the specified product resource.
     *
     * @return JsonResponse
     */
    public function show(ProductRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = ProductInput::fromRequest($requests);
        $this->applyProductMasterCatalogMode($input);
        $this->applyUserSupplierRestrictions($input);
        $data = $this->productService->show($input, $tenant_name, $id);

        //
        return $this->productInterface->show($requests, $id, $data);
    }

    /**
     * Update the specified product resource in storage.
     *
     * @return JsonResponse
     */
    public function update(ProductRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_PRODUCT_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = ProductInput::fromRequest($requests);
        $this->applyUserSupplierRestrictions($input);
        $data = $this->productService->update($input, $tenant_name, $id);

        //
        return $this->productInterface->update($requests, $tenant_name, $data);
    }

    /**
     * Remove the specified product resource from storage.
     *
     * @return JsonResponse
     */
    public function destroy(ProductRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_PRODUCT_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = ProductInput::fromRequest($requests);
        $this->applyUserSupplierRestrictions($input);
        $data = $this->productService->destroy($input, $tenant_name, $id);

        //
        return $this->productInterface->destroy($requests, $id, $data);
    }

    /**
     * Get list of product statuses.
     *
     * @return JsonResponse
     */
    public function status_index(ProductRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $input = ProductInput::fromRequest($requests);
        $data = $this->productService->status_index($input);

        //
        return $this->productInterface->status_index($requests, $data);
    }

    /**
     * Store a new product status.
     *
     * @return JsonResponse
     */
    public function status_store(ProductRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_PRODUCT_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = ProductInput::fromRequest($requests);
        $data = $this->productService->status_store($input);

        //
        return $this->productInterface->status_store($requests, $data);
    }

    /**
     * Display the specified product resource.
     *
     * @return JsonResponse
     */
    public function status_show(ProductRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = ProductInput::fromRequest($requests);
        $data = $this->productService->status_show($input, $tenant_name, $id);

        //
        return $this->productInterface->status_show($requests, $id, $data);
    }

    /**
     * Update the specified product status.
     *
     * @return JsonResponse
     */
    public function status_update(ProductRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_PRODUCT_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = ProductInput::fromRequest($requests);
        $data = $this->productService->status_update($input, $tenant_name, $id);

        //
        return $this->productInterface->status_update($requests, $id, $data);
    }

    /**
     * Remove the specified product status.
     *
     * @return JsonResponse
     */
    public function status_destroy(ProductRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_PRODUCT_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = ProductInput::fromRequest($requests);
        $data = $this->productService->status_destroy($input, $tenant_name, $id);

        //
        return $this->productInterface->status_destroy($requests, $id, $data);
    }

    /**
     * Import product data from uploaded file with chunked processing (step-based).
     *
     * @return JsonResponse
     */
    public function import_product(ProductRequest $requests, string $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $file = $requests->file('import');

        // Better logging (only read error message when error != 0)
        $err = $file?->getError();
        $errMsg = $err ? $file?->getErrorMessage() : null;

        log_message('import upload debug', [
            'has_import' => $requests->hasFile('import'),
            'all_files_keys' => array_keys($requests->allFiles()),
            'import_error' => $err, // 0 = OK
            'import_error_msg' => $errMsg, // only meaningful when err != 0
            'is_valid' => $file?->isValid(), // <-- check BEFORE moving
            'tmp_path' => $file?->getRealPath(),
            'client_name' => $file?->getClientOriginalName(),
            'php_limits' => [
                'upload_max_filesize' => ini_get('upload_max_filesize'),
                'post_max_size' => ini_get('post_max_size'),
            ],
            'content_type' => request()->header('Content-Type'),
            'content_length' => request()->header('Content-Length'),
        ]);
        if (! has_any_permission([Permission::EDIT_PRODUCT_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $upload_key = $requests->upload_key ?? Str::uuid()->toString();
        $step = intval($requests->input('step', 1));
        $chunkSize = 100; // Number of rows to process per chunk

        // On step 1: Handle file upload, unzip, parse, cache parsed rows
        if ($step === 1) {
            $file = $requests->file('import');
            if (! $file) {
                return $this->error_send(404, new Exception('ファイルが見つかりません。'));
            }

            // Upload
            $uploaded_json = $this->upload($file, 'imports/products', disk: DISK::BACKEND->value, bypassSqlite: true);
            if (! $uploaded_json || ! isset($uploaded_json['success']) || ! $uploaded_json['success']) {
                $errorMsg = $uploaded_json['error'] ?? 'ファイルのアップロードに失敗しました';

                return $this->error_send(500, new Exception($errorMsg));
            }

            $ext = strtolower($uploaded_json['extension'] ?? '');

            if ($ext === 'zip') {
                $unzipResult = $this->unzipFile($uploaded_json);

                if (
                    ! is_array($unzipResult) ||
                    ! isset($unzipResult['path']) ||
                    ! is_string($unzipResult['path']) ||
                    empty($unzipResult['path'])
                ) {
                    return $this->error_send(500, new Exception('ZIPファイルの解凍に失敗しました'));
                }

                $path = $unzipResult['path'];
                $storage_paths = $this->convertToStoragePath($path);
                $fileList = $this->get_file_list($path);
            } elseif (in_array($ext, ['csv', 'xlsx', 'xlsm'], true)) {
                $path = Storage::disk($uploaded_json['disk'])->path($uploaded_json['path']);
                $storage_paths = $this->convertToStoragePath(dirname($path));
                $fileList = [$path];
            } else {
                return $this->error_send(400, new Exception('無効なファイル形式です。ZIP, CSV, XLSXのいずれかをアップロードしてください。'));
            }

            $allParsedRows = [];
            $pattern_name = $this->getPatternName();

            $user = current_user();
            $isRestricted = false;
            $permittedSupplierIds = [];

            if (! has_any_permission([Permission::ADMIN])) {
                $permissions = $user->getAllPermissions();
                $supplierKeys = $permissions
                    ->pluck('name')
                    ->filter(fn ($name) => str_starts_with($name, (string) Supplier::$prefix))
                    ->unique()
                    ->values();

                if ($supplierKeys->isNotEmpty()) {
                    $isRestricted = true;
                    $suppliers = $this->supplierService->getBySupplierKeys(
                        SupplierInput::fromArray(['supplier_keys' => $supplierKeys->all()]),
                    );
                    $permittedSupplierIds = $suppliers->pluck('supplier_id')->toArray();
                } elseif ($user->supplier_supplier_id) {
                    $isRestricted = true;
                    $permittedSupplierIds = [(int) $user->supplier_supplier_id];
                }
            }
            $pattern = $this->getExcelMapping(Product::class, $pattern_name);
            $baseCustomMessages = $this->validationCustomMessage();
            $errors = [];

            foreach ($fileList as $file) {
                $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                if (! in_array($ext, ['csv', 'xlsx', 'xlsm'])) {
                    continue;
                }
                $seenProductCds = [];
                // Define callback to parse and validate each row
                $rowCallback = function ($headerRowData, $rowData, $rowIndex, $rules) use (
                    &$allParsedRows,
                    &$errors,
                    $pattern,
                    $baseCustomMessages,
                    &$seenProductCds,
                    $isRestricted,
                    $permittedSupplierIds,
                ) {
                    // Validation with custom messages
                    $customMessages = $baseCustomMessages;

                    $validatorRules = $rules;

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

                            // Check for json_exists and modify validatorRules
                            if (str_contains($validationRules, 'json_exists:')) {
                                $rulesArray = is_array($validationRules)
                                    ? $validationRules
                                    : explode('|', (string) $validationRules);

                                $newRules = [];
                                foreach ($rulesArray as $rule) {
                                    if (is_string($rule) && str_starts_with($rule, 'json_exists:')) {
                                        $params = substr($rule, strlen('json_exists:'));
                                        [$arrayKey, $fieldKey] = explode(',', $params) + [null, null];

                                        $jsonPath = $pattern['col'][$colIndex]['json_path'] ?? null;
                                        $disk = $pattern['col'][$colIndex]['disk'] ?? null;

                                        if ($jsonPath && $arrayKey && $fieldKey) {
                                            $newRules[] = function ($attribute, $value, $fail) use ($disk, $jsonPath, $arrayKey, $fieldKey, $headerName) {
                                                if (empty($value)) {
                                                    return;
                                                }

                                                try {
                                                    $json = null;
                                                    // Try loading from TenantContext
                                                    if (str_ends_with($jsonPath, 'rental_settings')) {
                                                        $json = TenantContext::get(TenantContextKey::RENTAL_SETTINGS->value);
                                                    }

                                                    // Fallback to Storage
                                                    if (! $json && $disk) {
                                                        $path = $jsonPath;
                                                        if (Storage::disk($disk)->exists($path)) {
                                                            $json = json_decode(Storage::disk($disk)->get($path), true);
                                                        }
                                                    }

                                                    if ($json) {
                                                        $list = $json[$arrayKey] ?? [];
                                                        $validValues = array_column($list, $fieldKey);

                                                        if (! in_array($value, $validValues)) {
                                                            $fail("{$headerName} contains invalid value: {$value}.");
                                                        }
                                                    }
                                                } catch (Exception $e) {
                                                    log_message($e);
                                                    // Ignore errors to avoid blocking import on config issues
                                                }
                                            };
                                        }
                                    } else {
                                        $newRules[] = $rule;
                                    }
                                }
                                $validatorRules[$fieldName] = $newRules;
                            }

                            foreach (explode('|', $validationRules) as $rule) {
                                // $validationRules は 'required|string|row_distinct:store_group' みたいな文字列
                                // または ['required','string','row_distinct:store_group'] の配列どちらも想定
                                $rulesArray = is_array($validationRules)
                                  ? $validationRules
                                  : array_map('trim', explode('|', (string) $validationRules));

                                foreach ($rulesArray as $rule) {
                                    // ルール名を取り出す（パラメータは無視）
                                    if (is_string($rule)) {
                                        $pos = strpos($rule, ':');
                                        $ruleName = $pos === false ? $rule : substr($rule, 0, $pos);
                                    } elseif ($rule instanceof Rule) {
                                        $ruleName = class_basename($rule);
                                    } elseif ($rule instanceof \Closure) {
                                        continue;
                                    }

                                    //  row_distinct だけは jp_name を使って上書き
                                    if ($ruleName === 'row_distinct') {
                                        $jp = $pattern['col'][$colIndex]['jp_name'] ?? ($headerRowData[$colIndex] ?? $fieldName);
                                        $customMessages["{$fieldName}.row_distinct"] = "{$jp} は同一行内で重複できません。";

                                        continue;
                                    }

                                    // Skip json_exists for generic messages as handled by closure
                                    if ($ruleName === 'json_exists') {
                                        continue;
                                    }

                                    // 既存の汎用メッセージ（未設定時のみ）
                                    if (! isset($customMessages["{$fieldName}.{$ruleName}"])) {
                                        $key = "validation.{$ruleName}";
                                        $headerName = $headerRowData[$colIndex] ?? $fieldName;
                                        if (Lang::has($key)) {
                                            // :attribute は上の attributes.<field> により $headerName に置換される
                                            $customMessages["{$fieldName}.{$ruleName}"] = trans($key, ['attribute' => $headerName]);
                                        } else {
                                            // フォールバック（万一カスタムルール等で言語キーが無い場合）
                                            $customMessages[
                                              "{$fieldName}.{$ruleName}"
                                            ] = "{$headerName} フィールドの値は、{$ruleName} バリデーションに対して無効です。";
                                        }
                                    }
                                }
                            }
                        }
                    }

                    // Normalize the product_cd (trim spaces, lowercase for safety)
                    $productCd = trim(strtolower($rowData['product_cd'] ?? ''));

                    if ($productCd !== '') {
                        if (isset($seenProductCds[$productCd])) {
                            // Already seen this code in the same file
                            $errors[$rowIndex] = [
                                'product_cd' => [
                                    "商品コード「{$rowData['product_cd']}」は重複しています（最初に出現したのは {$seenProductCds[$productCd]} 行目です）。",
                                ],
                            ];

                            return; // skip further validation for this row
                        }
                        // Mark this product code as seen with current row number
                        $seenProductCds[$productCd] = $rowIndex;
                    }

                    $validator = Validator::make($rowData, $validatorRules, $customMessages);
                    if ($validator->fails()) {
                        $errors[$rowIndex] = $validator->errors()->first();

                        return;
                    }
                    $hasOffset = ! empty($rowData['billing_rule_month_offset']);
                    $hasDay = ! empty($rowData['billing_rule_day']);

                    if ($hasOffset xor $hasDay) {
                        $errors[$rowIndex] = [
                            'billing_rule' => ['Billing month and billing day must be provided together.'],
                        ];

                        return;
                    }

                    // --- build billing_rule from import columns ---
                    $monthOffsetRaw = $rowData['billing_rule_month_offset'] ?? null;
                    $dayRaw = $rowData['billing_rule_day'] ?? null;

                    // normalize
                    $monthOffset = $monthOffsetRaw === '' || $monthOffsetRaw === null ? null : (int) $monthOffsetRaw;

                    $day = $dayRaw === '' || $dayRaw === null ? null : (int) $dayRaw;

                    // only set when at least one value exists
                    if ($monthOffset !== null || $day !== null) {
                        $rowData['billing_rule'] = [
                            'month_offset' => $monthOffset ?? 0, // default if required
                            'day' => $day ?? 99, // default (99 = end of month)
                        ];
                    }

                    // If valid, convert to ProductInput instance and add to allParsedRows
                    $input = new ProductInput;
                    foreach ($rowData as $key => $val) {

                        if ($key == 'supplier' && ! empty($val)) {
                            $supplier = Supplier::where('supplier_name', $val)->active()->first();
                            if ($isRestricted) {
                                if (! $supplier || ! in_array($supplier->supplier_id, $permittedSupplierIds)) {
                                    $errors[$rowIndex] = [
                                        'supplier' => ["サプライヤー『{$val}』 はこのユーザーには許可されていません。"],
                                    ];

                                    return;
                                }
                                $input->supplier_supplier_id = $supplier->supplier_id;
                            } else {
                                if ($supplier) {
                                    $input->supplier_supplier_id = $supplier->supplier_id;
                                }
                            }
                        }
                        if (preg_match('/^image\[\d+\]$/', $key) && ! empty($val)) {
                            $val = $this->normalize_image_name($val);
                        }

                        if ($key == 'dl_file' && ! empty($val)) {
                            $val = $this->normalize_image_name($val);
                        }
                        if (preg_match('/^items\[\d+\]$/', $key) && ! empty($val)) {
                            $val = $this->normalize_image_name($val);
                        }

                        if ($val === '') {
                            $intKeys = [
                                'chirashi_id', 'supplier_supplier_id', 'inventory_id', 'shipping_days', 'lots',
                                'product_status_id', 'del_flag', 'inventory', 'safety_inventory', 'display_order_no',
                                'import_size', 'product_id', 'billing_closing_day',
                            ];
                            $val = in_array($key, $intKeys, true) ? 0 : null;
                        }

                        $input->{$key} = $val;
                    }

                    $allParsedRows[] = $input;
                };
                // Parse all rows (streaming)
                $this->parseExcelWithStreamingWithPattern($file, $pattern, $rowCallback);
                if (count($errors) > 0) {
                    // Return validation errors immediately, do NOT cache or continue
                    return $this->error_send(
                        Response::HTTP_UNPROCESSABLE_ENTITY,
                        new Exception('バリデーションエラーが発生しました。'),
                        $errors,
                        count($errors),
                    );
                }

                // Only process one valid file, break after first
                break;
            }

            if (empty($allParsedRows)) {
                return $this->error_send(404, new Exception('インポート可能なデータが見つかりませんでした。'));
            }

            // Cache parsed rows for subsequent chunk processing (serialize for cache)
            Cache::put($upload_key, serialize($allParsedRows), now()->addHours(2));
            Cache::put($upload_key.'_path', $storage_paths['full_storage_path'], now()->addHours(2));
            // Cache update_images flag
            $updateImages = $requests->update_images ?? true;
            Cache::put($upload_key.'_update_images', $updateImages, now()->addHours(2));

            // Return initial response with total rows and next step info
            return $this->send_api(Response::HTTP_ACCEPTED, [
                'upload_key' => $upload_key,
                'total_rows' => count($allParsedRows),
                'processed_rows' => 0,
                'done' => false,
                'next_step' => 2,
            ]);
        }

        // For steps >= 2: Process chunks of cached parsed rows
        $serializedRows = Cache::get($upload_key);
        if (! $serializedRows) {
            return $this->error_send(404, new Exception('インポートデータが見つかりません。再度アップロードしてください。'));
        }
        $allParsedRows = unserialize($serializedRows);

        $totalRows = count($allParsedRows);
        $chunkStart = ($step - 2) * $chunkSize;
        $rowsChunk = array_slice($allParsedRows, $chunkStart, $chunkSize);

        if (empty($rowsChunk)) {
            // No more data to process
            // Clear cache
            Cache::forget($upload_key);
            Cache::forget($upload_key.'_path');
            Cache::forget($upload_key.'_update_images');

            return $this->send_api(Response::HTTP_OK, [
                'upload_key' => $upload_key,
                'total_rows' => $totalRows,
                'processed_rows' => $totalRows,
                'done' => true,
            ]);
        }

        // Retrieve cached unzip path for file processing (images etc)
        $unzipped_path = Cache::get($upload_key.'_path') ?? '';
        $updateImages = Cache::get($upload_key.'_update_images', true);

        // Process this chunk synchronously
        try {
            $processedCount = $this->productService->importProduct($rowsChunk, $unzipped_path, $tenant_name, $updateImages);
        } catch (Exception $ex) {
            // On error, clear cache and return error
            Cache::forget($upload_key);
            Cache::forget($upload_key.'_path');
            Cache::forget($upload_key.'_update_images');

            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $ex);
        }

        $processedRows = $chunkStart + count($rowsChunk);
        $done = $processedRows >= $totalRows;

        if ($done) {
            // Clear cache on completion
            Cache::forget($upload_key);
            Cache::forget($upload_key.'_path');
            Cache::forget($upload_key.'_update_images');
        }

        return $this->send_api(Response::HTTP_OK, [
            'upload_key' => $upload_key,
            'total_rows' => $totalRows,
            'processed_rows' => $processedRows,
            'done' => $done,
            'next_step' => $done ? null : $step + 1,
        ]);
    }

    /**
     * Change the order of a product image.
     *
     * @return JsonResponse
     */
    public function changeImageOrder(ProductRequest $requests, string $tenant_name, string $product_image_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_PRODUCT_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = ProductInput::fromRequest($requests);
        $data = $this->productService->changeImageOrder($input, $tenant_name, $product_image_id);

        //
        return $this->productInterface->changeImageOrder($requests, $data);
    }

    /**
     * Import categories from a CSV file.
     *
     * Validates and parses the uploaded CSV, then performs bulk insertion.
     *
     * @return JsonResponse|\Illuminate\Http\Response
     */
    public function import_product_status(ProductRequest $requests, string $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_PRODUCT_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $path = [];
        // Single file upload
        if (! is_array($requests->file('import'))) {
            $file = $requests->file('import');
            $uploaded_json = $this->upload($file, 'imports/products/status', disk: DISK::BACKEND->value, bypassSqlite: true);
            if (
                is_array($uploaded_json) &&
                isset($uploaded_json['path']) &&
                is_string($uploaded_json['path']) &&
                ! empty($uploaded_json['path'])
            ) {
                $path[] = $uploaded_json['path'];
            }
        }
        $catData = [];
        foreach ($path as $csv_file) {
            $csv = $this->parseCsv($csv_file, ProductStatus::class);
            $rules = $this->getCsvRules(ProductStatus::class);
            $errors = [];
            $rowNumber = 2; // Assuming header is row 1
            if ($csv) {
                $rules = $this->getCsvRules(ProductStatus::class);
                foreach ($csv as $record) {
                    $validator = validator($record, $rules);

                    if ($validator->fails()) {
                        $errors[$rowNumber] = $validator->errors()->toArray();
                    } else {
                        $catData[] = ProductInput::fromArray($record);
                    }
                    $rowNumber++;
                }
            } else {
                return $this->error_send(422, new Exception('CSVファイルの解析に失敗しました。'));
            }
            if (! empty($errors)) {
                return $this->error_send(422, $errors);
            }
        }
        $imported = $this->productService->bulk_import_status($catData);

        return $this->productInterface->import_product_status($requests, $imported);
    }

    /**
     * Export filtered user data as a CSV file.
     *
     * This method fetches all matching users,
     * and streams a CSV response including related data such as roles, permissions, stores, and supplier.
     *
     * CSV format:
     * - Columns: ID, Login ID, Name, Email, Roles, Permissions, Stores, Supplier, Note, Created At, Updated At
     * - Rows: All filtered users (no pagination)
     *
     * This endpoint is designed to be used by frontend apps (e.g., Alpine.js) via Axios/fetch
     * with responseType: 'blob' for automatic download.
     *
     * @return StreamedResponse|JsonResponse
     *
     * @throws \Throwable If the export fails
     */
    public function exportCsvStatus(ProductRequest $requests)
    {
        set_time_limit(180);
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::VIEW_PRODUCT_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $inputs = ProductInput::fromRequest($requests);
        //  $this->applyUserSupplierRestrictions($inputs);

        return $this->productService->exportCsvStatus($inputs);
    }

    /**
     * Export filtered user data as a Excel file.
     *
     * This method fetches all matching users,
     * and streams a CSV response including related data such as roles, permissions, stores, and supplier.
     *
     * Excel format:
     * - Columns: ID, Login ID, Name, Email, Roles, Permissions, Stores, Supplier, Note, Created At, Updated At
     * - Rows: All filtered users (no pagination)
     *
     * This endpoint is designed to be used by frontend apps (e.g., Alpine.js) via Axios/fetch
     * with responseType: 'blob' for automatic download.
     *
     * @return StreamedResponse|JsonResponse
     *
     * @throws \Throwable If the export fails
     */
    public function exportExcel(ProductRequest $requests)
    {
        set_time_limit(180);
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::DL_STANDARD_ORDER_DATA])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = ProductInput::fromRequest($requests);
        $this->applyUserSupplierRestrictions($input);

        // Merge supplier_keys back to request so the service (which recreates ProductInput from request->all()) sees it.
        if (! empty($input->supplier_keys)) {
            $requests->merge(['supplier_keys' => $input->supplier_keys]);
        }

        $data = $this->productService->export_product($requests);

        // Log::error($data);
        // log_message($data);
        return $data;
    }

    public function exportExcelByIds(ProductRequest $requests, string $tenant_name)
    {
        set_time_limit(180);
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::DL_STANDARD_ORDER_DATA])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $product_cds = $requests->product_cds;
        $inputs = ProductInput::fromRequest($requests);
        $this->applyUserSupplierRestrictions($inputs);
        $excel_file = $this->productService->saveExcelByCds($inputs, $tenant_name, $product_cds);
        $disks = [];
        $make_zip_paths = [];
        if (isset($excel_file['excel'])) {
            $make_zip_paths[] = $excel_file['excel'];
            $disks[] = DISK::PRIVATE->value;
        }
        if (isset($excel_file['products'])) {
            foreach ($excel_file['products'] as $products) {
                if (isset($products->images) && count($products->images) > 0) {
                    foreach ($products->images as $images) {
                        $disks[] = DISK::BACKEND->value;
                        if (isset($images->image->main_img) && ! empty($images->image->main_img)) {
                            $make_zip_paths[] = $images->image->main_img;
                        } else {
                            $make_zip_paths[] = $images->image->dl_file;
                        }
                    }
                }
            }
        }
        if (empty($make_zip_paths)) {
            return $this->error_send(Response::HTTP_NOT_FOUND, new Exception('エクスポート対象のファイルが生成されませんでした。'));
        }

        $zip = $this->createZip($make_zip_paths, $disks, 'product_export'.date('Ymd_His').'.zip');

        if ($zip === false) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, new Exception('ZIPファイルの作成に失敗しました。'));
        }

        $fullSavePath = Storage::disk(DISK::PRIVATE->value)->path($zip);
        // ダウンロードレスポンス返却
        $saveFilename = 'product_export_'.date('Ymd_His').'.zip';
        // $fullSavePath = 'zips/archive.zip';
        // $fullSavePath = Storage::disk(DISK::PRIVATE->value)->path($fullSavePath);
        $filesize = filesize($fullSavePath); // get size in bytes
        $response = faRes::download($fullSavePath, $saveFilename, [
            'Content-Type' => 'application/zip',
            'Content-Disposition' => 'attachment; filename="'.$saveFilename.'"',
            'Content-Length' => $filesize,
            'X-Content-Length' => $filesize,
        ]);

        return $response;
    }

    public function productStatusChange(
        ProductRequest $requests,
        string $tenant_name,
        int $product_id,
        int $product_status_id,
    ) {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $permissions = array_merge(Permission::defaultViewPermissions(), [Permission::FORCE_STATUS_CHANGE]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $inputs = ProductInput::fromRequest($requests);
        $data = $this->productService->productStatusChange($inputs);

        return $this->productInterface->productStatusChange($requests, $data);
    }

    /**
     * Display a listing of the product resources.
     *
     * @return JsonResponse
     */
    public function product_import_template(ProductRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $data['patterns'] = Product::$common_pattern;
        $tenantSettingPath = current_tenant().'/settings/product';
        $productData = $this->getJson('product_import.json', $tenantSettingPath, DISK::SETTING->value);
        $productExportData = $this->getJson('product_export.json', $tenantSettingPath, DISK::SETTING->value);
        $data['import_pattern_id'] = $productData['pattern_name'] ?? 'common_1';
        $data['export_pattern_id'] = $productExportData['pattern_name'] ?? 'common_1';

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

        return $this->productInterface->index($requests, $data);
    }

    /**
     * Display a listing of the product resources.
     *
     * @return JsonResponse
     */
    public function set_product_import_template(ProductRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $import_pattern_id = $requests->import_pattern_id;
        $export_pattern_id = $requests->export_pattern_id;
        $tenantSettingPath = current_tenant().'/settings/product';

        $productData = $this->getJson('product_import.json', $tenantSettingPath, DISK::SETTING->value);
        $productData['pattern_name'] = $import_pattern_id;
        $this->saveJson('product_import.json', $productData, $tenantSettingPath, DISK::SETTING->value);

        $productExportData = $this->getJson('product_export.json', $tenantSettingPath, DISK::SETTING->value);
        $productExportData['pattern_name'] = $export_pattern_id;
        $this->saveJson('product_export.json', $productExportData, $tenantSettingPath, DISK::SETTING->value);

        $productData = $this->getJson('product_import.json', $tenantSettingPath, DISK::SETTING->value);

        return $this->productInterface->index($requests, $productData);
    }

    /**
     * Display a listing of the product resources for export pattern.
     *
     * @return JsonResponse
     */
    public function product_export_template(ProductRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $data['patterns'] = Product::$common_pattern;
        $tenantSettingPath = current_tenant().'/settings/product';
        $productData = $this->getJson('product_export.json', $tenantSettingPath, DISK::SETTING->value);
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

            if (! class_exists($fqcn) || ! is_subclass_of($fqcn, BaseModel::class)) {
                continue;
            }

            try {
                $model = new $fqcn;
            } catch (\Throwable $e) {
                continue;
            }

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

        return $this->productInterface->index($requests, $data);
    }

    /**
     * Set product export template.
     *
     * @return JsonResponse
     */
    public function set_product_export_template(ProductRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $pattern_name = $requests->pattern_name;
        $tenantSettingPath = current_tenant().'/settings/product';
        $productData = $this->getJson('product_export.json', $tenantSettingPath, DISK::SETTING->value);
        $productData['pattern_name'] = $pattern_name;
        $this->saveJson('product_export.json', $productData, $tenantSettingPath, DISK::SETTING->value);
        $productData = $this->getJson('product_export.json', $tenantSettingPath, DISK::SETTING->value);

        return $this->productInterface->index($requests, $productData);
    }

    public function import_new_pattern(ProductRequest $req)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $validated = $req->validated();

        // ---------- header_rows decode ----------
        $rawHeaderRows = json_decode($validated['header_rows'], true);
        $headerRows = [];

        if (is_string($rawHeaderRows)) {
            // case: "2,3"
            $parts = array_map('trim', explode(',', $rawHeaderRows));
            foreach ($parts as $part) {
                if ($part === '') {
                    continue;
                }
                if (ctype_digit($part)) {
                    $headerRows[] = (int) $part;
                }
            }
        } elseif (is_array($rawHeaderRows)) {
            // case: [2,3] or ["2","3"]
            foreach ($rawHeaderRows as $row) {
                if (is_int($row) || ctype_digit((string) $row)) {
                    $headerRows[] = (int) $row;
                }
            }
        }

        // fallback: no valid header rows → use start_row - 1
        if (empty($headerRows)) {
            $headerRows = [(int) $validated['start_row'] - 1];
        }

        $headerRows = array_values(array_unique($headerRows));
        sort($headerRows);

        // ---------- cols decode ----------
        $cols = json_decode($validated['cols'], true);

        // ---------- サンプルファイル必須 ----------
        if (! $req->hasFile('sample_file')) {
            return $this->error_send(
                Response::HTTP_UNPROCESSABLE_ENTITY,
                new Exception('インポートパターンが登録されていません。'),
            );
        }

        // ---------- アップロード ----------
        $sampleFileName = $req->file('sample_file')->getClientOriginalName();
        $uploadedInfo = $this->upload($req->file('sample_file'), 'imports/products', $sampleFileName, disk: DISK::SETTING->value, bypassSqlite: true);
        $sampleFilePath = $uploadedInfo['path'] ?? null;

        // ---------- パターン構築 ----------
        $pattern = [
            'pattern_id' => $validated['pattern_id'],
            'name' => $validated['name'],
            'sheet' => $validated['sheet'],
            'sample_file' => $sampleFilePath,
            'sample_file_name' => $sampleFileName,
            'start_row' => $validated['start_row'],
            'max_colnumber' => $validated['max_colnumber'],
            'header_rows' => $headerRows,
            'col' => [],
        ];

        foreach ($cols as $index => $col) {
            $entry = [
                'name' => $col['name'],
                'validation' => $col['validation'],
                'jp_name' => $col['jp_name'],
            ];

            if (! empty($col['extra_sheet_from_modal'])) {
                $entry['extra_sheet_from_modal'] = [
                    'class' => $col['extra_sheet_from_modal']['class'],
                    'title' => $col['extra_sheet_from_modal']['title'],
                    'header_row' => $col['extra_sheet_from_modal']['header_row'],
                    'show_db_hints' => $col['extra_sheet_from_modal']['show_db_hints'],
                ];
            }

            $pattern['col'][$index] = $entry;
        }

        // =========================================================
        // ここでサンプルExcelのヘッダーをチェックする (Option B)
        // =========================================================
        $headerErrors = [];
        $headerChecked = false;

        // 期待ヘッダー（jp_name 優先。無ければ name）
        $expectedHeaders = [];
        foreach ($pattern['col'] as $colIndex => $colDef) {
            $expectedHeaders[$colIndex] = trim((string) ($colDef['jp_name'] ?? ($colDef['name'] ?? '')));
        }

        // 基本の正規化（スペースつぶし等）
        $normalize = static function (?string $value): string {
            $value = $value ?? '';
            $value = preg_replace('/\s+/u', ' ', $value);

            return trim($value);
        };

        try {
            $this->parseExcelHeaderWithPattern(
                $sampleFilePath,
                $pattern,
                function (array $headerRowData) use (&$headerChecked, &$headerErrors, $expectedHeaders, $normalize) {
                    // 最初の1回だけチェックすればOK
                    if ($headerChecked) {
                        return;
                    }
                    $headerChecked = true;

                    // DEBUG ログ (必要なら残す / コメントアウト)
                    // log_message('DATA', [
                    //     'headerRowData'    => $headerRowData,
                    //     'expectedHeaders'  => $expectedHeaders,
                    //     'normalizedActual' => array_map($normalize, $headerRowData),
                    //     'normalizedExpect' => array_map($normalize, $expectedHeaders),
                    // ]);

                    foreach ($expectedHeaders as $idx => $expectedLabel) {
                        $actualLabel = $headerRowData[$idx] ?? '';

                        $normalizedExpected = $normalize($expectedLabel);
                        $normalizedActual = $normalize($actualLabel);

                        // 期待値が空ならスキップ（任意列など）
                        if ($normalizedExpected === '') {
                            continue;
                        }

                        // 1) まずは完全一致チェック
                        if ($normalizedExpected === $normalizedActual) {
                            continue;
                        }

                        // 2) Option B: 実際のヘッダーから「最後のトークン」だけ取り出して比較
                        //    例: "在庫 サイズ" → "サイズ"
                        $lastToken = $normalizedActual;
                        if (preg_match('/^(.+)\s+([^\s]+)$/u', $normalizedActual, $m)) {
                            $lastToken = $m[2]; // 最後の単語
                        }

                        if ($lastToken === $normalizedExpected) {
                            // 例: 実際: "在庫 サイズ", 期待: "サイズ"
                            continue;
                        }

                        // 3) さらに、最後のトークンから末尾の数字を落として比較
                        //    例: "カテゴリー1" → "カテゴリー" として 期待 "カテゴリー" と比較
                        $lastTokenBase = preg_replace('/\d+$/u', '', $lastToken);
                        $lastTokenBase = trim($lastTokenBase);

                        if ($lastTokenBase !== '' && $lastTokenBase === $normalizedExpected) {
                            // 例: 実際: "カテゴリー カテゴリー1" → "カテゴリー1" → "カテゴリー"
                            //     期待: "カテゴリー"
                            continue;
                        }

                        // ここまで来たら不一致
                        $headerErrors[] = [
                            'col_index' => $idx + 1, // 1-based
                            'expected_label' => $expectedLabel,
                            'actual_label' => $actualLabel,
                        ];
                    }
                },
                DISK::SETTING->value,
            );
        } catch (\Throwable $e) {
            // 読み込み時の想定外エラー
            if ($sampleFilePath) {
                Storage::disk(DISK::SETTING->value)->delete($sampleFilePath);
            }

            return $this->error_send(
                Response::HTTP_INTERNAL_SERVER_ERROR,
                new Exception('サンプルファイルの読み込み中にエラーが発生しました。'.$e->getMessage()),
            );
        }

        if (! empty($headerErrors)) {
            // 必要ならアップロードを削除
            if ($sampleFilePath) {
                Storage::disk(DISK::SETTING->value)->delete($sampleFilePath);
            }

            return $this->error_send(Response::HTTP_UNPROCESSABLE_ENTITY, [
                'message' => 'サンプルファイルのヘッダー行がインポートパターンと一致しません。',
                'errors' => $headerErrors,
            ]);
        }

        // =========================================================
        // ヘッダーOKなら JSON 保存
        // =========================================================
        $tenantSettingPath = current_tenant().'/settings/product';
        $patternData = $this->getJson('product_import_patterns.json', $tenantSettingPath, DISK::SETTING->value);

        $patternData[$pattern['pattern_id']] = $pattern;

        $this->saveJson('product_import_patterns.json', $patternData, $tenantSettingPath, DISK::SETTING->value);

        return $this->send_api(Response::HTTP_OK, [
            'success' => true,
            'pattern' => $patternData,
        ]);
    }

    public function import_delete_pattern(ProductRequest $req)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        // 1) Permission check
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $patternId = $req->pattern_id;

        // 3) Tenant must be available (safety)
        $tenant = current_tenant();
        if (empty($tenant)) {
            return $this->error_send(Response::HTTP_BAD_REQUEST, new Exception('テナント情報が取得できません。'));
        }

        // 4) Load existing JSON
        $tenantSettingPath = $tenant.'/settings/product';

        $patternData = $this->getJson('product_import_patterns.json', $tenantSettingPath, DISK::SETTING->value);

        // If file or data not found
        if (empty($patternData) || ! is_array($patternData)) {
            return $this->error_send(Response::HTTP_NOT_FOUND, new Exception('インポートパターンが登録されていません。'));
        }

        // 5) Pattern must exist in JSON
        if (! array_key_exists($patternId, $patternData)) {
            return $this->error_send(
                Response::HTTP_NOT_FOUND,
                new Exception('指定されたインポートパターンが見つかりません。'),
            );
        }

        // 6) Optionally delete sample file from "public" disk
        $pattern = $patternData[$patternId];

        if (! empty($pattern['sample_file'])) {
            // sample_file was stored via ->store('product_import', 'public')
            $samplePath = $pattern['sample_file'];
            if (Storage::disk(DISK::SETTING->value)->exists($samplePath)) {
                Storage::disk(DISK::SETTING->value)->delete($samplePath);
            }
        }

        // 7) Remove the pattern from JSON data
        unset($patternData[$patternId]);

        // 8) Save back the JSON (if everything else is fine)
        $this->saveJson('product_import_patterns.json', $patternData, $tenantSettingPath, DISK::SETTING->value);

        // 9) Return success response
        return response()->json([
            'success' => true,
            'deleted_id' => $patternId,
            'patterns' => $patternData, // optional, for UI refresh
        ]);
    }

    public function downloadSampleFile(ProductRequest $req, $tenant_name, $pattern_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        // ★ テナント設定JSONからパターン定義を取得

        // あなたの共通ヘルパーに合わせて呼び出し
        $patternData = Product::$common_pattern;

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

    /**
     * Apply supplier-based viewing restrictions to the ProductInput.
     * Extracts supplier keys from current user's permissions and adds them to the input.
     */
    private function applyUserSupplierRestrictions(ProductInput &$input): void
    {
        if (has_any_permission([Permission::ADMIN, Permission::SUPPLIER])) {
            $input->supplier_ids = []; // Admin has access to all suppliers
            // If the user is an admin, they can access all suppliers
            $input->supplier_keys = [];
        } else {
            $permissions = current_user()->getAllPermissions();

            $supplierKeys = $permissions
                ->pluck('name')
                ->filter(fn ($name) => str_starts_with($name, Supplier::$prefix)) // Only those starting with Supplier::$prefix
                ->unique()
                ->values();
            if ($supplierKeys->isNotEmpty()) {
                $suppliers = $this->supplierService->getBySupplierKeys(
                    SupplierInput::fromArray(['supplier_keys' => $supplierKeys->all()]),
                );
                $supplierIds = $suppliers->pluck('supplier_id')->toArray();
                $input->supplier_ids = $supplierIds;
                $input->supplier_keys = $supplierKeys->toArray();
            }
        }
    }

    /**
     * Product master screens send product_master_context=1 so users with master permissions
     * see the full catalog; ordering screens omit it so delivery-destination scoping applies.
     */
    private function applyProductMasterCatalogMode(ProductInput &$input): void
    {
        $input->skip_delivery_destination_store_group_filter = $input->product_master_context
            && has_any_permission([Permission::VIEW_PRODUCT_MASTER, Permission::EDIT_PRODUCT_MASTER]);
    }
}
