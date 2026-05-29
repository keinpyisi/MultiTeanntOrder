<?php

namespace App\Http\Services\Tenant\Back\Json;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Inputs\AnnouncementInput;
use App\Http\Repositories\Tenant\Back\Json\AnnouncementRepository;
use App\Models\Tenant\Back\Announcement;
use App\Support\PerformanceProfiler;
use Exception;

class AnnouncementService extends Controller
{
    protected $repository;

    public function __construct(AnnouncementRepository $repository)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->repository = $repository;
    }

    public function index(AnnouncementInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->index($inputs);
    }

    public function store(AnnouncementInput $inputs, string $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->store($inputs, $tenant_name);
    }

    public function show(AnnouncementInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->show($inputs, $tenant_name, $id);
    }

    public function update(AnnouncementInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        $announcement = Announcement::findOrFail($id);
        $user = current_user();
        if (! has_any_permission([Permission::ADMIN])) {
            $userPmcs = $user ? $user->productMainCategories()->get()->pluck('id')->all() : [];
            $announcementPmcs = $announcement->created_user_product_main_categories_id ?? [];

            if (empty(array_intersect($userPmcs, $announcementPmcs))) {
                throw new Exception(tenant_trans('lang.announcement_rejected'));
            }
        }

        return $this->repository->update($inputs, $tenant_name, $id);
    }

    public function destroy(AnnouncementInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $announcement = Announcement::findOrFail($id);
        $user = current_user();
        if (! has_any_permission([Permission::ADMIN])) {
            $userPmcs = $user ? $user->productMainCategories()->get()->pluck('id')->all() : [];
            $announcementPmcs = $announcement->created_user_product_main_categories_id ?? [];

            if (empty(array_intersect($userPmcs, $announcementPmcs))) {
                throw new Exception(tenant_trans('lang.announcement_rejected'));
            }
        }

        return $this->repository->destroy($inputs, $tenant_name, $id);
    }

    public function myAnnouncements()
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $userId = current_user()->id;

        return $this->repository->myAnnouncements($userId);
    }

    public function markAsRead(string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $userId = current_user()->id;

        return $this->repository->markAsRead($id, $userId);
    }
}
