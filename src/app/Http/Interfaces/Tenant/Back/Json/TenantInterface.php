<?php

namespace App\Http\Interfaces\Tenant\Back\Json;

use App\Http\Requests\Tenant\Back\Json\TenantRequest;
use Illuminate\Http\JsonResponse;

interface TenantInterface
{
    /**
     * Display a listing of tenant records.
     *
     * @param  TenantRequest  $requests  The request providing validation or context.
     * @param  mixed  $data  The tenant data to return.
     * @return JsonResponse
     */
    public function index(TenantRequest $requests, $data);

    /**
     * Store a newly created tenant.
     *
     * @param  TenantRequest  $requests  The request instance containing data to store.
     * @param  mixed  $data  The created tenant data or Exception.
     * @return JsonResponse
     */
    public function store(TenantRequest $requests, $data);

    /**
     * Display a specific tenant by ID.
     *
     * @param  TenantRequest  $requests  The request instance.
     * @param  string  $id  The tenant ID.
     * @param  mixed  $data  The retrieved tenant data or Exception.
     * @return JsonResponse
     */
    public function show(TenantRequest $requests, string $id, $data);

    /**
     * Update a specific tenant by ID.
     *
     * @param  TenantRequest  $requests  The request instance containing updated data.
     * @param  string  $id  The tenant ID.
     * @param  mixed  $data  The updated tenant data or Exception.
     * @return JsonResponse
     */
    public function update(TenantRequest $requests, string $id, $data);

    /**
     * Delete a specific tenant by ID.
     *
     * @param  TenantRequest  $requests  The request instance.
     * @param  string  $id  The tenant ID.
     * @param  mixed  $data  The result of deletion or Exception.
     * @return JsonResponse
     */
    public function destroy(TenantRequest $requests, string $id, $data);

    /**
     * Display the language settings of a tenant.
     *
     * @param  TenantRequest  $requests  The request instance.
     * @param  string  $id  The tenant ID.
     * @param  mixed  $data  The language settings or Exception.
     * @return JsonResponse
     */
    public function lang_show(TenantRequest $requests, string $id, $data);

    /**
     * Update the language settings of a tenant.
     *
     * @param  TenantRequest  $requests  The request instance containing updated language settings.
     * @param  string  $id  The tenant ID.
     * @param  mixed  $data  The updated language settings or Exception.
     * @return JsonResponse
     */
    public function lang_update(TenantRequest $requests, string $id, $data);

    /**
     * Update the color settings of a tenant.
     *
     * @param  TenantRequest  $requests  The request instance containing updated language settings.
     * @param  string  $id  The tenant ID.
     * @param  mixed  $data  The updated language settings or Exception.
     * @return JsonResponse
     */
    public function color_update(TenantRequest $requests, string $id, $data);

    /**
     * Get maintenance modal HTML and existing JSON config for a given tenant.
     */
    public function get_one_maitainence(TenantRequest $requests, $tenant_name, $data);

    /**
     * Update or save maintenance settings as JSON for the specified tenant.
     */
    public function update_one_maitainence(TenantRequest $requests, $tenant_name, $data);

    /**
     * Get One template as JSON for the specified tenant.
     */
    public function get_one_template(TenantRequest $requests, $tenant_name, $data);

    /**
     * Get All template as JSON for the specified tenant.
     */
    public function get_all_template(TenantRequest $requests, $tenant_name, $data);

    /**
     * Create template as JSON for the specified tenant.
     */
    public function create_template(TenantRequest $requests, $tenant_name, $data);

    /**
     * Update template as JSON for the specified tenant.
     */
    public function update_template(TenantRequest $requests, $tenant_name, $data);

    /**
     * Delete template for the specified tenant.
     */
    public function delete_template(TenantRequest $requests, $tenant_name, $data);

    /**
     * Link Template and Category.
     *
     * @param  TenantRequest  $request
     */
    public function set_template_by_category(TenantRequest $requests, $tenant_name, $data);

    /**
     * Get Template and Category.
     *
     * @param  TenantRequest  $request
     */
    public function get_template_by_category(TenantRequest $requests, $tenant_name, $data);

    /**
     * Get Category Formulas.
     *
     * @param  TenantRequest  $request
     */
    public function get_formulas(TenantRequest $requests, $tenant_name, $data);

    /**
     * Update Category Formulas.
     *
     * @param  TenantRequest  $request
     */
    public function update_formulas(TenantRequest $requests, $tenant_name, $data);

    /**
     * Get Order Status.
     *
     * @param  TenantRequest  $request
     */
    public function get_order_status(TenantRequest $requests, $tenant_name, $data);

