<?php

namespace App\Http\Controllers\Tenant\Back;

use App\Enums\CategoryType;
use App\Enums\DISK;
use App\Enums\Mermaid;
use App\Enums\Permission;
use App\Enums\ProductStatusType;
use App\Enums\Tenant;
use App\Enums\TenantContextKey;
use App\Http\Controllers\Controller;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\CategoryInput;
use App\Http\Inputs\DeptInput;
use App\Http\Services\Tenant\Back\Json\CategoryService;
use App\Http\Services\Tenant\Back\Json\DeptService;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\DynamicForm;
use App\Models\Tenant\Back\Product;
use App\Models\Tenant\Back\Store;
use App\Models\Tenant\Back\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Class UsersController
 *
 * Handles user-related backend operations for a specific tenant.
 */
class MastersController extends Controller
{
    use UtalityTraits;

    private CategoryService $categoryService;

    private DeptService $deptService;

    public function __construct(CategoryService $categoryService, DeptService $deptService)
    {
        $this->categoryService = $categoryService;
        $this->deptService = $deptService;
    }

    /**
     * Display a listing of users.
     *
     * @return View
     */
    public function index_users()
    {
        if (! has_any_permission([Permission::VIEW_USER_MASTER])) {
            abort(Response::HTTP_UNAUTHORIZED);
        }
        $mermaidNotiGraph = Mermaid::NOTI_MERMAID->value;
        $header_js_variables = [
            'mermaidNotiGraph' => $mermaidNotiGraph,
        ];

        return view('tenant.Back.user.index', compact('header_js_variables'));
    }

    /**
     * Display a listing of categories.
     *
     * @return View
     */
    public function index_categories()
    {
        if (! has_any_permission([Permission::VIEW_OTHER_MASTER])) {
            abort(Response::HTTP_UNAUTHORIZED);
        }
        $categoryTypes = CategoryType::toArray();
        $header_js_variables = [
            'categoryTypes' => $categoryTypes,
        ];

        return view('tenant.Back.category.index', compact('header_js_variables'));
    }

    /**
     * Display a listing of roles.
     *
     * @return View
     */
    public function index_auth()
    {
        if (! has_any_permission([Permission::VIEW_PERMISSION_MASTER])) {
            abort(Response::HTTP_UNAUTHORIZED);
        }

        return view('tenant.Back.auth.index');
    }

    /**
     * Display a listing of store groups.
     *
     * @return View
     */
    public function index_store_groups()
    {
        if (! has_any_permission([Permission::VIEW_STORE_MASTER])) {
            abort(Response::HTTP_UNAUTHORIZED);
        }

        return view('tenant.Back.store.group.index');
    }

    /**
     * Display a listing of store areas.
     *
     * @return View
     */
    public function index_store_areas()
    {
        if (! has_any_permission([Permission::VIEW_STORE_MASTER])) {
            abort(Response::HTTP_UNAUTHORIZED);
        }

        return view('tenant.Back.store.area.index');
    }

    /**
     * Display a listing of depts.
     *
     * @return View
     */
    public function index_depts()
    {
        if (! has_any_permission([Permission::VIEW_OTHER_MASTER])) {
            abort(Response::HTTP_UNAUTHORIZED);
        }

        return view('tenant.Back.dept.index');
    }

    /**
     * Display a listing of stores.
     *
     * @return View
     */
    public function index_stores()
    {
        if (! has_any_permission([Permission::VIEW_STORE_MASTER])) {
            abort(Response::HTTP_UNAUTHORIZED);
        }
        $tenantSettingPath = current_tenant().'/settings';
        // Load visibility JSON
        $visibility = $this->getJson('visibility.json', $tenantSettingPath, DISK::SETTING->value);
        $visibility_items = $visibility['store'] ?? [];

        $columns = TenantContext::get(TenantContextKey::STORE_TABLE_LIST->value, Store::allTableList());
        if (empty($columns)) {
            $columns = Store::allTableList();
        }
        foreach ($columns as $key => $col) {
            if (isset($col['field']) && preg_match('/item_(\d+)/', $col['field'], $m)) {
                $no = (int) $m[1]; // extract the number, e.g. 88
                if (
                    empty($visibility_items) ||
                    (isset($visibility_items["item_{$no}"]) && $visibility_items["item_{$no}"] === false)
                ) {
                    unset($columns[$key]);

                    continue; // ⛔ skip hidden items
                }
                // Apply translated label
                $columns[$key]['label'] = tenant_trans("lang.store.item_{$no}");
            }
        }

        $columns = array_map(function ($item) {
            if (isset($item['field'])) {
                $item['field'] = str_replace('store.', '', $item['field']);
            }

            return $item;
        }, $columns);

        $rowActions = [];
        if (has_any_permission([Permission::EDIT_STORE_MASTER])) {
            $rowActions = [
                [
                    'icon' => 'fas fa-pencil',
                    'class' => ($text['600'] ?? 'text-indigo-600').' hover:'.($text['700'] ?? 'text-indigo-700').' px-2 py-1',
                    'onClick' => 'openEditModal(record.store_id)',
                ],
                [
                    'icon' => 'fas fa-trash',
                    'class' => 'text-red-500 hover:text-red-700 px-2 py-1',
                    'onClick' => 'deleteStore(record.store_id)',
                ],
            ];
        }

        return view('tenant.Back.store.index', compact('columns', 'rowActions'));
    }

