<?php

namespace App\Http\Requests\Tenant\Back\Json;

use App\Http\Traits\UtalityTraits;
use App\Rules\JapanesePhone;
use Exception;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Response;

/**
 * Class TenantRequest
 *
 * Handles validation logic for client (tenant) operations such as index, store, update, and destroy.
 */
class TenantRequest extends BaseJsonFormRequest
{
    use UtalityTraits;

    /**
     * authorize
     *
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * rules
     *
     * Return validation rules depending on the current route name.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        // Get the current route name
        $routeName = $this->route()->getName();
        // Define rules based on the route/action
        switch ($routeName) {
            case 'tenant.api.client.index':
                return $this->getIndexRules();

            case 'tenant.api.client.store':
                return $this->getStoreRules();

            case 'tenant.api.client.update':
                return $this->getUpdateRules();

            case 'tenant.api.client.destroy':
                return $this->getDestroyRules();
            case 'tenant.api.client.update_one_maitainence':
                return $this->getMaitainanceRules();
            case 'tenant.api.client.set_order_status':
                return $this->getSetOrderStatusRules();
            case 'tenant.api.client.get_rental_settings':
            case 'tenant.api.client.set_rental_settings':
                return $this->getRentalSettingsRules();
            default:
                return [];
        }
    }

    /**
     * getIndexRules
     *
     * Validation rules for listing client entries.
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
     * getStoreRules
     *
     * Validation rules for storing a new client record.
     *
     * @return array<string, mixed>
     */
    private function getStoreRules()
    {
        return [
            'client_name' => 'required|string|max:255',
            'kana' => 'sometimes|string|nullable',
            'genre' => 'sometimes|string|nullable',
            'person_in_charge' => 'sometimes|string|nullable',
            'tel' => ['sometimes', 'nullable', new JapanesePhone],
            'address' => 'sometimes|string|nullable',
            'post_code' => ['sometimes', 'nullable', 'regex:/^\d{3}-\d{4}$/'],
            'fax_number' => ['sometimes', 'nullable', new JapanesePhone],
            'e_mail' => ['sometimes', 'nullable', 'email'],
            'homepage' => ['sometimes', 'nullable', 'url'],
            'logo' => ['required', 'file', 'mimes:jpeg,png', 'max:2048'],
            'support_mail' => ['sometimes', 'nullable', 'email'],
            'note' => 'sometimes|string|nullable',
            'per_page' => 'nullable|integer|min:1|max:100',
            'dashboard_cut_off_day' => 'nullable|integer|min:1|max:27',
        ];
    }

    /**
     * getStoreRules
     *
     * Validation rules for storing a new client record.
     *
     * @return array<string, mixed>
     */
    private function getMaitainanceRules()
    {
        return [
            'maintenance_term' => 'required|array',
            'allow_ip' => 'nullable|array',
            'front_site' => 'nullable',
            'back_site' => 'nullable',
            'front_main_message' => 'nullable|string',
            'back_main_message' => 'nullable|string',
        ];
    }

    /**
     * getUpdateRules
     *
     * Validation rules for updating an existing client record.
     *
     * @return array<string, mixed>
     */
    private function getUpdateRules()
    {
        return [
            'client_name' => 'required|string|max:255',
            'kana' => 'required|string|max:255',
            'genre' => 'sometimes|string|nullable',
            'person_in_charge' => 'sometimes|string|nullable',
            'tel' => ['sometimes', 'nullable', new JapanesePhone],
            'address' => 'sometimes|string|nullable',
            'post_code' => ['sometimes', 'nullable', 'regex:/^\d{3}-\d{4}$/'],
            'fax_number' => ['sometimes', 'nullable', new JapanesePhone],
            'e_mail' => ['sometimes', 'nullable', 'email'],
            'homepage' => ['sometimes', 'nullable', 'url'],
            'logo' => ['sometimes', 'file', 'mimes:jpeg,png', 'max:2048'],
            'support_mail' => ['sometimes', 'nullable', 'email'],
            'note' => 'sometimes|string|nullable',
            'per_page' => 'nullable|integer|min:1|max:100',
            'dashboard_cut_off_day' => 'nullable|integer|min:1|max:27',
        ];
    }

    /**
     * getDestroyRules
     *
     * Validation rules for deleting a client record.
     *
     * @return array<string, mixed>
     */
    private function getDestroyRules()
    {
        return [
            // Add any specific validation rules for delete if needed
        ];
    }

    private function getRentalSettingsRules()
    {
        return [
            'enable_rental_system' => ['sometimes', 'boolean'],
            'rental_lead_time_default' => ['sometimes', 'integer', 'min:0'],
            'rental_lead_time_buffer' => ['sometimes', 'integer', 'min:0'],
            'rental_delivery_days' => ['sometimes', 'array'],
            'lead_time_rules' => ['sometimes', 'array'],
            'default_lead_time_rule' => ['sometimes', 'nullable', 'string'],
        ];
    }

    /**
     * Validation rules for setting order statuses/columns (all optional).
     *
     * @return array<string, mixed>
     */
    private function getSetOrderStatusRules()
    {
        return [
            // integers (optional, may be null)

            'order_table_list' => ['sometimes', 'nullable', 'array'],
            'order_product_table_list' => ['sometimes', 'nullable', 'array'],
            'product_table_list' => ['sometimes', 'nullable', 'array'],
            'invoice_template' => ['sometimes', 'nullable'],
        ];
    }

