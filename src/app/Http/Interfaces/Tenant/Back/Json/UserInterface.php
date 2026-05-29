<?php

namespace App\Http\Interfaces\Tenant\Back\Json;

use App\Http\Requests\Tenant\Back\Json\UserRequest;
use Illuminate\Http\JsonResponse;

interface UserInterface
{
    /**
     * Display a listing of user records.
     *
     * @param  UserRequest  $requests  The request instance.
     * @param  mixed  $data  The user data to return.
     * @return JsonResponse
     */
    public function index(UserRequest $requests, $data);

    /**
     * Store a newly created user.
     *
     * @param  UserRequest  $requests  The request instance with user input.
     * @param  mixed  $data  The result of the store operation or an Exception.
     * @return JsonResponse
     */
    public function store(UserRequest $requests, $data);

    /**
     * Display a specific user by ID.
     *
     * @param  UserRequest  $requests  The request instance.
     * @param  string  $id  The user ID.
     * @param  mixed  $data  The retrieved user data or Exception.
     * @return JsonResponse
     */
    public function show(UserRequest $requests, string $id, $data);

    /**
     * Update a specific user by ID.
     *
     * @param  UserRequest  $requests  The request instance with update data.
     * @param  string  $id  The user ID.
     * @param  mixed  $data  The result of the update or Exception.
     * @return JsonResponse
     */
    public function update(UserRequest $requests, string $id, $data);

    /**
     * Delete a specific user by ID.
     *
     * @param  UserRequest  $requests  The request instance.
     * @param  string  $id  The user ID.
     * @param  mixed  $data  The result of the deletion or Exception.
     * @return JsonResponse
     */
    public function destroy(UserRequest $requests, string $id, $data);

    /**
     * Import users in bulk.
     *
     * @param  UserRequest  $requests  The request instance with import data.
     * @param  mixed  $data  The result of the import or Exception.
     * @return JsonResponse
     */
    public function import_user(UserRequest $requests, $data);

    /**
     * Reset User Password.
     *
     * @param  UserRequest  $requests  The request instance with import data.
     * @param  mixed  $data  The result of the import or Exception.
     * @return JsonResponse
     */
    public function reset_passsword(UserRequest $requests, string $id, $data);
}
