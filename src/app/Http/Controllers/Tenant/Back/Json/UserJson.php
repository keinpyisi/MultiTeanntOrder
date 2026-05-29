<?php

namespace App\Http\Controllers\Tenant\Back\Json;

use App\Enums\DISK;
use App\Enums\Permission;
use App\Enums\TenantContextKey;
use App\Http\Controllers\Controller;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\UserInput;
use App\Http\Interfaces\Tenant\Back\Json\UserInterface;
use App\Http\Requests\Tenant\Back\Json\UserRequest;
use App\Http\Services\Tenant\Back\Json\UserCsvImportService;
use App\Http\Services\Tenant\Back\Json\UserService;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\User;
use App\Support\PerformanceProfiler;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Class UserJson
 * Controller for handling tenant user management via JSON-based APIs.
 */
class UserJson extends Controller
{
    use UtalityTraits;

    private UserService $userService;

    private UserInterface $userInterface;

    /**
     * Constructor for dependency injection.
     */
    public function __construct(UserService $userService, UserInterface $userInterface)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->userService = $userService;
        $this->userInterface = $userInterface;
    }

    /**
     * Display a listing of users.
     *
     * @return JsonResponse
     */
    public function index(UserRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(HttpResponse::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = UserInput::fromRequest($requests);
        //
        $data = $this->userService->index($input);

        return $this->userInterface->index($requests, $data);
    }

    /**
     * Store a newly created user in storage.
     *
     * @return JsonResponse
     */
    public function store(UserRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_USER_MASTER])) {
            return $this->error_send(HttpResponse::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        //
        $input = UserInput::fromRequest($requests);
        $data = $this->userService->store($input);

        return $this->userInterface->store($requests, $data);
    }

    /**
     * Display the specified user.
     *
     * @return JsonResponse
     */
    public function show(UserRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(HttpResponse::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        //
        $input = UserInput::fromRequest($requests);
        $data = $this->userService->show($input, $tenant_name, $id);

        return $this->userInterface->show($requests, $id, $data);
    }

    /**
     * Update the specified user in storage.
     *
     * @return JsonResponse
     */
    public function update(UserRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_USER_MASTER])) {
            return $this->error_send(HttpResponse::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        //
        $input = UserInput::fromRequest($requests);
        $data = $this->userService->update($input, $tenant_name, $id);

        return $this->userInterface->update($requests, $id, $data);
    }

    /**
     * Remove the specified user from storage.
     *
     * @return JsonResponse
     */
    public function destroy(UserRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_USER_MASTER])) {
            return $this->error_send(HttpResponse::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        //
        $input = UserInput::fromRequest($requests);
        $data = $this->userService->destroy($input, $tenant_name, $id);

        return $this->userInterface->destroy($requests, $id, $data);
    }

    /**
     * Import multiple users from a CSV file (same format as export / app:import-user-data).
     * Pass dry_run=1 for preview only; then send dry_run=0 (and same file) to execute.
     *
     * @return JsonResponse
     */
    public function import_user(UserRequest $requests, string $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_USER_MASTER])) {
            return $this->error_send(HttpResponse::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $step = (int) $requests->input('step', 1);
        $dryRun = $requests->boolean('dry_run');
        $uploadKey = $requests->input('upload_key');

        /** @var UserCsvImportService $service */
        $service = app(UserCsvImportService::class);

        // Step 1: Upload and Parse CSV
        if ($step === 1) {
            if (! $file = $requests->file('import')) {
                return $this->error_send(422, new Exception('ファイルを選択してください。'));
            }

            $uploaded = $this->upload($file, 'imports/user', disk: DISK::BACKEND->value, bypassSqlite: true);
            if (! isset($uploaded['path']) || empty($uploaded['path'])) {
                return $this->error_send(422, new Exception($uploaded['error'] ?? 'ファイルアップロードに失敗しました。'));
            }

            $storedPath = $uploaded['path'];
            $filePath = base_path('storage'.DIRECTORY_SEPARATOR.'tenants'.DIRECTORY_SEPARATOR.$storedPath);

            try {
                $parsed = $service->readAndParseCsv($filePath);
            } catch (Exception $e) {
                return $this->error_send(422, $e);
            }

            $rows = $parsed['rows'];
            $headerMap = $parsed['headerMap'];

            if (empty($rows)) {
                return response()->json([
                    'status' => 'success',
                    'step' => 1,
                    'done' => true,
                    'total' => 0,
                    'result' => [
                        'preview' => $dryRun,
                        'summary' => ['total' => 0, 'to_create' => 0, 'to_update' => 0, 'skipped' => 0, 'errors' => 0],
                        'errors' => [],
                        'warnings' => [],
                    ],
                ]);
            }

            $newUploadKey = 'user_import:'.$tenant_name.':'.Str::uuid();
            $cacheData = [
                'rows' => $rows,
                'headerMap' => $headerMap,
                'tenant_name' => $tenant_name,
                'tenant_id' => TenantContext::get(TenantContextKey::TENANT_ID->value),
            ];
            Cache::put($newUploadKey, $cacheData, now()->addHours(1));

            // Proactively process the first chunk (Step 1 optimization)
            $chunkSize = 100;
            $firstChunk = array_slice($rows, 0, $chunkSize);
            $res = $service->processChunk($firstChunk, $headerMap, $tenant_name, $cacheData['tenant_id'], $dryRun, current_user()?->id);

            $done = count($firstChunk) >= count($rows);
            if ($done) {
                Cache::forget($newUploadKey);
            }

            return response()->json([
                'status' => 'success',
                'step' => 1,
                'upload_key' => $newUploadKey,
                'total' => count($rows),
                'processed' => count($firstChunk),
                'offset' => count($firstChunk),
                'done' => $done,
                'result' => $res,
            ]);
        }

        // Step 2+: Process Chunks
        if (! $uploadKey) {
            return $this->error_send(422, new Exception('アップロードキーが見つかりません。'));
        }

        $cacheData = Cache::get($uploadKey);
        if (! $cacheData) {
            return $this->error_send(422, new Exception('セッション期限切れです。もう一度アップロードしてください。'));
        }

        $allRows = $cacheData['rows'];
        $headerMap = $cacheData['headerMap'];
        $tName = $cacheData['tenant_name'] ?? $tenant_name;
        $tId = $cacheData['tenant_id'];

        $offset = (int) $requests->input('offset', 0);
        $chunkSize = 100; // Smaller chunk for web stability
        $chunk = array_slice($allRows, $offset, $chunkSize);

        $res = $service->processChunk($chunk, $headerMap, $tName, $tId, $dryRun, current_user()?->id);

        $nextOffset = $offset + count($chunk);
        $done = $nextOffset >= count($allRows);

        if ($done) {
            Cache::forget($uploadKey);
        }

        return response()->json([
            'status' => 'success',
            'step' => $step,
            'upload_key' => $uploadKey,
            'offset' => $nextOffset,
            'done' => $done,
            'processed' => count($chunk),
            'result' => $res,
        ]);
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
     *
     * @throws \Throwable If the export fails
     */
    public function exportCsv(UserRequest $requests)
    {
        set_time_limit(180);
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::VIEW_USER_MASTER])) {
            return $this->error_send(HttpResponse::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = UserInput::fromRequest($requests);

        return $this->userService->exportCsv($input);
    }

    public function reset_passsword(UserRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $validated = $requests->validate(
            [
                'current_password' => ['required', 'current_password'],
                'password' => ['required', 'string', 'min:8', 'confirmed'],
            ],
            [
                'current_password.required' => '現在のパスワードを入力してください。',
                'current_password.current_password' => '現在のパスワードが正しくありません。',
                'password.required' => '新しいパスワードを入力してください。',
                'password.min' => '新しいパスワードは8文字以上で入力してください。',
                'password.confirmed' => '確認用パスワードが一致しません。',
            ],
        );
        $input = UserInput::fromRequest($requests);
        $data = $this->userService->reset_passsword($input, current_tenant(), current_user()->id);

        return $this->userInterface->reset_passsword($requests, current_user()->id, $data);
    }

    /**
     * Get a list of online users.
     *
     * @return JsonResponse
     */
    public function onlineUsers(UserRequest $request)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::VIEW_LOGGED_IN_USERS])) {
            return $this->error_send(HttpResponse::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $data = $this->userService->getOnlineUsers();

        return $this->send_api(HttpResponse::HTTP_OK, $data);
    }
}
