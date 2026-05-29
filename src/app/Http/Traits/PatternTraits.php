<?php

namespace App\Http\Traits;

use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;

trait PatternTraits
{
    /**
     * Get the pattern name depending on the current tenant.
     */
    public function getPatternName(): string
    {
        return TenantContext::get(TenantContextKey::PRODUCT_IMPORT_SETTINGS->value) ?? 'common_1';
    }

    public function getProductExportPatternName(): string
    {
        return TenantContext::get(TenantContextKey::PRODUCT_EXPORT_SETTINGS->value) ?? 'common_1';
    }

    public function getExpensePatternName(): string
    {
        return TenantContext::get(TenantContextKey::EXPENSE_IMPORT_SETTINGS->value) ?? 'common_1';
    }

    public function getExpenseExportPatternName(): string
    {
        return TenantContext::get(TenantContextKey::EXPENSE_EXPORT_SETTINGS->value) ?? 'common_1';
    }

    public function getOrderExportPatternName(): string
    {
        return TenantContext::get(TenantContextKey::ORDER_EXPORT_LIST->value) ?? 'common_1';
    }
}
