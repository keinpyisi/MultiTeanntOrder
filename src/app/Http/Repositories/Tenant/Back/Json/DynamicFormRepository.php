<?php

namespace App\Http\Repositories\Tenant\Back\Json;

use App\Enums\DISK;
use App\Enums\Permission;
use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\CategoryInput;
use App\Http\Inputs\DeptInput;
use App\Http\Inputs\DynamicFormInput;
use App\Http\Requests\Tenant\Back\Json\DynamicFormRequest;
use App\Http\Services\Tenant\Back\Json\CategoryService;
use App\Http\Services\Tenant\Back\Json\DeptService;
use App\Http\Traits\TracksActivityTrait;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\DynamicForm;
use App\Models\Tenant\Back\DynamicFormData;
use App\Models\Tenant\Back\DynamicFormField;
use App\Models\Tenant\Back\DynamicFormHasApprove;
use App\Models\Tenant\Back\DynamicFormMain;
use App\Models\Tenant\Back\DynamicFormMainStatus;
use App\Models\Tenant\Back\OrderLog;
use App\Support\DynamicFormCache;
use App\Support\PerformanceProfiler;
use Carbon\Carbon;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\LazyCollection;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class DynamicFormRepository
{
    use TracksActivityTrait;
    use UtalityTraits;

    protected CategoryService $categoryService;

    protected DeptService $deptService;

    public function __construct(CategoryService $categoryService, DeptService $deptService)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->categoryService = $categoryService;
        $this->deptService = $deptService;
    }

    /**
     * List forms with optional filters: status, keyword, per_page.
     * Cached per tenant/version/page/filter.
     *
     * @return LengthAwarePaginator|Exception
     */
    public function index(DynamicFormInput $input)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            // ---- Pagination ----
            $page = (int) ($input->page ?? 1);

            $defaultPerPage = TenantContext::get(TenantContextKey::SETTINGS->value)['per_page'] ?? 10;
            $perPageRaw = $input->per_page ?? $defaultPerPage;
            $perPage = filter_var($perPageRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;

            // ---- Filters ----
            $status = $input->status ?? 'any'; // 'any' = no status filter
            $keyword = $input->keyword ?? 'none'; // 'none' = no keyword filter
            $mainCategoryId = (int) $input->dynamic_form_main_categories_id ?? null;
            // ---- Cache tail (must include all filter params!) ----
            $tail = sprintf(
                'list:s=%s:cat=%s:q=%s:pp=%s:p=%d',
                $status,
                $mainCategoryId ?? 'all',
                md5((string) $keyword),
                $perPage ?? 'all',
                $page,
            );

            return DynamicFormCache::remember($tail, function () use ($status, $keyword, $perPage, $mainCategoryId) {
                $q = DynamicForm::query()
                  // status filter
                    ->when($status !== 'any', function ($qq) use ($status) {
                        $qq->where('status', $status);
                    })
                  // keyword filter
                    ->when(! empty($keyword) && $keyword !== 'none', function ($qq) use ($keyword) {
                        $kw = $keyword;
                        $qq->where(function ($s) use ($kw) {
                            $s->where('name', 'ilike', "%{$kw}%")
                                ->orWhere('slug', 'ilike', "%{$kw}%")
                                ->orWhere('description', 'ilike', "%{$kw}%");
                        });
                    })
                  // main category filter
                    ->when(! empty($mainCategoryId), function ($qq) use ($mainCategoryId) {
                        $qq->where('product_main_category_id', '=', $mainCategoryId);
                    })
                    ->orderByDesc('updated_at');

                // paginate or get all
                if (! empty($perPage) && (int) $perPage > 0) {
                    return $q->paginate((int) $perPage);
                }

                return $q->get();
            });
        } catch (Exception $ex) {
            // （必要ならここでログ出力など）
            return $ex;
        }
    }

    /**
     * Create a form with nested fields.
     *
     * @return DynamicForm|Exception
     */
    public function store(DynamicFormInput $input)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        DB::beginTransaction();
        try {
            $userId = current_user()->id;

            $form = new DynamicForm;
            $form->name = $input->name;
            $form->slug = $input->slug ?: Str::slug((string) $input->name);
            $form->description = $input->description;
            $form->status = $input->status ?: DynamicForm::STATUS_DRAFT;
            $form->version = 1;
            $form->meta = $input->meta ?? [];
            $form->created_by = $userId;
            $form->updated_by = $userId;
            $form->product_main_category_id = $input->dynamic_form_main_categories_id;
            $form->save();

            $this->upsertFields($form, $input->fields ?? []);

            DB::commit();

            // Invalidate all cached lists/details
            DynamicFormCache::bump();
            $this->addRecentActivity('動的フォームを作成しました', [], null, $form);

            return $form->load(['fields' => fn ($q) => $q->orderBy('order')]);
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Get a single form with ordered fields.
     * Cached per id and tenant/version.
     *
     * @return DynamicForm|Exception
     */
    public function show(int|string $id, DynamicFormInput $input)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            // accept 'any' | 'published' | 'draft' | ... or even ['published','draft']
            $status = $input->status ?? 'any';

            $cacheKey = "dynamic_form:show:id={$id}:s=".(is_array($status) ? implode(',', $status) : $status);

            return DynamicFormCache::remember($cacheKey, function () use ($id, $status) {
                $q = DynamicForm::query()
                    ->with(['fields' => fn ($q) => $q->orderBy('order')->orderBy('id'), 'mainCategory'])
                    ->whereKey($id);

                if ($status !== 'any') {
                    if (is_array($status)) {
                        $q->whereIn('status', $status);
                    } else {
                        $q->where('status', $status);
                    }
                }

                return $q->firstOrFail();
            });
        } catch (Throwable $ex) {
            // optional: report($ex);
            // keep your existing error style if you prefer returning $ex
            return $ex;
            // or:
            // return response()->json(['message' => 'Form not found'], 404);
        }
    }

    /**
     * Update a form; bump version only when fields array is present.
     *
     * @return DynamicForm|Exception
     */
    public function update(int|string $id, DynamicFormInput $input)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        DB::beginTransaction();
        try {
            $form = DynamicForm::findOrFail($id);
            $userId = Auth::id();

            $structureChanged = is_array($input->fields);

            if (! is_null($input->name)) {
                $form->name = $input->name;
            }
            if (! is_null($input->slug)) {
                $form->slug = $input->slug ?: Str::slug($form->name);
            }
            if (! is_null($input->description)) {
                $form->description = $input->description;
            }
            if (! is_null($input->status)) {
                $form->status = $input->status;
            }
            if (! is_null($input->meta)) {
                $form->meta = $input->meta;
            }
            if (! is_null($input->dynamic_form_main_categories_id)) {
                $form->product_main_category_id = $input->dynamic_form_main_categories_id;
            }

            if ($structureChanged) {
                $form->version = (int) $form->version + 1;
            }

            $form->updated_by = $userId;
            $form->save();

            if ($structureChanged) {
                $this->upsertFields($form, $input->fields ?? [], wipe: true);
            }

            DB::commit();

            // Anything changed => bump caches
            DynamicFormCache::bump();
            $this->addRecentActivity('動的フォームを更新しました', [], null, $form);

            return $form->load(['fields' => fn ($q) => $q->orderBy('order')]);
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Delete a form (soft delete if model uses SoftDeletes).
     *
     * @return array{message:string}|Exception
     */
    public function destroy(int|string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        DB::beginTransaction();
        try {
            $form = DynamicForm::findOrFail($id);
            $form->delete();

            DB::commit();

            // Invalidate after delete
            DynamicFormCache::bump();
            $this->addRecentActivity('動的フォームを削除しました', [], null, $form);

            return ['message' => 'deleted'];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Duplicate a form with its fields (new slug/name, reset version/status).
     *
     * @return DynamicForm|Exception
     */
    public function duplicate(int|string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        DB::beginTransaction();
        try {
            $form = DynamicForm::findOrFail($id);
            $userId = current_user()->id;

            $clone = $form->replicate(['slug', 'created_at', 'updated_at']);
            $clone->name = $form->name.' (Copy)';
            $clone->slug = Str::slug($clone->name.'-'.Str::random(4));
            $clone->status = DynamicForm::STATUS_DRAFT;
            $clone->version = 1;
            $clone->created_by = $userId;
            $clone->updated_by = $userId;
            $clone->product_main_category_id = $form->product_main_category_id;
            $clone->save();

            // 2) get original fields (no relation load; direct query)
            $fields = DynamicFormField::where('dynamic_form_id', $id)->orderBy('order')->orderBy('id')->get();

            // 3) pass 1 — clone all fields (parent_field_id temporarily null)
            //    build an old->new id map without using `foreach`
            $idMap = $fields->mapWithKeys(function (DynamicFormField $f) use ($clone) {
                $nf = $f->replicate(['created_at', 'updated_at']);
                $nf->dynamic_form_id = $clone->id;
                $nf->parent_field_id = null; // set in pass 2
                // generate unique-ish key for the new form
                $nf->save();

                return [$f->id => $nf->id];
            });

            // 4) pass 2 — restore parent links via the map
            $fields->filter(fn ($f) => ! empty($f->parent_field_id))->each(function (DynamicFormField $f) use ($idMap) {
                $newId = $idMap[$f->id] ?? null;
                $newParent = $idMap[$f->parent_field_id] ?? null;
                if ($newId && $newParent) {
                    DynamicFormField::whereKey($newId)->update([
                        'parent_field_id' => $newParent,
                    ]);
                }
            });

            DB::commit();

            // New data => bump caches
            DynamicFormCache::bump();
            $this->addRecentActivity('動的フォームを複製しました', [], null, $clone);

            return $clone->load(['fields' => fn ($q) => $q->orderBy('order')]);
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Publish (idempotent).
     *
     * @return array{message:string,form:DynamicForm}|Exception
     */
    public function publish(int|string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        DB::beginTransaction();
        try {
            $form = DynamicForm::findOrFail($id);
            if ($form->status === DynamicForm::STATUS_PUBLISHED) {
                DB::commit();

                return ['message' => 'Already published', 'form' => $form];
            }
            $form->status = DynamicForm::STATUS_PUBLISHED;
            $form->save();

            DB::commit();

            // State changed => bump caches
            DynamicFormCache::bump();
            $this->addRecentActivity('動的フォームを公開しました', [], null, $form);

            return ['message' => 'Published', 'form' => $form];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Unpublish (idempotent).
     *
     * @return array{message:string,form:DynamicForm}|Exception
     */
    public function unpublish(int|string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        DB::beginTransaction();
        try {
            $form = DynamicForm::findOrFail($id);
            if ($form->status !== DynamicForm::STATUS_PUBLISHED) {
                DB::commit();

                return ['message' => 'Not in published state', 'form' => $form];
            }
            $form->status = DynamicForm::STATUS_DRAFT;
            $form->save();

            DB::commit();

            // State changed => bump caches
            DynamicFormCache::bump();
            $this->addRecentActivity('動的フォームを非公開にしました', [], null, $form);

            return ['message' => 'Unpublished', 'form' => $form];
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    /**
     * Upsert nested fields. When $wipe = true, remove fields not kept.
     *
     * @param  array<int, array<string,mixed>>  $fields
     */
    private function upsertFields(DynamicForm $form, array $fields, bool $wipe = false): void
    {
        $existing = $form->fields()->get()->keyBy('id');
        $keptIds = [];

        foreach ($fields as $idx => $payload) {
            $id = $payload['id'] ?? null;

            $data = [
                'key' => Arr::get($payload, 'key'),
                'label' => Arr::get($payload, 'label'),
                'type' => Arr::get($payload, 'type'),
                'role' => Arr::get($payload, 'role', 'input'),
                'required' => (bool) Arr::get($payload, 'required', false),
                'order' => (int) Arr::get($payload, 'order', $idx),
                'placeholder' => Arr::get($payload, 'placeholder'),
                'help' => Arr::get($payload, 'help'),
                'width' => Arr::get($payload, 'width', 'full'),
                'options' => Arr::get($payload, 'options', []),
                'rules' => Arr::get($payload, 'rules', []),
                'meta' => Arr::get($payload, 'meta', []),
                'parent_field_id' => Arr::get($payload, 'parent_field_id'),
            ];

            if ($id && $existing->has($id)) {
                $model = $existing->get($id);
                $model->fill($data)->save();
                $keptIds[] = $model->id;
            } else {
                $model = $form->fields()->create($data);
                $keptIds[] = $model->id;
            }
        }

        if ($wipe) {
            $form->fields()->whereNotIn('id', $keptIds)->delete();
        }
    }

    public function fragment(DynamicFormInput $input, string $tenant, int $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            // Determine status filter (default = published)
            $status = $input->status ?? 'any';
            $readonly = $input->readonly ?? false;

            // Build a unique cache key
            // Query form with optional status condition
            $query = DynamicForm::with(['fields' => fn ($q) => $q->orderBy('order')])
                ->where('status', DynamicForm::STATUS_PUBLISHED)
                ->where('id', $id);

            if ($status !== 'any') {
                $query->where('status', $status);
            }

            $form = $query->firstOrFail();

            // Load theme vars
            $theme = include resource_path('views/tenant/Back/layouts/theme_vars.php');
            if (! is_array($theme)) {
                $theme = [];
            }

            $inputs = CategoryInput::fromArray(['per_page' => 'ALL']);
            $categories = $this->categoryService->index($inputs);
            $dept_inputs = DeptInput::fromArray(['per_page' => 'ALL']);
            $depts = $this->deptService->index($dept_inputs);

            $payload = array_merge(
                [
                    'form' => $form,
                    'readonly' => $readonly,
                    'categories' => $categories,
                    'depts' => $depts,
                ],
                ['theme' => $theme],
            );
            $html = view('tenant.Back.dynamic_form.data', $payload)->render();

            // Render the same Blade partial
            return $html;
        } catch (ModelNotFoundException $e) {
            // ---------- Handle 404 ----------
            return view('errors.404', [
                'message' => '指定されたフォームが見つかりませんでした。',
            ]);
        } catch (Exception $ex) {
            return view('errors.500', [
                'exception' => $ex,
                'message' => 'Rendering failed for DynamicForm fragment.',
            ]);
        }
    }

    public function form_store(DynamicFormInput $input, DynamicFormRequest $request)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        DB::beginTransaction();

        try {
            $dept_id = current_user()->depts->first()->dept_id ?? null;
            $form = $this->show($input->formId, $input);
            // --- 1️⃣ Validate Form Submitted Data against Builder Config ---
            $data = is_array($input->data) ? $input->data : (array) $input->data;
            $submittedFields = $data['fields'] ?? [];

            $validationRules = [];
            $validationMessages = [];
            $validationAttributes = [];

            foreach ($form->fields as $fieldConfig) {
                // Find matching field in submission by key or name fallback
                // The submitted field format has 'name' which corresponds to $fieldConfig->key or generated name
                $fieldKey = $fieldConfig->key ?: Str::slug($fieldConfig->label, '_');
                if (empty($fieldKey)) {
                    $fieldKey = 'field_'.$fieldConfig->id;
                }

                // In the submission $data['fields'], it's an array of objects. We need to find the index.
                $submittedIndex = null;
                foreach ($submittedFields as $idx => $sField) {
                    if (($sField['name'] ?? '') === $fieldKey) {
                        $submittedIndex = $idx;
                        break;
                    }
                }

                if ($submittedIndex === null) {
                    continue; // Field not in submission, might be disabled/hidden
                }

                $ruleKey = "fields.{$submittedIndex}.value";
                $fieldRules = [];

                if ($fieldConfig->required) {
                    $fieldRules[] = 'required';
                    $validationMessages["{$ruleKey}.required"] = "{$fieldConfig->label}は必須です。";
                } else {
                    $fieldRules[] = 'nullable';
                }

                if ($fieldConfig->type === 'text') {
                    $fieldRules[] = 'string';
                    $fieldRules[] = 'max:255';
                    $validationMessages["{$ruleKey}.max"] = "{$fieldConfig->label}は255文字以内で入力してください。";
                }

                if ($fieldConfig->type === 'number') {
                    $fieldRules[] = 'numeric';
                    $validationMessages["{$ruleKey}.numeric"] = "{$fieldConfig->label}は数値で入力してください。";
                }

                if (is_array($fieldConfig->rules)) {
                    foreach ($fieldConfig->rules as $ruleName => $ruleValue) {
                        if ($ruleName === 'max' && $ruleValue !== null && $ruleValue !== '') {
                            $fieldRules[] = "max:{$ruleValue}";
                            $validationMessages["{$ruleKey}.max"] = "{$fieldConfig->label}は{$ruleValue}以下(または以内)にしてください。";
                        }
                        if ($ruleName === 'min' && $ruleValue !== null && $ruleValue !== '') {
                            $fieldRules[] = "min:{$ruleValue}";
                            $validationMessages["{$ruleKey}.min"] = "{$fieldConfig->label}は{$ruleValue}以上(または以上)にしてください。";
                        }
                    }
                }

                if (! empty($fieldRules)) {
                    $validationRules[$ruleKey] = $fieldRules;
                    $validationAttributes[$ruleKey] = $fieldConfig->label;
                }
            }

            if (! empty($validationRules)) {
                $validator = Validator::make($data, $validationRules, $validationMessages, $validationAttributes);
                if ($validator->fails()) {
                    $formatted = [];
                    foreach ($validator->errors()->messages() as $field => $messages) {
                        $formatted[$field] = [
                            'field' => $field,
                            'message' => $messages[0] ?? '入力内容にエラーがあります。',
                        ];
                    }
                    throw new HttpResponseException(
                        $this->error_send(
                            Response::HTTP_UNPROCESSABLE_ENTITY,
                            new Exception('バリデーションエラーが発生しました。'),
                            $formatted,
                            $validator->errors()->count(),
                        )
                    );
                }
            }

            // --- 2️⃣ Insert into main table ---
            $main = DynamicFormMain::create([
                'dynamic_form_id' => $input->formId,
                'order_date' => Carbon::now(),
                'deliver_date' => Carbon::now()->addWeeks(2), // you can adjust or use request input
                'title' => $input->title,
                'subtitle' => $input->subtitle,
                'user_id' => current_user()->id ?? 1,
                'del_flag' => DynamicFormMain::STATUS_ACTIVE,
                'workflow_id' => $form->mainCategory->workflow_id ?? null,
                'dept_dept_id' => $dept_id,
            ]);
            // 3) rewrite file field (store_list) with uploaded paths
            $fields = $data['fields'] ?? [];
            if (is_array($fields) && ! empty($fields)) {
                $dirBase = 'dynamic_forms/'.$main->create_order_no;

                foreach ($fields as &$field) {
                    if (! is_array($field)) {
                        continue;
                    }
                    if (($field['type'] ?? '') !== 'file') {
                        continue;
                    }

                    // Collect UploadedFile[] from the field or request fallback
                    $uploadedFiles = Arr::wrap($field['files'] ?? []);

                    if (empty($uploadedFiles)) {
                        $plain = rtrim($field['name'] ?? '', '[]');
                        $fromReq = $request->file($plain);
                        if ($fromReq) {
                            $uploadedFiles = Arr::wrap($fromReq);
                        }
                    }
                    if (empty($uploadedFiles)) {
                        continue;
                    }

                    $metas = [];
                    foreach ($uploadedFiles as $file) {
                        if (! $file instanceof UploadedFile) {
                            continue;
                        }

                        // ✅ Use your reusable upload() helper
                        // original name (already normalized because your helper will normalize again)
                        $orig = $file->getClientOriginalName();

                        // name without extension
                        $base = pathinfo($orig, PATHINFO_FILENAME);

                        // extension
                        $ext = $file->getClientOriginalExtension();

                        // timestamp
                        $ts = now()->format('Ymd_His');

                        // final filename
                        $finalName = "{$base}_{$ts}.{$ext}";

                        $result = $this->upload(
                            $file,
                            $dirBase,
                            $finalName, // ★ pass final filename here
                            DISK::BACKEND->value,
                            bypassSqlite: true
                        );

                        if (! ($result['success'] ?? false)) {
                            log_message($result);

                            // Log or handle the error if needed
                            continue;
                        }

                        $metas[] = $result;
                    }

                    // 🔄 Rewrite field values dynamically
                    $labels = array_map(fn ($m) => $m['name'] ?? 'file', $metas);
                    $field['value'] = $metas;
                    $field['valueLabel'] = $labels;
                    $field['items'] = array_map(function ($m) use ($field) {
                        return [
                            'label' => $field['label'] ?? '',
                            'value' => $m['path'] ?? '',
                            'valueLabel' => $m['name'] ?? '',
                        ];
                    }, $metas);
                    $field['files'] = []; // cleanup
                }
                $data['fields'] = $fields;
            }

            // --- 2️⃣ Insert into data table ---
            DynamicFormData::create([
                'dynamic_form_main_dynamic_form_main_id' => $main->dynamic_form_main_id,
                'data' => $data,
                'del_flag' => DynamicFormData::STATUS_ACTIVE,
            ]);

            // --- 3️⃣ Default status record ---
            DynamicFormMainStatus::create([
                'dynamic_form_main_dynamic_form_main_id' => $main->dynamic_form_main_id,
                'status_status_id' => TenantContext::get(TenantContextKey::ORDER_REQUEST_STATUS_START->value) ?? 1, // ← your default Status ID
                'user_id' => current_user()->id ?? 1,
                'del_flag' => DynamicFormMainStatus::STATUS_ACTIVE,
            ]);

            DB::commit();
            $log = [
                'descriptions' => '販促物依頼発注情報を作成しました。',
            ];
            $this->addLog($main, $log);

            return $main;
        } catch (HttpResponseException $e) {
            DB::rollBack();
            throw $e;
        } catch (Exception $e) {
            log_message($e);
            DB::rollBack();

            return $e;
        }
    }

    /**
     * List DynamicFormMain with filters & pagination.
     *
     * Accepts:
     * - page: int (default 1)
     * - per_page: int (fallback to tenant settings)
     * - status: 'any' | int (mapped to del_flag)
     * - keyword: string (search title/subtitle)
     * - form_id: int (dynamic_form_id)
     * - user_id: int
     * - order_from: Y-m-d (filter by order_date >=)
     * - order_to:   Y-m-d (filter by order_date <=)
     */
    public function form_index(DynamicFormInput $input)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            $user = current_user();
            $main_cat_ids = $user
                ->productMainCategories() // <-- relationship QUERY
                ->pluck('product_main_category_id')
                ->filter()
                ->toArray();

            $deptIds =
              $user
                  ?->depts()
                  ->pluck('dept_id')
                  ->filter(fn ($v) => $v !== null)
                  ->map(fn ($v) => (int) $v)
                  ->unique()
                  ->values()
                  ->all() ?? [];
            // --------------- Filters from request ---------------
            $filters = is_array($input->filters ?? null) ? $input->filters : [];

            // Basic search keyword (title/subtitle)
            $keyword = trim((string) ($input->keyword ?? ''));

            // Sort order: default desc, from filter or input
            $sortOrderRaw = strtolower((string) ($filters['sortOrder'] ?? ($input->sort_order ?? 'desc')));
            $sortOrder = $sortOrderRaw === 'asc' ? 'asc' : 'desc';
            $dynamic_form_main_category_id = $this->resolveDynamicFormWorkflowID();

            // Pagination
            $page = (int) ($input->page ?? 1);
            $defaultPerPage = TenantContext::get(TenantContextKey::SETTINGS->value)['per_page'] ?? 10;
            $perPageRaw = $input->per_page ?? ($filters['perPage'] ?? $defaultPerPage);
            $perPage = filter_var($perPageRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
            // --------------- Date field + range ---------------
            // Allow only known columns
            $allowedDateFields = ['created_at', 'updated_at', 'order_date', 'deliver_date'];
            $dateField = $filters['dateField'] ?? 'created_at';
            if (! in_array($dateField, $allowedDateFields, true)) {
                $dateField = 'created_at';
            }

            $dateFrom = ! empty($filters['dateFrom']) ? Carbon::parse($filters['dateFrom'])->startOfDay() : null;

            $dateTo = ! empty($filters['dateTo']) ? Carbon::parse($filters['dateTo'])->endOfDay() : null;
            // --------------- Status filters ---------------
            $statusIdsRaw = [];

            // Prefer `statusIds` if it exists & is an array
            if (! empty($filters['statusIds']) && is_array($filters['statusIds'])) {
                $statusIdsRaw = $filters['statusIds'];
            } elseif (! empty($filters['statusId'])) {
                $statusIdsRaw = [$filters['statusId']];
            }

            // Convert to int and remove any 0
            $statusIds = array_filter(array_map('intval', $statusIdsRaw), fn ($v) => $v !== 0);
            // --------------- Request No / Requester ---------------
            $requestNo = trim((string) ($filters['requestNo'] ?? ''));
            $requester = trim((string) ($filters['requester'] ?? ''));

            // --------------- Form & user filters ---------------
            $formId = $input->form_id ?? ($input->dynamic_form_id ?? null);
            $userId = null;

            if (
                ! has_permission([
                    Permission::PROMO_STORE_MANAGER_APPROVAL,
                    Permission::PROMO_HEADQUARTER_APPROVAL,
                    Permission::PROMO_SUPPLIER_APPROVAL,
                    Permission::PROMO_PROCESS_SHIPPING,
                ])
            ) {
                $userId = $input->user_id ?? null;
            }
            $supplier_id = current_user()->supplier_supplier_id;

            $q = DynamicFormMain::query()
              // optional: only active rows (if BaseModel or this model defines STATUS_ACTIVE)
              // ->where('del_flag', DynamicFormMain::STATUS_ACTIVE)

              // --- form filter ---
                ->when(! empty($formId), fn ($qq) => $qq->where('dynamic_form_id', (int) $formId))

              // --- supplier filter (direct column) ---
                ->when(! empty($supplier_id), fn ($qq) => $qq->where('supplier_supplier_id', (int) $supplier_id))

              // --- dept filter (array -> whereIn) ---
                ->when(! empty($deptIds), fn ($qq) => $qq->whereIn('dept_dept_id', (array) $deptIds))

              // --- keyword filter (title / subtitle) ---
                ->when(! empty($keyword), function ($qq) use ($keyword) {
                    $kw = trim((string) $keyword);
                    $qq->where(function ($s) use ($kw) {
                        $s->where('title', 'ilike', "%{$kw}%")->orWhere('subtitle', 'ilike', "%{$kw}%");
                    });
                })

              // --- main category filter via form.mainCategory ---
                ->when(! empty($main_cat_ids), function ($qq) use ($main_cat_ids) {
                    $qq->whereHas('form.mainCategory', function ($mm) use ($main_cat_ids) {
                        $mm->whereIn('product_main_category_id', (array) $main_cat_ids);
                    });
                })

              // --- status filters via relation (latestStatusLink.status.status_id) ---
                ->when(! empty($statusIds), function ($qq) use ($statusIds) {
                    $qq->whereHas('latestStatusLink', function ($ss) use ($statusIds) {
                        $ss->whereIn('status_status_id', (array) $statusIds);
                    });
                })

              // --- user filter (依頼者のID) ---
                ->when(! empty($userId), fn ($qq) => $qq->where('user_id', (int) $userId))
                ->when(has_permission([Permission::VIEW_PROMO_CREATED_USER_DATA_ONLY], true), function ($q) {
                    $q->where('user_id', current_user()->id);
                })
              // --- date range filter on chosen date field ---
                ->when(! empty($dateFrom) && ! empty($dateField), fn ($qq) => $qq->where($dateField, '>=', $dateFrom))
                ->when(! empty($dateTo) && ! empty($dateField), fn ($qq) => $qq->where($dateField, '<=', $dateTo))

              // --- request No. filter (依頼番号) ---
                ->when($requestNo !== '' && $requestNo !== null, function ($qq) use ($requestNo) {
                    $kw = trim((string) $requestNo);
                    if ($kw !== '') {
                        $qq->where('create_order_no', 'ilike', "%{$kw}%");
                    }
                })

              // --- requester filter via user relation (依頼者名 or ログインID) ---
                ->when($requester !== '' && $requester !== null, function ($qq) use ($requester) {
                    $kw = trim((string) $requester);
                    if ($kw !== '') {
                        $qq->whereHas('user', function ($uu) use ($kw) {
                            $uu->where('user_name', 'ilike', "%{$kw}%")->orWhere('login_id', 'ilike', "%{$kw}%");
                        });
                    }
                })

              // --- eager loads ---
                ->with([
                    'form',
                    'supplier',
                    'workflow.steps',
                    'approvals.workflowStep',
                    'user:id,user_name,supplier_supplier_id,login_id',
                    'status.status',
                    'latestStatusLink.status',
                    'dept',
                ])

              // --- sort ---
                ->orderBy($dateField ?: 'updated_at', $sortOrder);

            if (! empty($perPage) && (int) $perPage > 0) {
                return $q->paginate((int) $perPage);
            }

            return $q->get();
        } catch (Exception $ex) {
            log_message($ex);

            return $ex;
        }
    }

    public function form_show(DynamicFormInput $input, int|string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        // ---- Eager load everything we need ----
        $main = DynamicFormMain::query()
            ->with([
                // form + its fields
                'form.fields' => function ($q) {
                    $q->orderBy('order');
                },
                // all data rows (usually 1, but keep it general)
                'data',
                // status history + linked status + user
                'status.status',
                'status.user',
                // latest status (if you use it)
                'latestStatusLink.status',
                // requester user
                'user',
                'workflow.steps',
                'workflow.productMainCategories',
                'supplier',
                'dept',
            ])
            ->findOrFail($id);

        // ---- Resolve data row (assume first is the "current" data) ----
        $dataRow = $main->data->first(); // null if none
        $dataValues = $dataRow?->data ?? []; // array from casts

        // ---- Build merged field + value list ----
        $fields = [];
        $form = $main->form;

        if ($form && $form->relationLoaded('fields')) {
            foreach ($form->fields as $field) {
                $key = $field->key;

                $fields[] = [
                    'id' => $field->id,
                    'key' => $field->key,
                    'label' => $field->label,
                    'type' => $field->type,
                    'role' => $field->role,
                    'required' => (bool) $field->required,
                    'order' => $field->order,
                    'placeholder' => $field->placeholder,
                    'help' => $field->help,
                    'width' => $field->width,
                    'options' => $field->options,
                    'rules' => $field->rules,
                    'meta' => $field->meta,
                    // ★ DynamicFormData から値を引っ張る
                    'value' => $dataValues[$key] ?? null,
                ];
            }
        }

        // ---- Build status history ----
        $statusHistory = $main->status
            ->map(function ($link) {
                return [
                    'dynamic_form_main_status_id' => $link->dynamic_form_main_status_id,
                    'status_id' => $link->status_status_id,
                    'status_label' => optional($link->status)->status,
                    'status_code' => optional($link->status)->status_cd ?? null, // 状態コードがあれば
                    'user_id' => $link->user_id,
                    'user_name' => $link->user->user_name,
                    'created_at' => $link->created_at ? Carbon::parse($link->created_at)->toDateTimeString() : null,

                    'updated_at' => $link->updated_at ? Carbon::parse($link->updated_at)->toDateTimeString() : null,
                ];
            })
            ->values();

        // ---- Latest status shortcut ----
        $latestStatus = null;
        if ($main->latestStatusLink) {
            $latestStatus = [
                'dynamic_form_main_status_id' => $main->latestStatusLink->dynamic_form_main_status_id,
                'status_id' => $main->latestStatusLink->status_status_id,
                'status_label' => optional($main->latestStatusLink->status)->status,
                'status_code' => optional($main->latestStatusLink->status)->status_cd ?? null,
            ];
        }

        // ---- Payload for frontend ----
        $payload = [
            'id' => $main->dynamic_form_main_id,
            'dynamic_form_id' => $main->dynamic_form_id,
            'dynamic_form_main_id' => $id,
            'create_order_no' => $main->create_order_no,
            'title' => $main->title,
            'subtitle' => $main->subtitle,
            'order_date' => $main->order_date ? Carbon::parse($main->order_date)->toDateTimeString() : null,
            'real_delivery_date' => $main->real_delivery_date
              ? Carbon::parse($main->real_delivery_date)->toDateString()
              : null,
            'deliver_date' => $main->deliver_date ? Carbon::parse($main->deliver_date)->toDateTimeString() : null,
            'user' => [
                'id' => optional($main->user)->id,
                'user_name' => optional($main->user)->user_name,
            ],
            'main_category' => [
                'workflow' => $main->workflow,
            ],

            'rejected_confirm' => $main->rejected_confirm,
            'approvals' => $main->approvals->map(function ($a) {
                return [
                    ...$a->toArray(),
                    'user_id' => $a->user_id,
                    'remarks' => $a->remarks,
                    'created_at' => $a->created_at,

                    'user' => $a->user
                      ? [
                          'id' => $a->user->id,
                          'name' => $a->user->user_name,
                      ]
                      : null,
                ];
            }),

            'supplier' => $main->supplier,
            'dept' => $main->dept,
            // form meta
            'form' => $form
              ? [
                  'id' => $form->id,
                  'name' => $form->name,
                  'slug' => $form->slug,
                  'description' => $form->description,
                  'status' => $form->status,
                  'version' => $form->version,
                  'meta' => $form->meta,
                  'product_main_category_id' => $form->product_main_category_id,
              ]
              : null,

            // field definitions + values
            'fields' => $fields,

            // raw data row (必要ならそのまま返す)
            'raw_data' => $dataRow
              ? [
                  'dynamic_form_data_id' => $dataRow->dynamic_form_data_id,
                  'data' => $dataRow->data,
                  'del_flag' => $dataRow->del_flag,
                  'comment' => $dataRow->comment,
                  'created_at' => $dataRow->created_at ? Carbon::parse($dataRow->created_at)->toDateTimeString() : null,

                  'updated_at' => $dataRow->updated_at ? Carbon::parse($dataRow->updated_at)->toDateTimeString() : null,
              ]
              : null,

            // status info
            'status_history' => $statusHistory,
            'latest_status' => $latestStatus,
        ];

        return $payload;
    }

    public function form_update(DynamicFormInput $input, DynamicFormRequest $request, $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        DB::beginTransaction();

        try {
            // ----------------------------------------
            // 1️⃣ Get main
            // ----------------------------------------
            // ✔️ GOOD:
            /** @var DynamicFormMain $main */
            $main = DynamicFormMain::findOrFail($id);

            // ----------------------------------------
            // 2️⃣ Update DynamicFormData
            // ----------------------------------------
            // COMMENT が未入力なら null にする（isset チェックにも対応）
            $comment = filled($input->comment) ? $input->comment : null;

            DynamicFormData::updateOrCreate(
                [
                    'dynamic_form_main_dynamic_form_main_id' => $main->dynamic_form_main_id,
                ],
                [
                    'comment' => $comment, // nullable
                    'del_flag' => DynamicFormData::STATUS_ACTIVE,
                ],
            );

            // ----------------------------------------
            // 3️⃣ Delete all previous statuses
            // ----------------------------------------
            DynamicFormMainStatus::where('dynamic_form_main_dynamic_form_main_id', $main->dynamic_form_main_id)->update([
                'del_flag' => DynamicFormMainStatus::STATUS_DELETED,
                'updated_at' => now(),
            ]);

            // ----------------------------------------
            // 4️⃣ Insert new status (active)
            // ----------------------------------------
            DynamicFormMainStatus::create([
                'dynamic_form_main_dynamic_form_main_id' => $main->dynamic_form_main_id,
                'status_status_id' => $input->request_status_id,
                'user_id' => current_user()->id ?? 1,
                'del_flag' => DynamicFormMainStatus::STATUS_ACTIVE,
            ]);

            DB::commit();
            $log = [
                'descriptions' => '販促物依頼発注情報を更新しました。',
            ];
            $this->addLog($main, $log);

            return $main;
        } catch (Exception $e) {
            DB::rollBack();
            log_message($e);

            return $e;
        }
    }

    /**
     * Export対象の DynamicFormMain 一覧を取得（遅延評価）
     *
     * @return LazyCollection|\Traversable
     */
    public function exportExcel(DynamicFormInput $input)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $filters = is_array($input->filters ?? null) ? $input->filters : [];

        $query = DynamicFormMain::query()
            ->with([
                'form.fields' => function ($q) {
                    $q->orderBy('order');
                },
                'data',
                'status.status',
                'status.user',
                'latestStatusLink.status',
                'user',
            ])
            ->where('del_flag', DynamicFormMain::STATUS_ACTIVE);

        // ====== ここからフィルタ（必要に応じて追加） ======

        // form_id
        if (! empty($input->formId)) {
            $query->where('dynamic_form_id', (int) $input->formId);
        }

        // keyword (title / subtitle)
        if (isset($filters['keyword']) && ! empty($filters['keyword'])) {
            $kw = trim((string) $filters['keyword']);
            $driver = $query->getConnection()->getDriverName();
            $likeOp = $driver === 'pgsql' ? 'ilike' : 'like';

            $query->where(function ($qq) use ($kw, $likeOp) {
                $qq->where('title', $likeOp, "%{$kw}%")->orWhere('subtitle', $likeOp, "%{$kw}%");
            });
        }

        // status_id (latest only, if you want)
        if (! empty($input->status_id) && is_numeric($input->status_id)) {
            $statusId = (int) $input->status_id;
            $query->whereHas('latestStatusLink', function ($q) use ($statusId) {
                $q->where('status_status_id', $statusId);
            });
        }
        if (isset($filters['requestNo']) && ! empty($filters['requestNo'])) {
            $query->where('create_order_no', 'LIKE', '%'.$filters['requestNo'].'%');
        }
        // date range (order_date)
        if (
            isset($filters['dateField']) &&
            ! empty($filters['dateField']) &&
            isset($filters['dateFrom']) &&
            ! empty($filters['dateFrom'])
        ) {
            $query->whereDate($filters['dateField'], '>=', $filters['dateFrom']);
        }
        if (
            isset($filters['dateField']) &&
            ! empty($filters['dateField']) &&
            isset($filters['dateTo']) &&
            ! empty($filters['dateTo'])
        ) {
            $query->whereDate($filters['dateField'], '<=', $filters['dateTo']);
        }

        // user
        if (! empty($input->user_id)) {
            $query->where('user_id', (int) $input->user_id);
        }

        // 並び順
        $query->orderBy('dynamic_form_main_id', 'asc');

        // 大量データを想定して lazyById を使用
        return $query->lazyById(500, 'dynamic_form_main_id');
    }

    public function approve_reject(DynamicFormInput $input, $dynamic_form_main_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        try {
            DB::beginTransaction();
            $process_type = $input->process_type;
            $remarks = $input->remarks;
            $status_name = $input->status_name;
            $user_id = current_user()->id;
            $supplier_id = current_user()->supplier_supplier_id;
            $honbu_supplier_id = $input->supplier_id;
            // 1) 取得結果は「配列」なので、まずは配列として扱う
            $form = $this->form_show($input, $dynamic_form_main_id);

            // dd($form); // ← 一旦コメントアウト or 削除
            // 2) 優先ロールを決定
            $userType = $this->getUserPriorityRole();

            // process_type に応じて userType / process_type を正規化
            if ($process_type === 'delivery') {
                // 出荷ステップ: helper では userType null で delivery を探す仕様にしているのでこうする
                $userType = null;
                $process_type = 'delivery';
            } elseif ($process_type === 'approval') {
                // 承認ステップ: userType を使って approval ステップを拾うので、process_type は null に
                $process_type = null;
            }

            // 3) 店舗ID取得 (既存コードそのまま)
            $storesHasUsers = current_user()->stores()->with('store')->get();
            $storeIds = $storesHasUsers->map(fn ($s) => $s->store?->store_id)->filter()->unique()->values();

            // Perform the update based on input flags/values (calculated in Converter)
            $form_data = DynamicFormMain::where('dynamic_form_main_id', '=', $dynamic_form_main_id)->first();

            if ($input->store_manager_confirmed !== null) {
                $form_data->store_manager_confirmed = $input->store_manager_confirmed;
            }
            if ($input->hq_confirmed !== null) {
                $form_data->hq_confirmed = $input->hq_confirmed;
            }
            if ($input->supplier_confirmed !== null) {
                $form_data->supplier_confirmed = $input->supplier_confirmed;
            }
            if ($input->deliver_confirmed !== null) {
                $form_data->deliver_confirmed = $input->deliver_confirmed;
            }

            $form_data->supplier_supplier_id = $honbu_supplier_id ?? $form_data->supplier_supplier_id;
            $form_data->real_delivery_date = $input->real_delivery_date ?? $form_data->real_delivery_date;
            $form_data->save();

            $steps = $form['main_category']['workflow']['steps'] ?? [];
            $firstStep = collect($steps)->sortBy('position')->first();
            $firstStepId = is_array($firstStep) ? ($firstStep['id'] ?? 0) : ($firstStep->id ?? 0);
            $latestWorkflowStepId = DynamicFormHasApprove::where('dynamic_form_main_dynamic_form_main_id', $dynamic_form_main_id)
                ->where('del_flag', DynamicFormHasApprove::STATUS_ACTIVE)
                ->orderByDesc('dynamic_form_approve_id')
                ->value('workflow_steps_id') ?? $firstStepId;
            DynamicFormHasApprove::where([
                'user_id' => $user_id,
                'dynamic_form_main_dynamic_form_main_id' => $dynamic_form_main_id,
            ])->update([
                'del_flag' => 1,
            ]);

            DynamicFormHasApprove::updateOrCreate(
                [
                    'user_id' => $user_id,
                    'dynamic_form_main_dynamic_form_main_id' => $dynamic_form_main_id,
                    'del_flag' => 0,
                ],
                [
                    'store_store_id' => $input->store_store_id ?? 0, // Use input property
                    'supplier_supplier_id' => $supplier_id,
                    'remarks' => $input->remarks, // Use input property
                    'workflow_steps_id' => $latestWorkflowStepId,
                    'store_manager_confirmed' => $input->store_manager_confirmed ?? false,
                    'status_name' => $input->status_name, // Use input property
                ],
            );

            DB::commit();
            $log = [
                'descriptions' => '販促物依頼発注情報の承認フォロー',
            ];
            $this->addLog($form_data, $log);

            return $this->form_show($input, $dynamic_form_main_id);
        } catch (Exception $ex) {
            DB::rollBack();

            return $ex;
        }
    }

    public function getNextWorkflowStep(?array $workflow, ?int $currentId): ?array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        // Early exit if no steps
        if (empty($workflow['steps']) || ! is_array($workflow['steps'])) {
            return null; // valid nullable return
        }

        $steps = $workflow['steps'];

        // Sort by position if needed
        usort($steps, fn ($a, $b) => ($a['position'] ?? 0) <=> ($b['position'] ?? 0));

        // If no current step, return first
        if ($currentId === null) {
            return $steps[0] ?? null;
        }

        // Find next step after current
        foreach ($steps as $step) {
            if (($step['id'] ?? 0) > $currentId) {
                return $step; // return full step array
            }
        }

        // No next step
        return null;
    }

    public function getUserPriorityRole(): string
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $user = current_user();
        $supplierId = $user->supplier_supplier_id ?? 0;
        if (has_permission([Permission::ADMIN])) {
            return 'unknown'; // force admin as highest role
        }
        // Priority: HQ > Store Manager > Supplier
        if (has_permission([Permission::PROMO_HEADQUARTER_APPROVAL])) {
            // 既存コードでは 'hq_manager' を使用しているので合わせる
            return 'hq_manager';
        }

        if (has_permission([Permission::PROMO_STORE_MANAGER_APPROVAL])) {
            return 'store_manager';
        }

        if (! empty($supplierId) && (int) $supplierId !== 0) {
            return 'supplier';
        }

        return 'unknown';
    }

    /**
     * Get workflow step by userType and step_type fallback.
     * Return same structure as your old function: array_merge(['step_id' => id], step)
     *
     * @param  string|null  $fallbackStepType  optional (e.g. 'approval', 'delivery')
     */
    public function getApproveFieldValueByProcessType(
        ?array $workflowJson,
        ?string $userType,
        ?string $fallbackStepType = null,
    ): array {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! $workflowJson || ! isset($workflowJson['steps']) || ! is_array($workflowJson['steps'])) {
            return [];
        }
        $steps = $workflowJson['steps'];

        // Helper: pick lowest id and add step_id
        $pick = function ($subset) {
            if (empty($subset)) {
                return [];
            }

            usort($subset, fn ($a, $b) => ($a['position'] ?? 0) <=> ($b['position'] ?? 0));
            $s = $subset[0];

            return array_merge(['step_id' => $s['id'] ?? null], $s);
        };

        // ------------------------------------------------------
        // CASE 1: userType === null → pick first delivery step
        // ------------------------------------------------------
        if ($userType === null) {
            $deliverySteps = array_filter($steps, fn ($s) => ($s['step_type'] ?? null) === 'delivery');

            return $pick($deliverySteps);
        }

        // ------------------------------------------------------
        // CASE 2: match permission_type (userType)
        // ------------------------------------------------------
        $matchedByUser = array_filter($steps, fn ($s) => ($s['permission_type'] ?? null) === $userType);

        if (! empty($matchedByUser)) {
            return $pick($matchedByUser);
        }

        // ------------------------------------------------------
        // CASE 3: fallback by step_type (approval/delivery/etc.)
        // ------------------------------------------------------
        if ($fallbackStepType) {
            $matchedByType = array_filter($steps, fn ($s) => ($s['step_type'] ?? null) === $fallbackStepType);

            if (! empty($matchedByType)) {
                return $pick($matchedByType);
            }
        }

        // ------------------------------------------------------
        // CASE 4: no match
        // ------------------------------------------------------
        return $pick($steps);
    }

    // /**
    //  * Get workflow names for DynamicFormMain categories assigned to current user.
    //  *
    //  * @return array<string>
    //  */
    protected function resolveDynamicFormWorkflowID(): array
    {
        $user = current_user();
        if (! $user) {
            return [];
        }

        // User ↔ DynamicFormMainCategory (pivot) → workflow
        $categories = $user->dynamicFormMainCategories()->get(['product_main_category_id']);

        return $categories->pluck('product_main_category_id')->filter()->unique()->values()->all();
    }

    /**
     * Soft delete an order.
     *
     * @param DynamicFormInput \$inputs The validated request.
     * @param string \$tenant_name The tenant identifier.
     * @param string \$id The order ID.
     * @return array|Exception
     *
     * @throws Exception
     */
    public function rejected_confirmed(DynamicFormInput $inputs, string $tenant_name, string $order_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        DB::beginTransaction();

        try {
            // 1) 対象オーダーを取得（ログ用）
            $order = DynamicFormMain::where('dynamic_form_main_id', $order_id)
                ->where('del_flag', DynamicFormMain::STATUS_ACTIVE)
                ->first();

            if (! $order) {
                // オーダーがなければロールバック & 例外
                DB::rollBack();
                // 好きな例外投げでも send_api でもOK
                throw new RuntimeException('対象の発注が見つかりません。');
            }

            // 2) このオーダーに紐づく全商品を「却下確認済み」にする
            $order->update(['rejected_confirm' => true]);

            // 3) ログ追加
            $log = [
                'descriptions' => '販促物依頼発注情報の却下を確認しました。',
            ];
            $this->addLog($order, $log);

            // // 4) アクティビティ
            // $this->addRecentActivity('販促物依頼発注情報の却下を確認しました');

            DB::commit();

            return [
                'order_id' => $order_id,
            ];
        } catch (Throwable $ex) {
            DB::rollBack();
            // プロジェクトの標準エラーハンドリングに合わせて
            // return $this->send_api_error(...) でもOK
            throw $ex;
        }
    }

    /**
     * Internal method to log order-related actions.
     *
     * @param DynamicFormMain \$order The order instance.
     * @param array \$data Log data including description.
     * @return bool True on success, false otherwise.
     */
    private function addLog($order, $data)
    {
        try {
            DB::beginTransaction();
            $log = new OrderLog;
            $log->order_no = $order->create_order_no;
            $log->descriptions = $data['descriptions'];
            $log->save();
            DB::commit();

            // Integrate with general dashboard activity tracking
            $this->addRecentActivity($data['descriptions'], [], null, $order);

            return true;
        } catch (Exception $ex) {
            DB::rollBack();

            return false;
        }
    }
}
