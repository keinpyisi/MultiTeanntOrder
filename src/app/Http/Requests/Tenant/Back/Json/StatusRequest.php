<?php

namespace App\Http\Requests\Tenant\Back\Json;

use App\Http\Traits\UtalityTraits;
use Exception;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Response;

/**
 * Class StatusRequest
 * Handles validation for status-related operations like index, store, update, and destroy.
 */
class StatusRequest extends BaseJsonFormRequest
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
            case 'tenant.api.statuses.index':
                return $this->getIndexRules();

            case 'tenant.api.statuses.store':
                return $this->getStoreRules();

            case 'tenant.api.statuses.update':
                return $this->getUpdateRules();

            case 'tenant.api.statuses.destroy':
                return $this->getDestroyRules();

            default:
                return [];
        }
    }

    /**
     * Get validation rules for listing statuses.
     *
     * @return array
     */
    private function getIndexRules()
    {
        return [
            'search' => 'nullable|string|max:255',
            'page' => 'sometimes|integer|min:1',
            'sort_by' => 'nullable|string|in:store_cd,store_name,created_at,updated_at',
            'sort_order' => 'sometimes|string|in:asc,desc',
        ];
    }

    /**
     * Get validation rules for storing a new status.
     *
     * @return array
     */
    private function getStoreRules()
    {
        return [
            'status' => 'required|string|max:255',
            'status_type' => 'required|string|max:255',
            'del_flag' => 'boolean',
        ];
    }

    /**
     * Get validation rules for updating an existing status.
     *
     * @return array
     */
    private function getUpdateRules()
    {
        return [
            'status' => 'sometimes|string|max:255',
            'status_type' => 'sometimes|string|max:255',
            'del_flag' => 'boolean',
        ];
    }

    /**
     * Get validation rules for deleting a status.
     *
     * @return array
     */
    private function getDestroyRules()
    {
        return [
            // Add any specific validation rules for delete if needed
        ];
    }

    /**
     * Handle validation failure response.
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
     * Define custom attribute names for validation errors.
     *
     * @return array<string, string>
     */
    public function attributes()
    {
        return [
            'status' => 'ステータス名称',
            'status_type' => 'ステータス種別',
            'del_flag' => '削除フラグ',
            'created_at' => '作成日',
            'updated_at' => '更新日',
        ];
    }

    /**
     * Define custom error messages for validation.
     *
     * @return array<string, string>
     */
    public function messages()
    {
        return [
            'status.required' => 'ステータス名称は必須です。',
            'status.string' => 'ステータス名称は文字列で入力してください。',
            'status.max' => 'ステータス名称は255文字以内で入力してください。',

            'status_type.required' => 'ステータス種別は必須です。',
            'status_type.string' => 'ステータス種別は文字列で入力してください。',
            'status_type.max' => 'ステータス種別は255文字以内で入力してください。',
            'import.required' => 'CSVファイルをアップロードしてください。',
            'import.file' => 'アップロードされたファイルが無効です。',
            'import.mimes' => 'ファイルのフォーマットエラーです。',
            'import.max' => 'ファイルサイズが大きすぎます。アップロード可能なファイルサイズは、1ファイルあたり300MB以下です。',
        ];
    }

    /**
     * Prepare the data for validation.
     *
     * @return void
     */
    protected function prepareForValidation() {}
}
