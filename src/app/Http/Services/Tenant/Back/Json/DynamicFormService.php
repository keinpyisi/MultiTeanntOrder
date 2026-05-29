<?php

namespace App\Http\Services\Tenant\Back\Json;

use App\Enums\DISK;
use App\Http\Inputs\DynamicFormInput;
use App\Http\Repositories\Tenant\Back\Json\DynamicFormRepository;
use App\Http\Requests\Tenant\Back\Json\DynamicFormRequest;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\DynamicForm;
use App\Models\Tenant\Back\DynamicFormField;
use App\Models\Tenant\Back\DynamicFormMain;
use App\Support\PerformanceProfiler;
use Exception;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * Application service for Dynamic Forms CRUD + actions.
 *
 * Responsibilities:
 * - Query/paginate forms with filters
 * - Create/update/destroy forms
 * - Duplicate, publish, unpublish
 * - Acts as a bridge between Controller and Repository
 */
class DynamicFormService
{
    use UtalityTraits;

    protected DynamicFormRepository $repository;

    public function __construct(DynamicFormRepository $repository)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->repository = $repository;
    }

    /**
     * List forms with optional filters.
     */
    public function index(DynamicFormInput $input)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->index($input);
    }

    /**
     * Create a form with nested fields.
     */
    public function store(DynamicFormInput $input)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->store($input);
    }

    /**
     * Retrieve a form with ordered fields.
     */
    public function show(int|string $id, DynamicFormInput $input)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->show($id, $input);
    }

    /**
     * Update an existing form.
     */
    public function update(int|string $id, DynamicFormInput $input)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->update($id, $input);
    }

    /**
     * Delete a form (soft delete if model uses SoftDeletes).
     */
    public function destroy(int|string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->destroy($id);
    }

    /**
     * Duplicate an existing form (new slug/name, reset version/status).
     */
    public function duplicate(int|string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->duplicate($id);
    }

    /**
     * Publish the form (idempotent).
     */
    public function publish(int|string $id): array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->publish($id);
    }

    /**
     * Unpublish the form (idempotent).
     */
    public function unpublish(int|string $id): array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->unpublish($id);
    }

    /**
     * Forms For Order Request (idempotent).
     */
    public function fragment(DynamicFormInput $input, string $tenant, int $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->fragment($input, $tenant, $id);
    }

    /**
     * Store Method For Order Request (idempotent).
     */
    public function form_store(DynamicFormInput $input, DynamicFormRequest $request)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->form_store($input, $request);
    }

    /**
     * List forms with optional filters.
     */
    public function form_index(DynamicFormInput $input)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->form_index($input);
    }

    /**
     * Update forms with optional datas.
     */
    public function form_update(DynamicFormInput $input, DynamicFormRequest $request, $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->form_update($input, $request, $id);
    }

    /**
     * Show a single DynamicFormMain with form, fields, data, and status history.
     *
     * @param  int  $id  dynamic_form_main_id
     * @return array
     */
    public function form_show(DynamicFormInput $input, int|string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->form_show($input, $id);
    }

    /**
     * Export DynamicFormMain to Excel.
     *
     * Sheets:
     *  - Main       … All requests (list)
     *  - {formSlug} … One sheet per DynamicForm (parent), with dynamic columns
     *                  generated from JSON data (same idea as show.blade.php).
     */
    public function export_form_excel(DynamicFormInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            // 1) Get target data from repository (LazyCollection)
            $mainsLazy = $this->repository->exportExcel($inputs);

            if ($mainsLazy->isEmpty()) {
                throw new Exception('出力対象の依頼がありません。');
            }

            // Materialize so we can iterate multiple times safely
            $mains = $mainsLazy->values()->all();

            // 2) Create Spreadsheet
            $spreadsheet = new Spreadsheet;

            // =========================================================
            // Sheet 1: Main (list)
            // =========================================================
            $sheetMain = $spreadsheet->getActiveSheet();
            $sheetMain->setTitle('依頼一覧');

            // Header row
            $sheetMain->fromArray(
                [
                    [
                        '依頼ID', // dynamic_form_main_id
                        'フォームID', // dynamic_form_id
                        '依頼番号', // create_order_no
                        'タイトル', // title
                        'サブタイトル', // subtitle
                        '依頼日', // order_date
                        '納期', // deliver_date
                        '依頼者ID', // user_id
                        '依頼者名', // user_name
                        'ステータスID', // latest_status_id
                        'ステータス名', // latest_status_label
                        'ステータスコード', // latest_status_code
                    ],
                ],
                null,
                'A1',
            );

            $rowMain = 2;

            // =========================================================
            // Per-form sheets configuration
            // =========================================================
            $formSheets = [];

            // ✅ For ZIP: collect all file paths & disks
            $zipFilePaths = [];
            $zipDisks = [];

            foreach ($mains as $main) {
                /** @var DynamicFormMain $main */
                $latestLink = $main->latestStatusLink;
                $latest = $latestLink?->status;
                $user = $main->user;

                // ============= Main sheet row =============
                $sheetMain->fromArray(
                    [
                        [
                            $main->dynamic_form_main_id,
                            $main->dynamic_form_id,
                            $main->create_order_no,
                            $main->title,
                            $main->subtitle,
                            optional($main->order_date)->toDateTimeString(),
                            optional($main->deliver_date)->toDateTimeString(),
                            $user?->id,
                            $user?->user_name,
                            $latestLink?->status_status_id,
                            $latest?->status,
                            $latest?->status_key,
                        ],
                    ],
                    null,
                    "A{$rowMain}",
                );
                $rowMain++;

                // ============= Per-form sheet setup =============
                $form = $main->form;
                if (! $form) {
                    continue; // safety
                }

                $formId = $form->id;

                if (! isset($formSheets[$formId])) {
                    // Create new sheet for this form
                    $sheet = $spreadsheet->createSheet();

                    // Sheet title based on slug/name, max 31 chars, unique
                    $baseTitle = $form->name ?: 'Form_'.$formId;
                    $baseTitle = trim($baseTitle) ?: 'Form_'.$formId;

                    // 31 chars limit; keep some room for suffix
                    $short = mb_substr($baseTitle, 0, 25);
                    $title = $this->makeUniqueSheetTitle($spreadsheet, $short);

                    $sheet->setTitle($title);

                    // Fixed headers (left column in show.blade header section)
                    $colIndex = 1;
                    $fixedHeaders = [
                        '依頼ID', // dynamic_form_main_id
                        '依頼番号', // create_order_no
                        'タイトル', // title
                        'サブタイトル', // subtitle
                        '依頼日', // order_date
                        '納期', // deliver_date
                        '依頼者ID', // user_id
                        '依頼者名', // user_name
                        'ステータスID', // latest_status_id
                        'ステータス名', // latest_status_label
                        'ステータスコード', // latest_status_code
                    ];

                    foreach ($fixedHeaders as $header) {
                        $colLetter = Coordinate::stringFromColumnIndex($colIndex);
                        $sheet->setCellValue($colLetter.'1', $header);
                        $colIndex++;
                    }

                    $formSheets[$formId] = [
                        'sheet' => $sheet,
                        'nextRow' => 2,
                        'colIndex' => $colIndex, // next free col
                        'fieldCols' => [], // fieldKey => ['col' => int, 'label' => string]
                    ];
                }

                // get config for this form
                $cfg = &$formSheets[$formId];
                $sheetForm = $cfg['sheet'];

                // ============= JSON fields (same idea as show.blade) =============
                $dataLatest = $main->data->first();
                $fieldsData = [];

                if ($dataLatest && is_array($dataLatest->data ?? null)) {
                    // Your save format in form_store(): ['fields' => [...]]
                    $fieldsData = $dataLatest->data['fields'] ?? [];
                }

                // 1) Ensure dynamic columns exist for each field
                foreach ($fieldsData as $key => $field) {
                    if (! is_array($field)) {
                        continue;
                    }

                    // Use field.name as primary key, then fallback to key
                    $fieldKey = $field['name'] ?? $key;
                    if (! $fieldKey) {
                        $fieldKey = $key;
                    }

                    if (! isset($cfg['fieldCols'][$fieldKey])) {
                        $colIndex = $cfg['colIndex']++;
                        $label = $this->resolveExportFieldLabel($field, $form, $key);

                        $cfg['fieldCols'][$fieldKey] = [
                            'col' => $colIndex,
                            'label' => $label,
                        ];

                        $colLetter = Coordinate::stringFromColumnIndex($colIndex);
                        $sheetForm->setCellValue($colLetter.'1', $label);
                    }
                }

                // 2) Write row for this main
                $r = $cfg['nextRow']++;

                // Fixed values (meta like left column in modal)
                $fixedValues = [
                    $main->dynamic_form_main_id,
                    $main->create_order_no,
                    $main->title,
                    $main->subtitle,
                    optional($main->order_date)->toDateTimeString(),
                    optional($main->deliver_date)->toDateTimeString(),
                    $user?->id,
                    $user?->user_name,
                    $latestLink?->status_status_id,
                    $latest?->status,
                    $latest?->status_key,
                ];

                $c = 1;
                foreach ($fixedValues as $val) {
                    $colLetter = Coordinate::stringFromColumnIndex($c++);
                    $sheetForm->setCellValue($colLetter.$r, $val);
                }

                // 3) Dynamic JSON-based fields
                foreach ($fieldsData as $key => $field) {
                    if (! is_array($field)) {
                        continue;
                    }

                    $fieldKey = $field['name'] ?? $key;
                    if (! $fieldKey) {
                        $fieldKey = $key;
                    }

                    $colInfo = $cfg['fieldCols'][$fieldKey] ?? null;
                    if (! $colInfo) {
                        continue;
                    }

                    $colLetter = Coordinate::stringFromColumnIndex($colInfo['col']);
                    $value = $this->formatFieldValueForExcel($field);

                    $sheetForm->setCellValue($colLetter.$r, $value);
                }

                // ======================================================
                // ✅ 4) Collect file paths for ZIP (from JSON fields)
                // ======================================================
                foreach ($fieldsData as $field) {
                    if (! is_array($field)) {
                        continue;
                    }

                    if (($field['type'] ?? null) !== 'file') {
                        continue;
                    }

                    // In form_store(), you saved:
                    // $field['value'] = $metas; // each meta has 'path', 'name', 'disk?' ...
                    $metas = $field['value'] ?? [];

                    if (! is_array($metas)) {
                        continue;
                    }

                    foreach ($metas as $meta) {
                        if (! is_array($meta)) {
                            continue;
                        }

                        $path = $meta['path'] ?? null;
                        if (! $path) {
                            continue;
                        }

                        $disk = $meta['disk'] ?? DISK::BACKEND->value;

                        $zipFilePaths[] = $path;
                        $zipDisks[] = $disk;
                    }
                }
            }

            // 5) Save Excel to PRIVATE disk as before
            $disk = Storage::disk(DISK::PRIVATE->value);
            $dir = 'exports/dynamic_forms';

            if (! $disk->exists($dir)) {
                $disk->makeDirectory($dir);
            }

            $timestamp = now()->format('Ymd_His');
            $fileName = 'dynamic_forms_export_'.$timestamp.'.xlsx';
            $relPath = $dir.'/'.$fileName;
            $fullPath = $disk->path($relPath);

            $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');

            if (method_exists($writer, 'setPreCalculateFormulas')) {
                $writer->setPreCalculateFormulas(false);
            }

            if (method_exists($writer, 'setUseDiskCaching')) {
                $writer->setUseDiskCaching(true, storage_path('tenants/'.current_tenant().'/cache'));
            }

            $writer->save($fullPath);

            // free memory
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet, $writer);
            gc_collect_cycles();

            // 6) Add Excel file itself to ZIP targets
            $zipFilePaths[] = $relPath; // relative to DISK::PRIVATE
            $zipDisks[] = DISK::PRIVATE->value;

            // 7) If no file attachments, we can still zip only the Excel
            $zipName = 'dynamic_forms_export_with_files_'.$timestamp.'.zip';

            $zipStoragePath = $this->createZip($zipFilePaths, $zipDisks, $zipName);

            if ($zipStoragePath === false) {
                // Fallback: just download Excel if ZIP failed
                return Response::download($fullPath, $fileName, [
                    'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
                ])->deleteFileAfterSend(false);
            }

            // 8) Download the ZIP from local disk
            $zipFullPath = Storage::disk('local')->path($zipStoragePath);

            return Response::download($zipFullPath, $zipName, [
                'Content-Type' => 'application/zip',
                'Content-Disposition' => "attachment; filename=\"{$zipName}\"",
            ])->deleteFileAfterSend(false); // change to true if you want auto-delete
        } catch (Exception $e) {
            log_message($e);

            return $this->error_send(500, $e);
        }
    }

    /**
     * Ensure Excel sheet title is unique and <= 31 chars.
     */
    protected function makeUniqueSheetTitle(Spreadsheet $spreadsheet, string $base): string
    {
        $title = mb_substr($base, 0, 31);
        $suffix = 1;

        // If already exists, append _1, _2, ...
        while ($this->sheetTitleExists($spreadsheet, $title)) {
            $shortBase = mb_substr($base, 0, 31 - (strlen((string) $suffix) + 1)); // room for "_n"
            $title = $shortBase.'_'.$suffix;
            $suffix++;
        }

        return $title;
    }

    /**
     * Check if a sheet title already exists.
     */
    protected function sheetTitleExists(Spreadsheet $spreadsheet, string $title): bool
    {
        foreach ($spreadsheet->getWorksheetIterator() as $ws) {
            if ($ws->getTitle() === $title) {
                return true;
            }
        }

        return false;
    }

    /**
     * Decide column header label for a field.
     * Priority:
     *  1) runtime field.label (if not 'NULL')
     *  2) matching DynamicFormField->label
     *  3) field.name or $key
     */
    protected function resolveExportFieldLabel(
        array $fieldData,
        ?DynamicForm $form,
        ?string $key,
    ): string {
        // 1) runtime label
        if (! empty($fieldData['label']) && $fieldData['label'] !== 'NULL') {
            return $fieldData['label'];
        }

        // 2) try form.fields
        if ($form && $form->relationLoaded('fields')) {
            $fields = collect($form->fields); // ensure normal Collection

            $match = $fields->first(function ($f) use ($fieldData, $key) {
                /** @var DynamicFormField $f */
                if (! empty($fieldData['key']) && $f->key === $fieldData['key']) {
                    return true;
                }
                if (! empty($fieldData['name']) && $f->key === $fieldData['name']) {
                    return true;
                }
                if ($key !== null && $f->key === $key) {
                    return true;
                }

                return false;
            });

            if ($match && $match->label && $match->label !== 'NULL') {
                return $match->label;
            }
        }

        // 3) fallback
        if (! empty($fieldData['name'])) {
            return $fieldData['name'];
        }

        return $key ?? 'field';
    }

    /**
     * Format JSON field value for Excel cell.
     * Based roughly on how show.blade.php displays values.
     */
    protected function formatFieldValueForExcel(array $field)
    {
        $type = $field['type'] ?? null;
        $value = $field['value'] ?? null;
        $valueLabel = $field['valueLabel'] ?? null;

        // Prefer valueLabel if present (checkbox / select label, etc.)
        $v = $valueLabel ?? $value;

        // --- File (type=file): show file names (like detail modal list header) ---
        if ($type === 'file') {
            $files = is_array($value) ? $value : [];
            $names = [];

            foreach ($files as $f) {
                if (! is_array($f)) {
                    continue;
                }
                $names[] = $f['original_name'] ?? ($f['filename'] ?? ($f['name'] ?? null));
            }

            return implode(' / ', array_filter($names));
        }

        // --- Array value (checkbox / multi-select) ---
        if (is_array($v)) {
            // Same idea as show.blade: join with Japanese comma
            $flat = array_map(function ($x) {
                if (is_array($x)) {
                    return json_encode($x, JSON_UNESCAPED_UNICODE);
                }

                return (string) $x;
            }, $v);

            return implode('、', $flat);
        }

        if ($v === null || $v === '') {
            return '';
        }

        // --- Number field: keep numeric if possible ---
        if ($type === 'number') {
            return is_numeric($v) ? (float) $v : $v;
        }

        // --- Textarea: just return text (Excel can wrap) ---
        if ($type === 'textarea') {
            return (string) $v;
        }

        // --- Note: prefer meta.content if available (same as show.blade) ---
        if ($type === 'note') {
            if (! empty($field['meta']['content'])) {
                return (string) $field['meta']['content'];
            }

            return (string) $v;
        }

        // default
        return (string) $v;
    }

    // Approve or Reject Dynamic Form Data
    public function approve_reject(DynamicFormInput $input, $dynamic_form_main_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->approve_reject($input, $dynamic_form_main_id);
    }

    public function getUserPriorityRole()
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->getUserPriorityRole();
    }

    public function rejected_confirmed(DynamicFormInput $inputs, string $tenant_name, string $order_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->rejected_confirmed($inputs, $tenant_name, $order_id);
    }
}
