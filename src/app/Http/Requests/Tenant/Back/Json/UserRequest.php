<?php

namespace App\Http\Requests\Tenant\Back\Json;

use App\Http\Traits\UtalityTraits;
use Exception;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * Class UserRequest
 *
 * Handles validation logic for user-related actions including list, create, update, delete, and import.
 */
class UserRequest extends BaseJsonFormRequest
{
    use UtalityTraits;

    /**
     * authorize
     *
     * Check if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * rules
     *
     * Get the validation rules based on the current route name.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        // Get the current route name
        $routeName = $this->route()->getName();
        // Define rules based on the route/action
        switch ($routeName) {
            case 'tenant.api.users.index':
                return $this->getIndexRules();

            case 'tenant.api.users.store':
                return $this->getStoreRules();

            case 'tenant.api.users.update':
                return $this->getUpdateRules();

            case 'tenant.api.users.destroy':
                return $this->getDestroyRules();

            case 'tenant.api.users.import':
                return $this->getImportRules();

            default:
                return [];
        }
    }

    /**
     * getImportRules
     *
     * Validation rules for importing users via CSV.
     *
     * @return array<string, mixed>
     */
    private function getImportRules()
    {
        return [
            'import' => 'required_without:upload_key|file|mimes:csv|max:302400',
            'upload_key' => 'required_without:import|string',
            'step' => 'nullable|integer',
            'dry_run' => 'nullable',
        ];
    }

    /**
     * getIndexRules
     *
     * Validation rules for listing users.
     *
     * @return array<string, mixed>
     */
    private function getIndexRules()
    {
        return [
            'keyword' => 'nullable|string|max:255',
            'role' => 'nullable',
            'permission' => 'nullable',
            'store' => 'nullable',
            'supplier_id' => 'nullable',
            'parent_main_category_id' => 'sometimes|nullable|integer|min:1',
            'main_category_id' => 'sometimes|nullable|integer|min:1',
            'main_form_id' => 'sometimes|nullable|integer|min:1',
            'page' => 'sometimes|integer|min:1',
            // 'per_page' => 'sometimes|integer|min:1',
            'sort_by' => 'nullable|string|in:store_cd,store_name,created_at,updated_at',
            'sort_order' => 'sometimes|string|in:asc,desc',
        ];
    }

