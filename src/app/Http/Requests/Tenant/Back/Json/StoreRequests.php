<?php

namespace App\Http\Requests\Tenant\Back\Json;

use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\Store;
use App\Models\Tenant\Back\StoreArea;
use App\Models\Tenant\Back\StoreGroup;
use Exception;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class StoreRequests extends BaseJsonFormRequest
{
    use UtalityTraits;

    public function authorize(): bool
    {
        return true;
    }

    public function rules()
    {
        $route = $this->route();
        $routeName = $route ? $route->getName() : null;

        switch ($routeName) {
            case 'tenant.api.stores.index':
                return $this->getIndexRules();

            case 'tenant.api.stores.store':
                return $this->getStoreRules();

            case 'tenant.api.stores.update':
                $storeId = (int) ($this->route('store') ?? $this->route('id'));

                return $this->getUpdateRules($storeId);

            case 'tenant.api.stores.destroy':
                return $this->getDestroyRules();

                // store client-defined values
            case 'tenant.api.stores_defined.index':
                return $this->getDefinedIndexRules();
            case 'tenant.api.stores_defined.store':
                return $this->getDefinedStoreRules();
            case 'tenant.api.stores_defined.update':
                return $this->getDefinedUpdateRules();
            case 'tenant.api.stores_defined.destroy':
                return $this->getDefinedDestroyRules();

                // user ↔ store attach/detach/approve
            case 'tenant.api.stores_user.store':
                return $this->getUserStoreRules();
            case 'tenant.api.stores_user.destroy':
                return $this->getUserDestroyRules();
            case 'tenant.api.stores_approve.store':
                return $this->getApproveStoreRules();
            case 'tenant.api.stores_approve.destroy':
                return $this->getApproveDestroyRules();

                // posting area ↔ store attach/detach (FIXED mapping)
            case 'tenant.api.stores_posting.store':
                return $this->getPostingStoreRules();
            case 'tenant.api.stores_posting.destroy':
                return $this->getPostingDestroyRules();

                // CSV imports
            case 'tenant.api.stores.import':
                return $this->getStoreImportRules();

            default:
                return [];
        }
    }

    /** ---- Rules ---- */
    private function getStoreImportRules(): array
    {
        // 300 MB = 300 * 1024 KB = 307200; keep 302400 if that’s your policy
        return [
            'import' => 'required|file|mimes:csv|max:302400',
        ];
    }

    // If you have a dedicated area import route, map it to this:
    private function getAreaImportRules(): array
    {
        return [
            'import' => 'required|file|mimes:csv,txt|max:302400',
        ];
    }

    private function getIndexRules(): array
    {
        return [
            'search' => 'nullable|string|max:255',
            'store_area_id' => 'nullable|integer|exists:store_area,store_area_id',
            'prefecture_id' => 'nullable|integer|exists:prefecture,prefecture_id',
            'city_id' => 'nullable|integer|exists:city,city_id',
            'page' => 'sometimes|integer|min:1',
            // //'per_page' => 'sometimes|integer|min:1',
            'sort_by' => 'nullable|string|in:store_cd,store_name,created_at,updated_at',
            'sort_order' => 'sometimes|string|in:asc,desc',
        ];
    }

    private function getStoreRules(): array
    {
        return [
            'store_cd' => [
                'required',
                'string',
                Rule::unique('store', 'store_cd')->where(fn ($query) => $query->where('del_flag', Store::STATUS_ACTIVE)),
            ],
            'store_name' => 'required|string|max:255',
            'store_official_name' => 'required|string|max:255',
            'postal_code' => 'required|string|regex:/^\d{3}-?\d{4}$/',
            'prefecture_name' => ['required', 'string'],
            'city_name' => ['nullable', 'string'],
            'address' => 'required|string|max:255',
            'latitude' => 'sometimes|numeric|between:-90,90',
            'longitude' => 'sometimes|numeric|between:-180,180',
            'phone_no' => [
                'nullable',
                'string',
                'regex:/^[0-9-]+$/',
                function ($attribute, $value, $fail) {
                    $cleaned = str_replace('-', '', (string) $value);
                    if (strlen($cleaned) < 10 || strlen($cleaned) > 11) {
                        $fail('The phone number must be 10-11 digits.');
                    }
                },
            ],
            'store_main_category_prices' => 'nullable|array',
            'store_main_category_prices.*.product_main_category_id' => ['required_with:store_main_category_prices', 'integer', Rule::exists('product_main_categories', 'id')],
            'store_main_category_prices.*.year_month' => 'required_with:store_main_category_prices.*.product_main_category_id|string|regex:/^\d{4}-\d{2}$/',
            'store_main_category_prices.*.price' => 'required_with:store_main_category_prices.*.product_main_category_id|integer|min:0',
            'store_delivery_price' => 'required|numeric|min:0',
            'store_group_id' => ['nullable', 'integer', Rule::exists(StoreGroup::class, 'store_group_id')],
            'store_area_id' => ['required', 'integer', Rule::exists(StoreArea::class, 'store_area_id')],
        ];
    }

    private function getUpdateRules(?int $id = null): array
    {
        $id = $id ?? $this->resolveStoreId();

        return [
            'store_cd' => [
                'sometimes', 'string',
                Rule::unique('store', 'store_cd')
                    ->ignore($id, 'store_id')
                    ->where(fn ($query) => $query->where('del_flag', Store::STATUS_ACTIVE)),
            ],
            'store_name' => 'sometimes|string|max:255',
            'store_official_name' => 'sometimes|string|max:255',
            'store_area_id' => ['sometimes', 'integer', Rule::exists(StoreArea::class, 'store_area_id')],
            'postal_code' => 'sometimes|string|regex:/^\d{3}-?\d{4}$/',
            'prefecture_name' => ['sometimes', 'string'], // was incorrectly required
            'city_name' => ['nullable', 'sometimes', 'string'], // was incorrectly required
            'address' => 'sometimes|string|max:255',
            'latitude' => 'sometimes|numeric|between:-90,90',
            'longitude' => 'sometimes|numeric|between:-180,180',
            'phone_no' => [
                'nullable',
                'string',
                'regex:/^[0-9-]+$/',
                function ($attribute, $value, $fail) {
                    $cleaned = str_replace('-', '', (string) $value);
                    if (strlen($cleaned) < 10 || strlen($cleaned) > 11) {
                        $fail('The phone number must be 10-11 digits.');
                    }
                },
            ],
            'store_main_category_prices' => 'nullable|array',
            'store_main_category_prices.*.product_main_category_id' => ['sometimes', 'integer', Rule::exists('product_main_categories', 'id')],
            'store_main_category_prices.*.year_month' => 'sometimes|string|regex:/^\d{4}-\d{2}$/',
            'store_main_category_prices.*.price' => 'sometimes|integer|min:0',
            'store_delivery_price' => 'sometimes|numeric|min:0',
            'store_group_id' => ['nullable', 'integer', Rule::exists(StoreGroup::class, 'store_group_id')],
        ];
    }

    private function getDestroyRules(): array
    {
        return [];
    }

    private function getDefinedIndexRules(): array
    {
        return [
            'search' => 'nullable|string|max:255',
            'store_id' => 'nullable|integer|exists:store,store_id',
            'page' => 'sometimes|integer|min:1',
            // //'per_page' => 'sometimes|integer|min:1',
            'sort_by' => 'nullable|string|in:store_cd,store_name,created_at,updated_at',
            'sort_order' => 'sometimes|string|in:asc,desc',
        ];
    }

    private function getDefinedStoreRules(): array
    {
        return [];
    }

    private function getDefinedUpdateRules(): array
    {
        return [];
    }

    private function getDefinedDestroyRules(): array
    {
        return [];
    }

    private function getUserStoreRules(): array
    {
        return [
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')],
        ];
    }

    private function getUserDestroyRules(): array
    {
        return [];
    }

    private function getApproveStoreRules(): array
    {
        return [
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')], // FIX: integer (not string)
        ];
    }

    private function getApproveDestroyRules(): array
    {
        return [];
    }

    private function getPostingStoreRules(): array
    {
        return [
            'posting_area_id' => ['required', 'integer', Rule::exists('posting_area', 'posting_area_id')],
        ];
    }

    private function getPostingDestroyRules(): array
    {
        return [];
    }

    /** ---- Failure hooks ---- */
    protected function failedValidation(Validator $validator)
    {
        $errors = $validator->errors();

        $formattedErrors = [];
        foreach ($errors->messages() as $field => $messages) {
            $formattedErrors[$field] = [
                'field' => $field,
                'message' => $messages[0],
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
            ),
        );
    }

    public function attributes(): array
    {
        return [
            'store_id' => '店舗ID',
            'store_cd' => '店舗コード',
            'store_name' => '店舗名',
            'store_official_name' => '店舗正式名称',
            'store_area_id' => '店舗エリア',
            'postal_code' => '郵便番号',
            'prefecture_id' => '都道府県',
            'city_id' => '市区町村',
            'address' => '住所',
            'latitude' => '緯度',
            'longitude' => '経度',
            'phone_no' => '電話番号',
            'store_main_category_prices' => 'メインカテゴリ別予算',
            'store_main_category_prices.*.product_main_category_id' => 'メインカテゴリ',
            'store_main_category_prices.*.year_month' => '年月',
            'store_main_category_prices.*.price' => '予算（月額）',
            'store_hours' => '営業時間',
            'store_delivery_price' => '配送料金',
            'store_client_define_id' => 'クライエントデファインド店舗ID',
            'user_id' => 'ユーザーID',
            'posting_area_id' => 'ポスティングエリアID',
            'city_name' => '市区町村',
            'prefecture_name' => '都道府県名',
            'store_group_id' => '店舗グループ',
            'import' => 'インポートファイル',
        ];
    }

    public function messages(): array
    {
        return [
            'store_id.required' => '店舗IDを入力してください。',
            'store_id.unique' => 'この店舗IDは既に使用されています。',
            'store_cd.required' => '店舗コードを入力してください。',
            'store_cd.unique' => 'この店舗コードは既に使用されています。',
            'store_name.required' => '店舗名を入力してください。',
            'city_name.required' => '市区町村名を入力してください。',
            'store_official_name.required' => '店舗正式名称を入力してください。',
            'store_area_id.required' => '店舗エリアを選択してください。',
            'store_area_id.exists' => '選択された店舗エリアが無効です。',
            'postal_code.required' => '郵便番号を入力してください。',
            'postal_code.regex' => '郵便番号の形式が正しくありません。',
            'prefecture_id.required' => '都道府県を選択してください。',
            'prefecture_id.exists' => '選択された都道府県が無効です。',
            'city_id.required' => '市区町村を選択してください。',
            'city_id.exists' => '選択された市区町村が無効です。',
            'address.required' => '住所を入力してください。',
            'latitude.required' => '緯度を入力してください。',
            'latitude.between' => '緯度は-90から90の間で入力してください。',
            'longitude.required' => '経度を入力してください。',
            'longitude.between' => '経度は-180から180の間で入力してください。',
            'phone_no.required' => '電話番号を入力してください。',
            'phone_no.regex' => '電話番号の形式が正しくありません。',
            'store_main_category_prices.*.product_main_category_id.required_with' => 'メインカテゴリを選択してください。',
            'store_main_category_prices.*.year_month.required_with' => '年月を入力してください。',
            'store_main_category_prices.*.year_month.regex' => '年月の形式が正しくありません(YYYY-MM)。',
            'store_main_category_prices.*.price.required_with' => '予算を入力してください。',
            'store_main_category_prices.*.price.min' => '予算は0以上で入力してください。',
            'store_hours.required' => '営業時間を入力してください。',
            'store_delivery_price.required' => '配送料金を入力してください。',
            'store_delivery_price.numeric' => '配送料金は数値で入力してください。',
            'store_client_define_id.required' => 'クライエントデファインド店舗IDを入力してください。',
            'store_client_define_id.unique' => 'このクライエントデファインド店舗IDは既に使用されています。',
            'user_id.required' => 'ユーザーIDを入力してください。',
            'posting_area_id.required' => 'ポスティングエリアIDを入力してください。',
            'import.required' => 'CSVファイルをアップロードしてください。',
            'import.file' => 'アップロードされたファイルが無効です。',
            'import.mimes' => 'ファイルのフォーマットエラーです。',
            'import.max' => 'ファイルサイズが大きすぎます。アップロード可能なファイルサイズは、1ファイルあたり300MB以下です。',
            'store_group_id.integer' => '店舗グループは整数でなければなりません。',
            'store_group_id.exists' => '選択された店舗グループが無効です。',
        ];
    }

    protected function prepareForValidation()
    {
        // space for input normalization if needed
        $sid = $this->resolveStoreId();
        if ($sid !== null && ! $this->has('store_id')) {
            $this->merge(['store_id' => $sid]);
        }
    }

    /**
     * Resolve store_id from:
     * - route('store') which may be a Store model or numeric ID
     * - route('id')
     * - input('store_id') or input('store')
     */
    protected function resolveStoreId(): ?int
    {
        if ($s = $this->route('store')) {
            return $s instanceof Store ? $s->getKey() : (is_numeric($s) ? (int) $s : null);
        }
        if ($id = $this->route('id')) {
            return is_numeric($id) ? (int) $id : null;
        }
        $id = $this->input('store_id') ?? $this->input('store');

        return is_numeric($id) ? (int) $id : null;
    }
}
