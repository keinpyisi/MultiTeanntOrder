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
 * updating, deletion, and CSV import of widget records.
 */
class WidgetRequest extends BaseJsonFormRequest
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
            case 'tenant.api.widgets.index':
                return $this->getIndexRules();

            case 'tenant.api.widgets.store':
                return $this->getStoreRules();

            case 'tenant.api.widgets.update':
                return $this->getUpdateRules();

            case 'tenant.api.widgets.destroy':
                return $this->getDestroyRules();

            default:
                return [];
        }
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
            // 'widget_name' => 'required|array',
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
            // 'widget_name' => 'sometimes|string|max:255',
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
            'widget' => 'Widget',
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
            'widget_name.required' => 'Widget名を入力してください。',
            'widget_name.string' => 'Widget名は文字列でなければなりません。',
            'widget_name.array' => 'Widget名は列でなければなりません。',
            'widget_name.max' => 'Widget名は255文字以内で入力してください。',
            'metrics.array' => 'metricsは配列である必要があります。',
            'metrics.*.in' => '無効なメトリクスが含まれています。',
            'duration.regex' => 'durationは「10months」「6weeks」「30days」の形式で指定してください。',
        ];
    }

    /**
     * Prepare data for validation.
     *
     * @return void
     */
    protected function prepareForValidation()
    {
        $this->merge([
            'metrics' => $this->input('metrics', []),
            'duration' => $this->input('duration', 'monthly'),
            'range ' => $this->input('range ', 6),
        ]);
    }
}
