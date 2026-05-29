<?php

namespace App\Http\Controllers\Tenant\Back\Json;

use App\Enums\DISK;
use App\Enums\Permission;
use App\Enums\TenantContextKey;
use App\Http\Controllers\Controller;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\TaxInput;
use App\Http\Interfaces\Tenant\Back\Json\TaxInterface;
use App\Http\Requests\Tenant\Back\Json\TaxRequest;
use App\Http\Services\Tenant\Back\Json\TaxService;
use App\Http\Traits\CalculatesTaxTrait;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\Tax;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\HttpFoundation\Response;

class TaxJson extends Controller
{
    use CalculatesTaxTrait, UtalityTraits;

    private TaxService $taxService;

    private TaxInterface $taxInterface;

    public function __construct(TaxService $taxService, TaxInterface $taxInterface)
    {
        $this->taxService = $taxService;
        $this->taxInterface = $taxInterface;
    }

    // ---------------------------------------------------------
    // Small helper: unify Exception-returning service style
    // ---------------------------------------------------------
    private function failIfException($data)
    {
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_UNPROCESSABLE_ENTITY, $data);
        }

        return null;
    }

    public function index(TaxRequest $requests)
    {
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $inputs = TaxInput::fromRequest($requests);
        $data = $this->taxService->index($inputs);

        if ($resp = $this->failIfException($data)) {
            return $resp;
        }

        return $this->taxInterface->index($requests, $data);
    }

    public function store(TaxRequest $requests)
    {
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $inputs = TaxInput::fromRequest($requests);
        $data = $this->taxService->store($inputs);

        if ($resp = $this->failIfException($data)) {
            return $resp;
        }

        // Clear cache so frontend sees new tax
        Artisan::call('tenants:prune-caches', ['--tenant' => current_tenant()]);

        return $this->taxInterface->store($requests, $data);
    }

    public function show(TaxRequest $requests, string $tenant_name, string $id)
    {
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $inputs = TaxInput::fromRequest($requests);
        $data = $this->taxService->show($inputs, $tenant_name, $id);

        if ($resp = $this->failIfException($data)) {
            return $resp;
        }

        return $this->taxInterface->show($requests, $id, $data);
    }

    public function update(TaxRequest $requests, string $tenant_name, string $id)
    {
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $inputs = TaxInput::fromRequest($requests);
        $data = $this->taxService->update($inputs, $tenant_name, $id);

        if ($resp = $this->failIfException($data)) {
            return $resp;
        }

        // 1) Sync settings.json if this was the default tax
        $this->syncSettingsIfDefault($tenant_name, (int) $id);

        // 2) Clear all cache (broadcast change)
        Artisan::call('tenants:prune-caches', ['--tenant' => current_tenant()]);

        return $this->taxInterface->update($requests, $id, $data);
    }

    /**
     * Helper to sync settings.json if the updated/target tax is the current default.
     */
    private function syncSettingsIfDefault(string $tenantName, int $taxId): void
    {
        $tenantSettingPath = $tenantName.'/settings';
        $settings = $this->getJson('settings.json', $tenantSettingPath, DISK::SETTING->value) ?? [];
        $currentDefaultId = (int) ($settings['default_tax']['tax_id'] ?? 0);

        if ($currentDefaultId === $taxId) {
            $tax = Tax::find($taxId);
            if ($tax) {
                $settings['default_tax'] = [
                    'tax_id' => (int) $tax->tax_id,
                    'tax_name' => (string) $tax->tax_name,
                    'tax_percentage' => (float) $tax->tax_percentage,
                    'tax_type' => (string) ($tax->tax_type ?? 'exclusive'),
                    'rounding_mode' => (string) ($tax->rounding_mode ?? 'round'),
                    'rounding_unit' => (int) ($tax->rounding_unit ?? 1),
                    'apply_scope' => (string) ($tax->apply_scope ?? 'total'),
                    'updated_at' => Carbon::now()->format('Y-m-d H:i:s'),
                ];
                $this->saveJson('settings.json', $settings, $tenantSettingPath, DISK::SETTING->value);
            }
        }
    }

    public function destroy(TaxRequest $requests, string $tenant_name, string $id)
    {
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $inputs = TaxInput::fromRequest($requests);
        $data = $this->taxService->destroy($inputs, $tenant_name, $id);

        if ($resp = $this->failIfException($data)) {
            return $resp;
        }

        return $this->taxInterface->destroy($requests, $id, $data);
    }

    public function import_tax(TaxRequest $requests, string $tenant_name)
    {
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $file = $requests->file('import');
        if (! $file) {
            return $this->error_send(Response::HTTP_UNPROCESSABLE_ENTITY, new Exception('インポートファイルがありません。'));
        }
        if (is_array($file)) {
            return $this->error_send(
                Response::HTTP_UNPROCESSABLE_ENTITY,
                new Exception('インポートは単一ファイルのみ対応です。'),
            );
        }

        // upload
        $uploaded = $this->upload($file, 'imports/tax', disk: DISK::BACKEND->value, bypassSqlite: true);
        $csvPath =
          is_array($uploaded) && ! empty($uploaded['path']) && is_string($uploaded['path']) ? $uploaded['path'] : null;

        if (! $csvPath) {
            return $this->error_send(Response::HTTP_UNPROCESSABLE_ENTITY, new Exception('アップロードに失敗しました。'));
        }

        // parse
        $csv = $this->parseCsv($csvPath, Tax::class);
        if (! $csv) {
            return $this->error_send(Response::HTTP_UNPROCESSABLE_ENTITY, new Exception('CSVファイルの解析に失敗しました。'));
        }

        $rules = $this->getCsvRules(Tax::class);
        $errors = [];
        $inputsList = [];
        $rowNumber = 2; // header row is 1

        foreach ($csv as $record) {
            $validator = validator($record, $rules);
            if ($validator->fails()) {
                $errors[$rowNumber] = $validator->errors()->toArray();
            } else {
                $input = TaxInput::fromArray($record);
                $inputsList[] = $input;
            }
            $rowNumber++;
        }

        if (! empty($errors)) {
            // keep your existing error_send style
            return $this->error_send(Response::HTTP_UNPROCESSABLE_ENTITY, $errors);
        }

        $imported = $this->taxService->bulk_import($inputsList);

        if ($resp = $this->failIfException($imported)) {
            return $resp;
        }

        // Clear cache after bulk import
        Artisan::call('tenants:prune-caches', ['--tenant' => current_tenant()]);

        return $this->taxInterface->import_tax($requests, $imported);
    }

    /**
     * Make selected tax default
     * Suggested route: PUT /api/backend/{tenant}/taxes/{id}/default
     */
    public function make_default(TaxRequest $requests, string $tenant_name, string $id)
    {
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $inputs = TaxInput::fromRequest($requests);

        // 1) get tax
        $tax = $this->taxService->show($inputs, $tenant_name, $id);
        if ($tax instanceof Exception) {
            return $this->error_send(Response::HTTP_UNPROCESSABLE_ENTITY, $tax);
        }
        if (! $tax) {
            return $this->error_send(Response::HTTP_NOT_FOUND, new Exception('指定の税率が見つかりません。'));
        }

        // optional: prevent deleted
        if (property_exists($tax, 'del_flag') && (int) $tax->del_flag !== Tax::STATUS_ACTIVE) {
            return $this->error_send(
                Response::HTTP_UNPROCESSABLE_ENTITY,
                new Exception('削除済みの税率はデフォールトにできません。'),
            );
        }

        // 2) minimal payload for settings/context
        $payload = [
            'tax_id' => (int) $tax->tax_id,
            'tax_name' => (string) $tax->tax_name,
            'tax_percentage' => (float) $tax->tax_percentage,

            // NEW fields (if exist)
            'tax_type' => (string) ($tax->tax_type ?? 'exclusive'),
            'rounding_mode' => (string) ($tax->rounding_mode ?? 'round'),
            'rounding_unit' => (int) ($tax->rounding_unit ?? 1),
            'apply_scope' => (string) ($tax->apply_scope ?? 'total'),

            'updated_at' => Carbon::now()->format('Y-m-d H:i:s'),
        ];

        // 3) save to TenantContext
        TenantContext::set(TenantContextKey::DEFAULT_TAX->value, $payload);

        // 4) settings.json update
        $tenantSettingPath = $tenant_name.'/settings';
        $settings = $this->getJson('settings.json', $tenantSettingPath, DISK::SETTING->value) ?? [];

        // ✅ recommend stable key
        $settings['default_tax'] = $payload;

        $this->saveJson('settings.json', $settings, $tenantSettingPath, DISK::SETTING->value);

        // 5) return simple response (frontend expects default id)
        $result = [
            'default_tax_id' => (int) $tax->tax_id,
            'default_tax' => $payload,
        ];

        // fallback
        return response()->json(['data' => $result], Response::HTTP_OK);
    }

    /**
     * Calculate tax for a set of items using CalculatesTaxTrait (PHP backend logic).
     *
     * POST /api/backend/{tenant}/tax/calculate
     *
     * Request body (JSON):
     * {
     *   "items": [
     *     {
     *       "amount": 1000,         // pre-tax subtotal per item (required)
     *       "quantity": 2,          // optional — multiplied into amount if provided
     *       "tax": {                // optional per-item tax override
     *         "tax_percentage": 10,
     *         "tax_type": "exclusive",
     *         "rounding_mode": "round",
     *         "rounding_unit": 1,
     *         "apply_scope": "total"
     *       }
     *     }
     *   ],
     *   "tax": { ... },            // optional global tax override (falls back to TenantContext DEFAULT_TAX)
     *   "scope": "total"           // optional default apply_scope override
     * }
     *
     * Response:
     * {
     *   "data": { "base": float, "tax": float, "total": float, "lines": [], "groups": [] },
     *   "default_tax": { ... }     // resolved tax config used for this request
     * }
     */
    public function calculate(Request $request): JsonResponse
    {
        // 1) Resolve default tax from TenantContext
        $ctxTax = TenantContext::get(TenantContextKey::DEFAULT_TAX->value);
        $taxNorm = $this->normalizeTax($ctxTax);

        // 2) Allow caller to supply a global tax override
        if ($request->has('tax') && is_array($request->input('tax'))) {
            $taxNorm = $this->normalizeTax(array_merge($taxNorm, $request->input('tax')));
        }

        // 3) Optional scope override
        if ($request->filled('scope')) {
            $taxNorm['apply_scope'] = (string) $request->input('scope');
        }

        // 4) Build items list
        $rawItems = $request->input('items', []);
        if (! is_array($rawItems)) {
            return response()->json(['message' => 'items must be an array'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $items = [];
        foreach ($rawItems as $row) {
            if (! is_array($row)) {
                continue;
            }
            $amount = (float) ($row['amount'] ?? 0);
            $quantity = isset($row['quantity']) ? (float) $row['quantity'] : null;
            if ($quantity !== null) {
                $amount *= $quantity;
            }
            // Per-item tax override merged with resolved default
            $itemTax = isset($row['tax']) && is_array($row['tax'])
                ? $this->normalizeTax(array_merge($taxNorm, $row['tax']))
                : $taxNorm;

            $items[] = ['amount' => $amount, 'tax' => $itemTax];
        }

        // 5) Run via trait — same logic as OrderRepository / ExpenseRepository
        $result = $this->calcMany(
            $items,
            fn ($it) => (float) ($it['amount'] ?? 0),
            fn ($it) => $it['tax'] ?? $taxNorm,
            ['defaultScope' => (string) ($taxNorm['apply_scope'] ?? 'total')],
        );

        return response()->json([
            'data' => [
                'base' => (float) $result['base'],
                'tax' => (float) $result['tax'],
                'total' => (float) $result['total'],
                'lines' => $result['lines'],
                'groups' => $result['groups'],
            ],
            'default_tax' => $taxNorm,
        ]);
    }
}
