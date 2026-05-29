<?php

namespace App\Providers;

use App\Http\Observers\CategoryObserver;
use App\Http\Observers\CategoryRelationsObserver;
use App\Http\Observers\DeliveryObserver;
use App\Http\Observers\DeptObserver;
use App\Http\Observers\DynamicFormFieldsObserver;
use App\Http\Observers\DynamicFormMainObserver;
use App\Http\Observers\DynamicFormMainStatusObserver;
use App\Http\Observers\DynamicFormObserver;
use App\Http\Observers\ExpenseCategoryObserver;
use App\Http\Observers\OrderHasProductObserver;
use App\Http\Observers\OrderObserver;
use App\Http\Observers\ProductCategoryObserver;
use App\Http\Observers\ProductObserver;
use App\Http\Observers\ProductStatusObserver;
use App\Http\Observers\StoreAreaObserver;
use App\Http\Observers\StoreGroupObserver;
use App\Http\Observers\StoreHasPostingAreaObserver;
use App\Http\Observers\StoreMainCategoryPriceObserver;
use App\Http\Observers\StoreObserver;
use App\Http\Observers\StoreTenantDefineObserver;
use App\Http\Observers\TaxObserver;
use App\Models\Tenant\Back\Category;
use App\Models\Tenant\Back\CategoryRelations;
use App\Models\Tenant\Back\Delivery;
use App\Models\Tenant\Back\DeliveryTime;
use App\Models\Tenant\Back\Dept;
use App\Models\Tenant\Back\DynamicForm;
use App\Models\Tenant\Back\DynamicFormField;
use App\Models\Tenant\Back\DynamicFormMain;
use App\Models\Tenant\Back\DynamicFormMainStatus;
use App\Models\Tenant\Back\ExpenseCategory;
use App\Models\Tenant\Back\Order;
use App\Models\Tenant\Back\OrderHasProduct;
use App\Models\Tenant\Back\Product;
use App\Models\Tenant\Back\ProductCategory;
use App\Models\Tenant\Back\ProductStatus;
use App\Models\Tenant\Back\Store;
use App\Models\Tenant\Back\StoreArea;
use App\Models\Tenant\Back\StoreGroup;
use App\Models\Tenant\Back\StoreHasPostingArea;
use App\Models\Tenant\Back\StoreMainCategoryPrice;
use App\Models\Tenant\Back\StoreTenantDefine;
use App\Models\Tenant\Back\Tax;
use Illuminate\Support\ServiceProvider;

/**
 * CacheServiceProvider
 */
class CacheServiceProvider extends ServiceProvider /**
   * Register any application services.
   *
   * This method is left intentionally empty but can be used for binding schema-related services.
   *
   * @return void
   */
{
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * Sets the PostgreSQL search_path to 'common, public' when the app is running in console mode.
     * This avoids issues with migrations, seeders, or artisan tasks that assume a global schema context.
     */
    public function boot(): void
    {
        // Caching
        Category::observe(CategoryObserver::class);
        ExpenseCategory::observe(ExpenseCategoryObserver::class);
        CategoryRelations::observe(CategoryRelationsObserver::class);
        Dept::observe(DeptObserver::class);

        Store::observe(StoreObserver::class);
        StoreMainCategoryPrice::observe(StoreMainCategoryPriceObserver::class);
        StoreArea::observe(StoreAreaObserver::class);
        StoreGroup::observe(StoreGroupObserver::class);
        StoreHasPostingArea::observe(StoreHasPostingAreaObserver::class);
        StoreTenantDefine::observe(StoreTenantDefineObserver::class);

        Product::observe(ProductObserver::class);
        ProductStatus::observe(ProductStatusObserver::class);

        Delivery::observe(DeliveryObserver::class);
        DeliveryTime::observe(DeliveryObserver::class);

        DynamicForm::observe(DynamicFormObserver::class);
        DynamicFormField::observe(DynamicFormFieldsObserver::class);

        DynamicFormMain::observe(DynamicFormMainObserver::class);
        DynamicFormMainStatus::observe(DynamicFormMainStatusObserver::class);

        Order::observe(OrderObserver::class);
        OrderHasProduct::observe(OrderHasProductObserver::class);
        ProductCategory::observe(ProductCategoryObserver::class);
        Tax::observe(TaxObserver::class);
    }
}
