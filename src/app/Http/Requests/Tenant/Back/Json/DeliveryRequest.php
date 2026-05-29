<?php

namespace App\Http\Requests\Tenant\Back\Json;

use App\Http\Traits\UtalityTraits;
use Exception;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Response;

/**
 * DeliveryRequest handles validation rules for delivery-related operations,
 * including both delivery services and their corresponding delivery times.
 *
 * This request class dynamically assigns validation logic based on the API route name,
 * supporting operations like listing, creating, updating, deleting, and importing delivery records.
 *
 * @uses \Illuminate\Foundation\Http\FormRequest
 * @uses \App\Http\Traits\UtalityTraits
 *
 * @author [Your Name]
 */
class DeliveryRequest extends BaseJsonFormRequest
{
    use UtalityTraits;

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool Always returns true to allow validation to proceed.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Returns route-specific validation rules.
     *
     * Determines the current API route and dynamically returns the appropriate validation rules
     * for deliveries and delivery times.
     *
     * @return array<string, mixed> Validation rules based on route.
     */
    public function rules()
    {
        // Get the current route name
        $routeName = $this->route()->getName();
        // Define rules based on the route/action
        switch ($routeName) {
            case 'tenant.api.deliveries.index':
                return $this->getIndexRules();

            case 'tenant.api.deliveries.store':
                return $this->getStoreRules();

            case 'tenant.api.deliveries.update':
                return $this->getUpdateRules();

            case 'tenant.api.deliveries.destroy':
                return $this->getDestroyRules();

            case 'tenant.api.deliveries.import':
                return $this->getImportRules();

            case 'tenant.api.deliveries_time.store':
                return $this->getTimeStoreRules();

            case 'tenant.api.deliveries_time.update':
                return $this->getTimeUpdateRules();

            case 'tenant.api.deliveries_time.destroy':
                return $this->getTimeDeleteRules();

            case 'tenant.api.deliveries_time.import':
                return $this->getTimeImportRules();
            default:
                return [];
        }
    }

    /**
     * Validation rules for importing delivery records via CSV.
     *
     * @return array<string, mixed> CSV file requirement rules.
     */
    private function getImportRules()
    {
        return [
            'import' => 'required|file|mimes:csv|max:302400', // 300MB in kilobytes
        ];
    }

    /**
     * Validation rules for importing delivery time entries via CSV.
     *
     * @return array<string, mixed> CSV file requirement rules for delivery times.
     */
    private function getTimeImportRules()
    {
        return [
            'import' => 'required|file|mimes:csv|max:302400', // 300MB in kilobytes
        ];
    }

    /**
     * Validation rules for listing deliveries.
     *
     * Includes filters for pagination, searching, and sorting.
     *
     * @return array<string, mixed> Index query parameter rules.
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
     * Validation rules for creating a delivery service.
     *
     * Ensures fields like `service_name`, `api`, and optional parameters are formatted correctly.
     *
     * @return array<string, mixed> Rules for delivery creation.
     */
    private function getStoreRules()
    {
        return [
            'service_name' => 'required|string|max:255',
            'description' => 'nullable|string|max:255',
            'api' => 'nullable|string|max:255',
            'request_key' => 'nullable|string|max:255',
            'method' => 'nullable|string|max:255',
            'param' => 'nullable|array',
        ];
    }

    /**
     * Validation rules for updating a delivery service.
     *
     * Allows partial updates with format validation for delivery service fields.
     *
     * @return array<string, mixed> Update rules.
     */
    private function getUpdateRules()
    {
        return [
            'service_name' => 'sometimes|string|max:255',
            'description' => 'nullable|string|max:255',
            'api' => 'nullable|string|max:255',
            'request_key' => 'nullable|string|max:255',
            'method' => 'nullable|string|max:255',
            'param' => 'nullable|array',
        ];
    }

