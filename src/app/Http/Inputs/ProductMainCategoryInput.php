<?php

namespace App\Http\Inputs;

use App\Http\Inputs\System\BaseInput;

/**
 * ProductMainCategoryInput
 *
 * DTO for product_main_categories table.
 * - Create / Update 用のフィールド
 * - Index 用の検索・ソート・ページングフィールド
 */
class ProductMainCategoryInput extends BaseInput
{
    /**
     * メインカテゴリ名 (例: "販促物", "チラシ", "ノベルティ")
     */
    public ?string $name = null;

    /**
     * システム内で一意に識別したい場合のコード (nullable)
     */
    public ?string $code = null;

    /**
     * 説明 (nullable)
     */
    public ?string $description = null;

    /**
     * 並び順
     */
    public ?string $sort_order = null;

    /**
     * 有効フラグ
     */
    public ?bool $is_active = null;

    // ─────────────────────────────────────
    // Index 用のフィルタ・ソート項目
    // ─────────────────────────────────────

    /**
     * 一覧検索用キーワード
     */
    public ?string $search = null;

    public ?int $workflow_id = null;

    public ?string $type = null;

    public mixed $import_to_expense = null;

    /**
     * Create ProductMainCategoryInput from validated array.
     */
    public static function fromArray(array $data): static
    {
        /** @var static $input */
        $input = parent::fromArray($data);

        // 基本フィールド
        $input->name = $data['name'] ?? null;
        $input->code = $data['code'] ?? null;
        $input->description = $data['description'] ?? null;
        $input->type = $data['type'] ?? null;
        // sort_order は数値にキャスト
        if (array_key_exists('sort_order', $data) && $data['sort_order'] !== null && $data['sort_order'] !== '') {
            $input->sort_order = (int) $data['sort_order'];
        } else {
            $input->sort_order = null;
        }

        // is_active は bool に正規化
        if (array_key_exists('is_active', $data)) {
            // true / "1" / 1 / "true" を true に寄せる
            $input->is_active = filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        } else {
            $input->is_active = null;
        }

        // 一覧用フィルタ類
        $input->search = $data['search'] ?? null;
        $input->sort_by = $data['sort_by'] ?? null;
        $input->sort_order = $data['sort_order'] ?? null;

        $input->page = isset($data['page']) && $data['page'] !== '' ? $data['page'] : null;

        $input->per_page = isset($data['per_page']) && $data['per_page'] !== '' ? $data['per_page'] : null;
        $input->workflow_id = $data['workflow_id'] ?? null;
        $input->import_to_expense = $data['import_to_expense'] ?? null;

        return $input;
    }
}
