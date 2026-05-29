<?php

namespace App\Http\Controllers\Tenant\Back\Json;

use App\Enums\DISK;
use App\Enums\Permission;
use App\Enums\TenantContextKey;
use App\Http\Controllers\Controller;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\Admin\MaitainenceInput;
use App\Http\Inputs\OrderInput;
use App\Http\Inputs\TaxInput;
use App\Http\Inputs\TenantInput;
use App\Http\Interfaces\Tenant\Back\Json\TenantInterface;
use App\Http\Requests\Tenant\Back\Json\TenantRequest;
use App\Http\Services\Tenant\Back\Json\OrderService;
use App\Http\Services\Tenant\Back\Json\TaxService;
use App\Http\Services\Tenant\Back\Json\TenantService;
use App\Http\Services\Tenant\Back\Json\WidgetService;
use App\Http\Traits\SecureToken;
use App\Http\Traits\TracksActivityTrait;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\DynamicFormMain;
use App\Models\Tenant\Back\ExpensesOrder;
use App\Models\Tenant\Back\Order;
use App\Models\Tenant\Back\Product;
use App\Models\Tenant\Back\Store;
use App\Models\Tenant\Back\Tax;
use App\Support\PerformanceProfiler;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class TenantJson extends Controller
{
    use SecureToken;
    use TracksActivityTrait;
    use UtalityTraits;

    private TenantService $tenantService;

    private TenantInterface $tenantInterface;

    private OrderService $orderService;

    private TaxService $taxService;

    private WidgetService $widgetService;

    public function __construct(
        TenantService $tenantService,
        TenantInterface $tenantInterface,
        OrderService $orderService,
        TaxService $taxService,
        WidgetService $widgetService,
    ) {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->tenantService = $tenantService;
        $this->tenantInterface = $tenantInterface;
        $this->orderService = $orderService;
        $this->taxService = $taxService;
        $this->widgetService = $widgetService;
    }

    /**
     * Display a listing of tenants.
     *
     * @return JsonResponse|null
     */
    public function index(TenantRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        //
    }

    /**
     * Show the form for creating a new tenant.
     *
     * @return void
     */
    public function create()
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        //
    }

    /**
     * Store a newly created tenant.
     *
     * @return JsonResponse|null
     */
    public function store(TenantRequest $request)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        //
    }

    /**
     * Display the specified tenant by ID.
     *
     * @return JsonResponse
     */
    public function show(TenantRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = TenantInput::fromRequest($requests);
        //
        $data = $this->tenantService->show($input, $tenant_name, $id);

        return $this->tenantInterface->show($requests, $id, $data);
        //
    }

    /**
     * Update the specified tenant.
     *
     * @return JsonResponse
     */
    public function update(TenantRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        //
        $input = TenantInput::fromRequest($requests);
        $data = $this->tenantService->update($input, $tenant_name, $id);

        Artisan::call('tenants:clear-cache', [
            '--tenant' => $tenant_name,
        ]);

        return $this->tenantInterface->update($requests, $id, $data);
    }

    /**
     * Remove the specified tenant.
     *
     * @return JsonResponse|null
     */
    public function destroy(TenantRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        //
    }

    /**
     * Display language-related data for the specified tenant.
     *
     * @return JsonResponse
     */
    public function lang_show(TenantRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        //
        $input = TenantInput::fromRequest($requests);
        $data = $this->tenantService->lang_show($input, $tenant_name, $id);

        return $this->tenantInterface->lang_show($requests, $id, $data);
    }

    /**
     * Update language-related data for the specified tenant.
     *
     * @return JsonResponse
     */
    public function lang_update(TenantRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        //
        $input = TenantInput::fromRequest($requests);
        $data = $this->tenantService->lang_update($input, $tenant_name, $id);

        // Artisan::call('tenants:clear-cache', [
        //     '--tenant' => $tenant_name,
        // ]);

        return $this->tenantInterface->lang_update($requests, $id, $data);
    }

    public function color_update(TenantRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        Cache::forget("tenant:{$tenant_name}:settings");
        //
        $input = TenantInput::fromRequest($requests);
        $data = $this->tenantService->color_update($input, $tenant_name, $id);

        Cache::forget("tenant:{$tenant_name}:settings");

        return $this->tenantInterface->color_update($requests, $id, $data);
    }

    /**
     * Get maintenance modal HTML and existing JSON config for a given tenant.
     */
    public function get_one_maitainence(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = MaitainenceInput::fromRequest($requests);
        $data = $this->tenantService->get_one_maitainence($input, $tenant_name);

        return $this->tenantInterface->get_one_maitainence($requests, $tenant_name, $data);
    }

    /**
     * Update or save maintenance settings as JSON for the specified tenant.
     */
    public function update_one_maitainence(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $inputData = array_merge($requests->all(), ['tenant_name' => $tenant_name]);
        $input = MaitainenceInput::fromArray($inputData);
        $data = $this->tenantService->update_one_maitainence($requests, $tenant_name);

        return $this->tenantInterface->update_one_maitainence($requests, $tenant_name, $data);
    }

    /**
     * Get One template as JSON for the specified tenant.
     *
     * @param  TenantInput  $input
     */
    public function get_one_template(TenantRequest $requests, $tenant_name, $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = TenantInput::fromRequest($requests);
        $data = $this->tenantService->get_one_template($input, $tenant_name, $id);

        return $this->tenantInterface->get_one_template($requests, $tenant_name, $data);
    }

    /**
     * Get All template as JSON for the specified tenant.
     */
    public function get_all_template(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = TenantInput::fromRequest($requests);
        $data = $this->tenantService->get_all_template($input, $tenant_name);

        return $this->tenantInterface->get_all_template($requests, $tenant_name, $data);
    }

    /**
     * Create A template as JSON for the specified tenant.
     *
     * @param  TenantInput  $input
     */
    public function create_template(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = TenantInput::fromRequest($requests);
        $data = $this->tenantService->create_template($input, $tenant_name);

        // Note: Template changes might not require immediate cache clear unless cached in TenantContext
        return $this->tenantInterface->create_template($requests, $tenant_name, $data);
    }

    /**
     * Update a template (same upsert logic as create; PUT for semantic clarity).
     *
     * @param  TenantInput  $input
     */
    public function update_template(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = TenantInput::fromRequest($requests);
        $data = $this->tenantService->create_template($input, $tenant_name);

        return $this->tenantInterface->update_template($requests, $tenant_name, $data);
    }

    /**
     * Delete a template by name (template_id from URL = template name).
     *
     * @param  TenantInput  $input
     */
    public function delete_template(TenantRequest $requests, $tenant_name, $template_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = TenantInput::fromRequest($requests);
        $data = $this->tenantService->delete_template($input, $tenant_name, $template_id);

        return $this->tenantInterface->delete_template($requests, $tenant_name, $data);
    }

    /**
     * Link Template and Category.
     *
     * @param  TenantInput  $input
     */
    public function set_template_by_category(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = TenantInput::fromRequest($requests);
        $data = $this->tenantService->set_template_by_category($input, $tenant_name);

        return $this->tenantInterface->set_template_by_category($requests, $tenant_name, $data);
    }

    /**
     * Get Template and Category.
     *
     * @param  TenantInput  $input
     */
    public function get_template_by_category(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = TenantInput::fromRequest($requests);
        $data = $this->tenantService->get_template_by_category($input, $tenant_name);

        return $this->tenantInterface->get_template_by_category($requests, $tenant_name, $data);
    }

    /**
     * Get Template and Category.
     *
     * @param  TenantInput  $input
     */
    public function get_formulas(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $cartCalcSettings = TenantContext::get(TenantContextKey::CART_CALCULATIONS->value);
        $data = [];
        $data['formulas'] = $cartCalcSettings;
        $input = OrderInput::fromArray(['del_flag' => true]);
        $cartResult = $this->orderService->get_cart($input);
        if (is_array($cartResult)) {
            $data['cart'] = empty($cartResult['data']) ? null : end($cartResult['data']);
        } else {
            $data['cart'] = $cartResult->last();
        }
        // $tax_inputs = TaxInput::fromArray(['sort_order' => 'desc', 'per_page' => '1']);
        // $tax_data = $this->taxService->index($tax_inputs);
        // $tax = $tax_data->items();
        // if (isset($tax) && count($tax) > 0) {
        //   $tax = $tax[0];
        // }
        $taxArray = TenantContext::get(TenantContextKey::DEFAULT_TAX->value);

        // hydrate array into a model
        $tax = new Tax;
        $tax->forceFill($taxArray);
        $tax->exists = true; //
        $data['cart']['tax_prcentage'] = $tax->tax_percentage ?? 10;

        return $this->tenantInterface->get_formulas($requests, $tenant_name, $data);
    }

    /**
     * Get Template and Category.
     *
     * @param  TenantInput  $input
     */
    public function update_formulas(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = TenantInput::fromRequest($requests);
        $data = $this->tenantService->update_formulas($input, $tenant_name);

        // Formulas might be cached in cart_calculations.json
        $tenantSettingPath = $tenant_name.'/settings/cart';
        Cache::forget($this->getTenantJsonCacheKey($tenant_name, $tenantSettingPath, 'cart_calculations.json'));

        return $this->tenantInterface->update_formulas($requests, $tenant_name, $data);
    }

    /**
     * Get Template and Category.
     *
     * @param  TenantInput  $input
     */
    public function get_store_status(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        // === Order side ===
        $tenantSettingPath = $tenant_name.'/settings/store';
        $data = $this->getJson('store_status.json', $tenantSettingPath, DISK::SETTING->value);
        foreach (Store::allTableList() as $table) {
            $data['store_table_list'][] = $table['label'];
        }

        return $this->tenantInterface->get_store_status($requests, $tenant_name, $data);
    }

    /**
     * Get Template and Category.
     *
     * @param  TenantInput  $input
     */
    public function set_store_status(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = TenantInput::fromRequest($requests);
        $data = $this->tenantService->set_store_status($input, $tenant_name);

        Cache::forget($this->getTenantJsonCacheKey($tenant_name, $tenant_name.'/settings/store', 'store_status.json'));

        return $this->tenantInterface->set_store_status($requests, $tenant_name, $data);
    }

    /**
     * Get Template and Category.
     *
     * @param  TenantInput  $input
     */
    public function get_order_status(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        // === Order side ===
        $tenantSettingPath = $tenant_name.'/settings/order';
        $orderData = $this->getJson('order_status.json', $tenantSettingPath, DISK::SETTING->value);
        // 1. Order List Columns
        foreach (Order::allTableList() as $idx => $table) {
            $orderData['order_table_list'][$idx] = $table['label'];
        }

        // 2. Order Product List Columns
        foreach (Order::getAllProductTable() as $idx => $table) {
            $orderData['order_product_table_list'][$idx] = $table['label'];
        }

        // === Product side ===
        $tenantSettingPath = $tenant_name.'/settings/product';
        $productData = $this->getJson('product_status.json', $tenantSettingPath, DISK::SETTING->value);

        foreach (Product::allTableList() as $idx => $table) {
            $productData['product_table_list'][$idx] = $table['label'];
        }

        // === Merge ===
        // product_table_list_defined belongs only in product_status.json. Legacy copies in
        // order_status.json would win here because $a + $b keeps the left operand's keys.
        unset($orderData['product_table_list_defined']);

        $data = $orderData + $productData;

        return $this->tenantInterface->get_order_status($requests, $tenant_name, $data);
    }

    /**
     * Get Template and Category.
     *
     * @param  TenantInput  $input
     */
    public function get_expense_status(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        // === Order side ===
        $tenantSettingPath = $tenant_name.'/settings/expense';
        $data = $this->getJson('expense_status.json', $tenantSettingPath, DISK::SETTING->value);
        foreach (ExpensesOrder::allTableList() as $idx => $table) {
            $data['expense_table_list'][$idx] = $table['label'];
        }
        $data['calculated_expense_table'] = $data['calculated_expense_table']['id'] ?? 3;

        return $this->tenantInterface->get_order_status($requests, $tenant_name, $data);
    }

    /**
     * Get Template and Category.
     *
     * @param  TenantInput  $input
     */
    public function set_expense_status(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = TenantInput::fromRequest($requests);
        $data = $this->tenantService->set_expense_status($input, $tenant_name);

        Cache::forget($this->getTenantJsonCacheKey($tenant_name, $tenant_name.'/settings/expense', 'expense_status.json'));

        return $this->tenantInterface->set_expense_status($requests, $tenant_name, $data);
    }

    /**
     * Get Template and Category.
     *
     * @param  TenantInput  $input
     */
    public function set_order_status(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = TenantInput::fromRequest($requests);
        $data = $this->tenantService->set_order_status($input, $tenant_name);

        Cache::forget($this->getTenantJsonCacheKey($tenant_name, $tenant_name.'/settings/order', 'order_status.json'));
        Cache::forget($this->getTenantJsonCacheKey($tenant_name, $tenant_name.'/settings/product', 'product_status.json'));

        return $this->tenantInterface->set_order_status($requests, $tenant_name, $data);
    }

    /**
     * Get Template and Category.
     *
     * @param  TenantInput  $input
     */
    public function get_order_request_status(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        // === Order side ===
        $tenantSettingPath = $tenant_name.'/settings/order';
        $data = $this->getJson('request_order_status.json', $tenantSettingPath, DISK::SETTING->value);
        foreach (DynamicFormMain::allTableList() as $table) {
            $data['order_request_table_list'][] = $table['label'];
        }

        return $this->tenantInterface->get_order_request_status($requests, $tenant_name, $data);
    }

    /**
     * Get Template and Category.
     *
     * @param  TenantInput  $input
     */
    public function set_order_request_status(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = TenantInput::fromRequest($requests);
        $data = $this->tenantService->set_order_request_status($input, $tenant_name);

        Cache::forget($this->getTenantJsonCacheKey($tenant_name, $tenant_name.'/settings/order', 'request_order_status.json'));

        return $this->tenantInterface->set_order_request_status($requests, $tenant_name, $data);
    }

    /**
     * Get Metric List for Chart.
     *
     * @param  TenantInput  $input
     */
    public function get_metrics_list(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $data = $this->widgetService->getMetricsList();

        return $this->tenantInterface->get_metrics_list($requests, $tenant_name, $data);
    }

    /**
     * Set Metric for Page.
     *
     * @param  TenantInput  $input
     */
    public function set_metrics_list(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = TenantInput::fromRequest($requests);
        $metrics = $this->widgetService->getMetricsList();
        $data = $this->tenantService->set_metrics_list($input, $tenant_name, $metrics);

        Cache::forget($this->getTenantJsonCacheKey($tenant_name, $tenant_name.'/settings/charts', 'metrics.json'));

        return $this->tenantInterface->set_metrics_list($requests, $tenant_name, $data);
    }

    /**
     * Get Selected Metric for Page.
     *
     * @param  TenantInput  $input
     */
    public function get_selected_metrics_list(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $metrics = $this->widgetService->getMetricsList();
        $data = $this->tenantService->get_selected_metrics($metrics);

        return $this->tenantInterface->get_selected_metrics_list($requests, $tenant_name, $data);
    }

    /**
     * Save or update an .htpasswd entry with the hashed password.
     *
     * @param  string  $domain
     * @param  string  $plainPassword
     * @return string The raw password (useful for showing to admin)
     */
    public function saveOrUpdateHtpasswdEntry(TenantRequest $requests, $tenant_name): string
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $toggle = $requests->enabled;
        TenantContext::set(TenantContextKey::BASIC_AUTH_TOGGLE->value, $toggle);
        $tenantSettingPath = $tenant_name.'/settings';
        $setting = [
            'basic_auth' => $toggle,
        ];
        $this->updateJson('settings.json', $setting, $tenantSettingPath, DISK::SETTING->value);

        $data = $this->tenantService->saveOrUpdateHtpasswdEntry(current_tenant(), $requests->password);

        // Unknown usage of .htpasswd in cache, but generally safe to ignore or implementation specific
        return $this->tenantInterface->saveOrUpdateHtpasswdEntry($requests, $data);
    }

    public function getBasicAuth(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $enabled =
          (bool) ((bool) env('BASIC_AUTH') || (bool) TenantContext::get(TenantContextKey::BASIC_AUTH_TOGGLE->value));
        $data['basic_auth_enabled'] = $enabled;
        $data['basic_auth_username'] = current_tenant();

        return $this->tenantInterface->saveOrUpdateHtpasswdEntry($requests, $data);
    }

    public function toggleBasicAuth(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $toggle = $requests->enabled;
        TenantContext::set(TenantContextKey::BASIC_AUTH_TOGGLE->value, $toggle);
        $tenantSettingPath = $tenant_name.'/settings';
        $setting = [
            'basic_auth' => $toggle,
        ];
        $this->updateJson('settings.json', $setting, $tenantSettingPath, DISK::SETTING->value);

        $data['basic_auth_enabled'] = $toggle;
        $data['basic_auth_username'] = current_tenant();

        // Unknown usage
        return $this->tenantInterface->saveOrUpdateHtpasswdEntry($requests, $data);
    }

    public function getLoginHistory(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::ADMIN, Permission::SUPPLIER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = TenantInput::fromRequest($requests);
        $data = $this->tenantService->getLoginHistory($input);

        return $this->tenantInterface->getLoginHistory($requests, $data);
    }

    public function batch_logs(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::ADMIN, Permission::SUPPLIER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = TenantInput::fromRequest($requests);
        $data = $this->tenantService->batch_logs($input);

        return $this->tenantInterface->batch_logs($requests, $data);
    }

    public function batch_queue_logs(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::ADMIN, Permission::SUPPLIER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = TenantInput::fromRequest($requests);
        $data = $this->tenantService->batch_queue_logs($input);

        return $this->tenantInterface->batch_queue_logs($requests, $data);
    }

    public function getZoom(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $tenantSettingPath = $tenant_name.'/settings';
        $data = $this->getJson('zooms.json', $tenantSettingPath, DISK::SETTING->value);

        return $this->tenantInterface->getZoom($requests, $data);
    }

    public function addZoom(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $toggle = $requests->enabled;
        TenantContext::set(TenantContextKey::ZOOM_AUTH_TOGGLE->value, $toggle);
        $tenantSettingPath = $tenant_name.'/settings';
        $setting = [];
        if (! empty($requests->secret)) {
            $setting = [
                'zoom_active' => $toggle,
                'zoom_webhook_url' => $requests->webhook_url,
                'zoom_secret' => $this->encryptPayload($requests->secret),
            ];
        } else {
            $setting = [
                'zoom_active' => false,
            ];
        }

        $this->updateJson('zooms.json', $setting, $tenantSettingPath, DISK::SETTING->value);

        // $setting['zoom_active'] = $toggle;
        Cache::forget($this->getTenantJsonCacheKey($tenant_name, $tenant_name.'/settings', 'zooms.json'));

        return $this->tenantInterface->addZoom($requests, $setting);
    }

    public function toggleZoom(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $toggle = $requests->enabled;
        TenantContext::set(TenantContextKey::ZOOM_AUTH_TOGGLE->value, $toggle);
        $tenantSettingPath = $tenant_name.'/settings';
        $setting = [
            'zoom_active' => $toggle,
        ];
        $this->updateJson('zooms.json', $setting, $tenantSettingPath, DISK::SETTING->value);

        $data['zoom_active'] = $toggle;

        Cache::forget($this->getTenantJsonCacheKey($tenant_name, $tenant_name.'/settings', 'zooms.json'));

        return $this->tenantInterface->addZoom($requests, $data);
    }

    public function getTeams(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $tenantSettingPath = $tenant_name.'/settings';
        $data = $this->getJson('teams_automate.json', $tenantSettingPath, DISK::SETTING->value);

        return $this->tenantInterface->getTeams($requests, $data);
    }

    public function addTeams(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $toggle = $requests->enabled;
        TenantContext::set(TenantContextKey::TEAMS_AUTH_TOGGLE->value, $toggle);
        $tenantSettingPath = $tenant_name.'/settings';
        $setting = [
            'teams_active' => $toggle,
            'teams_webhook_url' => $requests->webhook_url,
        ];

        $this->updateJson('teams_automate.json', $setting, $tenantSettingPath, DISK::SETTING->value);

        // $setting['zoom_active'] = $toggle;
        Cache::forget($this->getTenantJsonCacheKey($tenant_name, $tenant_name.'/settings', 'teams_automate.json'));

        return $this->tenantInterface->addTeams($requests, $setting);
    }

    public function toggleTeams(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $toggle = $requests->enabled;
        TenantContext::set(TenantContextKey::ZOOM_AUTH_TOGGLE->value, $toggle);
        $tenantSettingPath = $tenant_name.'/settings';
        $setting = [
            'teams_active' => $toggle,
        ];
        $this->updateJson('teams_automate.json', $setting, $tenantSettingPath, DISK::SETTING->value);

        $data['teams_active'] = $toggle;

        Cache::forget($this->getTenantJsonCacheKey($tenant_name, $tenant_name.'/settings', 'teams_automate.json'));

        return $this->tenantInterface->addTeams($requests, $data);
    }

    public function getNotifications(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $tenantSettingPath = $tenant_name.'/settings';
        $data = $this->getJson('settings.json', $tenantSettingPath, DISK::SETTING->value);

        return $this->tenantInterface->getNotifications($requests, $data);
    }

    public function toggleNotifications(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $toggle = $requests->enabled;
        TenantContext::set(TenantContextKey::NOTI_AUTH_TOGGLE->value, $toggle);
        $tenantSettingPath = $tenant_name.'/settings';

        $data = $this->getJson('settings.json', $tenantSettingPath, DISK::SETTING->value);
        $data = [
            'notifications_active' => $toggle,
        ];
        $this->updateJson('settings.json', $data, $tenantSettingPath, DISK::SETTING->value);

        $data['notifications_active'] = $toggle;

        Cache::forget($this->getTenantJsonCacheKey($tenant_name, $tenant_name.'/settings', 'settings.json'));

        return $this->tenantInterface->getNotifications($requests, $data);
    }

    public function getEmails(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $tenantSettingPath = $tenant_name.'/settings';
        $data = $this->getJson('settings.json', $tenantSettingPath, DISK::SETTING->value);

        return $this->tenantInterface->getEmails($requests, $data);
    }

    public function toggleEmails(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $toggle = $requests->enabled;
        TenantContext::set(TenantContextKey::EMAIL_AUTH_TOGGLE->value, $toggle);
        $tenantSettingPath = $tenant_name.'/settings';

        $data = $this->getJson('settings.json', $tenantSettingPath, DISK::SETTING->value);
        $data = [
            'email_active' => $toggle,
        ];
        $this->updateJson('settings.json', $data, $tenantSettingPath, DISK::SETTING->value);

        $data['email_active'] = $toggle;

        Cache::forget($this->getTenantJsonCacheKey($tenant_name, $tenant_name.'/settings', 'settings.json'));

        return $this->tenantInterface->getNotifications($requests, $data);
    }

    public function noti_pattern_index(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::ADMIN, Permission::SUPPLIER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $input = TenantInput::fromRequest($requests);
        $data = $this->tenantService->noti_pattern_index($input);

        return $this->tenantInterface->noti_pattern_index($requests, $data);
    }

    public function noti_pattern_store(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::ADMIN, Permission::SUPPLIER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $input = TenantInput::fromRequest($requests);
        $data = $this->tenantService->noti_pattern_store($input);

        return $this->tenantInterface->noti_pattern_store($requests, $data);
    }

    public function noti_pattern_edit(TenantRequest $requests, $tenant_name, $tenant_names, $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::ADMIN, Permission::SUPPLIER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $input = TenantInput::fromRequest($requests);
        $input->id = $id;
        $data = $this->tenantService->noti_pattern_edit($input, $id);

        return $this->tenantInterface->noti_pattern_edit($requests, $data);
    }

    public function noti_pattern_update(TenantRequest $requests, $tenant_name, $tenant_names, $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::ADMIN, Permission::SUPPLIER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $input = TenantInput::fromRequest($requests);
        $input->id = $id;
        $data = $this->tenantService->noti_pattern_update($input, $id);

        return $this->tenantInterface->noti_pattern_update($requests, $data);
    }

    public function noti_pattern_delete(TenantRequest $requests, $tenant_name, $tenant_names, $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::ADMIN, Permission::SUPPLIER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $input = TenantInput::fromRequest($requests);
        $input->id = $id;
        $data = $this->tenantService->noti_pattern_delete($input, $id);

        return $this->tenantInterface->noti_pattern_delete($requests, $data);
    }

    public function toggleOrderSettings(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        // Define path for settings file
        $tenantSettingPath = $tenant_name.'/settings/order';

        // Load current settings
        $order_settings = $this->getJson('order_settings.json', $tenantSettingPath, DISK::SETTING->value);

        // Prepare update array (only include non-null or non-empty fields)
        $data = [];

        if (! is_null($requests->supplier_delivery_slip)) {
            $data['supplier_delivery_slip'] = $requests->supplier_delivery_slip;
        }

        if (! is_null($requests->supplier_delivery_service)) {
            $data['supplier_delivery_service'] = $requests->supplier_delivery_service;
        }

        if (! is_null($requests->supplier_delivery_time)) {
            $data['supplier_delivery_time'] = $requests->supplier_delivery_time;
        }

        if (! is_null($requests->hq_delivery_slip)) {
            $data['hq_delivery_slip'] = $requests->hq_delivery_slip;
        }
        if (! is_null($requests->hq_delivery_service)) {
            $data['hq_delivery_service'] = $requests->hq_delivery_service;
        }
        if (! is_null($requests->hq_delivery_time)) {
            $data['hq_delivery_time'] = $requests->hq_delivery_time;
        }
        if (! is_null($requests->default_sidebar_open)) {
            $data['default_sidebar_open'] = $requests->default_sidebar_open;
        }

        if (! is_null($requests->use_inventory_management)) {
            $data['use_inventory_management'] = $requests->use_inventory_management;
        }

        if (! is_null($requests->order_price_policy)) {
            $data['order_price_policy'] = $requests->order_price_policy;
        }

        // Only update if we actually have something to change
        if (! empty($data)) {
            // Merge with existing settings so other keys are preserved
            $merged = array_merge($order_settings ?? [], $data);

            $this->updateJson('order_settings.json', $merged, $tenantSettingPath, DISK::SETTING->value);
        }

        // Clear tenant cache to reflect new settings immediately
        Artisan::call('tenants:clear-cache', [
            '--tenant' => $tenant_name,
        ]);

        return $this->tenantInterface->toggleOrderSettings($requests, $data);
    }

    public function getOrderSettings(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        // Define path for settings file
        $tenantSettingPath = $tenant_name.'/settings/order';

        // Load current settings
        $order_settings = $this->getJson('order_settings.json', $tenantSettingPath, DISK::SETTING->value);

        // Return updated notifications or result
        return $this->tenantInterface->toggleOrderSettings($requests, $order_settings);
    }

    public function clearCache(TenantRequest $request, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        try {
            // run command with the tenant option
            Artisan::call('tenants:clear-cache', [
                '--tenant' => $tenant_name,
            ]);
            $this->addRecentActivity('キャッシュをクリアしました。');

            return response()->json([
                'success' => true,
                'message' => "キャッシュをクリアしました。（tenant: {$tenant_name}）",
            ]);
        } catch (\Throwable $e) {
            return response()->json(
                [
                    'success' => false,
                    'message' => 'キャッシュクリア失敗: '.$e->getMessage(),
                ],
                500,
            );
        }
    }

    public function showTimeSettings(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        // Define path for settings file
        $tenantSettingPath = $tenant_name.'/settings/order';

        // Load current settings
        $order_settings = $this->getJson('order_settings.json', $tenantSettingPath, DISK::SETTING->value);
        $order_settings['data_register_end_days'] = $order_settings['data_register_end_days'] ?? 7;
        $order_settings['final_approval_days'] = $order_settings['final_approval_days'] ?? 14;

        // Return updated notifications or result
        return $this->tenantInterface->toggleOrderSettings($requests, $order_settings);
    }

    public function updateTimeSettings(TenantRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        // Define path for settings file
        $tenantSettingPath = $tenant_name.'/settings/order';

        // Load current settings
        $order_settings = $this->getJson('order_settings.json', $tenantSettingPath, DISK::SETTING->value);
        $data = [];

        if (! is_null($requests->data_register_end_days)) {
            $data['data_register_end_days'] = $requests->data_register_end_days;
        }

        if (! is_null($requests->final_approval_days)) {
            $data['final_approval_days'] = $requests->final_approval_days;
        }
        if (! empty($data)) {
            // Merge with existing settings so other keys are preserved
            $merged = array_merge($order_settings ?? [], $data);

            $this->updateJson('order_settings.json', $merged, $tenantSettingPath, DISK::SETTING->value);
        }

        // Clear tenant cache to reflect new settings immediately
        Artisan::call('tenants:clear-cache', [
            '--tenant' => $tenant_name,
        ]);

        return $this->tenantInterface->toggleOrderSettings($requests, $data);
    }

    /**
     * GET /api/backend/{tenant}/holiday_settings
     */
    public function holiday_show(TenantRequest $request, string $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $holidays = $this->getJson('holidays.json', 'settings', DISK::PRIVATE->value);

        // Normalize shape
        $meta = isset($holidays['meta']) && is_array($holidays['meta']) ? $holidays['meta'] : [];
        $holidays = isset($holidays['holidays']) && is_array($holidays['holidays']) ? $holidays['holidays'] : [];

        $defaults = [
            'meta' => [
                'country' => 'JP',
                'year' => 2026,
                'timezone' => 'Asia/Tokyo',
                'date_format' => 'YYYY-MM-DD',
                'notes' => [
                    'This is a national holiday map (国民の祝日).',
                    'Substitute holidays (振替休日) are included when applicable.',
                ],
            ],
            'holidays' => new \stdClass, // keep object shape when empty
        ];

        return $this->send_api(Response::HTTP_OK, [
            'meta' => array_merge($defaults['meta'], $meta),
            'holidays' => $holidays,
        ]);
    }

    public function holiday_store(TenantRequest $request, string $tenant)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $payload = $request->validate([
            'meta' => ['required', 'array'],
            'meta.country' => ['nullable', 'string'],
            'meta.year' => ['nullable', 'integer'],
            'meta.timezone' => ['nullable', 'string'],
            'meta.date_format' => ['nullable', 'string'],
            'meta.notes' => ['nullable', 'array'],

            'holidays' => ['required', 'array'],
        ]);

        // Validate date keys: YYYY-MM-DD
        foreach (array_keys($payload['holidays']) as $dateKey) {
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $dateKey)) {
                return response()->json(
                    [
                        'status' => 'ng',
                        'message' => "Invalid date key: {$dateKey}. Expected YYYY-MM-DD.",
                    ],
                    Response::HTTP_UNPROCESSABLE_ENTITY,
                );
            }
        }

        // Optional: validate each holiday object fields (minimal)
        foreach ($payload['holidays'] as $dateKey => $h) {
            if (! is_array($h)) {
                return response()->json(
                    [
                        'status' => 'ng',
                        'message' => "Holiday value must be an object: {$dateKey}",
                    ],
                    Response::HTTP_UNPROCESSABLE_ENTITY,
                );
            }
            // type is required in your schema
            if (empty($h['type'])) {
                return response()->json(
                    [
                        'status' => 'ng',
                        'message' => "Holiday type is required: {$dateKey}",
                    ],
                    Response::HTTP_UNPROCESSABLE_ENTITY,
                );
            }
        }

        $this->updateJson('holidays.json', $payload, 'settings', DISK::PRIVATE->value);

        Cache::forget($this->getTenantJsonCacheKey($tenant, 'settings', 'holidays.json'));

        return $this->send_api(Response::HTTP_CREATED, $payload);
    }

    public function get_rental_settings(string $tenant_name)
    {
        $settings = $this->tenantService->get_rental_settings($tenant_name);

        return $this->send_api(Response::HTTP_OK, $settings);
    }

    public function set_rental_settings(TenantRequest $request, string $tenant_name)
    {
        $inputs = TenantInput::fromRequest($request);
        $result = $this->tenantService->set_rental_settings($inputs, $tenant_name);

        return $this->send_api(Response::HTTP_CREATED, ['success' => $result]);
    }
}
