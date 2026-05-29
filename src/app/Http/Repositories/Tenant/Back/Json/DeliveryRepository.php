<?php

namespace App\Http\Repositories\Tenant\Back\Json;

use App\Enums\FilenameMap;
use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\DeliveryInput;
use App\Http\Traits\TracksActivityTrait;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\Delivery;
use App\Models\Tenant\Back\DeliveryTime;
use App\Support\DeliveryCache;
use App\Support\PerformanceProfiler;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DeliveryRepository
{
    use TracksActivityTrait;
    use UtalityTraits;

    /** ------------ LIST: Deliveries with caching ------------ */
    public function index(DeliveryInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $query = Delivery::with([
                'Time' => fn ($q) => $q
                    ->select('delivery_time_id', 'delivery_delivery_id', 'delivery_time', 'delivery_time_cost')
                    ->active(),
            ])->active();

            $keyword = trim((string) ($inputs->keyword ?? ''));
            $onlyAlone = (bool) ($inputs->only_standalone ?? false); // currently not used against DB; keep in key for forward compat
            $sortField = $inputs->sort_by ?? 'delivery_id';
            $sortOrder = strtolower($inputs->sort_order ?? 'asc') === 'desc' ? 'desc' : 'asc';
            $page = (int) ($inputs->page ?? 1);

            $defaultPerPage = TenantContext::get(TenantContextKey::SETTINGS->value)['per_page'] ?? 10;
            $perPageRaw = $inputs->per_page ?? $defaultPerPage;
            $perPage = filter_var($perPageRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;

            if ($keyword !== '') {
                $query->where(
                    fn ($q) => $q->where('service_name', 'LIKE', "%{$keyword}%")->orWhere('description', 'LIKE', "%{$keyword}%"),
                );
            }

            $allowedSortFields = ['delivery_id', 'created_at', 'updated_at'];
            if (in_array($sortField, $allowedSortFields, true)) {
                $query->orderBy($sortField, $sortOrder);
            }

            // --- cache tail mirrors query knobs ---
            $tail = sprintf(
                'list:q:%s:alone:%d:sort:%s:%s:page:%d:pp:%s',
                $keyword !== '' ? md5($keyword) : 'none',
                $onlyAlone ? 1 : 0,
                $sortField,
                $sortOrder,
                $page,
                $perPage ?? 'all',
            );

            return DeliveryCache::remember($tail, function () use ($query, $perPage) {
                if ($perPage) {
                    $paginator = $query->paginate($perPage);
                    $paginator->getCollection()->transform(function ($item) {
                        if (is_numeric($item->delivery_id)) {
                            $item->delivery_id = (int) $item->delivery_id;
                        }

                        return $item;
                    });

                    return $paginator;
                }

                return $query->get()->map(function ($item) {
                    if (is_numeric($item->delivery_id)) {
                        $item->delivery_id = (int) $item->delivery_id;
                    }

                    return $item;
                });
            });
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /** ------------ SHOW: Delivery with caching ------------ */
    public function show(DeliveryInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $tail = "show:id:{$id}";

            return DeliveryCache::remember($tail, function () use ($id) {
                return Delivery::findOrFail($id)
                    ->makeVisible(['request_key', 'param'])
                    ->load([
                        'invoice' => fn ($q) => $q->select(['invoice_id', 'invoice_cd', 'delivery_delivery_id']),
                    ]);
            });
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /** ------------ WRITE ops: bump cache version ------------ */
    public function store(DeliveryInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            $delivery = new Delivery;
            $delivery->service_name = $inputs->service_name;
            $delivery->description = $inputs->description;
            $delivery->api = $inputs->api;
            $delivery->request_key = $inputs->request_key;
            $delivery->param = $inputs->param;
            $delivery->del_flag = Delivery::STATUS_ACTIVE;
            $delivery->method = $inputs->method;
            $delivery->save();

            DB::commit();

            DeliveryCache::bump(); // <-- invalidate everything for tenant
            $this->addRecentActivity('配達業者を登録しました', [], null, $delivery);

            return ['delivery_id' => $delivery->delivery_id];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    public function update(DeliveryInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            $delivery = Delivery::findOrFail($id);

            // Only update provided fields
            foreach (['service_name', 'description', 'api', 'request_key', 'param', 'method'] as $field) {
                if (isset($inputs->{$field}) && $inputs->{$field} !== '') {
                    $delivery->{$field} = $inputs->{$field};
                }
            }

            $delivery->del_flag = Delivery::STATUS_ACTIVE;
            $delivery->save();

            DB::commit();

            DeliveryCache::bump();
            $this->addRecentActivity('配達業者を更新しました', [], null, $delivery);

            return ['delivery_id' => $id];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    public function destroy(DeliveryInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            $delivery = Delivery::findOrFail($id);
            $delivery->del_flag = Delivery::STATUS_DELETED;
            $delivery->save();

            DB::commit();

            DeliveryCache::bump();
            $this->addRecentActivity('配達業者を削除しました', [], null, $delivery);

            return ['delivery_id' => $id];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /** ------------ LIST: DeliveryTime with caching ------------ */
    public function delivery_time_index(DeliveryInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $query = DeliveryTime::active()->with([
                'delivery' => fn ($q) => $q->select(['delivery_id', 'service_name']),
            ]);

            $keyword = trim((string) ($inputs->keyword ?? ''));
            $sortField = $inputs->sort_by ?? 'delivery_time_id';
            $sortOrder = strtolower($inputs->sort_order ?? 'asc') === 'desc' ? 'desc' : 'asc';
            $defaultPerPage = TenantContext::get(TenantContextKey::SETTINGS->value)['per_page'] ?? 10;
            $perPage = (int) ($inputs->per_page ?? $defaultPerPage);

            if ($keyword !== '') {
                $query->where(fn ($q) => $q->where('delivery_time', 'LIKE', "%{$keyword}%"));
            }

            $allowedSortFields = ['delivery_time_id', 'created_at', 'updated_at'];
            if (in_array($sortField, $allowedSortFields, true)) {
                $query->orderBy($sortField, $sortOrder);
            }

            $tail = sprintf(
                'time:list:q:%s:sort:%s:%s:pp:%d',
                $keyword !== '' ? md5($keyword) : 'none',
                $sortField,
                $sortOrder,
                $perPage,
            );

            return DeliveryCache::remember($tail, fn () => $query->paginate($perPage));
        } catch (Exception $ex) {
            log_message($ex);

            return $ex;
        }
    }

    /** ------------ SHOW: DeliveryTime with caching ------------ */
    public function delivery_time_show(DeliveryInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $tail = "time:show:id:{$id}";

            return DeliveryCache::remember($tail, function () use ($id) {
                return DeliveryTime::findOrFail($id)->load([
                    'delivery' => fn ($q) => $q->select(['delivery_id', 'service_name']),
                ]);
            });
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /** ------------ WRITE ops for DeliveryTime: bump ------------ */
    public function delivery_time_store(DeliveryInput $inputs, string $tenant_name, string $delivery_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            $delivery = Delivery::findOrFail($delivery_id);
            $time = $delivery->Time()->create([
                'delivery_delivery_id' => $inputs->delivery_id, // NOTE: if this is intended to be $delivery_id, adjust here
                'delivery_time' => $inputs->delivery_time,
                'delivery_time_cost' => $inputs->delivery_time_cost,
            ]);

            DB::commit();

            DeliveryCache::bump();
            $this->addRecentActivity('配達業者時間を登録しました', [], null, $time);

            return ['delivery_id' => $delivery_id];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    public function delivery_time_update(DeliveryInput $inputs, string $tenant_name, string $time_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            $time = DeliveryTime::findOrFail($time_id);

            if (isset($inputs->delivery_time) && $inputs->delivery_time !== '') {
                $time->delivery_time = $inputs->delivery_time;
            }
            if (isset($inputs->delivery_time_cost) && $inputs->delivery_time_cost !== '') {
                $time->delivery_time_cost = $inputs->delivery_time_cost;
            }
            if (! empty($inputs->delivery_id)) {
                $time->delivery_delivery_id = $inputs->delivery_id;
            }

            $time->del_flag = Delivery::STATUS_ACTIVE;
            $time->save();

            DB::commit();

            DeliveryCache::bump();
            $this->addRecentActivity('配達業者時間を更新しました', [], null, $time);

            return ['delivery_time_id' => $time_id];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    public function delivery_time_delete(DeliveryInput $inputs, string $tenant_name, string $time_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            $time = DeliveryTime::findOrFail($time_id);
            $time->del_flag = DeliveryTime::STATUS_DELETED;
            $time->save();

            DB::commit();

            DeliveryCache::bump();
            $this->addRecentActivity('配達業者時間を削除しました', [], null, $time);

            return ['delivery_time_id' => $time_id];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /** ------------ BULK IMPORTS: remember to bump ------------ */
    public function bulk_import(array $inputs): array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        DB::beginTransaction();

        $existingNames = Delivery::whereIn('service_name', array_map(fn (DeliveryInput $in) => $in->service_name, $inputs))
            ->pluck('service_name')
            ->all();

        $new = [];
        $skipped = [];

        foreach ($inputs as $input) {
            if (in_array($input->service_name, $existingNames, true)) {
                $skipped[] = ['service_name' => $input->service_name, 'reason' => '配送業者名が既に存在します。'];

                continue;
            }

            $paramData = [];
            if (! empty($input->param)) {
                $decoded = json_decode($input->param, true);
                $paramData = is_array($decoded) ? $decoded : [];
            }

            $new[] = [
                'service_name' => $input->service_name,
                'description' => $input->description ?? '',
                'api' => $input->api ?? '',
                'request_key' => $input->request_key ?? '',
                'param' => json_encode($paramData, JSON_UNESCAPED_UNICODE),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        if (! empty($new)) {
            Delivery::insert($new);
        }

        DB::commit();

        DeliveryCache::bump(); // Invalidate cached lists/shows
        $this->addRecentActivity('配達業者をインポートしました', [], null, Delivery::class);

        return [
            'summary' => [
                'total' => count($inputs),
                'inserted' => count($new),
                'skipped' => count($skipped),
            ],
            'skipped_details' => $skipped,
        ];
    }

    public function bulk_import_time(array $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            $new = [];
            $skipped = [];

            foreach ($data as $input) {
                $service_name = $input->service_name;
                $delivery_time = $input->delivery_time;

                if (empty($service_name)) {
                    $skipped[] = [
                        'service_name' => 'なし',
                        'delivery_time' => $delivery_time ?? '',
                        'reason' => '配送業者名が未入力です。',
                    ];

                    continue;
                }

                try {
                    $delivery = Delivery::firstOrCreate(
                        ['service_name' => $service_name],
                        ['created_at' => now(), 'updated_at' => now()],
                    );

                    if (empty($delivery_time)) {
                        $skipped[] = ['service_name' => $service_name, 'reason' => '配送時間が未入力です。'];

                        continue;
                    }

                    $delivery_time_cost = $input->delivery_time_cost ?? 0;
                    $delivery_time_cost = is_numeric($delivery_time_cost) ? (float) $delivery_time_cost : 0;

                    $new[] = [
                        'delivery_time' => $delivery_time,
                        'delivery_time_cost' => $delivery_time_cost,
                        'delivery_delivery_id' => $delivery->delivery_id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                } catch (Exception $e) {
                    $skipped[] = [
                        'service_name' => $service_name,
                        'delivery_time' => $delivery_time ?? '',
                        'reason' => '処理中にエラーが発生しました: '.$e->getMessage(),
                    ];

                    continue;
                }
            }

            if (! empty($new)) {
                DeliveryTime::insert($new);
            }

            DB::commit();

            DeliveryCache::bump();
            $this->addRecentActivity('配達業者時間をインポートしました', [], null, DeliveryTime::class);

            return [
                'success' => true,
                'summary' => [
                    'total' => count($data),
                    'inserted' => count($new),
                    'skipped' => count($skipped),
                ],
                'skipped_details' => $skipped,
            ];
        } catch (Exception $e) {
            DB::rollBack();

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'summary' => [
                    'total' => count($data),
                    'inserted' => 0,
                    'skipped' => count($data),
                ],
                'skipped_details' => $skipped ?? [],
            ];
        }
    }

    /**
     * Export categories with parent/child names as CSV.
     */
    public function exportCsv(DeliveryInput $inputs): StreamedResponse
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $columnMapping = $this->getColumnMapping(Delivery::class);
        $csvHeaders = array_keys($columnMapping);

        $deliveries = Delivery::active()->get();

        $file_name = FilenameMap::Delivery->label();
        $headers = [
            // Tell the client this is Shift-JIS CSV
            'Content-Type' => 'text/csv; charset=Shift_JIS',
            // Keep RFC5987 (UTF-8) filename* for safe non-ASCII filenames
            'Content-Disposition' => 'attachment; filename*=UTF-8\'\''.rawurlencode($file_name),
            'Access-Control-Expose-Headers' => 'Content-Disposition',
            'Content-Transfer-Encoding' => 'binary',
        ];
        $this->addRecentActivity('配達業者を書き出しました', [], null, Delivery::class);

        return Response::stream(
            function () use ($deliveries, $columnMapping, $csvHeaders) {
                $handle = fopen('php://output', 'w');
                // Convert UTF-8 -> SJIS-win on the fly for everything written to $handle
                stream_filter_append($handle, 'convert.iconv.UTF-8/SJIS-win', STREAM_FILTER_WRITE);
                // If you want CRLF (Excel-friendly), set newlines explicitly:
                $eol = "\r\n";

                // Write header row
                fputcsv($handle, $csvHeaders);
                // Ensure CRLF after fputcsv (it may use LF). Optional:
                // fwrite($handle, $eol);

                foreach ($deliveries as $delivery) {
                    $row = [];

                    foreach ($csvHeaders as $header) {
                        $dbColumn = $columnMapping[$header] ?? null;
                        $rawValue = $dbColumn ? data_get($delivery, $dbColumn) : '';

                        // 配列・オブジェクトは JSON 文字列に変換
                        if (is_array($rawValue) || is_object($rawValue)) {
                            $value = json_encode($rawValue, JSON_UNESCAPED_UNICODE);
                        } else {
                            $value = (string) $rawValue;
                        }

                        $row[] = $value;
                    }

                    fputcsv($handle, $row);
                }

                fclose($handle);
            },
            200,
            $headers,
        );
    }

    /**
     * Export categories with parent/child names as CSV.
     */
    public function exportCsvTime(DeliveryInput $inputs): StreamedResponse
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $columnMapping = $this->getColumnMapping(DeliveryTime::class);
        $csvHeaders = array_keys($columnMapping);

        $deliveries = DeliveryTime::active()
            ->with([
                'delivery' => function ($query) {
                    $query->select(['delivery_id', 'service_name']);
                },
            ])
            ->get();

        $file_name = FilenameMap::DeliveryTime->label();
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename*=UTF-8\'\''.rawurlencode($file_name),
            'Access-Control-Expose-Headers' => 'Content-Disposition',
        ];
        $this->addRecentActivity('配達業者時間を書き出しました', [], null, DeliveryTime::class);

        return Response::stream(
            function () use ($deliveries, $columnMapping, $csvHeaders) {
                $handle = fopen('php://output', 'w');

                // Write header row
                fputcsv($handle, $csvHeaders);

                foreach ($deliveries as $delivery) {
                    $row = [];

                    foreach ($csvHeaders as $header) {
                        log_message($columnMapping);
                        if ($header === '配送業者名') {
                            $value = $time->delivery->service_name ?? '';
                        } else {
                            $dbCol = $columnMapping[$header] ?? null;
                            $rawValue = $dbCol ? data_get($delivery, $dbCol) : '';
                            $value =
                              is_array($rawValue) || is_object($rawValue)
                                ? json_encode($rawValue, JSON_UNESCAPED_UNICODE)
                                : (string) $rawValue;
                        }

                        $row[] = $value;
                    }

                    fputcsv($handle, $row);
                }

                fclose($handle);
            },
            200,
            $headers,
        );
    }
}