    /**
     * Display a listing of suppliers.
     *
     * @return View
     */
    public function index_suppliers()
    {
        if (! has_any_permission([Permission::VIEW_SUPPLIER_MASTER, Permission::SUPPLIER])) {
            abort(Response::HTTP_UNAUTHORIZED);
        }

        return view('tenant.Back.supplier.index');
    }

    /**
     * Display a listing of supplier store groups.
     *
     * @return View
     */
    public function index_supplier_store_groups()
    {
        if (! has_any_permission([Permission::VIEW_OTHER_MASTER])) {
            abort(Response::HTTP_UNAUTHORIZED);
        }

        return view('tenant.Back.supplier_store_group.index');
    }

    /**
     * Display a listing of delivery.
     *
     * @return View
     */
    public function index_deliveries()
    {
        if (! has_any_permission([Permission::VIEW_OTHER_MASTER])) {
            abort(Response::HTTP_UNAUTHORIZED);
        }

        return view('tenant.Back.delivery.index');
    }

    /**
     * Display a listing of paper.
     *
     * @return View
     */
    public function index_papers()
    {
        if (! has_any_permission([Permission::VIEW_OTHER_MASTER])) {
            abort(Response::HTTP_UNAUTHORIZED);
        }

        return view('tenant.Back.paper.index');
    }

    /**
     * Display a listing of status.
     *
     * @return View
     */
    public function index_status()
    {
        if (! has_any_permission([Permission::VIEW_OTHER_MASTER])) {
            abort(Response::HTTP_UNAUTHORIZED);
        }

        return view('tenant.Back.status.index');
    }

    /**
     * Display a listing of product status.
     *
     * @return View
     */
    public function index_product_status()
    {
        if (! has_any_permission([Permission::VIEW_OTHER_MASTER])) {
            abort(Response::HTTP_UNAUTHORIZED);
        }
        $productStatusTypes = collect(ProductStatusType::cases())->map(function ($status) {
            return [
                'key' => $status->name, // e.g. ACTIVE
                'value' => $status->value, // e.g. 販売中
                'desc' => $status->description(), // optional description in English
            ];
        });
        $header_js_variables = [
            'productStatusTypes' => $productStatusTypes,
        ];

        return view('tenant.Back.status.product.index', compact('productStatusTypes', 'header_js_variables'));
    }

    /**
     * Display a listing of product status.
     *
     * @return View
     */
    public function index_delivery_time()
    {
        if (! has_any_permission([Permission::VIEW_OTHER_MASTER])) {
            abort(Response::HTTP_UNAUTHORIZED);
        }

        return view('tenant.Back.delivery.time.index');
    }

    /**
     * Display a listing of expense category.
     *
     * @return View
     */
    public function index_expense_category()
    {
        if (! has_any_permission([Permission::VIEW_OTHER_MASTER])) {
            abort(Response::HTTP_UNAUTHORIZED);
        }

        return view('tenant.Back.category.expense.index');
    }

    /**
     * Display a listing of announcements.
     *
     * @return View
     */
    public function index_announcements()
    {
        if (! has_any_permission([Permission::VIEW_ANNOUNCEMENT_MASTER])) {
            abort(Response::HTTP_UNAUTHORIZED);
        }

        return view('tenant.Back.announcement.index');
    }

    /**
     * Display a listing of posting area.
     *
     * @return View
     */
    public function index_posting_area()
    {
        if (! has_any_permission([Permission::VIEW_OTHER_MASTER])) {
            abort(Response::HTTP_UNAUTHORIZED);
        }

        return view('tenant.Back.posting_area.index');
    }

