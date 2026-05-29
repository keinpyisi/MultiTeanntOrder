<?php

namespace App\Http\Requests\Tenant\Back\Json;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Response;

class ProductMainCategoryRequest extends BaseJsonFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules()
    {
        $routeName = $this->route()?->getName();

        switch ($routeName) {
            case 'tenant.api.product_main_category.index':
                return $this->getIndexRules();
            case 'tenant.api.product_main_category.store':
                return $this->getStoreRules();
            case 'tenant.api.product_main_category.update':
                return $this->getUpdateRules();
            case 'tenant.api.product_main_category.destroy':
                return $this->getDestroyRules();

            default:
                return [];
        }
    }

    // ───────────────────────────────────────────────
    // INDEX
    // ───────────────────────────────────────────────
    private function getIndexRules(): array
    {
        return [
            'search' => 'nullable|string|max:255',
            'sort_by' => 'nullable|string|in:name,sort_order,created_at,updated_at',
            'sort_order' => 'nullable|string|in:asc,desc',
            'page' => 'nullable',
            'per_page' => 'nullable',
        ];
    }

    // ───────────────────────────────────────────────
    // STORE
    // ───────────────────────────────────────────────
    private function getStoreRules(): array
    {
        return [
            'name' => 'required|string|max:255',

            'code' => 'required|string|max:255|unique:product_main_categories,code',

            'description' => 'nullable|string',

            'sort_order' => 'nullable',

            'is_active' => 'nullable|boolean',
            'workflow_id' => 'required|int',
            'type' => 'required|string|max:255',
        ];
    }

    // ───────────────────────────────────────────────
    // UPDATE
    // ───────────────────────────────────────────────
    private function getUpdateRules(): array
    {
        $id = $this->route('id') ?? $this->route('product_main_category');

        return [
            'name' => 'sometimes|required|string|max:255',

            'code' => "sometimes|string|max:255|unique:product_main_categories,code,{$id}",

            'description' => 'nullable|string',

            'sort_order' => 'nullable',

            'is_active' => 'nullable|boolean',
            'workflow_id' => 'sometimes|int',
            'type' => 'sometimes|required|string|max:255',
        ];
    }

    // ───────────────────────────────────────────────
    // DESTROY
    // ───────────────────────────────────────────────
    private function getDestroyRules(): array
    {
        return [
            // 特に不要
        ];
    }

    // ───────────────────────────────────────────────
    // VALIDATION ERROR HANDLING
    // ───────────────────────────────────────────────
    protected function failedValidation(Validator $validator)
    {
        $errors = $validator->errors();
        $formattedErrors = [];

        foreach ($errors->messages() as $field => $messages) {
            $formattedErrors[$field] = [
                'field' => $field,
                'message' => $messages[0],
            ];
        }

        throw new HttpResponseException(
            response()->json(
                [
                    'status' => false,
                    'message' => 'バリデーションエラーが発生しました。',
                    'errors' => $formattedErrors,
                    'count' => $errors->count(),
                ],
                Response::HTTP_UNPROCESSABLE_ENTITY,
            ),
        );
    }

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
            ),
        );
    }

    public function attributes(): array
    {
        return [
            'name' => 'カテゴリ名',
            'code' => 'コード',
            'description' => '説明',
            'sort_order' => '並び順',
            'is_active' => '有効フラグ',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'カテゴリ名を入力してください。',
            'name.string' => 'カテゴリ名は文字列で入力してください。',
            'name.max' => 'カテゴリ名は255文字以内で入力してください。',

            'code.unique' => 'コードは他のカテゴリと重複しています。',
        ];
    }

    protected function prepareForValidation(): void
    {
        // No conversion here to avoid breaking numeric fields
    }
}
