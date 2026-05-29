<?php

namespace App\Http\Requests\Tenant\Back\Json;

use App\Http\Traits\UtalityTraits;
use Exception;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Response;

/**
 * PrefectureRequests handles validation for managing prefecture data
 * in the tenant back-end API. Supports listing, creating, updating, deleting,
 * and importing prefectures through CSV files.
 *
 * @uses \Illuminate\Foundation\Http\FormRequest
 * @uses \App\Http\Traits\UtalityTraits
 */
class PrefectureRequests extends BaseJsonFormRequest
{
    use UtalityTraits;

    /**
     * Determine whether the request is authorized.
     *
     * Always returns true; actual authorization logic should be handled at the route/controller level.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get validation rules dynamically based on the route name.
     *
     * Selects the appropriate rule method depending on whether the request is for
     * listing, storing, updating, destroying, or importing prefecture data.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        // Get the current route name
        $routeName = $this->route()->getName();
        // Define rules based on the route/action
        switch ($routeName) {
            case 'tenant.api.prefectures.index':
                return $this->getIndexRules();

            case 'tenant.api.prefectures.store':
                return $this->getStoreRules();

            case 'tenant.api.prefectures.update':
                return $this->getUpdateRules();

            case 'tenant.api.prefectures.destroy':
                return $this->getDestroyRules();
            case 'tenant.api.prefectures.import':
                return $this->getImportRules();
            default:
                return [];
        }
    }

    /**
     * Validation rules for importing prefecture records from a CSV file.
     *
     * Ensures the uploaded file is present, in CSV format, and under 300MB in size.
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
     * Validation rules for listing prefecture entries.
     *
     * Supports search queries, pagination, and sorting by defined fields.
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
     * Validation rules for creating a new prefecture record.
     *
     * Requires a non-empty prefecture name with a max length constraint.
     *
     * @return array<string, mixed>
     */
    private function getStoreRules()
    {
        return [
            'prefecture_name' => 'required|string|max:255',
        ];
    }

    /**
     * Validation rules for updating an existing prefecture record.
     *
     * Allows partial updates and validates the structure and length of the name.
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
            'prefecture_name' => 'sometimes|string|max:255',
        ];
    }

    /**
     * Validation rules for deleting a prefecture record.
     *
     * Currently returns an empty array; can be extended in future to include constraints.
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
     * Handle failed validation logic.
     *
     * Formats the validation errors into a structured JSON response with HTTP 422 status.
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
     * Returns a 403 Forbidden JSON response.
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
     * Provide custom attribute names for validation error messages.
     *
     * Helps localize or clarify field names for users.
     *
     * @return array<string, string>
     */
    public function attributes()
    {
        return [
            'prefecture_name' => '市区町村',
        ];
    }

    /**
     * Define custom error messages for validator rules.
     *
     * Supports Japanese localization and enhanced UX clarity.
     *
     * @return array<string, string>
     */
    public function messages()
    {
        return [
            'prefecture_name.required' => '市区町村名を入力してください。',
            'import.required' => 'CSVファイルをアップロードしてください。',
            'import.file' => 'アップロードされたファイルが無効です。',
            'import.mimes' => 'ファイルのフォーマットエラーです。',
            'import.max' => 'ファイルサイズが大きすぎます。アップロード可能なファイルサイズは、1ファイルあたり300MB以下です。',
        ];
    }

    /**
     * Prepare or modify input before applying validation rules.
     *
     * Currently unused, but available for future enhancements like trimming or casting.
     */
    protected function prepareForValidation() {}
}
