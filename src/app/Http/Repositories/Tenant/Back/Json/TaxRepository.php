<?php

namespace App\Http\Repositories\Tenant\Back\Json;

use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\TaxInput;
use App\Http\Traits\TracksActivityTrait;
use App\Models\Tenant\Back\Tax;
use App\Support\PerformanceProfiler;
use Exception;
use Illuminate\Support\Facades\DB;

/**
 * Class TaxRepository
 *
 * Handles CRUD operations and bulk imports for tax settings.
 */
class TaxRepository
{
    use TracksActivityTrait;

    /**
     * Display a paginated listing of tax records with optional filtering and sorting.
     */
    public function index(TaxInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $query = Tax::active();

            if (! empty($inputs->keyword)) {
                $searchTerm = trim((string) $inputs->keyword);
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('tax_name', 'LIKE', "%{$searchTerm}%")->orWhere('tax_percentage', 'LIKE', "%{$searchTerm}%");
                });
            }

            // Sorting (match UI better)
            $sortField = $inputs->sort_by ?? 'tax_id';
            $sortOrder = strtolower((string) ($inputs->sort_order ?? 'asc')) === 'desc' ? 'desc' : 'asc';

            $allowedSortFields = ['tax_id', 'tax_name', 'tax_percentage', 'is_default', 'created_at', 'updated_at'];

            if (! in_array($sortField, $allowedSortFields, true)) {
                $sortField = 'tax_id';
            }

            $query->orderBy($sortField, $sortOrder);

            // Pagination
            $perPage = (int) ($inputs->per_page ?? (TenantContext::get(TenantContextKey::SETTINGS->value)['per_page'] ?? 10));

            return $query->paginate($perPage);
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Store a newly created tax setting.
     */
    public function store(TaxInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            $tax = new Tax;
            $this->fillTax($tax, $inputs, true);
            $tax->del_flag = Tax::STATUS_ACTIVE;
            $tax->save();

            DB::commit();

            $this->addRecentActivity('税率設定を作成しました', [], null, $tax);

            return ['tax_id' => $tax->tax_id];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Display a specific tax record.
     */
    public function show(TaxInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            return Tax::findOrFail($id);
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Update a specific tax record.
     */
    public function update(TaxInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            $tax = Tax::findOrFail($id);

            // ✅ IMPORTANT: do NOT use empty() (0 / "0" would be skipped)
            $this->fillTax($tax, $inputs, false);

            $tax->del_flag = Tax::STATUS_ACTIVE;
            $tax->save();

            DB::commit();

            $this->addRecentActivity('税率設定を更新しました', [], null, $tax);

            return ['tax_id' => $tax->tax_id];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Soft delete a specific tax record.
     */
    public function destroy(TaxInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            $tax = Tax::findOrFail($id);
            $tax->del_flag = Tax::STATUS_DELETED;

            // if deleted tax is default, also clear flag (optional but safer)
            if (property_exists($tax, 'is_default') && (int) ($tax->is_default ?? 0) === 1) {
                $tax->is_default = 0;
            }

            $tax->save();

            DB::commit();

            $this->addRecentActivity('税率設定を削除しました', [], null, $tax);

            return ['tax_id' => $tax->tax_id];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Bulk import tax settings.
     *
     * @param  array  $inputs  Array of TaxInput|object|array rows
     */
    public function bulk_import(array $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            // normalize rows (array/object/TaxInput mixed OK)
            $rows = array_map(function ($row) {
                if ($row instanceof TaxInput) {
                    return [
                        'tax_name' => $row->tax_name,
                        'tax_percentage' => $row->tax_percentage,
                        'tax_type' => $row->tax_type,
                        'rounding_mode' => $row->rounding_mode,
                        'rounding_unit' => $row->rounding_unit,
                        'apply_scope' => $row->apply_scope,
                        'is_default' => $row->is_default ?? null,
                    ];
                }
                if (is_object($row)) {
                    return (array) $row;
                }

                return is_array($row) ? $row : [];
            }, $inputs);

            // collect unique names
            $names = collect($rows)
                ->map(fn ($r) => trim((string) ($r['tax_name'] ?? '')))
                ->filter()
                ->unique()
                ->values()
                ->all();

            $existingNames = Tax::query()->whereIn('tax_name', $names)->pluck('tax_name')->all();

            $existingSet = array_flip($existingNames);

            $new = [];
            $skipped = [];

            foreach ($rows as $r) {
                $name = trim((string) ($r['tax_name'] ?? ''));
                if ($name === '') {
                    continue;
                }

                // skip duplicates (db)
                if (isset($existingSet[$name])) {
                    $skipped[] = [
                        'tax_name' => $name,
                        'reason' => '税設定名は存在しています。',
                    ];

                    continue;
                }

                $new[] = [
                    'tax_name' => $name,
                    'tax_percentage' => isset($r['tax_percentage']) ? (float) $r['tax_percentage'] : 0,

                    // ✅ NEW fields with defaults
                    'tax_type' => $r['tax_type'] ?? 'exclusive',
                    'rounding_mode' => $r['rounding_mode'] ?? 'round',
                    'rounding_unit' => isset($r['rounding_unit']) ? (int) $r['rounding_unit'] : 1,
                    'apply_scope' => $r['apply_scope'] ?? 'total',
                    'is_default' => isset($r['is_default']) ? (int) $r['is_default'] : 0,

                    'del_flag' => Tax::STATUS_ACTIVE,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                // also prevent duplicates within same import file
                $existingSet[$name] = true;
            }

            if (! empty($new)) {
                Tax::insert($new);
            }

            DB::commit();

            $this->addRecentActivity('税率をインポートしました');

            return [
                'summary' => [
                    'total' => count($rows),
                    'inserted' => count($new),
                    'skipped' => count($skipped),
                ],
                'skipped_details' => $skipped,
            ];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Fill Tax model from inputs (supports new rule fields).
     * $isCreate=true => set defaults when missing
     * $isCreate=false => only update fields that are not null
     */
    private function fillTax(Tax $tax, TaxInput $inputs, bool $isCreate): void
    {
        // name
        if ($isCreate || $inputs->tax_name !== null) {
            $tax->tax_name = $inputs->tax_name;
        }

        // percentage (allow 0)
        if ($isCreate || $inputs->tax_percentage !== null) {
            $tax->tax_percentage = $inputs->tax_percentage;
        }

        // NEW rule fields
        if ($isCreate || (property_exists($inputs, 'tax_type') && $inputs->tax_type !== null)) {
            $tax->tax_type = $inputs->tax_type ?? ($tax->tax_type ?? 'exclusive');
        }
        if ($isCreate || (property_exists($inputs, 'rounding_mode') && $inputs->rounding_mode !== null)) {
            $tax->rounding_mode = $inputs->rounding_mode ?? ($tax->rounding_mode ?? 'round');
        }
        if ($isCreate || (property_exists($inputs, 'rounding_unit') && $inputs->rounding_unit !== null)) {
            $tax->rounding_unit = $inputs->rounding_unit ?? ($tax->rounding_unit ?? 1);
        }
        if ($isCreate || (property_exists($inputs, 'apply_scope') && $inputs->apply_scope !== null)) {
            $tax->apply_scope = $inputs->apply_scope ?? ($tax->apply_scope ?? 'total');
        }

        // optional default flag
        if (property_exists($inputs, 'is_default') && ($isCreate || $inputs->is_default !== null)) {
            $tax->is_default = (int) ($inputs->is_default ?? 0);
        }
    }
}
