<?php

namespace App\Http\Requests\Tenant\Back\Json;

use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\Prefecture;
use Exception;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * CityRequest handles validation logic for city management routes in the tenant back-end JSON API.
 *
 * This request class supports dynamic rule resolution depending on the route, including actions
 * such as listing, creating, updating, deleting, and importing city data.
 *
 * @uses \Illuminate\Foundation\Http\FormRequest
 * @uses \App\Http\Traits\UtalityTraits
 *
 * @author [Your Name]
 */
class CityRequest extends BaseJsonFormRequest
{
    use UtalityTraits;

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool Always returns true, allowing all users to proceed.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules based on the current route name.
     *
     * Dynamically resolves to the correct method depending on which controller
     * action is being executed (index, store, update, destroy, import).
     *
     * @return array<string, mixed> The applicable validation rules.
     */
    public function rules()
    {
        // Get the current route name
        $routeName = $this->route()->getName();
        // Define rules based on the route/action
        switch ($routeName) {
            case 'tenant.api.cities.index':
                return $this->getIndexRules();

            case 'tenant.api.cities.store':
                return $this->getStoreRules();

            case 'tenant.api.cities.update':
                return $this->getUpdateRules();

            case 'tenant.api.cities.destroy':
                return $this->getDestroyRules();

            case 'tenant.api.cities.import':
                return $this->getImportRules();
            default:
                return [];
        }
    }

    /**
     * Validation rules for importing city data from CSV.
     *
     * @return array<string, mixed> Rules requiring a valid CSV file under 300MB.
     */
    private function getImportRules()
    {
        return [
            'import' => 'required|file|mimes:csv|max:302400', // 300MB in kilobytes
        ];
    }

    /**
     * Validation rules for listing (index) cities.
     *
     * Includes filters like pagination, sorting, and searching.
     *
     * @return array<string, mixed> Filtering and pagination rules.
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
     * Validation rules for creating a new city.
     *
     * Ensures the presence and format of `city_name` and a valid `prefecture_id`.
     *
     * @return array<string, mixed> Rules for city creation.
     */
    private function getStoreRules()
    {
        return [
            'city_name' => 'required|string|max:255',
            'prefecture_id' => ['required', 'integer', Rule::exists(Prefecture::class, 'prefecture_id')],
        ];
    }

    /**
     * Validation rules for updating an existing city.
     *
     * Allows partial updates while ensuring `prefecture_id` (if present) exists.
     *
     * @return array<string, mixed> Update rules for cities.
     */
    private function getUpdateRules()
    {
        return [
            // 'prefecture_id' => [
            //     'required',
            //     'int',
            //     Rule::unique('prefecture', 'prefecture_id')
            // ],
            'city_name' => 'sometimes|string|max:255',
            'prefecture_id' => ['sometimes', 'integer', Rule::exists(Prefecture::class, 'prefecture_id')],
        ];
    }

    /**
     * Validation rules for deleting a city.
     *
     * May be extended in the future; currently returns an empty array.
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
     * Handles failed validation attempts.
     *
     * Formats validation errors for structured response and throws an HTTP error.
     *
     * @param  Validator  $validator  The failed validator instance.
     *
     * @throws HttpResponseException Structured JSON with error details.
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
     * Handles failed authorization attempts.
     *
     * Throws a 403 Forbidden response when user lacks required permissions.
     *
     * @throws HttpResponseException JSON with access denied message.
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
     * Provides custom names for validation fields.
     *
     * Translates internal field names into user-friendly or localized terms.
     *
     * @return array<string, string> Field name translations.
     */
    public function attributes()
    {
        return [
            'city_name' => '県',
            'prefecture_id' => '都道府県',
        ];
    }

    /**
     * Custom error messages for validator failures.
     *
     * Includes localized feedback for common validation scenarios.
     *
     * @return array<string, string> Keyed messages per validation rule.
     */
    public function messages()
    {
        return [
            'city_id.required' => '県UDを入力してください。',
            'city_id.unique' => 'この県IDは既に使用されています。',
            'city_name.required' => '県名を入力してください。',
            'prefecture_id.required' => '都道府県を選択してください。',
            'prefecture_id.exists' => '選択された都道府県が無効です。',
            'import.required' => 'CSVファイルをアップロードしてください。',
            'import.file' => 'アップロードされたファイルが無効です。',
            'import.mimes' => 'ファイルのフォーマットエラーです。',
            'import.max' => 'ファイルサイズが大きすぎます。アップロード可能なファイルサイズは、1ファイルあたり300MB以下です。',
        ];
    }

    /**
     * Prepare request data before validation.
     *
     * Used to transform or sanitize input before applying rules.
     *
     * Currently left empty; may be extended as needed.
     */
    protected function prepareForValidation() {}
}
