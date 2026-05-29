<?php

namespace App\Http\Controllers\Tenant\Back\Json;

use App\Enums\DISK;
use App\Enums\Permission;
use App\Enums\TenantContextKey;
use App\Http\Controllers\Controller;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\OrderInput;
use App\Http\Inputs\SupplierInput;
use App\Http\Interfaces\Tenant\Back\Json\OrderInterface;
use App\Http\Requests\Tenant\Back\Json\OrderRequest;
use App\Http\Services\Tenant\Back\Json\OrderService;
use App\Http\Services\Tenant\Back\Json\SupplierService;
use App\Http\Services\Tenant\Back\Json\TaxService;
use App\Http\Traits\DeliveryCalculationTrait;
use App\Http\Traits\PatternTraits;
use App\Http\Traits\UtalityTraits;
use App\Models\System\BaseModel;
use App\Models\Tenant\Back\Order;
use App\Models\Tenant\Back\Product;
use App\Models\Tenant\Back\Store;
use App\Models\Tenant\Back\StoreHasUser;
use App\Models\Tenant\Back\Supplier;
use App\Models\Tenant\Back\SupplierStoreGroupHasStore;
use App\Models\Tenant\Back\Tax;
use App\Models\Tenant\Cart;
use App\Support\CartCache;
use App\Support\PerformanceProfiler;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Class OrderJson
 *
 * Handles CRUD operations for orders and shopping cart functionality.
 * All routes require ADMIN permission.
 */
class OrderJson extends Controller
{
    use DeliveryCalculationTrait;
    use PatternTraits;
    use UtalityTraits;

    private OrderService $orderService;

    private OrderInterface $orderInterface;

    private SupplierService $supplierService;

    private TaxService $taxService;

    /**
     * Constructor
     */
    public function __construct(
        OrderService $orderService,
        OrderInterface $orderInterface,
        TaxService $taxService,
        SupplierService $supplierService,
    ) {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->orderService = $orderService;
        $this->orderInterface = $orderInterface;
        $this->taxService = $taxService;
        $this->supplierService = $supplierService;
    }

