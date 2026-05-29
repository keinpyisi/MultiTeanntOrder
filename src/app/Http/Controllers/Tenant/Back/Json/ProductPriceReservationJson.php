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

class ProductPriceReservationJson extends Controller
{
    private ProductService $productService;

    public function __construct(ProductService $productService)
    {
        $this->productService = $productService;
    }

    /**
     * Display a listing of the reservations for a product.
     * Called as: GET /product-price-reservations?product_id={id}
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
            $data = $this->productService->getReservations((int) $productId);

            return response()->json(['data' => $data]);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Store a newly created reservation.
     * Called as: POST /product-price-reservations
     */
    public function store(Request $request): JsonResponse
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_PRODUCT_MASTER])) {
            return response()->json(['error' => '権限がありません。'], Response::HTTP_FORBIDDEN);
        }

        $validated = $request->validate([
            'product_id' => 'required|integer',
            'apply_start_date' => 'required|date',
            'tiers' => 'required|array',
            'tiers.*.price' => 'nullable|integer',
            'tiers.*.max_day' => 'required|integer',
        ]);

        try {
            $data = $this->productService->storeReservation($validated);

            return response()->json(['data' => $data], Response::HTTP_CREATED);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Remove the specified reservation.
     * Called as: DELETE /product-price-reservations/{id}
     */
    public function destroy($id): JsonResponse
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_PRODUCT_MASTER])) {
            return response()->json(['error' => '権限がありません。'], Response::HTTP_FORBIDDEN);
        }

        try {
            $this->productService->deleteReservation((int) $id);

            return response()->json(['success' => true]);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
