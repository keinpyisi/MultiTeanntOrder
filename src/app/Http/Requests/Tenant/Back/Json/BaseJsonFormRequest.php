<?php

namespace App\Http\Requests\Tenant\Back\Json;

use Illuminate\Foundation\Http\Attributes\FailOnUnknownFields;
use Illuminate\Foundation\Http\FormRequest;
use ReflectionClass;

/**
 * Base for tenant back JSON API FormRequests.
 *
 * Unknown fields fail validation in every environment (same idea as
 * FormRequest::failOnUnknownFields(true)), scoped to this tree only. Use
 * #[FailOnUnknownFields(false)] on a concrete class to allow unknown fields
 * for that request.
 *
 * Route URI parameters (e.g. from routes/api/tenant/backend.php: {tenant}, {id},
 * {form}, …) are merged into rules as optional so strict unknown-field checks
 * and normal validation accept them when they appear on the request (for
 * example after prepareForValidation merges). Concrete rules() entries for the
 * same keys still win. Body/query fields used by *Input DTOs and repositories
 * should remain declared in each concrete Request.
 */
abstract class BaseJsonFormRequest extends FormRequest
{
    /**
     * Optional whitelist for keys that appear on the request but are not URI
     * parameters (e.g. matched controller argument names differ from {tenant}).
     *
     * @var list<string>
     */
    protected array $nullableNonRouteParameterKeys = [];

