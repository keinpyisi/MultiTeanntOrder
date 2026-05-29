<?php

namespace App\Http\Requests\Tenant\Back\Json;

use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\City;
use App\Models\Tenant\Back\Prefecture;
use Exception;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * PostingAreaRequest handles the validation logic for managing posting area
 * records within the tenant's back-end JSON API. It includes logic for
 * creating, updating, listing, destroying, and importing posting area data.
 *
 * @uses \Illuminate\Foundation\Http\FormRequest
 * @uses \App\Http\Traits\UtalityTraits
 */
class PostingAreaRequest extends BaseJsonFormRequest
{
    use UtalityTraits;

    /**
     * Authorize all incoming requests.
     *
     * Always returns true; specific route-level permissions should be handled elsewhere.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Determine the applicable validation rules based on the route name.
     *
     * Dynamically selects the appropriate rule set for index, store, update, destroy, or import.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        // Get the current route name
        $routeName = $this->route()->getName();
        // Define rules based on the route/action
        switch ($routeName) {
            case 'tenant.api.posting_areas.index':
                return $this->getIndexRules();

            case 'tenant.api.posting_areas.store':
                return $this->getStoreRules();

            case 'tenant.api.posting_areas.update':
                return $this->getUpdateRules();

            case 'tenant.api.posting_areas.destroy':
                return $this->getDestroyRules();

            case 'tenant.api.posting_areas.import':
                return $this->getImportRules();

            default:
                return [];
        }
    }

    /**
     * Validation rules for importing posting area data from CSV files.
     *
     * Enforces file presence, format, and maximum size (300MB).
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
     * Validation rules for listing posting area entries.
     *
     * Supports optional filters including search terms, pagination, and sort preferences.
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
     * Validation rules for storing a new posting area.
     *
     * Validates required inputs such as area name, city association, household count, and unit price,
     * along with optional geolocation data.
     *
     * @return array<string, mixed>
     */
    private function getStoreRules()
    {
        return [
            'area_name' => 'required|string|max:255',
            'city_id' => ['sometimes', 'integer', Rule::exists(City::class, 'city_id')],
            'prefecture_id' => ['sometimes', 'integer', Rule::exists(Prefecture::class, 'prefecture_id')],

            'household_count' => 'required|integer',
            'latitude' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
            'posting_unit_price' => 'required|integer',
        ];
    }

    /**
     * Validation rules for updating an existing posting area.
     *
     * Allows partial updates while ensuring valid data types and ranges.
     *
     * @return array<string, mixed>
     */
    private function getUpdateRules()
    {
        return [
            'area_name' => 'sometimes|string|max:255',
            'city_id' => ['sometimes', 'integer', Rule::exists(City::class, 'city_id')],
            'prefecture_id' => ['sometimes', 'integer', Rule::exists(Prefecture::class, 'prefecture_id')],
            'household_count' => 'sometimes|integer|min:0',
            'latitude' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
            'posting_unit_price' => 'sometimes|integer|min:0',
        ];
    }

    /**
     * Validation rules for deleting a posting area.
     *
     * Currently empty but reserved for future extension (e.g., integrity checks).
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
     * Converts the error bag into a structured JSON response and throws a 422 exception.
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
     * Returns a JSON response with a 403 Forbidden status.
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
     * Provide human-readable or localized field labels for validation errors.
     *
     * @return array<string, string> Custom attribute names for frontend display.
     */
    public function attributes()
    {
        return [
            'area_name' => 'ポスティングエリア名',
            'city_id' => '都道府県ID',
            'city_name' => '都道府県名',
            'prefecture_id' => '市区町村ID',
            'prefecture_name' => '市区町村名',
            'household_count' => '世帯数',
            'latitude' => '緯度',
            'longitude' => '経度',
            'posting_unit_price' => 'ポスティング単価',
            'store_id' => '店舗',
            'order_id' => '発注情報',
        ];
    }

    /**
     * Define custom error messages for validation rule failures.
     *
     * Improves user clarity and supports localization (Japanese).
     *
     * @return array<string, string>
     */
    public function messages()
    {
        return [
            'area_name.required' => 'ポスティングエリア名を入力してください。',
            'area_name.string' => 'ポスティングエリア名は文字列で入力してください。',
            'area_name.max' => 'ポスティングエリア名は255文字以内で入力してください。',

            'city_id.required' => '都道府県を選択してください。',
            'city_id.integer' => '都道府県の値が不正です。',
            'city_id.exists' => '選択された都道府県が無効です。',
            'city_name.required' => '都道府県名を入力してください。',

            'prefecture_id.required' => '市区町村を選択してください。',
            'prefecture_id.integer' => '市区町村の値が不正です。',
            'prefecture_id.exists' => '選択された市区町村が無効です。',
            'prefecture_name.required' => '市区町村名を入力してください。',

            'household_count.required' => '世帯数を入力してください。',
            'household_count.integer' => '世帯数は整数で入力してください。',

            'latitude.numeric' => '緯度は数値で入力してください。',
            'latitude.between' => '緯度は-90から90の範囲で入力してください。',

            'longitude.numeric' => '経度は数値で入力してください。',
            'longitude.between' => '経度は-180から180の範囲で入力してください。',

            'posting_unit_price.required' => 'ポスティング単価を入力してください。',
            'posting_unit_price.integer' => 'ポスティング単価は整数で入力してください。',

            'store_id.required' => '店舗を選択してください。',
            'store_id.integer' => '店舗の値が不正です。',
            'store_id.exists' => '選択された店舗が無効です。',

            'order_id.required' => '発注情報を選択してください。',
            'order_id.integer' => '発注情報の値が不正です。',
            'order_id.exists' => '選択された発注情報が無効です。',
            'import.required' => 'CSVファイルをアップロードしてください。',
            'import.file' => 'アップロードされたファイルが無効です。',
            'import.mimes' => 'ファイルのフォーマットエラーです。',
            'import.max' => 'ファイルサイズが大きすぎます。アップロード可能なファイルサイズは、1ファイルあたり300MB以下です。',
        ];
    }

    /**
     * Hook for pre-processing or transforming request input before validation.
     *
     * Currently unused but may be customized as needed.
     */
    protected function prepareForValidation()
    {
        // choose the sentinel default you want when user leaves them blank
        $DEFAULT_LAT = 0.0;
        $DEFAULT_LNG = 0.0;

        $toNullOrFloat = function ($v) {
            if ($v === '' || $v === null) {
                return null;
            }
            if (is_string($v) && strtolower($v) === 'null') {
                return null;
            }

            return is_numeric($v) ? (float) $v : $v;
        };
        $toNullOrInt = function ($v) {
            if ($v === '' || $v === null) {
                return null;
            }
            if (is_string($v) && strtolower($v) === 'null') {
                return null;
            }

            return is_numeric($v) ? (int) $v : $v;
        };

        $lat = $toNullOrFloat($this->input('latitude'));
        $lng = $toNullOrFloat($this->input('longitude'));

        // Fallback only if null (schema requires NOT NULL)
        if ($lat === null) {
            $lat = $DEFAULT_LAT;
        }
        if ($lng === null) {
            $lng = $DEFAULT_LNG;
        }

        $this->merge([
            'latitude' => $lat,
            'longitude' => $lng,
            'household_count' => $toNullOrInt($this->input('household_count')),
            'posting_unit_price' => $toNullOrInt($this->input('posting_unit_price')),
            'city_id' => $toNullOrInt($this->input('city_id')),
            'prefecture_id' => $toNullOrInt($this->input('prefecture_id')),
        ]);
    }
}
