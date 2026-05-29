<?php

namespace App\Http\Requests\Tenant\Back\Json;

use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\Delivery;
use App\Models\Tenant\Back\DeliveryTime;
use App\Models\Tenant\Back\ExpenseCategory;
use App\Models\Tenant\Back\ExpensesOrderTenantDefine;
use App\Models\Tenant\Back\PostingArea;
use App\Models\Tenant\Back\Product;
use App\Models\Tenant\Back\Store;
use App\Models\Tenant\Back\Tax;
use Exception;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * OrderRequest handles validation logic for creating, updating, and managing
 * regular and third-party orders within a multi-tenant Laravel application.
 *
 * Supports conditional and dynamic rule generation based on route names and
 * console execution context, including nested arrays and custom callbacks.
 *
 * @uses \Illuminate\Foundation\Http\FormRequest
 * @uses \App\Http\Traits\UtalityTraits
 */
class OrderRequest extends BaseJsonFormRequest
{
    use UtalityTraits;

    public ?string $user_type = null;

    /**
     * Determine if the request is authorized.
     *
     * Always returns true to allow further validation logic to be applied.
     */
    public function authorize(): bool
    {
        return true;
    }

    // Store the action context (store or update)
    protected $action;

    /**
     * Manually set the action context (e.g., 'store' or 'update').
     *
     * Used when executing the request from a console command rather than HTTP route.
     *
     * @param  string  $action
     */
    public function setAction($action)
    {
        $this->action = $action;
    }

    /**
     * Determine the applicable validation rules based on the route name or CLI context.
     *
     * Supports standard routes as well as CLI-driven actions (set via `setAction`).
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        // Check if we're in a console command context
        if ($this->isConsole()) {
            // Use the action passed from the command (store or update)
            switch ($this->action) {
                case 'store':
                    return $this->getThirdStore();

                case 'update':
                    return $this->getThirdUpdate();

                default:
                    return [];
            }
        }
        // Get the current route name
        $routeName = $this->route()->getName();
        // Define rules based on the route/action
        switch ($routeName) {
            case 'tenant.api.orders.index':
                return $this->getIndexRules();

            case 'tenant.api.orders.store':
                return $this->getStoreRules();

            case 'tenant.api.orders.update':
                return $this->getUpdateRules();

            case 'tenant.api.orders.destroy':
                return $this->getDestroyRules();

            case 'tenant.api.orders_third.index':
                return $this->getIndexRules();

            case 'tenant.api.orders_third.store':
                return $this->getThirdStore();

            case 'tenant.api.orders_third.update':
                return $this->getThirdUpdate();

            case 'tenant.api.orders_third.destroy':
                return $this->getDestroyRules();
            case 'tenant.api.third_order.import_delete_pattern':
            case 'api.orders.export_delete_pattern':
                return $this->getPatternDelete();
            case 'tenant.api.third_order.import_new_pattern':
            case 'api.orders.import_new_pattern':
                return $this->getPatternImport();
            case 'tenant.api.carts.to_order':
                return $this->getCartToOrderRules();
            default:
                return [];
        }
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
     * Validation rules for converting cart contents into an order (orders_to_order).
     *
     * This is a lightweight subset focused on fields that can break DB constraints,
     * such as tenant_define / free_items that map to order_tenant_define.item_* (VARCHAR(255)).
     *
     * @return array<string, mixed>
     */
    private function getCartToOrderRules()
    {
        return [
            // used to look up cached cart payload; required for this workflow
            'submission_token' => ['required', 'string', 'max:255'],

            // tenant_define header fields (e.g. 発注担当者（部署・役職）, 発注担当者名)
            // map to order_tenant_define.item_* (VARCHAR(255)), so enforce max:255 here
            'free_items' => ['sometimes', 'array'],
            'free_items.*' => ['sometimes', 'string', 'max:255'],
        ];
    }

