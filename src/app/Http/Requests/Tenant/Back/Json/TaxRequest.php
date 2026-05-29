<?php

namespace App\Http\Requests\Tenant\Back\Json;

use App\Http\Traits\UtalityTraits;
use Exception;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Response;

/**
 * Class TaxRequest
 *
 * Handles validation for tax-related actions such as listing, creation,
 * updating, deletion, and CSV import of tax records.
 */
class TaxRequest extends BaseJsonFormRequest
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
     * Get the validation rules that apply to the request based on the route.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        // Get the current route name
        $routeName = $this->route()->getName();
        // Define rules based on the route/action
        switch ($routeName) {
            case 'tenant.api.taxes.index':
                return $this->getIndexRules();

            case 'tenant.api.taxes.store':
                return $this->getStoreRules();

            case 'tenant.api.taxes.update':
                return $this->getUpdateRules();

            case 'tenant.api.taxes.destroy':
                return $this->getDestroyRules();

            case 'tenant.api.taxes.import':
                return $this->getImportRules();

            default:
                return [];
        }
    }

    /**
     * Validation rules for importing tax data via CSV.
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
     * Validation rules for listing tax entries.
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
     * Validation rules for storing a new tax entry.
     *
     * @return array<string, mixed>
     */
    private function getStoreRules()
    {
        return [
            'tax_name' => ['required', 'string', 'max:255'],
            'tax_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'tax_type' => ['required', 'in:exclusive,inclusive'],
            'rounding_mode' => ['required', 'in:round,ceil,floor,bankers'],
            'rounding_unit' => ['required', 'integer', 'in:1,10,100,1000'],
            'apply_scope' => ['required', 'in:line,total'],
        ];
    }

    /**
     * Validation rules for updating an existing tax entry.
     *
     * @return array<string, mixed>
     */
    private function getUpdateRules()
    {
        return [
            'tax_name' => ['sometimes', 'string', 'max:255'],

            // allow decimal like 8.5, 10, 0
            'tax_percentage' => ['sometimes', 'numeric', 'min:0', 'max:100'],

            // NEW: tax rule fields
            'tax_type' => ['sometimes', 'in:exclusive,inclusive'],

            'rounding_mode' => ['sometimes', 'in:round,ceil,floor,bankers'],

            'rounding_unit' => ['sometimes', 'integer', 'in:1,10,100,1000'],

            'apply_scope' => ['sometimes', 'in:line,total'],
        ];
    }

    /**
     * Validation rules for destroying a tax entry.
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
     * Handle failed validation.
     *
     * @return void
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
     * Handle failed authorization.
     *
     * @return void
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
     * Provide custom attribute names for error messages.
     *
     * @return array<string, string>
     */
    public function attributes()
    {
        return [
            'tax_name' => '税',
            'tax_percentage' => '税率',
        ];
    }

    /**
     * Provide custom error messages for validation failures.
     *
     * @return array<string, string>
     */
    public function messages()
    {
        return [
            'tax_name.required' => '税を入力してください。',
            'tax_name.string' => '税は文字列でなければなりません。',
            'tax_name.max' => '税は255文字以内で入力してください。',
            'tax_percentage.required' => '税率を入力してください。',
            'tax_percentage.integer' => '税率は整数でなければなりません。',
            'tax_percentage.min' => '税率は0以上でなければなりません。',
            'tax_percentage.max' => '税率は100以下でなければなりません。',
            'import.required' => 'CSVファイルをアップロードしてください。',
            'import.file' => 'アップロードされたファイルが無効です。',
            'import.mimes' => 'ファイルのフォーマットエラーです。',
            'import.max' => 'ファイルサイズが大きすぎます。アップロード可能なファイルサイズは、1ファイルあたり300MB以下です。',
        ];
    }

    /**
     * Prepare data for validation.
     *
     * @return void
     */
    protected function prepareForValidation() {}
}
