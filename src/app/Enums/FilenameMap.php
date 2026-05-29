<?php

namespace App\Enums;

use Illuminate\Support\Facades\App;
use ValueError;

enum FilenameMap: string
{
    case Category = 'category.csv';
    case PostingArea = 'posting_area.csv';
    case Manufacturer = 'manufacturer.csv';
    case User = 'user.csv';
    case Product = 'product.zip';
    case City = 'city.csv';
    case StoreArea = 'store_area.csv';
    case StoreGroup = 'store_group.csv';
    case Store = 'store.csv';
    case Prefecture = 'prefecture.csv';
    case Paper = 'paper.csv';
    case Tax = 'tax.csv';
    case ExpenseCategory = 'expense_category.csv';
    case Delivery = 'delivery.csv';
    case DeliveryTime = 'delivery_time.csv';
    case ProductStatus = 'product_status.csv';
    case Status = 'status.csv';
    case Dept = 'dept.csv';
    case Supplier = 'supplier.csv';

    /**
     * Japanese display names only.
     */
    private const JA_LABELS = [
        'Category' => 'カテゴリー.csv',
        'ExpenseCategory' => '経費種別.csv',
        'PostingArea' => 'ポスティングエリア.csv',
        'Manufacturer' => '業者.csv',
        'User' => 'ユーザー.csv',
        'Product' => '商品登録.zip',
        'City' => '市区町村.csv',
        'StoreArea' => '店舗エリア.csv',
        'StoreGroup' => '店舗グループ.csv',
        'Store' => '店舗.csv',
        'Prefecture' => '県名.csv',
        'Paper' => '紙.csv',
        'Tax' => '税%.csv',
        'Delivery' => '配送業者.csv',
        'DeliveryTime' => '配送時間.csv',
        'ProductStatus' => '商品ステータス.csv',
        'Status' => 'ステータス.csv',
        'Dept' => '部門.csv',
        'Supplier' => 'サプライヤー.csv',
    ];

    /**
     * Always return the Japanese label (or fallback to the raw filename).
     */
    public function displayName(): string
    {
        return self::JA_LABELS[$this->name] ?? $this->value;
    }

    /**
     * Locale‐aware label:
     * - Japanese locale → Japanese display name
     * - any other locale → raw filename
     */
    public function label(): string
    {
        return App::getLocale() === 'ja' ? $this->displayName() : $this->value;
    }

    /**
     * Return the raw filename.
     */
    public function toString(): string
    {
        return $this->value;
    }

    /**
     * Given a filename value, return the locale-aware label, or null if not found.
     */
    public static function getMappedName(string $filename): ?string
    {
        try {
            return self::from($filename)->label();
        } catch (ValueError) {
            return null;
        }
    }
}