    /**
     * Validation rules for order index (listing).
     *
     * Handles filters such as pagination, sorting, and search keyword.
     *
     * @return array<string, mixed>
     */
    private function getIndexRules()
    {
        return [
            'search' => 'nullable|string|max:255',
            'page' => 'sometimes|integer|min:1',
            // 'per_page' => 'sometimes|integer|min:1',
            'sort_by' => 'nullable|string|in:created_at,updated_at',
            'sort_order' => 'sometimes|string|in:asc,desc',
        ];
    }

    /**
     * Validation rules for storing (creating) a new order.
     *
     * Includes rules for posting details, delivery info, costs, and associated products.
     * Also supports nested array validations and conditional logic.
     *
     * @return array<string, mixed>
     */
    private function getStoreRules()
    {
        $rules = [
            'order_no' => ['sometimes', 'string', 'max:255'],
            'order_date' => ['required', 'date'],
            'title' => ['required', 'string', 'max:255'],
            'chirashi_sale_start_date' => ['required', 'date'],
            'chirashi_sale_end_date' => ['required', 'date', 'after_or_equal:chirashi_sale_start_date'],
            // 'paper_id' => ['required', 'integer', Rule::exists(Paper::class, 'paper_id')],
            'will_do_posting' => ['required', 'boolean'],
            'posting_delivery_start_date' => ['required', 'date'],
            'posting_delivery_end_date' => ['required', 'date', 'after_or_equal:posting_delivery_start_date'],
            'store_total_unit' => ['required', 'integer', 'min:1'],
            'store_delivery_date' => ['required', 'date'],
            'delivery_time_id' => ['required', 'integer', Rule::exists(DeliveryTime::class, 'delivery_time_id')],
            'estimate_posting_cost' => ['sometimes', 'integer', 'min:0'],
            'estimate_printing_cost' => ['sometimes', 'integer', 'min:0'],
            'estimate_delivery_cost' => ['sometimes', 'integer', 'min:0'],
            'total_estimate_cost' => ['sometimes', 'integer', 'min:0'],
            'posting_cost' => ['sometimes', 'integer', 'min:0'],
            'printing_cost' => ['sometimes', 'integer', 'min:0'],
            'delivery_cost' => ['sometimes', 'integer', 'min:0'],
            'total_cost' => ['sometimes', 'integer', 'min:0'],
            'tax_id' => ['required', 'integer', Rule::exists(Tax::class, 'tax_id')],
            'data_register_end_date' => ['sometimes', 'date'],
            'first_time_approval_date' => ['sometimes', 'date'],
            'final_approval_date' => ['sometimes', 'date', 'after_or_equal:first_time_approval_date'],
            'store_id.*' => ['required', 'integer', Rule::exists(Store::class, 'store_id')],
            'expense_category_id' => ['sometimes', 'integer', Rule::exists(ExpenseCategory::class, 'expense_category_id')],
            'delivery_slip_id' => [
                'sometimes',
                'required_with:delivery_id',
                function ($attribute, $value, $fail) {
                    if ($this->has('delivery_id') && empty($value)) {
                        $fail('配達伝票番号が必要です。');
                    }
                },
            ],
            'delivery_id' => [
                'sometimes',
                'required_with:delivery_slip_id',
                function ($attribute, $value, $fail) {
                    if ($this->has('delivery_slip_id') && empty($value)) {
                        $fail('配達業者は必要です。');
                    }
                },
            ],
            // tenant_define / free_items (e.g. 発注担当者 fields) → map to order_tenant_define.item_*
            'free_items' => ['sometimes', 'array'],
            'free_items.*' => ['sometimes', 'string', 'max:255'],
            'product_id.*' => ['sometimes', 'integer', Rule::exists(Product::class, 'product_id')],
            'posting_area_id' => ['sometimes', 'required_with:posting_count', 'array'],
            'posting_area_id.*' => ['required', 'integer', Rule::exists(PostingArea::class, 'posting_area_id')],
            'posting_count' => [
                'sometimes',
                'required_with:posting_area_id',
                'array',
                function ($attribute, $value, $fail) {
                    // Check if posting_count array has the same size as posting_area_id array
                    if ($this->has('posting_area_id') && count($value) !== count($this->posting_area_id)) {
                        $fail('The posting count must have the same number of items as posting areas.');
                    }
                },
            ],
            'posting_count.*' => ['required', 'integer', 'min:1'],
        ];

        // Conditional validation for posting-related fields
        // if ($this->will_do_posting) {
        //     $rules['posting_delivery_start_date'] = ['required', 'date', 'after_or_equal:chirashi_sale_start_date'];
        //     $rules['posting_delivery_end_date'] = ['required', 'date', 'after_or_equal:posting_delivery_start_date'];
        // } else {
        //     $rules['posting_delivery_start_date'] = ['sometimes', 'nullable', 'date'];
        //     $rules['posting_delivery_end_date'] = ['sometimes', 'nullable', 'date'];
        // }

        if ($this->has('delivery_slip_id') && is_array($this->delivery_slip_id)) {
            $rules['delivery_slip_id.*'] = ['required', 'string', 'max:255'];
        } elseif ($this->has('delivery_slip_id')) {
            $rules['delivery_slip_id'] = ['sometimes', 'required_with:delivery_id', 'string', 'max:255'];
        }

        if ($this->has('delivery_id') && $this->has('delivery_slip_id') && $this->has('product_id')) {
            $deliveryIds = $this->input('delivery_id');
            $slipIds = $this->input('delivery_slip_id');
            $productIds = $this->input('product_id');

            if (is_array($deliveryIds) && is_array($slipIds) && is_array($productIds)) {
                $countDelivery = count($deliveryIds);
                $countSlip = count($slipIds);
                $countProduct = count($productIds);

                if ($countDelivery !== $countSlip || $countDelivery !== $countProduct) {
                    $message = '配達業者、伝票番号、商品IDの数が一致していません。';

                    $rules['delivery_id'][] = fn ($attribute, $value, $fail) => $fail($message);
                    $rules['delivery_slip_id'][] = fn ($attribute, $value, $fail) => $fail($message);
                    $rules['product_id'][] = fn ($attribute, $value, $fail) => $fail($message);
                }
            }
        }
        // Add array validation if delivery_id is an array
        if ($this->has('delivery_id') && is_array($this->delivery_id)) {
            $rules['delivery_id.*'] = ['required', 'integer', Rule::exists(Delivery::class, 'delivery_id')];
        } elseif ($this->has('delivery_id')) {
            $rules['delivery_id'] = [
                'sometimes',
                'required_with:delivery_slip_id',
                'integer',
                Rule::exists(Delivery::class, 'delivery_id'),
            ];
        }

        return $rules;
    }

