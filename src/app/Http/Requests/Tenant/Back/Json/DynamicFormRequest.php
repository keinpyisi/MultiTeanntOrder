<?php

namespace App\Http\Requests\Tenant\Back\Json;

use App\Http\Traits\UtalityTraits;
use Exception;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * DynamicFormRequest validates all dynamic form routes.
 */
class DynamicFormRequest extends BaseJsonFormRequest
{
    use UtalityTraits;

    public ?string $user_type = null;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $route = $this->route()?->getName();

        return match ($route) {
            // GET /forms
            'tenant.api.dynamic_form.index' => $this->getIndexRules(),
            // POST /forms
            'tenant.api.dynamic_form.store' => $this->getStoreRules(),
            // GET /forms/{id}
            'tenant.api.dynamic_form.show' => $this->getShowRules(),
            // PUT /forms/{id}
            'tenant.api.dynamic_form.update' => $this->getUpdateRules(),
            // DELETE /forms/{id}
            'tenant.api.dynamic_form.destroy' => $this->getDestroyRules(),
            // POST /forms/{id}/duplicate
            'tenant.api.dynamic_form.duplicate' => $this->getDuplicateRules(),
            // POST /forms/{id}/publish
            'tenant.api.dynamic_form.publish' => $this->getPublishRules(),
            // POST /forms/{id}/unpublish
            'tenant.api.dynamic_form.unpublish' => $this->getUnpublishRules(),
            // POST /dynamic_form_request/{id}/approve
            'tenant.api.dynamic_form_request.approve' => $this->getApproveRules(),
            default => [],
        };
    }

    private function getApproveRules(): array
    {
        return [
            // 'process_type' => ['required', Rule::in([true, false, 'true', 'false', 1, 0, '1', '0'])], // Accept various boolean-ish values
            'remarks' => ['nullable', 'string', 'max:2000'],
        ];
    }

    private function getIndexRules(): array
    {
        return [
            'status' => ['sometimes', Rule::in(['draft', 'published', 'archived'])],
            'keyword' => ['sometimes', 'string', 'max:255'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:200'],
        ];
    }

    private function getShowRules(): array
    {
        return []; // id comes via route
    }

    private function getDestroyRules(): array
    {
        return []; // id comes via route
    }

    private function getDuplicateRules(): array
    {
        return []; // id comes via route
    }

    private function getPublishRules(): array
    {
        return []; // id comes via route
    }

    private function getUnpublishRules(): array
    {
        return []; // id comes via route
    }

    private function getStoreRules(): array
    {
        return $this->baseFormRules(mode: 'create');
    }

    private function getUpdateRules(): array
    {
        return $this->baseFormRules(mode: 'update');
    }

    /**
     * Shared rules for create/update payloads.
     */
    private function baseFormRules(string $mode): array
    {
        $groupTypes = ['section', 'fieldset'];
        $decorTypes = ['divider', 'note', 'html'];
        $inputTypes = [
            'text',
            'textarea',
            'number',
            'select',
            'radio',
            'checkbox',
            'date',
            'email',
            'tel',
            'url',
            'file',
            'switch',
        ];

        // Unique slug; ignore current on update
        $uniqueSlug = Rule::unique('dynamic_forms', 'slug');
        if ($mode === 'update') {
            $formId = (int) ($this->route('id') ?? 0);
            $uniqueSlug = $uniqueSlug->ignore($formId);
        }

        return [
            'name' => [$mode === 'create' ? 'required' : 'sometimes', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:160', $uniqueSlug],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['sometimes', Rule::in(['draft', 'published', 'archived'])],
            'meta' => ['sometimes', 'array'],

            // fields[]
            'fields' => [$mode === 'create' ? 'required' : 'sometimes', 'array'],
            'fields.*.id' => ['nullable', 'integer'],
            'fields.*.label' => ['nullable', 'string', 'max:150'],
            'fields.*.required' => ['sometimes', 'boolean'],
            'fields.*.order' => ['required', 'integer', 'min:0'],
            'fields.*.placeholder' => ['nullable', 'string', 'max:255'],
            'fields.*.help' => ['nullable', 'string', 'max:500'],
            'fields.*.width' => ['nullable', Rule::in(['full', '1/2', '1/3', '2/3', '1/4', '3/4'])],
            'fields.*.options' => ['nullable', 'array'],
            'fields.*.rules' => ['nullable', 'array'],
            'fields.*.meta' => ['nullable', 'array'],
            'fields.*.type' => ['required', Rule::in(array_merge($inputTypes, $groupTypes, $decorTypes))],
            'fields.*.key' => ['nullable', 'string', 'max:100'],
            'fields.*.parent_field_id' => ['nullable', 'integer'],
            'fields.*.role' => ['sometimes', Rule::in(['input', 'group', 'decor'])],
        ];
    }

    /**
     * Extra validation after rules pass (duplicate keys check).
     */
    public function withValidator($validator)
    {
        $validator->after(function ($v) {
            $payloadFields = $this->input('fields', []);
            if (! is_array($payloadFields) || empty($payloadFields)) {
                return;
            }

            $keys = array_values(array_filter(array_map(fn ($f) => $f['key'] ?? null, $payloadFields)));

            if (count($keys) !== count(array_unique($keys))) {
                $v->errors()->add('fields', 'Field keys must be unique within a form.');
            }
        });
    }

    protected function failedValidation(Validator $validator)
    {
        $errors = $validator->errors();

        $formatted = [];
        foreach ($errors->messages() as $field => $messages) {
            $formatted[$field] = [
                'field' => $field,
                'message' => $messages[0] ?? 'Invalid value.',
            ];
        }

        throw new HttpResponseException(
            $this->error_send(
                Response::HTTP_UNPROCESSABLE_ENTITY,
                new Exception('バリデーションエラーが発生しました。'),
                $formatted,
                $errors->count(),
            ),
        );
    }

    public function attributes(): array
    {
        return [
            'name' => 'フォーム名',
            'slug' => 'スラッグ',
            'description' => '説明',
            'status' => '状態',
            'meta' => 'メタ情報',
            'fields' => 'フィールド',
            'fields.*.key' => 'フィールドキー',
            'fields.*.label' => 'ラベル',
            'fields.*.type' => 'タイプ',
            'fields.*.order' => '並び順',
        ];
    }

    public function messages(): array
    {
        return [
            'fields.required' => '少なくとも1件のフィールドが必要です。',
            'fields.*.type.in' => '不正なフィールドタイプが含まれています。',
        ];
    }
}
