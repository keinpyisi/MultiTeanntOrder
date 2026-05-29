<?php

namespace App\Http\Requests\Tenant\Back\Json;

use App\Http\Traits\UtalityTraits;
use Carbon\Carbon;
use Exception;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Response;

class AnnouncementRequest extends BaseJsonFormRequest
{
    use UtalityTraits;

    public function authorize(): bool
    {
        return true;
    }

    /** Normalize master from query strings ("true"/"false") before boolean validation. */
    protected function prepareForValidation(): void
    {
        if ($this->route()?->getName() !== 'tenant.api.announcements.index' || ! $this->exists('master')) {
            return;
        }
        $v = $this->input('master');
        if (is_bool($v)) {
            return;
        }
        if ($v === '1' || $v === 1) {
            $this->merge(['master' => true]);

            return;
        }
        if ($v === '0' || $v === 0 || $v === '' || $v === null) {
            $this->merge(['master' => false]);

            return;
        }
        if (is_string($v)) {
            $lower = strtolower(trim($v));
            if (in_array($lower, ['true', 'on', 'yes'], true)) {
                $this->merge(['master' => true]);

                return;
            }
            if (in_array($lower, ['false', 'off', 'no'], true)) {
                $this->merge(['master' => false]);

                return;
            }
        }
    }

    public function rules()
    {
        $routeName = $this->route()->getName();
        switch ($routeName) {
            case 'tenant.api.announcements.index':
                return $this->getIndexRules();

            case 'tenant.api.announcements.store':
                return $this->getStoreRules();

            case 'tenant.api.announcements.update':
                return $this->getUpdateRules();

            case 'tenant.api.announcements.destroy':
                return $this->getDestroyRules();

            default:
                return [];
        }
    }

    private function getIndexRules()
    {
        return [
            'search' => 'nullable|string|max:255',
            'page' => 'sometimes|integer|min:1',
            'master' => 'sometimes|boolean',
            'keyword' => 'nullable|string|max:255',
            'product_main_category_id' => 'sometimes|nullable|integer',
        ];
    }

    private function getStoreRules()
    {
        return [
            'title' => 'required|string|max:255',
            'content' => 'nullable|string',
            'start_date' => 'required_without:end_date|nullable|date',
            'end_date' => [
                'required_without:start_date',
                'nullable',
                'date',
                function ($attribute, $value, $fail) {
                    $startDate = request()->input('start_date');
                    if ($startDate && Carbon::parse($value)->lt(Carbon::parse($startDate))) {
                        $fail('公開終了日時は公開開始日時以降の日時を指定してください。');
                    } elseif (! $startDate && Carbon::parse($value)->isPast()) {
                        $fail('公開開始日時が未指定の場合、公開終了日時は過去の日時を指定できません。');
                    }
                },
            ],
            'is_published' => 'boolean',
            'target_type' => 'required|in:everyone,store_group,user',
            'store_group_ids' => 'required_if:target_type,store_group|array',
            'store_group_ids.*' => 'integer|exists:store_group,store_group_id',
            'user_ids' => 'required_if:target_type,user|array',
            'user_ids.*' => 'integer|exists:users,id',
            'importance' => 'nullable|in:urgent,important,normal',
            'send_notification' => 'nullable|boolean',
            'attachments' => 'nullable|array|max:5',
            'attachments.*' => 'file|max:10240|mimes:pdf,jpg,jpeg,png,xlsx,xls,docx,doc,zip,csv',
        ];
    }

    private function getUpdateRules()
    {
        return [
            'title' => 'sometimes|string|max:255',
            'content' => 'nullable|string',
            'start_date' => 'required_without:end_date|nullable|date',
            'end_date' => [
                'required_without:start_date',
                'nullable',
                'date',
                function ($attribute, $value, $fail) {
                    $startDate = request()->input('start_date');
                    if ($startDate && Carbon::parse($value)->lt(Carbon::parse($startDate))) {
                        $fail('公開終了日時は公開開始日時以降の日時を指定してください。');
                    }
                },
            ],
            'is_published' => 'boolean',
            'target_type' => 'sometimes|in:everyone,store_group,user',
            'store_group_ids' => 'required_if:target_type,store_group|array',
            'store_group_ids.*' => 'integer|exists:store_group,store_group_id',
            'user_ids' => 'required_if:target_type,user|array',
            'user_ids.*' => 'integer|exists:users,id',
            'importance' => 'sometimes|in:urgent,important,normal',
            'send_notification' => 'nullable|boolean',
            'deleted_attachment_paths' => 'nullable|array',
            'deleted_attachment_paths.*' => 'string',
            'attachments' => 'nullable|array|max:5',
            'attachments.*' => 'file|max:10240|mimes:pdf,jpg,jpeg,png,xlsx,xls,docx,doc,zip,csv',
        ];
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

    public function messages()
    {
        return [
            'attachments.max' => '添付ファイルは5個以内で選択してください。',
            'attachments.*.max' => '添付ファイルは10MB以下のファイルを選択してください。',
            'attachments.*.mimes' => '添付ファイルは pdf, jpg, jpeg, png, xlsx, xls, docx, doc, zip, csv 形式のファイルのみアップロード可能です。',
        ];
    }

    public function attributes()
    {
        return [
            'title' => 'タイトル',
            'content' => '内容',
            'start_date' => '開始日時',
            'end_date' => '終了日時',
            'is_published' => '公開フラグ',
            'attachments' => '添付ファイル',
            'attachments.*' => '添付ファイル',
        ];
    }
}