    /**
     * Validation rules for updating an existing order.
     *
     * Allows partial updates to order fields while preserving core business rules.
     * Handles conditional requirements and nested validations.
     *
     * @return array<string, mixed>
     */
    private function getUpdateRules()
    {
        $rules = [
            'order_no' => ['sometimes', 'string', 'max:255'],
            'order_date' => ['sometimes', 'date'],
            'title' => ['sometimes', 'string', 'max:255'],
            'chirashi_sale_start_date' => ['sometimes', 'date'],
            'chirashi_sale_end_date' => ['sometimes', 'date', 'after_or_equal:chirashi_sale_start_date'],
            // 'paper_id' => ['sometimes', 'integer', Rule::exists(Paper::class, 'paper_id')],
            'will_do_posting' => ['sometimes', 'boolean'],
            'posting_delivery_start_date' => ['sometimes', 'date'],
            'posting_delivery_end_date' => ['sometimes', 'date', 'after_or_equal:posting_delivery_start_date'],
            'store_total_unit' => ['sometimes', 'integer', 'min:1'],
            'store_delivery_date' => ['sometimes', 'date'],
            'delivery_time_id' => ['sometimes', 'integer', Rule::exists(DeliveryTime::class, 'delivery_time_id')],
            'estimate_posting_cost' => ['sometimes', 'integer', 'min:0'],
            'estimate_printing_cost' => ['sometimes', 'integer', 'min:0'],
            'estimate_delivery_cost' => ['sometimes', 'integer', 'min:0'],
            'total_estimate_cost' => ['sometimes', 'integer', 'min:0'],
            'posting_cost' => ['sometimes', 'integer', 'min:0'],
            'printing_cost' => ['sometimes', 'integer', 'min:0'],
            'delivery_cost' => ['sometimes', 'integer', 'min:0'],
            'total_cost' => ['sometimes', 'integer', 'min:0'],
            'tax_id' => ['sometimes', 'integer', Rule::exists(Tax::class, 'tax_id')],
            'data_register_end_date' => ['sometimes', 'date'],
            'first_time_approval_date' => ['sometimes', 'date'],
            'final_approval_date' => ['sometimes', 'date', 'after_or_equal:first_time_approval_date'],
            'store_id.*' => ['sometimes', 'integer', Rule::exists(Store::class, 'store_id')],
            'expense_category_id' => ['sometimes', 'integer', Rule::exists(ExpenseCategory::class, 'expense_category_id')],
            'delivery_slip_id' => [
                'sometimes',
                'required_with:delivery_id',
                function ($attribute, $value, $fail) {
                    if ($this->has('delivery_id') && empty($value)) {
                        $fail('配達伝票番号が必要です。');
                    }
                },
            ],
            'delivery_id' => [
                'sometimes',
                'required_with:delivery_slip_id',
                function ($attribute, $value, $fail) {
                    if ($this->has('delivery_slip_id') && empty($value)) {
                        $fail('配達業者は必要です。');
                    }
                },
            ],
            // tenant_define / free_items (e.g. 発注担当者 fields) → map to order_tenant_define.item_*
            'free_items' => ['sometimes', 'array'],
            'free_items.*' => ['sometimes', 'string', 'max:255'],
            'product_id.*' => ['sometimes', 'integer', Rule::exists(Product::class, 'product_id')],
            'posting_area_id' => ['sometimes', 'required_with:posting_count', 'array'],
            'posting_area_id.*' => ['sometimes', 'integer', Rule::exists(PostingArea::class, 'posting_area_id')],
            'posting_count' => [
                'sometimes',
                'required_with:posting_area_id',
                'array',
                function ($attribute, $value, $fail) {
                    // Check if posting_count array has the same size as posting_area_id array
                    if ($this->has('posting_area_id') && count($value) !== count($this->posting_area_id)) {
                        $fail('The posting count must have the same number of items as posting areas.');
                    }
                },
            ],
            'posting_count.*' => ['sometimes', 'integer', 'min:1'],
        ];

        if ($this->has('delivery_slip_id') && is_array($this->delivery_slip_id)) {
            $rules['delivery_slip_id.*'] = ['required', 'string', 'max:255'];
        } elseif ($this->has('delivery_slip_id')) {
            $rules['delivery_slip_id'] = ['sometimes', 'required_with:delivery_id', 'string', 'max:255'];
        }

        // Add array validation if delivery_id is an array
        if ($this->has('delivery_id') && is_array($this->delivery_id)) {
            $rules['delivery_id.*'] = ['required', 'integer', Rule::exists(Delivery::class, 'delivery_id')];
        } elseif ($this->has('delivery_id')) {
            $rules['delivery_id'] = [
                'sometimes',
                'required_with:delivery_slip_id',
                'integer',
                Rule::exists(Delivery::class, 'delivery_id'),
            ];
        }

        return $rules;
    }