    /**
     * getStoreRules
     *
     * Validation rules for storing a new user.
     *
     * @return array<string, mixed>
     */
    private function getStoreRules()
    {
        return [
            'user_login_id' => [
                'required',
                'string',
                'max:255',
                'unique:users,login_id', // テーブル名とカラム名を指定
                'regex:/^[a-zA-Z0-9._-]+$/', // 許可する文字を制限
            ],
            'user_name' => [
                'required',
                'string',
                'max:255',
                'not_regex:/[<>{}[\]\/]/', // 特殊文字を禁止
            ],
            'password' => [
                'required',
                'string',
                'min:8',
                'max:100',
                // 'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/',
                // 'confirmed', // password_confirmationフィールドとの一致を確認
            ],
            'note' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
                'not_regex:/[<>{}[\]\/]/', // 特殊文字を禁止
            ],
            'email' => ['sometimes', 'nullable', 'string', 'email', 'max:255', Rule::unique('users', 'email')],

            'supplier_id' => ['sometimes', 'nullable', 'integer'],
            'role_id' => ['required', 'integer'],
            'dept_id' => ['sometimes', 'nullable'],
            'product_main_category_id' => ['sometimes', 'nullable'],
            'dynamic_form_main_category_id' => ['sometimes', 'nullable'],
            'store_id' => ['sometimes', 'nullable'],
            'store_group_id' => ['sometimes', 'nullable'],
            'user_area_id' => ['sometimes', 'nullable'],
            'teams_guid' => ['sometimes', 'nullable', 'string'],
            'teams_channel_id' => ['sometimes', 'nullable', 'string'],
            'zooms_webhook_url' => ['sometimes', 'nullable', 'string'],
            'zooms_token_code' => ['sometimes', 'nullable', 'string'],
        ];
    }

    /**
     * getUpdateRules
     *
     * Validation rules for updating an existing user.
     *
     * @return array<string, mixed>
     */
    private function getUpdateRules()
    {
        $email = $this->input('email');

        return [
            'user_name' => [
                'sometimes',
                'string',
                'max:255',
                'not_regex:/[<>{}[\]\/]/', // 特殊文字を禁止
            ],
            'password' => [
                'sometimes',
                'nullable',
                'string',
                'min:8',
                'max:100',
                // 'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/',
                // 'confirmed', // password_confirmationフィールドとの一致を確認
            ],
            'email' => [
                'sometimes',
                'nullable',
                'string',
                'email',
                'max:255',
                // No Rule::unique here
            ],
            'note' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
                'not_regex:/[<>{}[\]\/]/', // 特殊文字を禁止
            ],
            'supplier_id' => ['sometimes', 'nullable', 'integer'],
            'role_id' => ['sometimes', 'integer'],
            'dept_id' => ['sometimes', 'nullable'],
            'product_main_category_id' => ['sometimes', 'nullable'],
            'dynamic_form_main_category_id' => ['sometimes', 'nullable'],
            'store_id' => ['sometimes', 'nullable'],
            'store_group_id' => ['sometimes', 'nullable'],
            'user_area_id' => ['sometimes', 'nullable'],
            'teams_guid' => ['sometimes', 'nullable', 'string'],
            'teams_channel_id' => ['sometimes', 'nullable', 'string'],
            'zooms_webhook_url' => ['sometimes', 'nullable', 'string'],
            'zooms_token_code' => ['sometimes', 'nullable', 'string'],
        ];
    }

    /**
     * getDestroyRules
     *
     * Validation rules for deleting a user (if any).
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
     * failedValidation
     *
     * Handle a failed validation attempt.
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
     * Handle a failed authorization attempt.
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
     * Custom attribute names for error messages.
     *
     * @return array<string, string>
     */
    public function attributes()
    {
        return [
            'user_login_id' => 'ユーザーログインID',
            'user_name' => 'ユーザー名',
            'password' => 'パスワード',
            'note' => '備考',
            'supplier_id' => 'サプライヤー',
            'dept_id' => '担当部門',
            'role_id' => '権限',
        ];
    }

    /**
     * messages
     *
     * Custom error messages for validation failures.
     *
     * @return array<string, string>
     */
    public function messages()
    {
        return [
            'user_login_id.required' => 'ユーザーログインIDを入力してください。',
            'user_login_id.unique' => 'このログインIDは既に使用されています。',
            'user_login_id.regex' => 'ログインIDは英数字、ドット、アンダースコア、ハイフンのみ使用できます。',
            'user_login_id.string' => 'ユーザーログインIDは文字列でなければなりません。',
            'user_login_id.max' => 'ユーザーログインIDは255文字以内で入力してください。',
            'user_name.required' => 'ユーザー名を入力してください。',
            'user_name.string' => 'ユーザー名は文字列でなければなりません。',
            'user_name.max' => 'ユーザー名は255文字以内で入力してください。',
            'password.required' => 'パスワードを入力してください。',
            'password.string' => 'パスワードは文字列でなければなりません。',
            'password.min' => 'パスワードは8文字以上で入力してください。',
            'note.string' => '備考は文字列でなければなりません。',
            'note.max' => '備考は255文字以内で入力してください。',
            'supplier_id.integer' => 'サプライヤーは数字でなければなりません。',
            'dept_id.integer' => '担当部門は数字でなければなりません。',
            'import.required' => 'CSVファイルをアップロードしてください。',
            'import.file' => 'アップロードされたファイルが無効です。',
            'import.mimes' => 'ファイルのフォーマットエラーです。',
            'import.max' => 'ファイルサイズが大きすぎます。アップロード可能なファイルサイズは、1ファイルあたり300MB以下です。',
            'email.unique' => 'このメールアドレスは既に使用されています。',
            'role_id.required' => '権限を入力してください。',
        ];
    }

    /**
     * prepareForValidation
     *
     * Prepare the data before validation.
     *
     * @return void
     */
    protected function prepareForValidation() {}

    public function withValidator($validator)
    {
        // $validator->after(function ($validator) {
        //   if ($this->has('email')) {
        //     $email = $this->input('email');
        //     if($email === null || $email === '') {
        //       return; // Skip validation if email is not provided
        //     }
        //     $exists = \App\Models\Tenant\Back\User::where('email', $email)->exists();

        //     if ($exists) {
        //       $validator->errors()->add('email', 'このメールアドレスは既に使用されています。');
        //     }
        //   }
        // });
    }
}
