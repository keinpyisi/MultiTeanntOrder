<?php

namespace App\Http\Requests\Tenant\Back\Json;

use App\Http\Traits\UtalityTraits;
use Exception;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Response;

/**
 * CategoryRequest handles validation for category-related API routes within the tenant back JSON namespace.
 *
 * This request class dynamically provides validation rules depending on the current route,
 * covering index, store, update, destroy, and import operations.
 *
 * @uses \Illuminate\Foundation\Http\FormRequest
 * @uses \App\Http\Traits\UtalityTraits
 */
class DeptRequest extends BaseJsonFormRequest
{
    use UtalityTraits;

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool Always returns true, allowing all users to proceed with the request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Return the validation rules based on the current route name.
     *
     * @return array<string, mixed> The rules used to validate input fields dynamically.
     */
    public function rules()
    {
        // Get the current route name
        $routeName = $this->route()->getName();
        // Define rules based on the route/action
        switch ($routeName) {
            case 'tenant.api.depts.index':
                return $this->getIndexRules();

            case 'tenant.api.depts.store':
                return $this->getStoreRules();

            case 'tenant.api.depts.update':
                return $this->getUpdateRules();

            case 'tenant.api.depts.destroy':
                return $this->getDestroyRules();

            case 'tenant.api.depts.import':
                return $this->getImportRules();
            default:
                return [];
        }
    }

    /**
     * Get the validation rules used during import operations.
     *
     * @return array<string, mixed> Rules specific to importing CSV files.
     */
    private function getImportRules()
    {
        return [
            'import' => 'required|file|mimes:csv|max:302400', // 300MB in kilobytes
        ];
    }

    /**
     * Get the validation rules used for listing (index) requests.
     *
     * @return array<string, mixed> Rules for pagination, sorting, and searching.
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
     * Get the validation rules used for storing a new category.
     *
     * @return array<string, mixed> Rules for required and optional fields during category creation.
     */
    private function getStoreRules()
    {
        return [
            'dept_cd' => ['required', 'string', 'max:255'],
            'dept_name' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * Get the validation rules used when updating an existing category.
     *
     * @return array<string, mixed> Rules for optional fields during update.
     */
    private function getUpdateRules()
    {
        return [
            'dept_cd' => ['sometimes', 'string', 'max:255'],
            'dept_name' => ['sometimes', 'string', 'max:255'],
        ];
    }

    /**
     * Get the validation rules used during deletion.
     *
     * @return array<string, mixed> Optional rules if deletion requires validation.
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
     * Formats validation errors into a structured response and throws an HTTP response exception.
     *
     * @param  Validator  $validator  The validator instance containing the validation failure details.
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
     * Handle a failed authorization attempt.
     *
     * Returns a standardized 403 response if authorization fails.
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
     * Get custom attribute names for validation error messages.
     *
     * Used to translate field names to user-friendly labels in error responses.
     *
     * @return array<string, string> Custom attributes.
     */
    public function attributes()
    {
        return [
            'dept_cd' => '部門コート',
            'dept_name' => '部門名',
            'del_flag' => '削除フラグ',
            'created_at' => '作成日',
            'updated_at' => '更新日',
        ];
    }

    /**
     * Get custom error messages for validation failures.
     *
     * Provides localized or user-friendly error message content for each rule.
     *
     * @return array<string, string> Custom messages.
     */
    public function messages()
    {
        return [
            'dept_cd.string' => '部門コートは文字列でなければなりません。',
            'dept_name.required' => '部門名を入力してください。',
            'dept_name.string' => '部門名は文字列でなければなりません。',
            'import.required' => 'CSVファイルをアップロードしてください。',
            'import.file' => 'アップロードされたファイルが無効です。',
            'import.mimes' => 'ファイルのフォーマットエラーです。',
            'import.max' => 'ファイルサイズが大きすぎます。アップロード可能なファイルサイズは、1ファイルあたり300MB以下です。',
        ];
    }

    /**
     * Modify the request data before validation.
     *
     * Can be used to sanitize, cast, or append values prior to validation.
     *
     * Currently left empty.
     */
    protected function prepareForValidation() {}
}