    /**
     * Validation rules for deleting an order.
     *
     * Currently returns an empty array. Can be extended with constraints if needed.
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
     * Validation rules for storing a third-party order.
     *
     * Designed for programmatic or API-imported orders, using dynamic item key generation.
     *
     * @return array<string, mixed>
     */
    public function getThirdStore(): array
    {
        $rules = [
            // Required fields
            'order_date' => ['required', 'date'],
            'title' => ['required', 'string', 'max:255'],
            'total_cost' => ['required', 'numeric', 'min:0'],

            // Optional fields
            'order_no' => ['sometimes', 'string', 'max:255'],
            'tax_id' => ['sometimes', 'integer', Rule::exists(Tax::class, 'tax_id')],
            'expense_category_id' => ['sometimes', 'integer', Rule::exists(ExpenseCategory::class, 'expense_category_id')],
            'user_id' => ['sometimes', 'integer', 'exists:users,id'],

            // Store related fields
            'store_id' => ['sometimes', 'array'],
            'store_id.*' => ['integer', Rule::exists(Store::class, 'store_id')],
            'addresses' => ['sometimes'],
            'addresses.*' => ['sometimes', 'string', 'max:255'],
        ];

        // Add dynamic validation for item fields
        $totalItems = ExpensesOrderTenantDefine::total_items ?? 10;
        for ($i = 1; $i <= $totalItems; $i++) {
            $itemKey = "item_{$i}";
            $rules[$itemKey] = ['sometimes', 'string', 'max:255'];
        }

        return $rules;
    }

