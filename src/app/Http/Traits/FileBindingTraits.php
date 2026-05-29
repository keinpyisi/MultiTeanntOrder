<?php

namespace App\Http\Traits;

use App\Http\Converters\Admin\Json\MaitainenceConverter;
use App\Http\Converters\Admin\Json\UserConverter as AdminUserConverter;
use App\Http\Converters\Admin\Json\UserTenentConverter;
use App\Http\Converters\Tenant\Back\Json\AnnouncementConverter;
use App\Http\Converters\Tenant\Back\Json\CategoryConverter;
use App\Http\Converters\Tenant\Back\Json\CityConverter;
use App\Http\Converters\Tenant\Back\Json\DeliveryConverter;
use App\Http\Converters\Tenant\Back\Json\DeptConverter;
use App\Http\Converters\Tenant\Back\Json\DynamicFormConverter;
use App\Http\Converters\Tenant\Back\Json\ExpenseCategoryConverter;
use App\Http\Converters\Tenant\Back\Json\ExpenseConverter;
use App\Http\Converters\Tenant\Back\Json\GuardsConverter;
use App\Http\Converters\Tenant\Back\Json\ImageConverter;
use App\Http\Converters\Tenant\Back\Json\InventoryConverter;
use App\Http\Converters\Tenant\Back\Json\InvoiceConverter;
use App\Http\Converters\Tenant\Back\Json\OrderConverter;
use App\Http\Converters\Tenant\Back\Json\PaperConverter;
use App\Http\Converters\Tenant\Back\Json\PostingAreaConverter;
use App\Http\Converters\Tenant\Back\Json\PrefectureConverter;
use App\Http\Converters\Tenant\Back\Json\ProductConverter;
use App\Http\Converters\Tenant\Back\Json\ProductMainCategoryConverter;
use App\Http\Converters\Tenant\Back\Json\StatusConverter;
use App\Http\Converters\Tenant\Back\Json\StoreAreaConverter;
use App\Http\Converters\Tenant\Back\Json\StoreConverter;
use App\Http\Converters\Tenant\Back\Json\SupplierConverter;
use App\Http\Converters\Tenant\Back\Json\TaxConverter;
use App\Http\Converters\Tenant\Back\Json\TenantConverter;
use App\Http\Converters\Tenant\Back\Json\UserConverter;
use App\Http\Converters\Tenant\Back\Json\WidgetConverter;
use App\Http\Converters\Tenant\Back\Json\WorkflowConverter;
use App\Http\Interfaces\Admin\Back\Json\MaitainenceInterface;
use App\Http\Interfaces\Admin\Back\Json\UserInterface as AdminUserInterface;
use App\Http\Interfaces\Admin\Back\Json\UserTenentInterface;
use App\Http\Interfaces\Tenant\Back\Json\AnnouncementInterface;
use App\Http\Interfaces\Tenant\Back\Json\CategoryInterface;
use App\Http\Interfaces\Tenant\Back\Json\CityInterface;
use App\Http\Interfaces\Tenant\Back\Json\DeliveryInterface;
use App\Http\Interfaces\Tenant\Back\Json\DeptInterface;
use App\Http\Interfaces\Tenant\Back\Json\DynamicFormInterface;
use App\Http\Interfaces\Tenant\Back\Json\ExpenseCategoryInterface;
use App\Http\Interfaces\Tenant\Back\Json\ExpenseInterface;
use App\Http\Interfaces\Tenant\Back\Json\GuardsInterface;
use App\Http\Interfaces\Tenant\Back\Json\ImageInterface;
use App\Http\Interfaces\Tenant\Back\Json\InventoryInterface;
use App\Http\Interfaces\Tenant\Back\Json\InvoiceInterface;
use App\Http\Interfaces\Tenant\Back\Json\OrderInterface;
use App\Http\Interfaces\Tenant\Back\Json\PaperInterface;
use App\Http\Interfaces\Tenant\Back\Json\PostingAreaInterface;
use App\Http\Interfaces\Tenant\Back\Json\PrefectureInterface;
use App\Http\Interfaces\Tenant\Back\Json\ProductInterface;
use App\Http\Interfaces\Tenant\Back\Json\ProductMainCategoryInterface;
use App\Http\Interfaces\Tenant\Back\Json\StatusInterface;
use App\Http\Interfaces\Tenant\Back\Json\StoreAreaInterface;
use App\Http\Interfaces\Tenant\Back\Json\StoreInterface;
use App\Http\Interfaces\Tenant\Back\Json\SupplierInterface;
use App\Http\Interfaces\Tenant\Back\Json\TaxInterface;
use App\Http\Interfaces\Tenant\Back\Json\TenantInterface;
use App\Http\Interfaces\Tenant\Back\Json\UserInterface;
use App\Http\Interfaces\Tenant\Back\Json\WidgetInterface;
use App\Http\Interfaces\Tenant\Back\Json\WorkflowInterface;
use App\Http\Repositories\Admin\Back\Json\MaitainenceRepository;
use App\Http\Repositories\Admin\Back\Json\TenantRepository as AdminTenantRepository;
use App\Http\Repositories\Admin\Back\Json\UserRepositoy;
use App\Http\Repositories\Admin\Back\Json\UserTenentRepository;
use App\Http\Repositories\Tenant\Back\Json\AnnouncementRepository;
use App\Http\Repositories\Tenant\Back\Json\CategoryRepository;
use App\Http\Repositories\Tenant\Back\Json\CityRepository;
use App\Http\Repositories\Tenant\Back\Json\DeliveryRepository;
use App\Http\Repositories\Tenant\Back\Json\DeptRepository;
use App\Http\Repositories\Tenant\Back\Json\DynamicFormRepository;
use App\Http\Repositories\Tenant\Back\Json\ExpenseCategoryRepository;
use App\Http\Repositories\Tenant\Back\Json\ExpenseRepository;
use App\Http\Repositories\Tenant\Back\Json\GuardsRepository;
use App\Http\Repositories\Tenant\Back\Json\ImageRepository;
use App\Http\Repositories\Tenant\Back\Json\InventoryRepository;
use App\Http\Repositories\Tenant\Back\Json\InvoiceRepository;
use App\Http\Repositories\Tenant\Back\Json\OrderRepository;
use App\Http\Repositories\Tenant\Back\Json\PaperRepository;
use App\Http\Repositories\Tenant\Back\Json\PostingAreaRepository;
use App\Http\Repositories\Tenant\Back\Json\PrefectureRepository;
use App\Http\Repositories\Tenant\Back\Json\ProductMainCategoryRepository;
use App\Http\Repositories\Tenant\Back\Json\ProductRepository;
use App\Http\Repositories\Tenant\Back\Json\StatusRepository;
use App\Http\Repositories\Tenant\Back\Json\StoreAreaRepository;
use App\Http\Repositories\Tenant\Back\Json\StoreGroupRepository;
use App\Http\Repositories\Tenant\Back\Json\StoreRepository;
use App\Http\Repositories\Tenant\Back\Json\SupplierRepository;
use App\Http\Repositories\Tenant\Back\Json\TaxRepository;
use App\Http\Repositories\Tenant\Back\Json\TenantRepository;
use App\Http\Repositories\Tenant\Back\Json\UserRepository;
use App\Http\Repositories\Tenant\Back\Json\WidgetRepository;
use App\Http\Repositories\Tenant\Back\Json\WorkflowRepository;
use App\Http\Services\Admin\Back\Json\MaitainenceService;
use App\Http\Services\Admin\Back\Json\TenantService as AdminTenantService;
use App\Http\Services\Admin\Back\Json\UserService as AdminUserService;
use App\Http\Services\Admin\Back\Json\UserTenantService;
use App\Http\Services\Tenant\Back\Json\AnnouncementService;
use App\Http\Services\Tenant\Back\Json\CategoryService;
use App\Http\Services\Tenant\Back\Json\CityService;
use App\Http\Services\Tenant\Back\Json\DeliveryService;
use App\Http\Services\Tenant\Back\Json\DeptService;
use App\Http\Services\Tenant\Back\Json\DynamicFormService;
use App\Http\Services\Tenant\Back\Json\ExpenseCategoryService;
use App\Http\Services\Tenant\Back\Json\ExpenseService;
use App\Http\Services\Tenant\Back\Json\GuardsService;
use App\Http\Services\Tenant\Back\Json\ImageService;
use App\Http\Services\Tenant\Back\Json\InventoryService;
use App\Http\Services\Tenant\Back\Json\InvoiceService;
use App\Http\Services\Tenant\Back\Json\OrderService;
use App\Http\Services\Tenant\Back\Json\PaperService;
use App\Http\Services\Tenant\Back\Json\PostingAreaService;
use App\Http\Services\Tenant\Back\Json\PrefectureService;
use App\Http\Services\Tenant\Back\Json\ProductMainCategoryService;
use App\Http\Services\Tenant\Back\Json\ProductService;
use App\Http\Services\Tenant\Back\Json\StatusService;
use App\Http\Services\Tenant\Back\Json\StoreAreaService;
use App\Http\Services\Tenant\Back\Json\StoreService;
use App\Http\Services\Tenant\Back\Json\SupplierService;
use App\Http\Services\Tenant\Back\Json\TaxService;
use App\Http\Services\Tenant\Back\Json\TenantService;
use App\Http\Services\Tenant\Back\Json\UserService;
use App\Http\Services\Tenant\Back\Json\WidgetService;
use App\Http\Services\Tenant\Back\Json\WorkflowService;