    /**
     * Display a listing of posting area.
     *
     * @return View
     */
    public function index_product()
    {
        if (! has_any_permission([Permission::VIEW_PRODUCT_MASTER, Permission::SUPPLIER])) {
            abort(Response::HTTP_UNAUTHORIZED);
        }
        // dd(TenantContext::get(TenantContextKey::TRANSLATIONS->value));
        // $inputs = CategoryInput::fromArray([
        //   'column' => 'category_cd',
        //   'data' => [],
        // ]);
        // $categories = $this->categoryService->get_by_column(
        //   $inputs,
        //   TenantContext::get(TenantContextKey::TENANT_NAME->value),
        // );
        // Get Category Without Childs
        $inputs = CategoryInput::fromArray(['per_page' => 'ALL', 'only_standalone' => true]);
        $categories = $this->categoryService->index($inputs);
        $tenantSettingPath = current_tenant().'/settings';
        // Load visibility JSON
        $visibility = $this->getJson('visibility.json', $tenantSettingPath, DISK::SETTING->value);
        $visibility_items = $visibility['product'] ?? [];

        $product_table_cols = TenantContext::get(TenantContextKey::PRODUCT_TABLE_LIST->value, Product::allTableList());
        if (empty($product_table_cols)) {
            $product_table_cols = Product::allTableList();
        }

        $useInventory = (bool) TenantContext::get(TenantContextKey::USE_INVENTORY_MANAGEMENT->value, false);

        foreach ($product_table_cols as $key => $col) {
            if (! $useInventory && isset($col['field']) && in_array($col['field'], ['inventory', 'safety_inventory', 'product.inventory', 'product.safety_inventory'])) {
                unset($product_table_cols[$key]);

                continue;
            }

            if (isset($col['field']) && preg_match('/item_(\d+)/', $col['field'], $m)) {
                $no = (int) $m[1]; // extract the number, e.g. 88
                if (
                    empty($visibility_items) ||
                    (isset($visibility_items["item_{$no}"]) && $visibility_items["item_{$no}"] === false)
                ) {
                    unset($product_table_cols[$key]);

                    continue; // ⛔ skip hidden items
                }
                // Apply translated label
                $product_table_cols[$key]['label'] = tenant_trans("lang.product.item_{$no}");
            }
        }

        $product_table_cols = array_values($product_table_cols);

        $product_table_cols = array_map(function ($item) {
            if (isset($item['field'])) {
                $item['field'] = str_replace('product.', '', $item['field']);
            }

            return $item;
        }, $product_table_cols);

        $categoryTypes = CategoryType::toArray();
        $rentalSettings = TenantContext::get(TenantContextKey::RENTAL_SETTINGS->value) ?? [];
        $rentalLeadTimeRules = $rentalSettings['lead_time_rules'] ?? [];

        // log_message($product_table_cols);
        $header_js_variables = [
            'productColumns' => $product_table_cols,
            'categoryTypes' => $categoryTypes,
            'rentalLeadTimeRules' => $rentalLeadTimeRules,
            'isFuji' => current_tenant() === Tenant::FUJI->value,
        ];

        return view('tenant.Back.product.index', compact('categories', 'product_table_cols', 'header_js_variables', 'rentalLeadTimeRules'));
    }

    /**
     * Display a listing of dynamic forms.
     *
     * @return View
     */
    public function index_dynamic_form()
    {
        if (
            ! has_any_permission([
                Permission::VIEW_OTHER_MASTER,
                Permission::CREATE_PROMO_REQUEST_FORM,
                Permission::VIEW_PROMO_REQUEST_SETTINGS,
            ])
        ) {
            abort(Response::HTTP_UNAUTHORIZED);
        }

        $inputs = CategoryInput::fromArray(['per_page' => 'ALL']);
        $categories = $this->categoryService->index($inputs);
        $dept_inputs = DeptInput::fromArray(['per_page' => 'ALL']);
        $depts = $this->deptService->index($dept_inputs);
        $header_js_variables = [
            'categories' => $categories,
            'depts' => $depts,
        ];

        return view('tenant.Back.dynamic_form.index', compact('header_js_variables'));
    }

    /**
     * Render a read-only preview page for a given form (new tab).
     * GET /forms/{id}/preview
     *
     * Query params:
     *  - readonly=0|1 (default 1)  // if 0, inputs are enabled
     *  - title=string              // optional tab <title>
     */
    public function index_dynamic_form_preview(Request $request, string $tenant_name, int $id)
    {
        $form = DynamicForm::with(['fields' => fn ($q) => $q->orderBy('order')])->findOrFail($id);

        // default readonly preview (no submission)
        $readonly = (int) $request->query('readonly', 1) === 1;

        // Optional custom page title
        $pageTitle = $request->query('title', $form->name.' – Preview');
        $inputs = CategoryInput::fromArray(['per_page' => 'ALL']);
        $categories = $this->categoryService->index($inputs);
        $dept_inputs = DeptInput::fromArray(['per_page' => 'ALL']);
        $depts = $this->deptService->index($dept_inputs);
        $header_js_variables = [
            'categories' => $categories,
            'depts' => $depts,
        ];

        // You can use your tenant layout; if you want a bare page use a minimal layout
        return response()->view('tenant.Back.dynamic_form.preview', [
            'tenant_name' => $tenant_name,
            'form' => $form,
            'readonly' => $readonly,
            'pageTitle' => $pageTitle,
            'categories' => $categories,
            'depts' => $depts,
            'header_js_variables' => $header_js_variables,
        ]);
    }

    /**
     * Display a listing of images.
     *
     * @return View
     */
    public function index_images()
    {
        // Add permission check if needed (e.g., VIEW_IMAGE_MASTER or VIEW_OTHER_MASTER)
        // For now, assuming similar permissions to other masters
        if (! has_any_permission([Permission::VIEW_OTHER_MASTER])) {
            abort(Response::HTTP_UNAUTHORIZED);
        }

        return view('tenant.Back.image.index');
    }
}