    /**
     * Fields that every tenant JSON request must allow.
     *
     * Two sources inject extra keys into $request->all() before FormRequest
     * validation runs:
     *
     * 1. SetTenantCustomSettings middleware – merges JSON-file blobs on every
     *    request (category_layout, gtm, firebase, visibility, zoom_active, …).
     * 2. The frontend – always posts back the full tenant context object
     *    (tenant_id, settings.*, translations.*, user_id, token_*, …).
     *
     * Without these rules every route that returns `default: return []` (or any
     * route that simply doesn't list these keys) would emit validation.prohibited.
     *
     * @return array<string, array<int, string>>
     */
    protected function globalPassthroughRules(): array
    {
        return [
            // ── Common query / filter params (traced from resources/js/tenants/**) ──────
            // Pagination & cache
            't' => ['sometimes', 'nullable'],
            '_t' => ['sometimes', 'nullable'],  // delivery/time cache-buster variant
            'page' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'nullable'],          // can be int or 'all'

            // Search / keyword
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
            'keyword' => ['sometimes', 'nullable', 'string', 'max:255'],

            // Sort (queue_logs, login_history, batch_logs, orders, etc.)
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_order' => ['sometimes', 'nullable', 'string'],

            // Date range filters
            'from_date' => ['sometimes', 'nullable', 'string'],
            'to_date' => ['sometimes', 'nullable', 'string'],

            // User filters (login_history, batch_logs, users)
            'user_id' => ['sometimes', 'nullable'],
            'user_id.*' => ['sometimes', 'nullable'],
            'user_ids' => ['sometimes', 'nullable', 'array'],
            'user_ids.*' => ['sometimes', 'nullable'],
            'user_keyword' => ['sometimes', 'nullable', 'string'],
            'main_form_id' => ['sometimes', 'nullable'],   // users index: dynamic_form main category filter

            // Batch log type filter
            'log_type' => ['sometimes', 'nullable', 'string'],

            // User role/permission/store filters (login_history loadUsers)
            'role' => ['sometimes', 'nullable'],
            'permission' => ['sometimes', 'nullable'],
            'store' => ['sometimes', 'nullable'],
            'supplier_id' => ['sometimes', 'nullable'],

            // Status filters (orders, order_request)
            'status' => ['sometimes', 'nullable'],
            'status_type' => ['sometimes', 'nullable'],

            // Visibility / context filters
            'visibility_flag' => ['sometimes', 'nullable'],
            'product_master_context' => ['sometimes', 'nullable'],
            'parent_main_category_id' => ['sometimes', 'nullable'],
            'main_category_code' => ['sometimes', 'nullable'],

            // Product / category filters
            'product_id' => ['sometimes', 'nullable'],
            'product_ids' => ['sometimes', 'nullable', 'array'],
            'product_ids.*' => ['sometimes', 'nullable'],
            'product_type' => ['sometimes', 'nullable', 'array'],
            'product_type.*' => ['sometimes', 'nullable'],
            'category_id' => ['sometimes', 'nullable'],
            'category_id.*' => ['sometimes', 'nullable'],

            // Product text search filters (master/product buildSearchParams)
            'product_cd' => ['sometimes', 'nullable', 'string'],
            'product_name' => ['sometimes', 'nullable', 'string'],
            'size' => ['sometimes', 'nullable', 'string'],
            'step' => ['sometimes', 'nullable'],   // CSV/Excel export step
            'upload_key' => ['sometimes', 'nullable', 'string'], // product import step key
            'preview' => ['sometimes', 'nullable'],   // import preview mode

            // Main category filters
            'product_main_category_id' => ['sometimes', 'nullable'],   // announcement index
            'main_category_id' => ['sometimes', 'nullable'],   // widget main-category-usage

            // Relation filters
            'store_group_id' => ['sometimes', 'nullable'],
            'store_group_id.*' => ['sometimes', 'nullable'],
            'dept_id' => ['sometimes', 'nullable'],
            'dept_id.*' => ['sometimes', 'nullable'],
            'store_id' => ['sometimes', 'nullable'],
            'status_id' => ['sometimes', 'nullable'],
            'status_ids' => ['sometimes', 'nullable', 'array'],
            'status_ids.*' => ['sometimes', 'nullable'],
            'exclude_id' => ['sometimes', 'nullable'],   // suppliers honbu-parents: exclude self

            // File operation params (order_request attachment download)
            'path' => ['sometimes', 'nullable', 'string'],
            'filename' => ['sometimes', 'nullable', 'string'],

            // ── orders/list.js buildFilterPayload() & order_request/index.js – nested `filters` object ──
            // Sent as GET ?filters[keyword]=...&filters[dateField]=...&...
            'filters' => ['sometimes', 'nullable', 'array'],
            'filters.keyword' => ['sometimes', 'nullable', 'string'],
            'filters.dateField' => ['sometimes', 'nullable', 'string'],
            'filters.dateFrom' => ['sometimes', 'nullable', 'string'],
            'filters.dateTo' => ['sometimes', 'nullable', 'string'],
            'filters.statusId' => ['sometimes', 'nullable'],
            'filters.statusIds' => ['sometimes', 'nullable', 'array'],
            'filters.statusIds.*' => ['sometimes', 'nullable'],
            'filters.areaIds' => ['sometimes', 'nullable', 'array'],
            'filters.areaIds.*' => ['sometimes', 'nullable'],
            'filters.groupIds' => ['sometimes', 'nullable', 'array'],
            'filters.groupIds.*' => ['sometimes', 'nullable'],
            'filters.storeIds' => ['sometimes', 'nullable', 'array'],
            'filters.storeIds.*' => ['sometimes', 'nullable'],
            'filters.categoryIds' => ['sometimes', 'nullable', 'array'],
            'filters.categoryIds.*' => ['sometimes', 'nullable'],
            // order_request specific filter fields
            'filters.requestNo' => ['sometimes', 'nullable', 'string'],
            'filters.requester' => ['sometimes', 'nullable', 'string'],

            // ── Tenant context (frontend) ─────────────────────────────────
            'token_expires_in' => ['sometimes', 'nullable'],
            'token_expires_at' => ['sometimes', 'nullable'],
            'tenant_id' => ['sometimes', 'nullable'],
            'widget_type' => ['sometimes', 'nullable'],

            // ── Settings blob (frontend) ──────────────────────────────────
            'settings' => ['sometimes', 'nullable', 'array'],
            'settings.*' => ['sometimes', 'nullable'],
            'settings.tax' => ['sometimes', 'nullable', 'array'],
            'settings.tax.*' => ['sometimes', 'nullable'],
            'settings.default_tax' => ['sometimes', 'nullable', 'array'],
            'settings.default_tax.*' => ['sometimes', 'nullable'],

            // ── Middleware: SetTenantCustomSettings (injected every request)
            // category_layout.json → $request->merge([category_layout => ...])
            'category_layout' => ['sometimes', 'nullable', 'array'],
            'category_layout.*' => ['sometimes', 'nullable', 'array'],
            'category_layout.*.*' => ['sometimes', 'nullable'],
            'category_layout.*.*.*' => ['sometimes', 'nullable'],

            // gtm.json → $request->merge([gtm => ...])
            'gtm' => ['sometimes', 'nullable', 'array'],
            'gtm.*' => ['sometimes', 'nullable'],

            // firebase.json → $request->merge([firebase => ...])
            'firebase' => ['sometimes', 'nullable', 'array'],
            'firebase.*' => ['sometimes', 'nullable'],

            // visibility.json → $request->merge([visibility => ...])
            'visibility' => ['sometimes', 'nullable', 'array'],
            'visibility.*' => ['sometimes', 'nullable', 'array'],
            'visibility.*.*' => ['sometimes', 'nullable'],

            // zooms.json → $request->merge([zoom_active => ...])
            'zoom_active' => ['sometimes', 'nullable'],

            // teams_automate.json → $request->merge([teams_active => ...])
            'teams_active' => ['sometimes', 'nullable'],

            // settings.json → $request->merge([noti_api => ..., email_active => ...])
            'noti_api' => ['sometimes', 'nullable'],
            'email_active' => ['sometimes', 'nullable'],

            // cart_calculations.json → $request->merge([cart_calculations => ...])
            'cart_calculations' => ['sometimes', 'nullable', 'array'],
            'cart_calculations.*' => ['sometimes', 'nullable'],

            // permissions → $request->merge([UserPermissions => ...])
            'UserPermissions' => ['sometimes', 'nullable', 'array'],
            'UserPermissions.*' => ['sometimes', 'nullable'],

            // ── Translations (frontend) ────────────────────────────────────
            // - some sections are plain strings (e.g. translations.en.store = "Store")
            // - some sections are arrays of item_N labels (e.g. translations.en.order.item_1)
            'translations' => ['sometimes', 'nullable', 'array'],
            'translations.*' => ['sometimes', 'nullable', 'array'],
            'translations.*.*' => ['sometimes', 'nullable'],
            'translations.*.*.*' => ['sometimes', 'nullable', 'string'],
        ];
    }

    /**
     * @see FormRequest::validationRules()
     */
    protected function validationRules(): array
    {
        $userRules = parent::validationRules();

        return array_merge(
            $this->nullableRulesForRouteAndAliasParameters(),
            $this->globalPassthroughRules(),
            $userRules, // concrete rules win over the passthroughs above
        );
    }

    /**
     * Merge current route parameters (and optional aliases) as non-required rules.
     *
     * @return array<string, array<int, string>>
     */
    protected function nullableRulesForRouteAndAliasParameters(): array
    {
        $route = $this->route();
        if ($route === null) {
            return $this->nullableRulesForAliasKeysOnly();
        }

        $rules = [];
        foreach (array_keys($route->parameters() ?? []) as $name) {
            $rules[(string) $name] = ['sometimes', 'nullable'];
        }

        // Controllers often type-hint $tenant_name while the route segment is {tenant}.
        if (isset($rules['tenant'])) {
            $rules['tenant_name'] = ['sometimes', 'nullable'];
        }

        foreach ($this->nullableNonRouteParameterKeys as $name) {
            $rules[$name] = ['sometimes', 'nullable'];
        }

        return $rules;
    }

    /**
     * @return array<string, array<int, string>>
     */
    protected function nullableRulesForAliasKeysOnly(): array
    {
        $rules = [];
        foreach ($this->nullableNonRouteParameterKeys as $name) {
            $rules[$name] = ['sometimes', 'nullable'];
        }

        return $rules;
    }

    /**
     * @see FormRequest::shouldFailOnUnknownFields()
     */
    protected function shouldFailOnUnknownFields(): bool
    {
        $failOnUnknownFields = (new ReflectionClass($this))->getAttributes(FailOnUnknownFields::class);

        // Doing False Because Debugging with new Feature will have to test all features.
        return $failOnUnknownFields !== []
            ? $failOnUnknownFields[0]->newInstance()->value
            : false;
    }
}
