<?php

namespace App\Http\Requests\Tenant\Back\Json;

use App\Http\Traits\UtalityTraits;
use Exception;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Response;

class WorkflowRequest extends BaseJsonFormRequest
{
    use UtalityTraits;

    public function authorize(): bool
    {
        return true;
    }

    public function rules()
    {
        $routeName = $this->route()?->getName();
        switch ($routeName) {
            case 'tenant.api.workflow.index':
                return $this->getIndexRules();

            case 'tenant.api.workflow.store':
                return $this->getStoreRules();

            case 'tenant.api.workflow.update':
                return $this->getUpdateRules();

            case 'tenant.api.workflow.destroy':
                return $this->getDestroyRules();

            default:
                return [];
        }
    }

    private function getIndexRules(): array
    {
        return [
            'search' => 'nullable|string|max:255',
            'page' => 'sometimes|integer|min:1',
            // 'per_page' => 'sometimes|integer|min:1',
            'sort_by' => 'nullable|string|in:name,initial_status_id,updated_at',
            'sort_order' => 'sometimes|string|in:asc,desc',
        ];
    }

    private function getStoreRules(): array
    {
        return array_merge(
            [
                'name' => 'required|string|max:255',
                'description' => 'nullable|string|max:1000',
                // 'initial_status_id' => 'required|integer',
                'workflows_type' => 'required|string|max:255',
            ],
            $this->baseStepRules(true),
        );
    }

    private function getUpdateRules(): array
    {
        return array_merge(
            [
                'name' => 'sometimes|filled|string|max:255',
                'description' => 'nullable|string|max:1000',
                // 'initial_status_id' => 'sometimes|integer',
                'workflows_type' => 'sometimes|filled|string|max:255',
            ],
            $this->baseStepRules(false),
        );
    }

    private function getDestroyRules(): array
    {
        return [
            // ここで何かあれば追加
        ];
    }

    /**
     * Base validation rules for steps[*].
     */
    private function baseStepRules(bool $requiredSteps = true): array
    {
        $stepPrefix = 'steps';
        $rules = [];

        // steps 本体
        $rules[$stepPrefix] = ($requiredSteps ? 'required' : 'sometimes').'|array|min:1';

        // 基本情報
        $rules["{$stepPrefix}.*.name"] = 'required|string|max:255';
        $rules["{$stepPrefix}.*.step_type"] = 'required|string|in:approval,delivery';
        $rules["{$stepPrefix}.*.permission_type"] = 'required|string|in:crew,store_manager,hq_manager,supplier';

        // approve ブロック
        $rules["{$stepPrefix}.*.approve"] = 'required|array';
        $rules["{$stepPrefix}.*.approve.mode"] = 'required|string|in:status';
        $rules["{$stepPrefix}.*.approve.next_status_id"] = 'nullable|integer';

        // ★ ステップフィールド値（承認 / 却下 / 一部承認＝D は status ID を文字列で保存）
        $rules["{$stepPrefix}.*.approve.field_value_approve"] = 'required|string|max:255';
        $rules["{$stepPrefix}.*.approve.field_value_reject"] = 'required|string|max:255';
        $rules["{$stepPrefix}.*.approve.field_value_partial"] = 'required|string|max:255';

        // ★ 発注全体ステータス (A / B / C) → ID を integer で受ける
        $rules["{$stepPrefix}.*.approve.order_status_blank"] = 'required|integer';
        $rules["{$stepPrefix}.*.approve.order_status_any_approved"] = 'required|integer';
        $rules["{$stepPrefix}.*.approve.order_status_all_rejected"] = 'required|integer';

        // reject ブロック（今はシンプルに mode/status & next_status_id 任意）
        $rules["{$stepPrefix}.*.reject"] = 'required|array';
        $rules["{$stepPrefix}.*.reject.mode"] = 'required|string|in:status';
        $rules["{$stepPrefix}.*.reject.next_status_id"] = 'nullable|integer';

        // product_rules 系は現状使わないので削除（必要になったら別で追加）

        return $rules;
    }

    /**
     * 以前のような追加バリデーションは一旦無効化
     * （next_status_id 強制などをやめるため）
     */
    protected function withValidator($validator)
    {
        // ここは今は空で OK
        // もし将来「特定 step_type では A/B/C 必須」などの複雑条件を足したくなったらここに書く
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
            'name' => 'ワークフロー名',
            'workflows_type' => 'ワークフロー種別',
            'description' => '説明',
            'initial_status_id' => '発注時のステータス',
            'steps' => '承認ステップ',
            'steps.*.name' => 'ステップ名',
            'steps.*.step_type' => 'ステップタイプ',
            'steps.*.permission_type' => '権限タイプ',

            'steps.*.approve.field_value_approve' => 'ステップフィールド値（承認）',
            'steps.*.approve.field_value_reject' => 'ステップフィールド値（却下）',

            'steps.*.approve.order_status_blank' => 'A. 1件以上空白がある場合の発注ステータス',
            'steps.*.approve.order_status_any_approved' => 'B. 1件以上承認がある場合の発注ステータス',
            'steps.*.approve.order_status_all_rejected' => 'C. 全件却下する場合の発注ステータス',

            'steps.*.reject.next_status_id' => '却下後の注文ステータス',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'ワークフロー名を入力してください。',
            'name.string' => 'ワークフロー名は文字列で入力してください。',
            'name.max' => 'ワークフロー名は255文字以内で入力してください。',

            'workflows_type.required' => 'ワークフロー種別を入力してください。',
            'workflows_type.string' => 'ワークフロー種別は文字列で入力してください。',
            'workflows_type.max' => 'ワークフロー種別は255文字以内で入力してください。',

            'description.string' => '説明は文字列で入力してください。',
            'description.max' => '説明は1000文字以内で入力してください。',

            'initial_status_id.required' => '発注時のステータスを選択してください。',
            'initial_status_id.integer' => '発注時のステータスIDが不正です。',

            'steps.required' => '少なくとも1件以上の承認ステップを設定してください。',
            'steps.array' => '承認ステップの形式が不正です。',
            'steps.min' => '少なくとも1件以上の承認ステップを設定してください。',

            'steps.*.name.required' => 'ステップ名を入力してください。',
            'steps.*.name.string' => 'ステップ名は文字列で入力してください。',
            'steps.*.name.max' => 'ステップ名は255文字以内で入力してください。',

            'steps.*.step_type.required' => 'ステップタイプを選択してください。',
            'steps.*.step_type.in' => 'ステップタイプの値が不正です。',

            'steps.*.permission_type.required' => '権限タイプを選択してください。',
            'steps.*.permission_type.in' => '権限タイプの値が不正です。',

            'steps.*.approve.field_value_approve.required' => 'ステップフィールド値（承認）を入力してください。',
            'steps.*.approve.field_value_reject.required' => 'ステップフィールド値（却下）を入力してください。',
            'steps.*.approve.field_value_partial.required' => 'D. 承認と却下が混在する場合の発注ステータスを選択してください。',

            'steps.*.approve.order_status_blank.required' => 'A. 1件以上空白がある場合の発注ステータスを選択してください。',
            'steps.*.approve.order_status_any_approved.required' => 'B. 1件以上承認がある場合の発注ステータスを選択してください。',
            'steps.*.approve.order_status_all_rejected.required' => 'C. 全件却下する場合の発注ステータスを選択してください。',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(
            collect($this->all())
                ->map(function ($value) {
                    return $value === null ? '' : $value;
                })
                ->toArray(),
        );
    }
}
