<?php

namespace App\Http\Interfaces\Tenant\Back\Json;

use App\Http\Requests\Tenant\Back\Json\OrderRequest;
use Illuminate\Http\JsonResponse;

interface OrderInterface
{
    /**
     * Display a listing of order records.
     *
     * @param  OrderRequest  $requests  The request instance.
     * @param  mixed  $data  The order data to return.
     * @return JsonResponse
     */
    public function index(OrderRequest $requests, $data);

    /**
     * Store a newly created order.
     *
     * @param  OrderRequest  $requests  The request instance.
     * @param  mixed  $data  The created order data or an Exception.
     * @return JsonResponse
     */
    public function store(OrderRequest $requests, $data);

    /**
     * Display a specific order by ID.
     *
     * @param  OrderRequest  $requests  The request instance.
     * @param  string  $id  The order ID.
     * @param  mixed  $data  The order data or an Exception.
     * @return JsonResponse
     */
    public function show(OrderRequest $requests, string $id, $data);

    /**
     * Update a specific order by ID.
     *
     * @param  OrderRequest  $requests  The request instance.
     * @param  string  $id  The order ID.
     * @param  mixed  $data  The updated order data or an Exception.
     * @return JsonResponse
     */
    public function update(OrderRequest $requests, string $id, $data);

    /**
     * Remove a specific order by ID.
     *
     * @param  OrderRequest  $requests  The request instance.
     * @param  string  $id  The order ID.
     * @param  mixed  $data  The result or Exception.
     * @return JsonResponse
     */
    public function destroy(OrderRequest $requests, string $id, $data);

    /**
     * Get order list for a specific supplier.
     *
     * @param  OrderRequest  $requests  The request instance.
     * @param  mixed  $supplier_id  The supplier identifier.
     * @param  mixed  $data  The data or Exception.
     * @return JsonResponse
     */
    public function order_list_supplier(OrderRequest $requests, $supplier_id, $data);

    /**
     * Add item to the shopping cart.
     *
     * @param  OrderRequest  $requests  The request instance.
     * @param  mixed  $data  The result or Exception.
     * @return JsonResponse
     */
    public function add_to_cart(OrderRequest $requests, $data);

    /**
     * get shopping cart id from product.
     *
     * @param  OrderRequest  $requests  The request instance.
     * @param  mixed  $data  The result or Exception.
     * @return JsonResponse
     */
    public function get_cart_id_by_product(OrderRequest $requests, $data);

    /**
     * Update item in the shopping cart.
     *
     * @param  OrderRequest  $requests  The request instance.
     * @param  mixed  $cart_id  The cart item identifier.
     * @param  mixed  $data  The result or Exception.
     * @return JsonResponse
     */
    public function update_cart(OrderRequest $requests, $cart_id, $data);

    /**
     * Remove an item from the shopping cart.
     *
     * @param  OrderRequest  $requests  The request instance.
     * @param  mixed  $cart_id  The cart item identifier.
     * @param  mixed  $data  The result or Exception.
     * @return JsonResponse
     */
    public function delete_cart(OrderRequest $requests, $cart_id, $data);

    /**
     * Bulk remove items from the shopping cart.
     *
     * @param  OrderRequest  $requests  The request instance.
     * @param  string  $tenant_name  The tenant name.
     * @param  mixed  $data  The result or Exception.
     * @return JsonResponse
     */
    public function bulk_delete_cart(OrderRequest $requests, $tenant_name, $data);

    /**
     * Retrieve items from the shopping cart.
     *
     * @param  OrderRequest  $requests  The request instance.
     * @param  mixed  $data  The cart data or Exception.
     * @return JsonResponse
     */
    public function get_cart(OrderRequest $requests, $data);

    /**
     * Convert cart items into an order.
     *
     * @param  OrderRequest  $requests  The request instance.
     * @param  mixed  $data  The result or Exception.
     * @return JsonResponse
     */
    public function cart_to_order(OrderRequest $requests, $data);

    /**
     * Approve Supplier into an order.
     *
     * @param  OrderRequest  $requests  The request instance.
     * @param  mixed  $data  The result or Exception.
     * @return JsonResponse
     */
    public function approve_reject(OrderRequest $requests, $data);

    public function cloneOrder(OrderRequest $requests, $data);

    /**
     *注文を強制ステータス変更、
     *
     * @param  OrderRequest  $requests  The request instance.
     * @param  mixed  $data  The result or Exception.
     * @return JsonResponse
     */
    public function force_order_status_change(OrderRequest $requests, $data);

    /**
     * Add one or more products to the user's download cart.
     *
     * @param  OrderRequest  $requests  The validated request instance.
     * @param  mixed  $data  The repository result or Exception.
     * @return JsonResponse
     */
    public function add_to_download_cart(OrderRequest $requests, $data);

    /**
     * Remove a single item from the user's download cart.
     *
     * @param  OrderRequest  $requests  The validated request instance.
     * @param  mixed  $download_cart_id  The download cart item identifier.
     * @param  mixed  $data  The repository result or Exception.
     * @return JsonResponse
     */
    public function delete_download_cart(OrderRequest $requests, $download_cart_id, $data);

    /**
     * Bulk remove items from the user's download cart by product IDs.
     *
     * @param  OrderRequest  $requests  The validated request instance.
     * @param  mixed  $data  The repository result or Exception.
     * @return JsonResponse
     */
    public function delete_download_cart_by_products(OrderRequest $requests, $data);

    /**
     * Clear the entire download cart for the current user.
     *
     * @param  OrderRequest  $requests  The validated request instance.
     * @param  mixed  $data  The repository result or Exception.
     * @return JsonResponse
     */
    public function clear_download_cart(OrderRequest $requests, $data);

    /**
     * Retrieve all download cart items for the current user.
     *
     * @param  OrderRequest  $requests  The validated request instance.
     * @param  mixed  $data  The cart data or Exception.
     * @return JsonResponse
     */
    public function get_download_cart(OrderRequest $requests, $data);

    /**
     * Confrim the Rejected Order Products by User.
     *
     * @param  OrderRequest  $requests  The request instance.
     * @param  string  $id  The order ID.
     * @param  mixed  $data  The result or Exception.
     * @return JsonResponse
     */
    public function rejected_confirmed(OrderRequest $requests, string $order_id, $data);
}
