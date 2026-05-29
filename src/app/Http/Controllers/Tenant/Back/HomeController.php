<?php

namespace App\Http\Controllers\Tenant\Back;

use App\Enums\TenantContextKey;
use App\Http\Controllers\Controller;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\StatusInput;
use App\Http\Inputs\WidgetInput;
use App\Http\Jobs\Tests\TenantLifecycleTestJob;
use App\Http\Services\Tenant\Back\Json\StatusService;
use App\Http\Services\Tenant\Back\Json\TenantService;
use App\Http\Services\Tenant\Back\Json\WidgetService;
use App\Http\Traits\SendsTeamsChat;
use App\Models\Tenant\Back\Product;
use Exception;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Class HomeController
 *
 * Handles the tenant backend dashboard logic, particularly inventory overview.
 */
class HomeController extends Controller
{
    use SendsTeamsChat;

    private WidgetService $widgetService;

    private TenantService $tenantService;

    private StatusService $statusService;

    public function __construct(WidgetService $widgetService, TenantService $tenantService, StatusService $statusService)
    {
        $this->widgetService = $widgetService;
        $this->tenantService = $tenantService;
        $this->statusService = $statusService;
    }

    /**
     * Display the tenant home dashboard with low inventory products.
     *
     * @return View
     */
    public function index(Request $request)
    {
        // TenantLifecycleTestJob::dispatch(current_tenant());
        $tenantName = TenantContext::get(TenantContextKey::TENANT_NAME->value);
        if (! $tenantName) {
            abort(500, 'Tenant context not available');
        }

        $low_inventory = Cache::remember('low_inventory:'.$tenantName, now()->addHour(), function () {
            try {
                return Product::where('del_flag', Product::STATUS_ACTIVE)->lowInventory()->get();
            } catch (Exception $e) {
                log_message('Failed to fetch low inventory products: '.$e->getMessage());

                return collect();
            }
        });
        $widgets = $this->widgetService->index(new WidgetInput);

        $widget_inputs = new WidgetInput;
        $widget_inputs->widget_type = 'HOME';
        $get_selected_widgets = $this->widgetService->get_selected($widget_inputs); // array of labels

        // Map selected labels to [label => id] format
        $dashboard_stats = $this->processDashboardStats($widgets, $get_selected_widgets);
        // dd($dashboard_stats);
        $metrics_lists = $this->widgetService->getMetricsList();
        $dashboard_chart_metrics = $this->tenantService->get_selected_metrics($metrics_lists);

        $status_input = StatusInput::fromArray(['sort_order' => 'asc', 'per_page' => 'all']);
        $status_data = $this->statusService->index($status_input);

        return view(
            'tenant.Back.home',
            compact('low_inventory', 'dashboard_stats', 'dashboard_chart_metrics', 'status_data'),
        );
    }

    protected function processDashboardStats(array $widgets, array $selectedWidgets): array
    {
        return collect($widgets)
            ->filter(fn ($w) => in_array($w['label'], $selectedWidgets, true))
            ->map(
                fn ($w) => [
                    'label' => $w['label'],
                    'keys' => $w['id'],
                    'url' => $w['url'],
                ],
            )
            ->values()
            ->all();
    }
}
