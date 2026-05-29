<?php

namespace App\Http\Requests\Tenant\Back\Json;

use App\Http\Traits\UtalityTraits;
use Exception;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Response;

/**
 * PaperRequest handles validation logic for managing paper definitions
 * in the tenant back-end API. It supports operations such as listing,
 * creating, updating, deleting, and importing paper records.
 *
 * @uses \Illuminate\Foundation\Http\FormRequest
 * @uses \App\Http\Traits\UtalityTraits
 */
class PaperRequest extends BaseJsonFormRequest
{
    use UtalityTraits;

    /**
     * Determine whether the request is authorized to proceed.
     *
     * Always returns true, allowing all requests to continue to validation.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Return the applicable validation rules based on the current route.
     *
     * Delegates rule selection to internal methods for specific operations such as index, store, update, destroy, and import.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        // Get the current route name
        $routeName = $this->route()->getName();
        // Define rules based on the route/action
        switch ($routeName) {
            case 'tenant.api.papers.index':
                return $this->getIndexRules();

            case 'tenant.api.papers.store':
                return $this->getStoreRules();

            case 'tenant.api.papers.update':
                return $this->getUpdateRules();

            case 'tenant.api.papers.destroy':
                return $this->getDestroyRules();
            case 'tenant.api.papers.import':
                return $this->getImportRules();
            default:
                return [];
        }
    }

    /**
     * Validation rules for importing paper records via CSV upload.
     *
     * Ensures the uploaded file is a valid CSV under 300MB in size.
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
     * Validation rules for listing paper records.
     *
     * Supports optional filters like search, pagination, and sorting.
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
     * Validation rules for creating a new paper entry.
     *
     * Validates required and optional fields such as name, size, type, color details, and unit price.
     *
     * @return array<string, mixed>
     */
    private function getStoreRules()
    {
        return [
            'paper_name' => 'required|string|max:255', // Paper name should be a string and max 255 characters
            'paper_type' => 'nullable|string|max:255', // Paper type is optional, should be a string, max 255 characters
            'paper_size' => 'nullable|string|max:255', // Paper size is optional, should be a string, max 255 characters
            'printing_color_front' => 'nullable|string|max:255', // Printing color for the front is optional, should be a string
            'printing_color_back' => 'nullable|string|max:255', // Printing color for the back is optional, should be a string
            'printing_machine' => 'nullable|string|max:255', // Printing machine is optional, should be a string
            'printing_unit_price' => 'required|integer', // Printing unit price should be an integer
        ];
    }

    /**
     * Validation rules for updating an existing paper entry.
     *
     * Allows partial updates while maintaining proper formats and constraints.
     *
     * @return array<string, mixed>
     */
    private function getUpdateRules()
    {
        return [
            'paper_name' => 'sometimes|filled|string|max:255', // Paper name should be a string and max 255 characters
            'paper_type' => 'nullable|string|max:255', // Paper type is optional, should be a string, max 255 characters
            'paper_size' => 'nullable|string|max:255', // Paper size is optional, should be a string, max 255 characters
            'printing_color_front' => 'nullable|string|max:255', // Printing color for the front is optional, should be a string
            'printing_color_back' => 'nullable|string|max:255', // Printing color for the back is optional, should be a string
            'printing_machine' => 'nullable|string|max:255', // Printing machine is optional, should be a string
            'printing_unit_price' => 'sometimes|integer', // Printing unit price should be an integer
        ];
    }

    /**
     * Validation rules for deleting a paper entry.
     *
     * Currently returns an empty rule set but can be extended in the future.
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
     * Handle validation failures.
     *
     * Reformats the validation errors and throws a 422 JSON response with detailed field-level feedback.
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
     * Returns a structured 403 Forbidden JSON response.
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
     * Define custom attribute names for use in validation error messages.
     *
     * Used for localization and user-friendly output in error messages.
     *
     * @return array<string, string>
     */
    public function attributes()
    {
        return [
            'paper_id' => '用紙ID',
            'paper_name' => '用紙名称',
            'paper_type' => '用紙種類',
            'paper_size' => '用紙サイズ',
            'printing_color_front' => '印刷カラー_おもて面',
            'printing_color_back' => '印刷カラー_うら面',
            'printing_machine' => '印刷機',
            'printing_unit_price' => '印刷単価',
            'del_flag' => '削除フラグ',
            'created_at' => '作成日',
            'updated_at' => '更新日',
        ];
    }

    /**
     * Define custom validation error messages.
     *
     * Provides localized and user-specific feedback for field errors.
     *
     * @return array<string, string>
     */
    public function messages()
    {
        return [
            'paper_name.required' => '用紙名称を入力してください。',
            'paper_name.string' => '用紙名称は文字列でなければなりません。',
            'paper_name.max' => '用紙名称は255文字以内で入力してください。',
            'paper_type.string' => '用紙種類は文字列でなければなりません。',
            'paper_type.max' => '用紙種類は255文字以内で入力してください。',
            'paper_size.string' => '用紙サイズは文字列でなければなりません。',
            'paper_size.max' => '用紙サイズは255文字以内で入力してください。',
            'printing_color_front.string' => '印刷カラー_おもて面は文字列でなければなりません。',
            'printing_color_front.max' => '印刷カラー_おもて面は255文字以内で入力してください。',
            'printing_color_back.string' => '印刷カラー_うら面は文字列でなければなりません。',
            'printing_color_back.max' => '印刷カラー_うら面は255文字以内で入力してください。',
            'printing_machine.string' => '印刷機は文字列でなければなりません。',
            'printing_machine.max' => '印刷機は255文字以内で入力してください。',
            'printing_unit_price.required' => '印刷単価を入力してください。',
            'printing_unit_price.integer' => '印刷単価は整数でなければなりません。',
            'import.required' => 'CSVファイルをアップロードしてください。',
            'import.file' => 'アップロードされたファイルが無効です。',
            'import.mimes' => 'ファイルのフォーマットエラーです。',
            'import.max' => 'ファイルサイズが大きすぎます。アップロード可能なファイルサイズは、1ファイルあたり300MB以下です。',
        ];
    }

    /**
     * Prepare or transform data before validation.
     *
     * Currently unused but available for input normalization logic.
     */
    protected function prepareForValidation()
    {
        $this->merge(
            collect($this->all())
                ->map(function ($value) {
                    return $value === null ? '' : $value;
                })
                ->toArray(),
        );
    }
}
