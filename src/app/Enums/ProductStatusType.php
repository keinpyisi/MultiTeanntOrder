<?php

namespace App\Enums;

/**
 * Product status enum for publication, orderability, and download availability
 *
 * @property string $value The product status label (日本語ラベル)
 */
enum ProductStatusType: string
{
    case PUBLIC = '公開';
    case PRIVATE = '非公開';
    case ORDERABLE = '発注可';
    case NOT_ORDERABLE = '発注不可';
    case DOWNLOADABLE = 'DL可';
    case NOT_DOWNLOADABLE = 'DL不可';

    /**
     * Get the status description in English
     */
    public function description(): string
    {
        return match ($this) {
            self::PUBLIC => '商品が利用者に公開されています（公開）',
            self::PRIVATE => '商品が利用者に非公開です（非公開）',
            self::ORDERABLE => 'この商品は発注可能です（発注可）',
            self::NOT_ORDERABLE => 'この商品は発注できません（発注不可）',
            self::DOWNLOADABLE => 'この商品はファイルをダウンロードできます（DL可）',
            self::NOT_DOWNLOADABLE => 'この商品はファイルをダウンロードできません（DL不可）',
        };
    }

    /**
     * Get the enum string value
     */
    public function toString(): string
    {
        return $this->value;
    }
}
