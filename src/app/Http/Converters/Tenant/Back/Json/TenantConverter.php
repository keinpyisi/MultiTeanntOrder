<?php

namespace App\Http\Converters\Tenant\Back\Json;

use App\Http\Interfaces\Tenant\Back\Json\TenantInterface;
use App\Http\Requests\Tenant\Back\Json\TenantRequest;
use App\Http\Traits\SecureToken;
use App\Http\Traits\UtalityTraits;
use App\Support\CategoryCache;
use App\Support\PerformanceProfiler;
use Exception;
use Symfony\Component\HttpFoundation\Response;

class TenantConverter implements TenantInterface
{
    use SecureToken;
    use UtalityTraits;

    private TenantRequest $requests;

    /**
     * Constructor for the TenantConverter.
     *
     * @param  TenantRequest  $requests  The request instance for tenant operations.
     */
    public function __construct(TenantRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->requests = $requests;
        //
    }

    /**
     * {@inheritdoc}
     */
    public function index(TenantRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->send_api(Response::HTTP_OK, $data);
        //
    }

    /**
     * {@inheritdoc}
     */
    public function store(TenantRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_CREATED, $data);
        //
    }

    /**
     * {@inheritdoc}
     */
    public function show(TenantRequest $requests, string $id, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
        //
    }

    /**
     * {@inheritdoc}
     */
    public function update(TenantRequest $requests, string $id, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_CREATED, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function destroy(TenantRequest $requests, string $id, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_CREATED, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function lang_show(TenantRequest $requests, string $id, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function lang_update(TenantRequest $requests, string $id, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function color_update(TenantRequest $requests, string $id, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function get_one_maitainence(TenantRequest $requests, $tenant_name, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function update_one_maitainence(TenantRequest $requests, $tenant_name, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function get_one_template(TenantRequest $requests, $tenant_name, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function get_all_template(TenantRequest $requests, $tenant_name, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function create_template(TenantRequest $requests, $tenant_name, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function update_template(TenantRequest $requests, $tenant_name, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function delete_template(TenantRequest $requests, $tenant_name, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function set_template_by_category(TenantRequest $requests, $tenant_name, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }
        CategoryCache::bump();

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function get_template_by_category(TenantRequest $requests, $tenant_name, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function get_formulas(TenantRequest $requests, $tenant_name, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function update_formulas(TenantRequest $requests, $tenant_name, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function get_order_status(TenantRequest $requests, $tenant_name, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function get_store_status(TenantRequest $requests, $tenant_name, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function get_order_request_status(TenantRequest $requests, $tenant_name, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function set_order_status(TenantRequest $requests, $tenant_name, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function set_store_status(TenantRequest $requests, $tenant_name, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function set_expense_status(TenantRequest $requests, $tenant_name, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function set_order_request_status(TenantRequest $requests, $tenant_name, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function get_metrics_list(TenantRequest $requests, $tenant_name, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function set_metrics_list(TenantRequest $requests, $tenant_name, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function get_selected_metrics_list(TenantRequest $requests, $tenant_name, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function saveOrUpdateHtpasswdEntry(TenantRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function getLoginHistory(TenantRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function batch_logs(TenantRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function batch_queue_logs(TenantRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function getZoom(TenantRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        if (empty($data)) {
            return $this->send_api(Response::HTTP_OK, [
                'active' => false,
                'webhook_url' => null,
                'secret' => null,
                'message' => 'No Zoom configuration found.',
            ]);
        }

        // If $data has content
        $data['active'] = $data['zoom_active'] ?? false;
        $data['webhook_url'] = $data['zoom_webhook_url'] ?? null;
        // You can decrypt if needed
        // $data['secret'] = $this->decryptPayload($data['zoom_secret'] ?? '');
        $data['secret'] = $data['zoom_secret'] ?? null;

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function addZoom(TenantRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function getTeams(TenantRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        if (empty($data)) {
            return $this->send_api(Response::HTTP_OK, [
                'teams_enabled' => false,
                'webhook_url' => null,
                'secret' => null,
                'message' => 'No TEAMS configuration found.',
            ]);
        }

        // If $data has content
        $data['teams_enabled'] = $data['teams_active'] ?? false;
        $data['webhook_url'] = $data['teams_webhook_url'] ?? null;
        // You can decrypt if needed
        // $data['secret'] = $this->decryptPayload($data['zoom_secret'] ?? '');
        $data['secret'] = $data['teams_secret'] ?? null;

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function addTeams(TenantRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function getNotifications(TenantRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        if (empty($data)) {
            return $this->send_api(Response::HTTP_OK, [
                'enabled' => false,
                'message' => 'No Notification configuration found.',
            ]);
        }

        // If $data has content
        $data['enabled'] = $data['notifications_active'] ?? true;

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function getEmails(TenantRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        if (empty($data)) {
            return $this->send_api(Response::HTTP_OK, [
                'enabled' => false,
                'message' => 'No Notification configuration found.',
            ]);
        }

        // If $data has content
        $data['enabled'] = $data['email_active'] ?? true;

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function noti_pattern_index(TenantRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->send_api(Response::HTTP_OK, $data);
        //
    }

    /**
     * {@inheritdoc}
     */
    public function noti_pattern_store(TenantRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_CREATED, $data);
        //
    }

    /**
     * {@inheritdoc}
     */
    public function noti_pattern_edit(TenantRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_NOT_FOUND, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
        //
    }

    /**
     * {@inheritdoc}
     */
    public function noti_pattern_update(TenantRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
        //
    }

    /**
     * {@inheritdoc}
     */
    public function noti_pattern_delete(TenantRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, ['message' => 'Deleted successfully']);
        //
    }

    /**
     * {@inheritdoc}
     */
    public function toggleOrderSettings(TenantRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
        //
    }
}
