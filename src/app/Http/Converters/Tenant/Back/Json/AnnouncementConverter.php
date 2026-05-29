<?php

namespace App\Http\Converters\Tenant\Back\Json;

use App\Http\Interfaces\Tenant\Back\Json\AnnouncementInterface;
use App\Http\Repositories\Tenant\Back\Json\AnnouncementRepository;
use App\Http\Requests\Tenant\Back\Json\AnnouncementRequest;
use App\Http\Traits\TenantNotificationTrait;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\Announcement;
use App\Models\Tenant\Back\TenantNotification;
use App\Support\PerformanceProfiler;
use Exception;
use Symfony\Component\HttpFoundation\Response;

class AnnouncementConverter implements AnnouncementInterface
{
    use TenantNotificationTrait;
    use UtalityTraits;

    private AnnouncementRequest $requests;

    public function __construct(AnnouncementRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->requests = $requests;
    }

    /**
     * {@inheritdoc}
     */
    public function index(AnnouncementRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function store(AnnouncementRequest $requests, $data)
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
    public function show(AnnouncementRequest $requests, string $id, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        try {
            if (current_user() && current_user()->id && $data instanceof Announcement) {
                $uid = current_user()->id;

                // 1) Mark UserAnnouncement as read
                app(AnnouncementRepository::class)->markAsRead((int) $id, $uid);

                // 2) Mark TenantNotification as read
                $notificationIds = TenantNotification::where(function ($q) use ($uid) {
                    $q->where('user_id', $uid)->orWhereNull('user_id');
                })
                    ->where('message', $data->title)
                    ->pluck('id')
                    ->toArray();

                if (! empty($notificationIds)) {
                    $this->tnMarkRead($notificationIds, $uid);
                }
            }
        } catch (Exception $e) {
            if (config('app.debug')) {
                log_message('Failed to mark announcement notifications as read', [$e->getMessage()]);
            }
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function update(AnnouncementRequest $requests, string $id, $data)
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
    public function destroy(AnnouncementRequest $requests, string $id, $data)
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
    public function myAnnouncements(AnnouncementRequest $requests, $data)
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
    public function markAsRead(AnnouncementRequest $requests, string $id, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, ['success' => true]);
    }
}
