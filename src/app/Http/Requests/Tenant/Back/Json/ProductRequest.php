<?php

namespace App\Http\Requests\Tenant\Back\Json;

use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\Category;
use App\Models\Tenant\Back\Dept;
use App\Models\Tenant\Back\Paper;
use App\Models\Tenant\Back\Product;
use App\Models\Tenant\Back\ProductImage;
use App\Models\Tenant\Back\ProductStatus;
use App\Models\Tenant\Back\StoreGroup;
use App\Models\Tenant\Back\Supplier;
use Exception;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * Class ProductRequest
 * Handles validation for product-related API requests such as
 * create, update, delete, status management, image order, and CSV import.
 */
class ProductRequest extends BaseJsonFormRequest
{
    use UtalityTraits;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        // Get the current route name
        $routeName = $this->route()->getName();

        // Define rules based on the route/action
        switch ($routeName) {
            case 'tenant.api.products.index':
                return $this->getIndexRules();

            case 'tenant.api.products.store':
                return $this->getStoreRules();

            case 'tenant.api.products.update':
                return $this->getUpdateRules();

            case 'tenant.api.products.destroy':
                return $this->getDestroyRules();

            case 'tenant.api.products_status.index':
                return $this->getStatusIndexRules();

            case 'tenant.api.products_status.store':
                return $this->getStatusStoreRules();

            case 'tenant.api.products_status.update':
                return $this->getStatusUpdateRules();

            case 'tenant.api.products_status.destroy':
                return $this->getStatusDestroyRules();

                // case 'tenant.api.products.import':
                //     return $this->getImportRules();

            case 'tenant.api.products.image_order':
                return $this->getImageOrderRules();
            case 'tenant.api.products.import_delete_pattern':
                return $this->getPatternDelete();
            case 'tenant.api.products.import_new_pattern':
                return $this->getPatternImport();
            default:
                return [];
        }
    }

    /**
     * Get validation rules for image order functionality.
     *
     * @return array<string, mixed>
     */
    private function getImageOrderRules()
    {
        return [
            // 'product_image_id' => ['required', 'integer', Rule::exists(ProductImage::class, 'product_image_id')],
            'display_order_no' => ['required', 'integer', 'min:1'],
        ];
    }

    private function getPatternImport()
    {
        return [
            'pattern_id' => 'required|string',
            'name' => 'required|string',
            'sheet' => 'nullable|string',
            'start_row' => 'required|integer',
            'max_colnumber' => 'required|integer',
            'header_rows' => 'required|string', // JSON
            'cols' => 'required|string', // JSON
            'sample_file' => 'required|file|mimes:xlsx,xls,xlsm',
        ];
    }

    private function getPatternDelete()
    {
        return [
            'pattern_id' => 'required|string',
        ];
    }

    /**
     * Get validation rules for import functionality.
     *
     * @return array<string, mixed>
     */
    private function getImportRules()
    {
        return [
            'import' => [
                'required_without:upload_key',
                'file',
                'mimes:zip',
                'max:307200', // 300MB (300 * 1024 = 307200 KB)
            ],
            'upload_key' => [
                'required_without:import',
                'string',
                'max:255',
                function ($attribute, $value, $fail) {
                    if (request()->hasFile('import') && ! empty($value)) {
                        $fail('You cannot provide both an import file and an upload key.');
                    }
                },
            ],
        ];
    }

    /**
     * Get validation rules for product listing.
     *
     * @return array<string, mixed>
     */
    private function getIndexRules()
    {
        return [
            'search' => 'nullable|string|max:255',
            'page' => 'sometimes|integer|min:1',
            // //'per_page' => 'sometimes|integer|min:1',
            'sort_by' => 'nullable|string|in:created_at,updated_at,product_cd,inventory',
            'sort_order' => 'sometimes|string|in:asc,desc',
        ];
    }

    /**
     * Get validation rules for product creation.
     *
     * @return array<string, mixed>
     */
    private function getStoreRules()
    {
        return [
            'product_name' => ['required', 'string', 'max:255'],
            'product_cd' => [
                'required',
                'string',
                'max:255',
                Rule::unique('product', 'product_cd')->where(fn ($q) => $q->where('del_flag', Product::STATUS_ACTIVE)), // 活性のみユニーク
            ],
            'chirashi_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'chirashi_thumbnail.*' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png',
                'max:'. 20 * 1024, // 2MB in kilobytes
                // 'dimensions:min_width=100,min_height=100,max_width=1000,max_height=1000'
            ],
            'category_id' => ['required', 'array', 'min:1'],
            'category_id.*' => ['required', 'integer', Rule::exists(Category::class, 'category_id')],
            'size' => ['nullable', 'string', 'max:255'],
            // 'inventory_id' => ['required', 'integer', Rule::exists(Inventory::class, 'inventory_id')],
            'supplier_supplier_id' => ['required', 'integer', Rule::exists(Supplier::class, 'supplier_id')],
            // min:0 — 「出荷日数」と「レンタルリードタイム」のどちらか必須は withValidator で判定
            'shipping_days' => ['nullable', 'integer', 'min:0'],
            'rental_lead_time' => $this->rentalLeadTimeRules(),
            'lots' => ['required', 'integer', 'min:1'],
            'inventory' => ['nullable', 'integer', 'min:1'],
            'safety_inventory' => ['nullable', 'integer', 'min:0'],
            'material' => ['nullable', 'string', 'max:255'],
            'product_status_id' => ['required', 'integer', Rule::exists(ProductStatus::class, 'product_status_id')],
            'items' => 'sometimes|array|min:1|max:100',
            'items.*' => ['sometimes', 'string', 'max:255'],
            'store_group_id' => ['required', 'array', 'min:1'],
            'store_group_id.*' => ['required', 'integer', Rule::exists(StoreGroup::class, 'store_group_id')],
            'dept_id' => ['required', 'array', 'min:1'],
            'dept_id.*' => ['required', 'integer', Rule::exists(Dept::class, 'dept_id')],
            'product_images' => ['nullable', 'array'],
            'product_images.*' => [
                'sometimes',
                'image',
                'mimes:jpg,jpeg,png',
                'max:'. 20 * 1024, // 2MB in kilobytes
                // 'dimensions:min_width=100,min_height=100,max_width=1000,max_height=1000'
            ],
            'paper_id' => ['sometimes', 'array', 'min:1'],
            'paper_id.*' => ['required_with:paper_id', 'integer', Rule::exists(Paper::class, 'paper_id')],
            'description*' => ['nullable', 'string', 'max:255'],
            'prices_json' => [
                'required', // ← 少なくとも1件登録を必須にする場合
                'string',
                'max:20000', // 任意：過大POST防止
                function (string $attr, $value, \Closure $fail) {
                    $data = json_decode($value, true);

                    if (! is_array($data)) {
                        return $fail('価格・納期の形式が不正です（JSON配列ではありません）。');
                    }
                    if (count($data) < 1) {
                        return $fail('価格・納期は1行以上入力してください。');
                    }

                    // 行ごとの詳細チェック
                    $seenPriceTypeMaxDay = [];
                    foreach ($data as $i => $row) {
                        $rowIndex = $i + 1;
                        $price = $row['price'] ?? null;
                        $maxDay = $row['max_day'] ?? null;
                        $priceType = $row['price_type'] ?? 'tier';

                        if (! is_numeric($price) || $price < 0) {
                            return $fail("{$rowIndex}行目: 価格は0以上の数値で入力してください。");
                        }
                        if (! in_array($priceType, ['flat', 'monthly', 'daily', 'tier', 'sale'], true)) {
                            return $fail("{$rowIndex}行目: 料金種別が不正です。");
                        }
                        if ($priceType === 'sale') {
                            if ($maxDay !== null && $maxDay !== '' && (int) $maxDay !== 0) {
                                return $fail("{$rowIndex}行目: 販売商品のレンタル期間は0のみです。");
                            }
                            $effectiveMaxDay = 0;
                        } else {
                            if (! is_numeric($maxDay) || intval($maxDay) != $maxDay || $maxDay < 0) {
                                return $fail("{$rowIndex}行目: レンタル期間は1以上の整数で入力してください。");
                            }
                            $effectiveMaxDay = (int) $maxDay;
                        }
                        $pairKey = $priceType."\0".$effectiveMaxDay;
                        if (isset($seenPriceTypeMaxDay[$pairKey])) {
                            return $fail("{$rowIndex}行目: 同じ料金種別とレンタル期間の組み合わせは複数行に設定できません。");
                        }
                        $seenPriceTypeMaxDay[$pairKey] = true;
                    }
                },
            ],
            'pricing_rules' => ['nullable', 'json'],
        ];
    }

    /**
     * Get validation rules for updating product data.
     *
     * @return array<string, mixed>
     */
    private function getUpdateRules()
    {
        $id = $this->route('id');

        return [
            // 単項目
            'product_name' => ['sometimes', 'string', 'max:255'],
            'product_cd' => [
                'required',
                'string',
                'max:255',
                Rule::unique('product', 'product_cd')
                    ->ignore($id, 'product_id') // <-- ignore current product
                    ->where(fn ($q) => $q->where('del_flag', Product::STATUS_ACTIVE)), // only active rows
            ],
            'chirashi_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'size' => ['nullable', 'string', 'max:255'],
            'material' => ['sometimes', 'nullable', 'string', 'max:255'],
            'shipping_days' => ['nullable', 'integer', 'min:0'],
            'rental_lead_time' => $this->rentalLeadTimeRules(),
            'lots' => ['sometimes', 'integer', 'min:1'],
            'inventory' => ['sometimes', 'integer', 'min:1'],
            'safety_inventory' => ['sometimes', 'integer', 'min:0'],
            'product_status_id' => ['sometimes', 'integer', Rule::exists(ProductStatus::class, 'product_status_id')],
            'supplier_supplier_id' => ['required', 'integer', Rule::exists(Supplier::class, 'supplier_id')],
            'description' => ['nullable', 'string', 'max:255'], // ← typo 修正（*削除）

            // items（配列）
            'items' => ['sometimes', 'array', 'min:1', 'max:100'],
            'items.*' => ['sometimes', 'string', 'max:255'],

            // カテゴリ（配列）
            'category_id' => ['required', 'array', 'min:1'],
            'category_id.*' => ['sometimes', 'integer', Rule::exists(Category::class, 'category_id')],

            // 店舗グループ（配列）
            'store_group_id' => ['required', 'array', 'min:1'],
            'store_group_id.*' => ['sometimes', 'integer', Rule::exists(StoreGroup::class, 'store_group_id')],

            // 部署（配列）※ フィールド名を dept_id に統一
            'dept_id' => ['required', 'array', 'min:1'],
            'dept_id.*' => ['sometimes', 'integer', Rule::exists(Dept::class, 'dept_id')],

            // 用紙（配列）
            'paper_id' => ['sometimes', 'array', 'min:1'],
            'paper_id.*' => ['required_with:paper_id', 'integer', Rule::exists(Paper::class, 'paper_id')],

            // サムネイル画像（配列）

            'chirashi_thumbnail.*' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png',
                'max:'. 20 * 1024, // 2MB in kilobytes
                // 'dimensions:min_width=100,min_height=100,max_width=1000,max_height=1000'
            ],

            // 商品画像（配列）
            'product_images' => ['nullable', 'array'],
            'product_images.*' => [
                'sometimes',
                'image',
                'mimes:jpg,jpeg,png',
                'max:'. 20 * 1024, // 20MB（KB指定）
                // 'dimensions:min_width=100,min_height=100,max_width=1000,max_height=1000'
            ],
            'prices_json' => [
                'nullable',
                'string',
                'max:20000',
                function (string $attr, $value, \Closure $fail) {
                    if ($value === null || $value === '') {
                        return; // 空ならスルー（未送信＝価格は据え置き）
                    }
                    $data = json_decode($value, true);
                    if (! is_array($data)) {
                        return $fail('価格・納期の形式が不正です（JSON配列ではありません）。');
                    }
                    if (count($data) < 1) {
                        return $fail('価格・納期は1行以上入力してください。');
                    }

                    $seenPriceTypeMaxDay = [];
                    foreach ($data as $i => $row) {
                        $rowIndex = $i + 1;
                        $price = $row['price'] ?? null;
                        $maxDay = $row['max_day'] ?? null;
                        $priceType = $row['price_type'] ?? 'tier';

                        if (! is_numeric($price) || $price < 0) {
                            return $fail("{$rowIndex}行目: 価格は0以上の数値で入力してください。");
                        }
                        if (! in_array($priceType, ['flat', 'monthly', 'daily', 'tier', 'sale'], true)) {
                            return $fail("{$rowIndex}行目: 料金種別が不正です。");
                        }
                        if ($priceType === 'sale') {
                            if ($maxDay !== null && $maxDay !== '' && (int) $maxDay !== 0) {
                                return $fail("{$rowIndex}行目: 販売商品のレンタル期間は0のみです。");
                            }
                            $effectiveMaxDay = 0;
                        } else {
                            if (! is_numeric($maxDay) || intval($maxDay) != $maxDay || $maxDay < 0) {
                                return $fail("{$rowIndex}行目: レンタル期間は1以上の整数で入力してください。");
                            }
                            $effectiveMaxDay = (int) $maxDay;
                        }
                        $pairKey = $priceType."\0".$effectiveMaxDay;
                        if (isset($seenPriceTypeMaxDay[$pairKey])) {
                            return $fail("{$rowIndex}行目: 同じ料金種別とレンタル期間の組み合わせは複数行に設定できません。");
                        }
                        $seenPriceTypeMaxDay[$pairKey] = true;
                    }
                },
            ],
            'pricing_rules' => ['nullable', 'json'],
        ];
    }

    /**
     * Get validation rules for product deletion.
     *
     * @return array<string, mixed>
     */
    private function getDestroyRules()
    {
        return [
            // Add any specific validation rules for delete if needed
        ];
    }

    /**
     * Get validation rules for listing product statuses.
     *
     * @return array<string, mixed>
     */
    private function getStatusIndexRules()
    {
        return [
            'search' => 'nullable|string|max:255',
            'page' => 'sometimes|integer|min:1',
            // //'per_page' => 'sometimes|integer|min:1',
            'sort_by' => 'nullable|string|in:created_at,updated_at',
            'sort_order' => 'sometimes|string|in:asc,desc',
        ];
    }

    /**
     * Get validation rules for creating a product status.
     *
     * @return array<string, mixed>
     */
    private function getStatusStoreRules()
    {
        return [
            'product_status' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * Get validation rules for updating a product status.
     *
     * @return array<string, mixed>
     */
    private function getStatusUpdateRules()
    {
        return [
            'product_status' => ['sometimes', 'string', 'max:255'],
        ];
    }

    /**
     * Get validation rules for deleting a product status.
     *
     * @return array<string, mixed>
     */
    private function getStatusDestroyRules()
    {
        return [
            // Add any specific validation rules for delete if needed
        ];
    }

    /**
     * Handles formatting and throwing of validation errors.
     *
     * @throws HttpResponseException
     */
    protected function failedValidation(Validator $validator)
    {
        $errors = $validator->errors();

        // エラーメッセージを整形
        $formattedErrors = [];
        foreach ($errors->messages() as $field => $messages) {
            $formattedErrors[$field] = [
                'field' => $field,
                'message' => $messages[0], // 最初のエラーメッセージのみ
            ];
        }

        throw new HttpResponseException(
            $this->error_send(
                Response::HTTP_UNPROCESSABLE_ENTITY,
                new Exception('バリデーションエラーが発生しました。'),
                $formattedErrors,
                $errors->count(),
            ),
        );
    }

    /**
     * Handle failed authorization attempt.
     *
     * @throws HttpResponseException
     */
    protected function failedAuthorization()
    {
        throw new HttpResponseException(
            response()->json(
                [
                    'status' => false,
                    'message' => '権限がありません。',
                    'errors' => null,
                ],
                Response::HTTP_FORBIDDEN,
            ), // 403
        );
    }

    /**
     * Set human-friendly field names for validation messages.
     *
     * @return array<string, string>
     */
    public function attributes()
    {
        return [
            'product_name' => '商品名',
            'product_status' => '商品ステータス',
            'chirashi_id' => 'チラシID',
            'chirashi_thumbnail' => 'チラシサムネイル',
            'category_id' => 'カテゴリーID',
            'size' => 'サイズ',
            'supplier_supplier_id' => 'サプライヤー',
            'inventory_id' => '在庫ID',
            'product_cd' => '商品コード',
            'shipping_days' => '出荷日数',
            'rental_lead_time' => 'レンタル商品のリードタイム',
            'lots' => 'ロット数',
            'material' => '素材',
            'product_status_id' => '商品ステータス',
            'del_flag' => '削除フラグ',
            'created_at' => '作成日',
            'updated_at' => '更新日',
            'product_image_id' => '商品画像ID',
            'display_order_no' => '表示順',
            'paper_id' => '用紙',
            'description' => '説明',
            'inventory ' => '在庫数',
            'dept_id' => '部門',
            'inventory' => '在庫数',
            'safety_inventory' => '安全在庫数',
            'product_images' => '商品画像',
            'product_images.*' => '商品画像',
        ];
    }

    /**
     * Define custom messages for validation errors.
     *
     * @return array<string, string>
     */
    public function messages()
    {
        return [
            'product_name.required' => '商品名を入力してください。',
            'product_name.string' => '商品名は文字列でなければなりません。',
            'product_name.max' => '商品名は255文字以内で入力してください。',

            'description.string' => '説明は文字列でなければなりません。',
            'description.max' => '説明は255文字以内で入力してください。',

            'product_status.required' => '商品ステータス名を入力してください。',
            'product_status.string' => '商品ステータス名は文字列でなければなりません。',
            'product_status.max' => '商品ステータス名は255文字以内で入力してください。',

            'product_cd.required' => '商品コードを入力してください。',
            'product_cd.string' => '商品コードは文字列でなければなりません。',
            'product_cd.max' => '商品コードは255文字以内で入力してください。',
            'paper_id.required' => '用紙の選択は必須です。',
            'paper_id.exists' => '選択された用紙は存在しません。',

            'chirashi_id.integer' => 'チラシIDは整数でなければなりません。',
            'chirashi_id.min' => 'チラシIDは1以上でなければなりません。',

            'chirashi_thumbnail.required' => 'チラシのサムネイル画像は必須です。',
            'chirashi_thumbnail.image' => 'アップロードされたファイルは画像である必要があります。',
            'chirashi_thumbnail.mimes' => 'チラシのサムネイルはjpg、jpeg、またはpng形式である必要があります。',
            'chirashi_thumbnail.max' => 'チラシのサムネイルは2MB以下である必要があります。',
            'chirashi_thumbnail.dimensions' => '画像サイズは100x100から1000x1000ピクセルの間である必要があります。',

            'category_id.required' => '商品カテゴリ は必須項目です。',
            'category_id.integer' => '商品カテゴリは整数でなければなりません。',
            'category_id.exists' => '指定された商品カテゴリは存在しません。',

            'store_group_id.required' => '店舗グループ は必須項目です。',
            'store_group_id.integer' => '店舗グループは整数でなければなりません。',
            'store_group_id.exists' => '指定された店舗グループは存在しません。',

            'dept_id.required' => '部門 は必須項目です。',
            'dept_id.integer' => '部門は整数でなければなりません。',
            'dept_id.exists' => '指定された部門は存在しません。',

            'size.required' => 'サイズを入力してください。',
            'size.string' => 'サイズは文字列でなければなりません。',
            'size.max' => 'サイズは255文字以内で入力してください。',

            'inventory_id.required' => '在庫を入力してください。',
            'inventory_id.integer' => '在庫は整数でなければなりません。',
            'inventory_id.exists' => '指定された在庫は存在しません。',

            'inventory.required' => '在庫を入力してください。',

            'safety_inventory_id.required' => '安全在庫IDを入力してください。',
            'safety_inventory_id.integer' => '安全在庫IDは整数でなければなりません。',
            'safety_inventory_id.exists' => '指定された安全在庫IDは存在しません。',

            'safety_inventory.required' => '安全在庫数を入力してください。',

            'supplier_supplier_id.integer' => 'サプライヤーIDは整数でなければなりません。',
            'supplier_supplier_id.exists' => '指定されたサプライヤーIDは存在しません。',

            'shipping_days.integer' => '出荷日数は整数でなければなりません。',
            'shipping_days.min' => '出荷日数は1以上でなければなりません。',

            'lots.required' => 'ロット数を入力してください。',
            'lots.integer' => 'ロット数は整数でなければなりません。',
            'lots.min' => 'ロット数は1以上でなければなりません。',
            'lots.min' => '単価は1以上でなければなりません。',

            'inventory.integer' => '在庫数は整数でなければなりません。',
            'inventory.min' => '在庫数は1以上でなければなりません。',

            'material.required' => '素材を入力してください。',
            'material.string' => '素材は文字列でなければなりません。',
            'material.max' => '素材は255文字以内で入力してください。',

            'product_status_id.integer' => '商品ステータスは整数でなければなりません。',
            'product_status_id.exists' => '指定された商品ステータスは存在しません。',
            'import.required' => 'ZIPファイルをアップロードしてください。',
            'import.file' => 'アップロードされたファイルが無効です。',
            'import.mimes' => 'ファイルのフォーマットエラーです。',
            'import.max' => 'ファイルサイズが大きすぎます。アップロード可能なファイルサイズは、1ファイルあたり300MB以下です。',

            'display_order_no.required' => '商品画像IDを入力してください。',
            'display_order_no.integer' => '商品画像IDは整数でなければなりません。',
            'display_order_no.exists' => '指定された商品画像IDは存在しません。',
            'product_images.*.max' => '商品画像は20MB以下のファイルにしてください。',
            'prices_json.required' => '価格・納期は1行以上入力してください。',
            'prices_json.string' => '価格・納期の形式が不正です。',
            'sample_file.required' => 'サンプルファイルをアップロードしてください。',
        ];
    }

    /**
     * @return list<string|\Closure>
     */
    private function rentalLeadTimeRules(): array
    {
        return [
            'nullable',
            'string',
            'max:255',
            function (string $attribute, mixed $value, \Closure $fail): void {
                if ($value === null || $value === '') {
                    return;
                }
                $name = trim((string) $value);
                // Allow legacy "0" input as "not selected".
                if ($name === '0') {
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
                if (! in_array($name, $validNames, true)) {
                    $fail('レンタル商品のリードタイムはテナント設定で定義されたルール名を選択してください。');
                }
            },
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            /** @var \Illuminate\Validation\Validator $v */
            $routeName = $this->route()?->getName();
            if (! in_array($routeName, ['tenant.api.products.store', 'tenant.api.products.update'], true)) {
                return;
            }

            $data = $v->getData();
            $existing = null;
            if ($routeName === 'tenant.api.products.update') {
                $id = $this->route('id');
                if ($id !== null && $id !== '') {
                    $existing = Product::query()->where('product_id', $id)->first();
                }
            }

            if ($routeName === 'tenant.api.products.update' && $existing && ! array_key_exists('shipping_days', $data)) {
                $shipping = $existing->shipping_days;
                $shipping = ($shipping === null || $shipping === '') ? null : (int) $shipping;
            } else {
                $shippingRaw = $data['shipping_days'] ?? null;
                $shipping = ($shippingRaw === '' || $shippingRaw === null) ? null : (int) $shippingRaw;
            }

            if ($routeName === 'tenant.api.products.update' && $existing && ! array_key_exists('rental_lead_time', $data)) {
                $r = $existing->rental_lead_time;
                $rental = is_string($r) ? trim($r) : (($r !== null && $r !== '') ? trim((string) $r) : '');
            } else {
                $rentalRaw = $data['rental_lead_time'] ?? null;
                if ($rentalRaw === null || $rentalRaw === '') {
                    $rental = '';
                } elseif (is_string($rentalRaw)) {
                    $rental = trim($rentalRaw);
                } else {
                    $rental = trim((string) $rentalRaw);
                }
                if ($rental === '0') {
                    $rental = '';
                }
            }

            $hasShipping = $shipping !== null && $shipping >= 1;
            $hasRental = $rental !== '';

            if (! $hasShipping && ! $hasRental) {
                $v->errors()->add(
                    'shipping_days',
                    '出荷日数とレンタル商品のリードタイムのいずれかを入力してください。',
                );
            }
        });
    }

    /**
     * Prepare data for validation (optional pre-processing).
     *
     * @return void
     */
    protected function prepareForValidation()
    {
        // If paper_id is explicitly null or empty string → normalize to 0
        if ($this->has('paper_id')) {
            $paperId = $this->input('paper_id');

            // Handle scalar input (single id)
            if ($paperId === null || $paperId === '') {
                $this->merge(['paper_id' => 0]);
            }

            // Handle array input (multiple ids)
            if (is_array($paperId)) {
                $normalized = collect($paperId)
                    ->map(function ($id) {
                        return $id === null || $id === '' ? 0 : $id;
                    })
                    ->toArray();

                $this->merge(['paper_id' => $normalized]);
            }
        }
        if ($this->has('category_id')) {
            $categoryId = $this->input('category_id');

            if (! is_array($categoryId)) {
                // Wrap single values into an array
                $this->merge(['category_id' => [$categoryId]]);
            }
        }
        if ($this->has('prices_json')) {
            $raw = trim((string) $this->input('prices_json'));
            if ($raw === '' || $raw === '{}' || strtolower($raw) === 'null') {
                $this->merge(['prices_json' => null]);
            } else {
                $prices = json_decode($raw, true);
                if (is_array($prices)) {
                    $sanitizedPrices = array_map(function ($tier) {
                        if (isset($tier['price'])) {
                            // Remove commas
                            $tier['price'] = str_replace(',', '', (string) $tier['price']);
                        }

                        return $tier;
                    }, $prices);

                    $this->merge([
                        'prices_json' => json_encode($sanitizedPrices),
                    ]);
                }
            }
        }
    }
}
