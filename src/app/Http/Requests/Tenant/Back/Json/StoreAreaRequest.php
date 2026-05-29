<?php

namespace App\Http\Requests\Tenant\Back\Json;

use App\Http\Traits\UtalityTraits;
use Exception;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Response;

/**
 * Class StoreAreaRequest
 * Handles validation rules for store area operations including
 * listing, creation, update, deletion, and import via CSV.
 */
class StoreAreaRequest extends BaseJsonFormRequest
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
            case 'tenant.api.store_areas.index':
                return $this->getIndexRules();

            case 'tenant.api.store_areas.store':
                return $this->getStoreRules();

            case 'tenant.api.store_areas.update':
                return $this->getUpdateRules();

            case 'tenant.api.store_areas.destroy':
                return $this->getDestroyRules();

            case 'tenant.api.store_areas.import':
                return $this->getAreaImportRules();

            default:
                return [];
        }
    }

    /**
     * Get validation rules for importing store areas via CSV.
     *
     * @return array<string, mixed>
     */
    private function getAreaImportRules()
    {
        return [
            'import' => 'required|file|mimes:csv,txt|max:302400', // 300MB in kilobytes
        ];
    }

    /**
     * Get validation rules for listing store areas.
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
     * Get validation rules for creating a store area.
     *
     * @return array<string, mixed>
     */
    private function getStoreRules()
    {
        return [
            'store_area_name' => 'required|string|max:255',
        ];
    }

    /**
     * Get validation rules for updating a store area.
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
            'store_area_name' => 'sometimes|string|max:255',
        ];
    }

    /**
     * Get validation rules for deleting a store area.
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
     * Set human-friendly attribute names for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes()
    {
        return [
            'store_area_name' => '店舗エリア名',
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
            'store_area_name.required' => '店舗エリア名を入力してください。',
            'import.required' => 'CSVファイルをアップロードしてください。',
            'import.file' => 'アップロードされたファイルが無効です。',
            'import.mimes' => 'ファイルのフォーマットエラーです。',
            'import.max' => 'ファイルサイズが大きすぎます。アップロード可能なファイルサイズは、1ファイルあたり300MB以下です。',
        ];
    }

    /**
     * Prepare data for validation (optional pre-processing).
     *
     * @return void
     */
    protected function prepareForValidation() {}
}
