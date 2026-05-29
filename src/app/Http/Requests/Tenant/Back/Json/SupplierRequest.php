<?php

namespace App\Http\Requests\Tenant\Back\Json;

use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\Supplier;
use Exception;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Response;

/**
 * Class SupplierRequest
 * Handles validation logic for supplier-related API operations,
 * including listing, creation, updates, deletion, and CSV import.
 */
class SupplierRequest extends BaseJsonFormRequest
{
    use UtalityTraits;

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool True if authorized, false otherwise.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Define validation rules based on the current route action.
     *
     * @return array<string, mixed> An array of validation rules.
     */
    public function rules()
    {
        // Get the current route name
        $routeName = $this->route()->getName();
        // Define rules based on the route/action
        switch ($routeName) {
            case 'tenant.api.suppliers.index':
                return $this->getIndexRules();

            case 'tenant.api.suppliers.store':
                return $this->getStoreRules();

            case 'tenant.api.suppliers.update':
                return $this->getUpdateRules();

            case 'tenant.api.suppliers.destroy':
                return $this->getDestroyRules();

            case 'tenant.api.suppliers.import':
                return $this->getImportRules();

            case 'tenant.api.suppliers.honbu-parents':
                return $this->getHonbuParentsRules();

            default:
                return [];
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function getHonbuParentsRules()
    {
        return [
            'exclude_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $name = $this->route()?->getName();
            if (! in_array($name, ['tenant.api.suppliers.store', 'tenant.api.suppliers.update'], true)) {
                return;
            }

            $types = $this->input('category_types', []);
            if (! is_array($types)) {
                return;
            }

            $hasEigyoubu = in_array(Supplier::CATEGORY_EIGYOUBU, $types, true);
            $linkedRaw = $this->input('linked_honbu_supplier_ids', []);
            $linked = is_array($linkedRaw)
                ? array_values(array_unique(array_filter(array_map('intval', $linkedRaw), static fn ($id) => $id > 0)))
                : [];

            if ($hasEigyoubu && $linked === []) {
                $v->errors()->add(
                    'linked_honbu_supplier_ids',
                    '営業部を選んだ場合は、本部のサプライヤーを1件以上選択してください。',
                );

                return;
            }

            if ($hasEigyoubu && $linked !== []) {
                $validCount = Supplier::active()
                    ->whereIn('supplier_id', $linked)
                    ->honbuParentSuppliers()
                    ->count();
                if ($validCount !== count($linked)) {
                    $v->errors()->add(
                        'linked_honbu_supplier_ids',
                        '選択できるのは「本部」のサプライヤー（営業部を含まない区分）のみです。',
                    );
                }
            }
        });
    }

    /**
     * Validation rules for importing supplier data via CSV.
     *
     * @return array<string, mixed> An array of import validation rules.
     */
    private function getImportRules()
    {
        return [
            'import_supplier' => 'required|file|mimes:csv|max:302400', // 300MB in kilobytes
        ];
    }

    /**
     * Validation rules for listing suppliers.
     *
     * @return array<string, mixed> An array of search and pagination rules.
     */
    private function getIndexRules()
    {
        return [
            'search' => 'nullable|string|max:255',
            'page' => 'sometimes|integer|min:1',
            // //'per_page' => 'sometimes|integer|min:1',
            'sort_by' => 'nullable|string|in:created_at,updated_at',
            'sort_order' => 'sometimes|string|in:asc,desc',
        ];
    }

    /**
     * Validation rules for creating a new supplier.
     *
     * @return array<string, mixed> An array of rules for supplier creation.
     */
    private function getStoreRules()
    {
        return [
            'supplier_name' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:255'],
            'category_types' => ['nullable', 'array', 'min:1'],
            'category_types.*' => ['required', 'string', 'in:honbu,eigyoubu'],
            'linked_honbu_supplier_ids' => ['nullable', 'array'],
            'linked_honbu_supplier_ids.*' => ['integer', 'exists:supplier,supplier_id'],
        ];
    }

    /**
     * Validation rules for updating a supplier.
     *
     * @return array<string, mixed> An array of rules for supplier updates.
     */
    private function getUpdateRules()
    {
        return [
            'supplier_name' => ['sometimes', 'required', 'max:255'],
            'note' => ['nullable', 'string', 'max:255'],
            'category_types' => ['nullable', 'array', 'min:1'],
            'category_types.*' => ['required', 'string', 'in:honbu,eigyoubu'],
            'linked_honbu_supplier_ids' => ['nullable', 'array'],
            'linked_honbu_supplier_ids.*' => ['integer', 'exists:supplier,supplier_id'],
        ];
    }

    /**
     * Validation rules for deleting a supplier.
     *
     * @return array<string, mixed> An array of rules for supplier deletion.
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
     * @param  Validator  $validator  The validator instance.
     *
     * @throws HttpResponseException If validation fails.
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
     * Handle unauthorized access.
     *
     * @throws HttpResponseException If user is not authorized.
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
     * Customize attribute names for error messages.
     *
     * @return array<string, string> Custom attribute translations.
     */
    public function attributes()
    {
        return [
            'supplier_name' => '業者名',
            'category_types' => '区分',
            'linked_honbu_supplier_ids' => '紐付け本部',
            'del_flag' => '削除フラグ',
            'created_at' => '作成日',
            'updated_at' => '更新日',
        ];
    }

    /**
     * Customize validation error messages.
     *
     * @return array<string, string> Custom error messages for validation.
     */
    public function messages()
    {
        return [
            'supplier_name.required' => '業者名を入力してください。',
            'supplier_name.string' => '配送業者IDは文字列でなければなりません。',
            'import_supplier.required' => 'CSVファイルをアップロードしてください。',
            'import_supplier.file' => 'アップロードされたファイルが無効です。',
            'import_supplier.mimes' => 'ファイルのフォーマットエラーです。',
            'import_supplier.max' => 'CSVファイルサイズは300MB以下にしてください。',
        ];
    }

    /**
     * Optional preprocessing before validation.
     *
     * @return void
     */
    protected function prepareForValidation()
    {
        if ($this->routeIs('tenant.api.suppliers.store')) {
            if (! $this->has('category_types')
                || $this->input('category_types') === null
                || $this->input('category_types') === []) {
                $this->merge(['category_types' => [Supplier::CATEGORY_HONBU]]);
            }
        }
    }
}
