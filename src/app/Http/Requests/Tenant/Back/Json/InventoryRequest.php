<?php

namespace App\Http\Requests\Tenant\Back\Json;

use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\Product;
use Exception;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * InventoryRequest handles validation rules for inventory-related API operations
 * in the tenant's backend JSON namespace. This includes listing, creating, updating,
 * and deleting inventory records tied to products.
 *
 * @uses \Illuminate\Foundation\Http\FormRequest
 * @uses \App\Http\Traits\UtalityTraits
 */
class InventoryRequest extends BaseJsonFormRequest
{
    use UtalityTraits;

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool Always returns true to allow validation execution.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Dynamically resolve the appropriate validation rules based on the current route name.
     *
     * Supports CRUD operations for inventories.
     *
     * @return array<string, mixed> Validation rules specific to the requested action.
     */
    public function rules()
    {
        // Get the current route name
        $routeName = $this->route()->getName();
        // Define rules based on the route/action
        switch ($routeName) {
            case 'tenant.api.inventories.index':
                return $this->getIndexRules();

            case 'tenant.api.inventories.store':
                return $this->getStoreRules();

            case 'tenant.api.inventories.update':
                return $this->getUpdateRules();

            case 'tenant.api.inventories.destroy':
                return $this->getDestroyRules();

            default:
                return [];
        }
    }

    /**
     * Validation rules for listing inventory items.
     *
     * Includes optional filters like search, pagination, and sorting.
     *
     * @return array<string, mixed>
     */
    private function getIndexRules()
    {
        return [
            'search' => 'nullable|string|max:255',
            'page' => 'sometimes|integer|min:1',
            // 'per_page' => 'sometimes|integer|min:1',
            'sort_by' => 'nullable|string|in:store_cd,store_name,created_at,updated_at',
            'sort_order' => 'sometimes|string|in:asc,desc',
        ];
    }

    /**
     * Validation rules for storing (creating) a new inventory record.
     *
     * Ensures the presence of a valid `product_id` and a positive inventory `size`.
     *
     * @return array<string, mixed>
     */
    private function getStoreRules()
    {
        return [
            // 'product_cd' => 'required|string|max:255',
            'product_id' => ['required', 'integer', Rule::exists(Product::class, 'product_id')],
            'size' => 'required|integer|min:0',
        ];
    }

    /**
     * Validation rules for updating an existing inventory record.
     *
     * Allows partial updates to product ID and inventory size.
     *
     * @return array<string, mixed>
     */
    private function getUpdateRules()
    {
        return [
            // 'prefecture_id' => [
            //     'required',
            //     'int',
            //     Rule::unique('prefecture', 'prefecture_id')
            // ],
            // 'product_cd' => 'sometimes|string|max:255',
            'product_id' => ['sometimes', 'integer', Rule::exists(Product::class, 'product_id')],

            'size' => 'sometimes|integer|min:0',
        ];
    }

    /**
     * Validation rules for deleting an inventory record.
     *
     * Currently empty but reserved for future constraints.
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
     * Handle failed validation attempts.
     *
     * Formats the validation errors into a consistent JSON response
     * and throws an HTTP 422 Unprocessable Entity exception.
     *
     * @param  Validator  $validator  The validator instance containing error data.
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
     * Handle failed authorization attempts.
     *
     * Returns a JSON response with HTTP 403 Forbidden when access is denied.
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
     * Define user-friendly or localized names for validation attributes.
     *
     * These names will be used in error messages.
     *
     * @return array<string, string>
     */
    public function attributes()
    {
        return [
            'product_cd' => '商品コード',
            'size' => '入庫数',
        ];
    }

    /**
     * Custom error messages for validation failures.
     *
     * Supports both localization and improved clarity for end users.
     *
     * @return array<string, string>
     */
    public function messages()
    {
        return [
            'product_cd.required' => '商品コードを入力してください。',
            'product_cd.string' => '商品コードは文字列でなければなりません。',
            'product_cd.max' => '商品コードは255文字以内で入力してください。',
            'size.integer' => '入庫数は整数でなければなりません。',
            'size.min' => '入庫数は0以上でなければなりません。',
            'import.required' => 'CSVファイルをアップロードしてください。',
            'import.file' => 'アップロードされたファイルが無効です。',
            'import.mimes' => 'ファイルのフォーマットエラーです。',
            'import.max' => 'ファイルサイズが大きすぎます。アップロード可能なファイルサイズは、1ファイルあたり300MB以下です。',
        ];
    }

    /**
     * Pre-process or transform input data before validation.
     *
     * Currently unused but available for future use.
     */
    protected function prepareForValidation() {}
}
