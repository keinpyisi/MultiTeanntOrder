<?php

namespace App\Http\Interfaces\Tenant\Back\Json;

use App\Http\Requests\Tenant\Back\Json\AnnouncementRequest;
use Illuminate\Http\JsonResponse;

interface AnnouncementInterface
{
    /**
     * Display a listing of announcement records.
     *
     * @param  mixed  $data
     * @return JsonResponse
     */
    public function index(AnnouncementRequest $requests, $data);

    /**
     * Store a newly created announcement record.
     *
     * @param  mixed  $data
     * @return JsonResponse
     */
    public function store(AnnouncementRequest $requests, $data);

    /**
     * Display a specific announcement record by ID.
     *
     * @param  mixed  $data
     * @return JsonResponse
     */
    public function show(AnnouncementRequest $requests, string $id, $data);

    /**
     * Update a specific announcement record by ID.
     *
     * @param  mixed  $data
     * @return JsonResponse
     */
    public function update(AnnouncementRequest $requests, string $id, $data);

    /**
     * Delete a specific announcement record by ID.
     *
     * @param  mixed  $data
     * @return JsonResponse
     */
    public function destroy(AnnouncementRequest $requests, string $id, $data);

    /**
     * Display a listing of announcements targeted at the authenticated user.
     *
     * @param  mixed  $data
     * @return JsonResponse
     */
    public function myAnnouncements(AnnouncementRequest $requests, $data);

    /**
     * Mark a specific announcement as read.
     *
     * @param  mixed  $data
     * @return JsonResponse
     */
    public function markAsRead(AnnouncementRequest $requests, string $id, $data);
}
