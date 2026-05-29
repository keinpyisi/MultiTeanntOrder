<?php

namespace App\Http\Services\Tenant\Back\Json;

use App\Http\Controllers\Controller;
use App\Http\Inputs\InvoiceInput;
use App\Http\Repositories\Tenant\Back\Json\InvoiceRepository;
use App\Http\Traits\SecureToken;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\InvoiceToken;
use App\Support\PerformanceProfiler;
use Exception;
use Illuminate\Support\Facades\Crypt;

class InvoiceService extends Controller
{
    use SecureToken;
    use UtalityTraits;

    protected $repository;

    public function __construct(InvoiceRepository $repository)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->repository = $repository;
    }

    public function index(InvoiceInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->index($inputs);
    }

    public function store(InvoiceInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->store($inputs);
    }

    public function show(InvoiceInput $inputs, $tenant_name, $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->show($inputs, $tenant_name, $id);
    }

    public function update(InvoiceInput $inputs, $tenant_name, $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->update($inputs, $tenant_name, $id);
    }

    public function destroy(InvoiceInput $inputs, $tenant_name, $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->destroy($inputs, $tenant_name, $id);
    }

    public function verify_invoice($code, $token)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! $code && ! $token) {
            return new Exception('コードまたはトークンが必要です。');
        }

        // Load from DB if token not provided
        $row = null;
        if ($token === null) {
            $row = InvoiceToken::where('code', $code)->first();
            if (! $row) {
                return new Exception('コードが見つかりません。');
            }
            $token = Crypt::decryptString($row->token_encrypted);
        }

        // Signature (22-char prefix acceptable)
        if (! $this->verifySignature($token, $code)) {
            return new Exception('コードが無効です。');
        }

        $payload = $this->decryptPayload($token);
        if (! is_array($payload)) {
            return new Exception('トークンが無効です。');
        }

        // If we didn’t fetch the row earlier, do it now to compare hash/tenant
        if (! $row) {
            $row = InvoiceToken::where('code', $code)->first();
        }
        if (! $row) {
            return new Exception('コードが見つかりません。');
        }

        if (hash('sha256', $token) !== $row->token_hash) {
            return new Exception('トークンが一致しません。');
        }

        if (! empty($row->tenant) && ($payload['tenant'] ?? null) !== $row->tenant) {
            return new Exception('テナントが一致しません。');
        }

        return ['tenant' => $payload['tenant'] ?? current_tenant(), 'ok' => true, 'payload' => $payload];
    }
}
