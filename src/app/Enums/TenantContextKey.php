<?php

namespace App\Enums;

/**
 * TenantContextKey
 *
 * Enum representing all possible keys stored in TenantContext.
 * This avoids hardcoding string keys and allows for IDE autocompletion.
 *
 * Usage:
 * TenantContext::set(TenantContextKey::TENANT_NAME->value, 'ascon');
 * $name = TenantContext::get(TenantContextKey::TENANT_NAME->value);
 */
enum TenantContextKey: string
{
    case TENANT_ID = 'tenant_id';
    case TENANT_NAME = 'tenant_name';
    case SETTINGS = 'settings';
    case GTM = 'gtm';
    case FIREBASE = 'firebase';
    case TRANSLATIONS = 'translations';
    case USER_ID = 'user_id';
    case DASHBOARD_CUT_OFF_DAY = 'dashboard_cut_off_day';
    case BUTTON_COLOR = 'button_color';
    // direct UI tokens (no SETTINGS nesting)
    case BRAND_PRIMARY = 'brand_primary'; // e.g. "bg-emerald-600"
    case BRAND_ACCENT = 'brand_accent'; // e.g. "bg-indigo-500"
    case STATUS_SUCCESS = 'status_success'; // e.g. "bg-emerald-600"
    case STATUS_WARNING = 'status_warning'; // e.g. "bg-amber-500"
    case STATUS_DANGER = 'status_danger'; // e.g. "bg-rose-600"
    case STATUS_INFO = 'status_info'; // e.g. "bg-sky-600"
    case UI_NEUTRAL_HUE = 'ui_neutral_hue'; // e.g. "gray" | "slate" | …
    case UI_SURFACE_BASE = 'ui_surface_base'; // e.g. "bg-white"
    case UI_RADIUS = 'ui_radius'; // "sm|md|lg|xl|2xl|full|none"
    case UI_HEADER_BG = 'ui_header_bg'; // e.g. 'bg-indigo-700'
    case CATEGORY_LAYOUT = 'category_layout';
    case CART_CALCULATIONS = 'cart_calculations';
    // 承認済みのステータス
    case ORDER_REQUEST_LIST_STATUS = 'order_request_list_status';
    case ORDER_TABLE_LIST = 'order_table_list';
    case ORDER_EXPORT_LIST = 'order_export_list';
    case STORE_TABLE_LIST = 'store_table_list';
    case ORDER_PRODUCT_TABLE_LIST = 'order_product_table_list';
    case PRODUCT_TABLE_LIST = 'product_table_list';
    case EXPENSE_TABLE_LIST = 'expense_table_list';
    case EXPENSE_PRODUCT_TABLE_LIST = 'expense_product_table_list';
    case CALCULATED_EXPENSE_TABLE = 'calculated_expense_table';
    case INVOICE_LAYOUT = 'invoice_template_id';
    case REQUEST_FORM_LAYOUT = 'request_form_template_id';
    case DEFAULT_TAX = 'default_tax';

    case BASIC_AUTH_TOGGLE = 'basic_auth_toggle';
    case ZOOM_AUTH_TOGGLE = 'zoom_auth_toggle';
    case TEAMS_AUTH_TOGGLE = 'teams_auth_toggle';
    case NOTI_AUTH_TOGGLE = 'notifications_auth_toggle';
    case EMAIL_AUTH_TOGGLE = 'email_auth_toggle';

    case SUPPLIER_DELIVERY_SLIP = 'supplier_delivery_slip';
    case SUPPLIER_DELIVERY_SERVICE = 'supplier_delivery_service';
    case SUPPLIER_DELIVERY_TIME = 'supplier_delivery_time';

    case HQ_DELIVERY_SLIP = 'hq_delivery_slip';
    case HQ_DELIVERY_SERVICE = 'hq_delivery_service';
    case HQ_DELIVERY_TIME = 'hq_delivery_time';

    // ===== NEW: Ongoing / Intermediate Statuses =====
    case PRODUCT_IMPORT_SETTINGS = 'product_import_settings';
    case PRODUCT_EXPORT_SETTINGS = 'product_export_settings';
    case EXPENSE_IMPORT_SETTINGS = 'expense_import_settings';
    case EXPENSE_EXPORT_SETTINGS = 'expense_export_settings';
    case ORDER_REQUEST_TABLE_LIST = 'order_request_table_list';
    case ORDER_REQUEST_STATUS_START = 'order_request_status_start';
    case ORDER_FINAL_APPROVAL_DATE = 'order_final_approval_date';
    case ORDER_DATA_REGISTER_END_DATE = 'order_data_register_end_date';
    case RENTAL_SETTINGS = 'rental_settings';
    case DEFAULT_SIDEBAR_OPEN = 'default_sidebar_open';
    case USE_INVENTORY_MANAGEMENT = 'use_inventory_management';
    case ORDER_PRICE_POLICY = 'order_price_policy';
}