    /**
     * failedValidation
     *
     * Handle validation failure by formatting the error messages and throwing an HTTP response exception.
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
     * failedAuthorization
     *
     * Handle authorization failure by throwing a forbidden response.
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
     * attributes
     *
     * Provide human-readable attribute names for error messages.
     *
     * @return array<string, string>
     */
    public function attributes()
    {
        return [
            'client_name' => '店舗名',
            'kana' => 'カナ',
            'genre' => 'ジャンル',
            'person_in_charge' => '担当者',
            'tel' => '電話番号',
            'address' => '住所',
            'post_code' => '郵便番号',
            'fax_number' => 'FAX番号',
            'e_mail' => 'メールアドレス',
            'homepage' => 'ホームページ',
            'logo' => 'ロゴ画像',
            'support_mail' => 'サポート用メールアドレス',
            'note' => '備考',
            'status_id' => '発注ステータス',
            'order_table_list' => '発注リスト列',
            'order_product_table_list' => '発注詳細商品リスト',
            'product_table_list' => '商品リスト',
            'dashboard_cut_off_day' => 'ダッシュボードの締め日',
        ];
    }

    /**
     * messages
     *
     * Provide custom error messages for validation failures.
     *
     * @return array<string, string>
     */
    public function messages()
    {
        return [
            'client_name.required' => ':attributeは必須項目です。',
            'client_name.string' => ':attributeは文字列で入力してください。',
            'client_name.max' => ':attributeは:max文字以内で入力してください。',

            'kana.string' => ':attributeは文字列で入力してください。',
            'genre.string' => ':attributeは文字列で入力してください。',
            'person_in_charge.string' => ':attributeは文字列で入力してください。',
            'address.string' => ':attributeは文字列で入力してください。',
            'note.string' => ':attributeは文字列で入力してください。',

            'post_code.regex' => ':attributeの形式が正しくありません。（例：123-4567）',
            'post_code.max' => ':attributeは:max文字以内で入力してください。',

            'e_mail.email' => ':attributeの形式が正しくありません。',
            'support_mail.email' => ':attributeの形式が正しくありません。',

            'homepage.url' => ':attributeのURL形式が正しくありません。',

            'logo.required' => ':attributeは必須です。',
            'logo.file' => ':attributeはファイルである必要があります。',
            'logo.mimes' => ':attributeは:values形式（jpeg, png）でアップロードしてください。',
            'logo.max' => ':attributeのファイルサイズは:maxKB以下にしてください。',
            '*.required' => ':attributeが未選択です。',
            '*.integer' => ':attributeは数値で入力してください。',
            '*.different' => '同じ:attributeは選択できません。',

            'order_table_list.array' => ':attributeは配列で指定してください。',
            'order_table_list.min' => ':attributeは1つ以上選択してください。',
            'order_table_list.*.in' => ':attributeに許可されていない列が含まれています。',
            'order_table_list.*.distinct' => ':attributeに重複があります。',

            'order_product_table_list.array' => ':attributeは配列で指定してください。',
            'order_product_table_list.min' => ':attributeは1つ以上選択してください。',
            'order_product_table_list.*.in' => ':attributeに許可されていない列が含まれています。',
            'order_product_table_list.*.distinct' => ':attributeに重複があります。',

            'product_table_list.array' => ':attributeは配列で指定してください。',
            'product_table_list.min' => ':attributeは1つ以上選択してください。',
            'product_table_list.*.in' => ':attributeに許可されていない列が含まれています。',
            'product_table_list.*.distinct' => ':attributeに重複があります。',
        ];
    }

    /**
     * prepareForValidation
     *
     * Preprocess data before running validation rules.
     *
     * @return void
     */
    protected function prepareForValidation()
    {
        if ($this->route()?->getName() !== 'tenant.api.client.set_order_status') {
            return;
        }

        $toNullOrInt = static function ($v) {
            if ($v === '' || $v === null) {
                return null;
            }
            if (is_numeric($v)) {
                return (int) $v;
            }

            return $v; // let validator catch non-numeric
        };

        $intKeys = [];

        $merged = [];
        foreach ($intKeys as $k) {
            if ($this->has($k)) {
                $merged[$k] = $toNullOrInt($this->input($k));
            }
        }

        $cols = $this->input('order_table_list', null);
        if ($this->has('order_table_list')) {
            $merged['order_table_list'] = is_array($cols)
              ? collect($cols)
                  ->map(fn ($v) => is_string($v) ? trim($v) : $v)
                  ->filter(fn ($v) => $v !== null && $v !== '')
                  ->unique()
                  ->values()
                  ->all()
              : null;
        }

        $cols = $this->input('order_product_table_list', null);
        if ($this->has('order_product_table_list')) {
            $merged['order_product_table_list'] = is_array($cols)
              ? collect($cols)
                  ->map(fn ($v) => is_string($v) ? trim($v) : $v)
                  ->filter(fn ($v) => $v !== null && $v !== '')
                  ->unique()
                  ->values()
                  ->all()
              : null;
        }

        $cols = $this->input('product_table_list', null);
        if ($this->has('product_table_list')) {
            $merged['product_table_list'] = is_array($cols)
              ? collect($cols)
                  ->map(fn ($v) => is_string($v) ? trim($v) : $v)
                  ->filter(fn ($v) => $v !== null && $v !== '')
                  ->unique()
                  ->values()
                  ->all()
              : null;
        }
        $this->merge($merged);
    }
}