/**
 * Trait FileBindingTraits
 *
 * Provides a centralized method for returning a list of service and interface bindings
 * used by the Laravel application's `AppServiceProvider`. This trait helps organize
 * and manage the binding of services to their corresponding repositories or converters.
 *
 * ### Responsibilities:
 * - Returns an associative array of bindings.
 * - Groups bindings into two categories:
 *   - **Service bindings**: Service classes bound to their corresponding repository implementations.
 *   - **Interface bindings**: Interface classes (often used for response formatting or dependency inversion)
 *     bound to their respective converter implementations.
 *
 * ### Usage:
 * Typically used in `AppServiceProvider` like so:
 * ```php
 * public function register()
 * {
 *     foreach ($this->getBindings() as $abstract => [$concrete]) {
 *         $this->app->bind($abstract, $concrete);
 *     }
 * }
 * ```
 *
 *
 * @method array getBindings()
 *                             Returns an array of bindings where the key is a service or interface class, and the value is an array
 *                             with a single concrete implementation (usually a repository or converter).
 *
 * @example
 * [
 *     StoreService::class => [StoreRepository::class],
 *     StoreInterface::class => [StoreConverter::class],
 *     ...
 * ]
 */
trait FileBindingTraits
{
    /**
     * Get a list of class bindings to be registered in the Laravel service container.
     *
     * @return array<class-string, array{0: class-string}>
     *                                                     Associative array where each key is a service or interface and the value is an array
     *                                                     containing the corresponding repository or converter class.
     */
    public function getBindings()
    {
        $bindings = [
            // service bindings (inject repository)
            StoreService::class => [StoreRepository::class, StoreGroupRepository::class],
            PrefectureService::class => [PrefectureRepository::class],
            CityService::class => [CityRepository::class],
            StoreAreaService::class => [StoreAreaRepository::class],
            PostingAreaService::class => [PostingAreaRepository::class],
            TaxService::class => [TaxRepository::class],
            PaperService::class => [PaperRepository::class],
            DeliveryService::class => [DeliveryRepository::class],
            InvoiceService::class => [InvoiceRepository::class],
            InventoryService::class => [InventoryRepository::class],
            SupplierService::class => [SupplierRepository::class],
            ExpenseCategoryService::class => [ExpenseCategoryRepository::class],
            CategoryService::class => [CategoryRepository::class],
            ProductService::class => [ProductRepository::class],
            OrderService::class => [OrderRepository::class],
            StatusService::class => [StatusRepository::class],
            UserService::class => [UserRepository::class],
            GuardsService::class => [GuardsRepository::class],
            ImageService::class => [ImageRepository::class],
            TenantService::class => [TenantRepository::class],
            DeptService::class => [DeptRepository::class],
            WidgetService::class => [WidgetRepository::class],
            DynamicFormService::class => [DynamicFormRepository::class],
            WorkflowService::class => [WorkflowRepository::class],
            ProductMainCategoryService::class => [ProductMainCategoryRepository::class],
            ExpenseService::class => [ExpenseRepository::class],
            AnnouncementService::class => [AnnouncementRepository::class],

            // Admin
            MaitainenceService::class => [MaitainenceRepository::class],
            AdminUserService::class => [UserRepositoy::class],
            UserTenantService::class => [UserTenentRepository::class],
            AdminTenantService::class => [AdminTenantRepository::class],

            // interface (response formatter) bindings (inject converter)
            StoreInterface::class => [StoreConverter::class],
            PrefectureInterface::class => [PrefectureConverter::class],
            CityInterface::class => [CityConverter::class],
            StoreAreaInterface::class => [StoreAreaConverter::class],
            PostingAreaInterface::class => [PostingAreaConverter::class],
            TaxInterface::class => [TaxConverter::class],
            PaperInterface::class => [PaperConverter::class],
            DeliveryInterface::class => [DeliveryConverter::class],
            InvoiceInterface::class => [InvoiceConverter::class],
            InventoryInterface::class => [InventoryConverter::class],
            SupplierInterface::class => [SupplierConverter::class],
            ExpenseCategoryInterface::class => [ExpenseCategoryConverter::class],
            CategoryInterface::class => [CategoryConverter::class],
            ProductInterface::class => [ProductConverter::class],
            OrderInterface::class => [OrderConverter::class],
            StatusInterface::class => [StatusConverter::class],
            UserInterface::class => [UserConverter::class],
            GuardsInterface::class => [GuardsConverter::class],
            ImageInterface::class => [ImageConverter::class],
            TenantInterface::class => [TenantConverter::class],
            DeptInterface::class => [DeptConverter::class],
            WidgetInterface::class => [WidgetConverter::class],
            DynamicFormInterface::class => [DynamicFormConverter::class],
            WorkflowInterface::class => [WorkflowConverter::class],
            ProductMainCategoryInterface::class => [ProductMainCategoryConverter::class],
            ExpenseInterface::class => [ExpenseConverter::class],
            AnnouncementInterface::class => [AnnouncementConverter::class],
            // Admin
            MaitainenceInterface::class => [MaitainenceConverter::class],
            AdminUserInterface::class => [AdminUserConverter::class],
            UserTenentInterface::class => [UserTenentConverter::class],
        ];

        return $bindings;
    }
}