    /**
     * Display a listing of the orders.
     *
     * @return JsonResponse
     */
    public function index(OrderRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $permissions = array_merge(Permission::defaultViewPermissions(), [Permission::VIEW_ORDER_HISTORY]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = OrderInput::fromRequest($requests);
        $this->applyUserSupplierRestrictions($input);

        DB::enableQueryLog();
        $data = $this->orderService->index($input);
        \Illuminate\Support\Facades\Log::info('ORDER INDEX QUERY LOG', DB::getQueryLog());

        //
        return $this->orderInterface->index($requests, $data);
    }

    /**
     * Store a newly created order.
     *
     * @return JsonResponse
     */
    public function store(OrderRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $permissions = array_merge(Permission::defaultViewPermissions(), [Permission::CREATE_STANDARD_ORDER]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = OrderInput::fromRequest($requests);
        $data = $this->orderService->store($input);

        //
        return $this->orderInterface->store($requests, $data);
    }

    /**
     * Display the specified order.
     *
     * @return JsonResponse
     */
    public function show(OrderRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $permissions = array_merge(Permission::defaultViewPermissions(), [Permission::VIEW_STANDARD_ORDER]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = OrderInput::fromRequest($requests);
        // $data = $this->orderService->importExpense($id);
        // tenant_trans('welcome')
        $data = $this->orderService->show($input, $tenant_name, $id);

        // //
        return $this->orderInterface->show($requests, $id, $data);
    }

    /**
     * Update an existing order.
     *
     * @return JsonResponse
     */
    public function update(OrderRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $permissions = array_merge(Permission::defaultViewPermissions(), [Permission::CREATE_STANDARD_ORDER]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = OrderInput::fromRequest($requests);
        $data = $this->orderService->update($input, $tenant_name, $id);

        //
        return $this->orderInterface->update($requests, $tenant_name, $data);
    }

    /**
     * Delete an order.
     *
     * @return JsonResponse
     */
    public function destroy(OrderRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $permissions = array_merge(Permission::defaultViewPermissions(), [Permission::CREATE_STANDARD_ORDER]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = OrderInput::fromRequest($requests);
        $data = $this->orderService->destroy($input, $tenant_name, $id);

        //
        return $this->orderInterface->destroy($requests, $id, $data);
    }

    /**
     * Display a list of orders associated with a specific supplier.
     *
     * @return JsonResponse
     */
    public function order_list_supplier(OrderRequest $requests, string $tenant_name, string $supplier_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $permissions = array_merge(Permission::defaultViewPermissions(), [Permission::VIEW_STANDARD_ORDER]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = OrderInput::fromRequest($requests);
        $data = $this->orderService->order_list_supplier($input, $tenant_name, $supplier_id);

        //
        return $this->orderInterface->order_list_supplier($requests, $supplier_id, $data);
    }

    /**
     * Add a product to the shopping cart.
     *
     * @return JsonResponse
     */
    public function add_to_cart(OrderRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $permissions = array_merge(Permission::defaultViewPermissions(), [Permission::CREATE_STANDARD_ORDER]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = OrderInput::fromRequest($requests);
        $data = $this->orderService->add_to_cart($input);

        //
        return $this->orderInterface->add_to_cart($requests, $data);
    }

    /**
     * Update an item in the shopping cart.
     *
     * @param  mixed  $cart_id
     * @return JsonResponse
     */
    public function update_cart(OrderRequest $requests, string $tenant_name, $cart_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $permissions = array_merge(Permission::defaultViewPermissions(), [Permission::CREATE_STANDARD_ORDER]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = OrderInput::fromRequest($requests);
        $data = $this->orderService->update_cart($input, $cart_id);

        //
        return $this->orderInterface->update_cart($requests, $cart_id, $data);
    }

    /**
     * Remove an item from the shopping cart.
     *
     * @param  mixed  $cart_id
     * @return JsonResponse
     */
    public function delete_cart(OrderRequest $requests, string $tenant_name, $cart_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $permissions = array_merge(Permission::defaultViewPermissions(), [Permission::CREATE_STANDARD_ORDER]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = OrderInput::fromRequest($requests);
        $data = $this->orderService->delete_cart($input, $cart_id);

        //
        return $this->orderInterface->delete_cart($requests, $cart_id, $data);
    }

    /**
     * Remove multiple items from the shopping cart.
     *
     * @return JsonResponse
     */
    public function bulk_delete_cart(OrderRequest $requests, string $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $permissions = array_merge(Permission::defaultViewPermissions(), [Permission::CREATE_STANDARD_ORDER]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = OrderInput::fromRequest($requests);
        $cart_ids = $requests->cart_ids ?? [];

        if (! is_array($cart_ids)) {
            return $this->error_send(Response::HTTP_BAD_REQUEST, new Exception('cart_ids must be an array'));
        }

        $data = $this->orderService->bulk_delete_cart($input, $cart_ids);

        return $this->orderInterface->bulk_delete_cart($requests, $tenant_name, $data);
    }

    /**
     * Export cart items as CSV.
     *
     * @return StreamedResponse
     */
    public function exportCsvCart(OrderRequest $requests)
    {
        set_time_limit(180);
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $permissions = array_merge(Permission::defaultViewPermissions(), [Permission::CREATE_STANDARD_ORDER]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = OrderInput::fromRequest($requests);

        return $this->orderService->exportCsvCart($input);
    }

    /**
     * Export download cart items as ZIP containing files and CSV index.
     *
     * @return BinaryFileResponse
     */
    public function exportZipDownloadCart(OrderRequest $requests)
    {
        set_time_limit(180);
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $permissions = array_merge(Permission::defaultViewPermissions(), [Permission::DL_STANDARD_ORDER_DATA]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = OrderInput::fromRequest($requests);

        return $this->orderService->exportZipDownloadCart($input);
    }

    /**
     * Retrieve all items currently in the shopping cart.
     *
     * @return JsonResponse
     */
    public function get_cart(OrderRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $permissions = array_merge(Permission::defaultViewPermissions(), [
            Permission::CREATE_STANDARD_ORDER,
            Permission::VIEW_STANDARD_ORDER,
        ]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = OrderInput::fromRequest($requests);
        $data = $this->orderService->get_cart($input);

        $taxArray = TenantContext::get(TenantContextKey::DEFAULT_TAX->value);
        if (! is_array($taxArray) || empty($taxArray)) {
            $taxArray = [
                'tax_id' => 0,
                'tax_name' => 'default',
                'tax_percentage' => 0,
                'tax_type' => 'exclusive',
                'rounding_mode' => 'round',
                'rounding_unit' => 1,
                'apply_scope' => 'total',
            ];
        }

        // hydrate array into a model
        $taxModel = new Tax;
        $taxModel->forceFill($taxArray);
        $taxModel->exists = true; // mark as coming from DB (optional)

        // now you can use it like a real model
        $data['tax'] = $taxModel;

        //
        return $this->orderInterface->get_cart($requests, $data);
    }

    /**
     * Retrieve all items currently in the shopping cart.
     *
     * @return JsonResponse
     */
    public function sync_prices(OrderRequest $requests)
    {
        $permissions = array_merge(Permission::defaultViewPermissions(), [
            Permission::CREATE_STANDARD_ORDER,
            Permission::VIEW_STANDARD_ORDER,
        ]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $userId = current_user()->id;
        $cartItems = \App\Models\Tenant\Back\Cart::where('user_id', $userId)
            ->where('del_flag', \App\Models\Tenant\Back\Cart::STATUS_ACTIVE)
            ->with('product')
            ->get();

        foreach ($cartItems as $item) {
            if ($item->product) {
                // Update to the latest price
                $item->unit_price_at_add = $item->product->default_price;
                $item->save();
            }
        }

        CartCache::bump($userId);
        Cache::forget(current_tenant()."_notification_price_changes:{$userId}");

        return response()->json(['status' => 'ok', 'message' => 'Prices synced.']);
    }

    /**
     * Retrieve all items currently in the shopping cart.
     *
     * @return JsonResponse
     */
    public function get_cart_id_by_product(OrderRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $permissions = array_merge(Permission::defaultViewPermissions(), [
            Permission::CREATE_STANDARD_ORDER,
            Permission::VIEW_STANDARD_ORDER,
        ]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = OrderInput::fromRequest($requests);
        $data = $this->orderService->get_cart_id_by_product($input);

        //
        return $this->orderInterface->get_cart_id_by_product($requests, $data);
    }

    /**
     * Retrieve items count currently in the shopping cart.
     *
     * @return JsonResponse
     */
    public function get_cart_count(OrderRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $permissions = array_merge(Permission::defaultViewPermissions(), [
            Permission::CREATE_STANDARD_ORDER,
            Permission::VIEW_STANDARD_ORDER,
        ]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = OrderInput::fromRequest($requests);
        $data = $this->orderService->get_cart_count($input);

        //
        return $this->orderInterface->get_cart_id_by_product($requests, $data);
    }

    /**
     * Convert shopping cart contents into an order.
     *
     * @return JsonResponse
     */
    public function cart_to_order(OrderRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::CREATE_STANDARD_ORDER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = OrderInput::fromRequest($requests);

        $data = $this->orderService->cart_to_order($input);

        //
        return $this->orderInterface->cart_to_order($requests, $data);
    }

    /**
     * Approve Order for Supplier
     *
     * @return JsonResponse
     */
    public function approve_reject(OrderRequest $requests, $tenant_name, $order_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        // $permissions = array_merge(Permission::defaultViewPermissions(), [
        //   Permission::SUPPLIER_APPROVAL,
        //   Permission::VIEW_STANDARD_ORDER,
        // ]);
        // $default_permissions = $permissions; // array<Permission>
        // $default_permission_strings = array_map(fn($p) => $p->toString(), $default_permissions);

        // $supplier_permissions = $this->supplierService->getAllSupplierPermissions(); // array<string>

        // $all_permissions = array_merge($default_permission_strings, $supplier_permissions);
        // if (!has_any_permission($all_permissions)) {
        //   return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        // }
        $input = OrderInput::fromRequest($requests);
        $input->id = $order_id;
        $data = $this->orderService->approve_reject($input);

        return $this->orderInterface->approve_reject($requests, $data);
    }

    public function force_order_status_change(OrderRequest $requests, $tenant_name, $order_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $permissions = array_merge(Permission::defaultViewPermissions(), [Permission::FORCE_STATUS_CHANGE]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        // $order_id = $input->order_id;
        $input = OrderInput::fromRequest($requests);
        $input->id = $order_id;
        $data = $this->orderService->force_order_status_change($input);

        //
        return $this->orderInterface->force_order_status_change($requests, $data);
    }

    public function export_order(OrderRequest $requests, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        // $permissions = array_merge(Permission::defaultViewPermissions(), [Permission::FORCE_STATUS_CHANGE]);

        // if (!has_any_permission($permissions)) {
        //   return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        // }
        // $order_id = $input->order_id;
        $input = OrderInput::fromRequest($requests);
        $this->applyUserSupplierRestrictions($input);

        return $this->orderService->export_order($input);
    }

    public function forceApproveStatusChange(OrderRequest $requests, string $tenant_name, int $order_id, int $approval_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $permissions = array_merge(Permission::defaultViewPermissions(), [Permission::FORCE_STATUS_CHANGE]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = OrderInput::fromRequest($requests);
        $data = $this->orderService->forceApproveStatusChange($input);

        return $this->orderInterface->forceApproveStatusChange($requests, $data);
    }

    /**
     * Add products to the download cart.
     *
     * @return JsonResponse
     */
    public function add_to_download_cart(OrderRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $permissions = array_merge(Permission::defaultViewPermissions(), [Permission::DL_STANDARD_ORDER_DATA]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $input = OrderInput::fromRequest($requests);
        $data = $this->orderService->add_to_download_cart($input);

        return $this->orderInterface->add_to_download_cart($requests, $data);
    }

    /**
     * Remove a single item from the download cart.
     *
     * @param  mixed  $download_cart_id
     * @return JsonResponse
     */
    public function delete_download_cart(OrderRequest $requests, string $tenant_name, $download_cart_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $permissions = array_merge(Permission::defaultViewPermissions(), [Permission::DL_STANDARD_ORDER_DATA]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $input = OrderInput::fromRequest($requests);
        $data = $this->orderService->delete_download_cart($input, $download_cart_id);

        return $this->orderInterface->delete_download_cart($requests, $download_cart_id, $data);
    }

    /**
     * Bulk remove items from the download cart by product IDs.
     * (product_id accepts scalar, array, or comma-separated string)
     *
     * @return JsonResponse
     */
    public function delete_download_cart_by_products(OrderRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $permissions = array_merge(Permission::defaultViewPermissions(), [Permission::DL_STANDARD_ORDER_DATA]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = OrderInput::fromRequest($requests);
        $data = $this->orderService->delete_download_cart_by_products($input);

        return $this->orderInterface->delete_download_cart_by_products($requests, $data);
    }

    /**
     * Clear all active items from the download cart.
     *
     * @return JsonResponse
     */
    public function clear_download_cart(OrderRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $permissions = array_merge(Permission::defaultViewPermissions(), [Permission::DL_STANDARD_ORDER_DATA]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $input = OrderInput::fromRequest($requests);
        $data = $this->orderService->clear_download_cart($input);

        return $this->orderInterface->clear_download_cart($requests, $data);
    }

    /**
     * Retrieve current user's download cart items.
     *
     * @return JsonResponse
     */
    public function get_download_cart(OrderRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $permissions = array_merge(Permission::defaultViewPermissions(), [
            Permission::CREATE_STANDARD_ORDER,
            Permission::DL_STANDARD_ORDER_DATA,
        ]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $input = OrderInput::fromRequest($requests);
        $data = $this->orderService->get_download_cart($input);

        return $this->orderInterface->get_download_cart($requests, $data);
    }

    /**
     * Display a listing of the order import patterns.
     *
     * @return JsonResponse
     */
    public function order_export_template(OrderRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $data['patterns'] = Order::$common_pattern;
        $tenantSettingPath = current_tenant().'/settings/order';
        $orderData = $this->getJson('order_export.json', $tenantSettingPath, DISK::SETTING->value);
        $data['selected'] = $orderData['pattern_name'] ?? 'common_1';

        $namespace = 'App\\Models\\Tenant\\Back\\';
        $path = app_path('Models/Tenant/Back');

        $result = [];

        foreach (File::allFiles($path) as $file) {
            $filename = $file->getFilename();

            if (! str_ends_with($filename, '.php')) {
                continue;
            }

            $className = pathinfo($filename, PATHINFO_FILENAME);
            $fqcn = $namespace.$className;

            // skip if class does not exist or is not a model
            if (! class_exists($fqcn) || ! is_subclass_of($fqcn, BaseModel::class)) {
                continue;
            }

            // instantiate model safely
            try {
                $model = new $fqcn;
            } catch (\Throwable $e) {
                continue;
            }

            // --------- IMPORTANT PART ---------
            // detect csvMapping support
            $hasCsvMapping =
              property_exists($model, 'csvMapping') ||
              method_exists($model, 'getCsvMappingAttribute') ||
              array_key_exists('csvMapping', $model->getAttributes()) ||
              in_array('csvMapping', $model->getAppends() ?? []);

            if ($hasCsvMapping) {
                $result[$className] = $fqcn;
            }
        }
        $data['class_options'] = $result;

        return $this->orderInterface->index($requests, $data);
    }

    /**
     * Set the selected order import pattern.
     *
     * @return JsonResponse
     */
    public function set_order_export_template(OrderRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $pattern_name = $requests->pattern_name;
        $tenantSettingPath = current_tenant().'/settings/order';
        $orderData = $this->getJson('order_export.json', $tenantSettingPath, DISK::SETTING->value);
        $orderData['pattern_name'] = $pattern_name;
        $this->saveJson('order_export.json', $orderData, $tenantSettingPath, DISK::SETTING->value);
        $orderData = $this->getJson('order_export.json', $tenantSettingPath, DISK::SETTING->value);

        return $this->orderInterface->index($requests, $orderData);
    }

    public function import_new_pattern(OrderRequest $req)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        // $validated = $req->validated();

        // ---------- header_rows decode ----------
        // ---------- header_rows decode ----------
        $rawInput = $req->header_rows;
        $headerRows = [];

        // Try to parse as JSON array if it looks like one
        if (is_string($rawInput) && str_starts_with(trim($rawInput), '[')) {
            $decoded = json_decode($rawInput, true);
            if (is_array($decoded)) {
                foreach ($decoded as $val) {
                    if (is_numeric($val)) {
                        $headerRows[] = (int) $val;
                    }
                }
            }
        } else {
            // Treat as comma-separated string (e.g. "1" or "1,2")
            $parts = explode(',', (string) $rawInput);
            foreach ($parts as $part) {
                $part = trim($part);
                if ($part === '') {
                    continue;
                }
                if (ctype_digit($part)) {
                    $headerRows[] = (int) $part;
                }
            }
        }

        // fallback: no valid header rows → use start_row - 1
        if (empty($headerRows)) {
            $headerRows = [(int) $req->start_row - 1];
        }

        $headerRows = array_values(array_unique($headerRows));
        sort($headerRows);

        // ---------- cols decode ----------
        $cols = json_decode($req->cols, true);

        // ---------- サンプルファイル必須 ----------
        if (! $req->hasFile('sample_file')) {
            return $this->error_send(
                Response::HTTP_UNPROCESSABLE_ENTITY,
                new Exception('インポートパターンが登録されていません。'),
            );
        }

        // ---------- アップロード ----------
        $sampleFileName = $req->file('sample_file')->getClientOriginalName();
        $uploadedInfo = $this->upload($req->file('sample_file'), 'imports/orders', $sampleFileName, DISK::SETTING->value, bypassSqlite: true);
        $sampleFilePath = $uploadedInfo['path'] ?? null;

        // ---------- パターン構築 ----------
        $pattern = [
            'pattern_id' => $req->pattern_id,
            'name' => $req->name,
            'sheet' => $req->sheet,
            'sample_file' => $sampleFilePath,
            'sample_file_name' => $sampleFileName,
            'start_row' => $req->start_row,
            'max_colnumber' => $req->max_colnumber,
            'header_rows' => $headerRows,
            'col' => [],
        ];

        foreach ($cols as $index => $col) {
            $entry = [
                'name' => $col['name'],
                'validation' => $col['validation'],
                'jp_name' => $col['jp_name'],
            ];

            if (! empty($col['extra_sheet_from_modal'])) {
                $entry['extra_sheet_from_modal'] = [
                    'class' => $col['extra_sheet_from_modal']['class'],
                    'title' => $col['extra_sheet_from_modal']['title'],
                    'header_row' => $col['extra_sheet_from_modal']['header_row'],
                    'show_db_hints' => $col['extra_sheet_from_modal']['show_db_hints'],
                ];
            }

            $pattern['col'][$index] = $entry;
        }

        // =========================================================
        // ここでサンプルExcelのヘッダーをチェックする (Option B)
        // =========================================================
        $headerErrors = [];
        $headerChecked = false;

        // 期待ヘッダー（jp_name 優先。無ければ name）
        $expectedHeaders = [];
        foreach ($pattern['col'] as $colIndex => $colDef) {
            $expectedHeaders[$colIndex] = trim((string) ($colDef['jp_name'] ?? ($colDef['name'] ?? '')));
        }

        // 基本の正規化（スペースつぶし等）
        $normalize = static function (?string $value): string {
            $value = $value ?? '';
            $value = preg_replace('/\s+/u', ' ', $value);

            return trim($value);
        };

        try {
            $this->parseExcelHeaderWithPattern(
                $sampleFilePath,
                $pattern,
                function (array $headerRowData) use (&$headerChecked, &$headerErrors, $expectedHeaders, $normalize, $pattern) {
                    \Log::info('Pattern Header Check:', [
                        'pattern_id' => $pattern['pattern_id'],
                        'expected' => $expectedHeaders,
                        'actual' => $headerRowData,
                    ]);

                    // 最初の1回だけチェックすればOK
                    if ($headerChecked) {
                        return;
                    }
                    $headerChecked = true;

                    foreach ($expectedHeaders as $idx => $expectedLabel) {
                        $actualLabel = $headerRowData[$idx] ?? '';

                        $normalizedExpected = $normalize($expectedLabel);
                        $normalizedActual = $normalize($actualLabel);

                        // 期待値が空ならスキップ（任意列など）
                        if ($normalizedExpected === '') {
                            continue;
                        }

                        // 1) まずは完全一致チェック
                        if ($normalizedExpected === $normalizedActual) {
                            continue;
                        }

                        // 2) Option B: 実際のヘッダーから「最後のトークン」だけ取り出して比較
                        //    例: "在庫 サイズ" → "サイズ"
                        $lastToken = $normalizedActual;
                        if (preg_match('/^(.+)\s+([^\s]+)$/u', $normalizedActual, $m)) {
                            $lastToken = $m[2]; // 最後の単語
                        }

                        if ($lastToken === $normalizedExpected) {
                            // 例: 実際: "在庫 サイズ", 期待: "サイズ"
                            continue;
                        }

                        // 3) さらに、最後のトークンから末尾の数字を落として比較
                        //    例: "カテゴリー1" → "カテゴリー" として 期待 "カテゴリー" と比較
                        $lastTokenBase = preg_replace('/\d+$/u', '', $lastToken);
                        $lastTokenBase = trim($lastTokenBase);

                        if ($lastTokenBase !== '' && $lastTokenBase === $normalizedExpected) {
                            // 例: 実際: "カテゴリー カテゴリー1" → "カテゴリー1" → "カテゴリー"
                            //     期待: "カテゴリー"
                            continue;
                        }

                        // ここまで来たら不一致
                        // $headerErrors[] = [
                        //     'col_index' => $idx + 1, // 1-based
                        //     'expected_label' => $expectedLabel,
                        //     'actual_label' => $actualLabel,
                        // ];
                    }
                },
                DISK::SETTING->value,
            );
        } catch (\Throwable $e) {
            // 読み込み時の想定外エラー
            if ($sampleFilePath) {
                Storage::disk(DISK::SETTING->value)->delete($sampleFilePath);
            }

            return $this->error_send(
                Response::HTTP_INTERNAL_SERVER_ERROR,
                new Exception('サンプルファイルの読み込み中にエラーが発生しました。'.$e->getMessage()),
            );
        }

        if (! empty($headerErrors)) {
            // 必要ならアップロードを削除
            if ($sampleFilePath) {
                Storage::disk(DISK::SETTING->value)->delete($sampleFilePath);
            }

            return $this->error_send(Response::HTTP_UNPROCESSABLE_ENTITY, [
                'message' => 'サンプルファイルのヘッダー行がインポートパターンと一致しません。',
                'errors' => $headerErrors,
            ]);
        }

        // =========================================================
        // ヘッダーOKなら JSON 保存
        // =========================================================
        $tenantSettingPath = current_tenant().'/settings/order';
        $patternData = $this->getJson('order_import_patterns.json', $tenantSettingPath, DISK::SETTING->value);

        $patternData[$pattern['pattern_id']] = $pattern;

        $this->saveJson('order_import_patterns.json', $patternData, $tenantSettingPath, DISK::SETTING->value);

        return $this->send_api(Response::HTTP_OK, [
            'success' => true,
            'pattern' => $patternData,
        ]);
    }

    public function export_delete_pattern(OrderRequest $req)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        // 1) Permission check
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $patternId = $req->pattern_id;

        // 3) Tenant must be available (safety)
        $tenant = current_tenant();
        if (empty($tenant)) {
            return $this->error_send(Response::HTTP_BAD_REQUEST, new Exception('テナント情報が取得できません。'));
        }

        // 4) Load existing JSON
        $tenantSettingPath = $tenant.'/settings/order';

        $patternData = $this->getJson('order_import_patterns.json', $tenantSettingPath, DISK::SETTING->value);

        // If file or data not found
        if (empty($patternData) || ! is_array($patternData)) {
            return $this->error_send(Response::HTTP_NOT_FOUND, new Exception('インポートパターンが登録されていません。'));
        }

        // 5) Pattern must exist in JSON
        if (! array_key_exists($patternId, $patternData)) {
            return $this->error_send(
                Response::HTTP_NOT_FOUND,
                new Exception('指定されたインポートパターンが見つかりません。'),
            );
        }

        // 6) Optionally delete sample file from "setting" disk
        $pattern = $patternData[$patternId];

        if (! empty($pattern['sample_file'])) {
            $samplePath = $pattern['sample_file'];
            if (Storage::disk(DISK::SETTING->value)->exists($samplePath)) {
                Storage::disk(DISK::SETTING->value)->delete($samplePath);
            }
        }

        // 7) Remove the pattern from JSON data
        unset($patternData[$patternId]);

        // 8) Save back the JSON (if everything else is fine)
        $this->saveJson('order_import_patterns.json', $patternData, $tenantSettingPath, DISK::SETTING->value);

        // 9) Return success response
        return response()->json([
            'success' => true,
            'deleted_id' => $patternId,
            'patterns' => $patternData, // optional, for UI refresh
        ]);
    }

    public function downloadSampleFile(OrderRequest $req, $tenant_name, $pattern_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        // ★ テナント設定JSONからパターン定義を取得

        // あなたの共通ヘルパーに合わせて呼び出し
        $patternData = Order::$common_pattern;

        if (! isset($patternData[$pattern_id])) {
            abort(404, 'Import pattern not found.');
        }

        $pattern = $patternData[$pattern_id];

        $path = $pattern['sample_file'] ?? null;
        $fileName = $pattern['sample_file_name'] ?? ($path ? basename($path) : null);

        if (! $path || ! $fileName) {
            abort(404, 'Sample file not registered for this pattern.');
        }

        $private = Storage::disk(DISK::PRIVATE->value);
        $setting = Storage::disk(DISK::SETTING->value);

        if ($private->exists($path)) {
            $disk = $private;
        } elseif ($setting->exists($path)) {
            $disk = $setting;
        } else {
            abort(404, 'Sample file not found.');
        }

        $fullPath = $disk->path($path);

        return response()->download($fullPath, $fileName);
    }

    /**
     * Delete an order.
     *
     * @param  string  $id
     * @return JsonResponse
     */
    public function rejected_confirmed(OrderRequest $requests, string $tenant_name, string $order_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $input = OrderInput::fromRequest($requests);
        $data = $this->orderService->rejected_confirmed($input, $tenant_name, $order_id);

        //
        return $this->orderInterface->rejected_confirmed($requests, $order_id, $data);
    }

    // =========================================================================
    // Expert Pattern Management
    // =========================================================================

    /**
     * Display a listing of the order expert patterns.
     */
    public function order_expert_template(OrderRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $data['patterns'] = [];
        $tenantSettingPath = current_tenant().'/settings/order';

        // Use a distinct JSON file for Expert patterns
        $orderData = $this->getJson('order_expert.json', $tenantSettingPath, DISK::SETTING->value);
        $data['selected'] = $orderData['pattern_name'] ?? 'expert_1';

        // Populate patterns from loaded data
        if (! empty($orderData['patterns'])) {
            $data['patterns'] = $orderData['patterns'];
        }

        $namespace = 'App\\Models\\Tenant\\Back\\';
        $path = app_path('Models/Tenant/Back');

        $result = [];

        foreach (File::allFiles($path) as $file) {
            $filename = $file->getFilename();

            if (! str_ends_with($filename, '.php')) {
                continue;
            }

            $className = pathinfo($filename, PATHINFO_FILENAME);
            $fqcn = $namespace.$className;

            if (! class_exists($fqcn) || ! is_subclass_of($fqcn, BaseModel::class)) {
                continue;
            }

            // Reuse same logic for detecting columns as standard patterns
            try {
                $model = new $fqcn;
            } catch (\Throwable $e) {
                continue;
            }

            $hasCsvMapping =
              property_exists($model, 'csvMapping') ||
              method_exists($model, 'getCsvMappingAttribute') ||
              array_key_exists('csvMapping', $model->getAttributes()) ||
              in_array('csvMapping', $model->getAppends() ?? []);

            if ($hasCsvMapping) {
                $result[$className] = $fqcn;
            }
        }
        $data['class_options'] = $result;

        return $this->orderInterface->index($requests, $data);
    }

    /**
     * Set the selected order expert pattern.
     */
    public function set_order_expert_template(OrderRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $pattern_name = $requests->pattern_name;
        $tenantSettingPath = current_tenant().'/settings/order';
        $orderData = $this->getJson('order_expert.json', $tenantSettingPath, DISK::SETTING->value);
        $orderData['pattern_name'] = $pattern_name;
        $this->saveJson('order_expert.json', $orderData, $tenantSettingPath, DISK::SETTING->value);
        $orderData = $this->getJson('order_expert.json', $tenantSettingPath, DISK::SETTING->value);

        return $this->orderInterface->index($requests, $orderData);
    }

    /**
     * Import/Save a new Expert Pattern.
     */
    public function import_new_expert_pattern(OrderRequest $req)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        // Reuse the logic for header decoding etc.
        $rawInput = $req->header_rows;
        $headerRows = [];

        if (is_string($rawInput) && str_starts_with(trim($rawInput), '[')) {
            $decoded = json_decode($rawInput, true);
            if (is_array($decoded)) {
                foreach ($decoded as $val) {
                    if (is_numeric($val)) {
                        $headerRows[] = (int) $val;
                    }
                }
            }
        } else {
            $parts = explode(',', (string) $rawInput);
            foreach ($parts as $part) {
                $part = trim($part);
                if ($part === '') {
                    continue;
                }
                if (ctype_digit($part)) {
                    $headerRows[] = (int) $part;
                }
            }
        }

        if (empty($headerRows)) {
            $headerRows = [(int) $req->start_row - 1];
        }

        $headerRows = array_values(array_unique($headerRows));
        sort($headerRows);

        $cols = json_decode($req->cols, true);

        // Upload sample file is required
        if (! $req->hasFile('sample_file')) {
            return $this->error_send(
                Response::HTTP_UNPROCESSABLE_ENTITY,
                new Exception('エキスパートパターンが登録されていません。'),
            );
        }

        $sampleFileName = $req->file('sample_file')->getClientOriginalName();
        // Save to 'imports/orders_expert' to keep separate if desired, or just 'imports/orders'
        $uploadedInfo = $this->upload($req->file('sample_file'), 'imports/orders_expert', $sampleFileName, DISK::SETTING->value, bypassSqlite: true);
        $sampleFilePath = $uploadedInfo['path'] ?? null;

        $pattern = [
            'pattern_id' => $req->pattern_id,
            'name' => $req->name,
            'sheet' => $req->sheet,
            'sample_file' => $sampleFilePath,
            'sample_file_name' => $sampleFileName,
            'start_row' => $req->start_row,
            'max_colnumber' => $req->max_colnumber,
            'header_rows' => $headerRows,
            'col' => [],
        ];

        foreach ($cols as $index => $col) {
            $entry = [
                'name' => $col['name'],
                'validation' => $col['validation'],
                'jp_name' => $col['jp_name'],
            ];
            if (! empty($col['extra_sheet_from_modal'])) {
                $entry['extra_sheet_from_modal'] = [
                    'class' => $col['extra_sheet_from_modal']['class'],
                    'title' => $col['extra_sheet_from_modal']['title'],
                    'header_row' => $col['extra_sheet_from_modal']['header_row'],
                    'show_db_hints' => $col['extra_sheet_from_modal']['show_db_hints'],
                ];
            }
            $pattern['col'][$index] = $entry;
        }

        // Header Validation Logic (Duplicated from import_new_pattern)
        $headerErrors = [];
        $headerChecked = false;
        $expectedHeaders = [];
        foreach ($pattern['col'] as $colIndex => $colDef) {
            $expectedHeaders[$colIndex] = trim((string) ($colDef['jp_name'] ?? ($colDef['name'] ?? '')));
        }
        $normalize = static function (?string $value): string {
            $value = $value ?? '';
            $value = preg_replace('/\s+/u', ' ', $value);

            return trim($value);
        };

        try {
            $this->parseExcelHeaderWithPattern(
                $sampleFilePath,
                $pattern,
                function (array $headerRowData) use (&$headerChecked, &$headerErrors, $expectedHeaders, $normalize) {
                    if ($headerChecked) {
                        return;
                    }
                    $headerChecked = true;

                    foreach ($expectedHeaders as $idx => $expectedLabel) {
                        $actualLabel = $headerRowData[$idx] ?? '';
                        $normalizedExpected = $normalize($expectedLabel);
                        $normalizedActual = $normalize($actualLabel);

                        if ($normalizedExpected === '') {
                            continue;
                        }
                        if ($normalizedExpected === $normalizedActual) {
                            continue;
                        }

                        $lastToken = $normalizedActual;
                        if (preg_match('/^(.+)\s+([^\s]+)$/u', $normalizedActual, $m)) {
                            $lastToken = $m[2];
                        }
                        if ($lastToken === $normalizedExpected) {
                            continue;
                        }

                        $lastTokenBase = preg_replace('/\d+$/u', '', $lastToken);
                        $lastTokenBase = trim($lastTokenBase);
                        if ($lastTokenBase !== '' && $lastTokenBase === $normalizedExpected) {
                            continue;
                        }

                        $headerErrors[] = [
                            'col_index' => $idx + 1,
                            'expected_label' => $expectedLabel,
                            'actual_label' => $actualLabel,
                        ];
                    }
                },
                DISK::SETTING->value,
            );
        } catch (\Throwable $e) {
            if ($sampleFilePath) {
                Storage::disk(DISK::SETTING->value)->delete($sampleFilePath);
            }

            return $this->error_send(
                Response::HTTP_INTERNAL_SERVER_ERROR,
                new Exception('サンプルファイルの読み込み中にエラーが発生しました。'.$e->getMessage()),
            );
        }

        if (! empty($headerErrors)) {
            if ($sampleFilePath) {
                Storage::disk(DISK::SETTING->value)->delete($sampleFilePath);
            }

            return $this->error_send(Response::HTTP_UNPROCESSABLE_ENTITY, [
                'message' => 'サンプルファイルのヘッダー行がパターンと一致しません。',
                'errors' => $headerErrors,
            ]);
        }

        // Save to order_expert.json
        $tenantSettingPath = current_tenant().'/settings/order';
        $existing = $this->getJson('order_expert.json', $tenantSettingPath, DISK::SETTING->value);

        if (empty($existing['patterns'])) {
            $existing['patterns'] = [];
        }

        $existing['patterns'][$req->pattern_id] = $pattern;

        $this->saveJson('order_expert.json', $existing, $tenantSettingPath, DISK::SETTING->value);

        return $this->orderInterface->index($req, $existing);
    }

    public function expert_delete_pattern(OrderRequest $req)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $pattern_id = $req->pattern_id;
        $tenantSettingPath = current_tenant().'/settings/order';
        $existing = $this->getJson('order_expert.json', $tenantSettingPath, DISK::SETTING->value);

        if (isset($existing['patterns'][$pattern_id])) {
            unset($existing['patterns'][$pattern_id]);
        }

        $this->saveJson('order_expert.json', $existing, $tenantSettingPath, DISK::SETTING->value);

        return $this->orderInterface->index($req, $existing);
    }

    public function downloadExpertSampleFile(OrderRequest $req, $tenant_name, $pattern_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $tenantSettingPath = current_tenant().'/settings/order';
        $data = $this->getJson('order_expert.json', $tenantSettingPath, DISK::SETTING->value);

        $pattern = $data['patterns'][$pattern_id] ?? null;

        if (! $pattern || empty($pattern['sample_file'])) {
            return $this->error_send(Response::HTTP_NOT_FOUND, new Exception('サンプルファイルが見つかりません。'));
        }

        $path = $pattern['sample_file'];
        if (! Storage::disk(DISK::SETTING->value)->exists($path)) {
            return $this->error_send(Response::HTTP_NOT_FOUND, new Exception('ファイル実体が見つかりません。'));
        }

        $mime = Storage::disk(DISK::SETTING->value)->mimeType($path);
        $fileName = $pattern['sample_file_name'] ?? 'sample.xlsx';

        return Storage::disk(DISK::SETTING->value)->download($path, $fileName, ['Content-Type' => $mime]);
    }

    public function calculateRental(OrderRequest $req, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        // Validation
        $validator = Validator::make($req->all(), [
            'product_id' => 'required',
            'quantity' => 'required|integer|min:1',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'desired_start_date' => 'nullable|date',
        ]);
        if ($validator->fails()) {
            return $this->error_send(Response::HTTP_UNPROCESSABLE_ENTITY, new Exception($validator->errors()->first()));
        }

        $product_id = $req->product_id;
        $quantity = (int) $req->quantity;
        $desiredStartDate =
        ! empty($req->desired_start_date)
            ? Carbon::parse($req->desired_start_date)
            : Carbon::today();

        // New: get start and end dates for rental fee calculation
        $startDate = ! empty($req->start_date) ? Carbon::parse($req->start_date) : null;
        $endDate = ! empty($req->end_date) ? Carbon::parse($req->end_date) : null;
        $storeDeliveryDay = [];
        $stores = [];

        // Helper function to normalize rental_delivery_day into array of integers
        $normalizeDeliveryDays = function ($value): array {
            // Already an array
            if (is_array($value)) {
                return array_map('intval', array_filter($value, fn ($v) => $v !== null && $v !== ''));
            }
            // JSON string
            if (is_string($value) && str_starts_with(trim($value), '[')) {
                $decoded = json_decode($value, true);
                if (is_array($decoded)) {
                    return array_map('intval', array_filter($decoded, fn ($v) => $v !== null && $v !== ''));
                }
            }
            // Comma or delimiter-separated string (e.g., "1,4" or "Mon・Thu")
            if (is_string($value) && str_contains($value, ',')) {
                $parts = explode(',', $value);

                return array_map('intval', array_filter(array_map('trim', $parts), fn ($v) => is_numeric($v)));
            }
            // Single integer or numeric string
            if (is_numeric($value)) {
                return [(int) $value];
            }

            // Null or empty
            return [];
        };

        // For ADMIN or SUPPLIER, pick a random store (as requested for testing/simulation)
        // Persist it in session/cache so calculations are consistent across requests for the same session.
        if (has_any_permission([Permission::ADMIN, Permission::SUPPLIER])) {
            $userId = current_user()->id;
            $cacheKey = "simulated_admin_store_id_{$userId}";
            $storeId = session($cacheKey) ?? Cache::get($cacheKey);

            $stores = null;
            if ($storeId) {
                $stores = Store::active()->where('store_id', $storeId)->first();
            }

            if (! $stores) {
                $stores = Store::active()->inRandomOrder()->first();
                if ($stores) {
                    session([$cacheKey => $stores->store_id]);
                    Cache::put($cacheKey, $stores->store_id, now()->addHours(2));
                }
            }

            $val = $stores?->rental_delivery_day;
            $storeDeliveryDay = $normalizeDeliveryDays($val);
        } else {
            // For regular users, look at their assigned stores
            $stores = current_user()->stores()->with('store')->get();
            // Collect and flatten all delivery days from all stores
            $allDays = [];
            foreach ($stores as $userStore) {
                $val = $userStore->store?->rental_delivery_day;
                $normalized = $normalizeDeliveryDays($val);
                $allDays = array_merge($allDays, $normalized);
            }
            // Remove duplicates and re-index
            $storeDeliveryDay = array_values(array_unique($allDays));
        }

        // Call Trait Method
        $calculated = $this->calculateRentalDelivery(
            $product_id,
            $quantity,
            $storeDeliveryDay,
            $desiredStartDate,
            $stores
        );

        // NEW: Calculate rental fee if start and end dates are provided
        $rentalFee = null;
        if ($startDate && $endDate) {
            // Get tax settings from TenantContext
            $taxSettings = TenantContext::get(TenantContextKey::DEFAULT_TAX->value);
            $rentalFee = $this->calculateRentalFee(
                $startDate,
                $endDate,
                $product_id,
                $quantity,
                $taxSettings,
                $stores  // 追加: 店舗情報を渡す
            );
        }

        // Add rental fee to the response
        if ($rentalFee) {
            $calculated['rental_fee'] = $rentalFee;
        }

        return $this->send_api(Response::HTTP_OK, [
            'success' => true,
            'calculated' => $calculated,
        ]);
    }

    /**
     * Apply supplier-based viewing restrictions to the OrderInput.
     * Extracts supplier keys from current user's permissions and adds them to the input.
     * When the user has assigned stores, also limits suppliers to those linked via
     * 納品先店舗グループ (same rules as invoice / order store resolution).
     */
    private function applyUserSupplierRestrictions(OrderInput &$input): void
    {
        if (has_any_permission([Permission::ADMIN, Permission::SUPPLIER])) {
            $input->supplier_ids = [];

            return;
        }

        $user = current_user();
        $userHasAssignedStores = false;
        /** @var list<int> */
        $supplierIdsFromUserDeliveryGroups = [];
        if ($user) {
            $userStoreIds = $user->stores()
                ->where('del_flag', StoreHasUser::STATUS_ACTIVE)
                ->pluck('store_store_id')
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => $id > 0)
                ->unique()
                ->values()
                ->all();
            $userHasAssignedStores = $userStoreIds !== [];
            if ($userHasAssignedStores) {
                $supplierIdsFromUserDeliveryGroups = SupplierStoreGroupHasStore::query()
                    ->with('supplierStoreGroup')
                    ->whereIn('store_store_id', $userStoreIds)
                    ->where('del_flag', SupplierStoreGroupHasStore::STATUS_ACTIVE)
                    ->get()
                    ->pluck('supplierStoreGroup.supplier_supplier_id')
                    ->filter(fn ($id) => (int) $id > 0)
                    ->map(fn ($id) => (int) $id)
                    ->unique()
                    ->values()
                    ->all();
            }
        }

        $permissions = $user->getAllPermissions();

        $supplierKeys = $permissions
            ->pluck('name')
            ->filter(fn ($name) => str_starts_with($name, Supplier::$prefix))
            ->unique()
            ->values();
        if ($supplierKeys->isNotEmpty()) {
            $suppliers = $this->supplierService->getBySupplierKeys(
                SupplierInput::fromArray(['supplier_keys' => $supplierKeys->all()]),
            );
            $supplierIds = $suppliers->pluck('supplier_id')->toArray();
            if ($userHasAssignedStores && $supplierIdsFromUserDeliveryGroups !== []) {
                $intersect = array_values(array_intersect(
                    array_map('intval', $supplierIds),
                    $supplierIdsFromUserDeliveryGroups,
                ));
                if ($intersect !== []) {
                    $supplierIds = $intersect;
                }
            }
            $input->supplier_ids = $supplierIds;
        } else {
            // For non-supplier-key users, apply self-created visibility only for
            // store manager role, and avoid forcing supplier_ids here.
            if (! has_any_permission([Permission::STORE_MANAGER_APPROVAL, Permission::SUPPLIER_APPROVAL, Permission::HEADQUARTER_APPROVAL])) {
                $input->created_user_id = $user->id;
            }
        }
    }

    /**
     * Invoice supplier: when the user has assigned stores, prefer suppliers linked via
     * 納品先店舗グループ; otherwise use the product's supplier. Mirrors OrderRepository::store().
     *
     * @param  list<int>  $supplierIdsFromUserDeliveryGroups
     */
    private function resolveInvoiceSupplierIdForOrderStore(
        Product $product,
        bool $userHasAssignedStores,
        array $supplierIdsFromUserDeliveryGroups,
    ): int {
        $productSupplierId = (int) ($product->supplier_supplier_id ?? 0);

        if (! $userHasAssignedStores) {
            return $productSupplierId;
        }

        if ($supplierIdsFromUserDeliveryGroups === []) {
            return $productSupplierId;
        }

        if ($productSupplierId > 0 && in_array($productSupplierId, $supplierIdsFromUserDeliveryGroups, true)) {
            return $productSupplierId;
        }

        if (count($supplierIdsFromUserDeliveryGroups) === 1) {
            return (int) $supplierIdsFromUserDeliveryGroups[0];
        }

        return $productSupplierId;
    }
}
