<?php

/**
 * Tenant Back-End API Routes
 *
 * This route group manages tenant-specific back-end APIs, including authentication
 * and client detail management (e.g. update, language settings).
 *
 * Route Prefix: /backend/{tenant}
 * Route Name Prefix: tenant.
 * Middleware:
 *  - set.maitainence: Global maintenance mode check
 *  - set.api.tenant: Sets tenant context based on domain or subdomain
 *  - tenant.auth: Ensures authenticated tenant session
 *  - check.api.auth: Authenticates API token or session credentials
 */
use App\Enums\ACCESS;
use App\Http\Controllers\Tenant\Back\AuthController;
use App\Http\Controllers\Tenant\Back\Json\AnnouncementJson;
use App\Http\Controllers\Tenant\Back\Json\CategoryJson;
use App\Http\Controllers\Tenant\Back\Json\CityJson;
use App\Http\Controllers\Tenant\Back\Json\DeliveryJson;
use App\Http\Controllers\Tenant\Back\Json\DeptJson;
use App\Http\Controllers\Tenant\Back\Json\DynamicFormJson;
use App\Http\Controllers\Tenant\Back\Json\ExpenseCategoryJson;
use App\Http\Controllers\Tenant\Back\Json\ExpenseJson;
use App\Http\Controllers\Tenant\Back\Json\GuardsJson;
use App\Http\Controllers\Tenant\Back\Json\HomeJson;
use App\Http\Controllers\Tenant\Back\Json\ImageJson;
use App\Http\Controllers\Tenant\Back\Json\InventoryJson;
use App\Http\Controllers\Tenant\Back\Json\InvoiceJson;
use App\Http\Controllers\Tenant\Back\Json\OrderJson;
use App\Http\Controllers\Tenant\Back\Json\PaperJson;
use App\Http\Controllers\Tenant\Back\Json\PostingAreaJson;
use App\Http\Controllers\Tenant\Back\Json\PrefectureJson;
use App\Http\Controllers\Tenant\Back\Json\ProductJson;
use App\Http\Controllers\Tenant\Back\Json\ProductMainCategoryJson;
use App\Http\Controllers\Tenant\Back\Json\ProductPriceHistoryJson;
use App\Http\Controllers\Tenant\Back\Json\ProductPriceReservationJson;
use App\Http\Controllers\Tenant\Back\Json\StatusJson;
use App\Http\Controllers\Tenant\Back\Json\StoreAreaJson;
use App\Http\Controllers\Tenant\Back\Json\StoreJson;
use App\Http\Controllers\Tenant\Back\Json\SupplierJson;
use App\Http\Controllers\Tenant\Back\Json\SupplierStoreGroupJson;
use App\Http\Controllers\Tenant\Back\Json\TaxJson;
use App\Http\Controllers\Tenant\Back\Json\TenantJson;
use App\Http\Controllers\Tenant\Back\Json\UserJson;
use App\Http\Controllers\Tenant\Back\Json\WidgetJson;
use App\Http\Controllers\Tenant\Back\Json\WorkFlowJson;
use App\Http\Controllers\Tenant\Back\Webhook\NotificationController;
use App\Http\Controllers\Tenant\Back\Webhook\NotificationStreamController;
use App\Http\Controllers\Tenant\Back\Webhook\TeamsController;
use App\Http\Middleware\MeasureExecutionTime;
use App\Http\Middleware\ServerMonitorMiddleware;
use Illuminate\Support\Facades\Route;

Route::post('/webhooks/notification', [NotificationController::class, 'webhook'])->middleware(['throttle:30,1']);
// TEAMSのOAUTH用　仕様によって必要じゃないかも
// Route::get('/webhooks/teams/redirect', [TeamsController::class, 'teamsToken'])->name('teams.oauth.callback');

