<?php

namespace App\Http\Controllers\Tenant\Back\Json;

use App\Enums\DISK;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Inputs\StoreInput;
use App\Http\Interfaces\Tenant\Back\Json\StoreInterface;
use App\Http\Requests\Tenant\Back\Json\StoreGroupRequest;
use App\Http\Requests\Tenant\Back\Json\StoreRequests;
use App\Http\Services\Tenant\Back\Json\StoreService;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\Store;
use App\Models\Tenant\Back\StoreGroup;
use App\Models\Tenant\Back\StoreTenantDefine;
use App\Support\PerformanceProfiler;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StoreJson extends Controller
{
    use UtalityTraits;

    private StoreService $storeService;

    private StoreInterface $storeInterface;

    /**
     * StoreJson constructor.
     */
    public function __construct(StoreService $storeService, StoreInterface $storeInterface)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->storeService = $storeService;
        $this->storeInterface = $storeInterface;
    }

    /**
     * Display a listing of stores.
     *
     * @return JsonResponse
     */
    public function index(StoreRequests $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = StoreInput::fromRequest($requests);
        $data = $this->storeService->index($input);

        //
        return $this->storeInterface->index($requests, $data);
    }

    /**
     * Store a new store record.
     *
     * @return JsonResponse
     */
    public function store(StoreRequests $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_STORE_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = StoreInput::fromRequest($requests);
        $data = $this->storeService->store($input);

        //
        return $this->storeInterface->store($requests, $data);
    }

    /**
     * Display the specified store.
     *
     * @return JsonResponse
     */
    public function show(StoreRequests $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = StoreInput::fromRequest($requests);
        $data = $this->storeService->show($input, $tenant_name, $id);

        //
        return $this->storeInterface->show($requests, $id, $data);
    }

    /**
     * Update the specified store.
     *
     * @return JsonResponse
     */
    public function update(StoreRequests $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_STORE_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = StoreInput::fromRequest($requests);
        $data = $this->storeService->update($input, $tenant_name, $id);

        //
        return $this->storeInterface->update($requests, $id, $data);
    }

    /**
     * Remove the specified store.
     *
     * @return JsonResponse
     */
    public function destroy(StoreRequests $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_STORE_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = StoreInput::fromRequest($requests);
        $data = $this->storeService->destroy($input, $tenant_name, $id);

        //
        return $this->storeInterface->destroy($requests, $id, $data);
    }

    /**
     * Display tenant-defined data for a specific store.
     *
     * @param  string  $id  Store ID
     * @return JsonResponse
     */
    public function tenent_defined_index(StoreRequests $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        //
        $r = [
            'store_id' => $id,
        ];

        $validator = Validator::make($r, [
            'store_id' => ['required', 'exists:store,store_id'],
        ]);

        if ($validator->fails()) {
            $errors = $validator->errors();
            // エラーメッセージを整形
            $formattedErrors = [];
            foreach ($errors->messages() as $field => $messages) {
                $formattedErrors[$field] = [
                    'field' => $field,
                    'message' => $messages[0], // 最初のエラーメッセージのみ
                ];
            }

            return $this->error_send(
                Response::HTTP_UNPROCESSABLE_ENTITY,
                new Exception('バリデーションエラーが発生しました。'),
                $formattedErrors,
                $errors->count(),
            );
        }
        $input = StoreInput::fromRequest($requests);
        $data = $this->storeService->tenent_defined_index($input, $tenant_name, $id);

        //
        return $this->storeInterface->tenent_defined_index($requests, $tenant_name, $id, $data);
    }

    /**
     * Store tenant-defined configuration for a store.
     *
     * @param  string  $id  Store ID
     * @return JsonResponse
     */
    public function tenent_defined_store(StoreRequests $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_STORE_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $r = [
            'store_id' => $id,
        ];

        $validator = Validator::make($r, [
            'store_id' => ['required', 'exists:store,store_id'],
        ]);

        if ($validator->fails()) {
            $errors = $validator->errors();
            // エラーメッセージを整形
            $formattedErrors = [];
            foreach ($errors->messages() as $field => $messages) {
                $formattedErrors[$field] = [
                    'field' => $field,
                    'message' => $messages[0], // 最初のエラーメッセージのみ
                ];
            }

            return $this->error_send(
                Response::HTTP_UNPROCESSABLE_ENTITY,
                new Exception('バリデーションエラーが発生しました。'),
                $formattedErrors,
                $errors->count(),
            );
        }
        $input = StoreInput::fromRequest($requests);
        $data = $this->storeService->tenent_defined_store($input, $tenant_name, $id);

        return $this->storeInterface->tenent_defined_store($requests, $tenant_name, $id, $data);
    }

    /**
     * Delete tenant-defined configuration by its ID.
     *
     * @param  string  $id  Store client define ID
     * @return JsonResponse
     */
    public function tenent_defined_destroy(StoreRequests $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_STORE_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $r = [
            'store_client_define_id' => $id,
        ];

        $validator = Validator::make($r, [
            'store_client_define_id' => ['required', 'exists:store_tenant_define,store_client_define_id'],
        ]);

        if ($validator->fails()) {
            $errors = $validator->errors();
            // エラーメッセージを整形
            $formattedErrors = [];
            foreach ($errors->messages() as $field => $messages) {
                $formattedErrors[$field] = [
                    'field' => $field,
                    'message' => $messages[0], // 最初のエラーメッセージのみ
                ];
            }

            return $this->error_send(
                Response::HTTP_UNPROCESSABLE_ENTITY,
                new Exception('バリデーションエラーが発生しました。'),
                $formattedErrors,
                $errors->count(),
            );
        }
        $input = StoreInput::fromRequest($requests);
        $data = $this->storeService->tenent_defined_destroy($input, $tenant_name, $id);

        return $this->storeInterface->tenent_defined_destroy($requests, $tenant_name, $id, $data);
    }

    /**
     * Assign a user to a store.
     *
     * @param  string  $id  Store ID
     * @return JsonResponse
     */
    public function user_store(StoreRequests $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_STORE_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $r = [
            'store_id' => $id,
        ];

        $validator = Validator::make($r, [
            'store_id' => ['required', 'exists:store,store_id'],
        ]);

        if ($validator->fails()) {
            $errors = $validator->errors();
            // エラーメッセージを整形
            $formattedErrors = [];
            foreach ($errors->messages() as $field => $messages) {
                $formattedErrors[$field] = [
                    'field' => $field,
                    'message' => $messages[0], // 最初のエラーメッセージのみ
                ];
            }

            return $this->error_send(
                Response::HTTP_UNPROCESSABLE_ENTITY,
                new Exception('バリデーションエラーが発生しました。'),
                $formattedErrors,
                $errors->count(),
            );
        }
        $input = StoreInput::fromRequest($requests);
        $data = $this->storeService->user_store($input, $tenant_name, $id);

        return $this->storeInterface->user_store($requests, $tenant_name, $id, $data);
    }

    /**
     * Remove the association of a user from a store.
     *
     * @param  string  $id  User-store ID
     * @return JsonResponse
     */
    public function user_destroy(StoreRequests $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_STORE_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $r = [
            'user_store_id' => $id,
        ];

        $validator = Validator::make($r, [
            'user_store_id' => ['required', 'exists:store_has_user,user_store_id'],
        ]);

        if ($validator->fails()) {
            $errors = $validator->errors();
            // エラーメッセージを整形
            $formattedErrors = [];
            foreach ($errors->messages() as $field => $messages) {
                $formattedErrors[$field] = [
                    'field' => $field,
                    'message' => $messages[0], // 最初のエラーメッセージのみ
                ];
            }

            return $this->error_send(
                Response::HTTP_UNPROCESSABLE_ENTITY,
                new Exception('バリデーションエラーが発生しました。'),
                $formattedErrors,
                $errors->count(),
            );
        }
        $input = StoreInput::fromRequest($requests);
        $data = $this->storeService->user_destroy($input, $tenant_name, $id);

        return $this->storeInterface->user_destroy($requests, $tenant_name, $id, $data);
    }

    /**
     * Approve a user for store-related actions.
     *
     * @param  string  $id  Store ID
     * @return JsonResponse
     */
    public function approve_user_store(StoreRequests $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_STORE_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $r = [
            'store_id' => $id,
        ];

        $validator = Validator::make($r, [
            'store_id' => ['required', 'exists:store,store_id'],
        ]);

        if ($validator->fails()) {
            $errors = $validator->errors();
            // エラーメッセージを整形
            $formattedErrors = [];
            foreach ($errors->messages() as $field => $messages) {
                $formattedErrors[$field] = [
                    'field' => $field,
                    'message' => $messages[0], // 最初のエラーメッセージのみ
                ];
            }

            return $this->error_send(
                Response::HTTP_UNPROCESSABLE_ENTITY,
                new Exception('バリデーションエラーが発生しました。'),
                $formattedErrors,
                $errors->count(),
            );
        }
        $input = StoreInput::fromRequest($requests);
        $data = $this->storeService->approve_user_store($input, $tenant_name, $id);

        return $this->storeInterface->approve_user_store($requests, $tenant_name, $id, $data);
    }

    /**
     * Revoke a user's store approval.
     *
     * @param  string  $id  Approval user ID
     * @return JsonResponse
     */
    public function approve_user_destroy(StoreRequests $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_STORE_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $r = [
            'approval_user_id' => $id,
        ];

        $validator = Validator::make($r, [
            'approval_user_id' => ['required', 'exists:user_has_store_approval,approval_user_id'],
        ]);

        if ($validator->fails()) {
            $errors = $validator->errors();
            // エラーメッセージを整形
            $formattedErrors = [];
            foreach ($errors->messages() as $field => $messages) {
                $formattedErrors[$field] = [
                    'field' => $field,
                    'message' => $messages[0], // 最初のエラーメッセージのみ
                ];
            }

            return $this->error_send(
                Response::HTTP_UNPROCESSABLE_ENTITY,
                new Exception('バリデーションエラーが発生しました。'),
                $formattedErrors,
                $errors->count(),
            );
        }
        $input = StoreInput::fromRequest($requests);
        $data = $this->storeService->approve_user_destroy($input, $tenant_name, $id);

        return $this->storeInterface->approve_user_destroy($requests, $tenant_name, $id, $data);
    }

    /**
     * Link a posting area to a store.
     *
     * @param  string  $id  Store ID
     * @return JsonResponse
     */
    public function posting_store(StoreRequests $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_STORE_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $r = [
            'store_id' => $id,
        ];

        $validator = Validator::make($r, [
            'store_id' => ['required', 'exists:store,store_id'],
        ]);

        if ($validator->fails()) {
            $errors = $validator->errors();
            // エラーメッセージを整形
            $formattedErrors = [];
            foreach ($errors->messages() as $field => $messages) {
                $formattedErrors[$field] = [
                    'field' => $field,
                    'message' => $messages[0], // 最初のエラーメッセージのみ
                ];
            }

            return $this->error_send(
                Response::HTTP_UNPROCESSABLE_ENTITY,
                new Exception('バリデーションエラーが発生しました。'),
                $formattedErrors,
                $errors->count(),
            );
        }
        $input = StoreInput::fromRequest($requests);
        $data = $this->storeService->posting_store($input, $tenant_name, $id);

        return $this->storeInterface->posting_store($requests, $tenant_name, $id, $data);
    }

    /**
     * Unlink a posting area from a store.
     *
     * @param  string  $id  Posting area ID
     * @return JsonResponse
     */
    public function posting_destroy(StoreRequests $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_STORE_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $r = [
            'store_posting_area_id' => $id,
        ];

        $validator = Validator::make($r, [
            'store_posting_area_id' => ['required', 'exists:store_has_posting_area,store_posting_area_id'],
        ]);

        if ($validator->fails()) {
            $errors = $validator->errors();
            // エラーメッセージを整形
            $formattedErrors = [];
            foreach ($errors->messages() as $field => $messages) {
                $formattedErrors[$field] = [
                    'field' => $field,
                    'message' => $messages[0], // 最初のエラーメッセージのみ
                ];
            }

            return $this->error_send(
                Response::HTTP_UNPROCESSABLE_ENTITY,
                new Exception('バリデーションエラーが発生しました。'),
                $formattedErrors,
                $errors->count(),
            );
        }
        $input = StoreInput::fromRequest($requests);
        $data = $this->storeService->posting_destroy($input, $tenant_name, $id);

        return $this->storeInterface->posting_destroy($requests, $tenant_name, $id, $data);
    }

    /**
     * Display a list of store groups.
     *
     * @return JsonResponse
     */
    public function group_index(StoreGroupRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = StoreInput::fromRequest($requests);
        $data = $this->storeService->group_index($input);

        //
        return $this->storeInterface->group_index($requests, $data);
    }

    /**
     * Display the specified store group.
     *
     * @return JsonResponse
     */
    public function group_show(StoreGroupRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $inputs = StoreInput::fromRequest($requests);
        $data = $this->storeService->group_show($inputs, $tenant_name, $id);

        //
        return $this->storeInterface->group_show($requests, $id, $data);
    }

    /**
     * Store a new store group.
     *
     * @return JsonResponse
     */
    public function group_store(StoreGroupRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_STORE_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = StoreInput::fromRequest($requests);
        $data = $this->storeService->group_store($input);

        //
        return $this->storeInterface->group_store($requests, $data);
    }

    /**
     * Update an existing store group.
     *
     * @param  string  $id  Group ID
     * @return JsonResponse
     */
    public function group_update(StoreGroupRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_STORE_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = StoreInput::fromRequest($requests);
        $data = $this->storeService->group_update($input, $tenant_name, $id);

        //
        return $this->storeInterface->group_update($requests, $id, $data);
    }

    /**
     * Delete an existing store group.
     *
     * @param  string  $id  Group ID
     * @return JsonResponse
     */
    public function group_destroy(StoreGroupRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_STORE_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = StoreInput::fromRequest($requests);
        $data = $this->storeService->group_destroy($input, $tenant_name, $id);

        //
        return $this->storeInterface->group_destroy($requests, $id, $data);
    }

    /**
     * Import store groups from a CSV file.
     *
     * @return JsonResponse
     */
    public function import_group(StoreGroupRequest $requests, string $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_STORE_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $path = [];
        // Single file upload
        if (! is_array($requests->file('import'))) {
            $file = $requests->file('import');
            $uploaded_json = $this->upload($file, 'imports/store/group', disk: DISK::BACKEND->value, bypassSqlite: true);
            if (
                is_array($uploaded_json) &&
                isset($uploaded_json['path']) &&
                is_string($uploaded_json['path']) &&
                ! empty($uploaded_json['path'])
            ) {
                $path[] = $uploaded_json['path'];
            }
        }
        $catData = [];
        foreach ($path as $csv_file) {
            $csv = $this->parseCsv($csv_file, StoreGroup::class);
            $rules = $this->getCsvRules(StoreGroup::class);
            $errors = [];
            $rowNumber = 2; // Assuming header is row 1
            if ($csv) {
                $rules = $this->getCsvRules(StoreGroup::class);
                foreach ($csv as $record) {
                    $validator = validator($record, $rules);

                    if ($validator->fails()) {
                        $errors[$rowNumber] = $validator->errors()->toArray();
                    } else {
                        $input = StoreInput::fromArray(
                            array_merge($record, [
                                'group_name' => $record['group_name'] ?? '',
                                'type' => $record['type'] ?? '',
                                'note' => $record['note'] ?? '',
                            ]),
                        );
                        if (! $input instanceof StoreInput) {
                            throw new \RuntimeException('Invalid input type');
                        }
                        $catData[] = $input;
                    }
                    $rowNumber++;
                }
            } else {
                return $this->error_send(422, new Exception('CSVファイルの解析に失敗しました。'));
            }
            if (! empty($errors)) {
                return $this->error_send(422, $errors);
            }
        }
        $imported = $this->storeService->bulk_import($catData);

        return $this->storeInterface->import_group($requests, $imported);
    }

    /**
     * Import store data from a CSV file.
     *
     * @return JsonResponse
     */
    public function import_store(StoreGroupRequest $requests, string $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_STORE_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $path = [];
        // Single file upload
        if (! is_array($requests->file('import'))) {
            $file = $requests->file('import');
            $uploaded_json = $this->upload($file, 'imports/store', disk: DISK::BACKEND->value, bypassSqlite: true);
            if (
                is_array($uploaded_json) &&
                isset($uploaded_json['path']) &&
                is_string($uploaded_json['path']) &&
                ! empty($uploaded_json['path'])
            ) {
                $path[] = $uploaded_json['path'];
            }
        }
        $catData = [];
        foreach ($path as $csv_file) {
            $csv = $this->parseCsv($csv_file, Store::class);
            $rules = $this->getCsvRules(Store::class);
            $errors = [];
            $rowNumber = 2; // Assuming header is row 1
            if ($csv) {
                $rules = $this->getCsvRules(Store::class);
                foreach ($csv as $record) {
                    $validator = validator($record, $rules);

                    if ($validator->fails()) {
                        $errors[$rowNumber] = $validator->errors()->toArray();
                    } else {
                        // Step 1: Merge record with item_* keys
                        $mergedRecord = array_merge(
                            $record,
                            array_reduce(
                                range(1, StoreTenantDefine::total_items),
                                function ($carry, $i) use ($record) {
                                    $key = "item_{$i}";
                                    if (isset($record[$key])) {
                                        $carry[$key] = $record[$key];
                                    }

                                    return $carry;
                                },
                                [],
                            ),
                        );

                        // Step 2: Create StoreInput from merged array
                        $input = StoreInput::fromArray($mergedRecord);

                        if (! $input instanceof StoreInput) {
                            throw new \RuntimeException('Invalid input type');
                        }
                        // 最後に両方の配列をマージ
                        $catData[] = $input;
                    }
                    $rowNumber++;
                }
            } else {
                return $this->error_send(422, new Exception('CSVファイルの解析に失敗しました。'));
            }
            if (! empty($errors)) {
                return $this->error_send(422, $errors);
            }
        }

        $imported = $this->storeService->bulk_import_store($catData);

        return $this->storeInterface->import_group($requests, $imported);
    }

    /**
     * Import store_main_category_prices (budget) from the "各店予算" Excel file.
     *
     * Expected columns are like:
     * 店舗コード / カテゴリ{n}月 / ラベル{n}月 / 予算{n}月
     */
    public function import_store_main_category_budget_excel(StoreGroupRequest $requests, string $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_STORE_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $path = [];
        if (! is_array($requests->file('import'))) {
            $file = $requests->file('import');
            $uploaded_json = $this->upload($file, 'imports/store_main_category_budget', disk: DISK::BACKEND->value, bypassSqlite: true);
            if (
                is_array($uploaded_json) &&
                isset($uploaded_json['path']) &&
                is_string($uploaded_json['path']) &&
                ! empty($uploaded_json['path'])
            ) {
                $path[] = $uploaded_json['path'];
            }
        }

        if (empty($path)) {
            return $this->error_send(422, new Exception('アップロードされたファイルがありません。'));
        }

        // Single file import
        $imported = $this->storeService->importStoreMainCategoryBudgetExcel($path[0]);

        return $this->storeInterface->import_group($requests, $imported);
    }

    /**
     * Export filtered user data as a CSV file.
     *
     * This method fetches all matching users,
     * and streams a CSV response including related data such as roles, permissions, stores, and supplier.
     *
     * CSV format:
     * - Columns: ID, Login ID, Name, Email, Roles, Permissions, Stores, Supplier, Note, Created At, Updated At
     * - Rows: All filtered users (no pagination)
     *
     * This endpoint is designed to be used by frontend apps (e.g., Alpine.js) via Axios/fetch
     * with responseType: 'blob' for automatic download.
     *
     * @return StreamedResponse|JsonResponse
     *
     * @throws \Throwable If the export fails
     */
    public function exportCsv(StoreGroupRequest $requests)
    {
        set_time_limit(180);
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::VIEW_STORE_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = StoreInput::fromRequest($requests);

        return $this->storeService->exportCsv($input);
    }

    public function exportCsvStore(StoreGroupRequest $requests)
    {
        set_time_limit(180);
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::VIEW_STORE_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = StoreInput::fromRequest($requests);

        return $this->storeService->exportCsvStore($input);
    }
}
