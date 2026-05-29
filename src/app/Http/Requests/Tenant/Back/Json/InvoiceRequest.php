<?php

namespace App\Http\Requests\Tenant\Back\Json;

use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\Delivery;
use App\Models\Tenant\Back\Supplier;
use Exception;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * InvoiceRequest manages validation logic for invoice-related operations
 * within the tenant backend API. It handles requests such as listing, creating,
 * updating, and deleting invoices while ensuring valid delivery associations.
 *
 * @uses \Illuminate\Foundation\Http\FormRequest
 * @uses \App\Http\Traits\UtalityTraits
 */
class InvoiceRequest extends BaseJsonFormRequest
{
    use UtalityTraits;

    /**
     * Determine whether the request is authorized.
     *
     * Always returns true, allowing any authenticated or unauthenticated request
     * to proceed to validation (authorization is handled elsewhere).
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the set of validation rules based on the API route name.
     *
     * This method delegates to internal methods (`getIndexRules`, `getStoreRules`, etc.)
     * depending on the action (index, store, update, destroy).
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        // Get the current route name
        $routeName = $this->route()->getName();
        // Define rules based on the route/action
        switch ($routeName) {
            case 'tenant.api.invoices.index':
                return $this->getIndexRules();

            case 'tenant.api.invoices.store':
                return $this->getStoreRules();

            case 'tenant.api.invoices.update':
                return $this->getUpdateRules();

            case 'tenant.api.invoices.destroy':
                return $this->getDestroyRules();

            default:
                return [];
        }
    }

    /**
     * Validation rules for listing invoices.
     *
     * Supports optional parameters for search filtering, pagination, and sorting.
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
     * Validation rules for creating an invoice.
     *
     * Requires a valid `order_id`.
     * Optionally allows `delivery_id` and `supplier_id`.
     *
     * @return array<string, mixed>
     */
    private function getStoreRules()
    {
        return [
            'delivery_id' => ['nullable', 'integer', Rule::exists(Delivery::class, 'delivery_id')],
            'supplier_id' => ['nullable', 'integer', Rule::exists(Supplier::class, 'supplier_id')],
        ];
    }

    /**
     * Validation rules for updating an invoice.
     *
     * `order_id` is always required.
     * `delivery_id` and `supplier_id` are optional but validated if present.
     *
     * @return array<string, mixed>
     */
    private function getUpdateRules()
    {
        return [
            'delivery_id' => ['sometimes', 'nullable', 'integer', Rule::exists(Delivery::class, 'delivery_id')],
            'supplier_id' => ['sometimes', 'nullable', 'integer', Rule::exists(Supplier::class, 'supplier_id')],
        ];
    }

    /**
     * Validation rules for deleting an invoice.
     *
     * Currently returns an empty array but can be expanded with rules
     * such as requiring an invoice ID or soft-deletion checks.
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
     * Converts Laravel validation errors into a structured JSON response
     * including the first error message per field and total error count.
     *
     * @throws HttpResponseException Returns a 422 response with detailed error structure.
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
     * Returns a standardized JSON response with a 403 Forbidden HTTP status.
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
     * Define custom attribute names for use in error messages.
     *
     * These labels will replace field names when rendering validation error messages,
     * improving user-friendliness (especially for localization).
     *
     * @return array<string, string>
     */
    public function attributes()
    {
        return [
            'delivery_id' => '配送業者ID',
            'del_flag' => '削除フラグ',
            'created_at' => '作成日',
            'updated_at' => '更新日',
        ];
    }

    /**
     * Define custom validation error messages for specific rules.
     *
     * Tailored messages help guide the user more clearly during form submissions.
     *
     * @return array<string, string>
     */
    public function messages()
    {
        return [
            'delivery_id.required' => '配送業者IDを入力してください。',
            'delivery_id.integer' => '配送業者IDは数字でなければなりません。',
        ];
    }

    /**
     * Prepare or transform the request input before validation.
     *
     * Currently unused but can be overridden to normalize or sanitize data.
     */
    protected function prepareForValidation() {}
}
