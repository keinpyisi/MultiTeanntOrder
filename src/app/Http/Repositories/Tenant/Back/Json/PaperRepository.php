<?php

namespace App\Http\Repositories\Tenant\Back\Json;

use App\Enums\FilenameMap;
use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\PaperInput;
use App\Http\Requests\Tenant\Back\Json\PaperRequest;
use App\Http\Traits\TracksActivityTrait;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\Paper;
use App\Support\PerformanceProfiler;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaperRepository
{
    use TracksActivityTrait;
    use UtalityTraits;

    /**
     * Display a listing of the resource with optional search, sort, and pagination.
     *
     * @param PaperRequest \$requests The incoming validated request.
     * @return LengthAwarePaginator|Exception
     *
     * @throws Exception
     */
    public function index(PaperInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $query = Paper::active();

            // Search functionality
            if (! empty($inputs->keyword)) {
                $searchTerm = $inputs->keyword;
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('paper_name', 'LIKE', "%{$searchTerm}%")
                        ->orWhere('paper_type', 'LIKE', "%{$searchTerm}%")
                        ->orWhere('paper_size', 'LIKE', "%{$searchTerm}%")
                        ->orWhere('printing_machine', 'LIKE', "%{$searchTerm}%");
                });
            }

            // Sorting
            $sortField = $inputs->sort_by ?? 'paper_id';
            $sortOrder = $inputs->sort_order ?? 'asc';
            $allowedSortFields = ['paper_id', 'created_at', 'updated_at'];

            if (in_array($sortField, $allowedSortFields)) {
                $query->orderBy($sortField, $sortOrder);
            }

            // Pagination
            $perPage = $inputs->per_page ?? (TenantContext::get(TenantContextKey::SETTINGS->value)['per_page'] ?? 10);
            $stores = $query->paginate($perPage);

            return $stores;
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Store a newly created paper in storage.
     *
     * @param PaperInput \$inputs The validated paper data.
     * @return array|Exception The ID of the created paper or an exception.
     *
     * @throws Exception
     */
    public function store(PaperInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $paper = new Paper;
            $paper->paper_name = $inputs->paper_name;
            $paper->paper_type = $inputs->paper_type;
            $paper->paper_size = $inputs->paper_size;
            $paper->printing_color_front = $inputs->printing_color_front;
            $paper->printing_color_back = $inputs->printing_color_back;
            $paper->printing_machine = $inputs->printing_machine;
            $paper->printing_unit_price = $inputs->printing_unit_price;
            $paper->del_flag = Paper::STATUS_ACTIVE;
            $paper->save();
            DB::commit();
            $paperId = $paper->paper_id;

            $data = [
                'paper_id' => $paperId,
            ];
            $this->addRecentActivity('用紙を登録しました', [], null, $paper);

            return $data;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Display the specified paper resource.
     *
     * @param PaperInput \$inputs The validated request.
     * @param string \$tenant_name The tenant identifier.
     * @param string \$id The paper ID.
     * @return Paper|Exception
     *
     * @throws Exception
     */
    public function show(PaperInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $paper = Paper::findOrFail($id);

            return $paper;
        } catch (Exception $ex) {
            return $ex;
        }
    }

    /**
     * Update the specified paper resource in storage.
     *
     * @param PaperInput \$inputs The validated request.
     * @param string \$tenant_name The tenant name.
     * @param string \$id The paper ID.
     * @return array|Exception
     *
     * @throws Exception
     */
    public function update(PaperInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $paper = Paper::findOrFail($id);

            // Update only if values are present in the input object
            if (! empty($inputs->paper_name)) {
                $paper->paper_name = $inputs->paper_name;
            }
            if (! empty($inputs->paper_type)) {
                $paper->paper_type = $inputs->paper_type;
            }
            if (! empty($inputs->paper_size)) {
                $paper->paper_size = $inputs->paper_size;
            }
            if (! empty($inputs->printing_color_front)) {
                $paper->printing_color_front = $inputs->printing_color_front;
            }
            if (! empty($inputs->printing_color_back)) {
                $paper->printing_color_back = $inputs->printing_color_back;
            }
            if (! empty($inputs->printing_machine)) {
                $paper->printing_machine = $inputs->printing_machine;
            }
            if (! empty($inputs->printing_unit_price)) {
                $paper->printing_unit_price = $inputs->printing_unit_price;
            }

            $paper->del_flag = Paper::STATUS_ACTIVE;
            $paper->save();
            DB::commit();
            $this->addRecentActivity('用紙を更新しました', [], null, $paper);
            $data = [
                'paper_id' => $id,
            ];

            return $data;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Soft delete the specified paper resource.
     *
     * @param PaperInput \$inputs The validated request.
     * @param string \$tenant_name The tenant name.
     * @param string \$id The paper ID.
     * @return array|Exception
     *
     * @throws Exception
     */
    public function destroy(PaperInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $paper = Paper::findOrFail($id);
            $paper->del_flag = Paper::STATUS_DELETED;
            $paper->save();
            DB::commit();
            $data = [
                'paper_id' => $id,
            ];
            $this->addRecentActivity('用紙を削除しました', [], null, $paper);

            return $data;
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Bulk import paper entries from an array dataset.
     *
     * @param array \$data The array of paper data.
     * @return array|Exception Summary of inserted/skipped papers or an exception.
     *
     * @throws Exception
     */
    public function bulk_import(array $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();

            // Pull all the paper names out of the DTOs
            $names = array_map(fn ($item) => $item->paper_name, $data);

            // Find which names already exist
            $existing = Paper::whereIn('paper_name', $names)->pluck('paper_name')->all();

            $new = [];
            $skipped = [];

            foreach ($data as $item) {
                // $item is a PaperInput, so use ->paper_name, not ['paper_name']
                if (in_array($item->paper_name, $existing, true)) {
                    $skipped[] = [
                        'paper_name' => $item->paper_name,
                        'reason' => '用紙名は存在しています。',
                    ];

                    continue;
                }

                $new[] = [
                    'paper_name' => $item->paper_name,
                    'paper_type' => $item->paper_type,
                    'paper_size' => $item->paper_size,
                    'printing_color_front' => $item->printing_color_front,
                    'printing_color_back' => $item->printing_color_back,
                    'printing_machine' => $item->printing_machine,
                    'printing_unit_price' => $item->printing_unit_price ?? 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                    'del_flag' => Paper::STATUS_ACTIVE,
                ];
            }

            if (! empty($new)) {
                Paper::insert($new);
            }

            DB::commit();
            $this->addRecentActivity('用紙をインポートしました');

            return [
                'summary' => [
                    'total' => count($data),
                    'inserted' => count($new),
                    'skipped' => count($skipped),
                ],
                'skipped_details' => $skipped,
            ];
        } catch (Exception $ex) {
            DB::rollBack();
            throw $ex;
        }
    }

    /**
     * Export categories with parent/child names as CSV.
     */
    public function exportCsv(PaperInput $inputs): StreamedResponse
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $columnMapping = $this->getColumnMapping(Paper::class);
        $csvHeaders = array_keys($columnMapping);

        $deliveries = Paper::active()->get();

        $file_name = FilenameMap::Paper->label();
        $headers = [
            // Tell the client this is Shift-JIS CSV
            'Content-Type' => 'text/csv; charset=Shift_JIS',
            // Keep RFC5987 (UTF-8) filename* for safe non-ASCII filenames
            'Content-Disposition' => 'attachment; filename*=UTF-8\'\''.rawurlencode($file_name),
            'Access-Control-Expose-Headers' => 'Content-Disposition',
            'Content-Transfer-Encoding' => 'binary',
        ];
        $this->addRecentActivity('用紙を書き出しました');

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
}