    /**
     * Validation rules for updating a third-party order.
     *
     * Similar to `getThirdStore` but allows all fields to be optional (patch-style).
     *
     * @return array<string, mixed>
     */
    public function getThirdUpdate(): array
    {
        $rules = [
            // Required fields
            'order_date' => ['sometimes', 'date'],
            'title' => ['sometimes', 'string', 'max:255'],
            'total_cost' => ['sometimes', 'numeric', 'min:0'],

            // Optional fields
            'order_no' => ['sometimes', 'string', 'max:255'],
            'tax_id' => ['sometimes', 'integer', Rule::exists(Tax::class, 'tax_id')],
            'expense_category_id' => ['sometimes', 'integer', Rule::exists(ExpenseCategory::class, 'expense_category_id')],
            'user_id' => ['sometimes', 'integer', 'exists:users,id'],

            // Store related fields
            'store_id' => ['sometimes', 'array'],
            'store_id.*' => ['integer', Rule::exists(Store::class, 'store_id')],
            'addresses' => ['sometimes'],
            'addresses.*' => ['sometimes', 'string', 'max:255'],
        ];

        // Add dynamic validation for item fields
        $totalItems = ExpensesOrderTenantDefine::total_items ?? 10;
        for ($i = 1; $i <= $totalItems; $i++) {
            $itemKey = "item_{$i}";
            $rules[$itemKey] = ['sometimes', 'string', 'max:255'];
        }

        return $rules;
    }

    /**
     * Handle failed validation logic.
     *
     * Formats validation error output and throws a structured 422 JSON response.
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
     * Handle failed authorization logic.
     *
     * Returns a 403 Forbidden response with a consistent JSON structure.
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
     * Custom attribute names for use in validation error messages.
     *
     * These names are translated for improved readability in user interfaces.
     *
     * @return array<string, string>
     */
    public function attributes()
    {
        return [
            'order_no' => '注文番号',
            'order_date' => '注文日',
            'title' => 'タイトル',
            'chirashi_sale_start_date' => 'チラシ販売開始日',
            'chirashi_sale_end_date' => 'チラシ販売終了日',
            // 'paper_id' => '用紙',
            'will_do_posting' => 'ポスティング実施',
            'posting_delivery_start_date' => 'ポスティング配布開始日',
            'posting_delivery_end_date' => 'ポスティング配布終了日',
            'store_total_unit' => '店舗納品部数',
            'store_delivery_date' => '店舗納品日',
            'store_delivery_time_id' => '店舗納品時間',
            'estimate_posting_cost' => 'ポスティング見積費用',
            'estimate_printing_cost' => '印刷見積費用',
            'estimate_delivery_cost' => '配送見積費用',
            'total_estimate_cost' => '合計見積費用',
            'posting_cost' => 'ポスティング費用',
            'printing_cost' => '印刷費用',
            'delivery_cost' => '配送費用',
            'filtered_amount' => '合計費用',
            'tax_id' => '税率',
            'data_register_end_date' => 'データ登録締切日',
            'first_time_approval_date' => '初回承認日',
            'final_approval_date' => '最終承認日',
            'store_id' => '店舗',
            'user_id' => 'ユーザー',
            'del_flag' => '削除フラグ',
            'created_at' => '作成日',
            'updated_at' => '更新日',
            'delivery_slip_id' => '配送伝票ID',
            'delivery_slip_id.*' => '配送伝票ID',
            'delivery_id' => '配送ID',
            'delivery_id.*' => '配送ID',
            'product_id' => '商品ID',
            'product_id.*' => '商品ID',
            'posting_area_id' => 'ポスティングエリア',
            'posting_area_id.*' => 'ポスティングエリア',
            'posting_count' => 'ポスティング数',
            'posting_count.*' => 'ポスティング数',
            // free_items.* (order_tenant_define.item_*)
            'free_items.item_1' => '発注担当者（部署・役職）',
            'free_items.item_2' => '発注担当者名',
        ];
    }

