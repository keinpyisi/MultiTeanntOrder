<?php

namespace App\Http\Controllers\Tenant\Back;

use App\Enums\Mermaid;
use App\Enums\Permission;
use App\Enums\TenantContextKey;
use App\Http\Controllers\Controller;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\StatusInput;
use App\Http\Services\Tenant\Back\Json\StatusService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Class HomeController
 *
 * Handles the tenant backend dashboard logic, particularly inventory overview.
 */
class TenantController extends Controller
{
    private StatusService $statusService;

    public function __construct(StatusService $statusService)
    {
        $this->statusService = $statusService;
    }

    /**
     * Display the tenant home dashboard with low inventory products.
     *
     * @return View
     */
    public function index(Request $request)
    {
        if (! has_any_permission([Permission::ADMIN])) {
            abort(Response::HTTP_UNAUTHORIZED);
        }

        $input = new StatusInput;
        // $input->status_type = '定番商品';
        $input->per_page = 'all';
        $statusRegular = $this->statusService->index($input);
        $statusRegular = collect($statusRegular)
            ->map(function ($status) {
                return [
                    'id' => (string) ($status['status_id'] ?? ''),
                    'name' => $status['status'] ?? '',
                    'status_type' => $status['status_type'] ?? '',
                ];
            })
            ->values()
            ->toArray();
        $cartCalcSettings = TenantContext::get(TenantContextKey::CART_CALCULATIONS->value);
        $cartCalcSettingsJson = $cartCalcSettings ? json_encode($cartCalcSettings) : '{}';
        // ステータス関係図

        // 通知パターンの仕様
        $mermaidNotiGraph = Mermaid::NOTI_MERMAID->value;
        $tax_setting = TenantContext::get(TenantContextKey::DEFAULT_TAX->value);
        $tax_id = 0;
        if (isset($tax_setting['tax_id']) && ! empty($tax_setting['tax_id'])) {
            $tax_id = $tax_setting['tax_id'];
        }
        $mermaidNotiSpecGraph = Mermaid::NOTI_MERMAID_FLOW->value;
        $productAggregationOptions = [
            ['value' => 'one_approved_all_approved', 'label' => '1つでも承認 → 次のステップ'],
            ['value' => 'all_approved_then_approved', 'label' => '全商品承認で承認→ 次のステップ'],
            ['value' => 'one_rejected_all_rejected', 'label' => '1つでも却下 → 次のステップ'],
            ['value' => 'all_rejected_then_rejected', 'label' => '全商品却下で却下→ 次のステップ'],
        ];

        $header_js_variables = [
            'cart_calculations' => $cartCalcSettingsJson,
            'defaultTaxId' => $tax_id,
            'mermaidNotiGraph' => $mermaidNotiGraph,
            'mermaidNotiSpecGraph' => $mermaidNotiSpecGraph,
            'productAggregationOptions' => $productAggregationOptions,
        ];
        $permissionTypes = [
            //   ['value' => 'crew',          'label' => 'スタッフ・クルー'],
            ['value' => 'store_manager', 'label' => '店長'],
            ['value' => 'hq_manager', 'label' => '本部'],
            ['value' => 'supplier', 'label' => 'サプライヤー'],
        ];
        $stepTypes = [['value' => 'approval', 'label' => '承認'], ['value' => 'delivery', 'label' => '出荷']];

        return view('tenant.Back.tenant.index', [
            'tenant' => TenantContext::get(TenantContextKey::TENANT_NAME->value),
            'tenant_id' => TenantContext::get(TenantContextKey::TENANT_ID->value),
            'header_js_variables' => $header_js_variables,
            'productAggregationOptions' => $productAggregationOptions,
            'statusRegular' => $statusRegular,
            'permissionTypes' => $permissionTypes,
            'stepTypes' => $stepTypes,
        ]);
    }
}
