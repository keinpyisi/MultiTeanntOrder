<?php

namespace App\Http\Requests\Tenant\Back\Json;

use App\Http\Traits\UtalityTraits;
use Exception;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Response;

/**
 * Class StoreGroupRequest
 * Handles validation logic for store group API requests such as index, store, update, destroy, and import.
 */
class StoreGroupRequest extends BaseJsonFormRequest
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
     * @return array<string, mixed>
     */
    public function rules()
    {
        // Get the current route name
        $routeName = $this->route()->getName();
        // Define rules based on the route/action
        switch ($routeName) {
            case 'tenant.api.store_groups.index':
                return $this->getIndexRules();

            case 'tenant.api.store_groups.store':
                return $this->getStoreRules();

            case 'tenant.api.store_groups.update':
                return $this->getUpdateRules();

            case 'tenant.api.store_groups.destroy':
                return $this->getDestroyRules();
            case 'tenant.api.store_groups.import':
                return $this->getGroupImportRules();

            default:
                return [];
        }
    }

    /**
     * Get validation rules for importing store group data.
     *
     * @return array<string, mixed>
     */
    private function getGroupImportRules()
    {
        return [
            'import' => 'required|file|mimes:csv|max:302400', // 300MB in kilobytes
        ];
    }

    /**
     * Get validation rules for listing store groups.
     *
     * @return array<string, mixed>
     */
    private function getIndexRules()
    {
        return [
            'search' => 'nullable|string|max:255',
            'page' => 'sometimes|integer|min:1',
            // //'per_page' => 'sometimes|integer|min:1',
            'sort_by' => 'nullable|string|in:store_cd,store_name,created_at,updated_at',
            'sort_order' => 'sometimes|string|in:asc,desc',
        ];
    }

    /**
     * Get validation rules for storing a new store group.
     *
     * @return array<string, mixed>
     */
    private function getStoreRules()
    {
        return [
            'group_name' => 'required|string|max:255',
            'pricing_rules' => 'nullable|array',
            'note' => 'nullable|string|max:255',
        ];
    }

    /**
     * Get validation rules for updating a store group.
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
            'group_name' => 'sometimes|string|max:255',
            'pricing_rules' => 'nullable|array',
            'note' => 'nullable|string|max:255',
        ];
    }

    /**
     * Get validation rules for deleting a store group.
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
     * Handle validation failure response formatting.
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
     * Handle failed authorization response.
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
     * Set human-readable names for attributes.
     *
     * @return array<string, string>
     */
    public function attributes()
    {
        return [
            'group_name' => '店舗グループ名',
            'note' => '備考',
            'pricing_rules' => '料金体系ルール',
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
            'group_name.required' => '店舗グループ名を入力してください。',
            'import.required' => 'CSVファイルをアップロードしてください。',
            'import.file' => 'アップロードされたファイルが無効です。',
            'import.mimes' => 'ファイルのフォーマットエラーです。',
            'import.max' => 'ファイルサイズが大きすぎます。アップロード可能なファイルサイズは、1ファイルあたり300MB以下です。',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Helper to convert null (or literal "null") to empty string
        $toEmptyIfNull = function ($v) {
            if ($v === null) {
                return '';
            }
            if (is_string($v) && strtolower($v) === 'null') {
                return '';
            }

            return $v;
        };

        $this->merge([
            'note' => $toEmptyIfNull($this->input('note')),
        ]);
    }
}