    /**
     * Custom error messages for validation failures.
     *
     * Covers required fields, conditional relationships, array validations,
     * and localization of logical constraints.
     *
     * @return array<string, string>
     */
    public function messages()
    {
        return [
            'order_date.required' => '注文日は必須です。',
            'title.required' => 'タイトルは必須です。',
            'chirashi_sale_start_date.required' => 'チラシ販売開始日は必須です。',
            'chirashi_sale_end_date.required' => 'チラシ販売終了日は必須です。',
            'chirashi_sale_end_date.after_or_equal' => 'チラシ販売終了日は販売開始日以降である必要があります。',
            // 'paper_id.required' => '用紙の選択は必須です。',
            // 'paper_id.exists' => '選択された用紙は存在しません。',
            'will_do_posting.required' => 'ポスティングの有無は必須です。',
            'posting_delivery_start_date.required' => 'ポスティング配布開始日は必須です。',
            'posting_delivery_end_date.required' => 'ポスティング配布終了日は必須です。',
            'posting_delivery_end_date.after_or_equal' => 'ポスティング配布終了日は配布開始日以降である必要があります。',
            'store_total_unit.required' => '店舗納品部数は必須です。',
            'store_total_unit.min' => '店舗納品部数は1以上である必要があります。',
            'store_delivery_date.required' => '店舗納品日は必須です。',
            'store_delivery_time_id.required' => '店舗納品時間は必須です。',
            'store_delivery_time_id.exists' => '選択された納品時間は存在しません。',
            'tax_id.required' => '税率の選択は必須です。',
            'tax_id.exists' => '選択された税率は存在しません。',
            'store_id.required' => '店舗の選択は必須です。',
            'store_id.exists' => '選択された店舗は存在しません。',
            'user_id.required' => 'ユーザーIDは必須です。',
            'user_id.exists' => '選択されたユーザーは存在しません。',
            'delivery_slip_id.required_with' => '配送伝票IDは配送IDが存在する場合は必須です。',
            'delivery_id.required_with' => '配送IDは配送伝票IDが存在する場合は必須です。',
            'delivery_slip_id.*.exists' => '選択された配送伝票IDは存在しません。',
            'delivery_id.*.exists' => '選択された配送IDは存在しません。',
            'product_id.*.exists' => '選択された商品IDは存在しません。',
            'posting_area_id.required_with' => 'ポスティングエリアはポスティング数が指定されている場合は必須です。',
            'posting_area_id.array' => 'ポスティングエリアは配列形式で指定してください。',
            'posting_area_id.*.required' => 'ポスティングエリアIDは必須です。',
            'posting_area_id.*.exists' => '選択されたポスティングエリアは存在しません。',
            'posting_count.required_with' => 'ポスティング数はポスティングエリアが指定されている場合は必須です。',
            'posting_count.array' => 'ポスティング数は配列形式で指定してください。',
            'posting_count.*.required' => 'ポスティング数は必須です。',
            'posting_count.*.integer' => 'ポスティング数は整数で指定してください。',
            'posting_count.*.min' => 'ポスティング数は1以上で指定してください。',
        ];
    }

    /**
     * Hook to prepare or transform request data before applying validation rules.
     *
     * Currently not used, but available for pre-processing inputs such as casting or formatting.
     */
    protected function prepareForValidation() {}
}