Route::prefix(ACCESS::BACKEND->value.'/{tenant}')
    ->middleware(['set.maitainence', 'set.api.tenant', MeasureExecutionTime::class, ServerMonitorMiddleware::class]) // Middleware to load tenant
    ->name('tenant.')
    ->group(function () {
        Route::post('login', [AuthController::class, 'back_api_login'])->name('back.user.login');
        Route::post('logout', [AuthController::class, 'logout_api'])->name('back.user.logout');
        Route::get('holiday_settings', [TenantJson::class, 'holiday_show'])->name('api.client.holiday_show');

        Route::controller(PrefectureJson::class)->group(function () {
            Route::get('prefectures', 'index')->name('api.prefectures.index');
            Route::get('prefectures/{id}', 'show')->name('api.prefectures.show');
            Route::post('prefectures', 'store')->name('api.prefectures.store');
            Route::put('prefectures/{id}', 'update')->name('api.prefectures.update');
            Route::delete('prefectures/{id}', 'destroy')->name('api.prefectures.destroy');
            Route::post('prefecture/import_prefecture', 'import_prefecture')->name('api.prefectures.import');
        });
        Route::controller(CityJson::class)->group(function () {
            Route::get('cities', 'index')->name('api.cities.index');
            Route::get('cities/{id}', 'show')->name('api.cities.show');
            Route::post('cities', 'store')->name('api.cities.store');
            Route::put('cities/{id}', 'update')->name('api.cities.update');
            Route::delete('cities/{id}', 'destroy')->name('api.cities.destroy');
            Route::post('city/import_city', 'import_city')->name('api.cities.import');
        });

        Route::middleware(['tenant.auth'])->group(function () {
            Route::middleware(['check.api.auth', 'set.tenant.settings', 'server.monitor', 'track.activity'])
              //  Route::middleware(['set.tenant.settings']) // Use the middleware name here
                ->group(function () {
                    // Route::controller(CategoryJson::class)->group(function () {});
                    // Controllerごとに　グループ分け
                    Route::controller(TenantJson::class)->group(function () {
                        Route::post('cache/clear', 'clearCache')->name('api.client.clearCache');
                        Route::post('holiday_settings', 'holiday_store')->name('api.client.holiday_store');

                        Route::get('login_history', 'getLoginHistory')->name('api.client.getLoginHistory');
                        Route::get('cron_history', 'batch_logs')->name('api.client.batch_logs');
                        Route::get('queue_history', 'batch_queue_logs')->name('api.client.batch_queue_logs');
                        Route::get('tenant/{tenant_id}', 'show')->name('api.client.show');
                        Route::put('tenant/{tenant_id}', 'update')->name('api.client.update');
                        Route::get('tenant/{tenant_id}/langs', 'lang_show')->name('api.client.lang_show');
                        Route::put('tenant/{tenant_id}/langs', 'lang_update')->name('api.client.lang_update');
                        Route::put('tenant/{tenant_id}/colors', 'color_update')->name('api.client.color_update');
                        Route::get('tenant/{tenant_name}/maitainence', 'get_one_maitainence')->name(
                            'api.client.get_one_maitainence',
                        );
                        Route::post('tenant/{tenant_name}/maitainence', 'update_one_maitainence')->name(
                            'api.client.update_one_maitainence',
                        );

                        // For single template retrieval by tenant and template ID
                        Route::get('tenants/{tenant_id}/template/show/{template_id}', 'get_one_template')->name(
                            'api.client.get_one_template',
                        );

                        // For all templates of a tenant
                        Route::get('tenants/{tenant_name}/templates', 'get_all_template')->name('api.client.get_all_template');
                        Route::post('tenants/{tenant_name}/template/category', 'set_template_by_category')->name(
                            'api.client.set_template_by_category',
                        );
                        Route::get('tenants/{tenant_name}/template/category', 'get_template_by_category')->name(
                            'api.client.get_template_by_category',
                        );
                        Route::post('tenants/{tenant_name}/template', 'create_template')->name('api.client.create_template');
                        Route::put('tenants/{tenant_name}/template', 'update_template')->name('api.client.update_template');
                        Route::delete('tenants/{tenant_id}/template/delete/{template_id}', 'delete_template')->name(
                            'api.client.delete_template',
                        );

                        // For Category Formulas
                        Route::get('tenants/{tenant_name}/formulas', 'get_formulas')->name('api.client.get_formulas');
                        Route::post('tenants/{tenant_name}/formulas/category', 'update_formulas')->name(
                            'api.client.update_formulas',
                        );

                        Route::get('tenants/{tenant_name}/order_status', 'get_order_status')->name('api.client.get_order_status');
                        Route::post('tenants/{tenant_name}/order_status/status', 'set_order_status')->name(
                            'api.client.set_order_status',
                        );

                        Route::get('tenants/{tenant_name}/store_status', 'get_store_status')->name('api.client.get_store_status');
                        Route::post('tenants/{tenant_name}/store_status/status', 'set_store_status')->name(
                            'api.client.set_store_status',
                        );

                        Route::get('tenants/{tenant_name}/expense_status', 'get_expense_status')->name(
                            'api.client.get_expense_status',
                        );
                        Route::post('tenants/{tenant_name}/expense_status', 'set_expense_status')->name(
                            'api.client.set_expense_status',
                        );

                        Route::get('tenants/{tenant_name}/order_request_status', 'get_order_request_status')->name(
                            'api.client.get_order_request_status',
                        );
                        Route::post('tenants/{tenant_name}/order_request_status/status', 'set_order_request_status')->name(
                            'api.client.set_order_request_status',
                        );

                        Route::get('tenants/{tenant_name}/metrics', 'get_metrics_list')->name('api.client.get_metrics_list');
                        Route::put('tenants/{tenant_name}/metrics', 'set_metrics_list')->name('api.client.set_metrics_list');
                        Route::get('tenants/{tenant_name}/selected_metric', 'get_selected_metrics_list')->name(
                            'api.client.get_selected_metrics_list',
                        );
                        Route::get('tenants/{tenant_name}/basic-auth', 'getBasicAuth')->name('api.client.get_basic_auth');
                        Route::post('tenants/{tenant_name}/basic-auth/toggle', 'toggleBasicAuth')->name(
                            'api.client.toggle_basic_auth',
                        );
                        Route::post('tenants/{tenant_name}/basic-auth', 'saveOrUpdateHtpasswdEntry')->name(
                            'api.client.set_basic_auth',
                        );

                        Route::get('tenants/{tenant_name}/zoom-config', 'getZoom')->name('api.client.getZoom');
                        Route::post('tenants/{tenant_name}/zoom-config', 'addZoom')->name('api.client.addZoom');
                        Route::post('tenants/{tenant_name}/zoom-config/toggle', 'toggleZoom')->name('api.client.toggleZoom');

                        Route::get('tenants/{tenant_name}/teams-config', 'getTeams')->name('api.client.getTeams');
                        Route::post('tenants/{tenant_name}/teams-config', 'addTeams')->name('api.client.addTeams');
                        Route::post('tenants/{tenant_name}/teams-config/toggle', 'toggleTeams')->name('api.client.toggleTeams');

                        Route::get('tenants/{tenant_name}/notification-config', 'getNotifications')->name(
                            'api.client.loadNotifications',
                        );
                        Route::post('tenants/{tenant_name}/notification-config/toggle', 'toggleNotifications')->name(
                            'api.client.toggleNotis',
                        );

                        Route::get('tenants/{tenant_name}/email-config', 'getEmails')->name('api.client.getEmails');
                        Route::post('tenants/{tenant_name}/email-config/toggle', 'toggleEmails')->name('api.client.toggleEmails');

                        // ───────────────────────────────
                        // Notification Patterns
                        // ───────────────────────────────
                        Route::get('tenants/{tenant_name}/notification-patterns', 'noti_pattern_index')->name(
                            'api.client.noti_pattern_index',
                        );

                        Route::post('tenants/{tenant_name}/notification-patterns', 'noti_pattern_store')->name(
                            'api.client.noti_pattern_store',
                        );

                        Route::get('tenants/{tenant_name}/notification-patterns/{id}', 'noti_pattern_edit')->name(
                            'api.client.noti_pattern_edit',
                        );

                        Route::put('tenants/{tenant_name}/notification-patterns/{id}', 'noti_pattern_update')->name(
                            'api.client.noti_pattern_update',
                        );

                        Route::delete('tenants/{tenant_name}/notification-patterns/{id}', 'noti_pattern_delete')->name(
                            'api.client.noti_pattern_delete',
                        );

                        Route::post('tenants/{tenant_name}/orders/toggle-settings', 'toggleOrderSettings')->name(
                            'api.client.toggleOrderSettings',
                        );
                        Route::get('tenants/{tenant_name}/orders/toggle-settings', 'getOrderSettings')->name(
                            'api.client.getOrderSettings',
                        );

                        Route::get('tenants/{tenant_name}/orders/time-settings', 'showTimeSettings')->name(
                            'api.client.showTimeSettings',
                        );
                        Route::post('tenants/{tenant_name}/orders/time-settings', 'updateTimeSettings')->name(
                            'api.client.updateTimeSettings',
                        );

                        //
                        Route::get('tenants/{tenant_name}/rental-settings', 'get_rental_settings')->name('api.client.get_rental_settings');
                        Route::post('tenants/{tenant_name}/rental-settings', 'set_rental_settings')->name('api.client.set_rental_settings');
                    });
                    Route::controller(CategoryJson::class)->group(function () {
                        Route::get('categories', 'index')->name('api.categories.index');
                        Route::get('categories/{id}', 'show')->name('api.categories.show');
                        Route::post('categories', 'store')->name('api.categories.store');
                        Route::put('categories/{id}', 'update')->name('api.categories.update');
                        Route::delete('categories/{id}', 'destroy')->name('api.categories.destroy');
                        Route::post('category/import_category', 'import_category')->name('api.categories.import');
                        Route::get('category/export-csv', 'exportCsv')->name('api.categories.export-csv');
                        Route::get('category/tree', 'tree')->name('api.categories.tree');
                    });

                    Route::controller(DeliveryJson::class)->group(function () {
                        Route::get('deliveries', 'index')->name('api.deliveries.index');
                        Route::get('deliveries/{id}', 'show')->name('api.deliveries.show');
                        Route::post('deliveries', 'store')->name('api.deliveries.store');
                        Route::put('deliveries/{id}', 'update')->name('api.deliveries.update');
                        Route::delete('deliveries/{id}', 'destroy')->name('api.deliveries.destroy');

                        Route::get('delivery/export-csv', 'exportCsv')->name('api.deliveries.export-csv');
                        Route::post('delivery/import_delivery', 'import_delivery')->name('api.deliveries.import');
                        Route::get('delivery/test_api/{id}', 'testDeliveryApi')->name('api.deliveries.test_api');
                        Route::post('delivery/test_connection', 'testDeliveryConnection')->name('api.deliveries.test_connection');

                        Route::get('deliveries_time', 'delivery_time_index')->name('api.deliveries_time.index');
                        Route::get('deliveries_time/{delivery_id}', 'delivery_time_show')->name('api.deliveries_time.show');

                        Route::post('deliveries_time/{delivery_id}', 'delivery_time_store')->name('api.deliveries_time.store');
                        Route::put('deliveries_time/{time_id}', 'delivery_time_update')->name('api.deliveries_time.update');
                        Route::delete('deliveries_time/{time_id}', 'delivery_time_delete')->name('api.deliveries_time.destroy');

                        Route::get('delivery_time/export-csv', 'exportCsvTime')->name('api.deliveries_time.export-csv');
                        Route::post('delivery_time/import_time', 'import_delivery_time')->name('api.deliveries_time.import');
                    });

                    Route::controller(ExpenseCategoryJson::class)->group(function () {
                        Route::get('expense_category', 'index')->name('api.expense_category.index');
                        Route::get('expense_category/{id}', 'show')->name('api.expense_category.show');
                        Route::post('expense_category', 'store')->name('api.expense_category.store');
                        Route::put('expense_category/{id}', 'update')->name('api.expense_category.update');
                        Route::delete('expense_category/{id}', 'destroy')->name('api.expense_category.destroy');
                        Route::post('expense_categories/import_category', 'import_category')->name('api.expense_category.import');
                        Route::get('expense_categories/export-csv', 'exportCsv')->name('api.expense_category.export-csv');

                        Route::get('expense/monthly_trends', 'monthlyTrend')->name('api.expense.monthlyTrend');
                        Route::get('expense/main_monthly_trends', 'monthlyMainTrend')->name('api.expense.monthlyMainTrend');

                        Route::get('expense/summary', 'summary')->name('api.expense.summary');
                    });

                    Route::controller(InventoryJson::class)->group(function () {
                        Route::get('inventories', 'index')->name('api.inventories.index');
                        Route::get('inventories/{id}', 'show')->name('api.inventories.show');
                        Route::post('inventories', 'store')->name('api.inventories.store');
                        Route::put('inventories/{id}', 'update')->name('api.inventories.update');
                        Route::delete('inventories/{id}', 'destroy')->name('api.inventories.destroy');
                    });

                    Route::controller(InvoiceJson::class)->group(function () {
                        Route::get('invoices', 'index')->name('api.invoices.index');
                        Route::get('invoices/{id}', 'show')->name('api.invoices.show');
                        Route::post('invoices', 'store')->name('api.invoices.store');
                        Route::put('invoices/{id}', 'update')->name('api.invoices.update');
                        Route::delete('invoices/{id}', 'destroy')->name('api.invoices.destroy');

                        Route::post('invoices/{id}/orders/verify', 'verify_invoice')->name('api.invoices.verify_invoice');
                    });
                    Route::controller(OrderJson::class)->group(function () {
                        Route::get('orders', 'index')->name('api.orders.index');
                        Route::get('orders/{id}', 'show')->name('api.orders.show');
                        Route::post('orders', 'store')->name('api.orders.store');
                        Route::put('orders/{id}', 'update')->name('api.orders.update');
                        Route::delete('orders/{id}', 'destroy')->name('api.orders.destroy');
                        Route::post('orders/{order_id}/rejected_confirmed', 'rejected_confirmed')->name(
                            'api.orders.rejected_confirmed',
                        );
                        Route::post('orders/{order_id}/approvals/{approval_id}/status', 'forceApproveStatusChange')->name(
                            'api.orders.approvals.status',
                        );

                        Route::get('orders/{supplier_id}/supplier', 'order_list_supplier')->name('api.orders.supplier');

                        Route::get('orders_carts', 'get_cart')->name('api.carts.index');
                        Route::post('orders_carts/sync_prices', 'sync_prices')->name('api.carts.sync_prices');
                        Route::get('orders_cart/{product_id}', 'get_cart_id_by_product')->name('api.carts.get_cart_id_by_product');
                        Route::get('orders_cart/{product_id}/count', 'get_cart_count')->name('api.carts.get_cart_count');

                        Route::post('orders_carts', 'add_to_cart')->name('api.carts.store');
                        Route::put('orders_carts/{cart_id}', 'update_cart')->name('api.carts.update');
                        Route::delete('orders_carts/bulk', 'bulk_delete_cart')->name('api.carts.bulk_delete');
                        Route::delete('orders_carts/{cart_id}', 'delete_cart')->name('api.carts.destroy');
                        Route::post('orders_to_order', 'cart_to_order')->name('api.carts.to_order');
                        Route::get('orders_carts/export-csv', 'exportCsvCart')->name('api.carts.export-csv');

                        Route::post('orders/{order_id}/approve', 'approve_reject')->name('api.orders.approve_reject');

                        Route::put('order/clone', 'clone_order')->name('api.orders.clone_order');

                        Route::post('orders/{order_id}/force_status', 'force_order_status_change')->name(
                            'api.orders.force_order_status_change',
                        );
                        Route::get('order/export', 'export_order')->name('api.orders.export_order');

                        Route::get('orders_download_carts', 'get_download_cart')->name('api.download_carts.index');
                        Route::post('orders_download_carts', 'add_to_download_cart')->name('api.download_carts.store');
                        Route::delete('orders_download_carts/{download_cart_id}', 'delete_download_cart')->name(
                            'api.download_carts.destroy',
                        );
                        Route::delete('orders_download_carts_by_products', 'delete_download_cart_by_products')->name(
                            'api.download_carts.destroy_by_products',
                        );
                        Route::delete('orders_download_carts', 'clear_download_cart')->name('api.download_carts.clear');
                        Route::get('orders_download_carts/export-zip', 'exportZipDownloadCart')->name('api.download_carts.export-zip');

                        Route::get('order-export-pattern', 'order_export_template')->name(
                            'api.orders.order_export_template',
                        );
                        Route::post('order-export-pattern', 'set_order_export_template')->name(
                            'api.orders.set_order_export_template',
                        );
                        Route::post('order-export-pattern/save', 'import_new_pattern')->name('api.orders.import_new_pattern');
                        Route::post('order-export-pattern/delete', 'export_delete_pattern')->name(
                            'api.orders.export_delete_pattern',
                        );
                        Route::get('order-export-pattern/{pattern_id}/dl', 'downloadSampleFile')->name(
                            'api.orders.downloadSampleFile',
                        );

                        // Order Expert Pattern
                        Route::get('order-expert-pattern', 'order_expert_template')->name(
                            'api.orders.order_expert_template',
                        );
                        Route::post('order-expert-pattern', 'set_order_expert_template')->name(
                            'api.orders.set_order_expert_template',
                        );
                        Route::post('order-expert-pattern/save', 'import_new_expert_pattern')->name(
                            'api.orders.import_new_expert_pattern',
                        );
                        Route::post('order-expert-pattern/delete', 'expert_delete_pattern')->name(
                            'api.orders.expert_delete_pattern',
                        );
                        Route::get('order-expert-pattern/{pattern_id}/dl', 'downloadExpertSampleFile')->name(
                            'api.orders.downloadExpertSampleFile',
                        );
                        Route::post('calculate-rental', 'calculateRental')
                            ->withoutMiddleware('throttle:api')
                            ->name('api.orders.calculateRental');
                    });

                    Route::controller(ExpenseJson::class)->group(function () {
                        Route::get('orders_third', 'third_index')->name('api.orders_third.index');
                        Route::get('orders_third/{id}', 'third_show')->name('api.orders_third.show');
                        Route::delete('orders_third/{id}', 'third_destroy')->name('api.orders_third.destroy');
                        Route::post('third_order/import', 'import_third_orders')->name('api.third_order.third_bulk_import');
                        Route::get('third_order/export', 'third_exportExcel')->name('api.third_order.third_exportExcel');

                        Route::get('expense-import-pattern', 'expense_import_template')->name(
                            'api.third_order.expense_import_template',
                        );
                        Route::post('expense-import-pattern', 'set_expense_import_template')->name(
                            'api.third_order.set_expense_import_template',
                        );
                        Route::get('expense-export-pattern', 'expense_export_template')->name(
                            'api.third_order.expense_export_template',
                        );
                        Route::post('expense-export-pattern', 'set_expense_export_template')->name(
                            'api.third_order.set_expense_export_template',
                        );
                        Route::post('expense-import-pattern/save', 'import_new_pattern')->name(
                            'api.third_order.import_new_pattern',
                        );
                        Route::post('expense-import-pattern/delete', 'import_delete_pattern')->name(
                            'api.third_order.import_delete_pattern',
                        );
                        Route::get('expense-import-pattern/{pattern_id}/dl', 'downloadSampleFile')->name(
                            'api.third_order.downloadSampleFile',
                        );
                        Route::get('expense-imported-files', 'getImportedFileNames')->name('api.third_order.getImportedFileNames');
                        // Preview how many records belong to a file
                        Route::get('expense-bulk-delete/preview', 'previewBulkDeleteByFile')->name(
                            'api.third_order.expense_bulk_delete_preview',
                        );
                        // Execute bulk delete
                        Route::post('expense-bulk-delete', 'bulkDeleteByFile')->name('api.third_order.bulkDeleteByFile');

                        Route::get('product-expenses', 'calculate_product_expenses_by_invoice_months')->name(
                            'api.third_order.calculate_product_expenses_by_invoice_months',
                        );
                        Route::get(
                            'product-expenses/months',
                            'calculate_product_expenses_monthly_trend_products_by_invoice_months',
                        )->name('api.third_order.calculate_product_expenses_monthly_trend_products_by_invoice_months');
                    });

                    Route::controller(PaperJson::class)->group(function () {
                        Route::get('papers', 'index')->name('api.papers.index');
                        Route::get('papers/{id}', 'show')->name('api.papers.show');
                        Route::post('papers', 'store')->name('api.papers.store');
                        Route::put('papers/{id}', 'update')->name('api.papers.update');
                        Route::delete('papers/{id}', 'destroy')->name('api.papers.destroy');
                        Route::post('paper/import_paper', 'import_paper')->name('api.papers.import');
                        Route::get('paper/export-csv', 'exportCsv')->name('api.papers.export-csv');
                    });

                    Route::controller(PostingAreaJson::class)->group(function () {
                        Route::get('posting_areas', 'index')->name('api.posting_areas.index');
                        Route::get('posting_areas/{id}', 'show')->name('api.posting_areas.show');
                        Route::post('posting_areas', 'store')->name('api.posting_areas.store');
                        Route::put('posting_areas/{id}', 'update')->name('api.posting_areas.update');
                        Route::delete('posting_areas/{id}', 'destroy')->name('api.posting_areas.destroy');
                        Route::post('posting_area/import_area', 'import_posting')->name('api.posting_areas.import');
                        Route::get('posting_area/export-csv', 'exportCsv')->name('api.posting_areas.export-csv');
                    });

                    Route::controller(ImageJson::class)->group(function () {
                        Route::get('images', 'index')->name('api.images.index');
                        Route::get('images/{id}', 'show')->name('api.images.show');
                        Route::post('images', 'store')->name('api.images.store');
                        Route::post('images/{id}', 'update')->name('api.images.update'); // Use POST for file uploads with method spoofing if needed, or stick to PUT if just metadata. But often Laravel needs POST for multipart. Let's stick to standard PUT for now unless I see otherwise, but often usually POST is safer for files.
                        Route::delete('images/{id}', 'destroy')->name('api.images.destroy');
                    });

                    Route::controller(ProductJson::class)->group(function () {
                        Route::get('products', 'index')->name('api.products.index');
                        Route::get('products/{id}', 'show')->name('api.products.show');
                        Route::post('products', 'store')->name('api.products.store');
                        Route::put('products/{id}', 'update')->name('api.products.update');
                        Route::delete('products/{id}', 'destroy')->name('api.products.destroy');

                        Route::get('product_status', 'status_index')->name('api.products_status.index');
                        Route::get('product_status/{id}', 'status_show')->name('api.products_status.show');

                        Route::post('product_status', 'status_store')->name('api.products_status.store');
                        Route::put('product_status/{id}', 'status_update')->name('api.products_status.update');
                        Route::delete('product_status/{id}', 'status_destroy')->name('api.products_status.destroy');
                        Route::post('product_statuses/import', 'import_product_status')->name('api.products_status.import');
                        Route::get('product_statuses/export-csv', 'exportCsvStatus')->name('api.products_status.export-csv');

                        Route::post('product/import', 'import_product')->name('api.products.import');
                        Route::put('product/{id}/image', 'changeImageOrder')->name('api.products.image_order');
                        Route::get('product/export-excel', 'exportExcel')->name('api.products.export-excel');
                        Route::post('product/export-excel-ids', 'exportExcelByIds')->name('api.products.export-excel-ids');

                        Route::post('products/{product_id}/status/{product_status_id}', 'productStatusChange')->name(
                            'api.products.force.status',
                        );

                        Route::get('product-import-pattern', 'product_import_template')->name(
                            'api.products.product_import_template',
                        );
                        Route::post('product-import-pattern', 'set_product_import_template')->name(
                            'api.products.set_product_import_template',
                        );
                        Route::get('product-export-pattern', 'product_export_template')->name(
                            'api.products.product_export_template',
                        );
                        Route::post('product-export-pattern', 'set_product_export_template')->name(
                            'api.products.set_product_export_template',
                        );
                        Route::post('product-import-pattern/save', 'import_new_pattern')->name('api.products.import_new_pattern');
                        Route::post('product-import-pattern/delete', 'import_delete_pattern')->name(
                            'api.products.import_delete_pattern',
                        );
                        Route::get('product-import-pattern/{pattern_id}/dl', 'downloadSampleFile')->name(
                            'api.products.downloadSampleFile',
                        );
                    });

                    Route::prefix('product-price-reservations')
                        ->name('api.product-price-reservations.')
                        ->controller(ProductPriceReservationJson::class)
                        ->group(function () {
                            Route::get('/', 'index')->name('index');
                            Route::post('/', 'store')->name('store');
                            Route::delete('/{id}', 'destroy')->name('destroy');
                        });

                    Route::prefix('product-price-histories')
                        ->name('api.product-price-histories.')
                        ->controller(ProductPriceHistoryJson::class)
                        ->group(function () {
                            Route::get('/', 'index')->name('index');
                        });

                    Route::controller(StatusJson::class)->group(function () {
                        Route::get('statuses', 'index')->name('api.statuses.index');
                        Route::get('statuses/{id}', 'show')->name('api.statuses.show');
                        Route::post('statuses', 'store')->name('api.statuses.store');
                        Route::put('statuses/{id}', 'update')->name('api.statuses.update');
                        Route::delete('statuses/{id}', 'destroy')->name('api.statuses.destroy');
                        Route::post('status/import', 'import_status')->name('api.statuses.import');
                        Route::get('status/export-csv', 'exportCsv')->name('api.statuses.export-csv');
                    });
                    Route::controller(StoreAreaJson::class)->group(function () {
                        Route::get('store_areas', 'index')->name('api.store_areas.index');
                        Route::get('store_areas/{id}', 'show')->name('api.store_areas.show');
                        Route::post('store_areas', 'store')->name('api.store_areas.store');
                        Route::put('store_areas/{id}', 'update')->name('api.store_areas.update');
                        Route::delete('store_areas/{id}', 'destroy')->name('api.store_areas.destroy');
                        Route::post('store_area/import_area', 'import_area')->name('api.store_areas.import');
                        Route::get('store_area/export-csv', 'exportCsv')->name('api.store_areas.export-csv');
                    });
                    Route::controller(StoreJson::class)->group(function () {
                        Route::get('stores', 'index')->name('api.stores.index');
                        Route::get('stores/{id}', 'show')->name('api.stores.show');
                        Route::post('stores', 'store')->name('api.stores.store');
                        Route::put('stores/{id}', 'update')->name('api.stores.update');
                        Route::delete('stores/{id}', 'destroy')->name('api.stores.destroy');

                        Route::post('store/import', 'import_store')->name('api.stores.import');
                        Route::post('store_main_category_price/import-excel', 'import_store_main_category_budget_excel')->name(
                            'api.store_main_category_price.import-excel'
                        );
                        Route::get('store/export-csv', 'exportCsvStore')->name('api.store.export-csv');

                        Route::get('stores_defined/{id}', 'tenent_defined_index')->name('api.stores_defined.index');
                        Route::put('stores_defined/{id}', 'tenent_defined_store')->name('api.stores_defined.store');
                        Route::delete('stores_defined/{id}', 'tenent_defined_destroy')->name('api.stores_defined.destroy');

                        Route::put('stores_user/{id}', 'user_store')->name('api.stores_user.store');
                        Route::delete('stores_user/{id}', 'user_destroy')->name('api.stores_user.destroy');

                        Route::put('stores_approve/{id}', 'approve_user_store')->name('api.stores_approve.store');
                        Route::delete('stores_approve/{id}', 'approve_user_destroy')->name('api.stores_approve.destroy');

                        Route::put('stores_posting/{id}', 'posting_store')->name('api.stores_posting.store');
                        Route::delete('stores_posting/{id}', 'posting_destroy')->name('api.stores_posting.destroy');

                        Route::get('stores_group', 'group_index')->name('api.store_groups.index');
                        Route::post('stores_group', 'group_store')->name('api.store_groups.store');
                        Route::post('stores_groups/import_group', 'import_group')->name('api.store_groups.import');

                        Route::get('stores_groups/export-csv', 'exportCsv')->name('api.store_groups.export-csv');

                        Route::get('stores_group/{id}', 'group_show')->where('id', '[0-9]+')->name('api.store_groups.show');
                        Route::put('stores_group/{id}', 'group_update')->where('id', '[0-9]+')->name('api.store_groups.update');
                        Route::delete('stores_group/{id}', 'group_destroy')
                            ->where('id', '[0-9]+')
                            ->name('api.store_groups.destroy');
                    });
                    Route::controller(SupplierJson::class)->group(function () {
                        Route::get('suppliers/honbu-parents', 'honbuParents')->name('api.suppliers.honbu-parents');
                        Route::get('suppliers', 'index')->name('api.suppliers.index');
                        Route::get('suppliers/{id}', 'show')->name('api.suppliers.show');
                        Route::post('suppliers', 'store')->name('api.suppliers.store');
                        Route::put('suppliers/{id}', 'update')->name('api.suppliers.update');
                        Route::delete('suppliers/{id}', 'destroy')->name('api.suppliers.destroy');
                        Route::post('supplier/import_supplier', 'import_supplier')->name('api.suppliers.import');
                        Route::get('supplier/export-csv', 'exportCsv')->name('api.suppliers.export-csv');
                    });
                    Route::controller(SupplierStoreGroupJson::class)->group(function () {
                        Route::get('supplier-store-groups', 'index')->name('api.supplier_store_groups.index');
                        Route::get('supplier-store-groups/{id}', 'show')->name('api.supplier_store_groups.show');
                        Route::post('supplier-store-groups', 'store')->name('api.supplier_store_groups.store');
                        Route::put('supplier-store-groups/{id}', 'update')->name('api.supplier_store_groups.update');
                        Route::delete('supplier-store-groups/{id}', 'destroy')->name('api.supplier_store_groups.destroy');
                        Route::post('supplier-store-group/import_supplier_store_group', 'import_supplier_store_group')->name('api.supplier_store_groups.import');
                        Route::get('supplier-store-group/export-csv', 'exportCsv')->name('api.supplier_store_groups.export-csv');
                    });
                    Route::controller(TaxJson::class)->group(function () {
                        Route::get('taxes', 'index')->name('api.taxes.index');
                        Route::get('taxes/{id}', 'show')->name('api.taxes.show');
                        Route::post('taxes', 'store')->name('api.taxes.store');
                        Route::put('taxes/{id}', 'update')->name('api.taxes.update');
                        Route::delete('taxes/{id}', 'destroy')->name('api.taxes.destroy');

                        Route::put('tax/{id}/default', 'make_default')->name('api.taxes.make_default');
                        Route::post('tax/import_tax', 'import_tax')->name('api.taxes.import');

                        // PHP Trait API bridge: runs CalculatesTaxTrait::calcMany() server-side
                        // POST /api/backend/{tenant}/tax/calculate
                        Route::post('tax/calculate', 'calculate')
                            ->withoutMiddleware('throttle:api')
                            ->name('api.taxes.calculate');
                    });

                    Route::controller(WorkFlowJson::class)->group(function () {
                        Route::get('workflows', 'index')->name('api.workflow.index');
                        Route::get('workflows/{id}', 'show')->name('api.workflow.show');
                        Route::post('workflows', 'store')->name('api.workflow.store');
                        Route::put('workflows/{id}', 'update')->name('api.workflow.update');
                        Route::delete('workflows/{id}', 'destroy')->name('api.workflow.destroy');
                    });
                    Route::controller(ProductMainCategoryJson::class)->group(function () {
                        Route::get('product-main-categories', 'index')->name('api.product_main_category.index');
                        Route::get('product-main-categories/{id}', 'show')->name('api.product_main_category.show');
                        Route::post('product-main-categories', 'store')->name('api.product_main_category.store');
                        Route::put('product-main-categories/{id}', 'update')->name('api.product_main_category.update');
                        Route::delete('product-main-categories/{id}', 'destroy')->name('api.product_main_category.destroy');
                        Route::get('product-main-category/version', 'version')->name('api.product_main_category.version');

                        // Frontend expectations for dropdowns
                        Route::get('product_category/form_list', 'form_list')->name('api.product_category.form_list');
                        Route::get('dynamic_form_main_category/form_list', 'form_list')->name('api.dynamic_form_main_category.form_list');
                    });

                    Route::controller(UserJson::class)->group(function () {
                        Route::get('users/online', 'onlineUsers')->name('api.users.online');
                        Route::get('users', 'index')->name('api.users.index');
                        Route::get('users/{id}', 'show')->name('api.users.show');
                        Route::post('users', 'store')->name('api.users.store');
                        Route::put('users/{id}', 'update')->name('api.users.update');
                        Route::delete('users/{id}', 'destroy')->name('api.users.destroy');
                        Route::put('user/password', 'reset_passsword')->name('api.users.reset_passsword');
                        Route::post('user/import', 'import_user')->name('api.users.import');
                        Route::get('user/export-csv', 'exportCsv')->name('api.users.export-csv');
                    });
                    Route::controller(GuardsJson::class)->group(function () {
                        Route::get('guards', 'index')->name('tenant.api.guards.index');
                        Route::post('guards', 'store')->name('tenant.api.guards.store');
                        Route::put('guards/{permission_id}/permissions', 'permission_update')->name(
                            'tenant.api.guards.permissions.update',
                        );
                        Route::delete('guards/{permission_id}/permissions', 'permission_destroy')->name(
                            'tenant.api.guards.permissions.delete',
                        );
                        Route::get('guards/{role_id}', 'show')->name('tenant.api.guards.show');
                        Route::put('guards_role/{role_id}', 'update')->name('tenant.api.guards.update');
                        Route::delete('guards/{role_id}', 'destroy')->name('tenant.api.guards.destroy');

                        Route::post('guards/{role_id}/sync', 'syncPermissions')->name('tenant.api.guards.sync');
                        Route::post('guard/permissions', 'permission_store')->name('tenant.api.guards.permissions.store');
                        Route::get('guard/permissions', 'getAllPermissions')->name('tenant.api.guards.getAllPermissions');
                        Route::get('guard/by-guard', 'getRolesByGuard')->name('tenant.api.guards.getRolesByGuard');
                        Route::post('guards_users/{id}/roles', 'assignRole')->name('api.users.assign-roles');
                        Route::post('guards_users/{id}/permissions', 'assignPermissions')->name('api.users.assign-permissions');
                        Route::put('guards_users/{id}/permissions', 'updatePermissions')->name('api.users.update-permissions');
                        Route::put('guards_users/{id}/roles', 'updateRoles')->name('api.users.update-roles');
                        Route::delete('guards_users/{id}/roles', 'removeRoles')->name('api.users.remove-roles');
                        Route::delete('guards_users/{id}/permissions', 'removePermissions')->name('api.users.remove-permissions');
                    });

                    Route::controller(DeptJson::class)->group(function () {
                        Route::get('depts', 'index')->name('api.depts.index');
                        Route::get('depts/{id}', 'show')->name('api.depts.show');
                        Route::post('depts', 'store')->name('api.depts.store');
                        Route::put('depts/{id}', 'update')->name('api.depts.update');
                        Route::delete('depts/{id}', 'destroy')->name('api.depts.destroy');
                        Route::post('dept/import_dept', 'import_dept')->name('api.depts.import');
                        Route::get('dept/export-csv', 'exportCsv')->name('api.depts.export-csv');
                    });
                    Route::controller(HomeJson::class)->group(function () {
                        Route::get('home/{postal_code}', 'getAddressFromPostAPI')
                            ->name('home.postal_api')
                            ->whereNumber('postal_code');

                        Route::get('home/{address}', 'getLonLatFromAddress')->name('home.lonlat_api')->where('address', '[^/]+');
                    });

                    Route::controller(WidgetJson::class)->group(function () {
                        Route::get('widgets', 'index')->name('api.widgets.index');
                        Route::post('widgets', 'store')->name('api.widgets.store');
                        Route::get('widgets/{id}', 'show')->name('api.widgets.show');
                        Route::put('widgets/{id}', 'update')->name('api.widgets.update');
                        Route::delete('widgets/{id}', 'destroy')->name('api.widgets.destroy');
                        Route::get('widget', 'get_selected')->name('api.widgets.get_selected');
                        Route::get('widget/activity', 'activity_index')->name('api.widgets.activity_index');
                        Route::post('widget/metrics', 'getMetrics')->name('api.widgets.metric');
                        // Cart modal 用: メインカテゴリ別の今月発注金額 / 予算 API
                        Route::get('widget/main-category-usage', 'mainCategoryUsage')->name('api.widgets.main_category_usage');
                    });
                    Route::controller(AnnouncementJson::class)->group(function () {
                        Route::get('announcements/mine', 'myAnnouncements')->name('api.announcements.mine');
                        Route::get('announcements', 'index')->name('api.announcements.index');
                        Route::get('announcements/{id}', 'show')->name('api.announcements.show');
                        Route::post('announcements', 'store')->name('api.announcements.store');
                        Route::put('announcements/{id}', 'update')->name('api.announcements.update');
                        Route::delete('announcements/{id}', 'destroy')->name('api.announcements.destroy');
                        Route::post('announcements/{id}/read', 'markAsRead')->name('api.announcements.read');
                        Route::get('announcements/attachment/download', 'downloadAttachment')->name('announcements.attachment.download');
                    });

                    Route::prefix('dynamic_form')
                        ->controller(DynamicFormJson::class)
                        ->group(function () {
                            Route::get('/', 'index');
                            Route::post('/', 'store');
                            Route::get('/{form}', 'show');
                            Route::put('/{form}', 'update');
                            Route::delete('/{form}', 'destroy');
                            Route::post('/{form}/duplicate', 'duplicate');
                            Route::post('/{form}/publish', 'publish');
                            Route::post('/{form}/unpublish', 'unpublish');
                            Route::get('/{form}/fragment', 'fragment')->name('dynamic_form.fragment');
                        });

                    Route::prefix('dynamic_form_request')
                        ->controller(DynamicFormJson::class)
                        ->group(function () {
                            Route::get('/', 'form_index')->name('api.dynamic_form_request.index');
                            Route::post('/', 'form_store')->name('api.dynamic_form_request.store');
                            Route::get('/{id}', 'form_show')->name('api.dynamic_form_request.show');
                            Route::post('/{id}/update', 'form_update')->name('api.dynamic_form_request.update');
                            Route::get('/{id}/file-download', 'manualDownload');
                            Route::get('/{id}/export', 'exportExcel');
                            Route::post('/{id}/approve', 'approve_reject')->name('api.dynamic_form_request.approve');
                            Route::post('/{order_id}/rejected_confirmed', 'rejected_confirmed');
                        });

                    Route::controller(NotificationController::class)->group(function () {
                        Route::get('/notifications', 'index')->name('notifications.index'); // list (initial & polling)
                        Route::post('/notifications/read', 'markRead')->name('notifications.read'); // optional: mark read
                        Route::post('notifications/test/teams', 'test_teams')->name('notifications.test_teams');

                        Route::post('notifications/test/zoom', 'test_zooms')->name('notifications.test_zooms');
                    });

                    Route::controller(NotificationStreamController::class)->group(function () {
                        Route::get('/sse/notifications', 'stream')->name('notifications.stream'); // SSE stream
                    });
                });
        });
    });
