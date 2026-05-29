<?php

namespace App\Http\Requests\Tenant\Back\Json;

use App\Http\Traits\UtalityTraits;
use Exception;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * ExpenseCategoryRequest handles validation for expense category-related actions
 * in the tenant back-end JSON API, supporting dynamic rule application based on route.
 *
 * It includes rules for listing, storing, updating, deleting, and importing expense categories.
 *
 * @uses \Illuminate\Foundation\Http\FormRequest
 * @uses \App\Http\Traits\UtalityTraits
 */
class ExpenseCategoryRequest extends BaseJsonFormRequest
{
    use UtalityTraits;

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool Always returns true to allow processing.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get validation rules dynamically based on the route name.
     *
     * Supports multiple routes like index, store, update, destroy, and import.
     *
     * @return array<string, mixed> Validation rules for the current route.
     */
    public function rules()
    {
        // Get the current route name
        $routeName = $this->route()->getName();
        // Define rules based on the route/action
        switch ($routeName) {
            case 'tenant.api.expense_category.index':
                return $this->getIndexRules();

            case 'tenant.api.expense_category.store':
                return $this->getStoreRules();

            case 'tenant.api.expense_category.update':
                return $this->getUpdateRules();

            case 'tenant.api.expense_category.destroy':
                return $this->getDestroyRules();

            case 'tenant.api.expense_category.import':
                return $this->getImportRules();
            default:
                return [];
        }
    }

    /**
     * Validation rules for importing expense categories from a CSV file.
     *
     * Ensures a valid file type and size limit.
     *
     * @return array<string, mixed>
     */
    private function getImportRules()
    {
        return [
            'import' => 'required|file|mimes:csv|max:302400', // 300MB in kilobytes
        ];
    }

    /**
     * Validation rules for listing expense categories.
     *
     * Includes optional filters such as search, pagination, and sorting.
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
     * Validation rules for storing a new expense category.
     *
     * Validates required category name and optional note.
     *
     * @return array<string, mixed>
     */
    private function getStoreRules()
    {
        return [
            'category_name' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Validation rules for updating an existing expense category.
     *
     * Allows partial updates with type and length checks.
     *
     * @return array<string, mixed>
     */
    private function getUpdateRules()
    {
        return [
            'category_name' => ['sometimes', 'required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Validation rules for deleting an expense category.
     *
     * Currently returns an empty set; extendable for future logic.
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
     * Handle a failed validation attempt.
     *
     * Converts validation errors into a structured JSON response
     * and throws an HTTP 422 error.
     *
     * @param  Validator  $validator  The failed validator instance.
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
     * Returns a 403 Forbidden response indicating insufficient access rights.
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
     * Define user-friendly attribute names for error messages.
     *
     * Translates internal field names into Japanese for UI display.
     *
     * @return array<string, string> Custom field labels.
     */
    public function attributes()
    {
        return [
            'category_name' => '経費種別名',
            'del_flag' => '削除フラグ',
            'created_at' => '作成日',
            'updated_at' => '更新日',
        ];
    }

    /**
     * Custom error messages for validation rules.
     *
     * Provides localized error feedback for user inputs.
     *
     * @return array<string, string> Validation rule-specific messages.
     */
    public function messages()
    {
        return [
            'category_name.required' => '経費種別名を入力してください。',
            'category_name.string' => '経費種別名は文字列でなければなりません。',
            'import.required' => 'CSVファイルをアップロードしてください。',
            'import.file' => 'アップロードされたファイルが無効です。',
            'import.mimes' => 'ファイルのフォーマットエラーです。',
            'import.max' => 'ファイルサイズが大きすぎます。アップロード可能なファイルサイズは、1ファイルあたり300MB以下です。',
        ];
    }

    /**
     * Prepare data before validation.
     *
     * Intended for transforming input prior to validation. Currently unused.
     */
    protected function prepareForValidation() {}
}
