<?php

namespace App\Http\Controllers\Tenant\Back\Json;

use App\Enums\DISK;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Inputs\AnnouncementInput;
use App\Http\Interfaces\Tenant\Back\Json\AnnouncementInterface;
use App\Http\Requests\Tenant\Back\Json\AnnouncementRequest;
use App\Http\Services\Tenant\Back\Json\AnnouncementService;
use App\Http\Traits\UtalityTraits;
use App\Support\PerformanceProfiler;
use Exception;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class AnnouncementJson extends Controller
{
    use UtalityTraits;

    private AnnouncementService $announcementService;

    private AnnouncementInterface $announcementInterface;

    public function __construct(AnnouncementService $announcementService, AnnouncementInterface $announcementInterface)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->announcementService = $announcementService;
        $this->announcementInterface = $announcementInterface;
    }

    public function index(AnnouncementRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::VIEW_ANNOUNCEMENT_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $input = AnnouncementInput::fromRequest($requests);
        $data = $this->announcementService->index($input);

        return $this->announcementInterface->index($requests, $data);
    }

    public function store(AnnouncementRequest $requests, string $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_ANNOUNCEMENT_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $input = AnnouncementInput::fromRequest($requests);
        $data = $this->announcementService->store($input, $tenant_name);

        return $this->announcementInterface->store($requests, $data);
    }

    public function show(AnnouncementRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::VIEW_ANNOUNCEMENT_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $input = AnnouncementInput::fromRequest($requests);
        $data = $this->announcementService->show($input, $tenant_name, $id);

        return $this->announcementInterface->show($requests, $id, $data);
    }

    public function update(AnnouncementRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_ANNOUNCEMENT_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $input = AnnouncementInput::fromRequest($requests);
        $data = $this->announcementService->update($input, $tenant_name, $id);

        return $this->announcementInterface->update($requests, $id, $data);
    }

    public function destroy(AnnouncementRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_ANNOUNCEMENT_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $input = AnnouncementInput::fromRequest($requests);
        $data = $this->announcementService->destroy($input, $tenant_name, $id);

        return $this->announcementInterface->destroy($requests, $id, $data);
    }

    public function myAnnouncements(AnnouncementRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        // For end-users fetching their own announcements, we just require authentication (handled by middleware)
        $data = $this->announcementService->myAnnouncements();

        return $this->announcementInterface->myAnnouncements($requests, $data);
    }

    public function markAsRead(AnnouncementRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $data = $this->announcementService->markAsRead($id);

        return $this->announcementInterface->markAsRead($requests, $id, $data);
    }

    public function downloadAttachment(AnnouncementRequest $requests, string $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        $encodedPath = $requests->query('path');
        if (! $encodedPath) {
            return $this->error_send(Response::HTTP_BAD_REQUEST, new Exception('パスが指定されていません。'));
        }

        $path = base64_decode($encodedPath);

        if (! Storage::disk(DISK::BACKEND->value)->exists($path)) {
            return $this->error_send(Response::HTTP_NOT_FOUND, new Exception('ファイルが見つかりません。'));
        }

        $fullPath = Storage::disk(DISK::BACKEND->value)->path($path);
        $fileName = basename($path);

        return response()->download($fullPath, $fileName);
    }
}
