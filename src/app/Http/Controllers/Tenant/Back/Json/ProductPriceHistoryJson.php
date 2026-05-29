<?php

namespace App\Http\Controllers\Tenant\Back\Json;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Services\Tenant\Back\Json\ProductService;
use App\Support\PerformanceProfiler;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ProductPriceHistoryJson extends Controller
{
    private ProductService $productService;

    public function __construct(ProductService $productService)
    {
        $this->productService = $productService;
    }

    /**
     * Get price history for a product.
     * Called as: GET /product-price-histories?product_id={id}
     */
    public function index(Request $request): JsonResponse
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_PRODUCT_MASTER])) {
            return response()->json(['error' => '権限がありません。'], Response::HTTP_FORBIDDEN);
        }

        $productId = $request->query('product_id');
        if (! $productId) {
            return response()->json(['error' => '商品IDが指定されていません。'], Response::HTTP_BAD_REQUEST);
        }

        try {
            $data = $this->productService->getPriceHistory((int) $productId);

            return response()->json(['data' => $data]);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