    /**
     * Validation rules for deleting a delivery service.
     *
     * Currently returns an empty array; extendable for future constraints.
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
     * Validation rules for creating a delivery time entry.
     *
     * Requires both the delivery time label and its cost.
     *
     * @return array<string, mixed> Delivery time creation rules.
     */
    private function getTimeStoreRules()
    {
        return [
            'delivery_time' => 'required|string|max:255',
            'delivery_time_cost' => 'required|integer',
        ];
    }

    /**
     * Validation rules for updating a delivery time entry.
     *
     * Requires both `delivery_time` and `delivery_time_cost` fields.
     *
     * @return array<string, mixed> Update rules for delivery times.
     */
    private function getTimeUpdateRules()
    {
        return [
            'delivery_time' => 'required|string|max:255',
            'delivery_time_cost' => 'required|integer',
        ];
    }

    /**
     * Validation rules for deleting delivery time entries.
     *
     * Currently no additional rules are enforced.
     *
     * @return array<string, mixed>
     */
    private function getTimeDeleteRules()
    {
        return [];
    }

    /**
     * Handle failed validation attempts.
     *
     * Reformats validation errors into a structured JSON response and throws a 422 error.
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
     * Throws a 403 response indicating access is denied.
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
     * Define custom attribute labels for validation error messages.
     *
     * Helps return user-friendly or localized field names in error responses.
     *
     * @return array<string, string> Attribute name overrides.
     */
    public function attributes()
    {
        return [
            'delivery_id' => '配送業者ID',
            'service_name' => '配送業者名',
            'delivery_time' => '配送業者時間',
            'description' => '備考',
            'api' => '配送業者のAPI',
            'request_key' => '配送業者のAPIキー',
            'param' => '配送業者のAPIパラメータ',
            'del_flag' => '削除フラグ',
            'created_at' => '作成日',
            'updated_at' => '更新日',
            'delivery_time_cost' => '配送業者時間コスト',
        ];
    }

    /**
     * Define custom error messages for each validation rule.
     *
     * Supports localized or descriptive messages for user guidance.
     *
     * @return array<string, string> Custom messages per rule.
     */
    public function messages()
    {
        return [
            'service_name.required' => '配送業者名を入力してください。',
            'service_name.string' => '配送業者名は文字列でなければなりません。',
            'service_name.max' => '配送業者名は255文字以内で入力してください。',

            'delivery_time.required' => '配送業者時間を入力してください。',
            'delivery_time.string' => '配送業者時間は文字列でなければなりません。',
            'delivery_time.max' => '配送業者時間は255文字以内で入力してください。',

            'delivery_time_cost.required' => '配送業者時間コストを入力してください。',
            'delivery_time_cost.string' => '配送業者時間コストは文字列でなければなりません。',
            'delivery_time_cost.int' => '配送業者時間コストは数字でなければなりません。',
            'delivery_time_cost.max' => '配送業者時間コストは255文字以内で入力してください。',

            'description.string' => '備考は文字列でなければなりません。',
            'description.max' => '備考は255文字以内で入力してください。',

            'api.string' => '配送業者のAPIは文字列でなければなりません。',
            'api.max' => '配送業者のAPIは255文字以内で入力してください。',

            'request_key.string' => '配送業者のAPIキーは文字列でなければなりません。',
            'request_key.max' => '配送業者のAPIキーは255文字以内で入力してください。',

            'param.array' => '配送業者のAPIパラメータは配列形式でなければなりません。',
            'param.json' => '配送業者のAPIパラメータは有効なJSON形式でなければなりません。',
            'import.required' => 'CSVファイルをアップロードしてください。',
            'import.file' => 'アップロードされたファイルが無効です。',
            'import.mimes' => 'ファイルのフォーマットエラーです。',
            'import.max' => 'ファイルサイズが大きすぎます。アップロード可能なファイルサイズは、1ファイルあたり300MB以下です。',
        ];
    }

    /**
     * Modify the request data before validation is applied.
     *
     * Currently not used but can be extended for preprocessing inputs.
     */
    protected function prepareForValidation() {}
}
