<?php

namespace App\Enums;

/**
 * Role enum for user roles
 *
 * @property string $value The role identifier
 */
enum Role: string
{
    case ADMIN = 'システム管理者(ADMIN)';
    case SUPPLIER = '業者(サプライヤー)';
    case ASCON = '全体管理者(アスコン営業)';
    case CLIENT = 'クライアント管理者(営業企画部)';
    case HEADQUARTER = '本部(商品部)';
    case STORE = '店舗(店長)';

    case DATA_ANALYTICS = 'データ分析';
    // 業者ロールはsupplier_keyによって自動的に作成されます。

    /**
     * Get the role description
     */
    public function description(): string
    {
        return match ($this) {
            self::ADMIN => 'System administrator with full control',
            self::SUPPLIER => '業者(サプライヤー) with access to supplier portal',
            self::ASCON => '全体管理者(アスコン営業) with full administrative access',
            self::CLIENT => 'クライアント管理者(営業企画部) with access to client-specific features',
            self::HEADQUARTER => '本部(商品部) with access to headquarter-specific features',
            self::STORE => '店舗(店長) with access to store-specific features',
            self::DATA_ANALYTICS => 'Data analytics user (データ分析専用アカウント)',
        };
    }

    public function toString(): string
    {
        return $this->value;
    }
}