    /**
     * Get Store Status.
     *
     * @param  TenantRequest  $request
     */
    public function get_store_status(TenantRequest $requests, $tenant_name, $data);

    /**
     * Get Request Order Status.
     *
     * @param  TenantRequest  $request
     */
    public function get_order_request_status(TenantRequest $requests, $tenant_name, $data);

    /**
     * Update Order Status.
     *
     * @param  TenantRequest  $request
     */
    public function set_order_status(TenantRequest $requests, $tenant_name, $data);

    /**
     * Update Store Status.
     *
     * @param  TenantRequest  $request
     */
    public function set_store_status(TenantRequest $requests, $tenant_name, $data);

    /**
     * Update Expense Status.
     *
     * @param  TenantRequest  $request
     */
    public function set_expense_status(TenantRequest $requests, $tenant_name, $data);

    /**
     * Update Order Status.
     *
     * @param  TenantRequest  $request
     */
    public function set_order_request_status(TenantRequest $requests, $tenant_name, $data);

    /**
     * Get Metric List for Chart.
     */
    public function get_metrics_list(TenantRequest $requests, $tenant_name, $data);

    /**
     * Set Metric for Page.
     */
    public function set_metrics_list(TenantRequest $requests, $tenant_name, $data);

    /**
     * Get Selected Metric for Page.
     */
    public function get_selected_metrics_list(TenantRequest $requests, $tenant_name, $data);

    /**
     * Save or update an .htpasswd entry with the hashed password.
     *
     * @param  string  $domain
     * @param  string  $plainPassword
     * @return string The raw password (useful for showing to admin)
     */
    public function saveOrUpdateHtpasswdEntry(TenantRequest $requests, $data);

    /**
     * Display a listing of login records.
     *
     * @param  TenantRequest  $requests  The request providing validation or context.
     * @param  mixed  $data  The tenant data to return.
     * @return JsonResponse
     */
    public function getLoginHistory(TenantRequest $requests, $data);

    /**
     * Display a listing of tenant cron logs.
     *
     * @param  TenantRequest  $requests  The request providing validation or context.
     * @param  mixed  $data  The tenant data to return.
     * @return JsonResponse
     */
    public function batch_logs(TenantRequest $requests, $data);

    /**
     * Display a listing of tenant queue logs.
     *
     * @param  TenantRequest  $requests  The request providing validation or context.
     * @param  mixed  $data  The tenant data to return.
     * @return JsonResponse
     */
    public function batch_queue_logs(TenantRequest $requests, $data);

    /**
     *Get Zoom API Keys
     *
     * @param  string  $domain
     * @param  string  $plainPassword
     * @return string The raw password (useful for showing to admin)
     */
    public function getZoom(TenantRequest $requests, $data);

    /**
     * Add Zoom API Keys
     *
     * @param  string  $domain
     * @param  string  $plainPassword
     * @return string The raw password (useful for showing to admin)
     */
    public function addZoom(TenantRequest $requests, $data);

    /**
     *Get TEAMS API Keys
     *
     * @param  string  $domain
     * @param  string  $plainPassword
     * @return string The raw password (useful for showing to admin)
     */
    public function getTeams(TenantRequest $requests, $data);

    /**
     * Add TEAMS API Keys
     *
     * @param  string  $domain
     * @param  string  $plainPassword
     * @return string The raw password (useful for showing to admin)
     */
    public function addTeams(TenantRequest $requests, $data);

    /**
     *Get Notification Toggle
     *
     * @param  string  $domain
     * @param  string  $plainPassword
     * @return string The raw password (useful for showing to admin)
     */
    public function getNotifications(TenantRequest $requests, $data);

    /**
     *Get Emails Toggle
     *
     * @param  string  $domain
     * @param  string  $plainPassword
     * @return string The raw password (useful for showing to admin)
     */
    public function getEmails(TenantRequest $requests, $data);

    /**
     * Retrieve a paginated list of notification patterns.
     */
    public function noti_pattern_index(TenantRequest $input, $data);

    /**
     * Store a new notification pattern record.
     */
    public function noti_pattern_store(TenantRequest $input, $data);

    /**
     * Retrieve a specific notification pattern by ID for editing.
     *
     * @param  int  $id  Notification pattern ID
     */
    public function noti_pattern_edit(TenantRequest $input, $data);

    /**
     * Update a specific notification pattern record by ID.
     */
    public function noti_pattern_update(TenantRequest $input, $data);

    /**
     * Delete a single notification pattern by ID.
     */
    public function noti_pattern_delete(TenantRequest $input, $data);

    /**
     * Toggle Order Supplier Delivery Settings
     */
    public function toggleOrderSettings(TenantRequest $input, $data);
}
