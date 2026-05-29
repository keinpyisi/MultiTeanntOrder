<?php

namespace App\Http\Requests\Tenant\Back\Json;

use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\Category;
use App\Models\Tenant\Back\ProductMainCategory;
use Exception;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class CategoryRequest extends BaseJsonFormRequest
{
    use UtalityTraits;

    public function authorize(): bool
    {
        return true;
    }

    public function rules()
    {
        $routeName = $this->route()->getName();
        switch ($routeName) {
            case 'tenant.api.categories.index':
                return $this->getIndexRules();
            case 'tenant.api.categories.store':
                return $this->getStoreRules();
            case 'tenant.api.categories.update':
                return $this->getUpdateRules();
            case 'tenant.api.categories.destroy':
                return $this->getDestroyRules();
            case 'tenant.api.categories.import':
                return $this->getImportRules();
            default:
                return [];
        }
    }

    private function getImportRules()
    {
        return [
            'import' => 'required|file|mimes:csv|max:302400', // 300MB
        ];
    }

    private function getIndexRules()
    {
        return [
            'search' => 'nullable|string|max:255',
            'page' => 'sometimes|integer|min:1',
            // //'per_page' => 'sometimes|integer|min:1',
            // 'sort_by' => 'nullable|string|in:created_at,updated_at',
            'sort_order' => 'sometimes|string|in:asc,desc',
        ];
    }

    private function getStoreRules()
    {
        return [
            'product_main_category_id' => [
                'required', // ← 必須にしたいなら 'required' に変更
                'integer',
                Rule::exists((new ProductMainCategory)->getTable(), 'id')->where(fn ($q) => $q->where('is_active', true)),
            ],
            'category_cd' => [
                'required',
                'string',
                'max:255',
                Rule::unique((new Category)->getTable(), 'category_cd')->where(
                    fn ($q) => $q->where('del_flag', Category::STATUS_ACTIVE),
                ),
            ],
            'category_name' => [
                'required',
                'string',
                'max:255',
                Rule::unique((new Category)->getTable(), 'category_name')->where(
                    fn ($q) => $q->where('del_flag', Category::STATUS_ACTIVE),
                ),
            ],
        ];
    }

    private function getUpdateRules()
    {
        $currentId = $this->resolveCategoryId();

        return [
            'product_main_category_id' => [
                'sometimes', // 更新時に送られてきたときだけチェック
                'nullable',
                'integer',
                Rule::exists((new ProductMainCategory)->getTable(), 'id')->where(fn ($q) => $q->where('is_active', true)),
            ],

            'category_cd' => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique((new Category)->getTable(), 'category_cd')
                    ->ignore($currentId, 'category_id')
                    ->where(fn ($q) => $q->where('del_flag', Category::STATUS_ACTIVE)),
            ],
            'category_name' => [
                'sometimes',
                'string',
                'max:255',
                // ※名前は一意にしない仕様ならこのuniqueは外したままでOK
                Rule::unique((new Category)->getTable(), 'category_name')
                    ->ignore($currentId, 'category_id')
                    ->where(fn ($q) => $q->where('del_flag', Category::STATUS_ACTIVE)),
            ],
        ];
    }

    protected function resolveCategoryId(): ?int
    {
        if ($cat = $this->route('category')) {
            return $cat instanceof Category ? $cat->getKey() : (is_numeric($cat) ? (int) $cat : null);
        }
        if ($id = $this->route('id')) {
            return is_numeric($id) ? (int) $id : null;
        }
        $id = $this->input('category_id') ?? $this->input('category');

        return is_numeric($id) ? (int) $id : null;
    }

    private function getDestroyRules()
    {
        return [];
    }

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
                ['status' => false, 'message' => '権限がありません。', 'errors' => null],
                Response::HTTP_FORBIDDEN,
            ),
        );
    }

    public function attributes()
    {
        return [
            'category_cd' => 'カテゴリーコード',
            'category_name' => 'カテゴリー名',
            'del_flag' => '削除フラグ',
            'created_at' => '作成日',
            'updated_at' => '更新日',
        ];
    }

    public function messages()
    {
        return [
            // category_cd
            'category_cd.required' => 'カテゴリーコードを入力してください。',
            'category_cd.string' => 'カテゴリーコードは文字列でなければなりません。',
            'category_cd.max' => 'カテゴリーコードは255文字以下で入力してください。',
            'category_cd.unique' => 'このカテゴリーコードは既に登録されています。',

            // category_name
            'category_name.required' => 'カテゴリー名を入力してください。',
            'category_name.string' => 'カテゴリー名は文字列でなければなりません。',
            'category_name.max' => 'カテゴリー名は255文字以下で入力してください。',
            'category_name.unique' => 'このカテゴリー名は既に登録されています。',

            // import
            'import.required' => 'CSVファイルをアップロードしてください。',
            'import.file' => 'アップロードされたファイルが無効です。',
            'import.mimes' => 'ファイルのフォーマットエラーです。',
            'import.max' => 'ファイルサイズが大きすぎます。アップロード可能なファイルサイズは、1ファイルあたり300MB以下です。',
        ];
    }

    protected function prepareForValidation()
    {
        $this->merge([
            'category_cd' => isset($this->category_cd) ? trim($this->category_cd) : null,
            'category_name' => isset($this->category_name) ? trim($this->category_name) : null,
        ]);
    }
}
